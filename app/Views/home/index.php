<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="description" content="A calmer way to manage your hotel, inn, boarding house, or rental stay.">
  <title><?= e(\App\Core\Env::get('APP_NAME','iManage')) ?> · Manage every stay</title>
  <link rel="stylesheet" href="<?= url('assets/app.css?v=20261215-5') ?>">
</head>
<body class="home-page">
  <a class="skip-link" href="#mainContent">Skip to main content</a>
  <div class="home-room-backdrop" aria-hidden="true"></div>
  <header class="home-nav">
    <a class="home-brand" href="<?= url('/') ?>" aria-label="iManage home">
      <img src="<?= url('assets/images/logo/iManage_logo.jpg') ?>" alt="">
      <span>iManage<small>PROPERTY MANAGER</small></span>
    </a>
    <nav aria-label="Main navigation">
      <a class="home-nav-signin" href="<?= url('/login') ?>">Sign in</a>
    </nav>
  </header>

  <main class="home-main" id="mainContent" tabindex="-1">
    <section class="home-hero" aria-labelledby="homeTitle">
      <div class="home-hero-copy">
        <span class="home-kicker"><span aria-hidden="true"></span> HOSPITALITY, MADE SIMPLER</span>
        <h1 id="homeTitle">Make every stay feel <em>well managed.</em></h1>
        <p>Keep rooms, guest details, reservations, and daily work together in one clear workspace, made for independent stays and busy front desks.</p>
        <div class="home-hero-actions">
          <a class="btn primary home-primary-cta" href="<?= url('/register') ?>">Set up your property <span aria-hidden="true">→</span></a>
        </div>
        <p class="home-audience">For hotels, inns, boarding houses, beach stays, and reception teams.</p>
      </div>
      <aside class="home-welcome-card" aria-label="What you can manage with iManage">
        <span class="home-card-label"><span aria-hidden="true"></span> YOUR PROPERTY, IN SYNC</span>
        <h2>One calm place to run the day.</h2>
        <p>Get the essentials in order, then give your team a clear view of what needs attention.</p>
        <ul>
          <li><span aria-hidden="true">01</span> Rooms and availability</li>
          <li><span aria-hidden="true">02</span> Guests and reservations</li>
          <li><span aria-hidden="true">03</span> Housekeeping and maintenance</li>
        </ul>
      </aside>
      <div class="home-quick-strip" aria-label="Property workflows">
        <div><span>01</span><strong>Room readiness</strong><small>See what is available</small></div>
        <div><span>02</span><strong>Guest stays</strong><small>Keep bookings in view</small></div>
        <div><span>03</span><strong>Daily operations</strong><small>Coordinate team tasks</small></div>
      </div>
    </section>
  </main>
  <script src="<?= url('assets/app.js?v=20261215-3') ?>"></script>
</body>
</html>
