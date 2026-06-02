<?php
// logout.php
session_start();

// 1. Clear all session variables
$_SESSION = array();
session_unset();

// 2. Destroy the session cookie in the browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Destroy the server-side session
session_destroy();
session_write_close();

// Prevent caching to ensure the browser doesn't load a cached version of this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// 4. Send the user back to the login page
header("Location: login.php");
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="refresh" content="0;url=login.php">
    <title>Logging out...</title>
</head>
<body>
    <script>window.location.href = "login.php";</script>
    <p>Logging out, please wait... If you are not redirected, <a href="login.php">click here</a>.</p>
</body>
</html>