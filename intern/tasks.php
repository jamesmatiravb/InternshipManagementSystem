<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$user = require_role('intern');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf(); $taskId = posted_id('task_id'); $action = (string)($_POST['action'] ?? ''); $q = null;
    if ($taskId > 0 && $action === 'start') {
        $q = database()->prepare("UPDATE tasks SET status = 'in_progress' WHERE id = :id AND intern_id = :intern_id AND status = 'todo'");
        $q->execute(['id' => $taskId, 'intern_id' => $user['id']]);
    } elseif ($taskId > 0 && $action === 'submit') {
        $q = database()->prepare("UPDATE tasks SET status = 'submitted' WHERE id = :id AND intern_id = :intern_id AND status IN ('todo','in_progress','needs_revision')");
        $q->execute(['id' => $taskId, 'intern_id' => $user['id']]);
    }
    $changed = $q instanceof PDOStatement && $q->rowCount() > 0;
    flash_message($changed ? 'Task updated.' : 'That task could not be updated.', $changed ? 'success' : 'error');
    redirect_to(app_url('intern/tasks.php'));
}
$q = database()->prepare('SELECT t.*, s.name AS supervisor_name FROM tasks t JOIN users s ON s.id = t.supervisor_id WHERE t.intern_id = :id ORDER BY t.due_date IS NULL, t.due_date, t.created_at DESC');
$q->execute(['id' => $user['id']]); $tasks = $q->fetchAll();
app_header('My tasks');
?>
<p class="muted">Work through your assigned tasks, then submit completed work for supervisor review.</p>
<?php if (!$tasks): ?><div class="empty-state">No tasks have been assigned to you yet.</div><?php endif; ?>
<?php foreach ($tasks as $task): ?>
<article class="card"><div class="card-top"><div><h2><?= h($task['title']) ?></h2><p class="muted">Assigned by <?= h($task['supervisor_name']) ?><?= $task['due_date'] ? ' · Due ' . h($task['due_date']) : '' ?></p></div><?= status_badge($task['status']) ?></div>
<p><?= nl2br(h($task['description'])) ?></p>
<?php if ($task['review_comment']): ?><p class="review-comment"><strong>Supervisor feedback:</strong> <?= nl2br(h($task['review_comment'])) ?></p><?php endif; ?>
<?php if (in_array($task['status'], ['todo','in_progress','needs_revision'], true)): ?><div class="button-row"><form class="inline-form" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>"><?php if ($task['status'] === 'todo'): ?><button class="button button-secondary" name="action" value="start">Start task</button><?php endif; ?><button class="button" name="action" value="submit">Submit for review</button></form></div><?php endif; ?>
</article>
<?php endforeach; ?>
<?php app_footer(); ?>
