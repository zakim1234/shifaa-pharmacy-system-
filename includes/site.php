<?php
declare(strict_types=1);

/** Layout of the public website: header, horizontal navigation, left sidebar, content area and footer. */

/** Pages visitors may open, in menu order. They are managed in the dashboard under Website Pages. */
function site_pages(): array
{
    return rows('SELECT * FROM site_pages WHERE is_published=1 ORDER BY sort_order, id');
}

function site_header(string $title, string $active = ''): void
{
    $categories = rows('SELECT c.id, c.name, COUNT(m.id) AS medicines FROM categories c JOIN medicines m ON m.category_id=c.id AND m.deleted_at IS NULL GROUP BY c.id, c.name ORDER BY c.name');
    $contact = array_filter(['fa-phone' => setting('phone'), 'fa-envelope' => setting('email'), 'fa-location-dot' => setting('address')]);
    html_head($title);
    ?>
<body class="site">
<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <a href="index.php"><img src="assets/img/logo-transparent.png" width="1053" height="353" alt="<?= e(setting('pharmacy_name')) ?>"></a>
  <div class="site-account">
    <?= theme_button() ?>
    <?php if (current_user()): ?>
    <a class="btn btn-light" href="<?= e(home_url()) ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    <?php else: ?>
    <a class="btn btn-light" href="login.php">Login</a>
    <a class="btn btn-light" href="register.php">Sign up</a>
    <?php endif ?>
  </div>
</header>
<nav class="site-nav" aria-label="Main">
  <?php foreach (site_pages() as $page): ?>
  <a href="index.php?page=<?= e(urlencode($page['slug'])) ?>"<?= $page['slug'] === $active ? ' class="active" aria-current="page"' : '' ?>><?= e($page['title']) ?></a>
  <?php endforeach ?>
</nav>
<div class="site-body">
  <aside class="site-sidebar">
    <section class="card"><div class="card-head"><h2>Medicine categories</h2></div>
      <?php foreach ($categories as $c): ?>
      <a href="index.php?category=<?= (int) $c['id'] ?>"<?= get_int('category') === (int) $c['id'] ? ' class="active"' : '' ?>><i class="fa-solid <?= category_icon($c['name']) ?>"></i><span><?= e($c['name']) ?></span><b><?= (int) $c['medicines'] ?></b></a>
      <?php endforeach ?>
      <?= $categories ? '' : '<p class="text-secondary p-3 m-0">No medicines yet.</p>' ?>
    </section>
    <?php if ($contact): ?>
    <section class="card"><div class="card-head"><h2>Contact</h2></div>
      <?php foreach ($contact as $icon => $text): ?><p><i class="fa-solid <?= $icon ?>"></i><span><?= e($text) ?></span></p><?php endforeach ?>
    </section>
    <?php endif ?>
  </aside>
  <main id="main" class="site-content">
    <?php show_flash() ?>
<?php
}

function site_footer(): void
{
    ?>
  </main>
</div>
<footer class="site-footer">&copy; <?= date('Y') ?> <?= e(setting('pharmacy_name')) ?><?= setting('slogan') !== '' ? '. ' . e(setting('slogan')) : '' ?></footer>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body></html>
<?php
}
