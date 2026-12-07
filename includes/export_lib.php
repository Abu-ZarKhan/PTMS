<?php
// Dependency-free XLSX (ZipArchive) and PDF writers - no Composer needed.
function xl(string $s): string { return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s), ENT_XML1 | ENT_QUOTES, 'UTF-8'); }
function xcol(int $i): string { $s = ''; for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s; return $s; }

function exportXlsx(array $d, string $file): never {
    global $cfg; $cols = array_map('colParse', $d['cols']); $n = count($cols); $rows = []; $r = 1;
    $str = fn($ref, $v, $s) => '<c r="' . $ref . '" s="' . $s . '" t="inlineStr"><is><t xml:space="preserve">' . xl((string)$v) . '</t></is></c>';
    $add = function (array $cells) use (&$rows, &$r) { $rows[] = '<row r="' . $r . '">' . implode('', $cells) . '</row>'; $r++; };
    $add([$str('A' . $r, $cfg['app_name'], 5)]); $add([$str('A' . $r, $d['title'], 1)]);
    foreach (array_merge([['Project', $d['project']], ['Date Range', $d['range']]], isset($d['filters']) ? [['Filters', $d['filters']]] : [], [['Generated', $d['generated'] . ' by ' . $d['by']]]) as [$l, $v]) $add([$str('A' . $r, $l, 4), $str('B' . $r, $v, 0)]);
    $r++; $add([$str('A' . $r, 'Summary', 4)]);
    foreach ($d['summary'] as [$l, $v]) $add([$str('A' . $r, $l, 6), is_numeric($v) ? '<c r="B' . $r . '" s="6"><v>' . $v . '</v></c>' : $str('B' . $r, $v, 6)]);
    $r++; $hdr = $r; $c = []; foreach ($cols as $i => [$l]) $c[] = $str(xcol($i) . $r, $l, 2); $add($c);
    $w = array_map(fn($x) => mb_strlen($x[0]) + 4, $cols);
    foreach ($d['rows'] as $row) {
        $c = [];
        foreach ($row as $i => $v) {
            $ref = xcol($i) . $r; $t = $cols[$i][1];
            if (($t === 'd' || $t === 'dt') && $v) { $x = strtotime($v . ' UTC') / 86400 + 25569; $c[] = '<c r="' . $ref . '" s="' . ($t === 'd' ? 7 : 8) . '"><v>' . $x . '</v></c>'; $w[$i] = max($w[$i], $t === 'd' ? 13 : 19); }
            elseif ($t === 'n' && $v !== '' && $v !== null) { $c[] = '<c r="' . $ref . '" s="3"><v>' . (float)$v . '</v></c>'; }
            else { $s = (string)($v ?? ''); $c[] = $str($ref, $s === '' && $t !== 'n' ? '' : $s, 3); $w[$i] = max($w[$i], min(($i === ($d['wide_col'] ?? -1)) ? 90 : 50, mb_strlen($s) + 2)); }
        }
        $add($c);
    }
    $widths = ''; foreach ($w as $i => $x) $widths .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . min(($i === ($d['wide_col'] ?? -1)) ? 90 : 50, max(10, $x)) . '" customWidth="1"/>';
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="' . $hdr . '" topLeftCell="A' . ($hdr + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $widths . '</cols><sheetData>' . implode('', $rows) . '</sheetData><autoFilter ref="A' . $hdr . ':' . xcol($n - 1) . ($r - 1) . '"/><pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/><pageSetup orientation="landscape" fitToHeight="0"/></worksheet>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="2"><numFmt numFmtId="164" formatCode="dd\-mmm\-yyyy"/><numFmt numFmtId="165" formatCode="dd\-mmm\-yyyy\ hh:mm"/></numFmts>'
        . '<fonts count="5"><font><sz val="10"/><name val="Calibri"/></font><font><b/><sz val="14"/><color rgb="FF14284B"/><name val="Calibri"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="10"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FF1F5FAE"/><name val="Calibri"/></font></fonts>'
        . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF14284B"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEEF2F7"/></patternFill></fill></fills>'
        . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFB8C2D3"/></left><right style="thin"><color rgb="FFB8C2D3"/></right><top style="thin"><color rgb="FFB8C2D3"/></top><bottom style="thin"><color rgb="FFB8C2D3"/></bottom><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="9"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1"/>'
        . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top"/></xf><xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $tmp = tempnam(sys_get_temp_dir(), 'xl'); $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Report" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $z->addFromString('xl/styles.xml', $styles); $z->addFromString('xl/worksheets/sheet1.xml', $sheet); $z->close();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); header('Content-Disposition: attachment; filename="' . $file . '"'); header('Content-Length: ' . filesize($tmp));
    readfile($tmp); unlink($tmp); exit;
}

class MiniPdf {
    const W = 841.89, H = 595.28, M = 36;
    private array $pages = [], $hw; public string $cur = ''; private int $n = 0;
    function __construct() {
        $w = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
        $this->hw = $w; $this->newPage();
    }
    function newPage(): void { if ($this->n) $this->pages[] = $this->cur; $this->cur = ''; $this->n++; }
    function sw(string $s, float $size, bool $b = false): float { $t = 0; foreach (str_split($this->enc($s)) as $c) { $o = ord($c); $t += ($o >= 32 && $o <= 126) ? $this->hw[$o - 32] : 556; } return $t * $size / 1000 * ($b ? 1.06 : 1); }
    function enc(string $s): string { $s = preg_replace('/[\x00-\x1F]+/', ' ', $s); $r = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s); return $r === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $r; }
    function text(float $x, float $y, string $s, float $size = 9, bool $b = false, array $rgb = [0.1, 0.12, 0.2]): void {
        $s = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->enc($s));
        $this->cur .= sprintf("BT /F%d %.1f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n", $b ? 2 : 1, $size, $rgb[0], $rgb[1], $rgb[2], $x, self::H - $y, $s);
    }
    function rect(float $x, float $y, float $w, float $h, ?array $fill, ?array $stroke = null): void {
        if ($fill) $this->cur .= sprintf("%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f\n", $fill[0], $fill[1], $fill[2], $x, self::H - $y - $h, $w, $h);
        if ($stroke) $this->cur .= sprintf("%.3f %.3f %.3f RG 0.4 w %.2f %.2f %.2f %.2f re S\n", $stroke[0], $stroke[1], $stroke[2], $x, self::H - $y - $h, $w, $h);
    }
    function wrap(string $s, float $w, float $size, int $max = 4, bool $b = false): array {
        $lines = []; $cur = '';
        foreach (preg_split('/\s+/', trim($s)) as $word) {
            while ($this->sw($word, $size, $b) > $w && mb_strlen($word) > 1) { // hard-split very long words
                $i = mb_strlen($word); while ($i > 1 && $this->sw(mb_substr($word, 0, $i), $size, $b) > $w) $i--;
                if ($cur !== '') { $lines[] = $cur; $cur = ''; } $lines[] = mb_substr($word, 0, $i); $word = mb_substr($word, $i);
            }
            $t = $cur === '' ? $word : "$cur $word";
            if ($this->sw($t, $size, $b) <= $w) $cur = $t; else { $lines[] = $cur; $cur = $word; }
        }
        if ($cur !== '' || !$lines) $lines[] = $cur;
        if (count($lines) > $max) { $lines = array_slice($lines, 0, $max); $l = rtrim($lines[$max - 1]); while ($l !== '' && $this->sw($l . '...', $size, $b) > $w) $l = mb_substr($l, 0, -1); $lines[$max - 1] = $l . '...'; }
        return $lines;
    }
    function output(string $file): never {
        $this->pages[] = $this->cur; $tot = count($this->pages); $o = [];
        $o[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = ''; for ($i = 0; $i < $tot; $i++) $kids .= (6 + 2 * $i) . ' 0 R ';
        $o[2] = "<< /Type /Pages /Kids [$kids] /Count $tot >>";
        $o[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'; $o[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($this->pages as $i => $c) {
            $lbl = 'Page ' . ($i + 1) . ' of ' . $tot; $this->cur = ''; $this->text(self::W - self::M - $this->sw($lbl, 8), self::H - 20, $lbl, 8, false, [0.4, 0.4, 0.4]); $c .= $this->cur;
            $o[5 + 2 * $i] = "<< /Length " . strlen($c) . " >>\nstream\n$c\nendstream";
            $o[6 + 2 * $i] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Contents %d 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>', self::W, self::H, 5 + 2 * $i);
        }
        $out = "%PDF-1.4\n"; $off = [];
        for ($i = 1; $i <= count($o); $i++) { $off[$i] = strlen($out); $out .= "$i 0 obj\n{$o[$i]}\nendobj\n"; }
        $x = strlen($out); $out .= "xref\n0 " . (count($o) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $f) $out .= sprintf("%010d 00000 n \n", $f);
        $out .= 'trailer << /Size ' . (count($o) + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
        header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="' . $file . '"'); header('Content-Length: ' . strlen($out)); echo $out; exit;
    }
}

function exportPdf(array $d, string $file): never {
    global $cfg; $p = new MiniPdf(); $M = MiniPdf::M; $tw = MiniPdf::W - 2 * $M; $navy = [0.078, 0.157, 0.294]; $fs = 7.5;
    $p->rect(0, 0, MiniPdf::W, 58, $navy); $p->text($M, 26, $cfg['app_name'], 13, true, [1, 1, 1]); $p->text($M, 44, $d['title'], 10.5, false, [0.8, 0.87, 0.97]);
    $y = 76; foreach (array_merge([['Project', $d['project']], ['Date Range', $d['range']]], isset($d['filters']) ? [['Filters', $d['filters']]] : [], [['Generated', $d['generated'] . ' by ' . $d['by']]]) as [$l, $v]) { $p->text($M, $y, $l . ':', 8.5, true); $p->text($M + 62, $y, $p->wrap($v, $tw - 62, 8.5, 1)[0], 8.5); $y += 13; }
    $y += 4; $p->text($M, $y, 'Summary', 10, true, [0.12, 0.37, 0.68]); $y += 6;
    $per = 3; $cw = $tw / $per; $i = 0;
    foreach ($d['summary'] as [$l, $v]) { $col = $i % $per; if ($col === 0) $y += 12; $lines = $p->wrap("$l: $v", $cw - 8, 8, 1); $p->text($M + $col * $cw, $y, $lines[0], 8); $i++; if ($y > MiniPdf::H - 80) break; }
    $y += 18;
    $cols = array_map('colParse', $d['cols']); $n = count($cols); $data = [];
    foreach ($d['rows'] as $r) { $x = []; foreach ($r as $k => $v) $x[] = cellText($v, $cols[$k][1]); $data[] = $x; }
    $wt = []; foreach ($cols as $k => [$l]) { $m = $p->sw($l, $fs, true) + 10; foreach (array_slice($data, 0, 150) as $r) $m = max($m, min($k === ($d['wide_col'] ?? -1) ? 330 : 170, $p->sw($r[$k], $fs) + 10)); $wt[$k] = max(34, $m); }
    $sc = $tw / array_sum($wt); $wt = array_map(fn($x) => $x * $sc, $wt);
    $head = function () use ($p, &$y, $cols, $wt, $M, $navy, $fs) { $p->rect($M, $y, array_sum($wt), 18, $navy); $x = $M; foreach ($cols as $k => [$l]) { $ln = $p->wrap($l, $wt[$k] - 6, $fs, 2, true); $p->text($x + 3, $y + 8 + (count($ln) === 1 ? 3 : 0), $ln[0], $fs, true, [1, 1, 1]); if (isset($ln[1])) $p->text($x + 3, $y + 15, $ln[1], $fs, true, [1, 1, 1]); $x += $wt[$k]; } $y += 18; };
    $head(); $alt = false;
    foreach ($data as $r) {
        $cells = []; $mx = 1; foreach ($r as $k => $v) { $cells[$k] = $p->wrap($v, $wt[$k] - 6, $fs, $d['maxlines'] ?? 4); $mx = max($mx, count($cells[$k])); }
        $h = $mx * 9.5 + 6;
        if ($y + $h > MiniPdf::H - 40) { $p->newPage(); $y = 36; $head(); }
        if ($alt) $p->rect($M, $y, array_sum($wt), $h, [0.955, 0.965, 0.98]); $alt = !$alt; $x = $M;
        foreach ($cells as $k => $ln) { foreach ($ln as $j => $t) $p->text($x + 3, $y + 9 + $j * 9.5, $t, $fs); $p->rect($x, $y, $wt[$k], $h, null, [0.8, 0.84, 0.9]); $x += $wt[$k]; }
        $y += $h;
    }
    if (!$data) $p->text($M, $y + 14, 'No records match the selected filters.', 9);
    $p->output($file);
}
