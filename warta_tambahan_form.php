<?php
require_once __DIR__ . '/inc/layout.php';
$u = require_login();
$pdo = db();
$id = (int)get('id');

$row = ['judul' => '', 'tanggal' => date('Y-m-d'), 'ucapan' => '', 'pengumuman' => ''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM warta_tambahan WHERE id = ?');
    $st->execute([$id]);
    $found = $st->fetch();
    if (!$found) { flash('Warta tambahan tidak ditemukan.', 'err'); redirect('warta_tambahan.php'); }
    $row = array_merge($row, $found);
}
$ucapan = json_decode_arr($row['ucapan']);
$pengumuman = json_decode_arr($row['pengumuman']);
$UC_F = ['kepada', 'isi'];
$PG_F = ['isi'];
if (!$ucapan) $ucapan = [array_fill_keys($UC_F, '')];
if (!$pengumuman) $pengumuman = [array_fill_keys($PG_F, '')];
$error = '';

function wt_rows_from_post(string $key, array $fields): array {
    $raw = $_POST[$key] ?? [];
    if (!is_array($raw)) return [];
    $out = [];
    foreach ($raw as $r) {
        if (!is_array($r)) continue;
        $line = []; $any = false;
        foreach ($fields as $f) {
            $v = trim((string)($r[$f] ?? ''));
            $line[$f] = $v;
            if ($v !== '') $any = true;
        }
        if ($any) $out[] = $line;
    }
    return $out;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $row['judul'] = post('judul');
    $row['tanggal'] = post('tanggal');
    $ucapan = wt_rows_from_post('ucapan', $UC_F);
    $pengumuman = wt_rows_from_post('pengumuman', $PG_F);
    if ($row['tanggal'] === '') {
        $error = 'Tanggal wajib diisi.';
    } else {
        $jU = json_encode($ucapan, JSON_UNESCAPED_UNICODE);
        $jP = json_encode($pengumuman, JSON_UNESCAPED_UNICODE);
        if ($id) {
            $pdo->prepare('UPDATE warta_tambahan SET judul = ?, tanggal = ?, ucapan = ?, pengumuman = ?, updated_at = datetime(\'now\',\'localtime\') WHERE id = ?')
                ->execute([$row['judul'], $row['tanggal'], $jU, $jP, $id]);
            flash('Warta tambahan berhasil diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO warta_tambahan (judul, tanggal, ucapan, pengumuman, created_by) VALUES (?,?,?,?,?)')
                ->execute([$row['judul'], $row['tanggal'], $jU, $jP, (int)$u['id']]);
            flash('Warta tambahan berhasil disimpan.');
        }
        redirect('warta_tambahan.php');
    }
}

layout_head($id ? 'Ubah Warta Tambahan' : 'Buat Warta Tambahan', 'warta_tambahan.php');
?>
<?php if ($error): ?><div class="flash flash-err"><?= h($error) ?></div><?php endif; ?>

<form method="post">
<?= csrf_field() ?>

<div class="card">
  <div class="card-head">
    <div><h2>Edisi Warta Tambahan</h2><p class="sub">Judul &amp; tanggal — tampil di bagian atas lembar cetak.</p></div>
    <div class="btn-row">
      <?php if ($id): ?><a class="btn btn-ghost btn-sm" href="warta_tambahan_cetak.php?id=<?= $id ?>" target="_blank">🖨 Cetak</a><?php endif; ?>
      <a class="btn btn-ghost btn-sm" href="warta_tambahan.php">← Kembali</a>
    </div>
  </div>
  <div class="form-grid">
    <div class="field"><label>Tanggal *</label><input type="date" name="tanggal" value="<?= h($row['tanggal']) ?>" required></div>
    <div class="field"><label>Judul (opsional)</label><input type="text" name="judul" value="<?= h($row['judul']) ?>" placeholder="mis. Warta Tambahan Minggu, 13 Desember 2026"></div>
  </div>
</div>

<div class="card" id="rep-ucapan" data-name="ucapan">
  <div class="card-head">
    <div><h2>Ucapan Terima Kasih Kepada…</h2><p class="sub">Satu baris satu ucapan. Baris kosong tidak ikut dicetak.</p></div>
    <button class="btn btn-ghost btn-sm rep-add" type="button">＋ Tambah Ucapan</button>
  </div>
  <div class="rep-wrap">
    <table class="rep-tbl">
      <thead><tr>
        <th style="width:40px">#</th><th style="width:34%">Ucapan Terima Kasih Kepada</th><th>Isi / Ucapan</th><th style="width:40px"></th>
      </tr></thead>
      <tbody>
      <?php foreach ($ucapan as $i => $r): ?>
        <tr>
          <td class="mono"><?= $i + 1 ?></td>
          <td><input type="text" data-f="kepada" value="<?= h($r['kepada'] ?? '') ?>" placeholder="mis. Bpk. Royke Wowiling &amp; Kel."></td>
          <td><input type="text" data-f="isi" value="<?= h($r['isi'] ?? '') ?>" placeholder="mis. atas pelayanan &amp; partisipasinya dalam ibadah syukur"></td>
          <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <template>
      <tr>
        <td class="mono"></td>
        <td><input type="text" data-f="kepada"></td>
        <td><input type="text" data-f="isi"></td>
        <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
      </tr>
    </template>
  </div>
</div>

<div class="card" id="rep-pengumuman" data-name="pengumuman">
  <div class="card-head">
    <div><h2>Pengumuman</h2><p class="sub">Satu baris satu pengumuman. Baris kosong tidak ikut dicetak.</p></div>
    <button class="btn btn-ghost btn-sm rep-add" type="button">＋ Tambah Pengumuman</button>
  </div>
  <div class="rep-wrap">
    <table class="rep-tbl">
      <thead><tr><th style="width:40px">#</th><th>Isi Pengumuman</th><th style="width:40px"></th></tr></thead>
      <tbody>
      <?php foreach ($pengumuman as $i => $r): ?>
        <tr>
          <td class="mono"><?= $i + 1 ?></td>
          <td><input type="text" data-f="isi" value="<?= h($r['isi'] ?? '') ?>" placeholder="Tulis pengumuman di sini..."></td>
          <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <template>
      <tr>
        <td class="mono"></td>
        <td><input type="text" data-f="isi"></td>
        <td><button class="rep-del" type="button" title="Hapus baris">✕</button></td>
      </tr>
    </template>
  </div>
</div>

<div class="card">
  <div class="form-actions" style="margin-top:0">
    <button class="btn" type="submit"><?= $id ? 'Simpan Perubahan' : 'Simpan Warta Tambahan' ?></button>
    <a class="btn btn-ghost" href="warta_tambahan.php">Batal</a>
  </div>
</div>
</form>

<script>
(function(){
  function renumber(rep) {
    var tbody = rep.querySelector('tbody');
    Array.prototype.forEach.call(tbody.rows, function(tr, i) {
      Array.prototype.forEach.call(tr.querySelectorAll('[data-f]'), function(inp) {
        inp.name = rep.dataset.name + '[' + i + '][' + inp.dataset.f + ']';
      });
      var no = tr.querySelector('td.mono');
      if (no) no.textContent = i + 1;
    });
  }
  Array.prototype.forEach.call(document.querySelectorAll('[data-name]'), function(rep) {
    var tbody = rep.querySelector('tbody');
    var tpl = rep.querySelector('template');
    var add = rep.querySelector('.rep-add');
    add.addEventListener('click', function(){
      tbody.appendChild(tpl.content.cloneNode(true));
      renumber(rep);
      var last = tbody.rows[tbody.rows.length - 1];
      var first = last && last.querySelector('input'); if (first) first.focus();
    });
    tbody.addEventListener('click', function(e){
      var b = e.target.closest ? e.target.closest('.rep-del') : null;
      if (!b) return;
      var tr = b.closest('tr');
      if (tbody.rows.length > 1) tr.remove();
      else Array.prototype.forEach.call(tr.querySelectorAll('input'), function(i){ i.value = ''; });
      renumber(rep);
    });
    renumber(rep);
  });
})();
</script>
<?php layout_foot(); ?>
