<?php
$user = $_SESSION['user'] ?? [];
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = rtrim((string)(parse_url(\App\Core\Env::get('APP_URL', ''), PHP_URL_PATH) ?: ''), '/');
if ($basePath !== '' && strpos($requestPath, $basePath) === 0) {
    $requestPath = substr($requestPath, strlen($basePath));
}
$currentPath = '/' . trim($requestPath, '/');
$currentPath = $currentPath === '/' ? '/' : rtrim($currentPath, '/');
$navigationGroups = [
    [
        'caption' => '',
        'items' => [
            ['label' => 'Dashboard', 'path' => '/', 'icon' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="5" rx="1"></rect><rect x="13" y="10" width="8" height="11" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect></svg>'],
        ],
    ],
    [
        'caption' => 'PROPERTY',
        'items' => [
            ['label' => 'Rooms', 'path' => '/rooms', 'icon' => '<svg viewBox="0 0 24 24"><path d="M3 19V6m0 9h18v4M3 15V9h6a4 4 0 0 1 4 4v2m0-4h4a4 4 0 0 1 4 4v0"></path></svg>'],
            ['label' => 'Room types', 'path' => '/room-types', 'icon' => '<svg viewBox="0 0 24 24"><path d="M20 13 11 22l-9-9V2h11l7 7z"></path><circle cx="7.5" cy="7.5" r="1"></circle></svg>'],
            ['label' => 'Beds / units', 'path' => '/units', 'icon' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="8" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect><rect x="13" y="13" width="8" height="8" rx="1"></rect></svg>'],
            ['label' => 'Buildings & floors', 'path' => '/locations', 'icon' => '<svg viewBox="0 0 24 24"><path d="M4 21V4l8-2v19m0-13h8v13M2 21h20"></path><path d="M7 7h2m-2 4h2m-2 4h2m8 0h2"></path></svg>'],
            ['label' => 'Guests / tenants', 'path' => '/guests', 'icon' => '<svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"></circle><path d="M2 21v-2a7 7 0 0 1 14 0v2m2-13a4 4 0 0 1 0 8m2 3a6 6 0 0 1 2 4"></path></svg>'],
            ['label' => 'Reservations', 'path' => '/reservations', 'icon' => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18m-13 4h3m-3 3h7"></path></svg>'],
        ],
    ],
    [
        'caption' => 'OPERATIONS',
        'items' => [
            ['label' => 'Housekeeping', 'path' => '/housekeeping', 'icon' => '<svg viewBox="0 0 24 24"><path d="m3 21 9-9m-3-3 3 3m-1-8 1-2 1 2 2 1-2 1-1 2-1-2-2-1zm8 7 1-2 1 2 2 1-2 1-1 2-1-2-2-1zM4 21h8"></path></svg>'],
            ['label' => 'Maintenance', 'path' => '/maintenance', 'icon' => '<svg viewBox="0 0 24 24"><path d="M14 7a5 5 0 0 0-6 6L3 18a2 2 0 0 0 3 3l5-5a5 5 0 0 0 6-6l-3 3-3-3z"></path><path d="m14 4 3-3 6 6-3 3"></path></svg>'],
        ],
    ],
    [
        'caption' => 'SYSTEM',
        'items' => [
            ['label' => 'Property settings', 'path' => '/settings', 'icon' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.6.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.6-.9l-1.7.7-1.4-2.4 1.4-1.1a8 8 0 0 1 0-1.9l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.6-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.6.9l1.7-.7 1.4 2.4-1.4 1.1a8 8 0 0 1-.1 1.8z"></path></svg>'],
        ],
    ],
];
$userName = (string)($user['name'] ?? 'User');
$currentRole = strtoupper((string)($user['role'] ?? ''));
if ($currentRole !== 'ADMIN') {
    $maintenanceLabels = [
        '/rooms' => 'Room details',
        '/housekeeping' => 'Assigned housekeeping',
        '/maintenance' => 'Assigned maintenance',
    ];
    $maintenanceItems = [];
    if ($currentRole === 'MAINTENANCE') {
        foreach ($navigationGroups as $group) {
            foreach ($group['items'] as $item) {
                if (!isset($maintenanceLabels[$item['path']])) {
                    continue;
                }
                $item['label'] = $maintenanceLabels[$item['path']];
                $maintenanceItems[] = $item;
            }
        }
    }
    $navigationGroups = [['caption' => 'MY WORK', 'items' => $maintenanceItems]];
}
?>
<!doctype html>
<html lang="en" data-user-id="<?= e($user['user_id'] ?? 'guest') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(\App\Core\Env::get('APP_NAME', 'iManage')) ?></title>
  <link rel="stylesheet" href="<?= url('assets/app.css?v=20261215-5') ?>">
</head>
<body>
<a class="skip-link" href="#mainContent">Skip to main content</a>
<div class="shell">
  <aside class="sidebar" data-sidebar>
    <div class="sidebar-head">
    <a class="brand" href="<?= url('/') ?>" aria-label="<?= e(\App\Core\Env::get('APP_NAME', 'iManage')) ?> dashboard">
      <img class="brand-logo" src="<?= url('assets/images/logo/iManage_logo.jpg') ?>" alt="">
      <span><?= e(\App\Core\Env::get('APP_NAME', 'iManage')) ?><small>PROPERTY MANAGER</small></span>
    </a>
    <button class="mobile-nav-toggle" type="button" data-sidebar-toggle aria-expanded="false" aria-controls="mainNavigation" aria-label="Open navigation">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
    </button>
    </div>
    <div class="property-label"><?= e($user['property_name'] ?? 'Your property') ?></div>
    <nav id="mainNavigation" aria-label="Main navigation">
      <?php foreach ($navigationGroups as $group): ?>
        <?php if ($group['caption'] !== ''): ?><div class="nav-caption"><?= e($group['caption']) ?></div><?php endif; ?>
        <?php foreach ($group['items'] as $item): ?>
          <?php
            $active = $item['path'] === '/'
                ? in_array($currentPath, ['/', '/dashboard'], true)
                : ($currentPath === $item['path'] || strpos($currentPath, $item['path'] . '/') === 0);
          ?>
          <a href="<?= url($item['path']) ?>" class="<?= $active ? 'is-active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
            <?= $item['icon'] ?><span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <form class="logout" method="post" action="<?= url('/logout') ?>">
        <?= csrf_field() ?>
        <button type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"></path></svg><span>Sign out</span></button>
      </form>
    </nav>
  </aside>
  <main class="main" id="mainContent" tabindex="-1">
    <header class="topbar">
      <div><span class="eyebrow">MANAGEMENT WORKSPACE</span><strong><?= e($user['property_name'] ?? '') ?></strong></div>
      <?php if ($currentRole === 'ADMIN'): ?>
      <a class="user-chip profile-trigger" href="<?= url('/settings#profile') ?>" aria-label="Open profile settings">
      <?php else: ?>
      <div class="user-chip">
      <?php endif; ?>
        <?php if (!empty($user['profile_photo'])): ?>
          <img class="avatar" src="<?= url($user['profile_photo']) ?>" alt="">
        <?php else: ?>
          <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($userName, 0, 1))) ?></span>
        <?php endif; ?>
        <span><?= e($userName) ?><small><?= e($user['role'] ?? '') ?></small></span>
      <?php if ($currentRole === 'ADMIN'): ?>
      </a>
      <?php else: ?>
      </div>
      <?php endif; ?>
    </header>
    <section class="content">
      <?php if ($msg = flash('success')): ?><div class="alert success" role="status"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($msg = flash('error')): ?><div class="alert error" role="alert"><?= e($msg) ?></div><?php endif; ?>
      <?php require $viewFile; ?>
    </section>
    <footer><?= e(\App\Core\Env::get('APP_NAME', 'iManage')) ?> · Accommodation management workspace</footer>
  </main>
</div>
<script src="<?= url('assets/app.js?v=20261215-3') ?>"></script>
</body>
</html>
