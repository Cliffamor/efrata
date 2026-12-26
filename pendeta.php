<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
require_module('mod_pendeta');
$pdo = db();
$rows = $pdo->query('SELECT * FROM pendeta ORDER BY aktif DESC, nama COLLATE NOCASE ASC')->fetchAll();

layout_head('Pendeta / Guru Agama', 'pendeta.php');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Data Pendeta / Guru Agama</h2><p class="sub"><?= count($rows) ?> pendeta / guru agama tercatat</p></div>
    <a class="btn" href="pendeta_form.php">＋ Tambah Pendeta / Guru Agama</a>
  </div>
  <?php if (!$rows): ?>
    <div class="empty">Belum ada data pendeta / guru agama.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama</th><th>Jabatan</th><th>Mulai Tugas</th><th>Telepon</th><th>Status</th><th class="td-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= h(trim($r['gelar_depan'] . ' ' . $r['nama'] . ($r['gelar_belakang'] !== '' ? ', ' . $r['gelar_belakang'] : ''))) ?></strong></td>
          <td><?= h($r['jabatan']) ?></td>
          <td><?= h($r['tanggal_tugas'] !== '' ? tanggal_indo($r['tanggal_tugas']) : '-') ?></td>
          <td class="mono"><?= h($r['telepon'] !== '' ? $r['telepon'] : '-') ?></td>
          <td><span class="badge <?= $r['aktif'] ? 'badge-green' : 'badge-gray' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <div class="td-actions">
              <a class="btn btn-ghost btn-sm" href="pendeta_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
              <form method="post" action="pendeta_hapus.php" data-confirm="Hapus data pendeta '<?= h($r['nama']) ?>'?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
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
<?php layout_foot(); ?>
