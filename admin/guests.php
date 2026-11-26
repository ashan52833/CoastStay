<?php
$pageTitle = 'Guests';
$adminPage = 'guests';
$adminSub  = 'Registered guests and their booking history';
require_once __DIR__ . '/../includes/admin-header.php';

$guests = db()->query(
    "SELECT u.*,
            COUNT(b.booking_id) AS booking_count,
            COALESCE(SUM(CASE WHEN b.booking_status='Confirmed' THEN b.total_amount ELSE 0 END),0) AS lifetime,
            MAX(b.check_in) AS last_stay
     FROM users u
     LEFT JOIN bookings b ON b.user_id = u.user_id
     WHERE u.role = 'guest'
     GROUP BY u.user_id
     ORDER BY lifetime DESC, u.created_at DESC"
)->fetchAll();
?>

<section class="panel">
  <div class="panel__head">
    <h2>Guest accounts</h2>
    <span class="card__title-sm"><?= count($guests) ?> registered</span>
  </div>
  <div class="panel__body panel__body--flush">
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr><th>Guest</th><th>Contact</th><th>Bookings</th><th>Confirmed value</th><th>Last stay</th><th>Joined</th></tr>
        </thead>
        <tbody>
          <?php foreach ($guests as $g): ?>
            <tr>
              <td>
                <div style="display:flex;gap:10px;align-items:center">
                  <span class="avatar" style="background:var(--sage)"><?= e(strtoupper(substr($g['name'],0,1))) ?></span>
                  <div>
                    <span class="cell-strong"><?= e($g['name']) ?></span>
                    <span class="cell-sub">#<?= (int) $g['user_id'] ?></span>
                  </div>
                </div>
              </td>
              <td>
                <span class="cell-sub" style="margin:0"><?= e($g['email']) ?></span>
                <span class="cell-sub"><?= e($g['contact_number']) ?></span>
              </td>
              <td><?= (int) $g['booking_count'] ?></td>
              <td><span class="cell-strong"><?= money((float) $g['lifetime']) ?></span></td>
              <td style="font-size:12.5px"><?= $g['last_stay'] ? date('j M Y', strtotime($g['last_stay'])) : '—' ?></td>
              <td style="font-size:12.5px"><?= date('j M Y', strtotime($g['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
