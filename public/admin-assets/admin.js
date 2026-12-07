document.addEventListener('click', function (e) {
  var t = e.target.closest('[data-toggle-nav]');
  if (t) { document.body.classList.toggle('nav-open'); return; }
  if (document.body.classList.contains('nav-open') && !e.target.closest('.sidebar')) document.body.classList.remove('nav-open');

  var open = e.target.closest('[data-modal]');
  if (open) { e.preventDefault(); document.getElementById(open.dataset.modal).classList.add('open'); return; }
  if (e.target.classList.contains('modal') || e.target.closest('[data-close]')) {
    var m = e.target.closest('.modal'); if (m) m.classList.remove('open');
  }
});
document.addEventListener('submit', function (e) {
  var msg = e.target.dataset.confirm;
  if (msg && !confirm(msg)) { e.preventDefault(); return; }
  // Use the clicked button; disable only after the browser has read its name/value.
  var b = (e.submitter && e.submitter.dataset.loading) ? e.submitter : e.target.querySelector('[data-loading]');
  if (b) {
    setTimeout(function () {
      e.target.querySelectorAll('button').forEach(function (x) { x.disabled = true; });
      b.innerHTML = '<span class="spin" style="width:14px;height:14px"></span> ' + b.dataset.loading;
    }, 0);
  }
});
document.addEventListener('change', function (e) {
  if (e.target.matches('[data-check-all]')) {
    document.querySelectorAll(e.target.dataset.checkAll).forEach(function (c) { c.checked = e.target.checked; });
  }
  if (e.target.matches('[data-autosubmit]')) e.target.form.submit();
});

/* ---- Live device replies ---------------------------------------------- */
(function () {
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content;
  var ICON_OK = '<svg class="icon" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>';
  var ICON_X = '<svg class="icon" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>';
  var RELOAD_TYPES = ['get_userid_list', 'get_userinfo'];

  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

  function render(row, state, html) {
    row.className = 'live-row ' + state;
    row.querySelector('.st').innerHTML = state === 'wait' ? '<span class="spin"></span>' : (state === 'ok' ? ICON_OK : ICON_X);
    row.querySelector('.res').innerHTML = html;
  }

  function wait(row) {
    var p = JSON.parse(row.dataset.pending);
    var timeout = p.type === 'restart_device' ? 120 : 60;
    var started = Date.now();
    row.innerHTML = '<div class="st"></div><div class="body"><strong>' + esc(p.label) + '</strong> <small class="mono">trans_id ' + esc(p.trans_id) + '</small>' +
      '<div class="res"></div></div>' + (p.log_url ? '<a class="btn btn-sm" href="' + p.log_url + '">Log</a>' : '');
    render(row, 'wait', '<span class="ink2">Menunggu balasan mesin… <span class="secs">0</span> dtk</span>');

    var timer = setInterval(function () {
      var secs = Math.round((Date.now() - started) / 1000);
      var s = row.querySelector('.secs'); if (s) s.textContent = secs;
      if (secs >= timeout) {
        clearInterval(timer);
        render(row, 'fail', '<span style="color:var(--bad)"><b>Mesin tidak membalas dalam ' + timeout + ' detik.</b></span> ' +
          '<span class="ink2">Kemungkinan mesin mati, tidak terhubung internet, atau Webhook URL di portal Fingerspot salah. ' +
          'Perintah tetap tersimpan di cloud Fingerspot dan bisa dijalankan saat mesin online lagi.</span>');
        return;
      }
      if (secs % 2) return; // poll every 2s
      var url = p.url + '?trans_id=' + encodeURIComponent(p.trans_id) + '&since=' + p.since + (p.type ? '&type=' + encodeURIComponent(p.type) : '');
      fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (!j.received || row.classList.contains('ok')) return;
          clearInterval(timer);
          var r = j.reply, took = Math.max(0, Math.round((Date.now() - started) / 1000));
          var html = '<b>' + esc(r.summary) + '</b> <small>· dibalas ' + esc(r.received_at) + ' (±' + took + ' dtk)</small> ' +
            '<a href="' + r.url + '">lihat data</a>';
          if (RELOAD_TYPES.indexOf(r.type) !== -1 && document.querySelector('[data-reload-on-reply]')) {
            html += ' · <a href="#" onclick="location.reload();return false">muat ulang tabel</a>';
          }
          render(row, 'ok', html);
          var badge = document.querySelector('[data-health]');
          if (badge) badge.outerHTML = '<span class="badge b-ok" data-health><span class="dot"></span>Online · baru saja merespons</span>';
        })
        .catch(function () {});
    }, 1000);
  }

  function addPending(p) {
    var panel = document.getElementById('live-panel');
    if (!panel) return;
    panel.hidden = false;
    var row = document.createElement('div');
    row.className = 'live-row';
    row.dataset.pending = JSON.stringify(p);
    panel.querySelector('.live-rows').prepend(row);
    wait(row);
    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  document.querySelectorAll('.live-row[data-pending]').forEach(wait);

  // "Cek mesin" buttons
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-check-device]');
    if (!b) return;
    e.preventDefault();
    b.disabled = true;
    var old = b.innerHTML; b.innerHTML = 'Mengirim…';
    fetch(b.dataset.checkDevice, { method: 'POST', credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.ok) addPending(j.pending);
        else alert('Gagal mengirim ke Fingerspot: ' + j.error);
      })
      .catch(function () { alert('Gagal menghubungi server.'); })
      .finally(function () { b.disabled = false; b.innerHTML = old; });
  });
})();
