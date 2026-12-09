<?php
namespace App\Config;

use PDO;
use PDOException;

/**
 * Pure MySQL Database Connection & Concurrency Manager
 * Configured specifically for cPanel / Production & Local Laragon MySQL
 */
class Database
{
    private static ?PDO $instance = null;
    private static string $activeDriver = 'mysql';

    public static function getConnection(): PDO
    {
        if (date_default_timezone_get() !== 'Asia/Jakarta') {
            date_default_timezone_set('Asia/Jakarta');
        }

        if (self::$instance === null) {
            self::loadEnv();

            $host = $_ENV['DB_HOST'] ?? (getenv('DB_HOST') ?: 'localhost');
            $port = $_ENV['DB_PORT'] ?? (getenv('DB_PORT') ?: '3306');
            $dbname = $_ENV['DB_DATABASE'] ?? (getenv('DB_DATABASE') ?: 'antrean_klinik');
            $user = $_ENV['DB_USERNAME'] ?? (getenv('DB_USERNAME') ?: 'root');
            $pass = $_ENV['DB_PASSWORD'] ?? (getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '');

            try {
                self::$instance = new PDO(
                    "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
                    $user,
                    $pass,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::ATTR_TIMEOUT => 5,
                    ]
                );
                self::$activeDriver = 'mysql';

                try {
                    self::$instance->exec("SET time_zone = '+07:00'");
                } catch (PDOException $tzEx) {
                    // Ignore if hosting restricts session time_zone
                }

                self::initMysqlIfEmpty(self::$instance);
                self::ensureSchemaUpgrades(self::$instance);
            } catch (PDOException $e) {
                // Seamless local development fallback if .env holds remote cPanel credentials
                if (($host === 'localhost' || $host === '127.0.0.1') && $user !== 'root') {
                    try {
                        self::$instance = new PDO(
                            "mysql:host=localhost;port=3306;dbname=antrean_klinik;charset=utf8mb4",
                            "root",
                            "",
                            [
                                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                                PDO::ATTR_EMULATE_PREPARES => false,
                                PDO::ATTR_TIMEOUT => 5,
                            ]
                        );
                        self::$activeDriver = 'mysql';
                        self::ensureSchemaUpgrades(self::$instance);
                        return self::$instance;
                    } catch (\Throwable $fallbackEx) {}
                }

                $errorMsg = "Koneksi Database MySQL Gagal: " . $e->getMessage() . 
                           " | Database: [{$dbname}], Host: [{$host}:{$port}], User: [{$user}]." .
                           " Pastikan kredensial di file .env sudah sesuai dengan database MySQL cPanel Anda.";
                error_log($errorMsg);
                throw new PDOException($errorMsg, (int)$e->getCode(), $e);
            }
        }

        return self::$instance;
    }

    public static function setConnection(?PDO $pdo, string $driver = 'mysql'): void
    {
        self::$instance = $pdo;
        self::$activeDriver = $driver;
    }

    public static function getDriver(): string
    {
        return self::$activeDriver;
    }

    /**
     * Database Transaction Wrapper with Locking & Concurrency Protection
     */
    public static function transaction(callable $callback)
    {
        $pdo = self::getConnection();
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Load environment variables from .env
     */
    private static function loadEnv(): void
    {
        $possiblePaths = [
            __DIR__ . '/../../.env',
            __DIR__ . '/../.env',
            dirname(__DIR__, 2) . '/.env',
            (!empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] . '/.env' : ''),
            (!empty($_SERVER['DOCUMENT_ROOT']) ? dirname($_SERVER['DOCUMENT_ROOT']) . '/.env' : ''),
        ];

        $envFile = null;
        foreach ($possiblePaths as $p) {
            if (!empty($p) && file_exists($p)) {
                $envFile = $p;
                break;
            }
        }

        if ($envFile) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
                [$k, $v] = explode('=', $line, 2);
                $key = trim($k);
                $val = trim($v);
                // Strip trailing inline comments on unquoted .env values
                if (!str_starts_with($val, '"') && !str_starts_with($val, "'")) {
                    $val = preg_replace('/\s+#.*$/', '', $val);
                }
                $cleanVal = trim($val, " \t\n\r\0\x0B\"'");
                putenv("{$key}={$cleanVal}");
                $_ENV[$key] = $cleanVal;
            }
        }
    }

    /**
     * Initialize MySQL schema if tables are not yet created
     */
    private static function initMysqlIfEmpty(PDO $pdo): void
    {
        $hasUsers = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
        if ($hasUsers) {
            return;
        }

        $schemaFile = __DIR__ . '/../../database/schema_mysql.sql';
        if (file_exists($schemaFile)) {
            $sql = file_get_contents($schemaFile);
            $lines = preg_split('/\R/', (string) $sql);
            $cleanLines = [];
            foreach ($lines as $line) {
                if (preg_match('/^\s*--/', $line)) {
                    continue;
                }
                $cleanLines[] = $line;
            }
            $statements = array_filter(array_map('trim', explode(";\n", implode("\n", $cleanLines))));
            foreach ($statements as $stmt) {
                $stmtTrim = rtrim($stmt, "; \t\n\r\0\x0B");
                if ($stmtTrim !== '') {
                    $pdo->exec($stmtTrim);
                }
            }
        }

        $seedFile = __DIR__ . '/../../database/seed.php';
        if (file_exists($seedFile)) {
            require_once $seedFile;
            if (function_exists('seedDatabase')) {
                seedDatabase($pdo);
            }
        }
    }

    /**
     * Idempotent MySQL schema and seed upgrades
     */
    private static function ensureSchemaUpgrades(PDO $pdo): void
    {
        // 0. Ensure deleted_at column exists in users table for soft deletes
        try {
            $hasDeletedAt = (int) $pdo->query("
                SELECT COUNT(*) FROM information_schema.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'users' 
                AND COLUMN_NAME = 'deleted_at'
            ")->fetchColumn();
            if ($hasDeletedAt === 0) {
                $pdo->exec("ALTER TABLE users ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at");
            }
        } catch (\Throwable $ex) {
            // Ignore if already concurrent or restricted
        }

        // 1. Staff attendances table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS staff_attendances (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                attendance_date DATE NOT NULL,
                attendance_type VARCHAR(20) NOT NULL DEFAULT 'clock_in',
                recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                photo_path VARCHAR(255) NOT NULL,
                latitude DECIMAL(10,7) NOT NULL,
                longitude DECIMAL(10,7) NOT NULL,
                accuracy_meters INT NULL,
                distance_meters INT NULL,
                is_within_radius TINYINT DEFAULT 1,
                location_address TEXT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'present',
                notes TEXT NULL,
                device_info VARCHAR(255) NULL,
                ip_address VARCHAR(45) NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_staff_att_user_date (user_id, attendance_date),
                INDEX idx_staff_att_date (attendance_date),
                UNIQUE KEY idx_staff_att_unique_daily (user_id, attendance_date, attendance_type),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Check if initial staff accounts have already been seeded (prevents resurrecting deleted accounts)
        $hasInitialStaffSeeded = false;
        try {
            $hasInitialStaffSeeded = (bool) $pdo->query("SELECT COUNT(*) FROM queue_settings WHERE `key` = 'system_initial_staff_seeded'")->fetchColumn();
        } catch (\Throwable $e) {}

        // 2. Ensure default 'petugas' attendance role account exists on initial install
        if (!$hasInitialStaffSeeded) {
            $hasPetugas = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'petugas'")->fetchColumn();
            if ($hasPetugas === 0) {
                $stmtCheckEmail = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                $stmtCheckEmail->execute(['staf@klinik.com']);
                if ((int) $stmtCheckEmail->fetchColumn() === 0) {
                    $stmtIns = $pdo->prepare("
                        INSERT INTO users (name, email, password, role, phone, created_at, updated_at)
                        VALUES (?, ?, ?, 'petugas', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                    ");
                    $stmtIns->execute([
                        'Dewi Lestari (Petugas Absensi)',
                        'staf@klinik.com',
                        password_hash('petugas123', PASSWORD_BCRYPT),
                        '081234567892'
                    ]);
                }
            }
        }

        // 3. Ensure default clinic location & attendance schedule settings exist
        $defaults = [
            'clinic_latitude' => '-7.978000',
            'clinic_longitude' => '112.623000',
            'attendance_radius_meters' => '150',
            'attendance_work_start' => '08:00',
            'attendance_work_end' => '17:00',
            'attendance_strict_geofence' => '0',
            'quota_online_per_slot' => '8',
            'reminder_hours_before' => '12',
            'reminder_batch_limit' => '8',
        ];
        $stmtCheckKey = $pdo->prepare("SELECT COUNT(*) FROM queue_settings WHERE `key` = ?");
        $stmtInsertKey = $pdo->prepare("INSERT INTO queue_settings (`key`, `value`, `description`) VALUES (?, ?, 'Clinic Setting')");
        foreach ($defaults as $k => $v) {
            $stmtCheckKey->execute([$k]);
            if ((int) $stmtCheckKey->fetchColumn() === 0) {
                $stmtInsertKey->execute([$k, $v]);
            }
        }

        // 4. Clinical Medical Records tables (Acupuncture for Dokter + Physiotherapy for Fisio)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS acupuncture_medical_records (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                patient_id BIGINT UNSIGNED NOT NULL,
                appointment_id BIGINT UNSIGNED NULL,
                doctor_user_id BIGINT UNSIGNED NOT NULL,
                visit_date DATE NOT NULL,
                chief_complaint TEXT NOT NULL,
                tcm_diagnosis TEXT NULL,
                acupuncture_points TEXT NOT NULL,
                actions_performed TEXT NOT NULL,
                modalities TEXT NULL,
                session_duration_minutes INT DEFAULT 60,
                patient_response TEXT NULL,
                follow_up_plan TEXT NULL,
                needs_physiotherapy TINYINT DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_acup_patient_date (patient_id, visit_date),
                FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
                FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
                FOREIGN KEY (doctor_user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS physiotherapy_medical_records (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                patient_id BIGINT UNSIGNED NOT NULL,
                appointment_id BIGINT UNSIGNED NULL,
                acupuncture_record_id BIGINT UNSIGNED NULL,
                physio_user_id BIGINT UNSIGNED NOT NULL,
                session_date DATE NOT NULL,
                session_number INT DEFAULT 1,
                pain_score_before INT NULL,
                pain_score_after INT NULL,
                rom_mmt_notes TEXT NULL,
                therapy_given TEXT NOT NULL,
                progress_status VARCHAR(40) NOT NULL DEFAULT 'ada_progres',
                progress_notes TEXT NOT NULL,
                home_exercise_program TEXT NULL,
                next_control_date DATE NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_physio_patient_date (patient_id, session_date),
                FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
                FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
                FOREIGN KEY (acupuncture_record_id) REFERENCES acupuncture_medical_records(id) ON DELETE SET NULL,
                FOREIGN KEY (physio_user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 5. Keep admin purely as Administrator (separate from clinical Doctor account)
        $pdo->prepare("
            UPDATE users SET name = 'Administrator Klinik', updated_at = CURRENT_TIMESTAMP
            WHERE email = 'admin@klinik.com' AND role = 'admin' AND name LIKE '%(Admin)%'
        ")->execute();

        // 6. Ensure reminder_sent_at column exists in appointments for anti-spam WhatsApp reminders
        $hasReminderCol = (int) $pdo->query("
            SELECT COUNT(*) FROM information_schema.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'appointments' 
            AND COLUMN_NAME = 'reminder_sent_at'
        ")->fetchColumn();
        if ($hasReminderCol === 0) {
            try {
                $pdo->exec("ALTER TABLE appointments ADD COLUMN reminder_sent_at DATETIME NULL AFTER cancellation_reason");
                $pdo->exec("CREATE INDEX idx_appointments_reminder ON appointments(appointment_date, start_time, reminder_sent_at)");
            } catch (\Throwable $ex) {
                // Ignore if already added concurrently
            }
        }

        // 7. Ensure default 'dokter' & 'fisio' accounts exist on initial install
        if (!$hasInitialStaffSeeded) {
            $clinicalAccounts = [
                ['dokter', 'dr. Lenny Tandya, Sp.Ak', 'dokter@klinik.com', 'dokter123', '081234567893'],
                ['fisio', 'Bima Pratama, S.Ft', 'fisio@klinik.com', 'fisio123', '081234567894'],
            ];
            $stmtCheckRole = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = ?");
            $stmtCheckEmail = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmtInsClinical = $pdo->prepare("
                INSERT INTO users (name, email, password, role, phone, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            foreach ($clinicalAccounts as [$cRole, $cName, $cEmail, $cPass, $cPhone]) {
                $stmtCheckRole->execute([$cRole]);
                if ((int) $stmtCheckRole->fetchColumn() === 0) {
                    $stmtCheckEmail->execute([$cEmail]);
                    if ((int) $stmtCheckEmail->fetchColumn() === 0) {
                        $stmtInsClinical->execute([
                            $cName,
                            $cEmail,
                            password_hash($cPass, PASSWORD_BCRYPT),
                            $cRole,
                            $cPhone
                        ]);
                    }
                }
            }
        }

        // 8. Patient Deposit & Cashier E-Nota System
        $hasDepositCol = (int) $pdo->query("
            SELECT COUNT(*) FROM information_schema.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'patients' 
            AND COLUMN_NAME = 'deposit_balance'
        ")->fetchColumn();
        if ($hasDepositCol === 0) {
            try {
                $pdo->exec("ALTER TABLE patients ADD COLUMN deposit_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER address");
            } catch (\Throwable $ex) {
                // Ignore if concurrent
            }
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS patient_deposits (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                patient_id BIGINT UNSIGNED NOT NULL,
                transaction_type ENUM('topup', 'payment_deduction', 'refund', 'adjustment') NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                balance_before DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                balance_after DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                invoice_id BIGINT UNSIGNED NULL,
                payment_method VARCHAR(50) DEFAULT 'cash',
                notes TEXT NULL,
                created_by BIGINT UNSIGNED NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_patient_deposits_pid (patient_id),
                INDEX idx_patient_deposits_created (created_at),
                FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS invoices (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                invoice_number VARCHAR(50) NOT NULL UNIQUE,
                patient_id BIGINT UNSIGNED NOT NULL,
                appointment_id BIGINT UNSIGNED NULL,
                invoice_date DATE NOT NULL,
                subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
                deposit_deducted DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                change_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                payment_status VARCHAR(30) NOT NULL DEFAULT 'paid',
                cancellation_status VARCHAR(20) NOT NULL DEFAULT 'none',
                cancel_reason TEXT NULL,
                cancel_requested_by BIGINT UNSIGNED NULL,
                cancel_requested_by_name VARCHAR(100) NULL,
                cancel_requested_at DATETIME NULL,
                cancel_reviewed_by BIGINT UNSIGNED NULL,
                cancel_reviewed_by_name VARCHAR(100) NULL,
                cancel_reviewed_at DATETIME NULL,
                cancel_review_notes TEXT NULL,
                notes TEXT NULL,
                cashier_id BIGINT UNSIGNED NULL,
                cashier_name VARCHAR(100) NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_invoices_patient (patient_id),
                INDEX idx_invoices_date (invoice_date),
                FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS invoice_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                invoice_id BIGINT UNSIGNED NOT NULL,
                service_id BIGINT UNSIGNED NULL,
                item_name VARCHAR(200) NOT NULL,
                item_type ENUM('service', 'product', 'custom') NOT NULL DEFAULT 'service',
                quantity INT NOT NULL DEFAULT 1,
                unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_inv_items_invoice (invoice_id),
                FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 8b. Clinic Services & Master Tarif Kasir
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS clinic_services (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                service_name VARCHAR(150) NOT NULL,
                category VARCHAR(100) NULL DEFAULT 'Umum',
                therapist_code VARCHAR(10) NULL,
                description TEXT NULL,
                duration_minutes INT DEFAULT 60,
                price DECIMAL(12,2) DEFAULT 150000.00,
                is_active TINYINT(1) DEFAULT 1,
                sort_order INT DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $columnsToEnsure = [
            'category' => "ALTER TABLE clinic_services ADD COLUMN category VARCHAR(100) NULL DEFAULT 'Umum' AFTER service_name",
            'therapist_code' => "ALTER TABLE clinic_services ADD COLUMN therapist_code VARCHAR(10) NULL AFTER category",
            'sort_order' => "ALTER TABLE clinic_services ADD COLUMN sort_order INT DEFAULT 0 AFTER is_active",
            'updated_at' => "ALTER TABLE clinic_services ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
        ];
        foreach ($columnsToEnsure as $col => $alterSql) {
            try {
                $pdo->exec($alterSql);
            } catch (\Throwable $e) {}
        }

        // Ensure Void & Cancellation Approval columns exist in invoices
        $invoiceVoidCols = [
            'cancellation_status' => "ALTER TABLE invoices ADD COLUMN cancellation_status VARCHAR(20) NOT NULL DEFAULT 'none' AFTER payment_status",
            'cancel_reason' => "ALTER TABLE invoices ADD COLUMN cancel_reason TEXT NULL AFTER cancellation_status",
            'cancel_requested_by' => "ALTER TABLE invoices ADD COLUMN cancel_requested_by BIGINT UNSIGNED NULL AFTER cancel_reason",
            'cancel_requested_by_name' => "ALTER TABLE invoices ADD COLUMN cancel_requested_by_name VARCHAR(100) NULL AFTER cancel_requested_by",
            'cancel_requested_at' => "ALTER TABLE invoices ADD COLUMN cancel_requested_at DATETIME NULL AFTER cancel_requested_by_name",
            'cancel_reviewed_by' => "ALTER TABLE invoices ADD COLUMN cancel_reviewed_by BIGINT UNSIGNED NULL AFTER cancel_requested_at",
            'cancel_reviewed_by_name' => "ALTER TABLE invoices ADD COLUMN cancel_reviewed_by_name VARCHAR(100) NULL AFTER cancel_reviewed_by",
            'cancel_reviewed_at' => "ALTER TABLE invoices ADD COLUMN cancel_reviewed_at DATETIME NULL AFTER cancel_reviewed_by_name",
            'cancel_review_notes' => "ALTER TABLE invoices ADD COLUMN cancel_review_notes TEXT NULL AFTER cancel_reviewed_at",
        ];
        foreach ($invoiceVoidCols as $col => $alterSql) {
            try {
                $pdo->exec($alterSql);
            } catch (\Throwable $e) {}
        }

        // Ensure invoices table supports debt, unpaid statuses, and debt reminder tracking
        try {
            $pdo->exec("ALTER TABLE invoices MODIFY COLUMN payment_status VARCHAR(30) NOT NULL DEFAULT 'paid'");
        } catch (\Throwable $e) {}

        $invoiceDebtCols = [
            'debt_settled_at' => "ALTER TABLE invoices ADD COLUMN debt_settled_at DATETIME NULL",
            'debt_settled_by' => "ALTER TABLE invoices ADD COLUMN debt_settled_by BIGINT UNSIGNED NULL",
            'debt_settled_by_name' => "ALTER TABLE invoices ADD COLUMN debt_settled_by_name VARCHAR(100) NULL",
            'debt_settled_method' => "ALTER TABLE invoices ADD COLUMN debt_settled_method VARCHAR(50) NULL",
            'debt_reminder_sent_at' => "ALTER TABLE invoices ADD COLUMN debt_reminder_sent_at DATETIME NULL",
            'debt_reminder_count' => "ALTER TABLE invoices ADD COLUMN debt_reminder_count INT NOT NULL DEFAULT 0",
            'debt_payment_proof' => "ALTER TABLE invoices ADD COLUMN debt_payment_proof VARCHAR(255) NULL",
            'debt_payment_confirmed_at' => "ALTER TABLE invoices ADD COLUMN debt_payment_confirmed_at DATETIME NULL",
            'debt_payment_confirmed_by' => "ALTER TABLE invoices ADD COLUMN debt_payment_confirmed_by VARCHAR(100) NULL",
            'debt_payment_bank' => "ALTER TABLE invoices ADD COLUMN debt_payment_bank VARCHAR(50) NULL",
            'debt_payment_sender_name' => "ALTER TABLE invoices ADD COLUMN debt_payment_sender_name VARCHAR(100) NULL",
            'debt_confirmation_notes' => "ALTER TABLE invoices ADD COLUMN debt_confirmation_notes TEXT NULL",
            'debt_confirmation_status' => "ALTER TABLE invoices ADD COLUMN debt_confirmation_status VARCHAR(30) NOT NULL DEFAULT 'none'",
        ];
        foreach ($invoiceDebtCols as $col => $alterSql) {
            try {
                $pdo->exec($alterSql);
            } catch (\Throwable $e) {}
        }

        // Ensure patients table supports nullable phone and NIK for shared family phones & elderly without HP
        try {
            $pdo->exec("ALTER TABLE patients MODIFY COLUMN phone VARCHAR(30) NULL");
            $pdo->exec("ALTER TABLE patients MODIFY COLUMN nik VARCHAR(30) NULL");
        } catch (\Throwable $e) {}

        // Auto-correct any spelling typos in clinic_services (e.g. 'aakupunktur' or 'Akupuntur' -> 'Akupunktur')
        try {
            $pdo->exec("UPDATE clinic_services SET service_name = REPLACE(service_name, 'aakupunktur', 'akupunktur'), category = REPLACE(category, 'aakupunktur', 'akupunktur') WHERE service_name LIKE '%aakupunktur%' OR category LIKE '%aakupunktur%'");
            $pdo->exec("UPDATE clinic_services SET service_name = REPLACE(service_name, 'Aakupunktur', 'Akupunktur'), category = REPLACE(category, 'Aakupunktur', 'Akupunktur') WHERE service_name LIKE '%Aakupunktur%' OR category LIKE '%Aakupunktur%'");
            $pdo->exec("UPDATE clinic_services SET service_name = REPLACE(service_name, 'Akupuntur', 'Akupunktur'), category = REPLACE(category, 'Akupuntur', 'Akupunktur') WHERE service_name LIKE '%Akupuntur%' OR category LIKE '%Akupuntur%'");
            $pdo->exec("UPDATE clinic_services SET service_name = REPLACE(service_name, 'akupuntur', 'akupunktur'), category = REPLACE(category, 'akupuntur', 'akupunktur') WHERE service_name LIKE '%akupuntur%' OR category LIKE '%akupuntur%'");
        } catch (\Throwable $e) {}

        // Auto-seed or update default 18 clinic services from Excel Master
        $defaultMasterServices = [
            ['service_name' => 'Akp L stroke physio 1', 'category' => 'Akupunktur Stroke & Fisio', 'therapist_code' => 'L', 'price' => 270000.00, 'description' => 'Akupunktur pemulihan stroke & fisioterapi 1 (dr. Lenny)', 'sort_order' => 1],
            ['service_name' => 'akp A stroke physio 2', 'category' => 'Akupunktur Stroke & Fisio', 'therapist_code' => 'A', 'price' => 270000.00, 'description' => 'Akupunktur pemulihan stroke & fisioterapi 2 (Asisten A)', 'sort_order' => 2],
            ['service_name' => 'akp E stroke physio 3', 'category' => 'Akupunktur Stroke & Fisio', 'therapist_code' => 'E', 'price' => 250000.00, 'description' => 'Akupunktur pemulihan stroke & fisioterapi 3 (Asisten E)', 'sort_order' => 3],
            ['service_name' => 'akp I stroke physio4', 'category' => 'Akupunktur Stroke & Fisio', 'therapist_code' => 'I', 'price' => 235000.00, 'description' => 'Akupunktur pemulihan stroke & fisioterapi 4 (Asisten I)', 'sort_order' => 4],
            ['service_name' => 'akp L dan alat', 'category' => 'Akupunktur & Alat', 'therapist_code' => 'L', 'price' => 230000.00, 'description' => 'Akupunktur medis kombinasi alat stimulasi (dr. Lenny)', 'sort_order' => 5],
            ['service_name' => 'akp A dan alat', 'category' => 'Akupunktur & Alat', 'therapist_code' => 'A', 'price' => 230000.00, 'description' => 'Akupunktur medis kombinasi alat stimulasi (Asisten A)', 'sort_order' => 6],
            ['service_name' => 'akp E dan alat', 'category' => 'Akupunktur & Alat', 'therapist_code' => 'E', 'price' => 210000.00, 'description' => 'Akupunktur medis kombinasi alat stimulasi (Asisten E)', 'sort_order' => 7],
            ['service_name' => 'akp I dan alat', 'category' => 'Akupunktur & Alat', 'therapist_code' => 'I', 'price' => 195000.00, 'description' => 'Akupunktur medis kombinasi alat stimulasi (Asisten I)', 'sort_order' => 8],
            ['service_name' => 'fisio', 'category' => 'Fisioterapi', 'therapist_code' => null, 'price' => 130000.00, 'description' => 'Tindakan terapi fisik dan fisioterapi medik', 'sort_order' => 9],
            ['service_name' => 'alat', 'category' => 'Terapi Alat', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Tindakan penggunaan alat terapi medik', 'sort_order' => 10],
            ['service_name' => 'bekam', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 75000.00, 'description' => 'Terapi bekam kering / basah higienis', 'sort_order' => 11],
            ['service_name' => 'LIMFATIK', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi drainase limfatik', 'sort_order' => 12],
            ['service_name' => 'dragon moksa', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi penghangatan meridian dragon moksa', 'sort_order' => 13],
            ['service_name' => 'bekam api', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi bekam api relaksasi otot dan meridian', 'sort_order' => 14],
            ['service_name' => 'moxa', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 10000.00, 'description' => 'Terapi moksibusi herbal', 'sort_order' => 15],
            ['service_name' => 'ultrason', 'category' => 'Terapi Alat', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi ultrasound therapy untuk peradangan jaringan', 'sort_order' => 16],
            ['service_name' => 'bleed', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 15000.00, 'description' => 'Terapi penusukan bleeding therapy pada titik akupunktur', 'sort_order' => 17],
            ['service_name' => 'laser', 'category' => 'Terapi Alat', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi stimulasi laser akupunktur', 'sort_order' => 18],
        ];

        // Auto-seed default 18 clinic services ONCE on initial install (prevents resurrecting deleted services)
        $hasServicesSeeded = false;
        try {
            $hasServicesSeeded = (bool) $pdo->query("SELECT COUNT(*) FROM queue_settings WHERE `key` = 'system_initial_services_seeded'")->fetchColumn();
        } catch (\Throwable $e) {}

        if (!$hasServicesSeeded) {
            try {
                $existingCount = (int) $pdo->query("SELECT COUNT(*) FROM clinic_services")->fetchColumn();
                if ($existingCount === 0) {
                    $stmtInsSrv = $pdo->prepare("
                        INSERT INTO clinic_services (service_name, category, therapist_code, description, price, is_active, sort_order)
                        VALUES (?, ?, ?, ?, ?, 1, ?)
                    ");
                    foreach ($defaultMasterServices as $ds) {
                        $stmtInsSrv->execute([
                            $ds['service_name'], $ds['category'], $ds['therapist_code'], $ds['description'], $ds['price'], $ds['sort_order']
                        ]);
                    }
                }

                // Mark flag so deleted/edited services are never resurrected or overwritten
                $stmtMarkSeeded = $pdo->prepare("
                    INSERT INTO queue_settings (`key`, `value`, `description`)
                    VALUES ('system_initial_services_seeded', '1', 'Initial Clinic Services Seeded Flag')
                ");
                $stmtMarkSeeded->execute();
            } catch (\Throwable $ex) {}
        }

        // 9. Asisten Medis (Medical Assistant) Table & Demo Account
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS assistant_medical_records (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                patient_id BIGINT UNSIGNED NOT NULL,
                appointment_id BIGINT UNSIGNED NULL,
                assistant_user_id BIGINT UNSIGNED NOT NULL,
                record_date DATE NOT NULL,
                systolic INT NULL,
                diastolic INT NULL,
                pulse_rate INT NULL,
                temperature DECIMAL(4,1) NULL,
                spo2 INT NULL,
                weight_kg DECIMAL(5,1) NULL,
                height_cm DECIMAL(5,1) NULL,
                chief_complaint TEXT NULL,
                triage_notes TEXT NULL,
                prepared_modalities TEXT NULL,
                tasks_checklist TEXT NULL,
                service_start_time DATETIME NULL,
                service_end_time DATETIME NULL,
                duration_minutes INT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_asst_pat_date (patient_id, record_date),
                INDEX idx_asst_appt (appointment_id),
                INDEX idx_asst_user (assistant_user_id),
                INDEX idx_asst_date (record_date),
                FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
                FOREIGN KEY (assistant_user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Ensure default 'asisten' demo account exists on initial install
        if (!$hasInitialStaffSeeded) {
            $hasAsisten = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'asisten'")->fetchColumn();
            if ($hasAsisten === 0) {
                $stmtCheckEmail = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                $stmtCheckEmail->execute(['asisten@klinik.com']);
                if ((int) $stmtCheckEmail->fetchColumn() === 0) {
                    $stmtIns = $pdo->prepare("
                        INSERT INTO users (name, email, password, role, phone, created_at, updated_at)
                        VALUES (?, ?, ?, 'asisten', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                    ");
                    $stmtIns->execute([
                        'Siti Rahayu, A.Md.Kep (Asisten Medis)',
                        'asisten@klinik.com',
                        password_hash('asisten123', PASSWORD_BCRYPT),
                        '081234567895'
                    ]);
                }
            }

            // Mark staff seeded flag so deleted staff are never resurrected
            try {
                $pdo->exec("INSERT INTO queue_settings (`key`, `value`, `description`) VALUES ('system_initial_staff_seeded', '1', 'Initial Staff Seeded Flag')");
            } catch (\Throwable $e) {}
        }

        // 10. Ensure WhatsApp integration tables exist
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS whatsapp_conversations (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                phone_number VARCHAR(30) NOT NULL UNIQUE,
                current_state VARCHAR(50) NOT NULL DEFAULT 'MAIN_MENU',
                state_data LONGTEXT NULL,
                is_bot_active TINYINT(1) DEFAULT 1,
                last_interaction_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_wa_conv_phone (phone_number)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS whatsapp_messages (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                conversation_id BIGINT UNSIGNED NULL,
                phone_number VARCHAR(30) NOT NULL,
                direction VARCHAR(20) NOT NULL DEFAULT 'inbound',
                message_type VARCHAR(30) NOT NULL DEFAULT 'text',
                message_body TEXT NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'sent',
                meta_message_id VARCHAR(100) NULL,
                payload LONGTEXT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_wa_messages_phone (phone_number),
                FOREIGN KEY (conversation_id) REFERENCES whatsapp_conversations(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS whatsapp_message_templates (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                template_name VARCHAR(100) NOT NULL,
                template_key VARCHAR(100) NOT NULL UNIQUE,
                category VARCHAR(50) NOT NULL DEFAULT 'UTILITY',
                language VARCHAR(10) NOT NULL DEFAULT 'id',
                body_content TEXT NOT NULL,
                variables TEXT NULL,
                is_active TINYINT(1) DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Seed default WhatsApp templates if empty
        try {
            $hasTpl = (int) $pdo->query("SELECT COUNT(*) FROM whatsapp_message_templates")->fetchColumn();
            if ($hasTpl === 0) {
                $templates = [
                    [
                        'Konfirmasi Pendaftaran Booking',
                        'booking_confirmation',
                        'UTILITY',
                        "Halo *{patient_name}*,\n\nPendaftaran tindakan akupunktur Anda di *{clinic_name}* telah BERHASIL dikonfirmasi:\n\n📋 *No. Antrean:* {queue_number}\n🏷️ *Kode Booking:* {booking_code}\n👨‍⚕️ *Terapis:* {therapist_name}\n📅 *Tanggal:* {date}\n⏰ *Jam:* {time} WIB\n🏥 *Ruangan:* {room_name}\n🔖 *Kanal:* {registration_source}\n\n⚠️ *Petunjuk Persiapan:*\n1. Jangan perut kosong (makan ringan 1-2 jam sebelum terapi).\n2. Kenakan pakaian longgar dan nyaman.\n3. Harap hadir 10-15 menit sebelum jadwal untuk check-in.\n\nTautan Cek Status / QR Check-in:\n{tracking_link}\n\nTerima kasih, semoga lekas sehat!"
                    ],
                    [
                        'Pengingat Jadwal (H-1)',
                        'appointment_reminder',
                        'UTILITY',
                        "Halo *{patient_name}*,\n\nMengingatkan kembali jadwal tindakan akupunktur Anda besok di *{clinic_name}*:\n\n📅 *Tanggal:* {date}\n⏰ *Jam:* {time} WIB\n🏥 *Ruangan:* {room_name}\n👨‍⚕️ *Terapis:* {therapist_name}\n\nKode Booking: *{booking_code}* (Antrean: *{queue_number}*).\nHarap hadir tepat waktu. Jika berhalangan hadir, silakan balas chat ini untuk pembatalan/reschedule."
                    ],
                    [
                        'Panggilan Antrean ke Ruangan',
                        'queue_called',
                        'UTILITY',
                        "📢 *PANGGILAN ANTREAN*\n\nPasien *{patient_name}* dengan nomor antrean *{queue_number}*, silakan menuju *{room_name}* sekarang. Dokter terapis *{therapist_name}* sudah siap melayani Anda."
                    ],
                    [
                        'Pembatalan Jadwal',
                        'booking_cancellation',
                        'UTILITY',
                        "Halo *{patient_name}*,\n\nJadwal booking akupunktur Anda *{booking_code}* pada tanggal {date} pukul {time} WIB telah *DIBATALKAN*.\n\nAlasan: {cancellation_reason}\n\nSlot telah dibuka kembali untuk pasien lain. Silakan mendaftar ulang di hari lain jika diperlukan. Terima kasih."
                    ]
                ];
                $stmtInsTpl = $pdo->prepare("INSERT INTO whatsapp_message_templates (template_name, template_key, category, body_content, is_active) VALUES (?, ?, ?, ?, 1)");
                foreach ($templates as $t) {
                    $stmtInsTpl->execute([$t[0], $t[1], $t[2], $t[3]]);
                }
            }
        } catch (\Throwable $e) {}

        // 12. Ensure all 8 treatment beds exist in treatment_rooms with clean, neat names
        try {
            // Clean up legacy verbose names if present
            $pdo->exec("UPDATE treatment_rooms SET room_name = 'Bed 01 (Lotus)', room_code = 'BED-01' WHERE id = 1 AND (room_name LIKE '%Akupunktur A%' OR room_name LIKE '%Lotus%')");
            $pdo->exec("UPDATE treatment_rooms SET room_name = 'Bed 02 (Bambu)', room_code = 'BED-02' WHERE id = 2 AND (room_name LIKE '%Akupunktur B%' OR room_name LIKE '%Bambu%')");
            $pdo->exec("UPDATE treatment_rooms SET room_name = 'Bed 03 (VIP Ginseng)', room_code = 'BED-03' WHERE id = 3 AND (room_name LIKE '%VIP%' OR room_name LIKE '%Ginseng%')");

            $all8Beds = [
                1 => ['Bed 01 (Lotus)', 'BED-01', 'Bed terapi elektrik ergonomis & lampu TDP'],
                2 => ['Bed 02 (Bambu)', 'BED-02', 'Bed terapi pemanas matras & diffuser relaksasi'],
                3 => ['Bed 03 (VIP Ginseng)', 'BED-03', 'Ruang privat eksklusif dengan smart reclining bed'],
                4 => ['Bed 04 (Melati)', 'BED-04', 'Bed terapi akupunktur & komplementer'],
                5 => ['Bed 05 (Lavender)', 'BED-05', 'Bed terapi akupunktur & komplementer'],
                6 => ['Bed 06 (Cendana)', 'BED-06', 'Bed terapi akupunktur & komplementer'],
                7 => ['Bed 07 (Kenanga)', 'BED-07', 'Bed terapi akupunktur & komplementer'],
                8 => ['Bed 08 (Kemuning)', 'BED-08', 'Bed terapi akupunktur & komplementer'],
            ];

            $stmtCheckBed = $pdo->prepare("SELECT COUNT(*) FROM treatment_rooms WHERE id = ?");
            $stmtInsertBed = $pdo->prepare("
                INSERT INTO treatment_rooms (id, room_name, room_code, description, capacity, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, 1, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");

            foreach ($all8Beds as $bId => $bData) {
                $stmtCheckBed->execute([$bId]);
                if ((int) $stmtCheckBed->fetchColumn() === 0) {
                    $stmtInsertBed->execute([$bId, $bData[0], $bData[1], $bData[2]]);
                }
            }
        } catch (\Throwable $e) {}

        // 13. Auto-update official clinic_phone to '+62 818-0388-1011' (replaces legacy 081234567890 / 085100657232 / unformatted 081803881011)
        try {
            $stmtChkPhone = $pdo->prepare("SELECT `value` FROM queue_settings WHERE `key` = 'clinic_phone_v2_migrated'");
            $stmtChkPhone->execute();
            if ($stmtChkPhone->fetchColumn() === false) {
                $stmtCurr = $pdo->prepare("SELECT `value` FROM queue_settings WHERE `key` = 'clinic_phone'");
                $stmtCurr->execute();
                $currPhone = $stmtCurr->fetchColumn();

                $officialPhone = '+62 818-0388-1011';
                $legacyDigits = ['081234567890', '6281234567890', '085100657232', '6285100657232', '081803881011', '6281803881011', '+6281803881011', ''];

                if ($currPhone === false) {
                    $pdo->prepare("INSERT INTO queue_settings (`key`, `value`, `description`, `updated_at`) VALUES ('clinic_phone', ?, 'System Setting', CURRENT_TIMESTAMP)")
                        ->execute([$officialPhone]);
                } else {
                    $cleanCurr = preg_replace('/[^0-9]/', '', (string)$currPhone);
                    if (in_array((string)$currPhone, $legacyDigits, true) || in_array($cleanCurr, ['081234567890', '6281234567890', '085100657232', '6285100657232', '081803881011', '6281803881011', ''], true)) {
                        $pdo->prepare("UPDATE queue_settings SET `value` = ?, `updated_at` = CURRENT_TIMESTAMP WHERE `key` = 'clinic_phone'")
                            ->execute([$officialPhone]);
                    }
                }

                $pdo->prepare("INSERT INTO queue_settings (`key`, `value`, `description`, `updated_at`) VALUES ('clinic_phone_v2_migrated', '1', 'Official clinic phone +62 818-0388-1011 migration flag', CURRENT_TIMESTAMP)")
                    ->execute();
            }
        } catch (\Throwable $e) {}
    }
}
