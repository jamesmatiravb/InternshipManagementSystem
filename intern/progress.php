<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$user = require_role('intern'); $assignment = intern_assignment((int)$user['id']);
$q = database()->prepare("SELECT COUNT(*) AS total, SUM(status = 'approved') AS approved, SUM(status = 'submitted') AS submitted, SUM(status = 'needs_revision') AS revision FROM tasks WHERE intern_id = :id");
$q->execute(['id' => $user['id']]); $tasks = $q->fetch();
$q = database()->prepare("SELECT COALESCE(SUM(hours),0) FROM journal_entries WHERE intern_id = :id AND status = 'approved'");
$q->execute(['id' => $user['id']]); $hours = (float)$q->fetchColumn();
$q = database()->prepare("SELECT COUNT(*) FROM attendance WHERE intern_id = :id AND status = 'approved'");
$q->execute(['id' => $user['id']]); $attendanceCount = (int)$q->fetchColumn();
$required = $assignment ? (float)$assignment['required_hours'] : 0.0;
$hoursPercent = $required > 0 ? min(100, (int)round($hours / $required * 100)) : 0;
$totalTasks = (int)($tasks['total'] ?? 0); $approvedTasks = (int)($tasks['approved'] ?? 0);
$taskPercent = $totalTasks > 0 ? (int)round($approvedTasks / $totalTasks * 100) : 0;
app_header('My progress');
?>
<?php if (!$assignment): ?><div class="notice notice-error">Your progress will appear after an administrator assigns your internship.</div><?php else: ?>
<section class="stat-grid"><article class="stat-card"><span class="stat-label">Approved internship hours</span><strong><?= number_format($hours, 1) ?> / <?= number_format($required, 1) ?> h</strong></article><article class="stat-card"><span class="stat-label">Approved tasks</span><strong><?= $approvedTasks ?> / <?= $totalTasks ?></strong></article><article class="stat-card"><span class="stat-label">Approved attendance days</span><strong><?= $attendanceCount ?></strong></article><article class="stat-card"><span class="stat-label">Awaiting task review</span><strong><?= (int)($tasks['submitted'] ?? 0) ?></strong></article></section>
<section class="card"><h2>Hours completed</h2><p><?= $hoursPercent ?>% of your required hours, based on approved journal entries.</p><div class="progress-bar" role="progressbar" aria-valuenow="<?= $hoursPercent ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= $hoursPercent ?>%"></span></div><p class="help-text">Required hours: <?= number_format($required, 1) ?>. Ask your supervisor to review submitted journal entries to include them here.</p></section>
<section class="card"><h2>Task completion</h2><p><?= $taskPercent ?>% of assigned tasks approved.</p><div class="progress-bar" role="progressbar" aria-valuenow="<?= $taskPercent ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= $taskPercent ?>%"></span></div><p class="help-text">Tasks needing revision: <?= (int)($tasks['revision'] ?? 0) ?>.</p></section>
<?php endif; ?>
<?php app_footer(); ?>
