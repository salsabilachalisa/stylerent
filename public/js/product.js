/* StyleRent — halaman produk: cek ketersediaan langsung ke server saat tanggal/ukuran berubah. */
(function () {
  'use strict';
  var form = document.getElementById('rent-form');
  if (!form) return;

  var startEl = document.getElementById('start');
  var endEl = document.getElementById('end');
  var errEl = document.getElementById('rent-error');
  var availEl = document.getElementById('availability');
  var btn = document.getElementById('btn-add');
  var maxDays = parseInt(form.dataset.maxDays, 10) || 14;
  var url = form.dataset.url;
  var timer = null, reqId = 0, lastDays = 2;

  var rupiah = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); };

  function dayNum(s) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
    if (!m) return NaN;
    return Math.floor(Date.UTC(+m[1], +m[2] - 1, +m[3]) / 86400000);
  }
  function addDays(s, n) {
    var d = new Date((dayNum(s) + n) * 86400000);
    return d.getUTCFullYear() + '-' + String(d.getUTCMonth() + 1).padStart(2, '0') + '-' + String(d.getUTCDate()).padStart(2, '0');
  }
  function fmtDate(s) {
    return new Date(dayNum(s) * 86400000).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
  }
  function selectedSize() {
    var r = form.querySelector('input[name="size"]:checked');
    return r ? r.value : '';
  }
  function setSummary(days, sub, total) {
    document.getElementById('calc-days').textContent = days ? days + ' hari' : '-';
    document.getElementById('calc-sub').textContent = sub != null ? rupiah(sub) : '-';
    document.getElementById('calc-total').textContent = total != null ? rupiah(total) : '-';
  }

  function syncEndRange() {
    var s = startEl.value;
    if (isNaN(dayNum(s))) return;
    endEl.min = addDays(s, 1);
    endEl.max = addDays(s, maxDays);
    var e = endEl.value;
    if (isNaN(dayNum(e)) || dayNum(e) <= dayNum(s) || dayNum(e) > dayNum(s) + maxDays) {
      endEl.value = addDays(s, Math.min(maxDays, Math.max(1, lastDays)));
    }
  }

  function check() {
    var id = ++reqId;
    errEl.textContent = '';
    if (isNaN(dayNum(startEl.value)) || isNaN(dayNum(endEl.value))) {
      errEl.textContent = 'Tanggal tidak valid. Pilih tanggal dari kalender.';
      availEl.innerHTML = ''; setSummary(); btn.disabled = true;
      return;
    }
    var q = '?start=' + encodeURIComponent(startEl.value) + '&end=' + encodeURIComponent(endEl.value) + '&size=' + encodeURIComponent(selectedSize());
    btn.disabled = true;
    fetch(url + q, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (id !== reqId) return; // abaikan respons usang
        if (!d.valid) {
          errEl.textContent = d.error || 'Tanggal tidak valid.';
          availEl.innerHTML = ''; setSummary(); btn.disabled = true;
          return;
        }
        lastDays = d.days;
        setSummary(d.days, d.subtotal, d.total);

        // aktif/nonaktifkan tombol ukuran
        var freeBySize = {};
        d.sizes.forEach(function (s) { freeBySize[s.size] = s.free; });
        form.querySelectorAll('input[name="size"]').forEach(function (r) { r.disabled = (freeBySize[r.value] || 0) < 1; });

        // jika ukuran terpilih penuh, pindah ke ukuran lain yang tersedia
        var cur = form.querySelector('input[name="size"]:checked');
        if (!cur || cur.disabled) {
          var alt = Array.prototype.find.call(form.querySelectorAll('input[name="size"]'), function (r) { return !r.disabled; });
          if (alt) { alt.checked = true; cur = alt; }
        }

        var size = cur ? cur.value : '';
        var free = size ? (freeBySize[size] || 0) : 0;
        if (free > 0) {
          availEl.innerHTML = '<p class="text-emerald-700 flex items-center gap-1.5"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Tersedia — sisa ' + free + ' unit ukuran ' + esc(size) + ' pada tanggal ini.</p>';
          btn.disabled = false;
        } else {
          var allFull = d.sizes.every(function (s) { return s.free < 1; });
          var html = '<p class="text-rose-700 flex items-start gap-1.5"><i class="fa-solid fa-circle-xmark mt-0.5" aria-hidden="true"></i><span>' +
            (allFull ? 'Semua ukuran penuh pada tanggal ini.' : 'Ukuran ini tidak tersedia pada tanggal ini.') + '</span></p>';
          if (d.next_start) {
            html += '<p class="text-xs text-ink-700 mt-1 ml-5">Tanggal terdekat yang tersedia untuk ukuran ' + esc(size) + ': <button type="button" data-use-date="' + esc(d.next_start) + '" class="underline text-gold-800 font-semibold">' + fmtDate(d.next_start) + '</button></p>';
          }
          availEl.innerHTML = html;
          btn.disabled = true;
        }
      })
      .catch(function () {
        if (id !== reqId) return;
        errEl.textContent = 'Gagal memeriksa ketersediaan. Periksa koneksi lalu coba lagi.';
        btn.disabled = true;
      });
  }

  function schedule() { clearTimeout(timer); timer = setTimeout(check, 150); }

  startEl.addEventListener('change', function () { syncEndRange(); schedule(); });
  endEl.addEventListener('change', schedule);
  form.querySelectorAll('input[name="size"]').forEach(function (r) { r.addEventListener('change', schedule); });
  availEl.addEventListener('click', function (e) {
    var b = e.target.closest('[data-use-date]');
    if (!b) return;
    var s = b.getAttribute('data-use-date');
    startEl.value = s; endEl.value = addDays(s, lastDays);
    syncEndRange(); check();
  });

  syncEndRange();
  check();
})();
