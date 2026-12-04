<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$user = require_role('intern'); $assignment = intern_assignment((int)$user['id']); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf(); $date = (string)($_POST['entry_date'] ?? ''); $summary = trim((string)($_POST['summary'] ?? '')); $hours = filter_var($_POST['hours'] ?? null, FILTER_VALIDATE_FLOAT); $action = (string)($_POST['action'] ?? '');
    if (!$assignment) $error = 'An active internship assignment is required.';
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d') || strtotime($date) === false) $error = 'Choose a valid date that is not in the future.';
    elseif ($summary === '' || mb_strlen($summary) > 10000) $error = 'Enter a summary of up to 10,000 characters.';
    elseif ($hours === false || $hours <= 0 || $hours > 24) $error = 'Hours must be more than 0 and no more than 24.';
    elseif (!in_array($action, ['save','submit'], true)) $error = 'Choose Save draft or Submit for review.';
    else {
        $newStatus = $action === 'submit' ? 'submitted' : 'draft';
        $q = database()->prepare('SELECT id, status FROM journal_entries WHERE intern_id = :intern_id AND entry_date = :entry_date LIMIT 1');
        $q->execute(['intern_id' => $user['id'], 'entry_date' => $date]); $existing = $q->fetch();
        if ($existing && !in_array($existing['status'], ['draft','needs_revision'], true)) $error = 'This entry has already been submitted and cannot be edited.';
        elseif ($existing) {
            $update = database()->prepare('UPDATE journal_entries SET summary = :summary, hours = :hours, status = :status, review_comment = NULL, reviewed_at = NULL WHERE id = :id AND intern_id = :intern_id');
            $update->execute(['summary' => $summary, 'hours' => $hours, 'status' => $newStatus, 'id' => $existing['id'], 'intern_id' => $user['id']]);
        } else {
            $insert = database()->prepare('INSERT INTO journal_entries (intern_id, entry_date, summary, hours, status) VALUES (:intern_id, :entry_date, :summary, :hours, :status)');
            $insert->execute(['intern_id' => $user['id'], 'entry_date' => $date, 'summary' => $summary, 'hours' => $hours, 'status' => $newStatus]);
        }
        if ($error === '') { flash_message($newStatus === 'submitted' ? 'Journal submitted for review.' : 'Journal draft saved.'); redirect_to(app_url('intern/journal.php')); }
    }
}
$q = database()->prepare('SELECT * FROM journal_entries WHERE intern_id = :id ORDER BY entry_date DESC LIMIT 30'); $q->execute(['id' => $user['id']]); $entries = $q->fetchAll();
app_header('Daily journal');
?>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= h($error) ?></div><?php endif; ?>
<?php if ($assignment): ?><section class="card"><h2>Record your day</h2><form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><div class="field"><label for="entry_date">Date</label><input id="entry_date" name="entry_date" type="date" max="<?= h(date('Y-m-d')) ?>" value="<?= h($_POST['entry_date'] ?? date('Y-m-d')) ?>" required></div><div class="field"><label for="hours">Hours worked</label><input id="hours" name="hours" type="number" min="0.25" max="24" step="0.25" value="<?= h((string)($_POST['hours'] ?? '8')) ?>" required></div><div class="field field-full"><label for="summary">What did you work on?</label><textarea id="summary" name="summary" maxlength="10000" required><?= h((string)($_POST['summary'] ?? '')) ?></textarea></div><div class="form-actions"><button class="button button-secondary" name="action" value="save">Save draft</button><button class="button" name="action" value="submit">Submit for review</button></div></form></section><?php else: ?><div class="notice notice-error">You need an active internship assignment before submitting journal entries.</div><?php endif; ?>
<section class="card"><h2>Previous entries</h2><?php if (!$entries): ?><div class="empty-state">No journal entries yet.</div><?php else: foreach ($entries as $entry): ?><article class="card"><div class="card-top"><div><h3><?= h($entry['entry_date']) ?> · <?= number_format((float)$entry['hours'], 2) ?> h</h3></div><?= status_badge($entry['status']) ?></div><p><?= nl2br(h($entry['summary'])) ?></p><?php if ($entry['review_comment']): ?><p class="review-comment"><strong>Supervisor feedback:</strong> <?= nl2br(h($entry['review_comment'])) ?></p><?php endif; ?></article><?php endforeach; endif; ?></section>
<?php app_footer(); ?>
