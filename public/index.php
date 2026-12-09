<?php
/**
 * ACUPUNCTURE CLINIC QUEUE MANAGEMENT SYSTEM
 * Unified Front Controller & Router
 */

// Enable error reporting during deployment/debugging
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// PHP 7.x backward compatibility polyfills
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }
}
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool {
        return $needle === '' || substr($haystack, -strlen($needle)) === $needle;
    }
}

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    @session_start();
}
date_default_timezone_set('Asia/Jakarta');

// Autoloader for App namespace
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Config\App;
use App\Config\Database;
use App\Controllers\AuthController;
use App\Controllers\LandingController;
use App\Controllers\BookingController;
use App\Controllers\PatientDashboardController;
use App\Controllers\ReceptionistController;
use App\Controllers\DoctorController;
use App\Controllers\PhysioController;
use App\Controllers\AssistantController;
use App\Controllers\AdminController;
use App\Controllers\DisplayController;
use App\Controllers\WhatsAppWebhookController;
use App\Controllers\ApiController;
use App\Controllers\CashierController;

// Ensure database connection with informative error output
try {
    Database::getConnection();
} catch (\Throwable $e) {
    http_response_code(500);
    echo '<div style="font-family:system-ui,-apple-system,sans-serif; max-width:680px; margin:40px auto; padding:25px 30px; border:2px solid #ef4444; border-radius:14px; background:#fef2f2; color:#991b1b; box-shadow:0 10px 25px rgba(0,0,0,0.08);">';
    echo '<h2 style="margin-top:0; display:flex; align-items:center; gap:8px;">⚠️ Galat Koneksi Database (Error 500)</h2>';
    echo '<p style="font-size:15px; line-height:1.6; background:#fff; padding:12px 16px; border-radius:8px; border:1px solid #fecaca; color:#b91c1c; font-family:monospace;">' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<div style="font-size:14px; color:#334155; margin-top:18px; line-height:1.6;">';
    echo '<p><strong>Solusi di cPanel:</strong></p>';
    echo '<ol style="padding-left:20px; margin-top:8px;">';
    echo '<li>Pastikan file <code>.env</code> sudah ada di folder website Anda di cPanel.</li>';
    echo '<li>Buka file <code>.env</code> dan pastikan kredensial (nama DB, User DB, dan Password) sudah sama dengan yang dibuat di menu <strong>MySQL Databases</strong> cPanel.</li>';
    echo '<li>Pastikan User database sudah dihubungkan ke Database dengan hak akses <strong>ALL PRIVILEGES</strong>.</li>';
    echo '</ol>';
    echo '</div>';
    echo '</div>';
    exit;
}

// If invoked from CLI test script without web request, stop here
if (PHP_SAPI === 'cli' && empty($_SERVER['REQUEST_URI'])) {
    return;
}

// Parse requested route
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$baseDir = dirname($scriptName);
if ($baseDir === '.' || $baseDir === '/' || $baseDir === '\\') {
    $baseDir = '';
} else {
    $baseDir = '/' . trim(str_replace('\\', '/', $baseDir), '/');
}

$path = parse_url($requestUri, PHP_URL_PATH);
while (!empty($baseDir) && str_starts_with($path, $baseDir)) {
    $path = substr($path, strlen($baseDir));
}

// Fallback to ?route= or ?r= parameter if URL rewriting is not configured
if (isset($_GET['route'])) {
    $path = '/' . ltrim($_GET['route'], '/');
} elseif (isset($_GET['r'])) {
    $path = '/' . ltrim($_GET['r'], '/');
}

$path = '/' . trim($path, '/');
if ($path === '//' || $path === '') {
    $path = '/';
}

// Serve static assets directly if requested through index.php
$staticCandidate = __DIR__ . $path;
if (!file_exists($staticCandidate)) {
    $staticCandidate = dirname(__DIR__) . $path;
}
if ($path !== '/' && file_exists($staticCandidate) && !is_dir($staticCandidate)) {
    $ext = strtolower(pathinfo($staticCandidate, PATHINFO_EXTENSION));
    $mimes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'txt' => 'text/plain; charset=UTF-8',
        'xml' => 'application/xml; charset=UTF-8',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
    ];
    if (isset($mimes[$ext])) {
        header("Content-Type: {$mimes[$ext]}");
    }
    readfile($staticCandidate);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Route Dispatcher
try {
    switch (true) {
    // 1. Landing Page
    case $path === '/':
        (new LandingController())->index();
        break;

    // 2. Authentication
    case $path === '/login' && $method === 'GET':
        (new AuthController())->showLogin();
        break;
    case $path === '/login' && $method === 'POST':
        (new AuthController())->login();
        break;
    case $path === '/register' && $method === 'GET':
        (new AuthController())->showRegister();
        break;
    case $path === '/register' && $method === 'POST':
        (new AuthController())->register();
        break;
    case $path === '/logout':
        (new AuthController())->logout();
        break;

    // 3. Patient Online Booking
    case $path === '/booking':
        (new BookingController())->index();
        break;
    case $path === '/booking/store':
        (new BookingController())->store();
        break;
    case $path === '/booking/success':
        (new BookingController())->success();
        break;
    case $path === '/booking/status':
        (new BookingController())->status();
        break;
    case $path === '/booking/cancel':
        (new BookingController())->cancel();
        break;

    // 4. Patient Dashboard, Profile & Deposit
    case $path === '/patient/dashboard':
        (new PatientDashboardController())->index();
        break;
    case ($path === '/patient/profile' || $path === '/patient/profil') && $method === 'GET':
        (new PatientDashboardController())->profile();
        break;
    case ($path === '/patient/profile' || $path === '/patient/profil' || $path === '/patient/profile/update') && $method === 'POST':
        (new PatientDashboardController())->updateProfile();
        break;
    case $path === '/patient/deposit':
        (new PatientDashboardController())->deposit();
        break;

    // 5. Receptionist Desk & Walk-in
    case ($path === '/receptionist' || $path === '/receptionist/dashboard'):
        (new ReceptionistController())->index();
        break;
    case ($path === '/receptionist/walkin' || $path === '/receptionist/walk-in'):
        (new ReceptionistController())->walkin();
        break;
    case ($path === '/receptionist/timetable' || $path === '/receptionist/jadwal-matriks'):
        (new ReceptionistController())->timetable();
        break;
    case $path === '/receptionist/store':
        (new ReceptionistController())->storeWalkIn();
        break;
    case ($path === '/receptionist/timetable/update-complaint' || $path === '/admin/timetable/update-complaint') && $method === 'POST':
        (new ReceptionistController())->updateComplaint();
        break;
    case $path === '/receptionist/check-in':
        (new ReceptionistController())->checkIn();
        break;
    case $path === '/receptionist/update-status':
        (new ReceptionistController())->updateStatus();
        break;
    case ($path === '/receptionist/toggle-bot' || $path === '/admin/toggle-bot'):
        (new ReceptionistController())->toggleBot();
        break;

    // 5b-2. Rekam Tindakan & Treatment Pasien (Dokter, Fisio, Asisten)
    case ($path === '/receptionist/treatments' || $path === '/receptionist/tindakan' || $path === '/admin/treatments' || $path === '/admin/tindakan'):
        (new ReceptionistController())->treatments();
        break;
    case ($path === '/receptionist/treatments/save-assistant-note' || $path === '/admin/treatments/save-assistant-note') && $method === 'POST':
        (new ReceptionistController())->saveAssistantNote();
        break;
    case ($path === '/receptionist/treatments/delete-assistant-note' || $path === '/admin/treatments/delete-assistant-note') && $method === 'POST':
        (new ReceptionistController())->deleteAssistantNote();
        break;
    case $path === '/api/patient-treatments':
        (new ReceptionistController())->apiPatientTreatments();
        break;

    // 5c. Dokter (Rekam Medik Akupunktur)
    case $path === '/dokter':
        (new DoctorController())->index();
        break;
    case $path === '/dokter/rekam-medik/save':
        (new DoctorController())->save();
        break;
    case $path === '/dokter/rekam-medik/delete':
        (new DoctorController())->delete();
        break;

    // 5d. Fisioterapis (Rekam Medik & Kontrol Perkembangan Fisio)
    case $path === '/fisio':
        (new PhysioController())->index();
        break;
    case $path === '/fisio/rekam-medik/save':
        (new PhysioController())->save();
        break;
    case $path === '/fisio/rekam-medik/delete':
        (new PhysioController())->delete();
        break;

    // 5e. Asisten Medis (Triage, Tanda Vital & Kesiapan Alat)
    case $path === '/asisten':
        (new AssistantController())->index();
        break;
    case $path === '/asisten/save' && $method === 'POST':
        (new AssistantController())->save();
        break;
    case $path === '/asisten/history':
        (new AssistantController())->history();
        break;
    case ($path === '/asisten/activity/save' || $path === '/asisten/save-note') && $method === 'POST':
        (new AssistantController())->saveActivityNote();
        break;
    case ($path === '/asisten/activity/delete' || $path === '/asisten/delete-note') && $method === 'POST':
        (new AssistantController())->deleteActivityNote();
        break;

    // 6. Admin & Therapist Management
    case ($path === '/admin' || $path === '/admin/dashboard'):
        (new AdminController())->dashboard();
        break;
    case ($path === '/admin/timetable' || $path === '/admin/jadwal-matriks'):
        (new AdminController())->timetable();
        break;
    case ($path === '/admin/patients' || $path === '/admin/pasien' || $path === '/receptionist/patients' || $path === '/receptionist/pasien'):
        (new AdminController())->patients();
        break;
    case ($path === '/admin/patients/save' || $path === '/admin/pasien/save' || $path === '/receptionist/patients/save' || $path === '/receptionist/pasien/save'):
        (new AdminController())->savePatient();
        break;
    case ($path === '/admin/patients/delete' || $path === '/admin/pasien/delete' || $path === '/receptionist/patients/delete' || $path === '/receptionist/pasien/delete'):
        (new AdminController())->deletePatient();
        break;
    case ($path === '/admin/medical-records' || $path === '/admin/rekam-medis'):
        (new AdminController())->medicalRecords();
        break;
    case ($path === '/admin/medical-records/save' || $path === '/admin/rekam-medis/save'):
        (new AdminController())->saveMedicalRecord();
        break;
    case ($path === '/admin/medical-records/delete' || $path === '/admin/rekam-medis/delete'):
        (new AdminController())->deleteMedicalRecord();
        break;
    case $path === '/admin/schedule-settings':
        (new AdminController())->scheduleSettings();
        break;
    case $path === '/admin/schedule-settings/save':
        (new AdminController())->saveScheduleSettings();
        break;
    case $path === '/admin/kpi-asisten':
        (new AdminController())->assistantKpi();
        break;
    case $path === '/admin/kpi-asisten/export-csv':
        (new AdminController())->exportAssistantKpiCsv();
        break;
    case $path === '/admin/therapists/save':
        (new AdminController())->saveTherapist();
        break;
    case $path === '/admin/whatsapp-settings':
        (new AdminController())->whatsappSettings();
        break;
    case $path === '/admin/whatsapp-settings/save':
        (new AdminController())->saveWhatsappSettings();
        break;
    case $path === '/admin/whatsapp-test':
        (new AdminController())->testSendWhatsApp();
        break;
    case ($path === '/admin/whatsapp/reminders/send' || $path === '/admin/reminders/send' || $path === '/admin/whatsapp/send-reminders'):
        (new AdminController())->sendUpcomingReminders();
        break;
    case $path === '/admin/export-csv':
        (new AdminController())->exportCsv();
        break;
    case ($path === '/admin/users' || $path === '/admin/kelola-akun' || $path === '/admin/accounts'):
        (new AdminController())->users();
        break;
    case ($path === '/admin/users/save' || $path === '/admin/kelola-akun/save'):
        (new AdminController())->saveUser();
        break;
    case ($path === '/admin/users/delete' || $path === '/admin/kelola-akun/delete'):
        (new AdminController())->deleteUser();
        break;
    case ($path === '/admin/users/restore' || $path === '/admin/kelola-akun/restore'):
        (new AdminController())->restoreUser();
        break;
    case ($path === '/admin/users/reset-password' || $path === '/admin/kelola-akun/reset-password'):
        (new AdminController())->resetUserPassword();
        break;

    // 6b. Kasir POS, E-Nota Digital & Saldo Deposit Pasien
    case ($path === '/admin/cashier' || $path === '/receptionist/cashier' || $path === '/cashier'):
        (new CashierController())->index();
        break;
    case ($path === '/cashier/quick-patient' || $path === '/receptionist/cashier/quick-patient') && $method === 'POST':
        (new CashierController())->quickAddPatient();
        break;
    case $path === '/cashier/checkout' && $method === 'POST':
        (new CashierController())->checkout();
        break;
    case preg_match('#^/invoices/(\d+)$#', $path, $matches) && $method === 'GET':
        (new CashierController())->showInvoice((int)$matches[1]);
        break;
    case preg_match('#^/invoices/(\d+)/pay$#', $path, $matches) && $method === 'GET':
        (new CashierController())->payDebt((int)$matches[1]);
        break;
    case preg_match('#^/invoices/(\d+)/confirm-debt-payment$#', $path, $matches) && $method === 'POST':
        (new CashierController())->confirmDebtPayment((int)$matches[1]);
        break;
    case ($path === '/admin/cashier/verify-debt-confirmation' || $path === '/receptionist/cashier/verify-debt-confirmation') && $method === 'POST':
        (new CashierController())->verifyDebtConfirmation();
        break;
    case preg_match('#^/invoices/(\d+)/send-whatsapp$#', $path, $matches) && $method === 'POST':
        (new CashierController())->sendWhatsAppReceipt((int)$matches[1]);
        break;
    case preg_match('#^/invoices/(\d+)/settle-debt$#', $path, $matches) && $method === 'POST':
        (new CashierController())->settleDebt((int)$matches[1]);
        break;
    case preg_match('#^/invoices/(\d+)/send-debt-reminder$#', $path, $matches) && $method === 'POST':
        (new CashierController())->sendDebtReminder((int)$matches[1]);
        break;
    case ($path === '/admin/invoices' || $path === '/receptionist/invoices' || $path === '/invoices'):
        (new CashierController())->history();
        break;
    case ($path === '/admin/invoices/export' || $path === '/receptionist/invoices/export' || $path === '/invoices/export'):
        (new CashierController())->exportInvoices();
        break;
    case ($path === '/admin/deposit' || $path === '/receptionist/deposit' || $path === '/deposit'):
        (new CashierController())->depositIndex();
        break;
    case ($path === '/admin/deposit/history' || $path === '/receptionist/deposit/history' || $path === '/deposit/history'):
        (new CashierController())->depositHistoryPage();
        break;
    case ($path === '/admin/deposit/export' || $path === '/receptionist/deposit/export' || $path === '/deposit/history/export' || $path === '/admin/deposit/history/export' || $path === '/receptionist/deposit/history/export'):
        (new CashierController())->exportDeposits();
        break;
    case preg_match('#^/deposit/receipt/(\d+)$#', $path, $matches) && $method === 'GET':
        (new CashierController())->showDepositReceipt((int)$matches[1]);
        break;
    case $path === '/deposit/topup' && $method === 'POST':
        (new CashierController())->topupDeposit();
        break;
    case $path === '/api/deposit/history':
        (new CashierController())->depositHistory();
        break;

    // Master Layanan & Tarif Kasir
    case ($path === '/admin/services' || $path === '/services'):
        (new CashierController())->servicesIndex();
        break;
    case $path === '/admin/services/save' && $method === 'POST':
        (new CashierController())->saveService();
        break;
    case $path === '/admin/services/toggle' && $method === 'POST':
        (new CashierController())->toggleService();
        break;
    case $path === '/admin/services/delete' && $method === 'POST':
        (new CashierController())->deleteService();
        break;

    // Cashier Cancellation & Void Approval System
    case $path === '/cashier/cancel-request' && $method === 'POST':
        (new CashierController())->requestCancel();
        break;
    case $path === '/admin/cashier/cancel-review' && $method === 'POST':
        (new CashierController())->reviewCancel();
        break;
    case $path === '/admin/cashier/direct-void' && $method === 'POST':
        (new CashierController())->directVoid();
        break;
    case ($path === '/admin/cashier/void-requests' || $path === '/admin/void-requests'):
        (new CashierController())->voidRequests();
        break;

    // 7. Waiting Room TV Monitor Display
    case $path === '/display':
        (new DisplayController())->index();
        break;

    // 8. WhatsApp Cloud API & Fonnte Gateway Webhooks
    case ($path === '/api/whatsapp/webhook' || $path === '/api/fonnte/webhook') && $method === 'GET':
        (new WhatsAppWebhookController())->verify();
        break;
    case ($path === '/api/whatsapp/webhook' || $path === '/api/fonnte/webhook') && $method === 'POST':
        (new WhatsAppWebhookController())->handle();
        break;

    // 9. REST API Endpoints
    case $path === '/api/appointments/available-slots':
        (new ApiController())->getAvailableSlots();
        break;
    case $path === '/api/appointments' && $method === 'POST':
        (new ApiController())->createAppointment();
        break;
    case preg_match('#^/api/appointments/(\d+)/cancel$#', $path, $matches) && $method === 'POST':
        (new ApiController())->cancelAppointment((int)$matches[1]);
        break;
    case preg_match('#^/api/appointments/(\d+)$#', $path, $matches) && $method === 'GET':
        (new ApiController())->getAppointment((int)$matches[1]);
        break;
    case ($path === '/api/patients/lookup' || $path === '/api/patients/check-phone'):
        (new ApiController())->lookupPatientByPhone();
        break;
    case $path === '/api/patients' && $method === 'POST':
        (new ApiController())->createPatient();
        break;
    case preg_match('#^/api/patients/(\d+)$#', $path, $matches) && $method === 'GET':
        (new ApiController())->getPatient((int)$matches[1]);
        break;
    case $path === '/api/queues/status':
        (new ApiController())->getQueueStatus();
        break;
    case $path === '/api/queues/check-in':
        (new ApiController())->checkIn();
        break;
    case $path === '/api/display-data':
        (new ApiController())->displayData();
        break;
    case ($path === '/api/whatsapp-simulator' || $path === '/api/whatsapp-bot'):
        (new ApiController())->whatsappSimulator();
        break;
    case $path === '/api/cron/reminders':
        (new ApiController())->cronReminders();
        break;

    default:
        http_response_code(404);
        App::view('layouts/404', ['path' => $path], null);
        break;
}
} catch (\Throwable $e) {
    http_response_code(500);
    echo '<div style="font-family:system-ui,-apple-system,sans-serif; max-width:680px; margin:40px auto; padding:25px 30px; border:2px solid #ef4444; border-radius:14px; background:#fef2f2; color:#991b1b; box-shadow:0 10px 25px rgba(0,0,0,0.08);">';
    echo '<h2 style="margin-top:0;">⚠️ Terjadi Kesalahan Sistem (Error 500)</h2>';
    echo '<p style="font-size:15px; line-height:1.6; background:#fff; padding:12px 16px; border-radius:8px; border:1px solid #fecaca; color:#b91c1c; font-family:monospace;"><strong>Pesan:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p style="font-size:13px; color:#64748b; margin-top:10px;"><strong>Lokasi File:</strong> ' . htmlspecialchars($e->getFile()) . ' baris ' . $e->getLine() . '</p>';
    echo '</div>';
    exit;
}

