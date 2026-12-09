<?php

require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/TimetableService.php';

use App\Config\Database;
use App\Services\SingleTherapistSchedulingService;
use App\Services\TimetableService;

echo "=== TEST: PENGATURAN JAM BUKA & TUTUP PER HARI ===\n\n";

$sqlite = new PDO('sqlite::memory:');
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$sqlite->exec("
    CREATE TABLE clinic_schedules (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        therapist_id INTEGER NULL,
        day_of_week INTEGER NOT NULL,
        start_time TEXT NOT NULL,
        end_time TEXT NOT NULL,
        break_start TEXT NOT NULL,
        break_end TEXT NOT NULL,
        slot_interval_minutes INTEGER DEFAULT 60,
        walkin_slots TEXT DEFAULT '[]',
        is_active INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE therapists (
        id INTEGER PRIMARY KEY,
        user_id INTEGER NULL,
        name TEXT,
        title TEXT,
        is_active INTEGER DEFAULT 1
    );
    INSERT INTO therapists (id, name, title, is_active) VALUES (1, 'dr. Lenny Tandya, Sp.Ak', 'Dokter Sp.Ak', 1);

    CREATE TABLE treatment_rooms (
        id INTEGER PRIMARY KEY,
        room_name TEXT,
        room_code TEXT,
        is_active INTEGER DEFAULT 1
    );
    INSERT INTO treatment_rooms (id, room_name, room_code, is_active) VALUES (1, 'Bed 01', 'BED-01', 1);

    CREATE TABLE queue_settings (
        id INTEGER PRIMARY KEY,
        key TEXT UNIQUE,
        value TEXT
    );
    INSERT INTO queue_settings (key, value) VALUES
        ('active_therapist_id', '1'),
        ('operational_start', '08:00'),
        ('operational_end', '17:00'),
        ('slot_interval_minutes', '60'),
        ('break_start', '12:00'),
        ('break_end', '13:00'),
        ('quota_online_per_slot', '8'),
        ('quota_walkin_per_slot', '3'),
        ('walkin_release_hours', '2');

    CREATE TABLE patients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        phone TEXT,
        nik TEXT,
        gender TEXT DEFAULT 'L',
        deposit_balance REAL DEFAULT 0
    );
    INSERT INTO patients (id, name, phone) VALUES (1, 'Budi Test', '08123456789');

    CREATE TABLE appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patient_id INTEGER,
        therapist_id INTEGER,
        room_id INTEGER,
        appointment_date TEXT,
        start_time TEXT,
        end_time TEXT,
        booking_code TEXT,
        registration_source TEXT,
        appointment_status TEXT DEFAULT 'booked',
        complaint TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE queues (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        appointment_id INTEGER,
        queue_number TEXT,
        queue_date TEXT,
        status TEXT DEFAULT 'waiting',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE audit_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        action TEXT,
        entity_type TEXT,
        entity_id INTEGER,
        new_values TEXT,
        ip_address TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
");

// Seed different hours per day:
// Monday (1): 07:00 - 17:00 (break 12:00-13:00)
// Tuesday-Friday (2..5): 08:00 - 16:00 (break 12:00-13:00)
// Saturday (6): 07:00 - 12:00 (no break: 12:00-12:00)
// Sunday (0): CLOSED (is_active = 0)
$stmtSeed = $sqlite->prepare("INSERT INTO clinic_schedules (day_of_week, start_time, end_time, break_start, break_end, is_active) VALUES (?, ?, ?, ?, ?, ?)");
$stmtSeed->execute([1, '07:00', '17:00', '12:00', '13:00', 1]);
for ($d = 2; $d <= 5; $d++) {
    $stmtSeed->execute([$d, '08:00', '16:00', '12:00', '13:00', 1]);
}
$stmtSeed->execute([6, '07:00', '12:00', '12:00', '12:00', 1]);
$stmtSeed->execute([0, '08:00', '12:00', '12:00', '12:00', 0]);

Database::setConnection($sqlite, 'sqlite');

// Pick future Monday, Saturday, Sunday
$baseTs = strtotime('+14 days');
$monday = date('Y-m-d', strtotime('monday this week', $baseTs));
$saturday = date('Y-m-d', strtotime('+5 days', strtotime($monday)));
$sunday = date('Y-m-d', strtotime('+6 days', strtotime($monday)));

// 1. Check slots for Monday (07:00 - 17:00)
$monSlots = SingleTherapistSchedulingService::getSlotsForDate($monday);
assert($monSlots[0]['start_time'] === '07:00', "Monday must start at 07:00");
assert(end($monSlots)['end_time'] === '17:00', "Monday must end at 17:00");
echo "[PASS] Senin: slot berjalan dari {$monSlots[0]['start_time']} s/d " . end($monSlots)['end_time'] . " WIB\n";

// 2. Check slots for Saturday (07:00 - 12:00)
$satSlots = SingleTherapistSchedulingService::getSlotsForDate($saturday);
assert($satSlots[0]['start_time'] === '07:00', "Saturday must start at 07:00");
assert(end($satSlots)['end_time'] === '12:00', "Saturday must end at 12:00");
assert(count($satSlots) === 5, "Saturday 07:00-12:00 must have exactly 5 hourly slots");
echo "[PASS] Sabtu: slot berjalan khusus dari {$satSlots[0]['start_time']} s/d " . end($satSlots)['end_time'] . " WIB (" . count($satSlots) . " slot)\n";

// 3. Check slots for Sunday (Libur / Closed)
$sunSlots = SingleTherapistSchedulingService::getSlotsForDate($sunday);
assert(empty($sunSlots), "Sunday must return 0 slots because is_active=0");
echo "[PASS] Minggu (Libur): mengembalikan 0 slot\n";

// 4. Reject Saturday booking at 14:00 (outside 07:00-12:00)
$resSatOut = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => 1,
    'appointment_date' => $saturday,
    'start_time' => '14:00',
    'registration_source' => 'website',
    'complaint' => ''
]);
assert($resSatOut['success'] === false && $resSatOut['error_code'] === 'OUTSIDE_HOURS', "Saturday 14:00 must be rejected as OUTSIDE_HOURS");
echo "[PASS] Booking Sabtu jam 14:00 ditolak tepat: {$resSatOut['error']}\n";

// 5. Reject Sunday booking (closed day)
$resSun = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => 1,
    'appointment_date' => $sunday,
    'start_time' => '09:00',
    'registration_source' => 'website',
    'complaint' => ''
]);
assert($resSun['success'] === false && $resSun['error_code'] === 'CLOSED_DAY', "Sunday booking must be rejected as CLOSED_DAY");
echo "[PASS] Booking Minggu ditolak tepat: {$resSun['error']}\n";

// 6. Accept Saturday booking at 10:00 (within 07:00-12:00)
$resSatOk = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => 1,
    'appointment_date' => $saturday,
    'start_time' => '10:00',
    'registration_source' => 'website',
    'complaint' => ''
]);
assert($resSatOk['success'] === true, "Saturday 10:00 must succeed");
echo "[PASS] Booking Sabtu jam 10:00 berhasil dibuat (dalam rentang 07:00-12:00)\n";

// 7. Verify TimetableService matrix reflects per-day hours
$weekData = TimetableService::getWeekData($monday);
assert($weekData['time_slots'][0]['start_time'] === '07:00', "Matrix must start from min active open 07:00");
assert(end($weekData['time_slots'])['end_time'] === '17:00', "Matrix must end at max active close 17:00");
assert($weekData['grid']['14:00'][$monday]['is_outside_hours'] === false, "Monday 14:00 must be open");
assert($weekData['grid']['14:00'][$saturday]['is_outside_hours'] === true, "Saturday 14:00 must be marked outside hours");
assert($weekData['grid']['09:00'][$sunday]['is_closed_day'] === true, "Sunday 09:00 must be marked closed day");
echo "[PASS] Matriks Jadwal (TimetableService) menampilkan rentang 07:00-17:00 & menandai Sabtu sore di luar jam serta Minggu libur!\n";

echo "\n=== ALL PER-DAY SCHEDULE HOURS TESTS PASSED PERFECTLY! ===\n";
