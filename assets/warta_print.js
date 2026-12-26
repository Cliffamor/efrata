/*
 * Pemberkasan halaman Warta Jemaat: membagi blok isi warta ke tepat 4 halaman A4,
 * mengecilkan huruf proporsional bila isi terlalu penuh, dan merenggangkan jarak
 * antar blok bila isi kurang penuh sehingga 4 halaman terisi.
 */
(function () {
  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  }

  ready(function () {
    var sheet = document.getElementById('warta-sheet');
    var src = document.getElementById('warta-src');
    if (!sheet || !src) return;

    var MM = 96 / 25.4;
    var PAGES = 4;
    var CONTENT_W = 186 * MM;          // 210mm - 2 x 12mm margin
    var CAP = (273 - 2) * MM;          // tinggi isi A4 (297 - 24mm) dikurangi toleransi

    var blocks = Array.prototype.slice.call(src.children);
    if (!blocks.length) return;

    // --- Ukur tinggi alami tiap blok pada lebar isi A4 ---
    var measure = document.createElement('div');
    measure.style.cssText = 'position:absolute;left:-99999px;top:0;visibility:hidden;width:' + CONTENT_W + 'px;';
    document.body.appendChild(measure);
    blocks.forEach(function (b) { measure.appendChild(b.cloneNode(true)); });
    void measure.offsetHeight;
    var heights = Array.prototype.slice.call(measure.children).map(function (c) {
      return c.getBoundingClientRect().height;
    });
    measure.remove();

    var total = heights.reduce(function (a, b) { return a + b; }, 0) || 1;

    // --- Bagi rata ke 4 kelompok berdasarkan tinggi kumulatif ---
    function partition() {
      var groups = [], cur = [], cum = 0, ti = 0;
      var targets = [];
      for (var i = 1; i < PAGES; i++) targets.push(total * i / PAGES);
      blocks.forEach(function (b, idx) {
        cur.push(idx);
        cum += heights[idx];
        var leftBlocks = blocks.length - idx - 1;
        var leftPages = PAGES - groups.length - 1;
        if (ti < targets.length && cum >= targets[ti] && leftBlocks >= leftPages && cur.length > 0) {
          groups.push(cur);
          cur = [];
          ti++;
        }
      });
      if (cur.length) groups.push(cur);
      while (groups.length < PAGES) groups.push([]);
      // pastikan tidak ada halaman kosong
      for (var g = 0; g < PAGES; g++) {
        if (groups[g].length === 0) {
          for (var k = g - 1; k >= 0; k--) {
            if (groups[k].length > 1) { groups[g].unshift(groups[k].pop()); break; }
          }
        }
      }
      return groups;
    }

    var groups = partition();
    var maxH = 1;
    groups.forEach(function (g) {
      var h = g.reduce(function (a, i) { return a + heights[i]; }, 0);
      if (h > maxH) maxH = h;
    });
    // hanya mengecil (tidak memperbesar), supaya alur teks tetap sama dengan hasil ukur
    var scale = Math.min(1, CAP / maxH);
    if (scale < 0.2) scale = 0.2;

    // --- Bangun 4 halaman ---
    src.parentNode.removeChild(src);
    Array.prototype.forEach.call(sheet.querySelectorAll('.w-page'), function (p) { p.parentNode.removeChild(p); });

    groups.forEach(function (g, pi) {
      var page = document.createElement('div');
      page.className = 'w-page';

      var clip = document.createElement('div');
      clip.className = 'w-clip';

      var inner = document.createElement('div');
      inner.className = 'w-in';
      inner.style.width = (100 / scale) + '%';
      inner.style.height = (CAP / scale) + 'px';
      inner.style.transform = 'scale(' + scale + ')';
      inner.style.transformOrigin = 'top left';
      if (g.length > 1) inner.style.justifyContent = 'space-between';
      g.forEach(function (idx) { inner.appendChild(blocks[idx]); });

      clip.appendChild(inner);
      page.appendChild(clip);

      var num = document.createElement('div');
      num.className = 'w-pagenum no-print';
      num.textContent = 'Halaman ' + (pi + 1) + ' dari ' + PAGES;
      page.appendChild(num);

      sheet.appendChild(page);
    });

    sheet.dataset.pages = String(PAGES);
    sheet.dataset.scale = String(Math.round(scale * 100) / 100);
  });
})();
