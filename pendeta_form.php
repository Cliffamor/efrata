<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
require_module('mod_pendeta');
$pdo = db();
$id = (int)get('id');
$row = ['nama'=>'','gelar_depan'=>'','gelar_belakang'=>'','jabatan'=>'Pendeta Jemaat','tanggal_tugas'=>'','telepon'=>'','alamat'=>'','aktif'=>1,'keterangan'=>''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM pendeta WHERE id = ?');
    $st->execute([$id]);
    $found = $st->fetch();
    if (!$found) { flash('Data pendeta tidak ditemukan.', 'err'); redirect('pendeta.php'); }
    $row = $found;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($row as $k => $v) { if (array_key_exists($k, $_POST)) $row[$k] = post($k); }
    $row['aktif'] = isset($_POST['aktif']) ? 1 : 0;
    if ($row['nama'] === '') {
        $error = 'Nama wajib diisi.';
    } else {
        $cols = ['nama','gelar_depan','gelar_belakang','jabatan','tanggal_tugas','telepon','alamat','aktif','keterangan'];
        $vals = [];
        foreach ($cols as $c) $vals[] = $row[$c];
        if ($id) {
            $pdo->prepare('UPDATE pendeta SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id = ?')->execute(array_merge($vals, [$id]));
            flash('Data pendeta berhasil diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO pendeta (' . implode(', ', $cols) . ') VALUES (' . rtrim(str_repeat('?, ', count($cols)), ', ') . ')')->execute($vals);
            flash('Data pendeta berhasil ditambahkan.');
        }
        redirect('pendeta.php');
    }
}
layout_head($id ? 'Ubah Pendeta / Guru Agama' : 'Tambah Pendeta / Guru Agama', 'pendeta.php');
?>
<div class="card" style="max-width:900px">
  <div class="card-head">
    <div><h2><?= $id ? 'Ubah Pendeta / Guru Agama' : 'Tambah Pendeta / Guru Agama' ?></h2><p class="sub">Jabatan: Ketua Jemaat, Pendeta Jemaat, Guru Agama.</p></div>
    <a class="btn btn-ghost btn-sm" href="pendeta.php">← Kembali</a>
  </div>
  <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label>Gelar Depan</label><input type="text" name="gelar_depan" value="<?= h($row['gelar_depan']) ?>" placeholder="Pdt."></div>
      <div class="field"><label>Nama Lengkap *</label><input type="text" name="nama" value="<?= h($row['nama']) ?>" required autofocus></div>
      <div class="field"><label>Gelar Belakang</label><input type="text" name="gelar_belakang" value="<?= h($row['gelar_belakang']) ?>" placeholder="M.Th., S.Th."></div>
      <div class="field"><label>Jabatan</label><select name="jabatan"><?= opsi(opsi_jabatan_pendeta(), $row['jabatan']) ?></select></div>
      <div class="field"><label>Tanggal Mulai Tugas</label><input type="date" name="tanggal_tugas" value="<?= h($row['tanggal_tugas']) ?>"></div>
      <div class="field"><label>Telepon</label><input type="text" name="telepon" value="<?= h($row['telepon']) ?>"></div>
      <div class="field full"><label>Alamat</label><input type="text" name="alamat" value="<?= h($row['alamat']) ?>"></div>
      <div class="field full"><label>Keterangan</label><textarea name="keterangan"><?= h($row['keterangan']) ?></textarea></div>
      <div class="field full"><label style="display:flex;align-items:center;gap:8px;color:var(--ink)"><input type="checkbox" name="aktif" value="1" style="width:auto" <?= $row['aktif'] ? 'checked' : '' ?>> Masih aktif melayani</label></div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit"><?= $id ? 'Simpan Perubahan' : 'Simpan' ?></button>
      <a class="btn btn-ghost" href="pendeta.php">Batal</a>
    </div>
  </form>
</div>
<?php layout_foot(); ?>
