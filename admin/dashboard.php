<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
require_role('administrator');
$counts = [];
foreach (['intern','supervisor','administrator'] as $role) {
    $q = database()->prepare('SELECT COUNT(*) FROM users WHERE role = :role AND is_active = 1'); $q->execute(['role' => $role]); $counts[$role] = (int)$q->fetchColumn();
}
$internships = (int)database()->query("SELECT COUNT(*) FROM internships WHERE status = 'active'")->fetchColumn();
$q = database()->query("SELECT COUNT(*) FROM tasks WHERE status = 'submitted'"); $reviews = (int)$q->fetchColumn();
app_header('Administrator dashboard');
?>
<section class="stat-grid"><article class="stat-card"><span class="stat-label">Active interns</span><strong><?= $counts['intern'] ?></strong></article><article class="stat-card"><span class="stat-label">Supervisors</span><strong><?= $counts['supervisor'] ?></strong></article><article class="stat-card"><span class="stat-label">Active internships</span><strong><?= $internships ?></strong></article><article class="stat-card"><span class="stat-label">Submitted tasks to review</span><strong><?= $reviews ?></strong></article></section>
<section class="grid grid-2"><article class="card"><h2>Accounts</h2><p>Create accounts, reset passwords, and activate or deactivate users.</p><a class="button button-light" href="<?= h(app_url('admin/users.php')) ?>">Manage accounts</a></article><article class="card"><h2>Internship assignments</h2><p>Assign each intern to a supervisor and set the dates and required hours.</p><a class="button button-light" href="<?= h(app_url('admin/internships.php')) ?>">Manage internships</a></article><article class="card"><h2>Reports</h2><p>Review hours, tasks, attendance, and leave across the program.</p><a class="button button-light" href="<?= h(app_url('admin/reports.php')) ?>">Open reports</a></article></section>
<?php app_footer(); ?>
