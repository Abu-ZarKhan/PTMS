<?php
function reportTypes(): array {
    return ['project' => 'Project-wise Task Report', 'developer' => 'Developer-wise Task Report', 'qa' => 'QA Performance Report', 'category' => 'Category-wise Task Report', 'pending' => 'Pending Task Report',
        'overdue' => 'Overdue Task Report', 'rework' => 'Rework / QA Rejection Report', 'initial' => 'Initial Deployment Report', 'actual' => 'Actual Production Deployment Report', 'progress' => 'Project Progress Report'];
}
function reportFilters(array $s): array {
    $f = [];
    foreach (['project_id', 'developer_id', 'qa_id'] as $k) $f[$k] = (int)($s[$k] ?? 0);
    foreach (['category' => CATEGORIES, 'priority' => PRIORITIES, 'status' => STATUSES] as $k => $list) $f[$k] = in_array($s[$k] ?? '', $list, true) ? $s[$k] : '';
    foreach (['from', 'to', 'idf', 'idt', 'adf', 'adt'] as $k) $f[$k] = validDate($s[$k] ?? '') ?: '';
    return $f;
}
// Columns use "Label|type" where type: t=text d=date dt=datetime n=number
function reportData(string $type, array $f): array {
    $types = reportTypes(); if (!isset($types[$type])) $type = 'project';
    [$sw, $sp] = scope(); $w = [$sw]; $p = $sp;
    $qaCol = in_array($type, ['qa', 'rework'], true) ? 'r.qa_id' : 't.qa_id';
    $dateCol = in_array($type, ['qa', 'rework'], true) ? 'r.created_at' : ($type === 'actual' ? 'dp.deployed_at' : 't.created_at');
    foreach (['project_id' => 't.project_id', 'developer_id' => 't.developer_id', 'qa_id' => $qaCol, 'category' => 't.category', 'priority' => 't.priority', 'status' => 't.status'] as $k => $c) if ($f[$k]) { $w[] = "$c=?"; $p[] = $f[$k]; }
    if ($f['from']) { $w[] = "DATE($dateCol)>=?"; $p[] = $f['from']; } if ($f['to']) { $w[] = "DATE($dateCol)<=?"; $p[] = $f['to']; }
    if ($f['idf']) { $w[] = 't.initial_deploy_date>=?'; $p[] = $f['idf']; } if ($f['idt']) { $w[] = 't.initial_deploy_date<=?'; $p[] = $f['idt']; }
    if ($f['adf'] || $f['adt']) {
        $c = 'SELECT 1 FROM deployments x WHERE x.task_id=t.id'; if ($f['adf']) { $c .= ' AND DATE(x.deployed_at)>=?'; $p[] = $f['adf']; } if ($f['adt']) { $c .= ' AND DATE(x.deployed_at)<=?'; $p[] = $f['adt']; }
        $w[] = "EXISTS($c)";
    }
    $where = implode(' AND ', $w); $sum = []; $cols = []; $out = [];
    $base = 'FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users d ON d.id=t.developer_id LEFT JOIN users q ON q.id=t.qa_id';
    $group = function (array $rows, string $key) { $g = []; foreach ($rows as $r) { $k = $r[$key] ?: '-'; $g[$k] = ($g[$k] ?? 0) + 1; } return $g; };

    if (in_array($type, ['project', 'developer', 'category', 'pending', 'overdue', 'initial'], true)) {
        if ($type === 'pending') $where .= " AND t.status NOT IN ('Production Deployed','Closed')";
        if ($type === 'overdue') $where .= " AND t.due_date<CURDATE() AND t.status NOT IN ('Production Deployed','Closed')";
        if ($type === 'initial') $where .= ' AND t.initial_deploy_date IS NOT NULL';
        $order = ['project' => 'p.name,t.id', 'developer' => 'd.name,t.id', 'category' => 't.category,t.id', 'pending' => 't.due_date IS NULL,t.due_date,t.id', 'overdue' => 't.due_date,t.id', 'initial' => 't.initial_deploy_date,t.id'][$type];
        $rs = rows("SELECT t.*, p.name pname, d.name dname, q.name qname, DATEDIFF(CURDATE(),t.due_date) late $base WHERE $where ORDER BY $order", $p);
        $cols = ['Task ID', 'Title', 'Project', 'Category', 'Priority', 'Developer', 'QA Engineer', 'Status', 'Due Date|d'];
        if ($type === 'initial') array_push($cols, 'QA Approved|dt', 'Initial Deployment|d'); if ($type === 'overdue') $cols[] = 'Days Overdue|n';
        foreach ($rs as $r) { $x = [$r['task_code'], $r['title'], $r['pname'], $r['category'], $r['priority'], $r['dname'] ?? '-', $r['qname'] ?? '-', $r['status'], $r['due_date']];
            if ($type === 'initial') array_push($x, $r['qa_approved_at'], $r['initial_deploy_date']); if ($type === 'overdue') $x[] = (int)$r['late']; $out[] = $x; }
        $sum[] = ['Total Tasks', count($rs)];
        $key = ['project' => 'pname', 'developer' => 'dname', 'category' => 'category', 'pending' => 'status', 'overdue' => 'dname', 'initial' => 'pname'][$type];
        foreach ($group($rs, $key) as $k => $n) $sum[] = [($type === 'developer' || $type === 'overdue' ? 'Developer: ' : ($type === 'category' ? 'Category: ' : ($type === 'pending' ? 'Status: ' : 'Project: '))) . $k, $n];
    } elseif ($type === 'qa' || $type === 'rework') {
        if ($type === 'rework') $where .= " AND r.result='Rejected'";
        $rs = rows("SELECT r.*, t.task_code, t.title, p.name pname, d.name dname, qa.name qname, t.status $base JOIN task_qa_reviews r ON r.task_id=t.id JOIN users qa ON qa.id=r.qa_id WHERE $where ORDER BY r.created_at DESC", $p);
        $cols = $type === 'qa' ? ['Task ID', 'Title', 'Project', 'QA Engineer', 'Cycle|n', 'Result', 'Remarks', 'Review Date|dt'] : ['Task ID', 'Title', 'Project', 'Developer', 'QA Engineer', 'Cycle|n', 'Remarks', 'Rejected On|dt', 'Current Status'];
        $per = [];
        foreach ($rs as $r) { $out[] = $type === 'qa' ? [$r['task_code'], $r['title'], $r['pname'], $r['qname'], (int)$r['cycle_no'], $r['result'], $r['remarks'] ?? '', $r['created_at']] : [$r['task_code'], $r['title'], $r['pname'], $r['dname'] ?? '-', $r['qname'], (int)$r['cycle_no'], $r['remarks'] ?? '', $r['created_at'], $r['status']];
            $per[$r['qname']][$r['result']] = ($per[$r['qname']][$r['result']] ?? 0) + 1; }
        $sum[] = [$type === 'qa' ? 'Total Reviews' : 'Total Rejections', count($rs)];
        foreach ($per as $n => $c) { $pa = $c['Passed'] ?? 0; $rj = $c['Rejected'] ?? 0; $sum[] = ["QA: $n", $type === 'qa' ? "$pa passed, $rj rejected (" . pct($pa, $pa + $rj) . '% pass rate)' : "$rj rejections"]; }
    } elseif ($type === 'actual') {
        $rs = rows("SELECT dp.*, t.task_code, t.title, t.initial_deploy_date, p.name pname, u.name uname $base JOIN deployments dp ON dp.task_id=t.id JOIN users u ON u.id=dp.deployed_by WHERE $where ORDER BY dp.deployed_at DESC", $p);
        $cols = ['Task ID', 'Title', 'Project', 'Version', 'Environment', 'Deployed By', 'Initial Deployment|d', 'Actual Deployment|dt', 'Status', 'Remarks'];
        foreach ($rs as $r) $out[] = [$r['task_code'], $r['title'], $r['pname'], $r['version'] ?? '-', $r['environment'], $r['uname'], $r['initial_deploy_date'], $r['deployed_at'], $r['status'], $r['remarks'] ?? ''];
        $sum[] = ['Total Deployments', count($rs)]; foreach ($group($rs, 'pname') as $k => $n) $sum[] = ["Project: $k", $n];
    } else { // progress
        $pw = [$sw]; $pp = $sp; if ($f['project_id']) { $pw[] = 'p.id=?'; $pp[] = $f['project_id']; }
        $rs = rows("SELECT p.code,p.name,l.name lead,p.status,p.start_date,p.expected_end, COUNT(t.id) total, SUM(t.status IN ('Production Deployed','Closed')) done, SUM(t.status IN ('QA Pending','QA In Progress','Development Completed')) qa, SUM(t.status IN ('Open','Assigned','In Progress','QA Rejected / Rework')) dev,
          SUM(t.due_date<CURDATE() AND t.status NOT IN ('Production Deployed','Closed')) late FROM projects p JOIN users l ON l.id=p.lead_id LEFT JOIN tasks t ON t.project_id=p.id WHERE " . implode(' AND ', array_map(fn($x) => str_replace('t.developer_id', 'p.lead_id', $x), $pw)) . ' GROUP BY p.id ORDER BY p.name', $pp);
        $cols = ['Code', 'Project', 'Lead Developer', 'Status', 'Start Date|d', 'Expected End|d', 'Total|n', 'In Development|n', 'In QA|n', 'Deployed|n', 'Overdue|n', 'Progress %|n'];
        $tot = 0; $dn = 0;
        foreach ($rs as $r) { $out[] = [$r['code'], $r['name'], $r['lead'], $r['status'], $r['start_date'], $r['expected_end'], (int)$r['total'], (int)$r['dev'], (int)$r['qa'], (int)$r['done'], (int)$r['late'], pct((int)$r['done'], (int)$r['total'])]; $tot += $r['total']; $dn += $r['done']; }
        $sum = [['Total Projects', count($rs)], ['Total Tasks', $tot], ['Tasks Deployed', $dn], ['Overall Progress', pct($dn, $tot) . '%']];
    }
    $pn = $f['project_id'] ? (val('SELECT name FROM projects WHERE id=?', [$f['project_id']]) ?: 'Unknown') : 'All Projects';
    $rng = ($f['from'] || $f['to']) ? ($f['from'] ? fdate($f['from']) : 'Start') . ' to ' . ($f['to'] ? fdate($f['to']) : 'Today') : 'All dates';
    return ['title' => $types[$type], 'cols' => $cols, 'rows' => $out, 'summary' => $sum, 'project' => $pn, 'range' => $rng, 'generated' => date('d M Y, h:i A'), 'by' => me()['name']];
}
function colParse(string $c): array { $x = explode('|', $c); return [$x[0], $x[1] ?? 't']; }
function cellText($v, string $t): string { if ($v === null || $v === '') return '-'; return $t === 'd' ? fdate($v) : ($t === 'dt' ? fdate($v, true) : (string)$v); }
