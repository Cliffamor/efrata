<?php
/**
 * Penulis & pembaca file Excel (.xlsx) minimal tanpa ekstensi PHP zip.
 * - xlsx_build(array $sheets): string — susun .xlsx dari daftar sheet [['name'=>..,'rows'=>[[..],..]]]
 * - xlsx_read(string $path): array — baca baris dari sheet pertama.
 * - tabular_read(string $path, string $ext): array — baca .xlsx / .csv / .xls (HTML) menjadi array baris.
 */

function xlsx_col_letter(int $idx): string {
    $s = '';
    $idx++;
    while ($idx > 0) {
        $m = ($idx - 1) % 26;
        $s = chr(65 + $m) . $s;
        $idx = intdiv($idx - 1, 26);
    }
    return $s;
}

function xlsx_xml(string $s): string {
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/** ZIP sederhana dengan metode "stored" (tanpa kompresi) + CRC32. */
function zip_store(array $files): string {
    $data = ''; $cd = ''; $offset = 0; $count = 0;
    foreach ($files as $name => $content) {
        $crc = crc32($content);
        if ($crc < 0) $crc += 4294967296;
        $len = strlen($content);
        $local = "PK\x03\x04" . pack('v', 20) . pack('v', 0x0800) . pack('v', 0) . pack('v', 0) . pack('v', 0)
            . pack('V', $crc) . pack('V', $len) . pack('V', $len) . pack('v', strlen($name)) . pack('v', 0) . $name . $content;
        $data .= $local;
        $cd .= "PK\x01\x02" . pack('v', 20) . pack('v', 20) . pack('v', 0x0800) . pack('v', 0) . pack('v', 0) . pack('v', 0)
            . pack('V', $crc) . pack('V', $len) . pack('V', $len) . pack('v', strlen($name)) . pack('v', 0) . pack('v', 0)
            . pack('v', 0) . pack('v', 0) . pack('V', 0) . pack('V', $offset) . $name;
        $offset += strlen($local);
        $count++;
    }
    $eocd = "PK\x05\x06" . pack('v', 0) . pack('v', 0) . pack('v', $count) . pack('v', $count)
        . pack('V', strlen($cd)) . pack('V', strlen($data)) . pack('v', 0);
    return $data . $cd . $eocd;
}

function xlsx_build(array $sheets): string {
    if (!$sheets) $sheets = [['name' => 'Sheet1', 'rows' => []]];
    $sheets = array_values($sheets);

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
    $wbSheets = ''; $wbRels = '';
    foreach ($sheets as $i => $sh) {
        $n = $i + 1;
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $wbSheets .= '<sheet name="' . xlsx_xml($sh['name']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
        $wbRels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
    }
    $contentTypes .= '</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . $wbSheets . '</sheets></workbook>';

    $stylesId = 'rId' . (count($sheets) + 1);
    $wbRels .= '<Relationship Id="' . $stylesId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
    $wbRelsFull = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $wbRels . '</Relationships>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FF1F1B3A"/><name val="Calibri"/></font></fonts>'
        . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
        . '</styleSheet>';

    $files = [
        '[Content_Types].xml' => $contentTypes,
        '_rels/.rels' => $rels,
        'xl/workbook.xml' => $workbook,
        'xl/_rels/workbook.xml.rels' => $wbRelsFull,
        'xl/styles.xml' => $styles,
    ];

    foreach ($sheets as $i => $sh) {
        $n = $i + 1;
        $rowsXml = '';
        $maxCols = 1;
        foreach ($sh['rows'] as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $cells = '';
            $col = 0;
            foreach ($row as $val) {
                $ref = xlsx_col_letter($col) . $rowNum;
                $col++;
                if ($val === null || $val === '') continue;
                if (is_int($val) || is_float($val)) {
                    $cells .= '<c r="' . $ref . '"' . ($rowNum === 1 ? ' s="1"' : '') . '><v>' . $val . '</v></c>';
                } else {
                    $cells .= '<c r="' . $ref . '"' . ($rowNum === 1 ? ' s="1"' : '') . ' t="inlineStr"><is><t xml:space="preserve">' . xlsx_xml((string)$val) . '</t></is></c>';
                }
            }
            if ($col > $maxCols) $maxCols = $col;
            if ($cells !== '') $rowsXml .= '<row r="' . $rowNum . '">' . $cells . '</row>';
        }
        $dim = 'A1:' . xlsx_col_letter($maxCols - 1) . max(1, count($sh['rows']));
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="' . $dim . '"/>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . ($maxCols > 1 && count($sh['rows']) > 0 ? '<autoFilter ref="' . $dim . '"/>' : '')
            . '</worksheet>';
        $files['xl/worksheets/sheet' . $n . '.xml'] = $sheet;
    }
    return zip_store($files);
}

/** Baca isi file di dalam arsip ZIP (mendukung stored & deflate). */
function zip_entries(string $bin): array {
    $entries = [];
    $eocdPos = strrpos($bin, "PK\x05\x06");
    if ($eocdPos === false) return [];
    $eocd = unpack('vdisk/vcdDisk/vdiskCount/vtotal/VcdSize/VcdOffset/vcommentLen', substr($bin, $eocdPos + 4, 18));
    $cdOffset = $eocd['cdOffset'];
    $total = $eocd['total'];
    $pos = $cdOffset;
    $len = strlen($bin);
    for ($i = 0; $i < $total && $pos + 46 <= $len; $i++) {
        if (substr($bin, $pos, 4) !== "PK\x01\x02") break;
        $h = unpack('vverMade/vverNeed/vflags/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/Voffset', substr($bin, $pos + 4, 42));
        $name = substr($bin, $pos + 46, $h['nameLen']);
        $entries[$name] = $h;
        $pos += 46 + $h['nameLen'] + $h['extraLen'] + $h['commentLen'];
    }
    return $entries;
}

function zip_extract(string $bin, array $entry): ?string {
    $off = $entry['offset'];
    if (substr($bin, $off, 4) !== "PK\x03\x04") return null;
    $h = unpack('vver/vflags/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($bin, $off + 4, 26));
    $dataStart = $off + 30 + $h['nameLen'] + $h['extraLen'];
    $data = substr($bin, $dataStart, $h['compSize']);
    if ($entry['method'] === 8 || $h['method'] === 8) {
        $out = @gzinflate($data);
        return $out === false ? null : $out;
    }
    return $data;
}

function xlsx_read(string $path): array {
    $bin = @file_get_contents($path);
    if ($bin === false || strlen($bin) < 30) return [];
    $entries = zip_entries($bin);
    if (!$entries) return [];

    $sheetNames = [];
    foreach ($entries as $name => $e) if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) $sheetNames[] = $name;
    sort($sheetNames, SORT_NATURAL);
    $sheetName = $sheetNames[0] ?? null;
    if (!$sheetName) return [];
    $sheetXml = zip_extract($bin, $entries[$sheetName]);
    if ($sheetXml === null) return [];

    $shared = [];
    if (isset($entries['xl/sharedStrings.xml'])) {
        $ssXml = zip_extract($bin, $entries['xl/sharedStrings.xml']);
        if ($ssXml !== null && preg_match_all('#<si[^>]*>(.*?)</si>#s', $ssXml, $m)) {
            foreach ($m[1] as $si) {
                $shared[] = html_entity_decode(strip_tags($si), ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }
    }

    $rows = [];
    if (!preg_match_all('#<row[^>]*>(.*?)</row>#s', $sheetXml, $rm)) return [];
    foreach ($rm[1] as $rowXml) {
        $row = [];
        if (preg_match_all('#<c([^>]*?)(?:/>|>(.*?)</c>)#s', $rowXml, $cm)) {
            foreach ($cm[1] as $i => $attrs) {
                $ref = '';
                if (preg_match('#r="([A-Z]+)\d+"#', $attrs, $a)) $ref = $a[1];
                $colIdx = 0;
                foreach (str_split($ref) as $ch) $colIdx = $colIdx * 26 + (ord($ch) - 64);
                $colIdx = max(0, $colIdx - 1);
                $inner = $cm[2][$i] ?? '';
                $type = '';
                if (preg_match('#t="([^"]+)"#', $attrs, $t)) $type = $t[1];
                $val = '';
                if ($type === 'inlineStr') {
                    if (preg_match_all('#<t[^>]*>(.*?)</t>#s', $inner, $tm)) $val = implode('', $tm[1]);
                    $val = html_entity_decode($val, ENT_QUOTES | ENT_XML1, 'UTF-8');
                } elseif ($type === 's') {
                    $idx = (int)trim(strip_tags($inner));
                    $val = $shared[$idx] ?? '';
                } else {
                    $val = html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
                while (count($row) <= $colIdx) $row[] = '';
                $row[$colIdx] = trim($val);
            }
        }
        if (count(array_filter($row, fn($v) => $v !== '')) > 0 || $row) $rows[] = $row;
    }
    return $rows;
}

/** Baca file CSV (pemisah , ; atau tab). */
function csv_read(string $path): array {
    $raw = file_get_contents($path);
    if ($raw === false) return [];
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    $lines = preg_split('/\r\n|\n|\r/', trim($raw));
    if (!$lines) return [];
    $first = $lines[0];
    $delim = ',';
    $counts = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
    arsort($counts);
    $delim = array_key_first($counts);
    $rows = [];
    foreach ($lines as $line) {
        if (trim($line) === '') continue;
        $rows[] = array_map('trim', str_getcsv($line, $delim, '"', '\\'));
    }
    return $rows;
}

/** Baca file .xls berformat HTML (tabel) hasil "Save As" Excel. */
function xls_html_read(string $path): array {
    $raw = file_get_contents($path);
    if ($raw === false) return [];
    $rows = [];
    if (preg_match_all('#<tr[^>]*>(.*?)</tr>#si', $raw, $rm)) {
        foreach ($rm[1] as $rowHtml) {
            $row = [];
            if (preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#si', $rowHtml, $cm)) {
                foreach ($cm[1] as $cell) {
                    $cell = preg_replace('#<br\s*/?>#i', ' ', $cell);
                    $txt = html_entity_decode(strip_tags($cell), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $row[] = trim(preg_replace('/\s+/', ' ', $txt));
                }
            }
            if ($row) $rows[] = $row;
        }
    }
    return $rows;
}

/** Baca file tabular (.xlsx / .csv / .xls HTML) menjadi array baris. */
function tabular_read(string $path, string $ext): array {
    $ext = strtolower($ext);
    if ($ext === 'xlsx') return xlsx_read($path);
    if ($ext === 'csv') return csv_read($path);
    if ($ext === 'xls') {
        $head = (string)@file_get_contents($path, false, null, 0, 512);
        if (substr($head, 0, 2) === "PK") return xlsx_read($path);
        if (stripos($head, '<') !== false || stripos($head, 'html') !== false) return xls_html_read($path);
        return [];
    }
    return [];
}
