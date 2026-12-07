@php
  use App\Models\AdminSetting;
  $appName = AdminSetting::get('company_name', 'Fingerspot Admin');
  $me = auth()->user();
  $nav = [
    ['sec' => 'Utama'],
    ['admin.dashboard', 'Dashboard', 'home', 'admin.dashboard'],
    ['admin.attendances.index', 'Data Absensi', 'clock', 'admin.attendances.*'],
    ['admin.sync.index', 'Tarik dari Mesin', 'download', 'admin.sync.*'],
    ['sec' => 'Laporan'],
    ['admin.reports.daily', 'Rekap Harian', 'calendar', 'admin.reports.daily'],
    ['admin.reports.monthly', 'Rekap Bulanan', 'chart', 'admin.reports.monthly'],
    ['sec' => 'Master Data'],
    ['admin.employees.index', 'Karyawan', 'users', 'admin.employees.*'],
    ['admin.devices.index', 'Mesin Fingerspot', 'device', 'admin.devices.*'],
    ['sec' => 'Log Fingerspot'],
    ['admin.webhooks.index', 'Webhook Masuk', 'webhook', 'admin.webhooks.*'],
    ['admin.commands.index', 'Perintah API', 'terminal', 'admin.commands.*'],
    ['sec' => 'Sistem'],
    ['admin.users.index', 'User & Login', 'shield', 'admin.users.*'],
    ['admin.settings.edit', 'Pengaturan', 'settings', 'admin.settings.*'],
  ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Dashboard') · {{ $appName }}</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}">
  <link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v={{ filemtime(public_path('admin-assets/admin.css')) }}">
  @stack('head')
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <div class="brand">
      <div class="logo">@include('admin.partials.icon', ['name' => 'fingerprint'])</div>
      <div>{{ $appName }}<small>Panel Absensi</small></div>
    </div>
    <nav class="nav">
      @foreach ($nav as $item)
        @if (isset($item['sec']))
          <div class="sec">{{ $item['sec'] }}</div>
        @else
          <a href="{{ route($item[0]) }}" class="{{ request()->routeIs($item[3]) ? 'active' : '' }}">
            @include('admin.partials.icon', ['name' => $item[2]]) {{ $item[1] }}
          </a>
        @endif
      @endforeach
    </nav>
    <div class="side-foot muted">Zona waktu: {{ AdminSetting::get('timezone') }} ({{ AdminSetting::get('timezone_label') }})</div>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="btn btn-ghost btn-icon menu-btn" data-toggle-nav aria-label="Menu">@include('admin.partials.icon', ['name' => 'menu'])</button>
      <div class="grow"></div>
      <a href="{{ route('admin.profile.edit') }}" class="user-chip" style="color:inherit">
        <span class="avatar">{{ strtoupper(mb_substr($me->name, 0, 1)) }}</span>
        <span><strong>{{ $me->name }}</strong><br><small class="muted">{{ '@'.$me->username }}</small></span>
      </a>
      <form method="POST" action="{{ route('admin.logout') }}" class="inline">
        @csrf
        <button class="btn btn-sm" title="Keluar">@include('admin.partials.icon', ['name' => 'logout']) Keluar</button>
      </form>
    </header>

    <main class="content">
      @include('admin.partials.flash')
      @include('admin.partials.live-reply')
      @yield('content')
    </main>
  </div>
</div>
<script src="{{ asset('admin-assets/admin.js') }}?v={{ filemtime(public_path('admin-assets/admin.js')) }}"></script>
@stack('scripts')
</body>
</html>
