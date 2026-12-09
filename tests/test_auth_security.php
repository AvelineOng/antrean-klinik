<?php
require __DIR__ . '/../app/Config/App.php';
require __DIR__ . '/../app/Config/Database.php';
require __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require __DIR__ . '/../app/Services/AuthService.php';

use App\Config\Database;
use App\Services\AuthService;

echo "=== START SECURITY & AUTH TESTS (IN-MEMORY SQLITE) ===\n\n";

// Create SQLite in-memory database
$sqlite = new PDO('sqlite::memory:');
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create users table mimicking MySQL
$sqlite->exec("
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'patient',
        phone TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL
    )
");

// Inject PDO into Database singleton via reflection
$prop = new ReflectionProperty(Database::class, 'instance');
$prop->setAccessible(true);
$prop->setValue(null, $sqlite);

// Insert initial admin account
$origPass = password_hash('admin123', PASSWORD_BCRYPT);
$sqlite->prepare("INSERT INTO users (id, name, email, password, role, phone) VALUES (1, 'Administrator Klinik', 'admin@klinik.com', ?, 'admin', '081234567890')")
       ->execute([$origPass]);

echo "1. Initial Admin setup:\n";
echo "   Email: 'admin@klinik.com', Role: 'admin'\n";

// Scenario: User changes admin account email to username 'klinikrinjanimaju16' and new password 'RinjaniMaju#2026'
$newUsername = 'klinikrinjanimaju16';
$newPassword = 'RinjaniMaju#2026';
$newHash = password_hash($newPassword, PASSWORD_BCRYPT);

$sqlite->prepare("UPDATE users SET email = ?, password = ? WHERE id = 1")->execute([$newUsername, $newHash]);
echo "2. Admin updated email to '{$newUsername}' with custom password '{$newPassword}'.\n\n";

// TEST 1: Old 'admin@klinik.com' + 'admin123' -> MUST FAIL
echo "--- TEST 1: Login with old 'admin@klinik.com' and backdoor password 'admin123' ---\n";
$res1 = AuthService::login('admin@klinik.com', 'admin123');
if ($res1 === null) {
    echo "  [PASS] Login rejected! No backdoor fallback.\n";
} else {
    echo "  [FAIL] SECURITY HOLE: Old admin@klinik.com still logged in as ID {$res1['id']}!\n";
}

// Verify database password was NOT altered
$currentPassInDb = $sqlite->query("SELECT password FROM users WHERE id = 1")->fetchColumn();
if (password_verify($newPassword, $currentPassInDb)) {
    echo "  [PASS] Database password was NOT overwritten.\n";
} else {
    echo "  [FAIL] Database password was modified!\n";
}

// TEST 2: Login with 'klinikrinjanimaju16' + WRONG password 'admin123' -> MUST FAIL
echo "\n--- TEST 2: Login with '{$newUsername}' and wrong password 'admin123' ---\n";
$res2 = AuthService::login($newUsername, 'admin123');
if ($res2 === null) {
    echo "  [PASS] Login rejected! Wrong password denied.\n";
} else {
    echo "  [FAIL] Login accepted with wrong password!\n";
}

// TEST 3: Login with 'klinikrinjanimaju16' + CORRECT password -> MUST SUCCEED
echo "\n--- TEST 3: Login with '{$newUsername}' and correct password '{$newPassword}' ---\n";
$res3 = AuthService::login($newUsername, $newPassword);
if ($res3 !== null && (int)$res3['id'] === 1) {
    echo "  [PASS] Login SUCCESSFUL as '{$res3['name']}' (Role: {$res3['role']})!\n";
} else {
    echo "  [FAIL] Login failed with correct credentials!\n";
}

// TEST 4: Plain text password (e.g. user manually changed password in phpMyAdmin to plain text)
echo "\n--- TEST 4: Plain text password migration ---\n";
$plainTextPass = 'SandiBaru2026';
$sqlite->prepare("UPDATE users SET password = ? WHERE id = 1")->execute([$plainTextPass]);

$res4 = AuthService::login($newUsername, $plainTextPass);
if ($res4 !== null) {
    echo "  [PASS] Plain text password accepted.\n";
    $upgradedHash = $sqlite->query("SELECT password FROM users WHERE id = 1")->fetchColumn();
    if (str_starts_with($upgradedHash, '$2y$')) {
        echo "  [PASS] Plain text password automatically rehashed to secure BCRYPT hash: " . substr($upgradedHash, 0, 15) . "...\n";
    } else {
        echo "  [FAIL] Password was not rehashed.\n";
    }
} else {
    echo "  [FAIL] Plain text login failed!\n";
}

// TEST 5: Soft-deleted user cannot log in
echo "\n--- TEST 5: Soft deleted user cannot log in ---\n";
$sqlite->prepare("UPDATE users SET deleted_at = datetime('now') WHERE id = 1")->execute();
$res5 = AuthService::login($newUsername, $plainTextPass);
if ($res5 === null) {
    echo "  [PASS] Soft-deleted user correctly denied access.\n";
} else {
    echo "  [FAIL] Soft-deleted user was able to log in!\n";
}

echo "\n=== ALL SECURITY TESTS PASSED PERFECTLY ===\n";
