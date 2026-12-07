<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\Devices;
use App\Services\AttendanceImporter;
use App\Services\FingerspotApi;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

/**
 * Pull attendance straight from the Fingerspot cloud (get_attlog) for a date
 * range and put it into the system. get_attlog allows max 2 days per call and
 * max 60 days back, so the range is split automatically.
 */
class SyncController extends Controller
{
    public const MAX_DAYS_BACK = 60;

    public function index(Request $request)
    {
        return view('admin.sync.index', $this->formData($request) + ['result' => null]);
    }

    public function run(Request $request, FingerspotApi $api)
    {
        $tz = AdminSetting::get('timezone');
        $today = Carbon::now($tz)->startOfDay();
        $oldest = $today->copy()->subDays(self::MAX_DAYS_BACK);

        $data = $request->validate([
            'device_id' => 'required|exists:devices,id',
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'mode' => 'required|in:import,preview',
        ], [], ['start_date' => 'tanggal awal', 'end_date' => 'tanggal akhir']);

        $device = Devices::findOrFail($data['device_id']);
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date'])->min($today);
        $notes = [];
        if ($start->lt($oldest)) {
            $notes[] = 'Fingerspot hanya menyimpan log '.self::MAX_DAYS_BACK.' hari ke belakang, jadi tanggal awal disesuaikan ke '.$oldest->format('d/m/Y').'.';
            $start = $oldest->copy();
        }
        if ($start->gt($end)) {
            return back()->withInput()->with('error', 'Rentang tanggal di luar data yang tersedia di Fingerspot.');
        }

        @set_time_limit(600);
        $preview = $data['mode'] === 'preview';
        $importer = new AttendanceImporter(! $preview && $request->boolean('notify'), $preview, true);
        $failures = [];
        $calls = 0;

        foreach (CarbonPeriod::create($start, '2 days', $end) as $chunkStart) {
            $chunkEnd = $chunkStart->copy()->addDay()->min($end);
            $res = $api->getAttlog($device->cloud_id, $chunkStart->toDateString(), $chunkEnd->toDateString());
            $calls++;
            if (! $res['ok']) {
                $failures[] = $chunkStart->format('d/m').'–'.$chunkEnd->format('d/m').': '.$res['error'];

                continue;
            }
            foreach ((array) ($res['body']['data'] ?? []) as $record) {
                if (is_array($record)) {
                    $importer->import($device->cloud_id, $record);
                }
            }
        }

        $rows = collect($importer->rows)->sortByDesc('scan_at')->values();

        $result = [
            'device' => $device,
            'preview' => $preview,
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'calls' => $calls,
            'summary' => $importer->summary,
            'unknown_pins' => array_keys($importer->unknownPins),
            'failures' => $failures,
            'notes' => $notes,
            'rows' => $rows,
            'per_day' => $rows->groupBy(fn ($r) => substr($r['scan_at'], 0, 10))->map->count()->sortKeys(),
        ];

        return view('admin.sync.index', $this->formData($request) + ['result' => $result]);
    }

    protected function formData(Request $request): array
    {
        $today = Carbon::now(AdminSetting::get('timezone'))->startOfDay();

        return [
            'devices' => Devices::orderBy('name')->get(),
            'today' => $today->toDateString(),
            'oldest' => $today->copy()->subDays(self::MAX_DAYS_BACK)->toDateString(),
            'defaults' => [
                'device_id' => $request->input('device_id', Devices::orderBy('name')->value('id')),
                'start_date' => $request->input('start_date', $today->copy()->subDay()->toDateString()),
                'end_date' => $request->input('end_date', $today->toDateString()),
            ],
        ];
    }
}
