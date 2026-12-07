@extends('admin.layouts.app')
@section('title', 'User & Login')
@section('content')
<div class="page-head">
  <div><h1>User &amp; Login</h1><p>Role <b>admin</b> bisa masuk panel ini dan aplikasi. Role <b>user</b> hanya untuk login aplikasi (API).</p></div>
  <a href="{{ route('admin.users.create') }}" class="btn btn-primary">@include('admin.partials.icon', ['name' => 'plus']) Tambah user</a>
</div>
<div class="card">
  <div class="card-h"><form class="filters" method="GET">
    <div class="field"><input class="input sm" name="q" value="{{ request('q') }}" placeholder="Cari nama, username, email"></div>
    <div class="field"><select class="input sm" name="role" data-autosubmit><option value="">Semua role</option>
      <option value="admin" @selected(request('role') === 'admin')>Admin</option><option value="user" @selected(request('role') === 'user')>User</option></select></div>
    <button class="btn btn-sm">@include('admin.partials.icon', ['name' => 'search']) Cari</button></form></div>
  <div class="table-wrap"><table class="t">
    <thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Login panel terakhir</th><th class="num">Sesi app</th><th></th></tr></thead>
    <tbody>
    @forelse ($users as $u)
      <tr>
        <td><div class="person"><span class="avatar">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span><strong>{{ $u->name }}</strong>@if ($u->is(auth()->user()))<span class="badge b-brand">Anda</span>@endif</div></td>
        <td class="mono">{{ $u->username }}</td>
        <td>{{ $u->email }}</td>
        <td><span class="badge {{ $u->role === 'admin' ? 'b-brand' : '' }}">{{ ucfirst($u->role) }}</span></td>
        <td>@if ($u->is_active ?? true)<span class="badge b-ok"><span class="dot"></span>Aktif</span>@else<span class="badge b-bad"><span class="dot"></span>Nonaktif</span>@endif</td>
        <td>{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : '–' }}</td>
        <td class="num">{{ $u->tokens_count }}</td>
        <td class="actions">
          @if ($u->tokens_count)
          <form method="POST" action="{{ route('admin.users.revoke-tokens', $u) }}" class="inline" data-confirm="Cabut semua token login aplikasi milik {{ $u->username }}? User harus login ulang di aplikasi.">@csrf
            <button class="btn btn-sm btn-icon" title="Cabut token aplikasi">@include('admin.partials.icon', ['name' => 'key'])</button></form>
          @endif
          <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-icon" title="Ubah">@include('admin.partials.icon', ['name' => 'edit'])</a>
          @unless ($u->is(auth()->user()))
          <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" data-confirm="Hapus user {{ $u->username }}?">@csrf @method('DELETE')
            <button class="btn btn-sm btn-icon btn-danger" title="Hapus">@include('admin.partials.icon', ['name' => 'trash'])</button></form>
          @endunless
        </td>
      </tr>
    @empty
      <tr><td colspan="8" class="empty">Tidak ada user.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $users->links('admin.partials.pagination') }}
</div>
@endsection
