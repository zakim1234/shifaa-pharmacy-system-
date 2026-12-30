<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('view_medicines', 'add_medicines');
if (!can('view_medicines')) {
    redirect('medicine_form.php');
}

if (is_post()) {
    run_actions(['delete' => function () {
        demand('delete_medicines');
        $m = row('SELECT * FROM medicines WHERE id=? AND deleted_at IS NULL', [in_id('id')]) ?? throw new UserError('That medicine no longer exists.');
        // Kept as a hidden record because past invoices and stock history point to it.
        q("UPDATE medicines SET deleted_at=NOW(), code=CONCAT(LEFT(code,45),'#',id), barcode=NULL, image=NULL WHERE id=?", [$m['id']]);
        delete_picture($m['image']);
        log_activity('Medicines', 'Deleted medicine', "{$m['name']} ({$m['code']})");
        return "{$m['name']} was deleted.";
    }]);
}

$statuses = ['ok' => 'In stock', 'low' => 'Low or out of stock', 'out' => 'Out of stock', 'expired' => 'Has expired stock', 'near' => 'Expiring soon'];
$where = [['m.deleted_at IS NULL']];
if (($s = get_str('q')) !== '') {
    $where[] = ['m.name LIKE ? OR m.generic_name LIKE ? OR m.code LIKE ? OR m.barcode LIKE ?', like($s), like($s), like($s), like($s)];
}
if ($cat = get_int('category')) {
    $where[] = ['m.category_id=?', $cat];
}
match (get_str('status')) {
    'ok' => $where[] = ['COALESCE(st.sellable_qty,0) > m.min_stock'],
    'low' => $where[] = ['COALESCE(st.sellable_qty,0) <= m.min_stock'],
    'out' => $where[] = ['COALESCE(st.sellable_qty,0) = 0'],
    'expired' => $where[] = ['st.expired_qty > 0'],
    'near' => $where[] = ['EXISTS (SELECT 1 FROM medicine_batches b WHERE b.medicine_id=m.id AND b.quantity>0 AND b.expiry_date BETWEEN CURDATE() AND CURDATE() + INTERVAL ? DAY)', (int) setting('near_expiry_days')],
    default => null,
};
$p = paged('m.*, c.name AS category, ' . STOCK_COLS, 'medicines m LEFT JOIN categories c ON c.id=m.category_id ' . STOCK_JOIN, $where, 'm.name');

layout_header('Medicine Management', 'medicines', 'Every medicine, its price and its current stock',
    can('add_medicines') ? '<a class="btn btn-primary" href="medicine_form.php"><i class="fa-solid fa-plus"></i> Add medicine</a>' : '');
?>
<div class="card">
  <form class="filters" data-auto-submit>
    <input class="form-control" type="search" name="q" value="<?= e($s) ?>" placeholder="Search name, code or barcode" aria-label="Search medicines">
    <select class="form-select" name="category" aria-label="Category"><?= options(category_options(), $cat, 'All categories') ?></select>
    <select class="form-select" name="status" aria-label="Stock status"><?= options($statuses, get_str('status'), 'Any stock status') ?></select>
    <button class="btn btn-light">Search</button>
  </form>
  <div class="table-responsive"><table class="table">
    <thead><tr><th>Medicine</th><th>Code</th><th>Category</th><th class="num">Price</th><th class="num">Sellable</th><th>Status</th><th>Next expiration</th><th></th></tr></thead><tbody>
    <?php foreach ($p['rows'] as $m): ?>
    <tr>
      <td><div class="med-cell"><?= medicine_picture($m['image'], $m['category']) ?><div><a href="medicine_view.php?id=<?= (int) $m['id'] ?>"><strong><?= e($m['name']) ?></strong></a><small><?= e($m['generic_name']) ?></small></div></div></td>
      <td><?= e($m['code']) ?><small><?= e($m['barcode']) ?></small></td>
      <td><?= e($m['category'] ?? '—') ?></td>
      <td class="num"><?= e(money($m['selling_price'])) ?></td>
      <td class="num"><?= number_format((int) $m['sellable_qty']) ?><?php if ($m['expired_qty'] > 0): ?><small><?= number_format((int) $m['expired_qty']) ?> expired</small><?php endif ?></td>
      <td><?= stock_badge($m) ?></td>
      <td><?= $m['next_expiry'] ? expiry_badge($m['next_expiry']) : e(fdate($m['last_expiry'])) ?></td>
      <td class="row-actions">
        <a class="btn-row" href="medicine_view.php?id=<?= (int) $m['id'] ?>" title="View" aria-label="View <?= e($m['name']) ?>"><i class="fa-solid fa-eye"></i></a>
        <?php if (can('edit_medicines')): ?><a class="btn-row" href="medicine_form.php?id=<?= (int) $m['id'] ?>" title="Edit" aria-label="Edit <?= e($m['name']) ?>"><i class="fa-solid fa-pen"></i></a><?php endif ?>
        <?php if (can('delete_medicines')) { echo action_button('delete', (int) $m['id'], 'Delete', 'fa-trash', "Delete {$m['name']}? " . ($m['total_qty'] > 0 ? "Its {$m['total_qty']} units in stock will no longer be sellable." : 'It will no longer appear in lists or at the till.')); } ?>
      </td>
    </tr>
    <?php endforeach ?>
    <?= $p['rows'] ? '' : empty_row(8, count($where) > 1 ? 'No medicines match these filters.' : 'No medicines yet. Add your first one to start selling.') ?>
    </tbody></table></div>
  <?php pager($p) ?>
</div>
<?php layout_footer();
