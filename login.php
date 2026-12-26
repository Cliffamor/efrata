<?php
require_once __DIR__ . '/inc/helpers.php';

if (current_user()) redirect('dashboard.php');

$setup = !users_exist();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($setup) {
        $nama = post('nama');
        $username = strtolower(post('username'));
        $pass = (string)($_POST['password'] ?? '');
        $pass2 = (string)($_POST['password2'] ?? '');
        if ($nama === '' || $username === '' || $pass === '') {
            $error = 'Nama, username, dan password wajib diisi.';
        } elseif (!preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
            $error = 'Username minimal 3 karakter, hanya huruf kecil, angka, titik, minus, garis bawah.';
        } elseif (strlen($pass) < 6) {
            $error = 'Password minimal 6 karakter.';
        } elseif ($pass !== $pass2) {
            $error = 'Konfirmasi password tidak sama.';
        } else {
            $st = db()->prepare("INSERT INTO users (username, nama, peran, password_hash) VALUES (?, ?, 'admin', ?)");
            $st->execute([$username, $nama, password_hash($pass, PASSWORD_DEFAULT)]);
            $_SESSION['uid'] = (int)db()->lastInsertId();
            flash('Akun Admin berhasil dibuat. Selamat datang, ' . $nama . '!');
            redirect('pengaturan.php');
        }
    } else {
        $username = strtolower(post('username'));
        $pass = (string)($_POST['password'] ?? '');
        $st = db()->prepare('SELECT * FROM users WHERE username = ?');
        $st->execute([$username]);
        $u = $st->fetch();
        if (!$u || !$u['aktif'] || !password_verify($pass, $u['password_hash'])) {
            $error = 'Username atau password salah.';
        } else {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            redirect('dashboard.php');
        }
    }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $setup ? 'Atur Akun Admin' : 'Masuk' ?> — <?= h('GMIM ' . trim(str_replace(['“', '”', '"'], '', setting('nama_jemaat')))) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= h(logo_url()) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/app.css?v=<?= (int)@filemtime(__DIR__ . '/assets/app.css') ?>">
</head>
<body>
<div class="bg-art" aria-hidden="true"><span class="b1"></span><span class="b2"></span><span class="b3"></span></div>
<div class="login-wrap">
  <div class="card login-card">
    <div class="login-logo"><?= logo_img('login-logo-img') ?></div>
    <div class="login-kop">
      <div class="login-kop-gereja"><?= h(nama_jemaat_tampil()) ?></div>
      <?php if (setting('wilayah') !== ''): ?><div class="login-kop-wilayah"><?= h(setting('wilayah')) ?></div><?php endif; ?>
    </div>
    <?php if ($setup): ?>
      <h1>Atur Akun Admin</h1>
      <p class="muted">Belum ada pengguna. Buat akun Admin pertama untuk mulai menggunakan sistem.</p>
    <?php else: ?>
      <h1>Masuk</h1>
      <p class="muted">Sistem Informasi Jemaat — silakan masuk dengan akun Anda.</p>
    <?php endif; ?>
    <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <?php if ($setup): ?>
        <div class="field"><label>Nama Lengkap</label><input type="text" name="nama" value="<?= h(post('nama')) ?>" required></div>
        <div class="field"><label>Username</label><input type="text" name="username" value="<?= h(post('username')) ?>" required></div>
        <div class="field"><label>Password</label><input type="password" name="password" required></div>
        <div class="field"><label>Ulangi Password</label><input type="password" name="password2" required></div>
        <button class="btn" type="submit">Buat Akun Admin</button>
      <?php else: ?>
        <div class="field"><label>Username</label><input type="text" name="username" value="<?= h(post('username')) ?>" required autofocus></div>
        <div class="field"><label>Password</label><input type="password" name="password" required></div>
        <button class="btn" type="submit">Masuk</button>
      <?php endif; ?>
    </form>
  </div>
</div>
</body>
</html>
