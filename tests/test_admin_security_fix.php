<?php
require __DIR__ . '/../app/Config/App.php';
require __DIR__ . '/../app/Config/Database.php';
require __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require __DIR__ . '/../app/Services/AuthService.php';

use App\Config\Database;
use App\Services\AuthService;

$pdo = Database::getConnection();

echo "=== TEST ADMIN SECURITY FIX ===\n\n";

// 1. Setup Admin user with email = 'klinikrinjanimaju16' and known password 'rahasia123'
$testUsername = 'klinikrinjanimaju16';
$testPassword = 'rahasia123';
$testHash = password_hash($testPassword, PASSWORD_BCRYPT);

// Find first admin or update user id 1
$stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
$adminId = $stmt->fetchColumn();

if (!$adminId) {
    die("No admin user found to test!\n");
}

$upd = $pdo->prepare("UPDATE users SET email = ?, password = ? WHERE id = ?");
$upd->execute([$testUsername, $testHash, $adminId]);

echo "[1] Admin ID {$adminId} set to username: '{$testUsername}', password: '{$testPassword}' (bcrypt).\n";

// 2. Test Attempting Login with Old Backdoor: 'admin@klinik.com' + 'admin123'
$badLogin = AuthService::login('admin@klinik.com', 'admin123');
if ($badLogin === null) {
    echo "  [PASS] 'admin@klinik.com' + 'admin123' was REJECTED as expected (No backdoor!).\n";
} else {
    echo "  [FAIL] 'admin@klinik.com' + 'admin123' LOGGED IN! Backdoor still active!\n";
    exit(1);
}

// 3. Test Attempting Login with 'admin' + 'admin123'
$badLogin2 = AuthService::login('admin', 'admin123');
if ($badLogin2 === null) {
    echo "  [PASS] 'admin' + 'admin123' was REJECTED as expected.\n";
} else {
    echo "  [FAIL] 'admin' + 'admin123' LOGGED IN!\n";
    exit(1);
}

// 4. Test Valid Login with New Username 'klinikrinjanimaju16' + correct password
$goodLogin = AuthService::login('klinikrinjanimaju16', 'rahasia123');
if ($goodLogin !== null && $goodLogin['email'] === 'klinikrinjanimaju16') {
    echo "  [PASS] 'klinikrinjanimaju16' + 'rahasia123' SUCCEEDED! User ID: {$goodLogin['id']}, Role: {$goodLogin['role']}.\n";
} else {
    echo "  [FAIL] 'klinikrinjanimaju16' + 'rahasia123' failed to log in!\n";
    exit(1);
}

// 5. Test Plain-Text Password Migration (e.g. if user edited password in phpMyAdmin to plain text)
$plainPass = 'klinikMaju2026';
$pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$plainPass, $adminId]);
echo "\n[2] Set password in DB to raw plain-text: '{$plainPass}'\n";

$plainLogin = AuthService::login('klinikrinjanimaju16', $plainPass);
if ($plainLogin !== null) {
    echo "  [PASS] Login with plain text password succeeded!\n";
} else {
    echo "  [FAIL] Login with plain text password failed!\n";
    exit(1);
}

// Verify that it automatically got rehashed to bcrypt in the database
$checkHash = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$checkHash->execute([$adminId]);
$storedHash = $checkHash->fetchColumn();

if (str_starts_with($storedHash, '$2y$')) {
    echo "  [PASS] Stored password was automatically upgraded to bcrypt hash: " . substr($storedHash, 0, 15) . "...\n";
} else {
    echo "  [FAIL] Stored password was NOT upgraded to bcrypt!\n";
    exit(1);
}

// 6. Test Wrong Password
$wrongPassLogin = AuthService::login('klinikrinjanimaju16', 'wrongpass');
if ($wrongPassLogin === null) {
    echo "  [PASS] Login with wrong password was REJECTED.\n";
} else {
    echo "  [FAIL] Login with wrong password succeeded!\n";
    exit(1);
}

// Reset admin back to standard email if needed or keep username
echo "\n=== ALL SECURITY TESTS PASSED! ===\n";
