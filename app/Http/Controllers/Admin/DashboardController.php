<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\Attendance;
use App\Models\Devices;
use App\Models\Employee;
use App\Models\Webhooks;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::now(AdminSetting::get('timezone'))->toDateString();
        $employeeCount = Employee::count();

        $presentToday = Attendance::whereDate('scan_at', $today)->distinct('employee_id')->count('employee_id');

        $stats = [
            'employees' => $employeeCount,
            'devices' => Devices::count(),
            'present_today' => $presentToday,
            'absent_today' => max(0, $employeeCount - $presentToday),
            'scans_today' => Attendance::whereDate('scan_at', $today)->count(),
            'scans_total' => Attendance::count(),
            'last_webhook' => Webhooks::latest('id')->value('created_at'),
        ];

        // Last 14 days: unique employees present + total scans per day
        $from = Carbon::parse($today)->subDays(13);
        $rows = Attendance::selectRaw('DATE(scan_at) d, COUNT(*) scans, COUNT(DISTINCT employee_id) people')
            ->whereBetween('scan_at', [$from->toDateString().' 00:00:00', $today.' 23:59:59'])
            ->groupBy('d')->get()->keyBy('d');
        $chart = ['labels' => [], 'people' => [], 'scans' => []];
        foreach (CarbonPeriod::create($from, $today) as $day) {
            $key = $day->toDateString();
            $chart['labels'][] = $day->translatedFormat('d M');
            $chart['people'][] = (int) ($rows[$key]->people ?? 0);
            $chart['scans'][] = (int) ($rows[$key]->scans ?? 0);
        }

        // Today's board per employee
        $todayScans = Attendance::whereDate('scan_at', $today)->orderBy('scan_at')->get()->groupBy('employee_id');
        $board = Employee::orderBy('name')->get()->map(function ($e) use ($todayScans) {
            $scans = $todayScans->get($e->id, collect());
            $in = $scans->firstWhere('scan_status', '0') ?? $scans->first();
            $out = $scans->where('scan_status', '1')->last();

            return (object) [
                'employee' => $e,
                'in' => $in?->scan_at,
                'out' => $out?->scan_at,
                'count' => $scans->count(),
            ];
        });

        $recent = Attendance::latest('scan_at')->take(8)->get();

        $devices = Devices::orderBy('name')->get()->each(function ($d) {
            $d->last_hit = Webhooks::where('cloud_id', $d->cloud_id)->max('created_at');
        });
        $staleDevices = $devices->filter(fn ($d) => ! $d->last_hit || Carbon::parse($d->last_hit)->lt(now()->subDay()));

        return view('admin.dashboard', compact('stats', 'chart', 'board', 'recent', 'today', 'devices', 'staleDevices'));
    }
}
