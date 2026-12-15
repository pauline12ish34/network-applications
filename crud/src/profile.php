<?php
require __DIR__ . '/auth.php';
require_login();
$u = current_user();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $f = $_FILES['avatar'];
    // [[ MISTAKE 1 ]] trust the client Content-Type.  [[ MISTAKE 2 ]] save into
    // the web root with the original name (so an SVG with <script> is served as
    // a same-origin document and its script will run).
    if (strpos((string)$f['type'], 'image/') === 0) {
        $dest = __DIR__ . '/uploads/' . basename($f['name']);
        move_uploaded_file($f['tmp_name'], $dest);
        $rel = 'uploads/' . basename($f['name']);
        db()->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute([$rel, $u['id']]);
        $u = current_user();
        $msg = 'Avatar updated.';
    } else {
        $msg = 'Only images allowed.';
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>My profile</title></head>
<body style="font-family:system-ui;max-width:560px;margin:40px auto">
  <p style="float:right"><a href="logout.php">log out</a></p>
  <h1>Hi <?= h($u['username']) ?> <small style="color:#888">(<?= h($u['role']) ?>)</small></h1>

  <h3>Your avatar</h3>
  <?php if ($u['avatar']): ?>
    <p><img src="<?= h($u['avatar']) ?>" alt="avatar" style="max-width:120px;border:1px solid #ccc"></p>
    <p><a href="<?= h($u['avatar']) ?>">view raw</a></p>
  <?php else: ?>
    <p style="color:#888">No avatar yet.</p>
  <?php endif; ?>

  <h3>Upload a new avatar</h3>
  <form method="post" enctype="multipart/form-data">
    <input type="file" name="avatar" required>
    <button type="submit">Upload</button>
  </form>
  <?php if ($msg): ?><p><?= h($msg) ?></p><?php endif; ?>
</body></html>
