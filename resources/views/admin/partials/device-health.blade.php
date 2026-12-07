@php
  // Last time anything (scan or command reply) arrived from this device.
  $lastHit = $lastHit ?? \App\Models\Webhooks::where('cloud_id', $device->cloud_id)->max('created_at');
  $age = $lastHit ? \Carbon\Carbon::parse($lastHit)->diffInHours(now()) : null;
@endphp
@if (! $lastHit)
  <span class="badge" data-health><span class="dot"></span>Belum pernah mengirim data</span>
@elseif ($age < 24)
  <span class="badge b-ok" data-health><span class="dot"></span>Aktif · data terakhir {{ \Carbon\Carbon::parse($lastHit)->diffForHumans() }}</span>
@else
  <span class="badge b-bad" data-health><span class="dot"></span>Tidak ada data sejak {{ \Carbon\Carbon::parse($lastHit)->diffForHumans() }}</span>
@endif
