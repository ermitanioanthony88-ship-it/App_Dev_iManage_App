<?php use App\Core\Security; use App\Core\Env; $base=rtrim(Env::get('APP_URL',''), '/'); ?>
<section class="page-heading split"><div><p class="eyebrow">FINANCE</p><h1>Expenses</h1><p class="muted">Track operational spending for your property.</p></div><a class="btn primary" href="<?= Security::e($base) ?>/expenses/create">+ Record expense</a></section>
<div class="cards">
<div class="metric-card"><span class="metric-label">RECORDED EXPENSES</span><strong><?= number_format((int)$totals['expense_count']) ?></strong><small>All-time records</small></div>
<div class="metric-card"><span class="metric-label">TOTAL SPENDING</span><strong>₱<?= number_format((float)$totals['total'], 2) ?></strong><small>All recorded expenses</small></div>
</div>
<div class="panel">
<form method="get" action="<?= Security::e($base) ?>/expenses" class="filters">
<label>Search<input name="search" value="<?= Security::e($filters['search']) ?>" placeholder="Title, vendor, reference"></label>
<label>Category<select name="category"><option value="">All categories</option><?php foreach ($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= $filters['category']===(string)$c['category_id']?'selected':'' ?>><?= Security::e($c['category_name']) ?></option><?php endforeach; ?></select></label>
<label>From<input type="date" name="from" value="<?= Security::e($filters['from']) ?>"></label>
<label>To<input type="date" name="to" value="<?= Security::e($filters['to']) ?>"></label>
<button class="btn secondary" type="submit">Filter</button><a class="btn ghost" href="<?= Security::e($base) ?>/expenses">Reset</a>
</form>
</div>
<div class="panel"><div class="panel-title"><h2>Expense records</h2><span class="muted"><?= count($expenses) ?> result(s)</span></div>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Expense</th><th>Category</th><th>Vendor</th><th>Payment</th><th class="right">Amount</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($expenses as $e): ?><tr>
<td><?= Security::e(date('M d, Y', strtotime($e['expense_date']))) ?></td>
<td><strong><?= Security::e($e['expense_title']) ?></strong><?php if ($e['reference_number']): ?><small class="subline">Ref: <?= Security::e($e['reference_number']) ?></small><?php endif; ?></td>
<td><?= Security::e($e['category_name']) ?></td><td><?= Security::e($e['vendor']) ?></td><td><?= Security::e(str_replace('_',' ',$e['payment_method'])) ?></td>
<td class="right amount">₱<?= number_format((float)$e['amount'],2) ?></td>
<td class="actions"><a class="text-action" href="<?= Security::e($base) ?>/expenses/edit?id=<?= (int)$e['expense_id'] ?>">Edit</a>
<form method="post" action="<?= Security::e($base) ?>/expenses/delete" onsubmit="return confirm('Void this expense record?');">
<input type="hidden" name="_csrf" value="<?= Security::csrfToken() ?>"><input type="hidden" name="expense_id" value="<?= (int)$e['expense_id'] ?>"><button class="text-action danger" type="submit">Void</button></form></td>
</tr><?php endforeach; ?>
<?php if (!$expenses): ?><tr><td colspan="7" class="empty">No expenses found for the selected filters.</td></tr><?php endif; ?>
</tbody></table></div></div>
