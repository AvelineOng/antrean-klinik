<?php
namespace App\Services;

use App\Config\Database;
use PDO;

/**
 * Shared clinical record management service for Dokter (Acupuncture Records)
 * and Fisioterapis (Physiotherapy Progress Records).
 */
class MedicalRecordService
{
    public const PROGRESS_LABELS = [
        'membaik_signifikan' => 'Membaik Signifikan',
        'ada_progres'        => 'Ada Progres Positif',
        'stabil'             => 'Kondisi Stabil',
        'perlu_evaluasi'     => 'Perlu Evaluasi Ulang Dokter',
    ];

    public const ACUPUNCTURE_MODALITIES = [
        'Jarum Filiform Steril',
        'Electro-Acupuncture',
        'Moksibusi (Moxa)',
        'Lampu TDP / Infrared',
        'Bekam / Cupping',
        'Akupunktur Telinga (Auricular)',
    ];

    public const PHYSIO_MODALITIES = [
        'Ultrasound',
        'Laser',
        'TENS',
        'NMES',
        'Traksi',
        'Latihan (Fisio)',
    ];

    /**
     * List all patients with clinical visit counts & optional search / filled-status filter.
     */
    public static function getPatientDirectory(string $search = '', string $rmStatus = 'all', string $mode = 'dokter'): array
    {
        $pdo = Database::getConnection();
        $sql = "
            SELECT p.*,
                   (SELECT COUNT(*) FROM acupuncture_medical_records a WHERE a.patient_id = p.id) AS acup_count,
                   (SELECT COUNT(*) FROM physiotherapy_medical_records f WHERE f.patient_id = p.id) AS physio_count,
                   (SELECT COUNT(*) FROM assistant_activity_logs al WHERE al.patient_id = p.id) AS asst_count,
                   (SELECT MAX(visit_date) FROM acupuncture_medical_records a WHERE a.patient_id = p.id) AS last_acup_date,
                   (SELECT MAX(session_date) FROM physiotherapy_medical_records f WHERE f.patient_id = p.id) AS last_physio_date,
                   (SELECT MAX(activity_date) FROM assistant_activity_logs al WHERE al.patient_id = p.id) AS last_asst_date
            FROM patients p
            WHERE 1 = 1
        ";
        $params = [];

        if (trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $sql .= " AND (p.name LIKE ? OR p.phone LIKE ? OR COALESCE(p.nik, '') LIKE ?)";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if ($rmStatus === 'filled' || $rmStatus === 'unfilled') {
            if ($mode === 'asisten') {
                $subCondition = "EXISTS (SELECT 1 FROM assistant_activity_logs r WHERE r.patient_id = p.id)";
            } elseif ($mode === 'fisio') {
                $subCondition = "EXISTS (SELECT 1 FROM physiotherapy_medical_records r WHERE r.patient_id = p.id)";
            } elseif ($mode === 'treatments' || $mode === 'all') {
                $subCondition = "(EXISTS (SELECT 1 FROM acupuncture_medical_records r WHERE r.patient_id = p.id) OR EXISTS (SELECT 1 FROM physiotherapy_medical_records r WHERE r.patient_id = p.id) OR EXISTS (SELECT 1 FROM assistant_activity_logs r WHERE r.patient_id = p.id))";
            } else {
                $subCondition = "EXISTS (SELECT 1 FROM acupuncture_medical_records r WHERE r.patient_id = p.id)";
            }
            if ($rmStatus === 'filled') {
                $sql .= " AND ({$subCondition})";
            } else {
                $sql .= " AND NOT ({$subCondition})";
            }
        }

        $sql .= " ORDER BY p.name ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Return total vs filled vs unfilled patient counts for the clinical directory header.
     */
    public static function getPatientRecordCountsSummary(string $mode = 'dokter'): array
    {
        $pdo = Database::getConnection();
        if ($mode === 'asisten') {
            $condition = "EXISTS (SELECT 1 FROM assistant_activity_logs r WHERE r.patient_id = p.id)";
        } elseif ($mode === 'fisio') {
            $condition = "EXISTS (SELECT 1 FROM physiotherapy_medical_records r WHERE r.patient_id = p.id)";
        } elseif ($mode === 'treatments' || $mode === 'all') {
            $condition = "(EXISTS (SELECT 1 FROM acupuncture_medical_records r WHERE r.patient_id = p.id) OR EXISTS (SELECT 1 FROM physiotherapy_medical_records r WHERE r.patient_id = p.id) OR EXISTS (SELECT 1 FROM assistant_activity_logs r WHERE r.patient_id = p.id))";
        } else {
            $condition = "EXISTS (SELECT 1 FROM acupuncture_medical_records r WHERE r.patient_id = p.id)";
        }
        $row = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN {$condition} THEN 1 ELSE 0 END) AS filled
            FROM patients p
        ")->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'filled' => 0];

        $total = (int) ($row['total'] ?? 0);
        $filled = (int) ($row['filled'] ?? 0);
        return [
            'total' => $total,
            'filled' => $filled,
            'unfilled' => max(0, $total - $filled),
        ];
    }

    /**
     * List active/recent queue appointments for a given date with medical record completion flags.
     */
    public static function getQueueAppointmentsForDate(?string $date = null): array
    {
        $pdo = Database::getConnection();
        $targetDate = $date ?: date('Y-m-d');
        $stmt = $pdo->prepare("
            SELECT a.id, a.patient_id, a.appointment_date, a.start_time, a.end_time,
                   a.booking_code, a.appointment_status, a.complaint,
                   p.name AS patient_name, p.phone AS patient_phone, p.gender AS patient_gender,
                   q.queue_number,
                   (SELECT COUNT(*) FROM acupuncture_medical_records ar
                    WHERE ar.appointment_id = a.id
                       OR (ar.appointment_id IS NULL AND ar.patient_id = a.patient_id AND ar.visit_date = a.appointment_date)
                   ) AS acup_recorded,
                   (SELECT COUNT(*) FROM physiotherapy_medical_records pr
                    WHERE pr.appointment_id = a.id
                       OR (pr.appointment_id IS NULL AND pr.patient_id = a.patient_id AND pr.session_date = a.appointment_date)
                   ) AS physio_recorded,
                   (SELECT COUNT(*) FROM assistant_activity_logs aal
                    WHERE aal.appointment_id = a.id
                       OR (aal.appointment_id IS NULL AND aal.patient_id = a.patient_id AND aal.activity_date = a.appointment_date)
                   ) AS asst_recorded,
                   (SELECT COUNT(*) FROM acupuncture_medical_records ar2 WHERE ar2.patient_id = a.patient_id) AS patient_acup_total,
                   (SELECT COUNT(*) FROM physiotherapy_medical_records pr2 WHERE pr2.patient_id = a.patient_id) AS patient_physio_total,
                   (SELECT COUNT(*) FROM assistant_activity_logs aal2 WHERE aal2.patient_id = a.patient_id) AS patient_asst_total
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.appointment_date = ?
              AND a.appointment_status NOT IN ('cancelled', 'no_show')
            ORDER BY a.start_time ASC
        ");
        $stmt->execute([$targetDate]);
        return $stmt->fetchAll();
    }

    /**
     * Fetch full patient details + both Acupuncture & Physiotherapy clinical timelines.
     */
    public static function getPatientClinicalProfile(int $patientId): ?array
    {
        if ($patientId <= 0) {
            return null;
        }

        $pdo = Database::getConnection();
        $stmtP = $pdo->prepare("SELECT * FROM patients WHERE id = ? LIMIT 1");
        $stmtP->execute([$patientId]);
        $patient = $stmtP->fetch();

        if (!$patient) {
            return null;
        }

        $stmtAcup = $pdo->prepare("
            SELECT ar.*, u.name AS doctor_name, a.booking_code, a.start_time
            FROM acupuncture_medical_records ar
            JOIN users u ON ar.doctor_user_id = u.id
            LEFT JOIN appointments a ON ar.appointment_id = a.id
            WHERE ar.patient_id = ?
            ORDER BY ar.visit_date DESC, ar.id DESC
        ");
        $stmtAcup->execute([$patientId]);
        $acupRecords = $stmtAcup->fetchAll();

        $stmtPhysio = $pdo->prepare("
            SELECT pr.*, u.name AS physio_name, a.booking_code,
                   ar.visit_date AS linked_acup_date, ar.acupuncture_points AS linked_acup_points
            FROM physiotherapy_medical_records pr
            JOIN users u ON pr.physio_user_id = u.id
            LEFT JOIN appointments a ON pr.appointment_id = a.id
            LEFT JOIN acupuncture_medical_records ar ON pr.acupuncture_record_id = ar.id
            WHERE pr.patient_id = ?
            ORDER BY pr.session_date DESC, pr.session_number DESC, pr.id DESC
        ");
        $stmtPhysio->execute([$patientId]);
        $physioRecords = $stmtPhysio->fetchAll();

        $stmtAppts = $pdo->prepare("
            SELECT a.id, a.appointment_date, a.start_time, a.booking_code, a.appointment_status, a.complaint
            FROM appointments a
            WHERE a.patient_id = ? AND a.appointment_status NOT IN ('cancelled', 'no_show')
            ORDER BY a.appointment_date DESC, a.start_time DESC
            LIMIT 10
        ");
        $stmtAppts->execute([$patientId]);
        $recentAppointments = $stmtAppts->fetchAll();

        return [
            'patient' => $patient,
            'acupuncture_records' => $acupRecords,
            'physiotherapy_records' => $physioRecords,
            'recent_appointments' => $recentAppointments,
            'next_physio_session' => count($physioRecords) + 1,
        ];
    }

    /**
     * Save (create or update) an Acupuncture medical record written by Dokter.
     */
    public static function saveAcupunctureRecord(int $doctorUserId, array $input): array
    {
        $pdo = Database::getConnection();

        $recordId = (int) ($input['record_id'] ?? 0);
        $patientId = (int) ($input['patient_id'] ?? 0);
        $doctorUserId = !empty($input['doctor_user_id']) ? (int) $input['doctor_user_id'] : $doctorUserId;
        $appointmentId = !empty($input['appointment_id']) ? (int) $input['appointment_id'] : null;
        $visitDate = trim((string) ($input['visit_date'] ?? date('Y-m-d')));
        $chiefComplaint = trim((string) ($input['chief_complaint'] ?? ''));
        $tcmDiagnosis = trim((string) ($input['tcm_diagnosis'] ?? ''));
        $acupuncturePoints = trim((string) ($input['acupuncture_points'] ?? ''));
        $actionsPerformed = trim((string) ($input['actions_performed'] ?? ''));
        $duration = max(10, min(180, (int) ($input['session_duration_minutes'] ?? 60)));
        $patientResponse = trim((string) ($input['patient_response'] ?? ''));
        $followUpPlan = trim((string) ($input['follow_up_plan'] ?? ''));
        $needsPhysio = !empty($input['needs_physiotherapy']) ? 1 : 0;

        $rawModalities = $input['modalities'] ?? [];
        if (is_array($rawModalities)) {
            $modalitiesList = array_values(array_filter(array_map('trim', $rawModalities), fn($m) => $m !== ''));
            $modalitiesStr = implode(', ', $modalitiesList);
        } else {
            $modalitiesStr = trim((string) $rawModalities);
        }

        if ($patientId <= 0 || $chiefComplaint === '' || $acupuncturePoints === '' || $actionsPerformed === '') {
            return [
                'success' => false,
                'error' => 'Pasien, keluhan utama, titik akupunktur, dan tindakan yang dilakukan wajib diisi.'
            ];
        }

        return Database::transaction(function (PDO $tx) use (
            $recordId, $patientId, $appointmentId, $doctorUserId, $visitDate,
            $chiefComplaint, $tcmDiagnosis, $acupuncturePoints, $actionsPerformed,
            $modalitiesStr, $duration, $patientResponse, $followUpPlan, $needsPhysio, $input
        ) {
            if ($recordId > 0) {
                $stmt = $tx->prepare("
                    UPDATE acupuncture_medical_records
                    SET appointment_id = ?, visit_date = ?, chief_complaint = ?, tcm_diagnosis = ?,
                        acupuncture_points = ?, actions_performed = ?, modalities = ?,
                        session_duration_minutes = ?, patient_response = ?, follow_up_plan = ?,
                        needs_physiotherapy = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND patient_id = ?
                ");
                $stmt->execute([
                    $appointmentId, $visitDate, $chiefComplaint, $tcmDiagnosis ?: null,
                    $acupuncturePoints, $actionsPerformed, $modalitiesStr ?: null,
                    $duration, $patientResponse ?: null, $followUpPlan ?: null,
                    $needsPhysio, $recordId, $patientId
                ]);
                $savedId = $recordId;
                $actionName = 'ACUPUNCTURE_RECORD_UPDATED';
            } else {
                $stmt = $tx->prepare("
                    INSERT INTO acupuncture_medical_records (
                        patient_id, appointment_id, doctor_user_id, visit_date,
                        chief_complaint, tcm_diagnosis, acupuncture_points, actions_performed,
                        modalities, session_duration_minutes, patient_response, follow_up_plan,
                        needs_physiotherapy, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ");
                $stmt->execute([
                    $patientId, $appointmentId, $doctorUserId, $visitDate,
                    $chiefComplaint, $tcmDiagnosis ?: null, $acupuncturePoints, $actionsPerformed,
                    $modalitiesStr ?: null, $duration, $patientResponse ?: null, $followUpPlan ?: null,
                    $needsPhysio
                ]);
                $savedId = (int) $tx->lastInsertId();
                $actionName = 'ACUPUNCTURE_RECORD_CREATED';
            }

            if ($appointmentId) {
                $tx->prepare("UPDATE appointments SET appointment_status = 'completed', updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                   ->execute([$appointmentId]);
                $tx->prepare("UPDATE queues SET status = 'completed', completed_at = COALESCE(completed_at, CURRENT_TIMESTAMP), updated_at = CURRENT_TIMESTAMP WHERE appointment_id = ?")
                   ->execute([$appointmentId]);
            }

            self::logAudit($tx, $doctorUserId, $actionName, 'acupuncture_medical_records', $savedId, [
                'patient_id' => $patientId,
                'visit_date' => $visitDate,
                'acupuncture_points' => $acupuncturePoints,
            ]);

            return [
                'success' => true,
                'id' => $savedId,
                'message' => $recordId > 0
                    ? 'Rekam medik akupunktur berhasil diperbarui.'
                    : 'Rekam medik tindakan akupunktur berhasil disimpan.'
            ];
        });
    }

    /**
     * Save (create or update) a Physiotherapy progress medical record written by Fisio.
     */
    public static function savePhysiotherapyRecord(int $physioUserId, array $input): array
    {
        $pdo = Database::getConnection();

        $recordId = (int) ($input['record_id'] ?? 0);
        $patientId = (int) ($input['patient_id'] ?? 0);
        $physioUserId = !empty($input['physio_user_id']) ? (int) $input['physio_user_id'] : $physioUserId;
        $appointmentId = !empty($input['appointment_id']) ? (int) $input['appointment_id'] : null;
        $acupunctureRecordId = !empty($input['acupuncture_record_id']) ? (int) $input['acupuncture_record_id'] : null;
        $sessionDate = trim((string) ($input['session_date'] ?? date('Y-m-d')));
        $sessionNumber = max(1, (int) ($input['session_number'] ?? 1));

        $painBefore = self::clampPainScore($input['pain_score_before'] ?? null);
        $painAfter = self::clampPainScore($input['pain_score_after'] ?? null);
        $romNotes = trim((string) ($input['rom_mmt_notes'] ?? ''));

        $rawTherapies = $input['therapy_modalities'] ?? [];
        $therapyDetail = trim((string) ($input['therapy_given'] ?? ''));
        if (is_array($rawTherapies) && !empty($rawTherapies)) {
            $chosen = implode(', ', array_filter(array_map('trim', $rawTherapies)));
            $therapyGiven = $therapyDetail !== '' ? "{$chosen} — {$therapyDetail}" : $chosen;
        } else {
            $therapyGiven = $therapyDetail;
        }

        $progressStatus = trim((string) ($input['progress_status'] ?? 'ada_progres'));
        if (!array_key_exists($progressStatus, self::PROGRESS_LABELS)) {
            $progressStatus = 'ada_progres';
        }

        $progressNotes = trim((string) ($input['progress_notes'] ?? ''));
        $homeExercise = trim((string) ($input['home_exercise_program'] ?? ''));
        $nextControlDate = trim((string) ($input['next_control_date'] ?? ''));

        if ($patientId <= 0 || $therapyGiven === '' || $progressNotes === '') {
            return [
                'success' => false,
                'error' => 'Pasien, tindakan fisioterapi, dan catatan perkembangan pasien wajib diisi.'
            ];
        }

        return Database::transaction(function (PDO $tx) use (
            $recordId, $patientId, $appointmentId, $acupunctureRecordId, $physioUserId,
            $sessionDate, $sessionNumber, $painBefore, $painAfter, $romNotes,
            $therapyGiven, $progressStatus, $progressNotes, $homeExercise, $nextControlDate
        ) {
            if ($recordId > 0) {
                $stmt = $tx->prepare("
                    UPDATE physiotherapy_medical_records
                    SET appointment_id = ?, acupuncture_record_id = ?, physio_user_id = ?, session_date = ?, session_number = ?,
                        pain_score_before = ?, pain_score_after = ?, rom_mmt_notes = ?,
                        therapy_given = ?, progress_status = ?, progress_notes = ?,
                        home_exercise_program = ?, next_control_date = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND patient_id = ?
                ");
                $stmt->execute([
                    $appointmentId, $acupunctureRecordId, $physioUserId, $sessionDate, $sessionNumber,
                    $painBefore, $painAfter, $romNotes ?: null,
                    $therapyGiven, $progressStatus, $progressNotes,
                    $homeExercise ?: null, $nextControlDate ?: null, $recordId, $patientId
                ]);
                $savedId = $recordId;
                $actionName = 'PHYSIO_RECORD_UPDATED';
            } else {
                $stmt = $tx->prepare("
                    INSERT INTO physiotherapy_medical_records (
                        patient_id, appointment_id, acupuncture_record_id, physio_user_id,
                        session_date, session_number, pain_score_before, pain_score_after,
                        rom_mmt_notes, therapy_given, progress_status, progress_notes,
                        home_exercise_program, next_control_date, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ");
                $stmt->execute([
                    $patientId, $appointmentId, $acupunctureRecordId, $physioUserId,
                    $sessionDate, $sessionNumber, $painBefore, $painAfter,
                    $romNotes ?: null, $therapyGiven, $progressStatus, $progressNotes,
                    $homeExercise ?: null, $nextControlDate ?: null
                ]);
                $savedId = (int) $tx->lastInsertId();
                $actionName = 'PHYSIO_RECORD_CREATED';
            }

            self::logAudit($tx, $physioUserId, $actionName, 'physiotherapy_medical_records', $savedId, [
                'patient_id' => $patientId,
                'session_date' => $sessionDate,
                'progress_status' => $progressStatus,
                'pain_score_before' => $painBefore,
                'pain_score_after' => $painAfter,
            ]);

            return [
                'success' => true,
                'id' => $savedId,
                'message' => $recordId > 0
                    ? 'Rekam medik perkembangan fisioterapi berhasil diperbarui.'
                    : 'Rekam medik kontrol perkembangan fisioterapi berhasil disimpan.'
            ];
        });
    }

    public static function deleteAcupunctureRecord(int $id, int $actorUserId): bool
    {
        return self::deleteClinicalRecord('acupuncture_medical_records', $id, $actorUserId, 'ACUPUNCTURE_RECORD_DELETED');
    }

    public static function deletePhysiotherapyRecord(int $id, int $actorUserId): bool
    {
        return self::deleteClinicalRecord('physiotherapy_medical_records', $id, $actorUserId, 'PHYSIO_RECORD_DELETED');
    }

    private static function deleteClinicalRecord(string $table, int $id, int $actorUserId, string $auditAction): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, patient_id FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }

        $pdo->prepare("DELETE FROM {$table} WHERE id = ?")->execute([$id]);
        self::logAudit($pdo, $actorUserId, $auditAction, $table, $id, ['patient_id' => $row['patient_id']]);
        return true;
    }

    private static function clampPainScore(mixed $val): ?int
    {
        if ($val === null || $val === '') {
            return null;
        }
        return max(0, min(10, (int) $val));
    }

    private static function logAudit(PDO $pdo, int $userId, string $action, string $entityType, int $entityId, array $payload): void
    {
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_values, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([
            $userId,
            $action,
            $entityType,
            $entityId,
            json_encode($payload, JSON_UNESCAPED_UNICODE),
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'CLI'), 0, 250)
        ]);
    }
}

