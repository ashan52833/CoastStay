<?php
require_once __DIR__ . '/config.php';

if (is_logged_in()) { redirect(is_admin() ? 'admin/index.php' : 'my-bookings.php'); }

$post = [
    'name'    => trim($_POST['name'] ?? ''),
    'email'   => trim($_POST['email'] ?? ''),
    'phone'   => trim($_POST['contact_number'] ?? ''),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if (!csrf_verify()) { $errors[] = 'Your session expired. Please try again.'; }

    /* --- server-side validation mirrors the JS rules --- */
    if (mb_strlen($post['name']) < 2 || mb_strlen($post['name']) > 100) {
        $errors[] = 'Please enter your full name (2–100 characters).';
    }
    if (!filter_var($post['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[+()\d][\d\s\-()]{6,19}$/', $post['phone'])) {
        $errors[] = 'Please enter a valid contact number.';
    }
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $errors[] = 'Password must be at least 8 characters and include a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT user_id FROM users WHERE email = ?');
        $check->execute([$post['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account already exists with that email. Try signing in instead.';
        }
    }

    if (!$errors) {
        $ins = db()->prepare(
            'INSERT INTO users (name, email, contact_number, password, role) VALUES (?, ?, ?, ?, \'guest\')'
        );
        $ins->execute([
            $post['name'],
            $post['email'],
            $post['phone'],
            password_hash($password, PASSWORD_DEFAULT),
        ]);

        session_regenerate_id(true);
        $_SESSION['user_id']   = (int) db()->lastInsertId();
        $_SESSION['user_role'] = 'guest';
        unset($_SESSION['csrf']);

        flash('success', 'Welcome to ' . SITE_NAME . ', ' . e(explode(' ', $post['name'])[0]) . '. Your account is ready — go ahead and pick a room.');
        redirect('rooms.php');
    }
}

$page = 'register';
$pageTitle = 'Create an account — ' . SITE_NAME;
$pageDesc = 'Create a guest account to book rooms directly with Villa Nila, Mirissa.';
include __DIR__ . '/includes/header.php';
?>

<section class="auth">
  <div class="auth__media">
    <img src="assets/img/room-family.jpg" alt="Beachfront Family Villa">
    <div class="auth__quote">
      <p>“Doors that open straight onto the sand. Our children still talk about it.”</p>
      <span>— James W. · returned three times</span>
    </div>
  </div>

  <div class="auth__panel">
    <div class="auth__box">
      <a href="index.php" class="link-arrow" style="font-size:10.5px;border:0;padding:0;color:var(--ink-mute)">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:13px;height:13px;transform:rotate(180deg)"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        Back to the villa
      </a>

      <h1 class="display-md mt-24">Create your account.</h1>
      <p style="font-size:14px;color:var(--ink-mute);margin-top:12px">
        One minute, one password — then your bookings live in one place.
        Already registered? <a href="login.php" style="color:var(--terra);text-decoration:underline;text-underline-offset:3px">Sign in</a>.
      </p>

      <?php if ($errors): ?>
        <div class="alert alert--error mt-24">
          <span class="alert__icon">!</span>
          <div><?php foreach ($errors as $e2): ?><div><?= e($e2) ?></div><?php endforeach; ?></div>
        </div>
      <?php endif; ?>

      <form method="post" action="register.php" data-validate class="mt-32">
        <?= csrf_field() ?>

        <div class="form-row">
          <label for="name">Full name</label>
          <input type="text" id="name" name="name" required value="<?= e($post['name']) ?>"
                 autocomplete="name" data-rule="min:2" placeholder="Nimal Perera" autofocus>
          <span class="err-msg">Please enter your name (at least 2 characters).</span>
        </div>

        <div class="form-row mt-16">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" required value="<?= e($post['email']) ?>"
                 autocomplete="email" placeholder="you@example.com">
          <span class="err-msg">Please enter a valid email address.</span>
        </div>

        <div class="form-row mt-16">
          <label for="contact_number">Contact number</label>
          <input type="tel" id="contact_number" name="contact_number" required value="<?= e($post['phone']) ?>"
                 autocomplete="tel" data-rule="phone" placeholder="+94 77 123 4567">
          <span class="err-msg">Please enter a valid phone number.</span>
        </div>

        <div class="form-row mt-16">
          <label for="password">Password</label>
          <div class="pw-wrap">
            <input type="password" id="password" name="password" required autocomplete="new-password"
                   data-strength data-rule="password" placeholder="At least 8 characters">
            <button type="button" class="pw-toggle" data-target="password" aria-label="Show password">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <div class="pw-meter" data-score="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
          <span class="hint">Use a letter, a number and at least 8 characters.</span>
          <span class="err-msg">Password needs 8+ characters with a letter and a number.</span>
        </div>

        <div class="form-row mt-16">
          <label for="confirm_password">Confirm password</label>
          <div class="pw-wrap">
            <input type="password" id="confirm_password" name="confirm_password" required
                   autocomplete="new-password" data-match="password" placeholder="Repeat your password">
            <button type="button" class="pw-toggle" data-target="confirm_password" aria-label="Show password">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <span class="err-msg">The passwords do not match.</span>
        </div>

        <div class="checkline mt-24">
          <input type="checkbox" id="agree" name="agree" required>
          <label for="agree" style="text-transform:none;letter-spacing:0;font-weight:400;font-size:12.5px;color:var(--ink-soft);cursor:pointer">
            I agree to the house rules and the privacy policy. We never share your details.
          </label>
        </div>

        <button type="submit" class="btn btn--terra btn--block mt-24">Create account</button>
      </form>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
