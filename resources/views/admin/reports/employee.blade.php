@extends('admin.layouts.app')
@section('title', 'Kalender '.$employee->name)
@php
  $first = \Carbon\Carbon::parse($month.'-01');
  $byDate = $rows->keyBy('date');
  $prev = $first->copy()->subMonth()->format('Y-m'); $next = $first->copy()->addMonth()->format('Y-m');
@endphp
@section('content')
<div class="page-head">
  <div>
    <div class="crumbs"><a href="{{ route('admin.employees.show', $employee) }}">{{ $employee->name }}</a> / Kalender</div>
    <h1>{{ $employee->name }} — {{ $first->locale('id')->translatedFormat('F Y') }}</h1>
    <p>Hadir {{ $rows->whereIn('status', ['Hadir', 'Terlambat', 'Tidak Scan Pulang', 'Sedang Bekerja'])->count() }} hari ·
       Terlambat {{ $rows->where('status', 'Terlambat')->count() }} · Tidak hadir {{ $rows->where('status', 'Tidak Hadir')->count() }} ·
       Total {{ round($rows->sum('minutes') / 60, 1) }} jam</p>
  </div>
  <div class="btns no-print">
    <a class="btn" href="?month={{ $prev }}">‹</a>
    <form method="GET"><input type="month" class="input sm" name="month" value="{{ $month }}" data-autosubmit></form>
    <a class="btn" href="?month={{ $next }}">›</a>
    <button class="btn" onclick="window.print()">@include('admin.partials.icon', ['name' => 'printer'])</button>
  </div>
</div>
<div class="card"><div class="card-b">
  <div class="cal">
    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)<div class="hd">{{ $h }}</div>@endforeach
    @for ($i = 1; $i < $first->dayOfWeekIso; $i++)<div></div>@endfor
    @foreach ($rows as $r)
      <div class="d {{ $r->workday ? '' : 'off' }}">
        <div class="n">{{ (int) substr($r->date, 8, 2) }}</div>
        @if ($r->in)<div class="mono">{{ $r->in }} – {{ $r->out ?? '?' }}</div>@endif
        @if (! in_array($r->status, ['Belum', 'Libur']))<div style="margin-top:4px">@include('admin.partials.day-status', ['status' => $r->status])</div>@endif
      </div>
    @endforeach
  </div>
</div></div>
@endsection
