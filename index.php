<?php
/** Public home page. Every text, menu item and medicine on it is read from the database. */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/site.php';

$search = get_str('q');
$category = get_int('category');
$slug = get_str('view') ?: 'home';
$page = row('SELECT * FROM site_pages WHERE slug=? AND is_published=1', [$slug]);
if (!$page) {
    http_response_code(404);
    site_header('Page not found');
    echo '<div class="card empty-state"><h1 class="h4">Page not found</h1><p>That page does not exist or is no longer published.</p><a class="btn btn-primary" href="index.php">Go to the home page</a></div>';
    site_footer();
    exit;
}

if ($page['show_medicines']) {
    $where = [['m.deleted_at IS NULL']];
    if ($search !== '') {
        $where[] = ['m.name LIKE ? OR m.generic_name LIKE ?', like($search), like($search)];
    }
    if ($category) {
        $where[] = ['m.category_id=?', $category];
    }
    $list = paged('m.id, m.name, m.description, m.selling_price, m.image, c.name AS category, ' . STOCK_COLS, 'medicines m LEFT JOIN categories c ON c.id=m.category_id ' . STOCK_JOIN, $where, 'm.name', 12);
}

$content = page_sections($page['body']);
$landing = $slug === 'home' && !$category && $search === '' && get_int('page') < 2;

site_header($page['title'], $page['slug']);
?>
<?php if ($landing): ?>
<section class="site-hero">
  <div><h1><?= e(setting('slogan') ?: setting('pharmacy_name')) ?></h1><p><?= nl2br(e($content['lead'])) ?></p>
    <a class="site-btn" href="#medicines"><i class="fa-solid fa-pills"></i> Browse medicines</a></div>
  <div class="site-hero-art" aria-hidden="true"><i class="fa-solid fa-prescription-bottle-medical"></i><i class="fa-solid fa-capsules"></i><i class="fa-solid fa-tablets"></i><i class="fa-solid fa-heart-pulse"></i></div>
</section>
<div class="site-links">
  <?php foreach (site_pages() as $other): if ($other['slug'] === 'home') { continue; } ?>
  <a href="<?= e(page_url($other['slug'])) ?>"><i class="fa-solid <?= page_icon($other['slug']) ?>"></i><span><strong><?= e($other['title']) ?></strong><small><?= e(mb_strimwidth(preg_split('/(?<=[.!?])\s+/', page_sections($other['body'])['lead'])[0], 0, 130, '…')) ?></small></span></a>
  <?php endforeach ?>
</div>
<?php if ($content['sections']) { show_section(array_shift($content['sections'])); } ?>
<?php elseif ($slug !== 'home'): ?>
<header class="site-hero site-title"><i class="fa-solid <?= page_icon($slug) ?>"></i><div><h1><?= e($page['title']) ?></h1><p><?= nl2br(e($content['lead'])) ?></p></div></header>
<?php if ($slug === 'contact' && site_contact()): ?>
<div class="site-links">
  <?php foreach (site_contact() as $icon => $text): ?><div><i class="fa-solid <?= $icon ?>"></i><span><strong><?= ['fa-phone' => 'Phone', 'fa-envelope' => 'Email', 'fa-location-dot' => 'Address'][$icon] ?></strong><small><?= e($text) ?></small></span></div><?php endforeach ?>
</div>
<?php elseif ($slug === 'contact' && !empty(current_user()['is_admin'])): ?>
<div class="alert alert-warning">Visitors cannot see a phone number, email or address yet. <a href="settings.php">Add them in Settings</a>. Only administrators see this message.</div>
<?php endif ?>
<?php endif ?>
<?php if ($page['show_medicines']): ?>
<section class="card" id="medicines">
  <div class="card-head"><h2><?= $category ? e(val('SELECT name FROM categories WHERE id=?', [$category]) ?: 'Medicines') : 'Our medicines' ?></h2></div>
  <form class="filters"><?php if ($slug !== 'home'): ?><input type="hidden" name="view" value="<?= e($slug) ?>"><?php endif ?><?php if ($category): ?><input type="hidden" name="category" value="<?= $category ?>"><?php endif ?><input class="form-control" type="search" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Search medicines" aria-label="Search medicines"><button class="btn btn-light">Search</button></form>
  <div class="site-medicines">
    <?php foreach ($list['rows'] as $m): ?>
    <article class="site-medicine">
      <div class="site-medicine-top"><?= medicine_picture($m['image'], $m['category']) ?><?= $m['sellable_qty'] > 0 ? badge('Available', 'green', 'fa-circle-check') : badge('Out of stock', 'gray') ?></div>
      <div class="site-medicine-info"><small><?= e($m['category'] ?? '') ?></small><h3><?= e($m['name']) ?></h3>
        <?php if ($m['description']): ?><p><?= e(mb_strimwidth($m['description'], 0, 120, '…')) ?></p><?php endif ?>
        <b><?= e(money($m['selling_price'])) ?></b></div>
    </article>
    <?php endforeach ?>
    <?= $list['rows'] ? '' : '<p class="empty-cell">No medicines to show.</p>' ?>
  </div>
  <?php pager($list) ?>
</section>
<?php endif;
if ($landing || $slug !== 'home') {
    array_map(show_section(...), $content['sections']);
}
site_footer();
