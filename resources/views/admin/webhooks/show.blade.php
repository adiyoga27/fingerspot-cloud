@extends('admin.layouts.app')
@section('title', 'Webhook #'.$webhook->id)
@section('content')
<div class="page-head"><div>
  <div class="crumbs"><a href="{{ route('admin.webhooks.index') }}">Webhook</a> / #{{ $webhook->id }}</div>
  <h1>{{ $webhook->type_hit }}</h1><p>{{ $webhook->cloud_id }} · diterima {{ \Carbon\Carbon::parse($webhook->created_at)->format('d M Y H:i:s') }}</p>
</div></div>
<div class="card"><div class="card-b"><pre>{{ $pretty }}</pre></div></div>
@endsection
