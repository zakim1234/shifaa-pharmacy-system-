<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/sales.php';

/** JSON endpoint for the till. */
function reply(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($data, JSON_UNESCAPED_UNICODE));
}

if (!current_user()) {
    reply(['error' => 'Your session has ended. Sign in again.'], 401);
}
if (!can('access_pos')) {
    reply(['error' => 'You do not have permission to use the POS.'], 403);
}

if (!is_post()) {
    if (isset($_GET['ids'])) {
        $ids = array_slice(array_filter(array_map('intval', explode(',', get_str('ids')))), 0, 200);
        reply(['items' => $ids ? pos_items('m.id IN (' . implode(',', $ids) . ')', [], 200) : []]);
    }
    $s = get_str('q');
    if ($s === '') {
        reply(['items' => pos_items('1', [])]);
    }
    $exact = pos_items('m.barcode=? OR m.code=?', [$s, $s], 1);
    reply(['exact' => $exact[0] ?? null, 'items' => $exact ?: pos_items('m.name LIKE ? OR m.generic_name LIKE ? OR m.code LIKE ? OR m.barcode LIKE ?', [like($s), like($s), like($s), like($s)])]);
}

if (!can('create_sales')) {
    reply(['error' => 'You do not have permission to complete sales.'], 403);
}
if (!csrf_valid((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
    reply(['error' => 'The page expired. Reload it and try again; your cart is kept.'], 419);
}
try {
    $body = json_decode((string) file_get_contents('php://input'), true);
    $sale = create_sale(is_array($body) ? $body : []);
    reply(['sale' => ['id' => (int) $sale['id'], 'invoice' => $sale['invoice_no'], 'total' => money($sale['total'])]]);
} catch (UserError $ex) {
    reply(['error' => $ex->getMessage()], 422);
} catch (Throwable $ex) {
    error_log((string) $ex);
    reply(['error' => 'The sale could not be saved. Nothing was charged to stock. Please try again.'], 500);
}
