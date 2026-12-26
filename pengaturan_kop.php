<?php
require_once __DIR__ . '/inc/layout.php';
require_admin();

$docs = ['warta' => 'Warta Jemaat', 'warta_tambahan' => 'Warta Tambahan'];
$txtFields = ['judul' => 'Judul dokumen', 'nama_gereja' => 'Baris 1 — Nama Gereja', 'sub_gereja' => 'Baris 2 — Nama Inggris Gereja', 'nama_jemaat' => 'Baris 3 — Nama Jemaat', 'wilayah' => 'Baris 4 — Wilayah', 'kontak' => 'Baris 5 — Alamat / Kontak'];
$defaults = [
    'warta' => ['judul' => 'WARTA JEMAAT', 'nama_gereja' => 'GEREJA MASEHI INJILI di MINAHASA', 'sub_gereja' => setting('sub_gereja'), 'nama_jemaat' => setting('nama_jemaat'), 'wilayah' => setting('wilayah'), 'kontak' => ''],
    'warta_tambahan' => ['judul' => 'WARTA TAMBAHAN', 'nama_gereja' => 'GEREJA MASEHI INJILI di MINAHASA', 'sub_gereja' => setting('sub_gereja'), 'nama_jemaat' => setting('nama_jemaat'), 'wilayah' => setting('wilayah'), 'kontak' => ''],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $for = post('kop_doc');
    if (!array_key_exists($for, $docs)) { flash('Jenis dokumen tidak dikenal.', 'err'); redirect('pengaturan_kop.php'); }
    $label = $docs[$for];
    if (post('act') === 'pakai_logo_utama') {
        set_setting('kop_' . $for . '_logo', '');
        settings_all(true);
        flash('Logo ' . $label . ' dikembalikan ke logo utama.');
        redirect('pengaturan_kop.php');
    }
    $errors = [];
    foreach ($txtFields as $f => $lbl) set_setting('kop_' . $for . '_' . $f, post('kop_' . $for . '_' . $f));
    $font = post('kop_' . $for . '_font');
    if (!array_key_exists($font, opsi_font_cetak())) $font = '';
    set_setting('kop_' . $for . '_font', $font);
    $fs = (int)post('kop_' . $for . '_font_size', '11');
    if ($fs < 8) $fs = 8; if ($fs > 18) $fs = 18;
    $ts = (int)post('kop_' . $for . '_title_size', '14');
    if ($ts < 10) $ts = 10; if ($ts > 36) $ts = 36;
    set_setting('kop_' . $for . '_font_size', (string)$fs);
    set_setting('kop_' . $for . '_title_size', (string)$ts);
    $lh = (float)str_replace(',', '.', post('kop_' . $for . '_line_height', '1.3'));
    if ($lh < 0.8) $lh = 0.8; if ($lh > 3) $lh = 3;
    set_setting('kop_' . $for . '_line_height', (string)$lh);
    $ls = (float)str_replace(',', '.', post('kop_' . $for . '_letter_spacing', '0'));
    if ($ls < -1) $ls = -1; if ($ls > 5) $ls = 5;
    set_setting('kop_' . $for . '_letter_spacing', (string)$ls);
    if (!empty($_FILES['kop_' . $for . '_logo']['name'])) {
        [$url, $err] = unggah_media($_FILES['kop_' . $for . '_logo'], 'logo-' . $for);
        if ($err !== '') $errors[] = $label . ': ' . $err;
        else set_setting('kop_' . $for . '_logo', $url);
    }
    settings_all(true);
    if ($errors) flash('Tersimpan, tetapi ada kendala unggah logo: ' . implode('; ', $errors), 'err');
    else flash('Pengaturan kop surat ' . $label . ' berhasil disimpan.');
    redirect('pengaturan_kop.php');
}

/** Pratinjau kop dengan gaya inline sesuai pengaturan. */
function kop_preview_html(string $for): string {
    $k = kop_surat($for);
    $fs = $k['font_size'];
    $src = logo_url_for($k['logo_url']);
    $jemaat = $k['nama_jemaat'] !== '' ? 'JEMAAT ' . strtoupper($k['nama_jemaat']) : 'JEMAAT ................................';
    $lh = $k['line_height'];
    $ls = $k['letter_spacing'];
    $html = '<div class="kop-preview" data-kop="' . h($for) . '" style="font-family:' . h($k['font_css']) . ';font-size:' . $fs . 'pt;line-height:' . $lh . ';letter-spacing:' . $ls . 'pt">';
    $html .= '<div class="kp-logo">' . ($src !== '' ? '<img src="' . h($src) . '" alt="Logo">' : '✝') . '</div>';
    $html .= '<div class="kp-text">';
    $html .= '<div class="kp-l1" style="font-size:' . round($fs * 1.12, 1) . 'pt">' . h($k['nama_gereja']) . '</div>';
    $html .= '<div class="kp-l2" style="font-size:' . round($fs * 0.85, 1) . 'pt">' . ($k['sub_gereja'] !== '' ? '(' . h($k['sub_gereja']) . ')' : '') . '</div>';
    $html .= '<div class="kp-l3" style="font-size:' . round($fs * 1.45, 1) . 'pt">' . h($jemaat) . '</div>';
    $html .= '<div class="kp-l4" style="font-size:' . round($fs * 1.0, 1) . 'pt">' . h($k['wilayah']) . '</div>';
    $html .= '<div class="kp-l5" style="font-size:' . round($fs * 0.85, 1) . 'pt">' . h($k['kontak']) . '</div>';
    $html .= '</div></div>';
    $html .= '<div class="kp-judul" style="font-family:' . h($k['font_css']) . ';font-size:' . $k['title_size'] . 'pt;line-height:' . $lh . ';letter-spacing:' . $ls . 'pt">' . h($k['judul']) . '</div>';
    return $html;
}

layout_head('Pengaturan — Kop Surat Warta', 'pengaturan.php');
pengaturan_tabs('kop');
?>
<div class="hint-box" style="max-width:980px">
  Atur kop surat &amp; gaya huruf khusus untuk cetakan <strong>Warta Jemaat</strong> dan <strong>Warta Tambahan</strong>.
  Kosongkan sebuah isian untuk memakai nilai dari <a href="pengaturan.php">Identitas Gereja</a>. Logo bisa berbeda dari logo utama aplikasi.
</div>

<?php foreach ($docs as $for => $label):
    $k = kop_surat($for);
    $hasOwnLogo = setting('kop_' . $for . '_logo') !== '';
    $fontVal = setting('kop_' . $for . '_font');
    $fsNow = (int)setting('kop_' . $for . '_font_size', '');
    $tsNow = (int)setting('kop_' . $for . '_title_size', '');
?>
<div class="card" style="max-width:980px">
  <div class="card-head">
    <div><h2>Kop Surat — <?= h($label) ?></h2><p class="sub">Dipakai pada halaman cetak <?= h($label) ?>.</p></div>
    <?php if ($hasOwnLogo): ?>
    <form method="post" data-confirm="Kembalikan logo <?= h($label) ?> ke logo utama?">
      <?= csrf_field() ?><input type="hidden" name="kop_doc" value="<?= h($for) ?>"><input type="hidden" name="act" value="pakai_logo_utama">
      <button class="btn btn-ghost btn-sm" type="submit">Pakai Logo Utama</button>
    </form>
    <?php endif; ?>
  </div>
  <form method="post" enctype="multipart/form-data" class="kop-form" data-kop="<?= h($for) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="kop_doc" value="<?= h($for) ?>">
    <input type="hidden" name="act" value="simpan_kop">
    <div class="form-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
      <div class="field">
        <label>Font</label>
        <select name="kop_<?= h($for) ?>_font" data-kopfont>
          <option value="">— Font bawaan (Times New Roman) —</option>
          <?php foreach (opsi_font_cetak() as $fname => $css): ?>
            <option value="<?= h($fname) ?>"<?= $fontVal === $fname ? ' selected' : '' ?>><?= h($fname) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Ukuran Font Dasar (pt)</label>
        <input type="number" name="kop_<?= h($for) ?>_font_size" min="8" max="18" step="0.5" value="<?= $fsNow > 0 ? $fsNow : 11 ?>" data-kopfs>
        <span class="small muted">8–18 pt (default 11 pt). Mengatur teks isi &amp; tabel cetak.</span>
      </div>
      <div class="field">
        <label>Ukuran Font Judul / Kop (pt)</label>
        <input type="number" name="kop_<?= h($for) ?>_title_size" min="10" max="36" step="0.5" value="<?= $tsNow > 0 ? $tsNow : 14 ?>" data-kopts>
        <span class="small muted">10–36 pt (default 14 pt).</span>
      </div>
      <div class="field">
        <label>Jarak Baris (line spacing)</label>
        <input type="number" name="kop_<?= h($for) ?>_line_height" min="0.8" max="3" step="0.05" value="<?= h(rtrim(rtrim(number_format($k['line_height'], 2, '.', ''), '0'), '.')) ?>" data-koplh>
        <span class="small muted">0.8–3 (default 1.3; 1 = rapat).</span>
      </div>
      <div class="field">
        <label>Jarak Huruf (letter spacing, pt)</label>
        <input type="number" name="kop_<?= h($for) ?>_letter_spacing" min="-1" max="5" step="0.1" value="<?= h(rtrim(rtrim(number_format($k['letter_spacing'], 2, '.', ''), '0'), '.')) ?>" data-kopls>
        <span class="small muted">-1 s.d. 5 pt (default 0).</span>
      </div>
      <?php foreach ($txtFields as $f => $lbl): ?>
        <div class="field<?= $f === 'kontak' || $f === 'sub_gereja' || $f === 'nama_gereja' ? ' full' : '' ?>">
          <label><?= h($lbl) ?></label>
          <input type="text" name="kop_<?= h($for) ?>_<?= h($f) ?>" data-koptext="<?= h($f) ?>" value="<?= h(setting('kop_' . $for . '_' . $f)) ?>" placeholder="<?= h($defaults[$for][$f] ?? '') ?>">
        </div>
      <?php endforeach; ?>
      <div class="field full">
        <label>Logo Khusus <?= h($label) ?></label>
        <div class="logo-preview-row">
          <img class="logo-preview" src="<?= h(logo_url_for($k['logo_url'])) ?>" alt="Logo">
          <div style="flex:1; min-width:220px">
            <input type="file" name="kop_<?= h($for) ?>_logo" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml">
            <div class="small muted" style="margin-top:6px">Unggah logo lain khusus untuk <?= h($label) ?> (PNG/JPG/SVG, maks. 15 MB).<?= $hasOwnLogo ? ' Saat ini memakai logo khusus.' : ' Saat ini memakai logo utama.' ?></div>
          </div>
        </div>
      </div>
    </div>

    <h3 style="margin:22px 0 8px">Pratinjau Kop</h3>
    <div class="kop-preview-box">
      <?= kop_preview_html($for) ?>
    </div>

    <div class="form-actions">
      <button class="btn" type="submit">Simpan Kop <?= h($label) ?></button>
    </div>
  </form>
</div>
<?php endforeach; ?>

<script>
(function(){
  var FONTS = <?= json_encode((object)opsi_font_cetak()) ?>;
  document.querySelectorAll('.kop-form').forEach(function(form){
    var forName = form.dataset.kop;
    var box = document.querySelector('.kop-preview-box [data-kop="' + forName + '"]');
    if (!box) return;
    var judul = box.parentNode.querySelector('.kp-judul');
    var MAP = { nama_gereja: '.kp-l1', sub_gereja: '.kp-l2', nama_jemaat: '.kp-l3', wilayah: '.kp-l4', kontak: '.kp-l5' };
    function apply() {
      var fontSel = form.querySelector('[data-kopfont]').value;
      var css = FONTS[fontSel] || "'Times New Roman', Times, serif";
      var fs = parseFloat(form.querySelector('[data-kopfs]').value) || 11;
      var ts = parseFloat(form.querySelector('[data-kopts]').value) || 14;
      var lh = parseFloat(form.querySelector('[data-koplh]').value) || 1.3;
      var ls = parseFloat(form.querySelector('[data-kopls]').value) || 0;
      box.style.fontFamily = css; box.style.fontSize = fs + 'pt';
      box.style.lineHeight = lh; box.style.letterSpacing = ls + 'pt';
      box.querySelector('.kp-l1').style.fontSize = (fs * 1.12).toFixed(1) + 'pt';
      box.querySelector('.kp-l2').style.fontSize = (fs * 0.85).toFixed(1) + 'pt';
      box.querySelector('.kp-l3').style.fontSize = (fs * 1.45).toFixed(1) + 'pt';
      box.querySelector('.kp-l4').style.fontSize = fs.toFixed(1) + 'pt';
      box.querySelector('.kp-l5').style.fontSize = (fs * 0.85).toFixed(1) + 'pt';
      judul.style.fontFamily = css; judul.style.fontSize = ts + 'pt';
      judul.style.lineHeight = lh; judul.style.letterSpacing = ls + 'pt';
      form.querySelectorAll('[data-koptext]').forEach(function(inp){
        var f = inp.dataset.koptext;
        var val = inp.value.trim() || inp.getAttribute('placeholder') || '';
        if (f === 'judul') { judul.textContent = val; return; }
        var el = box.querySelector(MAP[f]); if (!el) return;
        if (f === 'sub_gereja') el.textContent = val ? '(' + val + ')' : '';
        else if (f === 'nama_jemaat') el.textContent = val ? 'JEMAAT ' + val.toUpperCase() : 'JEMAAT ................................';
        else el.textContent = val;
      });
    }
    form.addEventListener('input', apply);
    apply();
  });
})();
</script>
<?php layout_foot(); ?>
