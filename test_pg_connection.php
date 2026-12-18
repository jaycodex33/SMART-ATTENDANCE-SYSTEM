<?php
require_once 'E:/Wamp/www/FAT/config/database.php';

try {
    $stmt = $pdo->query("SELECT version()");
    $row = $stmt->fetch();
    echo "✓ Connected successfully!\n";
    echo "PostgreSQL version: " . $row['version'] . "\n";
    
    $stmt = $pdo->query("SELECT current_database(), current_user");
    $row = $stmt->fetch();
    echo "Database: " . $row['current_database'] . "\n";
    echo "User: " . $row['current_user'] . "\n";
    
    $stmt = $pdo->query("SELECT count(*) as cnt FROM students");
    $row = $stmt->fetch();
    echo "Students count: " . $row['cnt'] . "\n";
    
    $stmt = $pdo->query("SELECT count(*) as cnt FROM departments");
    $row = $stmt->fetch();
    echo "Departments count: " . $row['cnt'] . "\n";
    
} catch (PDOException $e) {
    echo "✗ Connection failed: " . $e->getMessage() . "\n";
}