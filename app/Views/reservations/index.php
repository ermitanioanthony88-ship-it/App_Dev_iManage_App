<div class="page-heading">
  <div>
    <span class="eyebrow">BOOKINGS & OCCUPANCY</span>
    <h1>Reservations</h1>
    <p class="muted">Manage bookings, arrivals, departures, payments and cancellations.</p>
  </div>
  <a class="btn primary" href="<?= url('/reservations/create') ?>">＋ New reservation</a>
</div>
<div class="panel">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Reference</th>
          <th>Guest</th>
          <th>Arrival</th>
          <th>Departure</th>
          <th>Total</th>
          <th>Paid</th>
          <th>Balance</th>
          <th>Status</th>
          <th>Payments / actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($reservations as $r): ?>
          <tr>
            <td><strong><?= e($r['reservation_code']) ?></strong></td>
            <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
            <td><?= e(date('M d, Y H:i', strtotime($r['check_in_date']))) ?></td>
            <td><?= e(date('M d, Y H:i', strtotime($r['check_out_date']))) ?></td>
            <td><?= e(money($r['total_amount'])) ?></td>
            <td><?= e(money($r['amount_paid'])) ?></td>
            <td><?= e(money($r['balance'])) ?></td>
            <td><span class="status"><?= e(str_replace('_', ' ', $r['reservation_status'])) ?></span></td>
            <td class="actions">
              <?php if ((float) $r['balance'] > 0 && !in_array($r['reservation_status'], ['CANCELLED', 'NO_SHOW'], true)): ?>
                <details>
                  <summary class="btn tiny secondary">Record payment</summary>
                  <form method="post" action="<?= url('/reservations/payment') ?>" class="edit-pop" data-confirm="Record this payment?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int) $r['reservation_id'] ?>">
                    <label>Amount
                      <input type="number" name="amount" min="0.01" step="0.01" max="<?= e(number_format((float) $r['balance'], 2, '.', '')) ?>" value="<?= e(number_format((float) $r['balance'], 2, '.', '')) ?>" required>
                    </label>
                    <label>Payment method
                      <select name="payment_method">
                        <?php foreach (\App\Models\Reservation::PAYMENT_METHODS as $method): ?>
                          <option value="<?= e($method) ?>"><?= e(str_replace('_', ' ', $method)) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>
                    <button class="btn tiny primary" type="submit">Save payment</button>
                  </form>
                </details>
              <?php elseif ((float) $r['balance'] <= 0 && !in_array($r['reservation_status'], ['CANCELLED', 'NO_SHOW'], true)): ?>
                <span class="status completed">Paid</span>
              <?php endif; ?>
              <?php if ($r['reservation_status'] === 'CONFIRMED'): ?>
                <form method="post" action="<?= url('/stays/check-in') ?>" data-confirm="Check in this guest?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="reservation_id" value="<?= (int) $r['reservation_id'] ?>">
                  <button class="btn tiny primary">Check in</button>
                </form>
              <?php elseif ($r['reservation_status'] === 'CHECKED_IN'): ?>
                <form method="post" action="<?= url('/stays/check-out') ?>" data-confirm="Check out this guest?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="reservation_id" value="<?= (int) $r['reservation_id'] ?>">
                  <button class="btn tiny primary">Check out</button>
                </form>
              <?php elseif ($r['reservation_status'] === 'PENDING'): ?>
                <form method="post" action="<?= url('/reservations/cancel') ?>" data-confirm="Cancel this reservation?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="reservation_id" value="<?= (int) $r['reservation_id'] ?>">
                  <button class="btn tiny danger">Cancel</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (!$reservations): ?><div class="empty">No reservations yet. Add a guest first, then create a reservation.</div><?php endif; ?>
</div>
