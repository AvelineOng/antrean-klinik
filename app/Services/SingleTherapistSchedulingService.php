<?php
namespace App\Services;

use App\Config\Database;
use App\Models\Setting;
use PDO;

class SingleTherapistSchedulingService
{
    private static bool $schemaEnsured = false;

    /**
     * Ensure clinic_schedules has optional per-day therapist_id FK column.
     */
    public static function ensureScheduleTherapistSchema(): void
    {
        if (self::$schemaEnsured) {
            return;
        }
        self::$schemaEnsured = true;

        $pdo = Database::getConnection();
        $driver = Database::getDriver();
        $hasCol = false;

        if ($driver === 'sqlite') {
            $cols = $pdo->query("PRAGMA table_info(clinic_schedules)")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cols as $c) {
                if (($c['name'] ?? '') === 'therapist_id') {
                    $hasCol = true;
                    break;
                }
            }
        } else {
            $cols = $pdo->query("SHOW COLUMNS FROM clinic_schedules LIKE 'therapist_id'")->fetchAll();
            $hasCol = !empty($cols);
        }

        if (!$hasCol) {
            $colType = ($driver === 'mysql') ? 'BIGINT UNSIGNED NULL' : 'INTEGER NULL';
            $pdo->exec("ALTER TABLE clinic_schedules ADD COLUMN therapist_id {$colType}");
        }
    }

    /**
     * List therapists / assistant practitioners available for schedule assignment.
     */
    public static function getAllTherapists(bool $onlyActive = false): array
    {
        self::ensureScheduleTherapistSchema();
        $pdo = Database::getConnection();
        $where = $onlyActive ? 'WHERE t.is_active = 1' : '';
        $sql = "
            SELECT t.*, u.email AS user_email, u.role AS user_role
            FROM therapists t
            LEFT JOIN users u ON t.user_id = u.id
            {$where}
            ORDER BY t.is_active DESC, t.id ASC
        ";
        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Resolve active handling therapist/doctor for a specific date or clinic default.
     */
    public static function getActiveTherapist(?string $date = null): array
    {
        self::ensureScheduleTherapistSchema();
        $pdo = Database::getConnection();

        if ($date !== null && $date !== '') {
            $dayOfWeek = (int) date('w', strtotime($date));
            $stmtDay = $pdo->prepare("
                SELECT t.*
                FROM clinic_schedules cs
                JOIN therapists t ON cs.therapist_id = t.id
                WHERE cs.day_of_week = ? AND cs.is_active = 1 AND t.is_active = 1
                LIMIT 1
            ");
            $stmtDay->execute([$dayOfWeek]);
            $dayTherapist = $stmtDay->fetch(PDO::FETCH_ASSOC);
            if ($dayTherapist) {
                return $dayTherapist;
            }
        }

        $defaultId = (int) Setting::get('active_therapist_id', '0');
        if ($defaultId > 0) {
            $stmtDef = $pdo->prepare("SELECT * FROM therapists WHERE id = ? AND is_active = 1 LIMIT 1");
            $stmtDef->execute([$defaultId]);
            $defTherapist = $stmtDef->fetch(PDO::FETCH_ASSOC);
            if ($defTherapist) {
                return $defTherapist;
            }
        }

        $first = $pdo->query("SELECT * FROM therapists WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if ($first) {
            return $first;
        }

        return [
            'id' => 1,
            'name' => Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak'),
            'title' => Setting::get('therapist_title', 'Dokter Spesialis Akupunktur Medik'),
            'sip_number' => '',
            'is_active' => 1,
        ];
    }

    /**
     * Create or update a doctor / assistant therapist record.
     */
    public static function saveTherapist(array $data): array
    {
        self::ensureScheduleTherapistSchema();
        $pdo = Database::getConnection();

        $id = (int) ($data['therapist_id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        $title = trim((string) ($data['title'] ?? ''));
        $sip = trim((string) ($data['sip_number'] ?? ''));
        $bio = trim((string) ($data['bio'] ?? ''));
        $userId = (int) ($data['user_id'] ?? 0);
        $userIdParam = $userId > 0 ? $userId : null;
        $isActive = isset($data['is_active']) ? (int) ((bool) $data['is_active']) : 1;

        if ($name === '' || $title === '') {
            return ['success' => false, 'error' => 'Nama dokter / asisten dan jabatan wajib diisi.'];
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE therapists
                SET user_id = ?, name = ?, title = ?, sip_number = ?, bio = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$userIdParam, $name, $title, $sip ?: null, $bio ?: null, $isActive, $id]);

            if ((int) Setting::get('active_therapist_id', '0') === $id) {
                Setting::set('therapist_name', $name);
                Setting::set('therapist_title', $title);
            }

            return ['success' => true, 'id' => $id, 'message' => "Data dokter/terapis \"{$name}\" berhasil diperbarui."];
        }

        $stmt = $pdo->prepare("
            INSERT INTO therapists (user_id, name, title, sip_number, bio, is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([$userIdParam, $name, $title, $sip ?: null, $bio ?: null, $isActive]);
        $newId = (int) $pdo->lastInsertId();

        return ['success' => true, 'id' => $newId, 'message' => "Dokter / asisten \"{$name}\" berhasil ditambahkan."];
    }

    /**
     * Get all time slots for a given date according to clinic configuration
     */
    public static function getSlotsForDate(string $date): array
    {
        if (date_default_timezone_get() !== 'Asia/Jakarta') {
            date_default_timezone_set('Asia/Jakarta');
        }
        self::ensureScheduleTherapistSchema();
        $pdo = Database::getConnection();

        // 1. Fetch clinic schedule for day of week & fallback to global queue_settings
        $dayOfWeek = (int) date('w', strtotime($date)); // 0=Sunday, 1=Monday...
        $stmtSched = $pdo->prepare("SELECT * FROM clinic_schedules WHERE day_of_week = ? LIMIT 1");
        $stmtSched->execute([$dayOfWeek]);
        $schedule = $stmtSched->fetch();

        // If this day is explicitly marked as Libur / Closed, return no slots
        if ($schedule && (int) ($schedule['is_active'] ?? 1) === 0) {
            return [];
        }

        $opStart = substr($schedule['start_time'] ?? Setting::get('operational_start', '08:00'), 0, 5);
        $opEnd = substr($schedule['end_time'] ?? Setting::get('operational_end', '17:00'), 0, 5);
        $intervalMin = (int) ($schedule['slot_interval_minutes'] ?? Setting::get('slot_interval_minutes', '60'));
        $breakStart = substr($schedule['break_start'] ?? Setting::get('break_start', '12:00'), 0, 5);
        $breakEnd = substr($schedule['break_end'] ?? Setting::get('break_end', '13:00'), 0, 5);
        $rawWalkin = json_decode($schedule['walkin_slots'] ?? Setting::get('walkin_slots', '["14:00","15:00"]'), true) ?: [];
        $walkinSlots = array_map(fn($ws) => substr((string) $ws, 0, 5), $rawWalkin);
        $releaseHours = (int) Setting::get('walkin_release_hours', '2');
        $activeTherapist = self::getActiveTherapist($date);

        // Multi-capacity Quota per Slot (Online vs Walk-In)
        $quotaOnline = (int) Setting::get('quota_online_per_slot', '8');
        if ($quotaOnline <= 0) $quotaOnline = 8;
        $quotaWalkin = (int) Setting::get('quota_walkin_per_slot', '3');
        if ($quotaWalkin < 0) $quotaWalkin = 3;
        $quotaTotal = $quotaOnline + $quotaWalkin;

        $now = time();
        $slots = [];

        $current = strtotime("$date $opStart");
        $end = strtotime("$date $opEnd");
        $breakStartTs = strtotime("$date $breakStart");
        $breakEndTs = strtotime("$date $breakEnd");

        // Fetch existing bookings for this date across all slots
        $stmtAppts = $pdo->prepare("
            SELECT a.*, p.name as patient_name, p.phone as patient_phone, t.name as therapist_name, q.queue_number, q.status as queue_status
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.appointment_date = ? 
            AND a.appointment_status NOT IN ('cancelled', 'no_show')
            ORDER BY a.start_time ASC, a.id ASC
        ");
        $stmtAppts->execute([$date]);
        $existingBookings = $stmtAppts->fetchAll();

        $bookingsByStart = [];
        $onlineBookingsByStart = [];
        $walkinBookingsByStart = [];
        foreach ($existingBookings as $b) {
            $timeKey = substr($b['start_time'], 0, 5);
            $bookingsByStart[$timeKey][] = $b;
            if (($b['registration_source'] ?? '') === 'walk_in') {
                $walkinBookingsByStart[$timeKey][] = $b;
            } else {
                $onlineBookingsByStart[$timeKey][] = $b;
            }
        }

        while ($current < $end) {
            $slotStart = date('H:i', $current);
            $slotEndTs = $current + ($intervalMin * 60);
            $slotEnd = date('H:i', $slotEndTs);

            if ($slotEndTs > $end) {
                break;
            }

            // Break time check
            $isBreak = false;
            if ($breakStartTs < $breakEndTs) {
                if (($current >= $breakStartTs && $current < $breakEndTs) ||
                    ($slotEndTs > $breakStartTs && $slotEndTs <= $breakEndTs) ||
                    ($current <= $breakStartTs && $slotEndTs >= $breakEndTs)) {
                    $isBreak = true;
                }
            }

            $allBookings = $bookingsByStart[$slotStart] ?? [];
            $onlineBookings = $onlineBookingsByStart[$slotStart] ?? [];
            $walkinBookings = $walkinBookingsByStart[$slotStart] ?? [];

            $onlineCount = count($onlineBookings);
            $walkinCount = count($walkinBookings);
            $totalCount = count($allBookings);

            $onlineRemaining = max(0, $quotaOnline - $onlineCount);
            $walkinRemaining = max(0, $quotaWalkin - $walkinCount);

            // Walk-in designation check
            $isWalkinDesignated = in_array($slotStart, $walkinSlots);

            // Release cutoff check: if current time >= slot time - releaseHours
            $slotDateTimeTs = strtotime("$date $slotStart");
            $cutoffTs = $slotDateTimeTs - ($releaseHours * 3600);
            $isWalkinReleased = ($now >= $cutoffTs);
            $isPast = ($slotDateTimeTs < $now);

            // If walk-in designated and cutoff reached, any remaining walk-in quota is unlocked for online
            $effectiveOnlineRemaining = $onlineRemaining;
            if ($isWalkinDesignated && $isWalkinReleased) {
                $effectiveOnlineRemaining += $walkinRemaining;
            }

            // Overall slot status (evaluated from patient / online booking perspective)
            $status = 'available';
            $statusLabel = "Tersedia (Sisa {$onlineRemaining} slot)";

            if ($isBreak) {
                $status = 'break';
                $statusLabel = 'Istirahat Terapis';
            } elseif ($isWalkinDesignated && !$isWalkinReleased) {
                $status = 'walkin_reserved';
                $statusLabel = 'Khusus Walk-in';
            } elseif ($effectiveOnlineRemaining <= 0) {
                $status = 'booked';
                $statusLabel = "Penuh ({$onlineCount}/{$quotaOnline} slot online)";
            } elseif ($isWalkinDesignated && $isWalkinReleased) {
                $status = 'walkin_released';
                $statusLabel = "Walk-in (Terbuka Online, Sisa {$effectiveOnlineRemaining} slot)";
            }

            $isTherapistBusy = ($effectiveOnlineRemaining <= 0 && $walkinRemaining <= 0);
            $primaryBooking = !empty($allBookings) ? $allBookings[0] : null;

            $slots[] = [
                'date' => $date,
                'start_time' => $slotStart,
                'end_time' => $slotEnd,
                'time_range' => "$slotStart - $slotEnd",
                'is_past' => $isPast,
                'is_break' => $isBreak,
                'is_walkin_designated' => $isWalkinDesignated,
                'is_walkin_released' => $isWalkinReleased,
                'is_therapist_busy' => $isTherapistBusy,
                'quota_online' => $quotaOnline,
                'quota_walkin' => $quotaWalkin,
                'quota_total' => $quotaTotal,
                'online_booked' => $onlineCount,
                'walkin_booked' => $walkinCount,
                'total_booked' => $totalCount,
                'online_remaining' => $onlineRemaining,
                'walkin_remaining' => $walkinRemaining,
                'effective_online_remaining' => $effectiveOnlineRemaining,
                'bookings' => $allBookings,
                'online_bookings' => $onlineBookings,
                'walkin_bookings' => $walkinBookings,
                'booking' => $primaryBooking,
                'therapist_id' => $primaryBooking['therapist_id'] ?? $activeTherapist['id'],
                'therapist_name' => $primaryBooking['therapist_name'] ?? $activeTherapist['name'],
                'status' => $status,
                'status_label' => $statusLabel
            ];

            $current = $slotEndTs;
        }

        return $slots;
    }

    /**
     * Check if a patient already has an active appointment on a given date (1 person per day rule)
     */
    public static function getPatientBookingOnDate(int $patientId, string $date, ?string $phone = null, ?string $nik = null, ?PDO $pdo = null): ?array
    {
        $pdo = $pdo ?? Database::getConnection();
        if ($patientId <= 0 && empty($phone) && empty($nik)) {
            return null;
        }

        $patientName = '';
        if ($patientId > 0 && (empty($phone) || empty($nik))) {
            $stmtPat = $pdo->prepare("SELECT id, name, phone, nik FROM patients WHERE id = ?");
            $stmtPat->execute([$patientId]);
            $pat = $stmtPat->fetch(PDO::FETCH_ASSOC);
            if ($pat) {
                $phone = $phone ?: $pat['phone'];
                $nik = $nik ?: $pat['nik'];
                $patientName = $pat['name'];
            }
        }

        $dupConditions = [];
        $dupParams = [];

        if ($patientId > 0) {
            $dupConditions[] = "a.patient_id = ?";
            $dupParams[] = $patientId;
        }

        if (!empty($phone)) {
            $cleanDigits = preg_replace('/[^\d]/', '', $phone);
            if (strlen($cleanDigits) >= 8) {
                $core = substr($cleanDigits, -8);
                if (!empty($patientName)) {
                    $dupConditions[] = "(p.phone LIKE ? AND LOWER(TRIM(p.name)) = LOWER(TRIM(?)))";
                    $dupParams[] = '%' . $core . '%';
                    $dupParams[] = $patientName;
                } else {
                    $dupConditions[] = "p.phone LIKE ?";
                    $dupParams[] = '%' . $core . '%';
                }
            }
        }

        if (!empty($nik)) {
            $dupConditions[] = "p.nik = ?";
            $dupParams[] = $nik;
        }

        if (empty($dupConditions)) {
            return null;
        }

        $whereDup = implode(' OR ', $dupConditions);
        $stmt = $pdo->prepare("
            SELECT a.id, a.booking_code, a.start_time, a.end_time, a.appointment_status, 
                   a.registration_source, p.name as patient_name, q.queue_number
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN queues q ON q.appointment_id = a.id
            WHERE a.appointment_date = ?
              AND ({$whereDup})
              AND a.appointment_status NOT IN ('cancelled', 'no_show')
            ORDER BY a.id DESC
            LIMIT 1
        ");
        $stmt->execute(array_merge([$date], $dupParams));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Validate and create an appointment using Database Transactions and Strict Locking
     * Enforces Single Therapist Scheduling (1 patient per time slot)
     */
    public static function createBookingWithLock(array $data): array
    {
        return Database::transaction(function (PDO $pdo) use ($data) {
            $date = $data['appointment_date'];
            $startTime = substr($data['start_time'], 0, 5);
            $queueType = $data['registration_source'] ?? 'website'; // 'website', 'whatsapp', 'walk_in'
            $patientId = (int) ($data['patient_id'] ?? 0);

            // 0. ENFORCE 1 PENDAFTARAN PER PASIEN PER HARI (PENGAMAN ANTI-DUPLIKAT)
            if ($patientId > 0) {
                $existingBooking = self::getPatientBookingOnDate($patientId, $date, null, null, $pdo);
                if ($existingBooking) {
                    $pName = $existingBooking['patient_name'] ?? 'Pasien';
                    $bCode = $existingBooking['booking_code'] ?? '-';
                    $qNum = !empty($existingBooking['queue_number']) ? " (No. Antrean: {$existingBooking['queue_number']})" : "";
                    $timeStr = substr($existingBooking['start_time'], 0, 5) . " - " . substr($existingBooking['end_time'], 0, 5) . " WIB";
                    $formattedDate = self::formatIndonesianDate($date);

                    return [
                        'success' => false,
                        'error_code' => 'DUPLICATE_SAME_DAY_BOOKING',
                        'error' => "Pasien '{$pName}' sudah terdaftar untuk tanggal {$formattedDate} pada jam {$timeStr}{$qNum} dengan Kode Booking: {$bCode}. Setiap pasien hanya boleh mendaftar 1 kali per hari.",
                        'existing_appointment' => $existingBooking
                    ];
                }
            }

            // Resolve active schedule & therapist for the requested date
            $dayOfWeek = (int) date('w', strtotime($date));
            $stmtSched = $pdo->prepare("SELECT * FROM clinic_schedules WHERE day_of_week = ? LIMIT 1");
            $stmtSched->execute([$dayOfWeek]);
            $schedule = $stmtSched->fetch();

            if ($schedule && (int) ($schedule['is_active'] ?? 1) === 0) {
                return [
                    'success' => false,
                    'error_code' => 'CLOSED_DAY',
                    'error' => 'Klinik tutup / libur praktik pada tanggal tersebut. Silakan pilih hari operasional lain.',
                    'alternatives' => self::getAlternativeSlots($date, $queueType)
                ];
            }

            $activeTherapist = self::getActiveTherapist($date);

            // Interval and End Time Calculation
            $intervalMin = (int) ($schedule['slot_interval_minutes'] ?? Setting::get('slot_interval_minutes', '60'));
            $endTime = date('H:i', strtotime("$date $startTime +{$intervalMin} minutes"));

            // 0b. Check Per-Day Opening & Closing Hours
            $dayStart = substr($schedule['start_time'] ?? Setting::get('operational_start', '08:00'), 0, 5);
            $dayEnd = substr($schedule['end_time'] ?? Setting::get('operational_end', '17:00'), 0, 5);
            if ($startTime < $dayStart || $endTime > $dayEnd) {
                return [
                    'success' => false,
                    'error_code' => 'OUTSIDE_HOURS',
                    'error' => "Jam {$startTime} - {$endTime} WIB berada di luar jam operasional praktik pada hari tersebut ({$dayStart} - {$dayEnd} WIB).",
                    'alternatives' => self::getAlternativeSlots($date, $queueType)
                ];
            }

            // 1. Check Date & Past Slot Time (Asia/Jakarta)
            if (date_default_timezone_get() !== 'Asia/Jakarta') {
                date_default_timezone_set('Asia/Jakarta');
            }
            $slotTs = strtotime("$date $startTime");
            $now = time();
            if ($slotTs < $now) {
                return [
                    'success' => false,
                    'error_code' => 'PAST_TIME',
                    'error' => 'Jadwal yang dipilih sudah lewat waktu saat ini.',
                    'alternatives' => self::getAlternativeSlots($date, $queueType)
                ];
            }

            // 2. Check Break Time
            $breakStart = substr($schedule['break_start'] ?? Setting::get('break_start', '12:00'), 0, 5);
            $breakEnd = substr($schedule['break_end'] ?? Setting::get('break_end', '13:00'), 0, 5);
            if ($breakStart < $breakEnd && (
                ($startTime >= $breakStart && $startTime < $breakEnd) ||
                ($endTime > $breakStart && $endTime <= $breakEnd)
            )) {
                return [
                    'success' => false,
                    'error_code' => 'BREAK_TIME',
                    'error' => "Jam {$startTime} - {$endTime} merupakan waktu istirahat terapis.",
                    'alternatives' => self::getAlternativeSlots($date, $queueType)
                ];
            }

            // 3. Check Walk-in Quota Cutoff for Online/WhatsApp bookings
            $rawWalkin = json_decode($schedule['walkin_slots'] ?? Setting::get('walkin_slots', '["14:00","15:00"]'), true) ?: [];
            $walkinSlots = array_map(fn($ws) => substr((string) $ws, 0, 5), $rawWalkin);
            $releaseHours = (int) Setting::get('walkin_release_hours', '2');
            $isWalkinSlot = in_array($startTime, $walkinSlots);

            if (($queueType === 'website' || $queueType === 'whatsapp') && $isWalkinSlot) {
                $cutoffTs = $slotTs - ($releaseHours * 3600);
                if ($now < $cutoffTs) {
                    $relTime = date('H:i', $cutoffTs);
                    $relDate = date('d/m/Y', $cutoffTs);
                    return [
                        'success' => false,
                        'error_code' => 'WALKIN_ONLY_RESTRICTED',
                        'error' => "Slot jam {$startTime} WIB saat ini dikhususkan untuk pasien Walk-in (Pendaftaran di Tempat). Slot ini baru dibuka untuk pendaftaran online/WhatsApp jika belum terisi pada {$relDate} pukul {$relTime} WIB.",
                        'alternatives' => self::getAlternativeSlots($date, $queueType)
                    ];
                }
            }

            // 4. CAPACITY & QUOTA ENFORCEMENT PER SLOT (ONLINE VS WALKIN):
            $quotaOnline = (int) Setting::get('quota_online_per_slot', '8');
            if ($quotaOnline <= 0) $quotaOnline = 8;
            $quotaWalkin = (int) Setting::get('quota_walkin_per_slot', '3');
            if ($quotaWalkin < 0) $quotaWalkin = 3;

            $isWalkin = ($queueType === 'walk_in');

            if ($isWalkin) {
                // Check Walk-in quota for this slot
                $stmtCheck = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM appointments 
                    WHERE appointment_date = ? 
                    AND start_time = ? 
                    AND registration_source = 'walk_in'
                    AND appointment_status NOT IN ('cancelled', 'no_show')
                ");
                $stmtCheck->execute([$date, $startTime]);
                $currentWalkinCount = (int) $stmtCheck->fetchColumn();

                if ($currentWalkinCount >= $quotaWalkin) {
                    return [
                        'success' => false,
                        'error_code' => 'WALKIN_QUOTA_FULL',
                        'error' => "Mohon maaf, kuota pasien Walk-in untuk jam {$startTime} - {$endTime} WIB sudah penuh (maksimal {$quotaWalkin} pasien walk-in per jam). Silakan pilih jam pelayanan lain.",
                        'alternatives' => self::getAlternativeSlots($date, $queueType)
                    ];
                }
            } else {
                // Online booking (Website or WhatsApp)
                $stmtCheck = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM appointments 
                    WHERE appointment_date = ? 
                    AND start_time = ? 
                    AND registration_source != 'walk_in'
                    AND appointment_status NOT IN ('cancelled', 'no_show')
                ");
                $stmtCheck->execute([$date, $startTime]);
                $currentOnlineCount = (int) $stmtCheck->fetchColumn();

                if ($currentOnlineCount >= $quotaOnline) {
                    return [
                        'success' => false,
                        'error_code' => 'THERAPIST_BUSY',
                        'error' => "Mohon maaf, kuota pendaftaran online untuk jam {$startTime} - {$endTime} WIB sudah penuh (maksimal {$quotaOnline} pasien online per jam). Silakan pilih slot jam lain yang masih tersedia.",
                        'alternatives' => self::getAlternativeSlots($date, $queueType)
                    ];
                }
            }

            // Check total active bed capacity for this slot (1 bed 1 orang)
            $allBeds = $pdo->query("SELECT id FROM treatment_rooms WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
            $allBedIds = array_map('intval', $allBeds);
            if (empty($allBedIds)) {
                $allBedIds = [1, 2, 3, 4, 5, 6, 7, 8];
            }

            $stmtUsedBeds = $pdo->prepare("
                SELECT room_id FROM appointments 
                WHERE appointment_date = ? 
                AND start_time = ? 
                AND appointment_status NOT IN ('cancelled', 'no_show')
            ");
            $stmtUsedBeds->execute([$date, $startTime]);
            $usedBedIds = array_map('intval', $stmtUsedBeds->fetchAll(PDO::FETCH_COLUMN));

            if (count($usedBedIds) >= count($allBedIds)) {
                return [
                    'success' => false,
                    'error_code' => 'BEDS_FULL',
                    'error' => "Mohon maaf, semua " . count($allBedIds) . " Bed untuk jam {$startTime} - {$endTime} WIB sudah terisi penuh (1 bed hanya untuk 1 orang). Silakan pilih jam pelayanan lain.",
                    'alternatives' => self::getAlternativeSlots($date, $queueType)
                ];
            }

            // Assign unique bed for this slot: "1 bed 1 orang"
            $roomId = (int) ($data['room_id'] ?? 0);
            if ($roomId > 0 && in_array($roomId, $usedBedIds, true)) {
                $roomId = 0; // Requested bed is already occupied in this slot, pick next available
            }

            if ($roomId <= 0) {
                foreach ($allBedIds as $bId) {
                    if (!in_array($bId, $usedBedIds, true)) {
                        $roomId = $bId;
                        break;
                    }
                }
                if ($roomId <= 0) {
                    $roomId = (int) $allBedIds[0];
                }
            }

            // 5. Get Assigned Therapist ID for this date
            $therapistId = (int) ($data['therapist_id'] ?? $activeTherapist['id'] ?? 1);
            if ($therapistId <= 0) $therapistId = 1;

            // 6. Generate Unique Booking Code (KJ-001 or KJ-YYYYMMDD-NNN)
            $dateStr = date('Ymd', strtotime($date));
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = ?");
            $stmtCount->execute([$date]);
            $seq = (int) $stmtCount->fetchColumn() + 1;
            $chkCode = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE booking_code = ?");

            $bookingCode = sprintf("KJ-%03d", $seq);
            $chkCode->execute([$bookingCode]);
            if ((int) $chkCode->fetchColumn() > 0) {
                while (true) {
                    $bookingCode = sprintf("KJ-%s-%03d", $dateStr, $seq);
                    $chkCode->execute([$bookingCode]);
                    if ((int) $chkCode->fetchColumn() === 0) {
                        break;
                    }
                    $seq++;
                }
            }

            // 7. Generate Queue Number (A-01 for online/whatsapp, W-01 for walk-in)
            $prefix = ($queueType === 'walk_in') ? 'W' : 'A';
            $stmtQueueCount = $pdo->prepare("
                SELECT COUNT(*) FROM appointments 
                WHERE appointment_date = ? AND registration_source " . ($queueType === 'walk_in' ? "= 'walk_in'" : "!= 'walk_in'")
            );
            $stmtQueueCount->execute([$date]);
            $queueSeq = (int) $stmtQueueCount->fetchColumn() + 1;
            $queueNumber = sprintf("%s-%02d", $prefix, $queueSeq);

            // 8. Insert Appointment
            $status = ($queueType === 'walk_in') ? 'waiting' : 'booked';
            $stmtInsert = $pdo->prepare("
                INSERT INTO appointments (
                    patient_id, therapist_id, room_id, appointment_date, 
                    start_time, end_time, booking_code, registration_source, 
                    appointment_status, complaint, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmtInsert->execute([
                $data['patient_id'],
                $therapistId,
                $roomId,
                $date,
                $startTime,
                $endTime,
                $bookingCode,
                $queueType,
                $status,
                $data['complaint'] ?? ''
            ]);
            $appointmentId = (int) $pdo->lastInsertId();

            // 9. Insert Queue
            $stmtQueue = $pdo->prepare("
                INSERT INTO queues (appointment_id, queue_number, queue_date, status, created_at, updated_at)
                VALUES (?, ?, ?, 'waiting', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmtQueue->execute([$appointmentId, $queueNumber, $date]);

            // 10. Audit Log
            $stmtAudit = $pdo->prepare("
                INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_values, ip_address, created_at)
                VALUES (?, ?, 'appointment', ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $stmtAudit->execute([
                $data['user_id'] ?? null,
                "CREATE_APPOINTMENT_{$queueType}",
                $appointmentId,
                json_encode([
                    'booking_code' => $bookingCode,
                    'queue_number' => $queueNumber,
                    'date' => $date,
                    'time' => $startTime,
                    'room_id' => $roomId
                ]),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            // Fetch complete appointment details
            $stmtFull = $pdo->prepare("
                SELECT a.*, p.name as patient_name, p.phone as patient_phone, t.name as therapist_name, q.queue_number
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN therapists t ON a.therapist_id = t.id
                JOIN queues q ON a.id = q.appointment_id
                WHERE a.id = ?
            ");
            $stmtFull->execute([$appointmentId]);
            $fullAppt = $stmtFull->fetch();

            return [
                'success' => true,
                'appointment' => $fullAppt,
                'booking_code' => $bookingCode,
                'queue_number' => $queueNumber,
                'message' => 'Pendaftaran berhasil dikonfirmasi!'
            ];
        });
    }

    /**
     * Find alternative available slots
     */
    public static function getAlternativeSlots(string $targetDate, string $queueType = 'website', int $limit = 5): array
    {
        $alternatives = [];
        $dates = [
            $targetDate,
            date('Y-m-d', strtotime("$targetDate +1 day")),
            date('Y-m-d', strtotime("$targetDate +2 days")),
            date('Y-m-d', strtotime("$targetDate +3 days")),
        ];

        foreach ($dates as $d) {
            $slots = self::getSlotsForDate($d);
            foreach ($slots as $s) {
                if ($s['is_past']) continue;

                $canBook = false;
                if ($queueType === 'walk_in') {
                    if (($s['walkin_remaining'] ?? 1) > 0 && ($s['status'] === 'available' || $s['status'] === 'walkin_reserved' || $s['status'] === 'walkin_released')) {
                        $canBook = true;
                    }
                } else {
                    if (($s['effective_online_remaining'] ?? ($s['online_remaining'] ?? 1)) > 0 && ($s['status'] === 'available' || $s['status'] === 'walkin_released')) {
                        $canBook = true;
                    }
                }

                if ($canBook) {
                    $alternatives[] = [
                        'date' => $d,
                        'formatted_date' => self::formatIndonesianDate($d),
                        'start_time' => $s['start_time'],
                        'end_time' => $s['end_time'],
                        'time_range' => $s['time_range'],
                        'status' => $s['status'],
                        'status_label' => $s['status_label']
                    ];
                    if (count($alternatives) >= $limit) {
                        return $alternatives;
                    }
                }
            }
        }

        return $alternatives;
    }

    public static function formatIndonesianDate(string $date): string
    {
        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $ts = strtotime($date);
        $dayName = $days[(int) date('w', $ts)];
        $dayNum = date('j', $ts);
        $monthName = $months[(int) date('n', $ts)];
        $year = date('Y', $ts);

        return "$dayName, $dayNum $monthName $year";
    }

    /**
     * Ensure every appointment in the same date and time slot has a unique Bed (1 bed 1 orang).
     */
    public static function ensureUniqueBedAssignments(string $date): void
    {
        $pdo = Database::getConnection();

        $rooms = $pdo->query("SELECT id FROM treatment_rooms WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
        $allBedIds = array_map('intval', $rooms);
        if (empty($allBedIds)) return;

        $slots = $pdo->prepare("
            SELECT start_time 
            FROM appointments 
            WHERE appointment_date = ? 
            AND appointment_status NOT IN ('cancelled', 'no_show')
            GROUP BY start_time
        ");
        $slots->execute([$date]);
        $startTimes = $slots->fetchAll(PDO::FETCH_COLUMN);

        foreach ($startTimes as $t) {
            $stmtAppts = $pdo->prepare("
                SELECT id, room_id, appointment_status 
                FROM appointments 
                WHERE appointment_date = ? 
                AND start_time = ? 
                AND appointment_status NOT IN ('cancelled', 'no_show')
                ORDER BY 
                    CASE 
                        WHEN appointment_status = 'called' THEN 1
                        WHEN appointment_status = 'in_progress' THEN 2
                        WHEN appointment_status = 'checked_in' THEN 3
                        WHEN appointment_status = 'waiting' THEN 4
                        ELSE 5 
                    END ASC,
                    id ASC
            ");
            $stmtAppts->execute([$date, $t]);
            $appts = $stmtAppts->fetchAll(PDO::FETCH_ASSOC);

            $usedInSlot = [];
            $needsReassignment = [];

            // Pass 1: Keep non-colliding bed assignments (prioritizing called and in_progress patients)
            foreach ($appts as $a) {
                $rId = (int)$a['room_id'];
                if ($rId > 0 && in_array($rId, $allBedIds, true) && !in_array($rId, $usedInSlot, true)) {
                    $usedInSlot[] = $rId;
                } else {
                    $needsReassignment[] = $a;
                }
            }

            // Pass 2: Reassign colliding appointments to the next available bed
            foreach ($needsReassignment as $a) {
                foreach ($allBedIds as $bId) {
                    if (!in_array($bId, $usedInSlot, true)) {
                        $usedInSlot[] = $bId;
                        $pdo->prepare("UPDATE appointments SET room_id = ? WHERE id = ?")->execute([$bId, $a['id']]);
                        break;
                    }
                }
            }
        }
    }

    /**
     * Clean and concise Bed Title Formatter for TV Monitor & UI
     * e.g. "Ruang Terapi Akupunktur A (Lotus)" -> "Bed 01 • Lotus"
     */
    public static function formatBedDisplayName(string $name, int|string $id): string
    {
        $idNum = str_pad((string)$id, 2, '0', STR_PAD_LEFT);
        $hasVip = (stripos($name, 'VIP') !== false);

        if (preg_match('/Bed\s*0?(\d+)/i', $name, $m)) {
            $num = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            if (preg_match('/\(([^)]+)\)/', $name, $sub)) {
                $alias = trim($sub[1]);
                if ($hasVip && stripos($alias, 'VIP') === false) {
                    $alias = 'VIP ' . $alias;
                }
                return "Bed {$num} • {$alias}";
            }
            return $hasVip ? "Bed {$num} • VIP" : "Bed {$num}";
        }
        if (preg_match('/\(([^)]+)\)/', $name, $sub)) {
            $alias = trim($sub[1]);
            if ($hasVip && stripos($alias, 'VIP') === false) {
                $alias = 'VIP ' . $alias;
            }
            return "Bed {$idNum} • {$alias}";
        }
        if ($hasVip) {
            return "Bed {$idNum} • VIP";
        }
        return mb_strlen($name) > 16 ? "Bed {$idNum}" : $name;
    }

    /**
     * Get Room & Bed Occupancy for Waiting Room TV Display
     * (Displays all 8 beds/bilik, who is in which room, who is called, and who has entered and is still inside the room)
     */
    public static function getRoomOccupancyForDisplay(string $date): array
    {
        $pdo = Database::getConnection();

        // 0. Ensure unique bed assignments for this date: 1 bed 1 orang
        self::ensureUniqueBedAssignments($date);

        // 1. Fetch all active treatment rooms (e.g. 8 beds/bilik)
        $rooms = $pdo->query("SELECT * FROM treatment_rooms WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        // Ensure all 8 beds are always available for the 8-bed clinic setup
        if (count($rooms) < 8) {
            $defaultBeds = [
                1 => ['Bed 01 (Lotus)', 'BED-01'],
                2 => ['Bed 02 (Bambu)', 'BED-02'],
                3 => ['Bed 03 (VIP Ginseng)', 'BED-03'],
                4 => ['Bed 04 (Melati)', 'BED-04'],
                5 => ['Bed 05 (Lavender)', 'BED-05'],
                6 => ['Bed 06 (Cendana)', 'BED-06'],
                7 => ['Bed 07 (Kenanga)', 'BED-07'],
                8 => ['Bed 08 (Kemuning)', 'BED-08'],
            ];
            $existingIds = array_map(fn($r) => (int)$r['id'], $rooms);
            foreach ($defaultBeds as $bedId => $bedInfo) {
                if (!in_array($bedId, $existingIds, true)) {
                    try {
                        $pdo->prepare("INSERT INTO treatment_rooms (id, room_name, room_code, description, capacity, is_active) VALUES (?, ?, ?, 'Bilik terapi akupunktur & komplementer', 1, 1)")
                            ->execute([$bedId, $bedInfo[0], $bedInfo[1]]);
                    } catch (\Throwable $e) {}
                }
            }
            $rooms = $pdo->query("SELECT * FROM treatment_rooms WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

            // In-memory padding if DB write was constrained
            if (count($rooms) < 8) {
                $existingIds = array_map(fn($r) => (int)$r['id'], $rooms);
                for ($i = 1; $i <= 8; $i++) {
                    if (!in_array($i, $existingIds, true)) {
                        $info = $defaultBeds[$i] ?? ["Bed " . str_pad((string)$i, 2, '0', STR_PAD_LEFT), "BED-" . str_pad((string)$i, 2, '0', STR_PAD_LEFT)];
                        $rooms[] = [
                            'id' => $i,
                            'room_name' => $info[0],
                            'room_code' => $info[1],
                            'description' => 'Bilik terapi akupunktur & komplementer',
                            'capacity' => 1,
                            'is_active' => 1
                        ];
                    }
                }
                usort($rooms, fn($a, $b) => (int)$a['id'] <=> (int)$b['id']);
            }
        }

        // 2. Fetch today's appointments
        $stmt = $pdo->prepare("
            SELECT a.*, p.name as patient_name, p.phone as patient_phone, 
                   t.name as therapist_name, r.room_name, r.room_code,
                   q.queue_number, q.status as queue_status, q.called_at
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.appointment_date = ? 
            AND a.appointment_status NOT IN ('cancelled', 'no_show')
            ORDER BY a.start_time ASC, q.queue_number ASC
        ");
        $stmt->execute([$date]);
        $allBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Initialize room slots
        $roomOccupancy = [];
        foreach ($rooms as $room) {
            $rId = (int)$room['id'];
            $roomOccupancy[$rId] = [
                'room_id' => $rId,
                'room_name' => $room['room_name'],
                'display_name' => self::formatBedDisplayName($room['room_name'], $rId),
                'room_code' => $room['room_code'],
                'description' => $room['description'] ?? '',
                'status' => 'empty', // 'empty' (tersedia), 'called' (dipanggil masuk), 'in_progress' (sedang terapi di kamar)
                'status_label' => 'Kosong / Siap Digunakan',
                'patient' => null
            ];
        }

        $activeAppointments = [];
        $waitingList = [];
        $latestCalled = null;

        foreach ($allBookings as $b) {
            $st = $b['appointment_status'];
            if ($st === 'called' || $st === 'in_progress') {
                $activeAppointments[] = $b;
                if ($st === 'called' && (!$latestCalled || ($b['called_at'] ?? '') >= ($latestCalled['called_at'] ?? ''))) {
                    $latestCalled = $b;
                }
            } elseif (in_array($st, ['booked', 'checked_in', 'waiting'])) {
                $statusLabel = 'Terjadwal';
                if ($st === 'waiting') $statusLabel = 'Menunggu';
                elseif ($st === 'checked_in') $statusLabel = 'Sudah Tiba';

                $waitingList[] = [
                    'id' => (int)$b['id'],
                    'queue_number' => $b['queue_number'],
                    'patient_name' => $b['patient_name'],
                    'start_time' => substr($b['start_time'], 0, 5),
                    'end_time' => substr($b['end_time'], 0, 5),
                    'registration_source' => $b['registration_source'],
                    'queue_type' => $b['registration_source'],
                    'appointment_status' => $b['appointment_status'],
                    'status_label' => $statusLabel
                ];
            }
        }

        // Pass 1: Match patients that already have an explicit valid room_id
        $unassigned = [];
        foreach ($activeAppointments as $appt) {
            $rId = (int)($appt['room_id'] ?? 0);
            if ($rId > 0 && isset($roomOccupancy[$rId]) && $roomOccupancy[$rId]['status'] === 'empty') {
                $roomOccupancy[$rId]['status'] = $appt['appointment_status'];
                $roomOccupancy[$rId]['status_label'] = $appt['appointment_status'] === 'called' ? 'Sedang Dipanggil' : 'Sedang Terapi di Kamar';
                $roomOccupancy[$rId]['patient'] = [
                    'id' => (int)$appt['id'],
                    'queue_number' => $appt['queue_number'],
                    'patient_name' => $appt['patient_name'],
                    'booking_code' => $appt['booking_code'],
                    'start_time' => substr($appt['start_time'], 0, 5),
                    'end_time' => substr($appt['end_time'], 0, 5),
                    'registration_source' => $appt['registration_source'],
                    'appointment_status' => $appt['appointment_status'],
                    'therapist_name' => $appt['therapist_name'] ?? ''
                ];
            } else {
                $unassigned[] = $appt;
            }
        }

        // Pass 2: Allocate any collision/unassigned to the next available empty room
        foreach ($unassigned as $appt) {
            foreach ($roomOccupancy as $rId => &$rData) {
                if ($rData['status'] === 'empty') {
                    $rData['status'] = $appt['appointment_status'];
                    $rData['status_label'] = $appt['appointment_status'] === 'called' ? 'Sedang Dipanggil' : 'Sedang Terapi di Kamar';
                    $rData['patient'] = [
                        'id' => (int)$appt['id'],
                        'queue_number' => $appt['queue_number'],
                        'patient_name' => $appt['patient_name'],
                        'booking_code' => $appt['booking_code'],
                        'start_time' => substr($appt['start_time'], 0, 5),
                        'end_time' => substr($appt['end_time'], 0, 5),
                        'registration_source' => $appt['registration_source'],
                        'appointment_status' => $appt['appointment_status'],
                        'therapist_name' => $appt['therapist_name'] ?? ''
                    ];
                    // Update database for persistence
                    $pdo->prepare("UPDATE appointments SET room_id = ? WHERE id = ?")->execute([$rId, $appt['id']]);
                    break;
                }
            }
            unset($rData);
        }

        // Stats calculation
        $occupiedCount = count(array_filter($roomOccupancy, fn($r) => $r['status'] === 'in_progress'));
        $calledCount = count(array_filter($roomOccupancy, fn($r) => $r['status'] === 'called'));
        $emptyCount = count(array_filter($roomOccupancy, fn($r) => $r['status'] === 'empty'));

        // If latestCalled room is needed:
        $latestCalledRoom = null;
        if ($latestCalled) {
            foreach ($roomOccupancy as $r) {
                if (($r['patient']['id'] ?? 0) === (int)$latestCalled['id']) {
                    $latestCalledRoom = $r;
                    break;
                }
            }
        }

        return [
            'date' => $date,
            'rooms' => array_values($roomOccupancy),
            'stats' => [
                'total_rooms' => count($roomOccupancy),
                'occupied_rooms' => $occupiedCount,
                'called_rooms' => $calledCount,
                'empty_rooms' => $emptyCount,
                'waiting_count' => count($waitingList)
            ],
            'latest_called' => $latestCalled ? [
                'id' => (int)$latestCalled['id'],
                'queue_number' => $latestCalled['queue_number'],
                'patient_name' => $latestCalled['patient_name'],
                'booking_code' => $latestCalled['booking_code'],
                'start_time' => substr($latestCalled['start_time'], 0, 5),
                'end_time' => substr($latestCalled['end_time'], 0, 5),
                'room_id' => $latestCalledRoom['room_id'] ?? (int)$latestCalled['room_id'],
                'room_name' => $latestCalledRoom['room_name'] ?? $latestCalled['room_name'] ?? 'Bed 01',
                'room_code' => $latestCalledRoom['room_code'] ?? $latestCalled['room_code'] ?? 'BED-01',
                'registration_source' => $latestCalled['registration_source'],
                'therapist_name' => $latestCalled['therapist_name'] ?? ''
            ] : null,
            'waiting_list' => $waitingList
        ];
    }
}

