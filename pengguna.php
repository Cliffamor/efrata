<?php
require_once __DIR__ . '/inc/layout.php';
$me = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = post('act');
    if ($act === 'tambah') {
        $nama = post('nama'); $username = strtolower(post('username')); $peran = array_key_exists(post('peran'), opsi_peran()) ? post('peran') : 'operator';
        $pass = (string)($_POST['password'] ?? '');
        if ($nama === '' || $username === '' || strlen($pass) < 6) {
            flash('Nama, username, dan password (min. 6 karakter) wajib diisi.', 'err');
        } else {
            try {
                $pdo->prepare('INSERT INTO users (username, nama, peran, password_hash) VALUES (?,?,?,?)')
                    ->execute([$username, $nama, $peran, password_hash($pass, PASSWORD_DEFAULT)]);
                flash('Pengguna baru berhasil ditambahkan.');
            } catch (Throwable $e) {
                flash('Username sudah dipakai. Gunakan username lain.', 'err');
            }
        }
    } elseif ($act === 'reset') {
        $id = (int)post('id');
        $pass = (string)($_POST['password'] ?? '');
        if (strlen($pass) < 6) flash('Password baru minimal 6 karakter.', 'err');
        else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
            flash('Password pengguna berhasil direset.');
        }
    } elseif ($act === 'toggle') {
        $id = (int)post('id');
        if ($id === (int)$me['id']) flash('Tidak dapat menonaktifkan akun sendiri.', 'err');
        else {
            $pdo->prepare('UPDATE users SET aktif = CASE aktif WHEN 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([$id]);
            flash('Status pengguna diperbarui.');
        }
    } elseif ($act === 'hapus') {
        $id = (int)post('id');
        $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE peran = 'admin' AND aktif = 1")->fetchColumn();
        $st = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$id]); $target = $st->fetch();
        if ($id === (int)$me['id']) flash('Tidak dapat menghapus akun sendiri.', 'err');
        elseif ($target && $target['peran'] === 'admin' && $admins <= 1) flash('Harus ada minimal satu Admin aktif.', 'err');
        else {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            flash('Pengguna berhasil dihapus.');
        }
    }
    redirect('pengguna.php');
}

$users = $pdo->query('SELECT * FROM users ORDER BY id ASC')->fetchAll();
layout_head('Kelola Pengguna', 'pengguna.php');
?>
<div class="card">
  <div class="card-head">
    <div><h2>Tambah Pengguna</h2><p class="sub">Admin: akses semua menu. Sekretaris: input &amp; cetak data termasuk Sensus, tanpa kelola pengguna/pengaturan. Operator: input &amp; cetak data.</p></div>
  </div>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="act" value="tambah">
    <div class="form-grid">
      <div class="field"><label>Nama Lengkap *</label><input type="text" name="nama" required></div>
      <div class="field"><label>Username *</label><input type="text" name="username" required placeholder="huruf kecil, angka, titik"></div>
      <div class="field"><label>Peran</label><select name="peran"><option value="operator">Operator</option><option value="sekretaris">Sekretaris</option><option value="admin">Admin</option></select></div>
      <div class="field"><label>Password * (min. 6 karakter)</label><input type="password" name="password" required></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Tambah Pengguna</button></div>
  </form>
</div>

<div class="card">
  <div class="card-head"><div><h2>Daftar Pengguna</h2><p class="sub"><?= count($users) ?> akun terdaftar</p></div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th class="td-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($users as $r): ?>
        <tr>
          <td><strong><?= h($r['nama']) ?></strong><?= (int)$r['id'] === (int)$me['id'] ? ' <span class="badge badge-gray">Anda</span>' : '' ?></td>
          <td class="mono"><?= h($r['username']) ?></td>
          <td><span class="badge <?= $r['peran'] === 'admin' ? '' : ($r['peran'] === 'sekretaris' ? 'badge-green' : 'badge-gray') ?>"><?= h(peran_label($r['peran'])) ?></span></td>
          <td><span class="badge <?= $r['aktif'] ? 'badge-green' : 'badge-red' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <div class="td-actions" style="align-items:center">
              <form method="post" style="display:flex;gap:6px;align-items:center" data-confirm="Reset password pengguna ini?">
                <?= csrf_field() ?><input type="hidden" name="act" value="reset"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="password" name="password" placeholder="Password baru" style="width:130px;padding:6px 9px;font-size:12.5px" required>
                <button class="btn btn-ghost btn-sm" type="submit">Reset</button>
              </form>
              <form method="post" data-confirm="Ubah status aktif pengguna ini?">
                <?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-ghost btn-sm" type="submit"><?= $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
              </form>
              <form method="post" data-confirm="Hapus pengguna ini?">
                <?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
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
<?php layout_foot(); ?>
