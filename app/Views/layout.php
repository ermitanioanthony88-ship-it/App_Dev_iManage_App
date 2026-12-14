<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?></title>
<link rel="stylesheet" href="<?= url('assets/app.css') ?>">
</head>
<body>
<div class="shell">
<aside class="sidebar">
  <a class="brand" href="<?= url('/') ?>"><span class="brand-mark">i</span><span><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?><small>PROPERTY MANAGER</small></span></a>
  <div class="property-label"><?= e($_SESSION['user']['property_name'] ?? 'Your property') ?></div>
  <nav>
    <?php $currentRole = strtoupper((string)($_SESSION['user']['role'] ?? '')); ?>
    <?php if ($currentRole === 'ADMIN'): ?>
      <a href="<?= url('/') ?>">▦ <span>Dashboard</span></a>
      <div class="nav-caption">PROPERTY</div>
      <a href="<?= url('/rooms') ?>">▤ <span>Rooms</span></a>
      <a href="<?= url('/room-types') ?>">◇ <span>Room types</span></a>
      <a href="<?= url('/units') ?>">▦ <span>Beds / units</span></a>
      <a href="<?= url('/locations') ?>">⌂ <span>Buildings & floors</span></a>
      <a href="<?= url('/guests') ?>">♙ <span>Guests / tenants</span></a>
      <a href="<?= url('/reservations') ?>">▣ <span>Reservations</span></a>
      <div class="nav-caption">OPERATIONS</div>
      <a href="<?= url('/housekeeping') ?>">✧ <span>Housekeeping</span></a>
      <a href="<?= url('/maintenance') ?>">⚒ <span>Maintenance</span></a>
      <div class="nav-caption">SYSTEM</div>
      <a href="<?= url('/settings') ?>">⚙ <span>Property settings</span></a>
    <?php else: ?>
      <div class="nav-caption">MY WORK</div>
      <a href="<?= url('/rooms') ?>">▤ <span>Room details</span></a>
      <a href="<?= url('/housekeeping') ?>">✧ <span>Assigned housekeeping</span></a>
      <a href="<?= url('/maintenance') ?>">⚒ <span>Assigned maintenance</span></a>
    <?php endif; ?>
  </nav>
  <form class="logout" method="post" action="<?= url('/logout') ?>"><?= csrf_field() ?><button>↪ Sign out</button></form>
</aside>
<main class="main">
<header class="topbar"><div><span class="eyebrow">MANAGEMENT WORKSPACE</span><strong><?= e($_SESSION['user']['property_name'] ?? '') ?></strong></div><div class="user-chip"><span class="avatar"><?= e(strtoupper(substr($_SESSION['user']['name'] ?? 'U',0,1))) ?></span><span><?= e($_SESSION['user']['name'] ?? '') ?><small><?= e($_SESSION['user']['role'] ?? '') ?></small></span></div></header>
<section class="content">
<?php if($msg=flash('success')): ?><div class="alert success"><?= e($msg) ?></div><?php endif; ?>
<?php if($msg=flash('error')): ?><div class="alert error"><?= e($msg) ?></div><?php endif; ?>
<?php require $viewFile; ?>
</section>
<footer><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?> · Accommodation management workspace</footer>
</main>
</div>
<script src="<?= url('assets/app.js') ?>"></script>
</body></html>
