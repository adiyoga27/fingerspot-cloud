@extends('admin.layouts.app')
@section('title', $employee->name)
@section('content')
<div class="page-head">
  <div class="person">
    @include('admin.partials.avatar', ['employee' => $employee, 'size' => 'lg'])
    <div>
      <div class="crumbs"><a href="{{ route('admin.employees.index') }}">Karyawan</a> / {{ $employee->name }}</div>
      <h1>{{ $employee->name }}</h1>
      <p>PIN <span class="mono">{{ $employee->pin }}</span> · {{ $employee->device->name ?? 'Mesin tidak ditemukan' }}</p>
    </div>
  </div>
  <div class="btns">
    <a href="{{ route('admin.reports.employee', $employee) }}" class="btn">@include('admin.partials.icon', ['name' => 'calendar']) Kalender</a>
    <a href="{{ route('admin.employees.edit', $employee) }}" class="btn">@include('admin.partials.icon', ['name' => 'edit']) Ubah</a>
    <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" class="inline" data-confirm="Hapus karyawan {{ $employee->name }} dari panel?">@csrf @method('DELETE')
      <button class="btn btn-danger">@include('admin.partials.icon', ['name' => 'trash'])</button></form>
  </div>
</div>

<div class="grid g-side">
  <div class="card">
    <div class="card-h">
      <div><h2>Riwayat scan</h2><p>{{ $attendances->count() }} scan pada bulan ini</p></div>
      <form method="GET" class="filters"><input type="month" class="input sm" name="month" value="{{ $month }}" data-autosubmit></form>
    </div>
    <div class="table-wrap"><table class="t">
      <thead><tr><th>Tanggal</th><th>Jam</th><th>Status</th><th>Verifikasi</th></tr></thead>
      <tbody>
      @forelse ($attendances as $a)
        @php $t = \Carbon\Carbon::parse($a->scan_at); @endphp
        <tr><td>{{ $t->locale('id')->translatedFormat('D, d M Y') }}</td><td class="mono">{{ $t->format('H:i:s') }}</td>
          <td>@include('admin.partials.scan-status', ['status' => $a->scan_status])</td>
          <td class="ink2">{{ \App\Services\FingerspotApi::verifyLabel($a->scan_verify) }}</td></tr>
      @empty
        <tr><td colspan="4" class="empty">Tidak ada scan pada bulan ini.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </div>

  <div>
    <div class="card">
      <div class="card-h"><div><h2>Di mesin</h2><p>Perintah ke Fingerspot untuk PIN ini</p></div></div>
      <div class="card-b">
        @if ($deviceInfo)
          <dl class="dl" style="grid-template-columns:110px 1fr;margin-bottom:14px">
            <dt>Nama</dt><dd>{{ $deviceInfo['name'] ?? '-' }}</dd>
            <dt>Privilege</dt><dd>{{ ($deviceInfo['privilege'] ?? 1) == 14 || ($deviceInfo['privilege'] ?? 1) == 3 ? 'Admin' : 'User' }}</dd>
            <dt>Sidik jari</dt><dd>{{ $deviceInfo['finger'] ?? 0 }}</dd>
            <dt>Wajah</dt><dd>{{ $deviceInfo['face'] ?? 0 }}</dd>
            <dt>Kartu / Password</dt><dd>{{ $deviceInfo['rfid'] ?? 0 }} / {{ $deviceInfo['password'] ?? 0 }}</dd>
            <dt>Diterima</dt><dd class="muted">{{ \Carbon\Carbon::parse($deviceInfo['received_at'])->diffForHumans() }}</dd>
          </dl>
        @else
          <p class="muted" style="margin-top:0">Belum ada info dari mesin. Klik <b>Ambil info</b>.</p>
        @endif
        <div class="btns" data-reload-on-reply>
          <form method="POST" action="{{ route('admin.employees.fetch', $employee) }}">@csrf<button class="btn btn-sm" data-loading="Mengirim…">@include('admin.partials.icon', ['name' => 'refresh']) Ambil info</button></form>
          <form method="POST" action="{{ route('admin.employees.push', $employee) }}">@csrf<button class="btn btn-sm" data-loading="Mengirim…">@include('admin.partials.icon', ['name' => 'upload']) Kirim ke mesin</button></form>
          <button class="btn btn-sm" data-modal="reg-modal">@include('admin.partials.icon', ['name' => 'fingerprint']) Registrasi online</button>
          <form method="POST" action="{{ route('admin.employees.remove-device', $employee) }}" data-confirm="Hapus user PIN {{ $employee->pin }} dari mesin? Sidik jari/wajah di mesin ikut terhapus.">@csrf
            <button class="btn btn-sm btn-danger" data-loading="Mengirim…">@include('admin.partials.icon', ['name' => 'trash']) Hapus dari mesin</button></form>
        </div>
        <p class="hint">Setiap perintah menunggu jawaban mesin secara langsung di panel atas halaman.</p>
      </div>
    </div>
    <div class="card mt">
      <div class="card-b"><dl class="dl" style="grid-template-columns:110px 1fr">
        <dt>Cloud ID</dt><dd class="mono">{{ $employee->client_id }}</dd>
        <dt>Dibuat</dt><dd>{{ optional($employee->created_at)->format('d M Y') }}</dd>
      </dl></div>
    </div>
  </div>
</div>

<div class="modal" id="reg-modal">
  <div class="card">
    <div class="card-h"><h2>Registrasi online</h2><button class="btn btn-sm btn-ghost btn-icon" data-close>@include('admin.partials.icon', ['name' => 'x'])</button></div>
    <form method="POST" action="{{ route('admin.employees.register', $employee) }}" class="card-b">@csrf
      <p class="ink2" style="margin-top:0">Mesin akan masuk mode pendaftaran untuk <b>{{ $employee->name }}</b>. Karyawan harus berada di depan mesin.</p>
      <div class="field"><label>Jenis</label>
        <select class="input" name="verification">
          @foreach (range(0, 9) as $i)<option value="{{ $i }}">Sidik jari — jari ke-{{ $i }}</option>@endforeach
          <option value="12">Wajah</option>
          <option value="14">Kartu</option>
        </select>
        <div class="hint">Wajah &amp; kartu hanya untuk seri tertentu (VIDA/VEGA/REVO).</div></div>
      <div class="form-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn btn-primary">Mulai registrasi</button></div>
    </form>
  </div>
</div>
@endsection
