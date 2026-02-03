<?php
/**
 * Database Configuration File
 * Contains database connection settings and helper functions
 */

// Database credentials - CONFIGURED FOR XAMPP/LOCAL DEVELOPMENT
define(constant_name: 'DB_HOST', value: 'localhost');
define(constant_name: 'DB_USER', value: 'np03cs4a240222');  // Updated username
define(constant_name: 'DB_PASS', value: 'TWCd7kpcAw');       // Updated password
define(constant_name: 'DB_NAME', value: 'np03cs4a240222');   // Updated database name

// Create database connection
function getDBConnection(): PDO {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        $pdo = new PDO(dsn: $dsn, username: DB_USER, password: DB_PASS, options: $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log(message: "Database Connection Error: " . $e->getMessage());
        die("Connection failed. Please try again later.");
    }
}

// Test connection (uncomment to test)
// try {
//     $conn = getDBConnection();
//     echo "Database connected successfully!";
// } catch (Exception $e) {
//     echo "Connection failed: " . $e->getMessage();
// }
?>