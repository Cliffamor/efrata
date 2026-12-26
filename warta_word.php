<?php
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/warta_render.php';
require_login();
$pdo = db();
$id = (int)get('id');
$st = $pdo->prepare('SELECT * FROM warta WHERE id = ?');
$st->execute([$id]);
$w = $st->fetch();
if (!$w) { http_response_code(404); exit('Warta tidak ditemukan.'); }

$k = kop_surat('warta');
$font = $k['font_css'];
$fs = (int)$k['font_size'];
$ts = (int)$k['title_size'];
$lh = (float)$k['line_height'];
$ls = (float)$k['letter_spacing'];

$blocks = warta_blocks($w);
$body = '';
foreach ($blocks as $b) { $body .= '<div class="wblk">' . $b['html'] . '</div>' . "\n"; }

$namaFile = 'Warta_Jemaat_' . date('Y-m-d', strtotime($w['tanggal'])) . '.doc';
header('Content-Type: application/msword; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');
header('Cache-Control: no-store');
?><html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="utf-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title><?= h($k['judul']) ?> <?= h(tanggal_indo($w['tanggal'])) ?></title>
<!--[if gte mso 9]><xml>
<w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom><w:DoNotOptimizeForBrowser/></w:WordDocument>
</xml><![endif]-->
<style>
@page WordSection1 { size: 21.0cm 29.7cm; margin: 1.2cm 1.2cm 1.2cm 1.2cm; mso-page-orientation: portrait; }
div.WordSection1 { page: WordSection1; }
body { font-family: <?= $font ?>; font-size: <?= $fs ?>pt; line-height: <?= $lh ?>; letter-spacing: <?= $ls ?>pt; color: #000; }
p { margin: 0 0 6pt 0; }
.wblk { margin: 0 0 8pt 0; }
table { border-collapse: collapse; width: 100%; }
.kop { width: 100%; border-bottom: 1.5pt double #000; padding-bottom: 6pt; margin-bottom: 8pt; }
.kop td { vertical-align: middle; border: none; padding: 0; }
.kop-logo { width: 70pt; height: 70pt; }
.kop-text { text-align: center; }
.kop-gereja { font-size: <?= round($fs * 1.12, 1) ?>pt; font-weight: bold; letter-spacing: 0.5pt; }
.kop-sub { font-size: <?= round($fs * 0.85, 1) ?>pt; font-style: italic; }
.kop-jemaat { font-size: <?= round($fs * 1.45, 1) ?>pt; font-weight: bold; letter-spacing: 1pt; }
.kop-wilayah { font-size: <?= round($fs * 1.0, 1) ?>pt; font-weight: bold; letter-spacing: 0.8pt; }
.kop-kontak { font-size: <?= round($fs * 0.85, 1) ?>pt; }
.w-head-title { text-align: center; font-size: <?= $ts ?>pt; font-weight: bold; letter-spacing: 3pt; text-transform: uppercase; margin: 2pt 0; }
.w-edisi { text-align: center; font-size: <?= round($fs * 1.0, 1) ?>pt; margin-bottom: 6pt; }
.w-sec { text-align: center; font-size: <?= round($fs * 1.0, 1) ?>pt; font-weight: bold; letter-spacing: 0.8pt; text-transform: uppercase; border-top: 1pt solid #000; border-bottom: 1pt solid #000; padding: 2pt 0; margin: 10pt 0 4pt 0; }
.w-sub { text-align: center; font-size: <?= round($fs * 0.9, 1) ?>pt; margin: 0 0 4pt 0; }
.w-subsec { font-size: <?= round($fs * 0.9, 1) ?>pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; margin: 8pt 0 3pt 0; }
.w-meta { width: 100%; margin-bottom: 4pt; }
.w-meta td { border: none; padding: 1.5pt 0; vertical-align: top; font-size: <?= round($fs * 0.95, 1) ?>pt; }
.w-meta td.k { width: 34%; font-weight: bold; }
.w-meta td.s { width: 8pt; }
.w-meta td.v { font-weight: bold; }
.w-pel { width: 100%; margin-bottom: 4pt; }
.w-pel td { border: none; padding: 1.5pt 0; vertical-align: top; font-size: <?= round($fs * 0.95, 1) ?>pt; }
.w-pel td.k { width: 34%; }
.w-pel td.s { width: 8pt; }
.w-pel td.v { font-weight: bold; }
.w-list { margin: 2pt 0 6pt 18pt; padding: 0; font-size: <?= round($fs * 0.95, 1) ?>pt; }
table.data { width: 100%; margin: 4pt 0 8pt 0; }
table.data th, table.data td { border: 0.5pt solid #333; padding: 2pt 4pt; vertical-align: top; font-size: <?= round($fs * 0.85, 1) ?>pt; }
table.data th { background: #eeeeee; text-align: left; font-weight: bold; }
table.data th.num, table.data td.num { text-align: right; }
table.w-rinci { width: 100%; margin: 0 0 4pt 0; }
table.w-rinci td { border: none; padding: 1pt 4pt; vertical-align: top; font-size: <?= round($fs * 0.9, 1) ?>pt; }
table.w-rinci td.no { width: 18pt; }
table.w-rinci td.amt { width: 90pt; text-align: right; }
table.w-rinci tr.sub td { font-weight: bold; border-top: 0.5pt solid #333; }
table.w-pers { width: 100%; margin: 4pt 0; }
table.w-pers td { border: 0.5pt solid #333; padding: 3pt 6pt; font-size: <?= round($fs * 0.95, 1) ?>pt; }
table.w-pers td.num { text-align: right; width: 32%; }
table.w-pers tr.total td { font-weight: bold; background: #f1f1f1; }
.w-note { font-size: <?= round($fs * 0.9, 1) ?>pt; white-space: pre-line; text-align: justify; margin: 4pt 0 8pt 0; }
.w-empty { font-style: italic; font-size: <?= round($fs * 0.9, 1) ?>pt; }
.ttd { width: 100%; margin-top: 26pt; }
.ttd td, .ttd-box { border: none; }
.ttd-box { text-align: center; width: 200pt; margin-left: auto; font-size: <?= round($fs * 1.0, 1) ?>pt; }
.ttd-space { height: 50pt; }
.ttd-name { font-weight: bold; text-decoration: underline; }
.footer-note { margin-top: 18pt; border-top: 0.5pt solid #bbb; padding-top: 4pt; text-align: center; font-size: <?= round($fs * 0.8, 1) ?>pt; color: #444; }
</style>
</head>
<body>
<div class="WordSection1">
<?= $body ?>
</div>
</body>
</html>
