<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/hut.php';
require_login();

$p = hut_params();
$jenis = $p['jenis'];
$rows = hut_rows($p);
$label = hut_jenis_label($jenis);
$isNikah = $jenis === 'pernikahan';
$aktif = $isNikah ? 'hut_pernikahan' : 'hut_pribadi';
$kolomList = hut_distinct('lingkungan');
$kompelkaList = hut_distinct('kompelka');

layout_head('Rekapitulasi ' . $label, $aktif);
?>
<div class="card">
  <div class="card-head">
    <div><h2>Rekapitulasi <?= h($label) ?></h2>
      <p class="sub"><?= $isNikah ? 'Jemaat yang berulang tahun pernikahan pada rentang tanggal di bawah.' : 'Jemaat yang berulang tahun kelahiran pada rentang tanggal di bawah.' ?></p>
    </div>
    <div class="btn-row">
      <a class="btn btn-ghost btn-sm<?= $isNikah ? '' : ' active' ?>" href="hut.php?jenis=pribadi">✧ HUT Pribadi</a>
      <a class="btn btn-ghost btn-sm<?= $isNikah ? ' active' : '' ?>" href="hut.php?jenis=pernikahan">❦ HUT Pernikahan</a>
    </div>
  </div>
  <form method="get" class="form-grid" style="grid-template-columns:repeat(4,minmax(0,1fr)); align-items:end">
    <input type="hidden" name="jenis" value="<?= h($jenis) ?>">
    <div class="field">
      <label>Kolom</label>
      <select name="kolom">
        <option value="">Semua Kolom</option>
        <?= opsi($kolomList, $p['kolom']) ?>
      </select>
    </div>
    <div class="field">
      <label>Kompelka</label>
      <select name="kompelka">
        <option value="">Semua Kompelka</option>
        <?= opsi($kompelkaList, $p['kompelka']) ?>
      </select>
    </div>
    <div class="field">
      <label>Tanggal Dari</label>
      <input type="date" name="dari" value="<?= h($p['dari']) ?>">
    </div>
    <div class="field">
      <label>Tanggal Sampai</label>
      <input type="date" name="sampai" value="<?= h($p['sampai']) ?>">
    </div>
    <div class="field" style="grid-column:1 / -1">
      <label><?= $isNikah ? 'Cari Keluarga' : 'Cari Nama / Keluarga' ?> (opsional)</label>
      <input type="search" name="q" value="<?= h($p['q']) ?>" placeholder="mis. Kimbal">
    </div>
    <div class="form-actions" style="grid-column:1 / -1; margin-top:4px">
      <button class="btn" type="submit">Tampil</button>
      <a class="btn btn-ghost" href="hut.php?jenis=<?= h($jenis) ?>">Reset</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2><?= h($label) ?> · <?= h(tanggal_indo($p['dari'])) ?> s.d. <?= h(tanggal_indo($p['sampai'])) ?></h2>
      <p class="sub" id="hut-count"><?= count($rows) ?> data ditemukan</p>
    </div>
    <div class="btn-row">
      <button class="btn btn-ghost btn-sm" type="button" id="btn-copy">⧉ Copy</button>
      <a class="btn btn-ghost btn-sm" href="hut_cetak.php?<?= h(hut_qs($p)) ?>" target="_blank">🖨 Cetak</a>
      <a class="btn btn-sm" href="hut_excel.php?<?= h(hut_qs($p)) ?>">⤓ Export Excel</a>
    </div>
  </div>

  <div class="toolbar" style="align-items:center; justify-content:space-between">
    <div class="btn-row" style="align-items:center">
      <span class="small muted">Menampilkan</span>
      <select id="hut-perpage" style="width:82px; padding:6px 9px">
        <option value="10" selected>10</option>
        <option value="25">25</option>
        <option value="50">50</option>
        <option value="100">100</option>
        <option value="0">Semua</option>
      </select>
      <span class="small muted">data per halaman</span>
      <span class="small muted" id="hut-shown" style="margin-left:10px"></span>
    </div>
    <div class="btn-row" style="align-items:center">
      <span class="small muted">Filter:</span>
      <input type="search" id="hut-filter" placeholder="cari nama..." style="width:180px; padding:6px 9px">
    </div>
  </div>

  <?php if (!$rows): ?>
    <div class="empty">Tidak ada jemaat yang ber-HUT pada rentang tanggal ini.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table id="hut-table">
      <thead>
        <tr>
          <th style="width:44px">#</th>
          <?php if (!$isNikah): ?><th>Nama Lengkap</th><th style="width:52px">L/P</th><?php endif; ?>
          <th style="width:150px"><?= $isNikah ? 'Tanggal Pernikahan' : 'Tanggal Lahir' ?></th>
          <th style="width:84px">HUT ke</th>
          <th>Keluarga</th>
          <th style="width:84px">Kolom</th>
          <?php if (!$isNikah): ?><th style="width:150px">Kompelka</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $i => $r): ?>
        <tr data-idx="<?= $i + 1 ?>">
          <td><?= $i + 1 ?></td>
          <?php if (!$isNikah): ?>
          <td><strong><?= h($r['nama']) ?></strong></td>
          <td><?= h($r['jk']) ?></td>
          <?php endif; ?>
          <td><?= h(tanggal_indo($r['tanggal'])) ?><?php if (!$isNikah): ?><div class="small muted">lhr: <?= h(tanggal_indo($r['tanggal_asli'])) ?></div><?php endif; ?></td>
          <td class="mono"><?= (int)$r['hut_ke'] ?></td>
          <td><?= h($r['keluarga'] !== '' ? $r['keluarga'] : '-') ?></td>
          <td><?= h($r['kolom'] !== '' ? $r['kolom'] : '-') ?></td>
          <?php if (!$isNikah): ?><td><?= h($r['kompelka'] !== '' ? $r['kompelka'] : '-') ?></td><?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="btn-row" style="margin-top:16px; justify-content:space-between; align-items:center" id="hut-pager"></div>
  <?php endif; ?>
</div>

<script>
(function(){
  var table = document.getElementById('hut-table');
  if (!table) return;
  var tbody = table.tBodies[0];
  var all = Array.prototype.slice.call(tbody.rows);
  var perPageSel = document.getElementById('hut-perpage');
  var filterInput = document.getElementById('hut-filter');
  var pager = document.getElementById('hut-pager');
  var shown = document.getElementById('hut-shown');
  var countEl = document.getElementById('hut-count');
  var page = 1;

  function filtered() {
    var q = (filterInput.value || '').toLowerCase().trim();
    return all.filter(function(tr){ return !q || tr.innerText.toLowerCase().indexOf(q) !== -1; });
  }
  function render() {
    var data = filtered();
    var per = parseInt(perPageSel.value, 10) || 0;
    var pages = per ? Math.max(1, Math.ceil(data.length / per)) : 1;
    if (page > pages) page = pages;
    var start = per ? (page - 1) * per : 0;
    var slice = per ? data.slice(start, start + per) : data;
    all.forEach(function(tr){ tr.style.display = 'none'; });
    slice.forEach(function(tr, i){ tr.style.display = ''; tr.cells[0].textContent = start + i + 1; });
    if (shown) shown.textContent = data.length ? ('menampilkan ' + (start + 1) + '–' + (start + slice.length) + ' dari ' + data.length + ' data') : '';
    if (pager) {
      pager.innerHTML = '';
      if (pages > 1) {
        var prev = document.createElement('button');
        prev.className = 'btn btn-ghost btn-sm'; prev.textContent = '‹';
        prev.disabled = page === 1;
        prev.onclick = function(){ if (page > 1) { page--; render(); } };
        pager.appendChild(prev);
        for (var p = 1; p <= pages; p++) {
          (function(pp){
            var b = document.createElement('button');
            b.className = (pp === page ? 'btn ' : 'btn btn-ghost ') + 'btn-sm';
            b.textContent = pp;
            b.onclick = function(){ page = pp; render(); };
            pager.appendChild(b);
          })(p);
        }
        var next = document.createElement('button');
        next.className = 'btn btn-ghost btn-sm'; next.textContent = '›';
        next.disabled = page === pages;
        next.onclick = function(){ if (page < pages) { page++; render(); } };
        pager.appendChild(next);
      }
    }
  }
  perPageSel.addEventListener('change', function(){ page = 1; render(); });
  filterInput.addEventListener('input', function(){ page = 1; render(); });
  render();

  var btnCopy = document.getElementById('btn-copy');
  if (btnCopy) btnCopy.addEventListener('click', function(){
    var data = filtered();
    var lines = [];
    var heads = Array.prototype.map.call(table.tHead.rows[0].cells, function(c){ return c.innerText.trim(); });
    lines.push(heads.join('\t'));
    data.forEach(function(tr, i){
      var cells = Array.prototype.map.call(tr.cells, function(c){ return c.innerText.replace(/\s+/g, ' ').trim(); });
      cells[0] = String(i + 1);
      lines.push(cells.join('\t'));
    });
    var text = lines.join('\n');
    function done() { btnCopy.textContent = '✓ Tersalin'; setTimeout(function(){ btnCopy.textContent = '⧉ Copy'; }, 1600); }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done, function(){ fallback(text); done(); });
    } else { fallback(text); done(); }
    function fallback(t) {
      var ta = document.createElement('textarea');
      ta.value = t; document.body.appendChild(ta); ta.select();
      try { document.execCommand('copy'); } catch (e) {}
      document.body.removeChild(ta);
    }
  });
})();
</script>
<?php layout_foot(); ?>
