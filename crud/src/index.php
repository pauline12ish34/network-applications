<?php
require __DIR__ . '/auth.php';

// Already logged in? Go to the right place.
if ($u = current_user()) {
    header('Location: ' . ($u['role'] === 'admin' ? 'admin.php' : 'profile.php'));
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = db()->prepare('SELECT * FROM users WHERE username = ?');
    $s->execute([$_POST['username'] ?? '']);
    $u = $s->fetch(PDO::FETCH_ASSOC);
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        $_SESSION['uid'] = $u['id'];
        header('Location: ' . ($u['role'] === 'admin' ? 'admin.php' : 'profile.php'));
        exit;
    }
    $err = 'Invalid credentials.';
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>PhotoCRUD — login</title></head>
<body style="font-family:system-ui;max-width:420px;margin:48px auto">
  <h1>PhotoCRUD (vulnerable)</h1>
  <form method="post">
    <p><input name="username" placeholder="username" required></p>
    <p><input name="password" type="password" placeholder="password" required></p>
    <button type="submit">Log in</button>
  </form>
  <?php if ($err): ?><p style="color:#b00"><?= h($err) ?></p><?php endif; ?>
  <hr>
  <p style="color:#666">Demo accounts:<br>
     admin / admin123 &nbsp;(admin dashboard)<br>
     mallory / mallory123 &nbsp;(normal user — the attacker)</p>
</body></html>
