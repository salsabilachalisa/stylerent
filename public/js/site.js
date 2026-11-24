/* StyleRent — skrip umum (menu seluler, hitung mundur, pratinjau file, cetak, auto-submit filter). */
(function () {
  'use strict';

  // Menu seluler
  var btn = document.getElementById('menu-toggle');
  var menu = document.getElementById('mobile-menu');
  if (btn && menu) {
    btn.addEventListener('click', function () {
      var open = menu.classList.toggle('hidden') === false;
      btn.setAttribute('aria-expanded', String(open));
      btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    });
  }

  // Notifikasi hilang otomatis setelah 20 detik (klik untuk menutup lebih cepat)
  var flash = document.getElementById('flash');
  if (flash) {
    var hide = function () {
      flash.style.opacity = '0';
      setTimeout(function () { if (flash.parentNode) flash.parentNode.removeChild(flash); }, 500);
    };
    setTimeout(hide, parseInt(flash.getAttribute('data-dismiss-after'), 10) || 20000);
    flash.addEventListener('click', hide);
    flash.style.cursor = 'pointer';
    flash.setAttribute('title', 'Klik untuk menutup');
  }

  // Rating bintang: tampilkan teks pilihan
  document.querySelectorAll('.star-rating').forEach(function (grp) {
    var out = grp.parentNode.querySelector('.star-text');
    grp.addEventListener('change', function (e) { if (out && e.target.dataset) out.textContent = e.target.dataset.text || ''; });
  });

  // Filter yang langsung terkirim saat pilihan diubah
  document.querySelectorAll('form[data-autosubmit] select').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  // Tombol cetak
  document.querySelectorAll('[data-print]').forEach(function (el) {
    el.addEventListener('click', function () { window.print(); });
  });

  // Pratinjau gambar sebelum diunggah
  document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var img = document.getElementById(input.getAttribute('data-preview'));
      var f = input.files && input.files[0];
      if (!img) return;
      if (f && f.type.indexOf('image/') === 0) {
        img.src = URL.createObjectURL(f);
        img.classList.remove('hidden');
      } else {
        img.classList.add('hidden');
      }
    });
  });

  // Hitung mundur batas pembayaran
  var cd = document.getElementById('countdown');
  if (cd && cd.getAttribute('data-expires')) {
    var end = new Date(cd.getAttribute('data-expires')).getTime();
    var pad = function (n) { return String(n).padStart(2, '0'); };
    var tick = function () {
      var left = end - Date.now();
      if (left <= 0) {
        cd.textContent = '00:00:00';
        clearInterval(timer);
        window.location.reload();
        return;
      }
      var h = Math.floor(left / 3600000), m = Math.floor((left % 3600000) / 60000), s = Math.floor((left % 60000) / 1000);
      cd.textContent = pad(h) + ':' + pad(m) + ':' + pad(s);
    };
    var timer = setInterval(tick, 1000);
    tick();
  }
})();
