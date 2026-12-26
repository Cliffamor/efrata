<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/sensus.php';
$u = require_login();
$pdo = db();

if (get('jenis') === 'meninggal') redirect('sensus_meninggal.php');

$jenis = sensus_mutasi_jenis();
$label = sensus_mutasi_label($jenis);
$error = '';

$findJemaat = function (int $id, string $nama) use ($pdo): ?array {
    if ($id > 0) {
        $st = $pdo->prepare('SELECT * FROM jemaat WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        if ($r) return $r;
    }
    if ($nama !== '') {
        $st = $pdo->prepare('SELECT * FROM jemaat WHERE lower(nama) = lower(?) ORDER BY id ASC LIMIT 1');
        $st->execute([$nama]);
        $r = $st->fetch();
        if ($r) return $r;
    }
    return null;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = post('act');
    if ($act === 'hapus') {
        $pdo->prepare('DELETE FROM sensus_mutasi WHERE id = ? AND jenis = ?')->execute([(int)post('id'), $jenis]);
        flash('Data ' . $label . ' berhasil dihapus.');
        redirect('sensus_mutasi.php?jenis=' . $jenis);
    }
    if ($act === 'simpan') {
        $idJemaat = (int)post('jemaat_id');
        $nama = post('nama');
        $tanggal = post('tanggal');
        $tujuan = post('tujuan');
        $ket = post('keterangan');
        $target = $findJemaat($idJemaat, $nama);
        if ($nama === '' || $tanggal === '') {
            $error = 'Nama jemaat dan tanggal wajib diisi.';
        } elseif (!$target && $jenis !== 'pindah_masuk') {
            $error = 'Nama "' . $nama . '" tidak ditemukan di Data Jemaat. Gunakan nama yang terdaftar (atau tambahkan dulu di Data Jemaat).';
        } elseif ($jenis === 'pindah_masuk' && !$target && strlen($nama) < 3) {
            $error = 'Nama jemaat minimal 3 karakter.';
        } else {
            if (!$target) {
                // pindah masuk: buat data jemaat baru
                $pdo->prepare("INSERT INTO jemaat (nama, status) VALUES (?, 'Aktif')")->execute([$nama]);
                $target = ['id' => (int)$pdo->lastInsertId(), 'nama' => $nama];
                flash('Data jemaat "' . $nama . '" ditambahkan ke Data Jemaat. Lengkapi identitasnya (NIK, tanggal lahir, kolom, dll).');
            } else {
                if ($jenis === 'pindah_keluar' || $jenis === 'keluar_gmim') {
                    $pdo->prepare("UPDATE jemaat SET status = 'Pindah' WHERE id = ?")->execute([(int)$target['id']]);
                } elseif ($jenis === 'meninggal') {
                    $pdo->prepare("UPDATE jemaat SET status = 'Meninggal', tanggal_meninggal = CASE WHEN tanggal_meninggal = '' THEN ? ELSE tanggal_meninggal END WHERE id = ?")
                        ->execute([$tanggal, (int)$target['id']]);
                } elseif ($jenis === 'pindah_masuk') {
                    $pdo->prepare("UPDATE jemaat SET status = 'Aktif' WHERE id = ?")->execute([(int)$target['id']]);
                }
            }
            if ($jenis === 'pindah_keluar' || $jenis === 'keluar_gmim' || $jenis === 'meninggal') {
                $tujuan = $tujuan !== '' ? $tujuan : '';
            }
            $pdo->prepare('INSERT INTO sensus_mutasi (jemaat_id, nama, jenis, tanggal, tujuan, keterangan, created_by) VALUES (?,?,?,?,?,?,?)')
                ->execute([(int)$target['id'], $target['nama'], $jenis, $tanggal, $tujuan, $ket, (int)$u['id']]);
            flash('Data ' . $label . ' berhasil disimpan' . ($target['nama'] !== $nama ? '' : '') . '.');
            redirect('sensus_mutasi.php?jenis=' . $jenis);
        }
    }
}

$q = get('q');
$params = [$jenis];
$w = 'jenis = ?';
if ($q !== '') {
    $w .= ' AND (nama LIKE ? OR tujuan LIKE ? OR keterangan LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$st = $pdo->prepare("SELECT * FROM sensus_mutasi WHERE $w ORDER BY tanggal DESC, id DESC");
$st->execute($params);
$rows = $st->fetchAll();

$jemaatList = $pdo->query("SELECT id, nama, lingkungan, status FROM jemaat ORDER BY nama COLLATE NOCASE")->fetchAll();

$tujuanLabel = $jenis === 'pindah_masuk' ? 'Asal Jemaat / Gereja' : ($jenis === 'meninggal' ? 'Tempat Pemakaman / Keterangan' : ($jenis === 'keluar_gmim' ? 'Gereja / Denominasi Tujuan' : 'Tujuan (Jemaat / Kota)'));

layout_head('Sensus — ' . $label, 'sensus_mutasi:' . $jenis);
?>
<div class="tabs" style="margin-bottom:4px">
  <?php foreach (opsi_mutasi() as $jk => $jl): ?>
    <a class="tab<?= $jk === $jenis ? ' active' : '' ?>" href="sensus_mutasi.php?jenis=<?= h($jk) ?>"><?= h($jl) ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-head">
    <div><h2><?= h($label) ?></h2>
      <p class="sub">
        <?php if ($jenis === 'pindah_keluar'): ?>Jemaat yang pindah ke jemaat lain — status jemaat otomatis menjadi <strong>Pindah</strong>.
        <?php elseif ($jenis === 'pindah_masuk'): ?>Jemaat yang masuk / pindah dari jemaat lain — status jemaat menjadi <strong>Aktif</strong>; nama yang belum ada akan ditambahkan ke Data Jemaat.
        <?php elseif ($jenis === 'meninggal'): ?>Jemaat yang meninggal dunia — status jemaat menjadi <strong>Meninggal</strong> dan tanggal meninggal terisi.
        <?php else: ?>Jemaat yang pindah keluar dari GMIM — status jemaat menjadi <strong>Pindah</strong>.<?php endif; ?>
      </p></div>
    <a class="btn btn-ghost btn-sm" href="sensus.php">← Kelola Sensus</a>
  </div>
  <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="sensus_mutasi.php?jenis=<?= h($jenis) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="simpan">
    <div class="form-grid" style="grid-template-columns:repeat(4,minmax(0,1fr))">
      <div class="field">
        <label>Nama Jemaat *</label>
        <input type="text" name="nama" id="f-nama" value="<?= h(post('nama')) ?>" list="jemaat-list" required placeholder="Ketik nama jemaat...">
        <input type="hidden" name="jemaat_id" id="f-jid" value="">
        <datalist id="jemaat-list"><?php foreach ($jemaatList as $j): ?><option value="<?= h($j['nama']) ?>" label="<?= h(trim(($j['lingkungan'] ?? '') . ($j['status'] !== 'Aktif' ? ' · ' . $j['status'] : ''))) ?>"><?php endforeach; ?></datalist>
      </div>
      <div class="field"><label>Tanggal *</label><input type="date" name="tanggal" value="<?= h(post('tanggal', date('Y-m-d'))) ?>" required></div>
      <div class="field"><label><?= h($tujuanLabel) ?></label><input type="text" name="tujuan" value="<?= h(post('tujuan')) ?>"></div>
      <div class="field"><label>Keterangan</label><input type="text" name="keterangan" value="<?= h(post('keterangan')) ?>"></div>
    </div>
    <div class="form-actions" style="margin-top:16px">
      <button class="btn" type="submit">Simpan <?= h($label) ?></button>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-head">
    <div><h2>Daftar <?= h($label) ?></h2><p class="sub"><?= count($rows) ?> data tercatat</p></div>
  </div>
  <form class="toolbar" method="get">
    <input type="hidden" name="jenis" value="<?= h($jenis) ?>">
    <div class="field" style="flex:2 1 220px"><label>Cari</label><input type="search" name="q" value="<?= h($q) ?>" placeholder="Nama jemaat, tujuan, keterangan..."></div>
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost" href="sensus_mutasi.php?jenis=<?= h($jenis) ?>">Reset</a><?php endif; ?>
  </form>
  <?php if (!$rows): ?>
    <div class="empty">Belum ada data <?= h($label) ?>.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th style="width:140px">Tanggal</th><th>Nama Jemaat</th><th><?= h($tujuanLabel) ?></th><th>Keterangan</th><th class="td-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h(tanggal_indo($r['tanggal'], true)) ?></td>
          <td><strong><?= h($r['nama']) ?></strong></td>
          <td><?= h($r['tujuan'] !== '' ? $r['tujuan'] : '-') ?></td>
          <td><?= h($r['keterangan'] !== '' ? $r['keterangan'] : '-') ?></td>
          <td>
            <div class="td-actions">
              <?php if ((int)$r['jemaat_id'] > 0): ?><a class="btn btn-ghost btn-sm" href="jemaat_form.php?id=<?= (int)$r['jemaat_id'] ?>">Lihat Data</a><?php endif; ?>
              <form method="post" data-confirm="Hapus data '<?= h($r['nama']) ?>'? (status jemaat tidak ikut diubah)">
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
