<div class="page-heading">
  <div>
    <span class="eyebrow">PEOPLE</span>
    <h1>Guests & tenants</h1>
    <p class="muted">A shared directory for short-stay guests and long-term occupants.</p>
  </div>
  <a class="btn primary" href="<?= url('/guests/create') ?>">＋ Add guest</a>
</div>
<div class="toolbar">
  <div class="searchbox">⌕ <input id="tableSearch" placeholder="Search name, email or phone..."></div>
</div>
<div class="panel">
  <div class="table-wrap">
    <table id="dataTable">
      <thead>
        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Identification</th><th>Registered</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($guests as $g): ?>
          <tr>
            <td><strong><?= e($g['first_name'] . ' ' . $g['middle_name'] . ' ' . $g['last_name']) ?></strong></td>
            <td><?= e($g['email'] ?? '—') ?></td>
            <td><?= e($g['phone'] ?? '—') ?></td>
            <td><?= e(($g['identification_type'] ?? '') . ' ' . ($g['identification_number'] ?? '')) ?></td>
            <td><?= e(date('M d, Y', strtotime($g['created_at']))) ?></td>
            <td class="actions">
              <a class="btn tiny secondary" href="<?= url('/guests/edit?id=' . $g['guest_id']) ?>">Edit</a>
              <form method="post" action="<?= url('/guests/delete') ?>" data-confirm="Remove this guest? This action cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="guest_id" value="<?= (int) $g['guest_id'] ?>">
                <button class="btn tiny danger" type="submit" <?= !empty($g['has_history']) ? 'disabled' : '' ?>>Remove</button>
              </form>
              <?php if (!empty($g['has_history'])): ?><small class="subline">Cannot remove: history linked</small><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (!$guests): ?><div class="empty">No guests registered yet.</div><?php endif; ?>
</div>
