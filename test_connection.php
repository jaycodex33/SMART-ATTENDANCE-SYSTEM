<?php

require_once 'config/database.php';

echo "PostgreSQL Connected Successfully!";

$query = $pdo->query("SELECT current_database()");

$result = $query->fetch();

echo "<br>Database Name: " . $result['current_database'];

?>