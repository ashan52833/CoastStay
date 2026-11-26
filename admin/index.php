<?php
$pageTitle = 'Dashboard';
$adminPage = 'index';
$adminSub  = 'Live numbers from the booking system — ' . date('l j F Y');
require_once __DIR__ . '/../includes/admin-header.php';

/* ---------------- KPIs ---------------- */
$pending   = (int) db()->query("SELECT COUNT(*) FROM bookings WHERE booking_status='Pending'")->fetchColumn();
$confirmed = (int) db()->query("SELECT COUNT(*) FROM bookings WHERE booking_status='Confirmed'")->fetchColumn();
$cancelled = (int) db()->query("SELECT COUNT(*) FROM bookings WHERE booking_status='Cancelled'")->fetchColumn();
$totalBookings = $pending + $confirmed + $cancelled;

$revenue = (float) db()->query(
    "SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE booking_status='Confirmed'"
)->fetchColumn();

$revMonth = (float) db()->query(
    "SELECT COALESCE(SUM(total_amount),0) FROM bookings
     WHERE booking_status='Confirmed' AND check_in >= DATE_FORMAT(CURDATE(),'%Y-%m-01')"
)->fetchColumn();

$pendingValue = (float) db()->query(
    "SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE booking_status='Pending'"
)->fetchColumn();

$roomsTotal  = (int) db()->query("SELECT COUNT(*) FROM rooms WHERE room_status='available'")->fetchColumn();
$guestsTotal = (int) db()->query("SELECT COUNT(*) FROM users WHERE role='guest'")->fetchColumn();
$nightsSold  = (int) db()->query("SELECT COALESCE(SUM(nights),0) FROM bookings WHERE booking_status='Confirmed'")->fetchColumn();

$arrivalsToday = (int) db()->query(
    "SELECT COUNT(*) FROM bookings WHERE booking_status='Confirmed' AND check_in = CURDATE()"
)->fetchColumn();
$inHouse = (int) db()->query(
    "SELECT COUNT(*) FROM bookings
     WHERE booking_status='Confirmed' AND check_in <= CURDATE() AND check_out > CURDATE()"
)->fetchColumn();

/* ---------------- Revenue by month (last 6 months) ---------------- */
$byMonth = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("-$i months"));
    $byMonth[$key] = ['label' => date('M', strtotime("-$i months")), 'amount' => 0.0, 'count' => 0];
}
$rows = db()->query(
    "SELECT DATE_FORMAT(booking_date,'%Y-%m') AS ym, SUM(total_amount) AS amt, COUNT(*) AS c
     FROM bookings
     WHERE booking_date >= DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'), INTERVAL 5 MONTH)
       AND booking_status <> 'Cancelled'
     GROUP BY ym"
)->fetchAll();
foreach ($rows as $r) {
    if (isset($byMonth[$r['ym']])) {
        $byMonth[$r['ym']]['amount'] = (float) $r['amt'];
        $byMonth[$r['ym']]['count']  = (int) $r['c'];
    }
}
$maxMonth = max(1.0, ...array_column($byMonth, 'amount'));

/* ---------------- Upcoming 30-day occupancy per room ---------------- */
$rooms = db()->query("SELECT room_id, room_name, room_status FROM rooms ORDER BY room_id")->fetchAll();
$occ = [];
foreach ($rooms as $room) {
    $covered = 0;
    $stmt = db()->prepare(
        "SELECT check_in, check_out FROM bookings
         WHERE room_id = ? AND booking_status = 'Confirmed'
           AND check_out > CURDATE() AND check_in < CURDATE() + INTERVAL 30 DAY"
    );
    $stmt->execute([(int) $room['room_id']]);
    foreach ($stmt->fetchAll() as $b) {
        $start = max(strtotime($b['check_in']), strtotime('today'));
        $end   = min(strtotime($b['check_out']), strtotime('+30 days'));
        $covered += max(0, (int) round(($end - $start) / 86400));
    }
    $occ[] = $room + ['pct' => (int) round(min(100, ($covered / 30) * 100))];
}

/* ---------------- Recent bookings ---------------- */
$recent = db()->query(
    "SELECT b.*, r.room_name, u.name AS user_name
     FROM bookings b JOIN rooms r ON r.room_id=b.room_id JOIN users u ON u.user_id=b.user_id
     ORDER BY b.booking_date DESC LIMIT 6"
)->fetchAll();

/* ---------------- Arrivals in next 7 days ---------------- */
$arrivals = db()->query(
    "SELECT b.*, r.room_name, u.name AS user_name
     FROM bookings b JOIN rooms r ON r.room_id=b.room_id JOIN users u ON u.user_id=b.user_id
     WHERE b.booking_status='Confirmed'
       AND b.check_in BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY
     ORDER BY b.check_in ASC"
)->fetchAll();
?>

<div class="kpi-grid">
  <div class="kpi kpi--accent">
    <div class="kpi__label">Confirmed revenue</div>
    <div class="kpi__num"><?= money($revenue) ?></div>
    <div class="kpi__sub"><?= $nightsSold ?> nights sold in total</div>
  </div>
  <div class="kpi">
    <div class="kpi__label">Pending requests</div>
    <div class="kpi__num" style="color:var(--sand)"><?= $pending ?></div>
    <div class="kpi__sub"><?= money($pendingValue) ?> waiting on you</div>
  </div>
  <div class="kpi">
    <div class="kpi__label">In house today</div>
    <div class="kpi__num"><?= $inHouse ?></div>
    <div class="kpi__sub"><?= $arrivalsToday ?> arrival<?= $arrivalsToday === 1 ? '' : 's' ?> today</div>
  </div>
  <div class="kpi">
    <div class="kpi__label">Guests registered</div>
    <div class="kpi__num"><?= $guestsTotal ?></div>
    <div class="kpi__sub"><?= $roomsTotal ?> rooms live · <?= $totalBookings ?> bookings</div>
  </div>
</div>

<div class="admin-2col" style="margin-bottom:20px">
  <!-- revenue chart -->
  <section class="panel">
    <div class="panel__head">
      <h2>Booking value · last 6 months</h2>
      <span class="card__title-sm">This month <?= money($revMonth) ?></span>
    </div>
    <div class="panel__body">
      <div class="chart">
        <?php foreach ($byMonth as $m): $h = ($m['amount'] / $maxMonth) * 100; ?>
          <div class="chart__col <?= $m['count'] ? '' : '' ?>">
            <span class="chart__val"><?= $m['amount'] ? money($m['amount']) : '—' ?></span>
            <div class="chart__bar" style="height:<?= max(3, $h) ?>%" title="<?= $m['count'] ?> bookings"></div>
            <span class="chart__label"><?= e($m['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- occupancy -->
  <section class="panel">
    <div class="panel__head">
      <h2>Occupancy · next 30 days</h2>
      <span class="card__title-sm">Confirmed only</span>
    </div>
    <div class="panel__body" style="padding-top:10px">
      <?php foreach ($occ as $o): ?>
        <div class="occ-row">
          <span class="occ-row__name"><?= e($o['room_name']) ?></span>
          <div class="occ-row__bar">
            <div class="occ-row__fill <?= $o['pct'] >= 70 ? 'occ-row__fill--hot' : '' ?>" style="width:<?= max(1, $o['pct']) ?>%"></div>
          </div>
          <span class="occ-row__pct"><?= $o['pct'] ?>%</span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<div class="admin-2col">
  <!-- recent bookings -->
  <section class="panel">
    <div class="panel__head">
      <h2>Latest requests</h2>
      <a href="bookings.php" class="mini-btn">All bookings</a>
    </div>
    <div class="panel__body panel__body--flush">
      <div class="table-wrap">
        <table class="data" style="min-width:auto">
          <thead><tr><th>Guest</th><th>Room</th><th>Dates</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($recent as $b): ?>
              <tr>
                <td>
                  <span class="cell-strong"><?= e($b['guest_name']) ?></span>
                  <span class="cell-sub">#<?= (int) $b['booking_id'] ?> · <?= date('j M', strtotime($b['booking_date'])) ?></span>
                </td>
                <td style="font-size:12.5px"><?= e($b['room_name']) ?></td>
                <td style="font-size:12.5px;white-space:nowrap"><?= date('j M', strtotime($b['check_in'])) ?> → <?= date('j M', strtotime($b['check_out'])) ?></td>
                <td><?= status_badge($b['booking_status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- arrivals -->
  <section class="panel">
    <div class="panel__head">
      <h2>Arriving this week</h2>
      <?php if ($pending): ?>
        <a href="bookings.php?status=Pending" class="mini-btn mini-btn--ok">Confirm <?= $pending ?> pending</a>
      <?php endif; ?>
    </div>
    <div class="panel__body">
      <?php if (!$arrivals): ?>
        <p style="font-size:13px;color:var(--ink-mute);text-align:center;padding:24px 0">No confirmed arrivals in the next seven days.</p>
      <?php else: ?>
        <?php foreach ($arrivals as $a): ?>
          <div style="display:flex;gap:12px;align-items:center;padding:11px 0;border-bottom:1px solid var(--line-soft)">
            <div style="width:44px;height:44px;border-radius:8px;background:var(--paper-2);display:grid;place-items:center;flex:0 0 auto;text-align:center;line-height:1.1">
              <div>
                <div style="font-size:9px;letter-spacing:.1em;text-transform:uppercase;color:var(--ink-mute)"><?= date('M', strtotime($a['check_in'])) ?></div>
                <div style="font-family:var(--display);font-size:17px"><?= date('j', strtotime($a['check_in'])) ?></div>
              </div>
            </div>
            <div style="flex:1;min-width:0">
              <div style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($a['guest_name']) ?></div>
              <div style="font-size:11.5px;color:var(--ink-mute)"><?= e($a['room_name']) ?> · <?= (int) $a['guests'] ?> guests · <?= (int) $a['nights'] ?> nights</div>
            </div>
            <span style="font-size:12.5px;font-weight:600"><?= money((float) $a['total_amount']) ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
