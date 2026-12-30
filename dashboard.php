<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('view_dashboard');

$requests = is_admin() ? staff_requests() : ['approvals' => 0, 'resets' => 0];

$seesMeds = can('view_medicines', 'view_stock');
$seesSales = can('view_sales_history', 'view_revenue_reports', 'view_financial_reports');
$seesRevenue = can('view_revenue_reports', 'view_financial_reports');
$seesLab = can('view_patients');
$seesStaff = can('view_staff');

$cards = [];
$charts = [];
if ($seesMeds) {
    $s = row('SELECT COUNT(*) AS total,
        SUM(COALESCE(st.sellable_qty,0) <= m.min_stock) AS low,
        SUM(COALESCE(st.expired_qty,0) > 0) AS expired,
        SUM(COALESCE(st.sellable_qty,0) = 0) AS out_of,
        SUM(COALESCE(st.sellable_qty,0) > 0 AND st.sellable_qty <= m.min_stock) AS low_only,
        SUM(COALESCE(st.sellable_qty,0) > m.min_stock) AS healthy
        FROM medicines m ' . STOCK_JOIN . ' WHERE m.deleted_at IS NULL');
    $cards['medicines'] = ['Total medicines', number_format((int) $s['total']), 'fa-pills', 'medicines.php', false];
    $cards['categories'] = ['Total categories', number_format((int) val('SELECT COUNT(*) FROM categories')), 'fa-layer-group', 'categories.php', false];
}
if ($seesStaff) {
    $cards['staff'] = ['Total staff', number_format((int) val('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND is_admin=0')), 'fa-users', 'staff.php', false];
}
if ($seesSales) {
    $cards['today'] = ['Total sales today', number_format((int) val('SELECT COUNT(*) FROM sales WHERE created_at >= CURDATE()')), 'fa-cart-shopping', 'sales.php', false];
}
if ($seesRevenue) {
    $cards['revenue'] = ['Total revenue', money(val('SELECT COALESCE(SUM(total),0) FROM sales')), 'fa-sack-dollar', 'reports.php', false];
}
if ($seesMeds) {
    $cards['low'] = ['Low stock medicines', number_format((int) $s['low']), 'fa-box-open', 'medicines.php?status=low', $s['low'] > 0];
    $cards['expired'] = ['Expired medicines', number_format((int) $s['expired']), 'fa-calendar-xmark', 'medicines.php?status=expired', $s['expired'] > 0];
}
if ($seesLab) {
    $cards['patients'] = ['Total laboratory patients', number_format((int) val('SELECT COUNT(*) FROM patients')), 'fa-hospital-user', 'patients.php', false];
}

if ($seesRevenue) {
    $byDay = array_column(rows('SELECT DATE(created_at) AS d, SUM(total) AS t FROM sales WHERE created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY d'), 't', 'd');
    $daily = [];
    for ($i = 13; $i >= 0; $i--) {
        $t = strtotime("-$i days");
        $daily[date('d M', $t)] = (float) ($byDay[date('Y-m-d', $t)] ?? 0);
    }
    $charts[] = ['daily', 'Daily sales, last 14 days', 'line', $daily, 'Sales', true, 'wide'];

    $byMonth = array_column(rows("SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, SUM(total) AS t FROM sales WHERE created_at >= DATE_FORMAT(CURDATE(),'%Y-%m-01') - INTERVAL 11 MONTH GROUP BY ym"), 't', 'ym');
    $monthly = [];
    for ($i = 11; $i >= 0; $i--) {
        $t = strtotime(date('Y-m-01') . " -$i months");
        $monthly[date('M Y', $t)] = (float) ($byMonth[date('Y-m', $t)] ?? 0);
    }
    $charts[] = ['monthly', 'Monthly revenue, last 12 months', 'bar', $monthly, 'Revenue', true, 'wide'];
}
if ($seesMeds) {
    $charts[] = ['stock', 'Medicine stock overview', 'status', ['In stock' => (int) $s['healthy'], 'Low stock' => (int) $s['low_only'], 'Out of stock' => (int) $s['out_of']], 'Medicines', false, ''];
}
if ($seesSales) {
    $top = rows('SELECT m.name, SUM(i.quantity) AS qty FROM sale_items i JOIN sales s ON s.id=i.sale_id JOIN medicines m ON m.id=i.medicine_id WHERE s.created_at >= CURDATE() - INTERVAL 29 DAY GROUP BY m.id, m.name ORDER BY qty DESC, m.name LIMIT 6');
    $charts[] = ['top', 'Sales performance, 30 days', 'hbar', array_map('intval', array_column($top, 'qty', 'name')), 'Units sold', false, ''];
}
if ($seesLab) {
    $lab = array_column(rows('SELECT status, COUNT(*) AS c FROM lab_tests GROUP BY status'), 'c', 'status');
    $stats = [];
    foreach (['Positive', 'Negative', 'Pending', 'Completed'] as $st) {
        $stats[$st] = (int) ($lab[$st] ?? 0);
    }
    $charts[] = ['lab', 'Laboratory test statistics', 'status', $stats, 'Tests', false, ''];
}

layout_header('Dashboard', 'dashboard', 'Welcome back, ' . current_user()['full_name'],
    (can('access_pos') ? '<a class="btn btn-primary" href="pos.php"><i class="fa-solid fa-cash-register"></i> New sale</a>' : ''));
?>
<?php if (array_sum($requests)): ?>
<div class="alert alert-warning"><i class="fa-solid fa-users"></i> <?= $requests['approvals'] ?> new account(s) awaiting approval, <?= $requests['resets'] ?> password reset request(s). <a href="staff.php?status=requests" class="alert-link">Open Staff Management</a></div>
<?php endif ?>
<div class="stats">
<?php foreach ($cards as [$label, $value, $icon, $url, $warn]): ?>
  <a class="stat<?= $warn ? ' warn' : '' ?>" href="<?= e($url) ?>"><div><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div><i class="fa-solid <?= $icon ?>"></i></a>
<?php endforeach ?>
</div>

<div class="charts">
<?php foreach ($charts as [$id, $title, $kind, $data, $series, $isMoney, $class]): ?>
  <section class="card <?= $class ?>">
    <div class="card-head"><h2><?= e($title) ?></h2><button type="button" class="btn-link-sm" data-chart-table="<?= $id ?>">Show table</button></div>
    <?php if (array_sum($data) > 0): ?><div class="chart-box"><canvas id="chart-<?= $id ?>" role="img" aria-label="<?= e($title) ?>"></canvas></div>
    <?php else: ?><div class="chart-box d-grid align-items-center text-center text-secondary">Nothing recorded yet</div><?php endif ?>
    <div class="chart-table" id="table-<?= $id ?>" hidden><table class="table"><thead><tr><th><?= $isMoney ? 'Period' : 'Name' ?></th><th class="num"><?= e($series) ?></th></tr></thead><tbody>
      <?php foreach ($data as $k => $v): ?><tr><td><?= e($k) ?></td><td class="num"><?= $isMoney ? e(money($v)) : number_format($v) ?></td></tr><?php endforeach ?>
    </tbody></table></div>
  </section>
<?php endforeach ?>
</div>

<div class="two-col">
<?php if (can('view_sales_history')): $list = rows('SELECT s.*, u.full_name FROM sales s JOIN users u ON u.id=s.user_id ORDER BY s.id DESC LIMIT 6'); ?>
  <section class="card"><div class="card-head"><h2>Recent sales</h2><a href="sales.php">View all</a></div><div class="table-responsive"><table class="table"><tbody>
  <?php foreach ($list as $r): ?><tr><td><a href="receipt.php?id=<?= (int) $r['id'] ?>"><?= e($r['invoice_no']) ?></a><small><?= e($r['customer_name'] ?: 'Walk-in customer') ?></small></td><td><?= e($r['full_name']) ?><small><?= e(fdatetime($r['created_at'])) ?></small></td><td class="num"><?= e(money($r['total'])) ?></td></tr><?php endforeach ?>
  <?= $list ? '' : empty_row(3, 'No sales yet') ?></tbody></table></div></section>
<?php endif ?>
<?php if (can('view_medicines')): $list = rows('SELECT m.id, m.name, m.created_at, m.selling_price, c.name AS category FROM medicines m LEFT JOIN categories c ON c.id=m.category_id WHERE m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 6'); ?>
  <section class="card"><div class="card-head"><h2>Recently added medicines</h2><a href="medicines.php">View all</a></div><div class="table-responsive"><table class="table"><tbody>
  <?php foreach ($list as $r): ?><tr><td><a href="medicine_view.php?id=<?= (int) $r['id'] ?>"><?= e($r['name']) ?></a><small><?= e($r['category'] ?? 'No category') ?></small></td><td><?= e(fdatetime($r['created_at'])) ?></td><td class="num"><?= e(money($r['selling_price'])) ?></td></tr><?php endforeach ?>
  <?= $list ? '' : empty_row(3, 'No medicines yet') ?></tbody></table></div></section>
<?php endif ?>
<?php if ($seesLab): $list = rows('SELECT * FROM patients ORDER BY id DESC LIMIT 6'); ?>
  <section class="card"><div class="card-head"><h2>Recent laboratory registrations</h2><a href="patients.php">View all</a></div><div class="table-responsive"><table class="table"><tbody>
  <?php foreach ($list as $r): ?><tr><td><a href="patient_view.php?id=<?= (int) $r['id'] ?>"><?= e($r['full_name']) ?></a><small><?= e($r['patient_code']) ?></small></td><td><?= e($r['gender']) ?>, <?= (int) $r['age'] ?></td><td class="num"><?= e(fdate($r['registration_date'])) ?></td></tr><?php endforeach ?>
  <?= $list ? '' : empty_row(3, 'No patients yet') ?></tbody></table></div></section>
<?php endif ?>
<?php if ($seesStaff): $list = rows('SELECT a.*, u.full_name FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 6'); ?>
  <section class="card"><div class="card-head"><h2>Recent staff activities</h2><a href="staff_activity.php">View all</a></div><div class="table-responsive"><table class="table"><tbody>
  <?php foreach ($list as $r): ?><tr><td><?= e($r['full_name'] ?? 'System') ?></td><td><?= e($r['action']) ?><small><?= e($r['description']) ?></small></td><td class="num"><?= e(fdatetime($r['created_at'])) ?></td></tr><?php endforeach ?>
  <?= $list ? '' : empty_row(3, 'No activity yet') ?></tbody></table></div></section>
<?php endif ?>
</div>
<?php
echo json_block('chart-data', ['currency' => setting('currency'), 'charts' => array_map(fn($c) => ['id' => $c[0], 'kind' => $c[2], 'labels' => array_map('strval', array_keys($c[3])), 'values' => array_values($c[3]), 'series' => $c[4], 'money' => $c[5]], $charts)]);
layout_footer(['assets/vendor/chartjs/chart.umd.js', 'assets/js/dashboard.js']);
