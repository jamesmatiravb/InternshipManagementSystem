<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$user = require_role('supervisor'); $interns = supervisor_interns((int)$user['id']);
$q = database()->prepare("SELECT COUNT(*) FROM tasks WHERE supervisor_id = :id AND status = 'submitted'"); $q->execute(['id' => $user['id']]); $pendingTasks = (int)$q->fetchColumn();
$q = database()->prepare("SELECT COUNT(*) FROM attendance a JOIN internships i ON i.intern_id = a.intern_id WHERE i.supervisor_id = :id AND i.status = 'active' AND a.status = 'pending' AND a.clock_out IS NOT NULL"); $q->execute(['id' => $user['id']]); $pendingAttendance = (int)$q->fetchColumn();
$q = database()->prepare("SELECT COUNT(*) FROM journal_entries j JOIN internships i ON i.intern_id = j.intern_id WHERE i.supervisor_id = :id AND i.status = 'active' AND j.status = 'submitted'"); $q->execute(['id' => $user['id']]); $pendingJournals = (int)$q->fetchColumn();
$q = database()->prepare("SELECT COUNT(*) FROM leave_requests l JOIN internships i ON i.intern_id = l.intern_id WHERE i.supervisor_id = :id AND i.status = 'active' AND l.status = 'pending'"); $q->execute(['id' => $user['id']]); $pendingLeave = (int)$q->fetchColumn();
app_header('Supervisor dashboard');
?>
<section class="stat-grid"><article class="stat-card"><span class="stat-label">Assigned interns</span><strong><?= count($interns) ?></strong></article><article class="stat-card"><span class="stat-label">Task submissions</span><strong><?= $pendingTasks ?></strong></article><article class="stat-card"><span class="stat-label">Attendance reviews</span><strong><?= $pendingAttendance ?></strong></article><article class="stat-card"><span class="stat-label">Journal and leave reviews</span><strong><?= $pendingJournals + $pendingLeave ?></strong></article></section>
<section class="card"><div class="card-top"><h2>Your interns</h2><a class="button" href="<?= h(app_url('supervisor/tasks.php')) ?>">Assign a task</a></div>
<?php if (!$interns): ?><div class="empty-state">No active interns are assigned to you. Ask an administrator to set up an internship.</div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Intern</th><th>Email</th><th>Start date</th><th>Required hours</th></tr></thead><tbody><?php foreach ($interns as $intern): ?><tr><td><?= h($intern['name']) ?></td><td><?= h($intern['email']) ?></td><td><?= h($intern['start_date']) ?></td><td><?= number_format((float)$intern['required_hours'], 1) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<section class="card"><h2>Review queue</h2><p><?= $pendingTasks ?> task submissions, <?= $pendingAttendance ?> attendance records, <?= $pendingJournals ?> journals, and <?= $pendingLeave ?> leave requests need attention.</p><a class="button button-light" href="<?= h(app_url('supervisor/reviews.php')) ?>">Open review queue</a></section>
<?php app_footer(); ?>
