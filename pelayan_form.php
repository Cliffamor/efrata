<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
require_module('mod_pelayan');
$pdo = db();
$id = (int)get('id');
$row = ['nama'=>'','jenis'=>'Penatua Kolom','komisi'=>'','kategori'=>'','lingkungan'=>'','periode_mulai'=>'','periode_selesai'=>'','telepon'=>'','aktif'=>1,'keterangan'=>''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM pelayan WHERE id = ?');
    $st->execute([$id]);
    $found = $st->fetch();
    if (!$found) { flash('Data pelayan tidak ditemukan.', 'err'); redirect('pelayan.php'); }
    $row = $found;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($row as $k => $v) { if (array_key_exists($k, $_POST)) $row[$k] = post($k); }
    $row['aktif'] = isset($_POST['aktif']) ? 1 : 0;
    if ($row['nama'] === '') {
        $error = 'Nama pelayan wajib diisi.';
    } else {
        $cols = ['nama','jenis','komisi','lingkungan','periode_mulai','periode_selesai','telepon','aktif','keterangan'];
        $vals = [];
        foreach ($cols as $c) $vals[] = $row[$c];
        if ($id) {
            $pdo->prepare('UPDATE pelayan SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id = ?')->execute(array_merge($vals, [$id]));
            flash('Data pelayan berhasil diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO pelayan (' . implode(', ', $cols) . ') VALUES (' . rtrim(str_repeat('?, ', count($cols)), ', ') . ')')->execute($vals);
            flash('Data pelayan berhasil ditambahkan.');
        }
        redirect('pelayan.php');
    }
}
$jemaatList = $pdo->query("SELECT nama, lingkungan, telepon FROM jemaat WHERE status = 'Aktif' ORDER BY nama COLLATE NOCASE")->fetchAll();
layout_head($id ? 'Ubah Pelayan Khusus' : 'Tambah Pelayan Khusus', 'pelayan.php');
?>
<div class="card" style="max-width:900px">
  <div class="card-head">
    <div><h2><?= $id ? 'Ubah Pelayan Khusus' : 'Tambah Pelayan Khusus' ?></h2><p class="sub">Data pelayan khusus jemaat. Nama diambil dari Data Jemaat. Jenis pelayanan: Penatua Kolom, Penatua BIPRA, Diaken. Pilih komisi bila pelayan bertugas di komisi.</p></div>
    <a class="btn btn-ghost btn-sm" href="pelayan.php">← Kembali</a>
  </div>
  <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field full"><label>Nama Lengkap *</label>
        <input type="text" name="nama" id="f-nama" value="<?= h($row['nama']) ?>" list="jemaat-list" required autofocus placeholder="Ketik nama jemaat...">
        <datalist id="jemaat-list"><?php foreach ($jemaatList as $j): ?><option value="<?= h($j['nama']) ?>"></option><?php endforeach; ?></datalist></div>
      <div class="field"><label>Jenis Pelayanan</label><select name="jenis"><?= opsi(opsi_pelayanan(), $row['jenis']) ?></select></div>
      <div class="field"><label>Komisi</label>
        <input type="text" name="komisi" value="<?= h($row['komisi'] ?? '') ?>" list="komisi-opsi" placeholder="mis. Komisi Pembangunan">
        <datalist id="komisi-opsi"><?php foreach (opsi_komisi_default() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
      <div class="field"><label>Kolom</label><input type="text" name="lingkungan" id="f-kolom" value="<?= h($row['lingkungan']) ?>"></div>
      <div class="field"><label>Telepon</label><input type="text" name="telepon" id="f-telp" value="<?= h($row['telepon']) ?>"></div>
      <div class="field"><label>Periode Mulai</label><input type="date" name="periode_mulai" value="<?= h($row['periode_mulai']) ?>"></div>
      <div class="field"><label>Periode Selesai</label><input type="date" name="periode_selesai" value="<?= h($row['periode_selesai']) ?>"></div>
      <div class="field full"><label>Keterangan</label><textarea name="keterangan"><?= h($row['keterangan']) ?></textarea></div>
      <div class="field full"><label style="display:flex;align-items:center;gap:8px;color:var(--ink)"><input type="checkbox" name="aktif" value="1" style="width:auto" <?= $row['aktif'] ? 'checked' : '' ?>> Masih aktif melayani</label></div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit"><?= $id ? 'Simpan Perubahan' : 'Simpan Pelayan' ?></button>
      <a class="btn btn-ghost" href="pelayan.php">Batal</a>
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
    var d = map[nama.value]; if (!d) return;
    var k = document.getElementById('f-kolom'); var t = document.getElementById('f-telp');
    if (k && !k.value) k.value = d.kolom || '';
    if (t && !t.value) t.value = d.telepon || '';
  });
})();
</script>
<?php layout_foot(); ?>
