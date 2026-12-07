<?php
// O&M Report exporters - same layout as the "LESCO MIS-GIS O&M" Enhancement Log sheet (title, subtitle, navy header, bordered rows, Summary at bottom)
const OM_SUBTITLE = 'Consolidated Register of System Enhancements, Fixes, and Feature Changes';

function exportOmXlsx(array $d, string $file): never {
    $n = count($d['cols']); $last = xcol($n - 1); $rows = []; $merges = ['A1:' . $last . '1', 'A2:' . $last . '2'];
    $S = fn($ref, $v, $st) => '<c r="' . $ref . '" s="' . $st . '" t="inlineStr"><is><t xml:space="preserve">' . xl((string)$v) . '</t></is></c>';
    $N = fn($ref, $v, $st) => '<c r="' . $ref . '" s="' . $st . '"><v>' . $v . '</v></c>';
    $E = fn($ref, $st) => '<c r="' . $ref . '" s="' . $st . '"/>';
    $rows[] = '<row r="1" ht="27.75" customHeight="1">' . $S('A1', $d['title'], 1) . '</row>';
    $rows[] = '<row r="2" ht="18" customHeight="1">' . $S('A2', OM_SUBTITLE, 2) . '</row>';
    $c = []; foreach ($d['cols'] as $i => $col) $c[] = $S(xcol($i) . '4', colParse($col)[0], 3);
    $rows[] = '<row r="4" ht="25.5" customHeight="1">' . implode('', $c) . '</row>';
    $w = array_map(fn($x) => 8, $d['cols']); $w[0] = 8; $w[1] = 14; $w[2] = 16; $w[3] = 14; $w[4] = 100; $w[5] = 14; $w[6] = 14; $w[7] = 14; if ($n > 8) { $w[8] = 12; $w[9] = 18; $w[10] = 18; }
    $r = 5;
    foreach ($d['rows'] as $k => $row) {
        $c = [];
        foreach ($row as $i => $v) {
            $ref = xcol($i) . $r;
            if ($i === 0) $c[] = $N($ref, (int)$v, 4);
            elseif ($i === 2 || $i === 7) $c[] = $v ? $N($ref, strtotime($v . ' UTC') / 86400 + 25569, 6) : $E($ref, 6);
            elseif ($i === 6) $c[] = $S($ref, $v, !empty($d['done'][$k]) ? 7 : 8);
            elseif ($i === 4) $c[] = $S($ref, $v, 5);
            else { $c[] = $S($ref, $v === null ? '' : $v, 4); if ($i === 5) $w[5] = max($w[5], min(30, mb_strlen((string)$v) + 2)); }
        }
        $rows[] = '<row r="' . $r . '">' . implode('', $c) . '</row>'; $r++;
    }
    $dataEnd = max(5, $r - 1); $r++; // one blank row, then Summary
    $rows[] = '<row r="' . $r . '">' . $S('A' . $r, 'Summary', 9) . '</row>'; $merges[] = "A$r:C$r"; $r++;
    foreach ([[0, 10], [1, 11], [2, 12]] as [$i, $st]) {
        [$l, $v] = $d['summary'][$i]; $rows[] = '<row r="' . $r . '">' . $S('A' . $r, $l, $st) . $E('B' . $r, $st) . $N('C' . $r, (int)$v, 13) . '</row>'; $merges[] = "A$r:B$r"; $r++;
    }
    $cols = ''; foreach ($w as $i => $x) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $x . '" customWidth="1"/>';
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
        . '<sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $cols . '</cols><sheetData>' . implode('', $rows) . '</sheetData>'
        . '<autoFilter ref="A4:' . $last . $dataEnd . '"/><mergeCells count="' . count($merges) . '">' . implode('', array_map(fn($m) => '<mergeCell ref="' . $m . '"/>', $merges)) . '</mergeCells>'
        . '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/><pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
    $bd = '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>';
    $ft = fn($b, $sz, $rgb) => '<font>' . ($b ? '<b/>' : '') . '<sz val="' . $sz . '"/><color rgb="FF' . $rgb . '"/><name val="Calibri"/></font>';
    $fonts = [$ft(0, 10, '1A1A1A'), $ft(1, 16, '1F3864'), $ft(0, 10, '595959'), $ft(1, 11, 'FFFFFF'), $ft(0, 10, '1A1A1A'), $ft(1, 10, '006100'), $ft(1, 10, '9C0006'), $ft(1, 12, '1F3864'), $ft(1, 11, '000000'), $ft(1, 11, '006100'), $ft(1, 11, '9C0006')];
    $fl = fn($rgb) => '<fill><patternFill patternType="solid"><fgColor rgb="FF' . $rgb . '"/><bgColor indexed="64"/></patternFill></fill>';
    $xf = fn($font, $fill, $border, $num, $h, $v, $wrap) => '<xf numFmtId="' . $num . '" fontId="' . $font . '" fillId="' . $fill . '" borderId="' . $border . '" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment' . ($h ? ' horizontal="' . $h . '"' : '') . ' vertical="' . $v . '"' . ($wrap ? ' wrapText="1"' : '') . '/></xf>';
    $xfs = [$xf(0, 0, 0, 0, '', 'bottom', 0), $xf(1, 0, 0, 0, 'left', 'center', 0), $xf(2, 0, 0, 0, 'left', 'center', 0), $xf(3, 2, 1, 0, 'center', 'center', 1),
        $xf(4, 0, 1, 0, 'center', 'center', 1), $xf(4, 0, 1, 0, 'left', 'top', 1), $xf(4, 0, 1, 164, 'center', 'center', 0), $xf(5, 3, 1, 0, 'center', 'center', 1), $xf(6, 4, 1, 0, 'center', 'center', 1),
        $xf(7, 0, 0, 0, 'left', 'center', 0), $xf(8, 0, 1, 0, 'left', 'center', 0), $xf(9, 0, 1, 0, 'left', 'center', 0), $xf(10, 0, 1, 0, 'left', 'center', 0), $xf(4, 0, 1, 0, 'left', 'center', 0)];
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="d/m/yyyy"/></numFmts>'
        . '<fonts count="' . count($fonts) . '">' . implode('', $fonts) . '</fonts><fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>' . $fl('1F3864') . $fl('93C47D') . $fl('FFC7CE') . '</fills>'
        . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $bd . '</borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="' . count($xfs) . '">' . implode('', $xfs) . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $tmp = tempnam(sys_get_temp_dir(), 'xl'); $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Enhancement Log" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $z->addFromString('xl/styles.xml', $styles); $z->addFromString('xl/worksheets/sheet1.xml', $sheet); $z->close();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); header('Content-Disposition: attachment; filename="' . $file . '"'); header('Content-Length: ' . filesize($tmp));
    readfile($tmp); unlink($tmp); exit;
}

function exportOmPdf(array $d, string $file): never {
    $p = new MiniPdf(); $M = MiniPdf::M; $tw = MiniPdf::W - 2 * $M; $fs = 8; $navy = [0.122, 0.22, 0.392]; $black = [0, 0, 0]; $ink = [0.1, 0.1, 0.1];
    $cols = array_map(fn($c) => colParse($c), $d['cols']); $n = count($cols);
    $wt = [32, 50, 56, 66, 0, 76, 58, 56]; if ($n > 8) array_push($wt, 44, 70, 70);
    $wt[4] = $tw - array_sum($wt); $x0 = $M;
    $center = fn($x, $w, $y, $t, $b = false, $c = [0.1, 0.1, 0.1]) => $p->text($x + max(2, ($w - $p->sw($t, $fs, $b)) / 2), $y, $t, $fs, $b, $c);
    $y = 40; $p->text($M, $y + 10, $d['title'], 16, true, $navy); $p->text($M, $y + 28, OM_SUBTITLE, 9, false, [0.35, 0.35, 0.35]); $y += 44;
    $head = function () use ($p, &$y, $cols, $wt, $x0, $navy, $black, $fs, $center) {
        $p->rect($x0, $y, array_sum($wt), 22, $navy, $black); $x = $x0;
        foreach ($cols as $k => [$l]) { $ln = $p->wrap($l, $wt[$k] - 4, $fs, 2, true); foreach ($ln as $j => $t) $center($x, $wt[$k], $y + (count($ln) === 1 ? 14 : 9 + $j * 9), $t, true, [1, 1, 1]); $p->rect($x, $y, $wt[$k], 22, null, $black); $x += $wt[$k]; }
        $y += 22;
    };
    $head();
    foreach ($d['rows'] as $ri => $r) {
        $cells = []; $mx = 1; $cellTxt = [];
        foreach ($r as $k => $v) { $t = cellText($v, $cols[$k][1]); $t = $t === '-' && $k !== 1 && $cols[$k][1] === 't' && $v === null ? '' : $t; $cellTxt[$k] = $t; $cells[$k] = $p->wrap($t, $wt[$k] - 6, $fs, 60, $k === 6); $mx = max($mx, count($cells[$k])); }
        $h = max(20, $mx * 10 + 8);
        if ($y + $h > MiniPdf::H - 40) { $p->newPage(); $y = 36; $head(); }
        $ok = !empty($d['done'][$ri]); $x = $x0;
        foreach ($cells as $k => $ln) {
            if ($k === 6) $p->rect($x, $y, $wt[$k], $h, $ok ? [0.576, 0.769, 0.49] : [1, 0.78, 0.808]);
            $col = $k === 6 ? ($ok ? [0, 0.38, 0] : [0.612, 0, 0.024]) : $ink;
            $ty = $y + ($k === 4 ? 10 : ($h - count($ln) * 10) / 2 + 8);
            foreach ($ln as $j => $t) { if ($k === 4) $p->text($x + 3, $ty + $j * 10, $t, $fs, false, $col); else $center($x, $wt[$k], $ty + $j * 10, $t, $k === 6, $col); }
            $p->rect($x, $y, $wt[$k], $h, null, $black); $x += $wt[$k];
        }
        $y += $h;
    }
    if (!$d['rows']) $p->text($M, $y + 14, 'No records match the selected filters.', 9);
    $need = 4 * 16 + 10; if ($y + $need > MiniPdf::H - 40) { $p->newPage(); $y = 36; }
    $y += 22; $p->text($M, $y, 'Summary', 12, true, $navy); $y += 8;
    $sc = [[0, 0, 0], [0, 0.38, 0], [0.612, 0, 0.024]];
    foreach ($d['summary'] as $i => [$l, $v]) { $p->rect($M, $y, 140, 16, null, $black); $p->rect($M + 140, $y, 60, 16, null, $black); $p->text($M + 4, $y + 11.5, $l, 9.5, true, $sc[$i]); $p->text($M + 144, $y + 11.5, (string)$v, 9.5, false, $ink); $y += 16; }
    $p->output($file);
}
