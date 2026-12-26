<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/xlsx.php';
require_login();

$cols = jemaat_excel_columns();
$header = array_keys($cols);

$contoh1 = [
    '' => '',
    'NIK' => '7105016912690001',
    'Nama Lengkap' => 'Contoh: Hani D Sandra Kimbal',
    'L/P' => 'P',
    'Tempat Lahir' => 'Kanonang',
    'Tanggal Lahir' => '16/12/1969',
    'Tanggal Menikah' => '07/12/2000',
    'Nikah Diteguhkan Oleh' => 'Pdt. Meyli Lenkong',
    'Nama Keluarga' => 'Kel. Hani Kimbal Pantow',
    'No. KK' => '7105231203140004',
    'Kompelka' => 'Kompelka WKI',
    'Kolom' => '11',
    'Alamat' => 'Kanonang I',
    'Telepon' => '081234567890',
    'Pekerjaan' => 'Guru',
    'Status' => 'Aktif',
    'Tanggal Meninggal' => '',
    'Baptis' => 'Sudah',
    'Sidi' => 'Sudah',
    'Tdk. Domisili' => 'Tidak',
    'Jenis Tempat Tinggal' => 'Milik sendiri',
    'Penghasilan Bulanan' => 'Kurang dari Rp.5.000.000 / bulan',
    'Keterangan' => '',
];
$contoh2 = [
    '' => '',
    'NIK' => '7105011612130002',
    'Nama Lengkap' => 'Contoh: Duncan Edward Posumah',
    'L/P' => 'L',
    'Tempat Lahir' => 'Manado',
    'Tanggal Lahir' => '16/12/2013',
    'Tanggal Menikah' => '',
    'Nikah Diteguhkan Oleh' => '',
    'Nama Keluarga' => 'Kel. Frani Posumah Bujung',
    'No. KK' => '71021201110002',
    'Kompelka' => 'Kompelka Anak',
    'Kolom' => '15',
    'Alamat' => 'Kanonang II',
    'Telepon' => '',
    'Pekerjaan' => 'Pelajar',
    'Status' => 'Aktif',
    'Tanggal Meninggal' => '',
    'Baptis' => 'Sudah',
    'Sidi' => 'Belum',
    'Tdk. Domisili' => 'Tidak',
    'Jenis Tempat Tinggal' => 'Milik sendiri',
    'Penghasilan Bulanan' => '',
    'Keterangan' => '',
];

$rows = [$header];
$contohRows = [$header];
foreach ([$contoh1, $contoh2] as $c) {
    $line = [];
    foreach ($header as $h) $line[] = $c[$h] ?? '';
    $contohRows[] = $line;
}

$petunjuk = [
    ['PETUNJUK PENGISIAN TEMPLATE DATA JEMAAT'],
    ['1. Isi data mulai baris ke-2 di sheet "Data Jemaat" (di bawah baris judul kolom). Lihat contoh format di sheet "Contoh Isian".'],
    ['2. Kolom ID: kosongkan untuk menambah jemaat baru. Isi ID hanya bila ingin memperbarui data yang sudah ada (ID bisa dilihat di hasil Export Excel).'],
    ['2a. NIK = 16 digit Nomor Induk Kependudukan (KTP). No. KK = 16 digit nomor Kartu Keluarga.'],
    ['3. Nama Lengkap wajib diisi. L/P diisi L atau P.'],
    ['4. Format tanggal bebas: 16/12/1969, 16-12-1969, atau 1969-12-16.'],
    ['5. Status: Aktif / Pindah / Meninggal. Bila Meninggal, isi Tanggal Meninggal.'],
    ['6. Baptis dan Sidi: Sudah / Belum. Tdk. Domisili: Ya / Tidak.'],
    ['7. Kolom diisi nomor/ nama kolom (mis. 11). Kompelka mis. Kompelka WKI, Kompelka Kaum Bapa, Kompelka Pemuda, Kompelka Remaja, Kompelka Anak.'],
    ['8. Jenis Tempat Tinggal: Milik sendiri / Bebas sewa milik orang lain / Rumah milik orang tua/sanak/saudara / Rumah dinas / Kost/kontrak / Lainnya.'],
    ['9. Penghasilan Bulanan: Kurang dari Rp.5.000.000 / bulan, Rp. 5.000.000 sampai 10.000.000 / bulan, Lebih dari Rp.10.000.000 / bulan.'],
    ['10. Simpan file dalam format Excel (.xlsx). Lalu buka menu Data Jemaat → Import Excel, unggah file ini.'],
    ['11. Baris dengan Nama Lengkap kosong akan dilewati. Baris yang namanya sudah ada akan dilewati kecuali opsi "Perbarui data yang sudah ada" dicentang.'],
];

$bin = xlsx_build([
    ['name' => 'Data Jemaat', 'rows' => $rows],
    ['name' => 'Contoh Isian', 'rows' => $contohRows],
    ['name' => 'Petunjuk', 'rows' => $petunjuk],
]);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Template_Data_Jemaat.xlsx"');
header('Content-Length: ' . strlen($bin));
header('Cache-Control: no-store');
echo $bin;
