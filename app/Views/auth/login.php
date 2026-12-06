<?php use App\Core\Security; use App\Core\Env; $base = rtrim(Env::get('APP_URL',''), '/'); ?>
<section class="auth-card">
  <div class="brand large">Stay<span>Manager</span></div>
  <p class="muted">Accommodation management, made simpler.</p>
  <h1>Welcome back</h1>
  <p class="muted">Sign in to manage your property.</p>
  <form method="post" action="<?= Security::e($base) ?>/login" class="stack">
    <input type="hidden" name="_csrf" value="<?= Security::csrfToken() ?>">
    <label>Username or email<input name="identity" required autocomplete="username" autofocus></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn primary full" type="submit">Sign in</button>
  </form>
  <p class="muted center">First time setting up? <a href="<?= Security::e($base) ?>/register">Register your property</a></p>
</section>
