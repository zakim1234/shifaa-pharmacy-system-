<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/lab.php';
require_permission('view_patients', 'register_patients');

$view = can('view_patients');
if (is_post()) {
    run_actions(['save' => function () use ($view) {
        $isNew = !in_id('id');
        [$id, $code] = save_patient();
        return [$isNew ? "Patient registered with ID $code." : "$code was updated.", $view ? ($isNew ? "patient_view.php?id=$id" : self_url()) : 'patients.php'];
    }, 'delete' => delete_patient(...)]);
}
$add = can('register_patients') ? modal_button('patientModal', 'Register patient', 'fa-user-plus', ['registration_date' => date('Y-m-d')]) : '';
layout_header('Patient Registration', 'patients', 'Laboratory patients and their details', $add);
if ($view):
    $where = [];
    if (($s = get_str('q')) !== '') {
        $where[] = ['p.full_name LIKE ? OR p.patient_code LIKE ? OR p.phone LIKE ?', like($s), like($s), like($s)];
    }
    if (is_date(get_str('from'))) { $where[] = ['p.registration_date >= ?', get_str('from')]; }
    if (is_date(get_str('to'))) { $where[] = ['p.registration_date <= ?', get_str('to')]; }
    $p = paged('p.*, (SELECT COUNT(*) FROM lab_tests t WHERE t.patient_id=p.id) AS tests', 'patients p', $where, 'p.id DESC');
?>
<div class="card">
  <form class="filters" data-auto-submit><input class="form-control" type="search" name="q" value="<?= e($s) ?>" placeholder="Search name, patient ID or phone" aria-label="Search patients"><label>From <input class="form-control" type="date" name="from" value="<?= e(get_str('from')) ?>"></label><label>To <input class="form-control" type="date" name="to" value="<?= e(get_str('to')) ?>"></label><button class="btn btn-light">Search</button></form>
  <div class="table-responsive"><table class="table"><thead><tr><th>Patient</th><th>Gender</th><th class="num">Age</th><th>Phone</th><th>Referring doctor</th><th>Registered</th><th class="num">Tests</th><th></th></tr></thead><tbody>
  <?php foreach ($p['rows'] as $r): ?>
  <tr><td><a href="patient_view.php?id=<?= (int) $r['id'] ?>"><strong><?= e($r['full_name']) ?></strong></a><small><?= e($r['patient_code']) ?></small></td><td><?= e($r['gender']) ?></td><td class="num"><?= (int) $r['age'] ?></td><td><?= e($r['phone'] ?: '—') ?></td><td><?= e($r['referring_doctor'] ?: '—') ?></td><td><?= e(fdate($r['registration_date'])) ?></td><td class="num"><?= (int) $r['tests'] ?></td>
    <td class="row-actions"><a class="btn-row" href="patient_view.php?id=<?= (int) $r['id'] ?>" title="View history" aria-label="View <?= e($r['full_name']) ?>"><i class="fa-solid fa-eye"></i></a><?= can('register_patients') ? modal_button('patientModal', 'Edit', 'fa-pen', array_diff_key($r, array_flip(['tests', 'created_by', 'created_at', 'patient_code'])), 'btn-row', 'Edit patient', true) . ($r['tests'] ? '' : action_button('delete', (int) $r['id'], 'Delete', 'fa-trash', "Delete the patient {$r['full_name']}?")) : '' ?></td></tr>
  <?php endforeach ?>
  <?= $p['rows'] ? '' : empty_row(8, $where ? 'No patients match these filters.' : 'No patients yet. Register the first one.') ?></tbody></table></div>
  <?php pager($p) ?>
</div>
<?php else: ?>
<div class="card empty-state"><i class="fa-solid fa-hospital-user"></i><h2>Register a patient</h2><p>You can register patients, but the patient list is limited to staff with the View Patients permission.</p></div>
<?php endif;
if (can('register_patients')) {
    form_modal('patientModal', 'Register patient', 'save', patient_fields(), 'Save patient', 'modal-lg');
}
layout_footer();
