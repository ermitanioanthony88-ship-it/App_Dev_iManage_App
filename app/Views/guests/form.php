<section class="page-section">
  <div class="page-heading">
    <div>
      <a class="back-link" href="<?= url('/guests') ?>">← Guests</a>
      <h1><?= $guest ? 'Edit guest' : 'Add guest' ?></h1>
      <p>Save contact and identification details for your guest records.</p>
    </div>
  </div>
  <form method="post" action="<?= url($guest ? '/guests/update' : '/guests/store') ?>" class="card form-grid">
    <?= csrf_field() ?>
    <?php if ($guest): ?><input type="hidden" name="guest_id" value="<?= e($guest['guest_id']) ?>"><?php endif; ?>
    <label>First name *
      <input name="first_name" required maxlength="100" value="<?= old('first_name', $guest['first_name'] ?? '') ?>">
      <?= field_error('first_name', $fieldErrors) ?>
    </label>
    <label>Middle name
      <input name="middle_name" maxlength="100" value="<?= old('middle_name', $guest['middle_name'] ?? '') ?>">
    </label>
    <label>Last name *
      <input name="last_name" required maxlength="100" value="<?= old('last_name', $guest['last_name'] ?? '') ?>">
      <?= field_error('last_name', $fieldErrors) ?>
    </label>
    <label>Email
      <input type="email" name="email" maxlength="150" value="<?= old('email', $guest['email'] ?? '') ?>">
      <?= field_error('email', $fieldErrors) ?>
    </label>
    <label>Phone
      <input name="phone" maxlength="30" value="<?= old('phone', $guest['phone'] ?? '') ?>">
    </label>
    <label>Identification type
      <input name="identification_type" maxlength="50" value="<?= old('identification_type', $guest['identification_type'] ?? '') ?>">
    </label>
    <label>Identification number
      <input name="identification_number" maxlength="100" value="<?= old('identification_number', $guest['identification_number'] ?? '') ?>">
    </label>
    <label class="form-grid-full">Address
      <textarea name="address" maxlength="1000"><?= old('address', $guest['address'] ?? '') ?></textarea>
    </label>
    <label class="form-grid-full">Notes
      <textarea name="notes" maxlength="2000"><?= old('notes', $guest['notes'] ?? '') ?></textarea>
    </label>
    <div class="form-actions form-grid-full">
      <button class="btn btn-primary" type="submit"><?= $guest ? 'Save changes' : 'Save guest' ?></button>
      <a class="btn btn-secondary" href="<?= url('/guests') ?>">Cancel</a>
    </div>
  </form>
</section>
<?php clear_old(); ?>
