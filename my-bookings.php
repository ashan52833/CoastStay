<?php
require_once __DIR__ . '/config.php';
require_login();
$user = current_user();
if (is_admin()) { redirect('admin/index.php'); }

/* ---------- Cancel a Pending booking (POST only, CSRF + ownership) ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    if (!csrf_verify()) {
        flash('error', 'Your session expired. Please try again.');
    } else {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        // Scoped to this user: a guest can never touch someone else's row.
        $stmt = db()->prepare(
            "UPDATE bookings SET booking_status = 'Cancelled'
             WHERE booking_id = ? AND user_id = ? AND booking_status = 'Pending'"
        );
        $stmt->execute([$bookingId, (int) $user['user_id']]);

        if ($stmt->rowCount()) {
            flash('success', 'Booking #' . $bookingId . ' has been cancelled. No charge applies.');
        } else {
            flash('error', 'That booking could not be cancelled — it may already be confirmed or belong to another account.');
        }
    }
    redirect('my-bookings.php');
}

/* ---------- All bookings for this guest ------------------------------ */
$stmt = db()->prepare(
    "SELECT b.*, r.room_name, r.room_type, r.image, r.price_per_night
     FROM bookings b
     JOIN rooms r ON r.room_id = b.room_id
     WHERE b.user_id = ?
     ORDER BY FIELD(b.booking_status,'Confirmed','Pending','Cancelled'), b.check_in DESC"
);
$stmt->execute([(int) $user['user_id']]);
$bookings = $stmt->fetchAll();

$counts = ['Pending' => 0, 'Confirmed' => 0, 'Cancelled' => 0];
$totalSpent = 0.0;
$upcoming = null;
foreach ($bookings as $b) {
    $counts[$b['booking_status']]++;
    if ($b['booking_status'] === 'Confirmed') { $totalSpent += (float) $b['total_amount']; }
    if ($b['booking_status'] !== 'Cancelled' && strtotime($b['check_out']) >= strtotime('today')) {
        if (!$upcoming || strtotime($b['check_in']) < strtotime($upcoming['check_in'])) { $upcoming = $b; }
    }
}

$page = 'my-bookings';
$pageTitle = 'My bookings — ' . SITE_NAME;
$pageDesc = 'View and manage your bookings at Villa Nila.';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head" style="padding-bottom:52px">
  <img src="assets/img/pool-deck.jpg" alt="">
  <div class="shell page-head__inner">
    <nav class="crumbs"><a href="index.php">Home</a><span>/</span><span>My bookings</span></nav>
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:24px;flex-wrap:wrap">
      <div>
        <h1 class="display-lg">Hello, <?= e(explode(' ', $user['name'])[0]) ?>.</h1>
        <p>Everything you have booked with us, in one place.</p>
      </div>
      <a href="rooms.php" class="btn btn--light btn--sm">Book another room</a>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="shell">

    <!-- stats -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:36px">
      <?php
      $cards = [
          ['Upcoming', $upcoming ? date('j M', strtotime($upcoming['check_in'])) : '—', $upcoming ? $upcoming['room_name'] : 'No future stays'],
          ['Pending', (string) $counts['Pending'], $counts['Pending'] === 1 ? 'awaiting confirmation' : 'awaiting confirmation'],
          ['Confirmed', (string) $counts['Confirmed'], 'ready for you'],
          ['Total value', money($totalSpent), 'confirmed bookings'],
      ];
      foreach ($cards as $c): ?>
        <div class="card" style="padding:20px 22px">
          <div class="card__title-sm"><?= e($c[0]) ?></div>
          <div style="font-family:var(--display);font-size:30px;margin-top:8px;line-height:1.1"><?= e($c[1]) ?></div>
          <div style="font-size:11.5px;color:var(--ink-mute);margin-top:5px"><?= e($c[2]) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($upcoming): ?>
      <div class="card" style="overflow:hidden;margin-bottom:36px;display:grid;grid-template-columns:280px 1fr" class="upcoming-card">
        <img src="<?= e($upcoming['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;min-height:180px">
        <div style="padding:26px 30px;display:flex;flex-wrap:wrap;gap:20px;justify-content:space-between;align-items:center">
          <div>
            <span class="eyebrow">Your next stay</span>
            <h3 style="font-size:24px;margin-top:10px"><?= e($upcoming['room_name']) ?></h3>
            <p style="font-size:13.5px;color:var(--ink-mute);margin-top:8px">
              <?= date('D j M Y', strtotime($upcoming['check_in'])) ?> → <?= date('D j M Y', strtotime($upcoming['check_out'])) ?>
              · <?= (int) $upcoming['nights'] ?> night<?= $upcoming['nights'] == 1 ? '' : 's' ?>
              · <?= (int) $upcoming['guests'] ?> guest<?= $upcoming['guests'] == 1 ? '' : 's' ?>
            </p>
          </div>
          <div style="text-align:right">
            <div style="font-family:var(--display);font-size:28px"><?= money((float) $upcoming['total_amount']) ?></div>
            <div style="margin-top:6px"><?= status_badge($upcoming['booking_status']) ?></div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- booking list -->
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:20px;flex-wrap:wrap;margin-bottom:20px">
      <h2 class="display-sm">All bookings</h2>
      <span style="font-size:12px;color:var(--ink-mute)"><?= count($bookings) ?> total</span>
    </div>

    <?php if (!$bookings): ?>
      <div class="empty">
        <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
          <path d="M4 7h16v13H4zM8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
        </svg>
        <h3>No bookings yet</h3>
        <p>Your future stays will appear here. Start by checking the calendar for your dates.</p>
        <a href="availability.php" class="btn btn--terra btn--sm mt-24">Check availability</a>
      </div>
    <?php else: ?>
      <div class="card" style="overflow:hidden">
        <div class="table-wrap">
          <table class="data">
            <thead>
              <tr>
                <th>Booking</th>
                <th>Room</th>
                <th>Dates</th>
                <th>Guests</th>
                <th>Total</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bookings as $b): ?>
                <tr>
                  <td>
                    <span class="cell-strong">#<?= (int) $b['booking_id'] ?></span>
                    <span class="cell-sub"><?= date('j M Y', strtotime($b['booking_date'])) ?></span>
                  </td>
                  <td>
                    <span class="cell-strong"><?= e($b['room_name']) ?></span>
                    <span class="cell-sub"><?= e($b['room_type']) ?></span>
                  </td>
                  <td>
                    <span class="cell-strong" style="font-weight:500"><?= date('j M', strtotime($b['check_in'])) ?> → <?= date('j M Y', strtotime($b['check_out'])) ?></span>
                    <span class="cell-sub"><?= (int) $b['nights'] ?> night<?= $b['nights'] == 1 ? '' : 's' ?></span>
                  </td>
                  <td><?= (int) $b['guests'] ?></td>
                  <td><span class="cell-strong"><?= money((float) $b['total_amount']) ?></span></td>
                  <td><?= status_badge($b['booking_status']) ?></td>
                  <td>
                    <div class="table-actions">
                      <a href="room-detail.php?id=<?= (int) $b['room_id'] ?>" class="mini-btn">View room</a>
                      <?php if ($b['booking_status'] === 'Pending'): ?>
                        <form method="post" action="my-bookings.php" style="display:inline"
                              onsubmit="return confirm('Cancel booking #<?= (int) $b['booking_id'] ?>? This cannot be undone.')">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="cancel">
                          <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                          <button type="submit" class="mini-btn mini-btn--bad">Cancel</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php if ($b['special_request']): ?>
                  <tr style="background:var(--paper-2)">
                    <td colspan="7" style="font-size:12px;color:var(--ink-mute);padding:10px 16px">
                      <strong style="color:var(--ink-soft)">Note:</strong> <?= e($b['special_request']) ?>
                    </td>
                  </tr>
                <?php endif; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <p style="font-size:12px;color:var(--ink-mute);margin-top:14px;line-height:1.7">
        Pending bookings can be cancelled free of charge. Once confirmed, please contact us
        at <a href="mailto:<?= e($info['email'] ?? '') ?>" style="text-decoration:underline"><?= e($info['email'] ?? '') ?></a> to change dates.
      </p>
    <?php endif; ?>

  </div>
</section>

<style>@media (max-width:760px){ .upcoming-card{ grid-template-columns:1fr !important; } }</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
