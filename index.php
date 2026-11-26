<?php
require_once __DIR__ . '/config.php';

/* --- Featured rooms ------------------------------------------------- */
$featured = db()->query(
    "SELECT r.*, ROUND(AVG(rv.rating),1) AS avg_rating, COUNT(rv.review_id) AS review_count
     FROM rooms r
     LEFT JOIN reviews rv ON rv.room_id = r.room_id AND rv.status = 'visible'
     WHERE r.room_status = 'available'
     GROUP BY r.room_id
     ORDER BY FIELD(r.room_type,'Suite','Villa','Deluxe','Standard'), r.price_per_night DESC
     LIMIT 3"
)->fetchAll();

/* --- Latest visible reviews ----------------------------------------- */
$reviews = db()->query(
    "SELECT rv.*, u.name, r.room_name
     FROM reviews rv
     JOIN users u ON u.user_id = rv.user_id
     LEFT JOIN rooms r ON r.room_id = rv.room_id
     WHERE rv.status = 'visible'
     ORDER BY rv.created_at DESC LIMIT 3"
)->fetchAll();

$avgRating = db()->query("SELECT ROUND(AVG(rating),1) FROM reviews WHERE status='visible'")->fetchColumn() ?: '5.0';
$reviewTotal = db()->query("SELECT COUNT(*) FROM reviews WHERE status='visible'")->fetchColumn();
$roomCount = db()->query("SELECT COUNT(*) FROM rooms WHERE room_status='available'")->fetchColumn();

$page = 'index';
$pageTitle = SITE_NAME . ' — Barefoot-luxury coastal villa in Mirissa, Sri Lanka';
$heroMode = true;
include __DIR__ . '/includes/header.php';
?>

<!-- =====================================================================
     HERO
     ===================================================================== -->
<section class="hero">
  <div class="hero__media">
    <img src="assets/img/hero.jpg" alt="Infinity pool at Villa Nila overlooking the Indian Ocean at sunset" fetchpriority="high">
  </div>

  <div class="hero__inner shell">
    <div class="hero__rail">
      <span class="eyebrow eyebrow--light"><?= e($info['villa_name'] ?? SITE_NAME) ?> · Est. 2004</span>
      <span class="hero__coords">
        <span>5°53′N 80°27′E</span>
        <span>Mirissa, Southern Sri Lanka</span>
      </span>
    </div>

    <h1 class="display-xl">A quiet stretch of the <em>Indian Ocean</em>, all to yourself.</h1>
    <p class="hero__sub">
      Eight rooms, one long pool and a house full of books — set on a crescent of sand
      twenty minutes from the whale boats of Mirissa. Family-run, unhurried, and open year round.
    </p>

    <div class="hero__cta">
      <a href="rooms.php" class="btn btn--light">Explore the rooms</a>
      <a href="#availability" class="btn btn--outline-light">Check availability</a>
    </div>
  </div>

  <span class="scroll-cue">Scroll</span>
</section>

<!-- =====================================================================
     AVAILABILITY BAR
     ===================================================================== -->
<section class="section--tight" id="availability" style="margin-top:-58px;position:relative;z-index:5">
  <div class="shell">
    <form class="bookbar" action="availability.php" method="get">
      <div class="field">
        <label for="bar_in">Check in</label>
        <input type="date" id="bar_in" name="check_in" required>
      </div>
      <div class="field">
        <label for="bar_out">Check out</label>
        <input type="date" id="bar_out" name="check_out" required data-checkout data-checkin="bar_in">
      </div>
      <div class="field">
        <label for="bar_guests">Guests</label>
        <select id="bar_guests" name="guests">
          <?php for ($g = 1; $g <= 6; $g++): ?>
            <option value="<?= $g ?>"<?= $g === 2 ? ' selected' : '' ?>><?= $g ?> <?= $g === 1 ? 'guest' : 'guests' ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <button type="submit" class="btn btn--terra">Check availability</button>
    </form>
    <p style="font-size:11.5px;color:var(--ink-mute);letter-spacing:.06em;margin-top:14px;text-align:center">
      Direct rates — no booking fees. Free cancellation up to 7 days before arrival.
    </p>
  </div>
</section>

<!-- =====================================================================
     INTRO / THE VILLA
     ===================================================================== -->
<section class="section">
  <div class="shell">
    <div class="intro-grid">
      <div class="intro-copy reveal">
        <span class="eyebrow">The house</span>
        <h2 class="display-lg mt-16">Built for the sound of the surf, not the schedule.</h2>
        <p class="lede mt-24">
          Villa Nila sits on a low headland at the quiet end of Mirissa, where the road ends
          and the coconut palms take over. It was our grandparents' home before it was a
          guesthouse — the same teak floors, the same cook, and a garden that has had
          sixty years to grow into itself.
        </p>
        <p class="lede mt-16">
          There is no lobby, no piped music and no set menu. Breakfast appears when you
          do; the tuk-tuk waits if you want it, and disappears if you don't.
        </p>

        <div class="intro-stats">
          <div class="stat">
            <div class="stat__num"><?= (int) $roomCount ?></div>
            <div class="stat__label">Rooms &amp; villas</div>
          </div>
          <div class="stat">
            <div class="stat__num">30<span style="font-size:.55em">m</span></div>
            <div class="stat__label">To the shoreline</div>
          </div>
          <div class="stat">
            <div class="stat__num"><?= e($avgRating) ?><span style="font-size:.5em">/5</span></div>
            <div class="stat__label">Guest rating</div>
          </div>
        </div>
      </div>

      <div class="intro-media reveal reveal-d1">
        <div class="intro-media__main">
          <img src="assets/img/beach.jpg" alt="Quiet crescent cove beach at dusk in southern Sri Lanka" loading="lazy">
        </div>
        <div class="intro-media__badge">
          <span class="pill">Since 2004</span>
          <p>Three generations, one garden — and the same breakfast cook.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =====================================================================
     MARQUEE
     ===================================================================== -->
<div class="marquee" aria-hidden="true">
  <div class="marquee__track">
    <?php for ($i = 0; $i < 2; $i++): ?>
      <span class="marquee__item">Whale watching in Mirissa</span>
      <span class="marquee__item">Open-air yoga at sunrise</span>
      <span class="marquee__item">Rice &amp; curry by the pool</span>
      <span class="marquee__item">Turtles at Weligama Bay</span>
      <span class="marquee__item">Galle Fort day trips</span>
      <span class="marquee__item">Coconut palm swings</span>
    <?php endfor; ?>
  </div>
</div>

<!-- =====================================================================
     FEATURED ROOMS
     ===================================================================== -->
<section class="section" id="rooms">
  <div class="shell">
    <div class="section-head">
      <div class="section-head__text reveal">
        <span class="eyebrow">Where you'll sleep</span>
        <h2 class="display-lg">Rooms that open to the sea, or to the garden.</h2>
        <p class="lede">Each room has its own view, its own small luxury and its own reason
          to stay in bed a little longer. Rates are per night, for two, breakfast included.</p>
      </div>
      <a href="rooms.php" class="link-arrow reveal reveal-d1">
        All rooms
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    </div>

    <div class="rooms-grid">
      <?php foreach ($featured as $i => $room): ?>
        <article class="room-card reveal" style="transition-delay:<?= $i * 0.09 ?>s">
          <a href="room-detail.php?id=<?= (int) $room['room_id'] ?>" class="room-card__media" aria-label="<?= e($room['room_name']) ?>">
            <img src="<?= e($room['image']) ?>" alt="<?= e($room['room_name']) ?>" loading="lazy">
            <span class="room-card__type"><?= e($room['room_type']) ?></span>
            <span class="room-card__price"><?= money((float) $room['price_per_night']) ?> <span>/ night</span></span>
          </a>
          <div class="room-card__body">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px">
              <h3 class="room-card__title"><a href="room-detail.php?id=<?= (int) $room['room_id'] ?>"><?= e($room['room_name']) ?></a></h3>
            </div>
            <div class="room-card__meta">
              <span>◗ Sleeps <?= (int) $room['max_guests'] ?></span>
              <?php if ($room['avg_rating']): ?>
                <span class="stars"><?= str_repeat('★', (int) round((float) $room['avg_rating'])) ?><?= str_repeat('☆', 5 - (int) round((float) $room['avg_rating'])) ?></span>
                <span><?= e($room['avg_rating']) ?> (<?= (int) $room['review_count'] ?>)</span>
              <?php else: ?>
                <span>Newly listed</span>
              <?php endif; ?>
            </div>
            <p class="room-card__desc"><?= e($room['description']) ?></p>
            <div class="room-card__tags">
              <?php foreach (array_slice(facilities_list($room['facilities']), 0, 3) as $f): ?>
                <span class="tag"><?= e($f) ?></span>
              <?php endforeach; ?>
            </div>
            <div class="room-card__foot">
              <a href="room-detail.php?id=<?= (int) $room['room_id'] ?>" class="link-arrow" style="border:0;padding:0;font-size:11.5px">Details</a>
              <a href="booking.php?room_id=<?= (int) $room['room_id'] ?>" class="btn btn--ghost btn--sm">Book</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =====================================================================
     EXPERIENCES
     ===================================================================== -->
<section class="section section--paper2">
  <div class="shell">
    <div class="section-head">
      <div class="section-head__text reveal">
        <span class="eyebrow">Days here</span>
        <h2 class="display-lg">Nothing is scheduled. Everything is available.</h2>
        <p class="lede">Our manager Sunil has a tuk-tuk, a cousin with a boat and thirty years of
          knowing exactly when the whales come past. Tell him what you feel like.</p>
      </div>
    </div>

    <div class="exp-grid">
      <article class="exp-card reveal">
        <img src="assets/img/pool-deck.jpg" alt="Palm-shaded swimming pool deck" loading="lazy">
        <div>
          <span class="exp-tag">All day</span>
          <h3>The long pool</h3>
          <p>Twenty metres of it, shaded by palms and facing west. Towels, coconuts and a book shelf at arm's reach.</p>
        </div>
      </article>
      <article class="exp-card reveal reveal-d1">
        <img src="assets/img/yoga.jpg" alt="Wooden yoga shala deck at sunrise" loading="lazy">
        <div>
          <span class="exp-tag">06:00 daily</span>
          <h3>Sunrise on the deck</h3>
          <p>Mats and a teacher on the wooden shala at the end of the garden. No booking, no charge, no judgement.</p>
        </div>
      </article>
      <article class="exp-card reveal reveal-d2">
        <img src="assets/img/dining.jpg" alt="Sri Lankan breakfast served outdoors" loading="lazy">
        <div>
          <span class="exp-tag">Kitchen</span>
          <h3>Rice &amp; curry at the long table</h3>
          <p>Nine curries on a Sunday, hoppers every morning, and the best fish you will eat three steps from the water.</p>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- =====================================================================
     REVIEWS
     ===================================================================== -->
<section class="section section--ink">
  <div class="shell">
    <div class="reviews-head reveal">
      <div>
        <span class="eyebrow eyebrow--light">In their words</span>
        <h2 class="display-lg mt-16" style="color:#FBF7F0">Guests who took<br>the slow road.</h2>
      </div>
      <div class="review-score">
        <span class="review-score__num"><?= e($avgRating) ?></span>
        <div>
          <div class="stars" style="font-size:14px">★★★★★</div>
          <div class="review-score__meta mt-8"><?= (int) $reviewTotal ?> verified reviews</div>
        </div>
      </div>
    </div>

    <div class="reviews-grid">
      <?php foreach ($reviews as $i => $r): ?>
        <article class="review-card reveal" style="transition-delay:<?= $i * 0.08 ?>s">
          <div class="stars"><?= str_repeat('★', (int) $r['rating']) ?><?= str_repeat('☆', 5 - (int) $r['rating']) ?></div>
          <h4>“<?= e($r['title']) ?>”</h4>
          <p><?= e($r['comment']) ?></p>
          <footer>
            <span class="avatar"><?= e(strtoupper(substr($r['name'], 0, 1))) ?></span>
            <div>
              <strong><?= e($r['name']) ?></strong>
              <small><?= e($r['room_name'] ?? 'Villa guest') ?> · <?= date('M Y', strtotime($r['created_at'])) ?></small>
            </div>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =====================================================================
     LOCATION
     ===================================================================== -->
<section class="section">
  <div class="shell">
    <div class="loc-grid">
      <div class="reveal">
        <span class="eyebrow">Finding us</span>
        <h2 class="display-lg mt-16">At the quiet end<br>of Mirissa.</h2>
        <p class="lede mt-24">Twenty minutes from Matara, ninety from the airport by private
          transfer, and three minutes' walk from the beach bars if you want one.</p>
        <ul class="loc-list">
          <li><span>Address</span><span><?= e($info['address'] ?? 'Nila Point, Mirissa') ?></span></li>
          <li><span>Airport transfer</span><span>2 hrs from CMB · <?= money(95) ?></span></li>
          <li><span>Check-in / out</span><span><?= e($info['check_in_time'] ?? '14:00') ?> / <?= e($info['check_out_time'] ?? '11:00') ?></span></li>
          <li><span>Nearest beach</span><span>30 m · direct garden access</span></li>
          <li><span>Whale watching</span><span>Season Nov–Apr, 20 min by boat</span></li>
        </ul>
      </div>
      <div class="reveal reveal-d1">
        <div class="map-frame">
          <img src="assets/img/map.svg" alt="Illustrated map of Sri Lanka's south coast: Villa Nila at Nila Point, Mirissa — 8 km east of Weligama, 20 km west of Matara">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =====================================================================
     CTA BAND
     ===================================================================== -->
<section class="cta-band">
  <img src="assets/img/room-family.jpg" alt="" aria-hidden="true" loading="lazy">
  <div class="shell">
    <div class="cta-band__inner reveal">
      <span class="eyebrow eyebrow--light">Your dates</span>
      <h2 class="display-lg mt-16">The sea isn't going<br>anywhere. You could.</h2>
      <p class="lede">Check live availability, choose your room and send us a request — we
        reply within a few hours, usually sooner.</p>
      <div class="hero__cta mt-32">
        <a href="availability.php" class="btn btn--light">Check availability</a>
        <a href="contact.php" class="btn btn--outline-light">Ask us anything</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
