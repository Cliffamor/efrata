<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/xlsx.php';
require_login();
$pdo = db();

function import_normkey(string $s): string {
    return preg_replace('/[^a-z0-9]/', '', strtolower($s));
}

function import_header_map(): array {
    $m = [
        'id' => 'id', 'nik' => 'nik', 'nomorinduk' => 'nik', 'nomorindukkependudukan' => 'nik', 'noidentitas' => 'nik',
        'namalengkap' => 'nama', 'nama' => 'nama', 'namajemaat' => 'nama',
        'lp' => 'jenis_kelamin', 'jk' => 'jenis_kelamin', 'jeniskelamin' => 'jenis_kelamin',
        'tempatlahir' => 'tempat_lahir', 'tanggallahir' => 'tanggal_lahir', 'tgllahir' => 'tanggal_lahir',
        'tanggalmenikah' => 'tanggal_nikah', 'tanggalnikah' => 'tanggal_nikah', 'tglmenikah' => 'tanggal_nikah', 'tanggalpernikahan' => 'tanggal_nikah',
        'nikahditeguhkanoleh' => 'nikah_diteguhkan_oleh', 'diteguhkanoleh' => 'nikah_diteguhkan_oleh',
        'namakeluarga' => 'nama_keluarga', 'keluarga' => 'nama_keluarga', 'kepalakeluarga' => 'nama_keluarga',
        'nokk' => 'no_kk', 'nomorkk' => 'no_kk', 'kk' => 'no_kk',
        'kompelka' => 'kompelka', 'kolom' => 'lingkungan', 'lingkungan' => 'lingkungan',
        'alamat' => 'alamat', 'telepon' => 'telepon', 'nohp' => 'telepon', 'hp' => 'telepon', 'pekerjaan' => 'pekerjaan',
        'status' => 'status', 'tanggalmeninggal' => 'tanggal_meninggal', 'tglmeninggal' => 'tanggal_meninggal',
        'baptis' => 'baptis', 'sidi' => 'sidi',
        'tdkdomisili' => 'tdk_domisili', 'tidakdomisili' => 'tdk_domisili', 'domisili' => 'tdk_domisili',
        'jenistempattinggal' => 'jenis_tempat_tinggal', 'tempattinggal' => 'jenis_tempat_tinggal',
        'penghasilanbulanan' => 'penghasilan_bulanan', 'penghasilan' => 'penghasilan_bulanan',
        'keterangan' => 'keterangan', 'catatan' => 'keterangan',
        'nohpwa' => 'telepon', 'nowa' => 'telepon',
        'hubungankeluarga' => 'hubungan_keluarga', 'statusnikah' => 'status_nikah',
        'goldarah' => 'gol_darah', 'golongandarah' => 'gol_darah',
        'pendidikanterakhir' => 'pendidikan_terakhir', 'pendidikan' => 'pendidikan_terakhir',
        'nosuratnikah' => 'no_surat_nikah', 'nosuratbaptis' => 'no_surat_baptis',
        'tglbaptis' => 'tgl_baptis', 'tanggalbaptis' => 'tgl_baptis',
        'namapendetabaptis' => 'nama_pendeta_baptis', 'gerejabaptis' => 'gereja_baptis',
        'nosuratsidi' => 'no_surat_sidi', 'tglsidi' => 'tgl_sidi', 'tanggalsidi' => 'tgl_sidi',
        'namapendetasidi' => 'nama_pendeta_sidi', 'gerejasidi' => 'gereja_sidi',
    ];
    // Label kolom dari jemaat_excel_columns() otomatis bisa dibaca saat import.
    foreach (jemaat_excel_columns() as $label => $col) {
        $k = import_normkey($label);
        if ($k !== '' && !isset($m[$k])) $m[$k] = $col;
    }
    return $m;
}

function import_norm_lp(string $v): string {
    $v = strtolower(trim($v));
    if ($v === '') return 'L';
    if (in_array($v, ['p', 'perempuan', 'wanita', 'f', 'female', '2'], true)) return 'P';
    if (in_array($v, ['l', 'laki-laki', 'laki laki', 'pria', 'm', 'male', '1'], true)) return 'L';
    return strtoupper(substr($v, 0, 1)) === 'P' ? 'P' : 'L';
}
function import_norm_status(string $v): string {
    $v = strtolower(trim($v));
    if ($v === 'pindah') return 'Pindah';
    if (in_array($v, ['meninggal', 'mati', 'wafat'], true)) return 'Meninggal';
    return 'Aktif';
}
function import_norm_sudah_belum(string $v): string {
    $v = strtolower(trim($v));
    if (in_array($v, ['sudah', 'ya', 'yes', 'y', '1', 'true', 'sudah dibaptis', 'sudah sidi'], true)) return 'Sudah';
    if (in_array($v, ['belum', 'tidak', 'no', 'n', '0', 'false'], true)) return 'Belum';
    return '';
}
function import_norm_ya_tidak(string $v): int {
    $v = strtolower(trim($v));
    return in_array($v, ['ya', 'y', '1', 'true', 'iya'], true) ? 1 : 0;
}

$result = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $perbarui = isset($_POST['perbarui']);
    $f = $_FILES['file'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Pilih file template Excel yang sudah diisi terlebih dahulu.';
    } elseif (($f['size'] ?? 0) > 10 * 1024 * 1024) {
        $error = 'Ukuran file maksimal 10 MB.';
    } else {
        $ext = strtolower(pathinfo($f['name'] ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            $error = 'Format file harus .xlsx (disarankan), .xls, atau .csv.';
        } else {
            $rows = tabular_read($f['tmp_name'], $ext);
            if (!$rows) {
                $error = 'File tidak bisa dibaca atau kosong. Pastikan mengunggah file Excel (.xlsx) dari template.';
            } else {
                $alias = import_header_map();
                $headerRowIdx = null; $colMap = [];
                foreach ($rows as $idx => $row) {
                    if ($idx > 15) break;
                    $tmp = [];
                    foreach ($row as $ci => $cell) {
                        $key = import_normkey((string)$cell);
                        if ($key !== '' && isset($alias[$key]) && !in_array($alias[$key], $tmp, true)) $tmp[$ci] = $alias[$key];
                    }
                    if (in_array('nama', $tmp, true)) { $headerRowIdx = $idx; $colMap = $tmp; break; }
                }
                if ($headerRowIdx === null) {
                    $error = 'Baris judul kolom tidak ditemukan. Gunakan template yang disediakan (kolom "Nama Lengkap" harus ada).';
                } else {
                    $inserted = 0; $updated = 0; $skipped = []; $no = 0;
                    $cols = ['nik','nama','jenis_kelamin','tempat_lahir','tanggal_lahir','tanggal_nikah','nikah_diteguhkan_oleh','nama_keluarga','no_kk','kompelka','baptis','sidi','jenis_tempat_tinggal','penghasilan_bulanan','tdk_domisili','tanggal_meninggal','alamat','telepon','lingkungan','pekerjaan','status','keterangan','no_surat_nikah','hubungan_keluarga','status_nikah','gol_darah','pendidikan_terakhir','no_surat_baptis','tgl_baptis','nama_pendeta_baptis','gereja_baptis','no_surat_sidi','tgl_sidi','nama_pendeta_sidi','gereja_sidi'];
                    $findId = $pdo->prepare('SELECT id FROM jemaat WHERE id = ?');
                    $findNama = $pdo->prepare('SELECT id FROM jemaat WHERE lower(nama) = lower(?) ORDER BY id ASC LIMIT 1');
                    $ins = $pdo->prepare('INSERT INTO jemaat (' . implode(', ', $cols) . ') VALUES (' . rtrim(str_repeat('?, ', count($cols)), ', ') . ')');
                    $upd = $pdo->prepare('UPDATE jemaat SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id = ?');

                    $pdo->exec('BEGIN IMMEDIATE');
                    try {
                        foreach (array_slice($rows, $headerRowIdx + 1) as $oi => $row) {
                            $no++;
                            $rec = array_fill_keys($cols, '');
                            $rec['jenis_kelamin'] = 'L'; $rec['status'] = 'Aktif'; $rec['tdk_domisili'] = 0;
                            foreach ($colMap as $ci => $col) $rec[$col] = trim((string)($row[$ci] ?? ''));
                            if (implode('', $rec) === '') continue;
                            if ($rec['nama'] === '') { $skipped[] = ['baris' => $oi + 1, 'nama' => '(tanpa nama)', 'alasan' => 'Nama Lengkap kosong']; continue; }

                            $idRow = (int)preg_replace('/[^0-9]/', '', $rec['id']);
                            $rec['nama'] = preg_replace('/^contoh\s*:\s*/i', '', $rec['nama']);
                            $rec['jenis_kelamin'] = import_norm_lp($rec['jenis_kelamin']);
                            $rec['status'] = import_norm_status($rec['status']);
                            $rec['baptis'] = import_norm_sudah_belum($rec['baptis']);
                            $rec['sidi'] = import_norm_sudah_belum($rec['sidi']);
                            $rec['tdk_domisili'] = import_norm_ya_tidak($rec['tdk_domisili']);
                            foreach (['tanggal_lahir', 'tanggal_nikah', 'tanggal_meninggal', 'tgl_baptis', 'tgl_sidi'] as $dk) $rec[$dk] = parse_tanggal_input($rec[$dk]);

                            $targetId = 0;
                            if ($idRow > 0) {
                                $findId->execute([$idRow]);
                                $fid = $findId->fetchColumn();
                                if ($fid) $targetId = (int)$fid;
                            }
                            if (!$targetId) {
                                $findNama->execute([$rec['nama']]);
                                $fid = $findNama->fetchColumn();
                                if ($fid) {
                                    if ($perbarui) $targetId = (int)$fid;
                                    else { $skipped[] = ['baris' => $oi + 1, 'nama' => $rec['nama'], 'alasan' => 'Nama sudah ada di Data Jemaat (dilewati)']; continue; }
                                }
                            }
                            $vals = [];
                            foreach ($cols as $c) $vals[] = $rec[$c];
                            if ($targetId) { $vals[] = $targetId; $upd->execute($vals); $updated++; }
                            else { $ins->execute($vals); $inserted++; }
                        }
                        $pdo->exec('COMMIT');
                    } catch (Throwable $e) {
                        $pdo->exec('ROLLBACK');
                        $error = 'Gagal mengimpor: ' . $e->getMessage();
                    }
                    $result = ['inserted' => $inserted, 'updated' => $updated, 'skipped' => $skipped, 'total' => $no, 'file' => $f['name']];
                }
            }
        }
    }
}

layout_head('Import Data Jemaat', 'jemaat.php');
?>
<div class="card" style="max-width:960px">
  <div class="card-head">
    <div><h2>Import Data Jemaat dari Excel</h2><p class="sub">Unduh template, isi datanya, lalu unggah kembali di halaman ini.</p></div>
    <div class="btn-row">
      <a class="btn btn-ghost btn-sm" href="jemaat.php">← Kembali</a>
    </div>
  </div>

  <div class="hint-box" style="margin-bottom:18px">
    <strong>Langkah mudah:</strong>
    <ol style="margin:8px 0 0 18px; padding:0">
      <li>Klik <strong>⤓ Unduh Template Excel</strong> — file berisi kolom lengkap (Nama, L/P, Tanggal Lahir, Nikah, Sidi, Baptis, Keluarga, No. KK, Kompelka, Kolom, Tempat Tinggal, dll) plus sheet contoh &amp; petunjuk.</li>
      <li>Isi data jemaat mulai baris ke-2 di sheet <em>Data Jemaat</em>, lalu simpan file.</li>
      <li>Pilih file di bawah → klik <strong>Import Data</strong>.</li>
    </ol>
  </div>

  <div class="btn-row" style="margin-bottom:20px">
    <a class="btn" href="jemaat_template.php">⤓ Unduh Template Excel</a>
    <a class="btn btn-ghost" href="jemaat_excel.php">⤓ Export Data Jemaat Saat Ini</a>
  </div>

  <?php if ($error): ?><div class="flash flash-err" style="margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field full">
        <label>File Excel Data Jemaat (.xlsx / .xls / .csv)</label>
        <input type="file" name="file" accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv" required>
      </div>
      <div class="field full">
        <label style="display:flex;align-items:center;gap:8px;color:var(--ink)"><input type="checkbox" name="perbarui" value="1" style="width:auto"> Perbarui data yang sudah ada (dicocokkan berdasarkan Nama Lengkap / ID)</label>
        <span class="small muted">Bila tidak dicentang, baris yang namanya sudah ada di Data Jemaat akan dilewati.</span>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">⤒ Import Data</button>
    </div>
  </form>
</div>

<?php if ($result): ?>
<div class="card" style="max-width:960px">
  <div class="card-head">
    <div><h2>Hasil Import: <?= h($result['file']) ?></h2>
      <p class="sub"><?= $result['total'] ?> baris diproses</p></div>
  </div>
  <div class="grid grid-3" style="margin-bottom:18px">
    <div class="card stat stat-green" style="padding:16px 18px"><div class="stat-label">Data Baru</div><div class="stat-value" style="font-size:24px"><?= (int)$result['inserted'] ?></div></div>
    <div class="card stat stat-indigo" style="padding:16px 18px"><div class="stat-label">Diperbarui</div><div class="stat-value" style="font-size:24px"><?= (int)$result['updated'] ?></div></div>
    <div class="card stat" style="padding:16px 18px"><div class="stat-label">Dilewati</div><div class="stat-value" style="font-size:24px"><?= count($result['skipped']) ?></div></div>
  </div>
  <?php if ($result['skipped']): ?>
    <h3>Baris yang dilewati</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Baris</th><th>Nama</th><th>Alasan</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($result['skipped'], 0, 200) as $s): ?>
          <tr><td><?= (int)$s['baris'] ?></td><td><?= h($s['nama']) ?></td><td><?= h($s['alasan']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <div class="form-actions">
    <a class="btn" href="jemaat.php">Lihat Data Jemaat</a>
    <a class="btn btn-ghost" href="jemaat_import.php">Import Lagi</a>
  </div>
</div>
<?php endif; ?>
<?php layout_foot(); ?>
