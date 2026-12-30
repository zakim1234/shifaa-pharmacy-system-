<?php
/**
 * User registration for new staff. Anyone can open this page, so the account is saved as
 * "Not active" and an administrator activates it in Staff Management.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/staff.php';
require __DIR__ . '/includes/site.php';

if (current_user()) {
    redirect(can('add_staff') ? 'staff_form.php' : home_url());
}

$types = array_column(rows('SELECT id, name FROM roles ORDER BY name'), 'name', 'id');
if (is_post()) {
    run_actions(['register' => function () use ($types) {
        limit_attempts('#register', 10);
        $data = user_details(0, true);
        $role = in_id('role_id');
        if (!isset($types[$role])) {
            throw new UserError('Choose a User Type.');
        }
        $data['password_hash'] = check_new_password((string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirm'] ?? ''));
        // Never taken from the form: otherwise visitors could activate themselves.
        $data += ['position' => $types[$role], 'status' => 'inactive', 'pending_approval' => 1];
        $data['picture'] = store_picture('picture', 'users');
        try {
            $id = transaction(function () use ($data, $role) {
                $id = insert_user($data);
                q('INSERT INTO user_permissions (user_id, permission_key) SELECT ?, permission_key FROM role_permissions WHERE role_id=?', [$id, $role]);
                log_activity('Account', 'Registered', $data['full_name'], $id);
                return $id;
            });
        } catch (Throwable $ex) {
            delete_picture($data['picture'], 'users');
            throw $ex;
        }
        note_attempt('#register');
        return ["Your account was created with ID $id. You can sign in after an administrator activates it.", 'login.php'];
    }]);
}

$nextId = (int) val('SELECT COALESCE(MAX(id),0)+1 FROM users');
site_header('Sign up');
?>
<form class="card card-pad" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="register">
  <h1 class="h4">User registration</h1>
  <p class="text-secondary">Create a staff account. Fields marked * are required.</p>
  <?= user_picture_field(null) ?>
  <div class="row g-3">
    <?= field('auto_id', 'ID', 'readonly tabindex="-1"', 'text', (string) $nextId, 'col-md-6', 'Given automatically when you submit') ?>
    <?= user_fields(fn(string $k) => old($k), true) ?>
    <?= field('password', 'Password', 'required minlength="6" maxlength="72" autocomplete="new-password"', 'password', '', 'col-md-6', 'At least 6 characters, with letters') ?>
    <?= field('password_confirm', 'Confirm Password', 'required minlength="6" maxlength="72" autocomplete="new-password"', 'password') ?>
    <?= select_field('role_id', 'User Type', $types, old('role_id'), 'Choose', 'required') ?>
    <?= select_field('status', 'User Status', ['active' => 'Active', 'inactive' => 'Not active'], 'inactive', '', 'disabled title="An administrator activates new accounts"') ?>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Submit</button><button type="reset" class="btn btn-light">Reset</button></div>
  <p class="mt-3 mb-0">Already have an account? <a href="login.php">Login</a></p>
</form>
<?php site_footer();
