<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$user = require_role('intern');
$assignment = intern_assignment((int)$user['id']);
$q = database()->prepare("SELECT COUNT(*) AS total, SUM(status = 'approved') AS approved, SUM(status IN ('submitted','needs_revision')) AS waiting FROM tasks WHERE intern_id = :id");
$q->execute(['id' => $user['id']]); $taskStats = $q->fetch();
$q = database()->prepare("SELECT COALESCE(SUM(hours), 0) FROM journal_entries WHERE intern_id = :id AND status = 'approved'");
$q->execute(['id' => $user['id']]); $loggedHours = (float)$q->fetchColumn();
$q = database()->prepare("SELECT COUNT(*) FROM attendance WHERE intern_id = :id AND attendance_date = CURDATE() AND clock_out IS NULL");
$q->execute(['id' => $user['id']]); $currentlyClockedIn = (int)$q->fetchColumn() > 0;
$q = database()->prepare('SELECT title, due_date, status FROM tasks WHERE intern_id = :id ORDER BY due_date IS NULL, due_date LIMIT 5');
$q->execute(['id' => $user['id']]); $recentTasks = $q->fetchAll();
app_header('Intern dashboard');
?>
<section class="stat-grid">
  <article class="stat-card"><span class="stat-label">Tasks approved</span><strong><?= (int)($taskStats['approved'] ?? 0) ?> / <?= (int)($taskStats['total'] ?? 0) ?></strong></article>
  <article class="stat-card"><span class="stat-label">Approved hours logged</span><strong><?= number_format($loggedHours, 1) ?> h</strong></article>
  <article class="stat-card"><span class="stat-label">Attendance today</span><strong><?= $currentlyClockedIn ? 'Clocked in' : 'Not clocked in' ?></strong></article>
  <article class="stat-card"><span class="stat-label">Items awaiting review</span><strong><?= (int)($taskStats['waiting'] ?? 0) ?></strong></article>
</section>
<?php if ($assignment): ?>
<section class="card"><div class="card-top"><div><h2>Your internship</h2><p class="muted">Supervisor: <?= h($assignment['supervisor_name']) ?> · Start: <?= h($assignment['start_date']) ?></p></div><?= status_badge($assignment['status']) ?></div></section>
<?php else: ?>
<div class="notice notice-error">You do not have an active internship assignment yet. Ask an administrator to assign a supervisor.</div>
<?php endif; ?>
<section class="card"><div class="card-top"><h2>Upcoming tasks</h2><a class="button button-light" href="<?= h(app_url('intern/tasks.php')) ?>">View all</a></div>
<?php if (!$recentTasks): ?><div class="empty-state">No tasks have been assigned yet.</div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Task</th><th>Due</th><th>Status</th></tr></thead><tbody><?php foreach ($recentTasks as $task): ?><tr><td><?= h($task['title']) ?></td><td><?= h($task['due_date'] ?: 'Not set') ?></td><td><?= status_badge($task['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php app_footer(); ?>
