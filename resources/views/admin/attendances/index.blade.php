@extends('admin.layouts.app')
@section('title', 'Data Absensi')
@section('content')
<div class="page-head">
  <div><h1>Data Absensi</h1><p>Semua scan yang tercatat, dari webhook mesin, tarik log, atau input manual.</p></div>
  <div class="btns">
    <button class="btn" data-modal="reprocess-modal">@include('admin.partials.icon', ['name' => 'refresh']) Proses ulang webhook</button>
    <a href="{{ route('admin.attendances.export', request()->query()) }}" class="btn">@include('admin.partials.icon', ['name' => 'download']) Export CSV</a>
    <a href="{{ route('admin.attendances.create') }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'plus']) Input manual</a>
  </div>
</div>
<div class="card">
  <div class="card-h">
    <form class="filters" method="GET">
      <div class="field"><label class="lbl-sm">Dari</label><input type="date" class="input sm" name="from" value="{{ $from }}"></div>
      <div class="field"><label class="lbl-sm">Sampai</label><input type="date" class="input sm" name="to" value="{{ $to }}"></div>
      <div class="field"><label class="lbl-sm">Karyawan</label><select class="input sm" name="employee_id"><option value="">Semua</option>
        @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(request('employee_id') == $e->id)>{{ $e->name }} ({{ $e->pin }})</option>@endforeach</select></div>
      <div class="field"><label class="lbl-sm">Status</label><select class="input sm" name="scan_status"><option value="">Semua</option>
        @foreach (\App\Services\FingerspotApi::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('scan_status') === (string) $k)>{{ $v }}</option>@endforeach</select></div>
      @if ($devices->count() > 1)
      <div class="field"><label class="lbl-sm">Mesin</label><select class="input sm" name="cloud_id"><option value="">Semua</option>
        @foreach ($devices as $d)<option value="{{ $d->cloud_id }}" @selected(request('cloud_id') == $d->cloud_id)>{{ $d->name }}</option>@endforeach</select></div>
      @endif
      <button class="btn btn-sm btn-primary">Terapkan</button>
      <a href="{{ route('admin.attendances.index') }}" class="btn btn-sm btn-ghost">Reset</a>
    </form>
  </div>
  <div class="table-wrap"><table class="t">
    <thead><tr><th>Waktu scan</th><th>Karyawan</th><th>PIN</th><th>Status</th><th>Verifikasi</th><th>Mesin</th><th></th></tr></thead>
    <tbody>
    @forelse ($attendances as $a)
      @php $t = \Carbon\Carbon::parse($a->scan_at); @endphp
      <tr>
        <td class="nowrap">{{ $t->locale('id')->translatedFormat('D, d M Y') }} <span class="mono">{{ $t->format('H:i:s') }}</span></td>
        <td><a href="{{ route('admin.employees.show', $a->employee_id) }}">{{ $a->employee_name }}</a></td>
        <td class="mono">{{ $a->pin }}</td>
        <td>@include('admin.partials.scan-status', ['status' => $a->scan_status])</td>
        <td class="ink2">{{ \App\Services\FingerspotApi::verifyLabel($a->scan_verify) }}</td>
        <td class="ink2">{{ $a->device_name }}</td>
        <td class="actions">
          <a href="{{ route('admin.attendances.edit', $a) }}" class="btn btn-sm btn-icon" title="Ubah">@include('admin.partials.icon', ['name' => 'edit'])</a>
          <form method="POST" action="{{ route('admin.attendances.destroy', $a) }}" class="inline" data-confirm="Hapus scan {{ $a->employee_name }} {{ $t->format('d/m H:i') }}?">@csrf @method('DELETE')
            <button class="btn btn-sm btn-icon btn-danger" title="Hapus">@include('admin.partials.icon', ['name' => 'trash'])</button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty">Tidak ada scan pada rentang ini.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $attendances->links('admin.partials.pagination') }}
</div>

<div class="modal" id="reprocess-modal">
  <div class="card">
    <div class="card-h"><h2>Proses ulang webhook</h2><button class="btn btn-sm btn-ghost btn-icon" data-close>@include('admin.partials.icon', ['name' => 'x'])</button></div>
    <form method="POST" action="{{ route('admin.attendances.reprocess') }}" class="card-b">@csrf
      <p class="ink2" style="margin-top:0">Scan dari PIN yang dulu belum terdaftar tetap tersimpan di log webhook. Setelah karyawannya ditambahkan, proses ulang supaya scan lama masuk ke data absensi. Duplikat dilewati, tanpa notifikasi.</p>
      <div class="form-grid">
        <div class="field"><label>Dari</label><input type="date" class="input" name="from" value="{{ $from }}"></div>
        <div class="field"><label>Sampai</label><input type="date" class="input" name="to" value="{{ $to }}"></div>
      </div>
      <div class="form-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn btn-primary" data-loading="Memproses…">Proses</button></div>
    </form>
  </div>
</div>
@endsection
