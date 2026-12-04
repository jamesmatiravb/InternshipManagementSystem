<?php
declare(strict_types=1);
require_once __DIR__ . '/workflow.php';

function app_header(string $title): void
{
    $user = require_login();
    $menus = [
        'intern' => [
            ['Intern home', 'intern/dashboard.php'],
            ['My tasks', 'intern/tasks.php'],
            ['Attendance', 'intern/attendance.php'],
            ['Progress', 'intern/progress.php'],
            ['Daily journal', 'intern/journal.php'],
            ['Leave requests', 'intern/leave.php'],
        ],
        'supervisor' => [
            ['Supervisor home', 'supervisor/dashboard.php'],
            ['Assign tasks', 'supervisor/tasks.php'],
            ['Review submissions', 'supervisor/reviews.php'],
        ],
        'administrator' => [
            ['Admin home', 'admin/dashboard.php'],
            ['Accounts', 'admin/users.php'],
            ['Internships', 'admin/internships.php'],
            ['Reports', 'admin/reports.php'],
        ],
    ];
    $links = $menus[$user['role']] ?? [];
    $flash = $_SESSION['flash_message'] ?? '';
    $flashType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?= h($title) ?> | InternHub</title>
      <link rel="stylesheet" href="<?= h(app_url('assets/css/app.css')) ?>">
    </head>
    <body>
      <header class="app-header">
        <a class="app-brand" href="<?= h(app_url($links[0][1] ?? 'login.php')) ?>"><span class="app-brand-mark">IH</span> InternHub</a>
        <div class="account-menu"><span><?= h($user['name']) ?> <small><?= h(ucfirst($user['role'])) ?></small></span>
          <form action="<?= h(app_url('auth/sign_out.php')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <button class="button button-light" type="submit">Sign out</button>
          </form>
        </div>
      </header>
      <div class="app-shell">
        <nav class="side-nav" aria-label="Workspace">
          <?php foreach ($links as [$label, $path]): ?>
            <a href="<?= h(app_url($path)) ?>"><?= h($label) ?></a>
          <?php endforeach; ?>
        </nav>
        <main class="app-main">
          <div class="page-heading"><div><p class="eyebrow">INTERNHUB WORKSPACE</p><h1><?= h($title) ?></h1></div></div>
          <?php if ($flash !== ''): ?><div class="notice notice-<?= h($flashType) ?>" role="status"><?= h($flash) ?></div><?php endif; ?>
    <?php
}

function app_footer(): void
{
    ?>
        </main>
      </div>
    </body>
    </html>
    <?php
}

function status_badge(string $status): string
{
    $labels = [
        'todo' => 'To do', 'in_progress' => 'In progress', 'submitted' => 'Submitted',
        'needs_revision' => 'Needs revision', 'approved' => 'Approved',
        'pending' => 'Pending review', 'rejected' => 'Declined', 'draft' => 'Draft',
        'active' => 'Active', 'inactive' => 'Inactive', 'completed' => 'Completed',
    ];
    return '<span class="badge badge-' . h($status) . '">' . h($labels[$status] ?? ucfirst(str_replace('_', ' ', $status))) . '</span>';
}

function posted_id(string $key = 'id'): int
{
    $value = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
    return $value === false || $value === null ? 0 : (int)$value;
}
