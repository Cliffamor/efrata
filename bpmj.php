<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
require_module('mod_bpmj');
$pdo = db();
$rows = $pdo->query('SELECT * FROM bpmj ORDER BY aktif DESC, id ASC')->fetchAll();
$jabatanOrder = array_flip(opsi_jabatan_bpmj());
usort($rows, function ($a, $b) use ($jabatanOrder) {
    $oa = $jabatanOrder[$a['jabatan']] ?? 99; $ob = $jabatanOrder[$b['jabatan']] ?? 99;
    return $oa === $ob ? strcasecmp($a['nama'], $b['nama']) : $oa <=> $ob;
});

layout_head('Badan Pekerja Majelis Jemaat', 'bpmj');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Badan Pekerja Majelis Jemaat (BPMJ)</h2><p class="sub"><?= count($rows) ?> orang tercatat · nama bisa diambil langsung dari Data Jemaat</p></div>
    <a class="btn" href="bpmj_form.php">＋ Tambah Pengurus</a>
  </div>
  <?php if (!$rows): ?>
    <div class="empty">Belum ada data BPMJ.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama</th><th>Jabatan</th><th>Kolom</th><th>Periode</th><th>Telepon</th><th>Status</th><th class="td-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= h($r['nama']) ?></strong></td>
          <td><span class="badge"><?= h($r['jabatan']) ?></span></td>
          <td><?= h($r['kolom'] !== '' ? $r['kolom'] : '-') ?></td>
          <td><?= h($r['periode'] !== '' ? $r['periode'] : '-') ?></td>
          <td class="mono"><?= h($r['telepon'] !== '' ? $r['telepon'] : '-') ?></td>
          <td><span class="badge <?= $r['aktif'] ? 'badge-green' : 'badge-gray' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <div class="td-actions">
              <a class="btn btn-ghost btn-sm" href="bpmj_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
              <form method="post" action="bpmj_hapus.php" data-confirm="Hapus '<?= h($r['nama']) ?>' dari BPMJ?">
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
