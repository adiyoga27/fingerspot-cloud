@extends('admin.layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-head">
  <div>
    <h1>Dashboard</h1>
    <p>Ringkasan kehadiran hari ini, {{ \Carbon\Carbon::parse($today)->locale('id')->translatedFormat('l, d F Y') }}.</p>
  </div>
  <div class="btns">
    <a href="{{ route('admin.reports.daily') }}" class="btn">@include('admin.partials.icon', ['name' => 'calendar']) Rekap hari ini</a>
    <a href="{{ route('admin.sync.index') }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'download']) Tarik absensi dari mesin</a>
  </div>
</div>

@foreach ($staleDevices as $d)
  <div class="alert alert-warn">@include('admin.partials.icon', ['name' => 'alert'])
    <div style="flex:1"><b>{{ $d->name }}</b> tidak mengirim data
      {{ $d->last_hit ? 'sejak '.\Carbon\Carbon::parse($d->last_hit)->diffForHumans() : 'sama sekali' }}, sehingga scan karyawan tidak tercatat.
      Cek apakah mesin menyala dan terhubung internet.</div>
    <button class="btn btn-sm" data-check-device="{{ route('admin.devices.check', $d) }}">Cek mesin sekarang</button>
  </div>
@endforeach

<div class="grid g4">
  <div class="card stat"><div class="lbl">@include('admin.partials.icon', ['name' => 'check']) Hadir hari ini</div>
    <div class="val">{{ $stats['present_today'] }}<span class="muted" style="font-size:15px"> / {{ $stats['employees'] }}</span></div>
    <div class="sub">{{ $stats['employees'] ? round($stats['present_today'] / $stats['employees'] * 100) : 0 }}% karyawan sudah scan</div></div>
  <div class="card stat"><div class="lbl">@include('admin.partials.icon', ['name' => 'x']) Belum hadir</div>
    <div class="val">{{ $stats['absent_today'] }}</div><div class="sub">belum ada scan hari ini</div></div>
  <div class="card stat"><div class="lbl">@include('admin.partials.icon', ['name' => 'fingerprint']) Scan hari ini</div>
    <div class="val">{{ number_format($stats['scans_today']) }}</div><div class="sub">{{ number_format($stats['scans_total']) }} scan sepanjang waktu</div></div>
  <div class="card stat"><div class="lbl">@include('admin.partials.icon', ['name' => 'device']) Mesin</div>
    <div class="val">{{ $stats['devices'] }}</div>
    <div class="sub">Webhook terakhir: {{ $stats['last_webhook'] ? \Carbon\Carbon::parse($stats['last_webhook'])->diffForHumans() : '-' }}</div></div>
</div>

<div class="grid g-side mt">
  <div class="card">
    <div class="card-h"><div><h2>Kehadiran 14 hari terakhir</h2><p>Jumlah karyawan yang scan per hari</p></div></div>
    <div class="card-b"><div style="height:280px"><canvas id="chart"></canvas></div></div>
  </div>
  <div class="card">
    <div class="card-h"><h2>Scan terbaru</h2><a href="{{ route('admin.attendances.index') }}" class="btn btn-sm">Semua</a></div>
    <div class="table-wrap"><table class="t"><tbody>
      @forelse ($recent as $a)
        <tr>
          <td><strong>{{ $a->employee_name }}</strong><br><small class="muted">{{ \Carbon\Carbon::parse($a->scan_at)->format('d M, H:i') }}</small></td>
          <td class="actions">@include('admin.partials.scan-status', ['status' => $a->scan_status])</td>
        </tr>
      @empty
        <tr><td class="empty">Belum ada data.</td></tr>
      @endforelse
    </tbody></table></div>
  </div>
</div>

<div class="card mt">
  <div class="card-h"><div><h2>Papan kehadiran hari ini</h2><p>Scan masuk pertama dan pulang terakhir per karyawan</p></div></div>
  <div class="table-wrap"><table class="t">
    <thead><tr><th>Karyawan</th><th>PIN</th><th>Masuk</th><th>Pulang</th><th class="num">Scan</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($board as $row)
      <tr>
        <td><a class="person" href="{{ route('admin.employees.show', $row->employee) }}" style="color:inherit">@include('admin.partials.avatar', ['employee' => $row->employee]) {{ $row->employee->name }}</a></td>
        <td class="mono">{{ $row->employee->pin }}</td>
        <td>{{ $row->in ? substr($row->in, 11, 5) : '–' }}</td>
        <td>{{ $row->out ? substr($row->out, 11, 5) : '–' }}</td>
        <td class="num">{{ $row->count }}</td>
        <td>
          @if (! $row->count)<span class="badge b-bad"><span class="dot"></span>Belum scan</span>
          @elseif (! $row->out)<span class="badge b-info"><span class="dot"></span>Sedang bekerja</span>
          @else<span class="badge b-ok"><span class="dot"></span>Sudah pulang</span>@endif
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">Belum ada karyawan. <a href="{{ route('admin.employees.create') }}">Tambah karyawan</a></td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  new Chart(document.getElementById('chart'), {
    data: {
      labels: @json($chart['labels']),
      datasets: [
        { type: 'bar', label: 'Karyawan hadir', data: @json($chart['people']), backgroundColor: '#2563eb', borderRadius: 4, maxBarThickness: 28 },
      ]
    },
    options: {
      maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip: { callbacks: { afterLabel: (c) => 'Total scan: ' + @json($chart['scans'])[c.dataIndex] } } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' } }, x: { grid: { display: false } } }
    }
  });
</script>
@endpush
