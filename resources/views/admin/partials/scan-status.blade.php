@php
  $cls = match ((string) $status) { '0' => 'b-ok', '1' => 'b-info', '2', '3' => 'b-warn', default => 'b-brand' };
@endphp
<span class="badge {{ $cls }}">{{ \App\Services\FingerspotApi::statusLabel($status) }}</span>
