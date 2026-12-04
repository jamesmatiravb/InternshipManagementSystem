<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../login.php'); exit; }
require_valid_csrf();
$email = strtolower(trim((string)($_POST['email'] ?? ''))); $password = (string)($_POST['password'] ?? ''); $role = (string)($_POST['role'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['intern', 'supervisor', 'administrator'], true) || $password === '') { header('Location: ../login.php?error=1'); exit; }
$query = database()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email AND is_active = 1 LIMIT 1');
$query->execute(['email' => $email]); $user = $query->fetch();
if (!$user || $user['role'] !== $role || !password_verify($password, $user['password_hash'])) { header('Location: ../login.php?error=1'); exit; }
session_regenerate_id(true);
$_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']];
if (isset($_POST['remember']) && $_POST['remember'] === '1') issue_remember_token((int)$user['id']); else clear_remember_token();
header('Location: ../dashboard.php'); exit;
