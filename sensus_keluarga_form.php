<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/sensus.php';
require_login();
$pdo = db();

$nama = trim((string)get('keluarga'));
if ($nama === '') { flash('Nama keluarga belum dipilih.', 'err'); redirect('sensus.php'); }
$anggota = sensus_keluarga_anggota($nama);
if (!$anggota) { flash('Keluarga tidak ditemukan.', 'err'); redirect('sensus.php'); }
$info = sensus_info_keluarga($anggota);
$error = '';

$fields = ['nama_keluarga' => 'Nama Keluarga', 'no_kk' => 'Nomor KK', 'kolom' => 'Kolom', 'tanggal_nikah' => 'Tanggal Nikah',
    'nikah_diteguhkan_oleh' => 'Pendeta Peneguh', 'no_surat_nikah' => 'No. Surat Nikah',
    'jenis_tempat_tinggal' => 'Rumah Tinggal', 'penghasilan_bulanan' => 'Penghasilan Bulanan', 'kompelka' => 'Kompelka'];
$row = [];
foreach ($fields as $f => $lbl) $row[$f] = $info[$f] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $f => $lbl) $row[$f] = post($f);
    if ($row['nama_keluarga'] === '') {
        $error = 'Nama keluarga wajib diisi.';
    } else {
        $mapDb = ['nama_keluarga' => 'nama_keluarga', 'no_kk' => 'no_kk', 'kolom' => 'lingkungan', 'tanggal_nikah' => 'tanggal_nikah',
            'nikah_diteguhkan_oleh' => 'nikah_diteguhkan_oleh', 'no_surat_nikah' => 'no_surat_nikah',
            'jenis_tempat_tinggal' => 'jenis_tempat_tinggal', 'penghasilan_bulanan' => 'penghasilan_bulanan', 'kompelka' => 'kompelka'];
        $set = []; $vals = [];
        foreach ($mapDb as $f => $col) { $set[] = "$col = ?"; $vals[] = $row[$f]; }
        $vals[] = $nama;
        $pdo->prepare('UPDATE jemaat SET ' . implode(', ', $set) . ' WHERE nama_keluarga = ?')->execute($vals);
        flash('Data keluarga berhasil diperbarui (' . count($anggota) . ' anggota diperbarui).');
        redirect('sensus_keluarga_form.php?keluarga=' . urlencode($row['nama_keluarga']));
    }
}

layout_head('Ubah Data Keluarga (Sensus)', 'sensus');
?>
<div class="card" style="max-width:920px">
  <div class="card-head">
    <div><h2>Kelola Sensus — <?= h($info['nama_keluarga']) ?></h2>
      <p class="sub">Data berikut berlaku untuk keluarga ini (<?= count($anggota) ?> anggota). Perubahan akan diterapkan ke semua anggota keluarga.</p></div>
    <div class="btn-row">
      <a class="btn btn-ghost btn-sm" href="jemaat.php?<?= h(http_build_query(['keluarga' => $nama])) ?>">Lihat Anggota</a>
      <a class="btn btn-sm" href="keluarga_cetak.php?keluarga=<?= urlencode($nama) ?>" target="_blank">🖨 Cetak Formulir</a>
      <a class="btn btn-ghost btn-sm" href="sensus.php">← Kembali</a>
    </div>
  </div>
  <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label>Nama Keluarga *</label><input type="text" name="nama_keluarga" value="<?= h($row['nama_keluarga']) ?>" required></div>
      <div class="field"><label>Nomor KK</label><input type="text" inputmode="numeric" name="no_kk" value="<?= h($row['no_kk']) ?>"></div>
      <div class="field"><label>Kolom</label><input type="text" name="kolom" value="<?= h($row['kolom']) ?>"></div>
      <div class="field"><label>Kompelka</label><input type="text" name="kompelka" value="<?= h($row['kompelka']) ?>" list="kompelka-list">
        <datalist id="kompelka-list"><?php foreach (opsi_kompelka() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
      <div class="field"><label>Tanggal Nikah</label><input type="date" name="tanggal_nikah" value="<?= h($row['tanggal_nikah']) ?>"></div>
      <div class="field"><label>No. Surat Nikah</label><input type="text" name="no_surat_nikah" value="<?= h($row['no_surat_nikah']) ?>"></div>
      <div class="field"><label>Pendeta Peneguh</label><input type="text" name="nikah_diteguhkan_oleh" value="<?= h($row['nikah_diteguhkan_oleh']) ?>"></div>
      <div class="field"><label>Rumah Tinggal</label><input type="text" name="jenis_tempat_tinggal" value="<?= h($row['jenis_tempat_tinggal']) ?>" list="tt-list">
        <datalist id="tt-list"><?php foreach (opsi_tempat_tinggal() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
      <div class="field"><label>Penghasilan Bulanan</label><input type="text" name="penghasilan_bulanan" value="<?= h($row['penghasilan_bulanan']) ?>" list="ph-list">
        <datalist id="ph-list"><?php foreach (opsi_penghasilan() as $k): ?><option value="<?= h($k) ?>"><?php endforeach; ?></datalist></div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">Simpan Data Keluarga</button>
      <a class="btn btn-ghost" href="sensus.php">Batal</a>
    </div>
  </form>
</div>

<div class="card" style="max-width:920px">
  <div class="card-head"><div><h2>Anggota Keluarga</h2><p class="sub">Ubah data pribadi anggota melalui menu Data Jemaat.</p></div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama</th><th>NIK</th><th>L/P</th><th>Hub. Keluarga</th><th>Status Nikah</th><th>Kolom</th><th class="td-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($anggota as $a): ?>
        <tr>
          <td><strong><?= h($a['nama']) ?></strong></td>
          <td class="mono"><?= h(($a['nik'] ?? '') !== '' ? $a['nik'] : '-') ?></td>
          <td><?= h($a['jenis_kelamin']) ?></td>
          <td><?= h(($a['hubungan_keluarga'] ?? '') !== '' ? $a['hubungan_keluarga'] : '-') ?></td>
          <td><?= h(($a['status_nikah'] ?? '') !== '' ? $a['status_nikah'] : '-') ?></td>
          <td><?= h($a['lingkungan'] !== '' ? $a['lingkungan'] : '-') ?></td>
          <td><div class="td-actions"><a class="btn btn-ghost btn-sm" href="jemaat_form.php?id=<?= (int)$a['id'] ?>">Ubah</a></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php layout_foot(); ?>
