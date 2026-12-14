<?php
/**
 * fixed_upload.php  --  SECURE version of the avatar upload.
 * COE4165 Network Applications - Web Security Lab 1.
 *
 * Every FIX below is numbered and maps to a weakness in vulnerable_upload.php
 * and to a prevention technique from the Web Security lecture notes.
 */

// FIX 9: harden the session cookie BEFORE the session starts.
//   HttpOnly  -> JS cannot read it, blunting XSS-based session theft (slides 7-8)
//   Secure    -> only sent over HTTPS
//   SameSite  -> helps against CSRF (CSRF slides)
session_set_cookie_params([
    'httponly' => true,
    // Secure only when the request is actually over HTTPS. In production the
    // whole site runs on TLS, so this is on; over the lab's localhost HTTP it
    // is off, otherwise the browser would refuse to send the session cookie
    // back and the login/CSRF session could not persist.
    'secure'   => !empty($_SERVER['HTTPS']),
    'samesite' => 'Strict',
]);
session_start();

// FIX 1: CSRF token. Upload is a state-changing "relevant action" with
//        cookie-based sessions, so it needs an unpredictable, session-bound
//        token validated on every POST (CSRF prevention slides).
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

const SAFE_DIR     = '/var/uploads';      // FIX 7: storage OUTSIDE the web root
const MAX_BYTES    = 2 * 1024 * 1024;     // FIX 2: 2 MB size limit
const ALLOWED_EXT  = ['png', 'jpg', 'jpeg', 'gif', 'webp'];           // FIX 3
const ALLOWED_MIME = ['image/png', 'image/jpeg', 'image/gif', 'image/webp']; // FIX 4

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // FIX 1 (cont.): reject if the CSRF token is missing or wrong.
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            throw new RuntimeException('CSRF token missing or invalid.');
        }

        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('No file uploaded (or upload error).');
        }
        $f = $_FILES['avatar'];

        // FIX 2: enforce a hard size limit.
        if ($f['size'] <= 0 || $f['size'] > MAX_BYTES) {
            throw new RuntimeException('File too large (limit 2 MB).');
        }

        // FIX 3: extension allowlist (so .php, .svg, .phtml, ... are refused).
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXT, true)) {
            throw new RuntimeException('Extension .' . $ext . ' not allowed.');
        }

        // FIX 4: check the REAL type from the file's magic bytes with finfo,
        //        never the attacker-controlled Content-Type header.
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($f['tmp_name']);
        if (!in_array($realMime, ALLOWED_MIME, true)) {
            throw new RuntimeException('Real content is ' . $realMime . ', not an allowed image.');
        }

        // FIX 6: random filename + server-chosen extension (.png). The
        //        attacker never controls the stored name.
        if (!is_dir(SAFE_DIR)) { mkdir(SAFE_DIR, 0775, true); }
        $name = bin2hex(random_bytes(16)) . '.png';

        // FIX 5: re-encode the image through GD. This throws away everything
        //        that is not pixels -- embedded PHP, EXIF metadata, SVG script,
        //        polyglot tricks -- producing a clean, safe PNG. (If GD is not
        //        built into this PHP, we still have FIX 3 + FIX 4 + FIX 7, so
        //        the upload is validated and stored inertly rather than run.)
        if (function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring(file_get_contents($f['tmp_name']));
            if ($img === false) {
                throw new RuntimeException('Not a decodable image.');
            }
            imagepng($img, SAFE_DIR . '/' . $name);
            imagedestroy($img);
        } else {
            // GD unavailable: keep the finfo-validated bytes, still outside the
            // web root and never executable.
            move_uploaded_file($f['tmp_name'], SAFE_DIR . '/' . $name);
        }

        // Success marker (used by the verification scripts). The file is
        // served only through download.php, never executed.
        $msg = 'SAFE_UPLOAD_OK: download.php?id=' . $name;
    } catch (Throwable $e) {
        $msg = 'REJECTED: ' . $e->getMessage();
    }
}
?><!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Profile picture (fixed)</title></head>
<body style="font-family:system-ui;max-width:640px;margin:40px auto">
  <h1>Upload your profile picture</h1>
  <p style="color:#070">Hardened version.</p>
  <form method="post" enctype="multipart/form-data">
    <!-- FIX 1: CSRF token travels with every upload -->
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
    <input type="file" name="avatar" required>
    <button type="submit">Upload</button>
  </form>
  <?php if ($msg): ?><pre><?= htmlspecialchars($msg) ?></pre><?php endif; ?>
</body>
</html>
