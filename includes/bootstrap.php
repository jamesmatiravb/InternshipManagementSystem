<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db_connection.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['httponly' => true, 'secure' => $isHttps, 'samesite' => 'Lax', 'path' => '/']);
    session_start();
}
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function require_valid_csrf(): void
{
    $provided = $_POST['csrf_token'] ?? '';
    if (!is_string($provided) || !hash_equals(csrf_token(), $provided)) { http_response_code(400); exit('This form expired. Refresh the page and try again.'); }
}
function current_user(): ?array { return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null; }
function require_login(): array
{
    $user = current_user();
    if ($user === null) { header('Location: /InternshipManagementSystem/login.php'); exit; }
    $check = database()->prepare('SELECT is_active FROM users WHERE id = :id LIMIT 1');
    $check->execute(['id' => $user['id']]);
    if ((int)$check->fetchColumn() !== 1) {
        $_SESSION = [];
        session_destroy();
        header('Location: /InternshipManagementSystem/login.php?disabled=1');
        exit;
    }
    return $user;
}
function require_role(string $role): array
{
    $user = require_login();
    if (($user['role'] ?? '') !== $role) { http_response_code(403); exit('You do not have permission to view this page.'); }
    return $user;
}
function administrator_exists(): bool
{
    return database()->query("SELECT 1 FROM users WHERE role = 'administrator' LIMIT 1")->fetchColumn() !== false;
}
function expire_remember_cookie(): void
{
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie('ims_remember', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
}
function issue_remember_token(int $userId): void
{
    $selector = bin2hex(random_bytes(12)); $validator = bin2hex(random_bytes(32));
    $statement = database()->prepare('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (:user_id, :selector, :token_hash, :expires_at)');
    $statement->execute(['user_id' => $userId, 'selector' => $selector, 'token_hash' => hash('sha256', $validator), 'expires_at' => (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s')]);
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie('ims_remember', $selector . ':' . $validator, ['expires' => time() + 2592000, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
}
function clear_remember_token(): void
{
    $cookie = $_COOKIE['ims_remember'] ?? '';
    if (is_string($cookie) && preg_match('/^([a-f0-9]{24}):[a-f0-9]{64}$/', $cookie, $parts)) {
        $delete = database()->prepare('DELETE FROM remember_tokens WHERE selector = :selector');
        $delete->execute(['selector' => $parts[1]]);
    }
    expire_remember_cookie();
}
function restore_remembered_session(): void
{
    if (current_user() !== null) return;
    $cookie = $_COOKIE['ims_remember'] ?? '';
    if (!is_string($cookie) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $cookie, $parts)) return;
    $query = database()->prepare('SELECT t.user_id, t.token_hash, u.id, u.name, u.email, u.role FROM remember_tokens t JOIN users u ON u.id = t.user_id WHERE t.selector = :selector AND t.expires_at > NOW() AND u.is_active = 1 LIMIT 1');
    $query->execute(['selector' => $parts[1]]); $record = $query->fetch();
    if (!$record || !hash_equals($record['token_hash'], hash('sha256', $parts[2]))) { clear_remember_token(); return; }
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$record['id'], 'name' => $record['name'], 'email' => $record['email'], 'role' => $record['role']];
    $delete = database()->prepare('DELETE FROM remember_tokens WHERE selector = :selector'); $delete->execute(['selector' => $parts[1]]);
    issue_remember_token((int)$record['id']);
}
restore_remembered_session();
