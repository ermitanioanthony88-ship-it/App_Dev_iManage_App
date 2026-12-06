<?php use App\Core\Security; use App\Core\Env; ?>
<section class="auth-card">
<h1>Registration is closed</h1>
<p class="muted">An administrator account already exists. Ask your property administrator to create additional staff accounts.</p>
<a class="btn primary full" href="<?= Security::e(rtrim(Env::get('APP_URL',''), '/')) ?>/login">Go to login</a>
</section>
