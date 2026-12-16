<?php
session_name('GULFOPTICS_SESSION_V2');
session_start();
require_once __DIR__ . '/config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    if ($pw === get_app_password()) {
        session_regenerate_id(true);
        $_SESSION['gulf_optics_logged_in'] = true;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Incorrect password. Try again.';
    }
}
if (!empty($_SESSION['gulf_optics_logged_in'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gulf Optics — Sign in</title>
<link rel="stylesheet" href="assets/style.css">
<link rel="icon" type="image/svg+xml" href="/assets/icon.svg">
<link rel="apple-touch-icon" href="/assets/icon.svg">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#101820">
</head>
<body>
<div id="login-screen">
  <form class="login-card" method="post">
    <div class="brandmark"></div>
    <h1>Gulf Optics</h1>
    <p class="tag">Order &amp; billing portal — staff sign-in</p>
    <input type="password" name="password" placeholder="Enter password" autofocus />
    <div class="login-err"><?= htmlspecialchars($error) ?></div>
    <button type="submit">Sign in</button>
    <p class="login-hint">Forgot password? Change it from Settings once signed in, or ask the admin to set the APP_PASSWORD variable.</p>
  </form>
</div>
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(error => {
      console.error('Gulf Optics app setup failed:', error);
    });
  });
}
</script>
</body>
</html>
