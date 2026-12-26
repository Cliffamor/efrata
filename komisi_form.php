<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
require_module('mod_komisi');
$pdo = db();
$id = (int)get('id');
$row = ['nama_komisi'=>get('komisi') !== '' ? get('komisi') : 'Komisi Pembangunan','jabatan'=>'Ketua','nama'=>'','kolom'=>'','periode'=>'','telepon'=>'','aktif'=>1,'keterangan'=>''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM komisi WHERE id = ?');
    $st->execute([$id]);
    $found = $st->fetch();
    if (!$found) { flash('Data komisi tidak ditemukan.', 'err'); redirect('komisi.php'); }
    $row = $found;
}
$jemaatList = $pdo->query("SELECT nama, lingkungan, telepon FROM jemaat WHERE status = 'Aktif' ORDER BY nama COLLATE NOCASE")->fetchAll();
$komisiList = opsi_komisi_default();
foreach ($pdo->query('SELECT DISTINCT nama_komisi AS v FROM komisi')->fetchAll() as $k) if (!in_array($k['v'], $komisiList, true)) $komisiList[] = $k['v'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($row as $k => $v) { if (array_key_exists($k, $_POST)) $row[$k] = post($k); }
    $row['aktif'] = isset($_POST['aktif']) ? 1 : 0;
    if ($row['nama'] === '' || $row['nama_komisi'] === '') $error = 'Nama komisi dan nama pengurus wajib diisi.';
    else {
        $cols = ['nama_komisi','jabatan','nama','kolom','periode','telepon','aktif','keterangan'];
        $vals = [];
        foreach ($cols as $c) $vals[] = $row[$c];
        if ($id) {
            $vals[] = $id;
            $pdo->prepare('UPDATE komisi SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id = ?')->execute($vals);
            flash('Data komisi berhasil diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO komisi (' . implode(', ', $cols) . ') VALUES (' . rtrim(str_repeat('?, ', count($cols)), ', ') . ')')->execute($vals);
            flash('Data komisi berhasil ditambahkan.');
        }
        redirect('komisi.php');
    }
}
layout_head($id ? 'Ubah Pengurus Komisi' : 'Tambah Pengurus Komisi', 'komisi.php');
?>
<div class="card" style="max-width:900px">
  <div class="card-head">
    <div><h2><?= $id ? 'Ubah Pengurus Komisi' : 'Tambah Pengurus Komisi' ?></h2><p class="sub">Nama pengurus bisa diambil langsung dari data jemaat (ketik untuk mencari).</p></div>
    <a class="btn btn-ghost btn-sm" href="komisi.php">← Kembali</a>
  </div>
  <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label>Nama Komisi *</label>
        <input type="text" name="nama_komisi" value="<?= h($row['nama_komisi']) ?>" list="komisi-list" required>
        <datalist id="komisi-list"><?php foreach ($komisiList as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
      <div class="field"><label>Jabatan</label><select name="jabatan"><?= opsi(opsi_jabatan_komisi(), $row['jabatan']) ?></select></div>
      <div class="field full"><label>Nama Pengurus *</label>
        <input type="text" name="nama" id="f-nama" value="<?= h($row['nama']) ?>" list="jemaat-list" required placeholder="Ketik nama jemaat...">
        <datalist id="jemaat-list"><?php foreach ($jemaatList as $j): ?><option value="<?= h($j['nama']) ?>"></option><?php endforeach; ?></datalist></div>
      <div class="field"><label>Kolom</label><input type="text" name="kolom" id="f-kolom" value="<?= h($row['kolom']) ?>"></div>
      <div class="field"><label>Periode</label><input type="text" name="periode" value="<?= h($row['periode']) ?>" placeholder="mis. 2024–2028"></div>
      <div class="field"><label>Telepon</label><input type="text" name="telepon" id="f-telp" value="<?= h($row['telepon']) ?>"></div>
      <div class="field full"><label>Keterangan</label><textarea name="keterangan"><?= h($row['keterangan']) ?></textarea></div>
      <div class="field full"><label style="display:flex;align-items:center;gap:8px;color:var(--ink)"><input type="checkbox" name="aktif" value="1" style="width:auto" <?= $row['aktif'] ? 'checked' : '' ?>> Masih aktif menjabat</label></div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit"><?= $id ? 'Simpan Perubahan' : 'Simpan' ?></button>
      <a class="btn btn-ghost" href="komisi.php">Batal</a>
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
