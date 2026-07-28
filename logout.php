<?php
session_start();

/* Destroy session completely */
$_SESSION = [];
session_unset();
session_destroy();

/* Prevent browser cache */
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

/* Redirect to LANDING PAGE */
header("Location: /Att-mgmt/index.php");
exit();
