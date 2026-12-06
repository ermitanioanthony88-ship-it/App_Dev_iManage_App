<?php use App\Core\Security; use App\Core\Env; $base=rtrim(Env::get('APP_URL',''), '/'); ?>
<section class="page-heading"><div><p class="eyebrow">FINANCE</p><h1>Expense categories</h1><p class="muted">Organize spending into categories for reporting.</p></div></section>
<div class="panel">
<h2>Add a category</h2>
<form method="post" class="inline-form" action="<?= Security::e($base) ?>/categories">
<input type="hidden" name="_csrf" value="<?= Security::csrfToken() ?>"><input type="hidden" name="action" value="create">
<label class="grow">Category name<input name="category_name" required maxlength="100" placeholder="e.g. Utilities"></label>
<label class="grow">Description<input name="description" maxlength="255" placeholder="Optional description"></label>
<button class="btn primary" type="submit">Add category</button>
</form>
</div>
<div class="panel">
<div class="panel-title"><h2>Categories</h2><span class="muted"><?= count($categories) ?> total</span></div>
<div class="table-wrap"><table><thead><tr><th>Category</th><th>Description</th><th>Expenses</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($categories as $category): ?>
<tr>
<td><strong><?= Security::e($category['category_name']) ?></strong></td><td><?= Security::e($category['description']) ?></td>
<td><?= (int)$category['expense_count'] ?></td><td><span class="pill <?= $category['is_active'] ? 'green' : 'gray' ?>"><?= $category['is_active'] ? 'Active' : 'Inactive' ?></span></td>
<td class="actions">
<details><summary class="text-action">Edit</summary>
<form method="post" class="edit-pop" action="<?= Security::e($base) ?>/categories">
<input type="hidden" name="_csrf" value="<?= Security::csrfToken() ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="category_id" value="<?= (int)$category['category_id'] ?>">
<label>Name<input name="category_name" required value="<?= Security::e($category['category_name']) ?>"></label>
<label>Description<input name="description" value="<?= Security::e($category['description']) ?>"></label>
<label class="check"><input type="checkbox" name="is_active" <?= $category['is_active'] ? 'checked' : '' ?>> Active</label>
<button class="btn small primary">Save</button></form></details>
<form method="post" action="<?= Security::e($base) ?>/categories" onsubmit="return confirm('Delete this category? Categories in use cannot be deleted.');">
<input type="hidden" name="_csrf" value="<?= Security::csrfToken() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= (int)$category['category_id'] ?>">
<button class="text-action danger" type="submit">Delete</button></form>
</td></tr>
<?php endforeach; ?>
<?php if (!$categories): ?><tr><td colspan="5" class="empty">No categories yet. Add your first category above.</td></tr><?php endif; ?>
</tbody></table></div></div>
