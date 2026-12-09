<?php
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/CashierService.php';
require_once __DIR__ . '/../app/Services/MedicalRecordService.php';
require_once __DIR__ . '/../app/Controllers/PatientDashboardController.php';

use App\Config\Database;
use App\Services\AuthService;
use App\Controllers\PatientDashboardController;

echo "=========================================================\n";
echo "TEST: PATIENT PROFILE PAGE & DASHBOARD INTEGRATION\n";
echo "=========================================================\n\n";

$pdo = Database::getConnection();

// Find a test patient user
$stmt = $pdo->query("SELECT u.*, p.id as patient_id FROM users u JOIN patients p ON u.id = p.user_id WHERE u.role = 'patient' LIMIT 1");
$testUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$testUser) {
    echo "No existing linked patient user found, finding any patient user...\n";
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'patient' LIMIT 1");
    $testUser = $stmt->fetch(PDO::FETCH_ASSOC);
}

assert(!empty($testUser), 'A patient user must exist in the database');

// Mock session and login
$_SESSION = [];
$_SESSION['user'] = [
    'id' => $testUser['id'],
    'name' => $testUser['name'],
    'email' => $testUser['email'],
    'role' => 'patient',
    'phone' => $testUser['phone'] ?? '',
];

echo "1. Logged in as Patient: {$testUser['name']} (Email: {$testUser['email']})\n";

// Test 1: Render Patient Profile Page (/patient/profile)
echo "\n2. Testing GET /patient/profile...\n";
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/patient/profile';

ob_start();
(new PatientDashboardController())->profile();
$profileHtml = ob_get_clean();

assert(str_contains($profileHtml, 'Profil &amp; Identitas Pasien') || str_contains($profileHtml, 'Profil & Identitas Pasien'), 'Page title missing');
assert(str_contains($profileHtml, 'Formulir Data Pribadi Pasien'), 'Profile form missing');
assert(str_contains($profileHtml, 'KARTU PASIEN DIGITAL') || str_contains($profileHtml, 'Klinik Dr. Lenny Tandya'), 'Digital card missing');
assert(str_contains($profileHtml, 'RM-'), 'Medical record number missing');
assert(str_contains($profileHtml, 'name="nik"'), 'NIK input missing');
assert(str_contains($profileHtml, 'name="address"'), 'Address input missing');
echo "   -> PASSED: Dedicated Patient Profile page rendered successfully! (Length: " . strlen($profileHtml) . " bytes)\n";

// Test 2: Test Sidebar Navigation for Patient
echo "\n3. Testing Sidebar navigation for Patient...\n";
ob_start();
require __DIR__ . '/../app/Views/layouts/_sidebar.php';
$sidebarHtml = ob_get_clean();

assert(str_contains($sidebarHtml, 'Profil Pasien'), 'Sidebar Profil Pasien missing');
assert(str_contains($sidebarHtml, 'Akun Pasien'), 'Sidebar Akun Pasien missing');
assert(str_contains($sidebarHtml, 'Mutasi Deposit'), 'Sidebar Mutasi Deposit missing');
assert(str_contains($sidebarHtml, 'patient/profile'), 'Sidebar link to /patient/profile missing');
echo "   -> PASSED: Sidebar contains Profil Pasien, Akun Pasien, and Mutasi Deposit!\n";

// Test 3: Test Dashboard Profile Overview Card (/patient/dashboard)
echo "\n4. Testing GET /patient/dashboard Profile Card...\n";
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/patient/dashboard';

ob_start();
(new PatientDashboardController())->index();
$dashboardHtml = ob_get_clean();

assert(str_contains($dashboardHtml, 'Profil &amp; Identitas Terdaftar Pasien') || str_contains($dashboardHtml, 'Profil & Identitas Terdaftar Pasien'), 'Dashboard profile overview card missing');
assert(str_contains($dashboardHtml, 'patient/profile'), 'Dashboard link to /patient/profile missing');
assert(str_contains($dashboardHtml, 'Profil Pasien'), 'Banner button Profil Pasien missing');
echo "   -> PASSED: Dashboard includes Profil Pasien button and Profile Overview Card!\n";

// Test 4: Update Patient Profile via POST
echo "\n5. Testing POST /patient/profile (Update Profile)...\n";
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/patient/profile';

$originalName = $testUser['name'];
$originalPhone = $testUser['phone'] ?? '081234567890';
$updatedNik = '3201123456780001';
$updatedAddress = 'Jl. Percobaan No. 99, Jakarta';
$updatedBirthDate = '1995-08-17';
$updatedMedicalHistory = 'Alergi debu & amoxicillin';

$_POST = [
    'name' => $originalName,
    'phone' => $originalPhone,
    'nik' => $updatedNik,
    'gender' => 'P',
    'birth_date' => $updatedBirthDate,
    'address' => $updatedAddress,
    'medical_history' => $updatedMedicalHistory,
    'email' => $testUser['email'],
    'new_password' => '',
    'confirm_password' => '',
];

ob_start();
try {
    (new PatientDashboardController())->updateProfile();
} catch (\Throwable $e) {
    // Redirect might exit or throw depending on environment
}
ob_end_clean();

// Check in DB
$stmtCheck = $pdo->prepare("SELECT * FROM patients WHERE user_id = ? LIMIT 1");
$stmtCheck->execute([$testUser['id']]);
$updatedPatient = $stmtCheck->fetch(PDO::FETCH_ASSOC);

assert(!empty($updatedPatient), 'Patient record must exist in DB');
assert($updatedPatient['nik'] === $updatedNik, 'Patient NIK must be updated');
assert($updatedPatient['address'] === $updatedAddress, 'Patient address must be updated');
assert($updatedPatient['birth_date'] === $updatedBirthDate, 'Patient birth date must be updated');
assert($updatedPatient['medical_history'] === $updatedMedicalHistory, 'Patient medical history must be updated');

echo "   -> PASSED: Patient profile was successfully updated in database!\n";

echo "\n=========================================================\n";
echo "🎉 ALL PATIENT PROFILE TESTS PASSED SUCCESSFULLY!\n";
echo "=========================================================\n";
