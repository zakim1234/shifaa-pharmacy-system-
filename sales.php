<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/sales.php';
require_permission('view_sales_history');

if (is_post()) {
    run_actions(['save' => update_sale(...), 'delete' => delete_sale(...)]);
}

$where = [];
if (($s = get_str('q')) !== '') {
    $where[] = ['s.invoice_no LIKE ? OR s.customer_name LIKE ? OR s.customer_phone LIKE ?', like($s), like($s), like($s)];
}
if ($staff = get_int('staff')) {
    $where[] = ['s.user_id=?', $staff];
}
if (is_date(get_str('from'))) {
    $where[] = ['s.created_at >= ?', get_str('from')];
}
if (is_date(get_str('to'))) {
    $where[] = ['s.created_at < ? + INTERVAL 1 DAY', get_str('to')];
}
$p = paged('s.*, u.full_name, (SELECT SUM(i.quantity) FROM sale_items i WHERE i.sale_id=s.id) AS units', 'sales s JOIN users u ON u.id=s.user_id', $where, 's.id DESC');
$sellers = array_column(rows('SELECT DISTINCT u.id, u.full_name FROM sales s JOIN users u ON u.id=s.user_id ORDER BY u.full_name'), 'full_name', 'id');
layout_header('Sales History', 'sales', 'Every completed sale and its invoice', can('access_pos') ? '<a class="btn btn-primary" href="pos.php"><i class="fa-solid fa-plus"></i> New sale</a>' : '');
?>
<div class="card">
  <form class="filters" data-auto-submit><input class="form-control" type="search" name="q" value="<?= e($s) ?>" placeholder="Search invoice, customer or phone" aria-label="Search sales">
    <select class="form-select" name="staff" aria-label="Staff member"><?= options($sellers, $staff, 'All staff') ?></select>
    <label>From <input class="form-control" type="date" name="from" value="<?= e(get_str('from')) ?>"></label><label>To <input class="form-control" type="date" name="to" value="<?= e(get_str('to')) ?>"></label><button class="btn btn-light">Search</button></form>
  <div class="table-responsive"><table class="table"><thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th class="num">Units</th><th class="num">Discount</th><th class="num">Total</th><th>Payment</th><th>Staff</th><th></th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $r): ?>
  <tr><td><a href="receipt.php?id=<?= (int) $r['id'] ?>"><strong><?= e($r['invoice_no']) ?></strong></a></td><td><?= e(fdatetime($r['created_at'])) ?></td><td><?= e($r['customer_name'] ?: 'Walk-in customer') ?><small><?= e($r['customer_phone']) ?></small></td><td class="num"><?= (int) $r['units'] ?></td><td class="num"><?= e(money($r['discount'])) ?></td><td class="num"><strong><?= e(money($r['total'])) ?></strong></td><td><?= e($r['payment_method']) ?></td><td><?= e($r['full_name']) ?></td>
    <td class="row-actions"><a class="btn-row" href="receipt.php?id=<?= (int) $r['id'] ?>" title="View invoice" aria-label="View <?= e($r['invoice_no']) ?>"><i class="fa-solid fa-eye"></i></a><?php if (is_admin()) {
        echo modal_button('saleModal', 'Edit', 'fa-pen', array_intersect_key($r, array_flip(['id', 'customer_name', 'customer_phone', 'payment_reference'])), 'btn-row', "Edit {$r['invoice_no']}", true), action_button('delete', (int) $r['id'], 'Delete', 'fa-trash', "Delete {$r['invoice_no']}? Its medicines go back into stock and it leaves the sales reports.");
    } ?></td></tr>
  <?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(9, $where ? 'No sales match these filters.' : 'No sales yet.') ?></tbody></table></div>
  <?php pager($p) ?>
</div>
<?php
if (is_admin()) {
    form_modal('saleModal', 'Edit sale', 'save', field('customer_name', 'Customer Name', 'maxlength="120"') . field('customer_phone', 'Customer Phone', 'maxlength="30"', 'tel') . field('payment_reference', 'Payment reference', 'maxlength="80"', 'text', '', 'col-12'));
}
layout_footer();
