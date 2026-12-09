<?php
namespace App\Services;

use App\Config\Database;
use PDO;

class PatientService
{
    /**
     * Ensure a user account exists and is linked for a patient.
     * If user account already exists (by phone or user_id), link it.
     * If not, create a new user account with role='patient' and default password 'klinik123'.
     */
    public static function ensureUserAccount(
        PDO $pdo,
        int $patientId,
        string $name,
        ?string $phone = null,
        ?string $email = null,
        ?string $password = null
    ): int {
        $normPhone = !empty($phone) ? WhatsAppCloudApiService::normalizePhoneNumber($phone) : null;
        $name = trim($name);

        // 1. Check if patient already has a valid user_id
        $stmtP = $pdo->prepare("SELECT user_id FROM patients WHERE id = ?");
        $stmtP->execute([$patientId]);
        $currentUserId = $stmtP->fetchColumn();

        if ($currentUserId) {
            $stmtChk = $pdo->prepare("SELECT id, name, role FROM users WHERE id = ?");
            $stmtChk->execute([$currentUserId]);
            $currUser = $stmtChk->fetch(PDO::FETCH_ASSOC);
            if ($currUser) {
                // User already exists, update name and phone only if it is a patient account
                if ($currUser['role'] === 'patient') {
                    $updUser = $pdo->prepare("UPDATE users SET name = ?, phone = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $updUser->execute([$name, $normPhone, $currentUserId]);
                }
                return (int) $currentUserId;
            }
        }

        // 2. Check if a patient user account already exists with this phone or email
        // IMPORTANT: For shared phone (e.g. Mother & Child), only link if the name also matches!
        $existingUserId = null;
        if (!empty($normPhone)) {
            $stmtPhone = $pdo->prepare("SELECT id, name FROM users WHERE (phone = ? OR phone = ?) AND role = 'patient' LIMIT 1");
            $stmtPhone->execute([$phone, $normPhone]);
            $userRow = $stmtPhone->fetch(PDO::FETCH_ASSOC);
            if ($userRow && mb_strtolower(trim($userRow['name'])) === mb_strtolower($name)) {
                $existingUserId = (int) $userRow['id'];
            }
        }

        if (!$existingUserId && !empty($email)) {
            $stmtEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role = 'patient' LIMIT 1");
            $stmtEmail->execute([trim($email)]);
            $existingUserId = $stmtEmail->fetchColumn();
        }

        if ($existingUserId) {
            // Link existing user to patient
            $upd = $pdo->prepare("UPDATE patients SET user_id = ? WHERE id = ?");
            $upd->execute([$existingUserId, $patientId]);
            return (int) $existingUserId;
        }

        // 3. Create a new user account for the patient
        $finalEmail = trim((string)$email);
        if ($finalEmail === '') {
            if (!empty($normPhone)) {
                $finalEmail = $normPhone . '@pasien.klinik';
            } else {
                $finalEmail = 'pasien_' . $patientId . '@pasien.klinik';
            }
            // Ensure unique email across users
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $chk->execute([$finalEmail]);
            if ($chk->fetch()) {
                $finalEmail = 'pasien_' . $patientId . '_' . (!empty($normPhone) ? $normPhone : 'id') . '@pasien.klinik';
            }
        }

        $plainPassword = !empty($password) ? trim($password) : 'klinik123';
        $passHash = password_hash($plainPassword, PASSWORD_BCRYPT);

        $stmtIns = $pdo->prepare("
            INSERT INTO users (name, email, password, role, phone, created_at, updated_at)
            VALUES (?, ?, ?, 'patient', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmtIns->execute([$name, $finalEmail, $passHash, $normPhone]);
        $newUserId = (int) $pdo->lastInsertId();

        $upd = $pdo->prepare("UPDATE patients SET user_id = ? WHERE id = ?");
        $upd->execute([$newUserId, $patientId]);

        return $newUserId;
    }

    /**
     * Create patient record and its integrated user account in one transaction.
     */
    public static function createPatient(array $data): array
    {
        $pdo = Database::getConnection();

        $name = trim((string)($data['name'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $nik = trim((string)($data['nik'] ?? '')) ?: null;

        if ($name === '') {
            return ['success' => false, 'error' => 'Nama lengkap pasien wajib diisi.'];
        }

        if ($phone === '' && empty($nik)) {
            return ['success' => false, 'error' => 'Wajib mengisi salah satu: Nomor WhatsApp/HP atau NIK (untuk lansia tanpa HP).'];
        }

        $normPhone = !empty($phone) ? WhatsAppCloudApiService::normalizePhoneNumber($phone) : null;
        $gender = in_array($data['gender'] ?? '', ['L', 'P'], true) ? $data['gender'] : 'L';
        $birthDate = trim((string)($data['birth_date'] ?? '')) ?: null;
        $address = trim((string)($data['address'] ?? '')) ?: null;
        $medicalHistory = trim((string)($data['medical_history'] ?? '')) ?: null;
        $email = trim((string)($data['email'] ?? '')) ?: null;
        $password = trim((string)($data['password'] ?? '')) ?: 'klinik123';

        return Database::transaction(function (PDO $pdo) use (
            $name, $phone, $normPhone, $gender, $nik, $birthDate, $address, $medicalHistory, $email, $password
        ) {
            // 1. Insert patient
            $stmt = $pdo->prepare("
                INSERT INTO patients (name, phone, gender, nik, birth_date, address, medical_history, deposit_balance, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$name, $normPhone, $gender, $nik, $birthDate, $address, $medicalHistory]);
            $patientId = (int) $pdo->lastInsertId();

            // 2. Ensure user account
            $userId = self::ensureUserAccount($pdo, $patientId, $name, $normPhone, $email, $password);

            return [
                'success' => true,
                'patient_id' => $patientId,
                'user_id' => $userId,
                'patient' => [
                    'id' => $patientId,
                    'user_id' => $userId,
                    'name' => $name,
                    'phone' => $normPhone,
                    'gender' => $gender,
                    'nik' => $nik,
                    'deposit_balance' => 0.00,
                ],
                'default_password' => $password,
            ];
        });
    }
}
