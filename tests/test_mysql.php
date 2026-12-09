<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306', 'root', '', [
        PDO::ATTR_TIMEOUT => 2,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "MYSQL_CONNECTED\n";
} catch (\Throwable $e) {
    echo "MYSQL_ERROR: " . $e->getMessage() . "\n";
}

