<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$user = require_role('supervisor'); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf(); $kind = (string)($_POST['kind'] ?? ''); $id = posted_id(); $action = (string)($_POST['action'] ?? ''); $comment = trim((string)($_POST['comment'] ?? ''));
    $resultStatus = null; $table = null;
    if ($kind === 'task' && in_array($action, ['approve','revise'], true)) { $table = 'tasks'; $resultStatus = $action === 'approve' ? 'approved' : 'needs_revision'; }
    elseif ($kind === 'attendance' && in_array($action, ['approve','reject'], true)) { $table = 'attendance'; $resultStatus = $action === 'approve' ? 'approved' : 'rejected'; }
    elseif ($kind === 'journal' && in_array($action, ['approve','revise'], true)) { $table = 'journal_entries'; $resultStatus = $action === 'approve' ? 'approved' : 'needs_revision'; }
    elseif ($kind === 'leave' && in_array($action, ['approve','reject'], true)) { $table = 'leave_requests'; $resultStatus = $action === 'approve' ? 'approved' : 'rejected'; }
    if (!$table || !$id || mb_strlen($comment) > 5000) $error = 'The review details are invalid.';
    else {
        if ($kind === 'task') {
            $check = database()->prepare("SELECT id FROM tasks WHERE id = :id AND supervisor_id = :supervisor_id AND status = 'submitted' LIMIT 1");
        } else {
            $tableName = ['attendance' => 'attendance', 'journal' => 'journal_entries', 'leave' => 'leave_requests'][$kind];
            $statusClause = $kind === 'attendance' ? " AND r.status = 'pending' AND r.clock_out IS NOT NULL" : ($kind === 'journal' ? " AND r.status = 'submitted'" : " AND r.status = 'pending'");
            $check = database()->prepare("SELECT r.id FROM {$tableName} r JOIN internships i ON i.intern_id = r.intern_id WHERE r.id = :id AND i.supervisor_id = :supervisor_id AND i.status = 'active'{$statusClause} LIMIT 1");
        }
        $check->execute(['id' => $id, 'supervisor_id' => $user['id']]);
        if (!$check->fetchColumn()) $error = 'This item is not awaiting your review.';
        else {
            if ($kind === 'task') {
                $update = database()->prepare('UPDATE tasks SET status = :status, review_comment = :comment, reviewed_at = NOW(), reviewed_by = :reviewer_id WHERE id = :id AND supervisor_id = :supervisor_id');
            } elseif ($kind === 'attendance') {
                $update = database()->prepare('UPDATE attendance a JOIN internships i ON i.intern_id = a.intern_id SET a.status = :status, a.review_comment = :comment, a.reviewed_at = NOW(), a.reviewed_by = :reviewer_id WHERE a.id = :id AND i.supervisor_id = :supervisor_id');
            } elseif ($kind === 'journal') {
                $update = database()->prepare('UPDATE journal_entries j JOIN internships i ON i.intern_id = j.intern_id SET j.status = :status, j.review_comment = :comment, j.reviewed_at = NOW(), j.reviewed_by = :reviewer_id WHERE j.id = :id AND i.supervisor_id = :supervisor_id');
            } else {
                $update = database()->prepare('UPDATE leave_requests l JOIN internships i ON i.intern_id = l.intern_id SET l.status = :status, l.review_comment = :comment, l.reviewed_at = NOW(), l.reviewed_by = :reviewer_id WHERE l.id = :id AND i.supervisor_id = :supervisor_id');
            }
            $params = ['status' => $resultStatus, 'comment' => $comment ?: null, 'id' => $id, 'supervisor_id' => $user['id']];
            $params['reviewer_id'] = $user['id'];
            $update->execute($params);
            flash_message('Review saved.'); redirect_to(app_url('supervisor/reviews.php'));
        }
    }
}
$id = (int)$user['id'];
$q = database()->prepare("SELECT t.id, t.title AS label, t.description AS detail, t.due_date AS date_value, t.created_at, u.name AS intern_name, 'task' AS kind FROM tasks t JOIN users u ON u.id = t.intern_id WHERE t.supervisor_id = :id AND t.status = 'submitted'"); $q->execute(['id' => $id]); $pending = $q->fetchAll();
$q = database()->prepare("SELECT a.id, 'Attendance' AS label, CONCAT('Clocked in ', a.clock_in, ' and out ', a.clock_out) AS detail, a.attendance_date AS date_value, a.created_at, u.name AS intern_name, 'attendance' AS kind FROM attendance a JOIN internships i ON i.intern_id = a.intern_id JOIN users u ON u.id = a.intern_id WHERE i.supervisor_id = :id AND i.status = 'active' AND a.status = 'pending' AND a.clock_out IS NOT NULL"); $q->execute(['id' => $id]); $pending = array_merge($pending, $q->fetchAll());
$q = database()->prepare("SELECT j.id, 'Daily journal' AS label, j.summary AS detail, j.entry_date AS date_value, j.created_at, u.name AS intern_name, 'journal' AS kind FROM journal_entries j JOIN internships i ON i.intern_id = j.intern_id JOIN users u ON u.id = j.intern_id WHERE i.supervisor_id = :id AND i.status = 'active' AND j.status = 'submitted'"); $q->execute(['id' => $id]); $pending = array_merge($pending, $q->fetchAll());
$q = database()->prepare("SELECT l.id, 'Leave request' AS label, l.reason AS detail, l.start_date AS date_value, l.created_at, u.name AS intern_name, 'leave' AS kind FROM leave_requests l JOIN internships i ON i.intern_id = l.intern_id JOIN users u ON u.id = l.intern_id WHERE i.supervisor_id = :id AND i.status = 'active' AND l.status = 'pending'"); $q->execute(['id' => $id]); $pending = array_merge($pending, $q->fetchAll());
app_header('Review submissions');
?>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= h($error) ?></div><?php endif; ?>
<?php if (!$pending): ?><div class="empty-state">Nothing is waiting for review.</div><?php endif; ?>
<?php foreach ($pending as $item): ?>
<article class="card review-card"><div class="card-top"><div><h2><?= h($item['label']) ?> · <?= h($item['intern_name']) ?></h2><p class="muted"><?= h($item['date_value'] ?: substr($item['created_at'], 0, 10)) ?></p></div><?= status_badge('pending') ?></div><p><?= nl2br(h($item['detail'])) ?></p>
<form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="kind" value="<?= h($item['kind']) ?>"><div class="field field-full"><label for="comment-<?= (int)$item['id'] ?>-<?= h($item['kind']) ?>">Feedback (optional)</label><textarea id="comment-<?= (int)$item['id'] ?>-<?= h($item['kind']) ?>" name="comment" maxlength="5000"></textarea></div><div class="form-actions"><button class="button" name="action" value="approve">Approve</button><?php if ($item['kind'] === 'task' || $item['kind'] === 'journal'): ?><button class="button button-secondary" name="action" value="revise">Request changes</button><?php else: ?><button class="button button-danger" name="action" value="reject">Decline</button><?php endif; ?></div></form></article>
<?php endforeach; ?>
<?php app_footer(); ?>
