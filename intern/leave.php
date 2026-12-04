<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$user = require_role('intern'); $assignment = intern_assignment((int)$user['id']); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf(); $start = (string)($_POST['start_date'] ?? ''); $end = (string)($_POST['end_date'] ?? ''); $reason = trim((string)($_POST['reason'] ?? ''));
    if (!$assignment) $error = 'An active internship assignment is required.';
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || strtotime($start) === false || strtotime($end) === false || $start < date('Y-m-d') || $end < $start) $error = 'Choose valid future or current dates, with the end on or after the start.';
    elseif ($reason === '' || mb_strlen($reason) > 5000) $error = 'Enter a reason of up to 5,000 characters.';
    else {
        $q = database()->prepare('INSERT INTO leave_requests (intern_id, start_date, end_date, reason) VALUES (:intern_id, :start_date, :end_date, :reason)');
        $q->execute(['intern_id' => $user['id'], 'start_date' => $start, 'end_date' => $end, 'reason' => $reason]);
        flash_message('Leave request sent to your supervisor.'); redirect_to(app_url('intern/leave.php'));
    }
}
$q = database()->prepare('SELECT * FROM leave_requests WHERE intern_id = :id ORDER BY created_at DESC LIMIT 30'); $q->execute(['id' => $user['id']]); $requests = $q->fetchAll();
app_header('Leave requests');
?>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= h($error) ?></div><?php endif; ?>
<?php if ($assignment): ?><section class="card"><h2>Request leave</h2><form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><div class="field"><label for="start_date">First day</label><input id="start_date" name="start_date" type="date" min="<?= h(date('Y-m-d')) ?>" required></div><div class="field"><label for="end_date">Last day</label><input id="end_date" name="end_date" type="date" min="<?= h(date('Y-m-d')) ?>" required></div><div class="field field-full"><label for="reason">Reason</label><textarea id="reason" name="reason" maxlength="5000" required></textarea></div><div class="form-actions"><button class="button" type="submit">Send request</button></div></form></section><?php else: ?><div class="notice notice-error">You need an active internship assignment before requesting leave.</div><?php endif; ?>
<section class="card"><h2>Your requests</h2><?php if (!$requests): ?><div class="empty-state">No leave requests yet.</div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Dates</th><th>Reason</th><th>Status</th><th>Supervisor feedback</th></tr></thead><tbody><?php foreach ($requests as $request): ?><tr><td><?= h($request['start_date']) ?> – <?= h($request['end_date']) ?></td><td><?= nl2br(h($request['reason'])) ?></td><td><?= status_badge($request['status']) ?></td><td><?= h($request['review_comment'] ?: '—') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php app_footer(); ?>
