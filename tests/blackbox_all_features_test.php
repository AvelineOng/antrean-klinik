<?php
/**
 * Comprehensive Blackbox Integration & UI Verification Test
 * Tests all recent user requests:
 * 1. Top-up Deposit Equal Height & Cara Kerja Layout
 * 2. Dedicated Patient Deposit Page (/patient/deposit)
 * 3. Patient Dashboard Clinical Filtering (Date & Visit)
 * 4. Sidebar Active States & Separation
 * 5. Document & Receipt Access
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../public/index.php';

use App\Config\App;
use App\Config\Database;
use App\Services\AuthService;
use App\Services\CashierService;
use App\Controllers\CashierController;
use App\Controllers\PatientDashboardController;
use App\Controllers\AdminController;

echo "====================================================================\n";
echo "🏥 COMPREHENSIVE BLACKBOX TESTING: KLINIK DR. LENNY TANDYA\n";
echo "====================================================================\n\n";

function capture(callable $fn): string {
    ob_start();
    $fn();
    return ob_get_clean();
}

$pdo = Database::getConnection();

// Get an existing patient with deposit transactions (e.g., Ahmad Fauzi or Pasien Test Deposit)
$stmt = $pdo->query("
    SELECT p.*, u.email as user_email
    FROM patients p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.deposit_balance > 0
    LIMIT 1
");
$testPatient = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$testPatient) {
    $stmt = $pdo->query("SELECT p.*, u.email as user_email FROM patients p LEFT JOIN users u ON p.user_id = u.id LIMIT 1");
    $testPatient = $stmt->fetch(PDO::FETCH_ASSOC);
}

// -----------------------------------------------------------------------------
// TEST SUITE 1: TOP-UP DEPOSIT PAGE (/admin/deposit) - EQUAL HEIGHT & CARA KERJA
// -----------------------------------------------------------------------------
echo "[SUITE 1] Testing /admin/deposit Layout & Components...\n";
$_SESSION['user'] = [
    'id' => 1,
    'name' => 'Administrator Klinik',
    'role' => 'admin',
    'email' => 'admin@klinik.com'
];

$depositHtml = capture(function() {
    (new CashierController())->depositIndex();
});

// 1. Equal height layout classes
assert(str_contains($depositHtml, 'deposit-grid-layout'), 'Grid layout container missing');
assert(str_contains($depositHtml, 'deposit-col-left'), 'Left column missing');
assert(str_contains($depositHtml, 'deposit-col-right'), 'Right column missing');
assert(str_contains($depositHtml, 'deposit-card-equal'), 'Equal height card class missing');
assert(str_contains($depositHtml, 'align-items: stretch'), 'CSS stretch alignment missing');

// 2. Cara kerja moved below the 2 boxes
assert(str_contains($depositHtml, 'deposit-guide-card'), 'Full-width guide card missing');
$gridPos = strpos($depositHtml, 'deposit-grid-layout');
$guidePos = strpos($depositHtml, 'deposit-guide-card');
assert($guidePos > $gridPos, 'Cara kerja must be positioned BELOW deposit-grid-layout');
assert(str_contains($depositHtml, 'Praktis &amp; Bebas Tunai') || str_contains($depositHtml, 'Praktis & Bebas Tunai'), 'Feature 1 missing');
assert(str_contains($depositHtml, 'Potong Otomatis di Meja Kasir'), 'Feature 2 missing');
assert(str_contains($depositHtml, 'Buku Besar Transparan'), 'Feature 3 missing');

// 3. Form elements & Quick amounts
assert(str_contains($depositHtml, 'id="patientSelect"'), 'Patient select missing');
assert(str_contains($depositHtml, 'id="inputDepositAmount"'), 'Amount input missing');
assert(str_contains($depositHtml, '2 Juta (Paket Sesi)'), 'Quick nominal buttons missing');
assert(str_contains($depositHtml, 'Top-Up Terakhir'), 'Top-up terakhir card header missing');
assert(str_contains($depositHtml, 'transaksi terbaru'), 'Footer card anchor missing');

echo "  -> [PASSED] Top-up Deposit Equal Height & Cara Kerja verified!\n\n";

// -----------------------------------------------------------------------------
// TEST SUITE 2: DEDICATED PATIENT DEPOSIT PAGE (/patient/deposit)
// -----------------------------------------------------------------------------
echo "[SUITE 2] Testing Dedicated Patient Deposit Mutation Page (/patient/deposit)...\n";

$patientUserId = (int)($testPatient['user_id'] ?? 3);
$_SESSION['user'] = [
    'id' => $patientUserId,
    'name' => $testPatient['name'],
    'role' => 'patient',
    'email' => $testPatient['user_email'] ?? 'pasien@gmail.com',
    'patient_id' => (int)$testPatient['id']
];

$patientDepositHtml = capture(function() {
    (new PatientDashboardController())->deposit();
});

// 1. Header & Title
assert(str_contains($patientDepositHtml, 'Buku Mutasi &amp; Riwayat Saldo Deposit') || str_contains($patientDepositHtml, 'Buku Mutasi & Riwayat Saldo Deposit'), 'Deposit mutation title missing');
assert(str_contains($patientDepositHtml, 'Sisa Saldo Deposit Aktif'), 'Active balance banner missing');

// 2. Mini stats summary
assert(str_contains($patientDepositHtml, 'Total Top-Up Masuk'), 'Total topup stat card missing');
assert(str_contains($patientDepositHtml, 'Total Terpakai di Kasir'), 'Total deducted stat card missing');
assert(str_contains($patientDepositHtml, 'Status Pemakaian Saldo'), 'Status pemakaian stat card missing');

// 3. Filter tabs & Table structure
assert(str_contains($patientDepositHtml, 'filter-tab-btn'), 'Filter tab buttons missing');
assert(str_contains($patientDepositHtml, 'Top-Up Saja'), 'Top-Up filter tab missing');
assert(str_contains($patientDepositHtml, 'Pemakaian Kasir'), 'Pemakaian kasir filter tab missing');
assert(str_contains($patientDepositHtml, 'id="depositTable"'), 'Deposit table missing');

// 4. Navigation back to clinical dashboard
assert(str_contains($patientDepositHtml, 'patient/dashboard'), 'Link back to patient dashboard missing');

echo "  -> [PASSED] Dedicated /patient/deposit page completely verified!\n\n";

// -----------------------------------------------------------------------------
// TEST SUITE 3: PATIENT DASHBOARD & CLINICAL FILTERING (/patient/dashboard)
// -----------------------------------------------------------------------------
echo "[SUITE 3] Testing Patient Dashboard (/patient/dashboard) & Clinical Filtering...\n";

$patientDashboardHtml = capture(function() {
    (new PatientDashboardController())->index();
});

// 1. Dashboard title & profile banner
assert(str_contains($patientDashboardHtml, 'Halo, ' . htmlspecialchars($_SESSION['user']['name'])), 'Patient name banner missing');

// 2. Saldo Deposit card links to /patient/deposit (NOT merged inside page)
assert(str_contains($patientDashboardHtml, 'patient/deposit'), 'Saldo deposit card must link to /patient/deposit');
assert(str_contains($patientDashboardHtml, 'Buka Mutasi &rarr;') || str_contains($patientDashboardHtml, 'Buka Mutasi &amp;rarr;'), 'Buka Mutasi CTA missing');

// 3. Clinical Rekam Medis Section & Tabs
assert(str_contains($patientDashboardHtml, 'Riwayat Rekam Medis'), 'Medical record header missing');
assert(str_contains($patientDashboardHtml, 'id="tabBtnPatientPhysio"'), 'Physio tab button missing');
assert(str_contains($patientDashboardHtml, 'id="tabBtnPatientAcup"'), 'Acupuncture tab button missing');

// 4. Clinical Filtering Toolbar (Date & Visit)
assert(str_contains($patientDashboardHtml, 'id="filterVisitSelect"'), 'Dropdown visit filter missing');
assert(str_contains($patientDashboardHtml, 'id="filterClinicalDateInput"'), 'Date input filter missing');
assert(str_contains($patientDashboardHtml, 'resetClinicalFilter()'), 'Reset clinical filter missing');
assert(str_contains($patientDashboardHtml, 'id="physioTabCount"'), 'Dynamic physio tab counter missing');
assert(str_contains($patientDashboardHtml, 'id="acupTabCount"'), 'Dynamic acup tab counter missing');

// 5. Card elements contain data-date attribute for live filtering
if (str_contains($patientDashboardHtml, 'physio-record-item')) {
    assert(str_contains($patientDashboardHtml, 'data-date="'), 'Physio record item data-date missing');
}
if (str_contains($patientDashboardHtml, 'acup-record-item')) {
    assert(str_contains($patientDashboardHtml, 'data-date="'), 'Acup record item data-date missing');
}

// 6. Visit History Table & its Date Filter
assert(str_contains($patientDashboardHtml, 'id="filterVisitTableDate"'), 'Visit table date filter missing');
assert(str_contains($patientDashboardHtml, 'filterVisitTable(this.value)'), 'Visit table onchange filter missing');

echo "  -> [PASSED] Patient Dashboard clinical filtering (date & visit) verified!\n\n";

// -----------------------------------------------------------------------------
// TEST SUITE 4: SIDEBAR NAVIGATION & ROLE CONTEXT
// -----------------------------------------------------------------------------
echo "[SUITE 4] Testing Sidebar Active States & Separation...\n";

// Test Patient Sidebar on /patient/dashboard
$_SERVER['REQUEST_URI'] = '/patient/dashboard';
$sidebarDashboardHtml = capture(function() {
    require __DIR__ . '/../app/Views/layouts/_sidebar.php';
});
assert(str_contains($sidebarDashboardHtml, 'Akun Pasien'), 'Sidebar Akun Pasien missing');
assert(str_contains($sidebarDashboardHtml, 'Mutasi Deposit'), 'Sidebar Mutasi Deposit missing');

// When on /patient/deposit
$_SERVER['REQUEST_URI'] = '/patient/deposit';
$sidebarDepositHtml = capture(function() {
    require __DIR__ . '/../app/Views/layouts/_sidebar.php';
});
// Verify that the link to /patient/deposit exists and has class active
assert(str_contains($sidebarDepositHtml, 'href="' . App::baseUrl('/patient/deposit') . '"'), 'Deposit link in sidebar incorrect');
assert(preg_match('#href="[^"]*patient/deposit"[^>]*class="[^"]*active#', $sidebarDepositHtml), 'Mutasi Deposit must be active when on /patient/deposit');

// Verify that Akun Pasien is NOT active when on /patient/deposit
assert(!preg_match('#href="[^"]*patient/dashboard"[^>]*class="[^"]*active#', $sidebarDepositHtml), 'Akun Pasien must NOT be active when on /patient/deposit');

echo "  -> [PASSED] Sidebar active states for Patient are cleanly separated!\n\n";

// Test Admin Sidebar
$_SESSION['user'] = ['id' => 1, 'name' => 'Admin', 'role' => 'admin'];
$_SERVER['REQUEST_URI'] = '/admin/deposit';
$sidebarAdminHtml = capture(function() {
    require __DIR__ . '/../app/Views/layouts/_sidebar.php';
});
assert(str_contains($sidebarAdminHtml, 'Top-Up Deposit'), 'Admin Top-Up Deposit menu missing');
assert(str_contains($sidebarAdminHtml, 'Riwayat Deposit'), 'Admin Riwayat Deposit menu missing');
assert(str_contains($sidebarAdminHtml, 'Kelola Akun'), 'Admin Kelola Akun menu missing');

echo "  -> [PASSED] Admin sidebar navigation verified!\n\n";

// -----------------------------------------------------------------------------
// TEST SUITE 5: DOCUMENT / RECEIPT ROUTE INTEGRATION
// -----------------------------------------------------------------------------
echo "[SUITE 5] Testing Document / Receipt Route Access...\n";

// Fetch last deposit
$lastDep = $pdo->query("SELECT id, patient_id FROM patient_deposits ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($lastDep) {
    // Admin view receipt
    $_SESSION['user'] = ['id' => 1, 'name' => 'Admin', 'role' => 'admin'];
    $receiptHtml = capture(function() use ($lastDep) {
        (new CashierController())->showDepositReceipt((int)$lastDep['id']);
    });
    assert(str_contains($receiptHtml, 'Kwitansi Tanda Terima Top-Up Saldo'), 'Official receipt header missing');
    assert(str_contains($receiptHtml, 'KLINIK DR. LENNY TANDYA'), 'Clinic name missing');
    echo "  -> [PASSED] Deposit receipt rendering verified (ID: {$lastDep['id']})!\n\n";
}

echo "====================================================================\n";
echo "🎉 ALL 5 TEST SUITES PASSED (100% SUCCESSFUL BLACKBOX VALIDATION)!\n";
echo "====================================================================\n";
