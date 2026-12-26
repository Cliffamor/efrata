<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/sensus.php';
$u = require_login();
$pdo = db();

$editId = (int)get('edit');
$edit = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM sensus_meninggal WHERE id = ?');
    $st->execute([$editId]);
    $edit = $st->fetch() ?: null;
    if (!$edit) { flash('Data meninggal dunia tidak ditemukan.', 'err'); redirect('sensus_meninggal.php'); }
}
$form = [
    'nama' => $edit ? $edit['nama'] : post('nama'),
    'tanggal_meninggal' => $edit ? $edit['tanggal_meninggal'] : post('tanggal_meninggal', date('Y-m-d')),
    'penyebab' => $edit ? $edit['penyebab'] : post('penyebab'),
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = post('act');
    if ($act === 'hapus') {
        $pdo->prepare('DELETE FROM sensus_meninggal WHERE id = ?')->execute([(int)post('id')]);
        flash('Data meninggal dunia berhasil dihapus dari daftar.');
        redirect('sensus_meninggal.php');
    }
    if ($act === 'simpan') {
        $nama = post('nama');
        $tgl = post('tanggal_meninggal');
        $penyebab = post('penyebab');
        $edId = (int)post('edit_id');
        $form = ['nama' => $nama, 'tanggal_meninggal' => $tgl, 'penyebab' => $penyebab];

        if ($edId > 0) {
            // mode edit: perbarui catatan meninggal yang sudah ada
            if ($nama === '' || $tgl === '') {
                $error = 'Nama anggota jemaat dan tanggal meninggal wajib diisi.';
            } else {
                $pdo->prepare('UPDATE sensus_meninggal SET nama = ?, tanggal_meninggal = ?, penyebab = ?, updated_at = datetime(\'now\',\'localtime\') WHERE id = ?')
                    ->execute([$nama, $tgl, $penyebab, $edId]);
                flash('Data meninggal dunia berhasil diperbarui.');
                redirect('sensus_meninggal.php');
            }
        } else {
            // mode baru: cari jemaat lalu hapus dari data jemaat
            $jid = (int)post('jemaat_id');
            $target = null;
            if ($jid > 0) {
                $st = $pdo->prepare('SELECT * FROM jemaat WHERE id = ?');
                $st->execute([$jid]);
                $target = $st->fetch() ?: null;
            }
            if (!$target && $nama !== '') {
                $st = $pdo->prepare('SELECT * FROM jemaat WHERE lower(nama) = lower(?) ORDER BY id ASC LIMIT 1');
                $st->execute([$nama]);
                $target = $st->fetch() ?: null;
            }
            if ($nama === '' || $tgl === '') {
                $error = 'Nama anggota jemaat dan tanggal meninggal wajib diisi.';
            } elseif (!$target) {
                $error = 'Nama "' . $nama . '" tidak ditemukan di Data Jemaat. Pilih nama jemaat yang terdaftar.';
            } else {
                $pdo->prepare('INSERT INTO sensus_meninggal (jemaat_id, nama, tanggal_lahir, tanggal_meninggal, penyebab, nama_keluarga, kolom, jenis_kelamin, kompelka, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([(int)$target['id'], $target['nama'], $target['tanggal_lahir'], $tgl, $penyebab, $target['nama_keluarga'], $target['lingkungan'], $target['jenis_kelamin'], $target['kompelka'], (int)$u['id']]);
                $pdo->prepare('DELETE FROM jemaat WHERE id = ?')->execute([(int)$target['id']]);
                flash('Data "' . $target['nama'] . '" dicatat meninggal dunia dan telah dihapus dari Data Jemaat.');
                redirect('sensus_meninggal.php');
            }
        }
    }
}

$q = get('q');
$sql = 'SELECT * FROM sensus_meninggal';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE nama LIKE ? OR penyebab LIKE ? OR nama_keluarga LIKE ? OR kolom LIKE ?';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like, $like];
}
$sql .= ' ORDER BY tanggal_meninggal DESC, id DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();
$jemaatList = $pdo->query("SELECT id, nama, lingkungan FROM jemaat WHERE status = 'Aktif' ORDER BY nama COLLATE NOCASE")->fetchAll();

layout_head('Sensus — Meninggal Dunia', 'sensus_meninggal');
?>
<div class="card">
  <div class="card-head">
    <div><h2><?= $edit ? 'Edit Data Meninggal Dunia' : 'Meninggal Dunia' ?></h2>
      <p class="sub">Catat jemaat yang meninggal dunia. Setelah disimpan, data jemaat tersebut otomatis <strong>terhapus dari Data Jemaat</strong> dan tercatat di daftar Meninggal Dunia di bawah.</p></div>
    <a class="btn btn-ghost btn-sm" href="sensus.php">← Kelola Sensus</a>
  </div>
  <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="sensus_meninggal.php">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="simpan">
    <input type="hidden" name="edit_id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
    <div class="form-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
      <div class="field">
        <label>Nama Anggota Jemaat *</label>
        <input type="text" name="nama" id="f-nama" value="<?= h($form['nama']) ?>" list="jemaat-list" required placeholder="Ketik nama jemaat...">
        <input type="hidden" name="jemaat_id" id="f-jid" value="">
        <datalist id="jemaat-list"><?php foreach ($jemaatList as $j): ?><option value="<?= h($j['nama']) ?>" label="<?= h('Kolom ' . ($j['lingkungan'] !== '' ? $j['lingkungan'] : '-')) ?>"><?php endforeach; ?></datalist>
      </div>
      <div class="field"><label>Tanggal Meninggal Dunia *</label><input type="date" name="tanggal_meninggal" value="<?= h($form['tanggal_meninggal']) ?>" required></div>
      <div class="field"><label>Penyebab</label><input type="text" name="penyebab" value="<?= h($form['penyebab']) ?>" placeholder="mis. Sakit / Usia Lanjut"></div>
    </div>
    <div class="form-actions" style="margin-top:16px">
      <button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Simpan' ?></button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="sensus_meninggal.php">Batal Edit</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-head">
    <div><h2>Daftar Meninggal Dunia</h2><p class="sub"><?= count($rows) ?> data tercatat</p></div>
  </div>
  <form class="toolbar" method="get">
    <div class="field" style="flex:2 1 220px"><label>Cari</label><input type="search" name="q" value="<?= h($q) ?>" placeholder="Nama, penyebab, keluarga, kolom..."></div>
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost" href="sensus_meninggal.php">Reset</a><?php endif; ?>
  </form>
  <?php if (!$rows): ?>
    <div class="empty">Belum ada data meninggal dunia.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Nama</th><th>Tanggal Lahir</th><th>Tanggal Meninggal</th><th>Umur Meninggal</th><th>Penyebab</th><th>Nama Keluarga</th><th>Kolom</th><th class="td-right">Aksi</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
        $umur = usia_dari($r['tanggal_lahir'] ?: null, $r['tanggal_meninggal'] ?: null); ?>
        <tr>
          <td><strong><?= h($r['nama']) ?></strong></td>
          <td><?= h($r['tanggal_lahir'] !== '' ? tanggal_indo($r['tanggal_lahir']) : '-') ?></td>
          <td><?= h(tanggal_indo($r['tanggal_meninggal'], true)) ?></td>
          <td class="mono"><?= $umur !== null ? $umur . ' th' : '-' ?></td>
          <td><?= h($r['penyebab'] !== '' ? $r['penyebab'] : '-') ?></td>
          <td><?= h($r['nama_keluarga'] !== '' ? $r['nama_keluarga'] : '-') ?></td>
          <td><?= h($r['kolom'] !== '' ? $r['kolom'] : '-') ?></td>
          <td>
            <div class="td-actions">
              <a class="btn btn-ghost btn-sm" href="sensus_meninggal.php?edit=<?= (int)$r['id'] ?>">Edit</a>
              <form method="post" data-confirm="Hapus '<?= h($r['nama']) ?>' dari daftar meninggal dunia?">
                <?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<script>
(function(){
  var data = <?= json_encode(array_map(fn($j) => ['id' => (int)$j['id'], 'nama' => $j['nama']], $jemaatList), JSON_UNESCAPED_UNICODE) ?>;
  var map = {}; data.forEach(function(d){ map[d.nama.toLowerCase()] = d.id; });
  var nama = document.getElementById('f-nama'), jid = document.getElementById('f-jid');
  if (!nama || !jid) return;
  nama.addEventListener('input', function(){ jid.value = map[nama.value.trim().toLowerCase()] || ''; });
})();
</script>
<?php layout_foot(); ?>
