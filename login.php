<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth_frame.php';

if (current_user()) {
    redirect(home_url());
}
if (is_post()) {
    run_actions(['login' => function () {
        $login = in_text('login', 'Username', 190, true);
        $password = (string) ($_POST['password'] ?? '');
        if ($password === '') {
            throw new UserError('Password is required.');
        }
        attempt_login($login, $password, isset($_POST['remember']));
        $to = $_SESSION['intended'] ?? 'login.php';
        unset($_SESSION['intended']);
        redirect($to);
    }]);
}
if (!empty($_SESSION['expired'])) {
    $notice = ['warning', 'fa-clock', 'Your session expired after ' . $config['idle_minutes'] . ' minutes without activity. Please sign in again.'];
} elseif (isset($_GET['signed_out'])) {
    $notice = ['success', 'fa-circle-check', 'You have been logged out.'];
}
html_head('Sign in');
?>
<body class="auth">
<?= theme_button('auth-theme') ?>
<?php auth_open() ?>
  <form method="post">
    <h1>Hello!</h1>
    <p class="auth-lead">Sign in to your pharmacy account</p>
    <?php if (isset($notice)): ?><div class="alert alert-<?= $notice[0] ?>" role="alert"><i class="fa-solid <?= $notice[1] ?>"></i> <?= e($notice[2]) ?></div><?php endif ?>
    <?php show_flash() ?>
    <?= csrf_field() ?><input type="hidden" name="action" value="login">
    <div class="input-icon"><i class="fa-solid fa-user"></i><input class="form-control" name="login" maxlength="190" value="<?= e(old('login', is_string($_COOKIE[USERNAME_COOKIE] ?? null) ? $_COOKIE[USERNAME_COOKIE] : '')) ?>" placeholder="Username" aria-label="Username or email" autocomplete="username" required autofocus></div>
    <div class="input-icon password-wrap"><i class="fa-solid fa-lock"></i><input class="form-control" type="password" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password" required><button type="button" data-toggle-password aria-label="Show password"><i class="fa-solid fa-eye"></i></button></div>
    <div class="auth-options"><label class="form-check auth-remember"><input class="form-check-input" type="checkbox" name="remember" value="1"><span>Remember me</span></label><a href="forgot_password.php">Forgot password?</a></div>
    <button class="btn btn-primary">Sign in</button>
    <p class="auth-help">New here? <a href="register.php">Sign up</a> &nbsp;·&nbsp; <a href="index.php">Home page</a></p>
  </form>
<?php auth_close('Welcome back!', 'Your pharmacy’s medicines, sales and laboratory in one place.') ?>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body></html>
