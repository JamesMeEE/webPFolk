<?php
require_once 'config.php';

if (isLoggedIn()) {
    logActivity($pdo, 'LOGOUT', 'ออกจากระบบ');
}

session_destroy();
header('Location: login.php');
exit;
?>
