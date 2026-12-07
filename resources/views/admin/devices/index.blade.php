@extends('admin.layouts.app')
@section('title', 'Mesin Fingerspot')
@section('content')
<div class="page-head">
  <div><h1>Mesin Fingerspot</h1><p>Mesin absensi yang terhubung ke developer.fingerspot.io.</p></div>
  <a href="{{ route('admin.devices.create') }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'plus']) Tambah mesin</a>
</div>
<div class="card"><div class="table-wrap"><table class="t">
  <thead><tr><th>Mesin</th><th>Cloud ID</th><th class="num">Karyawan</th><th>Scan terakhir</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @forelse ($devices as $d)
    <tr>
      <td><a href="{{ route('admin.devices.show', $d) }}" class="person" style="color:inherit">
        <span class="avatar">@if ($d->thumbnail)<img src="{{ asset('storage/'.$d->thumbnail) }}" alt="" onerror="this.remove()">@endif @include('admin.partials.icon', ['name' => 'device'])</span>
        <strong>{{ $d->name }}</strong></a></td>
      <td class="mono">{{ $d->cloud_id }}</td>
      <td class="num">{{ $d->employees_count }}</td>
      <td>{{ $d->last_scan ? \Carbon\Carbon::parse($d->last_scan)->format('d M Y H:i') : '–' }}</td>
      <td>@include('admin.partials.device-health', ['device' => $d, 'lastHit' => $d->last_hit])</td>
      <td class="actions">
        <button class="btn btn-sm" data-check-device="{{ route('admin.devices.check', $d) }}">@include('admin.partials.icon', ['name' => 'refresh']) Cek mesin</button>
        <a href="{{ route('admin.devices.show', $d) }}" class="btn btn-sm">Kelola</a></td>
    </tr>
  @empty
    <tr><td colspan="6" class="empty">Belum ada mesin.</td></tr>
  @endforelse
  </tbody>
</table></div></div>
@endsection
