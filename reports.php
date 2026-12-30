<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/reports.php';
require_permission(...NAV['reports'][3]);

$allowed = array_filter(REPORTS, fn($r) => can(...$r[2]));
$key = isset(REPORTS[get_str('report')]) ? get_str('report') : array_key_first($allowed);
require_permission(...REPORTS[$key][2]);
[$title, , , $dated, $start] = REPORTS[$key];
$from = is_date(get_str('from')) ? get_str('from') : date('Y-m-d', strtotime($start ?: 'today'));
$to = is_date(get_str('to')) ? get_str('to') : date('Y-m-d');
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$report = build_report($key, $from, $to);

if (($format = get_str('export')) !== '') {
    require_permission('export_reports');
    log_activity('Reports', 'Exported report', "$title (" . ($format === 'csv' ? 'CSV' : 'PDF') . ')');
    $file = 'shifaa-' . str_replace('_', '-', $key) . '-' . ($dated ? "$from-to-$to" : date('Y-m-d'));
    $format === 'csv' ? export_csv($report, $file) : export_pdf($report, $file);
}

$link = fn(string $f) => e(url_with(['report' => $key, 'from' => $dated ? $from : null, 'to' => $dated ? $to : null, 'export' => $f, 'page' => null]));
layout_header('Reports & Analytics', 'reports', "$title, " . lcfirst($report['period']), can('export_reports')
    ? '<a class="btn btn-light" href="' . $link('csv') . '"><i class="fa-solid fa-file-csv"></i> Export CSV</a><a class="btn btn-primary" href="' . $link('pdf') . '"><i class="fa-solid fa-file-pdf"></i> Export PDF</a>' : '');
$groups = [];
foreach ($allowed as $k => $r) {
    $groups[$r[1]][$k] = $r[0];
}
$per = 50;
$pages = max(1, (int) ceil(count($report['rows']) / $per));
$page = min(max(1, get_int('page')), $pages);
?>
<div class="card"><form class="filters" data-auto-submit>
  <label>Report <select class="form-select" data-go="reports.php?report=" name="report"><?php foreach ($groups as $g => $items): ?><optgroup label="<?= e($g) ?>"><?= options($items, $key) ?></optgroup><?php endforeach ?></select></label>
  <?php if ($dated): ?><label>From <input class="form-control" type="date" name="from" value="<?= e($from) ?>"></label><label>To <input class="form-control" type="date" name="to" value="<?= e($to) ?>"></label><?php endif ?>
  <a class="btn btn-light" href="reports.php?report=<?= e($key) ?>">Reset</a>
</form></div>
<div class="stats"><?php foreach ($report['summary'] as $k => $v): ?><div class="stat"><div><span><?= e($k) ?></span><strong><?= e($v) ?></strong></div></div><?php endforeach ?></div>
<div class="card"><div class="table-responsive"><table class="table"><thead><tr><?php foreach ($report['columns'] as [$label, $f]): ?><th<?= in_array($f, ['int', 'money'], true) ? ' class="num"' : '' ?>><?= e($label) ?></th><?php endforeach ?></tr></thead><tbody>
  <?php foreach (array_slice($report['rows'], ($page - 1) * $per, $per) as $line): ?><tr><?php foreach ($report['columns'] as $i => [, $f]): ?><td<?= in_array($f, ['int', 'money'], true) ? ' class="num"' : '' ?>><?= e(format_cell($line[$i], $f)) ?></td><?php endforeach ?></tr><?php endforeach ?>
  <?= $report['rows'] ? '' : empty_row(count($report['columns']), $dated ? 'No records for this period.' : 'Nothing to report.') ?></tbody></table></div>
  <?php pager(['total' => count($report['rows']), 'page' => $page, 'pages' => $pages, 'per' => $per]) ?></div>
<?php layout_footer();
