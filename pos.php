<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/sales.php';
require_permission('access_pos');
$sell = can('create_sales');
layout_header('Sales & POS', 'pos', 'Search or scan, then take payment');
echo json_block('pos-config', ['csrf' => csrf_token(), 'currency' => setting('currency'), 'user' => current_user()['id'], 'canPrint' => can('print_receipts'), 'canSell' => $sell]);
?>
<div class="pos">
  <section class="card" aria-label="Medicines">
    <div class="pos-search"><i class="fa-solid fa-barcode"></i><input class="form-control" id="posSearch" type="search" placeholder="Scan a barcode or type a medicine name" aria-label="Scan a barcode or type a medicine name" autocomplete="off" autofocus></div>
    <div class="pos-grid" id="posGrid" aria-live="polite"></div>
  </section>
  <section class="card cart" aria-label="Current sale">
    <div class="card-head"><h2>Current sale</h2><button type="button" class="btn-link-sm" id="clearCart">Clear</button></div>
    <div class="cart-lines" id="cartLines"></div>
    <form class="card-pad" id="checkout" novalidate>
      <div class="row g-2 mb-3">
        <div class="col-6"><label class="form-label" for="cName">Customer Name</label><input class="form-control" id="cName" name="customer_name" maxlength="120" placeholder="Walk-in"></div>
        <div class="col-6"><label class="form-label" for="cPhone">Customer Phone</label><input class="form-control" id="cPhone" name="customer_phone" type="tel" maxlength="30"></div>
        <div class="col-7"><label class="form-label" for="disc">Discount</label><input class="form-control" id="disc" name="discount" type="number" min="0" step="0.01" placeholder="0"></div>
        <div class="col-5"><label class="form-label" for="discType">Type</label><select class="form-select" id="discType" name="discount_type"><option value="amount">Amount (<?= e(setting('currency')) ?>)</option><option value="percent">Percent (%)</option></select></div>
      </div>
      <dl class="totals mb-3"><dt>Subtotal</dt><dd id="tSub"></dd><dt>Discount</dt><dd id="tDisc"></dd><dt class="grand">Total</dt><dd class="grand" id="tTotal"></dd></dl>
      <input type="hidden" name="payment_method" value="<?= PAYMENT_METHOD ?>">
      <div class="pay mb-3"><i class="fa-solid fa-mobile-screen"></i> <?= PAYMENT_METHOD ?></div>
      <div class="mb-3"><label class="form-label" for="ref">Payment reference</label><input class="form-control" id="ref" name="payment_reference" maxlength="80" placeholder="Transaction number"></div>
      <div class="alert alert-danger py-2" id="posError" role="alert" hidden></div>
      <button class="btn btn-primary w-100 py-2" id="payBtn"<?= $sell ? '' : ' disabled' ?>><?= $sell ? 'Complete sale' : 'You cannot complete sales' ?></button>
    </form>
  </section>
</div>
<div class="modal fade" id="doneModal" tabindex="-1" data-bs-backdrop="static" aria-labelledby="doneTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content"><div class="modal-body text-center p-4">
  <i class="fa-solid fa-circle-check tone-green fs-1 mb-3"></i><h2 class="h5" id="doneTitle">Sale completed</h2><p class="text-secondary mb-1" id="doneInvoice"></p><p class="mb-4">Total <strong id="doneTotal"></strong></p>
  <a class="btn btn-primary w-100 mb-2" id="doneReceipt" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> Print receipt</a><button class="btn btn-light w-100" data-bs-dismiss="modal">New sale</button>
</div></div></div></div>
<?php layout_footer(['assets/js/pos.js']);
