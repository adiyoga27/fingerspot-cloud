@extends('admin.layouts.app')
@section('title', 'Webhook Masuk')
@section('content')
<div class="page-head"><div><h1>Webhook masuk</h1><p>Semua data yang dikirim Fingerspot ke <code>{{ url('/api/webhook') }}</code>: scan realtime dan balasan perintah.</p></div></div>
<div class="card">
  <div class="card-h">
    <form class="filters" method="GET">
      <div class="field"><select class="input sm" name="type_hit" data-autosubmit><option value="">Semua tipe</option>
        @foreach ($types as $t)<option @selected(request('type_hit') == $t)>{{ $t }}</option>@endforeach</select></div>
      <div class="field"><input class="input sm" name="q" value="{{ request('q') }}" placeholder="Cari di payload (mis. &quot;pin&quot;:&quot;6&quot;)"></div>
      <input type="hidden" name="cloud_id" value="{{ request('cloud_id') }}">
      <button class="btn btn-sm">@include('admin.partials.icon', ['name' => 'search']) Cari</button>
    </form>
  </div>
  <div class="table-wrap"><table class="t">
    <thead><tr><th>#</th><th>Diterima</th><th>Tipe</th><th>Cloud ID</th><th>Ringkasan</th><th></th></tr></thead>
    <tbody>
    @forelse ($webhooks as $w)
      @php $d = json_decode($w->data, true)['data'] ?? []; @endphp
      <tr>
        <td class="mono muted">{{ $w->id }}</td>
        <td class="nowrap">{{ \Carbon\Carbon::parse($w->created_at)->format('d M Y H:i:s') }}</td>
        <td><span class="badge {{ $w->type_hit === 'attlog' ? 'b-ok' : 'b-brand' }}">{{ $w->type_hit }}</span></td>
        <td class="mono">{{ $w->cloud_id }}</td>
        <td class="ink2">
          @if ($w->type_hit === 'attlog') PIN {{ $d['pin'] ?? '?' }} · {{ $d['scan'] ?? '' }} · {{ \App\Services\FingerspotApi::statusLabel($d['status_scan'] ?? '') }}
          @elseif ($w->type_hit === 'get_userinfo') PIN {{ $d['pin'] ?? '?' }} · {{ $d['name'] ?? '' }}
          @elseif ($w->type_hit === 'get_userid_list') {{ $d['total'] ?? 0 }} user
          @elseif (is_array($d)) {{ \Illuminate\Support\Str::limit(json_encode($d), 60) }} @endif
        </td>
        <td class="actions"><a href="{{ route('admin.webhooks.show', $w) }}" class="btn btn-sm">Detail</a></td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $webhooks->links('admin.partials.pagination') }}
</div>
@endsection
