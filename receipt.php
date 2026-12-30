<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('view_sales_history', 'print_receipts');

$sale = row('SELECT s.*, u.full_name FROM sales s JOIN users u ON u.id=s.user_id WHERE s.id=?', [get_int('id')]);
// Someone who may only print receipts sees their own sales, not everyone's.
if (!$sale || (!can('view_sales_history') && (int) $sale['user_id'] !== (int) current_user()['id'])) {
    flash('danger', 'That invoice was not found.');
    redirect(home_url());
}
$items = rows('SELECT medicine_name, unit_price, SUM(quantity) AS qty, SUM(line_total) AS total FROM sale_items WHERE sale_id=? GROUP BY medicine_id, medicine_name, unit_price ORDER BY MIN(id)', [$sale['id']]);
$print = can('print_receipts');
html_head('Invoice ' . $sale['invoice_no'], false);
?>
<body<?= $print && get_str('print') ? ' data-autoprint' : '' ?><?= $print ? '' : ' class="no-print"' ?>>
<div class="doc-bar"><a class="btn btn-light" href="<?= can('view_sales_history') ? 'sales.php' : 'pos.php' ?>"><i class="fa-solid fa-arrow-left"></i> Back</a><?php if ($print): ?><button class="btn btn-primary" data-print><i class="fa-solid fa-print"></i> Print receipt</button><?php endif ?></div>
<article class="doc receipt">
  <header><img src="assets/img/logo.png" alt=""><h1><?= e(setting('pharmacy_name')) ?></h1><div><?= e(setting('slogan')) ?></div>
    <?php foreach (['address', 'phone', 'email'] as $k): if (setting($k) !== ''): ?><div><?= e(setting($k)) ?></div><?php endif; endforeach ?></header>
  <div class="rule"></div>
  <table><tr><td>Invoice</td><td class="num"><?= e($sale['invoice_no']) ?></td></tr><tr><td>Date</td><td class="num"><?= e(fdatetime($sale['created_at'])) ?></td></tr>
    <tr><td>Customer</td><td class="text-end"><?= e($sale['customer_name'] ?: 'Walk-in customer') ?></td></tr><?php if ($sale['customer_phone']): ?><tr><td>Phone</td><td class="num"><?= e($sale['customer_phone']) ?></td></tr><?php endif ?><tr><td>Served by</td><td class="text-end"><?= e($sale['full_name']) ?></td></tr></table>
  <div class="rule"></div>
  <table><thead><tr><th>Medicine</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead><tbody>
    <?php foreach ($items as $i): ?><tr><td><?= e($i['medicine_name']) ?></td><td class="num"><?= (int) $i['qty'] ?></td><td class="num">&nbsp;<?= e(money($i['unit_price'])) ?></td><td class="num">&nbsp;<?= e(money($i['total'])) ?></td></tr><?php endforeach ?></tbody></table>
  <div class="rule"></div>
  <table><tr><td>Subtotal</td><td class="num"><?= e(money($sale['subtotal'])) ?></td></tr><tr><td>Discount</td><td class="num"><?= e(money($sale['discount'])) ?></td></tr>
    <tr class="fs-6 fw-bold"><td>Total</td><td class="num"><?= e(money($sale['total'])) ?></td></tr><tr><td>Paid (<?= e($sale['payment_method']) ?>)</td><td class="num"><?= e(money($sale['amount_paid'])) ?></td></tr>
    <?php if ($sale['payment_reference']): ?><tr><td>Reference</td><td class="num"><?= e($sale['payment_reference']) ?></td></tr><?php endif ?><?php if ($sale['change_due'] > 0): ?><tr><td>Change</td><td class="num"><?= e(money($sale['change_due'])) ?></td></tr><?php endif ?></table>
  <div class="rule"></div>
  <p class="text-center mb-0"><?= e(setting('receipt_footer')) ?></p>
</article>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body></html>
