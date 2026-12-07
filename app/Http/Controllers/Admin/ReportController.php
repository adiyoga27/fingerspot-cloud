<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\Attendance;
use App\Models\Devices;
use App\Models\Employee;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    /**
     * Daily recap: one row per employee per day, with first IN and last OUT.
     */
    public function daily(Request $request)
    {
        $tz = AdminSetting::get('timezone');
        $today = Carbon::now($tz)->toDateString();
        $from = $request->input('from') ?: $today;
        $to = $request->input('to') ?: $from;
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        if (Carbon::parse($from)->diffInDays(Carbon::parse($to)) > 92) {
            $to = Carbon::parse($from)->addDays(92)->toDateString();
        }

        $employees = $this->employees($request);
        $rows = $this->buildDaily($employees, $from, $to, $request->boolean('only_workdays', true));

        if ($request->filled('status')) {
            $rows = $rows->where('status', $request->status)->values();
        }

        if ($request->input('export') === 'csv') {
            return $this->csv("rekap_harian_{$from}_sd_{$to}.csv",
                ['Tanggal', 'Hari', 'Nama', 'PIN', 'Masuk', 'Pulang', 'Durasi (jam)', 'Telat (menit)', 'Status', 'Jumlah Scan'],
                $rows->map(fn ($r) => [$r->date, $r->day, $r->employee->name, $r->employee->pin, $r->in, $r->out,
                    $r->minutes !== null ? round($r->minutes / 60, 2) : '', $r->late ?: '', $r->status, $r->scans]));
        }

        $summary = $rows->countBy('status');
        $devices = Devices::orderBy('name')->get();
        $allEmployees = Employee::orderBy('name')->get();

        return view('admin.reports.daily', compact('rows', 'from', 'to', 'summary', 'devices', 'allEmployees'));
    }

    /**
     * Monthly recap per employee.
     */
    public function monthly(Request $request)
    {
        $tz = AdminSetting::get('timezone');
        $month = $request->input('month', Carbon::now($tz)->format('Y-m'));
        $start = Carbon::parse($month.'-01');
        $end = $start->copy()->endOfMonth();
        $today = Carbon::now($tz)->toDateString();
        $endForCount = $end->toDateString() > $today ? $today : $end->toDateString();

        $employees = $this->employees($request);
        $daily = $endForCount >= $start->toDateString()
            ? $this->buildDaily($employees, $start->toDateString(), $endForCount, true)
            : collect();
        $workdays = $this->workdayCount($start->toDateString(), $endForCount);

        $rows = $employees->map(function ($e) use ($daily, $workdays) {
            $mine = $daily->where('employee.id', $e->id);
            $present = $mine->whereNotIn('status', ['Tidak Hadir'])->count();

            return (object) [
                'employee' => $e,
                'workdays' => $workdays,
                'present' => $present,
                'absent' => $mine->where('status', 'Tidak Hadir')->count(),
                'late' => $mine->filter(fn ($r) => $r->late > 0)->count(),
                'late_minutes' => $mine->sum('late'),
                'no_out' => $mine->where('status', 'Tidak Scan Pulang')->count(),
                'early' => $mine->where('early', true)->count(),
                'hours' => round($mine->sum('minutes') / 60, 1),
                'rate' => $workdays ? round($present / $workdays * 100) : 0,
            ];
        });

        if ($request->input('export') === 'csv') {
            return $this->csv("rekap_bulanan_{$month}.csv",
                ['Nama', 'PIN', 'Hari Kerja', 'Hadir', 'Tidak Hadir', 'Terlambat (hari)', 'Total Telat (menit)', 'Pulang Cepat', 'Tidak Scan Pulang', 'Total Jam', 'Kehadiran %'],
                $rows->map(fn ($r) => [$r->employee->name, $r->employee->pin, $r->workdays, $r->present, $r->absent, $r->late,
                    $r->late_minutes, $r->early, $r->no_out, $r->hours, $r->rate]));
        }

        $devices = Devices::orderBy('name')->get();

        return view('admin.reports.monthly', compact('rows', 'month', 'workdays', 'devices'));
    }

    /** Calendar view for one employee in a month. */
    public function employee(Request $request, Employee $employee)
    {
        $tz = AdminSetting::get('timezone');
        $month = $request->input('month', Carbon::now($tz)->format('Y-m'));
        $start = Carbon::parse($month.'-01');
        $rows = $this->buildDaily(collect([$employee]), $start->toDateString(), $start->copy()->endOfMonth()->toDateString(), false);

        return view('admin.reports.employee', compact('employee', 'rows', 'month'));
    }

    // ---------------------------------------------------------------------

    protected function employees(Request $request): Collection
    {
        $q = Employee::orderBy('name');
        if ($request->filled('cloud_id')) {
            $q->where('client_id', $request->cloud_id);
        }
        if ($request->filled('employee_id')) {
            $q->where('id', $request->employee_id);
        }

        return $q->get();
    }

    protected function workdayCount(string $from, string $to): int
    {
        if ($to < $from) {
            return 0;
        }
        $days = AdminSetting::workDays();

        return collect(CarbonPeriod::create($from, $to))->filter(fn ($d) => in_array($d->dayOfWeekIso, $days))->count();
    }

    protected function buildDaily(Collection $employees, string $from, string $to, bool $onlyWorkdays): Collection
    {
        $tz = AdminSetting::get('timezone');
        $today = Carbon::now($tz)->toDateString();
        $workDays = AdminSetting::workDays();
        $workStart = AdminSetting::get('work_start', '08:00');
        $workEnd = AdminSetting::get('work_end', '17:00');
        $tolerance = (int) AdminSetting::get('late_tolerance', 0);

        $scans = Attendance::whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('scan_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->orderBy('scan_at')->get(['employee_id', 'scan_at', 'scan_status'])
            ->groupBy(fn ($a) => $a->employee_id.'|'.substr($a->scan_at, 0, 10));

        $rows = collect();
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $date = $day->toDateString();
            $isWorkday = in_array($day->dayOfWeekIso, $workDays);
            foreach ($employees as $e) {
                $list = $scans->get($e->id.'|'.$date, collect());
                if (! $isWorkday && $onlyWorkdays && $list->isEmpty()) {
                    continue;
                }
                $in = $list->firstWhere('scan_status', '0') ?? $list->first();
                $out = $list->where('scan_status', '1')->last();
                if ($out && $in && $out->scan_at <= $in->scan_at) {
                    $out = null;
                }

                $inTime = $in ? substr($in->scan_at, 11, 5) : null;
                $outTime = $out ? substr($out->scan_at, 11, 5) : null;
                $late = 0;
                $early = false;
                $minutes = null;
                if ($inTime && $isWorkday) {
                    $diff = Carbon::parse($date.' '.$workStart)->addMinutes($tolerance)->diffInMinutes(Carbon::parse($in->scan_at), false);
                    $late = $diff > 0 ? (int) $diff : 0;
                }
                if ($outTime && $isWorkday) {
                    $early = $outTime < $workEnd;
                }
                if ($in && $out) {
                    $minutes = (int) Carbon::parse($in->scan_at)->diffInMinutes(Carbon::parse($out->scan_at));
                }

                if ($list->isEmpty()) {
                    $status = $date > $today ? 'Belum' : ($isWorkday ? 'Tidak Hadir' : 'Libur');
                } elseif (! $out) {
                    $status = $date === $today ? 'Sedang Bekerja' : 'Tidak Scan Pulang';
                } else {
                    $status = $late > 0 ? 'Terlambat' : 'Hadir';
                }

                $rows->push((object) [
                    'date' => $date,
                    'day' => $day->locale('id')->dayName,
                    'workday' => $isWorkday,
                    'employee' => $e,
                    'in' => $inTime,
                    'out' => $outTime,
                    'minutes' => $minutes,
                    'late' => $late,
                    'early' => $early,
                    'status' => $status,
                    'scans' => $list->count(),
                ]);
            }
        }

        return $rows;
    }

    protected function csv(string $filename, array $header, Collection $rows)
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
