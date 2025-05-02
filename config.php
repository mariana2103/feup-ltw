<?php
// Enable error reporting (for development only – disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // Set the path to your SQLite database
    $db_path = __DIR__ . '/database/marketplace.db';

    // Check if the database file exists
    $isNewDatabase = !file_exists($db_path);

    // Create a new PDO instance for SQLite
    $pdo = new PDO("sqlite:$db_path");

    // Set common PDO options
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Enable foreign key support
    $pdo->exec("PRAGMA foreign_keys = ON");

    // If database is new, initialize schema from SQL file
    if ($isNewDatabase) {
        $initSqlPath = __DIR__ . '/database/init_db.sql';
        if (file_exists($initSqlPath)) {
            $initSql = file_get_contents($initSqlPath);
            $pdo->exec($initSql);
        } else {
            throw new Exception("Could not find init_db.sql to initialize database.");
        }
    }

} catch (PDOException $e) {
    // Handle connection error
    die("Database connection failed: " . $e->getMessage());
} catch (Exception $e) {
    // Handle initialization error
    die("Initialization failed: " . $e->getMessage());
}
