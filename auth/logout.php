<?php

// Logout must fully clear session data and session cookie,
// otherwise user/admin pages may still see the old `$_SESSION['user']`.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session values
$_SESSION = [];

// Expire common session cookies (PHP may also use a different session name,
// but MSSNSESSID is used by the app).
$cookieNames = [session_name(), 'MSSNSESSID'];
foreach ($cookieNames as $cookieName) {
    if (!empty($cookieName)) {
        setcookie($cookieName, '', time() - 3600, '/');
    }
}

// Destroy server-side session
session_destroy();

// Redirect to correct login page (relative to this file)
header('Location: ../auth/login.php');
exit();
