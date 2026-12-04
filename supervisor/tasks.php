<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$user = require_role('supervisor'); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf(); $internId = filter_input(INPUT_POST, 'intern_id', FILTER_VALIDATE_INT) ?: 0; $title = trim((string)($_POST['title'] ?? '')); $description = trim((string)($_POST['description'] ?? '')); $dueDate = trim((string)($_POST['due_date'] ?? ''));
    if (!$internId || !supervisor_owns_intern((int)$user['id'], $internId)) $error = 'Choose one of your active interns.';
    elseif ($title === '' || mb_strlen($title) > 180 || $description === '' || mb_strlen($description) > 10000) $error = 'Enter a task title and description within the length limits.';
    elseif ($dueDate !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) || strtotime($dueDate) === false)) $error = 'Choose a valid due date.';
    else {
        $q = database()->prepare('INSERT INTO tasks (intern_id, supervisor_id, title, description, due_date) VALUES (:intern_id, :supervisor_id, :title, :description, :due_date)');
        $q->execute(['intern_id' => $internId, 'supervisor_id' => $user['id'], 'title' => $title, 'description' => $description, 'due_date' => $dueDate ?: null]);
        flash_message('Task assigned.'); redirect_to(app_url('supervisor/tasks.php'));
    }
}
$interns = supervisor_interns((int)$user['id']);
$q = database()->prepare('SELECT t.*, u.name AS intern_name FROM tasks t JOIN users u ON u.id = t.intern_id WHERE t.supervisor_id = :id ORDER BY t.created_at DESC LIMIT 100'); $q->execute(['id' => $user['id']]); $tasks = $q->fetchAll();
app_header('Assign tasks');
?>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= h($error) ?></div><?php endif; ?>
<section class="card"><h2>New task</h2><?php if (!$interns): ?><div class="empty-state">No active interns are assigned to you.</div><?php else: ?><form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><div class="field"><label for="intern_id">Assign to</label><select id="intern_id" name="intern_id" required><?php foreach ($interns as $intern): ?><option value="<?= (int)$intern['id'] ?>"><?= h($intern['name']) ?></option><?php endforeach; ?></select></div><div class="field"><label for="due_date">Due date (optional)</label><input id="due_date" name="due_date" type="date"></div><div class="field field-full"><label for="title">Task title</label><input id="title" name="title" maxlength="180" required></div><div class="field field-full"><label for="description">Instructions</label><textarea id="description" name="description" maxlength="10000" required></textarea></div><div class="form-actions"><button class="button" type="submit">Assign task</button></div></form><?php endif; ?></section>
<section class="card"><h2>Assigned tasks</h2><?php if (!$tasks): ?><div class="empty-state">You have not assigned any tasks yet.</div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Task</th><th>Intern</th><th>Due</th><th>Status</th></tr></thead><tbody><?php foreach ($tasks as $task): ?><tr><td><?= h($task['title']) ?></td><td><?= h($task['intern_name']) ?></td><td><?= h($task['due_date'] ?: '—') ?></td><td><?= status_badge($task['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php app_footer(); ?>
