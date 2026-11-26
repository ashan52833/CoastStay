<?php
require_once __DIR__ . '/config.php';

$post = [
    'name'    => trim($_POST['name'] ?? ''),
    'email'   => trim($_POST['email'] ?? ''),
    'subject' => trim($_POST['subject'] ?? ''),
    'message' => trim($_POST['message'] ?? ''),
];
$errors = [];
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { $errors[] = 'Your session expired. Please try again.'; }
    if (mb_strlen($post['name']) < 2) { $errors[] = 'Please enter your name.'; }
    if (!filter_var($post['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email address.'; }
    if (mb_strlen($post['message']) < 10) { $errors[] = 'Please write a slightly longer message.'; }

    if (!$errors) {
        $sent = true;
        // In production this would be sent by mail(); we store the intake in the session
        // and show a confirmation so the demo works without a mail server.
        $_SESSION['contact_last'] = $post;
        $post = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
    }
}

$page = 'contact';
$pageTitle = 'Contact — ' . SITE_NAME;
$pageDesc  = 'Call, write or find Villa Nila on the south coast of Sri Lanka.';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head" style="padding-bottom:48px">
  <img src="assets/img/yoga.jpg" alt="">
  <div class="shell page-head__inner">
    <nav class="crumbs"><a href="index.php">Home</a><span>/</span><span>Contact</span></nav>
    <h1 class="display-lg">Say hello.</h1>
    <p>Sunil answers the phone between seven in the morning and nine at night,
       Sri Lanka time. Email is read twice a day, usually over tea.</p>
  </div>
</section>

<section class="section section--tight">
  <div class="shell">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:clamp(26px,4vw,54px);align-items:start" class="contact-layout">

      <div>
        <div class="card">
          <div class="card__head"><h2>Send us a note</h2></div>
          <div class="card__pad">
            <?php if ($sent): ?>
              <div class="alert alert--success">
                <span class="alert__icon">✓</span>
                <div>
                  <strong>Thank you — your note is with us.</strong>
                  We reply within one working day, usually much sooner.
                </div>
              </div>
            <?php endif; ?>

            <?php if ($errors): ?>
              <div class="alert alert--error">
                <span class="alert__icon">!</span>
                <div><?php foreach ($errors as $e2): ?><div><?= e($e2) ?></div><?php endforeach; ?></div>
              </div>
            <?php endif; ?>

            <form method="post" action="contact.php" data-validate class="<?= ($sent || $errors) ? 'mt-24' : '' ?>">
              <?= csrf_field() ?>
              <div class="form-grid">
                <div class="form-row">
                  <label for="c_name">Your name</label>
                  <input type="text" id="c_name" name="name" required value="<?= e($post['name']) ?>" data-rule="min:2">
                  <span class="err-msg">Please enter your name.</span>
                </div>
                <div class="form-row">
                  <label for="c_email">Email</label>
                  <input type="email" id="c_email" name="email" required value="<?= e($post['email']) ?>">
                  <span class="err-msg">Please enter a valid email address.</span>
                </div>
                <div class="form-row form-row--full">
                  <label for="c_subject">Subject</label>
                  <select id="c_subject" name="subject">
                    <option value="Availability question"<?= $post['subject'] === 'Availability question' ? ' selected' : '' ?>>Availability question</option>
                    <option value="Group / whole-villa enquiry"<?= $post['subject'] === 'Group / whole-villa enquiry' ? ' selected' : '' ?>>Group / whole-villa enquiry</option>
                    <option value="Transfer &amp; logistics"<?= $post['subject'] === 'Transfer & logistics' ? ' selected' : '' ?>>Transfer &amp; logistics</option>
                    <option value="Something else"<?= $post['subject'] === 'Something else' ? ' selected' : '' ?>>Something else</option>
                  </select>
                </div>
                <div class="form-row form-row--full">
                  <label for="c_message">Message</label>
                  <textarea id="c_message" name="message" required rows="5" placeholder="Tell us your dates, who's travelling, and anything we should know…"><?= e($post['message']) ?></textarea>
                  <span class="err-msg">Please write a slightly longer message.</span>
                </div>
              </div>
              <button type="submit" class="btn btn--terra mt-24">Send message</button>
            </form>
          </div>
        </div>
      </div>

      <div style="display:flex;flex-direction:column;gap:16px">
        <div class="card" style="padding:26px 28px">
          <div class="card__title-sm">Call or write</div>
          <div style="margin-top:16px;display:flex;flex-direction:column;gap:14px">
            <a href="tel:<?= e(str_replace(' ', '', $info['phone'] ?? '')) ?>" style="display:flex;gap:13px;align-items:center;font-size:15px;font-weight:600">
              <span style="width:36px;height:36px;border-radius:50%;background:var(--paper-2);display:grid;place-items:center;flex:0 0 auto">☎</span>
              <?= e($info['phone'] ?? '') ?>
            </a>
            <a href="mailto:<?= e($info['email'] ?? '') ?>" style="display:flex;gap:13px;align-items:center;font-size:15px;font-weight:600">
              <span style="width:36px;height:36px;border-radius:50%;background:var(--paper-2);display:grid;place-items:center;flex:0 0 auto">✉</span>
              <?= e($info['email'] ?? '') ?>
            </a>
          </div>
        </div>

        <div class="card" style="padding:26px 28px">
          <div class="card__title-sm">Find us</div>
          <p style="font-size:14px;line-height:1.75;margin-top:13px;color:var(--ink-soft)"><?= e($info['address'] ?? '') ?></p>
          <p style="font-size:12.5px;color:var(--ink-mute);margin-top:12px;line-height:1.7">
            From Colombo: 2 hrs by Southern Expressway, or 2 hrs 15 from Bandaranaike
            International by private transfer (<?= money(95) ?>, arranged at booking).
          </p>
        </div>

        <div class="map-frame" style="aspect-ratio:4/3">
          <img src="assets/img/map.svg" alt="Illustrated map showing Villa Nila at Mirissa on Sri Lanka's south coast">
        </div>

        <div class="card" style="padding:22px 26px;background:var(--ink);border-color:var(--ink);color:var(--paper)">
          <div class="card__title-sm" style="color:rgba(251,247,240,.55)">Arrival times</div>
          <div style="display:flex;justify-content:space-between;margin-top:12px;font-size:14px">
            <span style="color:rgba(251,247,240,.72)">Check-in</span>
            <strong>from <?= e($info['check_in_time'] ?? '14:00') ?></strong>
          </div>
          <div style="display:flex;justify-content:space-between;margin-top:8px;font-size:14px">
            <span style="color:rgba(251,247,240,.72)">Check-out</span>
            <strong>by <?= e($info['check_out_time'] ?? '11:00') ?></strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<style>@media (max-width:900px){ .contact-layout{ grid-template-columns:1fr !important; } }</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
