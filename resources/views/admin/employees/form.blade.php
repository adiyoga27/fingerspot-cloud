@extends('admin.layouts.app')
@section('title', $employee->exists ? 'Ubah Karyawan' : 'Tambah Karyawan')
@section('content')
<div class="page-head"><div>
  <div class="crumbs"><a href="{{ route('admin.employees.index') }}">Karyawan</a> / {{ $employee->exists ? $employee->name : 'Baru' }}</div>
  <h1>{{ $employee->exists ? 'Ubah karyawan' : 'Tambah karyawan' }}</h1>
</div></div>
<div class="card" style="max-width:760px">
  <form method="POST" enctype="multipart/form-data" action="{{ $employee->exists ? route('admin.employees.update', $employee) : route('admin.employees.store') }}" class="card-b">
    @csrf @if ($employee->exists) @method('PUT') @endif
    <div class="form-grid">
      <div class="field"><label>Nama</label><input class="input" name="name" value="{{ old('name', $employee->name) }}" required></div>
      <div class="field"><label>PIN (ID di mesin)</label><input class="input mono" type="number" min="1" name="pin" value="{{ old('pin', $employee->pin) }}" required>
        <div class="hint">Harus sama dengan User ID di mesin absensi.</div></div>
      <div class="field"><label>Mesin</label>
        <select class="input" name="client_id" required>
          @foreach ($devices as $d)<option value="{{ $d->cloud_id }}" @selected(old('client_id', $employee->client_id) == $d->cloud_id)>{{ $d->name }} ({{ $d->cloud_id }})</option>@endforeach
        </select></div>
      <div class="field"><label>Foto (opsional)</label><input class="input" type="file" name="avatar" accept="image/*" style="padding-top:6px"></div>
    </div>
    <div class="field"><label class="check"><input type="checkbox" name="push_to_device" value="1" @checked(old('push_to_device', ! $employee->exists))> Kirim nama &amp; PIN ke mesin (set_userinfo)</label>
      <div class="hint">Sidik jari/wajah didaftarkan terpisah lewat <b>Registrasi online</b> di halaman detail, atau langsung di mesin.</div></div>
    @if ($employee->exists)
      <div class="field"><label class="check"><input type="checkbox" name="sync_attendance_name" value="1" checked> Perbarui nama di riwayat absensi lama</label></div>
    @endif
    <div class="form-actions">
      <a href="{{ url()->previous() }}" class="btn">Batal</a>
      <button class="btn btn-primary">Simpan</button>
    </div>
  </form>
</div>
@endsection
