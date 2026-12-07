@php $appName = \App\Models\AdminSetting::get('company_name', 'Fingerspot Admin'); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk · {{ $appName }}</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}">
  <link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v={{ filemtime(public_path('admin-assets/admin.css')) }}">
</head>
<body>
<div class="auth">
  <div class="auth-side">
    <div class="brand" style="padding:0">
      <div class="logo">@include('admin.partials.icon', ['name' => 'fingerprint'])</div>
      <div>{{ $appName }}</div>
    </div>
    <div>
      <h2>Kelola absensi, karyawan, dan mesin Fingerspot dari satu tempat.</h2>
      <p>Data scan masuk otomatis lewat webhook. Tarik log, kirim user ke mesin, dan lihat rekap kehadiran tanpa membuka portal Fingerspot.</p>
    </div>
    <small class="muted">© {{ date('Y') }} {{ $appName }}</small>
  </div>
  <div class="auth-form">
    <div class="box">
      <h1 style="font-size:24px">Masuk ke panel admin</h1>
      <p class="ink2" style="margin:6px 0 24px">Gunakan username atau email akun admin.</p>
      @if ($errors->any())
        <div class="alert alert-bad">@include('admin.partials.icon', ['name' => 'alert'])<div>{{ $errors->first() }}</div></div>
      @endif
      <form method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <div class="field">
          <label for="username">Username atau email</label>
          <input class="input" id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label></div>
        <button class="btn btn-primary" style="width:100%;height:40px">Masuk</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
