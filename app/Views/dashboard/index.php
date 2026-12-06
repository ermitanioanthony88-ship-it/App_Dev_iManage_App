<section class="page-heading">
  <div><p class="eyebrow">OVERVIEW</p><h1>Welcome, <?= \App\Core\Security::e($_SESSION['user_name'] ?? '') ?></h1>
  <p class="muted">Your property management workspace is ready.</p></div>
</section>
<div class="cards">
  <a class="metric-card" href="<?= \App\Core\Security::e(rtrim(\App\Core\Env::get('APP_URL',''), '/')) ?>/categories"><span class="metric-label">EXPENSE CATEGORIES</span><strong>Manage</strong><small>Organize operating costs</small></a>
  <a class="metric-card" href="<?= \App\Core\Security::e(rtrim(\App\Core\Env::get('APP_URL',''), '/')) ?>/expenses"><span class="metric-label">EXPENSE MANAGEMENT</span><strong>Open expenses</strong><small>Record and review expenses</small></a>
</div>
<div class="panel"><h2>Next steps</h2><p class="muted">Create expense categories first, then record your property's operating expenses. Room, reservation, and guest modules can be connected to this MVC foundation next.</p></div>
