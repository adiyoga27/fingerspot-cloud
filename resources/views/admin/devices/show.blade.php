@extends('admin.layouts.app')
@section('title', $device->name)
@php
  $tz = \App\Models\AdminSetting::get('timezone');
  $today = \Carbon\Carbon::now($tz);
  $onDeviceNotDb = array_values(array_diff($devicePins, $dbPins));
  $inDbNotDevice = $pinWebhook ? array_values(array_diff($dbPins, $devicePins)) : [];
@endphp
@section('content')
<div class="page-head">
  <div>
    <div class="crumbs"><a href="{{ route('admin.devices.index') }}">Mesin</a> / {{ $device->name }}</div>
    <h1>{{ $device->name }}</h1>
    <p><span class="mono">{{ $device->cloud_id }}</span> · @include('admin.partials.device-health', ['device' => $device])</p>
  </div>
  <div class="btns" data-reload-on-reply>
    <button class="btn btn-primary" data-check-device="{{ route('admin.devices.check', $device) }}" title="Kirim perintah ringan dan tunggu mesin menjawab">@include('admin.partials.icon', ['name' => 'refresh']) Cek mesin sekarang</button>
    <a href="{{ route('admin.devices.edit', $device) }}" class="btn">@include('admin.partials.icon', ['name' => 'edit']) Ubah</a>
    <form method="POST" action="{{ route('admin.devices.destroy', $device) }}" class="inline" data-confirm="Hapus mesin ini?">@csrf @method('DELETE')
      <button class="btn btn-danger">@include('admin.partials.icon', ['name' => 'trash'])</button></form>
  </div>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card-h"><div><h2>Info di cloud Fingerspot</h2><p>Data akun di portal (get_device). Status online mesin dicek lewat tombol <b>Cek mesin sekarang</b>.</p></div>
      <form method="POST" action="{{ route('admin.devices.info', $device) }}">@csrf
        <button class="btn btn-sm" data-loading="Mengambil…">@include('admin.partials.icon', ['name' => 'refresh']) Ambil info</button></form>
    </div>
    <div class="card-b">
      @if ($info)
        <dl class="dl">
          <dt>Nama di portal</dt><dd>{{ $info['device_name'] ?? '-' }}</dd>
          <dt>Webhook URL</dt><dd class="mono">{{ $info['webhook_url'] ?? '-' }}
            @if (($info['webhook_url'] ?? '') && ! str_contains($info['webhook_url'], request()->getHost()))
              <br><span class="badge b-warn">Tidak mengarah ke server ini</span>
            @endif</dd>
          <dt>Terdaftar</dt><dd>{{ $info['created_at'] ?? '-' }}</dd>
          <dt>Aktivitas terakhir</dt><dd>{{ $info['last_activity'] ?? '-' }}</dd>
          <dt>Diambil</dt><dd class="muted">{{ $info['fetched_at'] ?? '-' }}</dd>
        </dl>
      @else
        <p class="muted" style="margin:0">Klik <b>Ambil info</b> untuk mengecek koneksi dan webhook mesin di Fingerspot.</p>
      @endif
    </div>
  </div>

  <div class="card">
    <div class="card-h"><div><h2>Perintah mesin</h2><p>Hasil perintah dikirim mesin lewat webhook</p></div></div>
    <div class="card-b">
      <div class="btns">
        <form method="POST" action="{{ route('admin.devices.set-time', $device) }}" data-confirm="Sinkronkan jam mesin ke zona {{ $tz }}? Mesin non-Fingerspot akan restart.">@csrf
          <button class="btn" data-loading="Mengirim…">@include('admin.partials.icon', ['name' => 'clock']) Sinkron waktu</button></form>
        <form method="POST" action="{{ route('admin.devices.pins', $device) }}">@csrf
          <button class="btn" data-loading="Mengirim…">@include('admin.partials.icon', ['name' => 'users']) Ambil daftar PIN</button></form>
        <form method="POST" action="{{ route('admin.devices.restart', $device) }}" data-confirm="Restart mesin sekarang?">@csrf
          <button class="btn btn-danger" data-loading="Mengirim…">@include('admin.partials.icon', ['name' => 'power']) Restart</button></form>
      </div>
      <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
      <h3 style="margin-bottom:10px">Tarik absensi dari mesin</h3>
      <form method="POST" action="{{ route('admin.sync.run') }}" class="filters">@csrf
        <input type="hidden" name="device_id" value="{{ $device->id }}"><input type="hidden" name="mode" value="import">
        <div class="field"><label class="lbl-sm">Tanggal awal</label><input type="date" class="input sm" name="start_date" value="{{ $today->copy()->subDay()->toDateString() }}" min="{{ $today->copy()->subDays(60)->toDateString() }}" max="{{ $today->toDateString() }}" required></div>
        <div class="field"><label class="lbl-sm">Tanggal akhir</label><input type="date" class="input sm" name="end_date" value="{{ $today->toDateString() }}" max="{{ $today->toDateString() }}" required></div>
        <button class="btn btn-primary" data-loading="Mengambil dari mesin…">@include('admin.partials.icon', ['name' => 'download']) Tarik &amp; masukkan</button>
      </form>
      <p class="hint">Hasil lengkap per scan ditampilkan setelah selesai. <a href="{{ route('admin.sync.index', ['device_id' => $device->id]) }}">Buka halaman Tarik dari Mesin</a> untuk mode cek saja.</p>
    </div>
  </div>
</div>

<div class="card mt">
  <div class="card-h">
    <div><h2>User di mesin vs karyawan di panel</h2>
      <p>@if ($pinWebhook) Daftar PIN mesin diterima {{ \Carbon\Carbon::parse($pinWebhook->created_at)->diffForHumans() }} ({{ count($devicePins) }} user). @else Belum ada daftar PIN — klik <b>Ambil daftar PIN</b>. @endif</p></div>
    <a href="{{ route('admin.employees.create', ['cloud_id' => $device->cloud_id]) }}" class="btn btn-sm">@include('admin.partials.icon', ['name' => 'plus']) Karyawan</a>
  </div>
  @if ($onDeviceNotDb)
    <form method="POST" action="{{ route('admin.devices.userinfo', $device) }}">@csrf
    <div class="card-b" style="border-bottom:1px solid var(--line)">
      <div class="alert alert-warn" style="margin:0 0 12px">@include('admin.partials.icon', ['name' => 'alert'])
        <div>{{ count($onDeviceNotDb) }} PIN ada di mesin tapi belum terdaftar sebagai karyawan, jadi scan mereka tidak tercatat. Ambil info user untuk melihat namanya, lalu impor.</div></div>
      <div class="table-wrap"><table class="t">
        <thead><tr><th style="width:30px"><input type="checkbox" data-check-all=".pin-cb" checked></th><th>PIN</th><th>Nama di mesin</th><th>Finger/Wajah/Kartu</th><th></th></tr></thead>
        <tbody>
        @foreach ($onDeviceNotDb as $pin)
          @php $u = $userInfos[$pin] ?? null; @endphp
          <tr>
            <td><input type="checkbox" class="pin-cb" name="pins[]" value="{{ $pin }}" checked></td>
            <td class="mono">{{ $pin }}</td>
            <td>{{ $u['name'] ?? '' }} @unless ($u)<span class="muted">belum diambil</span>@endunless</td>
            <td>@if ($u){{ $u['finger'] ?? 0 }} / {{ $u['face'] ?? 0 }} / {{ $u['rfid'] ?? 0 }}@endif</td>
            <td class="actions">
              <button type="submit" form="imp-{{ $pin }}" class="btn btn-sm btn-primary">Impor</button>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
      <div class="btns" style="margin-top:12px"><button class="btn" data-loading="Mengirim…">@include('admin.partials.icon', ['name' => 'search']) Ambil info user terpilih</button></div>
    </div>
    </form>
    @foreach ($onDeviceNotDb as $pin)
      <form id="imp-{{ $pin }}" method="POST" action="{{ route('admin.devices.import-user', $device) }}" class="inline"
            onsubmit="var n=prompt('Nama karyawan untuk PIN {{ $pin }}:', this.name.value); if(!n) return false; this.name.value=n;">@csrf
        <input type="hidden" name="pin" value="{{ $pin }}"><input type="hidden" name="name" value="{{ $userInfos[$pin]['name'] ?? '' }}">
      </form>
    @endforeach
  @endif
  <div class="table-wrap"><table class="t">
    <thead><tr><th>Karyawan</th><th>PIN</th><th>Di mesin?</th><th>Info mesin</th><th></th></tr></thead>
    <tbody>
    @forelse ($employees as $e)
      @php $u = $userInfos[(string) $e->pin] ?? null; @endphp
      <tr>
        <td><a class="person" href="{{ route('admin.employees.show', $e) }}" style="color:inherit">@include('admin.partials.avatar', ['employee' => $e]) {{ $e->name }}</a></td>
        <td class="mono">{{ $e->pin }}</td>
        <td>@if (! $pinWebhook)<span class="muted">?</span>@elseif (in_array((string) $e->pin, $devicePins))<span class="badge b-ok">Ada</span>@else<span class="badge b-bad">Tidak ada</span>@endif</td>
        <td>@if ($u)<span class="ink2">{{ $u['name'] ?? '' }} · finger {{ $u['finger'] ?? 0 }}, wajah {{ $u['face'] ?? 0 }}</span>@else<span class="muted">–</span>@endif</td>
        <td class="actions"><a href="{{ route('admin.employees.show', $e) }}" class="btn btn-sm">Kelola</a></td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty">Belum ada karyawan untuk mesin ini.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  @if ($inDbNotDevice)
    <div class="card-b"><div class="alert alert-info" style="margin:0">@include('admin.partials.icon', ['name' => 'alert'])
      <div>PIN {{ implode(', ', $inDbNotDevice) }} terdaftar di panel tapi tidak ada di mesin. Buka karyawan tersebut lalu klik <b>Kirim ke mesin</b>.</div></div></div>
  @endif
</div>

<div class="grid g2 mt">
  <div class="card">
    <div class="card-h"><h2>Balasan mesin terbaru</h2><a href="{{ route('admin.webhooks.index', ['cloud_id' => $device->cloud_id]) }}" class="btn btn-sm">Semua</a></div>
    <div class="table-wrap"><table class="t"><tbody>
      @forelse ($commandResults as $w)
        <tr><td><span class="badge b-brand">{{ $w->type_hit }}</span></td><td class="muted">{{ \Carbon\Carbon::parse($w->created_at)->diffForHumans() }}</td>
          <td class="actions"><a href="{{ route('admin.webhooks.show', $w) }}" class="btn btn-sm">Lihat</a></td></tr>
      @empty
        <tr><td class="empty">Belum ada balasan.</td></tr>
      @endforelse
    </tbody></table></div>
  </div>
  <div class="card">
    <div class="card-h"><h2>Perintah terkirim dari panel</h2><a href="{{ route('admin.commands.index', ['q' => $device->cloud_id]) }}" class="btn btn-sm">Semua</a></div>
    <div class="table-wrap"><table class="t"><tbody>
      @forelse ($commands as $c)
        @php $r = json_decode($c->results, true); @endphp
        <tr><td>{{ str_replace('Admin: ', '', $c->title) }}</td>
          <td>@if (is_array($r) && empty($r['error']))<span class="badge b-ok">OK</span>@else<span class="badge b-bad">Gagal</span>@endif</td>
          <td class="muted">{{ $c->created_at->diffForHumans() }}</td>
          <td class="actions"><a href="{{ route('admin.commands.show', $c) }}" class="btn btn-sm">Lihat</a></td></tr>
      @empty
        <tr><td class="empty">Belum ada perintah.</td></tr>
      @endforelse
    </tbody></table></div>
  </div>
</div>
@endsection
