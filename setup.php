<?php
declare(strict_types=1);

/** One-time installer. Works from the browser or with
 *  php setup.php "Full Name" email@example.com password */

require __DIR__ . '/includes/core.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/install.php';
require __DIR__ . '/includes/auth_frame.php';

function admin_from_form(): array
{
    return [
        'full_name' => in_text('full_name', 'Full Name', 120, true),
        'email' => in_email('email', 'Email', true),
        'password_hash' => check_new_password((string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirm'] ?? '')),
    ];
}

if (PHP_SAPI === 'cli') {
    if (is_installed()) {
        exit("Already installed.\n");
    }
    if ($argc !== 4) {
        exit("Usage: php setup.php \"Full Name\" email@example.com password\n");
    }
    [, $_POST['full_name'], $_POST['email'], $_POST['password']] = $argv;
    $_POST['password_confirm'] = $_POST['password'];
    try {
        install_system(admin_from_form());
    } catch (UserError $ex) {
        exit($ex->getMessage() . "\n");
    }
    exit("Installed database '{$config['db_name']}'.\n");
}

start_session();
if (is_installed()) {
    redirect('login.php');
}
$error = '';
if (is_post()) {
    try {
        if (!csrf_valid((string) ($_POST['_csrf'] ?? ''))) {
            throw new UserError('The page expired. Please try again.');
        }
        install_system(admin_from_form());
        flash('success', 'Setup is complete. Sign in with the account you just created.');
        redirect('login.php');
    } catch (UserError $ex) {
        $error = $ex->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Set up Shifaa Pharmacy</title>
<link rel="icon" href="assets/img/logo.png">
<script src="assets/js/theme.js"></script>
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/fontawesome.min.css">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/solid.min.css">
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth">
<?php auth_open() ?>
<form method="post">
  <h1>Set up the system</h1>
  <p class="auth-lead">Create the administrator account</p>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif ?>
  <?= csrf_field() ?>
  <?php $typed = fn(string $k) => is_string($_POST[$k] ?? null) ? e($_POST[$k]) : ''; ?>
  <div class="input-icon"><i class="fa-solid fa-user"></i><input class="form-control" name="full_name" value="<?= $typed('full_name') ?>" maxlength="120" placeholder="Full name" aria-label="Full name" autocomplete="name" required autofocus></div>
  <div class="input-icon"><i class="fa-solid fa-envelope-open"></i><input class="form-control" type="email" name="email" value="<?= $typed('email') ?>" maxlength="190" placeholder="Email" aria-label="Email" autocomplete="username" required></div>
  <div class="input-icon"><i class="fa-solid fa-lock"></i><input class="form-control" type="password" name="password" minlength="6" maxlength="72" placeholder="Password, with letters" aria-label="Password" autocomplete="new-password" required></div>
  <div class="input-icon"><i class="fa-solid fa-lock"></i><input class="form-control" type="password" name="password_confirm" minlength="6" maxlength="72" placeholder="Confirm password" aria-label="Confirm password" autocomplete="new-password" required></div>
  <button class="btn btn-primary">Create system</button>
</form>
<?php auth_close('Welcome!', 'Choose your account and your pharmacy system is ready.') ?>
</body></html>
