<?php
namespace App\Services;

use App\Config\Database;
use PDO;

/**
 * Service for Asisten Medis (Medical Assistant)
 * Manages vital signs, pre-treatment triage, equipment preparation checklist,
 * and Admin KPI performance analytics.
 */
class AssistantService
{
    public const TASKS_CATALOG = [
        'vital_signs'           => 'Pengukuran Tanda Vital (Tensi / BP)',
        'bed_prep'              => 'Persiapan Bilik & Posisi Pasien',
        'disinfection'          => 'Disinfeksi Alkohol Area Tindakan',
        'device_setup'          => 'Pemasangan Alat Terapi (TDP/Elektro/Infrared)',
        'doctor_assistance'     => 'Pendampingan Tindakan Dokter (dr. Lenny)',
        'sterilization_cleanup' => 'Pelepasan Alat & Sterilisasi Bed Pasca Terapi',
    ];

    public const MODALITIES_CATALOG = [
        'Lampu TDP / Infrared'        => 'Lampu TDP / Inframerah',
        'Electro-Stimulator'          => 'Stimulator Elektro Akupunktur',
        'Jarum Filiform Steril'       => 'Set Jarum Akupunktur Steril',
        'Alat Bekam / Cupping'        => 'Set Bekam / Cupping Medik',
        'Moksibusi (Moxa)'            => 'Perangkat Moksibusi (Moxa)',
        'Bantalan Terapi & Roll Bed'  => 'Bantalan Ergonomis & Bed Roll',
    ];

    /**
     * Tindakan spesifik yang dilakukan oleh Asisten Medis
     */
    public const ASSISTANT_ACTIONS = [
        'Ultrasound'   => 'Terapi Ultrasound pada area keluhan pasien.',
        'Limfatik'     => 'Tindakan drainase limfatik untuk melancarkan sirkulasi cairan.',
        'Dragon Moksa' => 'Terapi Dragon Moksa herbal hangat intensif sepanjang meridian tulang belakang.',
        'Bekam Api'    => 'Tindakan terapi Bekam Api (fire cupping) pada area keluhan/punggung.',
        'Bekam'        => 'Tindakan terapi Bekam medik (cupping) pada titik meridian.',
        'Laser'        => 'Terapi Laser stimulasi titik akupunktur/jaringan.',
        'Bleed'        => 'Tindakan Bleeding (pengeluaran darah statis/toksin) pada titik akupunktur tertentu.',
        'TENS'         => 'Pemasangan stimulasi listrik TENS pada area keluhan 15 menit.',
    ];

    /**
     * Ensure database table exists with all required columns.
     */
    public static function ensureTableSchema(): void
    {
        $pdo = Database::getConnection();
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

        // Ensure default 'asisten' demo account exists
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

        // Table for Multi-Assistant live activity logs per patient visit
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS assistant_activity_logs (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    patient_id BIGINT UNSIGNED NOT NULL,
                    appointment_id BIGINT UNSIGNED NULL,
                    assistant_user_id BIGINT UNSIGNED NOT NULL,
                    activity_date DATE NOT NULL,
                    activity_time TIME NOT NULL,
                    activity_title VARCHAR(150) NULL,
                    activity_notes TEXT NOT NULL,
                    service_id BIGINT UNSIGNED NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_aal_pat_date (patient_id, activity_date),
                    INDEX idx_aal_appt (appointment_id),
                    INDEX idx_aal_user (assistant_user_id),
                    INDEX idx_aal_date (activity_date),
                    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
                    FOREIGN KEY (assistant_user_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (\Throwable $e) {
            try {
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS assistant_activity_logs (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        patient_id INTEGER NOT NULL,
                        appointment_id INTEGER NULL,
                        assistant_user_id INTEGER NOT NULL,
                        activity_date DATE NOT NULL,
                        activity_time TIME NOT NULL,
                        activity_title TEXT NULL,
                        activity_notes TEXT NOT NULL,
                        service_id INTEGER NULL,
                        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
                    )
                ");
            } catch (\Throwable $e2) {}
        }
    }

    /**
     * Get appointments for assistant triage on a specific date.
     */
    public static function getAssistantQueueAppointments(?string $date = null): array
    {
        self::ensureTableSchema();
        $pdo = Database::getConnection();
        $targetDate = $date ?: date('Y-m-d');

        $stmt = $pdo->prepare("
            SELECT a.id, a.patient_id, a.appointment_date, a.start_time, a.end_time,
                   a.booking_code, a.appointment_status, a.complaint,
                   p.name AS patient_name, p.phone AS patient_phone, p.gender AS patient_gender,
                   p.birth_date AS patient_birth_date,
                   q.queue_number,
                   COALESCE(r.room_name, 'Bed 01') AS room_name,
                   COALESCE(r.room_code, 'BED-01') AS room_code,
                   ar.id AS assistant_record_id,
                   ar.systolic, ar.diastolic, ar.pulse_rate, ar.temperature, ar.spo2,
                   ar.prepared_modalities, ar.tasks_checklist, ar.created_at AS assistant_recorded_at,
                   u.name AS assistant_name,
                   (SELECT COUNT(*) FROM assistant_activity_logs aal WHERE aal.patient_id = a.patient_id AND aal.activity_date = a.appointment_date) AS activity_notes_count
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            LEFT JOIN assistant_medical_records ar ON ar.appointment_id = a.id
            LEFT JOIN users u ON ar.assistant_user_id = u.id
            WHERE a.appointment_date = ?
              AND a.appointment_status NOT IN ('cancelled', 'no_show')
            ORDER BY a.start_time ASC, q.queue_number ASC
        ");
        $stmt->execute([$targetDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch existing assistant record by appointment ID or patient ID.
     */
    public static function getRecordForAppointmentOrPatient(?int $appointmentId, int $patientId, ?string $date = null): ?array
    {
        self::ensureTableSchema();
        $pdo = Database::getConnection();

        if ($appointmentId && $appointmentId > 0) {
            $stmt = $pdo->prepare("
                SELECT ar.*, u.name AS assistant_name, u.email AS assistant_email
                FROM assistant_medical_records ar
                JOIN users u ON ar.assistant_user_id = u.id
                WHERE ar.appointment_id = ?
                ORDER BY ar.id DESC LIMIT 1
            ");
            $stmt->execute([$appointmentId]);
            $rec = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($rec) return $rec;
        }

        // Fallback by patient and date or latest
        if ($date) {
            $stmt = $pdo->prepare("
                SELECT ar.*, u.name AS assistant_name, u.email AS assistant_email
                FROM assistant_medical_records ar
                JOIN users u ON ar.assistant_user_id = u.id
                WHERE ar.patient_id = ? AND ar.record_date = ?
                ORDER BY ar.id DESC LIMIT 1
            ");
            $stmt->execute([$patientId, $date]);
            $rec = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($rec) return $rec;
        }

        $stmt = $pdo->prepare("
            SELECT ar.*, u.name AS assistant_name, u.email AS assistant_email
            FROM assistant_medical_records ar
            JOIN users u ON ar.assistant_user_id = u.id
            WHERE ar.patient_id = ?
            ORDER BY ar.record_date DESC, ar.id DESC LIMIT 1
        ");
        $stmt->execute([$patientId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Save or update an assistant medical record.
     */
    public static function saveRecord(array $data, int $assistantUserId): array
    {
        self::ensureTableSchema();
        $pdo = Database::getConnection();

        $patientId = (int) ($data['patient_id'] ?? 0);
        $appointmentId = !empty($data['appointment_id']) ? (int) $data['appointment_id'] : null;
        $recordDate = !empty($data['record_date']) ? $data['record_date'] : date('Y-m-d');

        if ($patientId <= 0) {
            return ['success' => false, 'error' => 'Data pasien wajib dipilih.'];
        }

        // Tensi Sistolik & Diastolik (nullable if skipped)
        $systolic = !empty($data['systolic']) ? (int) $data['systolic'] : null;
        $diastolic = !empty($data['diastolic']) ? (int) $data['diastolic'] : null;

        // Optional Vitals (Denyut Nadi, Suhu, SpO2 strictly optional)
        $pulseRate = !empty($data['pulse_rate']) ? (int) $data['pulse_rate'] : null;
        $temperature = !empty($data['temperature']) ? (float) $data['temperature'] : null;
        $spo2 = !empty($data['spo2']) ? (int) $data['spo2'] : null;
        $weightKg = !empty($data['weight_kg']) ? (float) $data['weight_kg'] : null;
        $heightCm = !empty($data['height_cm']) ? (float) $data['height_cm'] : null;

        $chiefComplaint = trim((string) ($data['chief_complaint'] ?? ''));
        $triageNotes = trim((string) ($data['triage_notes'] ?? ''));

        // Checklist of Tasks
        $tasks = $data['tasks_checklist'] ?? [];
        if (is_string($tasks)) {
            $tasks = json_decode($tasks, true) ?: [];
        }
        $tasksJson = json_encode(array_values(array_filter((array) $tasks)));

        // Prepared Modalities
        $modalities = $data['prepared_modalities'] ?? [];
        if (is_string($modalities)) {
            $modalities = json_decode($modalities, true) ?: [];
        }
        $modalitiesJson = json_encode(array_values(array_filter((array) $modalities)));

        $durationMinutes = !empty($data['duration_minutes']) ? max(1, (int) $data['duration_minutes']) : 10;
        $startTime = !empty($data['service_start_time']) ? $data['service_start_time'] : date('Y-m-d H:i:s', strtotime("-{$durationMinutes} minutes"));
        $endTime = !empty($data['service_end_time']) ? $data['service_end_time'] : date('Y-m-d H:i:s');

        // Check if updating existing record
        $existingId = 0;
        if (!empty($data['id'])) {
            $existingId = (int) $data['id'];
        } elseif ($appointmentId) {
            $stmtCheck = $pdo->prepare("SELECT id FROM assistant_medical_records WHERE appointment_id = ? LIMIT 1");
            $stmtCheck->execute([$appointmentId]);
            $existingId = (int) ($stmtCheck->fetchColumn() ?: 0);
        }

        if ($existingId > 0) {
            $stmt = $pdo->prepare("
                UPDATE assistant_medical_records SET
                    assistant_user_id = ?,
                    record_date = ?,
                    systolic = ?,
                    diastolic = ?,
                    pulse_rate = ?,
                    temperature = ?,
                    spo2 = ?,
                    weight_kg = ?,
                    height_cm = ?,
                    chief_complaint = ?,
                    triage_notes = ?,
                    prepared_modalities = ?,
                    tasks_checklist = ?,
                    service_start_time = ?,
                    service_end_time = ?,
                    duration_minutes = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([
                $assistantUserId, $recordDate,
                $systolic, $diastolic, $pulseRate, $temperature, $spo2,
                $weightKg, $heightCm,
                $chiefComplaint, $triageNotes,
                $modalitiesJson, $tasksJson,
                $startTime, $endTime, $durationMinutes,
                $existingId
            ]);
            $recordId = $existingId;
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO assistant_medical_records (
                    patient_id, appointment_id, assistant_user_id, record_date,
                    systolic, diastolic, pulse_rate, temperature, spo2,
                    weight_kg, height_cm, chief_complaint, triage_notes,
                    prepared_modalities, tasks_checklist,
                    service_start_time, service_end_time, duration_minutes,
                    created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?,
                    ?, ?, ?,
                    CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                )
            ");
            $stmt->execute([
                $patientId, $appointmentId, $assistantUserId, $recordDate,
                $systolic, $diastolic, $pulseRate, $temperature, $spo2,
                $weightKg, $heightCm, $chiefComplaint, $triageNotes,
                $modalitiesJson, $tasksJson,
                $startTime, $endTime, $durationMinutes
            ]);
            $recordId = (int) $pdo->lastInsertId();
        }

        return [
            'success'   => true,
            'record_id' => $recordId,
            'message'   => 'Data pemeriksaan awal & kesiapan alat berhasil disimpan.'
        ];
    }

    /**
     * Get KPI Summary Metrics for Admin Dashboard.
     */
    public static function getKpiSummary(string $startDate, string $endDate, ?int $assistantId = null): array
    {
        self::ensureTableSchema();
        $pdo = Database::getConnection();

        $params = [$startDate, $endDate, $startDate, $endDate];
        $assistantFilter = '';
        if ($assistantId && $assistantId > 0) {
            $assistantFilter = ' AND ar.assistant_user_id = ? ';
            $params[] = $assistantId;
        }

        // 1. Overall counts (counts either by service date or action creation date)
        $sql = "
            SELECT 
                COUNT(*) AS total_records,
                COUNT(DISTINCT ar.patient_id) AS total_patients,
                COUNT(CASE WHEN ar.systolic IS NOT NULL AND ar.diastolic IS NOT NULL THEN 1 END) AS count_with_bp,
                COUNT(CASE WHEN ar.systolic IS NOT NULL AND ar.systolic < 130 AND ar.diastolic < 85 THEN 1 END) AS count_bp_normal,
                COUNT(CASE WHEN ar.systolic >= 140 OR ar.diastolic >= 90 THEN 1 END) AS count_bp_hypertensive,
                AVG(ar.duration_minutes) AS avg_duration,
                COUNT(CASE WHEN ar.prepared_modalities IS NOT NULL AND ar.prepared_modalities != '[]' THEN 1 END) AS count_modalities_prepared
            FROM assistant_medical_records ar
            WHERE (ar.record_date BETWEEN ? AND ? OR DATE(ar.created_at) BETWEEN ? AND ?)
            {$assistantFilter}
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $totals = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $totalRecords = (int) ($totals['total_records'] ?? 0);
        $countWithBp = (int) ($totals['count_with_bp'] ?? 0);
        $bpCompliance = $totalRecords > 0 ? round(($countWithBp / $totalRecords) * 100, 1) : 0.0;

        // 2. Per-Assistant breakdown
        $breakdownParams = [$startDate, $endDate, $startDate, $endDate];
        $sqlBreakdown = "
            SELECT 
                u.id AS assistant_id,
                u.name AS assistant_name,
                u.email AS assistant_email,
                COUNT(ar.id) AS total_sessions,
                COUNT(DISTINCT ar.patient_id) AS unique_patients,
                COUNT(CASE WHEN ar.systolic IS NOT NULL THEN 1 END) AS bp_recorded_count,
                ROUND(AVG(COALESCE(ar.duration_minutes, 10)), 1) AS avg_duration_mins,
                MAX(ar.created_at) AS last_active_at
            FROM users u
            LEFT JOIN assistant_medical_records ar 
                   ON ar.assistant_user_id = u.id 
                  AND (ar.record_date BETWEEN ? AND ? OR DATE(ar.created_at) BETWEEN ? AND ?)
            WHERE u.role = 'asisten' AND u.deleted_at IS NULL
            GROUP BY u.id, u.name, u.email
            ORDER BY total_sessions DESC, u.name ASC
        ";
        $stmtB = $pdo->prepare($sqlBreakdown);
        $stmtB->execute($breakdownParams);
        $assistantRankings = $stmtB->fetchAll(PDO::FETCH_ASSOC);

        // 3. Modalities frequency count
        $stmtMod = $pdo->prepare("
            SELECT prepared_modalities 
            FROM assistant_medical_records ar
            WHERE (ar.record_date BETWEEN ? AND ? OR DATE(ar.created_at) BETWEEN ? AND ?)
              AND ar.prepared_modalities IS NOT NULL AND ar.prepared_modalities != '[]'
            {$assistantFilter}
        ");
        $stmtMod->execute($params);
        $modRows = $stmtMod->fetchAll(PDO::FETCH_COLUMN);
        $modalityStats = [];
        foreach ($modRows as $row) {
            $items = json_decode($row, true) ?: [];
            foreach ($items as $item) {
                $modalityStats[$item] = ($modalityStats[$item] ?? 0) + 1;
            }
        }
        arsort($modalityStats);

        return [
            'total_records'             => $totalRecords,
            'total_patients'            => (int) ($totals['total_patients'] ?? 0),
            'count_with_bp'             => $countWithBp,
            'bp_compliance_pct'         => $bpCompliance,
            'count_bp_normal'           => (int) ($totals['count_bp_normal'] ?? 0),
            'count_bp_hypertensive'     => (int) ($totals['count_bp_hypertensive'] ?? 0),
            'avg_duration_minutes'      => round((float) ($totals['avg_duration'] ?? 10), 1),
            'count_modalities_prepared' => (int) ($totals['count_modalities_prepared'] ?? 0),
            'assistant_rankings'        => $assistantRankings,
            'modality_stats'            => $modalityStats,
        ];
    }

    /**
     * Get Detailed Audit Logs of Assistant Activities.
     */
    public static function getKpiLogs(string $startDate, string $endDate, ?int $assistantId = null, int $limit = 50): array
    {
        self::ensureTableSchema();
        $pdo = Database::getConnection();

        $params = [$startDate, $endDate, $startDate, $endDate];
        $assistantFilter = '';
        if ($assistantId && $assistantId > 0) {
            $assistantFilter = ' AND ar.assistant_user_id = ? ';
            $params[] = $assistantId;
        }

        $stmt = $pdo->prepare("
            SELECT ar.*,
                   p.name AS patient_name, p.phone AS patient_phone, p.gender AS patient_gender,
                   u.name AS assistant_name,
                   q.queue_number,
                   COALESCE(r.room_name, 'Bed 01') AS room_name,
                   COALESCE(r.room_code, 'BED-01') AS room_code
            FROM assistant_medical_records ar
            JOIN patients p ON ar.patient_id = p.id
            JOIN users u ON ar.assistant_user_id = u.id
            LEFT JOIN appointments a ON ar.appointment_id = a.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE (ar.record_date BETWEEN ? AND ? OR DATE(ar.created_at) BETWEEN ? AND ?)
            {$assistantFilter}
            ORDER BY ar.record_date DESC, ar.created_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Add a quick activity note by an assistant for a patient.
     * Supports multiple assistants recording what they did for the same patient.
     */
    public static function addActivityLog(
        int $patientId,
        ?int $appointmentId,
        int $assistantUserId,
        string $notes,
        ?string $title = null,
        ?string $date = null,
        ?string $time = null,
        ?int $serviceId = null
    ): array {
        self::ensureTableSchema();
        $pdo = Database::getConnection();

        $patientId = (int) $patientId;
        $notes = trim($notes);
        if ($patientId <= 0 || $notes === '') {
            return ['success' => false, 'error' => 'Data pasien dan catatan kegiatan wajib diisi.'];
        }

        $date = $date ?: date('Y-m-d');
        $time = $time ?: date('H:i:s');
        $title = trim((string) ($title ?: 'Catatan Tindakan'));

        try {
            $stmt = $pdo->prepare("
                INSERT INTO assistant_activity_logs (
                    patient_id, appointment_id, assistant_user_id,
                    activity_date, activity_time, activity_title,
                    activity_notes, service_id, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([
                $patientId,
                $appointmentId ?: null,
                $assistantUserId,
                $date,
                $time,
                $title,
                $notes,
                $serviceId ?: null
            ]);

            return [
                'success' => true,
                'id' => (int) $pdo->lastInsertId(),
                'message' => 'Catatan tindakan asisten medis berhasil disimpan.'
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Gagal menyimpan catatan: ' . $e->getMessage()];
        }
    }

    /**
     * Get all assistant activity logs for a specific patient (optionally on a specific date).
     */
    public static function getActivityLogsForPatient(int $patientId, ?string $date = null): array
    {
        self::ensureTableSchema();
        $pdo = Database::getConnection();

        $sql = "
            SELECT aal.*,
                   u.name AS assistant_name,
                   u.email AS assistant_email,
                   cs.service_name, cs.price AS service_price
            FROM assistant_activity_logs aal
            JOIN users u ON aal.assistant_user_id = u.id
            LEFT JOIN clinic_services cs ON aal.service_id = cs.id
            WHERE aal.patient_id = ?
        ";
        $params = [$patientId];

        if ($date) {
            $sql .= " AND aal.activity_date = ? ";
            $params[] = $date;
        }

        $sql .= " ORDER BY aal.activity_date DESC, aal.activity_time DESC, aal.id DESC ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Delete an assistant activity note.
     */
    public static function deleteActivityLog(int $id, int $actorUserId, bool $isAdmin = false): bool
    {
        self::ensureTableSchema();
        $pdo = Database::getConnection();

        if ($isAdmin) {
            $stmt = $pdo->prepare("DELETE FROM assistant_activity_logs WHERE id = ?");
            return $stmt->execute([$id]);
        }

        $stmt = $pdo->prepare("DELETE FROM assistant_activity_logs WHERE id = ? AND assistant_user_id = ?");
        return $stmt->execute([$id, $actorUserId]);
    }

    /**
     * Get Complete Activity & Clinical History for an Assistant (or all assistants for admin).
     * Unifies assistant_activity_logs (treatment action notes) and any standalone assistant_medical_records.
     */
    public static function getAssistantActivityHistory(?int $assistantUserId = null, ?string $startDate = null, ?string $endDate = null, int $limit = 250): array
    {
        self::ensureTableSchema();
        $pdo = Database::getConnection();

        $params = [];
        $whereClauses = [];

        if ($assistantUserId && $assistantUserId > 0) {
            $whereClauses[] = "aal.assistant_user_id = ?";
            $params[] = $assistantUserId;
        }

        if (!empty($startDate) && !empty($endDate)) {
            $whereClauses[] = "(aal.activity_date BETWEEN ? AND ?)";
            $params[] = $startDate;
            $params[] = $endDate;
        } elseif (!empty($startDate)) {
            $whereClauses[] = "aal.activity_date >= ?";
            $params[] = $startDate;
        } elseif (!empty($endDate)) {
            $whereClauses[] = "aal.activity_date <= ?";
            $params[] = $endDate;
        }

        $whereSql = !empty($whereClauses) ? "WHERE " . implode(' AND ', $whereClauses) : "";

        $sql = "
            SELECT aal.id,
                   'activity' AS record_source,
                   aal.patient_id,
                   aal.appointment_id,
                   aal.assistant_user_id,
                   aal.activity_date,
                   aal.activity_time,
                   aal.activity_title,
                   aal.activity_notes,
                   aal.created_at,
                   p.name AS patient_name,
                   p.phone AS patient_phone,
                   p.nik AS patient_nik,
                   p.gender AS patient_gender,
                   u.name AS assistant_name,
                   u.role AS assistant_role,
                   a.booking_code,
                   q.queue_number,
                   COALESCE(r.room_name, 'Bed 01') AS room_name,
                   COALESCE(r.room_code, 'BED-01') AS room_code,
                   (SELECT CONCAT(ar.systolic, '/', ar.diastolic) 
                    FROM assistant_medical_records ar 
                    WHERE ar.patient_id = aal.patient_id 
                      AND (ar.record_date = aal.activity_date OR DATE(ar.created_at) = aal.activity_date) 
                    LIMIT 1) AS blood_pressure
            FROM assistant_activity_logs aal
            JOIN patients p ON aal.patient_id = p.id
            JOIN users u ON aal.assistant_user_id = u.id
            LEFT JOIN appointments a ON aal.appointment_id = a.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            {$whereSql}
            ORDER BY aal.activity_date DESC, aal.activity_time DESC, aal.id DESC
            LIMIT {$limit}
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $activityLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Standalone triage records from assistant_medical_records
        $triageParams = [];
        $triageWhere = [];
        if ($assistantUserId && $assistantUserId > 0) {
            $triageWhere[] = "ar.assistant_user_id = ?";
            $triageParams[] = $assistantUserId;
        }
        if (!empty($startDate) && !empty($endDate)) {
            $triageWhere[] = "(ar.record_date BETWEEN ? AND ? OR DATE(ar.created_at) BETWEEN ? AND ?)";
            $triageParams[] = $startDate;
            $triageParams[] = $endDate;
            $triageParams[] = $startDate;
            $triageParams[] = $endDate;
        } elseif (!empty($startDate)) {
            $triageWhere[] = "(ar.record_date >= ? OR DATE(ar.created_at) >= ?)";
            $triageParams[] = $startDate;
            $triageParams[] = $startDate;
        } elseif (!empty($endDate)) {
            $triageWhere[] = "(ar.record_date <= ? OR DATE(ar.created_at) <= ?)";
            $triageParams[] = $endDate;
            $triageParams[] = $endDate;
        }

        $triageWhereSql = !empty($triageWhere) ? "WHERE " . implode(' AND ', $triageWhere) : "";

        $sqlTriage = "
            SELECT ar.id,
                   'triage' AS record_source,
                   ar.patient_id,
                   ar.appointment_id,
                   ar.assistant_user_id,
                   ar.record_date AS activity_date,
                   TIME(ar.created_at) AS activity_time,
                   'Pemeriksaan Tanda Vital & Triage' AS activity_title,
                   CONCAT_WS(' | ', 
                       CASE WHEN ar.systolic IS NOT NULL AND ar.diastolic IS NOT NULL THEN CONCAT('Tensi: ', ar.systolic, '/', ar.diastolic, ' mmHg') END,
                       CASE WHEN ar.pulse_rate IS NOT NULL THEN CONCAT('Nadi: ', ar.pulse_rate, ' bpm') END,
                       CASE WHEN ar.temperature IS NOT NULL THEN CONCAT('Suhu: ', ar.temperature, '°C') END,
                       NULLIF(ar.chief_complaint, ''),
                       NULLIF(ar.triage_notes, '')
                   ) AS activity_notes,
                   ar.created_at,
                   p.name AS patient_name,
                   p.phone AS patient_phone,
                   p.nik AS patient_nik,
                   p.gender AS patient_gender,
                   u.name AS assistant_name,
                   u.role AS assistant_role,
                   a.booking_code,
                   q.queue_number,
                   COALESCE(r.room_name, 'Bed 01') AS room_name,
                   COALESCE(r.room_code, 'BED-01') AS room_code,
                   CONCAT(ar.systolic, '/', ar.diastolic) AS blood_pressure
            FROM assistant_medical_records ar
            JOIN patients p ON ar.patient_id = p.id
            JOIN users u ON ar.assistant_user_id = u.id
            LEFT JOIN appointments a ON ar.appointment_id = a.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            {$triageWhereSql}
            ORDER BY ar.record_date DESC, ar.created_at DESC
            LIMIT 50
        ";

        $stmtTriage = $pdo->prepare($sqlTriage);
        $stmtTriage->execute($triageParams);
        $triageLogs = $stmtTriage->fetchAll(PDO::FETCH_ASSOC);

        $allLogs = array_merge($activityLogs, $triageLogs);
        usort($allLogs, function ($a, $b) {
            $cmpDate = strcmp($b['activity_date'], $a['activity_date']);
            if ($cmpDate !== 0) return $cmpDate;
            $tA = $a['activity_time'] ?? '00:00:00';
            $tB = $b['activity_time'] ?? '00:00:00';
            return strcmp($tB, $tA);
        });

        return array_slice($allLogs, 0, $limit);
    }

    /**
     * Get unified treatment summary for a patient today (Dokter, Fisio, Asisten).
     * Used by Cashier (E-Nota) and Receptionist to easily see all performed treatments.
     */
    public static function getTodayPatientTreatmentsSummary(int $patientId, ?string $date = null): array
    {
        self::ensureTableSchema();
        $pdo = Database::getConnection();
        $targetDate = $date ?: date('Y-m-d');

        // 1. Doctor (Acupuncture) record: Check today first, fallback to latest
        $stmtDoc = $pdo->prepare("
            SELECT ar.*, u.name AS doctor_name
            FROM acupuncture_medical_records ar
            JOIN users u ON ar.doctor_user_id = u.id
            WHERE ar.patient_id = ? AND ar.visit_date = ?
            ORDER BY ar.id DESC LIMIT 1
        ");
        $stmtDoc->execute([$patientId, $targetDate]);
        $doctorRecord = $stmtDoc->fetch(PDO::FETCH_ASSOC) ?: null;
        $isDoctorToday = ($doctorRecord !== null);
        $isDoctorLatest = false;

        if (!$doctorRecord) {
            $stmtDocLatest = $pdo->prepare("
                SELECT ar.*, u.name AS doctor_name
                FROM acupuncture_medical_records ar
                JOIN users u ON ar.doctor_user_id = u.id
                WHERE ar.patient_id = ?
                ORDER BY ar.visit_date DESC, ar.id DESC LIMIT 1
            ");
            $stmtDocLatest->execute([$patientId]);
            $doctorRecord = $stmtDocLatest->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($doctorRecord) {
                $isDoctorLatest = true;
            }
        }

        $stmtDocCount = $pdo->prepare("SELECT COUNT(*) FROM acupuncture_medical_records WHERE patient_id = ?");
        $stmtDocCount->execute([$patientId]);
        $doctorTotalVisits = (int) $stmtDocCount->fetchColumn();

        // 2. Physio record: Check today first, fallback to latest
        $stmtPhysio = $pdo->prepare("
            SELECT pr.*, u.name AS physio_name
            FROM physiotherapy_medical_records pr
            JOIN users u ON pr.physio_user_id = u.id
            WHERE pr.patient_id = ? AND pr.session_date = ?
            ORDER BY pr.id DESC LIMIT 1
        ");
        $stmtPhysio->execute([$patientId, $targetDate]);
        $physioRecord = $stmtPhysio->fetch(PDO::FETCH_ASSOC) ?: null;
        $isPhysioToday = ($physioRecord !== null);
        $isPhysioLatest = false;

        if (!$physioRecord) {
            $stmtPhysioLatest = $pdo->prepare("
                SELECT pr.*, u.name AS physio_name
                FROM physiotherapy_medical_records pr
                JOIN users u ON pr.physio_user_id = u.id
                WHERE pr.patient_id = ?
                ORDER BY pr.session_date DESC, pr.id DESC LIMIT 1
            ");
            $stmtPhysioLatest->execute([$patientId]);
            $physioRecord = $stmtPhysioLatest->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($physioRecord) {
                $isPhysioLatest = true;
            }
        }

        $stmtPhysioCount = $pdo->prepare("SELECT COUNT(*) FROM physiotherapy_medical_records WHERE patient_id = ?");
        $stmtPhysioCount->execute([$patientId]);
        $physioTotalSessions = (int) $stmtPhysioCount->fetchColumn();

        // 3. Assistant triage / vital record: Check today first, fallback to latest
        $stmtAsst = $pdo->prepare("
            SELECT ar.*, u.name AS assistant_name
            FROM assistant_medical_records ar
            JOIN users u ON ar.assistant_user_id = u.id
            WHERE ar.patient_id = ? AND ar.record_date = ?
            ORDER BY ar.id DESC LIMIT 1
        ");
        $stmtAsst->execute([$patientId, $targetDate]);
        $assistantRecord = $stmtAsst->fetch(PDO::FETCH_ASSOC) ?: null;
        $isAssistantToday = ($assistantRecord !== null);
        $isAssistantLatest = false;

        if (!$assistantRecord) {
            $stmtAsstLatest = $pdo->prepare("
                SELECT ar.*, u.name AS assistant_name
                FROM assistant_medical_records ar
                JOIN users u ON ar.assistant_user_id = u.id
                WHERE ar.patient_id = ?
                ORDER BY ar.record_date DESC, ar.id DESC LIMIT 1
            ");
            $stmtAsstLatest->execute([$patientId]);
            $assistantRecord = $stmtAsstLatest->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($assistantRecord) {
                $isAssistantLatest = true;
            }
        }

        // 4. Assistant activity notes stream: Check today first, fallback to latest activity date
        $assistantLogs = self::getActivityLogsForPatient($patientId, $targetDate);
        $isAssistantLogsToday = !empty($assistantLogs);
        $isAssistantLogsLatest = false;
        $assistantLogsDate = !empty($assistantLogs) ? $targetDate : null;

        if (empty($assistantLogs)) {
            $stmtLatestLogDate = $pdo->prepare("
                SELECT activity_date 
                FROM assistant_activity_logs 
                WHERE patient_id = ? 
                ORDER BY activity_date DESC, id DESC LIMIT 1
            ");
            $stmtLatestLogDate->execute([$patientId]);
            $latestLogDate = $stmtLatestLogDate->fetchColumn();
            if ($latestLogDate) {
                $assistantLogs = self::getActivityLogsForPatient($patientId, (string) $latestLogDate);
                $isAssistantLogsLatest = true;
                $assistantLogsDate = (string) $latestLogDate;
            }
        }

        $stmtLogsCount = $pdo->prepare("SELECT COUNT(*) FROM assistant_activity_logs WHERE patient_id = ?");
        $stmtLogsCount->execute([$patientId]);
        $assistantTotalLogs = (int) $stmtLogsCount->fetchColumn();

        $hasTreatments = ($doctorRecord !== null) || ($physioRecord !== null) || (!empty($assistantLogs)) || ($assistantRecord !== null);
        $hasTodayTreatments = ($isDoctorToday && $doctorRecord !== null) 
                           || ($isPhysioToday && $physioRecord !== null) 
                           || ($isAssistantLogsToday && !empty($assistantLogs)) 
                           || ($isAssistantToday && $assistantRecord !== null);

        return [
            'has_treatments'             => $hasTreatments,
            'has_today_treatments'       => $hasTodayTreatments,
            'date'                       => $targetDate,
            'doctor_record'              => $doctorRecord,
            'is_doctor_today'            => $isDoctorToday,
            'is_doctor_latest'           => $isDoctorLatest,
            'doctor_total_visits'        => $doctorTotalVisits,
            'physio_record'              => $physioRecord,
            'is_physio_today'            => $isPhysioToday,
            'is_physio_latest'           => $isPhysioLatest,
            'physio_total_sessions'      => $physioTotalSessions,
            'assistant_record'           => $assistantRecord,
            'is_assistant_today'         => $isAssistantToday,
            'is_assistant_latest'        => $isAssistantLatest,
            'assistant_logs'             => $assistantLogs,
            'is_assistant_logs_today'    => $isAssistantLogsToday,
            'is_assistant_logs_latest'   => $isAssistantLogsLatest,
            'assistant_logs_date'        => $assistantLogsDate,
            'assistant_total_logs'       => $assistantTotalLogs,
        ];
    }
}
