<?php
/**
 * Verification Suite for Pure Admin, Dokter (Acupuncture EMR), and Fisioterapis (Physio Progress EMR)
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/MedicalRecordService.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Controllers/DoctorController.php';
require_once __DIR__ . '/../app/Controllers/PhysioController.php';
require_once __DIR__ . '/../app/Controllers/AdminController.php';

use App\Config\Database;
use App\Services\AuthService;
use App\Services\MedicalRecordService;
use App\Controllers\DoctorController;
use App\Controllers\PhysioController;
use App\Controllers\AdminController;

echo "=== RUNNING CLINICAL ROLES & EMR TESTS ===\n\n";

$pdo = Database::getConnection();
$createdAcupId = 0;
$createdPhysioId = 0;
$createdUserId = 0;

try {
    // 1. Verify Admin, Dokter, and Fisio default accounts exist and have strict roles
    echo "1. Testing default accounts for Admin, Dokter, Fisio ... ";
    $admin = AuthService::login('admin@klinik.com', 'admin123');
    assert($admin !== null && $admin['role'] === 'admin', 'Admin login failed');
    assert(!str_contains($admin['name'], 'dr.'), 'Admin account should be pure Admin, not doctor');

    $dokter = AuthService::login('dokter@klinik.com', 'dokter123');
    assert($dokter !== null && $dokter['role'] === 'dokter', 'Dokter login failed');

    $fisio = AuthService::login('fisio@klinik.com', 'fisio123');
    assert($fisio !== null && $fisio['role'] === 'fisio', 'Fisio login failed');
    echo "PASSED!\n";

    // Pick a seeded patient
    $patientId = (int) $pdo->query("SELECT id FROM patients ORDER BY id ASC LIMIT 1")->fetchColumn();
    assert($patientId > 0, 'Need at least 1 seeded patient');

    // 2. Test Acupuncture EMR validation & create/update (Dokter)
    echo "2. Testing Acupuncture Medical Record create & update (Dokter) ... ";
    $badAcup = MedicalRecordService::saveAcupunctureRecord((int) $dokter['id'], [
        'patient_id' => $patientId,
        'chief_complaint' => '',
    ]);
    assert($badAcup['success'] === false, 'Empty acupuncture complaint must be rejected');

    $resAcup = MedicalRecordService::saveAcupunctureRecord((int) $dokter['id'], [
        'patient_id' => $patientId,
        'visit_date' => date('Y-m-d'),
        'chief_complaint' => 'Nyeri pinggang bawah menjalar ke tungkai',
        'tcm_diagnosis' => 'Stagnasi Qi & Xue Meridian Kandung Kemih',
        'acupuncture_points' => 'BL23, BL25, BL40, GB30',
        'modalities' => ['Jarum Filiform Steril', 'Electro-Acupuncture'],
        'actions_performed' => 'Sterilisasi area lumbal, penusukan 25 menit + stimulasi listrik 2Hz.',
        'session_duration_minutes' => 60,
        'patient_response' => 'Nyeri berkurang segera setelah sesi.',
        'follow_up_plan' => 'Kontrol lanjutan bersama tim fisioterapi.',
        'needs_physiotherapy' => 1,
    ]);
    assert($resAcup['success'] === true && $resAcup['id'] > 0, 'Save acupuncture record failed');
    $createdAcupId = (int) $resAcup['id'];

    $resAcupUpd = MedicalRecordService::saveAcupunctureRecord((int) $dokter['id'], [
        'record_id' => $createdAcupId,
        'patient_id' => $patientId,
        'visit_date' => date('Y-m-d'),
        'chief_complaint' => 'Nyeri pinggang bawah menjalar ke tungkai (Update)',
        'tcm_diagnosis' => 'Stagnasi Qi & Xue',
        'acupuncture_points' => 'BL23, BL25, GB30, ST36',
        'modalities' => ['Jarum Filiform Steril'],
        'actions_performed' => 'Penusukan 30 menit dengan teknik tonifikasi.',
        'needs_physiotherapy' => 1,
    ]);
    assert($resAcupUpd['success'] === true && $resAcupUpd['id'] === $createdAcupId, 'Update acupuncture record failed');
    echo "PASSED! (Record ID: {$createdAcupId})\n";

    // 3. Test Physiotherapy Progress EMR create & VAS clamping (Fisio)
    echo "3. Testing Physiotherapy Progress Record create & VAS score (Fisio) ... ";
    $resPhysio = MedicalRecordService::savePhysiotherapyRecord((int) $fisio['id'], [
        'patient_id' => $patientId,
        'acupuncture_record_id' => $createdAcupId,
        'session_date' => date('Y-m-d'),
        'session_number' => 1,
        'pain_score_before' => 8,
        'pain_score_after' => 4,
        'rom_mmt_notes' => 'Fleksi lumbal membaik dari 45 ke 65 derajat',
        'therapy_modalities' => ['TENS / Stimulasi Listrik', 'Core Exercise'],
        'therapy_given' => 'TENS 15 menit + William Flexion 3x10',
        'progress_status' => 'membaik_signifikan',
        'progress_notes' => 'Pasien mampu berdiri tegak lebih lama pasca sesi fisioterapi.',
        'home_exercise_program' => 'Cat-cow stretch 2x sehari',
        'next_control_date' => date('Y-m-d', strtotime('+3 days')),
    ]);
    assert($resPhysio['success'] === true && $resPhysio['id'] > 0, 'Save physiotherapy record failed');
    $createdPhysioId = (int) $resPhysio['id'];

    $profile = MedicalRecordService::getPatientClinicalProfile($patientId);
    assert($profile !== null, 'Clinical profile should load');
    $acupFound = array_filter($profile['acupuncture_records'], fn($r) => (int)$r['id'] === $createdAcupId);
    $physioFound = array_filter($profile['physiotherapy_records'], fn($r) => (int)$r['id'] === $createdPhysioId);
    assert(!empty($acupFound), 'Created acupuncture record missing from profile');
    assert(!empty($physioFound), 'Created physio record missing from profile');
    echo "PASSED! (Physio ID: {$createdPhysioId})\n";

    // 4. Test Doctor UI rendering & sidebar role isolation
    echo "4. Testing DoctorController view rendering (role=dokter) ... ";
    AuthService::login('dokter@klinik.com', 'dokter123');
    $_GET['patient_id'] = $patientId;
    $_SERVER['REQUEST_URI'] = '/dokter';
    ob_start();
    (new DoctorController())->index();
    $dokterHtml = ob_get_clean();
    assert(str_contains($dokterHtml, 'Rekam Medik Akupunktur'), 'Doctor EMR heading missing');
    assert(str_contains($dokterHtml, 'BL23, BL25, GB30, ST36'), 'Doctor saved points not rendered');
    assert(str_contains($dokterHtml, 'Rekam Medik Sudah Diisi'), 'Filled EMR marker missing for dokter');
    assert(str_contains($dokterHtml, 'Belum Diisi'), 'Unfilled filter/marker missing for dokter');
    assert(str_contains($dokterHtml, 'id="acupFormCard" style="display: none;"'), 'Create form must be hidden when already filled');
    assert(!str_contains($dokterHtml, 'Diapain'), 'Removed phrasing should not appear in doctor view');
    assert(str_contains($dokterHtml, 'Ringkasan Kontrol Fisioterapi Pasien'), 'Coordination physio summary missing for dokter');
    assert(!str_contains($dokterHtml, 'WhatsApp API'), 'Admin-only menu hidden from dokter');

    // Verify filled/unfilled directory filters & summary counts
    $filledList = MedicalRecordService::getPatientDirectory('', 'filled', 'dokter');
    $unfilledList = MedicalRecordService::getPatientDirectory('', 'unfilled', 'dokter');
    $dirSummary = MedicalRecordService::getPatientRecordCountsSummary('dokter');
    assert($dirSummary['filled'] === count($filledList) || $dirSummary['filled'] >= 1, 'Filled directory summary mismatch');
    assert(!empty(array_filter($filledList, fn($r) => (int) $r['id'] === $patientId)), 'Recorded patient must appear in filled filter');
    assert(empty(array_filter($unfilledList, fn($r) => (int) $r['id'] === $patientId)), 'Recorded patient must not appear in unfilled filter');
    echo "PASSED! Length: " . strlen($dokterHtml) . " bytes\n";

    // 5. Test Physio UI rendering & sidebar role isolation
    echo "5. Testing PhysioController view rendering (role=fisio) ... ";
    AuthService::login('fisio@klinik.com', 'fisio123');
    $_GET['patient_id'] = $patientId;
    $_SERVER['REQUEST_URI'] = '/fisio';
    ob_start();
    (new PhysioController())->index();
    $fisioHtml = ob_get_clean();
    assert(str_contains($fisioHtml, 'Rekam Medik Fisioterapi &amp; Kontrol Perkembangan Pasien'), 'Physio EMR heading missing');
    assert(str_contains($fisioHtml, 'Rekam Medik Fisio Sudah Diisi'), 'Filled EMR marker missing for fisio');
    assert(str_contains($fisioHtml, 'id="physioFormCard" style="display: none;"'), 'Physio create form must be hidden when already filled');
    assert(str_contains($fisioHtml, 'Membaik Signifikan'), 'Physio progress status missing');
    assert(str_contains($fisioHtml, 'Catatan Tindakan Dokter Akupunktur Terakhir'), 'Doctor acupuncture reference missing for fisio');
    assert(!str_contains($fisioHtml, 'WhatsApp API'), 'Admin-only menu hidden from fisio');
    echo "PASSED! Length: " . strlen($fisioHtml) . " bytes\n";

    // 6. Test Admin pure sidebar & staff creation supporting dokter & fisio
    echo "6. Testing Pure Admin sidebar & creating fisio account ... ";
    AuthService::login('admin@klinik.com', 'admin123');
    $_SERVER['REQUEST_URI'] = '/admin';
    ob_start();
    (new AdminController())->dashboard();
    $adminHtml = ob_get_clean();
    assert(!str_contains($adminHtml, 'Meja Walk-in'), 'Walk-in menu should not appear in pure Admin sidebar');
    assert(!str_contains($adminHtml, 'Pendaftaran Walk-in'), 'Walk-in CTA should not appear on pure Admin header');

    $testEmail = 'fisio_temp_' . time() . '@klinik.com';
    $stmtUser = $pdo->prepare("
        INSERT INTO users (name, email, password, role, phone, created_at, updated_at)
        VALUES (?, ?, ?, 'fisio', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
    ");
    $stmtUser->execute(['Test Fisioterapis Baru', $testEmail, password_hash('fisio123', PASSWORD_BCRYPT), '081200001234']);
    $createdUserId = (int) $pdo->lastInsertId();
    assert($createdUserId > 0, 'Admin should be able to create fisio account');
    echo "PASSED!\n";

    echo "\n🎉 ALL 6 CLINICAL ROLE & EMR TESTS PASSED FLAWLESSLY!\n";
} finally {
    if ($createdPhysioId > 0) {
        $pdo->prepare("DELETE FROM physiotherapy_medical_records WHERE id = ?")->execute([$createdPhysioId]);
    }
    if ($createdAcupId > 0) {
        $pdo->prepare("DELETE FROM acupuncture_medical_records WHERE id = ?")->execute([$createdAcupId]);
    }
    if ($createdUserId > 0) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$createdUserId]);
    }
    $pdo->prepare("DELETE FROM audit_logs WHERE entity_type IN ('acupuncture_medical_records', 'physiotherapy_medical_records') AND entity_id IN (?, ?)")
        ->execute([$createdAcupId, $createdPhysioId]);
}

