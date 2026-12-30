<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('view_stock', 'add_stock', 'view_stock_history');

if (is_post()) {
    run_actions([
        'receive' => function () {
            demand('add_stock');
            $medicine = in_id('medicine_id') ?? throw new UserError('Choose a medicine.');
            $qty = in_int('quantity', 'Quantity', 1);
            $cost = from_cents(to_cents($_POST['unit_cost'] ?? '', 'Purchase Price'));
            transaction(function () use ($medicine, $qty, $cost) {
                receive_stock($medicine, in_text('batch_number', 'Batch Number', 80, true), in_date('manufacturing_date', 'Manufacturing Date'), in_date('expiry_date', 'Expiration Date'),
                    $qty, $cost, valid_supplier(in_id('supplier_id')), 'Stock received', in_text('reference', 'Supplier invoice', 80));
                q('UPDATE medicines SET purchase_price=? WHERE id=?', [$cost, $medicine]);
            });
            log_activity('Stock', 'Received stock', val('SELECT name FROM medicines WHERE id=?', [$medicine]) . ": +$qty");
            return "$qty units received.";
        },
        'issue' => function () {
            demand('update_stock');
            $batch = in_id('batch_id') ?? throw new UserError('Choose a batch.');
            $qty = in_int('quantity', 'Quantity', 1);
            $reason = in_choice('reason', 'Reason', STOCK_OUT_REASONS);
            $note = in_text('note', 'Note', 150);
            transaction(fn() => move_stock($batch, -$qty, 'out', $reason . ($note !== '' ? ": $note" : '')));
            log_activity('Stock', 'Recorded outgoing stock', val('SELECT m.name FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE b.id=?', [$batch]) . ": -$qty, $reason");
            return "$qty units removed from stock.";
        },
        'adjust' => function () {
            demand('update_stock');
            $batch = in_id('id') ?? throw new UserError('Choose a batch.');
            $counted = in_int('counted', 'Counted quantity');
            $reason = in_text('reason', 'Reason', 200, true);
            $change = transaction(function () use ($batch, $counted, $reason) {
                $now = val('SELECT quantity FROM medicine_batches WHERE id=? FOR UPDATE', [$batch]);
                if ($now === false) {
                    throw new UserError('That batch no longer exists.');
                }
                if ($counted === (int) $now) {
                    throw new UserError("The counted quantity matches the system ($now), so there is nothing to adjust.");
                }
                move_stock($batch, $counted - $now, 'adjustment', $reason);
                return $counted - $now;
            });
            log_activity('Stock', 'Adjusted stock', val('SELECT m.name FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE b.id=?', [$batch]) . sprintf(': %+d, %s', $change, $reason));
            return sprintf('Stock adjusted by %+d.', $change);
        },
        'edit_batch' => function () {
            demand('update_stock');
            $b = row('SELECT b.*, m.name, c.requires_expiry FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id LEFT JOIN categories c ON c.id=m.category_id WHERE b.id=?', [in_id('id')]) ?? throw new UserError('That batch no longer exists.');
            $no = in_text('batch_number', 'Batch Number', 80, true);
            $mfg = in_date('manufacturing_date', 'Manufacturing Date');
            $exp = in_date('expiry_date', 'Expiration Date');
            check_batch_dates($mfg, $exp, (bool) ($b['requires_expiry'] ?? true));
            q('UPDATE medicine_batches SET batch_number=?, manufacturing_date=?, expiry_date=? WHERE id=?', [$no, $mfg, $exp, $b['id']]);
            log_activity('Stock', 'Corrected batch', "{$b['name']}: {$b['batch_number']} (" . fdate($b['expiry_date']) . ") to $no (" . fdate($exp) . ')');
            return "Batch $no was updated.";
        },
    ]);
}

$tabs = array_filter(['batches' => can('view_stock') ? 'Stock by batch' : null, 'history' => can('view_stock_history') ? 'Movement history' : null]);
$tab = isset($tabs[get_str('tab')]) ? get_str('tab') : array_key_first($tabs);
$canUpdate = can('update_stock') && can('view_stock');
$types = ['in' => 'Incoming', 'out' => 'Outgoing', 'sale' => 'Sale', 'adjustment' => 'Adjustment'];
$s = get_str('q');

layout_header('Stock Management', 'stock', 'Receive, issue and count stock batch by batch',
    ($canUpdate ? modal_button('issueModal', 'Record outgoing', 'fa-arrow-up-from-bracket', [], 'btn btn-light') : '') . (can('add_stock') ? modal_button('receiveModal', 'Receive stock', 'fa-plus') : ''));
?>
<?php if (count($tabs) > 1): ?><nav class="tabs" aria-label="Stock views"><?php foreach ($tabs as $k => $label): ?><a href="stock.php?tab=<?= $k ?>"<?= $k === $tab ? ' class="active" aria-current="page"' : '' ?>><?= $label ?></a><?php endforeach ?></nav><?php endif ?>
<?php if ($tab === 'batches'):
    $where = [['m.deleted_at IS NULL']];
    if ($s !== '') {
        $where[] = ['m.name LIKE ? OR m.code LIKE ? OR m.barcode LIKE ? OR b.batch_number LIKE ?', like($s), like($s), like($s), like($s)];
    }
    $status = get_str('status');
    match ($status) {
        'expired' => $where[] = ['b.expiry_date < CURDATE() AND b.quantity > 0'],
        'near' => $where[] = ['b.quantity > 0 AND b.expiry_date BETWEEN CURDATE() AND CURDATE() + INTERVAL ? DAY', (int) setting('near_expiry_days')],
        'empty' => $where[] = ['b.quantity = 0'],
        default => $where[] = ['b.quantity > 0'],
    };
    $p = paged('b.*, m.name, m.code', 'medicine_batches b JOIN medicines m ON m.id=b.medicine_id', $where, 'm.name, b.expiry_date IS NULL, b.expiry_date'); ?>
<div class="card">
  <form class="filters" data-auto-submit><input type="hidden" name="tab" value="batches"><input class="form-control" type="search" name="q" value="<?= e($s) ?>" placeholder="Search medicine, barcode or batch" aria-label="Search stock">
    <select class="form-select" name="status" aria-label="Batch status"><?= options(['expired' => 'Expired', 'near' => 'Expiring soon', 'empty' => 'Used up'], $status, 'All batches in stock') ?></select><button class="btn btn-light">Search</button></form>
  <div class="table-responsive"><table class="table"><thead><tr><th>Medicine</th><th>Batch number</th><th>Manufactured</th><th>Expiration</th><th class="num">Quantity</th><th></th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $b): ?>
  <tr><td><strong><?= e($b['name']) ?></strong><small><?= e($b['code']) ?></small></td><td><?= e($b['batch_number']) ?></td><td><?= e(fdate($b['manufacturing_date'])) ?></td><td><?= expiry_badge($b['expiry_date']) ?></td><td class="num"><?= number_format((int) $b['quantity']) ?></td>
    <td class="row-actions"><?php if ($canUpdate) {
        $fill = ['id' => $b['id'], 'medicine' => $b['name'], 'batch_number' => $b['batch_number'], 'batch' => $b['batch_number'], 'current' => $b['quantity'], 'counted' => $b['quantity'], 'manufacturing_date' => $b['manufacturing_date'], 'expiry_date' => $b['expiry_date']];
        echo modal_button('adjustModal', 'Adjust quantity', 'fa-scale-balanced', $fill, 'btn-row', '', true), modal_button('batchModal', 'Correct batch details', 'fa-pen', $fill, 'btn-row', '', true);
    } ?></td></tr>
  <?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(6, $s !== '' || $status !== '' ? 'No batches match these filters.' : 'No stock yet. Receive stock to get started.') ?></tbody></table></div>
  <?php pager($p) ?>
</div>
<?php elseif ($tab === 'history'):
    $where = [];
    if ($s !== '') {
        $where[] = ['m.name LIKE ? OR b.batch_number LIKE ? OR v.reference LIKE ?', like($s), like($s), like($s)];
    }
    if (isset($types[get_str('type')])) {
        $where[] = ['v.type=?', get_str('type')];
    }
    foreach (['from' => '>=', 'to' => '<'] as $k => $op) {
        if (is_date(get_str($k))) {
            $where[] = ["v.created_at $op ? + INTERVAL " . ($k === 'to' ? 1 : 0) . ' DAY', get_str($k)];
        }
    }
    $p = paged('v.*, m.name, b.batch_number, u.full_name', 'stock_movements v JOIN medicines m ON m.id=v.medicine_id JOIN medicine_batches b ON b.id=v.batch_id LEFT JOIN users u ON u.id=v.user_id', $where, 'v.id DESC', 30);
    $tones = ['in' => 'green', 'out' => 'orange', 'sale' => 'blue', 'adjustment' => 'gray']; ?>
<div class="card">
  <form class="filters" data-auto-submit><input type="hidden" name="tab" value="history"><input class="form-control" type="search" name="q" value="<?= e($s) ?>" placeholder="Search medicine, batch or reference" aria-label="Search history">
    <select class="form-select" name="type" aria-label="Movement type"><?= options($types, get_str('type'), 'All movements') ?></select>
    <label>From <input class="form-control" type="date" name="from" value="<?= e(get_str('from')) ?>"></label><label>To <input class="form-control" type="date" name="to" value="<?= e(get_str('to')) ?>"></label><button class="btn btn-light">Search</button></form>
  <div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Medicine</th><th>Batch</th><th>Movement</th><th class="num">Change</th><th class="num">Balance</th><th>Reason</th><th>Staff</th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $r): ?>
  <tr><td><?= e(fdatetime($r['created_at'])) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['batch_number']) ?></td><td><?= badge($types[$r['type']], $tones[$r['type']]) ?></td><td class="num"><?= sprintf('%+d', $r['quantity_change']) ?></td><td class="num"><?= number_format((int) $r['balance_after']) ?></td><td><?= e($r['reason'] ?: '—') ?><small><?= e($r['reference']) ?></small></td><td><?= e($r['full_name'] ?? '—') ?></td></tr>
  <?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(8, 'No stock movements to show.') ?></tbody></table></div>
  <?php pager($p) ?>
</div>
<?php else: ?>
<div class="card empty-state"><i class="fa-solid fa-boxes-stacked"></i><h2>Receive stock</h2><p>Use the button above to record incoming medicines.</p></div>
<?php endif ?>
<?php
if (can('add_stock')) {
    form_modal('receiveModal', 'Receive stock', 'receive', select_field('medicine_id', 'Medicine', medicine_options(), '', 'Choose a medicine', 'required', 'col-12')
        . field('batch_number', 'Batch Number', 'required maxlength="80"') . field('quantity', 'Quantity', 'required min="1" step="1"', 'number')
        . field('manufacturing_date', 'Manufacturing Date', 'max="' . date('Y-m-d') . '"', 'date') . field('expiry_date', 'Expiration Date', '', 'date')
        . field('unit_cost', 'Purchase Price per unit (' . setting('currency') . ')', 'required min="0" step="0.01"', 'number') . select_field('supplier_id', 'Supplier', supplier_options(), '', 'No supplier')
        . field('reference', 'Supplier invoice', 'maxlength="80"', 'text', '', 'col-12'), 'Receive stock');
}
if ($canUpdate) {
    $batches = rows("SELECT b.id, b.medicine_id, b.batch_number, b.quantity, b.expiry_date FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE b.quantity>0 AND m.deleted_at IS NULL ORDER BY b.expiry_date");
    echo json_block('batch-data', array_map(fn($b) => ['id' => $b['id'], 'medicine_id' => $b['medicine_id'], 'label' => "{$b['batch_number']}: {$b['quantity']} units" . ($b['expiry_date'] ? ', expires ' . fdate($b['expiry_date']) : '')], $batches));
    form_modal('issueModal', 'Record outgoing stock', 'issue', select_field('medicine_id', 'Medicine', medicine_options(), '', 'Choose a medicine', 'required data-batches', 'col-12')
        . select_field('batch_id', 'Batch', [], '', 'Choose a batch', 'required', 'col-12') . field('quantity', 'Quantity', 'required min="1" step="1"', 'number')
        . select_field('reason', 'Reason', array_combine(STOCK_OUT_REASONS, STOCK_OUT_REASONS), '', 'Choose a reason', 'required') . field('note', 'Note', 'maxlength="150"', 'text', '', 'col-12'), 'Remove from stock');
    form_modal('adjustModal', 'Adjust quantity', 'adjust', '<input type="hidden" name="medicine"><input type="hidden" name="batch"><input type="hidden" name="current"><div class="col-12"><strong data-text="medicine"></strong><div class="text-secondary">Batch <span data-text="batch"></span>. The system shows <span data-text="current"></span> units.</div></div>'
        . field('counted', 'Counted quantity', 'required min="0" step="1"', 'number', '', 'col-12') . field('reason', 'Reason', 'required maxlength="200" placeholder="For example, monthly stock count"', 'text', '', 'col-12'), 'Save adjustment');
    form_modal('batchModal', 'Correct batch details', 'edit_batch', '<input type="hidden" name="medicine"><input type="hidden" name="batch"><input type="hidden" name="current"><div class="col-12"><strong data-text="medicine"></strong></div>' . field('batch_number', 'Batch Number', 'required maxlength="80"', 'text', '', 'col-12')
        . field('manufacturing_date', 'Manufacturing Date', 'max="' . date('Y-m-d') . '"', 'date') . field('expiry_date', 'Expiration Date', '', 'date'));
}
layout_footer();
