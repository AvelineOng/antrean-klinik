<?php
namespace App\Services;

use App\Config\App;
use App\Config\Database;
use PDO;

class AuthService
{
    public static function login(string $email, string $password): ?array
    {
        $pdo = Database::getConnection();
        $input = trim($email);
        $password = trim($password);

        if ($input === '' || $password === '') {
            return null;
        }

        // Check if input looks like a phone number (mostly digits)
        $cleanDigits = preg_replace('/[^0-9]/', '', $input);
        $isPhoneLike = (strlen($cleanDigits) >= 6) && (preg_match('/^[0-9\+\-\s\.\(\)]+$/', $input) || strlen($cleanDigits) >= (strlen($input) * 0.7));
        
        $normInput = $isPhoneLike ? WhatsAppCloudApiService::normalizePhoneNumber($input) : '';
        $corePhone = (strlen($cleanDigits) >= 8) ? substr($cleanDigits, -8) : ($isPhoneLike ? $cleanDigits : '');

        // Check if deleted_at column exists in users table to remain backward-compatible
        $hasDeletedAt = false;
        try {
            $pdo->query("SELECT deleted_at FROM users LIMIT 0");
            $hasDeletedAt = true;
        } catch (\Throwable $e) {
            $hasDeletedAt = false;
        }

        $deletedAtCondition = $hasDeletedAt ? " AND deleted_at IS NULL" : "";

        // Build parameters and conditions safely
        $params = [$input]; // for exact email or username
        $whereParts = ["LOWER(email) = LOWER(?)"];

        // Exact name match
        $whereParts[] = "LOWER(name) = LOWER(?)";
        $params[] = $input;

        // Check if username column exists in users table (if any)
        $hasUsername = false;
        try {
            $pdo->query("SELECT username FROM users LIMIT 0");
            $hasUsername = true;
        } catch (\Throwable $e) {
            $hasUsername = false;
        }

        if ($hasUsername) {
            $whereParts[] = "LOWER(username) = LOWER(?)";
            $params[] = $input;
        }

        // If phone-like, check exact phone, normalized phone, and core phone
        if ($isPhoneLike && !empty($cleanDigits)) {
            $whereParts[] = "phone = ?";
            $params[] = $input;

            if (!empty($normInput)) {
                $whereParts[] = "phone = ?";
                $params[] = $normInput;
            }

            if (!empty($corePhone)) {
                $whereParts[] = "phone LIKE ?";
                $params[] = '%' . $corePhone . '%';
            }
        }

        // If input does NOT contain '@', check email username prefix (e.g. 'klinikrinjanimaju16' matches 'klinikrinjanimaju16@...')
        if (!str_contains($input, '@')) {
            $whereParts[] = "(LOWER(email) LIKE LOWER(?))";
            $params[] = $input . '@%';
        }

        $whereSql = implode(' OR ', $whereParts);

        // Priority ordering: exact email/username first, admin role second, phone match third
        $sql = "
            SELECT * FROM users 
            WHERE ({$whereSql})
            {$deletedAtCondition}
            ORDER BY 
                (LOWER(email) = LOWER(?)) DESC,
                (role = 'admin') DESC,
                id ASC
            LIMIT 5
        ";
        $orderParams = array_merge($params, [$input]);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($orderParams);
        $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $matchedUser = null;

        foreach ($candidates as $candidate) {
            $isValid = password_verify($password, $candidate['password']);

            // Support plain text or legacy MD5 if password was edited directly in phpMyAdmin
            // If matched, immediately upgrade to secure BCRYPT hash in the database
            if (!$isValid && ($candidate['password'] === $password || $candidate['password'] === md5($password))) {
                $isValid = true;
                try {
                    $newHash = password_hash($password, PASSWORD_BCRYPT);
                    $updH = $pdo->prepare("UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $updH->execute([$newHash, $candidate['id']]);
                    $candidate['password'] = $newHash;
                } catch (\Throwable $e) {}
            }

            if ($isValid) {
                // If this user was soft-deleted, do not permit login
                if ($hasDeletedAt && !empty($candidate['deleted_at'])) {
                    continue;
                }

                $matchedUser = $candidate;
                break;
            }
        }

        if ($matchedUser) {
            if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
                @session_start();
            }
            // Regenerate session ID to prevent session fixation attacks
            if (PHP_SAPI !== 'cli') {
                @session_regenerate_id(true);
            }
            $_SESSION['user'] = [
                'id' => (int) $matchedUser['id'],
                'name' => $matchedUser['name'],
                'email' => $matchedUser['email'],
                'role' => $matchedUser['role'],
                'phone' => $matchedUser['phone']
            ];

            // If patient, find patient record
            if ($matchedUser['role'] === 'patient') {
                $stmtPatient = $pdo->prepare("SELECT id FROM patients WHERE user_id = ? LIMIT 1");
                $stmtPatient->execute([$matchedUser['id']]);
                $_SESSION['user']['patient_id'] = $stmtPatient->fetchColumn() ?: null;
            }

            return $_SESSION['user'];
        }

        // Just-in-Time Provisioning: If account does not exist yet in users table,
        // but patient exists in patients table and uses default password 'klinik123'
        if (!$matchedUser && $password === 'klinik123' && !empty($corePhone)) {
            $stmtP = $pdo->prepare("
                SELECT * FROM patients 
                WHERE phone = ? OR phone = ? OR phone LIKE ? 
                ORDER BY id DESC LIMIT 1
            ");
            $stmtP->execute([$input, $normInput, '%' . $corePhone . '%']);
            $patient = $stmtP->fetch(PDO::FETCH_ASSOC);

            if ($patient) {
                $newUserId = PatientService::ensureUserAccount(
                    $pdo,
                    (int) $patient['id'],
                    $patient['name'],
                    $patient['phone'],
                    null,
                    'klinik123'
                );

                if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
                    @session_start();
                }
                $_SESSION['user'] = [
                    'id' => (int) $newUserId,
                    'patient_id' => (int) $patient['id'],
                    'name' => $patient['name'],
                    'email' => $normInput . '@pasien.klinik',
                    'role' => 'patient',
                    'phone' => $patient['phone']
                ];

                return $_SESSION['user'];
            }
        }

        return null;
    }

    public static function registerPatient(array $data): array
    {
        $pdo = Database::getConnection();

        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $name  = trim($data['name'] ?? '');

        $normPhone = WhatsAppCloudApiService::normalizePhoneNumber($phone);
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        $corePhone = strlen($cleanPhone) >= 8 ? substr($cleanPhone, -8) : $cleanPhone;

        // Check if user account with this email already exists
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmtCheck->execute([$email]);
        $existingUserByEmail = $stmtCheck->fetchColumn();

        // Check if user account with this phone already exists
        $stmtCheckPhone = $pdo->prepare("
            SELECT id, email FROM users 
            WHERE phone = ? OR phone = ? OR phone LIKE ? 
            ORDER BY id DESC LIMIT 1
        ");
        $stmtCheckPhone->execute([$phone, $normPhone, '%' . $corePhone . '%']);
        $existingUserByPhone = $stmtCheckPhone->fetch(PDO::FETCH_ASSOC);

        // Check if patient profile already exists
        $stmtPatientCheck = $pdo->prepare("
            SELECT id, user_id, name, deposit_balance FROM patients 
            WHERE phone = ? OR phone = ? OR phone LIKE ? 
            ORDER BY id DESC LIMIT 1
        ");
        $stmtPatientCheck->execute([$phone, $normPhone, '%' . $corePhone . '%']);
        $existingPatient = $stmtPatientCheck->fetch(PDO::FETCH_ASSOC);

        // If email already belongs to a DIFFERENT user account
        if ($existingUserByEmail && (!$existingUserByPhone || (int)$existingUserByEmail !== (int)$existingUserByPhone['id'])) {
            return ['success' => false, 'error' => 'Email sudah terdaftar pada akun lain. Silakan gunakan email lain atau langsung login.'];
        }

        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);

        return Database::transaction(function (PDO $pdo) use (
            $data, $passwordHash, $email, $normPhone, $name, $existingUserByPhone, $existingPatient
        ) {
            $userId = null;
            if ($existingUserByPhone) {
                // Update existing user credentials with new email & password set by patient
                $userId = (int) $existingUserByPhone['id'];
                $updUser = $pdo->prepare("
                    UPDATE users 
                    SET name = ?, email = ?, password = ?, phone = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ");
                $updUser->execute([$name, $email, $passwordHash, $normPhone, $userId]);
            } else {
                // Create user
                $stmtUser = $pdo->prepare("
                    INSERT INTO users (name, email, password, role, phone, created_at, updated_at)
                    VALUES (?, ?, ?, 'patient', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ");
                $stmtUser->execute([
                    $name,
                    $email,
                    $passwordHash,
                    $normPhone
                ]);
                $userId = (int) $pdo->lastInsertId();
            }

            // Handle patient record: LINK to existing patient if found (NO REDUNDANCY), otherwise insert new
            $patientId = null;
            if ($existingPatient) {
                $patientId = (int) $existingPatient['id'];
                $stmtPatient = $pdo->prepare("
                    UPDATE patients 
                    SET user_id = ?, 
                        name = COALESCE(NULLIF(?, ''), name),
                        nik = COALESCE(NULLIF(?, ''), nik),
                        gender = ?,
                        birth_date = COALESCE(NULLIF(?, ''), birth_date),
                        address = COALESCE(NULLIF(?, ''), address),
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $stmtPatient->execute([
                    $userId,
                    $name,
                    !empty($data['nik']) ? $data['nik'] : null,
                    $data['gender'] ?? 'L',
                    !empty($data['birth_date']) ? $data['birth_date'] : null,
                    !empty($data['address']) ? $data['address'] : null,
                    $patientId
                ]);
            } else {
                $stmtPatient = $pdo->prepare("
                    INSERT INTO patients (user_id, nik, name, phone, gender, birth_date, address, deposit_balance, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ");
                $stmtPatient->execute([
                    $userId,
                    !empty($data['nik']) ? $data['nik'] : null,
                    $name,
                    $normPhone,
                    $data['gender'] ?? 'L',
                    !empty($data['birth_date']) ? $data['birth_date'] : null,
                    !empty($data['address']) ? $data['address'] : null
                ]);
                $patientId = (int) $pdo->lastInsertId();
            }

            // Auto-login
            if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
                @session_start();
            }
            $_SESSION['user'] = [
                'id' => $userId,
                'patient_id' => $patientId,
                'name' => $name,
                'email' => $email,
                'role' => 'patient',
                'phone' => $normPhone
            ];

            return ['success' => true, 'user' => $_SESSION['user'], 'is_linked_existing' => (bool)$existingPatient];
        });
    }

    public static function user(): ?array
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function hasRole(string $role): bool
    {
        $u = self::user();
        return $u && ($u['role'] === $role);
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0");
                header("Pragma: no-cache");
                header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
            }
            App::setFlash('error', 'Silakan login terlebih dahulu.');
            App::redirect('/login');
            exit;
        }
    }

    public static function requireRole(array|string $roles): void
    {
        self::requireAuth();
        $user = self::user();
        $allowed = is_array($roles) ? $roles : [$roles];

        if (!in_array($user['role'], $allowed)) {
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0");
                header("Pragma: no-cache");
                header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
            }
            http_response_code(403);
            die("403 Forbidden: Akses tidak diizinkan untuk peran " . htmlspecialchars($user['role']));
        }
    }

    public static function requireAnyRole(array|string $roles): void
    {
        self::requireRole($roles);
    }

    public static function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"] ?? '/',
                $params["domain"] ?? '',
                $params["secure"] ?? false,
                $params["httponly"] ?? false
            );
            setcookie(
                session_name(),
                '',
                time() - 42000,
                '/',
                $params["domain"] ?? '',
                $params["secure"] ?? false,
                $params["httponly"] ?? false
            );
        }
        @session_destroy();
        if (PHP_SAPI !== 'cli') {
            @session_write_close();
        }
    }
}

