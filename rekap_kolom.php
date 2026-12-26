<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/rekap.php';
require_login();

$p = rekap_kolom_params();
$group = $p['group'];
$data = rekap_kolom_data($p);
$groups = $data['groups'];
$totals = $data['totals'];
$cols = rekap_kolom_cols();
$isKompelka = $group === 'kompelka';
$groupLabel = $isKompelka ? 'Kompelka' : 'Kolom';
$statusFilter = '&status=' . urlencode($p['status']);

function rk_link(bool $isKompelka, string $key, string $segmen, string $statusQ): string {
    $params = [];
    $params[$isKompelka ? 'kompelka' : 'kolom'] = $key === '' ? '__kosong__' : $key;
    if ($segmen !== '') $params['segmen'] = $segmen;
    if ($statusQ !== '') $params['status'] = $statusQ;
    return 'jemaat.php?' . http_build_query($params);
}
$status = $p['status'];

layout_head('Rekap ' . $groupLabel, 'rekap_kolom');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Rekap Data Jemaat per <?= h($groupLabel) ?></h2>
      <p class="sub">Angka pada tabel bisa diklik untuk melihat daftar jemaatnya. Segmen usia: Anak 0–11, Remaja 12–17, Pemuda 18–35, Ibu (P 36–59), Bapa (L 36–59), Lansia 60+.</p></div>
    <div class="btn-row">
      <a class="btn btn-ghost btn-sm<?= !$isKompelka ? ' active' : '' ?>" href="rekap_kolom.php?group=kolom&status=<?= h($status) ?>">▩ Per Kolom</a>
      <a class="btn btn-ghost btn-sm<?= $isKompelka ? ' active' : '' ?>" href="rekap_kolom.php?group=kompelka&status=<?= h($status) ?>">◈ Per Kompelka</a>
    </div>
  </div>
  <form class="toolbar" method="get">
    <input type="hidden" name="group" value="<?= h($group) ?>">
    <div class="field narrow"><label>Status Jemaat</label>
      <select name="status">
        <option value="Aktif"<?= $status === 'Aktif' ? ' selected' : '' ?>>Aktif</option>
        <option value=""<?= $status === '' ? ' selected' : '' ?>>Semua status</option>
        <option value="Pindah"<?= $status === 'Pindah' ? ' selected' : '' ?>>Pindah</option>
        <option value="Meninggal"<?= $status === 'Meninggal' ? ' selected' : '' ?>>Meninggal</option>
      </select>
    </div>
    <button class="btn btn-ghost" type="submit">Tampil</button>
    <div style="flex:1"></div>
    <a class="btn btn-ghost" href="rekap_kolom_cetak.php?<?= h(rekap_qs($p)) ?>" target="_blank">🖨 Cetak</a>
    <a class="btn" href="rekap_kolom_excel.php?<?= h(rekap_qs($p)) ?>">⤓ Export Excel</a>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th><?= h($groupLabel) ?></th>
          <?php foreach ($cols as $k => $lbl): ?><th class="td-right"><?= h($lbl) ?></th><?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
      <?php if (!$groups): ?><tr><td colspan="<?= count($cols) + 1 ?>" class="empty">Belum ada data jemaat.</td></tr><?php endif; ?>
      <?php foreach ($groups as $label => $g): $key = $g['_key']; ?>
        <tr>
          <td><strong><?= h($label) ?></strong></td>
          <td class="td-right"><a class="numlink" href="keluarga.php?<?= h(http_build_query([$isKompelka ? 'kompelka' : 'kolom' => $key === '' ? '__kosong__' : $key])) ?>" title="Lihat daftar keluarga"><?= $g['keluarga'] ?></a></td>
          <td class="td-right"><a class="numlink" href="<?= h(rk_link($isKompelka, $key, '', $status)) ?>"><?= $g['anggota'] ?></a></td>
          <?php foreach ($data['keys'] as $k): ?>
            <td class="td-right"><a class="numlink" href="<?= h(rk_link($isKompelka, $key, $k, $status)) ?>"><?= $g[$k] ?></a></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td><strong>Jumlah</strong></td>
          <td class="td-right"><strong><?= $totals['keluarga'] ?></strong></td>
          <td class="td-right"><strong><?= $totals['anggota'] ?></strong></td>
          <?php foreach ($data['keys'] as $k): ?>
            <td class="td-right"><strong><?= $totals[$k] ?></strong></td>
          <?php endforeach; ?>
        </tr>
      </tfoot>
    </table>
  </div>
  <p class="small muted" style="margin-top:12px">Catatan: kolom <em>Keluarga</em> = jumlah keluarga berbeda (berdasarkan isian Nama Keluarga pada Data Jemaat). Klik angka <strong>Keluarga</strong> untuk melihat daftar keluarga di <?= h(strtolower($groupLabel)) ?> tersebut.</p>
</div>
<?php layout_foot(); ?>
