<?php
/**
 * Test Suite: User Management & Asisten Medis Role CRUD
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/PatientService.php';
require_once __DIR__ . '/../app/Controllers/AdminController.php';

use App\Config\Database;
use App\Services\AuthService;
use App\Services\PatientService;
use App\Controllers\AdminController;

echo "=== TEST: USER MANAGEMENT & ASISTEN MEDIS ROLE CRUD ===\n\n";

// Set up in-memory SQLite
$sqlite = new PDO('sqlite::memory:');
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$sqlite->exec("
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'patient',
        phone TEXT NULL,
        remember_token TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
        deleted_at TEXT NULL DEFAULT NULL
    );
    CREATE TABLE patients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NULL,
        nik TEXT NULL,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        gender TEXT DEFAULT 'L',
        birth_date TEXT NULL,
        address TEXT NULL,
        medical_history TEXT NULL,
        deposit_balance REAL DEFAULT 0,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE treatment_rooms (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        room_name TEXT,
        room_code TEXT,
        is_active INTEGER DEFAULT 1
    );
    CREATE TABLE settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        `key` TEXT NOT NULL UNIQUE,
        `value` TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
");

Database::setConnection($sqlite, 'sqlite');

// Insert admin user and login
$sqlite->prepare("
    INSERT INTO users (id, name, email, password, role, phone)
    VALUES (1, 'Administrator Klinik', 'admin@klinik.com', ?, 'admin', '081234567890')
")->execute([password_hash('admin123', PASSWORD_BCRYPT)]);

AuthService::login('admin@klinik.com', 'admin123');
assert(AuthService::user()['role'] === 'admin', 'Must be logged in as admin');
echo "0. Admin logged in successfully.\n";

// -------------------------------------------------------------
// CASE 1: Create a new user with role 'asisten'
// -------------------------------------------------------------
echo "[CASE 1] Admin creates a new user with role 'asisten'...\n";
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'user_id' => '0',
    'name' => 'Siti Rahayu, A.Md.Kep',
    'email' => 'asisten.test@klinik.com',
    'phone' => '081234567899',
    'role' => 'asisten',
    'password' => 'asisten123'
];

$adminCtrl = new AdminController();

// Intercept redirect
try {
    $adminCtrl->saveUser();
} catch (\Throwable $e) {
    // If redirect throws or headers sent, ignore
}

$stmtUser = $sqlite->prepare("SELECT * FROM users WHERE email = ?");
$stmtUser->execute(['asisten.test@klinik.com']);
$newUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

assert($newUser !== false, 'New user must exist in database');
assert($newUser['role'] === 'asisten', "User role MUST be 'asisten', got: '{$newUser['role']}'");
assert($newUser['name'] === 'Siti Rahayu, A.Md.Kep', 'User name must match');
echo "  -> OK: Created user with role 'asisten' successfully! (ID: {$newUser['id']}, Role: {$newUser['role']})\n";

// -------------------------------------------------------------
// CASE 2: Update an existing user that was accidentally 'patient' to 'asisten'
// (This was the exact bug the user reported: was 'patient', tried to update to 'asisten')
// -------------------------------------------------------------
echo "[CASE 2] Admin updates an existing 'patient' account to 'asisten'...\n";
// Insert a user that is currently 'patient'
$sqlite->prepare("
    INSERT INTO users (id, name, email, password, role, phone)
    VALUES (5, 'Asisten Medis', 'asisten@klinik.com', ?, 'patient', '081234567894')
")->execute([password_hash('klinik123', PASSWORD_BCRYPT)]);

// Also simulate a patient profile that was linked
$sqlite->prepare("
    INSERT INTO patients (id, user_id, name, phone)
    VALUES (55, 5, 'Asisten Medis', '081234567894')
")->execute();

// Admin edits this user: user_id = 5, changes role to 'asisten'
$_POST = [
    'user_id' => '5',
    'name' => 'Asisten Medis Lenny',
    'email' => 'asisten@klinik.com',
    'phone' => '081234567894',
    'role' => 'asisten',
    'password' => '' // Keep password
];

try {
    $adminCtrl->saveUser();
} catch (\Throwable $e) {}

$stmtUpdated = $sqlite->prepare("SELECT * FROM users WHERE id = 5");
$stmtUpdated->execute();
$updatedUser = $stmtUpdated->fetch(PDO::FETCH_ASSOC);

assert($updatedUser['role'] === 'asisten', "Updated user role MUST be 'asisten', got: '{$updatedUser['role']}'");
assert($updatedUser['name'] === 'Asisten Medis Lenny', 'Name must be updated');

// Check that patient record was unlinked
$stmtPatient = $sqlite->prepare("SELECT user_id FROM patients WHERE id = 55");
$stmtPatient->execute();
$patientUserId = $stmtPatient->fetchColumn();
assert($patientUserId === null, 'Patient profile must be unlinked when role becomes staff');
echo "  -> OK: User ID 5 successfully updated from 'patient' to 'asisten'! (Patient profile unlinked)\n";

// -------------------------------------------------------------
// CASE 3: PatientService::ensureUserAccount must NOT steal/overwrite 'asisten' user
// -------------------------------------------------------------
echo "[CASE 3] PatientService::ensureUserAccount does NOT overwrite or link to 'asisten' user...\n";
// An orphan patient with phone 081234567894 (same phone as asisten) tries to sync
$patientOrphanId = 99;
$sqlite->prepare("
    INSERT INTO patients (id, user_id, name, phone)
    VALUES (99, NULL, 'Pasien Baru Tes', '081234567894')
")->execute();

$syncedUserId = PatientService::ensureUserAccount($sqlite, 99, 'Pasien Baru Tes', '081234567894');
assert($syncedUserId !== 5, 'ensureUserAccount must NOT link to asisten user (ID 5)');
$stmtAsistenCheck = $sqlite->query("SELECT name, role FROM users WHERE id = 5")->fetch(PDO::FETCH_ASSOC);
assert($stmtAsistenCheck['role'] === 'asisten', "Asisten role must remain 'asisten'");
assert($stmtAsistenCheck['name'] === 'Asisten Medis Lenny', "Asisten name must NOT be overwritten by patient name");
echo "  -> OK: PatientService created separate patient account without touching Asisten user!\n";

// -------------------------------------------------------------
// CASE 4: Login as 'asisten' user & check redirect
// -------------------------------------------------------------
echo "[CASE 4] Testing login as 'asisten'...\n";
AuthService::logout();
$loginAsisten = AuthService::login('asisten.test@klinik.com', 'asisten123');
assert($loginAsisten !== null, 'Asisten login must succeed');
assert($loginAsisten['role'] === 'asisten', "Role must be 'asisten'");
echo "  -> OK: Asisten user can log in and has role 'asisten'!\n";

// -------------------------------------------------------------
// CASE 5: Render /admin/users and verify table & stats
// -------------------------------------------------------------
echo "[CASE 5] Rendering /admin/users view...\n";
AuthService::login('admin@klinik.com', 'admin123');
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/admin/users';
$_GET = [];

ob_start();
$adminCtrl->users();
$html = ob_get_clean();

assert(str_contains($html, '🩺 Asisten Medis'), 'HTML must contain Asisten Medis badge');
assert(str_contains($html, 'Dokter, Fisio &amp; Asisten') || str_contains($html, 'Dokter, Fisio & Asisten'), 'HTML must contain updated stats label');
assert(str_contains($html, 'value="asisten"'), 'Role select must have option value asisten');
echo "  -> OK: /admin/users rendered with Asisten Medis role badge, stats, and modal option!\n";

echo "\nALL TESTS PASSED 100% SUCCESSFULLY!\n";
