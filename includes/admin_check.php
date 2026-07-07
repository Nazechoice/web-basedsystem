<?php
include("auth_check.php");

if (!portal_is_admin()) {
    die("Access Denied!");
}
?>
