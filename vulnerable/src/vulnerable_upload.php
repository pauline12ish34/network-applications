<?php
/**
 * vulnerable_upload.php  --  INTENTIONALLY INSECURE avatar upload.
 * COE4165 Network Applications - Web Security Lab 1.
 *
 * Scenario: users upload a profile picture (avatar).
 *
 * This file contains TWO real, deliberate mistakes. They are marked
 * [[ MISTAKE 1 ]] and [[ MISTAKE 2 ]] below. Do NOT copy this into real code.
 */

// [[ MISTAKE 3 (bonus) ]] A session-style cookie set WITHOUT the HttpOnly flag.
// Because JavaScript can read it, an uploaded SVG that runs script (stored XSS)
// can steal it. The fixed app sets HttpOnly, so script cannot read it (slides 7-8).
if (empty($_COOKIE['demo_auth'])) {
    setcookie('demo_auth', 'USER-223012561-' . bin2hex(random_bytes(3)), [
        'path'     => '/',
        'httponly' => false,   // <-- the flaw that makes XSS cookie theft possible
        'samesite' => 'Lax',
    ]);
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $f = $_FILES['avatar'];

    // [[ MISTAKE 1 ]] Trusting the client-supplied Content-Type (MIME) header.
    // $f['type'] comes straight from the attacker's HTTP request, so it proves
    // nothing. An attacker can send a PHP script and simply label it image/png.
    // (OWASP A1: Injection / A6: Security Misconfiguration.)
    if (strpos((string)$f['type'], 'image/') !== 0) {
        $msg = 'Rejected: only images allowed (Content-Type was '
             . htmlspecialchars((string)$f['type']) . ').';
    } else {
        // [[ MISTAKE 2 ]] Saving the file INSIDE the web root, keeping the
        // attacker's original filename. uploads/ is served by Apache, and a
        // .php file placed there is EXECUTED on the next request -> remote
        // code execution. No extension check, no re-encoding, no random name.
        $dir = __DIR__ . '/uploads';
        $dest = $dir . '/' . basename($f['name']);          // original name kept
        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $rel = 'uploads/' . rawurlencode(basename($f['name']));
            $msg = 'Avatar saved at <a href="' . $rel . '">' . htmlspecialchars($rel) . '</a>';
        } else {
            $msg = 'Upload failed (could not move file).';
        }
    }
}
?><!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Profile picture (vulnerable)</title></head>
<body style="font-family:system-ui;max-width:640px;margin:40px auto">
  <h1>Upload your profile picture</h1>
  <p style="color:#b00">Demo app with a deliberate security hole. Localhost only.</p>
  <form method="post" enctype="multipart/form-data">
    <input type="file" name="avatar" required>
    <button type="submit">Upload</button>
  </form>
  <?php if ($msg): ?><p><?= $msg ?></p><?php endif; ?>
</body>
</html>
