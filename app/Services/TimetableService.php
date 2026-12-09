<?php
namespace App\Services;

use App\Config\Database;
use App\Models\Setting;
use PDO;

class TimetableService
{
    /**
     * Get complete matrix data for weekly timetable view (Hari x Jam)
     */
    public static function getWeekData(?string $weekStartDate = null): array
    {
        if (date_default_timezone_get() !== 'Asia/Jakarta') {
            date_default_timezone_set('Asia/Jakarta');
        }

        $pdo = Database::getConnection();
        $today = date('Y-m-d');

        // Determine Monday of the requested week
        if (empty($weekStartDate)) {
            $monday = date('Y-m-d', strtotime('monday this week'));
        } else {
            $ts = strtotime($weekStartDate);
            if (!$ts) {
                $monday = date('Y-m-d', strtotime('monday this week'));
            } else {
                $monday = date('Y-m-d', strtotime('monday this week', $ts));
            }
        }
        $sunday = date('Y-m-d', strtotime('+6 days', strtotime($monday)));

        // Navigation dates
        $prevWeek = date('Y-m-d', strtotime('-7 days', strtotime($monday)));
        $nextWeek = date('Y-m-d', strtotime('+7 days', strtotime($monday)));
        $currentWeek = date('Y-m-d', strtotime('monday this week'));

        // 7 Days of the week (Columns)
        $dayNamesId = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu'
        ];

        // Operational Hours Defaults
        $opStart = substr((string)Setting::get('operational_start', '08:00'), 0, 5);
        $opEnd = substr((string)Setting::get('operational_end', '17:00'), 0, 5);
        $interval = (int)Setting::get('slot_interval_minutes', '60');
        if ($interval < 15) $interval = 60;

        $breakStart = substr((string)Setting::get('break_start', '12:00'), 0, 5);
        $breakEnd = substr((string)Setting::get('break_end', '13:00'), 0, 5);

        // Fetch per-day clinic_schedules
        $schedRows = [];
        try {
            foreach ($pdo->query("SELECT * FROM clinic_schedules")->fetchAll(PDO::FETCH_ASSOC) as $sr) {
                $schedRows[(int)$sr['day_of_week']] = $sr;
            }
        } catch (\Throwable $e) {}

        $days = [];
        $activeStarts = [];
        $activeEnds = [];
        for ($i = 0; $i < 7; $i++) {
            $curDate = date('Y-m-d', strtotime("+{$i} days", strtotime($monday)));
            $dow = (int)date('N', strtotime($curDate)); // 1..7
            $schedDow = ($dow === 7) ? 0 : $dow;        // 0=Sunday .. 6=Saturday
            $sc = $schedRows[$schedDow] ?? null;

            $dayIsActive = $sc ? ((int)($sc['is_active'] ?? 1) === 1) : true;
            $dayOpen = substr((string)($sc['start_time'] ?? $opStart), 0, 5);
            $dayClose = substr((string)($sc['end_time'] ?? $opEnd), 0, 5);
            $dayBreakStart = substr((string)($sc['break_start'] ?? $breakStart), 0, 5);
            $dayBreakEnd = substr((string)($sc['break_end'] ?? $breakEnd), 0, 5);

            if ($dayIsActive) {
                $activeStarts[] = $dayOpen;
                $activeEnds[] = $dayClose;
            }

            $days[] = [
                'date' => $curDate,
                'day_name' => $dayNamesId[$dow] ?? date('l', strtotime($curDate)),
                'short_date' => date('d/m', strtotime($curDate)),
                'display_date' => date('d M', strtotime($curDate)),
                'full_date' => SingleTherapistSchedulingService::formatIndonesianDate($curDate),
                'is_today' => ($curDate === $today),
                'is_past' => ($curDate < $today),
                'day_of_week' => $dow,
                'is_active' => $dayIsActive,
                'open_time' => $dayOpen,
                'close_time' => $dayClose,
                'break_start' => $dayBreakStart,
                'break_end' => $dayBreakEnd,
            ];
        }

        $matrixStart = !empty($activeStarts) ? min($activeStarts) : $opStart;
        $matrixEnd = !empty($activeEnds) ? max($activeEnds) : $opEnd;
        if ($matrixStart >= $matrixEnd) {
            $matrixStart = $opStart;
            $matrixEnd = $opEnd;
        }

        $quotaOnline = (int)Setting::get('quota_online_per_slot', '8');
        $quotaWalkin = (int)Setting::get('quota_walkin_per_slot', '3');
        $totalQuota = $quotaOnline; // Max capacity per slot is 8 beds

        $timeSlots = [];
        $currTime = strtotime("2000-01-01 $matrixStart:00");
        $endTime = strtotime("2000-01-01 $matrixEnd:00");

        while ($currTime < $endTime) {
            $slotStart = date('H:i', $currTime);
            $currTimeNext = $currTime + ($interval * 60);
            $slotEnd = date('H:i', min($currTimeNext, $endTime));
            $isBreak = ($breakStart < $breakEnd) && ($slotStart >= $breakStart && $slotStart < $breakEnd);

            $timeSlots[] = [
                'start_time' => $slotStart,
                'end_time' => $slotEnd,
                'is_break' => $isBreak,
                'label' => "{$slotStart} - {$slotEnd} WIB",
                'quota' => $totalQuota
            ];
            $currTime = $currTimeNext;
        }

        // Treatment Rooms (Beds)
        $rooms = $pdo->query("SELECT id, room_name, room_code FROM treatment_rooms WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        // Clean up any legacy default registration text from complaint column if present
        try {
            $pdo->exec("UPDATE appointments SET complaint = '' WHERE complaint LIKE 'Pendaftaran melalui%' OR complaint LIKE 'Pendaftaran Pasien Walk-in%' OR complaint LIKE 'Pendaftaran Cepat%'");
        } catch (\Throwable $e) {}

        // Fetch All Appointments for This Week
        $stmtAppts = $pdo->prepare("
            SELECT a.*, p.name as patient_name, p.phone as patient_phone, p.gender as patient_gender, p.nik as patient_nik,
                   t.name as therapist_name, COALESCE(r.room_name, 'Bed 01') as room_name, COALESCE(r.room_code, 'BED-01') as room_code,
                   q.queue_number, q.status as queue_status
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN treatment_rooms r ON a.room_id = r.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE a.appointment_date BETWEEN ? AND ?
            ORDER BY a.appointment_date ASC, a.start_time ASC, a.id ASC
        ");
        $stmtAppts->execute([$monday, $sunday]);
        $allAppointments = $stmtAppts->fetchAll(PDO::FETCH_ASSOC);

        // Build 2D Matrix: Grid[slot_time][date]
        $nowHi = date('H:i');
        $grid = [];
        foreach ($timeSlots as $slot) {
            $slotKey = $slot['start_time'];
            $grid[$slotKey] = [];
            foreach ($days as $d) {
                $isPastSlot = ($d['date'] < $today) || ($d['date'] === $today && $nowHi > $slot['end_time']);
                $isClosedDay = !$d['is_active'];
                $isOutsideHours = $isClosedDay || ($slot['start_time'] < $d['open_time']) || ($slot['end_time'] > $d['close_time']);
                $isDayBreak = !$isOutsideHours && ($d['break_start'] < $d['break_end']) && ($slot['start_time'] >= $d['break_start'] && $slot['start_time'] < $d['break_end']);
                $grid[$slotKey][$d['date']] = [
                    'slot' => $slot,
                    'day' => $d,
                    'appointments' => [],
                    'total_booked' => 0,
                    'walkin_count' => 0,
                    'online_count' => 0,
                    'is_past' => $isPastSlot,
                    'is_break' => $isDayBreak,
                    'is_closed_day' => $isClosedDay,
                    'is_outside_hours' => $isOutsideHours,
                    'occupied_rooms' => [],
                    'max_quota' => $totalQuota,
                    'remaining_slots' => $totalQuota
                ];
            }
        }

        $totalWeekAppointments = 0;
        foreach ($allAppointments as $appt) {
            $slotKey = substr($appt['start_time'], 0, 5);
            $dateKey = $appt['appointment_date'];

            if (isset($grid[$slotKey][$dateKey])) {
                if ($appt['appointment_status'] !== 'cancelled') {
                    $grid[$slotKey][$dateKey]['appointments'][] = $appt;
                    $grid[$slotKey][$dateKey]['total_booked']++;
                    $grid[$slotKey][$dateKey]['remaining_slots'] = max(0, $totalQuota - $grid[$slotKey][$dateKey]['total_booked']);

                    if ($appt['registration_source'] === 'walk_in') {
                        $grid[$slotKey][$dateKey]['walkin_count']++;
                    } else {
                        $grid[$slotKey][$dateKey]['online_count']++;
                    }

                    if (!empty($appt['room_id'])) {
                        $grid[$slotKey][$dateKey]['occupied_rooms'][(int)$appt['room_id']] = [
                            'patient_id' => $appt['patient_id'],
                            'patient_name' => $appt['patient_name'],
                            'queue_number' => $appt['queue_number']
                        ];
                    }

                    $totalWeekAppointments++;
                }
            }
        }

        // All patients for fast combobox selection
        $stmtAll = $pdo->query("SELECT id, name, phone, deposit_balance, nik, gender FROM patients ORDER BY name ASC");
        $patients = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

        // Active therapist info
        $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist($monday);

        return [
            'monday' => $monday,
            'sunday' => $sunday,
            'prev_week' => $prevWeek,
            'next_week' => $nextWeek,
            'current_week' => $currentWeek,
            'week_label' => date('d M', strtotime($monday)) . ' - ' . date('d M Y', strtotime($sunday)),
            'days' => $days,
            'time_slots' => $timeSlots,
            'grid' => $grid,
            'rooms' => $rooms,
            'patients' => $patients,
            'active_therapist' => $activeTherapist,
            'total_week_appointments' => $totalWeekAppointments,
            'today' => $today
        ];
    }
}
