<?php
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/PatientService.php';
require_once __DIR__ . '/../app/Services/TimetableService.php';
require_once __DIR__ . '/../app/Controllers/ReceptionistController.php';

use App\Config\Database;
use App\Services\PatientService;
use App\Services\TimetableService;
use App\Services\SingleTherapistSchedulingService;

$pdo = Database::getConnection();
echo "=== TESTING TIMETABLE & SHARED PHONE / NIK ONLY REGISTRATION ===\n\n";

$testPhone = '081299990001';
$motherName = 'Ibu Nurul Hidayah ' . rand(100, 999);
$childName = 'Anak Rizky Pratama ' . rand(100, 999);
$elderlyNik = '3507' . rand(100000000000, 999999999999);
$elderlyName = 'Kakek Sastro Wardoyo ' . rand(100, 999);

// 1. Register Mother via PatientService
echo "[TEST 1] Registering Mother: '$motherName' with phone '$testPhone'...\n";
$resMother = PatientService::createPatient([
    'name' => $motherName,
    'phone' => $testPhone,
    'gender' => 'P',
    'nik' => '3507010101010001'
]);

assert($resMother['success'] === true, "Mother registration failed: " . ($resMother['error'] ?? ''));
$motherId = $resMother['patient_id'];
echo "✓ Mother registered successfully with Patient ID: $motherId\n";

// 2. Register Child with the SAME PHONE NUMBER
echo "\n[TEST 2] Registering Child: '$childName' with SAME PHONE '$testPhone'...\n";
$resChild = PatientService::createPatient([
    'name' => $childName,
    'phone' => $testPhone,
    'gender' => 'L',
    'nik' => '3507020202020002'
]);

assert($resChild['success'] === true, "Child registration failed: " . ($resChild['error'] ?? ''));
$childId = $resChild['patient_id'];
echo "✓ Child registered successfully with Patient ID: $childId\n";

// Verify Mother's name was NOT overwritten
$stmtCheckMother = $pdo->prepare("SELECT name, phone FROM patients WHERE id = ?");
$stmtCheckMother->execute([$motherId]);
$motherData = $stmtCheckMother->fetch(PDO::FETCH_ASSOC);

assert($motherData['name'] === $motherName, "BUG DETECTED: Mother's name was overwritten by Child's name!");
assert($motherId !== $childId, "Mother and Child must have distinct patient IDs!");
echo "✓ Mother record preserved! Name: '{$motherData['name']}', ID: $motherId (distinct from Child ID: $childId)\n";

// 3. Register Elderly Patient with NIK only (NO PHONE)
echo "\n[TEST 3] Registering Elderly Patient: '$elderlyName' with NIK '$elderlyNik' and NO PHONE...\n";
$resElderly = PatientService::createPatient([
    'name' => $elderlyName,
    'phone' => '', // No phone
    'nik' => $elderlyNik,
    'gender' => 'L'
]);

assert($resElderly['success'] === true, "Elderly registration failed: " . ($resElderly['error'] ?? ''));
$elderlyId = $resElderly['patient_id'];
echo "✓ Elderly patient registered successfully with Patient ID: $elderlyId\n";

$stmtCheckElderly = $pdo->prepare("SELECT name, phone, nik FROM patients WHERE id = ?");
$stmtCheckElderly->execute([$elderlyId]);
$elderlyData = $stmtCheckElderly->fetch(PDO::FETCH_ASSOC);

assert(empty($elderlyData['phone']), "Elderly phone must be NULL or empty!");
assert($elderlyData['nik'] === $elderlyNik, "Elderly NIK must match!");
echo "✓ Elderly record verified! Phone is NULL, NIK: '{$elderlyData['nik']}'\n";

// 4. Test Booking into Timetable Slots
echo "\n[TEST 4] Booking Mother, Child, and Elderly into Timetable Slots...\n";
$bookingDate = date('Y-m-d', strtotime('tomorrow'));
if (date('N', strtotime($bookingDate)) == 7) {
    // If Sunday, use next Monday
    $bookingDate = date('Y-m-d', strtotime('+2 days'));
}

$bookMother = SingleTherapistSchedulingService::createBookingWithLock([
    'user_id' => 1,
    'patient_id' => $motherId,
    'appointment_date' => $bookingDate,
    'start_time' => '09:00',
    'room_id' => 1,
    'registration_source' => 'walk_in',
    'complaint' => 'Akupunktur Ibu'
]);
assert($bookMother['success'] === true, "Mother booking failed: " . ($bookMother['error'] ?? ''));
echo "✓ Mother booked at $bookingDate 09:00 WIB, Queue: {$bookMother['appointment']['queue_number']}\n";

$bookChild = SingleTherapistSchedulingService::createBookingWithLock([
    'user_id' => 1,
    'patient_id' => $childId,
    'appointment_date' => $bookingDate,
    'start_time' => '09:00',
    'room_id' => 2,
    'registration_source' => 'walk_in',
    'complaint' => 'Akupunktur Anak'
]);
assert($bookChild['success'] === true, "Child booking failed: " . ($bookChild['error'] ?? ''));
echo "✓ Child booked at $bookingDate 09:00 WIB, Queue: {$bookChild['appointment']['queue_number']}\n";

// 5. Test TimetableService Matrix Data
echo "\n[TEST 5] Testing TimetableService::getWeekData()...\n";
$weekData = TimetableService::getWeekData($bookingDate);

assert(!empty($weekData['days']), "Timetable days must not be empty!");
assert(count($weekData['days']) === 7, "Timetable must have 7 days!");
assert(!empty($weekData['time_slots']), "Timetable time_slots must not be empty!");
assert(isset($weekData['grid']['09:00'][$bookingDate]), "Grid slot 09:00 for bookingDate must exist!");

$cell0900 = $weekData['grid']['09:00'][$bookingDate];
echo "✓ Grid cell for $bookingDate at 09:00 WIB: Booked = {$cell0900['total_booked']}/8, Remaining = {$cell0900['remaining_slots']}\n";

$cellApptNames = array_column($cell0900['appointments'], 'patient_name');
assert(in_array($motherName, $cellApptNames), "Mother must appear in 09:00 timetable cell!");
assert(in_array($childName, $cellApptNames), "Child must appear in 09:00 timetable cell!");
echo "✓ Both Mother ('$motherName') and Child ('$childName') appear as distinct appointments in the same 09:00 cell!\n";

echo "\n🎉 ALL TESTS PASSED SUCCESSFULLY! Both Ibu-Anak shared phone and Lansia NIK only work perfectly!\n";
