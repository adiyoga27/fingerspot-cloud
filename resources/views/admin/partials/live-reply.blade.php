{{-- Live panel: waits for the device to answer commands through the webhook. --}}
<div class="card live-panel" id="live-panel" @if (! session('fs_pending')) hidden @endif style="margin-bottom:18px">
  <div class="card-h"><div><h2>Balasan langsung dari mesin</h2><p>Panel menunggu mesin menjawab lewat webhook, biasanya beberapa detik bila mesin online.</p></div></div>
  <div class="live-rows">
    @foreach (session('fs_pending', []) as $p)
      <div class="live-row" data-pending='@json($p)'></div>
    @endforeach
  </div>
</div>
