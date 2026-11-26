<?php
require_once __DIR__ . '/config.php';

$checkIn  = $_GET['check_in']  ?? '';
$checkOut = $_GET['check_out'] ?? '';
$guests   = isset($_GET['guests']) ? max(1, (int) $_GET['guests']) : 2;
$focusRoom = isset($_GET['room_id']) ? (int) $_GET['room_id'] : 0;

$searched = false;
$nights = 0;
$errors = [];

if ($checkIn !== '' || $checkOut !== '') {
    $searched = true;
    $today = date('Y-m-d');
    if (!$checkIn || !$checkOut) {
        $errors[] = 'Please choose both a check-in and a check-out date.';
    } elseif (strtotime($checkIn) === false || strtotime($checkOut) === false) {
        $errors[] = 'Those dates could not be understood.';
    } elseif ($checkIn < $today) {
        $errors[] = 'Check-in dates in the past are not available.';
    } elseif ($checkOut <= $checkIn) {
        $errors[] = 'Check-out must be at least one night after check-in.';
    } else {
        $nights = nights_between($checkIn, $checkOut);
        if ($nights > 30) {
            $errors[] = 'For stays longer than 30 nights please contact us directly.';
        }
    }
}

$available = [];
$busy = [];
if ($searched && !$errors) {
    $stmt = db()->prepare(
        "SELECT r.*, ROUND(AVG(rv.rating),1) AS avg_rating, COUNT(rv.review_id) AS review_count
         FROM rooms r
         LEFT JOIN reviews rv ON rv.room_id = r.room_id AND rv.status='visible'
         WHERE r.room_status = 'available' AND r.max_guests >= ?
         GROUP BY r.room_id
         ORDER BY r.price_per_night ASC"
    );
    $stmt->execute([$guests]);
    foreach ($stmt->fetchAll() as $r) {
        if (room_is_free((int) $r['room_id'], $checkIn, $checkOut)) {
            $r['quote'] = quote_stay((float) $r['price_per_night'], $checkIn, $checkOut);
            $available[] = $r;
        } else {
            $busy[] = $r;
        }
    }
}

$page = 'availability';
$pageTitle = 'Check availability — ' . SITE_NAME;
$pageDesc = 'Live room availability for Villa Nila, Mirissa. Pick your dates and see exactly what is open.';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head" style="padding-bottom:clamp(120px,12vw,150px)">
  <img src="assets/img/beach.jpg" alt="">
  <div class="shell page-head__inner">
    <nav class="crumbs"><a href="index.php">Home</a><span>/</span><span>Availability</span></nav>
    <h1 class="display-lg">Check availability</h1>
    <p>Live calendar, real rooms, honest answers. We check every request against
       confirmed reservations before replying.</p>
  </div>
</section>

<section class="section section--tight" style="margin-top:-72px;position:relative;z-index:3">
  <div class="shell">
    <form class="bookbar bookbar--flat" method="get" action="availability.php" data-validate
          style="box-shadow:var(--shadow-lg);border-color:transparent">
      <div class="field">
        <label for="a_in">Check in</label>
        <input type="date" id="a_in" name="check_in" required value="<?= e($checkIn) ?>">
      </div>
      <div class="field">
        <label for="a_out">Check out</label>
        <input type="date" id="a_out" name="check_out" required value="<?= e($checkOut) ?>" data-checkout data-checkin="a_in">
      </div>
      <div class="field">
        <label for="a_guests">Guests</label>
        <select id="a_guests" name="guests">
          <?php for ($g = 1; $g <= 6; $g++): ?>
            <option value="<?= $g ?>"<?= $guests === $g ? ' selected' : '' ?>><?= $g ?> guest<?= $g === 1 ? '' : 's' ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <button type="submit" class="btn btn--terra">Search</button>
    </form>
  </div>
</section>

<section class="section section--tight" style="padding-top:clamp(24px,3vw,40px)">
  <div class="shell">

    <?php if ($errors): ?>
      <div class="alert alert--error" style="margin-bottom:28px">
        <span class="alert__icon">!</span>
        <div>
          <strong>Please adjust your dates.</strong>
          <ul style="margin-top:8px;padding-left:18px;list-style:disc">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!$searched): ?>
      <!-- pre-search state -->
      <div style="display:grid;grid-template-columns:1.1fr .9fr;gap:clamp(30px,5vw,70px);align-items:center;margin-top:20px" class="presearch">
        <div>
          <span class="eyebrow">How it works</span>
          <h2 class="display-md mt-16">Three steps, no card, no fuss.</h2>
          <div style="margin-top:34px;display:flex;flex-direction:column;gap:0">
            <?php
            $how = [
                ['01', 'Choose your dates', 'We check real reservations, not a made-up calendar — so what you see is what is free.'],
                ['02', 'Send a request', 'Your details come straight to Sunil. Booking status starts as Pending.'],
                ['03', 'We confirm', 'You get a reply within a few hours. Pay on arrival, in cash or by card.'],
            ];
            foreach ($how as [$num, $title, $body]): ?>
              <div style="display:flex;gap:20px;padding:22px 0;border-bottom:1px solid var(--line)">
                <span style="font-family:var(--display);font-size:26px;color:var(--terra);line-height:1;flex:0 0 auto;width:38px"><?= $num ?></span>
                <div>
                  <h3 style="font-size:19px"><?= $title ?></h3>
                  <p style="font-size:13.5px;color:var(--ink-soft);margin-top:7px;line-height:1.65"><?= $body ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div style="border-radius:var(--r-xl);overflow:hidden;aspect-ratio:4/4.4;box-shadow:var(--shadow-lg)">
          <img src="assets/img/room-ocean.jpg" alt="Ocean Horizon Suite" style="width:100%;height:100%;object-fit:cover">
        </div>
      </div>

    <?php elseif ($errors): ?>
      <div class="empty">
        <h3>Once you fix the dates…</h3>
        <p>Correct the dates above and search again — we'll show you everything that's free.</p>
      </div>

    <?php else: ?>
      <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:24px;flex-wrap:wrap;margin-bottom:30px">
        <div>
          <span class="eyebrow">Results</span>
          <h2 class="display-md mt-16">
            <?= count($available) ?> room<?= count($available) === 1 ? '' : 's' ?> available
          </h2>
          <p style="font-size:13.5px;color:var(--ink-mute);margin-top:10px">
            <?= date('D j M Y', strtotime($checkIn)) ?> → <?= date('D j M Y', strtotime($checkOut)) ?>
            · <?= $nights ?> night<?= $nights === 1 ? '' : 's' ?> · <?= $guests ?> guest<?= $guests === 1 ? '' : 's' ?>
          </p>
        </div>
        <a href="rooms.php" class="link-arrow" style="font-size:11.5px">See all rooms
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
      </div>

      <?php if (!$available): ?>
        <div class="empty">
          <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 11h18"/>
          </svg>
          <h3>Fully booked for those dates</h3>
          <p>Every room that sleeps <?= $guests ?> is taken. Try shifting your dates by a few days, or write to us — we sometimes hold a cancellation list.</p>
          <div style="display:flex;gap:10px;justify-content:center;margin-top:24px;flex-wrap:wrap">
            <a href="rooms.php" class="btn btn--ghost btn--sm">Browse all rooms</a>
            <a href="contact.php" class="btn btn--terra btn--sm">Join the cancellation list</a>
          </div>
        </div>
      <?php else: ?>
        <div class="rooms-grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr))">
          <?php foreach ($available as $i => $room): $q = $room['quote']; ?>
            <article class="room-card reveal" style="transition-delay:<?= min($i, 5) * 0.07 ?>s">
              <a href="room-detail.php?id=<?= (int) $room['room_id'] ?>&check_in=<?= e($checkIn) ?>&check_out=<?= e($checkOut) ?>" class="room-card__media">
                <img src="<?= e($room['image']) ?>" alt="<?= e($room['room_name']) ?>" loading="lazy">
                <span class="room-card__type"><?= e($room['room_type']) ?></span>
                <span class="badge badge--ok" style="position:absolute;top:14px;right:14px;background:rgba(234,242,236,.95)">Available</span>
              </a>
              <div class="room-card__body">
                <h3 class="room-card__title"><?= e($room['room_name']) ?></h3>
                <div class="room-card__meta">
                  <span>◗ Sleeps <?= (int) $room['max_guests'] ?></span>
                  <?php if ($room['avg_rating']): ?>
                    <span class="stars"><?= str_repeat('★', (int) round((float) $room['avg_rating'])) ?></span>
                  <?php endif; ?>
                </div>
                <p class="room-card__desc"><?= e($room['description']) ?></p>

                <div class="room-card__tags">
                  <?php foreach (array_slice(facilities_list($room['facilities']), 0, 3) as $f): ?>
                    <span class="tag"><?= e($f) ?></span>
                  <?php endforeach; ?>
                </div>

                <div style="margin-top:18px;padding:14px 16px;background:var(--paper-2);border-radius:var(--r-sm)">
                  <div style="display:flex;justify-content:space-between;font-size:12.5px;color:var(--ink-soft);padding:3px 0">
                    <span><?= money((float) $room['price_per_night']) ?> × <?= $nights ?> night<?= $nights === 1 ? '' : 's' ?></span>
                    <span><?= money($q['subtotal']) ?></span>
                  </div>
                  <?php if ($q['peak_nights']): ?>
                    <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--sage);padding:3px 0">
                      <span>◈ includes <?= (int) $q['peak_nights'] ?> peak-season night<?= $q['peak_nights'] === 1 ? '' : 's' ?></span>
                      <span>+<?= (int) round(SEASON_RATE * 100) ?>%</span>
                    </div>
                  <?php endif; ?>
                  <div style="display:flex;justify-content:space-between;align-items:baseline;padding-top:9px;margin-top:6px;border-top:1px solid var(--line)">
                    <span style="font-size:10.5px;letter-spacing:.16em;text-transform:uppercase;color:var(--ink-mute);font-weight:700">Total</span>
                    <strong style="font-family:var(--display);font-size:23px"><?= money($q['total']) ?></strong>
                  </div>
                </div>

                <div class="room-card__foot">
                  <a href="room-detail.php?id=<?= (int) $room['room_id'] ?>" class="link-arrow" style="border:0;padding:0;font-size:11.5px">Details</a>
                  <a href="booking.php?room_id=<?= (int) $room['room_id'] ?>&check_in=<?= e($checkIn) ?>&check_out=<?= e($checkOut) ?>&guests=<?= $guests ?>"
                     class="btn btn--terra btn--sm">Book this</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($busy): ?>
        <div style="margin-top:48px;padding-top:34px;border-top:1px solid var(--line)">
          <div class="card__title-sm" style="margin-bottom:16px">Already reserved for these dates</div>
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px">
            <?php foreach ($busy as $b): ?>
              <div style="display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--line-soft);border-radius:var(--r-sm);background:var(--paper-2);opacity:.75">
                <img src="<?= e($b['image']) ?>" alt="" style="width:48px;height:42px;object-fit:cover;border-radius:4px;filter:grayscale(.7)">
                <div style="flex:1;min-width:0">
                  <div style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($b['room_name']) ?></div>
                  <div style="font-size:11.5px;color:var(--ink-mute)">Reserved</div>
                </div>
                <a href="room-detail.php?id=<?= (int) $b['room_id'] ?>" style="font-size:11px;color:var(--ink-mute);text-decoration:underline">view</a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>

  </div>
</section>

<style>@media (max-width:860px){ .presearch{ grid-template-columns:1fr !important; } }</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
