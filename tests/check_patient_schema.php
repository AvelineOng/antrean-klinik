<?php
require_once __DIR__ . '/../app/Config/Database.php';
$pdo = App\Config\Database::getConnection();

echo "=== PATIENTS TABLE ===\n";
foreach ($pdo->query("DESCRIBE patients")->fetchAll(PDO::FETCH_ASSOC) as $col) {
    echo "{$col['Field']} - {$col['Type']} - Null: {$col['Null']} - Key: {$col['Key']} - Default: {$col['Default']}\n";
}

echo "\n=== USERS TABLE ===\n";
foreach ($pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC) as $col) {
    echo "{$col['Field']} - {$col['Type']} - Null: {$col['Null']} - Key: {$col['Key']} - Default: {$col['Default']}\n";
}

echo "\n=== CURRENT PATIENTS WITHOUT USER ACCOUNT ===\n";
$stmt = $pdo->query("SELECT id, name, phone, user_id FROM patients");
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Patient ID: {$r['id']} | Name: {$r['name']} | Phone: {$r['phone']} | user_id: " . ($r['user_id'] ?? 'NULL') . "\n";
}
