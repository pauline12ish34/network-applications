<?php
/**
 * seed.php  --  create the unique, per-instance flag the exploit must reveal.
 * Runs INSIDE the container (see README). Writes to /flag, which is mounted
 * OUTSIDE the web root, so the flag can only be read by code running on the
 * server -- i.e. by a successful exploit.
 *
 * Flag format: FLAG-<studentid>-<random>
 */

$dir = '/flag';
@mkdir($dir, 0775, true);
$flagFile = $dir . '/secret.flag';

if (!file_exists($flagFile)) {
    $studentId = getenv('STUDENT_ID') ?: '223012561';
    $flag = sprintf('FLAG-%s-%s', $studentId, bin2hex(random_bytes(4)));
    file_put_contents($flagFile, $flag);

    // Also mirror it into a tiny SQLite "admin" table (admin.flag), matching
    // the brief's wording. Optional: skipped silently if pdo_sqlite is absent.
    try {
        $db = new PDO('sqlite:' . $dir . '/app.db');
        $db->exec('CREATE TABLE IF NOT EXISTS admin (id INTEGER PRIMARY KEY, flag TEXT)');
        $db->exec('DELETE FROM admin');
        $stmt = $db->prepare('INSERT INTO admin (flag) VALUES (?)');
        $stmt->execute([$flag]);
    } catch (Throwable $e) {
        fwrite(STDERR, "(sqlite skipped: {$e->getMessage()})\n");
    }

    fwrite(STDERR, "Seeded new flag: $flag\n");
    echo $flag, "\n";
} else {
    // Idempotent: keep the same flag across repeated runs.
    echo trim(file_get_contents($flagFile)), "\n";
}
