<?php
require_once __DIR__ . '/config.php';
$page = 'about';
$pageTitle = 'The villa — ' . SITE_NAME;
$pageDesc  = 'Three generations, one garden: the story of Villa Nila on the south coast of Sri Lanka.';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head" style="padding-bottom:48px">
  <img src="assets/img/hero.jpg" alt="">
  <div class="shell page-head__inner">
    <nav class="crumbs"><a href="index.php">Home</a><span>/</span><span>The villa</span></nav>
    <h1 class="display-lg">A family house that<br>happened to have a view.</h1>
    <p>Villa Nila began as a home in 1961 and stubbornly refuses to stop being one.</p>
  </div>
</section>

<section class="section">
  <div class="shell">
    <div class="intro-grid">
      <div class="intro-copy reveal">
        <span class="eyebrow">Our story</span>
        <h2 class="display-md mt-16">Sixty years of salt air and the same front gate.</h2>
        <p class="lede mt-24">
          Our grandfather built Nila as a retirement house in 1961, back when the Matara road
          was still gravel and the only visitors were the occasional film crew. He planted
          the coconut grove by hand and kept a notebook of every bird he saw in the garden.
          We still have the notebook.
        </p>
        <p class="lede mt-16">
          In 2004 our parents turned the three spare bedrooms into guest rooms, mostly to have
          company at dinner. Twenty years later there are eight rooms, a long pool and a kitchen
          that has fed a great many strangers who became friends. What has not changed is that
          someone from the family is always here, and dinner is still at one long table.
        </p>
        <p class="lede mt-16">
          We are not a hotel. There is no reception desk, no room service menu and no
          piped music. There is a bell by the kitchen door, and it works.
        </p>

        <div class="intro-stats">
          <div class="stat"><div class="stat__num">1961</div><div class="stat__label">Built as a home</div></div>
          <div class="stat"><div class="stat__num">2004</div><div class="stat__label">First three guests</div></div>
          <div class="stat"><div class="stat__num">4</div><div class="stat__label">Generations on site</div></div>
        </div>
      </div>
      <div class="intro-media reveal reveal-d1">
        <div class="intro-media__main">
          <img src="assets/img/dining.jpg" alt="Breakfast at the long table">
        </div>
        <div class="intro-media__badge">
          <span class="pill">Same cook</span>
          <p>Chandra has been making our hoppers since 1998.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- VALUES -->
<section class="section section--paper2">
  <div class="shell">
    <div class="section-head">
      <div class="section-head__text reveal">
        <span class="eyebrow">How we do things</span>
        <h2 class="display-lg">Small, slow and local — by design.</h2>
      </div>
    </div>
    <div class="exp-grid">
      <?php
      $vals = [
        ['assets/img/pool-deck.jpg', '01 · Low impact', 'We keep the light low', 'No floodlights, no amplified music after ten, and rainwater for the entire garden. The turtles nest here — they need the dark.'],
        ['assets/img/dining.jpg', '02 · The kitchen', 'Almost nothing travels far', 'Fish from the boats at Weligama, vegetables from the Thursday market in Matara, and curries from recipes older than the house.'],
        ['assets/img/yoga.jpg', '03 · The people', 'Twelve of us, mostly neighbours', 'Our team lives within walking distance. Sunil, who runs the place, grew up in the village and knows every boatman on the coast.'],
      ];
      foreach ($vals as $i => [$img, $tag, $title, $body]): ?>
        <article class="exp-card reveal" style="transition-delay:<?= $i * 0.09 ?>s">
          <img src="<?= $img ?>" alt="" loading="lazy">
          <div>
            <span class="exp-tag"><?= $tag ?></span>
            <h3><?= $title ?></h3>
            <p><?= $body ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- OWNERS -->
<section class="section">
  <div class="shell">
    <div class="section-head">
      <div class="section-head__text reveal">
        <span class="eyebrow">Who you'll meet</span>
        <h2 class="display-lg">The people at the gate.</h2>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:24px">
      <?php
      $people = [
          ['Sunil', 'Manager · since 2011', 'Knows which boat to take, which Sunday to avoid the market, and how you like your tea by day two.'],
          ['Chandra', 'Head cook · since 1998', 'Hoppers at seven, nine curries at one. Will not let you leave hungry, and will not take no for an answer.'],
          ['The family', 'Owners · four generations', 'Grandfather\'s bird notebook is in the sitting room. Ask to see it — it is the best thing in the house.'],
      ];
      foreach ($people as $i => [$name, $role, $bio]): ?>
        <div class="card reveal" style="padding:28px;transition-delay:<?= $i * 0.08 ?>s">
          <span class="avatar" style="width:44px;height:44px;font-size:16px;background:var(--sage)"><?= e(substr($name, 0, 1)) ?></span>
          <h3 style="font-size:22px;margin-top:18px"><?= e($name) ?></h3>
          <div style="font-size:10.5px;letter-spacing:.17em;text-transform:uppercase;color:var(--terra);font-weight:700;margin-top:7px"><?= e($role) ?></div>
          <p style="font-size:13.5px;color:var(--ink-soft);line-height:1.7;margin-top:14px"><?= e($bio) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="cta-band">
  <img src="assets/img/beach.jpg" alt="">
  <div class="shell">
    <div class="cta-band__inner">
      <span class="eyebrow eyebrow--light">Come and see</span>
      <h2 class="display-lg mt-16">We'd love to have<br>you at the table.</h2>
      <div class="hero__cta mt-32">
        <a href="availability.php" class="btn btn--light">Check availability</a>
        <a href="contact.php" class="btn btn--outline-light">Write to us</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
