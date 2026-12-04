<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app_layout.php';
$admin = require_role('administrator'); $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'create') {
        $name = trim((string)($_POST['name'] ?? '')); $email = strtolower(trim((string)($_POST['email'] ?? ''))); $password = (string)($_POST['password'] ?? ''); $role = (string)($_POST['role'] ?? '');
        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a name and a valid email address.';
        elseif (!in_array($role, ['intern','supervisor','administrator'], true)) $error = 'Choose a valid role.';
        elseif (strlen($password) < 8) $error = 'Choose a password with at least 8 characters.';
        else {
            try {
                $insert = database()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)');
                $insert->execute(['name' => $name, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role]);
                flash_message('Account created. Share the temporary password privately with the user.');
                redirect_to(app_url('admin/users.php'));
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') $error = 'That email is already in use.'; else throw $exception;
            }
        }
    } elseif ($action === 'toggle') {
        $targetId = posted_id('user_id');
        $find = database()->prepare('SELECT role, is_active FROM users WHERE id = :id LIMIT 1'); $find->execute(['id' => $targetId]); $target = $find->fetch();
        if (!$target) $error = 'Account not found.';
        elseif ((int)$target['is_active'] === 1 && $targetId === (int)$admin['id']) $error = 'You cannot deactivate your own account.';
        elseif ((int)$target['is_active'] === 1 && $target['role'] === 'administrator' && (int)database()->query("SELECT COUNT(*) FROM users WHERE role = 'administrator' AND is_active = 1")->fetchColumn() <= 1) $error = 'At least one active administrator must remain.';
        else {
            $newActive = (int)$target['is_active'] === 1 ? 0 : 1;
            $update = database()->prepare('UPDATE users SET is_active = :active WHERE id = :id');
            $update->execute(['active' => $newActive, 'id' => $targetId]);
            if ($newActive === 0) { $revoke = database()->prepare('DELETE FROM remember_tokens WHERE user_id = :id'); $revoke->execute(['id' => $targetId]); }
            flash_message($newActive ? 'Account activated.' : 'Account deactivated.'); redirect_to(app_url('admin/users.php'));
        }
    } elseif ($action === 'reset_password') {
        $targetId = posted_id('user_id'); $password = (string)($_POST['new_password'] ?? '');
        if (!$targetId) $error = 'Choose an account.';
        elseif (strlen($password) < 8) $error = 'Choose a password with at least 8 characters.';
        else {
            $update = database()->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
            $update->execute(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $targetId]);
            if (!$update->rowCount()) {
                $exists = database()->prepare('SELECT 1 FROM users WHERE id = :id'); $exists->execute(['id' => $targetId]);
                if (!$exists->fetchColumn()) $error = 'Account not found.';
            }
            if ($error === '') { $revoke = database()->prepare('DELETE FROM remember_tokens WHERE user_id = :id'); $revoke->execute(['id' => $targetId]); flash_message('Password changed. The user must sign in again.'); redirect_to(app_url('admin/users.php')); }
        }
    }
}
$users = database()->query('SELECT id, name, email, role, is_active, created_at FROM users ORDER BY role, name')->fetchAll();
app_header('Manage accounts');
?>
<?php if ($error !== ''): ?><div class="notice notice-error"><?= h($error) ?></div><?php endif; ?>
<section class="card"><h2>Create an account</h2><form class="form-grid" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="create"><div class="field"><label for="name">Full name</label><input id="name" name="name" maxlength="120" required></div><div class="field"><label for="email">Work email</label><input id="email" name="email" type="email" maxlength="254" required></div><div class="field"><label for="password">Temporary password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div><div class="field"><label for="role">Role</label><select id="role" name="role" required><option value="intern">Intern</option><option value="supervisor">Supervisor</option><option value="administrator">Administrator</option></select></div><div class="form-actions"><button class="button" type="submit">Create account</button></div></form></section>
<section class="card"><h2>Accounts</h2><?php if (!$users): ?><div class="empty-state">No accounts found.</div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Name / email</th><th>Role</th><th>Status</th><th>Controls</th></tr></thead><tbody><?php foreach ($users as $account): ?><tr><td><?= h($account['name']) ?><br><span class="help-text"><?= h($account['email']) ?></span></td><td><?= h(ucfirst($account['role'])) ?></td><td><?= status_badge((int)$account['is_active'] === 1 ? 'active' : 'inactive') ?></td><td><div class="button-row"><form method="post" class="inline-form" onsubmit="return confirm('Change this account’s active status?')"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int)$account['id'] ?>"><button class="button <?= (int)$account['is_active'] === 1 ? 'button-danger' : 'button-light' ?>" type="submit"><?= (int)$account['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button></form><details><summary class="button button-secondary">Reset password</summary><form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?= (int)$account['id'] ?>"><div class="field"><label>New password (8+ characters)</label><input name="new_password" type="password" minlength="8" autocomplete="new-password" required></div><button class="button" type="submit">Save new password</button></form></details></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php app_footer(); ?>
