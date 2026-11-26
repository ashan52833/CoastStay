<?php
require_once __DIR__ . '/config.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'my-bookings.php');
}

$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_verify()) { $errors[] = 'Your session expired. Please try again.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email address.'; }
    if ($password === '') { $errors[] = 'Please enter your password.'; }

    if (!$errors) {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $found = $stmt->fetch();

        if ($found && password_verify($password, $found['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int) $found['user_id'];
            $_SESSION['user_role'] = $found['role'];
            unset($_SESSION['csrf']);

            $greet = $found['role'] === 'admin'
                ? 'Welcome back to the admin console.'
                : 'Welcome back, ' . e(explode(' ', $found['name'])[0]) . '.';
            flash('success', $greet);
            $intended = $_SESSION['intended'] ?? null;
            unset($_SESSION['intended']);

            if ($found['role'] === 'admin') { redirect('admin/index.php'); }
            redirect($intended && str_starts_with($intended, '/') ? $intended : 'my-bookings.php');
        }
        // Uniform message — never reveal which part was wrong.
        $errors[] = 'Those details did not match an account. Please check and try again.';
    }
}

$page = 'login';
$pageTitle = 'Sign in — ' . SITE_NAME;
$pageDesc = 'Sign in to manage your bookings at Villa Nila.';
include __DIR__ . '/includes/header.php';
?>

<section class="auth">
  <div class="auth__media">
    <img src="assets/img/room-loft.jpg" alt="Sunrise Loft at Villa Nila">
    <div class="auth__quote">
      <div class="stars" style="font-size:13px">★★★★★</div>
      <p>“We cancelled the rest of the trip and stayed another four nights.”</p>
      <span>— Sofia L. · Beachfront Family Villa</span>
    </div>
  </div>

  <div class="auth__panel">
    <div class="auth__box">
      <a href="index.php" class="link-arrow" style="font-size:10.5px;border:0;padding:0;color:var(--ink-mute)">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:13px;height:13px;transform:rotate(180deg)"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        Back to the villa
      </a>

      <h1 class="display-md mt-24">Welcome back.</h1>
      <p style="font-size:14px;color:var(--ink-mute);margin-top:12px">
        Sign in to see your bookings, or
        <a href="register.php" style="color:var(--terra);text-decoration:underline;text-underline-offset:3px">create an account</a>.
      </p>

      <?php if ($errors): ?>
        <div class="alert alert--error mt-24">
          <span class="alert__icon">!</span>
          <div><?php foreach ($errors as $e2): ?><div><?= e($e2) ?></div><?php endforeach; ?></div>
        </div>
      <?php endif; ?>

      <form method="post" action="login.php" data-validate class="mt-32">
        <?= csrf_field() ?>

        <div class="form-row">
          <label for="email">Email address</label>
          <input type="email" id="email" name="email" required value="<?= e($email) ?>"
                 autocomplete="email" placeholder="you@example.com" autofocus>
          <span class="err-msg">Please enter a valid email address.</span>
        </div>

        <div class="form-row mt-16">
          <label for="password">Password</label>
          <div class="pw-wrap">
            <input type="password" id="password" name="password" required autocomplete="current-password"
                   placeholder="Your password">
            <button type="button" class="pw-toggle" data-target="password" aria-label="Show password">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <span class="err-msg">Please enter your password.</span>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:18px;gap:12px">
          <label class="checkline" style="font-size:12.5px">
            <input type="checkbox" name="remember"> Keep me signed in
          </label>
          <a href="contact.php" style="font-size:12.5px;color:var(--ink-mute);text-decoration:underline;text-underline-offset:3px">Forgot password?</a>
        </div>

        <button type="submit" class="btn btn--terra btn--block mt-24">Sign in</button>
      </form>

      <!--<div class="demo-creds">
        <div class="card__title-sm" style="margin-bottom:11px">Demo accounts</div>
        <div style="display:flex;flex-direction:column;gap:7px">
          <button type="button" class="demo-cred" data-email="nimal@example.com" data-password="Guest@123">
            <span><strong>Guest</strong> · nimal@example.com</span><span>Guest@123</span>
          </button>
          <button type="button" class="demo-cred" data-email="admin@villanila.lk" data-password="Admin@123">
            <span><strong>Admin</strong> · admin@villanila.lk</span><span>Admin@123</span>
          </button>
        </div>
        <p style="font-size:11px;color:var(--ink-mute);margin-top:10px;line-height:1.6">
          Tap a row to fill the form — these are seeded test accounts from <code>db_structure.sql</code>.
        </p>
      </div> -->
    </div>
  </div>
</section>

<style>
.auth{ display:grid; grid-template-columns:1fr 1fr; min-height:100svh; }
.auth__media{ position:relative; overflow:hidden; }
.auth__media img{ position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
.auth__media::after{ content:''; position:absolute; inset:0; background:linear-gradient(to top,rgba(12,24,20,.85),rgba(12,24,20,.1) 60%); }
.auth__quote{ position:absolute; bottom:44px; left:44px; right:44px; z-index:2; color:#FBF7F0; }
.auth__quote p{ font-family:var(--display); font-size:23px; font-style:italic; line-height:1.4; margin-top:14px; }
.auth__quote span{ font-size:11px; letter-spacing:.16em; text-transform:uppercase; opacity:.65; display:block; margin-top:16px; }
.auth__panel{ display:grid; place-items:center; padding:120px var(--gutter) 70px; }
.auth__box{ width:100%; max-width:420px; }
.demo-creds{ margin-top:34px; padding-top:24px; border-top:1px solid var(--line); }
.demo-cred{ display:flex; justify-content:space-between; gap:10px; width:100%; text-align:left;
  background:var(--paper-2); border:1px solid var(--line-soft); border-radius:var(--r-sm);
  padding:10px 13px; font-size:12px; color:var(--ink-soft); transition:.25s; }
.demo-cred:hover{ border-color:var(--terra); background:#fff; }
.demo-cred span:last-child{ font-family:ui-monospace,Menlo,monospace; font-size:11px; color:var(--ink-mute); }
@media (max-width:900px){ .auth{ grid-template-columns:1fr; } .auth__media{ display:none; } .auth__panel{ padding-top:130px; } }
</style>

<script>
document.querySelectorAll('.demo-cred').forEach(b => {
  b.addEventListener('click', () => {
    document.getElementById('email').value = b.dataset.email;
    document.getElementById('password').value = b.dataset.password;
    document.getElementById('password').focus();
  });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
