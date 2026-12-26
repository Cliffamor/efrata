<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
$pdo = db();
$rows = $pdo->query('SELECT * FROM warta_tambahan ORDER BY tanggal DESC, id DESC')->fetchAll();

layout_head('Warta Tambahan', 'warta_tambahan.php');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Warta Tambahan</h2><p class="sub"><?= count($rows) ?> warta tambahan tersimpan · berisi ucapan terima kasih &amp; pengumuman yang bisa langsung dicetak.</p></div>
    <a class="btn" href="warta_tambahan_form.php">＋ Buat Warta Tambahan</a>
  </div>
  <?php if (!$rows): ?>
    <div class="empty">Belum ada warta tambahan. Klik "Buat Warta Tambahan" untuk mulai.</div>
  <?php else: ?>
  <div class="warta-list">
    <?php foreach ($rows as $r):
        $uc = json_decode_arr($r['ucapan']);
        $pg = json_decode_arr($r['pengumuman']);
    ?>
      <div class="warta-row" style="flex-wrap:wrap">
        <div class="tgl" style="min-width:150px"><?= h(tanggal_indo($r['tanggal'], true)) ?></div>
        <div class="tema"><?= h($r['judul'] !== '' ? $r['judul'] : 'Warta Tambahan') ?>
          <div class="small muted"><?= count($uc) ?> ucapan terima kasih · <?= count($pg) ?> pengumuman</div>
        </div>
        <div class="td-actions">
          <a class="btn btn-sm" href="warta_tambahan_cetak.php?id=<?= (int)$r['id'] ?>" target="_blank">🖨 Cetak</a>
          <a class="btn btn-ghost btn-sm" href="warta_tambahan_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
          <form method="post" action="warta_tambahan_hapus.php" data-confirm="Hapus warta tambahan ini?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php layout_foot(); ?>
