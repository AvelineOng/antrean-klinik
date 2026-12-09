<?php
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/MedicalRecordService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/PatientService.php';
require_once __DIR__ . '/../app/Controllers/AdminController.php';

use App\Config\Database;
use App\Controllers\AdminController;
use App\Services\AuthService;

echo "=== TESTING ADMIN PATIENTS & MEDICAL RECORDS (EMR) ===" . PHP_EOL . PHP_EOL;

$pdo = Database::getConnection();

// Mock Admin Session
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'name' => 'Administrator Klinik',
    'role' => 'admin',
];

$controller = new AdminController();

// 1. Test Admin Patients Directory Rendering
echo "1. Testing Admin Patients View (/admin/patients) ... ";
$_GET = [];
ob_start();
$controller->patients();
$htmlPatients = ob_get_clean();
assert(str_contains($htmlPatients, 'Manajemen Data Pasien &amp; Member'), "Must contain patients title");
assert(str_contains($htmlPatients, 'Total Pasien Terdaftar'), "Must contain stats card");
assert(str_contains($htmlPatients, 'Tambah Pasien Baru'), "Must contain add patient modal button");
assert(str_contains($htmlPatients, 'Budi Santoso'), "Must display existing patient Budi Santoso");
echo "PASSED! Length: " . strlen($htmlPatients) . " bytes." . PHP_EOL;

// 2. Test Create New Patient via Admin
echo "2. Testing Create New Patient via Admin ... ";
$testPhone = '081298765432';
$pdo->prepare("DELETE FROM queues WHERE appointment_id IN (SELECT id FROM appointments WHERE patient_id IN (SELECT id FROM patients WHERE phone = ? OR phone = ?))")->execute([$testPhone, '6281298765432']);
$pdo->prepare("DELETE FROM appointments WHERE patient_id IN (SELECT id FROM patients WHERE phone = ? OR phone = ?)")->execute([$testPhone, '6281298765432']);
$pdo->prepare("DELETE FROM acupuncture_medical_records WHERE patient_id IN (SELECT id FROM patients WHERE phone = ? OR phone = ?)")->execute([$testPhone, '6281298765432']);
$pdo->prepare("DELETE FROM physiotherapy_medical_records WHERE patient_id IN (SELECT id FROM patients WHERE phone = ? OR phone = ?)")->execute([$testPhone, '6281298765432']);
$pdo->prepare("DELETE FROM patients WHERE phone = ? OR phone = ?")->execute([$testPhone, '6281298765432']);

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'patient_id' => 0,
    'name' => 'Eko Prasetyo Testing',
    'phone' => $testPhone,
    'gender' => 'L',
    'nik' => '3201012345670009',
    'birth_date' => '1990-05-15',
    'address' => 'Jl. Tebet Barat No. 12, Jakarta Selatan',
    'medical_history' => 'Alergi dingin dan asam urat',
];

ob_start();
$controller->savePatient();
ob_get_clean();

$stmtCheck = $pdo->prepare("SELECT * FROM patients WHERE phone = ? OR phone = ?");
$stmtCheck->execute([$testPhone, '6281298765432']);
$createdPatient = $stmtCheck->fetch();
assert($createdPatient !== false, "Patient must be created in DB");
assert($createdPatient['name'] === 'Eko Prasetyo Testing', "Patient name must match");
assert($createdPatient['gender'] === 'L', "Patient gender must match");
assert($createdPatient['nik'] === '3201012345670009', "Patient NIK must match");
$createdPatientId = (int) $createdPatient['id'];
echo "PASSED! Created Patient ID: {$createdPatientId}." . PHP_EOL;

// 3. Test Update Patient via Admin
echo "3. Testing Update Existing Patient via Admin ... ";
$_POST = [
    'patient_id' => $createdPatientId,
    'name' => 'Eko Prasetyo Santoso',
    'phone' => $testPhone,
    'gender' => 'L',
    'nik' => '3201012345670009',
    'birth_date' => '1990-05-15',
    'address' => 'Jl. Tebet Raya No. 99, Jakarta Selatan (Updated)',
    'medical_history' => 'Alergi dingin dan kram betis',
];
ob_start();
$controller->savePatient();
ob_get_clean();

$stmtCheckUpdated = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$stmtCheckUpdated->execute([$createdPatientId]);
$updatedPatient = $stmtCheckUpdated->fetch();
assert($updatedPatient['name'] === 'Eko Prasetyo Santoso', "Updated name must match");
assert(str_contains($updatedPatient['address'], 'Updated'), "Updated address must match");
echo "PASSED! Name updated to: {$updatedPatient['name']}." . PHP_EOL;

// 4. Test Admin Medical Records View (/admin/medical-records)
echo "4. Testing Admin Medical Records View (/admin/medical-records) ... ";
$_GET = ['patient_id' => $createdPatientId];
ob_start();
$controller->medicalRecords();
$htmlMr = ob_get_clean();
assert(str_contains($htmlMr, 'Rekam Medis Pasien (Electronic Medical Record)'), "Must contain EMR title");
assert(str_contains($htmlMr, 'Eko Prasetyo Santoso'), "Must display selected patient details");
assert(str_contains($htmlMr, 'Catat Sesi Akupunktur'), "Must contain button to record acupuncture");
assert(str_contains($htmlMr, 'Catat Kontrol Fisioterapi'), "Must contain button to record physio");
echo "PASSED! Length: " . strlen($htmlMr) . " bytes." . PHP_EOL;

// 5. Test Save Acupuncture Record via Admin
echo "5. Testing Save Acupuncture Record via Admin ... ";
$_POST = [
    'record_type' => 'acupuncture',
    'patient_id' => $createdPatientId,
    'visit_date' => date('Y-m-d'),
    'doctor_user_id' => 1,
    'chief_complaint' => 'Nyeri punggung bawah menjalar ke tungkai kiri',
    'tcm_diagnosis' => 'Sindrom Bi Defisiensi Ginjal',
    'acupuncture_points' => 'BL23 (Shenshu), BL40 (Weizhong), GB34 (Yanglingquan)',
    'actions_performed' => 'Penusukan jarum filiform 0.25x40mm, stimulasi moksibusi TDP',
    'modalities' => ['Jarum Filiform Steril', 'Lampu TDP / Infrared'],
    'session_duration_minutes' => 60,
    'patient_response' => 'Rasa pegal menurun signifikan',
    'follow_up_plan' => 'Latihan peregangan panggul',
    'needs_physiotherapy' => 1,
];
ob_start();
$controller->saveMedicalRecord();
ob_get_clean();

$stmtAcup = $pdo->prepare("SELECT * FROM acupuncture_medical_records WHERE patient_id = ? ORDER BY id DESC LIMIT 1");
$stmtAcup->execute([$createdPatientId]);
$savedAcup = $stmtAcup->fetch();
assert($savedAcup !== false, "Acupuncture record must be saved");
assert($savedAcup['acupuncture_points'] === 'BL23 (Shenshu), BL40 (Weizhong), GB34 (Yanglingquan)');
$savedAcupId = (int) $savedAcup['id'];
echo "PASSED! Saved Acupuncture Record ID: {$savedAcupId}." . PHP_EOL;

// 6. Test Save Physiotherapy Record via Admin
echo "6. Testing Save Physiotherapy Record via Admin ... ";
$_POST = [
    'record_type' => 'physiotherapy',
    'patient_id' => $createdPatientId,
    'session_date' => date('Y-m-d'),
    'physio_user_id' => 1,
    'session_number' => 1,
    'pain_score_before' => 7,
    'pain_score_after' => 3,
    'rom_mmt_notes' => 'Lumbar flexion membaik',
    'therapy_given' => 'TENS lumbal 15 menit, manual stretching hamstring',
    'progress_status' => 'membaik_signifikan',
    'progress_notes' => 'Pasien dapat membungkuk tanpa nyeri tajam',
    'home_exercise_program' => 'Pelvic tilt exercise 2x sehari',
    'next_control_date' => date('Y-m-d', strtotime('+3 days')),
];
ob_start();
$controller->saveMedicalRecord();
ob_get_clean();

$stmtPhysio = $pdo->prepare("SELECT * FROM physiotherapy_medical_records WHERE patient_id = ? ORDER BY id DESC LIMIT 1");
$stmtPhysio->execute([$createdPatientId]);
$savedPhysio = $stmtPhysio->fetch();
assert($savedPhysio !== false, "Physiotherapy record must be saved");
assert((int)$savedPhysio['pain_score_before'] === 7 && (int)$savedPhysio['pain_score_after'] === 3);
$savedPhysioId = (int) $savedPhysio['id'];
echo "PASSED! Saved Physio Record ID: {$savedPhysioId}." . PHP_EOL;

// 7. Test Patient Deletion Disabled for Safety
echo "7. Testing Patient Deletion Disabled for Safety ... ";
$_POST = [
    'id' => $createdPatientId,
    'force_delete' => 1,
];
ob_start();
$controller->deletePatient();
ob_get_clean();

$stmtCheckStillThere = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE id = ?");
$stmtCheckStillThere->execute([$createdPatientId]);
assert((int) $stmtCheckStillThere->fetchColumn() === 1, "Patient must NOT be deleted (deletion is disabled)");

// Direct cleanup of temporary test patient records
$pdo->prepare("DELETE FROM acupuncture_medical_records WHERE patient_id = ?")->execute([$createdPatientId]);
$pdo->prepare("DELETE FROM physiotherapy_medical_records WHERE patient_id = ?")->execute([$createdPatientId]);
$pdo->prepare("DELETE FROM appointments WHERE patient_id = ?")->execute([$createdPatientId]);
$pdo->prepare("DELETE FROM patients WHERE id = ?")->execute([$createdPatientId]);
$pdo->prepare("DELETE FROM users WHERE phone = '089912345678'")->execute();
echo "PASSED! Patient deletion is securely disabled." . PHP_EOL;

echo PHP_EOL . "🎉 ALL 7 ADMIN PATIENT & MEDICAL RECORD TESTS PASSED FLAWLESSLY!" . PHP_EOL;

