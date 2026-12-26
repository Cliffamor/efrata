<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
require_module('mod_bpmj');
$pdo = db();
$id = (int)get('id');
$row = ['nama'=>'','jabatan'=>'Ketua','kolom'=>'','periode'=>'','telepon'=>'','aktif'=>1,'keterangan'=>''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM bpmj WHERE id = ?');
    $st->execute([$id]);
    $found = $st->fetch();
    if (!$found) { flash('Data BPMJ tidak ditemukan.', 'err'); redirect('bpmj.php'); }
    $row = $found;
}
$jemaatList = $pdo->query("SELECT nama, lingkungan, telepon FROM jemaat WHERE status = 'Aktif' ORDER BY nama COLLATE NOCASE")->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($row as $k => $v) { if (array_key_exists($k, $_POST)) $row[$k] = post($k); }
    $row['aktif'] = isset($_POST['aktif']) ? 1 : 0;
    if ($row['nama'] === '') $error = 'Nama wajib diisi.';
    else {
        $cols = ['nama','jabatan','kolom','periode','telepon','aktif','keterangan'];
        $vals = [];
        foreach ($cols as $c) $vals[] = $row[$c];
        if ($id) {
            $vals[] = $id;
            $pdo->prepare('UPDATE bpmj SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id = ?')->execute($vals);
            flash('Data BPMJ berhasil diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO bpmj (' . implode(', ', $cols) . ') VALUES (' . rtrim(str_repeat('?, ', count($cols)), ', ') . ')')->execute($vals);
            flash('Data BPMJ berhasil ditambahkan.');
        }
        redirect('bpmj.php');
    }
}
layout_head($id ? 'Ubah Pengurus BPMJ' : 'Tambah Pengurus BPMJ', 'bpmj.php');
?>
<div class="card" style="max-width:900px">
  <div class="card-head">
    <div><h2><?= $id ? 'Ubah Pengurus BPMJ' : 'Tambah Pengurus BPMJ' ?></h2><p class="sub">Pilih nama dari data jemaat (ketik untuk mencari) atau isi manual.</p></div>
    <a class="btn btn-ghost btn-sm" href="bpmj.php">← Kembali</a>
  </div>
  <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field full">
        <label>Nama Lengkap *</label>
        <input type="text" name="nama" id="f-nama" value="<?= h($row['nama']) ?>" list="jemaat-list" required autofocus placeholder="Ketik nama jemaat...">
        <datalist id="jemaat-list"><?php foreach ($jemaatList as $j): ?><option value="<?= h($j['nama']) ?>"></option><?php endforeach; ?></datalist>
      </div>
      <div class="field"><label>Jabatan</label><select name="jabatan"><?= opsi(opsi_jabatan_bpmj(), $row['jabatan']) ?></select></div>
      <div class="field"><label>Kolom</label><input type="text" name="kolom" id="f-kolom" value="<?= h($row['kolom']) ?>"></div>
      <div class="field"><label>Periode</label><input type="text" name="periode" value="<?= h($row['periode']) ?>" placeholder="mis. 2024–2028"></div>
      <div class="field"><label>Telepon</label><input type="text" name="telepon" id="f-telp" value="<?= h($row['telepon']) ?>"></div>
      <div class="field full"><label>Keterangan</label><textarea name="keterangan"><?= h($row['keterangan']) ?></textarea></div>
      <div class="field full"><label style="display:flex;align-items:center;gap:8px;color:var(--ink)"><input type="checkbox" name="aktif" value="1" style="width:auto" <?= $row['aktif'] ? 'checked' : '' ?>> Masih aktif menjabat</label></div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit"><?= $id ? 'Simpan Perubahan' : 'Simpan' ?></button>
      <a class="btn btn-ghost" href="bpmj.php">Batal</a>
    </div>
  </form>
</div>
<script>
(function(){
  var data = <?= json_encode(array_map(fn($j) => ['nama' => $j['nama'], 'kolom' => $j['lingkungan'], 'telepon' => $j['telepon']], $jemaatList), JSON_UNESCAPED_UNICODE) ?>;
  var map = {}; data.forEach(function(d){ map[d.nama] = d; });
  var nama = document.getElementById('f-nama');
  if (!nama) return;
  nama.addEventListener('input', function(){
    var d = map[nama.value];
    if (!d) return;
    var k = document.getElementById('f-kolom'); var t = document.getElementById('f-telp');
    if (k && !k.value) k.value = d.kolom || '';
    if (t && !t.value) t.value = d.telepon || '';
  });
})();
</script>
<?php layout_foot(); ?>
