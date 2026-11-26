<?php
require_once __DIR__ . '/config.php';

$roomId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = db()->prepare('SELECT * FROM rooms WHERE room_id = ? AND room_status <> \'inactive\'');
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room) {
    flash('error', 'That room could not be found.');
    redirect('rooms.php');
}

$checkIn  = $_GET['check_in']  ?? '';
$checkOut = $_GET['check_out'] ?? '';
$validDates = $checkIn && $checkOut && strtotime($checkOut) > strtotime($checkIn);

$rstmt = db()->prepare(
    "SELECT rv.*, u.name FROM reviews rv JOIN users u ON u.user_id = rv.user_id
     WHERE rv.room_id = ? AND rv.status = 'visible' ORDER BY rv.created_at DESC LIMIT 3"
);
$rstmt->execute([$roomId]);
$roomReviews = $rstmt->fetchAll();

$rating = db()->prepare("SELECT ROUND(AVG(rating),1), COUNT(*) FROM reviews WHERE room_id = ? AND status='visible'");
$rating->execute([$roomId]);
[$avgRating, $reviewCount] = $rating->fetch(PDO::FETCH_NUM);

/* Upcoming reservations for the next 60 days (for the mini calendar hint) */
$busy = db()->prepare(
    "SELECT check_in, check_out FROM bookings
     WHERE room_id = ? AND booking_status IN ('Pending','Confirmed')
       AND check_out >= CURDATE() AND check_in <= CURDATE() + INTERVAL 60 DAY
     ORDER BY check_in"
);
$busy->execute([$roomId]);
$busyRanges = $busy->fetchAll();

$page = 'rooms';
$pageTitle = $room['room_name'] . ' — ' . SITE_NAME;
$pageDesc = mb_substr(strip_tags($room['description']), 0, 155);
$heroMode = false;
include __DIR__ . '/includes/header.php';

$facilities = facilities_list($room['facilities']);
?>

<section class="page-head" style="padding-top:150px">
  <img src="<?= e($room['image']) ?>" alt="">
  <div class="shell page-head__inner">
    <nav class="crumbs">
      <a href="index.php">Home</a><span>/</span><a href="rooms.php">Rooms</a><span>/</span><span><?= e($room['room_name']) ?></span>
    </nav>
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:26px;flex-wrap:wrap">
      <div>
        <span class="eyebrow eyebrow--light"><?= e($room['room_type']) ?></span>
        <h1 class="display-lg mt-16"><?= e($room['room_name']) ?></h1>
      </div>
      <div style="text-align:right">
        <div style="font-family:var(--display);font-size:38px;color:#FBF7F0;line-height:1"><?= money((float) $room['price_per_night']) ?></div>
        <div style="font-size:10.5px;letter-spacing:.2em;text-transform:uppercase;color:rgba(251,247,240,.6);margin-top:7px">per night</div>
      </div>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="shell">
    <div style="display:grid;grid-template-columns:1.55fr .95fr;gap:clamp(26px,4vw,56px);align-items:start" class="detail-layout">

      <!-- MAIN -->
      <div>
        <div class="reveal">
          <div style="display:flex;gap:22px;flex-wrap:wrap;align-items:center;padding-bottom:22px;border-bottom:1px solid var(--line)">
            <div class="room-card__meta" style="margin:0">
              <span>◗ Sleeps up to <?= (int) $room['max_guests'] ?></span>
              <span>◇ <?= count($facilities) ?> facilities</span>
              <span>✧ <?= e($room['room_type']) ?> category</span>
            </div>
            <?php if ($avgRating): ?>
              <div style="margin-left:auto;display:flex;gap:10px;align-items:center">
                <span class="stars" style="font-size:13px"><?= str_repeat('★', (int) round((float) $avgRating)) ?></span>
                <strong style="font-size:14px"><?= e($avgRating) ?></strong>
                <span style="font-size:12px;color:var(--ink-mute)">(<?= (int) $reviewCount ?> reviews)</span>
              </div>
            <?php endif; ?>
          </div>

          <h2 class="display-md mt-32">About this room</h2>
          <p class="lede mt-16"><?= nl2br(e($room['description'])) ?></p>

          <h3 class="display-sm mt-48">What's here</h3>
          <ul style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:11px;margin-top:20px">
            <?php foreach ($facilities as $f): ?>
              <li style="display:flex;gap:10px;align-items:center;font-size:13.5px;color:var(--ink-soft)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--sage)" stroke-width="2.4" style="flex:0 0 auto"><path d="m4 12 5 5L20 6"/></svg>
                <?= e($f) ?>
              </li>
            <?php endforeach; ?>
          </ul>

          <!-- image strip -->
          <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:44px" class="gallery" >
            <?php
            $strip = [
                'assets/img/room-ocean.jpg' => 'Room detail',
                'assets/img/pool-deck.jpg'  => 'The pool deck',
                'assets/img/dining.jpg'     => 'Breakfast',
            ];
            foreach ($strip as $src => $cap): ?>
              <figure style="border-radius:var(--r-md);overflow:hidden;aspect-ratio:1;margin:0">
                <img src="<?= $src ?>" alt="<?= $cap ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover">
                <figcaption><?= $cap ?></figcaption>
              </figure>
            <?php endforeach; ?>
          </div>

          <?php if ($roomReviews): ?>
            <h3 class="display-sm mt-64">Guest reviews</h3>
            <div style="margin-top:22px;display:flex;flex-direction:column;gap:14px">
              <?php foreach ($roomReviews as $rv): ?>
                <article style="background:var(--paper-2);border-radius:var(--r-md);padding:20px 22px">
                  <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px">
                    <span class="avatar" style="background:var(--sage)"><?= e(strtoupper(substr($rv['name'], 0, 1))) ?></span>
                    <div style="flex:1">
                      <strong style="font-size:13.5px"><?= e($rv['name']) ?></strong>
                      <div style="font-size:11px;color:var(--ink-mute)"><?= date('F Y', strtotime($rv['created_at'])) ?></div>
                    </div>
                    <span class="stars"><?= str_repeat('★', (int) $rv['rating']) ?></span>
                  </div>
                  <h4 style="font-size:16px;font-style:italic">“<?= e($rv['title']) ?>”</h4>
                  <p style="font-size:13.5px;color:var(--ink-soft);margin-top:8px;line-height:1.7"><?= e($rv['comment']) ?></p>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- SIDEBAR: BOOKING -->
      <aside class="summary reveal reveal-d1">
        <div class="card">
          <div class="card__pad">
            <div style="display:flex;align-items:baseline;justify-content:space-between;gap:14px;margin-bottom:20px">
              <div>
                <div style="font-family:var(--display);font-size:34px;line-height:1"><?= money((float) $room['price_per_night']) ?></div>
                <div style="font-size:10.5px;letter-spacing:.18em;text-transform:uppercase;color:var(--ink-mute);margin-top:6px">per night · 2 guests</div>
              </div>
              <?php if ($avgRating): ?>
                <span class="badge badge--ok"><?= e($avgRating) ?> ★</span>
              <?php endif; ?>
            </div>

            <form method="get" action="availability.php" data-validate>
              <div class="form-row">
                <label for="d_in">Check in</label>
                <input type="date" id="d_in" name="check_in" required value="<?= e($checkIn) ?>">
              </div>
              <div class="form-row mt-16">
                <label for="d_out">Check out</label>
                <input type="date" id="d_out" name="check_out" required value="<?= e($checkOut) ?>" data-checkout data-checkin="d_in">
                <span class="err-msg">Check-out must be after check-in.</span>
              </div>
              <div class="form-row mt-16">
                <label for="d_guests">Guests</label>
                <select id="d_guests" name="guests">
                  <?php for ($g = 1; $g <= max(6, (int) $room['max_guests']); $g++): ?>
                    <option value="<?= $g ?>"<?= $g === min(2, (int) $room['max_guests']) ? ' selected' : '' ?>><?= $g ?> guest<?= $g === 1 ? '' : 's' ?> (max <?= (int) $room['max_guests'] ?>)</option>
                  <?php endfor; ?>
                </select>
              </div>
              <input type="hidden" name="room_id" value="<?= (int) $room['room_id'] ?>">
              <button type="submit" class="btn btn--terra btn--block mt-24">Check these dates</button>
            </form>

            <div class="summary__nights mt-16">
              <span>ⓘ</span>
              <span>Free cancellation up to 7 days before arrival. No card needed to request.</span>
            </div>

            <div style="margin-top:22px;padding-top:20px;border-top:1px solid var(--line-soft)">
              <?php if ($busyRanges): ?>
                <div class="card__title-sm" style="margin-bottom:10px">Already reserved</div>
                <div style="display:flex;flex-direction:column;gap:7px">
                  <?php foreach ($busyRanges as $b): ?>
                    <div style="display:flex;justify-content:space-between;font-size:12.5px;color:var(--ink-soft);background:var(--paper-2);padding:8px 12px;border-radius:var(--r-xs)">
                      <span><?= date('j M', strtotime($b['check_in'])) ?> → <?= date('j M', strtotime($b['check_out'])) ?></span>
                      <span style="color:var(--ink-mute)">unavailable</span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="card__title-sm">Next 60 days</div>
                <p style="font-size:12.5px;color:var(--ok);margin-top:8px">✓ No confirmed reservations — wide open.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="card mt-16">
          <div class="card__pad" style="padding:22px 24px">
            <div class="card__title-sm">Need something else?</div>
            <p style="font-size:13px;color:var(--ink-soft);margin-top:10px;line-height:1.6">
              Extra bed, airport transfer, a birthday cake — tell us in the booking form and Sunil will arrange it.
            </p>
            <a href="contact.php" class="link-arrow mt-16" style="font-size:11.5px">Talk to us
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>

<style>
@media (max-width:960px){
  .detail-layout{ grid-template-columns:1fr !important; }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
