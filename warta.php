<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
$pdo = db();

$latestWarta = (string)$pdo->query("SELECT tanggal FROM warta ORDER BY tanggal DESC, id DESC LIMIT 1")->fetchColumn();

[$hutOff, $hutDays] = hut_range_settings();
$acuanSaved = setting('hut_edisi_acuan');
$acuanDefault = preg_match('/^\d{4}-\d{2}-\d{2}$/', $acuanSaved) ? $acuanSaved : ($latestWarta !== '' ? $latestWarta : date('Y-m-d'));
$inAcuan = $acuanDefault;
$inDari = date('Y-m-d', strtotime($acuanDefault . " +{$hutOff} day"));
$inSampai = date('Y-m-d', strtotime($inDari . ' +' . ($hutDays - 1) . ' day'));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('act') === 'hut_range') {
    csrf_check();
    $inAcuan = post('edisi_acuan');
    $inDari = post('dari');
    $inSampai = post('sampai');
    $okFmt = fn($s) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $s);
    $a = $okFmt($inAcuan) ? strtotime($inAcuan) : false;
    $d1 = $okFmt($inDari) ? strtotime($inDari) : false;
    $d2 = $okFmt($inSampai) ? strtotime($inSampai) : false;
    if (!$a || !$d1 || !$d2) {
        $error = 'Lengkapi tanggal edisi acuan, tanggal mulai, dan tanggal selesai.';
    } elseif ($d1 < $a) {
        $error = 'Tanggal mulai HUT tidak boleh sebelum tanggal edisi acuan.';
    } elseif ($d2 < $d1) {
        $error = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
    } else {
        $off = (int)round(($d1 - $a) / 86400);
        $days = (int)round(($d2 - $d1) / 86400) + 1;
        if ($off > 60) $error = 'Selisih tanggal mulai dari edisi acuan maksimal 60 hari.';
        elseif ($days > 120) $error = 'Rentang HUT maksimal 120 hari.';
        else {
            set_setting('hut_hari_mulai', (string)$off);
            set_setting('hut_jumlah_hari', (string)$days);
            set_setting('hut_edisi_acuan', $inAcuan);
            settings_all(true);
            flash('Rentang tanggal HUT warta jemaat berhasil disimpan (' . rentang_tanggal_indo($inAcuan) . ' untuk edisi ' . tanggal_indo($inAcuan) . ').');
            redirect('warta.php');
        }
    }
}

// Penanda kalender: jumlah ulang tahun kelahiran / pernikahan per tanggal (MM-DD)
$markL = []; $markN = []; $seenN = [];
foreach ($pdo->query("SELECT nama, nama_keluarga, tanggal_lahir, tanggal_nikah FROM jemaat WHERE status = 'Aktif'")->fetchAll() as $r) {
    if ($r['tanggal_lahir'] !== '' && strtotime($r['tanggal_lahir'])) {
        $k = date('m-d', strtotime($r['tanggal_lahir']));
        $markL[$k] = ($markL[$k] ?? 0) + 1;
    }
    if ($r['tanggal_nikah'] !== '' && strtotime($r['tanggal_nikah'])) {
        $k = date('m-d', strtotime($r['tanggal_nikah']));
        $fam = trim((string)$r['nama_keluarga']) !== '' ? strtolower(trim((string)$r['nama_keluarga'])) : strtolower(trim((string)$r['nama']));
        $sk = $k . '|' . $fam;
        if (!isset($seenN[$sk])) {
            $seenN[$sk] = true;
            $markN[$k] = ($markN[$k] ?? 0) + 1;
        }
    }
}

$rows = $pdo->query('SELECT * FROM warta ORDER BY tanggal DESC, id DESC')->fetchAll();

layout_head('Warta Jemaat', 'warta.php');
?>
<?php if ($error !== ''): ?><div class="flash flash-err"><?= h($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-head">
    <div><h2>Rentang Tanggal HUT Warta Jemaat</h2>
      <p class="sub">Pilih rentang tanggal pada kalender. Tabel HUT Kelahiran &amp; HUT Pernikahan di setiap edisi warta otomatis memakai rentang ini — dihitung relatif terhadap tanggal edisi (mulai H+<?= (int)$hutOff ?> dari tanggal edisi, selama <?= (int)$hutDays ?> hari).</p></div>
  </div>
  <form method="post" id="hut-range-form">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="hut_range">
    <div class="hut-cal-wrap">
      <div class="hut-cal" id="hut-cal">
        <div class="cal-head">
          <button type="button" class="cal-nav" id="cal-prev" aria-label="Bulan sebelumnya">‹</button>
          <div class="cal-title" id="cal-title">—</div>
          <button type="button" class="cal-nav" id="cal-next" aria-label="Bulan berikutnya">›</button>
        </div>
        <div class="cal-dow">
          <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
        </div>
        <div class="cal-grid" id="cal-grid"></div>
        <div class="cal-legend">
          <span><i class="dot dot-l"></i> Ulang tahun kelahiran</span>
          <span><i class="dot dot-n"></i> Ulang tahun pernikahan</span>
          <span><i class="sw sw-range"></i> Rentang terpilih</span>
        </div>
        <div class="cal-hint small muted">Klik tanggal mulai lalu klik tanggal selesai. Klik sekali lagi untuk memilih ulang.</div>
      </div>

      <div class="hut-cal-side">
        <div class="form-grid">
          <div class="field full">
            <label>Tanggal Edisi Acuan</label>
            <input type="date" name="edisi_acuan" id="f-acuan" value="<?= h($inAcuan) ?>" required>
            <span class="small muted">Tanggal edisi warta yang dijadikan contoh perhitungan rentang.</span>
          </div>
          <div class="field">
            <label>HUT Mulai Tanggal *</label>
            <input type="date" name="dari" id="f-dari" value="<?= h($inDari) ?>" required>
          </div>
          <div class="field">
            <label>HUT Sampai Tanggal *</label>
            <input type="date" name="sampai" id="f-sampai" value="<?= h($inSampai) ?>" required>
          </div>
        </div>
        <div class="hint-box" id="hut-preview" style="margin-top:14px"></div>
        <div class="form-actions" style="margin-top:16px">
          <button class="btn" type="submit">Simpan Rentang HUT</button>
          <a class="btn btn-ghost" href="warta.php">Batal</a>
        </div>
      </div>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-head">
    <div><h2>Warta Jemaat</h2><p class="sub"><?= count($rows) ?> edisi warta tersimpan</p></div>
    <div class="btn-row">
      <a class="btn btn-ghost" href="warta_tambahan.php">✉ Warta Tambahan</a>
      <a class="btn" href="warta_form.php">＋ Buat Warta Baru</a>
    </div>
  </div>
  <?php if (!$rows): ?>
    <div class="empty">Belum ada warta jemaat. Klik "Buat Warta Baru" untuk mulai.</div>
  <?php else: ?>
  <div class="warta-list">
    <?php foreach ($rows as $r): ?>
      <div class="warta-row" style="flex-wrap:wrap">
        <div class="no">No. <?= h($r['nomor'] !== '' ? $r['nomor'] : '-') ?></div>
        <div class="tgl"><?= h(tanggal_indo($r['tanggal'], true)) ?></div>
        <div class="tema"><?= h($r['tema_mingguan'] !== '' ? $r['tema_mingguan'] : ($r['tema_bulanan'] !== '' ? $r['tema_bulanan'] : '(tanpa tema)')) ?>
          <div class="small muted">
            <?= h(trim(($r['tata_ibadat'] !== '' ? $r['tata_ibadat'] : '') . ($r['pembacaan_alkitab'] !== '' ? ($r['tata_ibadat'] !== '' ? ' · ' : '') . $r['pembacaan_alkitab'] : ''))) ?>
          </div>
        </div>
        <div class="td-actions">
          <a class="btn btn-sm" href="warta_cetak.php?id=<?= (int)$r['id'] ?>" target="_blank">🖨 Cetak</a>
          <a class="btn btn-ghost btn-sm" href="warta_word.php?id=<?= (int)$r['id'] ?>">⤓ Word</a>
          <a class="btn btn-ghost btn-sm" href="warta_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
          <form method="post" action="warta_hapus.php" data-confirm="Hapus edisi warta ini?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<script>
(function(){
  var MARKS_L = <?= json_encode($markL) ?>;
  var MARKS_N = <?= json_encode($markN) ?>;
  var BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  var DOW = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];

  var fAcuan = document.getElementById('f-acuan');
  var fDari = document.getElementById('f-dari');
  var fSampai = document.getElementById('f-sampai');
  var grid = document.getElementById('cal-grid');
  var title = document.getElementById('cal-title');
  var prev = document.getElementById('cal-prev');
  var next = document.getElementById('cal-next');
  var preview = document.getElementById('hut-preview');
  if (!fAcuan || !grid) return;

  function pad(n){ return String(n).padStart(2, '0'); }
  function ymd(d){ return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function parse(s){
    if (!/^\d{4}-\d{2}-\d{2}$/.test(s)) return null;
    var p = s.split('-').map(Number);
    var d = new Date(p[0], p[1] - 1, p[2], 12);
    return isNaN(d.getTime()) ? null : d;
  }
  function addDays(s, n){ var d = parse(s); if (!d) return s; d.setDate(d.getDate() + n); return ymd(d); }
  function diffDays(a, b){ var x = parse(a), y = parse(b); if (!x || !y) return 0; return Math.round((y - x) / 86400000); }
  function indo(s){
    var d = parse(s); if (!d) return '-';
    return d.getDate() + ' ' + BULAN[d.getMonth()] + ' ' + d.getFullYear();
  }
  function indoShort(s){
    var d = parse(s); if (!d) return '-';
    return d.getDate() + ' ' + BULAN[d.getMonth()].slice(0, 3) + ' ' + d.getFullYear();
  }

  var view = parse(fDari.value) || parse(fAcuan.value) || new Date();
  var anchor = null; // tanggal yang diklik pertama

  function draw() {
    var y = view.getFullYear(), m = view.getMonth();
    title.textContent = BULAN[m] + ' ' + y;
    grid.innerHTML = '';
    var first = new Date(y, m, 1, 12);
    var startDow = first.getDay();
    var daysInMonth = new Date(y, m + 1, 0).getDate();
    var dari = fDari.value, sampai = fSampai.value;
    var acuan = fAcuan.value;

    for (var i = 0; i < startDow; i++) {
      var blank = document.createElement('div');
      blank.className = 'cal-cell cal-blank';
      grid.appendChild(blank);
    }
    for (var d = 1; d <= daysInMonth; d++) {
      var dt = new Date(y, m, d, 12);
      var iso = ymd(dt);
      var key = pad(m + 1) + '-' + pad(d);
      var cell = document.createElement('button');
      cell.type = 'button';
      cell.className = 'cal-cell cal-day';
      cell.dataset.date = iso;
      var cls = [];
      if (acuan && iso === acuan) cls.push('is-acuan');
      if (dari && sampai && iso >= dari && iso <= sampai) cls.push('in-range');
      if (dari && iso === dari) cls.push('is-start');
      if (sampai && iso === sampai) cls.push('is-end');
      if (anchor && iso === anchor) cls.push('is-anchor');
      if (acuan && iso < acuan) cls.push('is-before');
      if (cls.length) cell.className += ' ' + cls.join(' ');
      var nL = MARKS_L[key] || 0, nN = MARKS_N[key] || 0;
      var num = document.createElement('span');
      num.textContent = d;
      cell.appendChild(num);
      if (nL || nN) {
        var dots = document.createElement('span');
        dots.className = 'cal-dots';
        if (nL) { var dl = document.createElement('i'); dl.className = 'dot dot-l'; dots.appendChild(dl); }
        if (nN) { var dn = document.createElement('i'); dn.className = 'dot dot-n'; dots.appendChild(dn); }
        cell.appendChild(dots);
        var t = [];
        if (nL) t.push(nL + ' ulang tahun kelahiran');
        if (nN) t.push(nN + ' ulang tahun pernikahan');
        cell.title = t.join(' · ');
      }
      if (nL && nL > 1) { cell.dataset.multi = nL; }
      grid.appendChild(cell);
    }
  }

  function drawPreview() {
    var acuan = fAcuan.value, dari = fDari.value, sampai = fSampai.value;
    if (!parse(acuan) || !parse(dari) || !parse(sampai)) { preview.innerHTML = 'Lengkapi tanggal untuk melihat pratinjau.'; return; }
    var off = diffDays(acuan, dari), len = diffDays(dari, sampai) + 1;
    var countL = 0, countN = 0;
    var d = parse(dari), end = parse(sampai);
    if (d && end && len >= 1 && len <= 400) {
      for (var i = 0; i < len; i++) {
        var key = pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        countL += MARKS_L[key] || 0; countN += MARKS_N[key] || 0;
        d.setDate(d.getDate() + 1);
      }
    }
    var warn = '';
    if (off < 0) warn = '<div style="color:#BE123C;font-weight:600;margin-top:6px">Tanggal mulai tidak boleh sebelum tanggal edisi acuan.</div>';
    else if (len < 1) warn = '<div style="color:#BE123C;font-weight:600;margin-top:6px">Tanggal selesai harus setelah tanggal mulai.</div>';
    else if (off > 60) warn = '<div style="color:#BE123C;font-weight:600;margin-top:6px">Selisih tanggal mulai dari edisi acuan maksimal 60 hari.</div>';
    else if (len > 120) warn = '<div style="color:#BE123C;font-weight:600;margin-top:6px">Rentang HUT maksimal 120 hari.</div>';
    preview.innerHTML =
      '<div>Contoh untuk edisi <strong>' + indo(acuan) + '</strong>: rentang <strong>' + indoShort(dari) + ' – ' + indoShort(sampai) + '</strong> (' + len + ' hari).</div>' +
      '<div class="small muted" style="margin-top:4px">Untuk edisi berikutnya, HUT ditampilkan mulai <strong>H+' + (off >= 0 ? off : '?') + '</strong> dari tanggal edisi, selama <strong>' + (len >= 1 ? len : '?') + ' hari</strong>.</div>' +
      '<div class="small muted" style="margin-top:4px">Dalam rentang contoh ini: <strong>' + countL + '</strong> ulang tahun kelahiran &amp; <strong>' + countN + '</strong> ulang tahun pernikahan.</div>' + warn;
  }

  function syncInputs() {
    if (fDari.value && fSampai.value && fSampai.value < fDari.value) fSampai.value = fDari.value;
    draw(); drawPreview();
  }

  grid.addEventListener('click', function(e) {
    var b = e.target.closest ? e.target.closest('.cal-day') : null;
    if (!b) return;
    var iso = b.dataset.date;
    var dari = fDari.value, sampai = fSampai.value;
    if (!anchor) {
      // mulai pilihan baru
      anchor = iso;
      fDari.value = iso; fSampai.value = iso;
    } else if (iso < anchor) {
      fDari.value = iso; fSampai.value = anchor; anchor = null;
    } else {
      fDari.value = anchor; fSampai.value = iso; anchor = null;
    }
    syncInputs();
  });

  fDari.addEventListener('change', function() { anchor = null; syncInputs(); });
  fSampai.addEventListener('change', function() { anchor = null; syncInputs(); });
  fAcuan.addEventListener('change', function() {
    // geser rentang seiring perubahan edisi acuan agar selisih tetap sama
    if (parse(fAcuan.value) && parse(fDari.value) && parse(fSampai.value)) {
      var delta = diffDays(fAcuan.dataset.prev || fAcuan.value, fAcuan.value);
      if (delta !== 0) {
        fDari.value = addDays(fDari.value, delta);
        fSampai.value = addDays(fSampai.value, delta);
      }
    }
    fAcuan.dataset.prev = fAcuan.value;
    anchor = null;
    var d = parse(fAcuan.value); if (d) view = d;
    syncInputs();
  });
  fAcuan.dataset.prev = fAcuan.value;

  prev.addEventListener('click', function() { view = new Date(view.getFullYear(), view.getMonth() - 1, 1, 12); draw(); });
  next.addEventListener('click', function() { view = new Date(view.getFullYear(), view.getMonth() + 1, 1, 12); draw(); });

  draw(); drawPreview();
})();
</script>
<?php layout_foot(); ?>
