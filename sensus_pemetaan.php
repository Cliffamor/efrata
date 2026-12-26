<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/sensus.php';
$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act');
    if ($act === 'periode') {
        if (!is_admin()) { flash('Hanya Admin yang dapat mengubah periode.', 'err'); redirect('sensus_pemetaan.php'); }
        csrf_check();
        $p = trim(post('sensus_periode'));
        if ($p === '') $p = '2027-2031';
        set_setting('sensus_periode', $p);
        settings_all(true);
        flash('Periode penataan/pemetaan berhasil disimpan.');
        redirect('sensus_pemetaan.php');
    }
    if (in_array($act, ['pindah_kolom', 'keluarkan_kolom', 'hapus_keluarga'], true)) {
        csrf_check();
        $nama = trim(post('nama_keluarga'));
        $asal = post('kolom_asal');
        $backUrl = 'sensus_pemetaan.php' . ($asal !== '' ? '?kolom=' . urlencode($asal) . '#daftar-keluarga' : '');
        if ($nama === '') { flash('Nama keluarga tidak valid.', 'err'); redirect($backUrl); }
        $st = $pdo->prepare('SELECT COUNT(*) FROM jemaat WHERE nama_keluarga = ?');
        $st->execute([$nama]);
        $n = (int)$st->fetchColumn();
        if ($n === 0) { flash('Keluarga "' . $nama . '" sudah tidak ada di Data Jemaat.', 'err'); redirect($backUrl); }

        if ($act === 'pindah_kolom') {
            $tujuan = trim(post('kolom_tujuan'));
            if ($tujuan === '') $tujuan = trim(post('kolom_baru'));
            if ($tujuan === '') { flash('Pilih kolom tujuan terlebih dahulu.', 'err'); redirect($backUrl); }
            $pdo->prepare('UPDATE jemaat SET lingkungan = ? WHERE nama_keluarga = ?')->execute([$tujuan, $nama]);
            flash('Keluarga "' . $nama . '" (' . $n . ' anggota) dipindahkan ke ' . $tujuan . '.');
            redirect('sensus_pemetaan.php?kolom=' . urlencode($tujuan) . '#daftar-keluarga');
        }
        if ($act === 'keluarkan_kolom') {
            $pdo->prepare("UPDATE jemaat SET lingkungan = '' WHERE nama_keluarga = ?")->execute([$nama]);
            flash('Keluarga "' . $nama . '" (' . $n . ' anggota) dikeluarkan dari kolom. Data anggota tetap tersimpan di Data Jemaat.');
            redirect($backUrl);
        }
        if ($act === 'hapus_keluarga') {
            $pdo->prepare('DELETE FROM jemaat WHERE nama_keluarga = ?')->execute([$nama]);
            flash('Keluarga "' . $nama . '" beserta ' . $n . ' anggota telah dihapus dari Data Jemaat.');
            redirect($backUrl);
        }
    }
}

$periode = setting('sensus_periode', '2027-2031');
$kolom = get('kolom');
$rk = rekap_kolom_data(['group' => 'kolom', 'status' => 'Aktif']);
$kelompok = $rk['groups'];
$tot = $rk['totals'];

$rows = null;
if ($kolom !== '') {
    $rows = keluarga_rows(['kolom' => $kolom, 'kompelka' => '', 'q' => '']);
}
$labelKolom = $kolom === '__kosong__' ? '(Tanpa Kolom)' : $kolom;

// Daftar pilihan kolom untuk pindah kolom (gabungan kolom aktif & semua kolom yang ada di data jemaat).
$kolomPilihan = array_values(array_unique(array_filter(array_merge(
    array_column($kelompok, '_key'),
    rekap_distinct('lingkungan')
), fn($v) => trim((string)$v) !== '')));
uksort($kolomPilihan, fn($a, $b) => strnatcasecmp($kolomPilihan[$a], $kolomPilihan[$b]));
$kolomPilihan = array_values($kolomPilihan);

layout_head('Sensus — Penataan/Pemetaan', 'sensus_pemetaan');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Penataan / Pemetaan Jemaat <span class="nav-badge" style="font-size:12px;vertical-align:middle"><?= h($periode) ?></span></h2>
      <p class="sub">Daftar keluarga per kolom untuk penataan &amp; pemetaan periode <?= h($periode) ?>.</p></div>
    <?php if (is_admin()): ?>
    <form method="post" class="btn-row" style="align-items:flex-end">
      <?= csrf_field() ?><input type="hidden" name="act" value="periode">
      <div class="field" style="flex:0 0 150px"><label>Periode</label><input type="text" name="sensus_periode" value="<?= h($periode) ?>" placeholder="2027-2031"></div>
      <button class="btn btn-ghost btn-sm" type="submit">Simpan Periode</button>
    </form>
    <?php endif; ?>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kolom</th><th class="td-right">Keluarga</th><th class="td-right">Anggota</th><th class="td-right">L</th><th class="td-right">P</th><th class="td-right">Anak</th><th class="td-right">Remaja</th><th class="td-right">Pemuda</th><th class="td-right">Ibu</th><th class="td-right">Bapa</th><th class="td-right">Lansia</th><th></th></tr></thead>
      <tbody>
      <?php if (!$kelompok): ?><tr><td colspan="12" class="empty">Belum ada data jemaat aktif.</td></tr><?php endif; ?>
      <?php foreach ($kelompok as $lbl => $g): $k = $g['_key'] ?? ''; $qKey = $k !== '' ? $k : '__kosong__'; ?>
        <tr>
          <td><strong><?= h($lbl) ?></strong></td>
          <td class="td-right"><?= (int)$g['keluarga'] ?></td>
          <td class="td-right"><?= (int)$g['anggota'] ?></td>
          <td class="td-right"><?= (int)$g['L'] ?></td>
          <td class="td-right"><?= (int)$g['P'] ?></td>
          <td class="td-right"><?= (int)$g['Anak'] ?></td>
          <td class="td-right"><?= (int)$g['Remaja'] ?></td>
          <td class="td-right"><?= (int)$g['Pemuda'] ?></td>
          <td class="td-right"><?= (int)$g['Ibu'] ?></td>
          <td class="td-right"><?= (int)$g['Bapa'] ?></td>
          <td class="td-right"><?= (int)$g['Lansia'] ?></td>
          <td class="td-right"><a class="btn btn-ghost btn-sm" href="sensus_pemetaan.php?kolom=<?= urlencode($qKey) ?>#daftar-keluarga">Buka Kolom</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td><strong>Jumlah</strong></td>
          <td class="td-right"><strong><?= (int)$tot['keluarga'] ?></strong></td>
          <td class="td-right"><strong><?= (int)$tot['anggota'] ?></strong></td>
          <?php foreach (['L','P','Anak','Remaja','Pemuda','Ibu','Bapa','Lansia'] as $k): ?><td class="td-right"><strong><?= (int)$tot[$k] ?></strong></td><?php endforeach; ?>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<?php if ($rows !== null): ?>
<div class="card" id="daftar-keluarga">
  <div class="card-head">
    <div><h2>Daftar Keluarga di Kolom <?= h($labelKolom) ?></h2>
      <p class="sub"><?= count($rows) ?> keluarga · <?= array_sum(array_column($rows, 'jml')) ?> anggota · periode <?= h($periode) ?></p></div>
    <div class="btn-row">
      <a class="btn btn-ghost btn-sm" href="sensus_pemetaan.php">← Semua Kolom</a>
      <a class="btn btn-ghost btn-sm" href="sensus.php?<?= h(http_build_query(['kolom' => $kolom === '__kosong__' ? '' : $kolom])) ?>">Kelola Sensus</a>
    </div>
  </div>
  <?php if (!$rows): ?>
    <div class="empty">Tidak ada keluarga terdaftar di kolom ini.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th style="width:44px">#</th><th>Nama Keluarga</th><th>No. KK</th><th>Tanggal Nikah</th><th>Nikah Diteguhkan oleh</th><th>Jenis Tempat Tinggal</th><th>Penghasilan Bulanan</th><th class="td-right">Jml Anggota</th><th class="td-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $i => $r): $nm = $r['nama_keluarga']; ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= h($nm) ?></strong></td>
          <td class="mono"><?= h($r['no_kk'] !== '' ? $r['no_kk'] : '-') ?></td>
          <td><?= h($r['tanggal_nikah'] !== '' ? tanggal_indo($r['tanggal_nikah']) : '-') ?></td>
          <td><?= h($r['nikah_diteguhkan_oleh'] !== '' ? $r['nikah_diteguhkan_oleh'] : '-') ?></td>
          <td><?= h($r['jenis_tempat_tinggal'] !== '' ? $r['jenis_tempat_tinggal'] : '-') ?></td>
          <td><?= h($r['penghasilan_bulanan'] !== '' ? $r['penghasilan_bulanan'] : '-') ?></td>
          <td class="td-right mono"><strong><?= (int)$r['jml'] ?></strong></td>
          <td>
            <div class="td-actions">
              <a class="btn btn-ghost btn-sm" href="jemaat.php?<?= h(http_build_query(['keluarga' => $nm])) ?>">Lihat Keluarga</a>
              <button class="btn btn-ghost btn-sm js-pindah" type="button" data-keluarga="<?= h($nm) ?>" data-jml="<?= (int)$r['jml'] ?>">Pindah Kolom</button>
              <form method="post" data-confirm="Keluarkan keluarga '<?= h($nm) ?>' dari kolom ini? Data <?= (int)$r['jml'] ?> anggota tetap ada di Data Jemaat (kolomnya menjadi kosong).">
                <?= csrf_field() ?>
                <input type="hidden" name="act" value="keluarkan_kolom">
                <input type="hidden" name="nama_keluarga" value="<?= h($nm) ?>">
                <input type="hidden" name="kolom_asal" value="<?= h($kolom) ?>">
                <button class="btn btn-ghost btn-sm" type="submit">Keluarkan dari Kolom</button>
              </form>
              <form method="post" data-confirm="Hapus keluarga '<?= h($nm) ?>' beserta <?= (int)$r['jml'] ?> anggotanya dari Data Jemaat? Tindakan ini tidak dapat dibatalkan.">
                <?= csrf_field() ?>
                <input type="hidden" name="act" value="hapus_keluarga">
                <input type="hidden" name="nama_keluarga" value="<?= h($nm) ?>">
                <input type="hidden" name="kolom_asal" value="<?= h($kolom) ?>">
                <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
              </form>
              <a class="btn btn-ghost btn-sm" href="sensus_keluarga_form.php?keluarga=<?= urlencode($nm) ?>" title="Ubah data keluarga">✎</a>
              <a class="btn btn-sm" href="keluarga_cetak.php?keluarga=<?= urlencode($nm) ?>" target="_blank" title="Cetak formulir">🖨</a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<dialog class="modal" id="dlgPindah">
  <form method="post" action="sensus_pemetaan.php">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="pindah_kolom">
    <input type="hidden" name="kolom_asal" value="<?= h($kolom) ?>">
    <input type="hidden" name="nama_keluarga" id="dlgNama" value="">
    <h3>Pindah Kolom</h3>
    <p class="small muted" style="margin:0">Keluarga <strong id="dlgNamaTeks"></strong> (<span id="dlgJml">0</span> anggota) akan dipindahkan <strong>seluruhnya</strong> ke kolom tujuan.</p>
    <div class="field">
      <label>Kolom Tujuan</label>
      <select name="kolom_tujuan" id="dlgTujuan">
        <option value="">— Pilih kolom —</option>
        <?php foreach ($kolomPilihan as $kp): ?>
          <option value="<?= h($kp) ?>"<?= $kp === $kolom ? ' disabled' : '' ?>><?= h($kp) ?><?= $kp === $kolom ? ' (kolom saat ini)' : '' ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label>Atau tulis nama kolom baru</label>
      <input type="text" name="kolom_baru" placeholder="mis. Kolom 12">
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">Pindahkan</button>
      <button class="btn btn-ghost" type="button" id="dlgBatal">Batal</button>
    </div>
  </form>
</dialog>

<script>
(function(){
  var dlg = document.getElementById('dlgPindah');
  if (!dlg || typeof dlg.showModal !== 'function') return;
  document.querySelectorAll('.js-pindah').forEach(function(btn){
    btn.addEventListener('click', function(){
      document.getElementById('dlgNama').value = btn.dataset.keluarga;
      document.getElementById('dlgNamaTeks').textContent = btn.dataset.keluarga;
      document.getElementById('dlgJml').textContent = btn.dataset.jml || '0';
      document.getElementById('dlgTujuan').value = '';
      dlg.querySelector('input[name="kolom_baru"]').value = '';
      dlg.showModal();
    });
  });
  document.getElementById('dlgBatal').addEventListener('click', function(){ dlg.close(); });
  dlg.addEventListener('click', function(e){ if (e.target === dlg) dlg.close(); });
})();
</script>
<?php endif; ?>
<?php layout_foot(); ?>
