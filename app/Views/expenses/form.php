<?php use App\Core\Security; use App\Core\Env; $base=rtrim(Env::get('APP_URL',''), '/'); $expense=$expense ?? []; ?>
<section class="page-heading"><div><p class="eyebrow">FINANCE</p><h1><?= isset($expense['expense_id']) ? 'Edit expense' : 'Record an expense' ?></h1><p class="muted">Enter the details of the property's operating cost.</p></div></section>
<div class="panel form-panel">
<form method="post" class="stack" action="<?= Security::e($base) ?><?= isset($expense['expense_id']) ? '/expenses/edit?id='.(int)$expense['expense_id'] : '/expenses/create' ?>">
<input type="hidden" name="_csrf" value="<?= Security::csrfToken() ?>">
<div class="form-grid">
<label>Expense title *<input name="expense_title" required maxlength="150" value="<?= Security::e($expense['expense_title'] ?? '') ?>" placeholder="e.g. Monthly electricity bill"><?= field_error('expense_title', $fieldErrors) ?></label>
<label>Category *<select name="category_id" required><option value="">Select category</option><?php foreach ($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= (string)($expense['category_id'] ?? '')===(string)$c['category_id']?'selected':'' ?>><?= Security::e($c['category_name']) ?></option><?php endforeach; ?></select><?= field_error('category_id', $fieldErrors) ?></label>
<label>Amount (PHP) *<input type="number" name="amount" min="0.01" step="0.01" required value="<?= Security::e((string)($expense['amount'] ?? '')) ?>" placeholder="0.00"><?= field_error('amount', $fieldErrors) ?></label>
<label>Expense date *<input type="date" name="expense_date" required value="<?= Security::e($expense['expense_date'] ?? date('Y-m-d')) ?>"><?= field_error('expense_date', $fieldErrors) ?></label>
<label>Vendor / Payee<input name="vendor" maxlength="150" value="<?= Security::e($expense['vendor'] ?? '') ?>" placeholder="Supplier or recipient"></label>
<label>Payment method<select name="payment_method"><?php foreach (['CASH','BANK_TRANSFER','CREDIT_CARD','DEBIT_CARD','GCASH','MAYA','OTHER'] as $method): ?><option value="<?= $method ?>" <?= ($expense['payment_method'] ?? 'CASH')===$method?'selected':'' ?>><?= Security::e(str_replace('_',' ',$method)) ?></option><?php endforeach; ?></select><?= field_error('payment_method', $fieldErrors) ?></label>
<label>Reference number<input name="reference_number" maxlength="100" value="<?= Security::e($expense['reference_number'] ?? '') ?>"></label>
</div>
<label>Description<textarea name="description" rows="4"><?= Security::e($expense['description'] ?? '') ?></textarea></label>
<div class="button-row"><button class="btn primary" type="submit">Save expense</button><a class="btn ghost" href="<?= Security::e($base) ?>/expenses">Cancel</a></div>
</form></div>
