<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$user = require_role('intern'); $assignment = intern_assignment((int)$user['id']); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    if (!$assignment) { $error = 'An active internship assignment is required to record attendance.'; }
    elseif (($_POST['action'] ?? '') === 'clock_in') {
        $note = trim((string)($_POST['note'] ?? ''));
        try {
            $q = database()->prepare('INSERT INTO attendance (intern_id, attendance_date, clock_in, note) VALUES (:id, CURDATE(), CURTIME(), :note)');
            $q->execute(['id' => $user['id'], 'note' => $note === '' ? null : mb_substr($note, 0, 500)]);
            flash_message('You are clocked in. Remember to clock out at the end of your day.');
            redirect_to(app_url('intern/attendance.php'));
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') $error = 'You already have an attendance record for today.';
            else throw $exception;
        }
    } elseif (($_POST['action'] ?? '') === 'clock_out') {
        $q = database()->prepare("UPDATE attendance SET clock_out = CURTIME() WHERE intern_id = :id AND attendance_date = CURDATE() AND clock_out IS NULL AND status = 'pending'");
        $q->execute(['id' => $user['id']]);
        if ($q->rowCount()) { flash_message('You are clocked out. Your attendance is ready for supervisor review.'); redirect_to(app_url('intern/attendance.php')); }
        $error = 'You are not currently clocked in, or this attendance was already reviewed.';
    }
}
$q = database()->prepare('SELECT * FROM attendance WHERE intern_id = :id AND attendance_date = CURDATE() LIMIT 1');
$q->execute(['id' => $user['id']]); $today = $q->fetch();
$q = database()->prepare('SELECT attendance_date, clock_in, clock_out, status, review_comment FROM attendance WHERE intern_id = :id ORDER BY attendance_date DESC LIMIT 30');
$q->execute(['id' => $user['id']]); $history = $q->fetchAll();
app_header('Attendance');
?>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= h($error) ?></div><?php endif; ?>
<?php if (!$assignment): ?><div class="notice notice-error">You need an active internship assignment before recording attendance.</div>
<?php elseif (!$today): ?><section class="card"><h2>Start today</h2><p class="muted">Clock in once when you begin your internship day.</p><form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="clock_in"><div class="field field-full"><label for="note">Note (optional)</label><input id="note" name="note" maxlength="500" placeholder="For example: arrived at assigned site"></div><div class="form-actions"><button class="button" type="submit">Clock in</button></div></form></section>
<?php elseif (!$today['clock_out']): ?><section class="card"><h2>Today’s attendance</h2><p>Clocked in at <strong><?= h($today['clock_in']) ?></strong>.</p><form method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="clock_out"><button class="button" type="submit">Clock out</button></form></section>
<?php else: ?><section class="card"><h2>Today’s attendance</h2><p><?= h($today['clock_in']) ?> – <?= h($today['clock_out']) ?> · <?= status_badge($today['status']) ?></p><?php if ($today['review_comment']): ?><p class="review-comment"><?= nl2br(h($today['review_comment'])) ?></p><?php endif; ?></section><?php endif; ?>
<section class="card"><h2>Recent attendance</h2><?php if (!$history): ?><div class="empty-state">Your attendance records will appear here.</div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Date</th><th>In</th><th>Out</th><th>Status</th><th>Feedback</th></tr></thead><tbody><?php foreach ($history as $row): ?><tr><td><?= h($row['attendance_date']) ?></td><td><?= h($row['clock_in']) ?></td><td><?= h($row['clock_out'] ?: '—') ?></td><td><?= status_badge($row['status']) ?></td><td><?= h($row['review_comment'] ?: '—') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php app_footer(); ?>
