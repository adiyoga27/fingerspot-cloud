@extends('admin.layouts.app')
@section('title', $device->exists ? 'Ubah Mesin' : 'Tambah Mesin')
@section('content')
<div class="page-head"><div>
  <div class="crumbs"><a href="{{ route('admin.devices.index') }}">Mesin</a> / {{ $device->exists ? $device->name : 'Baru' }}</div>
  <h1>{{ $device->exists ? 'Ubah mesin' : 'Tambah mesin' }}</h1>
</div></div>
<div class="card" style="max-width:720px">
  <form method="POST" enctype="multipart/form-data" action="{{ $device->exists ? route('admin.devices.update', $device) : route('admin.devices.store') }}" class="card-b">
    @csrf @if ($device->exists) @method('PUT') @endif
    <div class="field"><label>Nama mesin</label><input class="input" name="name" value="{{ old('name', $device->name) }}" maxlength="50" required></div>
    <div class="field"><label>Cloud ID</label><input class="input mono" name="cloud_id" value="{{ old('cloud_id', $device->cloud_id) }}" maxlength="50" required>
      <div class="hint">Lihat di portal developer.fingerspot.io → Device. Pastikan Webhook URL mesin diarahkan ke <code>{{ url('/api/webhook') }}</code>.</div></div>
    @if ($device->exists)
      <div class="field"><label class="check"><input type="checkbox" name="move_employees" value="1" checked> Jika Cloud ID diganti, pindahkan karyawan ke Cloud ID baru</label></div>
    @endif
    <div class="field"><label>Foto mesin (opsional)</label><input class="input" type="file" name="thumbnail" accept="image/*" style="padding-top:6px"></div>
    <div class="form-actions">
      <a href="{{ url()->previous() }}" class="btn">Batal</a>
      <button class="btn btn-primary">Simpan</button>
    </div>
  </form>
</div>
@endsection
