<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
require_module('mod_komisi');
$pdo = db();
$rows = $pdo->query('SELECT * FROM komisi ORDER BY nama_komisi COLLATE NOCASE ASC, id ASC')->fetchAll();
$jabatanOrder = array_flip(opsi_jabatan_komisi());
usort($rows, function ($a, $b) use ($jabatanOrder) {
    $c = strcasecmp($a['nama_komisi'], $b['nama_komisi']);
    if ($c !== 0) return $c;
    $oa = $jabatanOrder[$a['jabatan']] ?? 99; $ob = $jabatanOrder[$b['jabatan']] ?? 99;
    return $oa === $ob ? strcasecmp($a['nama'], $b['nama']) : $oa <=> $ob;
});
$grouped = [];
foreach ($rows as $r) $grouped[$r['nama_komisi']][] = $r;

layout_head('Komisi', 'komisi.php');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Komisi Jemaat</h2><p class="sub"><?= count($rows) ?> pengurus di <?= count($grouped) ?> komisi · setiap komisi: Ketua, Wakil Ketua, Sekretaris, Wakil Sekretaris, Bendahara, Asisten Bendahara, Anggota</p></div>
    <a class="btn" href="komisi_form.php">＋ Tambah Pengurus Komisi</a>
  </div>
  <?php if (!$rows): ?>
    <div class="empty">Belum ada data komisi. Komisi bawaan: Komisi Pembangunan, Pelayanan dan Kesaksian, Pendidikan, Diakonia, Organisasi, Sarana dan Prasarana — atau komisi lain sesuai keputusan jemaat.</div>
  <?php else: ?>
    <div class="grid" style="gap:20px">
    <?php foreach ($grouped as $namaKomisi => $anggota): ?>
      <div class="card" style="padding:18px 20px">
        <div class="card-head" style="margin-bottom:10px">
          <div><h3><?= h($namaKomisi) ?></h3><p class="sub"><?= count($anggota) ?> pengurus</p></div>
          <a class="btn btn-ghost btn-sm" href="komisi_form.php?komisi=<?= urlencode($namaKomisi) ?>">＋ Tambah</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Jabatan</th><th>Nama</th><th>Kolom</th><th>Periode</th><th>Telepon</th><th>Status</th><th class="td-right">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($anggota as $r): ?>
              <tr>
                <td><span class="badge"><?= h($r['jabatan']) ?></span></td>
                <td><strong><?= h($r['nama']) ?></strong></td>
                <td><?= h($r['kolom'] !== '' ? $r['kolom'] : '-') ?></td>
                <td><?= h($r['periode'] !== '' ? $r['periode'] : '-') ?></td>
                <td class="mono"><?= h($r['telepon'] !== '' ? $r['telepon'] : '-') ?></td>
                <td><span class="badge <?= $r['aktif'] ? 'badge-green' : 'badge-gray' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                <td>
                  <div class="td-actions">
                    <a class="btn btn-ghost btn-sm" href="komisi_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
                    <form method="post" action="komisi_hapus.php" data-confirm="Hapus '<?= h($r['nama']) ?>' dari <?= h($namaKomisi) ?>?">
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
      </div>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php layout_foot(); ?>
