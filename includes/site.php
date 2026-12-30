<?php
declare(strict_types=1);

/** Layout of the public website: header, horizontal navigation, left sidebar, content area and footer. */

/** Pages visitors may open, in menu order. They are managed in the dashboard under Website Pages. */
function site_pages(): array
{
    return rows('SELECT * FROM site_pages WHERE is_published=1 ORDER BY sort_order, id');
}

const PAGE_ICONS = ['home' => 'fa-house', 'services' => 'fa-flask-vial', 'about' => 'fa-shield-heart', 'contact' => 'fa-phone'];
function page_icon(string $slug): string { return PAGE_ICONS[$slug] ?? 'fa-file-lines'; }
function page_url(string $slug): string { return $slug === 'home' ? 'index.php' : 'index.php?view=' . urlencode($slug); }

/** Phone, email and address from Settings; empty ones are left out. */
function site_contact(): array
{
    return array_filter(['fa-phone' => setting('phone'), 'fa-envelope' => setting('email'), 'fa-location-dot' => setting('address')]);
}

function site_header(string $title, string $active = ''): void
{
    $categories = rows('SELECT c.id, c.name, COUNT(m.id) AS medicines FROM categories c JOIN medicines m ON m.category_id=c.id AND m.deleted_at IS NULL GROUP BY c.id, c.name ORDER BY c.name');
    $contact = site_contact();
    $pages = site_pages();
    html_head($title);
    ?>
<body class="site">
<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <a href="index.php"><img src="assets/img/logo-transparent.png" width="1053" height="353" alt="<?= e(setting('pharmacy_name')) ?>"></a>
  <div class="site-account">
    <?= theme_button() ?>
    <?php if (current_user()): ?>
    <a class="site-btn" href="<?= e(home_url()) ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    <?php else: ?>
    <a class="site-btn ghost" href="login.php">Login</a>
    <a class="site-btn" href="register.php">Sign up</a>
    <?php endif ?>
  </div>
</header>
<nav class="site-nav" aria-label="Main">
  <?php foreach ($pages as $page): ?>
  <a href="<?= e(page_url($page['slug'])) ?>"<?= $page['slug'] === $active ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid <?= page_icon($page['slug']) ?>"></i><?= e($page['title']) ?></a>
  <?php endforeach ?>
</nav>
<div class="site-body">
  <aside class="site-sidebar">
    <section class="card"><div class="card-head"><h2>Medicine categories</h2></div>
      <a href="index.php#medicines"<?= $active === 'home' && !get_int('category') ? ' class="active"' : '' ?>><i class="fa-solid fa-table-cells-large"></i><span>All medicines</span><b><?= array_sum(array_column($categories, 'medicines')) ?></b></a>
      <?php foreach ($categories as $c): ?>
      <a href="index.php?category=<?= (int) $c['id'] ?>#medicines"<?= get_int('category') === (int) $c['id'] ? ' class="active"' : '' ?>><i class="fa-solid <?= category_icon($c['name']) ?>"></i><span><?= e($c['name']) ?></span><b><?= (int) $c['medicines'] ?></b></a>
      <?php endforeach ?>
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
<footer class="site-footer">
  <div class="site-footer-cols">
    <div><img src="assets/img/logo-transparent.png" width="1053" height="353" alt=""></div>
    <nav aria-label="Footer"><h2>Pages</h2><?php foreach (site_pages() as $page): ?><a href="<?= e(page_url($page['slug'])) ?>"><?= e($page['title']) ?></a><?php endforeach ?></nav>
    <nav aria-label="Account"><h2>Staff</h2><?php if (current_user()): ?><a href="<?= e(home_url()) ?>">Dashboard</a><?php else: ?><a href="login.php">Login</a><a href="register.php">Sign up</a><?php endif ?></nav>
    <?php if (site_contact()): ?><div><h2>Contact</h2><?php foreach (site_contact() as $icon => $text): ?><p><i class="fa-solid <?= $icon ?>"></i> <?= e($text) ?></p><?php endforeach ?></div><?php endif ?>
  </div>
  <div class="site-copyright">&copy; <?= date('Y') ?> <?= e(setting('pharmacy_name')) ?></div>
</footer>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body></html>
<?php
}
