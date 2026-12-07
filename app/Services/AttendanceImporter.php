<?php

namespace App\Services;

use App\Models\AdminSetting;
use App\Models\Attendance;
use App\Models\Devices;
use App\Models\Employee;
use App\Models\Webhooks;
use Carbon\Carbon;

/**
 * Turns raw Fingerspot scan records into rows in `attendances`,
 * skipping duplicates (same cloud_id + pin + scan time).
 */
class AttendanceImporter
{
    public array $summary = ['total' => 0, 'created' => 0, 'duplicate' => 0, 'unknown_pin' => 0, 'invalid' => 0];

    public array $unknownPins = [];

    /** Per-record results (filled when $keepRows is true). */
    public array $rows = [];

    protected array $employees = [];

    protected array $seen = [];

    /**
     * @param  bool  $notify  send the app push notification for new scans
     * @param  bool  $dryRun  only classify, never write
     * @param  bool  $keepRows  remember each record's outcome for display
     */
    public function __construct(protected bool $notify = false, protected bool $dryRun = false, protected bool $keepRows = false)
    {
    }

    /**
     * @param  array  $record  keys: pin, scan|scan_date, verify, status_scan
     */
    public function import(string $cloudId, array $record): ?Attendance
    {
        $this->summary['total']++;

        $pin = $record['pin'] ?? null;
        $scan = $record['scan_date'] ?? $record['scan'] ?? null;
        $scanAt = null;
        try {
            $scanAt = $scan ? Carbon::parse($scan)->format('Y-m-d H:i:s') : null;
        } catch (\Throwable $e) {
        }

        $employee = ($pin !== null && $scanAt) ? $this->employee($cloudId, (string) $pin) : null;
        $result = $this->classify($cloudId, $pin, $scanAt, $employee);
        $this->summary[$result]++;

        if ($this->keepRows) {
            $this->rows[] = [
                'pin' => $pin, 'scan_at' => $scanAt ?? (string) $scan, 'employee' => $employee,
                'verify' => $record['verify'] ?? null, 'status_scan' => $record['status_scan'] ?? null, 'result' => $result,
            ];
        }

        if ($result !== 'created' || $this->dryRun) {
            return null;
        }

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'cloud_id' => $cloudId,
            'device_id' => $employee->device->id,
            'device_name' => $employee->device->name,
            'employee_name' => $employee->name,
            'pin' => $pin,
            'scan_at' => $scanAt,
            'scan_verify' => (string) ($record['verify'] ?? '1'),
            'scan_status' => (string) ($record['status_scan'] ?? '0'),
        ]);

        if ($this->notify) {
            try {
                $tz = AdminSetting::get('timezone_label', 'WITA');
                (new FirebaseService)->sendNotification(
                    strtoupper($employee->name).' SCAN '.strtoupper(FingerspotApi::statusLabel($attendance->scan_status)),
                    $employee->name.' melakukan scan pada waktu '.Carbon::parse($scanAt)->format('d F Y H:i').' '.strtolower($tz),
                    'all',
                    'android'
                );
            } catch (\Throwable $e) {
                logger()->warning('Admin sync notification failed: '.$e->getMessage());
            }
        }

        return $attendance;
    }

    /** @return string one of: created (= new), duplicate, unknown_pin, invalid */
    protected function classify(string $cloudId, $pin, ?string $scanAt, ?Employee $employee): string
    {
        if ($pin === null || ! $scanAt) {
            return 'invalid';
        }
        if (! $employee || ! $employee->device) {
            $this->unknownPins[(string) $pin] = true;

            return 'unknown_pin';
        }

        $key = $cloudId.'|'.$pin.'|'.$scanAt;
        if (isset($this->seen[$key])) {
            return 'duplicate';
        }
        $this->seen[$key] = true;

        $exists = Attendance::where('cloud_id', $cloudId)->where('pin', $pin)->where('scan_at', $scanAt)->exists();

        return $exists ? 'duplicate' : 'created';
    }

    /**
     * Re-process attlog webhooks that never became attendance rows
     * (e.g. the employee was registered after the scan happened).
     */
    public function fromWebhooks(?string $cloudId = null, ?string $from = null, ?string $to = null): array
    {
        $query = Webhooks::where('type_hit', 'attlog')->orderBy('id');
        if ($cloudId) {
            $query->where('cloud_id', $cloudId);
        }
        if ($from) {
            $query->where('created_at', '>=', Carbon::parse($from)->subDay()->startOfDay());
        }
        if ($to) {
            $query->where('created_at', '<=', Carbon::parse($to)->addDay()->endOfDay());
        }

        $query->chunk(500, function ($rows) {
            foreach ($rows as $row) {
                $payload = json_decode($row->data, true);
                if (! is_array($payload) || ! isset($payload['data']) || ! is_array($payload['data'])) {
                    $this->summary['total']++;
                    $this->summary['invalid']++;

                    continue;
                }
                $this->import($row->cloud_id, $payload['data']);
            }
        });

        return $this->summary;
    }

    protected function employee(string $cloudId, string $pin): ?Employee
    {
        $key = $cloudId.'|'.$pin;
        if (! array_key_exists($key, $this->employees)) {
            $this->employees[$key] = Employee::with('device')
                ->where('client_id', $cloudId)
                ->where('pin', $pin)
                ->first();
        }

        return $this->employees[$key];
    }

    public static function deviceExists(string $cloudId): bool
    {
        return Devices::where('cloud_id', $cloudId)->exists();
    }
}
