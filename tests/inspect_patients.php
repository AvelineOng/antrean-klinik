<?php
require_once __DIR__ . '/../app/Config/Database.php';
$pdo = \App\Config\Database::getConnection();
$stmt = $pdo->query('SELECT COUNT(*) FROM patients');
echo 'Total patients: ' . $stmt->fetchColumn() . PHP_EOL;
$sample = $pdo->query('SELECT id, name, phone, gender, nik, medical_history FROM patients LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
print_r($sample);

