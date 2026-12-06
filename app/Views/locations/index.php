<div class="page-heading">
    <div>
        <span class="eyebrow">PROPERTY CONFIGURATION</span>
        <h1>Buildings & floors</h1>
        <p class="muted">Organize your property by buildings and floors. You can assign these locations to rooms.</p>
    </div>
    <a class="btn secondary" href="<?= url('/rooms') ?>">← Rooms</a>
</div>

<div class="split-layout">
    <div class="panel">
        <h2>Add building</h2>
        <form method="post" action="<?= url('/locations/building') ?>">
            <?= csrf_field() ?>
            <label>Building name *
                <input name="building_name" required maxlength="100" placeholder="e.g. Main Building">
            </label>
            <label>Description
                <textarea name="description" rows="3" placeholder="Optional details about this building"></textarea>
            </label>
            <button class="btn primary">Add building</button>
        </form>

        <hr>

        <h2>Add floor</h2>
        <form method="post" action="<?= url('/locations/floor') ?>">
            <?= csrf_field() ?>
            <label>Building *
                <select name="building_id" required>
                    <option value="">Select a building</option>
                    <?php foreach ($buildings as $building): ?>
                        <option value="<?= (int) $building['building_id'] ?>"><?= e($building['building_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="form-grid">
                <label>Floor name *
                    <input name="floor_name" required maxlength="50" placeholder="e.g. Ground Floor">
                </label>
                <label>Floor number *
                    <input type="number" name="floor_number" required step="1" placeholder="e.g. 0">
                </label>
            </div>
            <button class="btn primary" <?= !$buildings ? 'disabled' : '' ?>>Add floor</button>
            <?php if (!$buildings): ?><p class="notice">Add a building before adding its floors.</p><?php endif; ?>
        </form>
    </div>

    <div class="panel">
        <h2>Existing locations</h2>
        <?php if (!$buildings): ?>
            <div class="empty">No buildings have been added yet.</div>
        <?php else: ?>
            <div class="simple-list">
                <?php foreach ($buildings as $building): ?>
                    <div>
                        <strong><?= e($building['building_name']) ?></strong>
                        <?php if (!empty($building['description'])): ?>
                            <span><?= e($building['description']) ?></span>
                        <?php endif; ?>
                        <?php
                            $buildingFloors = array_filter($floors, static fn (array $floor): bool => (int) $floor['building_id'] === (int) $building['building_id']);
                        ?>
                        <?php if ($buildingFloors): ?>
                            <span><?= count($buildingFloors) ?> floor(s):
                                <?= e(implode(', ', array_map(static fn (array $floor): string => $floor['floor_name'], $buildingFloors))) ?>
                            </span>
                        <?php else: ?>
                            <span>No floors configured</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
