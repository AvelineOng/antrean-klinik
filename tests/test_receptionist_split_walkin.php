<?php
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Controllers/ReceptionistController.php';

use App\Config\Database;
use App\Services\AuthService;
use App\Controllers\ReceptionistController;

echo "=========================================================\n";
echo "TEST: RECEPTIONIST DASHBOARD & DEDICATED WALKIN SPLIT\n";
echo "=========================================================\n\n";

$pdo = Database::getConnection();

// Mock session and login as receptionist
$_SESSION = [];
AuthService::login('petugas@klinik.com', 'petugas123');
$user = AuthService::user();
echo "1. Logged in as: {$user['name']} (Role: {$user['role']})\n";
assert($user['role'] === 'receptionist', 'Must be receptionist');

// Test 1: Receptionist Dashboard View (/receptionist)
echo "\n2. Testing Receptionist Dashboard (/receptionist)...\n";
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/receptionist';
$_GET = ['date' => date('Y-m-d')];

ob_start();
(new ReceptionistController())->index();
$dashHtml = ob_get_clean();

assert(str_contains($dashHtml, 'Dashboard Resepsionis &amp; Antrean Pasien'), 'Dashboard title missing');
assert(str_contains($dashHtml, '/receptionist/walkin'), 'Walk-in CTA button missing');
assert(str_contains($dashHtml, 'Total Pasien Hari Ini'), 'Stats card missing');
assert(str_contains($dashHtml, 'Antrean Pasien:'), 'Queue table header missing');
assert(str_contains($dashHtml, 'btn-voice-call'), 'Voice call button missing');
assert(str_contains($dashHtml, 'btn-update-status'), 'Update status button missing');
echo "   -> PASSED: Dashboard Resepsionis successfully rendered (Length: " . strlen($dashHtml) . " bytes)\n";

// Test 2: Dedicated Walk-in Page (/receptionist/walkin)
echo "\n3. Testing Dedicated Walk-in Desk (/receptionist/walkin)...\n";
$_SERVER['REQUEST_URI'] = '/receptionist/walkin';
$_GET = ['date' => date('Y-m-d')];

ob_start();
(new ReceptionistController())->walkin();
$walkinHtml = ob_get_clean();

assert(str_contains($walkinHtml, 'Meja Pendaftaran Pasien Walk-in'), 'Walk-in desk title missing');
assert(str_contains($walkinHtml, 'Pilih Pasien Terdaftar (Member)'), 'Mode existing tab missing');
assert(str_contains($walkinHtml, 'Daftarkan Pasien Baru'), 'Mode new tab missing');
assert(str_contains($walkinHtml, 'patientSearchInput'), 'Patient combobox search input missing');
assert(str_contains($walkinHtml, 'selectedPatientCard'), 'Selected patient card missing');
assert(str_contains($walkinHtml, 'new_patient_name'), 'New patient input missing');
assert(str_contains($walkinHtml, 'new_patient_phone'), 'New patient phone input missing');
assert(str_contains($walkinHtml, 'walkin_start_time'), 'Slot dropdown missing');
assert(str_contains($walkinHtml, 'walkin_room_select'), 'Bed selector missing');
assert(str_contains($walkinHtml, 'min="' . date('Y-m-d') . '"'), 'Date picker min today attribute missing');
assert(str_contains($walkinHtml, 'Kembali ke Dashboard Antrean'), 'Back to dashboard link missing');
echo "   -> PASSED: Meja Walk-in successfully rendered (Length: " . strlen($walkinHtml) . " bytes)\n";

// Test 3: Sidebar Navigation for Receptionist
echo "\n4. Testing Receptionist Sidebar Navigation...\n";
ob_start();
require __DIR__ . '/../app/Views/layouts/_sidebar.php';
$sidebarHtml = ob_get_clean();

assert(str_contains($sidebarHtml, 'Dashboard Antrean'), 'Dashboard Antrean menu missing from sidebar');
assert(str_contains($sidebarHtml, 'Meja Walk-in'), 'Meja Walk-in menu missing from sidebar');
assert(str_contains($sidebarHtml, '/receptionist/walkin'), 'Link to /receptionist/walkin missing in sidebar');
echo "   -> PASSED: Sidebar contains separated Dashboard and Meja Walk-in!\n";

echo "\n=========================================================\n";
echo "🎉 ALL TESTS PASSED SUCCESSFULLY!\n";
echo "=========================================================\n";
