<?php
require_once __DIR__ . '/inc/layout.php';
require_admin();

$keys = ['nama_gereja', 'sub_gereja', 'nama_jemaat', 'wilayah', 'alamat', 'kota', 'telepon', 'email', 'pendeta_jemaat', 'sekretaris_jemaat', 'bendahara'];

function unggah_logo(array $file): array { return unggah_media($file, 'logo'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = post('act', 'simpan');
    if ($act === 'reset_logo') {
        set_setting('logo_url', 'assets/logo.svg');
        settings_all(true);
        flash('Logo dikembalikan ke emblem bawaan.');
        redirect('pengaturan.php');
    }
    foreach ($keys as $k) set_setting($k, post($k));
    if (!empty($_FILES['logo_file']['name'])) {
        [$logoUrl, $err] = unggah_logo($_FILES['logo_file']);
        if ($err !== '') flash('Identitas tersimpan, tetapi logo gagal diunggah: ' . $err, 'err');
        else { set_setting('logo_url', $logoUrl); flash('Pengaturan dan logo berhasil disimpan.'); }
    } else {
        flash('Pengaturan berhasil disimpan.');
    }
    settings_all(true);
    redirect('pengaturan.php');
}

layout_head('Pengaturan', 'pengaturan.php');
pengaturan_tabs('identitas');
?>
<div class="card" style="max-width:920px">
  <div class="card-head">
    <div><h2>Identitas Gereja &amp; Jemaat</h2><p class="sub">Data ini dipakai pada kop semua dokumen cetak (warta, laporan, daftar) dan sidebar aplikasi.</p></div>
  </div>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="simpan">
    <div class="form-grid">
      <div class="field full"><label>Nama Gereja / Sinode</label><input type="text" name="nama_gereja" value="<?= h(setting('nama_gereja', 'GEREJA MASEHI INJILI di MINAHASA')) ?>"></div>
      <div class="field full"><label>Nama Inggris Gereja (baris kedua kop)</label><input type="text" name="sub_gereja" value="<?= h(setting('sub_gereja')) ?>" placeholder="The Christian Evangelical Church in Minahasa"></div>
      <div class="field"><label>Nama Jemaat</label><input type="text" name="nama_jemaat" value="<?= h(setting('nama_jemaat')) ?>" placeholder="mis. “EFRATA” KANONANG"></div>
      <div class="field"><label>Wilayah</label><input type="text" name="wilayah" value="<?= h(setting('wilayah')) ?>" placeholder="mis. WILAYAH KAWANGKOAN DUA"></div>
      <div class="field full"><label>Alamat</label><input type="text" name="alamat" value="<?= h(setting('alamat')) ?>"></div>
      <div class="field"><label>Kota / Kabupaten</label><input type="text" name="kota" value="<?= h(setting('kota')) ?>"></div>
      <div class="field"><label>Telepon</label><input type="text" name="telepon" value="<?= h(setting('telepon')) ?>"></div>
      <div class="field"><label>Email</label><input type="email" name="email" value="<?= h(setting('email')) ?>"></div>
      <div class="field"><label>Nama Pendeta Jemaat (penanda tangan)</label><input type="text" name="pendeta_jemaat" value="<?= h(setting('pendeta_jemaat')) ?>" placeholder="mis. Pdt. Gloria Laoh, S.Th"></div>
      <div class="field"><label>Nama Sekretaris Jemaat (penanda tangan)</label><input type="text" name="sekretaris_jemaat" value="<?= h(setting('sekretaris_jemaat')) ?>" placeholder="mis. Bpk. Ferry Rawis, SP"></div>
      <div class="field"><label>Nama Bendahara Jemaat</label><input type="text" name="bendahara" value="<?= h(setting('bendahara')) ?>"></div>
      <div class="field full">
        <label>Logo Jemaat</label>
        <div class="logo-preview-row">
          <img class="logo-preview" src="<?= h(logo_url()) ?>" alt="Logo saat ini">
          <div style="flex:1; min-width:220px">
            <input type="file" name="logo_file" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml">
            <div class="small muted" style="margin-top:6px">Unggah logo baru (PNG/JPG/SVG, maks. 15 MB). Logo tampil di sidebar, halaman masuk, dan kop semua dokumen cetak.</div>
          </div>
        </div>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">Simpan Pengaturan</button>
    </div>
  </form>
</div>

<div class="card" style="max-width:920px">
  <div class="card-head">
    <div><h3>Contoh Kop Dokumen</h3><p class="sub">Tampilan kop pada warta dan laporan cetak.</p></div>
    <form method="post" data-confirm="Kembalikan logo ke emblem bawaan?">
      <?= csrf_field() ?><input type="hidden" name="act" value="reset_logo">
      <button class="btn btn-ghost btn-sm" type="submit">Pakai Logo Bawaan</button>
    </form>
  </div>
  <div class="hint-box" style="background:#fff; border-style:solid; border-radius:10px; padding:18px">
    <?= kop_gereja_html() ?>
  </div>
</div>
<?php layout_foot(); ?>
