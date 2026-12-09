<?php
/**
 * Test Suite: Appointment Reminder Service & Anti-Spam Policy
 * - 12 Hours advance window
 * - Max 7 messages per batch limit
 * - Single Reminder Guarantee (No duplicate spam)
 */
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/AppointmentReminderService.php';

use App\Config\Database;
use App\Models\Setting;
use App\Services\AppointmentReminderService;
use App\Services\SingleTherapistSchedulingService;

$pdo = Database::getConnection();
echo "=== TESTING WHATSAPP APPOINTMENT REMINDER & ANTI-SPAM POLICY ===\n\n";

// 1. Create a mock future appointment within 12 hours
// Use distinct test date to isolate from existing seed bookings
$now = time();
$testDate = date('Y-m-d', $now + (11 * 3600)); // 11 hours ahead, perfectly inside 12-hour window
$testTime = date('H:i', $now + (11 * 3600));

// Set hours window to 12 hours
$hoursWindow = 12;
$testPhone = '6281234567899';

// Clean any pending reminders for test phone
$stmtP = $pdo->prepare("SELECT id FROM patients WHERE phone = ?");
$stmtP->execute([$testPhone]);
$patientId = $stmtP->fetchColumn();
if (!$patientId) {
    $pdo->prepare("INSERT INTO patients (name, phone, gender, created_at, updated_at) VALUES ('Budi Reminder Test', ?, 'L', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)")->execute([$testPhone]);
    $patientId = (int) $pdo->lastInsertId();
}

// Clean old test appointment
$pdo->prepare("DELETE FROM appointments WHERE patient_id = ?")->execute([$patientId]);

// Create 3 appointments within next 12 hours (e.g. 5 to 7 hours ahead)
$testApptIds = [];
for ($i = 1; $i <= 3; $i++) {
    $targetTs = $now + (4 * 3600) + ($i * 3600); // 5h, 6h, 7h ahead
    $apptDate = date('Y-m-d', $targetTs);
    $startTime = date('H:i', $targetTs);
    $endTime = date('H:i', $targetTs + 3600);
    $code = "KJ-REMINDER-00{$i}";

    $stmtIns = $pdo->prepare("
        INSERT INTO appointments (
            patient_id, therapist_id, room_id, appointment_date, start_time, end_time, 
            booking_code, registration_source, appointment_status, created_at, updated_at
        ) VALUES (?, 1, 1, ?, ?, ?, ?, 'website', 'booked', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
    ");
    $stmtIns->execute([$patientId, $apptDate, $startTime, $endTime, $code]);
    $apptId = (int) $pdo->lastInsertId();
    $testApptIds[] = $apptId;

    $pdo->prepare("INSERT INTO queues (appointment_id, queue_number, queue_date, status, created_at, updated_at) VALUES (?, ?, ?, 'waiting', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)")
        ->execute([$apptId, "A-0{$i}", $apptDate]);
}

echo "1. Created 3 test appointments for tomorrow ({$testDate}) ... PASSED!\n";

// 2. Test Preview with $hoursWindow (12 hours)
$preview = AppointmentReminderService::getEligiblePreview($hoursWindow, 7);
$testFound = count(array_filter($preview, fn($p) => in_array($p['id'], $testApptIds)));
assert($testFound === 3, "Preview must return all 3 test appointments in 12-hour window (found {$testFound})");
echo "2. Testing Preview of Eligible Appointments (12 Hours) ... PASSED! Found 3 test appointments.\n";

// 3. Test Batch Limit enforcement (Limit to 2 messages per batch)
$resLimited = AppointmentReminderService::sendUpcomingReminders($hoursWindow, 2);
assert($resLimited['success'] === true, "Send reminders must succeed");
assert($resLimited['sent_count'] === 2, "Must enforce batch limit of 2 messages (got {$resLimited['sent_count']})");
echo "3. Testing Batch Limit Enforcement (Max 2 Messages) ... PASSED! Sent exactly 2 messages.\n";

// 4. Test Single Reminder Guarantee (The 2 reminded appointments must not be sent again)
$resSecond = AppointmentReminderService::sendUpcomingReminders($hoursWindow, 7);
assert($resSecond['sent_count'] >= 1, "Remaining appointment to send must be at least 1");
$secondApptIds = array_column($resSecond['recipients'], 'appointment_id');
assert(in_array($testApptIds[2], $secondApptIds), "Remaining 3rd appointment must be sent in second batch");
echo "4. Testing Single Reminder Guarantee (No duplicate messages) ... PASSED! Remaining test appointment sent.\n";

// 5. Subsequent run should NOT re-send to any of the 3 test appointments
$resThird = AppointmentReminderService::sendUpcomingReminders($hoursWindow, 7);
$thirdApptIds = array_column($resThird['recipients'], 'appointment_id');
$reSent = array_intersect($testApptIds, $thirdApptIds);
assert(empty($reSent), "None of the test appointments should ever be sent twice (got " . count($reSent) . " duplicates)");
echo "5. Testing 100% Anti-Spam Zero Duplication ... PASSED! 0 duplicates sent.\n";

// 6. Verify notification log in database
$stmtNotif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE appointment_id IN (" . implode(',', $testApptIds) . ")");
$stmtNotif->execute();
$notifCount = (int) $stmtNotif->fetchColumn();
assert($notifCount === 3, "All 3 reminders must be recorded in notifications table (got {$notifCount})");
echo "6. Testing Notification Audit Logging ... PASSED! Recorded {$notifCount} reminder logs.\n";

// Clean up test data
$pdo->prepare("DELETE FROM notifications WHERE appointment_id IN (" . implode(',', $testApptIds) . ")")->execute();
$pdo->prepare("DELETE FROM queues WHERE appointment_id IN (" . implode(',', $testApptIds) . ")")->execute();
$pdo->prepare("DELETE FROM appointments WHERE id IN (" . implode(',', $testApptIds) . ")")->execute();
$pdo->prepare("DELETE FROM patients WHERE id = ?")->execute([$patientId]);

echo "\n🎉 ALL 6 APPOINTMENT REMINDER & ANTI-SPAM TESTS PASSED FLAWLESSLY!\n";
