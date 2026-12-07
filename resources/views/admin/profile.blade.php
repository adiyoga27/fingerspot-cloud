@extends('admin.layouts.app')
@section('title', 'Profil')
@section('content')
<div class="page-head"><div><h1>Profil saya</h1><p>{{ '@'.$user->username }} · {{ ucfirst($user->role) }}</p></div></div>
<div class="card" style="max-width:640px">
  <form method="POST" action="{{ route('admin.profile.update') }}" class="card-b">
    @csrf @method('PUT')
    <div class="field"><label>Nama</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required></div>
    <div class="field"><label>Email</label><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
    <h3 style="margin:20px 0 10px">Ganti password</h3>
    <div class="field"><label>Password saat ini</label><input class="input" type="password" name="current_password" autocomplete="current-password"></div>
    <div class="form-grid">
      <div class="field"><label>Password baru</label><input class="input" type="password" name="password" minlength="8" autocomplete="new-password"></div>
      <div class="field"><label>Ulangi password baru</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary">Simpan</button></div>
  </form>
</div>
@endsection
