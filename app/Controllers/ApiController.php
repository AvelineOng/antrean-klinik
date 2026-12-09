<?php
namespace App\Controllers;

use App\Config\App;
use App\Config\Database;
use App\Models\Setting;
use App\Services\AppointmentReminderService;
use App\Services\SingleTherapistSchedulingService;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppChatbotStateMachine;
use PDO;

class ApiController
{
    /**
     * GET /api/appointments/available-slots
     */
    public function getAvailableSlots(): void
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $slots = SingleTherapistSchedulingService::getSlotsForDate($date);

        App::json([
            'success' => true,
            'date' => $date,
            'formatted_date' => SingleTherapistSchedulingService::formatIndonesianDate($date),
            'slots' => $slots
        ]);
    }

    /**
     * POST /api/appointments
     */
    public function createAppointment(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $patientId = (int) ($input['patient_id'] ?? 0);
        $date = $input['appointment_date'] ?? date('Y-m-d');
        $startTime = $input['start_time'] ?? '';
        $source = $input['registration_source'] ?? 'website';

        if ($patientId <= 0 || empty($startTime)) {
            App::json(['success' => false, 'error' => 'Field patient_id, appointment_date, and start_time are required.'], 400);
            return;
        }

        $res = SingleTherapistSchedulingService::createBookingWithLock([
            'patient_id' => $patientId,
            'appointment_date' => $date,
            'start_time' => $startTime,
            'registration_source' => $source,
            'complaint' => $input['complaint'] ?? ''
        ]);

        if (!$res['success']) {
            App::json($res, 422);
            return;
        }

        App::json($res, 201);
    }

    /**
     * GET /api/appointments/{id}
     */
    public function getAppointment(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT a.*, p.name as patient_name, p.phone as patient_phone, t.name as therapist_name, q.queue_number, q.status as queue_status
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.id = ?
        ");
        $stmt->execute([$id]);
        $appt = $stmt->fetch();

        if (!$appt) {
            App::json(['success' => false, 'error' => 'Appointment not found'], 404);
            return;
        }

        App::json(['success' => true, 'appointment' => $appt]);
    }

    /**
     * POST /api/appointments/{id}/cancel
     */
    public function cancelAppointment(int $id): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $reason = $input['cancellation_reason'] ?? 'Dibatalkan via API';

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE appointments SET appointment_status = 'cancelled', cancellation_reason = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$reason, $id]);

        $pdo->prepare("UPDATE queues SET status = 'skipped', updated_at = CURRENT_TIMESTAMP WHERE appointment_id = ?")->execute([$id]);

        App::json(['success' => true, 'message' => 'Appointment cancelled successfully']);
    }

    /**
     * POST /api/patients
     */
    public function createPatient(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');

        if (empty($name) || empty($phone)) {
            App::json(['success' => false, 'error' => 'Name and phone are required.'], 400);
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO patients (nik, name, phone, gender, birth_date, address, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([
            !empty($input['nik']) ? $input['nik'] : null,
            $name,
            $phone,
            $input['gender'] ?? 'L',
            !empty($input['birth_date']) ? $input['birth_date'] : null,
            !empty($input['address']) ? $input['address'] : null
        ]);
        $id = (int) $pdo->lastInsertId();

        App::json(['success' => true, 'patient_id' => $id, 'name' => $name, 'phone' => $phone], 201);
    }

    /**
     * GET /api/patients/{id}
     */
    public function getPatient(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
        $stmt->execute([$id]);
        $p = $stmt->fetch();

        if (!$p) {
            App::json(['success' => false, 'error' => 'Patient not found'], 404);
            return;
        }

        App::json(['success' => true, 'patient' => $p]);
    }

    /**
     * GET /api/patients/lookup?phone=081234567801
     * Instant member / registered patient lookup by phone number
     */
    public function lookupPatientByPhone(): void
    {
        $rawPhone = trim($_GET['phone'] ?? $_POST['phone'] ?? '');
        $digits = preg_replace('/[^\d]/', '', $rawPhone);

        if (strlen($digits) < 6) {
            App::json([
                'success' => false,
                'found' => false,
                'message' => 'Nomor telepon minimal 6 digit.'
            ], 400);
            return;
        }

        if (str_starts_with($digits, '62')) {
            $core = substr($digits, 2);
            $local = '0' . $core;
            $intl = $digits;
        } elseif (str_starts_with($digits, '0')) {
            $core = substr($digits, 1);
            $local = $digits;
            $intl = '62' . $core;
        } else {
            $core = $digits;
            $local = '0' . $digits;
            $intl = '62' . $digits;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT id, user_id, name, phone, gender, nik, birth_date, address
            FROM patients
            WHERE phone = ? OR phone = ? OR phone LIKE ?
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmt->execute([$local, $intl, '%' . $core . '%']);
        $patient = $stmt->fetch();

        if ($patient) {
            $date = trim((string) ($_GET['date'] ?? $_POST['date'] ?? ''));
            $existingBooking = null;
            if (!empty($date)) {
                $existingBooking = \App\Services\SingleTherapistSchedulingService::getPatientBookingOnDate((int) $patient['id'], $date, $patient['phone']);
            }

            App::json([
                'success' => true,
                'found' => true,
                'patient' => [
                    'id' => (int) $patient['id'],
                    'name' => $patient['name'],
                    'phone' => $patient['phone'],
                    'gender' => !empty($patient['gender']) ? $patient['gender'] : 'L',
                    'nik' => $patient['nik'] ?? '',
                    'address' => $patient['address'] ?? '',
                ],
                'existing_booking' => $existingBooking
            ]);
            return;
        }

        App::json([
            'success' => true,
            'found' => false,
            'message' => 'Pasien belum terdaftar (Pasien Baru).'
        ]);
    }

    /**
     * GET /api/queues/status
     */
    public function getQueueStatus(): void
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $code = $_GET['code'] ?? '';

        $pdo = Database::getConnection();
        if (!empty($code)) {
            $stmt = $pdo->prepare("
                SELECT q.*, a.booking_code, a.appointment_date, a.start_time, a.end_time, p.name as patient_name
                FROM queues q
                JOIN appointments a ON q.appointment_id = a.id
                JOIN patients p ON a.patient_id = p.id
                WHERE UPPER(a.booking_code) = UPPER(?)
            ");
            $stmt->execute([$code]);
            $queue = $stmt->fetch();
            App::json(['success' => true, 'queue' => $queue]);
            return;
        }

        // Overview of today's queue
        $stmtAll = $pdo->prepare("
            SELECT q.*, a.booking_code, a.start_time, a.end_time, p.name as patient_name
            FROM queues q
            JOIN appointments a ON q.appointment_id = a.id
            JOIN patients p ON a.patient_id = p.id
            WHERE q.queue_date = ?
            ORDER BY a.start_time ASC
        ");
        $stmtAll->execute([$date]);
        $queues = $stmtAll->fetchAll();

        App::json(['success' => true, 'date' => $date, 'queues' => $queues]);
    }

    /**
     * POST /api/queues/check-in
     */
    public function checkIn(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $code = trim($input['booking_code'] ?? '');

        if (empty($code)) {
            App::json(['success' => false, 'error' => 'booking_code is required.'], 400);
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id FROM appointments WHERE UPPER(booking_code) = UPPER(?)");
        $stmt->execute([$code]);
        $apptId = $stmt->fetchColumn();

        if (!$apptId) {
            App::json(['success' => false, 'error' => 'Booking code not found.'], 404);
            return;
        }

        $pdo->prepare("UPDATE appointments SET appointment_status = 'checked_in', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$apptId]);
        $pdo->prepare("UPDATE queues SET status = 'waiting', updated_at = CURRENT_TIMESTAMP WHERE appointment_id = ?")->execute([$apptId]);

        App::json(['success' => true, 'message' => 'Check-in successful. Patient moved to waiting room.']);
    }

    /**
     * Waiting Room TV Display Polling: GET /api/display-data
     */
    public function displayData(): void
    {
        $today = date('Y-m-d');
        $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist($today);
        $therapistName = $activeTherapist['name'] ?? Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak');

        $occupancy = SingleTherapistSchedulingService::getRoomOccupancyForDisplay($today);

        // Backward compatibility for in_progress
        $inProgress = null;
        if (!empty($occupancy['latest_called'])) {
            $inProgress = $occupancy['latest_called'];
        } else {
            foreach ($occupancy['rooms'] as $rm) {
                if ($rm['status'] === 'in_progress' && $rm['patient']) {
                    $inProgress = $rm['patient'];
                    $inProgress['room_name'] = $rm['room_name'];
                    break;
                }
            }
        }

        App::json([
            'success' => true,
            'time' => date('H:i:s'),
            'therapist_name' => $therapistName,
            'rooms' => $occupancy['rooms'],
            'stats' => $occupancy['stats'],
            'latest_called' => $occupancy['latest_called'],
            'in_progress' => $inProgress,
            'waiting_list' => $occupancy['waiting_list']
        ]);
    }

    /**
     * Interactive Chatbot Simulator: POST /api/whatsapp-simulator
     */
    public function whatsappSimulator(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $msg = trim($input['message'] ?? '');
        $fallbackPhone = '628' . substr((string) crc32(session_id() ?: (string) time()), 0, 9);
        $phone = trim($input['phone'] ?? $fallbackPhone);
        $profileName = isset($input['profile_name']) && trim((string) $input['profile_name']) !== '' ? trim((string) $input['profile_name']) : null;

        if (empty($msg)) {
            App::json(['reply' => 'Pesan kosong. Ketik MENU untuk melihat pilihan bantuan.'], 400);
            return;
        }

        // Process message through state machine
        $res = WhatsAppChatbotStateMachine::processMessage($phone, $msg, null, $profileName);

        $reply = $res['reply'];
        if ($reply === null && ($res['state'] ?? '') === 'HUMAN_HANDOVER') {
            $reply = "🧑‍💼 *(Mode Petugas Aktif)* Percakapan Anda sedang ditangani oleh petugas meja resepsionis / admin klinik. Chatbot tidak membalas otomatis agar Anda dapat mengobrol langsung dengan petugas.\n\n_Ketik *#BOT* atau *0* jika ingin mengaktifkan kembali chatbot otomatis._";
        }

        App::json([
            'success' => true,
            'user_message' => $msg,
            'reply' => $reply,
            'state' => $res['state'],
            'note' => $res['note'] ?? null,
            'time' => date('H:i')
        ]);
    }

    /**
     * Automated Cron Job Endpoint for H-12 WhatsApp Reminders: GET /api/cron/reminders
     */
    public function cronReminders(): void
    {
        $res = AppointmentReminderService::sendUpcomingReminders();

        App::json([
            'success' => true,
            'timestamp' => date('Y-m-d H:i:s'),
            'execution' => $res
        ]);
    }
}

