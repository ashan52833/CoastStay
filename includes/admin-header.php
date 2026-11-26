<?php
/**
 * includes/admin-header.php — admin shell (separate from the public chrome)
 * Expects: $pageTitle, $adminPage
 */
require_once __DIR__ . '/../config.php';
require_admin();

$adminPage = $adminPage ?? '';
$user = current_user();
$pageTitle = $pageTitle ?? 'Admin — ' . SITE_NAME;

$adminNav = [
    'index.php'    => 'Dashboard',
    'rooms.php'    => 'Rooms',
    'bookings.php' => 'Bookings',
    'guests.php'   => 'Guests',
    'reviews.php'  => 'Reviews',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
<link rel="preload" href="../assets/fonts/fraunces-normal-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="../assets/fonts/manrope-normal-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin">

<aside class="admin-rail">
  <a href="../index.php" class="admin-brand">
    <svg width="30" height="30" viewBox="0 0 40 40" fill="none" aria-hidden="true">
      <circle cx="20" cy="20" r="18.5" stroke="currentColor" stroke-opacity=".4"/>
      <path d="M20 8c-1 5.4-4.6 9-10 10 5.4 1 9 4.6 10 10 1-5.4 4.6-9 10-10-5.4-1-9-4.6-10-10Z" stroke="currentColor" stroke-width="1.1" stroke-linejoin="round"/>
      <circle cx="20" cy="20" r="2" fill="currentColor"/>
    </svg>
    <div>
      <strong><?= e(villa_info()['villa_name'] ?? SITE_NAME) ?></strong>
      <small>Admin console</small>
    </div>
  </a>

  <nav class="admin-nav">
    <?php foreach ($adminNav as $href => $label): ?>
      <a href="<?= $href ?>" class="<?= $adminPage === basename($href, '.php') ? 'is-active' : '' ?>">
        <?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="admin-rail__foot">
    <a href="../index.php" class="admin-rail__link">↗ View public site</a>
    <div class="admin-user">
      <span class="avatar" style="background:var(--terra)"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
      <div>
        <strong><?= e($user['name']) ?></strong>
        <small>Administrator</small>
      </div>
    </div>
    <a href="../logout.php" class="admin-rail__link">Sign out</a>
  </div>
</aside>

<main class="admin-main">
  <header class="admin-top">
    <div class="admin-top__head">
      <h1><?= e($pageTitle) ?></h1>
      <p><?= e($adminSub ?? '') ?></p>
    </div>
    <div class="admin-top__actions">
      <a href="../availability.php" class="mini-btn">Check availability</a>
      <a href="../rooms.php" class="mini-btn mini-btn--ok">View site ↗</a>
    </div>
  </header>

  <?php $flashes = get_flashes(); ?>
  <?php if ($flashes): ?>
    <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:22px">
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert--<?= e($f['type']) ?>">
          <span class="alert__icon"><?= $f['type'] === 'success' ? '✓' : ($f['type'] === 'error' ? '!' : 'i') ?></span>
          <div><?= $f['message'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
