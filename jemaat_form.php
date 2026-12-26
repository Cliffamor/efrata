<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
$pdo = db();

$id = (int)get('id');
$row = [
    'nik'=>'','nama'=>'','jenis_kelamin'=>'L','tempat_lahir'=>'','tanggal_lahir'=>'','tanggal_nikah'=>'',
    'nikah_diteguhkan_oleh'=>'','nama_keluarga'=>'','no_kk'=>'','kompelka'=>'','baptis'=>'','sidi'=>'',
    'jenis_tempat_tinggal'=>'','penghasilan_bulanan'=>'','tdk_domisili'=>0,'tanggal_meninggal'=>'',
    'alamat'=>'','telepon'=>'','lingkungan'=>'','pekerjaan'=>'','status'=>'Aktif','keterangan'=>'',
    'no_surat_nikah'=>'','hubungan_keluarga'=>'','status_nikah'=>'','gol_darah'=>'','pendidikan_terakhir'=>'',
    'no_surat_baptis'=>'','tgl_baptis'=>'','nama_pendeta_baptis'=>'','gereja_baptis'=>'',
    'no_surat_sidi'=>'','tgl_sidi'=>'','nama_pendeta_sidi'=>'','gereja_sidi'=>'',
];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM jemaat WHERE id = ?');
    $st->execute([$id]);
    $found = $st->fetch();
    if (!$found) { flash('Data jemaat tidak ditemukan.', 'err'); redirect('jemaat.php'); }
    $row = array_merge($row, $found);
}
$error = '';

$cols = ['nik','nama','jenis_kelamin','tempat_lahir','tanggal_lahir','tanggal_nikah','nikah_diteguhkan_oleh','nama_keluarga','no_kk','kompelka','baptis','sidi','jenis_tempat_tinggal','penghasilan_bulanan','tdk_domisili','tanggal_meninggal','alamat','telepon','lingkungan','pekerjaan','status','keterangan',
    'no_surat_nikah','hubungan_keluarga','status_nikah','gol_darah','pendidikan_terakhir',
    'no_surat_baptis','tgl_baptis','nama_pendeta_baptis','gereja_baptis','no_surat_sidi','tgl_sidi','nama_pendeta_sidi','gereja_sidi'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($row as $k => $v) { if (array_key_exists($k, $_POST)) $row[$k] = post($k); }
    $row['tdk_domisili'] = isset($_POST['tdk_domisili']) ? 1 : 0;
    if ($row['tanggal_meninggal'] === '' && $row['status'] !== 'Meninggal') $row['tanggal_meninggal'] = '';
    if ($row['nama'] === '') {
        $error = 'Nama jemaat wajib diisi.';
    } else {
        $vals = [];
        foreach ($cols as $c) $vals[] = $row[$c];
        if ($id) {
            $vals[] = $id;
            $pdo->prepare('UPDATE jemaat SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id = ?')->execute($vals);
            flash('Data jemaat berhasil diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO jemaat (' . implode(', ', $cols) . ') VALUES (' . rtrim(str_repeat('?, ', count($cols)), ', ') . ')')->execute($vals);
            flash('Jemaat baru berhasil ditambahkan.');
        }
        redirect('jemaat.php');
    }
}

layout_head($id ? 'Ubah Data Jemaat' : 'Tambah Jemaat', 'jemaat.php');
?>
<div class="card" style="max-width:980px">
  <div class="card-head">
    <div><h2><?= $id ? 'Ubah Data Jemaat' : 'Tambah Jemaat Baru' ?></h2>
      <p class="sub">Isi identitas jemaat dengan lengkap — data ini dipakai untuk rekap HUT, kelahiran, kematian, rekap kolom, dan warta jemaat.</p></div>
    <a class="btn btn-ghost btn-sm" href="jemaat.php">← Kembali</a>
  </div>
  <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>

    <h3 style="margin:0 0 10px">Identitas Pribadi</h3>
    <div class="form-grid">
      <div class="field"><label>NIK (Nomor Induk Kependudukan)</label><input type="text" inputmode="numeric" name="nik" value="<?= h($row['nik'] ?? '') ?>" placeholder="16 digit NIK sesuai KTP"></div>
      <div class="field"><label>No. KK</label><input type="text" inputmode="numeric" name="no_kk" value="<?= h($row['no_kk']) ?>" placeholder="16 digit nomor Kartu Keluarga"></div>
      <div class="field full"><label>Nama Lengkap *</label><input type="text" name="nama" value="<?= h($row['nama']) ?>" required autofocus></div>
      <div class="field"><label>Jenis Kelamin</label><select name="jenis_kelamin"><option value="L"<?= $row['jenis_kelamin'] === 'L' ? ' selected' : '' ?>>Laki-laki</option><option value="P"<?= $row['jenis_kelamin'] === 'P' ? ' selected' : '' ?>>Perempuan</option></select></div>
      <div class="field"><label>Status</label><select name="status" id="f-status"><?= opsi(['Aktif', 'Pindah', 'Meninggal'], $row['status']) ?></select></div>
      <div class="field"><label>Tempat Lahir</label><input type="text" name="tempat_lahir" value="<?= h($row['tempat_lahir']) ?>"></div>
      <div class="field"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" value="<?= h($row['tanggal_lahir']) ?>"></div>
      <div class="field"><label>Tanggal Meninggal <span class="muted small">(isi bila status Meninggal)</span></label><input type="date" name="tanggal_meninggal" value="<?= h($row['tanggal_meninggal']) ?>"></div>
      <div class="field"><label>Pekerjaan</label><input type="text" name="pekerjaan" value="<?= h($row['pekerjaan']) ?>"></div>
      <div class="field"><label>Telepon / HP</label><input type="text" name="telepon" value="<?= h($row['telepon']) ?>"></div>
      <div class="field full"><label>Alamat</label><input type="text" name="alamat" value="<?= h($row['alamat']) ?>"></div>
    </div>

    <h3 style="margin:26px 0 10px">Keluarga &amp; Wilayah Pelayanan</h3>
    <div class="form-grid">
      <div class="field"><label>Nama Keluarga (kepala keluarga)</label><input type="text" name="nama_keluarga" value="<?= h($row['nama_keluarga']) ?>" placeholder="mis. Kel. Hani Kimbal Pantow"></div>
      <div class="field"><label>Kompelka</label><input type="text" name="kompelka" value="<?= h($row['kompelka']) ?>" list="kompelka-list" placeholder="mis. Kompelka WKI">
        <datalist id="kompelka-list"><?php foreach (opsi_kompelka() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
      <div class="field"><label>Kolom</label><input type="text" name="lingkungan" value="<?= h($row['lingkungan']) ?>" placeholder="mis. 11"></div>
      <div class="field"><label>Jenis Tempat Tinggal</label><input type="text" name="jenis_tempat_tinggal" value="<?= h($row['jenis_tempat_tinggal']) ?>" list="tt-list" placeholder="mis. Milik sendiri">
        <datalist id="tt-list"><?php foreach (opsi_tempat_tinggal() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
      <div class="field"><label>Penghasilan Bulanan</label><input type="text" name="penghasilan_bulanan" value="<?= h($row['penghasilan_bulanan']) ?>" list="ph-list">
        <datalist id="ph-list"><?php foreach (opsi_penghasilan() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
      <div class="field full"><label style="display:flex;align-items:center;gap:8px;color:var(--ink)"><input type="checkbox" name="tdk_domisili" value="1" style="width:auto" <?= (int)$row['tdk_domisili'] === 1 ? 'checked' : '' ?>> Tidak berdomisili di wilayah jemaat (Tdk. Domisili)</label></div>
    </div>

    <h3 style="margin:26px 0 10px">Sakramen &amp; Pernikahan</h3>
    <div class="form-grid">
      <div class="field"><label>Baptis</label><select name="baptis"><?= opsi(opsi_sudah_belum(), $row['baptis']) ?></select></div>
      <div class="field"><label>Sidi</label><select name="sidi"><?= opsi(opsi_sudah_belum(), $row['sidi']) ?></select></div>
      <div class="field"><label>Tanggal Pernikahan</label><input type="date" name="tanggal_nikah" value="<?= h($row['tanggal_nikah']) ?>"></div>
      <div class="field"><label>Nikah Diteguhkan Oleh</label><input type="text" name="nikah_diteguhkan_oleh" value="<?= h($row['nikah_diteguhkan_oleh']) ?>" placeholder="mis. Pdt. M. Tumeu, S.Th"></div>
    </div>

    <h3 style="margin:26px 0 10px">Data Sensus</h3>
    <div class="form-grid">
      <div class="field"><label>Hubungan Keluarga</label><input type="text" name="hubungan_keluarga" value="<?= h($row['hubungan_keluarga']) ?>" list="hk-list" placeholder="mis. Kepala Keluarga">
        <datalist id="hk-list"><?php foreach (opsi_hubungan_keluarga() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
      <div class="field"><label>Status Nikah</label><input type="text" name="status_nikah" value="<?= h($row['status_nikah']) ?>" list="sn-list" placeholder="mis. Menikah">
        <datalist id="sn-list"><?php foreach (opsi_status_nikah() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
      <div class="field"><label>No. Surat Nikah</label><input type="text" name="no_surat_nikah" value="<?= h($row['no_surat_nikah']) ?>"></div>
      <div class="field"><label>Gol. Darah</label><select name="gol_darah"><option value="">— pilih —</option><?= opsi(opsi_gol_darah(), $row['gol_darah']) ?></select></div>
      <div class="field"><label>Pendidikan Terakhir</label><input type="text" name="pendidikan_terakhir" value="<?= h($row['pendidikan_terakhir']) ?>" list="pd-list" placeholder="mis. SMA/SMK">
        <datalist id="pd-list"><?php foreach (opsi_pendidikan() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
    </div>
    <div class="form-grid" style="margin-top:16px">
      <div class="field"><label>No. Surat Baptis</label><input type="text" name="no_surat_baptis" value="<?= h($row['no_surat_baptis']) ?>"></div>
      <div class="field"><label>Tanggal Baptis</label><input type="date" name="tgl_baptis" value="<?= h($row['tgl_baptis']) ?>"></div>
      <div class="field"><label>Nama Pendeta (Baptis)</label><input type="text" name="nama_pendeta_baptis" value="<?= h($row['nama_pendeta_baptis']) ?>"></div>
      <div class="field"><label>Gereja / Jemaat (Baptis)</label><input type="text" name="gereja_baptis" value="<?= h($row['gereja_baptis']) ?>"></div>
      <div class="field"><label>No. Surat Sidi</label><input type="text" name="no_surat_sidi" value="<?= h($row['no_surat_sidi']) ?>"></div>
      <div class="field"><label>Tanggal Sidi</label><input type="date" name="tgl_sidi" value="<?= h($row['tgl_sidi']) ?>"></div>
      <div class="field"><label>Nama Pendeta (Sidi)</label><input type="text" name="nama_pendeta_sidi" value="<?= h($row['nama_pendeta_sidi']) ?>"></div>
      <div class="field"><label>Gereja / Jemaat (Sidi)</label><input type="text" name="gereja_sidi" value="<?= h($row['gereja_sidi']) ?>"></div>
    </div>

    <h3 style="margin:26px 0 10px">Keterangan</h3>
    <div class="form-grid">
      <div class="field full"><label>Keterangan</label><textarea name="keterangan"><?= h($row['keterangan']) ?></textarea></div>
    </div>

    <div class="form-actions">
      <button class="btn" type="submit"><?= $id ? 'Simpan Perubahan' : 'Simpan Jemaat' ?></button>
      <a class="btn btn-ghost" href="jemaat.php">Batal</a>
    </div>
  </form>
</div>
<script>
(function(){
  var st = document.getElementById('f-status');
  var tm = document.querySelector('input[name=tanggal_meninggal]');
  if (!st || !tm) return;
  function sync() {
    var isDead = st.value === 'Meninggal';
    tm.closest('.field').style.opacity = isDead ? '1' : '.6';
    if (!isDead && !tm.value) tm.disabled = true; else tm.disabled = false;
  }
  st.addEventListener('change', sync);
  sync();
})();
</script>
<?php layout_foot(); ?>
