<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
$pdo = db();

$q = get('q');
$status = get('status');
$kolom = get('kolom');
$kompelka = get('kompelka');
$segmen = get('segmen');
$keluarga = get('keluarga');
$page = max(1, (int)get('page', '1'));
$per = (int)get('per', '25');
if (!in_array($per, [25, 50, 100, 0], true)) $per = 25;

$where = []; $params = [];
if ($q !== '') {
    $where[] = "(nama LIKE ? OR alamat LIKE ? OR lingkungan LIKE ? OR telepon LIKE ? OR nama_keluarga LIKE ? OR kompelka LIKE ? OR nikah_diteguhkan_oleh LIKE ? OR nik LIKE ? OR no_kk LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like);
}
if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
if ($kolom !== '') {
    if ($kolom === '__kosong__') $where[] = "lingkungan = ''";
    else { $where[] = 'lingkungan = ?'; $params[] = $kolom; }
}
if ($kompelka !== '') {
    if ($kompelka === '__kosong__') $where[] = "kompelka = ''";
    else { $where[] = 'kompelka = ?'; $params[] = $kompelka; }
}
if ($keluarga !== '') {
    if ($keluarga === '__kosong__') $where[] = "nama_keluarga = ''";
    else { $where[] = 'nama_keluarga = ?'; $params[] = $keluarga; }
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$st = $pdo->prepare("SELECT * FROM jemaat $w ORDER BY nama COLLATE NOCASE ASC");
$st->execute($params);
$all = $st->fetchAll();
if ($segmen !== '') $all = array_values(array_filter($all, fn($r) => jemaat_dalam_segmen($r, $segmen)));
$total = count($all);
$pages = $per > 0 ? max(1, (int)ceil($total / $per)) : 1;
if ($page > $pages) $page = $pages;
$rows = $per > 0 ? array_slice($all, ($page - 1) * $per, $per) : $all;

$filterKeys = ['q' => $q, 'status' => $status, 'kolom' => $kolom, 'kompelka' => $kompelka, 'segmen' => $segmen, 'keluarga' => $keluarga, 'per' => (string)$per];
$qs = http_build_query($filterKeys);
$kolomList = array_column($pdo->query("SELECT DISTINCT lingkungan AS v FROM jemaat WHERE lingkungan <> '' ORDER BY lingkungan COLLATE NOCASE")->fetchAll(), 'v');
$kompelkaList = array_column($pdo->query("SELECT DISTINCT kompelka AS v FROM jemaat WHERE kompelka <> '' ORDER BY kompelka COLLATE NOCASE")->fetchAll(), 'v');
$adaFilter = count(array_filter($filterKeys, fn($v) => $v !== '')) > 0;

layout_head('Data Jemaat', 'jemaat.php');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Data Jemaat</h2><p class="sub"><?= number_format($total, 0, ',', '.') ?> jemaat ditampilkan<?= $adaFilter ? ' (terfilter)' : '' ?></p></div>
    <div class="btn-row">
      <a class="btn btn-ghost" href="jemaat_template.php">⤓ Template Excel</a>
      <a class="btn btn-ghost" href="jemaat_import.php">⤒ Import Excel</a>
      <a class="btn btn-ghost" href="jemaat_excel.php?<?= h($qs) ?>">⤓ Export Excel</a>
      <a class="btn btn-ghost" href="jemaat_cetak.php?<?= h($qs) ?>" target="_blank">🖨 Cetak Daftar</a>
      <a class="btn" href="jemaat_form.php">＋ Tambah Jemaat</a>
    </div>
  </div>

  <form class="toolbar" method="get">
    <div class="field" style="flex:2 1 220px">
      <label>Cari</label>
      <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nama, NIK, keluarga, kolom, alamat, telepon...">
    </div>
    <div class="field narrow">
      <label>Status</label>
      <select name="status"><option value="">Semua status</option><?= opsi(['Aktif', 'Pindah', 'Meninggal'], $status) ?></select>
    </div>
    <div class="field narrow">
      <label>Kolom</label>
      <select name="kolom"><option value="">Semua kolom</option><?= opsi($kolomList, $kolom) ?><option value="__kosong__"<?= $kolom === '__kosong__' ? ' selected' : '' ?>>(Tanpa Kolom)</option></select>
    </div>
    <div class="field narrow">
      <label>Kompelka</label>
      <select name="kompelka"><option value="">Semua kompelka</option><?= opsi($kompelkaList, $kompelka) ?><option value="__kosong__"<?= $kompelka === '__kosong__' ? ' selected' : '' ?>>(Tanpa Kompelka)</option></select>
    </div>
    <div class="field narrow">
      <label>Segmen</label>
      <select name="segmen"><option value="">Semua segmen</option>
        <?php foreach (segmen_definisi() as $k => $lbl): ?><option value="<?= h($k) ?>"<?= $segmen === $k ? ' selected' : '' ?>><?= h($lbl) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field narrow" style="flex:0 0 140px">
      <label>Tampilkan</label>
      <select name="per" onchange="this.form.submit()">
        <option value="25"<?= $per === 25 ? ' selected' : '' ?>>25 baris</option>
        <option value="50"<?= $per === 50 ? ' selected' : '' ?>>50 baris</option>
        <option value="100"<?= $per === 100 ? ' selected' : '' ?>>100 baris</option>
        <option value="0"<?= $per === 0 ? ' selected' : '' ?>>Semua</option>
      </select>
    </div>
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($adaFilter): ?><a class="btn btn-ghost" href="jemaat.php">Reset</a><?php endif; ?>
  </form>
  <?php if ($keluarga !== '' && $keluarga !== '__kosong__'): ?>
    <div class="hint-box" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:4px">
      <div>Keluarga: <strong><?= h($keluarga) ?></strong> · <a href="jemaat.php?<?= h(http_build_query(array_merge($filterKeys, ['keluarga' => '', 'page' => '1']))) ?>">hapus filter keluarga</a></div>
      <div class="btn-row">
        <a class="btn btn-sm" href="keluarga_cetak.php?keluarga=<?= urlencode($keluarga) ?>" target="_blank">🖨 Cetak Formulir Anggota Jemaat</a>
      </div>
    </div>
  <?php elseif ($keluarga === '__kosong__'): ?>
    <p class="small muted" style="margin-top:-6px">Keluarga: <strong>(Tanpa Nama Keluarga)</strong> · <a href="jemaat.php?<?= h(http_build_query(array_merge($filterKeys, ['keluarga' => '', 'page' => '1']))) ?>">hapus filter keluarga</a></p>
  <?php endif; ?>

  <?php if (!$rows): ?>
    <div class="empty">Tidak ada data jemaat yang cocok.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>Nama / NIK</th><th>L/P</th><th>Usia</th><th>Keluarga / KK</th><th>Kolom</th><th>Kompelka</th><th>Status</th><th class="td-right">Aksi</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $u = usia_dari($r['tanggal_lahir']); ?>
        <tr>
          <td><strong><?= h($r['nama']) ?></strong>
            <div class="small muted"><?= h(implode(' · ', array_filter([($r['nik'] ?? '') !== '' ? 'NIK ' . $r['nik'] : '', $r['tempat_lahir'] ?? '', $r['tanggal_lahir'] !== '' ? tanggal_indo($r['tanggal_lahir']) : '', ($r['baptis'] ?? '') !== '' ? 'Baptis: ' . $r['baptis'] : '', ($r['sidi'] ?? '') !== '' ? 'Sidi: ' . $r['sidi'] : '']))) ?></div>
          </td>
          <td><?= h($r['jenis_kelamin']) ?></td>
          <td class="mono"><?= $u !== null ? $u . ' th' : '-' ?></td>
          <td><?= h($r['nama_keluarga'] !== '' ? $r['nama_keluarga'] : '-') ?><?= ($r['no_kk'] ?? '') !== '' ? '<div class="small muted mono">No.KK ' . h($r['no_kk']) . '</div>' : '' ?></td>
          <td><?= h($r['lingkungan'] !== '' ? $r['lingkungan'] : '-') ?></td>
          <td><?= h($r['kompelka'] !== '' ? $r['kompelka'] : '-') ?></td>
          <td><span class="badge <?= $r['status'] === 'Aktif' ? 'badge-green' : ($r['status'] === 'Meninggal' ? 'badge-red' : 'badge-gray') ?>"><?= h($r['status']) ?></span></td>
          <td>
            <div class="td-actions">
              <a class="btn btn-ghost btn-sm" href="jemaat_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
              <form method="post" action="jemaat_hapus.php" data-confirm="Hapus data jemaat '<?= h($r['nama']) ?>'?">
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
  <div class="small muted" style="margin-top:14px">Menampilkan <?= $per > 0 ? number_format(min($total, ($page - 1) * $per + 1), 0, ',', '.') . '–' . number_format(min($total, $page * $per), 0, ',', '.') . ' dari ' : '' ?><?= number_format($total, 0, ',', '.') ?> jemaat</div>
  <?php if ($pages > 1): ?>
    <div class="btn-row" style="margin-top:12px; justify-content:center">
      <?php
      $qsPage = http_build_query(array_merge($filterKeys, ['per' => (string)$per]));
      for ($i = 1; $i <= $pages; $i++): ?>
        <a class="btn btn-sm <?= $i === $page ? '' : 'btn-ghost' ?>" href="jemaat.php?<?= h($qsPage) ?>&page=<?= $i ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
<?php layout_foot(); ?>
