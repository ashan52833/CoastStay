<?php
require_once __DIR__ . '/config.php';

/* ---------- Filters from the query string ---------------------------- */
$type     = $_GET['type']     ?? '';
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float) $_GET['max_price'] : null;
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float) $_GET['min_price'] : null;
$facility = $_GET['facility'] ?? '';
$sort     = $_GET['sort']     ?? 'recommended';
$guests   = isset($_GET['guests']) ? max(1, (int) $_GET['guests']) : null;
$checkIn  = $_GET['check_in']  ?? '';
$checkOut = $_GET['check_out'] ?? '';

$validDates = false;
$nights = 0;
if ($checkIn && $checkOut && strtotime($checkOut) > strtotime($checkIn)) {
    $validDates = true;
    $nights = nights_between($checkIn, $checkOut);
}

$sql = "SELECT r.*, ROUND(AVG(rv.rating),1) AS avg_rating, COUNT(rv.review_id) AS review_count
        FROM rooms r
        LEFT JOIN reviews rv ON rv.room_id = r.room_id AND rv.status = 'visible'
        WHERE r.room_status = 'available'";
$params = [];
if ($type !== '' && in_array($type, ['Standard', 'Deluxe', 'Suite', 'Villa'], true)) {
    $sql .= ' AND r.room_type = :type';
    $params[':type'] = $type;
}
if ($maxPrice !== null) { $sql .= ' AND r.price_per_night <= :max'; $params[':max'] = $maxPrice; }
if ($minPrice !== null) { $sql .= ' AND r.price_per_night >= :min'; $params[':min'] = $minPrice; }
if ($guests !== null)   { $sql .= ' AND r.max_guests >= :g';     $params[':g'] = $guests; }
if ($facility !== '')   { $sql .= ' AND r.facilities LIKE :fac';  $params[':fac'] = '%' . $facility . '%'; }

$sql .= ' GROUP BY r.room_id';
$sql .= match ($sort) {
    'price_asc'  => ' ORDER BY r.price_per_night ASC',
    'price_desc' => ' ORDER BY r.price_per_night DESC',
    'name'       => ' ORDER BY r.room_name ASC',
    default      => ' ORDER BY FIELD(r.room_type,\'Suite\',\'Villa\',\'Deluxe\',\'Standard\'), r.price_per_night DESC',
};
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

/* Which rooms clash with the requested dates? */
$booked = $validDates ? booked_room_ids($checkIn, $checkOut) : [];

/* Facility chips available across the catalogue */
$allFacilities = [];
foreach (db()->query("SELECT facilities FROM rooms WHERE room_status='available'") as $row) {
    foreach (facilities_list($row['facilities']) as $f) { $allFacilities[$f] = true; }
}
$allFacilities = array_keys($allFacilities);
sort($allFacilities);

$page = 'rooms';
$pageTitle = 'Rooms & rates — ' . SITE_NAME;
$pageDesc  = 'Six rooms and villas on the south coast of Sri Lanka, from garden hideaways to beachfront family pavilions. Live availability and direct rates.';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
  <img src="assets/img/pool-deck.jpg" alt="">
  <div class="shell page-head__inner">
    <nav class="crumbs"><a href="index.php">Home</a><span>/</span><span>Rooms</span></nav>
    <h1 class="display-lg">Rooms &amp; rates</h1>
    <p>Six places to wake up. All rates are per night for two guests, breakfast
       included, and booked directly with the family — no middlemen, no fees.</p>
  </div>
</section>

<section class="section section--tight">
  <div class="shell">

    <!-- filter bar -->
    <form class="card" method="get" action="rooms.php" id="filterForm" style="margin-bottom:34px">
      <div class="card__pad" style="padding:20px 24px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:18px">
          <h2 style="font-size:20px;font-family:var(--display)">Find your room</h2>
          <span class="card__title-sm"><?= count($rooms) ?> room<?= count($rooms) === 1 ? '' : 's' ?> shown</span>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px">
          <div class="form-row">
            <label for="f_in">Check in</label>
            <input type="date" id="f_in" name="check_in" value="<?= e($checkIn) ?>">
          </div>
          <div class="form-row">
            <label for="f_out">Check out</label>
            <input type="date" id="f_out" name="check_out" value="<?= e($checkOut) ?>" data-checkout data-checkin="f_in">
          </div>
          <div class="form-row">
            <label for="f_guests">Guests</label>
            <select id="f_guests" name="guests">
              <option value="">Any</option>
              <?php for ($g = 1; $g <= 6; $g++): ?>
                <option value="<?= $g ?>"<?= $guests === $g ? ' selected' : '' ?>><?= $g ?> guest<?= $g === 1 ? '' : 's' ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="form-row">
            <label for="f_type">Room type</label>
            <select id="f_type" name="type">
              <option value="">All types</option>
              <?php foreach (['Standard', 'Deluxe', 'Suite', 'Villa'] as $t): ?>
                <option value="<?= $t ?>"<?= $type === $t ? ' selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <label for="f_facility">Facility</label>
            <select id="f_facility" name="facility">
              <option value="">Any facility</option>
              <?php foreach ($allFacilities as $f): ?>
                <option value="<?= e($f) ?>"<?= $facility === $f ? ' selected' : '' ?>><?= e($f) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <label for="f_max">Max price / night</label>
            <input type="number" id="f_max" name="max_price" min="0" step="25"
                   placeholder="e.g. 250" value="<?= $maxPrice !== null ? e((string) $maxPrice) : '' ?>">
          </div>
          <div class="form-row">
            <label for="f_sort">Sort by</label>
            <select id="f_sort" name="sort">
              <option value="recommended"<?= $sort === 'recommended' ? ' selected' : '' ?>>Recommended</option>
              <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>Price: low to high</option>
              <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>Price: high to low</option>
              <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>>Name A–Z</option>
            </select>
          </div>
          <div class="form-row" style="justify-content:flex-end">
            <label>&nbsp;</label>
            <div style="display:flex;gap:8px">
              <button type="submit" class="btn btn--terra btn--sm" style="flex:1">Apply</button>
              <a href="rooms.php" class="btn btn--ghost btn--sm">Reset</a>
            </div>
          </div>
        </div>

        <?php if ($validDates): ?>
          <div class="alert alert--info" style="margin-top:16px">
            <span class="alert__icon">i</span>
            <div>Showing live availability for <strong><?= $nights ?> night<?= $nights === 1 ? '' : 's' ?></strong>
              · <?= date('D j M Y', strtotime($checkIn)) ?> → <?= date('D j M Y', strtotime($checkOut)) ?>.
              Rooms already reserved for these dates are marked below.</div>
          </div>
        <?php endif; ?>
      </div>
    </form>

    <!-- results -->
    <?php if (!$rooms): ?>
      <div class="empty">
        <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
          <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
        </svg>
        <h3>No rooms match those filters</h3>
        <p>Try widening the price range or clearing the facility filter — we only have six rooms, so it's easy to over-narrow.</p>
        <a href="rooms.php" class="btn btn--ghost btn--sm mt-24">Clear filters</a>
      </div>
    <?php else: ?>
      <div class="rooms-grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr))">
        <?php foreach ($rooms as $i => $room):
          $isBooked = in_array((int) $room['room_id'], $booked, true);
          $q = quote_stay((float) $room['price_per_night'], $validDates ? $checkIn : date('Y-m-d'), $validDates ? $checkOut : date('Y-m-d', strtotime('+1 day')));
        ?>
          <article class="room-card reveal <?= $isBooked ? 'is-unavailable' : '' ?>" style="transition-delay:<?= min($i, 5) * 0.07 ?>s">
            <a href="room-detail.php?id=<?= (int) $room['room_id'] ?>" class="room-card__media">
              <img src="<?= e($room['image']) ?>" alt="<?= e($room['room_name']) ?>" loading="lazy">
              <span class="room-card__type"><?= e($room['room_type']) ?></span>
              <span class="room-card__price"><?= money((float) $room['price_per_night']) ?> <span>/ night</span></span>
            </a>

            <div class="room-card__body">
              <h3 class="room-card__title"><a href="room-detail.php?id=<?= (int) $room['room_id'] ?>"><?= e($room['room_name']) ?></a></h3>
              <div class="room-card__meta">
                <span>◗ Sleeps <?= (int) $room['max_guests'] ?></span>
                <?php if ($room['avg_rating']): ?>
                  <span class="stars"><?= str_repeat('★', (int) round((float) $room['avg_rating'])) ?><span style="color:var(--line)"><?= str_repeat('★', 5 - (int) round((float) $room['avg_rating'])) ?></span></span>
                  <span><?= e($room['avg_rating']) ?></span>
                <?php endif; ?>
                <?php if ($validDates): ?>
                  <span><?= $isBooked ? '✕ Reserved' : '✓ Available' ?></span>
                <?php endif; ?>
              </div>
              <p class="room-card__desc"><?= e($room['description']) ?></p>

              <div class="room-card__tags">
                <?php foreach (array_slice(facilities_list($room['facilities']), 0, 4) as $f): ?>
                  <span class="tag"><?= e($f) ?></span>
                <?php endforeach; ?>
              </div>

              <?php if ($isBooked): ?>
                <div class="room-card__foot">
                  <span style="font-size:12.5px;color:var(--danger);font-weight:600">Reserved for your dates</span>
                  <a href="room-detail.php?id=<?= (int) $room['room_id'] ?>" class="link-arrow" style="border:0;padding:0;font-size:11.5px">View room</a>
                </div>
              <?php else: ?>
                <div class="room-card__foot">
                  <div>
                    <?php if ($validDates): ?>
                      <div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:var(--ink-mute)"><?= $nights ?> night<?= $nights === 1 ? '' : 's' ?></div>
                      <strong style="font-family:var(--display);font-size:21px"><?= money($q['total']) ?></strong>
                    <?php else: ?>
                      <div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:var(--ink-mute)">From</div>
                      <strong style="font-family:var(--display);font-size:21px"><?= money((float) $room['price_per_night']) ?></strong>
                    <?php endif; ?>
                  </div>
                  <a href="booking.php?room_id=<?= (int) $room['room_id'] ?><?= $validDates ? '&check_in=' . e($checkIn) . '&check_out=' . e($checkOut) : '' ?>"
                     class="btn btn--sm btn--terra">Book</a>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
