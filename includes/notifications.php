<?php
declare(strict_types=1);

/** Which permissions let a user see each kind of notification. */
const NOTIFICATION_AUDIENCE = [
    'low_stock' => ['view_medicines', 'view_stock'],
    'expired' => ['view_medicines', 'view_stock'],
    'near_expiry' => ['view_medicines', 'view_stock'],
    'sale' => ['view_sales_history'],
    'lab_pending' => ['enter_lab_results', 'view_patients'],
];
const NOTIFICATION_STYLE = [
    'low_stock' => ['fa-box-open', 'orange'],
    'expired' => ['fa-calendar-xmark', 'red'],
    'near_expiry' => ['fa-hourglass-half', 'orange'],
    'sale' => ['fa-cash-register', 'green'],
    'lab_pending' => ['fa-flask', 'blue'],
];
const NOTIFICATION_LABELS = ['low_stock' => 'Low stock', 'expired' => 'Expired', 'near_expiry' => 'Near expiration', 'sale' => 'New sales', 'lab_pending' => 'Pending lab results'];

/** Sale notices are events, stored when the sale is made. */
function notify_sale(int $saleId, string $invoice, string $total): void
{
    q("INSERT INTO notifications (dedupe_key, type, title, message, link) VALUES (?, 'sale', 'New sale', ?, ?)",
        ["sale:$saleId", "$invoice for " . money($total), "receipt.php?id=$saleId"]);
}

/**
 * Alerts mirror current conditions: one row per problem, added when it starts and
 * removed when it is fixed. Marking one as read only hides it for that user.
 */
function sync_notifications(): void
{
    $want = [];
    foreach (rows('SELECT m.id, m.name, m.min_stock, ' . STOCK_COLS . ' FROM medicines m ' . STOCK_JOIN . ' WHERE m.deleted_at IS NULL AND COALESCE(st.sellable_qty,0) <= m.min_stock') as $m) {
        $out = $m['sellable_qty'] <= 0;
        $want["low:{$m['id']}"] = ['low_stock', $out ? 'Out of stock' : 'Low stock', $m['name'] . ($out ? ' has no sellable stock' : ": {$m['sellable_qty']} left (minimum {$m['min_stock']})"), 'stock.php?q=' . urlencode($m['name'])];
    }
    $batches = rows('SELECT b.id, b.batch_number, b.quantity, b.expiry_date, b.expiry_date < CURDATE() AS is_expired, m.name FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id
        WHERE m.deleted_at IS NULL AND b.quantity > 0 AND b.expiry_date <= CURDATE() + INTERVAL ? DAY', [(int) setting('near_expiry_days')]);
    foreach ($batches as $b) {
        $want[($b['is_expired'] ? 'exp:' : 'near:') . $b['id']] = [$b['is_expired'] ? 'expired' : 'near_expiry', $b['is_expired'] ? 'Expired medicine' : 'Expiring soon',
            "{$b['name']}, batch {$b['batch_number']}: {$b['quantity']} units, " . ($b['is_expired'] ? 'expired ' : 'expires ') . fdate($b['expiry_date']), 'stock.php?q=' . urlencode($b['batch_number'])];
    }
    foreach (rows("SELECT id, test_code, test_name FROM lab_tests WHERE status='Pending'") as $t) {
        $want["lab:{$t['id']}"] = ['lab_pending', 'Result awaiting completion', "{$t['test_code']}: {$t['test_name']}", 'lab_results.php?q=' . urlencode($t['test_code'])];
    }

    $have = array_column(rows("SELECT dedupe_key, title, message FROM notifications WHERE type<>'sale'"), null, 'dedupe_key');
    foreach ($want as $key => [$type, $title, $message, $link]) {
        $message = mb_substr($message, 0, 255);
        if (!array_key_exists($key, $have)) {
            q('INSERT IGNORE INTO notifications (dedupe_key, type, title, message, link) VALUES (?,?,?,?,?)', [$key, $type, $title, $message, $link]);
        } elseif ($have[$key]['message'] !== $message) {
            if ($have[$key]['title'] !== $title) { // Low stock became out of stock: show it again to those who read it.
                q('DELETE r FROM notification_reads r JOIN notifications n ON n.id=r.notification_id WHERE n.dedupe_key=?', [$key]);
            }
            q('UPDATE notifications SET title=?, message=?, link=? WHERE dedupe_key=?', [$title, $message, $link, $key]);
        }
    }
    foreach (array_diff_key($have, $want) as $key => $_) {
        q('DELETE FROM notifications WHERE dedupe_key=?', [$key]);
    }
    q("DELETE FROM notifications WHERE type='sale' AND created_at < NOW() - INTERVAL 30 DAY");
}

function visible_types(): array
{
    return array_keys(array_filter(NOTIFICATION_AUDIENCE, fn($perms) => can(...$perms)));
}

/** SQL condition limiting `n` to what this user may see; types come from the constant above. */
function audience_sql(): string
{
    $types = visible_types();
    return $types ? "n.type IN ('" . implode("','", $types) . "')" : '0';
}

function unread_count(): int
{
    return (int) val('SELECT COUNT(*) FROM notifications n WHERE ' . audience_sql() . ' AND NOT EXISTS (SELECT 1 FROM notification_reads r WHERE r.notification_id=n.id AND r.user_id=?)', [current_user()['id']]);
}

function visible_notifications(bool $unreadOnly, int $limit): array
{
    $sql = 'SELECT n.* FROM notifications n WHERE ' . audience_sql();
    if ($unreadOnly) {
        $sql .= ' AND NOT EXISTS (SELECT 1 FROM notification_reads r WHERE r.notification_id=n.id AND r.user_id=' . (int) current_user()['id'] . ')';
    }
    return rows("$sql ORDER BY n.created_at DESC, n.id DESC LIMIT $limit");
}
