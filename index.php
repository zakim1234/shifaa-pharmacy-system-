<?php
/** Public home page. Every text, menu item and medicine on it is read from the database. */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/site.php';

$search = get_str('q');
$category = get_int('category');
$slug = get_str('page') ?: 'home';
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

site_header($page['title'], $page['slug']);
?>
<article class="card card-pad site-page"><h1><?= e($page['title']) ?></h1><p><?= nl2br(e($page['body'])) ?></p></article>
<?php if ($page['show_medicines']): ?>
<section class="card">
  <div class="card-head"><h2><?= $category ? e(val('SELECT name FROM categories WHERE id=?', [$category]) ?: 'Medicines') : 'Our medicines' ?></h2></div>
  <form class="filters"><input type="hidden" name="page" value="<?= e($slug) ?>"><?php if ($category): ?><input type="hidden" name="category" value="<?= $category ?>"><?php endif ?><input class="form-control" type="search" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Search medicines" aria-label="Search medicines"><button class="btn btn-light">Search</button></form>
  <div class="site-medicines">
    <?php foreach ($list['rows'] as $m): ?>
    <div class="site-medicine"><?= medicine_picture($m['image'], $m['category'], 'large') ?>
      <strong><?= e($m['name']) ?></strong><small><?= e($m['category'] ?? '') ?></small>
      <?php if ($m['description']): ?><p><?= e(mb_strimwidth($m['description'], 0, 120, '…')) ?></p><?php endif ?>
      <div><b><?= e(money($m['selling_price'])) ?></b><?= $m['sellable_qty'] > 0 ? badge('Available', 'green') : badge('Out of stock', 'gray') ?></div></div>
    <?php endforeach ?>
    <?= $list['rows'] ? '' : '<p class="empty-cell">No medicines to show.</p>' ?>
  </div>
  <?php pager($list) ?>
</section>
<?php endif;
site_footer();
