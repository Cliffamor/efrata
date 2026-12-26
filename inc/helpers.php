<?php
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $sp = session_save_path();
    if ($sp === '' || !is_dir($sp) || !is_writable($sp)) session_save_path(sys_get_temp_dir());
    session_name('gmim_session');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_start();
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function redirect(string $to): void { header('Location: ' . $to); exit; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = $_POST['_csrf'] ?? '';
        if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
            http_response_code(400);
            exit('Sesi tidak valid (CSRF). Muat ulang halaman lalu coba lagi.');
        }
    }
}

function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; }
function flash_get(): ?array {
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f;
}

function settings_all(bool $fresh = false): array {
    static $cache = null;
    if ($cache === null || $fresh) {
        $cache = [];
        foreach (db()->query('SELECT kunci, nilai FROM settings') as $r) $cache[$r['kunci']] = $r['nilai'];
    }
    return $cache;
}
function setting(string $k, string $default = ''): string {
    $all = settings_all();
    return (isset($all[$k]) && $all[$k] !== '') ? $all[$k] : $default;
}
function set_setting(string $k, string $v): void {
    $st = db()->prepare('INSERT INTO settings (kunci, nilai) VALUES (?, ?) ON CONFLICT(kunci) DO UPDATE SET nilai = excluded.nilai');
    $st->execute([$k, $v]);
}

function current_user(): ?array {
    static $u = null;
    if ($u !== null) return $u;
    if (empty($_SESSION['uid'])) return null;
    $st = db()->prepare('SELECT * FROM users WHERE id = ? AND aktif = 1');
    $st->execute([$_SESSION['uid']]);
    $row = $st->fetch();
    if (!$row) { unset($_SESSION['uid']); return null; }
    $u = $row;
    return $u;
}
function is_admin(): bool { $u = current_user(); return $u && $u['peran'] === 'admin'; }

function require_login(): array {
    $u = current_user();
    if (!$u) redirect('login.php');
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['peran'] !== 'admin') {
        http_response_code(403);
        require __DIR__ . '/layout.php';
        layout_head('Akses ditolak');
        echo '<div class="card"><h2>Akses ditolak</h2><p class="muted">Halaman ini hanya untuk Admin.</p><p><a class="btn" href="dashboard.php">Kembali ke Dashboard</a></p></div>';
        layout_foot();
        exit;
    }
    return $u;
}

function users_exist(): bool {
    return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
}

function post(string $k, string $default = ''): string {
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim($v) : $default;
}
function get(string $k, string $default = ''): string {
    $v = $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function tanggal_indo(?string $ymd, bool $withDay = false): string {
    if (!$ymd) return '-';
    $ts = strtotime($ymd);
    if (!$ts) return h($ymd);
    $bulan = [1 => 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $hari = ['Sunday' => 'Minggu','Monday' => 'Senin','Tuesday' => 'Selasa','Wednesday' => 'Rabu','Thursday' => 'Kamis','Friday' => 'Jumat','Saturday' => 'Sabtu'];
    $s = (int)date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withDay) $s = $hari[date('l', $ts)] . ', ' . $s;
    return $s;
}

function rupiah($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

/** Pilihan master */
function opsi_pelayanan(): array {
    return ['Penatua Kolom', 'Penatua BIPRA', 'Diaken'];
}
function opsi_jabatan_pendeta(): array {
    return ['Ketua Jemaat', 'Pendeta Jemaat', 'Guru Agama'];
}
function opsi_kompelka(): array {
    return ['Kompelka WKI', 'Kompelka Kaum Bapa', 'Kompelka Pemuda', 'Kompelka Remaja', 'Kompelka Anak'];
}
function opsi_komisi_default(): array {
    return ['Komisi Pembangunan', 'Komisi Pelayanan dan Kesaksian', 'Komisi Pendidikan', 'Komisi Diakonia', 'Komisi Organisasi', 'Komisi Sarana dan Prasarana'];
}
function opsi_jabatan_komisi(): array {
    return ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Wakil Sekretaris', 'Bendahara', 'Asisten Bendahara', 'Anggota'];
}
function opsi_jabatan_bpmj(): array {
    return ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Wakil Sekretaris', 'Bendahara', 'Asisten Bendahara', 'Anggota', 'Penatua', 'Diaken'];
}
function opsi_kategori_bipra(): array {
    return [
        'BIPRA Anak — Anak Sekolah Minggu',
        'BIPRA Remaja — Remaja',
        'BIPRA Pemuda — Pemuda',
        'BIPRA Wanita/Kaum Ibu — WKI',
        'BIPRA Pria/Kaum Bapa — PKB',
    ];
}
function opsi_tempat_tinggal(): array {
    return ['Milik sendiri', 'Bebas sewa milik orang lain', 'Rumah milik orang tua/sanak/saudara', 'Rumah dinas', 'Kost/kontrak', 'Lainnya'];
}
function opsi_penghasilan(): array {
    return ['Kurang dari Rp.5.000.000 / bulan', 'Rp. 5.000.000 sampai 10.000.000 / bulan', 'Lebih dari Rp.10.000.000 / bulan'];
}
function opsi_sudah_belum(): array {
    return ['', 'Sudah', 'Belum'];
}

/** Segmen usia/jenis kelamin untuk rekap kolom. */
function segmen_definisi(): array {
    return [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
        'Anak' => 'Anak (0–11 tahun)',
        'Remaja' => 'Remaja (12–17 tahun)',
        'Pemuda' => 'Pemuda (18–35 tahun)',
        'Ibu' => 'Ibu (Perempuan 36–59 tahun)',
        'Bapa' => 'Bapa (Laki-laki 36–59 tahun)',
        'Lansia' => 'Lansia (60 tahun ke atas)',
        'Baptis' => 'Sudah dibaptis',
        'Sidi' => 'Sudah sidi',
        'TdkDomisili' => 'Tidak berdomisili di wilayah jemaat',
    ];
}
function usia_dari(?string $tanggalLahir, ?string $sampai = null): ?int {
    if (!$tanggalLahir) return null;
    $ts = strtotime($tanggalLahir);
    if (!$ts) return null;
    $ref = $sampai && strtotime($sampai) ? strtotime($sampai) : time();
    if ($ref < $ts) return null;
    return (int)floor(($ref - $ts) / (365.25 * 86400));
}
/** Apakah baris jemaat masuk segmen tertentu. */
function jemaat_dalam_segmen(array $r, string $segmen, ?string $refTanggal = null): bool {
    if ($segmen === '') return true;
    $jk = $r['jenis_kelamin'] === 'P' ? 'P' : 'L';
    $u = usia_dari($r['tanggal_lahir'] ?? '', $refTanggal ?: null);
    switch ($segmen) {
        case 'L': return $jk === 'L';
        case 'P': return $jk === 'P';
        case 'Anak': return $u !== null && $u < 12;
        case 'Remaja': return $u !== null && $u >= 12 && $u <= 17;
        case 'Pemuda': return $u !== null && $u >= 18 && $u <= 35;
        case 'Ibu': return $u !== null && $jk === 'P' && $u >= 36 && $u <= 59;
        case 'Bapa': return $u !== null && $jk === 'L' && $u >= 36 && $u <= 59;
        case 'Lansia': return $u !== null && $u >= 60;
        case 'Baptis': return ($r['baptis'] ?? '') === 'Sudah';
        case 'Sidi': return ($r['sidi'] ?? '') === 'Sudah';
        case 'TdkDomisili': return (int)($r['tdk_domisili'] ?? 0) === 1;
    }
    return true;
}

function opsi_jenis_ibadah(): array {
    return ['Ibadah Minggu', 'Ibadah Keluarga', 'Ibadah Pemuda', 'Ibadah Sekolah Minggu', 'Ibadah Kaum Bapa', 'Ibadah Kaum Wanita', 'Ibadah Hari Raya', 'Ibadah Syukur', 'Ibadah Lainnya'];
}
function opsi_kategori_masuk(): array {
    return ['Persembahan Minggu', 'Persembahan Syukur', 'Persembahan Pembangunan', 'Persembahan Diakonia', 'Kolekte Khusus', 'Donasi', 'Lainnya'];
}
function opsi_kategori_keluar(): array {
    return ['Operasional Gereja', 'Gaji/Honor', 'Listrik & Air', 'Pemeliharaan', 'Diakonia', 'Kegiatan Jemaat', 'Perjalanan Dinas', 'Lainnya'];
}

function opsi(array $list, string $selected): string {
    $out = '';
    foreach ($list as $o) {
        $out .= '<option value="' . h($o) . '"' . ($o === $selected ? ' selected' : '') . '>' . h($o) . '</option>';
    }
    return $out;
}

/** Daftar baris pelayanan ibadah dalam warta */
function pelayanan_fields(): array {
    return [
        'khadim' => 'Khadim',
        'penyelenggara' => 'Penyelenggara',
        'pujian' => 'Pujian',
        'piket' => 'Piket',
        'penerima_tamu' => 'Penerima Tamu',
        'penghitungan_persembahan' => 'Penghitungan Persembahan',
        'warta' => 'Warta',
        'orgenis' => 'Orgenis',
        'singers' => 'Singers',
        'jabat_tangan' => 'Jabat Tangan Setelah Ibadah',
    ];
}

/** Kategori persembahan bulanan dalam warta */
function persembahan_fields(): array {
    return [
        'ibadah_dll' => 'PERSEMBAHAN IBADAH DLL',
        'persepuluhan' => 'PERSEMBAHAN PERSEPULUHAN',
        'hut_pribadi' => 'SAMPUL HUT PRIBADI',
        'hut_nikah' => 'SAMPUL HUT NIKAH',
        'syukur' => 'PERSEMBAHAN SYUKUR PRIBADI/KELUARGA',
    ];
}

function json_decode_arr(?string $json): array {
    $a = json_decode((string)$json, true);
    return is_array($a) ? $a : [];
}

function logo_url(): string {
    return logo_url_for(setting('logo_url', 'assets/logo.svg'));
}

function logo_img(string $class = 'logo-img'): string {
    $src = logo_url();
    if ($src === '') return '<span class="logo-fallback">✝</span>';
    return '<img class="' . h($class) . '" src="' . h($src) . '" alt="Logo Jemaat">';
}

function nama_jemaat_tampil(): string {
    $j = setting('nama_jemaat', '');
    return $j !== '' ? 'JEMAAT ' . strtoupper($j) : 'JEMAAT ................................';
}

/** Pilihan font untuk kop/dokumen cetak */
function opsi_font_cetak(): array {
    return [
        'Times New Roman' => "'Times New Roman', Times, serif",
        'Georgia' => "Georgia, 'Times New Roman', serif",
        'Cambria' => "Cambria, Georgia, serif",
        'Garamond' => "Garamond, Georgia, serif",
        'Book Antiqua' => "'Book Antiqua', Palatino, serif",
        'Arial' => "Arial, Helvetica, sans-serif",
        'Helvetica' => "Helvetica, Arial, sans-serif",
        'Calibri' => "Calibri, Candara, 'Segoe UI', sans-serif",
        'Verdana' => "Verdana, Geneva, sans-serif",
        'Tahoma' => "Tahoma, Verdana, sans-serif",
        'Inter' => "'Inter', system-ui, sans-serif",
    ];
}

function logo_url_for(?string $u): string {
    $u = (string)$u;
    if ($u === '') return '';
    if (preg_match('#^https?://#i', $u)) return $u;
    $path = __DIR__ . '/../' . ltrim($u, '/');
    $v = is_file($path) ? (int)@filemtime($path) : 0;
    return $u . ($v ? '?v=' . $v : '');
}

/** Konfigurasi kop surat untuk warta / warta_tambahan (fallback ke identitas gereja global). */
function kop_surat(string $for = ''): array {
    $p = $for !== '' ? 'kop_' . $for . '_' : '';
    $g = fn(string $key, string $default = '') => $p !== '' && setting($p . $key) !== '' ? setting($p . $key) : setting($key, $default);

    $fontName = $for !== '' ? setting('kop_' . $for . '_font') : '';
    $fonts = opsi_font_cetak();
    $fontCss = ($fontName !== '' && isset($fonts[$fontName])) ? $fonts[$fontName] : "'Times New Roman', Times, serif";

    $fs = (int)($for !== '' ? setting('kop_' . $for . '_font_size') : '');
    if ($fs < 8 || $fs > 18) $fs = 11;
    $ts = (int)($for !== '' ? setting('kop_' . $for . '_title_size') : '');
    if ($ts < 10 || $ts > 36) $ts = 14;

    $lh = (float)($for !== '' ? setting('kop_' . $for . '_line_height') : '');
    if ($lh <= 0) $lh = 1.3;
    if ($lh < 0.8) $lh = 0.8; if ($lh > 3) $lh = 3;
    $ls = (float)($for !== '' ? setting('kop_' . $for . '_letter_spacing') : '');
    if ($ls < -1) $ls = -1; if ($ls > 5) $ls = 5;

    $logo = $for !== '' ? setting('kop_' . $for . '_logo') : '';
    if ($logo === '') $logo = setting('logo_url', 'assets/logo.svg');

    $alamat = trim($g('alamat') . ($g('kota') !== '' ? ', ' . $g('kota') : ''));
    $kontak = $for !== '' ? setting('kop_' . $for . '_kontak') : '';
    if ($kontak === '') {
        $k = [];
        if ($alamat !== '') $k[] = $alamat;
        $telp = setting('telepon'); $email = setting('email');
        if ($telp !== '') $k[] = 'Telp. ' . $telp;
        if ($email !== '') $k[] = 'Email: ' . $email;
        $kontak = implode(' | ', $k);
    }

    $judulDefault = $for === 'warta_tambahan' ? 'WARTA TAMBAHAN' : ($for === 'warta' ? 'WARTA JEMAAT' : '');

    return [
        'for' => $for,
        'font_name' => $fontName !== '' ? $fontName : 'Times New Roman',
        'font_css' => $fontCss,
        'font_size' => $fs,
        'title_size' => $ts,
        'line_height' => $lh,
        'letter_spacing' => $ls,
        'logo_url' => $logo,
        'nama_gereja' => $g('nama_gereja', 'GEREJA MASEHI INJILI di MINAHASA'),
        'sub_gereja' => $g('sub_gereja'),
        'nama_jemaat' => $g('nama_jemaat'),
        'wilayah' => $g('wilayah'),
        'kontak' => $kontak,
        'judul' => $for !== '' ? (setting('kop_' . $for . '_judul') !== '' ? setting('kop_' . $for . '_judul') : $judulDefault) : '',
    ];
}

function kop_gereja_html(string $prefix = '', string $for = ''): string {
    $k = kop_surat($for);
    $logoSrc = logo_url_for($k['logo_url']);
    $logoHtml = $logoSrc !== '' ? '<img class="kop-logo" src="' . h($logoSrc) . '" alt="Logo Jemaat">' : '<span class="logo-fallback">✝</span>';
    $html = '<table class="kop kop-tbl"><tr>';
    $html .= '<td class="kop-logo-wrap">' . $logoHtml . '</td>';
    $html .= '<td class="kop-text">';
    $html .= '<div class="kop-gereja">' . h($k['nama_gereja']) . '</div>';
    if ($k['sub_gereja'] !== '') $html .= '<div class="kop-sub">(' . h($k['sub_gereja']) . ')</div>';
    $namaJemaat = $k['nama_jemaat'] !== '' ? 'JEMAAT ' . strtoupper($k['nama_jemaat']) : 'JEMAAT ................................';
    $html .= '<div class="kop-jemaat">' . h($namaJemaat) . '</div>';
    if ($k['wilayah'] !== '') $html .= '<div class="kop-wilayah">' . h($k['wilayah']) . '</div>';
    if ($k['kontak'] !== '') $html .= '<div class="kop-kontak">' . h($k['kontak']) . '</div>';
    $html .= '</td></tr></table>';
    return $prefix . $html;
}

/** Tag <style> untuk menerapkan font & ukuran font pilihan admin pada halaman cetak. */
function cetak_font_style(string $for = ''): string {
    $k = kop_surat($for);
    $fs = (int)$k['font_size'];
    $ts = (int)$k['title_size'];
    $scale = fn(float $ratio) => round($fs * $ratio, 1);
    $lh = $k['line_height'];
    $ls = $k['letter_spacing'];
    return '<style>'
        . 'body{font-family:' . $k['font_css'] . ';font-size:' . $fs . 'pt;line-height:' . $lh . ';letter-spacing:' . $ls . 'pt}'
        . '.w-head-title,.title{font-size:' . $ts . 'pt}'
        . '.kop-gereja{font-size:' . $scale(1.12) . 'pt}'
        . '.kop-sub,.kop-kontak{font-size:' . $scale(0.85) . 'pt}'
        . '.kop-jemaat{font-size:' . $scale(1.45) . 'pt}'
        . '.kop-wilayah{font-size:' . $scale(1.0) . 'pt}'
        . '.w-edisi,.w-sec{font-size:' . $scale(1.0) . 'pt}'
        . '.w-meta,.w-pel{font-size:' . $scale(0.95) . 'pt}'
        . 'table.data{font-size:' . $scale(0.9) . 'pt}'
        . '.w-note,.w-sub{font-size:' . $scale(0.9) . 'pt}'
        . '@media print{body{font-size:' . $fs . 'pt;line-height:' . $lh . ';letter-spacing:' . $ls . 'pt}.w-head-title,.title{font-size:' . $ts . 'pt}}'
        . '</style>';
}

/** Label peran pengguna */
function peran_label(string $peran): string {
    $map = ['admin' => 'Admin', 'sekretaris' => 'Sekretaris', 'operator' => 'Operator'];
    return $map[$peran] ?? ucfirst($peran);
}
function opsi_peran(): array {
    return ['admin' => 'Admin', 'sekretaris' => 'Sekretaris', 'operator' => 'Operator'];
}

/** Unggah file gambar (logo) via media proxy platform (server-side). */
function unggah_media(array $file, string $prefix = 'logo'): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return ['', 'File gambar gagal diunggah.'];
    if (!is_uploaded_file($file['tmp_name'])) return ['', 'File gambar tidak valid.'];
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) return ['', 'Format gambar harus JPG, PNG, GIF, WEBP, atau SVG.'];
    if (($file['size'] ?? 0) > 15 * 1024 * 1024) return ['', 'Ukuran gambar maksimal 15 MB.'];
    $token = @file_get_contents(__DIR__ . '/../.vibecoder-media-token');
    $token = $token !== false ? trim($token) : '';
    if ($token === '') return ['', 'Token unggah media belum tersedia. Coba lagi setelah aplikasi dipublikasikan ulang.'];
    $name = $prefix . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name'] ?? ($prefix . '.' . $ext));
    $url = 'http://127.0.0.1:4310/api/app-media/upload?filename=' . rawurlencode($name);
    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "X-App-Media-Token: {$token}\r\nContent-Type: application/octet-stream\r\n",
            'content' => file_get_contents($file['tmp_name']),
            'timeout' => 60,
            'ignore_errors' => true,
        ],
    ]);
    $resp = @file_get_contents($url, false, $ctx);
    if ($resp === false) return ['', 'Gagal menghubungi layanan unggah media.'];
    $j = json_decode($resp, true);
    if (!is_array($j) || empty($j['ok']) || empty($j['url'])) {
        $msg = is_array($j) && !empty($j['message']) ? $j['message'] : 'Unggah gambar ditolak layanan media.';
        return ['', $msg];
    }
    return [(string)$j['url'], ''];
}

/** Blok tanda tangan Pendeta Jemaat + Sekretaris Jemaat untuk halaman cetak. */
function ttd_gereja_html(string $tanggalYmd): string {
    $pendeta = setting('pendeta_jemaat');
    $sekretaris = setting('sekretaris_jemaat');
    if ($pendeta === '' && $sekretaris === '') return '';
    $kota = setting('kota') !== '' ? setting('kota') . ', ' : '';
    $tgl = tanggal_indo($tanggalYmd);
    $html = '<div class="ttd" style="justify-content:space-between">';
    $html .= '<div class="ttd-box"><div>Mengetahui,</div><div>Pendeta Jemaat</div><div class="ttd-space"></div><div class="ttd-name">' . h($pendeta !== '' ? $pendeta : '(..............................)') . '</div></div>';
    if ($sekretaris !== '') {
        $html .= '<div class="ttd-box"><div>' . h($kota . $tgl) . '</div><div>Sekretaris Jemaat</div><div class="ttd-space"></div><div class="ttd-name">' . h($sekretaris) . '</div></div>';
    }
    $html .= '</div>';
    return $html;
}

/* ============================================================
 * Pengaturan modul & bagian formulir (bisa diubah admin)
 * ============================================================ */
function form_toggle_defs(): array {
    return [
        'Menu Pelayanan' => [
            'mod_pendeta' => 'Data Pendeta',
            'mod_pelayan' => 'Data Pelayan Khusus',
            'mod_bpmj' => 'Data BPMJ (Badan Pekerja Majelis Jemaat)',
            'mod_komisi' => 'Data Komisi',
        ],
        'Warta Jemaat — bagian formulir & cetak' => [
            'w_meta' => 'Kepala warta: Tata Ibadat, Pembacaan Alkitab, Tema Bulanan & Mingguan',
            'w_pelayanan' => 'Pelayanan Ibadah Minggu Ini',
            'w_renungan' => 'Renungan',
            'w_depan' => 'Informasi Ibadah Minggu Depan',
            'w_bipra' => 'Informasi Ibadah Komisi BIPRA / Komisi Kerja Jemaat',
            'w_hut' => 'Jemaat yang Ber-HUT Kelahiran & Perkawinan (otomatis)',
            'w_subuh' => 'Jadwal Pemimpin Ibadah Subuh',
            'w_persembahan' => 'Persembahan Bulanan (matriks per minggu)',
            'w_persembahan_rinci' => 'Rincian Persembahan (Ibadah DLL, Persepuluhan, Sampul HUT, Syukur)',
            'w_pelayanan_hut' => 'Pelayanan Ibadah dan HUT',
        ],
    ];
}
function form_toggles(): array {
    $raw = json_decode_arr(setting('form_toggles', ''));
    $out = [];
    foreach (form_toggle_defs() as $grp) foreach ($grp as $k => $lbl) $out[$k] = array_key_exists($k, $raw) ? (bool)$raw[$k] : true;
    return $out;
}
function form_enabled(string $key): bool {
    $t = form_toggles();
    return $t[$key] ?? true;
}
function require_module(string $key): void {
    if (!form_enabled($key)) redirect('dashboard.php');
}
function pengaturan_tabs(string $active): void { ?>
  <div class="tabs">
    <a class="tab<?= $active === 'identitas' ? ' active' : '' ?>" href="pengaturan.php">✎ Identitas Gereja</a>
    <a class="tab<?= $active === 'kop' ? ' active' : '' ?>" href="pengaturan_kop.php">✉ Kop Surat Warta</a>
    <a class="tab<?= $active === 'form' ? ' active' : '' ?>" href="pengaturan_form.php">⚙ Form &amp; Modul</a>
  </div>
<?php }

/* ============================================================
 * Rentang HUT warta (diatur admin di Pengaturan)
 * ============================================================ */
function hut_range_settings(): array {
    $off = (int)setting('hut_hari_mulai', '1');
    if ($off < 0) $off = 0; if ($off > 60) $off = 60;
    $days = (int)setting('hut_jumlah_hari', '7');
    if ($days < 1) $days = 1; if ($days > 120) $days = 120;
    return [$off, $days];
}
/** [tanggal_mulai (Y-m-d), tanggal_akhir (Y-m-d)] untuk HUT edisi warta. */
function hut_range_dates(string $edisi): array {
    $ts = strtotime($edisi);
    if (!$ts) return [$edisi, $edisi];
    [$off, $days] = hut_range_settings();
    $a = strtotime("+{$off} day", $ts);
    $b = strtotime('+' . ($days - 1) . ' day', $a);
    return [date('Y-m-d', $a), date('Y-m-d', $b)];
}

function nama_bulan_indo(int $m): string {
    $b = [1 => 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $b[$m] ?? '';
}
function nama_hari_indo(string $ymd): string {
    $ts = strtotime($ymd);
    if (!$ts) return '';
    $h = ['Sunday' => 'Minggu','Monday' => 'Senin','Tuesday' => 'Selasa','Wednesday' => 'Rabu','Thursday' => 'Kamis','Friday' => 'Jumat','Saturday' => 'Sabtu'];
    return $h[date('l', $ts)] ?? '';
}

/** Rentang tanggal HUT untuk subjudul, mis. "14 – 20 Desember 2026" */
function rentang_tanggal_indo(string $edisiTanggal): string {
    [$aYmd, $bYmd] = hut_range_dates($edisiTanggal);
    $a = strtotime($aYmd); $b = strtotime($bYmd);
    if (!$a || !$b) return '';
    if (date('n', $a) === date('n', $b) && date('Y', $a) === date('Y', $b)) {
        return (int)date('j', $a) . ' – ' . (int)date('j', $b) . ' ' . nama_bulan_indo((int)date('n', $b)) . ' ' . date('Y', $b);
    }
    return (int)date('j', $a) . ' ' . nama_bulan_indo((int)date('n', $a)) . ' ' . date('Y', $a) . ' – ' . (int)date('j', $b) . ' ' . nama_bulan_indo((int)date('n', $b)) . ' ' . date('Y', $b);
}

/** Kejadian HUT (kelahiran / pernikahan) yang jatuh pada rentang tanggal. */
function hut_occ_rows(string $field, string $startYmd, string $endYmd): array {
    $allowed = ['tanggal_lahir', 'tanggal_nikah'];
    if (!in_array($field, $allowed, true)) return [];
    $startTs = strtotime($startYmd . ' 00:00:00');
    $endTs = strtotime($endYmd . ' 23:59:59');
    if (!$startTs || !$endTs || $endTs < $startTs) return [];
    $st = db()->query("SELECT * FROM jemaat WHERE status = 'Aktif' AND $field <> '' ORDER BY nama COLLATE NOCASE ASC");
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $asli = strtotime($r[$field]);
        if (!$asli) continue;
        $mm = (int)date('n', $asli); $dd = (int)date('j', $asli); $yy = (int)date('Y', $asli);
        for ($y = (int)date('Y', $startTs); $y <= (int)date('Y', $endTs); $y++) {
            if (!checkdate($mm, $dd, $y)) continue;
            $occ = mktime(12, 0, 0, $mm, $dd, $y);
            if ($occ < $startTs || $occ > $endTs) continue;
            $ke = $y - $yy;
            if ($ke < 1) continue;
            $out[] = [
                'nama' => trim((string)$r['nama']),
                'tanggal' => date('Y-m-d', $occ),
                'tanggal_asli' => $r[$field],
                'hut_ke' => $ke,
                'keluarga' => trim((string)($r['nama_keluarga'] ?? '')),
                'klm' => trim((string)($r['lingkungan'] ?? '')),
                'kompelka' => trim((string)($r['kompelka'] ?? '')),
                'ts' => $occ,
            ];
        }
    }
    usort($out, fn($a, $b) => $a['ts'] === $b['ts'] ? strcasecmp($a['nama'], $b['nama']) : $a['ts'] <=> $b['ts']);
    return $out;
}

/** Data HUT kelahiran & pernikahan untuk edisi warta (sesuai rentang tanggal di Pengaturan). */
function warta_hut_rows(string $edisi): array {
    [$start, $end] = hut_range_dates($edisi);
    $lahir = hut_occ_rows('tanggal_lahir', $start, $end);
    $nikahRaw = hut_occ_rows('tanggal_nikah', $start, $end);
    // satu baris per keluarga (pasangan yang sama punya tanggal & nama keluarga sama)
    $seen = []; $nikah = [];
    foreach ($nikahRaw as $r) {
        $key = $r['tanggal_asli'] . '|' . ($r['keluarga'] !== '' ? strtolower($r['keluarga']) : strtolower($r['nama']));
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        if ($r['keluarga'] === '') $r['keluarga'] = $r['nama'];
        $nikah[] = $r;
    }
    return ['kelahiran' => $lahir, 'pernikahan' => $nikah, 'mulai' => $start, 'akhir' => $end];
}

/**
 * Daftar otomatis jemaat yang berulang tahun (kelahiran / pernikahan) — format teks ringkas.
 */
function hut_auto_list(string $edisiTanggal): array {
    $h = warta_hut_rows($edisiTanggal);
    $out = [];
    foreach ($h['kelahiran'] as $r) $out[] = $r['nama'] . ' — ' . strtoupper(tanggal_indo($r['tanggal'])) . ' (Ulang Tahun ke-' . $r['hut_ke'] . ')';
    foreach ($h['pernikahan'] as $r) $out[] = $r['keluarga'] . ' — ' . strtoupper(tanggal_indo($r['tanggal'])) . ' (HUT Pernikahan ke-' . $r['hut_ke'] . ')';
    return $out;
}

/** Preset uraian kolom persembahan bulanan */
function persembahan_matrix_preset(): array {
    $rows = [];
    for ($i = 1; $i <= 17; $i++) $rows[] = ['uraian' => 'Kolom ' . $i, 'm1' => '', 'm2' => '', 'm3' => '', 'm4' => '', 'diakonia' => ''];
    foreach (['PKB', 'WKI', 'Pemuda', 'Remaja', 'ASM', 'Lansia Jemaat', 'Diakonia', 'PDPI', 'Senin Berdoa'] as $u) {
        $rows[] = ['uraian' => $u, 'm1' => '', 'm2' => '', 'm3' => '', 'm4' => '', 'diakonia' => ''];
    }
    return $rows;
}
/** Preset nama komisi BIPRA untuk baris ibadah komisi */
function bipra_komisi_preset(): array {
    return ['PKB', 'WKI Ryn 1', 'WKI Ryn 2', 'Pemuda', 'Remaja', 'ASM', 'Lansia', 'Diakonia', 'PDPI', 'Talitakum', 'Rkn. Kasih'];
}
/** Kategori rincian persembahan (list) */
function persembahan_rinci_fields(): array {
    return [
        'ibadah_dll' => 'PERSEMBAHAN IBADAH DLL',
        'persepuluhan' => 'PERSEMBAHAN PERSEPULUHAN',
        'hut_pribadi' => 'SAMPUL HUT PRIBADI',
        'hut_nikah' => 'SAMPUL HUT NIKAH',
        'syukur' => 'PERSEMBAHAN SYUKUR PRIBADI/KELUARGA',
    ];
}
function number_rupiah_input(string $s): int {
    return (int)preg_replace('/[^0-9]/', '', $s);
}

/** Peta kolom Excel Data Jemaat (label => kolom database). Dipakai template, export, dan import. */
function jemaat_excel_columns(): array {
    return [
        'ID' => 'id',
        'NIK' => 'nik',
        'Nama Lengkap' => 'nama',
        'L/P' => 'jenis_kelamin',
        'Tempat Lahir' => 'tempat_lahir',
        'Tanggal Lahir' => 'tanggal_lahir',
        'Tanggal Menikah' => 'tanggal_nikah',
        'Nikah Diteguhkan Oleh' => 'nikah_diteguhkan_oleh',
        'Nama Keluarga' => 'nama_keluarga',
        'No. KK' => 'no_kk',
        'Kompelka' => 'kompelka',
        'Kolom' => 'lingkungan',
        'Alamat' => 'alamat',
        'Telepon' => 'telepon',
        'Pekerjaan' => 'pekerjaan',
        'Status' => 'status',
        'Tanggal Meninggal' => 'tanggal_meninggal',
        'Baptis' => 'baptis',
        'Sidi' => 'sidi',
        'Tdk. Domisili' => 'tdk_domisili',
        'Jenis Tempat Tinggal' => 'jenis_tempat_tinggal',
        'Penghasilan Bulanan' => 'penghasilan_bulanan',
        'No. Surat Nikah' => 'no_surat_nikah',
        'Hubungan Keluarga' => 'hubungan_keluarga',
        'Status Nikah' => 'status_nikah',
        'Gol. Darah' => 'gol_darah',
        'Pendidikan Terakhir' => 'pendidikan_terakhir',
        'No. Surat Baptis' => 'no_surat_baptis',
        'Tgl. Baptis' => 'tgl_baptis',
        'Nama Pendeta Baptis' => 'nama_pendeta_baptis',
        'Gereja Baptis' => 'gereja_baptis',
        'No. Surat Sidi' => 'no_surat_sidi',
        'Tgl. Sidi' => 'tgl_sidi',
        'Nama Pendeta Sidi' => 'nama_pendeta_sidi',
        'Gereja Sidi' => 'gereja_sidi',
        'Keterangan' => 'keterangan',
    ];
}

/** Normalisasi teks tanggal dari input Excel (yyyy-mm-dd, dd/mm/yyyy, dd-mm-yyyy, serial Excel, dll). */
function parse_tanggal_input(string $s): string {
    $s = trim($s);
    if ($s === '' || $s === '-' || strtolower($s) === 'null') return '';
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $s, $m)) {
        return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]) : '';
    }
    if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $s, $m)) {
        $d = (int)$m[1]; $mo = (int)$m[2]; $y = (int)$m[3];
        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : '';
    }
    if (preg_match('/^\d{1,2}$/', $s)) return '';
    if (is_numeric($s) && (float)$s > 20000 && (float)$s < 60000) {
        $days = (int)floor((float)$s) - 25569; // serial Excel 1900
        return gmdate('Y-m-d', $days * 86400);
    }
    if (preg_match('/^\d{1,2}\s+([A-Za-z]+)\s+(\d{4})$/', $s, $m)) {
        $bulan = ['januari'=>1,'februari'=>2,'maret'=>3,'april'=>4,'mei'=>5,'juni'=>6,'juli'=>7,'agustus'=>8,'september'=>9,'oktober'=>10,'november'=>11,'desember'=>12,
                  'january'=>1,'february'=>2,'march'=>3,'may'=>5,'june'=>6,'july'=>7,'august'=>8,'october'=>10,'december'=>12];
        $mo = $bulan[strtolower($m[1])] ?? 0; $d = (int)$m[0]; $d = (int)explode(' ', $s)[0]; $y = (int)$m[2];
        if ($mo && checkdate($mo, $d, $y)) return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }
    $ts = strtotime($s);
    return $ts ? date('Y-m-d', $ts) : '';
}

/* ============================================================
 * Sensus
 * ============================================================ */
function opsi_hubungan_keluarga(): array {
    return ['Kepala Keluarga', 'Istri', 'Suami', 'Anak', 'Menantu', 'Cucu', 'Orang Tua', 'Famili', 'Lainnya'];
}
function opsi_status_nikah(): array {
    return ['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'];
}
function opsi_gol_darah(): array {
    return ['A', 'B', 'AB', 'O', '-'];
}
function opsi_pendidikan(): array {
    return ['Belum/Tidak Sekolah', 'SD', 'SMP', 'SMA/SMK', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3'];
}
function opsi_mutasi(): array {
    return [
        'pindah_keluar' => 'Pindah Jemaat (Keluar)',
        'pindah_masuk' => 'Pindah Jemaat (Masuk)',
        'keluar_gmim' => 'Pindah Keluar dari GMIM',
    ];
}
function sensus_mutasi_jenis(): string {
    $j = get('jenis', 'pindah_keluar');
    return array_key_exists($j, opsi_mutasi()) ? $j : 'pindah_keluar';
}
