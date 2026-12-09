<?php
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';

use App\Config\Database;
use App\Services\SingleTherapistSchedulingService;

$sqlite = new PDO('sqlite::memory:');
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Setup required tables
$sqlite->exec("
    CREATE TABLE treatment_rooms (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        room_name TEXT NOT NULL,
        room_code TEXT NOT NULL,
        description TEXT,
        capacity INTEGER DEFAULT 1,
        is_active INTEGER DEFAULT 1
    );
    CREATE TABLE appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patient_id INTEGER,
        therapist_id INTEGER,
        room_id INTEGER,
        appointment_date TEXT,
        start_time TEXT,
        end_time TEXT,
        appointment_status TEXT,
        registration_source TEXT,
        notes TEXT
    );
    CREATE TABLE patients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT,
        phone TEXT
    );
    CREATE TABLE therapists (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT
    );
    CREATE TABLE queues (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        appointment_id INTEGER,
        queue_number TEXT,
        status TEXT,
        called_at TEXT
    );
    CREATE TABLE queue_settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        `key` TEXT UNIQUE,
        value TEXT,
        description TEXT
    );
");

// Insert 3 initial rooms (reproducing user's current DB state)
$sqlite->exec("
    INSERT INTO treatment_rooms (id, room_name, room_code, description, capacity, is_active)
    VALUES 
    (1, 'Ruang Terapi Akupunktur A (Lotus)', 'R-01', 'Bed 1 desc', 1, 1),
    (2, 'Ruang Terapi Akupunktur B (Bambu)', 'R-02', 'Bed 2 desc', 1, 1),
    (3, 'Ruang Terapi VIP (Ginseng)', 'R-VIP', 'Bed 3 desc', 1, 1);
");

Database::setConnection($sqlite, 'sqlite');

echo "=== TEST 1: Bed Name Formatter ===\n";
$tests = [
    ['Ruang Terapi Akupunktur A (Lotus)', 1, 'Bed 01 • Lotus'],
    ['Ruang Terapi Akupunktur B (Bambu)', 2, 'Bed 02 • Bambu'],
    ['Ruang Terapi VIP (Ginseng)', 3, 'Bed 03 • VIP Ginseng'],
    ['Bed 01 (Lotus)', 1, 'Bed 01 • Lotus'],
    ['Bed 04 (Melati)', 4, 'Bed 04 • Melati'],
    ['Bed 08', 8, 'Bed 08'],
];
foreach ($tests as [$input, $id, $expected]) {
    $res = SingleTherapistSchedulingService::formatBedDisplayName($input, $id);
    if ($res === $expected) {
        echo "  [PASS] '{$input}' => '{$res}'\n";
    } else {
        echo "  [FAIL] '{$input}' => got '{$res}', expected '{$expected}'\n";
        exit(1);
    }
}

echo "\n=== TEST 2: 8 Beds Guaranteed for TV Display ===\n";
$occupancy = SingleTherapistSchedulingService::getRoomOccupancyForDisplay('2026-11-20');
$roomCount = count($occupancy['rooms']);
echo "Total rooms returned: {$roomCount}\n";
if ($roomCount !== 8) {
    echo "  [FAIL] Expected 8 rooms, got {$roomCount}\n";
    exit(1);
}
echo "  [PASS] Exactly 8 rooms returned!\n";

foreach ($occupancy['rooms'] as $idx => $rm) {
    echo "  Bed {$rm['room_id']}: {$rm['room_name']} => display: {$rm['display_name']} [{$rm['status']}]\n";
}

echo "\n=== ALL TESTS PASSED SUCCESSFULLY! ===\n";
