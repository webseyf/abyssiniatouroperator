<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Admin Login Portal
 * Location: public/admin/login.php
 * ==============================================================================
 */

require_once __DIR__ . '/auth.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    header('Location: /admin/index.php');
    exit;
}

$error = '';
$redirect = $_GET['redirect'] ?? '/admin/index.php';

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $identity = $_POST['identity'] ?? '';
        $password = $_POST['password'] ?? '';
        
        $res = attempt_login($identity, $password);
        if ($res['success']) {
            $dest = !empty($_POST['redirect']) ? $_POST['redirect'] : '/admin/index.php';
            // Prevent open redirect
            if (!str_starts_with($dest, '/admin/')) {
                $dest = '/admin/index.php';
            }
            header('Location: ' . $dest);
            exit;
        } else {
            $error = $res['message'];
        }
    }
}

$loggedOutNotice = isset($_GET['logged_out']) ? 'You have been safely signed out.' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Portal Login — Abyssinian Tour Operator</title>
  <link rel="icon" type="image/png" href="/favicon.png">
  <link rel="stylesheet" href="/admin/css/admin.css">
  <meta name="robots" content="noindex, nofollow">
  <style>
    .login-container {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
      background: radial-gradient(circle at top, #251F19 0%, #14110E 100%);
    }
    .login-card {
      width: 100%;
      max-width: 420px;
      background-color: var(--admin-surface);
      border: 1px solid var(--admin-card-border);
      border-radius: 12px;
      padding: 2.5rem 2rem;
      box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
    }
    .login-logo {
      text-align: center;
      margin-bottom: 2rem;
    }
    .login-logo .brand-icon {
      margin: 0 auto 0.75rem auto;
      width: 48px;
      height: 48px;
      font-size: 1.4rem;
    }
    .login-logo h1 {
      font-family: var(--admin-font-serif);
      font-size: 1.4rem;
      color: #FFFFFF;
      letter-spacing: 0.5px;
    }
    .login-logo p {
      font-size: 0.85rem;
      color: var(--admin-gold);
      text-transform: uppercase;
      letter-spacing: 1px;
    }
    .login-help {
      margin-top: 1.5rem;
      text-align: center;
      font-size: 0.82rem;
      color: var(--admin-text-dim);
    }
    .login-help a {
      color: var(--admin-gold);
      text-decoration: none;
    }
    .notice-box {
      background: rgba(30, 94, 68, 0.2);
      border: 1px solid var(--admin-green);
      color: #7AD9B0;
      padding: 0.75rem 1rem;
      border-radius: 6px;
      margin-bottom: 1.5rem;
      font-size: 0.88rem;
      text-align: center;
    }
  </style>
</head>
<body>
<div class="login-container">
  <div class="login-card">
    <div class="login-logo">
      <div class="brand-icon">A</div>
      <h1>Abyssinian Tour Operator</h1>
      <p>Authorized Admin Portal</p>
    </div>

    <?php if ($loggedOutNotice): ?>
      <div class="notice-box"><?= htmlspecialchars($loggedOutNotice) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="flash-msg flash-error">
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="/admin/login.php">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
      <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

      <div class="form-group">
        <label for="identity">Username or Email</label>
        <input 
          type="text" 
          id="identity" 
          name="identity" 
          class="form-control" 
          required 
          autocomplete="username"
          placeholder="admin or info@abyssiniatouroperator.com"
          autofocus
        >
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input 
          type="password" 
          id="password" 
          name="password" 
          class="form-control" 
          required 
          autocomplete="current-password"
          placeholder="••••••••••••"
        >
      </div>

      <div style="margin-top: 1.75rem;">
        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">
          Sign In to Control Panel
        </button>
      </div>
    </form>

    <div class="login-help">
      <p>Secure direct ground operations control.</p>
      <p style="margin-top: 0.5rem;"><a href="/">&larr; Return to Public Website</a></p>
    </div>
  </div>
</div>
</body>
</html>

