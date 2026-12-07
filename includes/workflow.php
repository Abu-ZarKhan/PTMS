<?php
// Central task workflow engine: validates role, ownership and status transitions.
function setStatus(array $t, string $new, string $remarks = '', array $set = []): void {
    $c = ['status=?']; $v = [$new];
    foreach ($set as $k => $x) { $c[] = "$k=?"; $v[] = $x; }
    $v[] = $t['id'];
    q('UPDATE tasks SET ' . implode(',', $c) . ' WHERE id=?', $v);
    q('INSERT INTO task_status_history(task_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)', [$t['id'], $t['status'], $new, me()['id'], $remarks ?: null]);
}
function addMember(int $pid, int $uid): void { q('INSERT IGNORE INTO project_members(project_id,user_id) VALUES(?,?)', [$pid, $uid]); }
function pickUser(array $in, string $role): int {
    $u = row('SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND r.name=? AND u.is_active=1', [(int)($in['user_id'] ?? 0), $role]);
    if (!$u) throw new RuntimeException("Please select a valid active $role.");
    return (int)$u['id'];
}
function must(bool $ok, string $msg = 'This action is not allowed in the current status or for your role.'): void { if (!$ok) throw new RuntimeException($msg); }

function doTask(string $act, array $t, array $in): string {
    $u = me(); $r = $u['role']; $s = $t['status']; $id = (int)$t['id']; $pid = (int)$t['project_id']; $now = date('Y-m-d H:i:s');
    $rem = trim($in['remarks'] ?? ''); $mgr = isMgr(); $code = $t['task_code'];
    $isDev = $r === 'Developer' && (int)$t['developer_id'] === $u['id'];
    $isQa = $r === 'QA Engineer' && (int)$t['qa_id'] === $u['id'];
    $lead = (int)$t['lead_id'];
    switch ($act) {
        case 'assign_dev':
            must($mgr && !in_array($s, ['Production Deployed', 'Closed'], true));
            $dev = pickUser($in, 'Developer'); $due = validDate($in['due_date'] ?? '') ?: $t['due_date'];
            $re = $t['developer_id'] && (int)$t['developer_id'] !== $dev;
            q('UPDATE tasks SET developer_id=?, due_date=? WHERE id=?', [$dev, $due, $id]);
            if ($s === 'Open') setStatus($t, 'Assigned', 'Assigned to developer');
            q('INSERT INTO task_assignments(task_id,assign_type,assigned_to,assigned_by,due_date) VALUES(?,?,?,?,?)', [$id, 'Developer', $dev, $u['id'], $due]);
            addMember($pid, $dev);
            notify($dev, $id, ($re ? 'Task reassigned to you: ' : 'Task assigned to you: ') . "$code - {$t['title']}");
            if ($re) notify((int)$t['developer_id'], $id, "Task $code was reassigned to another developer");
            logAct($re ? 'task_reassigned' : 'task_assigned', $code, $pid, $id);
            return $re ? 'Task reassigned.' : 'Task assigned.';
        case 'assign_qa':
            must($mgr && in_array($s, ['Development Completed', 'QA Pending'], true));
            $qa = pickUser($in, 'QA Engineer');
            q('UPDATE tasks SET qa_id=? WHERE id=?', [$qa, $id]);
            if ($s === 'Development Completed') setStatus($t, 'QA Pending', 'QA engineer assigned');
            q('INSERT INTO task_assignments(task_id,assign_type,assigned_to,assigned_by) VALUES(?,?,?,?)', [$id, 'QA', $qa, $u['id']]);
            addMember($pid, $qa);
            notify($qa, $id, "Task assigned for QA: $code - {$t['title']}");
            logAct('qa_assigned', $code, $pid, $id);
            return 'QA Engineer assigned.';
        case 'start':
            must($isDev && in_array($s, ['Assigned', 'QA Rejected / Rework'], true));
            setStatus($t, 'In Progress', $s === 'Assigned' ? 'Development started' : 'Rework started', $t['dev_started_at'] ? [] : ['dev_started_at' => $now]);
            logAct('task_started', $code, $pid, $id);
            return 'Task started.';
        case 'submit':
            must($isDev && in_array($s, ['In Progress', 'QA Rejected / Rework'], true));
            $qa = (int)($in['user_id'] ?? 0) ? pickUser($in, 'QA Engineer') : (int)$t['qa_id'];
            if (!$qa) throw new RuntimeException('Please select a QA Engineer to submit this task for testing.');
            if ($qa !== (int)$t['qa_id']) {
                q('UPDATE tasks SET qa_id=? WHERE id=?', [$qa, $id]); $t['qa_id'] = $qa;
                q('INSERT INTO task_assignments(task_id,assign_type,assigned_to,assigned_by) VALUES(?,?,?,?)', [$id, 'QA', $qa, $u['id']]); addMember($pid, $qa);
            }
            $new = 'QA Pending';
            setStatus($t, $new, $rem ?: ($s === 'In Progress' ? 'Submitted for QA' : 'Resubmitted for QA'), ['dev_completed_at' => $now]);
            notify($lead, $id, "Task $code submitted for QA");
            notify($qa, $id, "Task assigned for QA: $code - {$t['title']}");
            logAct('task_submitted_qa', $code, $pid, $id);
            return 'Task submitted for QA.';
        case 'qa_start':
            must($isQa && $s === 'QA Pending');
            setStatus($t, 'QA In Progress', 'Testing started');
            logAct('qa_started', $code, $pid, $id);
            return 'Testing started.';
        case 'qa_pass':
            must($isQa && $s === 'QA In Progress');
            $n = (int)val('SELECT COUNT(*) FROM task_qa_reviews WHERE task_id=?', [$id]) + 1;
            q('INSERT INTO task_qa_reviews(task_id,qa_id,cycle_no,result,remarks) VALUES(?,?,?,?,?)', [$id, $u['id'], $n, 'Passed', $rem ?: null]);
            setStatus($t, 'QA Passed', $rem ?: 'QA passed', ['qa_approved_at' => $now, 'initial_deploy_date' => date('Y-m-d')]);
            notify((int)$t['developer_id'], $id, "QA passed for $code");
            notify($lead, $id, "Task $code passed QA and is ready for deployment");
            logAct('qa_passed', $code, $pid, $id);
            return 'Task passed QA.';
        case 'qa_reject':
            must($isQa && $s === 'QA In Progress');
            if ($rem === '') throw new RuntimeException('QA remarks are required when rejecting a task.');
            $n = (int)val('SELECT COUNT(*) FROM task_qa_reviews WHERE task_id=?', [$id]) + 1;
            q('INSERT INTO task_qa_reviews(task_id,qa_id,cycle_no,result,remarks) VALUES(?,?,?,?,?)', [$id, $u['id'], $n, 'Rejected', $rem]);
            setStatus($t, 'QA Rejected / Rework', $rem);
            notify((int)$t['developer_id'], $id, "Task $code rejected by QA - returned for rework");
            notify($lead, $id, "Task $code rejected by QA");
            logAct('qa_rejected', $code, $pid, $id);
            return 'Task sent back for rework.';
        case 'set_initial':
            must($mgr && $t['qa_approved_at']);
            $d = validDate($in['initial_date'] ?? ''); if (!$d) throw new RuntimeException('Enter a valid date.');
            q('UPDATE tasks SET initial_deploy_date=? WHERE id=?', [$d, $id]);
            logAct('initial_date_changed', "$code: $d", $pid, $id);
            return 'Initial deployment date updated.';
        case 'ready':
            must($mgr && $s === 'QA Passed');
            setStatus($t, 'Ready for Deployment', $rem);
            logAct('ready_for_deploy', $code, $pid, $id);
            return 'Marked ready for deployment.';
        case 'deploy':
            must($mgr && in_array($s, ['QA Passed', 'Ready for Deployment'], true));
            q('INSERT INTO deployments(task_id,version,environment,remarks,deployed_by,deployed_at,status) VALUES(?,?,?,?,?,?,?)',
              [$id, trim($in['version'] ?? '') ?: null, trim($in['environment'] ?? '') ?: 'Production', $rem ?: null, $u['id'], $now, 'Completed']);
            setStatus($t, 'Production Deployed', $rem ?: 'Deployed to production');
            notify((int)$t['developer_id'], $id, "Task $code deployed to production");
            notify((int)$t['qa_id'] ?: null, $id, "Task $code deployed to production");
            logAct('task_deployed', $code, $pid, $id);
            return 'Deployment recorded.';
        case 'close':
            must($mgr && $s === 'Production Deployed');
            setStatus($t, 'Closed', $rem, ['closed_at' => $now]);
            logAct('task_closed', $code, $pid, $id);
            return 'Task closed.';
        case 'hold':
            must($mgr && !in_array($s, ['Production Deployed', 'Closed', 'On Hold'], true));
            setStatus($t, 'On Hold', $rem);
            notify((int)$t['developer_id'] ?: null, $id, "Task $code put on hold");
            logAct('task_on_hold', $code, $pid, $id);
            return 'Task put on hold.';
        case 'resume':
            must($mgr && $s === 'On Hold');
            $prev = val("SELECT old_status FROM task_status_history WHERE task_id=? AND new_status='On Hold' ORDER BY id DESC LIMIT 1", [$id]) ?: 'Open';
            setStatus($t, $prev, 'Resumed');
            logAct('task_resumed', $code, $pid, $id);
            return 'Task resumed.';
        case 'edit':
            must($mgr);
            $title = trim($in['title'] ?? ''); if ($title === '' || !in_array($in['category'] ?? '', CATEGORIES, true) || !in_array($in['priority'] ?? '', PRIORITIES, true)) throw new RuntimeException('Title, category and priority are required.');
            q('UPDATE tasks SET title=?,category=?,priority=?,description=?,due_date=? WHERE id=?', [mb_substr($title, 0, 200), $in['category'], $in['priority'], trim($in['description'] ?? '') ?: null, validDate($in['due_date'] ?? ''), $id]);
            logAct('task_edited', $code, $pid, $id);
            return 'Task updated.';
        case 'comment':
            $c = trim($in['comment'] ?? ''); if ($c === '') throw new RuntimeException('Comment cannot be empty.');
            $c = mb_substr($c, 0, 5000);
            // Optional reply: the parent must be a comment on this same task
            $parent = null; $parentId = (int)($in['parent_id'] ?? 0);
            if ($parentId) {
                $parent = row('SELECT id,user_id FROM task_comments WHERE id=? AND task_id=?', [$parentId, $id]);
                if (!$parent) throw new RuntimeException('The comment you are replying to no longer exists.');
            }
            q('INSERT INTO task_comments(task_id,user_id,parent_id,comment) VALUES(?,?,?,?)', [$id, $u['id'], $parent['id'] ?? null, $c]);
            $cid = (int)db()->lastInsertId();
            notifyComment($t, $cid, $c, $parent ? (int)$parent['user_id'] : null);
            logAct($parent ? 'comment_replied' : 'comment_added', $code, $pid, $id);
            return $parent ? 'Reply posted.' : 'Comment added.';
    }
    throw new RuntimeException('Unknown action.');
}

// Notifies people about a new task comment or reply (the author is never notified about their own comment).
//  - the author of the comment being replied to gets a dedicated "replied to your comment" notification
//  - everyone else associated with the task gets a "new comment" notification: developer, QA engineer,
//    project lead, task creator, and anyone who has already commented on the task
function notifyComment(array $t, int $commentId, string $text, ?int $parentAuthor): void {
    $u = me(); $id = (int)$t['id']; $code = $t['task_code']; $snip = oneLine($text, 90);
    $ids = array_filter([(int)$t['developer_id'], (int)$t['qa_id'], (int)$t['lead_id'], (int)$t['created_by']]);
    foreach (rows('SELECT DISTINCT user_id FROM task_comments WHERE task_id=?', [$id]) as $r) $ids[] = (int)$r['user_id'];
    if ($parentAuthor) $ids[] = $parentAuthor;
    $ids = array_values(array_unique(array_diff($ids, [(int)$u['id']])));
    if (!$ids) return;
    $active = array_column(rows('SELECT id FROM users WHERE is_active=1 AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids), 'id');
    foreach ($active as $uid) {
        $uid = (int)$uid;
        if ($parentAuthor && $uid === $parentAuthor) notify($uid, $id, "{$u['name']} replied to your comment on $code: \"$snip\"", 'Comment Reply', $commentId);
        else notify($uid, $id, "{$u['name']} commented on $code: \"$snip\"", 'New Comment', $commentId);
    }
}

function taskActions(array $t): string {
    $u = me(); $r = $u['role']; $s = $t['status']; $mgr = isMgr(); $h = '';
    $btn = fn($act, $label, $cls = 'btn-outline-primary', $icon = '') => "<button type=\"button\" class=\"btn btn-sm $cls task-act\" data-act=\"$act\" data-id=\"{$t['id']}\" data-code=\"" . e($t['task_code']) . '">' . ($icon ? "<i class=\"bi $icon\"></i> " : '') . "$label</button> ";
    $h .= '<a class="btn btn-sm btn-outline-secondary" title="View" href="' . url('tasks/view.php?id=' . $t['id']) . '"><i class="bi bi-eye"></i></a> ';
    if ($mgr) {
        $fin = in_array($s, ['Production Deployed', 'Closed'], true);
        if (!$fin) { $h .= "<button type=\"button\" class=\"btn btn-sm btn-outline-secondary task-edit\" title=\"Edit\" data-task=\"" . e(json_encode(['id' => $t['id'], 'title' => $t['title'], 'category' => $t['category'], 'priority' => $t['priority'], 'description' => $t['description'] ?? '', 'due_date' => $t['due_date']])) . '"><i class="bi bi-pencil"></i></button> ';
            $h .= $btn('assign_dev', $t['developer_id'] ? 'Reassign' : 'Assign', 'btn-outline-primary', 'bi-person-plus'); }
        if (in_array($s, ['Development Completed', 'QA Pending'], true)) $h .= $btn('assign_qa', $t['qa_id'] ? 'Change QA' : 'Assign QA', 'btn-warning', 'bi-bug');
        if ($s === 'QA Passed') $h .= $btn('ready', 'Ready', 'btn-outline-success');
        if (in_array($s, ['QA Passed', 'Ready for Deployment'], true)) $h .= $btn('deploy', 'Deploy', 'btn-success', 'bi-rocket-takeoff');
        if ($s === 'Production Deployed') $h .= $btn('close', 'Close', 'btn-dark', 'bi-check2-circle');
        if ($s === 'On Hold') $h .= $btn('resume', 'Resume', 'btn-outline-primary', 'bi-play');
        elseif (!$fin) $h .= $btn('hold', '<i class="bi bi-pause"></i>', 'btn-outline-secondary');
    }
    if ($r === 'Developer') {
        if ($s === 'Assigned') $h .= $btn('start', 'Start Task', 'btn-primary', 'bi-play-fill');
        if ($s === 'QA Rejected / Rework') $h .= $btn('start', 'Start Rework', 'btn-outline-primary', 'bi-play');
        if ($s === 'In Progress') $h .= $btn('submit', 'Submit for QA', 'btn-success', 'bi-send');
        if ($s === 'QA Rejected / Rework') $h .= $btn('submit', 'Resubmit for QA', 'btn-success', 'bi-send');
    }
    if ($r === 'QA Engineer') {
        if ($s === 'QA Pending') $h .= $btn('qa_start', 'Start Testing', 'btn-primary', 'bi-play-fill');
        if ($s === 'QA In Progress') $h .= $btn('qa_pass', 'Pass', 'btn-success', 'bi-check-lg') . $btn('qa_reject', 'Reject', 'btn-danger', 'bi-x-lg');
    }
    return '<div class="text-nowrap">' . $h . '</div>';
}

function taskTable(array $tasks, bool $showProject = true, string $empty = 'No tasks found.'): string {
    if (!$tasks) return '<div class="text-center text-muted py-4">' . e($empty) . '</div>';
    $h = '<div class="table-responsive"><table class="table table-hover align-middle table-sm mb-0"><thead><tr><th>ID</th><th>Task</th>' . ($showProject ? '<th>Project</th>' : '') . '<th>Category</th><th>Priority</th><th>Developer</th><th>QA</th><th>Status</th><th>Due</th><th>Actions</th></tr></thead><tbody>';
    foreach ($tasks as $t) {
        $h .= '<tr><td class="text-nowrap"><a href="' . url('tasks/view.php?id=' . $t['id']) . '">' . e($t['task_code']) . '</a></td><td>' . e($t['title']) . '</td>' . ($showProject ? '<td>' . e($t['project_name']) . '</td>' : '')
            . '<td>' . e($t['category']) . '</td><td>' . badge($t['priority']) . '</td><td>' . e($t['dev_name'] ?? '-') . '</td><td>' . e($t['qa_name'] ?? '-') . '</td><td>' . badge($t['status'])
            . '</td><td class="text-nowrap ' . dueClass($t['due_date'], $t['status']) . '">' . fdate($t['due_date']) . '</td><td>' . taskActions($t) . '</td></tr>';
    }
    return $h . '</tbody></table></div>';
}
const TASK_SELECT = 'SELECT t.*, p.lead_id, p.name project_name, p.code project_code, d.name dev_name, qa.name qa_name FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users d ON d.id=t.developer_id LEFT JOIN users qa ON qa.id=t.qa_id';
