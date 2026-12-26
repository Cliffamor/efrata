<?php
require_once __DIR__ . '/inc/layout.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = post('act');
    if ($act === 'profil') {
        $nama = post('nama');
        if ($nama === '') flash('Nama tidak boleh kosong.', 'err');
        else {
            db()->prepare('UPDATE users SET nama = ? WHERE id = ?')->execute([$nama, (int)$u['id']]);
            flash('Nama berhasil diperbarui.');
        }
    } elseif ($act === 'password') {
        $lama = (string)($_POST['lama'] ?? '');
        $baru = (string)($_POST['baru'] ?? '');
        $ulang = (string)($_POST['ulang'] ?? '');
        if (!password_verify($lama, $u['password_hash'])) flash('Password lama salah.', 'err');
        elseif (strlen($baru) < 6) flash('Password baru minimal 6 karakter.', 'err');
        elseif ($baru !== $ulang) flash('Konfirmasi password baru tidak sama.', 'err');
        else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($baru, PASSWORD_DEFAULT), (int)$u['id']]);
            flash('Password berhasil diubah.');
        }
    }
    redirect('akun.php');
}

layout_head('Akun Saya', 'akun.php');
?>
<div class="grid grid-2">
  <div class="card">
    <div class="card-head"><div><h2>Profil</h2><p class="sub">Peran Anda: <?= $u['peran'] === 'admin' ? 'Admin' : 'Operator' ?></p></div></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="act" value="profil">
      <div class="field" style="margin-bottom:14px"><label>Username</label><input type="text" value="<?= h($u['username']) ?>" disabled></div>
      <div class="field"><label>Nama Lengkap</label><input type="text" name="nama" value="<?= h($u['nama']) ?>" required></div>
      <div class="form-actions"><button class="btn" type="submit">Simpan Nama</button></div>
    </form>
  </div>
  <div class="card">
    <div class="card-head"><div><h2>Ubah Password</h2><p class="sub">Gunakan password yang sulit ditebak.</p></div></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="act" value="password">
      <div class="field" style="margin-bottom:14px"><label>Password Lama</label><input type="password" name="lama" required></div>
      <div class="field" style="margin-bottom:14px"><label>Password Baru</label><input type="password" name="baru" required></div>
      <div class="field"><label>Ulangi Password Baru</label><input type="password" name="ulang" required></div>
      <div class="form-actions"><button class="btn" type="submit">Ubah Password</button></div>
    </form>
  </div>
</div>
<?php layout_foot(); ?>
