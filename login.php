<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user() !== null) {
    header('Location: dashboard.php');
    exit;
}
$loginError = isset($_GET['disabled']) ? 'This account is inactive. Ask an administrator for help.' : (isset($_GET['error']) ? 'The email, password, or selected role is incorrect.' : '');
$accountCreated = isset($_GET['created']);
$setupAvailable = !administrator_exists();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#11213f">
  <title>Sign in | InternHub</title>
  <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
  <main class="login-layout">
    <section class="brand-panel" aria-label="About InternHub">
      <a class="brand" href="login.php" aria-label="InternHub home">
        <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 17v-3m7 3V7m7 10v-7"/></svg></span>
        <span>InternHub</span>
      </a>

      <div class="brand-copy">
        <p class="eyebrow">INTERNSHIP <span>/</span> OPERATIONS</p>
        <h1>A clear view of<br class="desktop-break"> every internship.</h1>
        <p class="intro">Give interns and supervisors one place to track assignments, attendance, and performance.</p>

        <div class="workspace-card">
          <div class="workspace-heading"><span>WORKSPACE AT A GLANCE</span><span class="status"><i></i> IN PROGRESS</span></div>
          <div class="stats">
            <article class="stat-card"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h17M7 15l4-4 3 2 6-7"/></svg><strong>72%</strong><span>Hours completed</span></article>
            <article class="stat-card"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/></svg><strong>12 / 18</strong><span>Tasks completed</span></article>
            <article class="stat-card"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><strong>288 h</strong><span>Hours logged</span></article>
          </div>
          <div class="progress-track" role="img" aria-label="72 percent complete"><span></span></div>
        </div>
      </div>
      <p class="brand-footer">Internship Task, Attendance, and Performance Monitoring System</p>
    </section>

    <section class="form-panel" aria-labelledby="form-title">
      <div class="form-wrap">
        <p class="form-eyebrow">SECURE WORKSPACE</p>
        <h2 id="form-title">Sign in to InternHub</h2>
        <p class="form-intro">Use your organization account to continue.</p>

        <?php if ($accountCreated): ?><p class="form-message" role="status">Administrator account created. Sign in with the email and password you just chose.</p><?php endif; ?>
        <?php if ($loginError !== ''): ?><p class="form-message" role="alert"><?= h($loginError) ?></p><?php endif; ?>
        <form id="login-form" action="auth/login_handler.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="role" id="selected-role" value="intern">
          <fieldset class="role-field">
            <legend>Sign in as</legend>
            <div class="role-selector" role="group" aria-label="Choose your role">
              <button type="button" class="role-option is-selected" aria-pressed="true" data-role="intern">Intern</button>
              <button type="button" class="role-option" aria-pressed="false" data-role="supervisor">Supervisor</button>
              <button type="button" class="role-option" aria-pressed="false" data-role="administrator">Administrator</button>
            </div>
          </fieldset>

          <label class="input-label" for="email">Work email</label>
          <input id="email" name="email" type="email" autocomplete="username" placeholder="name@company.com" required>

          <label class="input-label password-label" for="password">Password</label>
          <div class="password-wrap">
            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
            <button class="show-password" type="button" aria-label="Show password" aria-pressed="false">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
            </button>
          </div>

          <div class="form-options">
            <label class="remember"><input type="checkbox" name="remember" value="1"> <span>Remember me</span></label>
            <button type="button" class="text-button" id="forgot-button">Forgot password?</button>
          </div>
          <button class="submit-button" type="submit">Sign in <span aria-hidden="true">›</span></button>
          <p class="form-message" id="form-message" role="status" aria-live="polite"></p>
        </form>
        <p class="contact-line">Need access? Contact your administrator<?php if ($setupAvailable): ?> · <a href="setup.php">Set up the first administrator</a><?php endif; ?></p>
      </div>
    </section>
  </main>
  <script src="assets/js/login.js" defer></script>
</body>
</html>
