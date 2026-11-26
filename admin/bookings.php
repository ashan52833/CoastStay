<?php
$pageTitle = 'Bookings';
$adminPage = 'bookings';
$adminSub  = 'Confirm, cancel and review every reservation';
require_once __DIR__ . '/../includes/admin-header.php';

/* ---------------- Actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash('error', 'Session expired — please try again.');
        redirect('bookings.php');
    }
    $action    = $_POST['action'] ?? '';
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    if ($bookingId <= 0) {
        flash('error', 'No booking specified.');
        redirect('bookings.php');
    }

    $stmt = db()->prepare("SELECT * FROM bookings WHERE booking_id = ?");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        flash('error', 'That booking no longer exists.');
        redirect('bookings.php');
    }

    if ($action === 'confirm') {
        /* Re-check for overlaps before confirming — the safety net the brief asks for. */
        if (room_is_free((int) $booking['room_id'], $booking['check_in'], $booking['check_out'], $bookingId)) {
            db()->prepare("UPDATE bookings SET booking_status='Confirmed' WHERE booking_id=?")
                ->execute([$bookingId]);
            flash('success', 'Booking <strong>#' . $bookingId . '</strong> confirmed for ' . e($booking['guest_name']) . '.');
        } else {
            flash('error', 'Cannot confirm #' . $bookingId . ' — another confirmed booking overlaps those dates.');
        }
    } elseif ($action === 'cancel') {
        db()->prepare("UPDATE bookings SET booking_status='Cancelled' WHERE booking_id=?")
            ->execute([$bookingId]);
        flash('success', 'Booking <strong>#' . $bookingId . '</strong> cancelled.');
    } elseif ($action === 'delete') {
        db()->prepare("DELETE FROM bookings WHERE booking_id=?")->execute([$bookingId]);
        flash('success', 'Booking #' . $bookingId . ' deleted from the records.');
    }
    redirect('bookings.php' . (isset($_POST['back']) ? '?' . $_POST['back'] : ''));
}

/* ---------------- Filters ---------------- */
$status = $_GET['status'] ?? '';
$q      = trim($_GET['q'] ?? '');
$sql = "SELECT b.*, r.room_name, r.room_type, u.name AS user_name
        FROM bookings b
        JOIN rooms r ON r.room_id = b.room_id
        JOIN users u ON u.user_id = b.user_id
        WHERE 1";
$params = [];
if (in_array($status, ['Pending','Confirmed','Cancelled'], true)) {
    $sql .= ' AND b.booking_status = :st';
    $params[':st'] = $status;
}
if ($q !== '') {
    $sql .= ' AND (b.guest_name LIKE :q OR b.guest_email LIKE :q OR r.room_name LIKE :q OR b.booking_id = :qid)';
    $params[':q']   = '%' . $q . '%';
    $params[':qid'] = ctype_digit($q) ? (int) $q : 0;
}
$sql .= " ORDER BY FIELD(b.booking_status,'Pending','Confirmed','Cancelled'), b.check_in ASC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$counts = db()->query(
    "SELECT booking_status, COUNT(*) c FROM bookings GROUP BY booking_status"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$backQuery = http_build_query(array_filter(['status' => $status, 'q' => $q]));
?>

<!-- status tabs -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;align-items:center">
  <?php
  $tabs = [
      '' => ['All', array_sum($counts)],
      'Pending'   => ['Pending', $counts['Pending'] ?? 0],
      'Confirmed' => ['Confirmed', $counts['Confirmed'] ?? 0],
      'Cancelled' => ['Cancelled', $counts['Cancelled'] ?? 0],
  ];
  foreach ($tabs as $key => $tab): ?>
    <a href="bookings.php<?= $key ? '?status=' . $key : '' ?>"
       class="mini-btn" style="<?= $status === $key ? 'background:var(--ink);color:var(--paper);border-color:var(--ink)' : '' ?>">
      <?= $tab[0] ?> <span style="opacity:.55">(<?= (int) $tab[1] ?>)</span>
    </a>
  <?php endforeach; ?>

  <form method="get" action="bookings.php" style="margin-left:auto;display:flex;gap:7px">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search guest, room or #id"
           style="border:1px solid var(--line);border-radius:999px;padding:8px 16px;font-size:12.5px;background:#fff;outline:none;min-width:220px">
    <button class="mini-btn">Search</button>
  </form>
</div>

<section class="panel">
  <div class="panel__head">
    <h2><?= count($bookings) ?> booking<?= count($bookings) === 1 ? '' : 's' ?></h2>
    <span class="card__title-sm">Overlap protection is enforced on confirm</span>
  </div>
  <div class="panel__body panel__body--flush">
    <?php if (!$bookings): ?>
      <div style="padding:56px 24px;text-align:center">
        <p style="font-size:13.5px;color:var(--ink-mute)">No bookings match this view.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data" style="min-width:940px">
          <thead>
            <tr>
              <th>#</th><th>Guest</th><th>Room</th><th>Dates</th>
              <th>Guests</th><th>Total</th><th>Status</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($bookings as $b): ?>
              <tr>
                <td><span class="cell-strong">#<?= (int) $b['booking_id'] ?></span>
                  <span class="cell-sub"><?= date('j M y', strtotime($b['booking_date'])) ?></span></td>
                <td>
                  <span class="cell-strong"><?= e($b['guest_name']) ?></span>
                  <span class="cell-sub"><?= e($b['guest_email']) ?></span>
                  <span class="cell-sub"><?= e($b['guest_phone']) ?></span>
                </td>
                <td>
                  <span class="cell-strong" style="font-weight:500"><?= e($b['room_name']) ?></span>
                  <span class="cell-sub"><?= e($b['room_type']) ?></span>
                </td>
                <td style="white-space:nowrap">
                  <span class="cell-strong" style="font-weight:500"><?= date('j M', strtotime($b['check_in'])) ?> → <?= date('j M Y', strtotime($b['check_out'])) ?></span>
                  <span class="cell-sub"><?= (int) $b['nights'] ?> night<?= $b['nights'] == 1 ? '' : 's' ?></span>
                </td>
                <td><?= (int) $b['guests'] ?></td>
                <td><span class="cell-strong"><?= money((float) $b['total_amount']) ?></span></td>
                <td><?= status_badge($b['booking_status']) ?></td>
                <td>
                  <div class="table-actions">
                    <?php if ($b['booking_status'] === 'Pending'): ?>
                      <form method="post" style="display:inline"><?= csrf_field() ?>
                        <input type="hidden" name="action" value="confirm">
                        <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                        <input type="hidden" name="back" value="<?= e($backQuery) ?>">
                        <button class="mini-btn mini-btn--ok">Confirm</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($b['booking_status'] !== 'Cancelled'): ?>
                      <form method="post" style="display:inline"
                            onsubmit="return confirm('Cancel booking #<?= (int) $b['booking_id'] ?>?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                        <input type="hidden" name="back" value="<?= e($backQuery) ?>">
                        <button class="mini-btn mini-btn--bad">Cancel</button>
                      </form>
                    <?php else: ?>
                      <form method="post" style="display:inline"
                            onsubmit="return confirm('Delete booking #<?= (int) $b['booking_id'] ?> permanently?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                        <input type="hidden" name="back" value="<?= e($backQuery) ?>">
                        <button class="mini-btn">Delete</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php if ($b['special_request']): ?>
                <tr style="background:var(--paper-2)">
                  <td colspan="8" style="font-size:12px;color:var(--ink-mute);padding:9px 16px">
                    <strong style="color:var(--ink-soft)">Special request:</strong> <?= e($b['special_request']) ?>
                  </td>
                </tr>
              <?php endif; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
