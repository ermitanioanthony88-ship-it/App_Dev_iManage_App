<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reset password · <?= e(\App\Core\Env::get('APP_NAME','iManage')) ?></title><link rel="stylesheet" href="<?= url('assets/app.css?v=20261215-5') ?>"></head>
<body class="auth-body auth-page">
  <a class="skip-link" href="#mainContent">Skip to password recovery</a>
  <main class="auth-layout auth-layout-recovery" id="mainContent" tabindex="-1">
    <aside class="auth-story" aria-label="About iManage">
      <a class="auth-brand" href="<?= url('/') ?>" aria-label="iManage home"><img class="auth-logo" src="<?= url('assets/images/logo/iManage_logo.jpg') ?>" alt=""><span><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?><small>PROPERTY MANAGER</small></span></a>
      <div class="auth-story-copy"><span class="eyebrow">ACCOUNT SECURITY</span><h2>A secure way back into your workspace.</h2><p>We’ll help you verify your email and choose a new password.</p></div>
      <div class="auth-story-footer">Verification codes expire after 10 minutes.</div>
    </aside>
    <section class="auth-content" aria-labelledby="recoveryTitle">
      <div class="auth-card recovery-card">
        <div class="auth-mobile-brand"><a class="auth-brand" href="<?= url('/') ?>" aria-label="iManage home"><img class="auth-logo" src="<?= url('assets/images/logo/iManage_logo.jpg') ?>" alt=""><span><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?><small>PROPERTY MANAGER</small></span></a></div>
        <?php if($step==='verify'): ?>
          <span class="recovery-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path></svg></span>
          <span class="eyebrow">EMAIL VERIFICATION</span>
          <h1 id="recoveryTitle">Check your inbox</h1>
          <p class="muted">If an active account uses <strong><?= e($email) ?></strong>, a six-digit code has been sent. Enter the code to verify your email.</p>
        <?php elseif($step==='reset'): ?>
          <span class="recovery-icon recovery-verified-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"></path></svg></span>
          <span class="eyebrow">EMAIL VERIFIED</span>
          <h1 id="recoveryTitle">Choose a new password</h1>
          <p class="muted">Your email is verified. Set a new password for <strong><?= e($email) ?></strong>.</p>
        <?php else: ?>
          <span class="recovery-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"></path></svg></span>
          <span class="eyebrow">PASSWORD RECOVERY</span>
          <h1 id="recoveryTitle">Forgot your password?</h1>
          <p class="muted">Enter the email address on your account. We’ll send a verification code if it matches an active account.</p>
        <?php endif; ?>
        <?php if($msg=flash('error')): ?><div class="alert error" role="alert"><?= e($msg) ?></div><?php endif; ?>
        <?php if($msg=flash('success')): ?><div class="alert success" role="status"><?= e($msg) ?></div><?php endif; ?>
        <?php if($step==='verify'): ?>
          <form method="post" action="<?= url('/forgot-password/verify') ?>" class="auth-form">
            <?= csrf_field() ?>
            <label>Six-digit verification code
              <input name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="••••••" class="otp-input" aria-describedby="otpHelp">
              <?= field_error('code', $fieldErrors) ?>
            </label>
            <p class="settings-hint otp-hint" id="otpHelp">Enter the 6-digit code from your email. The code expires in 10 minutes.</p>
            <button class="btn primary full auth-submit" type="submit">Verify email</button>
          </form>
          <div class="recovery-secondary-actions">
            <form method="post" action="<?= url('/forgot-password/resend') ?>" data-resend-form data-resend-after="<?= max(0,$resendAfter-time()) ?>">
              <?= csrf_field() ?>
              <button class="text-button" type="submit" data-resend-button>Resend code</button>
              <span class="resend-countdown" data-resend-countdown aria-live="polite"></span>
            </form>
            <form method="post" action="<?= url('/forgot-password/change-email') ?>"><?= csrf_field() ?><button class="text-button" type="submit">Use a different email</button></form>
          </div>
        <?php elseif($step==='reset'): ?>
          <form method="post" action="<?= url('/forgot-password/reset') ?>" class="auth-form">
            <?= csrf_field() ?>
            <label>New password
              <span class="password-field"><input type="password" name="password" required minlength="10" maxlength="255" autocomplete="new-password" data-password-input><button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle><path class="eye-slash" d="m4 4 16 16"></path></svg></button></span>
              <small class="settings-hint">Use at least 10 characters.</small>
              <?= field_error('password', $fieldErrors) ?>
            </label>
            <label>Confirm new password
              <span class="password-field"><input type="password" name="password_confirmation" required minlength="10" maxlength="255" autocomplete="new-password" data-password-confirmation><button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle><path class="eye-slash" d="m4 4 16 16"></path></svg></button></span>
              <?= field_error('password_confirmation', $fieldErrors) ?>
            </label>
            <button class="btn primary full auth-submit" type="submit">Save new password</button>
          </form>
        <?php else: ?>
          <form method="post" action="<?= url('/forgot-password') ?>" class="auth-form">
            <?= csrf_field() ?>
            <label>Email address
              <input type="email" name="email" required maxlength="150" autocomplete="email" autofocus placeholder="you@example.com" value="<?= old('email', $email ?? '') ?>">
              <?= field_error('email', $fieldErrors) ?>
            </label>
            <button class="btn primary full auth-submit" type="submit">Send verification code</button>
          </form>
        <?php endif; ?>
        <div class="auth-bottom"><a href="<?= url('/login') ?>">Back to sign in</a></div>
      </div>
      <p class="auth-foot">For your security, codes expire and can only be used once.</p>
    </section>
  </main>
  <?php clear_old(); ?>
  <script src="<?= url('assets/app.js?v=20261215-4') ?>"></script>
</body>
</html>
