@extends('admin.layouts.app')
@section('title', 'Rekap Bulanan')
@section('content')
<div class="page-head">
  <div><h1>Rekap Bulanan</h1><p>{{ \Carbon\Carbon::parse($month.'-01')->locale('id')->translatedFormat('F Y') }} · {{ $workdays }} hari kerja (sampai hari ini)</p></div>
  <div class="btns no-print">
    <button class="btn" onclick="window.print()">@include('admin.partials.icon', ['name' => 'printer']) Cetak</button>
    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'download']) Export CSV</a>
  </div>
</div>
<div class="card">
  <div class="card-h">
    <form class="filters" method="GET">
      <div class="field"><label class="lbl-sm">Bulan</label><input type="month" class="input sm" name="month" value="{{ $month }}"></div>
      @include('admin.reports._filters')
      <button class="btn btn-sm btn-primary">Terapkan</button>
    </form>
  </div>
  <div class="table-wrap"><table class="t">
    <thead><tr><th>Karyawan</th><th class="num">Hadir</th><th class="num">Tidak hadir</th><th class="num">Terlambat</th><th class="num">Total telat</th><th class="num">Pulang cepat</th><th class="num">Tak scan pulang</th><th class="num">Total jam</th><th>Kehadiran</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
      <tr>
        <td><a class="person" href="{{ route('admin.reports.employee', [$r->employee, 'month' => $month]) }}" style="color:inherit">@include('admin.partials.avatar', ['employee' => $r->employee]) <span>{{ $r->employee->name }}<small>PIN {{ $r->employee->pin }}</small></span></a></td>
        <td class="num"><strong>{{ $r->present }}</strong></td>
        <td class="num">{{ $r->absent ?: '–' }}</td>
        <td class="num">{{ $r->late ? $r->late.' hari' : '–' }}</td>
        <td class="num">{{ $r->late_minutes ? $r->late_minutes.' mnt' : '–' }}</td>
        <td class="num">{{ $r->early ?: '–' }}</td>
        <td class="num">{{ $r->no_out ?: '–' }}</td>
        <td class="num">{{ $r->hours }}</td>
        <td style="min-width:140px">
          <div style="display:flex;align-items:center;gap:8px">
            <div style="flex:1;height:6px;background:#eef2f7;border-radius:4px"><div style="height:6px;border-radius:4px;width:{{ min(100, $r->rate) }}%;background:{{ $r->rate >= 90 ? '#15803d' : ($r->rate >= 75 ? '#d97706' : '#dc2626') }}"></div></div>
            <span class="mono">{{ $r->rate }}%</span>
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="9" class="empty">Tidak ada karyawan.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@endsection
