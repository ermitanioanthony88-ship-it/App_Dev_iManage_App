<?php
$displayName = trim((string) ($u['name'] ?? 'there'));
$nameParts = preg_split('/\s+/', $displayName, 2);
$firstName = $nameParts[0] ?? 'there';
$formatDate = static function (mixed $value, string $format = 'M j'): string {
    $timestamp = strtotime((string) $value);
    return $timestamp === false ? '—' : date($format, $timestamp);
};
?>
<section class="dashboard-heading" aria-labelledby="dashboardTitle">
  <div>
    <span class="eyebrow">PROPERTY OVERVIEW</span>
    <h1 id="dashboardTitle">Good day, <?= e($firstName) ?>.</h1>
    <p class="muted">A clear view of today at <?= e($u['property_name'] ?? 'your property') ?>.</p>
  </div>
  <div class="dashboard-date">
    <span class="dashboard-date-icon" aria-hidden="true">▦</span>
    <time datetime="<?= e(date('Y-m-d')) ?>"><?= e(date('l, F j, Y')) ?></time>
  </div>
</section>

<nav class="dashboard-shortcuts" aria-label="Quick actions">
  <a class="btn primary" href="<?= url('/reservations/create') ?>">
    <span aria-hidden="true">＋</span> New reservation
  </a>
  <a class="btn secondary" href="<?= url('/guests/create') ?>">Add a guest</a>
  <a class="dashboard-guest-link" href="<?= url('/guests') ?>">
    Guest directory <span><?= (int) $guests ?> profiles</span>
  </a>
</nav>

<section class="dashboard-stats" aria-label="Today's key figures">
  <article class="dashboard-stat dashboard-stat-occupancy">
    <div class="dashboard-stat-top"><span>ROOMS IN USE</span><span class="stat-icon" aria-hidden="true">▤</span></div>
    <strong><?= (int) $rooms['occupied'] ?><small> / <?= (int) $rooms['active'] ?></small></strong>
    <div class="occupancy-progress" role="img" aria-label="<?= (int) $occupancyRate ?> percent room occupancy">
      <span style="width: <?= (int) $occupancyRate ?>%"></span>
    </div>
    <p><?= (int) $occupancyRate ?>% occupied <span class="stat-note"><?= (int) $rooms['available'] ?> ready</span></p>
  </article>
  <article class="dashboard-stat">
    <div class="dashboard-stat-top"><span>ARRIVALS TODAY</span><span class="stat-icon" aria-hidden="true">↘</span></div>
    <strong><?= (int) $arrivalCount ?></strong>
    <p>Expected check-ins</p>
  </article>
  <article class="dashboard-stat">
    <div class="dashboard-stat-top"><span>DEPARTURES TODAY</span><span class="stat-icon" aria-hidden="true">↗</span></div>
    <strong><?= (int) $departureCount ?></strong>
    <p>Guests due to check out</p>
  </article>
  <article class="dashboard-stat">
    <div class="dashboard-stat-top"><span>UPCOMING BOOKINGS</span><span class="stat-icon" aria-hidden="true">▣</span></div>
    <strong><?= (int) $bookings ?></strong>
    <p>Pending or confirmed stays</p>
  </article>
  <article class="dashboard-stat dashboard-stat-revenue">
    <div class="dashboard-stat-top"><span>RECEIVED THIS MONTH</span><span class="stat-icon" aria-hidden="true">₱</span></div>
    <strong class="revenue-value"><?= e(money($revenue)) ?></strong>
    <p>Completed guest payments</p>
  </article>
</section>

<section class="room-status-panel" aria-labelledby="roomStatusTitle">
  <div class="room-status-heading">
    <div>
      <span class="eyebrow">ROOM READINESS</span>
      <h2 id="roomStatusTitle">At a glance</h2>
    </div>
    <a href="<?= url('/rooms') ?>">Manage rooms <span aria-hidden="true">→</span></a>
  </div>
  <div class="room-status-list">
    <div><span class="room-status-dot ready"></span><span>Ready</span><strong><?= (int) $rooms['available'] ?></strong></div>
    <div><span class="room-status-dot in-use"></span><span>Occupied</span><strong><?= (int) $rooms['occupied'] ?></strong></div>
    <div><span class="room-status-dot service"></span><span>Needs service</span><strong><?= (int) $rooms['needs_service'] ?></strong></div>
    <div><span class="room-status-dot repair"></span><span>Maintenance</span><strong><?= (int) $rooms['maintenance'] ?></strong></div>
    <div><span class="room-status-dot reserved"></span><span>Reserved</span><strong><?= (int) $rooms['reserved'] ?></strong></div>
  </div>
</section>

<section class="dashboard-today" aria-label="Today's guest schedule">
  <article class="dashboard-panel">
    <div class="dashboard-panel-heading">
      <div>
        <span class="eyebrow">FRONT DESK</span>
        <h2>Arrivals</h2>
      </div>
      <span class="schedule-count"><?= (int) $arrivalCount ?> today</span>
    </div>
    <?php if (!$arrivalsToday): ?>
      <p class="dashboard-empty">No arrivals scheduled for today.</p>
    <?php else: ?>
      <ul class="schedule-list">
        <?php foreach ($arrivalsToday as $arrival): ?>
          <li>
            <span class="schedule-time"><?= e($formatDate($arrival['event_date'], 'g:i A')) ?></span>
            <span class="schedule-guest">
              <strong><?= e($arrival['first_name'] . ' ' . $arrival['last_name']) ?></strong>
              <small><?= e($arrival['room_numbers'] ?: 'Room not assigned') ?> · <?= e($arrival['reservation_code']) ?></small>
            </span>
            <span class="status <?= e(strtolower($arrival['reservation_status'])) ?>"><?= e(str_replace('_', ' ', $arrival['reservation_status'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </article>

  <article class="dashboard-panel">
    <div class="dashboard-panel-heading">
      <div>
        <span class="eyebrow">FRONT DESK</span>
        <h2>Departures</h2>
      </div>
      <span class="schedule-count"><?= (int) $departureCount ?> today</span>
    </div>
    <?php if (!$departuresToday): ?>
      <p class="dashboard-empty">No departures due today.</p>
    <?php else: ?>
      <ul class="schedule-list">
        <?php foreach ($departuresToday as $departure): ?>
          <li>
            <span class="schedule-time"><?= e($formatDate($departure['event_date'], 'g:i A')) ?></span>
            <span class="schedule-guest">
              <strong><?= e($departure['first_name'] . ' ' . $departure['last_name']) ?></strong>
              <small><?= e($departure['room_numbers'] ?: 'Room not assigned') ?> · <?= e($departure['reservation_code']) ?></small>
            </span>
            <span class="status checked_in">In house</span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </article>
</section>

<section class="dashboard-panel recent-reservations" aria-labelledby="recentReservationsTitle">
  <div class="dashboard-panel-heading">
    <div>
      <span class="eyebrow">LATEST ACTIVITY</span>
      <h2 id="recentReservationsTitle">Recent reservations</h2>
    </div>
    <a class="dashboard-view-all" href="<?= url('/reservations') ?>">View all reservations <span aria-hidden="true">→</span></a>
  </div>
  <?php if (!$recentReservations): ?>
    <div class="dashboard-empty dashboard-empty-start">
      <strong>Your first reservation is one step away.</strong>
      <span>Once created, guest stays and arrivals will appear here.</span>
      <a class="btn primary" href="<?= url('/reservations/create') ?>">Create a reservation</a>
    </div>
  <?php else: ?>
    <div class="dashboard-table-wrap" role="region" aria-label="Recent reservations" tabindex="0">
      <table class="dashboard-table">
        <thead>
          <tr><th>Reservation</th><th>Guest</th><th>Room</th><th>Stay dates</th><th>Total</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recentReservations as $reservation): ?>
            <tr>
              <td><strong><?= e($reservation['reservation_code']) ?></strong></td>
              <td><?= e($reservation['first_name'] . ' ' . $reservation['last_name']) ?></td>
              <td><?= e($reservation['room_numbers'] ?: 'Not assigned') ?></td>
              <td><?= e($formatDate($reservation['check_in_date'])) ?> – <?= e($formatDate($reservation['check_out_date'])) ?></td>
              <td class="dashboard-amount"><?= e(money($reservation['total_amount'])) ?></td>
              <td><span class="status <?= e(strtolower($reservation['reservation_status'])) ?>"><?= e(str_replace('_', ' ', $reservation['reservation_status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
