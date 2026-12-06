<?php use App\Core\Security; use App\Core\Env; $base = rtrim(Env::get('APP_URL',''), '/'); $old = $old ?? []; ?>
<section class="auth-card wide">
  <div class="brand large">Stay<span>Manager</span></div>
  <h1>Set up your property</h1>
  <p class="muted">Create your property and its first administrator account.</p>
  <?php foreach (($errors ?? []) as $error): ?><div class="alert error"><?= Security::e($error) ?></div><?php endforeach; ?>
  <form method="post" action="<?= Security::e($base) ?>/register" class="stack">
    <input type="hidden" name="_csrf" value="<?= Security::csrfToken() ?>">
    <h3>Property details</h3>
    <label>Property name *<input name="property_name" required value="<?= Security::e($old['property_name'] ?? '') ?>"></label>
    <label>Property type *
      <select name="property_type" required>
        <?php foreach (['HOTEL'=>'Hotel','DORMITORY'=>'Dormitory','PENSION_HOUSE'=>'Pension house','BOARDING_HOUSE'=>'Boarding house','RENTAL_SPACE'=>'Rental space','OTHER'=>'Other'] as $key=>$label): ?>
          <option value="<?= $key ?>" <?= (($old['property_type'] ?? 'HOTEL') === $key) ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="form-grid">
      <label>Property email<input type="email" name="property_email" value="<?= Security::e($old['property_email'] ?? '') ?>"></label>
      <label>Property phone<input name="property_phone" value="<?= Security::e($old['property_phone'] ?? '') ?>"></label>
      <label>City<input name="city" value="<?= Security::e($old['city'] ?? '') ?>"></label>
      <label>Province<input name="province" value="<?= Security::e($old['province'] ?? '') ?>"></label>
    </div>
    <label>Street address<textarea name="address" rows="2"><?= Security::e($old['address'] ?? '') ?></textarea></label>
    <label>Country<input name="country" value="<?= Security::e($old['country'] ?? 'Philippines') ?>"></label>
    <hr>
    <h3>Administrator account</h3>
    <div class="form-grid">
      <label>First name *<input name="first_name" required value="<?= Security::e($old['first_name'] ?? '') ?>"></label>
      <label>Last name *<input name="last_name" required value="<?= Security::e($old['last_name'] ?? '') ?>"></label>
      <label>Username *<input name="username" required minlength="4" autocomplete="username" value="<?= Security::e($old['username'] ?? '') ?>"></label>
      <label>Email<input type="email" name="email" autocomplete="email" value="<?= Security::e($old['email'] ?? '') ?>"></label>
    </div>
    <label>Phone<input name="phone" value="<?= Security::e($old['phone'] ?? '') ?>"></label>
    <div class="form-grid">
      <label>Password *<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
      <label>Confirm password *<input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password"></label>
    </div>
    <button class="btn primary full" type="submit">Create property and administrator</button>
  </form>
  <p class="muted center">Already registered? <a href="<?= Security::e($base) ?>/login">Sign in</a></p>
</section>
