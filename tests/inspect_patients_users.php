<?php
require __DIR__ . '/../app/Config/Database.php';
$pdo = \App\Config\Database::getConnection();

echo "\n=== ALL PATIENTS ===\n";
$patients = $pdo->query("SELECT id, user_id, nik, name, phone, gender, deposit_balance FROM patients")->fetchAll(PDO::FETCH_ASSOC);
foreach ($patients as $p) {
    echo "Patient [ID: {$p['id']}] user_id: " . ($p['user_id'] ?? 'NULL') . " | {$p['name']} | Phone: {$p['phone']} | NIK: {$p['nik']} | Saldo: {$p['deposit_balance']}\n";
}

echo "\n=== ALL USERS (role=patient) ===\n";
$users = $pdo->query("SELECT id, name, email, phone, role FROM users WHERE role = 'patient'")->fetchAll(PDO::FETCH_ASSOC);
foreach ($users as $u) {
    echo "User [ID: {$u['id']}] {$u['name']} | Email: {$u['email']} | Phone: {$u['phone']}\n";
}
