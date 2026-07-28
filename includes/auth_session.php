<?php
// includes/auth_session.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function checkLoggedIn()
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        session_unset();
        session_destroy();
        header("Location: /Att-mgmt/login.php");
        exit();
    }
}

/**
 * Check role authorization
 */
function checkRole(array $allowed_roles)
{
    checkLoggedIn();

    if (!in_array($_SESSION['role'], $allowed_roles, true)) {
        header("HTTP/1.1 403 Forbidden");
        echo "Access Denied";
        exit();
    }
}

/**
 * Redirect user after login
 */
function redirectBasedOnRole($role)
{
    if (!$role) {
        header("Location: /Att-mgmt/login.php");
        exit();
    }

    switch ($role) {
        case 'admin':
            header("Location: /Att-mgmt/admin/dashboard.php");
            break;

        case 'staff':
            header("Location: /Att-mgmt/staff/dashboard.php");
            break;

        case 'student':
            header("Location: /Att-mgmt/student/dashboard.php");
            break;

        default:
            session_unset();
            session_destroy();
            header("Location: /Att-mgmt/login.php");
    }
    exit();

}

/* ========= VALIDATION HELPERS ========= */

function isValidEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function isStrongPassword($password)
{
    $blocked = ['1234','123456','password','admin','admin123'];
    if (in_array(strtolower($password), $blocked)) return false;

    return preg_match(
        '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/',
        $password
    );
}

