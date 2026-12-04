<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (administrator_exists()) { http_response_code(403); exit('Initial setup is already complete. Ask an administrator to create accounts.'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf(); $name = trim((string)($_POST['name'] ?? '')); $email = strtolower(trim((string)($_POST['email'] ?? ''))); $password = (string)($_POST['password'] ?? ''); $confirm = (string)($_POST['password_confirm'] ?? '');
    if ($name === '' || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a name and a valid email address.';
    elseif (strlen($password) < 8) $error = 'Choose a password with at least 8 characters.';
    elseif ($password !== $confirm) $error = 'The passwords do not match.';
    else {
        try {
            $insert = database()->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, 'administrator')");
            $insert->execute(['name' => $name, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
            header('Location: login.php?created=1'); exit;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') $error = 'That email is already in use.'; else throw $exception;
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Initial administrator setup | InternHub</title><link rel="stylesheet" href="assets/css/login.css"></head>
<body><main class="form-panel"><section class="form-wrap"><p class="form-eyebrow">ONE-TIME SETUP</p><h2>Create the first administrator</h2><p class="form-intro">This setup closes automatically after the first administrator account is created.</p><?php if ($error !== ''): ?><p class="form-message" role="alert"><?= h($error) ?></p><?php endif; ?>
<form method="post" action="setup.php"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><label class="input-label" for="name">Full name</label><input id="name" name="name" maxlength="120" autocomplete="name" required><label class="input-label password-label" for="email">Work email</label><input id="email" name="email" type="email" maxlength="254" autocomplete="email" required><label class="input-label password-label" for="password">Password (at least 8 characters)</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required><label class="input-label password-label" for="password_confirm">Confirm password</label><input id="password_confirm" name="password_confirm" type="password" minlength="8" autocomplete="new-password" required><button class="submit-button" type="submit" style="margin-top:22px">Create administrator</button></form><p class="contact-line"><a href="login.php">Return to sign in</a></p></section></main></body></html>
