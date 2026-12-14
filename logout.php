<?php
/**
 * logout.php — ends the session and returns to the staff login page.
 */
declare(strict_types=1);
require __DIR__ . '/php/init.php';
$_SESSION = [];
session_destroy();
redirect('login.php');