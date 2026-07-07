<?php
include("auth.php");

// Safety check in case logout/session clearing didn't fully remove the user
if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
    header('Location: ../auth/login.php');
    exit();
}

if (!portal_is_admin()) {
    header("Location: ../user/dashboard.php");
    exit();
}
?>
