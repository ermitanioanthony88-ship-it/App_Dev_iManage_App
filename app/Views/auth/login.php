<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in · <?= e(\App\Core\Env::get('APP_NAME','iManage')) ?></title><link rel="stylesheet" href="<?= url('assets/app.css?v=20261215-5') ?>"></head>
<body class="auth-body auth-page">
  <a class="skip-link" href="#mainContent">Skip to sign in</a>
  <main class="auth-layout" id="mainContent" tabindex="-1">
    <aside class="auth-story" aria-label="About iManage">
      <a class="auth-brand" href="<?= url('/') ?>" aria-label="iManage home"><img class="auth-logo" src="<?= url('assets/images/logo/iManage_logo.jpg') ?>" alt=""><span><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?><small>PROPERTY MANAGER</small></span></a>
      <div class="auth-story-copy"><span class="eyebrow">HOSPITALITY, MADE SIMPLER</span><h2>Make every stay feel well managed.</h2><p>Keep rooms, guests, and daily operations organized in one calm workspace.</p></div>
      <ul class="auth-story-highlights" aria-label="What you can manage">
        <li><span aria-hidden="true">01</span><div><strong>Rooms &amp; availability</strong><small>Know what is ready for a stay</small></div></li>
        <li><span aria-hidden="true">02</span><div><strong>Guests &amp; reservations</strong><small>Keep each booking organized</small></div></li>
        <li><span aria-hidden="true">03</span><div><strong>Daily operations</strong><small>Coordinate the work that matters</small></div></li>
      </ul>
      <div class="auth-story-footer">Built for hotels, inns, boarding houses, and every kind of stay.</div>
    </aside>
    <section class="auth-content" aria-labelledby="loginTitle">
      <div class="auth-card">
        <div class="auth-mobile-brand"><a class="auth-brand" href="<?= url('/') ?>" aria-label="iManage home"><img class="auth-logo" src="<?= url('assets/images/logo/iManage_logo.jpg') ?>" alt=""><span><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?><small>PROPERTY MANAGER</small></span></a></div>
        <span class="eyebrow">WELCOME BACK</span>
        <h1 id="loginTitle">Sign in to your workspace</h1>
        <p class="muted">Use your administrator or staff account to continue.</p>
        <?php if($msg=flash('error')): ?><div class="alert error" role="alert"><?= e($msg) ?></div><?php endif; ?>
        <?php if($msg=flash('success')): ?><div class="alert success" role="status"><?= e($msg) ?></div><?php endif; ?>
        <form method="post" action="<?= url('/login') ?>" class="auth-form">
          <?= csrf_field() ?>
          <label>Username or email
            <input name="login" required autocomplete="username" autofocus value="<?= old('login') ?>">
            <?= field_error('login', $fieldErrors) ?>
          </label>
          <label>Password
            <span class="password-field"><input type="password" name="password" required autocomplete="current-password" data-password-input><button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle><path class="eye-slash" d="m4 4 16 16"></path></svg></button></span>
            <?= field_error('password', $fieldErrors) ?>
          </label>
          <div class="auth-form-meta"><a href="<?= url('/forgot-password') ?>">Forgot password?</a></div>
          <button class="btn primary full auth-submit" type="submit">Sign in</button>
        </form>
        <div class="auth-bottom">New to iManage? <a href="<?= url('/register') ?>">Create your property account</a></div>
      </div>
      <p class="auth-foot">A calmer way to manage every stay.</p>
    </section>
  </main>
  <?php clear_old(); ?>
  <script src="<?= url('assets/app.js?v=20261215-4') ?>"></script>
</body>
</html>
