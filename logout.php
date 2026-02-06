<?php
require_once 'config.php';
startSession();

// Check if user is logged in
if (!checkAuth(getDBConnection())) {
    header('Location: login.php');
    exit;
}

// Logout user
logoutUser(getDBConnection());

// Redirect to home page
header('Location: index.php');
exit;
?>