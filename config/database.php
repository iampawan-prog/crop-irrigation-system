<?php
/**
 * Database connection (PDO).
 * Update the constants below to match your local XAMPP / MySQL setup.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'crop_irrigation_system');
define('DB_USER', 'root');
define('DB_PASS', '');       // default XAMPP MySQL password is empty
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Crop & Irrigation Management System');

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never leak raw DB errors to the browser (NFR: no raw DB errors) — log instead.
            error_log('Database connection failed: ' . $e->getMessage());
            die('Could not connect to the database. Please check that MySQL is running '
              . 'and the credentials in config/database.php are correct.');
        }
    }

    return $pdo;
}
