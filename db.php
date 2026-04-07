<?php
// Database configuration — update these values to match your environment
define('DB_HOST', 'localhost');
define('DB_NAME', 'cardgame');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;color:#c0392b;padding:2rem;">
                    <h2>Database Connection Failed</h2>
                    <p>Please ensure MySQL is running and update the credentials in <code>db.php</code>.</p>
                    <pre>' . htmlspecialchars($e->getMessage()) . '</pre>
                 </div>');
        }
    }
    return $pdo;
}
