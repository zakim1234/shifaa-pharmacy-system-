<?php
declare(strict_types=1);

const LAB_STATUSES = ['Pending', 'Positive', 'Negative', 'Completed'];
const LAB_CATEGORIES = ['Haematology', 'Clinical Chemistry', 'Serology', 'Parasitology', 'Microbiology', 'Urinalysis', 'Hormones', 'Other'];
const LAB_SAMPLES = ['Blood', 'Serum', 'Urine', 'Stool', 'Sputum', 'Swab', 'Other'];

/** Suggestions only: name => [category, sample, unit]. Reference ranges are left for the laboratory to enter. */
const LAB_CATALOGUE = [
    'Malaria (RDT)' => ['Parasitology', 'Blood', ''], 'Malaria (Blood smear)' => ['Parasitology', 'Blood', ''],
    'HIV Test' => ['Serology', 'Blood', ''], 'Hepatitis B (HBsAg)' => ['Serology', 'Serum', ''], 'Hepatitis C (HCV)' => ['Serology', 'Serum', ''],
    'H. pylori' => ['Serology', 'Serum', ''], 'Typhoid (Widal)' => ['Serology', 'Serum', ''], 'Syphilis (VDRL)' => ['Serology', 'Serum', ''],
    'Pregnancy (hCG)' => ['Hormones', 'Urine', ''], 'Blood Glucose (Fasting)' => ['Clinical Chemistry', 'Blood', 'mg/dL'], 'Blood Glucose (Random)' => ['Clinical Chemistry', 'Blood', 'mg/dL'],
    'HbA1c' => ['Clinical Chemistry', 'Blood', '%'], 'Haemoglobin' => ['Haematology', 'Blood', 'g/dL'], 'Complete Blood Count' => ['Haematology', 'Blood', ''], 'Blood Group' => ['Haematology', 'Blood', ''],
    'ESR' => ['Haematology', 'Blood', 'mm/hr'], 'Creatinine' => ['Clinical Chemistry', 'Serum', 'mg/dL'], 'Total Cholesterol' => ['Clinical Chemistry', 'Serum', 'mg/dL'],
    'TSH' => ['Hormones', 'Serum', 'mIU/L'], 'Urinalysis' => ['Urinalysis', 'Urine', ''], 'Stool Examination' => ['Parasitology', 'Stool', ''],
];

function lab_catalogue_list(): string
{
    $html = '<datalist id="testList">';
    foreach (LAB_CATALOGUE as $name => [$category, $sample, $unit]) {
        $html .= '<option value="' . e($name) . '" data-category="' . e($category) . '" data-sample_type="' . e($sample) . '" data-unit="' . e($unit) . '">';
    }
    return $html . '</datalist>';
}

/** Active staff who may enter results. */
function lab_staff_options(): array
{
    return array_column(rows("SELECT u.id, u.full_name FROM users u WHERE u.status='active' AND u.deleted_at IS NULL AND (u.is_admin=1 OR EXISTS
        (SELECT 1 FROM user_permissions p WHERE p.user_id=u.id AND p.permission_key='enter_lab_results')) ORDER BY u.full_name"), 'full_name', 'id');
}

function patient_fields(): string
{
    return field('full_name', 'Full Name', 'required maxlength="120"') . select_field('gender', 'Gender', ['Male' => 'Male', 'Female' => 'Female'], '', 'Choose', 'required', 'col-md-3')
        . field('age', 'Age (years)', 'required min="0" max="130" step="1"', 'number', '', 'col-md-3') . field('phone', 'Phone Number', 'maxlength="30"', 'tel') . field('address', 'Address', 'maxlength="255"')
        . field('registration_date', 'Registration Date', 'required max="' . date('Y-m-d') . '"', 'date') . field('referring_doctor', 'Referring Doctor', 'maxlength="120"') . field('notes', 'Additional Notes', 'maxlength="2000"', 'textarea', '', 'col-12');
}

/** Creates or updates a patient and returns [id, code]. */
function save_patient(): array
{
    demand('register_patients');
    $id = in_id('id');
    if ($id) {
        demand('view_patients');
    }
    $data = ['full_name' => in_text('full_name', 'Full Name', 120, true), 'gender' => in_choice('gender', 'Gender', ['Male', 'Female']), 'age' => in_int('age', 'Age', 0, 130),
        'phone' => in_phone('phone', 'Phone Number'), 'address' => in_text('address', 'Address', 255), 'registration_date' => in_date('registration_date', 'Registration Date', true),
        'referring_doctor' => in_text('referring_doctor', 'Referring Doctor', 120), 'notes' => in_text('notes', 'Additional Notes', 2000)];
    return transaction(function () use ($id, $data) {
        if ($id) {
            q('UPDATE patients SET ' . implode('=?, ', array_keys($data)) . '=? WHERE id=?', [...array_values($data), $id]);
        } else {
            q('INSERT INTO patients (' . implode(',', array_keys($data)) . ', created_by) VALUES (?,?,?,?,?,?,?,?,?)', [...array_values($data), current_user()['id']]);
            $id = (int) db()->lastInsertId();
            q('UPDATE patients SET patient_code=? WHERE id=?', [sprintf('PT-%06d', $id), $id]);
            $isNew = true;
        }
        $code = (string) val('SELECT patient_code FROM patients WHERE id=?', [$id]);
        log_activity('Laboratory', isset($isNew) ? 'Registered patient' : 'Edited patient', $code);
        return [$id, $code];
    });
}

/** Only a patient without tests can be deleted: laboratory results are medical records. */
function delete_patient(): string
{
    demand('register_patients');
    demand('view_patients');
    return transaction(function () {
        $pt = row('SELECT * FROM patients WHERE id=? FOR UPDATE', [in_id('id')]) ?? throw new UserError('That patient no longer exists.');
        if (val('SELECT 1 FROM lab_tests WHERE patient_id=? LIMIT 1', [$pt['id']])) {
            throw new UserError("{$pt['patient_code']} has laboratory tests, so the record must be kept.");
        }
        q('DELETE FROM patients WHERE id=?', [$pt['id']]);
        log_activity('Laboratory', 'Deleted patient', $pt['patient_code']);
        return "{$pt['patient_code']} was deleted.";
    });
}

/** Deletes a test ordered by mistake. Once a result was ever saved, the test is kept. */
function delete_test(): string
{
    demand('add_lab_tests');
    return transaction(function () {
        $t = row('SELECT * FROM lab_tests WHERE id=? FOR UPDATE', [in_id('id')]) ?? throw new UserError('That test no longer exists.');
        if ($t['status'] !== 'Pending' || val('SELECT 1 FROM lab_result_history WHERE lab_test_id=? LIMIT 1', [$t['id']])) {
            throw new UserError("{$t['test_code']} already has a result, so it must be kept.");
        }
        q('DELETE FROM lab_tests WHERE id=?', [$t['id']]);
        log_activity('Laboratory', 'Deleted laboratory test', $t['test_code']);
        return "{$t['test_code']} was deleted.";
    });
}

function delete_test_button(array $t): string
{
    return $t['status'] === 'Pending' && can('add_lab_tests') ? action_button('delete_test', (int) $t['id'], 'Delete', 'fa-trash', "Delete the test {$t['test_code']}?") : '';
}

function test_modal(bool $pickPatient): void
{
    $patients = $pickPatient ? array_column(rows("SELECT id, CONCAT(full_name, ' (', patient_code, ')') AS label FROM patients ORDER BY id DESC LIMIT 2000"), 'label', 'id') : [];
    echo lab_catalogue_list();
    form_modal('testModal', 'Add laboratory test', 'add_test',
        ($pickPatient ? select_field('patient_id', 'Patient', $patients, '', 'Choose a patient', 'required', 'col-12') : '<input type="hidden" name="patient_id">')
        . field('test_name', 'Test Name', 'required maxlength="120" list="testList" data-fill-from-list autocomplete="off"', 'text', '', 'col-12', 'Pick a common test or type your own')
        . select_field('category', 'Test Category', array_combine(LAB_CATEGORIES, LAB_CATEGORIES), '', 'Choose', 'required') . select_field('sample_type', 'Sample Type', array_combine(LAB_SAMPLES, LAB_SAMPLES), '', 'Choose', 'required')
        . field('test_date', 'Test Date', 'required', 'date') . select_field('assigned_to', 'Assigned Laboratory Staff', lab_staff_options(), '', 'Not assigned')
        . field('unit', 'Unit', 'maxlength="40" placeholder="For example, mg/dL"') . field('reference_range', 'Reference Range', 'maxlength="120" placeholder="For numeric tests"') . field('notes', 'Notes', 'maxlength="2000"', 'textarea', '', 'col-12'), 'Add test');
}

function add_test(): string
{
    demand('add_lab_tests');
    $patient = in_id('patient_id');
    if (!$patient || !val('SELECT 1 FROM patients WHERE id=?', [$patient])) {
        throw new UserError('Choose a patient.');
    }
    $staff = in_id('assigned_to');
    if ($staff && !isset(lab_staff_options()[$staff])) {
        throw new UserError('Choose a laboratory staff member from the list.');
    }
    $data = [$patient, in_text('test_name', 'Test Name', 120, true), in_choice('category', 'Test Category', LAB_CATEGORIES), in_choice('sample_type', 'Sample Type', LAB_SAMPLES), in_date('test_date', 'Test Date', true),
        $staff, in_text('unit', 'Unit', 40), in_text('reference_range', 'Reference Range', 120), in_text('notes', 'Notes', 2000), current_user()['id']];
    return transaction(function () use ($data) {
        q('INSERT INTO lab_tests (patient_id, test_name, category, sample_type, test_date, assigned_to, unit, reference_range, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)', $data);
        $id = (int) db()->lastInsertId();
        $code = sprintf('LT-%06d', $id);
        q('UPDATE lab_tests SET test_code=? WHERE id=?', [$code, $id]);
        log_activity('Laboratory', 'Added laboratory test', "$code: {$data[1]}");
        return "$code was added and is awaiting a result.";
    });
}

function can_edit_result(array $t): bool { return can($t['status'] === 'Pending' ? 'enter_lab_results' : 'edit_lab_results'); }

/** Staff choose the result; the system never works out Positive or Negative from a value. */
function save_result(): string
{
    return transaction(function () {
        $t = row('SELECT * FROM lab_tests WHERE id=? FOR UPDATE', [in_id('id')]) ?? throw new UserError('That test no longer exists.');
        demand($t['status'] === 'Pending' ? 'enter_lab_results' : 'edit_lab_results');
        $status = in_choice('status', 'Result Status', LAB_STATUSES);
        $value = in_text('result_value', 'Result', 255);
        if ($status === 'Completed' && $value === '') {
            throw new UserError('Enter the result value, or choose Positive or Negative.');
        }
        if ($status === 'Pending' && $value !== '') {
            throw new UserError('Choose Positive, Negative or Completed to record this result.');
        }
        $unit = in_text('unit', 'Unit', 40);
        $range = in_text('reference_range', 'Reference Range', 120);
        // Any change withdraws the earlier verification: it applied to the old result.
        q('UPDATE lab_tests SET status=?, result_value=?, unit=?, reference_range=?, notes=?, resulted_by=?, resulted_at=IF(?=\'Pending\', NULL, NOW()), verified_by=NULL, verified_at=NULL WHERE id=?',
            [$status, $value, $unit, $range, in_text('notes', 'Notes', 2000), $status === 'Pending' ? null : current_user()['id'], $status, $t['id']]);
        q('INSERT INTO lab_result_history (lab_test_id, status, result_value, unit, reference_range, user_id) VALUES (?,?,?,?,?,?)', [$t['id'], $status, $value, $unit, $range, current_user()['id']]);
        log_activity('Laboratory', $t['status'] === 'Pending' ? 'Entered laboratory result' : 'Changed laboratory result', $t['test_code']);
        return "The result for {$t['test_code']} was saved.";
    });
}

function verify_result(): string
{
    demand('edit_lab_results');
    $id = in_id('id');
    $done = q("UPDATE lab_tests SET verified_by=?, verified_at=NOW() WHERE id=? AND status<>'Pending' AND verified_at IS NULL", [current_user()['id'], $id]);
    if (!$done->rowCount()) {
        throw new UserError('Only an unverified test with a result can be verified.');
    }
    $code = val('SELECT test_code FROM lab_tests WHERE id=?', [$id]);
    log_activity('Laboratory', 'Verified laboratory result', $code);
    return "$code is verified and complete.";
}

function result_modal(): void
{
    form_modal('resultModal', 'Enter result', 'save_result',
        '<input type="hidden" name="heading"><div class="col-12"><strong data-text="heading"></strong></div>'
        . select_field('status', 'Result Status', array_combine(LAB_STATUSES, ['Pending', 'Positive', 'Negative', 'Completed (value or text result)']), '', '', 'required', 'col-12')
        . field('result_value', 'Result', 'maxlength="255" placeholder="Number or finding"', 'text', '', 'col-md-5') . field('unit', 'Unit', 'maxlength="40"', 'text', '', 'col-md-3') . field('reference_range', 'Reference Range', 'maxlength="120"', 'text', '', 'col-md-4')
        . field('notes', 'Notes', 'maxlength="2000"', 'textarea', '', 'col-12'), 'Save result');
}

/** Row buttons shared by every list of tests. $t needs full_name (the patient). */
function test_actions(array $t): string
{
    $html = '';
    if (can_edit_result($t)) {
        $pending = $t['status'] === 'Pending';
        $html .= modal_button('resultModal', $pending ? 'Enter result' : 'Edit result', $pending ? 'fa-vial-circle-check' : 'fa-pen', array_intersect_key($t, array_flip(['id', 'status', 'result_value', 'unit', 'reference_range', 'notes'])) + ['heading' => "{$t['test_name']}, {$t['full_name']} ({$t['test_code']})"], 'btn-row', $pending ? 'Enter result' : 'Edit result', true);
    }
    if ($t['status'] !== 'Pending' && !$t['verified_at'] && can('edit_lab_results')) {
        $html .= action_button('verify', (int) $t['id'], 'Verify result', 'fa-user-check', "Verify the result for {$t['test_code']}? Your name will appear on the report.", 'btn-row');
    }
    if ($t['status'] !== 'Pending' && can('print_lab_reports')) {
        $html .= '<a class="btn-row" target="_blank" rel="noopener" href="lab_report.php?id=' . (int) $t['id'] . '" title="Laboratory report" aria-label="Laboratory report for ' . e($t['test_code']) . '"><i class="fa-solid fa-print"></i></a>';
    }
    return $html;
}

/** A test is finished once its result is verified, or when it was recorded with the status Completed. */
const TEST_COMPLETED = "(t.status='Completed' OR t.verified_at IS NOT NULL)";

/** The next step for a test in the laboratory list. The Positive or Negative result is never replaced. */
function test_progress(array $t): string
{
    if ($t['verified_at']) {
        return $t['status'] === 'Completed' ? '' : badge('COMPLETED', 'gray', 'fa-circle-check');
    }
    if ($t['status'] === 'Pending') {
        return can_edit_result($t) ? modal_button('resultModal', 'Enter result', 'fa-vial-circle-check', array_intersect_key($t, array_flip(['id', 'status', 'result_value', 'unit', 'reference_range', 'notes'])) + ['heading' => "{$t['test_name']}, {$t['full_name']} ({$t['test_code']})"], 'btn btn-light btn-sm', 'Enter result') : '';
    }
    return $t['status'] !== 'Completed' && can('edit_lab_results')
        ? action_button('verify', (int) $t['id'], 'Complete', 'fa-check', "Complete {$t['test_code']} with the result {$t['status']}? Your name will appear on the report as the person who verified it.", 'btn btn-light btn-sm', false) : '';
}

function result_text(array $t): string { return trim($t['result_value'] . ' ' . ($t['result_value'] !== '' ? $t['unit'] : '')); }

/** Filters shared by the two test lists. */
function test_filters(): array
{
    $where = [];
    if (($s = get_str('q')) !== '') {
        $where[] = ['t.test_code LIKE ? OR t.test_name LIKE ? OR p.full_name LIKE ? OR p.patient_code LIKE ?', like($s), like($s), like($s), like($s)];
    }
    if (is_date(get_str('from'))) {
        $where[] = ['t.test_date >= ?', get_str('from')];
    }
    if (is_date(get_str('to'))) {
        $where[] = ['t.test_date <= ?', get_str('to')];
    }
    return $where;
}

const TEST_COLS = 't.*, p.full_name, p.patient_code, a.full_name AS assigned, r.full_name AS resulted, v.full_name AS verified';
const TEST_FROM = 'lab_tests t JOIN patients p ON p.id=t.patient_id LEFT JOIN users a ON a.id=t.assigned_to LEFT JOIN users r ON r.id=t.resulted_by LEFT JOIN users v ON v.id=t.verified_by';
