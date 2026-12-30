<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/lab.php';
require_permission('view_patients', 'add_lab_tests');

if (is_post()) {
    run_actions(['add_test' => add_test(...), 'save_result' => save_result(...), 'verify' => verify_result(...), 'delete_test' => delete_test(...)]);
}
$view = can('view_patients');
$counts = array_column(rows('SELECT status, COUNT(*) AS c FROM lab_tests GROUP BY status'), 'c', 'status');
$counts['Completed'] = val('SELECT COUNT(*) FROM lab_tests t WHERE ' . TEST_COMPLETED);
layout_header('Laboratory Management', 'laboratory', 'Order tests and follow them through to a result',
    (can('register_patients') ? '<a class="btn btn-light" href="patients.php"><i class="fa-solid fa-user-plus"></i> Patients</a>' : '') . (can('add_lab_tests') ? modal_button('testModal', 'Add laboratory test', 'fa-plus', ['test_date' => date('Y-m-d')]) : ''));
?>
<div class="stats">
  <?php foreach (['Pending' => 'fa-clock', 'Positive' => 'fa-circle-plus', 'Negative' => 'fa-circle-minus', 'Completed' => 'fa-circle-check'] as $k => $icon): ?><<?= $view ? 'a href="laboratory.php?status=' . $k . '"' : 'div' ?> class="stat"><div><span><?= $k ?> tests</span><strong><?= number_format((int) ($counts[$k] ?? 0)) ?></strong></div><i class="fa-solid <?= $icon ?>"></i></<?= $view ? 'a' : 'div' ?>><?php endforeach ?>
</div>
<?php if ($view):
    $where = test_filters();
    if (in_array(get_str('category'), LAB_CATEGORIES, true)) { $where[] = ['t.category=?', get_str('category')]; }
    if (in_array(get_str('status'), LAB_STATUSES, true)) { $where[] = get_str('status') === 'Completed' ? [TEST_COMPLETED] : ['t.status=?', get_str('status')]; }
    $p = paged(TEST_COLS, TEST_FROM, $where, 't.id DESC'); ?>
<div class="card">
  <form class="filters" data-auto-submit><input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search patient, test or ID" aria-label="Search tests">
    <select class="form-select" name="category" aria-label="Category"><?= options(array_combine(LAB_CATEGORIES, LAB_CATEGORIES), get_str('category'), 'All categories') ?></select><select class="form-select" name="status" aria-label="Status"><?= options(array_combine(LAB_STATUSES, LAB_STATUSES), get_str('status'), 'Any status') ?></select>
    <label>From <input class="form-control" type="date" name="from" value="<?= e(get_str('from')) ?>"></label><label>To <input class="form-control" type="date" name="to" value="<?= e(get_str('to')) ?>"></label><button class="btn btn-light">Search</button></form>
  <div class="table-responsive"><table class="table"><thead><tr><th>Test</th><th>Patient</th><th>Category</th><th>Sample</th><th>Test date</th><th>Assigned to</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $t): ?><tr><td><strong><?= e($t['test_name']) ?></strong><small><?= e($t['test_code']) ?></small></td><td><a href="patient_view.php?id=<?= (int) $t['patient_id'] ?>"><?= e($t['full_name']) ?></a><small><?= e($t['patient_code']) ?></small></td><td><?= e($t['category']) ?></td><td><?= e($t['sample_type']) ?></td><td><?= e(fdate($t['test_date'])) ?></td><td><?= e($t['assigned'] ?? 'Not assigned') ?></td><td><?= lab_badge($t['status']) ?></td><td class="row-actions"><?= test_progress($t) ?><?= delete_test_button($t) ?></td></tr><?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(8, $where ? 'No tests match these filters.' : 'No tests yet. Register a patient, then add a test.') ?></tbody></table></div>
  <?php pager($p) ?>
</div>
<?php endif;
if (can('add_lab_tests')) { test_modal(true); }
if ($view && can('enter_lab_results')) { result_modal(); }
layout_footer();
