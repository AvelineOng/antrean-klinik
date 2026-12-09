<?php
namespace App\Services;

use App\Config\Database;
use App\Models\Setting;
use PDO;

class AppointmentReminderService
{
    /**
     * Get the default online slot quota (default: 8 patients per slot)
     */
    public static function getDefaultOnlineQuota(): int
    {
        $quota = (int) Setting::get('quota_online_per_slot', '8');
        return ($quota > 0) ? $quota : 8;
    }

    /**
     * Send WhatsApp appointment reminders based on slot schedule (Exact H-12 Jam per slot)
     *
     * Example:
     * - Slot 08:00 - 09:00 (8 slots online) -> Reminded at 20:00 (8 malam) previous day
     * - Slot 09:00 - 10:00 (8 slots online) -> Reminded at 21:00 (9 malam) previous day
     * - Slot 10:00 - 11:00 (8 slots online) -> Reminded at 22:00 (10 malam) previous day
     *
     * @param string|null $targetDate Specific appointment date (e.g. tomorrow). If null, checks due slots automatically.
     * @param string|null $targetSlotTime Specific slot start_time (e.g. '08:00'). If null, checks all slots due now.
     * @param int|null $hoursBefore Hours ahead to remind (default 12)
     * @param int|null $batchLimit Max messages per slot (default: online quota per slot, e.g. 8)
     * @return array Result summary
     */
    public static function sendUpcomingReminders(?int $hoursBefore = null, ?int $batchLimit = null, ?string $targetDate = null, ?string $targetSlotTime = null): array
    {
        if (date_default_timezone_get() !== 'Asia/Jakarta') {
            date_default_timezone_set('Asia/Jakarta');
        }

        $pdo = Database::getConnection();

        $hours = $hoursBefore ?? (int) Setting::get('reminder_hours_before', '12');
        if ($hours <= 0) $hours = 12;

        $quotaOnline = self::getDefaultOnlineQuota();
        $limit = $batchLimit ?? (int) Setting::get('reminder_batch_limit', (string) $quotaOnline);
        if ($limit <= 0) $limit = $quotaOnline;

        // Process-level Mutex: prevent duplicate concurrent runs (e.g. cron & admin double-click)
        $lockFile = sys_get_temp_dir() . '/antrean_clinic_reminder.lock';
        $lockFp = @fopen($lockFile, 'c+');
        if ($lockFp) {
            if (!flock($lockFp, LOCK_EX | LOCK_NB)) {
                fclose($lockFp);
                return [
                    'success' => true,
                    'sent_count' => 0,
                    'batch_limit' => $limit,
                    'hours_window' => $hours,
                    'message' => 'Proses pengiriman pengingat lain sedang berjalan saat ini (dicegah agar tidak duplikat).',
                    'recipients' => []
                ];
            }
        }

        $now = time();
        $nowStr = date('Y-m-d H:i:s', $now);

        $driver = Database::getDriver();

        // Mode 1: Targeted specific date and slot
        if (!empty($targetDate) && !empty($targetSlotTime)) {
            $slotStart = substr($targetSlotTime, 0, 5) . ':00';
            $sql = "
                SELECT a.*, p.name AS patient_name, p.phone AS patient_phone, 
                       t.name AS therapist_name, q.queue_number
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                LEFT JOIN therapists t ON a.therapist_id = t.id
                LEFT JOIN queues q ON a.id = q.appointment_id
                WHERE a.appointment_status IN ('booked', 'confirmed')
                  AND a.registration_source != 'walk_in'
                  AND a.reminder_sent_at IS NULL
                  AND a.appointment_date = ?
                  AND a.start_time = ?
                ORDER BY a.id ASC
                LIMIT " . (int) $limit;
            $params = [$targetDate, $slotStart];
        } else {
            // Mode 2: Automated due reminder check
            // Appointments whose (appointment_time - 12 hours) <= NOW() and appointment_time >= NOW()
            if ($driver === 'mysql') {
                $sql = "
                    SELECT a.*, p.name AS patient_name, p.phone AS patient_phone, 
                           t.name AS therapist_name, q.queue_number
                    FROM appointments a
                    JOIN patients p ON a.patient_id = p.id
                    LEFT JOIN therapists t ON a.therapist_id = t.id
                    LEFT JOIN queues q ON a.id = q.appointment_id
                    WHERE a.appointment_status IN ('booked', 'confirmed')
                      AND a.registration_source != 'walk_in'
                      AND a.reminder_sent_at IS NULL
                      AND TIMESTAMP(CONCAT(a.appointment_date, ' ', a.start_time)) >= ?
                      AND TIMESTAMP(CONCAT(a.appointment_date, ' ', a.start_time)) - INTERVAL ? HOUR <= ?
                    ORDER BY a.appointment_date ASC, a.start_time ASC, a.id ASC
                    LIMIT " . (int) $limit;
                $params = [$nowStr, $hours, $nowStr];
            } else {
                // SQLite datetime calculation
                $futureMax = date('Y-m-d H:i:s', $now + ($hours * 3600));
                $sql = "
                    SELECT a.*, p.name AS patient_name, p.phone AS patient_phone, 
                           t.name AS therapist_name, q.queue_number
                    FROM appointments a
                    JOIN patients p ON a.patient_id = p.id
                    LEFT JOIN therapists t ON a.therapist_id = t.id
                    LEFT JOIN queues q ON a.id = q.appointment_id
                    WHERE a.appointment_status IN ('booked', 'confirmed')
                      AND a.registration_source != 'walk_in'
                      AND a.reminder_sent_at IS NULL
                      AND (a.appointment_date || ' ' || a.start_time) >= ?
                      AND (a.appointment_date || ' ' || a.start_time) <= ?
                    ORDER BY a.appointment_date ASC, a.start_time ASC, a.id ASC
                    LIMIT " . (int) $limit;
                $params = [$nowStr, $futureMax];
            }
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($upcoming)) {
            if ($lockFp) {
                flock($lockFp, LOCK_UN);
                fclose($lockFp);
            }

            $msg = (!empty($targetDate) && !empty($targetSlotTime))
                ? "Tidak ada pasien online yang perlu dikirimi pengingat untuk slot {$targetSlotTime} tanggal {$targetDate} (semua sudah pernah dikirimkan atau belum ada pendaftar)."
                : "Tidak ada jadwal antrean yang jatuh tempo pengingat H-{$hours} jam saat ini.";

            return [
                'success' => true,
                'sent_count' => 0,
                'batch_limit' => $limit,
                'hours_window' => $hours,
                'message' => $msg,
                'recipients' => []
            ];
        }

        $sentCount = 0;
        $recipients = [];
        $clinicName = Setting::get('clinic_name', 'Klinik Akupunktur Sehat Holistik');
        $therapistFallback = Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak');

        foreach ($upcoming as $appt) {
            $phone = trim((string) ($appt['patient_phone'] ?? ''));
            if ($phone === '' || $phone === '080000000000') {
                continue;
            }

            $formattedDate = SingleTherapistSchedulingService::formatIndonesianDate($appt['appointment_date']);
            $timeRange = substr($appt['start_time'], 0, 5) . ' - ' . substr($appt['end_time'], 0, 5) . ' WIB';
            $therapist = $appt['therapist_name'] ?: $therapistFallback;
            $queueNum = $appt['queue_number'] ?: 'A-01';
            $bookingCode = $appt['booking_code'];

            // Friendly Medical Reminder Message
            $message = "🔔 *PENGINGAT JADWAL TERAPI AKUPUNKTUR*\n\n" .
                       "Halo Kak *{$appt['patient_name']}*,\n\n" .
                       "Ini adalah pengingat ramah untuk jadwal terapi akupunktur Anda di *{$clinicName}*:\n\n" .
                       "📋 *No. Antrean:* {$queueNum}\n" .
                       "🏷️ *Kode Booking:* `{$bookingCode}`\n" .
                       "👨‍⚕️ *Dokter / Terapis:* {$therapist}\n" .
                       "📅 *Tanggal:* {$formattedDate}\n" .
                       "⏰ *Jam Pelayanan:* {$timeRange}\n\n" .
                       "⚠️ *Panduan Penting Sebelum Tindakan:*\n" .
                       "1. Pastikan tidak datang dalam kondisi perut kosong (sudah makan ringan 1-2 jam sebelumnya).\n" .
                       "2. Kenakan pakaian longgar dan nyaman.\n" .
                       "3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\n\n" .
                       "_(Pesan pengingat ini hanya dikirim 1x. Jika ada perubahan jadwal, silakan balas pesan ini atau ketik 0 untuk Menu Utama.)_";

            // ATOMIC ROW CLAIM: Mark appointment as reminded BEFORE sending.
            // Guarantees zero race-condition even during double-clicks or parallel cron jobs.
            $claimStmt = $pdo->prepare("UPDATE appointments SET reminder_sent_at = CURRENT_TIMESTAMP WHERE id = ? AND reminder_sent_at IS NULL");
            $claimStmt->execute([$appt['id']]);
            if ($claimStmt->rowCount() === 0) {
                // Already claimed / reminded by another process or thread, skip immediately!
                continue;
            }

            // Send via WhatsApp Gateway / Cloud API
            $sendRes = WhatsAppCloudApiService::sendTextMessage($phone, $message);

            // Log to notifications table
            try {
                $notifStmt = $pdo->prepare("
                    INSERT INTO notifications (appointment_id, recipient_phone, type, channel, content, status, sent_at, created_at)
                    VALUES (?, ?, 'appointment_reminder', 'whatsapp', ?, 'sent', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ");
                $notifStmt->execute([$appt['id'], $phone, $message]);
            } catch (\Throwable $e) {
                // Table notifications fallback
            }

            $sentCount++;
            $recipients[] = [
                'appointment_id' => $appt['id'],
                'booking_code' => $bookingCode,
                'queue_number' => $queueNum,
                'patient_name' => $appt['patient_name'],
                'phone' => $phone,
                'slot_time' => substr($appt['start_time'], 0, 5),
                'appointment_date' => $appt['appointment_date'],
                'status' => $sendRes['status'] ?? 'sent'
            ];

            // Anti-spam micro delay between messages
            if ($sentCount < count($upcoming)) {
                usleep(250000); // 0.25 second delay
            }
        }

        if ($lockFp) {
            flock($lockFp, LOCK_UN);
            fclose($lockFp);
        }

        return [
            'success' => true,
            'sent_count' => $sentCount,
            'batch_limit' => $limit,
            'hours_window' => $hours,
            'message' => "Berhasil mengirim pengingat WhatsApp ke {$sentCount} pasien sesuai kuota slot online (maksimal {$limit} pasien).",
            'recipients' => $recipients
        ];
    }

    /**
     * Get 12-Hour Slot Timeline for upcoming appointments (Tomorrow / Target Date)
     * Groups appointments by hour slot and shows exactly when each slot's 12-hour reminder is scheduled.
     */
    public static function getUpcomingSlotsTimeline(?string $targetDate = null, int $hoursBefore = 12): array
    {
        if (date_default_timezone_get() !== 'Asia/Jakarta') {
            date_default_timezone_set('Asia/Jakarta');
        }

        $pdo = Database::getConnection();
        $date = $targetDate ?: date('Y-m-d', strtotime('+1 day'));
        $now = time();

        $slots = SingleTherapistSchedulingService::getSlotsForDate($date);
        $quotaOnline = self::getDefaultOnlineQuota();

        $timeline = [];
        foreach ($slots as $s) {
            if (!empty($s['is_break'])) {
                continue;
            }

            $slotStart = $s['start_time'];
            $slotEnd = $s['end_time'];

            // Calculate exact 12-hour reminder trigger time for this slot
            // E.g. Slot at 08:00 tomorrow -> Reminder scheduled at 20:00 (8 malam) today
            $appointmentTs = strtotime("$date $slotStart");
            $reminderTs = $appointmentTs - ($hoursBefore * 3600);
            $reminderTimeStr = date('d/m/Y H:i', $reminderTs);
            $isReminderDue = ($now >= $reminderTs) && ($now < $appointmentTs);
            $isPastAppointment = ($now >= $appointmentTs);

            // Fetch online patients in this slot
            $stmtAppts = $pdo->prepare("
                SELECT a.id, a.booking_code, a.appointment_date, a.start_time, a.end_time,
                       a.reminder_sent_at, p.name AS patient_name, p.phone AS patient_phone,
                       q.queue_number
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                LEFT JOIN queues q ON a.id = q.appointment_id
                WHERE a.appointment_date = ?
                  AND a.start_time = ?
                  AND a.registration_source != 'walk_in'
                  AND a.appointment_status IN ('booked', 'confirmed')
                ORDER BY a.id ASC
            ");
            $stmtAppts->execute([$date, $slotStart]);
            $onlineAppts = $stmtAppts->fetchAll(PDO::FETCH_ASSOC);

            $bookedCount = count($onlineAppts);
            $remindedCount = count(array_filter($onlineAppts, fn($a) => !empty($a['reminder_sent_at'])));
            $pendingCount = $bookedCount - $remindedCount;

            // Determine slot status badge
            if ($bookedCount === 0) {
                $statusBadge = 'empty';
                $statusLabel = 'Belum Ada Pasien Online';
            } elseif ($isPastAppointment) {
                $statusBadge = 'past';
                $statusLabel = 'Jadwal Sudah Lewat';
            } elseif ($remindedCount === $bookedCount && $bookedCount > 0) {
                $statusBadge = 'sent';
                $statusLabel = '✓ Sudah Diingatkan (' . $remindedCount . '/' . $bookedCount . ')';
            } elseif ($isReminderDue) {
                $statusBadge = 'due';
                $statusLabel = '🔔 Waktu Pengingat Tiba (' . $pendingCount . ' siap kirim)';
            } else {
                $statusBadge = 'waiting';
                $diffHours = round(($reminderTs - $now) / 3600, 1);
                $statusLabel = '⏳ Menunggu Jam ' . date('H:i', $reminderTs) . " WIB (dalam {$diffHours} jam)";
            }

            $timeline[] = [
                'date' => $date,
                'formatted_date' => SingleTherapistSchedulingService::formatIndonesianDate($date),
                'slot_start' => $slotStart,
                'slot_end' => $slotEnd,
                'time_range' => "$slotStart - $slotEnd WIB",
                'quota_online' => $quotaOnline,
                'online_booked' => $bookedCount,
                'reminded_count' => $remindedCount,
                'pending_count' => $pendingCount,
                'reminder_scheduled_ts' => $reminderTs,
                'reminder_scheduled_at' => $reminderTimeStr,
                'reminder_scheduled_hour' => date('H:i', $reminderTs),
                'is_due' => $isReminderDue,
                'status_badge' => $statusBadge,
                'status_label' => $statusLabel,
                'patients' => $onlineAppts
            ];
        }

        return [
            'date' => $date,
            'formatted_date' => SingleTherapistSchedulingService::formatIndonesianDate($date),
            'hours_before' => $hoursBefore,
            'quota_online' => $quotaOnline,
            'timeline' => $timeline
        ];
    }

    /**
     * Get preview of upcoming appointments eligible for reminder
     */
    public static function getEligiblePreview(int $hoursBefore = 12, int $batchLimit = 8): array
    {
        if (date_default_timezone_get() !== 'Asia/Jakarta') {
            date_default_timezone_set('Asia/Jakarta');
        }

        $pdo = Database::getConnection();
        $now = time();
        $windowStart = date('Y-m-d H:i:s', $now);
        $windowEnd = date('Y-m-d H:i:s', $now + ($hoursBefore * 3600));

        $driver = Database::getDriver();
        if ($driver === 'mysql') {
            $sql = "
                SELECT a.id, a.booking_code, a.appointment_date, a.start_time, a.end_time,
                       p.name AS patient_name, p.phone AS patient_phone, 
                       t.name AS therapist_name, q.queue_number, a.reminder_sent_at
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                LEFT JOIN therapists t ON a.therapist_id = t.id
                LEFT JOIN queues q ON a.id = q.appointment_id
                WHERE a.appointment_status IN ('booked', 'confirmed')
                  AND a.registration_source != 'walk_in'
                  AND a.reminder_sent_at IS NULL
                  AND TIMESTAMP(CONCAT(a.appointment_date, ' ', a.start_time)) BETWEEN ? AND ?
                ORDER BY a.appointment_date ASC, a.start_time ASC
                LIMIT " . (int) $batchLimit;
        } else {
            $sql = "
                SELECT a.id, a.booking_code, a.appointment_date, a.start_time, a.end_time,
                       p.name AS patient_name, p.phone AS patient_phone, 
                       t.name AS therapist_name, q.queue_number, a.reminder_sent_at
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                LEFT JOIN therapists t ON a.therapist_id = t.id
                LEFT JOIN queues q ON a.id = q.appointment_id
                WHERE a.appointment_status IN ('booked', 'confirmed')
                  AND a.registration_source != 'walk_in'
                  AND a.reminder_sent_at IS NULL
                  AND (a.appointment_date || ' ' || a.start_time) BETWEEN ? AND ?
                ORDER BY a.appointment_date ASC, a.start_time ASC
                LIMIT " . (int) $batchLimit;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$windowStart, $windowEnd]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
