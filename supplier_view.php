<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('view_suppliers', 'manage_suppliers');

$s = row('SELECT * FROM suppliers WHERE id=? AND deleted_at IS NULL', [get_int('id')]);
if (!$s) {
    flash('danger', 'That supplier no longer exists.');
    redirect('suppliers.php');
}
$medicines = rows('SELECT m.id, m.name, m.code, m.purchase_price, ' . STOCK_COLS . ' FROM medicines m ' . STOCK_JOIN . ' WHERE m.deleted_at IS NULL AND (m.supplier_id=? OR EXISTS (SELECT 1 FROM stock_movements v WHERE v.medicine_id=m.id AND v.supplier_id=?)) ORDER BY m.name', [$s['id'], $s['id']]);
$p = paged('v.*, m.name, b.batch_number, u.full_name', "stock_movements v JOIN medicines m ON m.id=v.medicine_id JOIN medicine_batches b ON b.id=v.batch_id LEFT JOIN users u ON u.id=v.user_id", [["v.type='in' AND v.supplier_id=?", $s['id']]], 'v.id DESC');
layout_header($s['name'], 'suppliers', $s['company'], '<a class="btn btn-light" href="suppliers.php"><i class="fa-solid fa-arrow-left"></i> All suppliers</a>');
?>
<div class="card card-pad"><dl class="detail"><?php foreach (['Phone' => $s['phone'], 'Email' => $s['email'], 'Address' => $s['address'], 'Supplier since' => fdate($s['created_at'])] as $k => $v): ?><div><dt><?= $k ?></dt><dd><?= e($v ?: '—') ?></dd></div><?php endforeach ?></dl></div>
<div class="card"><div class="card-head"><h2>Supplied medicines</h2></div><div class="table-responsive"><table class="table"><thead><tr><th>Medicine</th><th>Code</th><th class="num">Purchase price</th><th class="num">Sellable stock</th></tr></thead><tbody>
  <?php foreach ($medicines as $m): ?><tr><td><?= e($m['name']) ?></td><td><?= e($m['code']) ?></td><td class="num"><?= e(money($m['purchase_price'])) ?></td><td class="num"><?= number_format((int) $m['sellable_qty']) ?></td></tr><?php endforeach ?>
  <?= $medicines ? '' : empty_row(4, 'No medicines are linked to this supplier.') ?></tbody></table></div></div>
<div class="card"><div class="card-head"><h2>Purchase history</h2></div><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Medicine</th><th>Batch</th><th>Reference</th><th class="num">Quantity</th><th class="num">Unit cost</th><th class="num">Total</th><th>Received by</th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $r): ?><tr><td><?= e(fdatetime($r['created_at'])) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['batch_number']) ?></td><td><?= e($r['reference'] ?: '—') ?></td><td class="num"><?= number_format((int) $r['quantity_change']) ?></td><td class="num"><?= e(money($r['unit_cost'])) ?></td><td class="num"><?= e(money($r['quantity_change'] * $r['unit_cost'])) ?></td><td><?= e($r['full_name'] ?? '—') ?></td></tr><?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(8, 'Nothing has been received from this supplier yet.') ?></tbody></table></div><?php pager($p) ?></div>
<?php layout_footer();
