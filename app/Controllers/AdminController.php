<?php
namespace App\Controllers;

use App\Config\App;
use App\Config\Database;
use App\Models\Setting;
use App\Services\AuthService;
use App\Services\MedicalRecordService;
use App\Services\SingleTherapistSchedulingService;
use App\Services\WhatsAppCloudApiService;
use App\Services\AppointmentReminderService;
use App\Services\AssistantService;
use PDO;

class AdminController
{
    public function dashboard(): void
    {
        AuthService::requireRole('admin');
        $selectedDate = $_GET['date'] ?? date('Y-m-d');
        $pdo = Database::getConnection();

        // Ensure 1 bed 1 orang on this date (no duplicate bed assignments in the same slot)
        SingleTherapistSchedulingService::ensureUniqueBedAssignments($selectedDate);

        $slots = SingleTherapistSchedulingService::getSlotsForDate($selectedDate);
        $therapist = SingleTherapistSchedulingService::getActiveTherapist($selectedDate);

        // 1. Filtered Appointments Query
        $filterSource = $_GET['source'] ?? '';
        $filterStatus = $_GET['status'] ?? '';

        $sql = "
            SELECT a.*, p.name as patient_name, p.phone as patient_phone, p.gender as patient_gender,
                   t.name as therapist_name, COALESCE(r.room_name, 'Bed 01') as room_name, COALESCE(r.room_code, 'BED-01') as room_code,
                   q.queue_number, q.status as queue_status
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.appointment_date = ?
        ";
        $params = [$selectedDate];

        if (!empty($filterSource)) {
            $sql .= " AND a.registration_source = ?";
            $params[] = $filterSource;
        }
        if (!empty($filterStatus)) {
            $sql .= " AND a.appointment_status = ?";
            $params[] = $filterStatus;
        }
        $sql .= " ORDER BY a.start_time ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $appointments = $stmt->fetchAll();

        // 2. Summary Statistics for Today
        $stmtStats = $pdo->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN registration_source = 'website' THEN 1 ELSE 0 END) as website_count,
                SUM(CASE WHEN registration_source = 'whatsapp' THEN 1 ELSE 0 END) as whatsapp_count,
                SUM(CASE WHEN registration_source = 'walk_in' THEN 1 ELSE 0 END) as walkin_count,
                SUM(CASE WHEN appointment_status IN ('booked', 'checked_in', 'waiting') THEN 1 ELSE 0 END) as waiting_count,
                SUM(CASE WHEN appointment_status IN ('called', 'in_progress') THEN 1 ELSE 0 END) as in_progress_count,
                SUM(CASE WHEN appointment_status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN appointment_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count
            FROM appointments
            WHERE appointment_date = ?
        ");
        $stmtStats->execute([$selectedDate]);
        $stats = $stmtStats->fetch() ?: [
            'total' => 0, 'website_count' => 0, 'whatsapp_count' => 0, 'walkin_count' => 0,
            'waiting_count' => 0, 'in_progress_count' => 0, 'completed_count' => 0, 'cancelled_count' => 0
        ];

        // Prev and Next dates
        $prevDate = date('Y-m-d', strtotime("$selectedDate -1 day"));
        $nextDate = date('Y-m-d', strtotime("$selectedDate +1 day"));
        $today = date('Y-m-d');

        // 3. Active WhatsApp Conversations & Handover Requests
        $stmtWa = $pdo->query("
            SELECT c.*, (SELECT message_body FROM whatsapp_messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) as last_message
            FROM whatsapp_conversations c 
            ORDER BY c.last_interaction_at DESC 
            LIMIT 10
        ");
        $waConversations = $stmtWa ? $stmtWa->fetchAll() : [];

        App::view('admin/dashboard', [
            'title' => 'Dashboard Admin & Kalender Terapis',
            'selectedDate' => $selectedDate,
            'formattedDate' => SingleTherapistSchedulingService::formatIndonesianDate($selectedDate),
            'prevDate' => $prevDate,
            'nextDate' => $nextDate,
            'today' => $today,
            'slots' => $slots,
            'therapist' => $therapist,
            'appointments' => $appointments,
            'stats' => $stats,
            'filterSource' => $filterSource,
            'filterStatus' => $filterStatus,
            'waConversations' => $waConversations
        ], 'admin');
    }

    public function scheduleSettings(): void
    {
        AuthService::requireRole('admin');
        SingleTherapistSchedulingService::ensureScheduleTherapistSchema();
        $pdo = Database::getConnection();
        $settings = Setting::getAll();
        $therapists = SingleTherapistSchedulingService::getAllTherapists(false);
        $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist();
        $dokterUsers = $pdo->query("SELECT id, name, email, role FROM users WHERE role IN ('dokter', 'fisio') ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
        $schedules = $pdo->query("
            SELECT cs.*, t.name AS therapist_name, t.title AS therapist_title
            FROM clinic_schedules cs
            LEFT JOIN therapists t ON cs.therapist_id = t.id
            ORDER BY CASE WHEN cs.day_of_week = 0 THEN 7 ELSE cs.day_of_week END ASC
        ")->fetchAll();
        $walkinSlots = json_decode(Setting::get('walkin_slots', '["14:00","15:00"]'), true) ?: ['14:00', '15:00'];

        App::view('admin/schedule_settings', [
            'title' => 'Pengaturan Jadwal, Interval & Dokter Penanggung Jawab',
            'settings' => $settings,
            'therapists' => $therapists,
            'activeTherapist' => $activeTherapist,
            'dokterUsers' => $dokterUsers,
            'schedules' => $schedules,
            'walkinSlots' => $walkinSlots
        ], 'admin');
    }

    public function saveScheduleSettings(): void
    {
        AuthService::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/admin/schedule-settings');
            return;
        }

        SingleTherapistSchedulingService::ensureScheduleTherapistSchema();
        $pdo = Database::getConnection();
        $section = trim($_POST['section'] ?? '');

        // 1. Section: Dokter / Asisten Penanggung Jawab Jadwal
        if ($section === 'therapist_assignment') {
            $activeTherapistId = (int) ($_POST['active_therapist_id'] ?? 0);
            if ($activeTherapistId > 0) {
                $stmtT = $pdo->prepare("SELECT * FROM therapists WHERE id = ? LIMIT 1");
                $stmtT->execute([$activeTherapistId]);
                $chosen = $stmtT->fetch(PDO::FETCH_ASSOC);
                if ($chosen) {
                    Setting::set('active_therapist_id', (string) $chosen['id']);
                    Setting::set('therapist_name', $chosen['name']);
                    Setting::set('therapist_title', $chosen['title']);
                }
            }

            $dayTherapists = $_POST['day_therapist'] ?? [];
            $dayActive = $_POST['day_active'] ?? [];

            if (is_array($dayTherapists)) {
                $stmtDay = $pdo->prepare("
                    UPDATE clinic_schedules
                    SET therapist_id = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE day_of_week = ?
                ");
                for ($dow = 0; $dow <= 6; $dow++) {
                    $tVal = isset($dayTherapists[$dow]) && (int) $dayTherapists[$dow] > 0 ? (int) $dayTherapists[$dow] : null;
                    $isAct = !empty($dayActive[$dow]) ? 1 : 0;
                    $stmtDay->execute([$tVal, $isAct, $dow]);
                }
            }

            App::setFlash('success', 'Dokter penanggung jawab dan penugasan jadwal harian berhasil disimpan.');
            App::redirect('/admin/schedule-settings#section-therapist');
            return;
        }

        // 2. Section: Jam Operasional & Kapasitas Sesi
        if ($section === 'operational_hours') {
            $fields = [
                'operational_start', 'operational_end', 'slot_interval_minutes',
                'break_start', 'break_end', 'max_advance_booking_days',
                'quota_online_per_slot', 'quota_walkin_per_slot'
            ];
            foreach ($fields as $f) {
                if (isset($_POST[$f])) {
                    Setting::set($f, trim($_POST[$f]));
                }
            }

            $opStart = Setting::get('operational_start', '08:00') ?: '08:00';
            $opEnd = Setting::get('operational_end', '17:00') ?: '17:00';
            $intervalMin = max(15, (int) Setting::get('slot_interval_minutes', '60'));
            $breakStart = Setting::get('break_start', '12:00') ?: '12:00';
            $breakEnd = Setting::get('break_end', '13:00') ?: $breakStart;

            $dayStartArr = $_POST['day_start_time'] ?? null;
            $dayEndArr = $_POST['day_end_time'] ?? null;
            $dayBreakStartArr = $_POST['day_break_start'] ?? [];
            $dayBreakEndArr = $_POST['day_break_end'] ?? [];
            $dayOpActive = $_POST['day_op_active'] ?? null;

            if (is_array($dayStartArr) && is_array($dayEndArr)) {
                $stmtChk = $pdo->prepare("SELECT COUNT(*) FROM clinic_schedules WHERE day_of_week = ?");
                $stmtIns = $pdo->prepare("
                    INSERT INTO clinic_schedules (day_of_week, start_time, end_time, break_start, break_end, slot_interval_minutes, is_active, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ");
                $stmtUpd = $pdo->prepare("
                    UPDATE clinic_schedules
                    SET start_time = ?, end_time = ?, break_start = ?, break_end = ?,
                        slot_interval_minutes = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE day_of_week = ?
                ");

                for ($dow = 0; $dow <= 6; $dow++) {
                    $dStart = trim((string)($dayStartArr[$dow] ?? '')) ?: $opStart;
                    $dEnd = trim((string)($dayEndArr[$dow] ?? '')) ?: $opEnd;
                    $dBStart = trim((string)($dayBreakStartArr[$dow] ?? '')) ?: $breakStart;
                    $dBEnd = trim((string)($dayBreakEndArr[$dow] ?? ''));
                    if ($dBEnd === '') {
                        $dBEnd = $dBStart;
                    }
                    $dAct = is_array($dayOpActive) ? (!empty($dayOpActive[$dow]) ? 1 : 0) : 1;

                    $stmtChk->execute([$dow]);
                    if ((int) $stmtChk->fetchColumn() > 0) {
                        $stmtUpd->execute([$dStart, $dEnd, $dBStart, $dBEnd, $intervalMin, $dAct, $dow]);
                    } else {
                        $stmtIns->execute([$dow, $dStart, $dEnd, $dBStart, $dBEnd, $intervalMin, $dAct]);
                    }
                }
            } else {
                $stmtAll = $pdo->prepare("
                    UPDATE clinic_schedules
                    SET start_time = ?, end_time = ?, break_start = ?, break_end = ?,
                        slot_interval_minutes = ?, updated_at = CURRENT_TIMESTAMP
                ");
                $stmtAll->execute([$opStart, $opEnd, $breakStart, $breakEnd, $intervalMin]);
            }

            App::setFlash('success', 'Pengaturan jam operasional per hari, interval, dan kapasitas kuota berhasil disimpan.');
            App::redirect('/admin/schedule-settings#section-operational');
            return;
        }

        // 3. Section: Kuota Khusus Walk-In & Pelepasan Otomatis
        if ($section === 'walkin_rules') {
            if (isset($_POST['walkin_release_hours'])) {
                Setting::set('walkin_release_hours', trim($_POST['walkin_release_hours']));
            }
            $walkinSlots = $_POST['walkin_slots'] ?? [];
            $walkinJson = json_encode(is_array($walkinSlots) ? array_values($walkinSlots) : []);
            Setting::set('walkin_slots', $walkinJson);

            $stmtWalkin = $pdo->prepare("
                UPDATE clinic_schedules
                SET walkin_slots = ?, updated_at = CURRENT_TIMESTAMP
            ");
            $stmtWalkin->execute([$walkinJson]);

            App::setFlash('success', 'Pengaturan kuota khusus walk-in dan batas pelepasan otomatis berhasil disimpan.');
            App::redirect('/admin/schedule-settings#section-walkin');
            return;
        }

        // Fallback / legacy combined saving
        $fields = [
            'operational_start', 'operational_end', 'slot_interval_minutes',
            'break_start', 'break_end', 'walkin_release_hours', 'max_advance_booking_days',
            'quota_online_per_slot', 'quota_walkin_per_slot'
        ];
        foreach ($fields as $f) {
            if (isset($_POST[$f])) {
                Setting::set($f, trim($_POST[$f]));
            }
        }

        $walkinSlots = $_POST['walkin_slots'] ?? [];
        $walkinJson = json_encode(is_array($walkinSlots) ? array_values($walkinSlots) : []);
        Setting::set('walkin_slots', $walkinJson);

        // Save default handling doctor / assistant
        $activeTherapistId = (int) ($_POST['active_therapist_id'] ?? 0);
        if ($activeTherapistId > 0) {
            $stmtT = $pdo->prepare("SELECT * FROM therapists WHERE id = ? LIMIT 1");
            $stmtT->execute([$activeTherapistId]);
            $chosen = $stmtT->fetch(PDO::FETCH_ASSOC);
            if ($chosen) {
                Setting::set('active_therapist_id', (string) $chosen['id']);
                Setting::set('therapist_name', $chosen['name']);
                Setting::set('therapist_title', $chosen['title']);
            }
        }

        // Sync operational hours & per-day handling doctor to clinic_schedules
        $opStart = Setting::get('operational_start', '08:00');
        $opEnd = Setting::get('operational_end', '17:00');
        $intervalMin = (int) Setting::get('slot_interval_minutes', '60');
        $breakStart = Setting::get('break_start', '12:00');
        $breakEnd = Setting::get('break_end', '13:00');

        $dayTherapists = $_POST['day_therapist'] ?? [];
        $dayActive = $_POST['day_active'] ?? [];

        if (is_array($dayTherapists) && !empty($dayTherapists)) {
            $stmtDay = $pdo->prepare("
                UPDATE clinic_schedules
                SET therapist_id = ?, start_time = ?, end_time = ?, break_start = ?, break_end = ?,
                    slot_interval_minutes = ?, walkin_slots = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
                WHERE day_of_week = ?
            ");
            for ($dow = 0; $dow <= 6; $dow++) {
                $tVal = isset($dayTherapists[$dow]) && (int) $dayTherapists[$dow] > 0 ? (int) $dayTherapists[$dow] : null;
                $isAct = !empty($dayActive[$dow]) ? 1 : 0;
                $stmtDay->execute([$tVal, $opStart, $opEnd, $breakStart, $breakEnd, $intervalMin, $walkinJson, $isAct, $dow]);
            }
        } else {
            $stmtAll = $pdo->prepare("
                UPDATE clinic_schedules
                SET start_time = ?, end_time = ?, break_start = ?, break_end = ?,
                    slot_interval_minutes = ?, walkin_slots = ?, updated_at = CURRENT_TIMESTAMP
                WHERE is_active = 1
            ");
            $stmtAll->execute([$opStart, $opEnd, $breakStart, $breakEnd, $intervalMin, $walkinJson]);
        }

        App::setFlash('success', 'Aturan jadwal praktik dan dokter penanggung jawab berhasil disimpan.');
        App::redirect('/admin/schedule-settings#section-therapists-crud');
    }

    public function saveTherapist(): void
    {
        AuthService::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/admin/schedule-settings');
            return;
        }

        $res = SingleTherapistSchedulingService::saveTherapist($_POST);
        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }

        App::redirect('/admin/schedule-settings#section-therapists-crud');
    }

    public function whatsappSettings(): void
    {
        AuthService::requireRole('admin');
        $pdo = Database::getConnection();
        $creds = WhatsAppCloudApiService::getCredentials();
        $settings = Setting::getAll();
        $templates = $pdo->query("SELECT * FROM whatsapp_message_templates ORDER BY id ASC")->fetchAll();
        $recentMessages = $pdo->query("
            SELECT m.*, c.current_state 
            FROM whatsapp_messages m
            LEFT JOIN whatsapp_conversations c ON m.conversation_id = c.id
            ORDER BY m.id DESC 
            LIMIT 50
        ")->fetchAll();

        $reminderHours = (int) ($settings['reminder_hours_before'] ?? 12);
        if ($reminderHours <= 0) $reminderHours = 12;
        $quotaOnline = \App\Services\AppointmentReminderService::getDefaultOnlineQuota();
        $reminderLimit = (int) ($settings['reminder_batch_limit'] ?? $quotaOnline);
        if ($reminderLimit <= 0) $reminderLimit = $quotaOnline;

        $targetReminderDate = $_GET['reminder_date'] ?? date('Y-m-d', strtotime('+1 day'));
        $slotTimelineData = \App\Services\AppointmentReminderService::getUpcomingSlotsTimeline($targetReminderDate, $reminderHours);

        // Fetch WhatsApp Conversations for Handover management
        $stmtWa = $pdo->query("
            SELECT c.*, (SELECT message_body FROM whatsapp_messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) as last_message
            FROM whatsapp_conversations c 
            ORDER BY c.last_interaction_at DESC 
            LIMIT 15
        ");
        $waConversations = $stmtWa ? $stmtWa->fetchAll() : [];

        App::view('admin/whatsapp_settings', [
            'title' => 'Integrasi WhatsApp Cloud API & Chatbot',
            'creds' => $creds,
            'settings' => $settings,
            'templates' => $templates,
            'messages' => $recentMessages,
            'slotTimelineData' => $slotTimelineData,
            'reminderHours' => $reminderHours,
            'reminderLimit' => $reminderLimit,
            'quotaOnline' => $quotaOnline,
            'waConversations' => $waConversations
        ], 'admin');
    }

    public function saveWhatsappSettings(): void
    {
        AuthService::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/admin/whatsapp-settings');
            return;
        }

        $fields = [
            'clinic_name', 'clinic_phone', 'clinic_address', 'whatsapp_welcome_message',
            'whatsapp_mode', 'fonnte_token', 'whatsapp_phone_number_id', 'whatsapp_business_account_id',
            'whatsapp_access_token', 'whatsapp_verify_token', 'whatsapp_app_secret',
            'whatsapp_api_version', 'whatsapp_bot_active',
            'reminder_hours_before', 'reminder_batch_limit'
        ];
        foreach ($fields as $f) {
            if (isset($_POST[$f])) {
                Setting::set($f, trim($_POST[$f]));
            }
        }
        Setting::set('whatsapp_ui_updated', '1');

        App::setFlash('success', 'Konfigurasi WhatsApp Gateway / Cloud API berhasil disimpan.');
        App::redirect('/admin/whatsapp-settings');
    }

    public function testSendWhatsApp(): void
    {
        AuthService::requireRole('admin');
        $phone = trim($_POST['test_phone'] ?? '');
        $msg = trim($_POST['test_message'] ?? 'Tes pesan dari sistem antrean klinik.');

        if (empty($phone)) {
            App::setFlash('error', 'Nomor tujuan WhatsApp wajib diisi.');
            App::redirect('/admin/whatsapp-settings');
            return;
        }

        $res = WhatsAppCloudApiService::sendTextMessage($phone, $msg);

        if ($res['success']) {
            $extra = !empty($res['note']) ? " — {$res['note']}" : '';
            App::setFlash('success', "Pesan berhasil diproses! Mode: {$res['mode']}. Status: {$res['status']}{$extra}");
        } else {
            $errText = $res['error'] ?? json_encode($res);
            App::setFlash('error', "Gagal mengirim WhatsApp ({$res['mode']}): {$errText}");
        }

        App::redirect('/admin/whatsapp-settings');
    }

    /**
     * Trigger WhatsApp Appointment Reminders (per slot or due 12-hour slots)
     */
    public function sendUpcomingReminders(): void
    {
        AuthService::requireRole('admin');
        
        $hours = isset($_POST['hours']) ? (int) $_POST['hours'] : (int) Setting::get('reminder_hours_before', '12');
        if ($hours <= 0) $hours = 12;

        $quotaOnline = \App\Services\AppointmentReminderService::getDefaultOnlineQuota();
        $limit = isset($_POST['limit']) ? (int) $_POST['limit'] : (int) Setting::get('reminder_batch_limit', (string) $quotaOnline);
        if ($limit <= 0) $limit = $quotaOnline;

        $targetDate = !empty($_POST['target_date']) ? trim($_POST['target_date']) : null;
        $targetSlotTime = !empty($_POST['target_slot_time']) ? trim($_POST['target_slot_time']) : null;

        $res = \App\Services\AppointmentReminderService::sendUpcomingReminders($hours, $limit, $targetDate, $targetSlotTime);

        if ($res['sent_count'] > 0) {
            $slotLabel = (!empty($targetDate) && !empty($targetSlotTime)) ? " untuk slot {$targetSlotTime} WIB ({$targetDate})" : " (jadwal {$hours} jam ke depan)";
            App::setFlash('success', "✓ Berhasil mengirim pengingat WhatsApp ke {$res['sent_count']} pasien{$slotLabel}. Disesuaikan kuota slot online maks {$limit} pasien.");
        } else {
            App::setFlash('info', "ℹ️ " . $res['message']);
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '/admin/whatsapp-settings';
        App::redirect($referer);
    }

    public function exportCsv(): void
    {
        AuthService::requireRole('admin');
        $pdo = Database::getConnection();

        $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $_GET['end_date'] ?? date('Y-m-d', strtotime('+30 days'));

        $stmt = $pdo->prepare("
            SELECT a.appointment_date, a.start_time, a.end_time, a.booking_code, a.registration_source, 
                   a.appointment_status, p.name as patient_name, p.phone as patient_phone, 
                   t.name as therapist_name, q.queue_number, a.complaint
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.appointment_date BETWEEN ? AND ?
            ORDER BY a.appointment_date ASC, a.start_time ASC
        ");
        $stmt->execute([$startDate, $endDate]);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=laporan_antrean_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Tanggal', 'Jam Mulai', 'Jam Selesai', 'No. Antrean', 'Kode Booking', 'Nama Pasien', 'No. HP', 'Dokter Penanggung Jawab', 'Kanal Pendaftaran', 'Status', 'Keluhan']);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['appointment_date'],
                $r['start_time'],
                $r['end_time'],
                $r['queue_number'],
                $r['booking_code'],
                $r['patient_name'],
                $r['patient_phone'],
                $r['therapist_name'] ?? '-',
                strtoupper($r['registration_source']),
                strtoupper($r['appointment_status']),
                $r['complaint']
            ]);
        }
        fclose($out);
        exit;
    }

    public function patients(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $user = AuthService::user();
        $pdo = Database::getConnection();

        $search = trim((string) ($_GET['q'] ?? ''));
        $gender = trim((string) ($_GET['gender'] ?? ''));

        // 1. Patient Stats
        $stmtTotal = $pdo->query("SELECT COUNT(*) FROM patients");
        $totalPatients = (int) $stmtTotal->fetchColumn();

        $stmtMale = $pdo->query("SELECT COUNT(*) FROM patients WHERE gender = 'L'");
        $totalMale = (int) $stmtMale->fetchColumn();

        $stmtFemale = $pdo->query("SELECT COUNT(*) FROM patients WHERE gender = 'P'");
        $totalFemale = (int) $stmtFemale->fetchColumn();

        $stmtWithRm = $pdo->query("
            SELECT COUNT(DISTINCT patient_id) FROM (
                SELECT patient_id FROM acupuncture_medical_records
                UNION
                SELECT patient_id FROM physiotherapy_medical_records
            ) AS u
        ");
        $totalWithRm = (int) $stmtWithRm->fetchColumn();

        // 2. Filtered Patients Query
        $sql = "
            SELECT p.*,
                   u.email as user_email,
                   u.id as user_account_id,
                   COUNT(DISTINCT a.id) AS total_appointments,
                   MAX(a.appointment_date) AS last_visit_date,
                   (SELECT COUNT(*) FROM acupuncture_medical_records ar WHERE ar.patient_id = p.id) AS acup_count,
                   (SELECT COUNT(*) FROM physiotherapy_medical_records pr WHERE pr.patient_id = p.id) AS physio_count
            FROM patients p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN appointments a ON p.id = a.patient_id
            WHERE 1=1
        ";
        $params = [];

        if ($search !== '') {
            $term = '%' . $search . '%';
            $sql .= " AND (p.name LIKE ? OR p.phone LIKE ? OR COALESCE(p.nik, '') LIKE ?)";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if ($gender === 'L' || $gender === 'P') {
            $sql .= " AND p.gender = ?";
            $params[] = $gender;
        }

        $sql .= " GROUP BY p.id ORDER BY p.id DESC LIMIT 200";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $patients = $stmt->fetchAll();

        App::view('admin/patients', [
            'title' => 'Kelola Data Pasien - Klinik Dr. Lenny Tandya',
            'user' => $user,
            'patients' => $patients,
            'search' => $search,
            'gender' => $gender,
            'stats' => [
                'total' => $totalPatients,
                'male' => $totalMale,
                'female' => $totalFemale,
                'with_rm' => $totalWithRm,
            ]
        ], 'admin');
    }

    public function savePatient(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $user = AuthService::user();
        $rolePrefix = (($user['role'] ?? 'admin') === 'admin') ? '/admin' : '/receptionist';
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : ($rolePrefix . '/patients');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect($redirectUrl);
            return;
        }

        $pdo = Database::getConnection();
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $gender = in_array($_POST['gender'] ?? '', ['L', 'P'], true) ? $_POST['gender'] : 'L';
        $nik = trim((string) ($_POST['nik'] ?? '')) ?: null;
        $birthDate = trim((string) ($_POST['birth_date'] ?? '')) ?: null;
        $address = trim((string) ($_POST['address'] ?? '')) ?: null;
        $medicalHistory = trim((string) ($_POST['medical_history'] ?? '')) ?: null;
        $email = trim((string) ($_POST['email'] ?? '')) ?: null;
        $password = trim((string) ($_POST['password'] ?? '')) ?: null;

        if ($name === '') {
            App::setFlash('error', 'Nama lengkap pasien wajib diisi.');
            App::redirect($redirectUrl);
            return;
        }

        if ($phone === '' && empty($nik)) {
            App::setFlash('error', 'Wajib mengisi salah satu: Nomor WhatsApp/HP atau NIK (untuk lansia tanpa HP).');
            App::redirect($redirectUrl);
            return;
        }

        $normalizedPhone = !empty($phone) ? WhatsAppCloudApiService::normalizePhoneNumber($phone) : null;

        if ($patientId > 0) {
            $stmt = $pdo->prepare("
                UPDATE patients
                SET name = ?, phone = ?, gender = ?, nik = ?, birth_date = ?, address = ?, medical_history = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$name, $normalizedPhone, $gender, $nik, $birthDate, $address, $medicalHistory, $patientId]);

            // Ensure integrated user account
            \App\Services\PatientService::ensureUserAccount($pdo, $patientId, $name, $normalizedPhone, $email, $password);

            App::setFlash('success', "Data pasien '{$name}' berhasil diperbarui dan akun login aktif.");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO patients (name, phone, gender, nik, birth_date, address, medical_history, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$name, $normalizedPhone, $gender, $nik, $birthDate, $address, $medicalHistory]);
            $patientId = (int) $pdo->lastInsertId();

            // Automatically create integrated user account
            \App\Services\PatientService::ensureUserAccount($pdo, $patientId, $name, $normalizedPhone, $email, $password ?: 'klinik123');

            App::setFlash('success', "Pasien baru '{$name}' berhasil ditambahkan. Akun login pasien aktif dengan Password: " . ($password ?: 'klinik123') . ".");
        }

        App::redirect($redirectUrl);
    }

    public function deletePatient(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist']);
        $user = AuthService::user();
        $rolePrefix = (($user['role'] ?? 'admin') === 'admin') ? '/admin' : '/receptionist';
        $redirectUrl = $rolePrefix . '/patients';

        App::setFlash('error', 'Penghapusan data pasien dinonaktifkan demi menjaga keutuhan rekam medis dan data transaksi klinik.');
        App::redirect($redirectUrl);
    }

    public function medicalRecords(): void
    {
        AuthService::requireRole('admin');
        $user = AuthService::user();

        $selectedDate = $_GET['date'] ?? date('Y-m-d');
        $search = trim((string) ($_GET['q'] ?? ''));
        $rmStatus = $_GET['rm_status'] ?? 'all';
        if (!in_array($rmStatus, ['all', 'filled', 'unfilled'], true)) {
            $rmStatus = 'all';
        }

        $patients = MedicalRecordService::getPatientDirectory($search, $rmStatus, 'dokter');
        $directorySummary = MedicalRecordService::getPatientRecordCountsSummary('dokter');
        $queueAppointments = MedicalRecordService::getQueueAppointmentsForDate($selectedDate);

        $selectedPatientId = (int) ($_GET['patient_id'] ?? 0);
        $selectedAppointmentId = (int) ($_GET['appointment_id'] ?? 0);
        if ($selectedPatientId <= 0 && !empty($queueAppointments)) {
            $selectedPatientId = (int) $queueAppointments[0]['patient_id'];
            if ($selectedAppointmentId <= 0) {
                $selectedAppointmentId = (int) $queueAppointments[0]['id'];
            }
        } elseif ($selectedPatientId <= 0 && !empty($patients)) {
            $selectedPatientId = (int) $patients[0]['id'];
        }

        $clinicalProfile = $selectedPatientId > 0
            ? MedicalRecordService::getPatientClinicalProfile($selectedPatientId)
            : null;

        $pdo = Database::getConnection();
        $doctors = $pdo->query("SELECT id, name FROM users WHERE role IN ('dokter', 'admin') ORDER BY name ASC")->fetchAll();
        $physios = $pdo->query("SELECT id, name FROM users WHERE role IN ('fisio', 'admin') ORDER BY name ASC")->fetchAll();

        App::view('admin/medical_records', [
            'title' => 'Rekam Medis Pasien (EMR) - Admin Klinik',
            'user' => $user,
            'selectedDate' => $selectedDate,
            'formattedDate' => SingleTherapistSchedulingService::formatIndonesianDate($selectedDate),
            'search' => $search,
            'rmStatus' => $rmStatus,
            'directorySummary' => $directorySummary,
            'patients' => $patients,
            'queueAppointments' => $queueAppointments,
            'selectedPatientId' => $selectedPatientId,
            'selectedAppointmentId' => $selectedAppointmentId,
            'clinicalProfile' => $clinicalProfile,
            'doctors' => $doctors,
            'physios' => $physios,
            'modalitiesList' => MedicalRecordService::ACUPUNCTURE_MODALITIES,
            'physioModalities' => MedicalRecordService::PHYSIO_MODALITIES,
            'progressLabels' => MedicalRecordService::PROGRESS_LABELS,
        ], 'admin');
    }

    public function saveMedicalRecord(): void
    {
        AuthService::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/admin/medical-records');
            return;
        }

        $user = AuthService::user();
        $recordType = $_POST['record_type'] ?? 'acupuncture';
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);

        if ($recordType === 'physiotherapy') {
            $physioUserId = !empty($_POST['physio_user_id']) ? (int) $_POST['physio_user_id'] : (int) $user['id'];
            $res = MedicalRecordService::savePhysiotherapyRecord($physioUserId, $_POST);
        } else {
            $doctorUserId = !empty($_POST['doctor_user_id']) ? (int) $_POST['doctor_user_id'] : (int) $user['id'];
            $res = MedicalRecordService::saveAcupunctureRecord($doctorUserId, $_POST);
        }

        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }

        $query = [];
        if ($patientId > 0) $query['patient_id'] = $patientId;
        if ($appointmentId > 0) $query['appointment_id'] = $appointmentId;
        if (!empty($_POST['visit_date'])) $query['date'] = $_POST['visit_date'];
        elseif (!empty($_POST['session_date'])) $query['date'] = $_POST['session_date'];

        App::redirect('/admin/medical-records' . (!empty($query) ? '?' . http_build_query($query) : ''));
    }

    public function deleteMedicalRecord(): void
    {
        AuthService::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/admin/medical-records');
            return;
        }

        $user = AuthService::user();
        $id = (int) ($_POST['id'] ?? 0);
        $recordType = $_POST['record_type'] ?? 'acupuncture';
        $patientId = (int) ($_POST['patient_id'] ?? 0);

        if ($recordType === 'physiotherapy') {
            $ok = MedicalRecordService::deletePhysiotherapyRecord($id, (int) $user['id']);
            $typeName = 'Fisioterapi';
        } else {
            $ok = MedicalRecordService::deleteAcupunctureRecord($id, (int) $user['id']);
            $typeName = 'Akupunktur';
        }

        if ($ok) {
            App::setFlash('success', "Catatan rekam medis {$typeName} berhasil dihapus.");
        } else {
            App::setFlash('error', "Gagal menghapus rekam medis.");
        }

        App::redirect('/admin/medical-records' . ($patientId > 0 ? '?patient_id=' . $patientId : ''));
    }

    public function users(): void
    {
        AuthService::requireRole('admin');
        $pdo = Database::getConnection();

        // Ensure deleted_at column exists for soft delete
        self::ensureUserDeletedAtColumn($pdo);

        // Auto-synchronize any orphan patients so they immediately have login accounts
        $stmtOrphans = $pdo->query("SELECT id, name, phone FROM patients WHERE (user_id IS NULL OR user_id = 0) AND phone IS NOT NULL AND phone != ''");
        $orphans = $stmtOrphans->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($orphans)) {
            foreach ($orphans as $orphan) {
                \App\Services\PatientService::ensureUserAccount($pdo, (int)$orphan['id'], $orphan['name'], $orphan['phone'], null, 'klinik123');
            }
        }

        $search = trim((string) ($_GET['q'] ?? ''));
        $roleFilter = trim((string) ($_GET['role'] ?? ''));
        $statusFilter = trim((string) ($_GET['status'] ?? 'active'));
        if (!in_array($statusFilter, ['active', 'deleted', 'all'], true)) {
            $statusFilter = 'active';
        }

        // Stats Query
        $statsStmt = $pdo->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) as active_count,
                SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) as deleted_count,
                SUM(CASE WHEN role = 'admin' AND deleted_at IS NULL THEN 1 ELSE 0 END) as admin_count,
                SUM(CASE WHEN role = 'dokter' AND deleted_at IS NULL THEN 1 ELSE 0 END) as doctor_count,
                SUM(CASE WHEN role = 'fisio' AND deleted_at IS NULL THEN 1 ELSE 0 END) as physio_count,
                SUM(CASE WHEN role = 'asisten' AND deleted_at IS NULL THEN 1 ELSE 0 END) as assistant_count,
                SUM(CASE WHEN role IN ('receptionist', 'petugas') AND deleted_at IS NULL THEN 1 ELSE 0 END) as staff_count,
                SUM(CASE WHEN role = 'patient' AND deleted_at IS NULL THEN 1 ELSE 0 END) as patient_count
            FROM users
        ");
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total' => 0, 'active_count' => 0, 'deleted_count' => 0,
            'admin_count' => 0, 'doctor_count' => 0, 'physio_count' => 0,
            'assistant_count' => 0, 'staff_count' => 0, 'patient_count' => 0
        ];

        // List Users Query
        $sql = "
            SELECT u.*, p.id as patient_id, p.name as patient_name, p.deposit_balance
            FROM users u
            LEFT JOIN patients p ON p.user_id = u.id
            WHERE 1=1
        ";
        $params = [];

        // Status Filter (Soft Delete Handling)
        if ($statusFilter === 'active') {
            $sql .= " AND u.deleted_at IS NULL";
        } elseif ($statusFilter === 'deleted') {
            $sql .= " AND u.deleted_at IS NOT NULL";
        }

        if ($roleFilter !== '') {
            if ($roleFilter === 'receptionist') {
                $sql .= " AND u.role IN ('receptionist', 'petugas')";
            } else {
                $sql .= " AND u.role = ?";
                $params[] = $roleFilter;
            }
        }

        if ($search !== '') {
            $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
            $term = "%{$search}%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " ORDER BY (u.deleted_at IS NOT NULL) ASC, (u.role = 'admin') DESC, (u.role = 'dokter') DESC, (u.role = 'fisio') DESC, (u.role = 'asisten') DESC, (u.role = 'receptionist') DESC, u.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        App::view('admin/users', [
            'title' => 'Kelola Akun & Hak Akses Pengguna - Klinik Dr. Lenny Tandya',
            'users' => $users,
            'stats' => $stats,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'currentUser' => AuthService::user()
        ], 'admin');
    }

    public function saveUser(): void
    {
        AuthService::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/admin/users');
            return;
        }

        $pdo = Database::getConnection();
        $id = (int) ($_POST['user_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim(strtolower((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $role = trim((string) ($_POST['role'] ?? 'patient'));
        $password = trim((string) ($_POST['password'] ?? ''));

        $allowedRoles = ['admin', 'dokter', 'fisio', 'asisten', 'receptionist', 'petugas', 'patient'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'patient';
        }

        if ($name === '' || $email === '') {
            App::setFlash('error', 'Nama lengkap dan Email/Username akun wajib diisi.');
            App::redirect('/admin/users');
            return;
        }

        $isEmailValid = filter_var($email, FILTER_VALIDATE_EMAIL);
        $isUsernameValid = preg_match('/^[a-zA-Z0-9_\-\.]{3,60}$/', $email);
        if (!$isEmailValid && !$isUsernameValid) {
            App::setFlash('error', 'Format email atau username tidak valid (gunakan email atau username alfanumerik minimal 3 karakter).');
            App::redirect('/admin/users');
            return;
        }

        // Email duplicate check
        if ($id > 0) {
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            $chk->execute([$email, $id]);
        } else {
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $chk->execute([$email]);
        }

        if ($chk->fetch()) {
            App::setFlash('error', "Email/Username '{$email}' sudah digunakan oleh pengguna lain. Silakan gunakan yang lain.");
            App::redirect('/admin/users');
            return;
        }

        if ($id > 0) {
            // Cek jika akun target adalah administrator: kunci role tetap 'admin' agar hak akses tidak hilang
            $chkAdmin = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $chkAdmin->execute([$id]);
            $currentRole = $chkAdmin->fetchColumn();
            if ($currentRole === 'admin') {
                $role = 'admin'; // Lindungi akun admin agar tidak turun peran secara tidak sengaja
            }

            // Update
            if ($password !== '') {
                if (strlen($password) < 4) {
                    App::setFlash('error', 'Kata sandi minimal 4 karakter.');
                    App::redirect('/admin/users');
                    return;
                }
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET name = ?, email = ?, phone = ?, role = ?, password = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$name, $email, $phone, $role, $hash, $id]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET name = ?, email = ?, phone = ?, role = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$name, $email, $phone, $role, $id]);
            }

            // Perbarui data sesi jika akun yang diubah adalah akun admin yang sedang login
            if (isset($_SESSION['user']['id']) && (int) $_SESSION['user']['id'] === $id) {
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['phone'] = $phone;
            }

            // Sync with patient name/phone if linked
            if ($role === 'patient') {
                $syncPatient = $pdo->prepare("UPDATE patients SET name = ?, phone = ? WHERE user_id = ?");
                $syncPatient->execute([$name, $phone, $id]);
            } else {
                // If account is internal clinic staff (admin, dokter, fisio, asisten, receptionist), unlink any patient record
                $unlinkPatient = $pdo->prepare("UPDATE patients SET user_id = NULL WHERE user_id = ?");
                $unlinkPatient->execute([$id]);
            }

            App::setFlash('success', "Akun '{$name}' berhasil diperbarui.");
        } else {
            // Create
            if ($password === '') {
                $password = 'klinik123'; // Default password
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, phone, role, password, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$name, $email, $phone, $role, $hash]);
            $newUserId = $pdo->lastInsertId();

            // If created as patient and has phone, check if patient record can be linked
            if ($role === 'patient') {
                $chkPatient = $pdo->prepare("SELECT id FROM patients WHERE phone = ? LIMIT 1");
                $chkPatient->execute([$phone]);
                $existingPatient = $chkPatient->fetch(PDO::FETCH_ASSOC);
                if ($existingPatient) {
                    $linkStmt = $pdo->prepare("UPDATE patients SET user_id = ? WHERE id = ?");
                    $linkStmt->execute([$newUserId, $existingPatient['id']]);
                }
            }

            App::setFlash('success', "Akun baru '{$name}' ({$role}) berhasil dibuat.");
        }

        App::redirect('/admin/users');
    }

    /**
     * Ensure deleted_at column exists in users table for soft deletes
     */
    public static function ensureUserDeletedAtColumn(\PDO $pdo): void
    {
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM users LIKE 'deleted_at'")->fetchAll();
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at");
            }
        } catch (\Throwable $e) {}
    }

    public function deleteUser(): void
    {
        AuthService::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/admin/users');
            return;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $currentUser = AuthService::user();

        if ($id <= 0) {
            App::setFlash('error', 'ID pengguna tidak valid.');
            App::redirect('/admin/users');
            return;
        }

        if ($id === (int) ($currentUser['id'] ?? 0)) {
            App::setFlash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif login.');
            App::redirect('/admin/users');
            return;
        }

        $pdo = Database::getConnection();
        self::ensureUserDeletedAtColumn($pdo);

        // Check user exists
        $stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$targetUser) {
            App::setFlash('error', 'Akun pengguna tidak ditemukan.');
            App::redirect('/admin/users');
            return;
        }

        if ($targetUser['role'] === 'admin') {
            App::setFlash('error', 'Akun Administrator utama dipatenkan oleh sistem dan tidak dapat dinonaktifkan.');
            App::redirect('/admin/users');
            return;
        }

        // Unlink patients so patient medical records & history are not affected
        $unlink = $pdo->prepare("UPDATE patients SET user_id = NULL WHERE user_id = ?");
        $unlink->execute([$id]);

        // Soft Delete user: mark deleted_at timestamp
        $del = $pdo->prepare("UPDATE users SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
        $del->execute([$id]);

        App::setFlash('success', "Akun '{$targetUser['name']}' ({$targetUser['role']}) berhasil dinonaktifkan (soft delete). Data transaksi & rekam medis tetap aman.");
        App::redirect('/admin/users');
    }

    public function restoreUser(): void
    {
        AuthService::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/admin/users');
            return;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            App::setFlash('error', 'ID pengguna tidak valid.');
            App::redirect('/admin/users');
            return;
        }

        $pdo = Database::getConnection();
        self::ensureUserDeletedAtColumn($pdo);

        $stmt = $pdo->prepare("SELECT id, name, role, phone FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$targetUser) {
            App::setFlash('error', 'Akun pengguna tidak ditemukan.');
            App::redirect('/admin/users');
            return;
        }

        if ($targetUser['role'] === 'admin') {
            App::setFlash('error', 'Akun Administrator utama dipatenkan oleh sistem dan tidak dapat dinonaktifkan.');
            App::redirect('/admin/users');
            return;
        }

        // Restore user
        $upd = $pdo->prepare("UPDATE users SET deleted_at = NULL WHERE id = ?");
        $upd->execute([$id]);

        // Re-link patient only if user is indeed a patient account
        if ($targetUser['role'] === 'patient' && !empty($targetUser['phone'])) {
            $pdo->prepare("UPDATE patients SET user_id = ? WHERE phone = ? AND (user_id IS NULL OR user_id = 0)")
                ->execute([$id, $targetUser['phone']]);
        }

        App::setFlash('success', "Akun '{$targetUser['name']}' ({$targetUser['role']}) berhasil dipulihkan dan aktif kembali.");
        App::redirect('/admin/users');
    }

    public function resetUserPassword(): void
    {
        AuthService::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/admin/users');
            return;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $newPassword = trim((string) ($_POST['new_password'] ?? ''));
        $confirmPassword = trim((string) ($_POST['confirm_password'] ?? ''));

        if ($newPassword === '') {
            App::setFlash('error', 'Kata sandi baru tidak boleh kosong.');
            App::redirect('/admin/users');
            return;
        }

        if (strlen($newPassword) < 4) {
            App::setFlash('error', 'Kata sandi baru minimal 4 karakter.');
            App::redirect('/admin/users');
            return;
        }

        if ($confirmPassword !== '' && $newPassword !== $confirmPassword) {
            App::setFlash('error', 'Konfirmasi kata sandi baru tidak cocok.');
            App::redirect('/admin/users');
            return;
        }

        $pdo = Database::getConnection();

        // If ID is missing or 0, fallback to current logged-in user or first admin account
        if ($id <= 0) {
            $currentUser = AuthService::user();
            $id = (int)($currentUser['id'] ?? 0);
        }
        if ($id <= 0) {
            $stmtAdmin = $pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
            $id = (int) ($stmtAdmin ? $stmtAdmin->fetchColumn() : 0);
        }

        $stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$u) {
            App::setFlash('error', 'Akun pengguna tidak ditemukan.');
            App::redirect('/admin/users');
            return;
        }

        try {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $upd = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $upd->execute([$hash, $id]);

            $currentUser = AuthService::user();
            if ($currentUser && (int)($currentUser['id'] ?? 0) === $id) {
                App::setFlash('success', "✓ Kata sandi akun Administrator Anda berhasil diubah! Anda dapat masuk menggunakan username 'admin' atau 'admin@klinik.com' dengan kata sandi baru Anda.");
            } else {
                App::setFlash('success', "✓ Kata sandi untuk akun '{$u['name']}' ({$u['role']}) berhasil diperbarui.");
            }
        } catch (\Throwable $e) {
            App::setFlash('error', 'Gagal memperbarui kata sandi: ' . $e->getMessage());
        }

        App::redirect('/admin/users');
    }

    /**
     * KPI & Performance Dashboard for Asisten Medis
     */
    public function assistantKpi(): void
    {
        AuthService::requireRole('admin');
        AssistantService::ensureTableSchema();
        $pdo = Database::getConnection();

        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-t');
        $selectedAssistantId = !empty($_GET['assistant_id']) ? (int) $_GET['assistant_id'] : null;

        $kpiSummary = AssistantService::getKpiSummary($startDate, $endDate, $selectedAssistantId);
        $logs = AssistantService::getKpiLogs($startDate, $endDate, $selectedAssistantId, 50);

        $assistantsList = $pdo->query("SELECT id, name, email FROM users WHERE role = 'asisten' AND deleted_at IS NULL ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

        App::view('admin/assistant_kpi', [
            'title'               => 'Laporan KPI & Kinerja Asisten Medis - Administrator Klinik',
            'startDate'           => $startDate,
            'endDate'             => $endDate,
            'selectedAssistantId' => $selectedAssistantId,
            'kpiSummary'          => $kpiSummary,
            'logs'                => $logs,
            'assistantsList'      => $assistantsList,
        ], 'admin');
    }

    /**
     * Export Assistant KPI Logs to CSV
     */
    public function exportAssistantKpiCsv(): void
    {
        AuthService::requireRole('admin');
        AssistantService::ensureTableSchema();

        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-t');
        $selectedAssistantId = !empty($_GET['assistant_id']) ? (int) $_GET['assistant_id'] : null;

        $logs = AssistantService::getKpiLogs($startDate, $endDate, $selectedAssistantId, 500);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="KPI_Asisten_Medis_' . $startDate . '_sd_' . $endDate . '.csv"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, [
            'No', 'Tanggal', 'Jam Input', 'Asisten Medis', 'Nama Pasien', 'No HP',
            'No Antrean', 'Bilik / Bed', 'Sistolik (mmHg)', 'Diastolik (mmHg)', 'Kategori Tensi',
            'Nadi (bpm)', 'Suhu (C)', 'SpO2 (%)', 'Durasi (Menit)', 'Alat Terapi Disiapkan', 'Keluhan Pasien'
        ]);

        foreach ($logs as $idx => $r) {
            $sys = (int)($r['systolic'] ?? 0);
            $dia = (int)($r['diastolic'] ?? 0);
            $bpCat = ($sys >= 140 || $dia >= 90) ? 'Hipertensi' : (($sys >= 120 || $dia >= 80) ? 'Pra-Hipertensi' : ($sys > 0 ? 'Normal' : '-'));
            $mods = json_decode($r['prepared_modalities'] ?? '[]', true) ?: [];

            fputcsv($out, [
                $idx + 1,
                $r['record_date'],
                date('H:i', strtotime($r['created_at'])),
                $r['assistant_name'],
                $r['patient_name'],
                $r['patient_phone'] ?? '-',
                $r['queue_number'] ?? '-',
                $r['room_code'] ?? 'Bilik 01',
                $sys ?: '-',
                $dia ?: '-',
                $bpCat,
                $r['pulse_rate'] ?: '-',
                $r['temperature'] ?: '-',
                $r['spo2'] ?: '-',
                $r['duration_minutes'] ?: 10,
                implode(', ', $mods),
                $r['chief_complaint'] ?? '-'
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * Jadwal Matriks Pasien (Tabel Hari x Jam) - Admin View
     */
    public function timetable(): void
    {
        AuthService::requireRole('admin');
        $weekStart = $_GET['week_start'] ?? null;
        $data = \App\Services\TimetableService::getWeekData($weekStart);

        App::view('admin/timetable', array_merge($data, [
            'title' => 'Jadwal Matriks Pasien (Hari x Jam) - Admin',
            'rolePrefix' => '/admin',
            'quickBookAction' => '/receptionist/store',
            'redirectTo' => 'admin_timetable'
        ]), 'admin');
    }
}

