<?php
/**
 * Functional Web Integration Test for Acupuncture Clinic System
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/QrCodeService.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/WhatsAppChatbotStateMachine.php';
require_once __DIR__ . '/../app/Services/MedicalRecordService.php';
require_once __DIR__ . '/../app/Services/AppointmentReminderService.php';
require_once __DIR__ . '/../app/Controllers/LandingController.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';
require_once __DIR__ . '/../app/Controllers/BookingController.php';
require_once __DIR__ . '/../app/Controllers/PatientDashboardController.php';
require_once __DIR__ . '/../app/Controllers/ReceptionistController.php';
require_once __DIR__ . '/../app/Controllers/AdminController.php';
require_once __DIR__ . '/../app/Controllers/DisplayController.php';
require_once __DIR__ . '/../app/Controllers/ApiController.php';
require_once __DIR__ . '/../app/Controllers/WhatsAppWebhookController.php';

use App\Config\App;
use App\Config\Database;
use App\Services\AuthService;
use App\Controllers\LandingController;
use App\Controllers\AuthController;
use App\Controllers\BookingController;
use App\Controllers\DisplayController;
use App\Controllers\ReceptionistController;
use App\Controllers\AdminController;
use App\Controllers\PatientDashboardController;

echo "=== RUNNING FUNCTIONAL WEB INTEGRATION TESTS ===\n\n";

// Helper to capture controller output
function captureOutput(callable $fn): string {
    ob_start();
    $fn();
    return ob_get_clean();
}

// 1. Landing Page Test
echo "1. Testing Landing Page rendering ... ";
$landingHtml = captureOutput(function() {
    (new LandingController())->index();
});
assert(str_contains($landingHtml, 'dr. Lenny Tandya, Sp.Ak'), 'Therapist name missing on landing');
assert(str_contains($landingHtml, 'Single Therapist'), 'Single therapist tag missing on landing');
assert(str_contains($landingHtml, 'Daftar Antrean Online'), 'CTA button missing on landing');
assert(str_contains($landingHtml, 'Testimoni Pasien'), 'Testimonials section missing on landing');
echo "PASSED! Length: " . strlen($landingHtml) . " bytes\n";

// 2. Booking Page Test (Verify Styles & Elements)
echo "2. Testing Online Booking Page rendering & styling ... ";
$_GET['date'] = date('Y-m-d');
$bookingHtml = captureOutput(function() {
    (new BookingController())->index();
});
assert(str_contains($bookingHtml, '<style>'), 'Embedded styles missing from booking page');
assert(str_contains($bookingHtml, '--primary: #059669;'), 'Primary color css variable missing');
assert(str_contains($bookingHtml, 'Pilih Tanggal Kunjungan'), 'Date selection step missing');
assert(str_contains($bookingHtml, 'Pilih Jam Pelayanan Terapis'), 'Time slot step missing');
assert(!str_contains($bookingHtml, 'Pilih Ruangan Tindakan'), 'Room selection step should be removed');
assert(str_contains($bookingHtml, 'whatsappSimulator'), 'Floating WA widget missing');
echo "PASSED! Length: " . strlen($bookingHtml) . " bytes\n";

// 2b. Booking Status Search Page Test
echo "2b. Testing Booking Status Search Page ... ";
$_GET['code'] = '';
$statusInitialHtml = captureOutput(function() {
    (new BookingController())->status();
});
assert(str_contains($statusInitialHtml, 'Cek Status Pendaftaran & Antrean'), 'Status title missing');
assert(str_contains($statusInitialHtml, 'Gunakan Kode Booking'), 'Guidance section missing');

$_GET['code'] = 'KJ-001';
$statusSearchHtml = captureOutput(function() {
    (new BookingController())->status();
});
assert(str_contains($statusSearchHtml, 'KJ-001'), 'Searched booking code missing in results');
echo "PASSED! Initial: " . strlen($statusInitialHtml) . " bytes, Search: " . strlen($statusSearchHtml) . " bytes\n";

// 3. Display TV Monitor Test
echo "3. Testing Waiting Room TV Display Monitor ... ";
$displayHtml = captureOutput(function() {
    (new DisplayController())->index();
});
assert(str_contains($displayHtml, 'Layar Monitor Antrean Pasien'), 'Title missing on TV monitor');
assert(str_contains($displayHtml, 'NOMOR ANTREAN'), 'Queue number section missing');
assert(str_contains($displayHtml, 'DAFTAR TUNGGU BERIKUTNYA'), 'Waiting list section missing');
assert(str_contains($displayHtml, 'ANTREAN ONLINE'), 'Online waiting column missing');
assert(str_contains($displayHtml, 'ANTREAN WALK-IN'), 'Walk-in waiting column missing');
assert(str_contains($displayHtml, 'enableAudio()'), 'Speech synthesizer call function missing');
echo "PASSED! Length: " . strlen($displayHtml) . " bytes\n";

// 4. Receptionist Walk-in View Test (as Receptionist)
echo "4. Testing Receptionist Desk View ... ";
$_SESSION['user'] = [
    'id' => 2,
    'name' => 'Siti Rahmawati',
    'email' => 'petugas@klinik.com',
    'role' => 'receptionist',
    'phone' => '081234567801'
];
$receptionistHtml = captureOutput(function() {
    (new ReceptionistController())->index();
});
assert(str_contains($receptionistHtml, 'Pendaftaran Pasien Walk-in'), 'Receptionist title missing');
assert(str_contains($receptionistHtml, 'Protokol Kegawatdaruratan Medis'), 'Emergency triage disclaimer missing');
assert(str_contains($receptionistHtml, 'Check-in Pasien'), 'Check-in box missing');
assert(str_contains($receptionistHtml, 'Total Pasien Hari Ini'), 'Queue stats missing');
echo "PASSED! Length: " . strlen($receptionistHtml) . " bytes\n";

// 5. Admin Dashboard View Test (as Admin)
echo "5. Testing Admin Dashboard View ... ";
$_SESSION['user'] = [
    'id' => 1,
    'name' => 'Administrator Klinik',
    'email' => 'admin@klinik.com',
    'role' => 'admin',
    'phone' => '081234567800'
];
$adminHtml = captureOutput(function() {
    (new AdminController())->dashboard();
});
assert(str_contains($adminHtml, 'Dashboard Manajemen Antrean & Kalender Terapis'), 'Admin title missing');
assert(str_contains($adminHtml, 'Single Therapist Scheduling'), 'Single therapist tag missing');
assert(str_contains($adminHtml, 'Total Pasien'), 'Stats cards missing');
assert(!str_contains($adminHtml, '/admin/rooms'), 'Rooms link should be removed from admin sidebar');
echo "PASSED! Length: " . strlen($adminHtml) . " bytes\n";

// 6. Admin Schedule Settings View Test
echo "6. Testing Admin Schedule Settings View ... ";
$schedHtml = captureOutput(function() {
    (new AdminController())->scheduleSettings();
});
assert(str_contains($schedHtml, 'Dokter / Asisten Penanggung Jawab Jadwal'), 'Therapist assignment section missing');
assert(str_contains($schedHtml, 'Daftar Dokter &amp; Asisten Dokter'), 'Therapists CRUD section missing');
assert(str_contains($schedHtml, 'Jam Operasional & Interval Terapis'), 'Schedule settings missing');
assert(str_contains($schedHtml, 'Batas Waktu Pelepasan Slot Walk-in ke Online'), 'Walk-in release field missing');
echo "PASSED!\n";

// 7. Admin WhatsApp Settings View Test
echo "7. Testing Admin WhatsApp Settings View ... ";
$waHtml = captureOutput(function() {
    (new AdminController())->whatsappSettings();
});
assert(str_contains($waHtml, 'Integrasi WhatsApp Cloud API & Chatbot'), 'WA settings title missing');
assert(str_contains($waHtml, 'Callback URL:'), 'Webhook url info missing');
assert(str_contains($waHtml, 'Template Pesan Otomatis WhatsApp'), 'Templates table missing');
echo "PASSED!\n";

// 8. Patient Dashboard View Test (as Patient)
echo "8. Testing Patient Dashboard View ... ";
$_SESSION['user'] = [
    'id' => 3,
    'name' => 'Budi Santoso',
    'email' => 'pasien@gmail.com',
    'role' => 'patient',
    'phone' => '081234567802'
];
$patientHtml = captureOutput(function() {
    (new PatientDashboardController())->index();
});
assert(str_contains($patientHtml, 'Dashboard Pasien'), 'Patient dashboard title missing');
assert(str_contains($patientHtml, 'Riwayat Kunjungan') && str_contains($patientHtml, 'Tiket Antrean'), 'History table missing');
echo "PASSED!\n";

// 9. Admin Patient Management View Test (/admin/patients)
echo "9. Testing Admin Patient Management View (/admin/patients) ... ";
$_SESSION['user'] = [
    'id' => 1,
    'name' => 'dr. Lenny Tandya (Admin)',
    'email' => 'admin@klinik.com',
    'role' => 'admin',
    'phone' => '081234567890'
];
$adminPatientsHtml = captureOutput(function() {
    (new AdminController())->patients();
});
assert(str_contains($adminPatientsHtml, 'Manajemen Data Pasien &amp; Member'), 'Admin patient title missing');
assert(str_contains($adminPatientsHtml, 'Total Pasien Terdaftar'), 'Patient stats missing');
assert(str_contains($adminPatientsHtml, 'Tambah Pasien Baru'), 'Add patient button missing');
echo "PASSED! Length: " . strlen($adminPatientsHtml) . " bytes\n";

// 12. Admin Medical Records View Test (/admin/medical-records)
echo "12. Testing Admin Medical Records View (/admin/medical-records) ... ";
$adminMrHtml = captureOutput(function() {
    (new AdminController())->medicalRecords();
});
assert(str_contains($adminMrHtml, 'Rekam Medis Pasien (Electronic Medical Record)'), 'Admin EMR title missing');
assert(str_contains($adminMrHtml, 'Catat Sesi Akupunktur'), 'Acupuncture record action missing');
assert(str_contains($adminMrHtml, 'Catat Kontrol Fisioterapi'), 'Physiotherapy record action missing');
echo "PASSED! Length: " . strlen($adminMrHtml) . " bytes\n";

echo "\n✨ ALL FUNCTIONAL WEB VIEWS & CONTROLLERS VALIDATED 100% SUCCESSFULLY!\n";
