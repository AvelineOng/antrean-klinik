<?php
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/PatientService.php';
require_once __DIR__ . '/../app/Controllers/AdminController.php';

use App\Config\Database;
use App\Services\AuthService;
use App\Controllers\AdminController;

echo "=========================================================\n";
echo "TEST: USER SOFT DELETE & CONFIRMATION MODAL\n";
echo "=========================================================\n\n";

$pdo = Database::getConnection();

// 1. Login as Admin
$_SESSION = [];
AuthService::login('admin@klinik.com', 'admin123');
$currentUser = AuthService::user();
assert($currentUser['role'] === 'admin', 'Must be admin');
echo "1. Logged in as: {$currentUser['name']} (Role: admin)\n";

// 2. Test GET /admin/users rendering & modal presence
echo "\n2. Testing GET /admin/users rendering...\n";
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/admin/users';

ob_start();
(new AdminController())->users();
$html = ob_get_clean();

assert(str_contains($html, 'id="deleteUserModal"'), 'deleteUserModal must be present in HTML');
assert(str_contains($html, 'id="restoreUserModal"'), 'restoreUserModal must be present in HTML');
assert(str_contains($html, 'btn-trigger-delete'), 'btn-trigger-delete class must be present');
assert(str_contains($html, 'Akun Nonaktif (Soft Deleted)'), 'Soft deleted status filter must be present');
assert(str_contains($html, 'Ya, Nonaktifkan Akun'), 'Confirmation button must be present in modal');
echo "   -> PASSED: /admin/users successfully rendered with beautiful soft-delete & restore modals! (Length: " . strlen($html) . " bytes)\n";

// 3. Create a temporary user for testing
echo "\n3. Creating temporary user for soft-delete test...\n";
$testEmail = 'softdelete_test_' . time() . '@klinik.com';
$testPhone = '087799881122';
$testPass = 'klinik123';

$pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$testEmail]);
$stmtIns = $pdo->prepare("
    INSERT INTO users (name, email, phone, role, password, created_at, updated_at)
    VALUES (?, ?, ?, 'petugas', ?, NOW(), NOW())
");
$stmtIns->execute(['Petugas Soft Delete Test', $testEmail, $testPhone, password_hash($testPass, PASSWORD_BCRYPT)]);
$testUserId = (int) $pdo->lastInsertId();
assert($testUserId > 0, 'Test user must be created');
echo "   -> PASSED: Created test user ID {$testUserId} ({$testEmail})\n";

// Verify active user can log in
$loginSuccess = AuthService::login($testEmail, $testPass);
assert(!empty($loginSuccess), 'Active user must be able to log in');
echo "   -> PASSED: Active test user can log in successfully.\n";

// 4. Test Soft Delete User (POST /admin/users/delete)
echo "\n4. Testing Soft Delete (POST /admin/users/delete)...\n";
AuthService::login('admin@klinik.com', 'admin123');
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/admin/users/delete';
$_POST = ['id' => $testUserId];

ob_start();
(new AdminController())->deleteUser();
ob_get_clean();

// Verify user record still exists in DB, but deleted_at is set
$stmtCheck = $pdo->prepare("SELECT id, name, deleted_at FROM users WHERE id = ?");
$stmtCheck->execute([$testUserId]);
$userRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);

assert(!empty($userRow), 'User record must still exist in DB (NOT hard-deleted)');
assert(!empty($userRow['deleted_at']), 'User deleted_at must be populated with timestamp');
echo "   -> PASSED: User is soft-deleted! (deleted_at: {$userRow['deleted_at']})\n";

// Verify soft-deleted user CANNOT log in
$_SESSION = [];
$loginBlocked = AuthService::login($testEmail, $testPass);
assert(empty($loginBlocked), 'Soft-deleted user must NOT be allowed to log in');
echo "   -> PASSED: Soft-deleted user is blocked from logging in!\n";

// 5. Test Restore User (POST /admin/users/restore)
echo "\n5. Testing Restore User (POST /admin/users/restore)...\n";
// Re-auth admin
AuthService::login('admin@klinik.com', 'admin123');
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/admin/users/restore';
$_POST = ['id' => $testUserId];

ob_start();
(new AdminController())->restoreUser();
ob_get_clean();

$stmtCheckRestored = $pdo->prepare("SELECT id, name, deleted_at FROM users WHERE id = ?");
$stmtCheckRestored->execute([$testUserId]);
$restoredRow = $stmtCheckRestored->fetch(PDO::FETCH_ASSOC);

assert(!empty($restoredRow), 'User record must exist');
assert($restoredRow['deleted_at'] === null, 'User deleted_at must be reset to NULL after restore');
echo "   -> PASSED: User restored successfully! (deleted_at is NULL)\n";

// Verify restored user can log in again
$_SESSION = [];
$loginRestored = AuthService::login($testEmail, $testPass);
assert(!empty($loginRestored), 'Restored user must be able to log in again');
echo "   -> PASSED: Restored user can log in again!\n";

// Cleanup test user
$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$testUserId]);
echo "   -> Cleanup: Temporary test user deleted.\n";

echo "\n=========================================================\n";
echo "🎉 ALL USER SOFT DELETE & MODAL TESTS PASSED SUCCESSFULLY!\n";
echo "=========================================================\n";
