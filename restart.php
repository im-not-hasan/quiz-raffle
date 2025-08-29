<?php
session_start();

// Clear all session data
$_SESSION = [];

// Kill the session cookie too (best practice)
if (ini_get('session.use_cookies')) {
  $params = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

// Destroy the session
session_destroy();

// Go to your landing page (which links to register.php)
header('Location: index.php');
exit;
