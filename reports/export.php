<?php require __DIR__ . '/../includes/functions.php'; require __DIR__ . '/../includes/reports.php'; require __DIR__ . '/../includes/export_lib.php'; $u = require_login(); require_role('Admin', 'Lead Developer');
$type = array_key_exists($_GET['type'] ?? '', reportTypes()) ? $_GET['type'] : 'project'; $d = reportData($type, reportFilters($_GET));
$fn = 'PTMS_' . preg_replace('/[^A-Za-z0-9]+/', '_', $d['title']) . '_' . date('Ymd_His');
logAct('report_exported', $d['title'] . ' (' . ($_GET['format'] ?? 'pdf') . ')');
if (($_GET['format'] ?? '') === 'xlsx') exportXlsx($d, $fn . '.xlsx'); else exportPdf($d, $fn . '.pdf');
