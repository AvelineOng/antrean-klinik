<?php
namespace App\Controllers;

use App\Config\App;
use App\Config\Database;
use App\Models\Setting;
use App\Services\AssistantService;
use App\Services\AuthService;
use App\Services\MedicalRecordService;
use App\Services\SingleTherapistSchedulingService;
use App\Services\WhatsAppCloudApiService;
use PDO;

class ReceptionistController
{
    public function index(): void
    {
        AuthService::requireRole(['receptionist', 'admin', 'petugas']);
        $selectedDate = $_GET['date'] ?? date('Y-m-d');
        $pdo = Database::getConnection();

        // Ensure 1 bed 1 orang on this date (no duplicate bed assignments in the same slot)
        SingleTherapistSchedulingService::ensureUniqueBedAssignments($selectedDate);

        $slots = SingleTherapistSchedulingService::getSlotsForDate($selectedDate);
        $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist($selectedDate);
        $rooms = $pdo->query("SELECT * FROM treatment_rooms WHERE is_active = 1 ORDER BY id ASC")->fetchAll();

        // Fetch all appointments for selected date
        $stmtAppts = $pdo->prepare("
            SELECT a.*, p.name as patient_name, p.phone as patient_phone, p.gender as patient_gender, 
                   t.name as therapist_name, COALESCE(r.room_name, 'Praktik Utama') as room_name,
                   q.queue_number, q.status as queue_status
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.appointment_date = ?
            ORDER BY a.start_time ASC
        ");
        $stmtAppts->execute([$selectedDate]);
        $appointments = $stmtAppts->fetchAll();

        // Summary stats
        $totalToday = count($appointments);
        $webCount = count(array_filter($appointments, fn($a) => $a['registration_source'] === 'website'));
        $waCount = count(array_filter($appointments, fn($a) => $a['registration_source'] === 'whatsapp'));
        $walkinCount = count(array_filter($appointments, fn($a) => $a['registration_source'] === 'walk_in'));
        $waitingCount = count(array_filter($appointments, fn($a) => in_array($a['appointment_status'], ['booked', 'checked_in', 'waiting'])));
        $inProgressCount = count(array_filter($appointments, fn($a) => in_array($a['appointment_status'], ['called', 'in_progress'])));
        $completedCount = count(array_filter($appointments, fn($a) => $a['appointment_status'] === 'completed'));

        // WhatsApp active conversations waiting for staff
        $stmtWa = $pdo->query("
            SELECT c.*, (SELECT message_body FROM whatsapp_messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) as last_message
            FROM whatsapp_conversations c 
            ORDER BY c.last_interaction_at DESC 
            LIMIT 10
        ");
        $waConversations = $stmtWa->fetchAll();

        App::view('receptionist/dashboard', [
            'title' => 'Dashboard Resepsionis & Antrean Pasien',
            'selectedDate' => $selectedDate,
            'formattedDate' => SingleTherapistSchedulingService::formatIndonesianDate($selectedDate),
            'slots' => $slots,
            'activeTherapist' => $activeTherapist,
            'rooms' => $rooms,
            'appointments' => $appointments,
            'stats' => [
                'total' => $totalToday,
                'website' => $webCount,
                'whatsapp' => $waCount,
                'walk_in' => $walkinCount,
                'waiting' => $waitingCount,
                'in_progress' => $inProgressCount,
                'completed' => $completedCount
            ],
            'waConversations' => $waConversations
        ], 'admin');
    }

    public function walkin(): void
    {
        AuthService::requireRole(['receptionist', 'admin', 'petugas']);
        $today = date('Y-m-d');
        $selectedDate = $_GET['date'] ?? $today;
        if ($selectedDate < $today) {
            App::redirect('/receptionist/walkin?date=' . $today);
            return;
        }
        $pdo = Database::getConnection();

        // Ensure 1 bed 1 orang on this date
        SingleTherapistSchedulingService::ensureUniqueBedAssignments($selectedDate);

        $slots = SingleTherapistSchedulingService::getSlotsForDate($selectedDate);
        $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist($selectedDate);
        $rooms = $pdo->query("SELECT * FROM treatment_rooms WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        // All patients list for quick search combobox
        $stmtAll = $pdo->query("SELECT id, name, phone, deposit_balance, nik, gender FROM patients ORDER BY name ASC");
        $patients = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

        // Fetch all appointments for selected date to compute occupied beds per slot
        $stmtAppts = $pdo->prepare("
            SELECT a.*, p.name as patient_name, p.phone as patient_phone, p.gender as patient_gender, 
                   t.name as therapist_name, COALESCE(r.room_name, 'Praktik Utama') as room_name,
                   q.queue_number, q.status as queue_status
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.appointment_date = ?
            ORDER BY a.start_time ASC
        ");
        $stmtAppts->execute([$selectedDate]);
        $allAppointments = $stmtAppts->fetchAll(PDO::FETCH_ASSOC);

        // Filter only walk-in appointments for today's walk-in list
        $walkinAppointments = array_values(array_filter($allAppointments, fn($a) => $a['registration_source'] === 'walk_in'));

        // Occupied beds map per slot
        $occupiedBedsPerSlot = [];
        foreach ($allAppointments as $item) {
            if (!in_array($item['appointment_status'], ['cancelled', 'no_show'], true) && !empty($item['room_id'])) {
                $slotKey = substr($item['start_time'], 0, 5);
                $occupiedBedsPerSlot[$slotKey][(int)$item['room_id']] = [
                    'id' => (int)$item['id'],
                    'queue' => $item['queue_number'],
                    'name' => $item['patient_name']
                ];
            }
        }

        App::view('receptionist/walkin', [
            'title' => 'Meja Pendaftaran Pasien Walk-in',
            'selectedDate' => $selectedDate,
            'formattedDate' => SingleTherapistSchedulingService::formatIndonesianDate($selectedDate),
            'slots' => $slots,
            'activeTherapist' => $activeTherapist,
            'rooms' => $rooms,
            'patients' => $patients,
            'walkinAppointments' => $walkinAppointments,
            'occupiedBedsPerSlot' => $occupiedBedsPerSlot
        ], 'admin');
    }

    public function storeWalkIn(): void
    {
        AuthService::requireRole(['receptionist', 'admin', 'petugas']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/receptionist');
            return;
        }

        $redirectTo = $_POST['redirect_to'] ?? 'receptionist';
        $today = date('Y-m-d');
        $bookingDate = $_POST['booking_date'] ?? $today;
        if ($bookingDate < $today) {
            App::setFlash('error', 'Tanggal kunjungan walk-in tidak boleh memilih hari kemarin. Pendaftaran hanya berlaku mulai hari ini dan seterusnya.');
            App::redirect($redirectTo === 'walkin' ? "/receptionist/walkin?date={$today}" : "/receptionist?date={$today}");
            return;
        }
        $startTime = $_POST['start_time'] ?? '';
        $roomId = isset($_POST['room_id']) && (int)$_POST['room_id'] > 0 ? (int)$_POST['room_id'] : 1;
        $complaint = trim($_POST['complaint'] ?? '');

        $walkinMode = $_POST['walkin_mode'] ?? 'new'; // 'existing' or 'new'
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $patientName = trim($_POST['patient_name'] ?? '');
        $patientPhone = trim($_POST['patient_phone'] ?? '');
        $patientGender = in_array($_POST['patient_gender'] ?? '', ['L', 'P'], true) ? $_POST['patient_gender'] : 'L';
        $patientNik = trim($_POST['patient_nik'] ?? '');

        $pdo = Database::getConnection();

        // Target redirect helper
        $calcRedirectUrl = function(?string $msg = null) use ($redirectTo, $bookingDate) {
            if ($redirectTo === 'timetable') {
                return "/receptionist/timetable?week_start=" . urlencode(date('Y-m-d', strtotime('monday this week', strtotime($bookingDate))));
            }
            if ($redirectTo === 'admin_timetable') {
                return "/admin/timetable?week_start=" . urlencode(date('Y-m-d', strtotime('monday this week', strtotime($bookingDate))));
            }
            if ($redirectTo === 'walkin') {
                return "/receptionist/walkin?date={$bookingDate}";
            }
            return "/receptionist?date={$bookingDate}";
        };

        // 1. Resolve Patient
        if ($walkinMode === 'existing' && $patientId > 0) {
            $stmtP = $pdo->prepare("SELECT id, name, phone, gender, nik FROM patients WHERE id = ?");
            $stmtP->execute([$patientId]);
            $existing = $stmtP->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                $patientName = $existing['name'];
                $patientPhone = $existing['phone'] ?? $patientPhone;
                $patientGender = $existing['gender'] ?? $patientGender;
                $patientNik = $existing['nik'] ?? $patientNik;
            } else {
                $patientId = 0;
            }
        }

        if ($patientId <= 0) {
            if (empty($patientName)) {
                App::setFlash('error', 'Nama pasien wajib diisi.');
                App::redirect($calcRedirectUrl());
                return;
            }

            if (empty($patientPhone) && empty($patientNik)) {
                App::setFlash('error', 'Wajib mengisi salah satu identitas: Nomor WhatsApp/HP atau NIK (untuk lansia tanpa HP).');
                App::redirect($calcRedirectUrl());
                return;
            }

            $cleanPhone = !empty($patientPhone) ? \App\Services\WhatsAppCloudApiService::normalizePhoneNumber($patientPhone) : null;

            if (!empty($cleanPhone)) {
                // Check if patient with this phone AND same name already exists
                $stmtSamePerson = $pdo->prepare("
                    SELECT id, name FROM patients 
                    WHERE (phone = ? OR phone = ? OR phone LIKE ?) 
                      AND LOWER(TRIM(name)) = LOWER(TRIM(?))
                    ORDER BY id DESC LIMIT 1
                ");
                $stmtSamePerson->execute([$patientPhone, $cleanPhone, '%' . $cleanPhone . '%', $patientName]);
                $samePerson = $stmtSamePerson->fetch(PDO::FETCH_ASSOC);

                if ($samePerson) {
                    $patientId = (int)$samePerson['id'];
                    $pdo->prepare("
                        UPDATE patients 
                        SET gender = ?, nik = COALESCE(?, nik), updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ")->execute([$patientGender, $patientNik ?: null, $patientId]);
                } else {
                    // Shared phone case (e.g. Ibu & Anak) or brand new phone:
                    // DO NOT overwrite existing patient with different name! Create a separate patient record.
                    $stmtIns = $pdo->prepare("
                        INSERT INTO patients (nik, name, phone, gender, created_at, updated_at)
                        VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                    ");
                    $stmtIns->execute([$patientNik ?: null, $patientName, $cleanPhone, $patientGender]);
                    $patientId = (int) $pdo->lastInsertId();
                    \App\Services\PatientService::ensureUserAccount($pdo, $patientId, $patientName, $cleanPhone);
                }
            } else {
                // Elderly patient without phone, identified by NIK
                $stmtNik = $pdo->prepare("
                    SELECT id, name FROM patients 
                    WHERE nik = ? AND LOWER(TRIM(name)) = LOWER(TRIM(?))
                    ORDER BY id DESC LIMIT 1
                ");
                $stmtNik->execute([$patientNik, $patientName]);
                $sameNik = $stmtNik->fetch(PDO::FETCH_ASSOC);

                if ($sameNik) {
                    $patientId = (int)$sameNik['id'];
                } else {
                    $stmtIns = $pdo->prepare("
                        INSERT INTO patients (nik, name, phone, gender, created_at, updated_at)
                        VALUES (?, ?, NULL, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                    ");
                    $stmtIns->execute([$patientNik, $patientName, $patientGender]);
                    $patientId = (int) $pdo->lastInsertId();
                    \App\Services\PatientService::ensureUserAccount($pdo, $patientId, $patientName, null);
                }
            }
        }

        if (empty($startTime)) {
            App::setFlash('error', 'Jam pelayanan wajib dipilih.');
            App::redirect($calcRedirectUrl());
            return;
        }

        // 2. Execute Booking with Single Therapist Lock & Bed allocation
        $bookingResult = SingleTherapistSchedulingService::createBookingWithLock([
            'user_id' => AuthService::user()['id'] ?? null,
            'patient_id' => $patientId,
            'appointment_date' => $bookingDate,
            'start_time' => $startTime,
            'room_id' => $roomId,
            'registration_source' => 'walk_in',
            'complaint' => $complaint
        ]);

        if (!$bookingResult['success']) {
            App::setFlash('error', $bookingResult['error']);
            App::redirect($calcRedirectUrl());
            return;
        }

        $appt = $bookingResult['appointment'];

        App::setFlash('success', "Pasien [{$patientName}] berhasil didaftarkan! No. Antrean: {$appt['queue_number']} (Kode: {$appt['booking_code']}) pukul " . substr($appt['start_time'], 0, 5) . " WIB.");

        if ($redirectTo === 'timetable') {
            App::redirect("/receptionist/timetable?week_start=" . urlencode(date('Y-m-d', strtotime('monday this week', strtotime($bookingDate)))));
            return;
        }
        if ($redirectTo === 'admin_timetable') {
            App::redirect("/admin/timetable?week_start=" . urlencode(date('Y-m-d', strtotime('monday this week', strtotime($bookingDate)))));
            return;
        }

        $targetUrl = ($redirectTo === 'walkin')
            ? "/receptionist/walkin?date={$bookingDate}&print_ticket=" . urlencode($appt['booking_code'])
            : "/receptionist?date={$bookingDate}&print_ticket=" . urlencode($appt['booking_code']);

        App::redirect($targetUrl);
    }

    public function checkIn(): void
    {
        AuthService::requireRole(['receptionist', 'admin']);
        $code = trim($_POST['booking_code'] ?? '');
        $date = $_POST['date'] ?? date('Y-m-d');

        if (empty($code)) {
            App::setFlash('error', 'Kode booking tidak boleh kosong.');
            App::redirect("/receptionist?date={$date}");
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT a.*, p.name as patient_name, q.queue_number 
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE UPPER(a.booking_code) = UPPER(?)
        ");
        $stmt->execute([$code]);
        $appt = $stmt->fetch();

        if (!$appt) {
            App::setFlash('error', "Kode booking {$code} tidak ditemukan di sistem.");
            App::redirect("/receptionist?date={$date}");
            return;
        }

        // Update appointment status to checked_in / waiting
        $pdo->prepare("UPDATE appointments SET appointment_status = 'checked_in', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$appt['id']]);
        $pdo->prepare("UPDATE queues SET status = 'waiting', updated_at = CURRENT_TIMESTAMP WHERE appointment_id = ?")->execute([$appt['id']]);

        App::setFlash('success', "Check-in BERHASIL! Pasien [{$appt['queue_number']} - {$appt['patient_name']}] dipersilakan menuju ruang tunggu.");
        App::redirect("/receptionist?date={$date}");
    }

    public function updateStatus(): void
    {
        AuthService::requireRole(['receptionist', 'admin']);
        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
        $newStatus = $_POST['status'] ?? 'waiting';
        $reason = trim($_POST['cancellation_reason'] ?? '');
        $date = $_POST['date'] ?? date('Y-m-d');
        $notifyWa = isset($_POST['notify_wa']) && $_POST['notify_wa'] === '1';
        $roomId = isset($_POST['room_id']) && (int)$_POST['room_id'] > 0 ? (int)$_POST['room_id'] : null;

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT a.*, p.name as patient_name, p.phone as patient_phone, t.name as therapist_name, q.queue_number,
                   COALESCE(r.room_name, 'Bed 01') as room_name
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.id = ?
        ");
        $stmt->execute([$appointmentId]);
        $appt = $stmt->fetch();

        if ($appt && $roomId) {
            // Check if another patient at the same date and time slot already occupies this bed (1 bed 1 orang)
            $stmtConflict = $pdo->prepare("
                SELECT a.id, p.name as patient_name, q.queue_number 
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                LEFT JOIN queues q ON a.id = q.appointment_id
                WHERE a.appointment_date = ? 
                AND a.start_time = ? 
                AND a.room_id = ? 
                AND a.id != ? 
                AND a.appointment_status NOT IN ('cancelled', 'no_show')
                LIMIT 1
            ");
            $stmtConflict->execute([$appt['appointment_date'], $appt['start_time'], $roomId, $appointmentId]);
            $conflict = $stmtConflict->fetch(PDO::FETCH_ASSOC);

            if ($conflict) {
                $targetBed = $pdo->query("SELECT room_name FROM treatment_rooms WHERE id = {$roomId}")->fetchColumn() ?: "Bed $roomId";
                $errMsg = "Gagal: {$targetBed} pada jam " . substr($appt['start_time'], 0, 5) . " sudah diisi oleh pasien [{$conflict['queue_number']} - {$conflict['patient_name']}]. 1 Bed hanya untuk 1 orang.";
                
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' || isset($_POST['ajax'])) {
                    App::json(['success' => false, 'error' => $errMsg], 422);
                    return;
                }
                App::setFlash('error', $errMsg);
                $referer = $_SERVER['HTTP_REFERER'] ?? '';
                App::redirect(str_contains($referer, '/admin') ? "/admin?date={$date}" : "/receptionist?date={$date}");
                return;
            }
        }

        if ($appt) {
            $stmtUp = $pdo->prepare("
                UPDATE appointments 
                SET appointment_status = ?, 
                    cancellation_reason = COALESCE(?, cancellation_reason), 
                    room_id = COALESCE(?, room_id),
                    updated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmtUp->execute([$newStatus, $reason ?: null, $roomId, $appointmentId]);

            // Queue table status mapping
            $qStatus = 'waiting';
            $calledAt = null;
            $completedAt = null;

            if ($newStatus === 'called') {
                $qStatus = 'called';
                $calledAt = date('Y-m-d H:i:s');
            } elseif ($newStatus === 'in_progress') {
                $qStatus = 'in_progress';
            } elseif ($newStatus === 'completed') {
                $qStatus = 'completed';
                $completedAt = date('Y-m-d H:i:s');
            } elseif ($newStatus === 'cancelled' || $newStatus === 'no_show') {
                $qStatus = 'skipped';
            }

            $stmtQ = $pdo->prepare("
                UPDATE queues 
                SET status = ?, 
                    called_at = COALESCE(?, called_at), 
                    completed_at = COALESCE(?, completed_at), 
                    updated_at = CURRENT_TIMESTAMP 
                WHERE appointment_id = ?
            ");
            $stmtQ->execute([$qStatus, $calledAt, $completedAt, $appointmentId]);

            // WhatsApp Notification Trigger
            if ($notifyWa && $appt['patient_phone'] && $appt['patient_phone'] !== '080000000000') {
                $targetRoomName = $appt['room_name'];
                if ($roomId) {
                    $rmNameFound = $pdo->query("SELECT room_name FROM treatment_rooms WHERE id = {$roomId}")->fetchColumn();
                    if ($rmNameFound) $targetRoomName = $rmNameFound;
                }
                if ($newStatus === 'called') {
                    $msg = "📢 *PANGGILAN ANTREAN*\n\nPasien *{$appt['patient_name']}* (Antrean *{$appt['queue_number']}*), silakan masuk ke *{$targetRoomName}* untuk tindakan terapi. Dokter *{$appt['therapist_name']}* sudah siap melayani Anda.";
                    WhatsAppCloudApiService::sendTextMessage($appt['patient_phone'], $msg);
                } elseif ($newStatus === 'completed') {
                    $msg = "Halo *{$appt['patient_name']}*,\n\nTindakan terapi akupunktur Anda telah *SELESAI*. Terima kasih telah mempercayakan kesehatan Anda kepada kami. Semoga lekas pulih!";
                    WhatsAppCloudApiService::sendTextMessage($appt['patient_phone'], $msg);
                }
            }

            App::setFlash('success', "Status pasien [{$appt['queue_number']} - {$appt['patient_name']}] diubah menjadi " . strtoupper($newStatus));
        }

        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' || isset($_POST['ajax'])) {
            App::json([
                'success' => true,
                'message' => "Status pasien " . ($appt['queue_number'] ?? '') . " diubah menjadi " . strtoupper($newStatus),
                'new_status' => $newStatus,
                'queue_number' => $appt['queue_number'] ?? '',
                'patient_name' => $appt['patient_name'] ?? ''
            ]);
            return;
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if (str_contains($referer, '/admin')) {
            App::redirect("/admin?date={$date}");
        } else {
            App::redirect("/receptionist?date={$date}");
        }
    }

    public function toggleBot(): void
    {
        AuthService::requireRole(['receptionist', 'admin', 'petugas']);
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        $isActive = (int) ($_POST['is_bot_active'] ?? 1);
        $redirectTo = $_POST['redirect_to'] ?? '/receptionist';

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT state_data FROM whatsapp_conversations WHERE id = ?");
        $stmt->execute([$convId]);
        $row = $stmt->fetch();
        $sd = json_decode($row['state_data'] ?? '{}', true) ?: [];

        if ($isActive === 1) {
            $sd['bot_interaction_count'] = 0;
            unset($sd['handover_reason'], $sd['handover_at']);
            $pdo->prepare("UPDATE whatsapp_conversations SET is_bot_active = 1, current_state = 'MAIN_MENU', state_data = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([json_encode($sd), $convId]);
        } else {
            $sd['handover_reason'] = 'staff_takeover';
            $sd['handover_at'] = date('Y-m-d H:i:s');
            $pdo->prepare("UPDATE whatsapp_conversations SET is_bot_active = 0, current_state = 'HUMAN_HANDOVER', state_data = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([json_encode($sd), $convId]);
        }

        App::setFlash('success', "Status Chatbot berhasil diubah (" . ($isActive ? 'Aktif Otomatis' : 'Petugas Mengambil Alih') . ").");
        App::redirect($redirectTo);
    }

    /**
     * Catat / Update Keluhan Pasien pada Jadwal Antrean / Matriks
     */
    public function updateComplaint(): void
    {
        AuthService::requireRole(['receptionist', 'admin', 'dokter', 'fisio', 'asisten', 'petugas']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/receptionist/timetable');
            return;
        }

        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
        $complaint = trim((string)($_POST['complaint'] ?? ''));
        $redirectTo = $_POST['redirect_to'] ?? '';

        $isAjax = isset($_POST['is_ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        if ($appointmentId <= 0) {
            if ($isAjax) {
                App::json(['success' => false, 'message' => 'ID Jadwal Antrean tidak valid.'], 400);
                return;
            }
            App::setFlash('error', 'ID Jadwal Antrean tidak valid.');
            App::redirect($redirectTo ?: '/receptionist/timetable');
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE appointments SET complaint = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$complaint, $appointmentId]);

        if ($isAjax) {
            App::json([
                'success' => true,
                'message' => 'Keluhan pasien berhasil disimpan.',
                'complaint' => $complaint
            ]);
            return;
        }

        App::setFlash('success', 'Keluhan pasien berhasil diperbarui.');
        if ($redirectTo === 'admin_timetable') {
            App::redirect('/admin/timetable');
        } else {
            App::redirect($redirectTo ?: '/receptionist/timetable');
        }
    }

    /**
     * Jadwal Matriks Pasien (Tabel Hari x Jam) - Receptionist View
     */
    public function timetable(): void
    {
        AuthService::requireRole(['receptionist', 'admin', 'petugas']);
        $weekStart = $_GET['week_start'] ?? null;
        $data = \App\Services\TimetableService::getWeekData($weekStart);

        App::view('receptionist/timetable', array_merge($data, [
            'title' => 'Jadwal Matriks Pasien (Hari x Jam) - Resepsionis',
            'rolePrefix' => '/receptionist',
            'quickBookAction' => '/receptionist/store',
            'redirectTo' => 'timetable'
        ]), 'admin');
    }

    /**
     * Catatan Tindakan & Rekam Medik Pasien (Dokter, Fisio, dan Asisten Medis)
     * Mempermudah Kasir / Resepsionis melihat rincian terapi sebelum cetak E-Nota.
     */
    public function treatments(): void
    {
        AuthService::requireRole(['receptionist', 'admin', 'petugas', 'dokter', 'fisio', 'asisten']);
        $user = AuthService::user();
        $selectedDate = $_GET['date'] ?? date('Y-m-d');
        $search = trim((string) ($_GET['q'] ?? ''));
        $rmStatus = trim((string) ($_GET['rm_status'] ?? 'all'));
        if (!in_array($rmStatus, ['all', 'filled', 'unfilled'], true)) {
            $rmStatus = 'all';
        }

        // Ensure database table for assistant activity logs
        AssistantService::ensureTableSchema();

        // 1. Patient Directory (with universal search & treatment filter)
        $patients = MedicalRecordService::getPatientDirectory($search, $rmStatus, 'treatments');
        $directorySummary = MedicalRecordService::getPatientRecordCountsSummary('treatments');

        // 2. Queue appointments for date
        $rawQueueAppointments = MedicalRecordService::getQueueAppointmentsForDate($selectedDate);
        $queueAppointments = $rawQueueAppointments;

        if ($search !== '') {
            $queueAppointments = array_values(array_filter($queueAppointments, function ($appt) use ($search) {
                return (stripos($appt['patient_name'], $search) !== false) ||
                       (stripos($appt['patient_phone'], $search) !== false) ||
                       (stripos((string) ($appt['queue_number'] ?? ''), $search) !== false) ||
                       (stripos((string) ($appt['booking_code'] ?? ''), $search) !== false);
            }));
        }

        if ($rmStatus === 'filled') {
            $queueAppointments = array_values(array_filter($queueAppointments, function ($appt) {
                return ((int) ($appt['acup_recorded'] ?? 0) > 0) || ((int) ($appt['physio_recorded'] ?? 0) > 0) || ((int) ($appt['asst_recorded'] ?? 0) > 0);
            }));
        } elseif ($rmStatus === 'unfilled') {
            $queueAppointments = array_values(array_filter($queueAppointments, function ($appt) {
                return ((int) ($appt['acup_recorded'] ?? 0) === 0) && ((int) ($appt['physio_recorded'] ?? 0) === 0) && ((int) ($appt['asst_recorded'] ?? 0) === 0);
            }));
        }

        $selectedPatientId = (int) ($_GET['patient_id'] ?? 0);
        $selectedAppointmentId = (int) ($_GET['appointment_id'] ?? 0);

        // Auto-select patient logic
        if ($selectedPatientId <= 0) {
            if ($search !== '' && !empty($patients)) {
                $selectedPatientId = (int) $patients[0]['id'];
            } elseif (!empty($queueAppointments)) {
                $selectedPatientId = (int) $queueAppointments[0]['patient_id'];
                $selectedAppointmentId = (int) $queueAppointments[0]['id'];
            } elseif (!empty($patients)) {
                $selectedPatientId = (int) $patients[0]['id'];
            }
        }

        // Try to bind appointment if patient is chosen but appointment is 0
        if ($selectedAppointmentId <= 0 && $selectedPatientId > 0) {
            foreach ($rawQueueAppointments as $qa) {
                if ((int) $qa['patient_id'] === $selectedPatientId) {
                    $selectedAppointmentId = (int) $qa['id'];
                    break;
                }
            }
        }

        // Fetch clinical profile (Dokter acupuncture records, Fisio records, etc.)
        $clinicalProfile = $selectedPatientId > 0
            ? MedicalRecordService::getPatientClinicalProfile($selectedPatientId)
            : null;

        // Fetch Assistant initial record
        $assistantRecord = $selectedPatientId > 0
            ? AssistantService::getRecordForAppointmentOrPatient($selectedAppointmentId, $selectedPatientId, $selectedDate)
            : null;

        // Fetch Assistant activity logs (multi-assistant notes for this patient on this date)
        $assistantLogs = $selectedPatientId > 0
            ? AssistantService::getActivityLogsForPatient($selectedPatientId, $selectedDate)
            : [];

        $pdo = Database::getConnection();
        // Get list of assistant users for selector
        $assistantStaff = $pdo->query("SELECT id, name, role FROM users WHERE role IN ('asisten', 'admin', 'petugas') ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

        // Get clinic services for quick matching
        $clinicServices = $pdo->query("SELECT id, service_name, price, category FROM clinic_services WHERE is_active = 1 ORDER BY category ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

        // Unified Treatment Summary (includes latest fallbacks for Doctor, Physio, and Assistant)
        $treatmentsSummary = $selectedPatientId > 0
            ? AssistantService::getTodayPatientTreatmentsSummary($selectedPatientId, $selectedDate)
            : null;

        $rolePrefix = ($user['role'] === 'admin') ? '/admin' : '/receptionist';
        $clinicalBaseUrl = $rolePrefix . '/treatments';

        App::view('receptionist/treatments', [
            'title'                 => 'Catatan Tindakan & Treatment Pasien - Klinik Dr. Lenny Tandya',
            'user'                  => $user,
            'rolePrefix'            => $rolePrefix,
            'clinicalBaseUrl'       => $clinicalBaseUrl,
            'clinicalMode'          => 'treatments',
            'rmStatus'              => $rmStatus,
            'selectedDate'          => $selectedDate,
            'formattedDate'         => SingleTherapistSchedulingService::formatIndonesianDate($selectedDate),
            'search'                => $search,
            'patients'              => $patients,
            'directorySummary'      => $directorySummary,
            'queueAppointments'     => $queueAppointments,
            'rawQueueAppointments'  => $rawQueueAppointments,
            'selectedPatientId'     => $selectedPatientId,
            'selectedAppointmentId' => $selectedAppointmentId,
            'clinicalProfile'       => $clinicalProfile,
            'assistantRecord'       => $assistantRecord,
            'assistantLogs'         => $assistantLogs,
            'assistantStaff'        => $assistantStaff,
            'clinicServices'        => $clinicServices,
            'treatmentsSummary'     => $treatmentsSummary,
        ], 'admin');
    }

    /**
     * Simpan Catatan Kegiatan / Tindakan Asisten Medis
     */
    public function saveAssistantNote(): void
    {
        AuthService::requireRole(['receptionist', 'admin', 'petugas', 'asisten', 'dokter', 'fisio']);
        $user = AuthService::user();

        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $appointmentId = !empty($_POST['appointment_id']) ? (int) $_POST['appointment_id'] : null;
        $assistantUserId = !empty($_POST['assistant_user_id']) ? (int) $_POST['assistant_user_id'] : (int) $user['id'];
        $notes = trim((string) ($_POST['activity_notes'] ?? ''));
        $title = trim((string) ($_POST['activity_title'] ?? 'Catatan Tindakan'));
        $date = !empty($_POST['activity_date']) ? $_POST['activity_date'] : date('Y-m-d');
        $time = !empty($_POST['activity_time']) ? $_POST['activity_time'] : date('H:i:s');
        $serviceId = !empty($_POST['service_id']) ? (int) $_POST['service_id'] : null;

        $redirectUrl = $_POST['redirect_back'] ?? ("/receptionist/treatments?date={$date}&patient_id={$patientId}" . ($appointmentId ? "&appointment_id={$appointmentId}" : ''));

        if ($patientId <= 0 || $notes === '') {
            App::setFlash('error', 'Catatan kegiatan atau tindakan asisten medis wajib diisi.');
            App::redirect($redirectUrl);
            return;
        }

        $res = AssistantService::addActivityLog($patientId, $appointmentId, $assistantUserId, $notes, $title, $date, $time, $serviceId);

        if ($res['success']) {
            App::setFlash('success', '✓ Catatan tindakan asisten medis berhasil ditambahkan.');
        } else {
            App::setFlash('error', '✕ ' . ($res['error'] ?? 'Gagal menyimpan catatan.'));
        }

        App::redirect($redirectUrl);
    }

    /**
     * Hapus Catatan Kegiatan Asisten Medis
     */
    public function deleteAssistantNote(): void
    {
        AuthService::requireRole(['admin']);
        $user = AuthService::user();

        $id = (int) ($_POST['log_id'] ?? 0);
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $date = $_POST['date'] ?? date('Y-m-d');
        $isAdmin = ($user['role'] === 'admin');

        if (!$isAdmin) {
            App::setFlash('error', 'Catatan tindakan asisten tidak dapat dihapus demi integritas rekam medis.');
            $redirectUrl = $_POST['redirect_back'] ?? ("/receptionist/treatments?date={$date}&patient_id={$patientId}");
            App::redirect($redirectUrl);
            return;
        }

        if (AssistantService::deleteActivityLog($id, (int) $user['id'], true)) {
            App::setFlash('success', '✓ Catatan kegiatan asisten medis berhasil dihapus oleh Administrator.');
        } else {
            App::setFlash('error', 'Gagal menghapus catatan kegiatan.');
        }

        $redirectUrl = $_POST['redirect_back'] ?? ("/receptionist/treatments?date={$date}&patient_id={$patientId}");
        App::redirect($redirectUrl);
    }

    /**
     * API Endpoint: Get Patient Treatments Summary (JSON)
     */
    public function apiPatientTreatments(): void
    {
        AuthService::requireRole(['receptionist', 'admin', 'petugas', 'dokter', 'fisio', 'asisten']);
        $patientId = (int) ($_GET['patient_id'] ?? 0);
        $date = $_GET['date'] ?? date('Y-m-d');

        if ($patientId <= 0) {
            App::json(['success' => false, 'error' => 'Patient ID required']);
            return;
        }

        $summary = AssistantService::getTodayPatientTreatmentsSummary($patientId, $date);
        App::json(['success' => true, 'data' => $summary]);
    }
}

