@extends('admin.layouts.app')
@section('title', 'Tarik Absensi dari Mesin')
@php
  $labels = [
    'created' => ['Baru masuk', 'b-ok'], 'duplicate' => ['Sudah ada', ''],
    'unknown_pin' => ['PIN belum terdaftar', 'b-warn'], 'invalid' => ['Data tidak valid', 'b-bad'],
  ];
  if ($result && $result['preview']) { $labels['created'] = ['Akan masuk', 'b-info']; }
@endphp
@section('content')
<div class="page-head">
  <div><h1>Tarik absensi dari mesin</h1>
    <p>Ambil semua scan dari mesin Fingerspot untuk rentang tanggal tertentu, lalu masukkan ke sistem. Scan yang sudah ada tidak akan dobel.</p></div>
</div>

<div class="card">
  <form method="POST" action="{{ route('admin.sync.run') }}" class="card-b">
    @csrf
    <div class="filters">
      <div class="field"><label class="lbl-sm">Mesin</label>
        <select class="input" name="device_id" required>
          @foreach ($devices as $d)<option value="{{ $d->id }}" @selected($defaults['device_id'] == $d->id)>{{ $d->name }} ({{ $d->cloud_id }})</option>@endforeach
        </select></div>
      <div class="field"><label class="lbl-sm">Tanggal awal</label>
        <input type="date" class="input" name="start_date" value="{{ $defaults['start_date'] }}" min="{{ $oldest }}" max="{{ $today }}" required></div>
      <div class="field"><label class="lbl-sm">Tanggal akhir</label>
        <input type="date" class="input" name="end_date" value="{{ $defaults['end_date'] }}" min="{{ $oldest }}" max="{{ $today }}" required></div>
      <div class="field btns">
        <button class="btn btn-primary" name="mode" value="import" data-loading="Mengambil dari mesin…">@include('admin.partials.icon', ['name' => 'download']) Tarik &amp; masukkan ke sistem</button>
        <button class="btn" name="mode" value="preview" data-loading="Mengecek…">@include('admin.partials.icon', ['name' => 'eye']) Cek saja</button>
      </div>
    </div>
    <div class="btns" style="margin-top:12px">
      <span class="ink2">Cepat:</span>
      @foreach (['Hari ini' => [0, 0], 'Kemarin' => [1, 1], '7 hari' => [6, 0], '30 hari' => [29, 0], '60 hari (maks)' => [60, 0]] as $label => [$from, $to])
        <button type="button" class="btn btn-sm" data-range="{{ \Carbon\Carbon::parse($today)->subDays($from)->toDateString() }}|{{ \Carbon\Carbon::parse($today)->subDays($to)->toDateString() }}">{{ $label }}</button>
      @endforeach
    </div>
    <label class="check" style="margin-top:12px"><input type="checkbox" name="notify" value="1" @checked(old('notify', request('notify')))> Kirim notifikasi aplikasi untuk setiap scan baru</label>
    <p class="hint">Data tersedia sampai {{ \App\Http\Controllers\Admin\SyncController::MAX_DAYS_BACK }} hari ke belakang (sejak {{ \Carbon\Carbon::parse($oldest)->format('d M Y') }}). Rentang panjang diambil bertahap per 2 hari; 60 hari butuh sekitar 1 menit.</p>
  </form>
</div>

@if ($result)
  @php $s = $result['summary']; @endphp
  <div class="alert {{ $result['preview'] ? 'alert-info' : ($result['failures'] ? 'alert-warn' : 'alert-ok') }} mt">
    @include('admin.partials.icon', ['name' => $result['preview'] ? 'eye' : 'check'])
    <div style="flex:1">
      <b>{{ $result['preview'] ? 'Hasil cek (belum disimpan)' : 'Selesai ditarik & dimasukkan ke sistem' }}</b> —
      {{ $result['device']->name }}, {{ \Carbon\Carbon::parse($result['start'])->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($result['end'])->format('d M Y') }}
      ({{ $result['calls'] }} permintaan ke Fingerspot).
      @foreach ($result['notes'] as $n)<br>{{ $n }}@endforeach
    </div>
    @if ($result['preview'] && $s['created'])
      <form method="POST" action="{{ route('admin.sync.run') }}">@csrf
        <input type="hidden" name="device_id" value="{{ $result['device']->id }}">
        <input type="hidden" name="start_date" value="{{ $result['start'] }}"><input type="hidden" name="end_date" value="{{ $result['end'] }}">
        <button class="btn btn-primary btn-sm" name="mode" value="import" data-loading="Memasukkan…">Masukkan {{ $s['created'] }} scan ke sistem</button>
      </form>
    @endif
  </div>

  @if ($result['failures'])
    <div class="alert alert-bad">@include('admin.partials.icon', ['name' => 'alert'])
      <div>Sebagian rentang gagal diambil (coba lagi untuk tanggal ini):<ul style="margin:4px 0 0;padding-left:18px">@foreach ($result['failures'] as $f)<li>{{ $f }}</li>@endforeach</ul></div></div>
  @endif

  <div class="grid g4">
    <div class="card stat"><div class="lbl">Scan di mesin</div><div class="val">{{ number_format($s['total']) }}</div><div class="sub">{{ $result['per_day']->count() }} hari ada scan</div></div>
    <div class="card stat"><div class="lbl"><span class="badge {{ $labels['created'][1] }}">{{ $labels['created'][0] }}</span></div><div class="val">{{ number_format($s['created']) }}</div>
      <div class="sub">{{ $result['preview'] ? 'belum ada di sistem' : 'ditambahkan ke data absensi' }}</div></div>
    <div class="card stat"><div class="lbl"><span class="badge">Sudah ada</span></div><div class="val">{{ number_format($s['duplicate']) }}</div><div class="sub">dilewati, tidak dobel</div></div>
    <div class="card stat"><div class="lbl"><span class="badge b-warn">PIN belum terdaftar</span></div><div class="val">{{ number_format($s['unknown_pin']) }}</div>
      <div class="sub">{{ $result['unknown_pins'] ? 'PIN '.implode(', ', $result['unknown_pins']) : 'semua PIN dikenal' }}</div></div>
  </div>

  @if ($result['unknown_pins'])
    <div class="alert alert-warn mt">@include('admin.partials.icon', ['name' => 'alert'])
      <div style="flex:1">Scan dari PIN berikut tidak bisa masuk karena belum terdaftar sebagai karyawan. Tambahkan karyawannya, lalu tarik ulang rentang yang sama.
        <div class="btns" style="margin-top:8px">
          @foreach ($result['unknown_pins'] as $pin)
            <a class="btn btn-sm" href="{{ route('admin.employees.create', ['pin' => $pin, 'cloud_id' => $result['device']->cloud_id]) }}">@include('admin.partials.icon', ['name' => 'plus']) PIN {{ $pin }}</a>
          @endforeach
        </div></div></div>
  @endif

  <div class="card mt">
    <div class="card-h">
      <div><h2>Rincian per scan</h2><p>Data persis seperti di mesin, terbaru di atas</p></div>
      <div class="btns" id="row-filter">
        <button type="button" class="btn btn-sm btn-primary" data-filter="">Semua ({{ $s['total'] }})</button>
        @foreach ($labels as $key => [$label, $cls])
          @if ($s[$key])<button type="button" class="btn btn-sm" data-filter="{{ $key }}">{{ $label }} ({{ $s[$key] }})</button>@endif
        @endforeach
      </div>
    </div>
    <div class="table-wrap"><table class="t">
      <thead><tr><th>Waktu scan</th><th>PIN</th><th>Karyawan</th><th>Status</th><th>Verifikasi</th><th>Hasil</th></tr></thead>
      <tbody>
      @forelse ($result['rows'] as $r)
        @php $t = \Carbon\Carbon::parse($r['scan_at']); @endphp
        <tr data-result="{{ $r['result'] }}">
          <td class="nowrap">{{ $t->locale('id')->translatedFormat('D, d M Y') }} <span class="mono">{{ $t->format('H:i:s') }}</span></td>
          <td class="mono">{{ $r['pin'] }}</td>
          <td>@if ($r['employee'])<a href="{{ route('admin.employees.show', $r['employee']) }}">{{ $r['employee']->name }}</a>@else<span class="muted">tidak dikenal</span>@endif</td>
          <td>@include('admin.partials.scan-status', ['status' => $r['status_scan']])</td>
          <td class="ink2">{{ \App\Services\FingerspotApi::verifyLabel($r['verify']) }}</td>
          <td><span class="badge {{ $labels[$r['result']][1] }}">{{ $labels[$r['result']][0] }}</span></td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty">Tidak ada scan di mesin pada rentang ini.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </div>
@endif
@endsection

@push('scripts')
<script>
  document.addEventListener('click', function (e) {
    var r = e.target.closest('[data-range]');
    if (r) {
      var p = r.dataset.range.split('|');
      document.querySelector('[name=start_date]').value = p[0];
      document.querySelector('[name=end_date]').value = p[1];
      return;
    }
    var f = e.target.closest('[data-filter]');
    if (f) {
      document.querySelectorAll('#row-filter .btn').forEach(function (b) { b.classList.toggle('btn-primary', b === f); });
      document.querySelectorAll('tr[data-result]').forEach(function (tr) {
        tr.hidden = f.dataset.filter && tr.dataset.result !== f.dataset.filter;
      });
    }
  });
</script>
@endpush
