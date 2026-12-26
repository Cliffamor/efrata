<?php
// Koneksi SQLite + skema. Semua DDL/seed idempoten dijalankan dalam satu transaksi.
function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    if (!extension_loaded('pdo_sqlite')) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        echo '<h2>Ekstensi PHP pdo_sqlite tidak aktif</h2><p>Aplikasi membutuhkan ekstensi pdo_sqlite pada server.</p>';
        exit;
    }

    $dbFile = getenv('GMIM_DB_PATH');
    if (!$dbFile) $dbFile = dirname(__DIR__) . '/data/jemaat_785d3af85aa006e3fff0aa4b.sqlite';
    $dir = dirname($dbFile);
    if (!is_dir($dir)) @mkdir($dir, 0775, true);

    $pdo = new PDO('sqlite:' . $dbFile, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA synchronous = NORMAL');
    $pdo->exec('PRAGMA foreign_keys = ON');

    ensure_schema($pdo);
    return $pdo;
}

function ensure_schema(PDO $pdo): void {
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            nama TEXT NOT NULL,
            peran TEXT NOT NULL DEFAULT 'operator',
            password_hash TEXT NOT NULL,
            aktif INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            kunci TEXT PRIMARY KEY,
            nilai TEXT NOT NULL DEFAULT ''
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS jemaat (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nik TEXT NOT NULL DEFAULT '',
            nama TEXT NOT NULL,
            jenis_kelamin TEXT NOT NULL DEFAULT 'L',
            tempat_lahir TEXT NOT NULL DEFAULT '',
            tanggal_lahir TEXT NOT NULL DEFAULT '',
            tanggal_nikah TEXT NOT NULL DEFAULT '',
            nama_keluarga TEXT NOT NULL DEFAULT '',
            no_kk TEXT NOT NULL DEFAULT '',
            kompelka TEXT NOT NULL DEFAULT '',
            baptis TEXT NOT NULL DEFAULT '',
            sidi TEXT NOT NULL DEFAULT '',
            nikah_diteguhkan_oleh TEXT NOT NULL DEFAULT '',
            jenis_tempat_tinggal TEXT NOT NULL DEFAULT '',
            penghasilan_bulanan TEXT NOT NULL DEFAULT '',
            tdk_domisili INTEGER NOT NULL DEFAULT 0,
            tanggal_meninggal TEXT NOT NULL DEFAULT '',
            alamat TEXT NOT NULL DEFAULT '',
            telepon TEXT NOT NULL DEFAULT '',
            lingkungan TEXT NOT NULL DEFAULT '',
            pekerjaan TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'Aktif',
            keterangan TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS pendeta (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            gelar_depan TEXT NOT NULL DEFAULT '',
            gelar_belakang TEXT NOT NULL DEFAULT '',
            jabatan TEXT NOT NULL DEFAULT 'Pendeta Jemaat',
            tanggal_tugas TEXT NOT NULL DEFAULT '',
            telepon TEXT NOT NULL DEFAULT '',
            alamat TEXT NOT NULL DEFAULT '',
            aktif INTEGER NOT NULL DEFAULT 1,
            keterangan TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS pelayan (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            jenis TEXT NOT NULL DEFAULT 'Penatua Kolom',
            komisi TEXT NOT NULL DEFAULT '',
            lingkungan TEXT NOT NULL DEFAULT '',
            periode_mulai TEXT NOT NULL DEFAULT '',
            periode_selesai TEXT NOT NULL DEFAULT '',
            telepon TEXT NOT NULL DEFAULT '',
            aktif INTEGER NOT NULL DEFAULT 1,
            keterangan TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS ibadah (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tanggal TEXT NOT NULL,
            jam TEXT NOT NULL DEFAULT '09:00',
            jenis TEXT NOT NULL DEFAULT 'Ibadah Minggu',
            tempat TEXT NOT NULL DEFAULT '',
            lingkungan TEXT NOT NULL DEFAULT '',
            pengkhotbah TEXT NOT NULL DEFAULT '',
            tema TEXT NOT NULL DEFAULT '',
            keterangan TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS warta (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nomor TEXT NOT NULL DEFAULT '',
            tanggal TEXT NOT NULL,
            tema_bulanan TEXT NOT NULL DEFAULT '',
            ayat TEXT NOT NULL DEFAULT '',
            renungan_judul TEXT NOT NULL DEFAULT '',
            renungan_isi TEXT NOT NULL DEFAULT '',
            pelayanan TEXT NOT NULL DEFAULT '',
            pokok_doa TEXT NOT NULL DEFAULT '',
            persembahan TEXT NOT NULL DEFAULT '',
            pengumuman TEXT NOT NULL DEFAULT '',
            tata_ibadat TEXT NOT NULL DEFAULT '',
            pembacaan_alkitab TEXT NOT NULL DEFAULT '',
            tema_mingguan TEXT NOT NULL DEFAULT '',
            pelayanan_minggu TEXT NOT NULL DEFAULT '',
            pelayanan_depan TEXT NOT NULL DEFAULT '',
            tanggal_depan TEXT NOT NULL DEFAULT '',
            hut TEXT NOT NULL DEFAULT '',
            ibadah_subuh TEXT NOT NULL DEFAULT '',
            persembahan_detail TEXT NOT NULL DEFAULT '',
            ibadah_bipra TEXT NOT NULL DEFAULT '',
            ibadah_subuh_detail TEXT NOT NULL DEFAULT '',
            persembahan_matrix TEXT NOT NULL DEFAULT '',
            persembahan_rinci TEXT NOT NULL DEFAULT '',
            pelayanan_ibadah_hut TEXT NOT NULL DEFAULT '',
            created_by INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
            updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS transaksi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tanggal TEXT NOT NULL,
            jenis TEXT NOT NULL DEFAULT 'masuk',
            kategori TEXT NOT NULL DEFAULT 'Persembahan',
            keterangan TEXT NOT NULL DEFAULT '',
            jumlah INTEGER NOT NULL DEFAULT 0,
            created_by INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");

        // migrasi kolom untuk database yang sudah berjalan
        ensure_columns($pdo, 'jemaat', [
            'nik' => "TEXT NOT NULL DEFAULT ''",
            'tanggal_nikah' => "TEXT NOT NULL DEFAULT ''",
            'nama_keluarga' => "TEXT NOT NULL DEFAULT ''",
            'no_kk' => "TEXT NOT NULL DEFAULT ''",
            'kompelka' => "TEXT NOT NULL DEFAULT ''",
            'baptis' => "TEXT NOT NULL DEFAULT ''",
            'sidi' => "TEXT NOT NULL DEFAULT ''",
            'nikah_diteguhkan_oleh' => "TEXT NOT NULL DEFAULT ''",
            'jenis_tempat_tinggal' => "TEXT NOT NULL DEFAULT ''",
            'penghasilan_bulanan' => "TEXT NOT NULL DEFAULT ''",
            'tdk_domisili' => "INTEGER NOT NULL DEFAULT 0",
            'tanggal_meninggal' => "TEXT NOT NULL DEFAULT ''",
            'no_surat_nikah' => "TEXT NOT NULL DEFAULT ''",
            'hubungan_keluarga' => "TEXT NOT NULL DEFAULT ''",
            'status_nikah' => "TEXT NOT NULL DEFAULT ''",
            'gol_darah' => "TEXT NOT NULL DEFAULT ''",
            'pendidikan_terakhir' => "TEXT NOT NULL DEFAULT ''",
            'no_surat_baptis' => "TEXT NOT NULL DEFAULT ''",
            'tgl_baptis' => "TEXT NOT NULL DEFAULT ''",
            'nama_pendeta_baptis' => "TEXT NOT NULL DEFAULT ''",
            'gereja_baptis' => "TEXT NOT NULL DEFAULT ''",
            'no_surat_sidi' => "TEXT NOT NULL DEFAULT ''",
            'tgl_sidi' => "TEXT NOT NULL DEFAULT ''",
            'nama_pendeta_sidi' => "TEXT NOT NULL DEFAULT ''",
            'gereja_sidi' => "TEXT NOT NULL DEFAULT ''",
        ]);
        ensure_columns($pdo, 'pelayan', [
            'kategori' => "TEXT NOT NULL DEFAULT ''",
            'komisi' => "TEXT NOT NULL DEFAULT ''",
        ]);

        $pdo->exec("CREATE TABLE IF NOT EXISTS warta_tambahan (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            judul TEXT NOT NULL DEFAULT '',
            tanggal TEXT NOT NULL,
            ucapan TEXT NOT NULL DEFAULT '',
            pengumuman TEXT NOT NULL DEFAULT '',
            created_by INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
            updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS bpmj (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            jabatan TEXT NOT NULL DEFAULT 'Anggota',
            kolom TEXT NOT NULL DEFAULT '',
            periode TEXT NOT NULL DEFAULT '',
            telepon TEXT NOT NULL DEFAULT '',
            aktif INTEGER NOT NULL DEFAULT 1,
            keterangan TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS komisi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_komisi TEXT NOT NULL,
            jabatan TEXT NOT NULL DEFAULT 'Anggota',
            nama TEXT NOT NULL,
            kolom TEXT NOT NULL DEFAULT '',
            periode TEXT NOT NULL DEFAULT '',
            telepon TEXT NOT NULL DEFAULT '',
            aktif INTEGER NOT NULL DEFAULT 1,
            keterangan TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS sensus_meninggal (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            jemaat_id INTEGER NOT NULL DEFAULT 0,
            nama TEXT NOT NULL DEFAULT '',
            tanggal_lahir TEXT NOT NULL DEFAULT '',
            tanggal_meninggal TEXT NOT NULL DEFAULT '',
            penyebab TEXT NOT NULL DEFAULT '',
            nama_keluarga TEXT NOT NULL DEFAULT '',
            kolom TEXT NOT NULL DEFAULT '',
            jenis_kelamin TEXT NOT NULL DEFAULT '',
            kompelka TEXT NOT NULL DEFAULT '',
            created_by INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
            updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS sensus_mutasi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            jemaat_id INTEGER NOT NULL DEFAULT 0,
            nama TEXT NOT NULL DEFAULT '',
            jenis TEXT NOT NULL DEFAULT 'pindah_keluar',
            tanggal TEXT NOT NULL DEFAULT '',
            tujuan TEXT NOT NULL DEFAULT '',
            keterangan TEXT NOT NULL DEFAULT '',
            created_by INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        )");
        ensure_columns($pdo, 'warta', [
            'tata_ibadat' => "TEXT NOT NULL DEFAULT ''",
            'pembacaan_alkitab' => "TEXT NOT NULL DEFAULT ''",
            'tema_mingguan' => "TEXT NOT NULL DEFAULT ''",
            'pelayanan_minggu' => "TEXT NOT NULL DEFAULT ''",
            'pelayanan_depan' => "TEXT NOT NULL DEFAULT ''",
            'tanggal_depan' => "TEXT NOT NULL DEFAULT ''",
            'hut' => "TEXT NOT NULL DEFAULT ''",
            'ibadah_subuh' => "TEXT NOT NULL DEFAULT ''",
            'persembahan_detail' => "TEXT NOT NULL DEFAULT ''",
            'ibadah_bipra' => "TEXT NOT NULL DEFAULT ''",
            'ibadah_subuh_detail' => "TEXT NOT NULL DEFAULT ''",
            'persembahan_matrix' => "TEXT NOT NULL DEFAULT ''",
            'persembahan_rinci' => "TEXT NOT NULL DEFAULT ''",
            'pelayanan_ibadah_hut' => "TEXT NOT NULL DEFAULT ''",
        ]);

        $defaults = [
            'nama_gereja' => 'GEREJA MASEHI INJILI di MINAHASA',
            'sub_gereja' => 'The Christian Evangelical Church in Minahasa',
            'nama_jemaat' => '“EFRATA” KANONANG',
            'wilayah' => 'WILAYAH KAWANGKOAN DUA',
            'alamat' => '',
            'kota' => '',
            'telepon' => '',
            'email' => '',
            'pendeta_jemaat' => '',
            'bendahara' => '',
            'sekretaris_jemaat' => '',
            'logo_url' => 'assets/logo.svg',
            'tahun_anggaran' => date('Y'),
            'hut_hari_mulai' => '1',
            'hut_jumlah_hari' => '7',
            'hut_edisi_acuan' => '',
            'sensus_periode' => '2027-2031',
            'kop_warta_logo' => '',
            'kop_warta_font' => '',
            'kop_warta_font_size' => '',
            'kop_warta_title_size' => '',
            'kop_warta_judul' => '',
            'kop_warta_nama_gereja' => '',
            'kop_warta_sub_gereja' => '',
            'kop_warta_nama_jemaat' => '',
            'kop_warta_wilayah' => '',
            'kop_warta_kontak' => '',
            'kop_warta_tambahan_logo' => '',
            'kop_warta_tambahan_font' => '',
            'kop_warta_tambahan_font_size' => '',
            'kop_warta_tambahan_title_size' => '',
            'kop_warta_tambahan_judul' => '',
            'kop_warta_tambahan_nama_gereja' => '',
            'kop_warta_tambahan_sub_gereja' => '',
            'kop_warta_tambahan_nama_jemaat' => '',
            'kop_warta_tambahan_wilayah' => '',
            'kop_warta_tambahan_kontak' => '',
        ];
        $ins = $pdo->prepare('INSERT OR IGNORE INTO settings (kunci, nilai) VALUES (?, ?)');
        foreach ($defaults as $k => $v) $ins->execute([$k, $v]);

        // isi nilai identitas jemaat bawaan bila masih kosong / masih default lama
        $upd = $pdo->prepare("UPDATE settings SET nilai = ? WHERE kunci = ? AND (nilai IS NULL OR nilai = '' OR nilai = ?)");
        $upd->execute(['GEREJA MASEHI INJILI di MINAHASA', 'nama_gereja', 'Gereja Masehi Injili di Minahasa']);
        $upd->execute(['The Christian Evangelical Church in Minahasa', 'sub_gereja', '']);
        $upd->execute(['“EFRATA” KANONANG', 'nama_jemaat', '']);
        $upd->execute(['WILAYAH KAWANGKOAN DUA', 'wilayah', '']);
        $upd->execute(['assets/logo.svg', 'logo_url', '']);

        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}

function ensure_columns(PDO $pdo, string $table, array $cols): void {
    $have = [];
    foreach ($pdo->query('PRAGMA table_info(' . $table . ')') as $r) $have[$r['name']] = true;
    foreach ($cols as $name => $def) {
        if (!isset($have[$name])) $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $name . ' ' . $def);
    }
}
