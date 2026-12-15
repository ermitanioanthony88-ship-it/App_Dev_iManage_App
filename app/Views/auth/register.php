<?php
$fieldErrors = $fieldErrors ?? [];
$accountErrorFields = ['first_name', 'last_name', 'username', 'email', 'password', 'password_confirmation'];
$activeRegistrationStep = count(array_intersect(array_keys($fieldErrors), $accountErrorFields)) > 0 ? 2 : 1;
$oldCountryValue = (string) ($_SESSION['_old']['country'] ?? 'Philippines');
$oldPhoneDigits = preg_replace('/\D+/', '', (string) ($_SESSION['_old']['property_phone'] ?? ''));
$oldDialCodes = ['Philippines' => '63', 'United States' => '1', 'Canada' => '1', 'Australia' => '61', 'United Kingdom' => '44', 'Singapore' => '65', 'Japan' => '81'];
$oldDialCode = (string) ($_SESSION['_old']['phone_dial_code'] ?? ($oldDialCodes[$oldCountryValue] ?? ''));
if ($oldDialCode !== '' && str_starts_with($oldPhoneDigits, $oldDialCode)) {
    $oldPhoneDigits = substr($oldPhoneDigits, strlen($oldDialCode));
}
$oldPhoneValue = $oldCountryValue === 'Philippines'
    ? implode(' ', array_filter([substr($oldPhoneDigits, 0, 3), substr($oldPhoneDigits, 3, 3), substr($oldPhoneDigits, 6, 4)]))
    : $oldPhoneDigits;
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Create account · <?= e(\App\Core\Env::get('APP_NAME','iManage')) ?></title><link rel="stylesheet" href="<?= url('assets/app.css?v=20261215-5') ?>"></head>
<body class="auth-body auth-page register-page">
  <a class="skip-link" href="#mainContent">Skip to registration</a>
  <main class="auth-layout auth-layout-register" id="mainContent" tabindex="-1">
    <aside class="auth-story" aria-label="About iManage">
      <a class="auth-brand" href="<?= url('/') ?>" aria-label="iManage home"><img class="auth-logo" src="<?= url('assets/images/logo/iManage_logo.jpg') ?>" alt=""><span><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?><small>PROPERTY MANAGER</small></span></a>
      <div class="auth-story-copy"><span class="eyebrow">A BETTER WAY TO HOST</span><h2>Set up your place. Get ready for your first stay.</h2><p>Create a secure workspace for the property and the people who manage it.</p></div>
      <ol class="auth-story-steps" aria-label="Registration steps">
        <li><span>1</span><div><strong>Property details</strong><small>Add your contact and location</small></div></li>
        <li><span>2</span><div><strong>Administrator account</strong><small>Create your secure sign-in</small></div></li>
        <li><span>3</span><div><strong>Review and create</strong><small>Check everything before saving</small></div></li>
      </ol>
      <div class="auth-story-footer">Simple, clear tools for independent stays and busy front desks.</div>
    </aside>
    <section class="auth-content register-content" aria-labelledby="registerTitle">
      <div class="auth-card register-card">
        <div class="auth-mobile-brand"><a class="auth-brand" href="<?= url('/') ?>" aria-label="iManage home"><img class="auth-logo" src="<?= url('assets/images/logo/iManage_logo.jpg') ?>" alt=""><span><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?><small>PROPERTY MANAGER</small></span></a></div>
        <span class="eyebrow">NEW PROPERTY</span>
        <h1 id="registerTitle">Create your account</h1>
        <p class="muted">Add your property, create its administrator login, then review everything before saving. Fields marked * are required.</p>
        <?php if($msg=flash('error')): ?><div class="alert error" role="alert"><?= e($msg) ?></div><?php endif; ?>
        <div class="registration-progress" aria-label="Registration progress">
          <span class="registration-progress-step is-current" data-progress-step="1"><span>1</span>Property</span>
          <span class="registration-progress-line"></span>
          <span class="registration-progress-step" data-progress-step="2"><span>2</span>Account</span>
          <span class="registration-progress-line"></span>
          <span class="registration-progress-step" data-progress-step="3"><span>3</span>Review</span>
        </div>
        <form method="post" action="<?= url('/register') ?>" class="auth-form registration-form" data-registration-form data-active-step="<?= $activeRegistrationStep ?>" data-old-country="<?= e($oldCountryValue) ?>" data-old-province="<?= old('province') ?>" data-old-city="<?= old('city') ?>" data-old-barangay="<?= old('barangay') ?>" data-old-phone="<?= e($oldPhoneDigits) ?>" data-old-dial-code="<?= e($oldDialCode) ?>" data-location-database="<?= e(url('assets/data/ph-locations.json')) ?>">
          <?= csrf_field() ?>
          <section class="registration-step<?= $activeRegistrationStep === 1 ? ' is-active' : '' ?>" data-registration-panel="1" aria-labelledby="propertyStepTitle"<?= $activeRegistrationStep === 1 ? '' : ' hidden' ?>>
            <h2 id="propertyStepTitle">Your property details</h2>
            <p class="form-step-hint">Use the contact information guests can use to reach your property.</p>
            <div class="form-grid">
              <label class="span-2">Property name *
                <input name="property_name" required maxlength="150" autocomplete="organization" placeholder="e.g. Clearer Day Inn" value="<?= old('property_name') ?>">
                <?= field_error('property_name', $fieldErrors) ?>
              </label>
              <label>Property type *
                <select name="property_type" required>
                  <option value="">Choose property type</option><option value="HOTEL" <?= old('property_type') === 'HOTEL' ? 'selected' : '' ?>>Hotel</option><option value="DORMITORY" <?= old('property_type') === 'DORMITORY' ? 'selected' : '' ?>>Dormitory</option><option value="PENSION_HOUSE" <?= old('property_type') === 'PENSION_HOUSE' ? 'selected' : '' ?>>Pension house</option><option value="BOARDING_HOUSE" <?= old('property_type') === 'BOARDING_HOUSE' ? 'selected' : '' ?>>Boarding house</option><option value="RENTAL_SPACE" <?= old('property_type') === 'RENTAL_SPACE' ? 'selected' : '' ?>>Rental space</option><option value="OTHER" <?= old('property_type') === 'OTHER' ? 'selected' : '' ?>>Other</option>
                </select>
                <?= field_error('property_type', $fieldErrors) ?>
              </label>
              <label>Property email *
                <input type="email" name="property_email" required maxlength="150" autocomplete="email" placeholder="contact@example.com" value="<?= old('property_email') ?>">
                <?= field_error('property_email', $fieldErrors) ?>
              </label>
              <div class="phone-field-group">
                <label for="propertyPhone">Contact number *</label>
                <span class="phone-field"><span class="phone-prefix" aria-label="Country calling code"><span data-phone-prefix>+63</span><input type="text" name="phone_dial_code" data-other-dial-code inputmode="numeric" maxlength="4" placeholder="Code" aria-label="Country calling code without plus sign" value="<?= old('phone_dial_code', $oldDialCode) ?>" hidden disabled></span><input id="propertyPhone" type="tel" data-property-phone-input data-error-field="property_phone" required pattern="9[0-9]{2} [0-9]{3} [0-9]{4}" maxlength="12" inputmode="numeric" autocomplete="tel-national" placeholder="9xx xxx xxxx" aria-describedby="phoneHelp" value="<?= e($oldPhoneValue) ?>"><input type="hidden" name="property_phone" data-property-phone-value></span>
                <small class="field-help" id="phoneHelp">Enter 10 digits. Spaces are added as you type; the country code is added for you.</small>
                <?= field_error('property_phone', $fieldErrors) ?>
              </div>
              <div class="country-field">
                <label for="propertyCountry">Country *</label>
                <select id="propertyCountry" data-country-choice data-error-field="country" aria-describedby="countryHelp" required autocomplete="country-name">
                  <option value="Philippines" <?= $oldCountryValue === 'Philippines' ? 'selected' : '' ?>>Philippines</option>
                  <option value="United States" <?= $oldCountryValue === 'United States' ? 'selected' : '' ?>>United States</option>
                  <option value="Canada" <?= $oldCountryValue === 'Canada' ? 'selected' : '' ?>>Canada</option>
                  <option value="Australia" <?= $oldCountryValue === 'Australia' ? 'selected' : '' ?>>Australia</option>
                  <option value="United Kingdom" <?= $oldCountryValue === 'United Kingdom' ? 'selected' : '' ?>>United Kingdom</option>
                  <option value="Singapore" <?= $oldCountryValue === 'Singapore' ? 'selected' : '' ?>>Singapore</option>
                  <option value="Japan" <?= $oldCountryValue === 'Japan' ? 'selected' : '' ?>>Japan</option>
                  <option value="OTHER" <?= !isset($oldDialCodes[$oldCountryValue]) ? 'selected' : '' ?>>Another country</option>
                </select>
                <input type="hidden" name="country" data-location-country value="<?= e($oldCountryValue) ?>">
                <?= field_error('country', $fieldErrors) ?>
                <input data-other-country aria-label="Enter your country" maxlength="100" autocomplete="country-name" placeholder="Enter your country" value="<?= isset($oldDialCodes[$oldCountryValue]) ? '' : e($oldCountryValue) ?>" hidden disabled>
                <small class="field-help" id="countryHelp">Philippines uses the official province, city, and barangay lists. Other countries use manual address fields.</small>
              </div>
              <div class="location-field">
                <span class="location-field-label" id="provinceFieldLabel">Province *</span>
                <span class="location-picker" data-location-picker="province">
                  <select name="province" data-location-select="province" class="location-native-select" required disabled aria-hidden="true" tabindex="-1"><option value="">Loading provinces…</option></select>
                  <button class="location-picker-trigger" type="button" role="combobox" aria-labelledby="provinceFieldLabel" aria-required="true" aria-haspopup="listbox" aria-expanded="false" aria-controls="provinceOptions" disabled data-location-trigger data-error-control data-error-field="province">
                    <span data-location-value>Loading provinces…</span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"></path></svg>
                  </button>
                  <span class="location-popover" hidden data-location-popover>
                    <span class="location-search"><svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.5" cy="8.5" r="5.5"></circle><path d="m13 13 4 4"></path></svg><input type="search" autocomplete="off" placeholder="Search provinces…" aria-label="Search provinces"></span>
                    <span class="location-options" id="provinceOptions" role="listbox" aria-label="Provinces" tabindex="-1" data-location-options></span>
                    <span class="location-empty" hidden data-location-empty>No matching locations.</span>
                  </span>
                </span>
                <input data-location-manual="province" aria-labelledby="provinceFieldLabel" required maxlength="100" autocomplete="address-level1" placeholder="Enter province or region" value="<?= old('province') ?>" hidden disabled>
                <?= field_error('province', $fieldErrors) ?>
              </div>
              <div class="location-field">
                <span class="location-field-label" id="cityFieldLabel">City / municipality *</span>
                <span class="location-picker" data-location-picker="city">
                  <select name="city" data-location-select="city" class="location-native-select" required disabled aria-hidden="true" tabindex="-1"><option value="">Choose a province first</option></select>
                  <button class="location-picker-trigger" type="button" role="combobox" aria-labelledby="cityFieldLabel" aria-required="true" aria-haspopup="listbox" aria-expanded="false" aria-controls="cityOptions" disabled data-location-trigger data-error-control data-error-field="city">
                    <span data-location-value>Choose a province first</span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"></path></svg>
                  </button>
                  <span class="location-popover" hidden data-location-popover>
                    <span class="location-search"><svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.5" cy="8.5" r="5.5"></circle><path d="m13 13 4 4"></path></svg><input type="search" autocomplete="off" placeholder="Search cities…" aria-label="Search cities or municipalities"></span>
                    <span class="location-options" id="cityOptions" role="listbox" aria-label="Cities and municipalities" tabindex="-1" data-location-options></span>
                    <span class="location-empty" hidden data-location-empty>No matching locations.</span>
                  </span>
                </span>
                <input data-location-manual="city" aria-labelledby="cityFieldLabel" required maxlength="100" autocomplete="address-level2" placeholder="Enter city or municipality" value="<?= old('city') ?>" hidden disabled>
                <?= field_error('city', $fieldErrors) ?>
              </div>
              <div class="location-field">
                <span class="location-field-label" id="barangayFieldLabel">Barangay *</span>
                <span class="location-picker" data-location-picker="barangay">
                  <select name="barangay" data-location-select="barangay" class="location-native-select" required disabled aria-hidden="true" tabindex="-1"><option value="">Choose a city first</option></select>
                  <button class="location-picker-trigger" type="button" role="combobox" aria-labelledby="barangayFieldLabel" aria-required="true" aria-haspopup="listbox" aria-expanded="false" aria-controls="barangayOptions" disabled data-location-trigger data-error-control data-error-field="barangay">
                    <span data-location-value>Choose a city first</span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"></path></svg>
                  </button>
                  <span class="location-popover" hidden data-location-popover>
                    <span class="location-search"><svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.5" cy="8.5" r="5.5"></circle><path d="m13 13 4 4"></path></svg><input type="search" autocomplete="off" placeholder="Search barangays…" aria-label="Search barangays"></span>
                    <span class="location-options" id="barangayOptions" role="listbox" aria-label="Barangays" tabindex="-1" data-location-options></span>
                    <span class="location-empty" hidden data-location-empty>No matching locations.</span>
                  </span>
                </span>
                <input data-location-manual="barangay" aria-labelledby="barangayFieldLabel" required maxlength="100" placeholder="Enter barangay" value="<?= old('barangay') ?>" hidden disabled>
                <?= field_error('barangay', $fieldErrors) ?>
              </div>
              <div class="location-help span-2" data-location-status role="status">Philippine provinces, cities, and barangays load from the national geographic directory.</div>
              <button class="text-button location-manual-toggle span-2" type="button" data-location-manual-toggle hidden>Enter location details manually</button>
              <label class="span-2">Street address *
                <textarea name="address" required rows="2" maxlength="2000" autocomplete="street-address" placeholder="Building number, street, and subdivision"><?= old('address') ?></textarea>
                <?= field_error('address', $fieldErrors) ?>
              </label>
            </div>
            <button class="btn primary full auth-submit" type="button" data-registration-next>Continue to your account</button>
          </section>
          <section class="registration-step<?= $activeRegistrationStep === 2 ? ' is-active' : '' ?>" data-registration-panel="2" aria-labelledby="accountStepTitle"<?= $activeRegistrationStep === 2 ? '' : ' hidden' ?>>
            <h2 id="accountStepTitle">Your administrator account</h2>
            <p class="form-step-hint">This account will have administrator access to the property.</p>
            <div class="form-grid">
              <label>First name *
                <input name="first_name" required maxlength="100" autocomplete="given-name" value="<?= old('first_name') ?>">
                <?= field_error('first_name', $fieldErrors) ?>
              </label>
              <label>Last name *
                <input name="last_name" required maxlength="100" autocomplete="family-name" value="<?= old('last_name') ?>">
                <?= field_error('last_name', $fieldErrors) ?>
              </label>
              <label>Username *
                <input name="username" required maxlength="80" autocomplete="username" value="<?= old('username') ?>">
                <?= field_error('username', $fieldErrors) ?>
              </label>
              <label>Administrator email *
                <input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= old('email') ?>">
                <?= field_error('email', $fieldErrors) ?>
              </label>
              <label>Password *
                <span class="password-field"><input type="password" name="password" required minlength="10" maxlength="255" autocomplete="new-password" data-password-input><button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle><path class="eye-slash" d="m4 4 16 16"></path></svg></button></span>
                <small class="settings-hint">Use at least 10 characters.</small>
                <?= field_error('password', $fieldErrors) ?>
              </label>
              <label>Confirm password *
                <span class="password-field"><input type="password" name="password_confirmation" required minlength="10" maxlength="255" autocomplete="new-password" data-password-confirmation><button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle><path class="eye-slash" d="m4 4 16 16"></path></svg></button></span>
                <?= field_error('password_confirmation', $fieldErrors) ?>
              </label>
            </div>
            <div class="registration-actions">
              <button class="btn secondary" type="button" data-registration-back>Back</button>
              <button class="btn primary auth-submit" type="button" data-registration-review>Review details</button>
            </div>
          </section>
          <section class="registration-step" data-registration-panel="3" aria-labelledby="reviewStepTitle" hidden>
            <h2 id="reviewStepTitle">Review your details</h2>
            <p class="form-step-hint">Check the property and administrator information before creating the account. Your password is never shown here.</p>
            <div class="registration-review" data-registration-summary>
              <div><h3>Property</h3><dl>
                <div><dt>Property name</dt><dd data-review-value="property_name"></dd></div>
                <div><dt>Property type</dt><dd data-review-value="property_type"></dd></div>
                <div><dt>Contact</dt><dd data-review-value="property_contact"></dd></div>
                <div><dt>Address</dt><dd data-review-value="property_address"></dd></div>
              </dl><button class="text-button" type="button" data-review-edit-property>Edit property details</button></div>
              <div><h3>Administrator</h3><dl>
                <div><dt>Name</dt><dd data-review-value="admin_name"></dd></div>
                <div><dt>Username</dt><dd data-review-value="username"></dd></div>
                <div><dt>Email</dt><dd data-review-value="admin_email"></dd></div>
              </dl></div>
            </div>
            <div class="registration-actions">
              <button class="btn secondary" type="button" data-review-back>Back</button>
              <button class="btn primary auth-submit" type="submit">Create property account</button>
            </div>
          </section>
        </form>
        <div class="auth-bottom">Already have an account? <a href="<?= url('/login') ?>">Sign in</a></div>
      </div>
      <p class="auth-foot">Your property details and administrator account are saved together.</p>
    </section>
  </main>
  <script src="<?= url('assets/app.js?v=20261215-3') ?>"></script>
</body>
</html>
