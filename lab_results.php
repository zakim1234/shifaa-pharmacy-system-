<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/lab.php';
require_permission('enter_lab_results', 'edit_lab_results', 'print_lab_reports');

if (is_post()) {
    run_actions(['save_result' => save_result(...), 'verify' => verify_result(...)]);
}
$tabs = ['pending' => ['Awaiting result', "t.status='Pending'"], 'unverified' => ['Awaiting verification', "t.status<>'Pending' AND t.verified_at IS NULL"], 'done' => ['Verified', 't.verified_at IS NOT NULL'], 'all' => ['All results', '1']];
$search = get_str('q');
$tab = isset($tabs[get_str('tab')]) ? get_str('tab') : ($search !== '' ? 'all' : 'pending');
$where = [...test_filters(), [$tabs[$tab][1]]];
if (get_str('mine')) { $where[] = ['t.assigned_to=?', current_user()['id']]; }
$p = paged(TEST_COLS, TEST_FROM, $where, $tab === 'pending' ? 't.test_date, t.id' : 't.id DESC');
layout_header('Laboratory Test Results', 'lab_results', 'Enter, verify and print results');
?>
<nav class="tabs" aria-label="Result stages"><?php foreach ($tabs as $k => [$label, $sql]): ?><a href="lab_results.php?tab=<?= $k ?>"<?= $k === $tab ? ' class="active" aria-current="page"' : '' ?>><?= $label ?><?php if ($k !== 'all' && $k !== 'done'): ?> (<?= (int) val("SELECT COUNT(*) FROM lab_tests t WHERE $sql") ?>)<?php endif ?></a><?php endforeach ?></nav>
<div class="card">
  <form class="filters" data-auto-submit><input type="hidden" name="tab" value="<?= e($tab) ?>"><input class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Search patient, test or ID" aria-label="Search results">
    <select class="form-select" name="mine" aria-label="Assignment"><?= options(['1' => 'Assigned to me'], get_str('mine'), 'Assigned to anyone') ?></select><label>From <input class="form-control" type="date" name="from" value="<?= e(get_str('from')) ?>"></label><label>To <input class="form-control" type="date" name="to" value="<?= e(get_str('to')) ?>"></label><button class="btn btn-light">Search</button></form>
  <div class="table-responsive"><table class="table"><thead><tr><th>Test</th><th>Patient</th><th>Test date</th><th>Status</th><th>Result</th><th>Reference range</th><th>Laboratory staff</th><th>Verified by</th><th></th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $t): ?><tr><td><strong><?= e($t['test_name']) ?></strong><small><?= e($t['test_code']) ?></small></td><td><?= e($t['full_name']) ?><small><?= e($t['patient_code']) ?></small></td><td><?= e(fdate($t['test_date'])) ?></td><td><?= lab_badge($t['status']) ?></td><td><?= e(result_text($t) ?: '—') ?></td><td><?= e($t['reference_range'] ?: '—') ?></td><td><?= e($t['resulted'] ?? $t['assigned'] ?? '—') ?></td><td><?= e($t['verified'] ?? '—') ?></td><td class="row-actions"><?= test_actions($t) ?></td></tr><?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(9, $tab === 'pending' && $search === '' ? 'Nothing is waiting for a result.' : 'No results to show.') ?></tbody></table></div>
  <?php pager($p) ?>
</div>
<?php
if (can('enter_lab_results', 'edit_lab_results')) { result_modal(); }
layout_footer();
