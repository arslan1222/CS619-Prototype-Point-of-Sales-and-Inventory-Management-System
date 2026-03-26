<?php
// Include database connection
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user has specific role
function hasRole($role) {
    return (isset($_SESSION['user_role']) && $_SESSION['user_role'] == $role);
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    requireLogin();
    if (!hasRole('Admin')) {
        header('Location: index.php');
        exit();
    }
}

// Redirect if not cashier
function requireCashier() {
    requireLogin();
    if (!hasRole('Cashier')) {
        header('Location: index.php');
        exit();
    }
}

// Login function
function login($username, $password) {
    global $conn;

    $username = mysqli_real_escape_string($conn, $username);

    $query = "SELECT * FROM users WHERE username = '$username' AND status = 1 LIMIT 1";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);

        // If passwords are stored hashed (recommended)
        if (password_verify($password, $user['password'])) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['full_name'];

            return true;
        }
    }

    return false;
}


// Logout function
function logout() {
    session_destroy();
    header('Location: login.php');
    exit();
}
?>