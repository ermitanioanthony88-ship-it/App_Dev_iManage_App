<?php
use App\Core\Security;
use App\Core\Env;
$flash = $_SESSION['_flash'] ?? null;
unset($_SESSION['_flash']);
$base = rtrim(Env::get('APP_URL', ''), '/');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Security::e($title ?? Env::get('APP_NAME', 'Hotel Room Manager')) ?></title>
<link rel="stylesheet" href="<?= Security::e($base) ?>/assets/css/app.css">
</head>
<body>
<?php if (!empty($_SESSION['user_id'])): ?>
<header class="topbar">
  <a class="brand" href="<?= Security::e($base) ?>/dashboard">Stay<span>Manager</span></a>
  <nav>
    <a href="<?= Security::e($base) ?>/dashboard">Dashboard</a>
    <a href="<?= Security::e($base) ?>/categories">Categories</a>
    <a href="<?= Security::e($base) ?>/expenses">Expenses</a>
  </nav>
  <div class="user-menu">
    <span><?= Security::e($_SESSION['user_name'] ?? 'User') ?></span>
    <form method="post" action="<?= Security::e($base) ?>/logout">
      <input type="hidden" name="_csrf" value="<?= Security::csrfToken() ?>">
      <button class="link-button" type="submit">Log out</button>
    </form>
  </div>
</header>
<?php endif; ?>
<main class="<?= empty($_SESSION['user_id']) ? 'auth-shell' : 'container' ?>">
<?php if ($flash): ?>
<div class="alert <?= Security::e($flash['type']) ?>"><?= Security::e($flash['message']) ?></div>
<?php endif; ?>
