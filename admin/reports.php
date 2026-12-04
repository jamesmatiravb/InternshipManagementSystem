<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
require_role('administrator');
$rows = database()->query("SELECT u.id, u.name, u.email, s.name AS supervisor_name, i.start_date, i.end_date, i.required_hours, i.status AS internship_status,
  (SELECT COALESCE(SUM(j.hours),0) FROM journal_entries j WHERE j.intern_id = u.id AND j.status = 'approved') AS approved_hours,
  (SELECT COUNT(*) FROM tasks t WHERE t.intern_id = u.id) AS task_count,
  (SELECT COUNT(*) FROM tasks t WHERE t.intern_id = u.id AND t.status = 'approved') AS approved_tasks,
  (SELECT COUNT(*) FROM attendance a WHERE a.intern_id = u.id AND a.status = 'approved') AS attendance_days,
  (SELECT COUNT(*) FROM leave_requests l WHERE l.intern_id = u.id AND l.status = 'approved') AS approved_leave,
  (SELECT COUNT(*) FROM leave_requests l WHERE l.intern_id = u.id AND l.status = 'pending') AS pending_leave
  FROM internships i JOIN users u ON u.id = i.intern_id JOIN users s ON s.id = i.supervisor_id ORDER BY i.status, u.name")->fetchAll();
$summary = database()->query("SELECT
  (SELECT COUNT(*) FROM users WHERE role = 'intern' AND is_active = 1) AS active_interns,
  (SELECT COUNT(*) FROM internships WHERE status = 'active') AS active_internships,
  (SELECT COALESCE(SUM(hours),0) FROM journal_entries WHERE status = 'approved') AS approved_hours,
  (SELECT COUNT(*) FROM tasks WHERE status = 'approved') AS approved_tasks,
  (SELECT COUNT(*) FROM attendance WHERE status = 'approved') AS attendance_days")->fetch();
app_header('Program reports');
?>
<section class="stat-grid"><article class="stat-card"><span class="stat-label">Active interns</span><strong><?= (int)$summary['active_interns'] ?></strong></article><article class="stat-card"><span class="stat-label">Active internships</span><strong><?= (int)$summary['active_internships'] ?></strong></article><article class="stat-card"><span class="stat-label">Approved hours</span><strong><?= number_format((float)$summary['approved_hours'], 1) ?></strong></article><article class="stat-card"><span class="stat-label">Approved attendance days</span><strong><?= (int)$summary['attendance_days'] ?></strong></article></section>
<section class="card"><h2>Internship progress</h2><?php if (!$rows): ?><div class="empty-state">Assign internships to see program reports.</div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Intern</th><th>Supervisor</th><th>Hours</th><th>Tasks</th><th>Attendance</th><th>Leave</th><th>Internship</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><?= h($row['name']) ?><br><span class="help-text"><?= h($row['email']) ?></span></td><td><?= h($row['supervisor_name']) ?></td><td><?= number_format((float)$row['approved_hours'], 1) ?> / <?= number_format((float)$row['required_hours'], 1) ?></td><td><?= (int)$row['approved_tasks'] ?> / <?= (int)$row['task_count'] ?></td><td><?= (int)$row['attendance_days'] ?> approved days</td><td><?= (int)$row['approved_leave'] ?> approved<?php if ((int)$row['pending_leave']): ?> · <?= (int)$row['pending_leave'] ?> pending<?php endif; ?></td><td><?= status_badge($row['internship_status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<p class="help-text">Hours are counted from supervisor-approved journal entries. Attendance and leave totals include approved records only.</p>
<?php app_footer(); ?>
