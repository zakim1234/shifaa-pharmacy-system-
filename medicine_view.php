<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('view_medicines');

$m = row('SELECT m.*, c.name AS category, s.name AS supplier, ' . STOCK_COLS . ' FROM medicines m LEFT JOIN categories c ON c.id=m.category_id LEFT JOIN suppliers s ON s.id=m.supplier_id ' . STOCK_JOIN . ' WHERE m.id=? AND m.deleted_at IS NULL', [get_int('id')]);
if (!$m) {
    flash('danger', 'That medicine no longer exists.');
    redirect('medicines.php');
}
$batches = rows('SELECT * FROM medicine_batches WHERE medicine_id=? ORDER BY quantity=0, expiry_date IS NULL, expiry_date', [$m['id']]);
layout_header($m['name'], 'medicines', $m['generic_name'],
    '<a class="btn btn-light" href="medicines.php"><i class="fa-solid fa-arrow-left"></i> All medicines</a>'
    . (can('edit_medicines') ? '<a class="btn btn-primary" href="medicine_form.php?id=' . (int) $m['id'] . '"><i class="fa-solid fa-pen"></i> Edit</a>' : ''));
$details = ['Medicine code' => $m['code'], 'Barcode' => $m['barcode'], 'Category' => $m['category'], 'Manufacturer' => $m['manufacturer'], 'Supplier' => $m['supplier'],
    'Purchase price' => money($m['purchase_price']), 'Selling price' => money($m['selling_price']), 'Sellable stock' => number_format((int) $m['sellable_qty']),
    'Expired stock' => number_format((int) $m['expired_qty']), 'Minimum stock level' => number_format((int) $m['min_stock']), 'Added' => fdatetime($m['created_at'])];
foreach (['Barcode', 'Manufacturer', 'Supplier'] as $k) {
    if (!$details[$k]) {
        unset($details[$k]);
    }
}
?>
<div class="card"><div class="card-head"><h2>Details</h2><?= stock_badge($m) ?></div><div class="card-pad med-detail">
  <?= medicine_picture($m['image'], $m['category'], 'large') ?>
  <div class="flex-fill"><dl class="detail"><?php foreach ($details as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v ?: '—') ?></dd></div><?php endforeach ?></dl>
  <?php if ($m['description']): ?><p class="mt-3 mb-0"><?= nl2br(e($m['description'])) ?></p><?php endif ?></div>
</div></div>
<div class="card"><div class="card-head"><h2>Batches</h2></div><div class="table-responsive"><table class="table">
  <thead><tr><th>Batch number</th><th>Manufactured</th><th>Expiration</th><th class="num">Quantity</th></tr></thead><tbody>
  <?php foreach ($batches as $b): ?><tr><td><?= e($b['batch_number']) ?></td><td><?= e(fdate($b['manufacturing_date'])) ?></td><td><?= $b['quantity'] > 0 ? expiry_badge($b['expiry_date']) : e(fdate($b['expiry_date'])) ?></td><td class="num"><?= number_format((int) $b['quantity']) ?></td></tr><?php endforeach ?>
  <?= $batches ? '' : empty_row(4, 'No stock has been received yet.') ?></tbody></table></div></div>
<?php layout_footer();
