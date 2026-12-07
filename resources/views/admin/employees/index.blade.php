@extends('admin.layouts.app')
@section('title', 'Karyawan')
@section('content')
<div class="page-head">
  <div><h1>Karyawan</h1><p>Karyawan dicocokkan dengan scan mesin berdasarkan PIN + Cloud ID.</p></div>
  <a href="{{ route('admin.employees.create') }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'plus']) Tambah karyawan</a>
</div>
<div class="card">
  <div class="card-h">
    <form class="filters" method="GET">
      <div class="field"><input class="input sm" name="q" value="{{ request('q') }}" placeholder="Cari nama atau PIN"></div>
      @if ($devices->count() > 1)
      <div class="field"><select class="input sm" name="cloud_id" data-autosubmit><option value="">Semua mesin</option>
        @foreach ($devices as $d)<option value="{{ $d->cloud_id }}" @selected(request('cloud_id') == $d->cloud_id)>{{ $d->name }}</option>@endforeach</select></div>
      @endif
      <button class="btn btn-sm">@include('admin.partials.icon', ['name' => 'search']) Cari</button>
    </form>
  </div>
  <div class="table-wrap"><table class="t">
    <thead><tr><th>Nama</th><th>PIN</th><th>Mesin</th><th>Scan terakhir</th><th></th></tr></thead>
    <tbody>
    @forelse ($employees as $e)
      @php $last = $lastScans[$e->id] ?? null; @endphp
      <tr>
        <td><a class="person" href="{{ route('admin.employees.show', $e) }}" style="color:inherit">@include('admin.partials.avatar', ['employee' => $e]) <strong>{{ $e->name }}</strong></a></td>
        <td class="mono">{{ $e->pin }}</td>
        <td>{{ $e->device->name ?? '' }} @unless ($e->device)<span class="badge b-bad">Mesin tidak ditemukan</span>@endunless</td>
        <td>@if ($last){{ \Carbon\Carbon::parse($last)->format('d M Y H:i') }} @if (substr($last, 0, 10) === $today)<span class="badge b-ok">hari ini</span>@endif @else<span class="muted">belum pernah</span>@endif</td>
        <td class="actions">
          <a href="{{ route('admin.employees.show', $e) }}" class="btn btn-sm">Detail</a>
          <a href="{{ route('admin.employees.edit', $e) }}" class="btn btn-sm btn-icon" title="Ubah">@include('admin.partials.icon', ['name' => 'edit'])</a>
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty">Tidak ada karyawan.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $employees->links('admin.partials.pagination') }}
</div>
@endsection
