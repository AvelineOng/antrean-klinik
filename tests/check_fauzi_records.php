<?php
require_once __DIR__ . '/../public/index.php';
$pdo = \App\Config\Database::getConnection();

// Delete accidental fisio user
$pdo->exec("DELETE FROM users WHERE email = 'ahmad.fauzi@klinik.com' AND role = 'fisio'");
echo "Deleted accidental fisio user\n";

// Ensure patient Ahmad Fauzi has user account as patient
$patient = $pdo->query("SELECT * FROM patients WHERE id = 3")->fetch(PDO::FETCH_ASSOC);
$userPatient = $pdo->query("SELECT * FROM users WHERE email = 'ahmadfauzi@gmail.com'")->fetch(PDO::FETCH_ASSOC);

if (!$userPatient) {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, phone, created_at, updated_at) VALUES (?, ?, ?, 'patient', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)");
    $stmt->execute(['Ahmad Fauzi', 'ahmadfauzi@gmail.com', password_hash('pasien123', PASSWORD_BCRYPT), '081234567803']);
    $uId = (int) $pdo->lastInsertId();
} else {
    $uId = (int) $userPatient['id'];
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash('pasien123', PASSWORD_BCRYPT), $uId]);
}

$pdo->prepare("UPDATE patients SET user_id = ? WHERE id = 3")->execute([$uId]);
echo "Patient Ahmad Fauzi linked to User ID: {$uId} (email: ahmadfauzi@gmail.com, password: pasien123, role: patient)\n";

// Verify only Bima Pratama remains as fisio
$fisios = $pdo->query("SELECT id, name, role FROM users WHERE role = 'fisio'")->fetchAll(PDO::FETCH_ASSOC);
echo "Current Fisios in system:\n";
print_r($fisios);

