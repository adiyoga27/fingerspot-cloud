<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\Devices;
use App\Services\FingerspotApi;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $settings = AdminSetting::allValues();
        $tokenSource = AdminSetting::get('fingerspot_api_token') ? 'panel' : (env('FINGERSPOT_API_KEY') ? '.env' : 'bawaan kode');
        $maskedToken = self::mask(AdminSetting::apiToken());

        return view('admin.settings.edit', compact('settings', 'tokenSource', 'maskedToken'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:100',
            'fingerspot_api_token' => 'nullable|string|max:200',
            'timezone' => 'required|timezone',
            'timezone_label' => 'required|string|max:10',
            'work_start' => 'required|date_format:H:i',
            'work_end' => 'required|date_format:H:i',
            'late_tolerance' => 'required|integer|min:0|max:240',
            'work_days' => 'required|array|min:1',
            'work_days.*' => 'integer|between:1,7',
        ]);
        $data['work_days'] = implode(',', $data['work_days']);
        if (empty($data['fingerspot_api_token'])) {
            unset($data['fingerspot_api_token']);
        }
        if ($request->boolean('reset_token')) {
            $data['fingerspot_api_token'] = null;
        }

        AdminSetting::put($data);

        return back()->with('success', 'Pengaturan disimpan.');
    }

    public function test(FingerspotApi $api)
    {
        $device = Devices::first();
        if (! $device) {
            return back()->with('error', 'Tambahkan mesin dulu untuk menguji koneksi.');
        }
        $res = $api->getDevice($device->cloud_id);

        return back()->with($res['ok'] ? 'success' : 'error', $res['ok']
            ? 'Koneksi ke Fingerspot berhasil. Mesin: '.($res['body']['data']['device_name'] ?? $device->cloud_id)
            : 'Koneksi gagal: '.$res['error']);
    }

    public static function mask(?string $token): string
    {
        if (! $token) {
            return '-';
        }

        return substr($token, 0, 3).str_repeat('•', max(4, strlen($token) - 6)).substr($token, -3);
    }
}
