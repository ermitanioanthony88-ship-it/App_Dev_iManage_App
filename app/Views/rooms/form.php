<div class="page-heading">
  <div>
    <span class="eyebrow">INVENTORY</span>
    <h1><?= $room ? 'Edit room' : 'Add a room' ?></h1>
    <p class="muted">Set up a room or accommodation space.</p>
  </div>
  <a class="btn secondary" href="<?= url('/rooms') ?>">← Back to rooms</a>
</div>
<div class="panel form-panel">
  <form method="post" action="<?= url($room ? '/rooms/update' : '/rooms/store') ?>">
    <?= csrf_field() ?>
    <?php if ($room): ?><input type="hidden" name="room_id" value="<?= (int)$room['room_id'] ?>"><?php endif; ?>
    <div class="form-grid">
      <label>Room number / code *
        <input name="room_number" required maxlength="30" value="<?= old('room_number', $room['room_number'] ?? '') ?>" placeholder="e.g. 101 or DORM-A">
        <?= field_error('room_number', $fieldErrors) ?>
      </label>
      <label>Room name
        <input name="room_name" maxlength="100" value="<?= old('room_name', $room['room_name'] ?? '') ?>" placeholder="e.g. Deluxe Twin">
        <?= field_error('room_name', $fieldErrors) ?>
      </label>
      <label>Room type *
        <select name="room_type_id" required>
          <option value="">Select room type</option>
          <?php foreach ($types as $type): ?>
            <option value="<?= (int)$type['room_type_id'] ?>" <?= old('room_type_id', $room['room_type_id'] ?? '') == $type['room_type_id'] ? 'selected' : '' ?>><?= e($type['type_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error('room_type_id', $fieldErrors) ?>
      </label>
      <label>Capacity
        <input type="number" min="1" name="capacity" value="<?= old('capacity', $room['capacity'] ?? 1) ?>">
        <?= field_error('capacity', $fieldErrors) ?>
      </label>
      <label>Building
        <select name="building_id">
          <option value="">Not assigned</option>
          <?php foreach ($locations as $location): ?>
            <option value="<?= (int)$location['building_id'] ?>" <?= old('building_id', $room['building_id'] ?? '') == $location['building_id'] ? 'selected' : '' ?>><?= e($location['building_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error('building_id', $fieldErrors) ?>
      </label>
      <label>Floor
        <select name="floor_id">
          <option value="">Not assigned</option>
          <?php foreach ($locations as $location): if ($location['floor_id']): ?>
            <option value="<?= (int)$location['floor_id'] ?>" <?= old('floor_id', $room['floor_id'] ?? '') == $location['floor_id'] ? 'selected' : '' ?>><?= e($location['building_name'].' · '.$location['floor_name']) ?></option>
          <?php endif; endforeach; ?>
        </select>
        <?= field_error('floor_id', $fieldErrors) ?>
      </label>
      <label>Status
        <select name="room_status">
          <?php foreach (['AVAILABLE','OCCUPIED','RESERVED','DIRTY','CLEANING','MAINTENANCE','INACTIVE'] as $status): ?>
            <option value="<?= e($status) ?>" <?= old('room_status', $room['room_status'] ?? 'AVAILABLE') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error('room_status', $fieldErrors) ?>
      </label>
      <label class="span-2">Description
        <textarea name="description" rows="3"><?= old('description', $room['description'] ?? '') ?></textarea>
      </label>
    </div>
    <?php if (!$types): ?><p class="notice">Create a room type first before adding rooms. <a href="<?= url('/room-types') ?>">Manage room types</a>.</p><?php endif; ?>
    <div class="form-actions">
      <button class="btn primary" <?= !$types ? 'disabled' : '' ?>><?= $room ? 'Save changes' : 'Create room' ?></button>
      <a class="btn secondary" href="<?= url('/rooms') ?>">Cancel</a>
    </div>
  </form>
</div>
<?php clear_old(); ?>
