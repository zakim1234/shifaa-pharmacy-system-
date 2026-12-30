<?php
declare(strict_types=1);

/** Per-medicine stock totals; join as `st`. A batch is sellable through its expiry date. */
const STOCK_JOIN = "LEFT JOIN (SELECT medicine_id, SUM(quantity) AS total_qty,
    SUM(IF(expiry_date IS NULL OR expiry_date >= CURDATE(), quantity, 0)) AS sellable_qty,
    SUM(IF(expiry_date < CURDATE(), quantity, 0)) AS expired_qty,
    MIN(IF(quantity > 0, expiry_date, NULL)) AS next_expiry, MAX(expiry_date) AS last_expiry
    FROM medicine_batches GROUP BY medicine_id) st ON st.medicine_id = m.id";
const STOCK_COLS = 'COALESCE(st.total_qty,0) AS total_qty, COALESCE(st.sellable_qty,0) AS sellable_qty, COALESCE(st.expired_qty,0) AS expired_qty, st.next_expiry, st.last_expiry';

const STOCK_OUT_REASONS = ['Expired, disposed', 'Damaged', 'Returned to supplier', 'Internal use', 'Other'];

/**
 * The only function that changes a batch quantity. It locks the batch, refuses to
 * go below zero and writes the history row. Must run inside transaction().
 */
function move_stock(int $batchId, int $change, string $type, string $reason = '', string $reference = '', ?string $unitCost = null, ?int $supplierId = null): void
{
    $batch = row('SELECT * FROM medicine_batches WHERE id=? FOR UPDATE', [$batchId]) ?? throw new UserError('That batch no longer exists.');
    if ($batch['quantity'] + $change < 0) {
        throw new UserError("Batch {$batch['batch_number']} only has {$batch['quantity']} in stock.");
    }
    q('UPDATE medicine_batches SET quantity = quantity + ? WHERE id=?', [$change, $batchId]);
    $balance = (int) val('SELECT SUM(quantity) FROM medicine_batches WHERE medicine_id=?', [$batch['medicine_id']]);
    q('INSERT INTO stock_movements (medicine_id, batch_id, type, quantity_change, balance_after, unit_cost, supplier_id, reason, reference, user_id) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [$batch['medicine_id'], $batchId, $type, $change, $balance, $unitCost, $supplierId, $reason, $reference, current_user()['id'] ?? null]);
}

/** Receives stock into a new or existing batch. Must run inside transaction(). */
function receive_stock(int $medicineId, string $batchNo, ?string $mfg, ?string $expiry, int $qty, string $cost, ?int $supplierId, string $reason, string $reference = ''): void
{
    // Locking the medicine first keeps two receipts of the same new batch from racing.
    $med = row('SELECT m.*, c.requires_expiry FROM medicines m LEFT JOIN categories c ON c.id=m.category_id WHERE m.id=? AND m.deleted_at IS NULL FOR UPDATE', [$medicineId])
        ?? throw new UserError('Choose a medicine from the list.');
    $batch = row('SELECT * FROM medicine_batches WHERE medicine_id=? AND batch_number=?', [$medicineId, $batchNo]);
    $planned = planned_batch($medicineId);
    if ($planned && (!$batch || $batch['id'] === $planned['id'])) {
        // First delivery: the batch prepared by the medicine form takes the real details.
        $expiry ??= $planned['expiry_date'];
        check_batch_dates($mfg, $expiry, (bool) ($med['requires_expiry'] ?? true));
        q('UPDATE medicine_batches SET batch_number=?, manufacturing_date=?, expiry_date=?, purchase_price=? WHERE id=?', [$batchNo, $mfg, $expiry, $cost, $planned['id']]);
        $batchId = (int) $planned['id'];
    } elseif ($batch) {
        if (($expiry && $expiry !== $batch['expiry_date']) || ($mfg && $batch['manufacturing_date'] && $mfg !== $batch['manufacturing_date'])) {
            throw new UserError("Batch $batchNo is already recorded with expiration date " . fdate($batch['expiry_date']) . '. Use the same dates, or a different batch number.');
        }
        // Blend the cost so profit figures stay right when a batch is bought at two prices.
        $total = $batch['quantity'] + $qty;
        $blended = $total ? round(($batch['quantity'] * $batch['purchase_price'] + $qty * (float) $cost) / $total, 2) : $cost;
        q('UPDATE medicine_batches SET purchase_price=? WHERE id=?', [$blended, $batch['id']]);
        $batchId = (int) $batch['id'];
    } else {
        check_batch_dates($mfg, $expiry, (bool) ($med['requires_expiry'] ?? true));
        q('INSERT INTO medicine_batches (medicine_id, batch_number, manufacturing_date, expiry_date, purchase_price) VALUES (?,?,?,?,?)', [$medicineId, $batchNo, $mfg, $expiry, $cost]);
        $batchId = (int) db()->lastInsertId();
    }
    move_stock($batchId, $qty, 'in', $reason, $reference, $cost, $supplierId);
}

/** A batch that has an expiration date but has never held stock. */
function planned_batch(int $medicineId): ?array
{
    return row('SELECT * FROM medicine_batches b WHERE b.medicine_id=? AND b.quantity=0 AND NOT EXISTS (SELECT 1 FROM stock_movements v WHERE v.batch_id=b.id) ORDER BY b.id DESC LIMIT 1', [$medicineId]);
}

/**
 * The expiration date shown on the medicine form. Dates belong to batches, so it is the date of
 * the one batch in stock, or of the next delivery. With several in stock no single date exists.
 */
function medicine_expiry(int $medicineId): array
{
    $stocked = rows('SELECT * FROM medicine_batches WHERE medicine_id=? AND quantity>0 ORDER BY expiry_date', [$medicineId]);
    $batch = count($stocked) === 1 ? $stocked[0] : planned_batch($medicineId);
    return [
        'batches' => count($stocked),
        'batch' => count($stocked) > 1 ? null : $batch,
        'date' => ($stocked[0] ?? $batch)['expiry_date'] ?? val('SELECT expiry_date FROM medicine_batches WHERE medicine_id=? ORDER BY id DESC LIMIT 1', [$medicineId]) ?: null,
    ];
}

/** Saves the date from the medicine form. Must run inside transaction(). */
function set_medicine_expiry(int $medicineId, ?string $expiry): void
{
    $med = row('SELECT m.code, m.name, m.purchase_price, c.requires_expiry FROM medicines m LEFT JOIN categories c ON c.id=m.category_id WHERE m.id=? FOR UPDATE', [$medicineId]);
    $now = medicine_expiry($medicineId);
    if ($now['batches'] > 1) {
        return; // The form locks the field; each batch is corrected in Stock Management.
    }
    check_batch_dates($now['batch']['manufacturing_date'] ?? null, $expiry, (bool) ($med['requires_expiry'] ?? true));
    if ($expiry === $now['date']) {
        return;
    }
    if ($now['batch']) {
        q('UPDATE medicine_batches SET expiry_date=? WHERE id=?', [$expiry, $now['batch']['id']]);
    } elseif ($expiry) {
        q('INSERT INTO medicine_batches (medicine_id, batch_number, expiry_date, purchase_price) VALUES (?,?,?,?)', [$medicineId, next_batch_number($medicineId, $med['code']), $expiry, $med['purchase_price']]);
    }
    if ($now['date']) {
        log_activity('Stock', 'Changed expiration date', "{$med['name']}: " . fdate($now['date']) . ' to ' . fdate($expiry));
    }
}

function next_batch_number(int $medicineId, string $code): string
{
    $n = (int) val('SELECT COUNT(*) FROM medicine_batches WHERE medicine_id=?', [$medicineId]);
    do {
        $number = $code . '-' . ++$n;
    } while (val('SELECT 1 FROM medicine_batches WHERE medicine_id=? AND batch_number=?', [$medicineId, $number]));
    return $number;
}

/** True when the medicine form may set the quantity: one batch at most, and the right permission. */
function can_set_quantity(int $batches): bool
{
    return $batches === 0 ? can('add_stock', 'update_stock') : $batches === 1 && can('update_stock');
}

/**
 * Saves the quantity from the medicine form. $seen is the quantity the form was showing, so a
 * sale made while it was open is never overwritten. Must run inside transaction().
 */
function set_medicine_quantity(int $medicineId, int $quantity, int $seen): void
{
    if ($quantity === $seen) {
        return;
    }
    $med = row('SELECT code, name, purchase_price FROM medicines WHERE id=? FOR UPDATE', [$medicineId]);
    $stocked = rows('SELECT id, quantity FROM medicine_batches WHERE medicine_id=? AND quantity>0 FOR UPDATE', [$medicineId]);
    $current = (int) array_sum(array_column($stocked, 'quantity'));
    if (count($stocked) > 1) {
        throw new UserError('This medicine has several batches in stock. Change their quantities in Stock Management.');
    }
    if ($current !== $seen) {
        throw new UserError("The stock changed to $current while this form was open. Check the quantity and save again.");
    }
    if ($stocked) {
        move_stock((int) $stocked[0]['id'], $quantity - $current, 'adjustment', 'Changed on the medicine form');
    } else {
        $expiry = medicine_expiry($medicineId)['date'];
        if ($expiry && $expiry < date('Y-m-d')) {
            throw new UserError('The Expiration Date has passed. Enter the date on the new stock.');
        }
        $number = planned_batch($medicineId)['batch_number'] ?? next_batch_number($medicineId, $med['code']);
        receive_stock($medicineId, $number, null, $expiry, $quantity, $med['purchase_price'], null, 'Entered on the medicine form');
    }
    log_activity('Stock', 'Changed stock quantity', "{$med['name']}: $current to $quantity");
}

function check_batch_dates(?string $mfg, ?string $expiry, bool $expiryRequired): void
{
    if (!$expiry && $expiryRequired) {
        throw new UserError('Expiration Date is required for this category.');
    }
    if ($mfg && $mfg > date('Y-m-d')) {
        throw new UserError('Manufacturing Date cannot be in the future.');
    }
    if ($mfg && $expiry && $expiry <= $mfg) {
        throw new UserError('Expiration Date must be after the Manufacturing Date.');
    }
}

/** id => label lists for selects. */
function medicine_options(): array
{
    return array_column(rows("SELECT id, CONCAT(name, ' (', code, ')') AS label FROM medicines WHERE deleted_at IS NULL ORDER BY name"), 'label', 'id');
}
function category_options(): array { return array_column(rows('SELECT id, name FROM categories ORDER BY name'), 'name', 'id'); }
function supplier_options(): array
{
    return array_column(rows("SELECT id, IF(company='', name, CONCAT(name, ' (', company, ')')) AS label FROM suppliers WHERE deleted_at IS NULL ORDER BY name"), 'label', 'id');
}
function valid_supplier(?int $id): ?int
{
    if ($id && !val('SELECT 1 FROM suppliers WHERE id=? AND deleted_at IS NULL', [$id])) {
        throw new UserError('Choose a supplier from the list.');
    }
    return $id;
}
