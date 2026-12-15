<?php
/**
 * auth.php -- session + access-control helpers (VULNERABLE build).
 */

// [[ MISTAKE ]] Session cookie set WITHOUT HttpOnly, so client-side JavaScript
// (an uploaded SVG avatar) can read it with document.cookie and steal the
// session. The fix is simply 'httponly' => true (see slides 7-8).
session_set_cookie_params([
    'path'     => '/',
    'httponly' => false,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/db.php';

function current_user(): ?array
{
    if (empty($_SESSION['uid'])) { return null; }
    $s = db()->prepare('SELECT * FROM users WHERE id = ?');
    $s->execute([$_SESSION['uid']]);
    return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}

function require_login(): void
{
    if (!current_user()) { header('Location: index.php'); exit; }
}

// Admin-only gate. A normal user hitting an admin page gets 403.
function require_admin(): void
{
    $u = current_user();
    if (!$u || $u['role'] !== 'admin') {
        http_response_code(403);
        echo '<h1>403 &mdash; admins only</h1><p>Your account is not an admin.</p>';
        echo '<p><a href="index.php">back</a></p>';
        exit;
    }
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES); }
