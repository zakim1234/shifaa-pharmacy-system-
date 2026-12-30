<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/lab.php';
require_permission('print_lab_reports');

$t = row('SELECT ' . TEST_COLS . ', p.gender, p.age, p.phone, p.address, p.referring_doctor, v.position AS verifier_position FROM ' . TEST_FROM . " WHERE t.id=? AND t.status<>'Pending'", [get_int('id')]);
if (!$t) {
    flash('danger', 'There is no completed result to print for that test.');
    redirect('lab_results.php');
}
log_activity('Laboratory', 'Opened laboratory report', $t['test_code']);
$contact = implode(' · ', array_filter([setting('address'), setting('phone'), setting('email')]));
html_head('Laboratory report ' . $t['test_code'], false);
?>
<body>
<div class="doc-bar"><a class="btn btn-light" href="lab_results.php"><i class="fa-solid fa-arrow-left"></i> Back</a><button class="btn btn-primary" data-print><i class="fa-solid fa-print"></i> Print report</button></div>
<article class="doc report">
  <header class="report-head"><img src="assets/img/logo.png" alt=""><div><h1><?= e(setting('pharmacy_name')) ?></h1><p><?= e(setting('slogan')) ?></p><?php if ($contact): ?><p><?= e($contact) ?></p><?php endif ?></div><div class="ms-auto text-end"><strong>Laboratory report</strong><p><?= e($t['test_code']) ?></p></div></header>
  <h2 class="mt-0">Patient</h2>
  <dl class="detail"><?php foreach (['Full name' => $t['full_name'], 'Patient ID' => $t['patient_code'], 'Gender' => $t['gender'], 'Age' => $t['age'] . ' years', 'Phone' => $t['phone'], 'Address' => $t['address'], 'Referring doctor' => $t['referring_doctor']] as $k => $v): if ($v !== ''): ?><div><dt><?= $k ?></dt><dd><?= e($v) ?></dd></div><?php endif; endforeach ?></dl>
  <h2>Result</h2>
  <table class="table table-bordered"><thead><tr><th>Test</th><th>Result</th><th>Reference range</th></tr></thead><tbody><tr><td><strong><?= e($t['test_name']) ?></strong><small><?= e($t['category']) ?>, <?= e(mb_strtolower($t['sample_type'])) ?></small></td>
    <td><?= $t['status'] === 'Completed' ? '' : lab_badge($t['status']) ?> <strong><?= e(result_text($t)) ?></strong></td><td><?= e($t['reference_range'] ?: 'Not applicable') ?></td></tr></tbody></table>
  <dl class="detail mt-3"><div><dt>Test date</dt><dd><?= e(fdate($t['test_date'])) ?></dd></div><div><dt>Result recorded</dt><dd><?= e(fdatetime($t['resulted_at'])) ?></dd></div></dl>
  <?php if ($t['notes']): ?><h2>Notes</h2><p><?= nl2br(e($t['notes'])) ?></p><?php endif ?>
  <div class="signatures"><div><strong><?= e($t['resulted'] ?? '') ?></strong><small>Laboratory staff</small></div>
    <div><?php if ($t['verified_at']): ?><strong><?= e($t['verified']) ?></strong><small>Authorized verification, <?= e(fdatetime($t['verified_at'])) ?></small><?php else: ?><strong>Not yet verified</strong><small>Authorized verification: signature and date</small><?php endif ?></div></div>
</article>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body></html>
