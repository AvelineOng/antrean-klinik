<?php

require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Services/MedicalRecordService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';

use App\Config\Database;
use App\Services\MedicalRecordService;

echo "=== TEST: UNLIMITED INPUT KEGIATAN FISIO & DOKTER ===\n\n";

// Setup in-memory SQLite
$sqlite = new PDO('sqlite::memory:');
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$sqlite->exec("
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT,
        role TEXT
    );
    INSERT INTO users (id, name, role) VALUES
        (1, 'dr. Lenny Tandya, Sp.Ak', 'dokter'),
        (2, 'Jefri', 'fisio');

    CREATE TABLE patients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT,
        phone TEXT,
        nik TEXT,
        gender TEXT DEFAULT 'P',
        medical_history TEXT
    );
    INSERT INTO patients (id, name, phone, gender) VALUES (41, 'ELLY CHITRAWATI', NULL, 'P');

    CREATE TABLE appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patient_id INTEGER,
        appointment_date TEXT,
        start_time TEXT,
        booking_code TEXT,
        appointment_status TEXT DEFAULT 'booked',
        complaint TEXT,
        updated_at DATETIME
    );
    INSERT INTO appointments (id, patient_id, appointment_date, start_time, booking_code)
    VALUES (100, 41, '2026-12-02', '09:00:00', 'KJ-100');

    CREATE TABLE queues (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        appointment_id INTEGER,
        status TEXT,
        completed_at DATETIME,
        updated_at DATETIME
    );
    INSERT INTO queues (id, appointment_id, status) VALUES (1, 100, 'waiting');

    CREATE TABLE acupuncture_medical_records (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patient_id INTEGER,
        appointment_id INTEGER NULL,
        doctor_user_id INTEGER,
        visit_date TEXT,
        chief_complaint TEXT,
        tcm_diagnosis TEXT,
        acupuncture_points TEXT,
        actions_performed TEXT,
        modalities TEXT,
        session_duration_minutes INTEGER DEFAULT 60,
        patient_response TEXT,
        follow_up_plan TEXT,
        needs_physiotherapy INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE physiotherapy_medical_records (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patient_id INTEGER,
        appointment_id INTEGER NULL,
        acupuncture_record_id INTEGER NULL,
        physio_user_id INTEGER,
        session_date TEXT,
        session_number INTEGER DEFAULT 1,
        pain_score_before INTEGER NULL,
        pain_score_after INTEGER NULL,
        rom_mmt_notes TEXT,
        therapy_given TEXT,
        progress_status TEXT,
        progress_notes TEXT,
        home_exercise_program TEXT,
        next_control_date TEXT,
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
        user_agent TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
");

Database::setConnection($sqlite, 'sqlite');

// TEST 1: Doctor records 5 acupuncture activities (including multiple on SAME appointment_id)
for ($i = 1; $i <= 5; $i++) {
    $res = MedicalRecordService::saveAcupunctureRecord(1, [
        'patient_id' => 41,
        'appointment_id' => 100, // Same appointment!
        'visit_date' => '2026-12-02',
        'chief_complaint' => "Keluhan sesi #$i",
        'acupuncture_points' => "BL23, ST36 (Sesi #$i)",
        'actions_performed' => "Tindakan Akupunktur #$i",
    ]);
    assert($res['success'] === true, "Doctor record #$i failed: " . ($res['error'] ?? ''));
}
echo "[PASS] Dokter berhasil menginput 5 kegiatan Akupunktur (termasuk di appointment/tanggal yang sama) tanpa terblokir!\n";

// TEST 2: Fisio records 5 physio sessions (mix of same appointment_id and appointment_id = null)
for ($i = 1; $i <= 5; $i++) {
    $res = MedicalRecordService::savePhysiotherapyRecord(2, [
        'patient_id' => 41,
        'appointment_id' => ($i <= 3) ? 100 : 0, // 3 on same appointment, 2 without appointment
        'session_date' => '2026-12-02',
        'session_number' => $i,
        'therapy_modalities' => ['Latihan (Fisio)'],
        'therapy_given' => "Gait training sesi #$i",
        'progress_notes' => "Progres positif sesi #$i",
        'progress_status' => 'ada_progres',
    ]);
    assert($res['success'] === true, "Physio record #$i failed: " . ($res['error'] ?? ''));
}
echo "[PASS] Fisio berhasil menginput 5 kegiatan Fisioterapi (sesi #1 s/d #5) tanpa terblokir!\n";

// TEST 3: Profile reflects all 5 Doctor + 5 Physio records, next_physio_session = 6
$profile = MedicalRecordService::getPatientClinicalProfile(41);
assert(count($profile['acupuncture_records']) === 5, "Expected 5 acupuncture records");
assert(count($profile['physiotherapy_records']) === 5, "Expected 5 physiotherapy records");
assert((int)$profile['next_physio_session'] === 6, "Expected next_physio_session = 6");
echo "[PASS] Profil klinis menampilkan 5 sesi Dokter, 5 sesi Fisio, dan otomatis menyiapkan Sesi #6!\n";

// TEST 4: Render physio/index.php with appointment_id=0 and 5 existing records -> form MUST stay visible!
$_SESSION = ['user' => ['id' => 2, 'name' => 'Jefri', 'role' => 'fisio']];
$user = $_SESSION['user'];
$physioStaff = [['id' => 2, 'name' => 'Jefri', 'role' => 'fisio']];
$selectedDate = '2026-12-02';
$formattedDate = 'Rabu, 2 Desember 2026';
$search = '';
$rmStatus = 'all';
$directorySummary = ['total' => 1, 'filled' => 1, 'unfilled' => 0];
$patients = [];
$queueAppointments = [];
$selectedPatientId = 41;
$selectedAppointmentId = 0; // Same as screenshot URL!
$clinicalProfile = $profile;
$physioModalities = MedicalRecordService::PHYSIO_MODALITIES;
$progressLabels = MedicalRecordService::PROGRESS_LABELS;

ob_start();
include __DIR__ . '/../app/Views/physio/index.php';
$html = ob_get_clean();

assert(strpos($html, 'id="physioFormCard"') !== false, "Form card must exist");
assert(preg_match('/id="physioFormCard"[^>]*display:\s*none/', $html) === 0, "Form card MUST NOT have display: none!");
assert(strpos($html, 'Sesi #6') !== false, "Form title should offer Sesi #6!");
echo "[PASS] Halaman Fisio (/fisio?appointment_id=0) menampilkan formulir input Sesi #6 secara terbuka!\n";

echo "\n=== ALL UNLIMITED CLINICAL RECORD TESTS PASSED PERFECTLY! ===\n";
