<div class="page-heading">
  <div>
    <span class="eyebrow">BOOKINGS</span>
    <h1>New reservation</h1>
    <p class="muted">Select a guest, rentable room or bed, and stay dates.</p>
  </div>
  <a class="btn secondary" href="<?= url('/reservations') ?>">← Reservations</a>
</div>
<div class="panel form-panel">
  <form method="post" action="<?= url('/reservations/store') ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <label class="span-2">Guest / tenant *
        <select name="guest_id" required>
          <option value="">Choose guest</option>
          <?php foreach ($guests as $guest): ?>
            <option value="<?= (int) $guest['guest_id'] ?>" <?= old('guest_id') === (string) $guest['guest_id'] ? 'selected' : '' ?>>
              <?= e($guest['last_name'] . ', ' . $guest['first_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?= field_error('guest_id', $fieldErrors) ?>
      </label>
      <label class="span-2">Room / rentable unit *
        <select name="unit_id" required>
          <option value="">Choose available unit</option>
          <?php foreach ($units as $unit): ?>
            <option value="<?= (int) $unit['unit_id'] ?>" <?= old('unit_id') === (string) $unit['unit_id'] ? 'selected' : '' ?>>
              <?= e($unit['room_number'] . ' · ' . $unit['unit_code'] . ' · ' . $unit['type_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?= field_error('unit_id', $fieldErrors) ?>
      </label>
      <label>Check-in *
        <input type="datetime-local" name="check_in_date" required value="<?= old('check_in_date') ?>">
        <?= field_error('check_in_date', $fieldErrors) ?>
      </label>
      <label>Check-out *
        <input type="datetime-local" name="check_out_date" required value="<?= old('check_out_date') ?>">
        <?= field_error('check_out_date', $fieldErrors) ?>
      </label>
      <label>Adults / occupants
        <input type="number" min="1" name="number_of_adults" value="<?= old('number_of_adults', '1') ?>">
        <?= field_error('number_of_adults', $fieldErrors) ?>
      </label>
      <label>Children
        <input type="number" min="0" name="number_of_children" value="<?= old('number_of_children', '0') ?>">
        <?= field_error('number_of_children', $fieldErrors) ?>
      </label>
      <label>Rate amount *
        <input type="number" min="0" step=".01" name="assigned_rate" value="<?= old('assigned_rate', '0') ?>" required>
        <?= field_error('assigned_rate', $fieldErrors) ?>
      </label>
      <label>Rate duration
        <select name="rate_duration">
          <?php foreach (['HOURLY', 'DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'] as $duration): ?>
            <option value="<?= e($duration) ?>" <?= old('rate_duration', 'DAILY') === $duration ? 'selected' : '' ?>><?= e($duration) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error('rate_duration', $fieldErrors) ?>
      </label>
      <label>Total amount *
        <input type="number" min="0" step=".01" name="total_amount" value="<?= old('total_amount', '0') ?>" required>
        <?= field_error('total_amount', $fieldErrors) ?>
      </label>
      <label>Payment collected now (optional)
        <input type="number" min="0" step=".01" name="initial_payment_amount" value="<?= old('initial_payment_amount', '0') ?>">
        <?= field_error('initial_payment_amount', $fieldErrors) ?>
      </label>
      <label>Payment method
        <select name="initial_payment_method">
          <?php foreach (\App\Models\Reservation::PAYMENT_METHODS as $method): ?>
            <option value="<?= e($method) ?>" <?= old('initial_payment_method', 'CASH') === $method ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $method)) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error('initial_payment_method', $fieldErrors) ?>
      </label>
      <label>Booking source
        <select name="booking_source">
          <?php foreach (['WALK_IN', 'PHONE', 'WEBSITE', 'ONLINE_PLATFORM', 'AGENT', 'OTHER'] as $source): ?>
            <option value="<?= e($source) ?>" <?= old('booking_source', 'WALK_IN') === $source ? 'selected' : '' ?>><?= e($source) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error('booking_source', $fieldErrors) ?>
      </label>
      <label class="span-2">Special requests
        <textarea name="special_requests" rows="3"><?= old('special_requests') ?></textarea>
      </label>
    </div>
    <p class="muted">Payments are recorded manually. Any remaining balance can be paid later from the reservations list.</p>
    <?php if (!$guests): ?><p class="notice">Add a guest first. <a href="<?= url('/guests/create') ?>">Create guest record</a>.</p><?php endif; ?>
    <?php if (!$units): ?><p class="notice">Add rooms and rentable units before booking. Each room needs at least one rentable unit.</p><?php endif; ?>
    <div class="form-actions">
      <button class="btn primary" type="submit" <?= (!$guests || !$units) ? 'disabled' : '' ?>>Create reservation</button>
      <a class="btn secondary" href="<?= url('/reservations') ?>">Cancel</a>
    </div>
  </form>
</div>
