<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\Attendance;
use App\Models\Devices;
use App\Models\Employee;
use App\Models\Tran;
use App\Models\Webhooks;
use App\Services\FingerspotApi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class DeviceController extends Controller
{
    public function __construct(protected FingerspotApi $api)
    {
    }

    public function index()
    {
        $devices = Devices::orderBy('name')->get()->map(function ($d) {
            $d->employees_count = Employee::where('client_id', $d->cloud_id)->count();
            $d->last_scan = Attendance::where('cloud_id', $d->cloud_id)->max('scan_at');
            $d->last_hit = Webhooks::where('cloud_id', $d->cloud_id)->max('created_at');

            return $d;
        });

        return view('admin.devices.index', compact('devices'));
    }

    public function create()
    {
        return view('admin.devices.form', ['device' => new Devices]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $device = Devices::create($data);

        return redirect()->route('admin.devices.show', $device)->with('success', 'Mesin berhasil ditambahkan.');
    }

    public function show(Devices $device)
    {
        $info = Cache::get('fs_device_'.$device->cloud_id);

        $pinWebhook = Webhooks::where('cloud_id', $device->cloud_id)->where('type_hit', 'get_userid_list')->latest('id')->first();
        $devicePins = [];
        if ($pinWebhook) {
            $payload = json_decode($pinWebhook->data, true);
            $devicePins = array_map('strval', $payload['data']['pin_arr'] ?? []);
        }

        $employees = Employee::where('client_id', $device->cloud_id)->orderBy('pin')->get();
        $dbPins = $employees->pluck('pin')->map(fn ($p) => (string) $p)->all();

        // Latest get_userinfo result per PIN (from the webhook)
        $userInfos = [];
        Webhooks::where('cloud_id', $device->cloud_id)->where('type_hit', 'get_userinfo')
            ->latest('id')->limit(200)->get()
            ->each(function ($w) use (&$userInfos) {
                $data = json_decode($w->data, true)['data'] ?? null;
                if (is_array($data) && isset($data['pin']) && ! isset($userInfos[(string) $data['pin']])) {
                    unset($data['template']);
                    $data['received_at'] = $w->created_at;
                    $userInfos[(string) $data['pin']] = $data;
                }
            });

        $commandResults = Webhooks::where('cloud_id', $device->cloud_id)
            ->where('type_hit', '!=', 'attlog')->latest('id')->take(10)->get();

        $commands = Tran::where('title', 'like', 'Admin:%')
            ->where('hits', 'like', '%'.$device->cloud_id.'%')
            ->latest('id')->take(10)->get();

        return view('admin.devices.show', compact(
            'device', 'info', 'pinWebhook', 'devicePins', 'dbPins', 'employees', 'userInfos', 'commandResults', 'commands'
        ));
    }

    public function edit(Devices $device)
    {
        return view('admin.devices.form', compact('device'));
    }

    public function update(Request $request, Devices $device)
    {
        $oldCloudId = $device->cloud_id;
        $data = $this->validated($request, $device);
        $device->update($data);

        if ($oldCloudId !== $device->cloud_id && $request->boolean('move_employees')) {
            Employee::where('client_id', $oldCloudId)->update(['client_id' => $device->cloud_id]);
        }

        return redirect()->route('admin.devices.show', $device)->with('success', 'Mesin berhasil diperbarui.');
    }

    public function destroy(Devices $device)
    {
        if (Attendance::where('device_id', $device->id)->exists()) {
            return back()->with('error', 'Mesin tidak bisa dihapus karena sudah memiliki data absensi.');
        }
        $device->delete();

        return redirect()->route('admin.devices.index')->with('success', 'Mesin dihapus.');
    }

    // ---- Fingerspot commands ----

    public function refreshInfo(Devices $device)
    {
        $res = $this->api->getDevice($device->cloud_id);
        if ($res['ok'] && is_array($res['body']['data'] ?? null)) {
            Cache::put('fs_device_'.$device->cloud_id, $res['body']['data'] + ['fetched_at' => now()->toDateTimeString()], now()->addDays(7));

            return back()->with('success', 'Info mesin berhasil diambil dari Fingerspot.');
        }

        return back()->with('error', 'Gagal mengambil info mesin: '.($res['error'] ?? 'respons tidak dikenal'));
    }

    public function setTime(Request $request, Devices $device)
    {
        $tz = $request->input('timezone') ?: AdminSetting::get('timezone');

        return $this->asyncResult($device, $this->api->setTime($device->cloud_id, $tz), 'set_time', 'Sinkron waktu ('.$tz.')');
    }

    public function restart(Devices $device)
    {
        return $this->asyncResult($device, $this->api->restart($device->cloud_id), 'restart_device', 'Restart mesin');
    }

    public function getAllPin(Devices $device)
    {
        return $this->asyncResult($device, $this->api->getAllPin($device->cloud_id), 'get_all_pin', 'Ambil daftar PIN');
    }

    /**
     * Live check (AJAX): send a harmless get_all_pin and let the page wait for
     * the device to answer through the webhook. An answer means the device is online.
     */
    public function check(Devices $device)
    {
        $res = $this->api->getAllPin($device->cloud_id);

        return response()->json([
            'ok' => $res['ok'],
            'error' => $res['error'],
            'pending' => $res['ok'] ? self::pending($device, $res, 'get_all_pin', 'Cek koneksi mesin') : null,
        ]);
    }

    /** Polled by the page while waiting for a device reply. */
    public function reply(Request $request, Devices $device)
    {
        $data = $request->validate([
            'trans_id' => 'required|digits_between:1,12',
            'type' => 'nullable|string|max:40',
            'since' => 'required|integer',
        ]);
        $reply = FingerspotApi::findReply($device->cloud_id, $data['trans_id'], $data['type'] ?? null,
            Carbon::createFromTimestamp($data['since']));

        if ($reply) {
            $reply['summary'] = FingerspotApi::describeReply($reply);
            $reply['url'] = route('admin.webhooks.show', $reply['webhook_id']);
        }

        return response()->json(['received' => (bool) $reply, 'reply' => $reply]);
    }

    public static function pending(Devices $device, array $res, string $endpoint, string $label): array
    {
        return [
            'label' => $label,
            'trans_id' => $res['trans_id'],
            'type' => FingerspotApi::REPLY_TYPE[$endpoint] ?? null,
            'since' => now()->timestamp,
            'url' => route('admin.devices.reply', $device),
            'log_url' => $res['log_id'] ? route('admin.commands.show', $res['log_id']) : null,
        ];
    }

    public function getUserInfo(Request $request, Devices $device)
    {
        $request->validate(['pins' => 'required|array|min:1', 'pins.*' => 'required|string|max:20']);
        $sent = 0;
        $errors = [];
        $pending = [];
        foreach (array_slice($request->pins, 0, 50) as $pin) {
            $res = $this->api->getUserInfo($device->cloud_id, $pin);
            if ($res['ok']) {
                $sent++;
                $pending[] = self::pending($device, $res, 'get_userinfo', 'Info user PIN '.$pin);
            } else {
                $errors[] = $pin.': '.$res['error'];
            }
        }
        session()->flash('fs_pending', $pending);

        return back()->with($errors ? 'error' : 'success', $errors
            ? 'Sebagian gagal: '.implode('; ', $errors)
            : "Permintaan info {$sent} user dikirim. Hasil akan muncul setelah mesin merespons.");
    }

    public function importUser(Request $request, Devices $device)
    {
        $data = $request->validate([
            'pin' => 'required|integer',
            'name' => 'required|string|max:255',
        ]);
        $exists = Employee::where('client_id', $device->cloud_id)->where('pin', $data['pin'])->exists();
        if ($exists) {
            return back()->with('error', 'PIN '.$data['pin'].' sudah terdaftar sebagai karyawan.');
        }
        Employee::create(['client_id' => $device->cloud_id, 'pin' => $data['pin'], 'name' => $data['name']]);

        return back()->with('success', 'Karyawan '.$data['name'].' (PIN '.$data['pin'].') berhasil diimpor.');
    }

    protected function asyncResult(Devices $device, array $res, string $endpoint, string $label)
    {
        if ($res['ok']) {
            session()->flash('fs_pending', [self::pending($device, $res, $endpoint, $label)]);

            return back()->with('success', $label.': perintah terkirim ke Fingerspot.');
        }

        return back()->with('error', 'Gagal mengirim perintah: '.$res['error']);
    }

    protected function validated(Request $request, ?Devices $device = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'cloud_id' => ['required', 'string', 'max:50', Rule::unique('devices', 'cloud_id')->ignore($device?->id)],
            'thumbnail' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('thumbnail')) {
            // old files are kept: image paths can be shared between records
            $data['thumbnail'] = $request->file('thumbnail')->store('devices', 'public');
        } else {
            unset($data['thumbnail']);
        }

        return $data;
    }
}
