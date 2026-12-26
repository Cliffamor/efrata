<?php
/** Logika bersama modul Sensus. */
require_once __DIR__ . '/rekap.php';

/** Anggota sebuah keluarga (kepala keluarga lebih dulu). */
function sensus_keluarga_anggota(string $namaKeluarga): array {
    $st = db()->prepare("SELECT * FROM jemaat WHERE nama_keluarga = ? ORDER BY CASE WHEN hubungan_keluarga = 'Kepala Keluarga' THEN 0 ELSE 1 END, CASE WHEN hubungan_keluarga IN ('Istri','Suami') THEN 1 WHEN hubungan_keluarga = 'Anak' THEN 2 ELSE 3 END, nama COLLATE NOCASE ASC");
    $st->execute([$namaKeluarga]);
    return $st->fetchAll();
}

/** Ambil nilai pertama yang tidak kosong dari daftar anggota untuk field milik keluarga. */
function sensus_info_keluarga(array $anggota): array {
    $out = [
        'nama_keluarga' => '', 'no_kk' => '', 'kolom' => '', 'tanggal_nikah' => '', 'nikah_diteguhkan_oleh' => '',
        'no_surat_nikah' => '', 'jenis_tempat_tinggal' => '', 'penghasilan_bulanan' => '', 'jml' => count($anggota),
        'kompelka' => '',
    ];
    $map = ['no_kk' => 'no_kk', 'kolom' => 'lingkungan', 'tanggal_nikah' => 'tanggal_nikah', 'nikah_diteguhkan_oleh' => 'nikah_diteguhkan_oleh',
        'no_surat_nikah' => 'no_surat_nikah', 'jenis_tempat_tinggal' => 'jenis_tempat_tinggal', 'penghasilan_bulanan' => 'penghasilan_bulanan', 'kompelka' => 'kompelka'];
    foreach ($anggota as $r) {
        if ($out['nama_keluarga'] === '' && trim((string)($r['nama_keluarga'] ?? '')) !== '') $out['nama_keluarga'] = $r['nama_keluarga'];
        foreach ($map as $k => $col) {
            if ($out[$k] === '' && trim((string)($r[$col] ?? '')) !== '') $out[$k] = $r[$col];
        }
    }
    return $out;
}

/** Label jenis mutasi untuk judul halaman. */
function sensus_mutasi_label(string $jenis): string {
    $m = opsi_mutasi();
    return $m[$jenis] ?? $m['pindah_keluar'];
}
