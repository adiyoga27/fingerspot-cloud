@extends('admin.layouts.app')
@section('title', 'Perintah API')
@section('content')
<div class="page-head"><div><h1>Perintah API Fingerspot</h1><p>Log setiap panggilan ke developer.fingerspot.io, dari panel, job sinkron otomatis, dan endpoint <code>get-att-log</code>.</p></div></div>
<div class="card">
  <div class="card-h"><form class="filters" method="GET">
    <div class="field"><input class="input sm" name="q" value="{{ request('q') }}" placeholder="Cari judul, trans_id, cloud_id"></div>
    <button class="btn btn-sm">@include('admin.partials.icon', ['name' => 'search']) Cari</button></form></div>
  <div class="table-wrap"><table class="t">
    <thead><tr><th>#</th><th>Waktu</th><th>Perintah</th><th>Payload</th><th>Hasil</th><th></th></tr></thead>
    <tbody>
    @forelse ($trans as $t)
      @php
        $r = json_decode($t->results, true);
        $ok = is_array($r) && array_key_exists('error', $r) ? empty($r['error']) : null;
      @endphp
      <tr>
        <td class="mono muted">{{ $t->id }}</td>
        <td class="nowrap">{{ $t->created_at->format('d M Y H:i:s') }}</td>
        <td>{{ $t->title }}</td>
        <td class="mono ink2">{{ \Illuminate\Support\Str::limit(is_string($t->hits) ? $t->hits : json_encode($t->hits), 70) }}</td>
        <td>@if ($ok === true)<span class="badge b-ok">OK</span>@elseif ($ok === false)<span class="badge b-bad">Gagal</span>@else<span class="badge">—</span>@endif</td>
        <td class="actions"><a href="{{ route('admin.commands.show', $t) }}" class="btn btn-sm">Detail</a></td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">Belum ada perintah.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $trans->links('admin.partials.pagination') }}
</div>
@endsection
