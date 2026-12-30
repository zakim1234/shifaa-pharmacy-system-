<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/lab.php';
require_permission('view_patients');

$pt = row('SELECT * FROM patients WHERE id=?', [get_int('id')]);
if (!$pt) {
    flash('danger', 'That patient was not found.');
    redirect('patients.php');
}
if (is_post()) {
    run_actions(['add_test' => add_test(...), 'save_result' => save_result(...), 'verify' => verify_result(...), 'delete_test' => delete_test(...)]);
}
$p = paged(TEST_COLS, TEST_FROM, [['t.patient_id=?', $pt['id']]], 't.id DESC');
$history = rows('SELECT h.*, t.test_code, t.test_name, u.full_name FROM lab_result_history h JOIN lab_tests t ON t.id=h.lab_test_id LEFT JOIN users u ON u.id=h.user_id WHERE t.patient_id=? AND (SELECT COUNT(*) FROM lab_result_history x WHERE x.lab_test_id=h.lab_test_id) > 1 ORDER BY h.id DESC LIMIT 50', [$pt['id']]);
layout_header($pt['full_name'], 'patients', $pt['patient_code'], '<a class="btn btn-light" href="patients.php"><i class="fa-solid fa-arrow-left"></i> All patients</a>'
    . (can('add_lab_tests') ? modal_button('testModal', 'Add laboratory test', 'fa-plus', ['patient_id' => $pt['id'], 'test_date' => date('Y-m-d')]) : ''));
?>
<div class="card card-pad"><dl class="detail"><?php foreach (['Gender' => $pt['gender'], 'Age' => $pt['age'] . ' years', 'Phone' => $pt['phone'], 'Address' => $pt['address'], 'Registered' => fdate($pt['registration_date']), 'Referring doctor' => $pt['referring_doctor'], 'Notes' => $pt['notes']] as $k => $v): ?><div><dt><?= $k ?></dt><dd><?= nl2br(e($v ?: '—')) ?></dd></div><?php endforeach ?></dl></div>
<div class="card"><div class="card-head"><h2>Test history</h2></div><div class="table-responsive"><table class="table"><thead><tr><th>Test</th><th>Date</th><th>Sample</th><th>Status</th><th>Result</th><th>Reference range</th><th>Laboratory staff</th><th>Verified</th><th></th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $t): ?><tr><td><strong><?= e($t['test_name']) ?></strong><small><?= e($t['test_code']) ?></small></td><td><?= e(fdate($t['test_date'])) ?></td><td><?= e($t['sample_type']) ?></td><td><?= lab_badge($t['status']) ?></td><td><?= e(result_text($t) ?: '—') ?></td><td><?= e($t['reference_range'] ?: '—') ?></td><td><?= e($t['resulted'] ?? $t['assigned'] ?? '—') ?></td><td><?= e($t['verified'] ?? 'No') ?></td><td class="row-actions"><?= test_actions($t) ?><?= delete_test_button($t) ?></td></tr><?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(9, 'No tests yet.') ?></tbody></table></div><?php pager($p) ?></div>
<?php if ($history): ?>
<div class="card"><div class="card-head"><h2>Corrected results</h2></div><div class="table-responsive"><table class="table"><thead><tr><th>Saved</th><th>Test</th><th>Status</th><th>Result</th><th>By</th></tr></thead><tbody>
  <?php foreach ($history as $h): ?><tr><td><?= e(fdatetime($h['created_at'])) ?></td><td><?= e($h['test_name']) ?><small><?= e($h['test_code']) ?></small></td><td><?= lab_badge($h['status']) ?></td><td><?= e(result_text($h) ?: '—') ?></td><td><?= e($h['full_name'] ?? '—') ?></td></tr><?php endforeach ?></tbody></table></div></div>
<?php endif;
if (can('add_lab_tests')) { test_modal(false); }
if (can('enter_lab_results', 'edit_lab_results')) { result_modal(); }
layout_footer();
