<div class="page-heading"><div><span class="eyebrow">OVERVIEW</span><h1>Good day, <?= e(explode(' ',$u['name'])[0]) ?>.</h1><p class="muted">Here's what's happening at your property today.</p></div><a class="btn primary" href="<?= url('/reservations/create') ?>">＋ New reservation</a></div>
<div class="stats-grid">
<div class="stat-card"><span>Total rooms</span><strong><?= (int)($rooms['total']??0) ?></strong><small>Across this property</small></div>
<div class="stat-card"><span>Available</span><strong class="green"><?= (int)($rooms['available']??0) ?></strong><small>Ready to assign</small></div>
<div class="stat-card"><span>Occupied</span><strong><?= (int)($rooms['occupied']??0) ?></strong><small>Currently in use</small></div>
<div class="stat-card"><span>Upcoming bookings</span><strong><?= $bookings ?></strong><small>Pending or confirmed</small></div>
<div class="stat-card"><span>Guests / tenants</span><strong><?= $guests ?></strong><small>Registered guest records</small></div>
<div class="stat-card"><span>Payments this month</span><strong><?= money($revenue) ?></strong><small>Completed payments</small></div>
</div>
<div class="panel"><div class="panel-head"><div><h2>Recent reservations</h2><p class="muted">Latest booking activity</p></div><a href="<?= url('/reservations') ?>">View all →</a></div>
<?php if(!$recent): ?><div class="empty">No reservations yet. Create your first reservation to get started.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Reference</th><th>Guest</th><th>Check-in</th><th>Check-out</th><th>Status</th></tr></thead><tbody><?php foreach($recent as $r): ?><tr><td class="strong"><?= e($r['reservation_code']) ?></td><td><?= e($r['first_name'].' '.$r['last_name']) ?></td><td><?= e(date('M d, Y',strtotime($r['check_in_date']))) ?></td><td><?= e(date('M d, Y',strtotime($r['check_out_date']))) ?></td><td><span class="status"><?= e(str_replace('_',' ',$r['reservation_status'])) ?></span></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
