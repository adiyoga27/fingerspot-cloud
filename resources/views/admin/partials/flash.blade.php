@if (session('success'))
  <div class="alert alert-ok">@include('admin.partials.icon', ['name' => 'check'])<div>{{ session('success') }}</div></div>
@endif
@if (session('error'))
  <div class="alert alert-bad">@include('admin.partials.icon', ['name' => 'alert'])<div>{{ session('error') }}</div></div>
@endif
@if ($errors->any() && ! request()->routeIs('admin.login'))
  <div class="alert alert-bad">@include('admin.partials.icon', ['name' => 'alert'])
    <div>Periksa kembali isian:<ul style="margin:4px 0 0;padding-left:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  </div>
@endif
