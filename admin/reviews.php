<?php
$pageTitle = 'Reviews';
$adminPage = 'reviews';
$adminSub  = 'Moderate what guests see on the public site';
require_once __DIR__ . '/../includes/admin-header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash('error', 'Session expired.'); redirect('reviews.php'); }
    $id = (int) ($_POST['review_id'] ?? 0);
    $to = ($_POST['action'] ?? '') === 'hide' ? 'hidden' : 'visible';
    db()->prepare("UPDATE reviews SET status=? WHERE review_id=?")->execute([$to, $id]);
    flash('success', 'Review #' . $id . ' is now <strong>' . $to . '</strong>.');
    redirect('reviews.php');
}

$reviews = db()->query(
    "SELECT rv.*, u.name AS user_name, r.room_name
     FROM reviews rv
     JOIN users u ON u.user_id = rv.user_id
     LEFT JOIN rooms r ON r.room_id = rv.room_id
     ORDER BY FIELD(rv.status,'visible','hidden'), rv.created_at DESC"
)->fetchAll();

$avg = db()->query("SELECT ROUND(AVG(rating),2) FROM reviews WHERE status='visible'")->fetchColumn();
$total = db()->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$visible = db()->query("SELECT COUNT(*) FROM reviews WHERE status='visible'")->fetchColumn();
?>

<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
  <div class="kpi"><div class="kpi__label">Average rating</div><div class="kpi__num"><?= e($avg ?: '—') ?></div><div class="kpi__sub">of 5.00</div></div>
  <div class="kpi"><div class="kpi__label">Total reviews</div><div class="kpi__num"><?= (int) $total ?></div><div class="kpi__sub"><?= (int) $visible ?> visible</div></div>
  <div class="kpi"><div class="kpi__label">Hidden</div><div class="kpi__num"><?= (int) $total - (int) $visible ?></div><div class="kpi__sub">not shown publicly</div></div>
</div>

<section class="panel">
  <div class="panel__head"><h2>All reviews</h2></div>
  <div class="panel__body">
    <div style="display:flex;flex-direction:column;gap:14px">
      <?php foreach ($reviews as $rv): ?>
        <article style="border:1px solid var(--line-soft);border-radius:10px;padding:18px 20px;<?= $rv['status']==='hidden' ? 'opacity:.55;' : '' ?>">
          <div style="display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;align-items:flex-start">
            <div style="display:flex;gap:11px;align-items:center">
              <span class="avatar" style="background:var(--sage)"><?= e(strtoupper(substr($rv['user_name'],0,1))) ?></span>
              <div>
                <strong style="font-size:13.5px"><?= e($rv['user_name']) ?></strong>
                <div style="font-size:11.5px;color:var(--ink-mute)">
                  <?= e($rv['room_name'] ?? 'General') ?> · <?= date('j M Y', strtotime($rv['created_at'])) ?>
                </div>
              </div>
            </div>
            <div style="display:flex;gap:10px;align-items:center">
              <span class="stars"><?= str_repeat('★', (int) $rv['rating']) ?></span>
              <span class="badge badge--<?= $rv['status']==='visible' ? 'ok' : 'muted' ?>"><?= $rv['status'] ?></span>
              <form method="post" style="display:inline"><?= csrf_field() ?>
                <input type="hidden" name="review_id" value="<?= (int) $rv['review_id'] ?>">
                <input type="hidden" name="action" value="<?= $rv['status']==='visible' ? 'hide' : 'show' ?>">
                <button class="mini-btn"><?= $rv['status']==='visible' ? 'Hide' : 'Show' ?></button>
              </form>
            </div>
          </div>
          <h4 style="font-size:15px;margin-top:12px;font-style:italic">“<?= e($rv['title']) ?>”</h4>
          <p style="font-size:13px;color:var(--ink-soft);margin-top:6px;line-height:1.7"><?= e($rv['comment']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
