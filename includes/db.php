<?php
/**
 * Bella Tavola - Database connection
 * File: includes/db.php
 *
 * Usage:  $pdo = db();
 *         $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = ?');
 *         $stmt->execute([$id]);
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // arrays by column name
        PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);

        if (APP_ENV === 'development') {
            exit('Database connection failed: ' . htmlspecialchars($e->getMessage()));
        }
        exit('Sorry, we are having technical problems. Please try again later.');
    }

    return $pdo;
}