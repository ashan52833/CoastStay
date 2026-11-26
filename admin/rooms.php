<?php
$pageTitle = 'Rooms';
$adminPage = 'rooms';
$adminSub  = 'Add, edit, deactivate or remove rooms from the catalogue';
require_once __DIR__ . '/../includes/admin-header.php';

$errors = [];
$editing = null;

/* ---------------- Actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash('error', 'Session expired — please try again.');
        redirect('rooms.php');
    }
    $action = $_POST['action'] ?? '';

    /* ---- create / update ---- */
    if ($action === 'save') {
        $id      = (int) ($_POST['room_id'] ?? 0);
        $name    = trim($_POST['room_name'] ?? '');
        $type    = $_POST['room_type'] ?? 'Deluxe';
        $desc    = trim($_POST['description'] ?? '');
        $price   = (float) ($_POST['price_per_night'] ?? 0);
        $maxG    = (int) ($_POST['max_guests'] ?? 1);
        $status  = $_POST['room_status'] ?? 'available';
        $image   = trim($_POST['image'] ?? 'assets/img/room-ocean.jpg');
        $fac     = trim($_POST['facilities'] ?? '');

        if (mb_strlen($name) < 3)                              { $errors[] = 'Room name must be at least 3 characters.'; }
        if (!in_array($type, ['Standard','Deluxe','Suite','Villa'], true)) { $errors[] = 'Invalid room type.'; }
        if (mb_strlen($desc) < 20)                             { $errors[] = 'Please write a fuller description (20+ characters).'; }
        if ($price <= 0 || $price > 100000)                    { $errors[] = 'Price must be between 1 and 100,000.'; }
        if ($maxG < 1 || $maxG > 20)                           { $errors[] = 'Max guests must be between 1 and 20.'; }
        if (!in_array($status, ['available','maintenance','inactive'], true)) { $errors[] = 'Invalid room status.'; }

        if (!$errors) {
            if ($id > 0) {
                $sql = "UPDATE rooms SET room_name=?, room_type=?, description=?, price_per_night=?,
                        max_guests=?, room_status=?, image=?, facilities=? WHERE room_id=?";
                db()->prepare($sql)->execute([$name, $type, $desc, $price, $maxG, $status, $image, $fac, $id]);
                flash('success', 'Room <strong>' . e($name) . '</strong> updated.');
            } else {
                $sql = "INSERT INTO rooms (room_name, room_type, description, price_per_night, max_guests, room_status, image, facilities)
                        VALUES (?,?,?,?,?,?,?,?)";
                db()->prepare($sql)->execute([$name, $type, $desc, $price, $maxG, $status, $image, $fac]);
                flash('success', 'Room <strong>' . e($name) . '</strong> added.');
            }
            redirect('rooms.php');
        }
    }

    /* ---- soft delete (deactivate) ---- */
    if ($action === 'deactivate') {
        $id = (int) ($_POST['room_id'] ?? 0);
        // Refuse if future confirmed bookings still need it.
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM bookings WHERE room_id=? AND booking_status IN ('Confirmed','Pending')
             AND check_out >= CURDATE()"
        );
        $stmt->execute([$id]);
        $active = (int) $stmt->fetchColumn();
        if ($active > 0) {
            flash('error', 'That room has ' . $active . ' active booking(s) — cancel or move them before deactivating.');
        } else {
            db()->prepare("UPDATE rooms SET room_status='inactive' WHERE room_id=?")->execute([$id]);
            flash('success', 'Room deactivated (records kept for reporting).');
        }
        redirect('rooms.php');
    }

    /* ---- reactivate ---- */
    if ($action === 'activate') {
        $id = (int) ($_POST['room_id'] ?? 0);
        db()->prepare("UPDATE rooms SET room_status='available' WHERE room_id=?")->execute([$id]);
        flash('success', 'Room is live on the public site again.');
        redirect('rooms.php');
    }

    /* ---- hard delete ---- */
    if ($action === 'delete') {
        $id = (int) ($_POST['room_id'] ?? 0);
        $stmt = db()->prepare("SELECT COUNT(*) FROM bookings WHERE room_id=?");
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('error', 'This room has booking history — deactivate it instead so reports stay accurate.');
        } else {
            db()->prepare("DELETE FROM rooms WHERE room_id=?")->execute([$id]);
            flash('success', 'Room deleted.');
        }
        redirect('rooms.php');
    }
}

if (isset($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM rooms WHERE room_id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$rooms = db()->query(
    "SELECT r.*,
            (SELECT COUNT(*) FROM bookings b WHERE b.room_id=r.room_id AND b.booking_status IN ('Pending','Confirmed') AND b.check_out >= CURDATE()) AS active_bookings
     FROM rooms r ORDER BY FIELD(r.room_status,'available','maintenance','inactive'), r.room_id"
)->fetchAll();
?>

<div class="admin-2col" style="grid-template-columns:1fr 1.5fr">

  <!-- ---------- form ---------- -->
  <section class="panel">
    <div class="panel__head">
      <h2><?= $editing ? 'Edit room' : 'Add a room' ?></h2>
      <?php if ($editing): ?><a href="rooms.php" class="mini-btn">Cancel</a><?php endif; ?>
    </div>
    <div class="panel__body">
      <?php if ($errors): ?>
        <div class="alert alert--error" style="margin-bottom:18px">
          <span class="alert__icon">!</span>
          <div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
        </div>
      <?php endif; ?>

      <form method="post" action="rooms.php" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="room_id" value="<?= (int) ($editing['room_id'] ?? 0) ?>">

        <div class="form-row">
          <label for="room_name">Room name</label>
          <input type="text" id="room_name" name="room_name" required data-rule="min:3"
                 value="<?= e($editing['room_name'] ?? ($_POST['room_name'] ?? '')) ?>" placeholder="Ocean Horizon Suite">
          <span class="err-msg">At least 3 characters.</span>
        </div>

        <div class="form-grid mt-16">
          <div class="form-row">
            <label for="room_type">Type</label>
            <select id="room_type" name="room_type">
              <?php foreach (['Standard','Deluxe','Suite','Villa'] as $t): ?>
                <option value="<?= $t ?>"<?= ($editing['room_type'] ?? '') === $t ? ' selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <label for="room_status">Status</label>
            <select id="room_status" name="room_status">
              <?php foreach (['available' => 'Available', 'maintenance' => 'Maintenance', 'inactive' => 'Inactive'] as $v => $l): ?>
                <option value="<?= $v ?>"<?= ($editing['room_status'] ?? '') === $v ? ' selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <label for="price_per_night">Price / night (<?= CURRENCY_SIGN ?>)</label>
            <input type="number" id="price_per_night" name="price_per_night" min="1" step="0.01" required
                   value="<?= e((string) ($editing['price_per_night'] ?? '150')) ?>">
            <span class="err-msg">Enter a price above zero.</span>
          </div>
          <div class="form-row">
            <label for="max_guests">Max guests</label>
            <input type="number" id="max_guests" name="max_guests" min="1" max="20" required
                   value="<?= (int) ($editing['max_guests'] ?? 2) ?>">
            <span class="err-msg">Between 1 and 20.</span>
          </div>
          <div class="form-row form-row--full">
            <label for="description">Description</label>
            <textarea id="description" name="description" required data-rule="min:20"
                      placeholder="What makes this room worth waking up in?"><?= e($editing['description'] ?? '') ?></textarea>
            <span class="err-msg">Please write at least 20 characters.</span>
          </div>
          <div class="form-row form-row--full">
            <label for="facilities">Facilities (pipe separated)</label>
            <input type="text" id="facilities" name="facilities"
                   value="<?= e($editing['facilities'] ?? '') ?>"
                   placeholder="Ocean view|King bed|Air conditioning|Free Wi-Fi">
            <span class="hint">Split each facility with a <code>|</code> character.</span>
          </div>
          <div class="form-row form-row--full">
            <label for="image">Image path</label>
            <input type="text" id="image" name="image"
                   value="<?= e($editing['image'] ?? 'assets/img/room-ocean.jpg') ?>">
            <span class="hint">Path relative to the site root, e.g. <code>assets/img/room-garden.jpg</code></span>
          </div>
        </div>

        <button type="submit" class="btn btn--terra btn--sm mt-24" style="width:100%">
          <?= $editing ? 'Save changes' : 'Add room' ?>
        </button>
      </form>
    </div>
  </section>

  <!-- ---------- list ---------- -->
  <section class="panel">
    <div class="panel__head">
      <h2>Room catalogue</h2>
      <span class="card__title-sm"><?= count($rooms) ?> total</span>
    </div>
    <div class="panel__body panel__body--flush">
      <div class="table-wrap">
        <table class="data" style="min-width:640px">
          <thead>
            <tr><th>Room</th><th>Type</th><th>Rate</th><th>Guests</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rooms as $r): ?>
              <tr>
                <td>
                  <div style="display:flex;gap:10px;align-items:center">
                    <img src="../<?= e($r['image']) ?>" alt="" style="width:42px;height:36px;object-fit:cover;border-radius:4px;flex:0 0 auto">
                    <div>
                      <span class="cell-strong"><?= e($r['room_name']) ?></span>
                      <span class="cell-sub"><?= $r['active_bookings'] ?> upcoming</span>
                    </div>
                  </div>
                </td>
                <td style="font-size:12.5px"><?= e($r['room_type']) ?></td>
                <td><span class="cell-strong"><?= money((float) $r['price_per_night']) ?></span></td>
                <td style="font-size:12.5px"><?= (int) $r['max_guests'] ?></td>
                <td>
                  <?php
                  $map = ['available' => ['ok', 'Available'], 'maintenance' => ['warn', 'Maintenance'], 'inactive' => ['muted', 'Inactive']];
                  [$cls, $label] = $map[$r['room_status']] ?? ['muted', $r['room_status']];
                  ?>
                  <span class="badge badge--<?= $cls ?>"><?= $label ?></span>
                </td>
                <td>
                  <div class="table-actions">
                    <a href="rooms.php?edit=<?= (int) $r['room_id'] ?>" class="mini-btn">Edit</a>
                    <?php if ($r['room_status'] === 'inactive'): ?>
                      <form method="post" style="display:inline"><?= csrf_field() ?>
                        <input type="hidden" name="action" value="activate">
                        <input type="hidden" name="room_id" value="<?= (int) $r['room_id'] ?>">
                        <button class="mini-btn mini-btn--ok">Activate</button>
                      </form>
                    <?php else: ?>
                      <form method="post" style="display:inline"
                            onsubmit="return confirm('Deactivate <?= e($r['room_name']) ?>? It will disappear from the public site.')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="deactivate">
                        <input type="hidden" name="room_id" value="<?= (int) $r['room_id'] ?>">
                        <button class="mini-btn mini-btn--bad">Deactivate</button>
                      </form>
                    <?php endif; ?>
                    <?php if (!$r['active_bookings']): ?>
                      <form method="post" style="display:inline"
                            onsubmit="return confirm('Permanently delete <?= e($r['room_name']) ?>?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="room_id" value="<?= (int) $r['room_id'] ?>">
                        <button class="mini-btn mini-btn--bad">Delete</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
