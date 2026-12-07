@extends('admin.layouts.app')
@section('title', 'Pengaturan')
@php $days = array_map('intval', explode(',', $settings['work_days'])); @endphp
@section('content')
<div class="page-head"><div><h1>Pengaturan</h1><p>Koneksi Fingerspot dan aturan jam kerja untuk laporan.</p></div></div>
<form method="POST" action="{{ route('admin.settings.update') }}">
  @csrf @method('PUT')
  <div class="grid g2">
    <div class="card">
      <div class="card-h"><h2>Umum &amp; Fingerspot</h2></div>
      <div class="card-b">
        <div class="field"><label>Nama perusahaan / panel</label><input class="input" name="company_name" value="{{ old('company_name', $settings['company_name']) }}" required></div>
        <div class="field"><label>API Token Fingerspot</label>
          <input class="input mono" name="fingerspot_api_token" placeholder="Kosongkan jika tidak diganti" autocomplete="off">
          <div class="hint">Token aktif: <span class="mono">{{ $maskedToken }}</span> (dari {{ $tokenSource }}). Token ini hanya dipakai panel admin; job sinkron otomatis dan API lama tetap memakai konfigurasinya sendiri.</div>
          @if ($tokenSource === 'panel')<label class="check" style="margin-top:6px"><input type="checkbox" name="reset_token" value="1"> Hapus token panel (kembali ke token bawaan)</label>@endif
        </div>
        <div class="form-grid">
          <div class="field"><label>Zona waktu</label><select class="input" name="timezone">
            @foreach (['Asia/Jakarta' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'] as $tz => $l)
              <option value="{{ $tz }}" @selected(old('timezone', $settings['timezone']) === $tz)>{{ $tz }} ({{ $l }})</option>@endforeach
          </select></div>
          <div class="field"><label>Label zona</label><input class="input" name="timezone_label" value="{{ old('timezone_label', $settings['timezone_label']) }}" maxlength="10"></div>
        </div>
        <div class="btns"><button type="submit" form="test-form" class="btn btn-sm" data-loading="Menguji…">@include('admin.partials.icon', ['name' => 'refresh']) Uji koneksi</button></div>
      </div>
    </div>
    <div class="card">
      <div class="card-h"><h2>Jam kerja</h2></div>
      <div class="card-b">
        <div class="form-grid">
          <div class="field"><label>Jam masuk</label><input class="input" type="time" name="work_start" value="{{ old('work_start', $settings['work_start']) }}" required></div>
          <div class="field"><label>Jam pulang</label><input class="input" type="time" name="work_end" value="{{ old('work_end', $settings['work_end']) }}" required></div>
        </div>
        <div class="field"><label>Toleransi terlambat (menit)</label><input class="input" type="number" min="0" max="240" name="late_tolerance" value="{{ old('late_tolerance', $settings['late_tolerance']) }}" required></div>
        <div class="field"><label>Hari kerja</label><div class="chips">
          @foreach ([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'] as $n => $l)
            <label><input type="checkbox" name="work_days[]" value="{{ $n }}" @checked(in_array($n, $days))> {{ $l }}</label>@endforeach
        </div></div>
      </div>
    </div>
  </div>
  <div class="card mt"><div class="card-b">
    <h3>Webhook mesin</h3>
    <p class="ink2" style="margin:6px 0 0">Pastikan Webhook URL setiap mesin di portal <a href="https://developer.fingerspot.io/customer/device" target="_blank" rel="noopener">developer.fingerspot.io</a> diisi
      <code>{{ url('/api/webhook') }}</code>. Scan realtime dan balasan perintah (daftar PIN, info user, dll.) masuk lewat URL ini.</p>
  </div></div>
  <div class="form-actions" style="margin-top:16px"><button class="btn btn-primary">Simpan pengaturan</button></div>
</form>
<form id="test-form" method="POST" action="{{ route('admin.settings.test') }}">@csrf</form>
@endsection
