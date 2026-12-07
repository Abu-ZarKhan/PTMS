<?php require __DIR__ . '/../includes/functions.php'; require __DIR__ . '/../includes/reports.php'; require __DIR__ . '/../includes/om_report.php'; require __DIR__ . '/../includes/export_lib.php'; require __DIR__ . '/../includes/om_export.php';
$u = require_login(); require_role('Admin', 'Lead Developer');
$d = omReportData(omFilters($_GET)); $fmt = ($_GET['format'] ?? '') === 'xlsx' ? 'xlsx' : 'pdf'; $fn = 'O_M_Report_' . date('Ymd_His') . '.' . $fmt;
logAct('report_exported', 'O&M Report (' . $fmt . ')');
if ($fmt === 'xlsx') exportOmXlsx($d, $fn); else exportOmPdf($d, $fn);
