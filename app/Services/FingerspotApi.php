<?php

namespace App\Services;

use App\Models\AdminSetting;
use App\Models\Tran;
use Illuminate\Support\Facades\Http;

/**
 * Client for https://developer.fingerspot.io used by the admin panel.
 *
 * Sync endpoints (get_attlog, get_device) return data directly.
 * Async endpoints only return {"success":true,"trans_id":"..."}; the real result
 * is pushed by Fingerspot to the device webhook (POST /api/webhook) and stored in
 * the `webhooks` table by the production FingerspotController.
 */
class FingerspotApi
{
    public const BASE_URL = 'https://developer.fingerspot.io/api/';

    public const VERIFY = [
        '1' => 'Sidik Jari', '2' => 'Password', '3' => 'Kartu', '4' => 'Wajah', '5' => 'GPS', '6' => 'Vena',
    ];

    public const STATUS = [
        '0' => 'Masuk', '1' => 'Pulang', '2' => 'Istirahat', '3' => 'Kembali Istirahat',
        '4' => 'Lembur', '5' => 'Pulang Lembur', '6' => 'Rapat', '7' => 'Pulang Rapat',
    ];

    /** Webhook `type` the device sends back for each async endpoint. */
    public const REPLY_TYPE = [
        'get_all_pin' => 'get_userid_list', 'get_userinfo' => 'get_userinfo', 'set_userinfo' => 'set_userinfo',
        'delete_userinfo' => 'delete_userinfo', 'reg_online' => 'register_online', 'set_time' => 'set_time',
        'restart_device' => 'restart_device',
    ];

    /**
     * Find the device's webhook reply to a command.
     * Exact match on trans_id first; otherwise the first reply of the expected
     * type from the same device after the command was sent.
     */
    public static function findReply(string $cloudId, string $transId, ?string $type, \Carbon\Carbon $since): ?array
    {
        $base = \App\Models\Webhooks::where('cloud_id', $cloudId)->where('created_at', '>=', $since->copy()->subSeconds(5));

        $hit = (clone $base)->where('type_hit', '!=', 'attlog')
            ->where('data', 'REGEXP', '"trans_id":"?'.preg_quote($transId).'"?[,}]')
            ->orderBy('id')->first();
        $exact = (bool) $hit;

        if (! $hit && $type) {
            $hit = (clone $base)->where('type_hit', $type)->orderBy('id')->first();
        }
        if (! $hit) {
            return null;
        }

        $payload = json_decode($hit->data, true) ?: [];

        return [
            'webhook_id' => $hit->id,
            'type' => $hit->type_hit,
            'exact' => $exact,
            'received_at' => (string) $hit->created_at,
            'data' => $payload['data'] ?? null,
        ];
    }

    /** Short human-readable summary of a webhook reply. */
    public static function describeReply(?array $reply): string
    {
        if (! $reply) {
            return '';
        }
        $d = $reply['data'];

        return match ($reply['type']) {
            'get_userid_list' => 'Mesin online. '.($d['total'] ?? count($d['pin_arr'] ?? [])).' user terdaftar di mesin.',
            'get_userinfo' => 'PIN '.($d['pin'] ?? '?').' di mesin: '.($d['name'] ?? '-').' · sidik jari '.($d['finger'] ?? 0)
                .' · wajah '.($d['face'] ?? 0).' · kartu '.($d['rfid'] ?? 0),
            default => 'Balasan '.$reply['type'].': '.(is_array($d) ? (isset($d['status']) ? $d['status'] : json_encode($d)) : (string) $d),
        };
    }

    public static function verifyLabel($code): string
    {
        return self::VERIFY[(string) $code] ?? 'Lainnya ('.$code.')';
    }

    public static function statusLabel($code): string
    {
        return self::STATUS[(string) $code] ?? 'Absensi ('.$code.')';
    }

    /**
     * The webhooks.trans_id column is a signed INT, so keep ids below 2^31.
     */
    public static function newTransId(): string
    {
        return (string) random_int(100000000, 2000000000);
    }

    /**
     * @return array{ok: bool, trans_id: string, status: int|null, body: mixed, error: string|null, log_id: int|null}
     */
    public function call(string $endpoint, array $payload, ?string $title = null): array
    {
        $transId = $payload['trans_id'] ?? self::newTransId();
        $payload = ['trans_id' => (string) $transId] + $payload;

        $status = null;
        $body = null;
        $error = null;

        try {
            $response = Http::timeout(60)
                ->acceptJson()
                ->withToken(AdminSetting::apiToken())
                ->post(self::BASE_URL.$endpoint, $payload);
            $status = $response->status();
            $body = $response->json() ?? $response->body();
            if (! $response->successful()) {
                $error = 'HTTP '.$status;
            } elseif (is_array($body) && array_key_exists('success', $body) && ! $body['success']) {
                $error = $body['message'] ?? 'Fingerspot menolak permintaan';
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $logId = null;
        try {
            $log = Tran::create([
                'title' => $title ?? ('Admin: '.$endpoint),
                'hits' => json_encode(['endpoint' => $endpoint] + $payload),
                'results' => json_encode(['http_status' => $status, 'error' => $error, 'body' => $body]),
            ]);
            $logId = $log->id;
        } catch (\Throwable $e) {
            // logging must never break the action
        }

        return [
            'ok' => $error === null,
            'trans_id' => (string) $transId,
            'status' => $status,
            'body' => $body,
            'error' => $error,
            'log_id' => $logId,
        ];
    }

    // ---- Sync endpoints ----

    public function getDevice(string $cloudId): array
    {
        return $this->call('get_device', ['cloud_id' => $cloudId], 'Admin: get_device');
    }

    /** Max 2 days per request (inclusive), max 60 days back. */
    public function getAttlog(string $cloudId, string $start, string $end): array
    {
        return $this->call('get_attlog', [
            'cloud_id' => $cloudId, 'start_date' => $start, 'end_date' => $end,
        ], 'Admin: get_attlog');
    }

    // ---- Async endpoints (results arrive through the webhook) ----

    public function getAllPin(string $cloudId): array
    {
        return $this->call('get_all_pin', ['cloud_id' => $cloudId], 'Admin: get_all_pin');
    }

    public function getUserInfo(string $cloudId, string $pin): array
    {
        return $this->call('get_userinfo', ['cloud_id' => $cloudId, 'pin' => $pin], 'Admin: get_userinfo');
    }

    public function setUserInfo(string $cloudId, array $data): array
    {
        $user = [
            'pin' => (string) $data['pin'],
            'name' => (string) $data['name'],
            'privilege' => (string) ($data['privilege'] ?? '1'),
            'password' => (string) ($data['password'] ?? ''),
            'rfid' => (string) ($data['rfid'] ?? ''),
            'template' => (string) ($data['template'] ?? ''),
        ];

        return $this->call('set_userinfo', ['cloud_id' => $cloudId, 'data' => $user], 'Admin: set_userinfo');
    }

    public function deleteUserInfo(string $cloudId, string $pin): array
    {
        return $this->call('delete_userinfo', ['cloud_id' => $cloudId, 'pin' => $pin], 'Admin: delete_userinfo');
    }

    /** verification: 0-9 = finger index, 12 = face, 14 = card (depends on device). */
    public function registerOnline(string $cloudId, string $pin, string $verification): array
    {
        return $this->call('reg_online', [
            'cloud_id' => $cloudId, 'pin' => $pin, 'verification' => $verification,
        ], 'Admin: reg_online');
    }

    public function setTime(string $cloudId, string $timezone): array
    {
        return $this->call('set_time', ['cloud_id' => $cloudId, 'timezone' => $timezone], 'Admin: set_time');
    }

    public function restart(string $cloudId): array
    {
        return $this->call('restart_device', ['cloud_id' => $cloudId], 'Admin: restart_device');
    }
}
