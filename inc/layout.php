<?php
require_once __DIR__ . '/helpers.php';

function layout_head(string $title, string $active = ''): void {
    $u = current_user();
    $namaJemaat = trim(str_replace(['“', '”', '"'], '', setting('nama_jemaat', '')));
    $brand = 'GMIM' . ($namaJemaat !== '' ? ' ' . $namaJemaat : '');
    $nav = [
        ['dashboard.php', 'dashboard.php', 'Dashboard', '▦'],
        ['warta.php', 'warta.php', 'Warta Jemaat', '▤'],
        ['warta_tambahan.php', 'warta_tambahan.php', 'Warta Tambahan', '✉'],
        ['jemaat.php', 'jemaat.php', 'Data Jemaat', '☰'],
        ['keluarga.php', 'keluarga', 'Daftar Keluarga', '⌂'],
    ];
    $pelayananAll = [
        ['pendeta.php', 'pendeta.php', 'Pendeta / Guru Agama', '✦', 'mod_pendeta'],
        ['pelayan.php', 'pelayan.php', 'Pelayan Khusus', '◈', 'mod_pelayan'],
        ['bpmj.php', 'bpmj.php', 'BPMJ (Majelis)', '⚖', 'mod_bpmj'],
        ['komisi.php', 'komisi.php', 'Komisi', '⚒', 'mod_komisi'],
    ];
    $pelayananNav = [];
    foreach ($pelayananAll as $it) { if (form_enabled($it[4])) $pelayananNav[] = [$it[0], $it[1], $it[2], $it[3]]; }
    $sensusPeriode = setting('sensus_periode', '2027-2031');
    $sensusNav = [
        ['sensus.php', 'sensus', 'Kelola Sensus', '▤', ''],
        ['sensus_pemetaan.php', 'sensus_pemetaan', 'Penataan/Pemetaan', '🗺', $sensusPeriode],
        ['sensus_mutasi.php?jenis=pindah_keluar', 'sensus_mutasi:pindah_keluar', 'Pindah Jemaat (Keluar)', '⇥', ''],
        ['sensus_mutasi.php?jenis=pindah_masuk', 'sensus_mutasi:pindah_masuk', 'Pindah Jemaat (Masuk)', '⇤', ''],
        ['sensus_meninggal.php', 'sensus_meninggal', 'Meninggal Dunia', '✝', ''],
        ['sensus_mutasi.php?jenis=keluar_gmim', 'sensus_mutasi:keluar_gmim', 'Pindah Keluar dari GMIM', '⇱', ''],
    ];
    $sensusOpen = false;
    foreach ($sensusNav as $it) { if ($active === $it[1]) { $sensusOpen = true; break; } }
    $rekapNav = [
        ['hut.php?jenis=pribadi', 'hut_pribadi', 'HUT Pribadi', '✧'],
        ['hut.php?jenis=pernikahan', 'hut_pernikahan', 'HUT Pernikahan', '❦'],
        ['rekap.php?mode=kelahiran', 'rekap_kelahiran', 'Rekap Kelahiran', '✚'],
        ['rekap.php?mode=kematian', 'rekap_kematian', 'Rekap Kematian', '✝'],
        ['rekap_kolom.php', 'rekap_kolom', 'Rekap Kolom', '▩'],
    ];
    $adminNav = [
        'pengguna.php'  => ['Pengguna', '⚙'],
        'pengaturan.php'=> ['Pengaturan', '✎'],
    ];
    header('Content-Type: text/html; charset=utf-8');
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> — <?= h($brand) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="icon" type="image/svg+xml" href="<?= h(logo_url()) ?>">
<link rel="stylesheet" href="assets/app.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/app.css') ?>">
</head>
<body>
<div class="bg-art" aria-hidden="true"><span class="b1"></span><span class="b2"></span><span class="b3"></span></div>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div class="brand-mark"><?= logo_img('brand-logo') ?></div>
      <div>
        <div class="brand-name"><?= h($brand) ?></div>
        <div class="brand-sub"><?= h(setting('wilayah') !== '' ? setting('wilayah') : 'Sistem Informasi Jemaat') ?></div>
      </div>
    </div>
    <nav class="nav">
      <?php foreach ($nav as [$href, $key, $label, $ico]): ?>
        <a class="nav-link<?= $active === $key ? ' active' : '' ?>" href="<?= h($href) ?>"><span class="ico"><?= $ico ?></span><?= h($label) ?></a>
      <?php endforeach; ?>
      <details class="nav-fold" open>
        <summary class="nav-fold-sum"><span class="ico">▥</span><span class="nav-fold-lbl">Sensus</span><span class="chev">⌄</span></summary>
        <div class="nav-fold-body">
          <?php foreach ($sensusNav as [$href, $key, $label, $ico, $badge]): ?>
            <a class="nav-link<?= $active === $key ? ' active' : '' ?>" href="<?= h($href) ?>"><span class="ico"><?= $ico ?></span><span class="nav-fold-item"><?= h($label) ?></span><?php if ($badge !== ''): ?><span class="nav-badge"><?= h($badge) ?></span><?php endif; ?></a>
          <?php endforeach; ?>
        </div>
      </details>
      <?php if ($pelayananNav): ?>
        <div class="nav-sep">Pelayanan</div>
        <?php foreach ($pelayananNav as [$href, $key, $label, $ico]): ?>
          <a class="nav-link<?= $active === $key ? ' active' : '' ?>" href="<?= h($href) ?>"><span class="ico"><?= $ico ?></span><?= h($label) ?></a>
        <?php endforeach; ?>
      <?php endif; ?>
      <div class="nav-sep">Rekap</div>
      <?php foreach ($rekapNav as [$href, $key, $label, $ico]): ?>
        <a class="nav-link<?= $active === $key ? ' active' : '' ?>" href="<?= h($href) ?>"><span class="ico"><?= $ico ?></span><?= h($label) ?></a>
      <?php endforeach; ?>
      <?php if (is_admin()): ?>
        <div class="nav-sep">Administrasi</div>
        <?php foreach ($adminNav as $href => [$label, $ico]): ?>
          <a class="nav-link<?= $active === $href ? ' active' : '' ?>" href="<?= h($href) ?>"><span class="ico"><?= $ico ?></span><?= h($label) ?></a>
        <?php endforeach; ?>
      <?php endif; ?>
    </nav>
    <div class="sidebar-foot">
      <a class="nav-link<?= $active === 'akun.php' ? ' active' : '' ?>" href="akun.php"><span class="ico">◉</span>Akun Saya</a>
      <a class="nav-link" href="logout.php"><span class="ico">⏻</span>Keluar</a>
      <div class="user-chip">
        <div class="avatar"><?= h(strtoupper(substr($u['nama'] ?? 'U', 0, 1))) ?></div>
        <div>
          <div class="user-name"><?= h($u['nama'] ?? '') ?></div>
          <div class="user-role"><?= h(peran_label($u['peran'] ?? 'operator')) ?></div>
        </div>
      </div>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="menu-btn" type="button" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')">☰</button>
      <div class="topbar-title"><?= h($title) ?></div>
    </header>
    <main class="content">
    <?php $f = flash_get(); if ($f): ?>
      <div class="flash flash-<?= h($f['type']) ?>"><?= h($f['msg']) ?></div>
    <?php endif; ?>
<?php }

function layout_foot(): void { ?>
    </main>
  </div>
</div>
<div class="backdrop" onclick="document.body.classList.remove('nav-open')"></div>
<script src="assets/app.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
</body>
</html>
<?php }
