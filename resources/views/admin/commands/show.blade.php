@extends('admin.layouts.app')
@section('title', 'Perintah #'.$tran->id)
@section('content')
<div class="page-head"><div>
  <div class="crumbs"><a href="{{ route('admin.commands.index') }}">Perintah API</a> / #{{ $tran->id }}</div>
  <h1>{{ $tran->title }}</h1><p>{{ $tran->created_at->format('d M Y H:i:s') }}</p>
</div></div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h2>Request</h2></div><div class="card-b"><pre>{{ $hits }}</pre></div></div>
  <div class="card"><div class="card-h"><h2>Respons langsung</h2></div><div class="card-b"><pre>{{ $results }}</pre></div></div>
</div>
<div class="card mt">
  <div class="card-h"><div><h2>Balasan mesin via webhook</h2><p>Dicocokkan berdasarkan trans_id</p></div></div>
  <div class="table-wrap"><table class="t"><tbody>
    @forelse ($replies as $w)
      <tr><td><span class="badge b-brand">{{ $w->type_hit }}</span></td><td>{{ \Carbon\Carbon::parse($w->created_at)->format('d M Y H:i:s') }}</td>
        <td class="actions"><a href="{{ route('admin.webhooks.show', $w) }}" class="btn btn-sm">Lihat</a></td></tr>
    @empty
      <tr><td class="empty">Belum ada balasan. Perintah sinkron (get_attlog, get_device) tidak punya balasan webhook.</td></tr>
    @endforelse
  </tbody></table></div>
</div>
@endsection
