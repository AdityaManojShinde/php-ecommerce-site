<?php
/**
 * init.php - Initialize the SQLite database.
 *
 * Usage: php init.php
 */

require_once __DIR__ . '/config/database.php';

// Path to the SQLite database file
$dbFile = __DIR__ . '/database/shoefy.db';

// Ensure the database directory exists
$dbDir = dirname($dbFile);
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0755, true);
}

// Create PDO connection (will create the file if it does not exist)
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA journal_mode = WAL');
$pdo->exec('PRAGMA foreign_keys = ON');

// Load and execute the schema
$schemaPath = __DIR__ . '/database/schema.sql';
if (!file_exists($schemaPath)) {
    echo "Schema file not found: $schemaPath\n";
    exit(1);
}

$schemaSql = file_get_contents($schemaPath);
if ($schemaSql === false) {
    echo "Failed to read schema file.\n";
    exit(1);
}

// Some schema files contain multiple statements; execute them one by one.
$statements = array_filter(array_map('trim', explode(";\n", $schemaSql)));
foreach ($statements as $stmt) {
    $pdo->exec($stmt . ';');
}

echo "Database initialized successfully at $dbFile\n";
?>
