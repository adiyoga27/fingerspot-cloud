@extends('admin.layouts.app')
@section('title', $attendance->exists ? 'Ubah Absensi' : 'Input Absensi')
@section('content')
<div class="page-head"><div>
  <div class="crumbs"><a href="{{ route('admin.attendances.index') }}">Data Absensi</a> / {{ $attendance->exists ? 'Ubah' : 'Input manual' }}</div>
  <h1>{{ $attendance->exists ? 'Ubah scan' : 'Input scan manual' }}</h1>
</div></div>
<div class="card" style="max-width:640px">
  <form method="POST" action="{{ $attendance->exists ? route('admin.attendances.update', $attendance) : route('admin.attendances.store') }}" class="card-b">
    @csrf @if ($attendance->exists) @method('PUT') @endif
    <div class="field"><label>Karyawan</label>
      <select class="input" name="employee_id" required>
        <option value="">Pilih karyawan</option>
        @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id', $attendance->employee_id) == $e->id)>{{ $e->name }} — PIN {{ $e->pin }}</option>@endforeach
      </select></div>
    <div class="field"><label>Waktu scan</label>
      <input type="datetime-local" step="1" class="input" name="scan_at" value="{{ old('scan_at', $attendance->scan_at ? \Carbon\Carbon::parse($attendance->scan_at)->format('Y-m-d\TH:i:s') : '') }}" required></div>
    <div class="form-grid">
      <div class="field"><label>Status</label><select class="input" name="scan_status">
        @foreach (\App\Services\FingerspotApi::STATUS as $k => $v)<option value="{{ $k }}" @selected((string) old('scan_status', $attendance->scan_status) === (string) $k)>{{ $v }}</option>@endforeach</select></div>
      <div class="field"><label>Verifikasi</label><select class="input" name="scan_verify">
        @foreach (\App\Services\FingerspotApi::VERIFY as $k => $v)<option value="{{ $k }}" @selected((string) old('scan_verify', $attendance->scan_verify) === (string) $k)>{{ $v }}</option>@endforeach</select></div>
    </div>
    <div class="form-actions"><a href="{{ url()->previous() }}" class="btn">Batal</a><button class="btn btn-primary">Simpan</button></div>
  </form>
</div>
@endsection
