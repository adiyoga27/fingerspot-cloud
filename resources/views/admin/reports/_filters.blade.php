@if ($devices->count() > 1)
<div class="field"><label class="lbl-sm">Mesin</label><select class="input sm" name="cloud_id"><option value="">Semua</option>
  @foreach ($devices as $d)<option value="{{ $d->cloud_id }}" @selected(request('cloud_id') == $d->cloud_id)>{{ $d->name }}</option>@endforeach</select></div>
@endif
