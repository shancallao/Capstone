<?php
session_start();
require_once __DIR__ . '/../../controllers/AuthController.php';
$auth = new AuthController();
$auth->login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Faculty Companion - Login</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f4f6fb; display:flex; align-items:center; justify-content:center; height:100vh; }
        .card { background:#fff; padding:24px; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.08); width:360px; }
        input { width:100%; padding:10px; margin:8px 0; border:1px solid #ddd; border-radius:4px; }
        button { width:100%; padding:10px; background:#0b63ff; color:#fff; border:none; border-radius:4px; cursor:pointer; }
        .error { color:#c00; margin-top:10px; }
    </style>
</head>
<body>
<div class="card">
    <h2 style="margin:0 0 12px 0">Login</h2>
    <form method="POST" action="">
        <input type="text" name="username" placeholder="Username" required />
        <input type="password" name="password" placeholder="Password" required />
        <button type="submit">Login</button>
    </form>
    <?php if (!empty($auth->error)): ?>
        <div class="error"><?php echo htmlspecialchars($auth->error); ?></div>
    <?php endif; ?>
    <p style="margin-top:12px;font-size:13px;color:#666">Forgot password? Contact Department Head.</p>
</div>
</body>
</html>
