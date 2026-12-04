<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
require_role('administrator'); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf(); $internId = filter_input(INPUT_POST, 'intern_id', FILTER_VALIDATE_INT) ?: 0; $supervisorId = filter_input(INPUT_POST, 'supervisor_id', FILTER_VALIDATE_INT) ?: 0; $start = (string)($_POST['start_date'] ?? ''); $end = (string)($_POST['end_date'] ?? ''); $hours = filter_var($_POST['required_hours'] ?? null, FILTER_VALIDATE_FLOAT);
    if (!$internId || !$supervisorId) $error = 'Choose an intern and supervisor.';
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || strtotime($start) === false || ($end !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || strtotime($end) === false || $end < $start))) $error = 'Enter valid internship dates.';
    elseif ($hours === false || $hours < 0 || $hours > 100000) $error = 'Enter a valid required-hours total.';
    else {
        $q = database()->prepare("SELECT COUNT(*) FROM users WHERE id = :id AND role = 'intern' AND is_active = 1"); $q->execute(['id' => $internId]); $internValid = (int)$q->fetchColumn() === 1;
        $q = database()->prepare("SELECT COUNT(*) FROM users WHERE id = :id AND role = 'supervisor' AND is_active = 1"); $q->execute(['id' => $supervisorId]); $supervisorValid = (int)$q->fetchColumn() === 1;
        if (!$internValid || !$supervisorValid) $error = 'Only active intern and supervisor accounts can be assigned.';
        else {
            $q = database()->prepare("INSERT INTO internships (intern_id, supervisor_id, start_date, end_date, required_hours, status) VALUES (:intern_id, :supervisor_id, :start_date, :end_date, :required_hours, 'active') ON DUPLICATE KEY UPDATE supervisor_id = VALUES(supervisor_id), start_date = VALUES(start_date), end_date = VALUES(end_date), required_hours = VALUES(required_hours), status = 'active'");
            $q->execute(['intern_id' => $internId, 'supervisor_id' => $supervisorId, 'start_date' => $start, 'end_date' => $end ?: null, 'required_hours' => $hours]);
            flash_message('Internship assignment saved.'); redirect_to(app_url('admin/internships.php'));
        }
    }
}
$interns = database()->query("SELECT id,name FROM users WHERE role = 'intern' AND is_active = 1 ORDER BY name")->fetchAll();
$supervisors = database()->query("SELECT id,name FROM users WHERE role = 'supervisor' AND is_active = 1 ORDER BY name")->fetchAll();
$assignments = database()->query('SELECT i.*, intern.name AS intern_name, intern.email AS intern_email, supervisor.name AS supervisor_name FROM internships i JOIN users intern ON intern.id = i.intern_id JOIN users supervisor ON supervisor.id = i.supervisor_id ORDER BY i.status, intern.name')->fetchAll();
app_header('Internship assignments');
?>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= h($error) ?></div><?php endif; ?>
<section class="card"><h2>Assign or update an internship</h2><?php if (!$interns || !$supervisors): ?><div class="empty-state">Create at least one active intern and one active supervisor account first.</div><?php else: ?><form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><div class="field"><label for="intern_id">Intern</label><select name="intern_id" id="intern_id" required><?php foreach ($interns as $intern): ?><option value="<?= (int)$intern['id'] ?>"><?= h($intern['name']) ?></option><?php endforeach; ?></select></div><div class="field"><label for="supervisor_id">Supervisor</label><select name="supervisor_id" id="supervisor_id" required><?php foreach ($supervisors as $supervisor): ?><option value="<?= (int)$supervisor['id'] ?>"><?= h($supervisor['name']) ?></option><?php endforeach; ?></select></div><div class="field"><label for="start_date">Start date</label><input type="date" id="start_date" name="start_date" required></div><div class="field"><label for="end_date">End date (optional)</label><input type="date" id="end_date" name="end_date"></div><div class="field"><label for="required_hours">Required hours</label><input type="number" id="required_hours" name="required_hours" min="0" step="0.25" value="0" required></div><div class="form-actions"><button class="button" type="submit">Save assignment</button></div></form><?php endif; ?></section>
<section class="card"><h2>Current assignments</h2><?php if (!$assignments): ?><div class="empty-state">No internships assigned yet.</div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Intern</th><th>Supervisor</th><th>Dates</th><th>Required hours</th><th>Status</th></tr></thead><tbody><?php foreach ($assignments as $assignment): ?><tr><td><?= h($assignment['intern_name']) ?><br><span class="help-text"><?= h($assignment['intern_email']) ?></span></td><td><?= h($assignment['supervisor_name']) ?></td><td><?= h($assignment['start_date']) ?> – <?= h($assignment['end_date'] ?: 'No end date') ?></td><td><?= number_format((float)$assignment['required_hours'], 2) ?></td><td><?= status_badge($assignment['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php app_footer(); ?>
