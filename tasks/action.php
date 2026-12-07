<?php require __DIR__ . '/../includes/functions.php'; require __DIR__ . '/../includes/workflow.php'; $u = require_login(); csrf_check();
$act = $_POST['act'] ?? '';
try {
    db()->beginTransaction();
    if ($act === 'create') {
        $p = projectAccess((int)($_POST['project_id'] ?? 0)); if (!$p) fail('Access denied.', 403);
        $title = trim($_POST['title'] ?? ''); $cat = $_POST['category'] ?? ''; $pri = $_POST['priority'] ?? 'Medium';
        if ($title === '' || !in_array($cat, CATEGORIES, true) || !in_array($pri, PRIORITIES, true)) throw new RuntimeException('Task title, category and developer are required.');
        $dev = pickUser($_POST, 'Developer'); $due = validDate($_POST['due_date'] ?? '');
        q('INSERT INTO tasks(project_id,title,category,priority,description,status,developer_id,due_date,created_by) VALUES(?,?,?,?,?,?,?,?,?)', [$p['id'], mb_substr($title, 0, 200), $cat, $pri, trim($_POST['description'] ?? '') ?: null, 'Open', $dev, $due, $u['id']]);
        $id = (int)db()->lastInsertId(); $code = 'TSK-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
        q('UPDATE tasks SET task_code=? WHERE id=?', [$code, $id]);
        q('INSERT INTO task_status_history(task_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)', [$id, null, 'Open', $u['id'], 'Task created']);
        $t = taskRow($id); setStatus($t, 'Assigned', 'Assigned to developer');
        q('INSERT INTO task_assignments(task_id,assign_type,assigned_to,assigned_by,due_date) VALUES(?,?,?,?,?)', [$id, 'Developer', $dev, $u['id'], $due]);
        addMember((int)$p['id'], $dev); notify($dev, $id, "Task assigned to you: $code - $title");
        if (isset($_FILES['attachment'])) saveUpload($_FILES['attachment'], $id);
        logAct('task_created', "$code - $title", (int)$p['id'], $id); $msg = "Task $code created and assigned.";
    } else {
        $t = taskRow((int)($_POST['id'] ?? 0)); if (!$t) fail('Task not found or access denied.', 403);
        $msg = doTask($act, $t, $_POST);
    }
    db()->commit(); flash($msg); json_out(['ok' => true]);
} catch (RuntimeException $e) { if (db()->inTransaction()) db()->rollBack(); fail($e->getMessage()); }
catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); fail('Unexpected error. Please try again.', 500); }
