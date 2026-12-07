<?php require __DIR__ . '/../includes/functions.php'; $u = require_login(); require_role('Admin', 'Lead Developer'); csrf_check();
try {
    $act = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($act === 'save') {
        require_role('Admin');
        $name = trim($_POST['name'] ?? ''); $code = strtoupper(trim($_POST['code'] ?? '')); $lead = (int)($_POST['lead_id'] ?? 0); $st = $_POST['status'] ?? 'Active';
        $sd = validDate($_POST['start_date'] ?? ''); $ed = validDate($_POST['expected_end'] ?? '');
        if ($name === '' || !preg_match('/^[A-Z0-9_\-]{1,30}$/', $code) || !$sd || !in_array($st, PROJECT_STATUSES, true)) fail('Project name, code, lead developer and start date are required.');
        if (!val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND r.name='Lead Developer' AND u.is_active=1", [$lead])) fail('Select a valid Lead Developer.');
        if ($ed && $ed < $sd) fail('Expected completion cannot be before the start date.');
        if (val('SELECT COUNT(*) FROM projects WHERE code=? AND id<>?', [$code, $id])) fail('Project code already exists.');
        $desc = trim($_POST['description'] ?? '') ?: null;
        if ($id) { q('UPDATE projects SET name=?,code=?,description=?,lead_id=?,status=?,start_date=?,expected_end=? WHERE id=?', [$name, $code, $desc, $lead, $st, $sd, $ed, $id]); logAct('project_updated', $code, $id); flash('Project updated.'); }
        else { q('INSERT INTO projects(name,code,description,lead_id,status,start_date,expected_end,created_by) VALUES(?,?,?,?,?,?,?,?)', [$name, $code, $desc, $lead, $st, $sd, $ed, $u['id']]); $id = (int)db()->lastInsertId(); logAct('project_created', "$code - $name", $id); flash('Project created.'); }
        q('INSERT IGNORE INTO project_members(project_id,user_id) VALUES(?,?)', [$id, $lead]);
    } elseif ($act === 'team_add' || $act === 'team_remove') {
        if (!projectAccess($id)) fail('Access denied.', 403); $uid = (int)($_POST['user_id'] ?? 0);
        if ($act === 'team_add') {
            if (!val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.is_active=1 AND r.name IN ('Developer','QA Engineer')", [$uid])) fail('Select a valid Developer or QA Engineer.');
            q('INSERT IGNORE INTO project_members(project_id,user_id) VALUES(?,?)', [$id, $uid]); logAct('member_added', "user #$uid", $id); flash('Team member added.');
        } else {
            if (val("SELECT COUNT(*) FROM tasks WHERE project_id=? AND (developer_id=? OR qa_id=?) AND status NOT IN ('Production Deployed','Closed')", [$id, $uid, $uid])) fail('Member still has active tasks in this project.');
            q('DELETE FROM project_members WHERE project_id=? AND user_id=? AND user_id<>(SELECT lead_id FROM projects WHERE id=?)', [$id, $uid, $id]); logAct('member_removed', "user #$uid", $id); flash('Team member removed.');
        }
    } else fail('Invalid request.');
    json_out(['ok' => true]);
} catch (PDOException $e) { fail('Database error. Please check your input.'); }
