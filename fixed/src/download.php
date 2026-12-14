<?php
/**
 * download.php  --  serve a stored avatar SAFELY from outside the web root.
 *
 * Because uploads live in /var/uploads (not under the web root) they can never
 * be requested or executed directly; they are only reachable through this
 * controlled endpoint.
 */

const SAFE_DIR = '/var/uploads';

$id = $_GET['id'] ?? '';

// Strict allowlist on the identifier: 32 hex chars + .png, exactly what
// fixed_upload.php produces. Blocks path traversal (../) and odd names.
if (!preg_match('/^[a-f0-9]{32}\.png$/', $id)) {
    http_response_code(400);
    exit('Bad id.');
}

$path = SAFE_DIR . '/' . $id;
if (!is_file($path)) {
    http_response_code(404);
    exit('Not found.');
}

// Tell the browser exactly what this is and not to sniff it as anything else.
header('Content-Type: image/png');              // honest, server-decided type
header('X-Content-Type-Options: nosniff');      // no MIME sniffing (XSS hardening)
header('Content-Disposition: inline; filename="' . $id . '"');
header('Content-Security-Policy: default-src \'none\'');
readfile($path);
