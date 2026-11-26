<?php
/**
 * includes/header.php — shared site chrome
 * Expects (optional): $page, $pageTitle, $pageDesc, $heroMode (bool for transparent header over hero)
 */
require_once __DIR__ . '/../config.php';

$page      = $page      ?? 'home';
$pageTitle = $pageTitle ?? SITE_NAME;
$pageDesc  = $pageDesc  ?? 'Barefoot-luxury coastal villa and rooms in Mirissa, Sri Lanka. Check live availability and book directly with the owners.';
$info      = villa_info();
$user      = current_user();
$isHome    = !is_logged_in();

$nav = [
    'index.php'     => ['Home', '01'],
    'rooms.php'     => ['Rooms', '02'],
    'availability.php' => ['Availability', '03'],
    'gallery.php'   => ['Gallery', '04'],
    'about.php'     => ['The Villa', '05'],
];
if (is_logged_in() && !is_admin()) { $nav['my-bookings.php'] = ['My Bookings', '06']; }
if (is_admin()) { $nav['admin/index.php'] = ['Dashboard', '06']; }
$nav['contact.php'] = ['Contact', '07'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta name="theme-color" content="#14201C">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:type" content="website">
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preload" href="assets/fonts/fraunces-normal-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/manrope-normal-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/style.css?v=2">
</head>
<body class="page-<?= e($page) ?>">

<a href="#main" class="sr-only">Skip to content</a>

<header class="site-head<?= empty($heroMode) ? ' is-solid' : '' ?>" id="siteHead">
  <div class="shell site-head__inner">
    <a href="index.php" class="brand" aria-label="<?= e(SITE_NAME) ?> — home">
      <svg class="brand__mark" viewBox="0 0 40 40" fill="none" aria-hidden="true">
        <circle cx="20" cy="20" r="18.5" stroke="currentColor" stroke-opacity=".45"/>
        <path d="M20 8c-1 5.4-4.6 9-10 10 5.4 1 9 4.6 10 10 1-5.4 4.6-9 10-10-5.4-1-9-4.6-10-10Z" stroke="currentColor" stroke-width="1.1" stroke-linejoin="round"/>
        <circle cx="20" cy="20" r="2" fill="currentColor"/>
      </svg>
      <span class="brand__text">
        <span class="brand__name"><?= e($info['villa_name'] ?? SITE_NAME) ?></span>
        <span class="brand__sub">Mirissa · Sri Lanka</span>
      </span>
    </a>

    <nav class="nav" aria-label="Primary">
      <?php foreach ($nav as $href => $item): ?>
        <a href="<?= e($href) ?>" class="<?= $page === basename($href, '.php') ? 'is-active' : '' ?>"><?= e($item[0]) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="head-actions">
      <?php if (!$user): ?>
        <a href="login.php" class="btn btn--outline-light btn--sm">Sign in</a>
        <a href="rooms.php" class="btn btn--light btn--sm btn--book">Book now</a>
      <?php else: ?>
        <div class="head-user">
          <button class="head-user__toggle" type="button" aria-haspopup="true">
            <span class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
            <?= e(explode(' ', $user['name'])[0]) ?>
          </button>
          <div class="head-drop">
            <a href="<?= is_admin() ? 'admin/index.php' : 'my-bookings.php' ?>">
              <?= is_admin() ? 'Admin dashboard' : 'My bookings' ?>
            </a>
            <?php if (is_admin()): ?>
              <a href="admin/rooms.php">Manage rooms</a>
              <a href="admin/bookings.php">Manage bookings</a>
            <?php else: ?>
              <a href="rooms.php">Browse rooms</a>
            <?php endif; ?>
            <div class="head-drop__sep"></div>
            <a href="logout.php">Sign out</a>
          </div>
        </div>
      <?php endif; ?>
      <button class="burger" id="burger" type="button" aria-label="Menu" aria-expanded="false" aria-controls="drawer">
        <span></span><span></span>
      </button>
    </div>
  </div>
</header>

<div class="drawer" id="drawer">
  <?php foreach ($nav as $href => $item): ?>
    <a href="<?= e($href) ?>"><?= e($item[0]) ?><small><?= e($item[1]) ?></small></a>
  <?php endforeach; ?>
  <div class="drawer__foot">
    <?php if (!$user): ?>
      <a href="login.php" class="btn btn--outline-light">Sign in</a>
      <a href="register.php" class="btn btn--light">Create account</a>
    <?php else: ?>
      <a href="logout.php" class="btn btn--outline-light">Sign out</a>
      <a href="<?= is_admin() ? 'admin/index.php' : 'my-bookings.php' ?>" class="btn btn--light">My account</a>
    <?php endif; ?>
  </div>
</div>

<?php $flashes = get_flashes(); ?>
<?php if ($flashes): ?>
  <div class="shell" style="padding-top:<?= empty($heroMode) ? '96px' : '104px' ?>">
    <div class="stack-24" style="display:flex;flex-direction:column;gap:12px">
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert--<?= e($f['type']) ?>" role="status">
          <span class="alert__icon"><?= $f['type'] === 'success' ? '✓' : ($f['type'] === 'error' ? '!' : 'i') ?></span>
          <div><?= $f['message'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<main id="main">
