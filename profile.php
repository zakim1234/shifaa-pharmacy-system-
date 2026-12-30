<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

if (is_post()) {
    run_actions([
        'details' => function () use ($user) {
            $data = in_person_name() + ['sex' => in_choice('sex', 'Sex', ['Male', 'Female']), 'phone' => in_phone('phone', 'Phone Number')];
            // Staff sign-in emails are managed by the administrator, who can change only their own here.
            if ($user['is_admin']) {
                $data['email'] = in_email('email', 'Email', true);
            }
            $picture = store_picture('picture', 'users');
            if ($picture || isset($_POST['remove_picture'])) {
                $data['picture'] = $picture;
            }
            try {
                q('UPDATE users SET ' . implode('=?, ', array_keys($data)) . '=? WHERE id=?', [...array_values($data), $user['id']]);
            } catch (Throwable $ex) {
                delete_picture($picture, 'users'); // Nothing was saved, so the new file has no owner.
                throw $ex;
            }
            if (array_key_exists('picture', $data)) {
                delete_picture($user['picture'], 'users');
            }
            log_activity('Account', 'Updated own profile');
            return 'Your profile was updated.';
        },
        'password' => function () use ($user) {
            if (!password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])) {
                throw new UserError('Your current password is incorrect.');
            }
            $new = (string) ($_POST['password'] ?? '');
            $hash = check_new_password($new, (string) ($_POST['password_confirm'] ?? ''));
            set_password((int) $user['id'], $hash);
            $_SESSION['pw_mark'] = password_mark(['password_hash' => $hash]);
            unset($_SESSION['weak_password']);
            log_activity('Account', 'Changed own password');
            return 'Your password was changed. Other devices were signed out.';
        },
    ]);
}
layout_header('My profile', '', $user['position']);
?>
<div class="two-col">
  <form class="card card-pad" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="details"><h2 class="form-section">Details</h2>
    <?= user_picture_field($user['picture']) ?>
    <div class="row g-3"><?= field('first_name', 'First Name', 'required maxlength="50"', 'text', old('first_name', $user['first_name'])) ?><?= field('last_name', 'Last Name', 'required maxlength="60"', 'text', old('last_name', $user['last_name'])) ?><?= select_field('sex', 'Sex', ['Male' => 'Male', 'Female' => 'Female'], old('sex', $user['sex']), 'Choose', 'required') ?><?= field('email', 'Email', $user['is_admin'] ? 'required maxlength="190"' : 'readonly', 'email', old('email', $user['email']), 'col-12', $user['is_admin'] ? 'Used to sign in' : 'Ask an administrator to change this') ?><?= field('phone', 'Phone Number', 'maxlength="30"', 'tel', old('phone', $user['phone']), 'col-12') ?></div><div class="mt-4"><button class="btn btn-primary">Save details</button></div></form>
  <form class="card card-pad" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password"><h2 class="form-section">Password</h2>
    <div class="row g-3"><?= field('current_password', 'Current Password', 'required autocomplete="current-password"', 'password', '', 'col-12') ?><?= field('password', 'New Password', 'required minlength="6" maxlength="72" autocomplete="new-password"', 'password', '', 'col-12', 'At least 6 characters, with letters') ?><?= field('password_confirm', 'Confirm Password', 'required minlength="6" maxlength="72" autocomplete="new-password"', 'password', '', 'col-12') ?></div><div class="mt-4"><button class="btn btn-primary">Change password</button></div></form>
</div>
<?php layout_footer();
