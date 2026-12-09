<?php
require __DIR__ . '/../app/Config/App.php';
require __DIR__ . '/../app/Config/Database.php';
require __DIR__ . '/../app/Models/Setting.php';
require __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';

use App\Config\Database;
use App\Services\SingleTherapistSchedulingService;

echo "=== TEST: 1 PENDAFTARAN PER PASIEN PER HARI ===\n\n";

// Setup in-memory SQLite database
$sqlite = new PDO('sqlite::memory:');
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Setup schema
$sqlite->exec("
    CREATE TABLE clinic_schedules (
        id INTEGER PRIMARY KEY,
        day_of_week INTEGER,
        is_active INTEGER DEFAULT 1,
        slot_interval_minutes INTEGER DEFAULT 60,
        break_start TEXT DEFAULT '12:00',
        break_end TEXT DEFAULT '13:00',
        walkin_slots TEXT DEFAULT '[\"14:00\",\"15:00\"]'
    );
    INSERT INTO clinic_schedules (id, day_of_week, is_active) VALUES (1, 1, 1), (2, 2, 1), (3, 3, 1), (4, 4, 1), (5, 5, 1), (6, 6, 1), (7, 0, 0);

    CREATE TABLE therapists (
        id INTEGER PRIMARY KEY,
        name TEXT,
        is_active INTEGER DEFAULT 1
    );
    INSERT INTO therapists (id, name, is_active) VALUES (1, 'dr. Lenny Tandya, Sp.Ak', 1);

    CREATE TABLE treatment_rooms (
        id INTEGER PRIMARY KEY,
        room_name TEXT,
        is_active INTEGER DEFAULT 1
    );
    INSERT INTO treatment_rooms (id, room_name, is_active) VALUES (1, 'Bed 1', 1), (2, 'Bed 2', 1), (3, 'Bed 3', 1);

    CREATE TABLE queue_settings (
        id INTEGER PRIMARY KEY,
        key TEXT UNIQUE,
        value TEXT
    );
    INSERT INTO queue_settings (key, value) VALUES 
        ('quota_online_per_slot', '8'),
        ('quota_walkin_per_slot', '3'),
        ('slot_interval_minutes', '60'),
        ('break_start', '12:00'),
        ('break_end', '13:00'),
        ('walkin_release_hours', '0');

    CREATE TABLE patients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        phone TEXT,
        nik TEXT,
        gender TEXT DEFAULT 'L',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    INSERT INTO patients (id, name, phone, nik) VALUES 
        (1, 'Budi Santoso', '081234567890', '3507112233440001'),
        (2, 'Siti Rahma', '081888999000', '3507112233440002');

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

// Inject SQLite into Database singleton
$prop = new ReflectionProperty(Database::class, 'instance');
$prop->setAccessible(true);
$prop->setValue(null, $sqlite);

$propDriver = new ReflectionProperty(Database::class, 'activeDriver');
$propDriver->setAccessible(true);
$propDriver->setValue(null, 'sqlite');

// Pick a future date (next Monday)
$testDate1 = date('Y-m-d', strtotime('+7 days'));
$testDate2 = date('Y-m-d', strtotime('+8 days'));

echo "Testing on Date 1: {$testDate1}\n";
echo "Testing on Date 2: {$testDate2}\n\n";

// --- TEST 1: First booking for Budi on Date 1 ---
echo "--- TEST 1: Budi Santoso mendaftar pertama kali di Tanggal 1 (Jam 09:00) ---\n";
$res1 = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => 1,
    'appointment_date' => $testDate1,
    'start_time' => '09:00',
    'registration_source' => 'website',
    'complaint' => 'Sakit pinggang'
]);

if ($res1['success']) {
    echo "  [PASS] Booking pertama berhasil! Kode: {$res1['appointment']['booking_code']}, Antrean: {$res1['appointment']['queue_number']}\n";
} else {
    echo "  [FAIL] Booking pertama gagal: {$res1['error']}\n";
    exit(1);
}

// --- TEST 2: Budi tries to book AGAIN on Date 1 (Jam 14:00) -> MUST BE REJECTED ---
echo "\n--- TEST 2: Budi Santoso mencoba daftar KEDUA KALI di Tanggal yang SAMA (Jam 14:00) ---\n";
$res2 = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => 1,
    'appointment_date' => $testDate1,
    'start_time' => '14:00',
    'registration_source' => 'website',
    'complaint' => 'Mau tambah terapi'
]);

if (!$res2['success'] && ($res2['error_code'] ?? '') === 'DUPLICATE_SAME_DAY_BOOKING') {
    echo "  [PASS] Booking kedua DITOLAK dengan tepat!\n";
    echo "         Pesan Error: {$res2['error']}\n";
} else {
    echo "  [FAIL] Booking kedua berhasil lolos padahal hari sama! Celah keamanan aktif!\n";
    print_r($res2);
    exit(1);
}

// --- TEST 3: Siti Rahma (Pasien Lain) mendaftar di Tanggal 1 -> MUST SUCCEED ---
echo "\n--- TEST 3: Siti Rahma (Pasien Berbeda) mendaftar di Tanggal 1 ---\n";
$res3 = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => 2,
    'appointment_date' => $testDate1,
    'start_time' => '09:00',
    'registration_source' => 'website',
    'complaint' => 'Migrain'
]);

if ($res3['success']) {
    echo "  [PASS] Pasien lain berhasil mendaftar di tanggal yang sama! Kode: {$res3['appointment']['booking_code']}\n";
} else {
    echo "  [FAIL] Pasien lain ditolak: {$res3['error']}\n";
    exit(1);
}

// --- TEST 4: Budi Santoso mendaftar di Tanggal BERBEDA (Date 2) -> MUST SUCCEED ---
echo "\n--- TEST 4: Budi Santoso mendaftar di Tanggal BERBEDA (Tanggal 2: {$testDate2}) ---\n";
$res4 = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => 1,
    'appointment_date' => $testDate2,
    'start_time' => '09:00',
    'registration_source' => 'website',
    'complaint' => 'Kontrol lanjutan'
]);

if ($res4['success']) {
    echo "  [PASS] Pendaftaran di hari berbeda BERHASIL! Kode: {$res4['appointment']['booking_code']}\n";
} else {
    echo "  [FAIL] Pendaftaran di hari berbeda ditolak: {$res4['error']}\n";
    exit(1);
}

// --- TEST 5: Jika janji sebelumnya dibatalkan ('cancelled'), pasien boleh mendaftar ulang di hari tersebut ---
echo "\n--- TEST 5: Batalkan jadwal Budi di Tanggal 1, lalu coba daftar ulang ---\n";
$sqlite->exec("UPDATE appointments SET appointment_status = 'cancelled' WHERE id = {$res1['appointment']['id']}");

$res5 = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => 1,
    'appointment_date' => $testDate1,
    'start_time' => '10:00',
    'registration_source' => 'website',
    'complaint' => 'Ganti jam setelah batal'
]);

if ($res5['success']) {
    echo "  [PASS] Setelah jadwal lama batal, pasien berhasil daftar ulang ke jam lain! Kode: {$res5['appointment']['booking_code']}\n";
} else {
    echo "  [FAIL] Gagal daftar ulang setelah batal: {$res5['error']}\n";
    exit(1);
}

echo "\n=== SEMUA PENGUJIAN LULUS DENGAN SEMPURNA! ===\n";
