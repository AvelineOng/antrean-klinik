<?php
namespace App\Controllers;

use App\Config\App;
use App\Config\Database;
use App\Models\Setting;
use App\Services\AuthService;
use App\Services\SingleTherapistSchedulingService;
use App\Services\WhatsAppCloudApiService;
use App\Services\QrCodeService;
use PDO;

class BookingController
{
    public function index(): void
    {
        $selectedDate = $_GET['date'] ?? date('Y-m-d');
        if (strtotime($selectedDate) < strtotime(date('Y-m-d'))) {
            $selectedDate = date('Y-m-d');
        }

        $slots = SingleTherapistSchedulingService::getSlotsForDate($selectedDate);
        $therapist = SingleTherapistSchedulingService::getActiveTherapist($selectedDate);

        $clinicName = Setting::get('clinic_name', 'Klinik Akupunktur Sehat Holistik');
        $intervalMin = Setting::get('slot_interval_minutes', '60');
        $opStart = Setting::get('operational_start', '08:00');
        $opEnd = Setting::get('operational_end', '17:00');
        $breakStart = Setting::get('break_start', '12:00');
        $breakEnd = Setting::get('break_end', '13:00');
        $walkinReleaseHours = Setting::get('walkin_release_hours', '2');
        $currentUser = AuthService::user();
        $existingUserBooking = null;
        if ($currentUser && !empty($currentUser['patient_id'])) {
            $existingUserBooking = SingleTherapistSchedulingService::getPatientBookingOnDate((int) $currentUser['patient_id'], $selectedDate);
        }

        App::view('booking/index', [
            'selectedDate' => $selectedDate,
            'slots' => $slots,
            'therapistName' => $therapist['name'] ?? Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak'),
            'therapistTitle' => $therapist['title'] ?? '',
            'clinicName' => $clinicName,
            'intervalMin' => $intervalMin,
            'opStart' => $opStart,
            'opEnd' => $opEnd,
            'breakStart' => $breakStart,
            'breakEnd' => $breakEnd,
            'walkinReleaseHours' => $walkinReleaseHours,
            'quotaOnline' => (int) Setting::get('quota_online_per_slot', '8'),
            'quotaWalkin' => (int) Setting::get('quota_walkin_per_slot', '3'),
            'formattedDate' => SingleTherapistSchedulingService::formatIndonesianDate($selectedDate),
            'currentUser' => $currentUser,
            'existingUserBooking' => $existingUserBooking
        ], 'main');
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/booking');
            return;
        }

        $pdo = Database::getConnection();
        $patientName = trim($_POST['patient_name'] ?? '');
        $patientPhone = trim($_POST['patient_phone'] ?? '');
        $patientGender = $_POST['patient_gender'] ?? 'L';
        $patientNik = trim($_POST['patient_nik'] ?? '');
        $complaint = trim($_POST['complaint'] ?? '');
        $bookingDate = $_POST['booking_date'] ?? date('Y-m-d');
        $startTime = $_POST['start_time'] ?? '';
        $queueType = 'website';

        if (empty($patientName) || empty($patientPhone) || empty($startTime)) {
            App::setFlash('error', 'Nama lengkap, nomor WhatsApp, dan jam pelayanan wajib dipilih.');
            App::redirect("/booking?date={$bookingDate}");
            return;
        }

        // 1. Identify or register patient record
        $userId = null;
        $patientId = null;

        if (AuthService::check()) {
            $user = AuthService::user();
            $userId = (int) $user['id'];
            $patientId = $user['patient_id'] ?? null;
            // Enforce verified credentials from logged-in session (tamper-proof)
            if (!empty($user['name'])) {
                $patientName = $user['name'];
            }
            if (!empty($user['phone'])) {
                $patientPhone = $user['phone'];
            }
        }

        if (!$patientId) {
            // Find patient by phone
            $cleanPhone = WhatsAppCloudApiService::normalizePhoneNumber($patientPhone);
            $corePhone = strlen($cleanPhone) >= 8 ? substr($cleanPhone, -8) : $cleanPhone;
            $stmtP = $pdo->prepare("SELECT id, name FROM patients WHERE phone = ? OR phone = ? OR phone LIKE ? ORDER BY id DESC LIMIT 1");
            $stmtP->execute([$cleanPhone, $patientPhone, '%' . $corePhone . '%']);
            $existing = $stmtP->fetch();

            if ($existing) {
                $patientId = (int) $existing['id'];
                // Keep registered patient name intact, only update optional nik/gender if provided
                $pdo->prepare("
                    UPDATE patients 
                    SET gender = COALESCE(NULLIF(?, ''), gender), 
                        nik = COALESCE(NULLIF(?, ''), nik), 
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ")->execute([$patientGender ?: null, $patientNik ?: null, $patientId]);
            } else {
                $stmtIns = $pdo->prepare("
                    INSERT INTO patients (user_id, nik, name, phone, gender, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ");
                $stmtIns->execute([$userId, $patientNik ?: null, $patientName, $cleanPhone, $patientGender]);
                $patientId = (int) $pdo->lastInsertId();
            }
        }

        // 2. Execute Booking with Database Transaction & Concurrency Lock
        $bookingResult = SingleTherapistSchedulingService::createBookingWithLock([
            'user_id' => $userId,
            'patient_id' => $patientId,
            'appointment_date' => $bookingDate,
            'start_time' => $startTime,
            'registration_source' => $queueType,
            'complaint' => $complaint
        ]);

        if (!$bookingResult['success']) {
            $errorMessage = $bookingResult['error'];
            if (!empty($bookingResult['alternatives'])) {
                $errorMessage .= " <strong>Alternatif jam kosong:</strong> ";
                $alts = [];
                foreach (array_slice($bookingResult['alternatives'], 0, 4) as $alt) {
                    $alts[] = "{$alt['date']} ({$alt['time_range']} WIB)";
                }
                $errorMessage .= implode(', ', $alts);
            }

            App::setFlash('booking_error', $errorMessage);
            App::redirect("/booking?date={$bookingDate}");
            return;
        }

        $appt = $bookingResult['appointment'];

        // 3. Send WhatsApp Confirmation via Cloud API / Simulation
        $confirmMsg = "Halo *{$appt['patient_name']}*,\n\n" .
                      "Pendaftaran tindakan akupunktur Anda di *Klinik Tusuk Jarum* berhasil dikonfirmasi:\n\n" .
                      "📋 *No. Antrean:* {$appt['queue_number']}\n" .
                      "🏷️ *Kode Booking:* {$appt['booking_code']}\n" .
                      "👨‍⚕️ *Terapis:* {$appt['therapist_name']}\n" .
                      "📅 *Tanggal:* " . SingleTherapistSchedulingService::formatIndonesianDate($appt['appointment_date']) . "\n" .
                      "⏰ *Jam:* " . substr($appt['start_time'], 0, 5) . " - " . substr($appt['end_time'], 0, 5) . " WIB\n\n" .
                      "Harap hadir 10-15 menit sebelum jam tindakan untuk check-in. Terima kasih!";

        WhatsAppCloudApiService::sendTextMessage($appt['patient_phone'], $confirmMsg);

        App::setFlash('success', 'Pendaftaran antrean akupunktur berhasil dibuat!');
        App::redirect('/booking/success?code=' . urlencode($appt['booking_code']));
    }

    public function success(): void
    {
        $code = $_GET['code'] ?? '';
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            SELECT a.*, p.name as patient_name, p.phone as patient_phone, t.name as therapist_name, t.title as therapist_title, q.queue_number
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE UPPER(a.booking_code) = UPPER(?)
        ");
        $stmt->execute([trim($code)]);
        $booking = $stmt->fetch();

        if (!$booking) {
            App::setFlash('error', 'Kode booking tidak ditemukan.');
            App::redirect('/booking');
            return;
        }

        $qrSvg = QrCodeService::generateSvg($booking['booking_code'], 180);
        $formattedDate = SingleTherapistSchedulingService::formatIndonesianDate($booking['appointment_date']);

        // Direct wa.me link
        $waMsg = "Halo, ini konfirmasi booking akupunktur saya di Klinik:\nKode Booking: {$booking['booking_code']}\nAntrean: {$booking['queue_number']}\nTanggal: {$formattedDate} jam " . substr($booking['start_time'], 0, 5) . " WIB.";
        $clickToChatUrl = "https://wa.me/" . WhatsAppCloudApiService::normalizePhoneNumber(Setting::get('clinic_phone', '+62 818-0388-1011')) . "?text=" . urlencode($waMsg);

        App::view('booking/success', [
            'booking' => $booking,
            'formattedDate' => $formattedDate,
            'qrSvg' => $qrSvg,
            'clickToChatUrl' => $clickToChatUrl,
            'clinicName' => Setting::get('clinic_name', 'Klinik Akupunktur Sehat Holistik')
        ], 'main');
    }

    public function status(): void
    {
        $code = trim($_GET['code'] ?? '');
        $results = [];

        if (!empty($code)) {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                SELECT a.*, p.name as patient_name, p.phone as patient_phone, t.name as therapist_name, q.queue_number, q.status as queue_status
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN therapists t ON a.therapist_id = t.id
                LEFT JOIN queues q ON a.id = q.appointment_id
                WHERE UPPER(a.booking_code) = UPPER(?) OR p.phone LIKE ?
                ORDER BY a.appointment_date DESC, a.start_time DESC
            ");
            $stmt->execute([$code, '%' . $code . '%']);
            $results = $stmt->fetchAll();
        }

        App::view('booking/status', [
            'code' => $code,
            'results' => $results
        ], 'main');
    }

    public function cancel(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/booking/status');
            return;
        }

        $code = trim($_POST['booking_code'] ?? '');
        $reason = trim($_POST['cancellation_reason'] ?? 'Dibatalkan oleh pasien');

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, appointment_status FROM appointments WHERE UPPER(booking_code) = UPPER(?)");
        $stmt->execute([$code]);
        $appt = $stmt->fetch();

        if (!$appt) {
            App::setFlash('error', 'Data booking tidak ditemukan.');
            App::redirect('/booking/status');
            return;
        }

        if ($appt['appointment_status'] === 'completed') {
            App::setFlash('error', 'Jadwal yang sudah selesai dilayani tidak dapat dibatalkan.');
            App::redirect("/booking/status?code={$code}");
            return;
        }

        // Update appointment and queue
        $pdo->prepare("UPDATE appointments SET appointment_status = 'cancelled', cancellation_reason = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
            ->execute([$reason, $appt['id']]);
        $pdo->prepare("UPDATE queues SET status = 'skipped', updated_at = CURRENT_TIMESTAMP WHERE appointment_id = ?")
            ->execute([$appt['id']]);

        App::setFlash('success', 'Jadwal booking berhasil dibatalkan.');
        App::redirect("/booking/status?code={$code}");
    }
}

