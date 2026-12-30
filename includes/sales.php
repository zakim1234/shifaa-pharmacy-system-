<?php
declare(strict_types=1);

/** The only way customers pay. Older sales keep whatever method they were recorded with. */
const PAYMENT_METHOD = 'Mobile Money';

/** Medicines as the till needs them; only stock that has not expired counts. */
function pos_items(string $where, array $params, int $limit = 100): array
{
    $list = rows('SELECT m.id, m.name, m.generic_name, m.code, m.barcode, m.selling_price, m.image, c.name AS category, ' . STOCK_COLS
        . ' FROM medicines m LEFT JOIN categories c ON c.id=m.category_id ' . STOCK_JOIN . " WHERE m.deleted_at IS NULL AND ($where) ORDER BY COALESCE(st.sellable_qty,0)=0, m.name LIMIT $limit", $params);
    return array_map(fn($m) => [
        'id' => (int) $m['id'], 'name' => $m['name'], 'generic' => $m['generic_name'], 'code' => $m['code'], 'barcode' => $m['barcode'],
        'category' => $m['category'], 'image' => picture_url($m['image']), 'icon' => category_icon($m['category']), 'price' => (float) $m['selling_price'], 'stock' => (int) $m['sellable_qty'], 'expired' => (int) $m['expired_qty'],
    ], $list);
}

/**
 * Records a sale. Prices and stock always come from the database, never the browser.
 * Batches closest to expiring are sold first; expired batches are never touched.
 */
function create_sale(array $in): array
{
    $user = current_user();
    $text = function (string $key, string $label, int $max) use ($in): string {
        $v = is_string($in[$key] ?? null) ? trim($in[$key]) : '';
        return mb_strlen($v) <= $max ? $v : throw new UserError("$label must be $max characters or fewer.");
    };
    $token = $text('token', 'Token', 32);
    if (!preg_match('/^[0-9a-f]{32}$/', $token)) {
        throw new UserError('Reload the page and try again.');
    }
    // A retry after a lost connection returns the first sale instead of charging twice.
    if ($done = row('SELECT id, invoice_no, total FROM sales WHERE client_token=? AND user_id=?', [$token, $user['id']])) {
        return $done;
    }
    if ($text('payment_method', 'Payment method', 20) !== PAYMENT_METHOD) {
        throw new UserError('Only ' . PAYMENT_METHOD . ' is accepted. Reload the page and try again.');
    }
    $wanted = [];
    foreach (is_array($in['items'] ?? null) ? $in['items'] : [] as $item) {
        $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($item['qty'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$qty || $qty < 1 || $qty > 100000) {
            throw new UserError('Every quantity must be a whole number of at least 1.');
        }
        $wanted[$id] = ($wanted[$id] ?? 0) + $qty;
    }
    if (!$wanted) {
        throw new UserError('Add at least one medicine to the cart.');
    }
    ksort($wanted); // Same lock order for every till, so two sales cannot deadlock.

    return transaction(function () use ($in, $user, $text, $token, $wanted) {
        $subtotal = 0;
        $lines = [];
        foreach ($wanted as $id => $qty) {
            $med = row('SELECT id, name, selling_price FROM medicines WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]) ?? throw new UserError('A medicine in the cart is no longer available. Remove it and try again.');
            $price = to_cents($med['selling_price'], 'Price');
            $left = $qty;
            foreach (rows('SELECT * FROM medicine_batches WHERE medicine_id=? AND quantity>0 AND (expiry_date IS NULL OR expiry_date >= CURDATE()) ORDER BY expiry_date IS NULL, expiry_date, id FOR UPDATE', [$id]) as $batch) {
                $take = min($left, (int) $batch['quantity']);
                $lines[] = ['med' => $med, 'batch' => $batch, 'qty' => $take, 'price' => $price];
                if (!($left -= $take)) {
                    break;
                }
            }
            if ($left > 0) {
                throw new UserError("Only " . ($qty - $left) . " of {$med['name']} can be sold. Reduce the quantity and try again.");
            }
            $subtotal += $price * $qty;
        }

        $discountInput = trim((string) ($in['discount'] ?? '')) === '' ? '0' : $in['discount'];
        $discount = to_cents($discountInput, 'Discount');
        if (($in['discount_type'] ?? '') === 'percent') {
            if ($discount > 10000) {
                throw new UserError('Discount cannot be more than 100%.');
            }
            $discount = (int) round($subtotal * $discount / 10000);
        }
        if ($discount > $subtotal) {
            throw new UserError('Discount cannot be more than the subtotal.');
        }
        $total = $subtotal - $discount;
        if (to_cents($in['expected_total'] ?? '', 'Total') !== $total) {
            throw new UserError('A price changed since this cart was filled. Check the new total, then complete the sale.');
        }

        q('INSERT INTO sales (invoice_no, client_token, customer_name, customer_phone, subtotal, discount, total, amount_paid, payment_method, payment_reference, user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            ["tmp-$token", $token, $text('customer_name', 'Customer Name', 120), $text('customer_phone', 'Customer Phone', 30), from_cents($subtotal), from_cents($discount), from_cents($total), from_cents($total), PAYMENT_METHOD, $text('payment_reference', 'Payment reference', 80), $user['id']]);
        $saleId = (int) db()->lastInsertId();
        $invoice = 'INV-' . date('Ymd') . '-' . sprintf('%05d', $saleId);
        q('UPDATE sales SET invoice_no=? WHERE id=?', [$invoice, $saleId]);
        foreach ($lines as $l) {
            q('INSERT INTO sale_items (sale_id, medicine_id, batch_id, medicine_name, quantity, unit_price, cost_price, line_total) VALUES (?,?,?,?,?,?,?,?)',
                [$saleId, $l['med']['id'], $l['batch']['id'], $l['med']['name'], $l['qty'], from_cents($l['price']), $l['batch']['purchase_price'], from_cents($l['price'] * $l['qty'])]);
            move_stock((int) $l['batch']['id'], -$l['qty'], 'sale', 'Sold', $invoice);
        }
        notify_sale($saleId, $invoice, from_cents($total));
        log_activity('Sales', 'Completed sale', $invoice);
        return ['id' => $saleId, 'invoice_no' => $invoice, 'total' => from_cents($total)];
    });
}

/** Corrects who a sale was made to. Amounts and medicines never change after a sale. */
function update_sale(): string
{
    demand('@admin');
    $sale = row('SELECT * FROM sales WHERE id=?', [in_id('id')]) ?? throw new UserError('That sale no longer exists.');
    q('UPDATE sales SET customer_name=?, customer_phone=?, payment_reference=? WHERE id=?',
        [in_text('customer_name', 'Customer Name', 120), in_phone('customer_phone', 'Customer Phone'), in_text('payment_reference', 'Payment reference', 80), $sale['id']]);
    log_activity('Sales', 'Edited sale', $sale['invoice_no']);
    return "{$sale['invoice_no']} was updated.";
}

/** Deletes a sale and returns its medicines to the batches they came from. */
function delete_sale(): string
{
    demand('@admin');
    return transaction(function () {
        $sale = row('SELECT * FROM sales WHERE id=? FOR UPDATE', [in_id('id')]) ?? throw new UserError('That sale no longer exists.');
        foreach (rows('SELECT batch_id, quantity FROM sale_items WHERE sale_id=? ORDER BY medicine_id, batch_id', [$sale['id']]) as $item) {
            move_stock((int) $item['batch_id'], (int) $item['quantity'], 'adjustment', 'Sale deleted', $sale['invoice_no']);
        }
        q('DELETE FROM sale_items WHERE sale_id=?', [$sale['id']]);
        q('DELETE FROM sales WHERE id=?', [$sale['id']]);
        q('DELETE FROM notifications WHERE dedupe_key=?', ["sale:{$sale['id']}"]);
        log_activity('Sales', 'Deleted sale', "{$sale['invoice_no']}, " . money($sale['total']));
        return "{$sale['invoice_no']} was deleted and its medicines were returned to stock.";
    });
}
