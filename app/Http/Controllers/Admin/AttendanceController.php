<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\Attendance;
use App\Models\Devices;
use App\Models\Employee;
use App\Services\AttendanceImporter;
use App\Services\FingerspotApi;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $attendances = $this->query($request, $from, $to)->paginate(50)->withQueryString();
        $employees = Employee::orderBy('name')->get(['id', 'name', 'pin']);
        $devices = Devices::orderBy('name')->get();

        return view('admin.attendances.index', compact('attendances', 'employees', 'devices', 'from', 'to'));
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = $this->query($request, $from, $to)->get();
        $filename = "absensi_{$from}_sd_{$to}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Jam', 'Nama', 'PIN', 'Status', 'Verifikasi', 'Mesin', 'Cloud ID']);
            foreach ($rows as $r) {
                $t = Carbon::parse($r->scan_at);
                fputcsv($out, [$t->toDateString(), $t->format('H:i:s'), $r->employee_name, $r->pin,
                    FingerspotApi::statusLabel($r->scan_status), FingerspotApi::verifyLabel($r->scan_verify), $r->device_name, $r->cloud_id]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create()
    {
        return view('admin.attendances.form', [
            'attendance' => new Attendance(['scan_at' => Carbon::now(AdminSetting::get('timezone'))->format('Y-m-d H:i'), 'scan_status' => '0', 'scan_verify' => '1']),
            'employees' => Employee::with('device')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Attendance::create($data);

        return redirect()->route('admin.attendances.index', ['from' => substr($data['scan_at'], 0, 10), 'to' => substr($data['scan_at'], 0, 10)])
            ->with('success', 'Data absensi ditambahkan.');
    }

    public function edit(Attendance $attendance)
    {
        return view('admin.attendances.form', [
            'attendance' => $attendance,
            'employees' => Employee::with('device')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Attendance $attendance)
    {
        $data = $this->validated($request);
        $attendance->update($data);
        $day = substr($data['scan_at'], 0, 10);

        return redirect()->route('admin.attendances.index', ['from' => $day, 'to' => $day])
            ->with('success', 'Data absensi diperbarui.');
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return back()->with('success', 'Data absensi dihapus.');
    }

    /** Re-run stored attlog webhooks into attendances (for scans of PINs registered later). */
    public function reprocess(Request $request)
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);
        @set_time_limit(300);
        $s = (new AttendanceImporter(false))->fromWebhooks(null, $request->from, $request->to);

        return back()->with('success', "Proses ulang webhook selesai. {$s['total']} log dibaca: {$s['created']} absensi baru, {$s['duplicate']} sudah ada, {$s['unknown_pin']} PIN belum terdaftar.");
    }

    protected function range(Request $request): array
    {
        $today = Carbon::now(AdminSetting::get('timezone'))->toDateString();
        $from = $request->input('from') ?: $today;
        $to = $request->input('to') ?: $from;
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    protected function query(Request $request, string $from, string $to)
    {
        $q = Attendance::query()
            ->whereBetween('scan_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->orderByDesc('scan_at');
        foreach (['employee_id', 'cloud_id', 'scan_status', 'scan_verify'] as $f) {
            if ($request->filled($f)) {
                $q->where($f, $request->input($f));
            }
        }

        return $q;
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'scan_at' => 'required|date',
            'scan_status' => 'required|in:'.implode(',', array_keys(FingerspotApi::STATUS)),
            'scan_verify' => 'required|in:'.implode(',', array_keys(FingerspotApi::VERIFY)),
        ]);
        $employee = Employee::with('device')->findOrFail($data['employee_id']);
        if (! $employee->device) {
            abort(back()->withInput()->with('error', 'Mesin untuk karyawan ini tidak ditemukan.'));
        }

        return [
            'employee_id' => $employee->id,
            'device_id' => $employee->device->id,
            'cloud_id' => $employee->client_id,
            'device_name' => $employee->device->name,
            'employee_name' => $employee->name,
            'pin' => $employee->pin,
            'scan_at' => Carbon::parse($data['scan_at'])->format('Y-m-d H:i:s'),
            'scan_status' => $data['scan_status'],
            'scan_verify' => $data['scan_verify'],
        ];
    }
}
