<?php
/** Forgot password: records a request that administrators see and answer in Staff Management. */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth_frame.php';

if (current_user()) {
    redirect('profile.php');
}
if (is_post()) {
    run_actions(['request' => function () {
        limit_attempts('#forgot', 5);
        $username = mb_strtolower(in_text('username', 'Username', 60, true));
        $email = in_email('email', 'Email', true);
        note_attempt('#forgot');
        q("UPDATE users SET password_reset_requested_at=NOW() WHERE username=? AND email=? AND deleted_at IS NULL", [$username, $email]);
        // The same answer either way, so this page never reveals who has an account.
        return ['If those details match an account, the administrator has been asked to reset its password. Contact them for your new password.', 'login.php'];
    }]);
}
html_head('Forgot password');
?>
<body class="auth">
<?= theme_button('auth-theme') ?>
<?php auth_open() ?>
  <form method="post">
    <h1>Forgot password</h1>
    <p class="auth-lead">Ask the administrator for a new one</p>
    <?php show_flash() ?>
    <?= csrf_field() ?><input type="hidden" name="action" value="request">
    <div class="input-icon"><i class="fa-solid fa-user"></i><input class="form-control" name="username" maxlength="60" value="<?= e(old('username')) ?>" placeholder="Username" aria-label="Username" autocomplete="username" required autofocus></div>
    <div class="input-icon"><i class="fa-solid fa-envelope-open"></i><input class="form-control" type="email" name="email" maxlength="190" value="<?= e(old('email')) ?>" placeholder="Email" aria-label="Email" autocomplete="email" required></div>
    <button class="btn btn-primary">Send request</button>
    <p class="auth-help"><a href="login.php">Back to login</a></p>
  </form>
<?php auth_close('Need help?', 'Your administrator sets a new password for you, then you can sign in again.') ?>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body></html>
