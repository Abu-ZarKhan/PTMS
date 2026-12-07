<?php
// O&M Report: consolidated register of enhancements / fixes / feature changes (same layout as the LESCO O&M sheet)
const OM_SORTS = ['added_asc' => 'Task added date (oldest first)', 'added_desc' => 'Task added date (newest first)', 'status_asc' => 'Status date (oldest first)',
    'status_desc' => 'Status date (newest first)', 'project' => 'Project, then added date', 'type' => 'Type, then added date'];

// Status Date: deployment date for finished tasks, otherwise the date the task entered its current status
function omStatusDateSql(): string {
    return "CASE WHEN t.status IN ('Production Deployed','Closed') THEN COALESCE((SELECT MAX(x.deployed_at) FROM deployments x WHERE x.task_id=t.id), t.closed_at, t.updated_at)
      ELSE COALESCE((SELECT MAX(h.created_at) FROM task_status_history h WHERE h.task_id=t.id AND h.new_status=t.status), t.updated_at) END";
}
function omStatusLabel(string $s): string { return $s === 'Production Deployed' ? 'Deployed' : $s; }

function omFilters(array $s): array {
    $ids = fn($k) => array_values(array_unique(array_filter(array_map('intval', (array)($s[$k] ?? [])))));
    $enum = fn($k, array $list) => array_values(array_intersect($list, array_map('strval', (array)($s[$k] ?? []))));
    $f = ['project_id' => $ids('project_id'), 'developer_id' => $ids('developer_id'), 'qa_id' => $ids('qa_id'),
        'category' => $enum('category', CATEGORIES), 'status' => $enum('status', STATUSES), 'priority' => $enum('priority', PRIORITIES)];
    foreach (['from', 'to', 'sf', 'st'] as $k) $f[$k] = validDate($s[$k] ?? '') ?: '';
    $f['q'] = mb_substr(trim((string)($s['q'] ?? '')), 0, 100);
    $f['sort'] = array_key_exists($s['sort'] ?? '', OM_SORTS) ? $s['sort'] : 'added_asc';
    $f['extra'] = !empty($s['extra']) ? 1 : 0;
    return $f;
}

function omReportData(array $f): array {
    [$sw, $sp] = scope(); $w = [$sw]; $p = $sp; $sd = omStatusDateSql();
    $in = function (string $col, array $vals) use (&$w, &$p) { if ($vals) { $w[] = "$col IN (" . implode(',', array_fill(0, count($vals), '?')) . ')'; array_push($p, ...$vals); } };
    $in('t.project_id', $f['project_id']); $in('t.developer_id', $f['developer_id']); $in('t.qa_id', $f['qa_id']);
    $in('t.category', $f['category']); $in('t.status', $f['status']); $in('t.priority', $f['priority']);
    if ($f['from']) { $w[] = 'DATE(t.created_at)>=?'; $p[] = $f['from']; } if ($f['to']) { $w[] = 'DATE(t.created_at)<=?'; $p[] = $f['to']; }
    if ($f['sf']) { $w[] = "DATE($sd)>=?"; $p[] = $f['sf']; } if ($f['st']) { $w[] = "DATE($sd)<=?"; $p[] = $f['st']; }
    if ($f['q'] !== '') { $like = '%' . addcslashes($f['q'], '%_\\') . '%'; $w[] = '(t.title LIKE ? OR t.description LIKE ? OR t.task_code LIKE ?)'; array_push($p, $like, $like, $like); }
    $order = ['added_asc' => 't.created_at,t.id', 'added_desc' => 't.created_at DESC,t.id DESC', 'status_asc' => 'status_date,t.id', 'status_desc' => 'status_date DESC,t.id DESC',
        'project' => 'p.name,t.created_at,t.id', 'type' => 't.category,t.created_at,t.id'][$f['sort']];
    $rs = rows("SELECT t.task_code, t.title, t.description, t.category, t.priority, t.status, t.created_at, p.name pname, d.name dname, q.name qname, $sd AS status_date
      FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users d ON d.id=t.developer_id LEFT JOIN users q ON q.id=t.qa_id
      WHERE " . implode(' AND ', $w) . " ORDER BY $order", $p);

    $cols = ['S.No|n', 'Task ID', 'Task Added Date|d', 'Type', 'Description', 'Project', 'Status', 'Status Date|d'];
    if ($f['extra']) array_push($cols, 'Priority', 'Developer', 'QA Engineer');
    $out = []; $done = []; $i = 0;
    foreach ($rs as $r) {
        $desc = trim(preg_replace('/\s+/', ' ', $r['title'] . ($r['description'] ? ' - ' . $r['description'] : '')));
        $st = omStatusLabel($r['status']);
        $x = [++$i, $r['task_code'] ?: '-', $r['created_at'] ? substr($r['created_at'], 0, 10) : null, $r['category'], $desc, $r['pname'], $st, $r['status_date'] ? substr($r['status_date'], 0, 10) : null];
        if ($f['extra']) array_push($x, $r['priority'], $r['dname'] ?? '-', $r['qname'] ?? '-');
        $out[] = $x; $done[] = in_array($r['status'], ['Production Deployed', 'Closed'], true);
    }
    $nd = count(array_filter($done)); // same summary as the O&M sheet: Total / Deployed / Pending
    $sum = [['Total Items', count($rs)], ['Deployed', $nd], ['Pending / Not Deployed', count($rs) - $nd]];

    // human-readable description of the applied filters
    $names = fn(string $tbl, array $ids) => $ids ? implode(', ', array_column(rows("SELECT name FROM $tbl WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY name', $ids), 'name')) : '';
    $fl = [];
    if ($f['project_id']) $fl[] = 'Project: ' . $names('projects', $f['project_id']);
    if ($f['category']) $fl[] = 'Type: ' . implode(', ', $f['category']);
    if ($f['status']) $fl[] = 'Status: ' . implode(', ', array_map('omStatusLabel', $f['status']));
    if ($f['priority']) $fl[] = 'Priority: ' . implode(', ', $f['priority']);
    if ($f['developer_id']) $fl[] = 'Developer: ' . $names('users', $f['developer_id']);
    if ($f['qa_id']) $fl[] = 'QA: ' . $names('users', $f['qa_id']);
    if ($f['q'] !== '') $fl[] = 'Search: "' . $f['q'] . '"';
    $rg = function (string $a, string $b) { return ($a || $b) ? ($a ? fdate($a) : 'Start') . ' to ' . ($b ? fdate($b) : 'Today') : ''; };
    $range = []; if ($f['from'] || $f['to']) $range[] = 'Added ' . $rg($f['from'], $f['to']); if ($f['sf'] || $f['st']) $range[] = 'Status date ' . $rg($f['sf'], $f['st']);
    $pn = $f['project_id'] ? $names('projects', $f['project_id']) : 'All Projects';
    return ['title' => 'O&M Report', 'cols' => $cols, 'rows' => $out, 'done' => $done, 'summary' => $sum, 'project' => $pn, 'range' => $range ? implode('; ', $range) : 'All dates',
        'filters' => $fl ? implode(' | ', $fl) : 'None (all records)', 'generated' => date('d M Y, h:i A'), 'by' => me()['name'], 'wide_col' => 4, 'maxlines' => 14];
}
