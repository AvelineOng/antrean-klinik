<?php
require __DIR__ . '/../app/Config/Database.php';
require __DIR__ . '/../app/Config/App.php';
require __DIR__ . '/../app/Models/Setting.php';
require __DIR__ . '/../app/Services/AuthService.php';
require __DIR__ . '/../app/Services/PatientService.php';
require __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';

use App\Config\Database;
use App\Services\AuthService;
use App\Services\PatientService;
use App\Services\WhatsAppCloudApiService;

echo "=== TEST: EXISTING PATIENT ACCOUNT CLAIM & REGISTRATION FLOW ===\n\n";

$pdo = Database::getConnection();
$testPhone = '081299998888';
$testNormPhone = WhatsAppCloudApiService::normalizePhoneNumber($testPhone);
$testEmail = 'riko.test@gmail.com';

// Cleanup any remnants of previous test runs
$pdo->prepare("DELETE FROM users WHERE email = ? OR phone = ?")->execute([$testEmail, $testNormPhone]);
$pdo->prepare("DELETE FROM patients WHERE phone = ? OR phone = ?")->execute([$testPhone, $testNormPhone]);

// -------------------------------------------------------------
// SCENARIO 1: Patient originally registered via WhatsApp/Walkin
// -------------------------------------------------------------
echo "1. Simulating patient created via WhatsApp / Walk-in...\n";
$stmtIns = $pdo->prepare("
    INSERT INTO patients (name, phone, gender, deposit_balance, created_at, updated_at)
    VALUES ('Riko Test', ?, 'L', 50000.00, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
");
$stmtIns->execute([$testNormPhone]);
$initialPatientId = (int) $pdo->lastInsertId();

// Ensure an initial account with default pass 'klinik123'
$initialUserId = PatientService::ensureUserAccount($pdo, $initialPatientId, 'Riko Test', $testNormPhone, null, 'klinik123');
echo "   -> Created Patient ID: {$initialPatientId}, Linked User ID: {$initialUserId}\n";

// Test direct login with Phone and default password 'klinik123'
$loginRes = AuthService::login($testPhone, 'klinik123');
assert($loginRes !== null, "Pasien harus bisa login langsung dengan Nomor HP dan kata sandi default klinik123!");
assert((int)$loginRes['patient_id'] === $initialPatientId, "Patient ID saat login harus sesuai dengan ID pasien lama!");
echo "   [PASSED] Pasien lama berhasil login langsung via No HP dan password default 'klinik123'!\n\n";

// -------------------------------------------------------------
// SCENARIO 2: Patient goes to /register to set personal email & password
// -------------------------------------------------------------
echo "2. Simulating patient opening /register to set custom email & password...\n";
$regResult = AuthService::registerPatient([
    'name' => 'Riko Test Permana',
    'phone' => $testPhone,
    'email' => $testEmail,
    'nik' => '3201234567890001',
    'gender' => 'L',
    'password' => 'secretPassword999',
    'address' => 'Jl. Akupunktur No. 12'
]);

assert($regResult['success'] === true, "Registrasi akun pasien lama harus berhasil!");
assert($regResult['is_linked_existing'] === true, "Harus menautkan ke data pasien yang sudah ada!");

// Check database: strictly NO duplicate in patients table
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE phone = ? OR phone = ?");
$stmtCount->execute([$testPhone, $testNormPhone]);
$totalPatients = (int) $stmtCount->fetchColumn();
assert($totalPatients === 1, "JUMLAH PASIEN HARUS TETAP 1 (TIDAK BOLEH ADA REDUNDANSI/DUPLIKASI)! Ditemukan: {$totalPatients}");
echo "   [PASSED] Zero Redundancy: Total baris di tabel patients strictly 1!\n";

// Check patient details: deposit must be preserved
$stmtCheckP = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$stmtCheckP->execute([$initialPatientId]);
$updatedPatient = $stmtCheckP->fetch(PDO::FETCH_ASSOC);

assert((float)$updatedPatient['deposit_balance'] === 50000.00, "Saldo deposit Rp 50.000 harus tetap utuh dan tersambung!");
assert($updatedPatient['nik'] === '3201234567890001', "NIK harus berhasil dilengkapi!");
echo "   [PASSED] Saldo deposit Rp " . number_format($updatedPatient['deposit_balance'], 0, ',', '.') . " dan rekam medis tetap utuh!\n\n";

// -------------------------------------------------------------
// SCENARIO 3: Patient logs in with the newly registered credentials
// -------------------------------------------------------------
echo "3. Testing login with newly registered email and personal password...\n";
$newLogin = AuthService::login($testEmail, 'secretPassword999');
assert($newLogin !== null, "Pasien harus bisa login dengan email dan password baru!");
assert((int)$newLogin['patient_id'] === $initialPatientId, "Patient ID yang login harus tetap ID pasien lama!");
echo "   [PASSED] Login dengan email baru '{$testEmail}' sukses dan membuka rekam medis pasien yang sama!\n\n";

// Cleanup test records
$pdo->prepare("DELETE FROM users WHERE email = ? OR phone = ?")->execute([$testEmail, $testNormPhone]);
$pdo->prepare("DELETE FROM patients WHERE id = ?")->execute([$initialPatientId]);
echo "Cleanup completed successfully.\n";

echo "====================================================================\n";
echo "🎉 ALL TESTS PASSED! ALUR PENDAFTARAN AKUN PASIEN LAMA 100% SUKSES!\n";
echo "====================================================================\n";
