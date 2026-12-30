<?php
/** Tells app.js how many seconds the session has left. Only ?extend=1 counts as activity. */
require __DIR__ . '/includes/bootstrap.php';
if (isset($_GET['extend'])) {
    current_user();
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['left' => session_seconds_left()]);
