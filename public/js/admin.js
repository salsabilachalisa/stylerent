/* StyleRent — admin: tambah/hapus baris ukuran pada form produk. */
(function () {
  'use strict';
  var wrap = document.getElementById('size-rows');
  var add = document.getElementById('add-size');
  if (!wrap || !add) return;

  var next = wrap.querySelectorAll('.size-row').length;

  function rowHtml(i) {
    return '<label class="sr-only" for="size-' + i + '">Ukuran</label>' +
      '<input type="text" id="size-' + i + '" name="sizes[' + i + '][size]" placeholder="Ukuran (S/M/L/40)" maxlength="10" class="field !w-40" required>' +
      '<label class="sr-only" for="stock-' + i + '">Stok</label>' +
      '<input type="number" id="stock-' + i + '" name="sizes[' + i + '][stock]" value="1" min="0" max="1000" class="field !w-28" required>' +
      '<span class="text-xs text-ink-500">unit</span>' +
      '<button type="button" data-remove-size class="ml-1 w-9 h-9 text-ink-500 hover:text-rose-600" aria-label="Hapus baris ukuran"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>';
  }

  add.addEventListener('click', function () {
    var div = document.createElement('div');
    div.className = 'size-row flex items-center gap-2';
    div.innerHTML = rowHtml(next++);
    wrap.appendChild(div);
    div.querySelector('input').focus();
  });

  wrap.addEventListener('click', function (e) {
    var b = e.target.closest('[data-remove-size]');
    if (!b) return;
    var rows = wrap.querySelectorAll('.size-row');
    if (rows.length <= 1) return; // minimal satu ukuran
    b.closest('.size-row').remove();
  });
})();
