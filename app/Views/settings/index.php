<div class="page-heading settings-heading">
  <div>
    <span class="eyebrow">PREFERENCES & PROPERTY</span>
    <h1>Settings</h1>
    <p class="muted">Personalize your workspace and keep your property details up to date.</p>
  </div>
</div>

<section class="settings-section" aria-labelledby="appearanceTitle">
  <div class="settings-section-heading">
    <span class="settings-section-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
    </span>
    <div><h2 id="appearanceTitle">Appearance</h2><p class="muted">Choose how iManage looks on this device.</p></div>
  </div>
  <div class="panel settings-card appearance-card">
    <label for="themePreference">Color theme
      <select id="themePreference" data-theme-select>
        <option value="system">Use device setting</option>
        <option value="light">Light</option>
        <option value="dark">Dark</option>
      </select>
    </label>
    <p class="settings-hint">Your choice is saved for this account in this browser.</p>
  </div>
</section>

<section class="settings-section" id="profile" aria-labelledby="profileTitle">
  <div class="settings-section-heading">
    <span class="settings-section-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
    </span>
    <div><h2 id="profileTitle">Your profile</h2><p class="muted">Update the name and contact details shown in your workspace.</p></div>
  </div>
  <div class="panel settings-card">
    <form method="post" action="<?= url('/settings/profile') ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="profile-photo-row">
        <?php if(!empty($profile['profile_photo'])): ?>
          <img class="profile-photo-preview" src="<?= e(url($profile['profile_photo'])) ?>" alt="Your profile photo">
        <?php else: ?>
          <span class="profile-photo-preview profile-photo-fallback" aria-hidden="true"><?= e(strtoupper(substr($profile['first_name'],0,1))) ?></span>
        <?php endif; ?>
        <div class="profile-photo-control">
          <label for="profilePhoto">Profile photo</label>
          <input id="profilePhoto" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp">
          <p class="settings-hint">JPG, PNG, or WebP. Maximum file size: 2 MB.</p>
          <?= field_error('profile_photo', $fieldErrors) ?>
          <?php if(!empty($profile['profile_photo'])): ?>
            <label class="inline-check"><input type="checkbox" name="remove_profile_photo" value="1"> Remove current photo</label>
          <?php endif; ?>
        </div>
      </div>
      <div class="form-grid settings-form-grid">
        <label>First name *
          <input name="first_name" required maxlength="100" autocomplete="given-name" value="<?= old('first_name', $profile['first_name']) ?>">
          <?= field_error('first_name', $fieldErrors) ?>
        </label>
        <label>Last name *
          <input name="last_name" required maxlength="100" autocomplete="family-name" value="<?= old('last_name', $profile['last_name']) ?>">
          <?= field_error('last_name', $fieldErrors) ?>
        </label>
        <label>Email *
          <input type="email" name="email" data-error-field="profile_email" required maxlength="150" autocomplete="email" value="<?= old('email', $profile['email']) ?>">
          <?= field_error('profile_email', $fieldErrors) ?>
        </label>
        <label>Phone
          <input type="tel" name="phone" data-error-field="profile_phone" maxlength="30" autocomplete="tel" value="<?= old('phone', $profile['phone']??'') ?>">
          <?= field_error('profile_phone', $fieldErrors) ?>
        </label>
      </div>
      <div class="form-actions"><button class="btn primary" type="submit">Save profile</button></div>
    </form>
  </div>
</section>

<section class="settings-section" aria-labelledby="propertyTitle">
  <div class="settings-section-heading">
    <span class="settings-section-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V5l7-3 7 3v16M9 9h1m4 0h1m-6 4h1m4 0h1m-5 8v-4h4v4"></path></svg>
    </span>
    <div><h2 id="propertyTitle">Property information</h2><p class="muted">These details identify your hotel, inn, or accommodation.</p></div>
  </div>
  <div class="panel settings-card">
    <form method="post" action="<?= url('/settings') ?>">
      <?= csrf_field() ?>
      <div class="form-grid settings-form-grid">
        <label>Property name *
          <input name="property_name" required maxlength="150" value="<?= old('property_name', $property['property_name']??'') ?>">
          <?= field_error('property_name', $fieldErrors) ?>
        </label>
        <label>Property type
          <select name="property_type">
            <?php foreach(['HOTEL','DORMITORY','PENSION_HOUSE','BOARDING_HOUSE','RENTAL_SPACE','OTHER'] as $type): ?>
              <option value="<?= e($type) ?>" <?= old('property_type', $property['property_type']??'')===$type?'selected':'' ?>><?= e(ucwords(strtolower(str_replace('_',' ',$type)))) ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error('property_type', $fieldErrors) ?>
        </label>
        <label>Property email
          <input type="email" name="property_email" maxlength="150" value="<?= old('property_email', $property['email']??'') ?>">
          <?= field_error('property_email', $fieldErrors) ?>
        </label>
        <label>Property phone
          <input type="tel" name="property_phone" maxlength="30" value="<?= old('property_phone', $property['phone']??'') ?>">
          <?= field_error('property_phone', $fieldErrors) ?>
        </label>
        <label>City
          <input name="city" maxlength="100" value="<?= old('city', $property['city']??'') ?>">
        </label>
        <label>Province
          <input name="province" maxlength="100" value="<?= old('province', $property['province']??'') ?>">
        </label>
        <label>Country
          <input name="country" maxlength="100" value="<?= old('country', $property['country']??'Philippines') ?>">
        </label>
        <label>Currency code
          <input name="currency" maxlength="3" pattern="[A-Za-z]{3}" value="<?= old('currency', $property['currency']??'PHP') ?>" aria-describedby="currencyHint">
          <span id="currencyHint" class="settings-hint">Use a three-letter code, such as PHP.</span>
          <?= field_error('currency', $fieldErrors) ?>
        </label>
        <label class="span-2">Street address
          <textarea name="address" rows="3" maxlength="2000"><?= old('address', $property['address']??'') ?></textarea>
        </label>
      </div>
      <div class="form-actions"><button class="btn primary" type="submit">Save property details</button></div>
    </form>
  </div>
</section>
<?php clear_old(); ?>
