<?php
require_once __DIR__ . '/config.php';
require_login('booking.php');

$user = current_user();
$errors = [];

$roomId   = isset($_REQUEST['room_id']) ? (int) $_REQUEST['room_id'] : 0;
$checkIn  = trim($_POST['check_in']  ?? $_GET['check_in']  ?? '');
$checkOut = trim($_POST['check_out'] ?? $_GET['check_out'] ?? '');
$guests   = max(1, (int) ($_POST['guests'] ?? $_GET['guests'] ?? 2));

/* ---------- Load room ------------------------------------------------ */
$stmt = db()->prepare("SELECT * FROM rooms WHERE room_id = ? AND room_status <> 'inactive'");
$stmt->execute([$roomId]);
$room = $stmt->fetch();
if (!$room) {
    flash('error', 'Please choose a room first.');
    redirect('rooms.php');
}

/* ---------- Guest details (prefill from the signed-in account) -------- */
$post = [
    'guest_name'      => trim($_POST['guest_name']      ?? $user['name']),
    'guest_email'     => trim($_POST['guest_email']     ?? $user['email']),
    'guest_phone'     => trim($_POST['guest_phone']     ?? $user['contact_number']),
    'special_request' => trim($_POST['special_request'] ?? ''),
];

$quote = quote_stay((float) $room['price_per_night'], $checkIn ?: date('Y-m-d'), $checkOut ?: date('Y-m-d', strtotime('+1 day')));

/* ---------- Handle submission --------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    }

    // --- server-side validation (never trust the client) ---
    if (!$checkIn || !$checkOut || !strtotime($checkIn) || !strtotime($checkOut)) {
        $errors[] = 'Please choose valid check-in and check-out dates.';
    } else {
        $today = date('Y-m-d');
        if ($checkIn < $today)         { $errors[] = 'Check-in cannot be in the past.'; }
        if ($checkOut <= $checkIn)     { $errors[] = 'Check-out must be at least one night after check-in.'; }
        if (nights_between($checkIn, $checkOut) > 30) { $errors[] = 'For stays over 30 nights, please contact us directly.'; }
    }

    if ($post['guest_name'] === '' || mb_strlen($post['guest_name']) < 2) {
        $errors[] = 'Please enter the guest name.';
    }
    if (!filter_var($post['guest_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[+()\d][\d\s\-()]{6,19}$/', $post['guest_phone'])) {
        $errors[] = 'Please enter a valid contact number.';
    }
    if ($guests < 1 || $guests > (int) $room['max_guests']) {
        $errors[] = 'This room sleeps a maximum of ' . (int) $room['max_guests'] . ' guests.';
    }
    if (mb_strlen($post['special_request']) > 500) {
        $errors[] = 'Your special request is too long (500 characters max).';
    }

    // --- availability: no overlapping Pending/Confirmed bookings ---
    if (!$errors && !room_is_free((int) $room['room_id'], $checkIn, $checkOut)) {
        $errors[] = 'Sorry — this room was just reserved for those dates. Please pick other dates or another room.';
    }

    if (!$errors) {
        // --- server recalculates the price; client total is never trusted ---
        $q = quote_stay((float) $room['price_per_night'], $checkIn, $checkOut);

        $ins = db()->prepare(
            "INSERT INTO bookings
             (user_id, room_id, guest_name, guest_email, guest_phone, check_in, check_out,
              guests, nights, total_amount, special_request, booking_status, booking_date)
             VALUES (:user, :room, :name, :email, :phone, :in, :out, :guests, :nights, :total, :req, 'Pending', NOW())"
        );
        $ins->execute([
            ':user'   => (int) $user['user_id'],
            ':room'   => (int) $room['room_id'],
            ':name'   => $post['guest_name'],
            ':email'  => $post['guest_email'],
            ':phone'  => $post['guest_phone'],
            ':in'     => $checkIn,
            ':out'    => $checkOut,
            ':guests' => $guests,
            ':nights' => $q['nights'],
            ':total'  => $q['total'],
            ':req'    => $post['special_request'] !== '' ? $post['special_request'] : null,
        ]);
        $bookingId = (int) db()->lastInsertId();

        flash('success', 'Request sent — booking <strong>#' . $bookingId . '</strong> is <strong>Pending</strong>. We will confirm by email within a few hours.');
        redirect('my-bookings.php');
    }
}

$page = 'booking';
$pageTitle = 'Book ' . $room['room_name'] . ' — ' . SITE_NAME;
$pageDesc  = 'Send a booking request for ' . $room['room_name'] . ' at ' . SITE_NAME . '.';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head" style="padding-bottom:52px">
  <img src="<?= e($room['image']) ?>" alt="">
  <div class="shell page-head__inner">
    <nav class="crumbs"><a href="index.php">Home</a><span>/</span><a href="rooms.php">Rooms</a><span>/</span><span>Book</span></nav>
    <h1 class="display-lg">Complete your request</h1>
    <p>Takes about a minute. No card, no payment now — we confirm by email and you pay on arrival.</p>
  </div>
</section>

<section class="section section--tight">
  <div class="shell">

    <div class="steps">
      <span class="step is-done"><span class="step__dot">✓</span><span>Choose room</span></span>
      <span class="step-sep"></span>
      <span class="step is-active"><span class="step__dot">2</span><span>Your details</span></span>
      <span class="step-sep"></span>
      <span class="step"><span class="step__dot">3</span><span>Confirmation</span></span>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert--error" style="margin-bottom:26px">
        <span class="alert__icon">!</span>
        <div>
          <strong>We couldn't send your request:</strong>
          <ul style="margin-top:8px;padding-left:18px;list-style:disc">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <form method="post" action="booking.php" data-validate id="bookingForm"
          data-price="<?= e((string) $room['price_per_night']) ?>"
          data-peak-rate="<?= SEASON_RATE ?>"
          data-tax="<?= TAX_RATE ?>"
          data-max-guests="<?= (int) $room['max_guests'] ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="room_id" value="<?= (int) $room['room_id'] ?>">

      <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:clamp(22px,3vw,40px);align-items:start" class="book-layout">

        <!-- ============ LEFT: form ============ -->
        <div style="display:flex;flex-direction:column;gap:20px">

          <div class="card">
            <div class="card__head">
              <h2>Stay details</h2>
              <span class="card__title-sm">Step 1 of 2</span>
            </div>
            <div class="card__pad">
              <div class="form-grid">
                <div class="form-row">
                  <label for="check_in">Check in <span class="req">*</span></label>
                  <input type="date" id="check_in" name="check_in" required value="<?= e($checkIn) ?>">
                  <span class="err-msg">Please choose a check-in date.</span>
                </div>
                <div class="form-row">
                  <label for="check_out">Check out <span class="req">*</span></label>
                  <input type="date" id="check_out" name="check_out" required value="<?= e($checkOut) ?>"
                         data-checkout data-checkin="check_in">
                  <span class="err-msg">Check-out must be after check-in.</span>
                </div>
                <div class="form-row">
                  <label for="guests">Guests <span class="req">*</span></label>
                  <select id="guests" name="guests" required>
                    <?php for ($g = 1; $g <= (int) $room['max_guests']; $g++): ?>
                      <option value="<?= $g ?>"<?= $guests === $g ? ' selected' : '' ?>><?= $g ?> guest<?= $g === 1 ? '' : 's' ?></option>
                    <?php endfor; ?>
                  </select>
                  <span class="hint">This room sleeps up to <?= (int) $room['max_guests'] ?>.</span>
                </div>
                <div class="form-row">
                  <label for="room_display">Room</label>
                  <input type="text" id="room_display" value="<?= e($room['room_name']) ?>" readonly
                         style="background:var(--paper-2);cursor:not-allowed">
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card__head">
              <h2>Guest details</h2>
              <span class="card__title-sm">Step 2 of 2</span>
            </div>
            <div class="card__pad">
              <div class="form-grid">
                <div class="form-row form-row--full">
                  <label for="guest_name">Full name <span class="req">*</span></label>
                  <input type="text" id="guest_name" name="guest_name" required value="<?= e($post['guest_name']) ?>"
                         autocomplete="name" placeholder="As it appears on your passport" data-rule="min:2">
                  <span class="err-msg">Please enter your full name.</span>
                </div>
                <div class="form-row">
                  <label for="guest_email">Email <span class="req">*</span></label>
                  <input type="email" id="guest_email" name="guest_email" required value="<?= e($post['guest_email']) ?>"
                         autocomplete="email" placeholder="you@example.com">
                  <span class="err-msg">Please enter a valid email address.</span>
                </div>
                <div class="form-row">
                  <label for="guest_phone">Contact number <span class="req">*</span></label>
                  <input type="tel" id="guest_phone" name="guest_phone" required value="<?= e($post['guest_phone']) ?>"
                         autocomplete="tel" placeholder="+94 77 123 4567" data-rule="phone">
                  <span class="err-msg">Please enter a valid phone number (7–20 digits).</span>
                </div>
                <div class="form-row form-row--full">
                  <label for="special_request">Special requests <span style="color:var(--ink-mute);text-transform:none;letter-spacing:0;font-weight:500">(optional)</span></label>
                  <textarea id="special_request" name="special_request" maxlength="500"
                            placeholder="Airport transfer, extra bed, dietary requirements, arriving late…"><?= e($post['special_request']) ?></textarea>
                  <span class="hint">We'll do our best — everything is arranged by hand here.</span>
                </div>
              </div>

              <div class="checkline mt-24">
                <input type="checkbox" id="terms" name="terms" required>
                <label for="terms" style="text-transform:none;letter-spacing:0;font-weight:400;font-size:13px;color:var(--ink-soft);cursor:pointer">
                  I agree to the house rules and to the cancellation policy: free cancellation up to
                  7 days before arrival, after which the first night is charged.
                </label>
              </div>
            </div>
          </div>
        </div>

        <!-- ============ RIGHT: live summary ============ -->
        <aside class="summary" id="calc"
               data-price="<?= e((string) $room['price_per_night']) ?>"
               data-peak-rate="<?= SEASON_RATE ?>"
               data-tax="<?= TAX_RATE ?>"
               data-max-guests="<?= (int) $room['max_guests'] ?>">
          <div class="card">
            <div class="card__pad">
              <div class="card__title-sm" style="margin-bottom:16px">Your stay</div>

              <div class="summary__room">
                <img src="<?= e($room['image']) ?>" alt="<?= e($room['room_name']) ?>">
                <div>
                  <h4><?= e($room['room_name']) ?></h4>
                  <small><?= e($room['room_type']) ?> · sleeps <?= (int) $room['max_guests'] ?></small>
                </div>
              </div>

              <div class="summary__rows">
                <div class="summary__row">
                  <span>Dates</span>
                  <span data-calc="dates">—</span>
                </div>
                <div class="summary__row">
                  <span>Nights</span>
                  <span data-calc="nights">—</span>
                </div>
                <div class="summary__row">
                  <span>Room subtotal</span>
                  <span data-calc="subtotal">—</span>
                </div>
                <?php if (TAX_RATE > 0): ?>
                  <div class="summary__row">
                    <span>Service charge (<?= (int) (TAX_RATE * 100) ?>%)</span>
                    <span data-calc="taxRow">—</span>
                  </div>
                <?php endif; ?>
              </div>

              <div class="summary__total">
                <span>Estimated total</span>
                <span data-calc="total">—</span>
              </div>

              <div class="summary__peak" data-calc="peakbox" style="display:none">
                <span>◈</span>
                <span><span data-calc="peakNights">Some nights fall</span> in peak season
                  (+<?= (int) (SEASON_RATE * 100) ?>% applies to those nights only).</span>
              </div>

              <div class="summary__nights">
                <span>ⓘ</span>
                <span>Prices are calculated night by night on our server before saving — nothing here is final until you arrive.</span>
              </div>

              <button type="submit" class="btn btn--terra btn--block mt-24">Send booking request</button>
              <p style="font-size:11.5px;color:var(--ink-mute);text-align:center;margin-top:14px;line-height:1.6">
                You'll be able to cancel while the booking is Pending.
              </p>
            </div>
          </div>

          <div class="card mt-16">
            <div class="card__pad" style="padding:20px 24px;display:flex;gap:13px;align-items:flex-start">
              <span style="font-size:16px">☎</span>
              <div>
                <div style="font-size:13px;font-weight:600">Prefer to talk?</div>
                <p style="font-size:12.5px;color:var(--ink-mute);margin-top:5px;line-height:1.6">
                  Call <a href="tel:<?= e(str_replace(' ', '', $info['phone'] ?? '')) ?>" style="text-decoration:underline"><?= e($info['phone'] ?? '') ?></a> —
                  someone answers until 21:00 Sri Lanka time.
                </p>
              </div>
            </div>
          </div>
        </aside>
      </div>
    </form>
  </div>
</section>

<style>@media (max-width:960px){ .book-layout{ grid-template-columns:1fr !important; } }</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
