@extends('admin.layouts.app')
@section('title', 'Rekap Harian')
@php $s = \App\Models\AdminSetting::allValues(); @endphp
@section('content')
<div class="page-head">
  <div><h1>Rekap Harian</h1>
    <p>Jam kerja {{ $s['work_start'] }}–{{ $s['work_end'] }}, toleransi telat {{ $s['late_tolerance'] }} menit. <a href="{{ route('admin.settings.edit') }}" class="no-print">Ubah</a></p></div>
  <div class="btns no-print">
    <button class="btn" onclick="window.print()">@include('admin.partials.icon', ['name' => 'printer']) Cetak</button>
    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'download']) Export CSV</a>
  </div>
</div>

<div class="grid g4 no-print" style="margin-bottom:18px">
  @foreach (['Hadir' => 'b-ok', 'Terlambat' => 'b-warn', 'Tidak Scan Pulang' => 'b-warn', 'Tidak Hadir' => 'b-bad'] as $label => $cls)
    <a href="{{ request()->fullUrlWithQuery(['status' => request('status') === $label ? null : $label]) }}" class="card stat" style="color:inherit;{{ request('status') === $label ? 'outline:2px solid var(--brand)' : '' }}">
      <div class="lbl"><span class="badge {{ $cls }}"><span class="dot"></span>{{ $label }}</span></div>
      <div class="val">{{ $summary[$label] ?? 0 }}</div></a>
  @endforeach
</div>

<div class="card">
  <div class="card-h">
    <form class="filters" method="GET">
      <div class="field"><label class="lbl-sm">Dari</label><input type="date" class="input sm" name="from" value="{{ $from }}"></div>
      <div class="field"><label class="lbl-sm">Sampai</label><input type="date" class="input sm" name="to" value="{{ $to }}"></div>
      <div class="field"><label class="lbl-sm">Karyawan</label><select class="input sm" name="employee_id"><option value="">Semua</option>
        @foreach ($allEmployees as $e)<option value="{{ $e->id }}" @selected(request('employee_id') == $e->id)>{{ $e->name }}</option>@endforeach</select></div>
      @include('admin.reports._filters')
      <input type="hidden" name="status" value="{{ request('status') }}">
      <button class="btn btn-sm btn-primary">Terapkan</button>
    </form>
    <div class="muted">{{ \Carbon\Carbon::parse($from)->format('d M Y') }}@if ($from !== $to) – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}@endif</div>
  </div>
  <div class="table-wrap"><table class="t">
    <thead><tr><th>Tanggal</th><th>Karyawan</th><th>PIN</th><th>Masuk</th><th>Pulang</th><th class="num">Durasi</th><th class="num">Telat</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
      <tr>
        <td class="nowrap">{{ $r->day }}, {{ \Carbon\Carbon::parse($r->date)->format('d/m/Y') }}</td>
        <td><a href="{{ route('admin.reports.employee', [$r->employee, 'month' => substr($r->date, 0, 7)]) }}">{{ $r->employee->name }}</a></td>
        <td class="mono">{{ $r->employee->pin }}</td>
        <td class="mono">{{ $r->in ?? '–' }}</td>
        <td class="mono">{{ $r->out ?? '–' }} @if ($r->early)<span class="badge b-warn">cepat</span>@endif</td>
        <td class="num">{{ $r->minutes !== null ? intdiv($r->minutes, 60).'j '.($r->minutes % 60).'m' : '–' }}</td>
        <td class="num">{{ $r->late ? $r->late.' mnt' : '–' }}</td>
        <td>@include('admin.partials.day-status', ['status' => $r->status])</td>
      </tr>
    @empty
      <tr><td colspan="8" class="empty">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@endsection
