<?php
/**
 * db.php -- SQLite connection + schema + seed for the CRUD demo.
 * Seeds two accounts on first use:
 *   admin   / admin123     (role: admin)
 *   mallory / mallory123   (role: user  <- the attacker)
 */
function db(): PDO
{
    $dir = '/var/data';
    if (!is_dir($dir)) { mkdir($dir, 0775, true); }
    $pdo = new PDO('sqlite:' . $dir . '/crud.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id       INTEGER PRIMARY KEY,
        username TEXT UNIQUE,
        password TEXT,
        role     TEXT,
        avatar   TEXT
    )');
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $ins = $pdo->prepare('INSERT INTO users (username,password,role,avatar) VALUES (?,?,?,?)');
        $ins->execute(['admin',   password_hash('admin123',   PASSWORD_DEFAULT), 'admin', null]);
        $ins->execute(['mallory', password_hash('mallory123', PASSWORD_DEFAULT), 'user',  null]);
    }
    return $pdo;
}
