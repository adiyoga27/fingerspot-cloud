@php
  $cls = match ($status) {
    'Hadir' => 'b-ok', 'Terlambat' => 'b-warn', 'Tidak Hadir' => 'b-bad', 'Tidak Scan Pulang' => 'b-warn',
    'Sedang Bekerja' => 'b-info', default => '',
  };
@endphp
<span class="badge {{ $cls }}"><span class="dot"></span>{{ $status }}</span>
