<?php
require_once __DIR__ . '/config.php';

$shots = [
    ['assets/img/hero.jpg', 'The pool at golden hour', 'g-big', 'West-facing infinity pool and the headland beyond'],
    ['assets/img/room-ocean.jpg', 'Ocean Horizon Suite', '', 'Linen, louvres and a balcony over the water'],
    ['assets/img/room-garden.jpg', 'Garden Courtyard Room', '', 'Frangipani, cement floors, open doors'],
    ['assets/img/pool-deck.jpg', 'The long pool', 'g-wide', 'Twenty metres of palm-shaded water'],
    ['assets/img/dining.jpg', 'Breakfast, always', '', 'Hoppers, fruit and king coconut'],
    ['assets/img/room-family.jpg', 'Beachfront Family Villa', 'g-tall', 'Vaulted thatch, two king beds, sand at the door'],
    ['assets/img/yoga.jpg', 'Sunrise shala', '', 'Where the day starts, quietly'],
    ['assets/img/beach.jpg', 'Nila Point at dusk', 'g-wide', 'The cove, five minutes before dark'],
    ['assets/img/room-loft.jpg', 'Sunrise Loft', '', 'First light, every morning'],
];

$page = 'gallery';
$pageTitle = 'Gallery — ' . SITE_NAME;
$pageDesc  = 'Photographs of Villa Nila, its rooms, gardens and the coast at Mirissa, Sri Lanka.';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head" style="padding-bottom:48px">
  <img src="assets/img/beach.jpg" alt="">
  <div class="shell page-head__inner">
    <nav class="crumbs"><a href="index.php">Home</a><span>/</span><span>Gallery</span></nav>
    <h1 class="display-lg">The house, unhurried.</h1>
    <p>Photographed over one ordinary week in February — no styling, no hired models,
       just the place as it is.</p>
  </div>
</section>

<section class="section section--tight">
  <div class="shell shell--wide">
    <div class="gallery" id="galleryGrid">
      <?php foreach ($shots as $i => [$src, $title, $cls, $sub]): ?>
        <figure class="<?= $cls ?> reveal" style="transition-delay:<?= min($i * 0.05, 0.35) ?>s" data-src="<?= $src ?>">
          <img src="<?= $src ?>" alt="<?= e($sub) ?>" loading="lazy">
          <figcaption><?= e($title) ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--paper2 section--tight">
  <div class="shell" style="text-align:center;max-width:720px">
    <span class="eyebrow eyebrow--plain">See it in person</span>
    <h2 class="display-md mt-16">The photographs are honest.<br>The light is better.</h2>
    <p class="lede mt-24" style="margin-inline:auto">Dates open for most of the coming season.
      We hold rooms for a few days after a request, so there is no rush to decide.</p>
    <div class="hero__cta mt-32" style="justify-content:center">
      <a href="availability.php" class="btn btn--terra">Check availability</a>
      <a href="rooms.php" class="btn btn--ghost">See the rooms</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
