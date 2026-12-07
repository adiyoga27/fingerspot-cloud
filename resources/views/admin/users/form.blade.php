@extends('admin.layouts.app')
@section('title', $user->exists ? 'Ubah User' : 'Tambah User')
@section('content')
<div class="page-head"><div>
  <div class="crumbs"><a href="{{ route('admin.users.index') }}">User</a> / {{ $user->exists ? $user->username : 'Baru' }}</div>
  <h1>{{ $user->exists ? 'Ubah user' : 'Tambah user' }}</h1>
</div></div>
<div class="card" style="max-width:760px">
  <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card-b" autocomplete="off">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div class="form-grid">
      <div class="field"><label>Nama</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required></div>
      <div class="field"><label>Username</label><input class="input mono" name="username" value="{{ old('username', $user->username) }}" required></div>
      <div class="field"><label>Email</label><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
      <div class="field"><label>Role</label><select class="input" name="role">
        <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin — panel + aplikasi</option>
        <option value="user" @selected(old('role', $user->role) === 'user')>User — aplikasi saja</option></select></div>
      <div class="field"><label>Password {{ $user->exists ? '(kosongkan jika tidak diganti)' : '' }}</label>
        <input class="input" type="password" name="password" autocomplete="new-password" {{ $user->exists ? '' : 'required' }} minlength="8"></div>
      <div class="field"><label>Ulangi password</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    <div class="field"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))> Akun aktif (bisa masuk panel)</label>
      <div class="hint">Menonaktifkan akun juga mencabut token aplikasinya.</div></div>
    <div class="form-actions"><a href="{{ route('admin.users.index') }}" class="btn">Batal</a><button class="btn btn-primary">Simpan</button></div>
  </form>
</div>
@endsection
