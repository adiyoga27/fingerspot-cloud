<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\Attendance;
use App\Models\Devices;
use App\Models\Employee;
use App\Models\Webhooks;
use App\Services\FingerspotApi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function __construct(protected FingerspotApi $api)
    {
    }

    public function index(Request $request)
    {
        $query = Employee::with('device')->orderBy('client_id')->orderBy('pin');
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('pin', $q));
        }
        if ($request->filled('cloud_id')) {
            $query->where('client_id', $request->cloud_id);
        }

        $employees = $query->paginate(25)->withQueryString();
        $today = Carbon::now(AdminSetting::get('timezone'))->toDateString();
        $lastScans = Attendance::selectRaw('employee_id, MAX(scan_at) last_scan')
            ->whereIn('employee_id', $employees->pluck('id'))->groupBy('employee_id')->pluck('last_scan', 'employee_id');
        $devices = Devices::orderBy('name')->get();

        return view('admin.employees.index', compact('employees', 'lastScans', 'devices', 'today'));
    }

    public function create(Request $request)
    {
        $employee = new Employee([
            'client_id' => $request->input('cloud_id', Devices::value('cloud_id')),
            'pin' => $request->input('pin'),
            'name' => $request->input('name'),
        ]);

        return view('admin.employees.form', ['employee' => $employee, 'devices' => Devices::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $employee = Employee::create($data);

        if ($request->boolean('push_to_device')) {
            $res = $this->api->setUserInfo($employee->client_id, ['pin' => $employee->pin, 'name' => $employee->name]);
            if (! $res['ok']) {
                return redirect()->route('admin.employees.show', $employee)
                    ->with('error', 'Karyawan disimpan, tetapi gagal dikirim ke mesin: '.$res['error']);
            }
        }

        return redirect()->route('admin.employees.show', $employee)->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function show(Request $request, Employee $employee)
    {
        $employee->load('device');
        $month = $request->input('month', Carbon::now(AdminSetting::get('timezone'))->format('Y-m'));
        $start = Carbon::parse($month.'-01');
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('scan_at', [$start->toDateString().' 00:00:00', $start->copy()->endOfMonth()->toDateString().' 23:59:59'])
            ->orderByDesc('scan_at')->get();

        $deviceInfo = null;
        $webhook = Webhooks::where('cloud_id', $employee->client_id)->where('type_hit', 'get_userinfo')
            ->where('data', 'like', '%"pin":"'.$employee->pin.'"%')->latest('id')->first();
        if ($webhook) {
            $deviceInfo = json_decode($webhook->data, true)['data'] ?? null;
            if (is_array($deviceInfo)) {
                unset($deviceInfo['template']);
                $deviceInfo['received_at'] = $webhook->created_at;
            }
        }

        return view('admin.employees.show', compact('employee', 'attendances', 'month', 'deviceInfo'));
    }

    public function edit(Employee $employee)
    {
        return view('admin.employees.form', ['employee' => $employee, 'devices' => Devices::orderBy('name')->get()]);
    }

    public function update(Request $request, Employee $employee)
    {
        $data = $this->validated($request, $employee);
        $employee->update($data);

        if ($request->boolean('sync_attendance_name')) {
            Attendance::where('employee_id', $employee->id)->update(['employee_name' => $employee->name]);
        }

        if ($request->boolean('push_to_device')) {
            $res = $this->api->setUserInfo($employee->client_id, ['pin' => $employee->pin, 'name' => $employee->name]);
            if (! $res['ok']) {
                return redirect()->route('admin.employees.show', $employee)
                    ->with('error', 'Data disimpan, tetapi gagal dikirim ke mesin: '.$res['error']);
            }
        }

        return redirect()->route('admin.employees.show', $employee)->with('success', 'Data karyawan diperbarui.');
    }

    public function destroy(Employee $employee)
    {
        if (Attendance::where('employee_id', $employee->id)->exists()) {
            return back()->with('error', 'Karyawan tidak bisa dihapus karena memiliki riwayat absensi. Hapus absensinya dulu atau biarkan datanya.');
        }
        $employee->delete();

        return redirect()->route('admin.employees.index')->with('success', 'Karyawan dihapus.');
    }

    // ---- Device commands ----

    public function push(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'privilege' => 'nullable|in:1,2,3,14',
            'password' => 'nullable|string|max:8',
            'rfid' => 'nullable|string|max:20',
        ]);
        $res = $this->api->setUserInfo($employee->client_id, ['pin' => $employee->pin, 'name' => $employee->name] + array_filter($data));

        return $this->result($employee, $res, 'set_userinfo', 'Kirim data karyawan ke mesin');
    }

    public function fetch(Employee $employee)
    {
        return $this->result($employee, $this->api->getUserInfo($employee->client_id, (string) $employee->pin), 'get_userinfo', 'Ambil info user dari mesin');
    }

    public function removeFromDevice(Employee $employee)
    {
        return $this->result($employee, $this->api->deleteUserInfo($employee->client_id, (string) $employee->pin), 'delete_userinfo', 'Hapus user dari mesin');
    }

    public function registerOnline(Request $request, Employee $employee)
    {
        $data = $request->validate(['verification' => 'required|string|max:5']);

        return $this->result($employee,
            $this->api->registerOnline($employee->client_id, (string) $employee->pin, $data['verification']),
            'reg_online', 'Registrasi online (minta karyawan scan di mesin sekarang)'
        );
    }

    protected function result(Employee $employee, array $res, string $endpoint, string $label)
    {
        if ($res['ok'] && $employee->device) {
            session()->flash('fs_pending', [DeviceController::pending($employee->device, $res, $endpoint, $label)]);
        }

        return back()->with($res['ok'] ? 'success' : 'error', $res['ok']
            ? $label.': perintah terkirim ke Fingerspot.'
            : 'Gagal mengirim perintah: '.$res['error']);
    }

    protected function validated(Request $request, ?Employee $employee = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'client_id' => 'required|string|exists:devices,cloud_id',
            'pin' => ['required', 'integer', 'min:1',
                Rule::unique('employees', 'pin')->where('client_id', $request->client_id)->ignore($employee?->id)],
            'avatar' => 'nullable|image|max:2048',
        ], [], ['client_id' => 'mesin']);

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('employees', 'public');
        } else {
            unset($data['avatar']);
        }

        return $data;
    }
}
