<?php
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    logAction($conn, $_SESSION['user_id'], "Logged out of system");
}

session_destroy();
header("Location: login.php");
exit();