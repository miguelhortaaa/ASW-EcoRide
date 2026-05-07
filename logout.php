<?php
// Start the session if it hasn't been started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = array();

// If the session uses cookies, destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Optional: Add a logout message to show on the login page
// This requires the landingPage.php to check for this parameter
// $logoutMessage = urlencode("Sessão terminada com sucesso.");

// Redirect to the index page
header("Location: landingPage.php");
exit();
?>