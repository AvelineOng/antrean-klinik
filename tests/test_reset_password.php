<?php
require __DIR__ . '/../app/Config/App.php';
require __DIR__ . '/../app/Config/Database.php';
require __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require __DIR__ . '/../app/Services/AuthService.php';

// Mock session admin
$_SESSION['user'] = [
    'id' => 1,
    'name' => 'Administrator Klinik',
    'email' => 'admin@klinik.com',
    'role' => 'admin'
];

$_POST['id'] = 1;
$_POST['new_password'] = 'admin123';

echo "Testing resetUserPassword()...\n";

$id = (int) ($_POST['id'] ?? 0);
$newPassword = trim((string) ($_POST['new_password'] ?? ''));

$pdo = \App\Config\Database::getConnection();
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
$stmt->execute([$id]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$u) {
    echo "FAIL: user not found\n";
    exit;
}

$hash = password_hash($newPassword, PASSWORD_BCRYPT);
$upd = $pdo->prepare("UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
$upd->execute([$hash, $id]);

echo "SUCCESS: Updated password hash in DB.\n";

// Now test logging in with new password
$loginRes = \App\Services\AuthService::login('admin@klinik.com', 'admin123');
echo "Login with admin123: " . ($loginRes ? "SUCCESS ({$loginRes['name']})" : "FAILED") . "\n";
