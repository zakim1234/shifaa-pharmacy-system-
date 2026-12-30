<?php
/** Ends the session and removes every cookie the system set. */
require __DIR__ . '/includes/bootstrap.php';
if (is_post() && csrf_valid((string) ($_POST['_csrf'] ?? ''))) {
    logout();
    redirect('login.php?signed_out=1');
}
redirect('login.php');
