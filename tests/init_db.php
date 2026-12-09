<?php
require_once __DIR__ . '/../app/Config/Database.php';

$pdo = App\Config\Database::getConnection();
echo "Driver: " . App\Config\Database::getDriver() . "\n";
echo "Users: " . $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() . "\n";
echo "Patients: " . $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn() . "\n";
echo "Therapists: " . $pdo->query('SELECT COUNT(*) FROM therapists')->fetchColumn() . "\n";
echo "Rooms: " . $pdo->query('SELECT COUNT(*) FROM treatment_rooms')->fetchColumn() . "\n";
echo "Appointments: " . $pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn() . "\n";
echo "Queues: " . $pdo->query('SELECT COUNT(*) FROM queues')->fetchColumn() . "\n";
echo "Settings: " . $pdo->query('SELECT COUNT(*) FROM queue_settings')->fetchColumn() . "\n";
echo "Templates: " . $pdo->query('SELECT COUNT(*) FROM whatsapp_message_templates')->fetchColumn() . "\n";
echo "SUCCESS!\n";

