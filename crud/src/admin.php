<?php
require __DIR__ . '/auth.php';
require_admin();                 // <-- only admins get past here
$pdo = db();

// --- CRUD actions on users ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$_POST['id']]);
    } elseif ($action === 'toggle') {
        $pdo->prepare('UPDATE users SET role = CASE role WHEN "admin" THEN "user" ELSE "admin" END WHERE id = ?')
            ->execute([$_POST['id']]);
    } elseif ($action === 'create') {
        $pdo->prepare('INSERT INTO users (username,password,role,avatar) VALUES (?,?,?,NULL)')
            ->execute([$_POST['username'], password_hash($_POST['password'] ?: 'changeme', PASSWORD_DEFAULT), $_POST['role'] ?? 'user']);
    }
    header('Location: admin.php');
    exit;
}

$rows = $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Admin dashboard</title></head>
<body style="font-family:system-ui;max-width:860px;margin:40px auto">
  <p style="float:right"><a href="logout.php">log out</a></p>
  <h1>Admin dashboard</h1>
  <p style="color:#b00"><b>ADMIN-ONLY DATA:</b> flag = <?= h(getenv('FLAG') ?: 'FLAG-223012561-admindata') ?></p>

  <h3>Users (<?= count($rows) ?>)</h3>
  <table border="1" cellpadding="6" cellspacing="0">
    <tr><th>id</th><th>username</th><th>role</th><th>avatar preview</th><th>actions</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['id']) ?></td>
      <td><?= h($r['username']) ?></td>
      <td><?= h($r['role']) ?></td>
      <td>
        <?php if ($r['avatar']): ?>
          <!-- [[ MISTAKE 3 ]] The dashboard PREVIEWS each uploaded avatar inline
               in an iframe. For an SVG that means its <script> runs here, in the
               admin's logged-in session. -->
          <iframe src="<?= h($r['avatar']) ?>" width="90" height="90" style="border:0"></iframe>
        <?php else: ?><span style="color:#888">none</span><?php endif; ?>
      </td>
      <td>
        <form method="post" style="display:inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= h($r['id']) ?>"><button>make <?= $r['role']==='admin'?'user':'admin' ?></button></form>
        <form method="post" style="display:inline" onsubmit="return confirm('delete?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= h($r['id']) ?>"><button>delete</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>

  <h3>Add user</h3>
  <form method="post">
    <input type="hidden" name="action" value="create">
    <input name="username" placeholder="username" required>
    <input name="password" type="password" placeholder="password">
    <select name="role"><option value="user">user</option><option value="admin">admin</option></select>
    <button>create</button>
  </form>
</body></html>
