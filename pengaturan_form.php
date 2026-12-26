<?php
require_once __DIR__ . '/inc/layout.php';
require_admin();

$defs = form_toggle_defs();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $on = [];
    foreach ($defs as $grp) foreach ($grp as $k => $lbl) $on[$k] = isset($_POST['t'][$k]) ? 1 : 0;
    set_setting('form_toggles', json_encode($on));
    settings_all(true);
    flash('Pengaturan form dan modul berhasil disimpan.');
    redirect('pengaturan_form.php');
}

$t = form_toggles();

layout_head('Pengaturan — Form & Modul', 'pengaturan.php');
echo '<style>.check-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 18px}.check-row{display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:12px;background:rgba(255,255,255,.55);border:1px solid rgba(255,255,255,.8);cursor:pointer;font-size:13.5px}.check-row input{width:auto;margin-top:2px}.check-row:hover{background:rgba(255,255,255,.8)}@media(max-width:780px){.check-grid{grid-template-columns:1fr}}</style>';
pengaturan_tabs('form');
?>

<form method="post">
<?= csrf_field() ?>

<?php $gi = 0; foreach ($defs as $grpLabel => $items): $gi++; ?>
<div class="card" style="max-width:980px">
  <div class="card-head">
    <div><h2><?= h($grpLabel) ?></h2>
      <p class="sub"><?= $gi === 1 ? 'Hilangkan centang untuk menyembunyikan modul dari menu Pelayanan (dan memblokir aksesnya).' : 'Hilangkan centang untuk menghilangkan bagian tersebut dari formulir input dan hasil cetak warta jemaat.' ?></p></div>
    <div class="btn-row">
      <button class="btn btn-ghost btn-sm" type="button" onclick="setGroup(<?= $gi ?>, true)">Centang semua</button>
      <button class="btn btn-ghost btn-sm" type="button" onclick="setGroup(<?= $gi ?>, false)">Kosongkan</button>
    </div>
  </div>
  <div class="check-grid" data-group="<?= $gi ?>">
    <?php foreach ($items as $k => $lbl): ?>
      <label class="check-row">
        <input type="checkbox" name="t[<?= h($k) ?>]" value="1" <?= !empty($t[$k]) ? 'checked' : '' ?>>
        <span><?= h($lbl) ?><div class="small muted" style="margin-top:2px"><code><?= h($k) ?></code></div></span>
      </label>
    <?php endforeach; ?>
  </div>
</div>
<?php endforeach; ?>

<div class="card" style="max-width:980px">
  <div class="form-actions" style="margin-top:0">
    <button class="btn" type="submit">Simpan Pengaturan</button>
    <a class="btn btn-ghost" href="pengaturan.php">← Identitas Gereja</a>
  </div>
</div>
</form>

<script>
function setGroup(n, val) {
  document.querySelectorAll('[data-group="' + n + '"] input[type=checkbox]').forEach(function(c){ c.checked = val; });
}
</script>
<?php layout_foot(); ?>
