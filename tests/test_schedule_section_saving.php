<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Controllers/AdminController.php';

use App\Config\App;
use App\Config\Database;
use App\Models\Setting;
use App\Controllers\AdminController;

$_SESSION['user'] = [
    'id' => 1,
    'name' => 'Administrator Klinik',
    'email' => 'admin@gmail.com',
    'role' => 'admin',
];

$pdo = Database::getConnection();

echo "=== TESTING PER-SECTION SCHEDULE SETTINGS SAVE ===\n";

// 1. Test Section: therapist_assignment
echo "1. Testing therapist_assignment section save ... ";
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'section' => 'therapist_assignment',
    'active_therapist_id' => '1',
    'day_active' => [
        1 => '1', 2 => '1', 3 => '1', 4 => '1', 5 => '1', 6 => '1', 0 => '0'
    ],
    'day_therapist' => [
        1 => '1', 2 => '1', 3 => '1', 4 => '1', 5 => '1', 6 => '1', 0 => ''
    ]
];

ob_start();
try {
    (new AdminController())->saveScheduleSettings();
} catch (\Throwable $e) {
}
ob_end_clean();

$savedTherapistId = Setting::get('active_therapist_id');
assert((int)$savedTherapistId === 1, "Active therapist ID should be 1");
$sunSchedule = $pdo->query("SELECT is_active FROM clinic_schedules WHERE day_of_week = 0 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
assert((int)$sunSchedule['is_active'] === 0, "Sunday should be inactive (libur)");
echo "PASSED!\n";

// 2. Test Section: operational_hours
echo "2. Testing operational_hours section save ... ";
$_POST = [
    'section' => 'operational_hours',
    'operational_start' => '08:00',
    'operational_end' => '17:00',
    'slot_interval_minutes' => '60',
    'max_advance_booking_days' => '14',
    'quota_online_per_slot' => '8',
    'quota_walkin_per_slot' => '3',
    'break_start' => '12:00',
    'break_end' => '13:00'
];

ob_start();
try {
    (new AdminController())->saveScheduleSettings();
} catch (\Throwable $e) {
}
ob_end_clean();

assert(Setting::get('operational_start') === '08:00', "Operational start mismatch");
assert(Setting::get('quota_online_per_slot') === '8', "Quota online mismatch");
assert(Setting::get('quota_walkin_per_slot') === '3', "Quota walkin mismatch");
$sched = $pdo->query("SELECT start_time, slot_interval_minutes FROM clinic_schedules WHERE day_of_week = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
assert(substr($sched['start_time'], 0, 5) === '08:00', "Schedule start_time not synced");
assert((int)$sched['slot_interval_minutes'] === 60, "Schedule interval not synced");
echo "PASSED!\n";

// 3. Test Section: walkin_rules
echo "3. Testing walkin_rules section save ... ";
$_POST = [
    'section' => 'walkin_rules',
    'walkin_release_hours' => '3',
    'walkin_slots' => ['08:00', '13:00']
];

ob_start();
try {
    (new AdminController())->saveScheduleSettings();
} catch (\Throwable $e) {
}
ob_end_clean();

assert(Setting::get('walkin_release_hours') === '3', "Release hours mismatch");
$walkinSlots = json_decode(Setting::get('walkin_slots', '[]'), true);
assert(in_array('08:00', $walkinSlots) && in_array('13:00', $walkinSlots), "Walkin slots mismatch");
$schedW = $pdo->query("SELECT walkin_slots FROM clinic_schedules WHERE day_of_week = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$schedWalkin = json_decode($schedW['walkin_slots'] ?? '[]', true);
assert(in_array('08:00', $schedWalkin), "Walkin slots not synced to clinic_schedules");
echo "PASSED!\n";

echo "\n✨ ALL PER-SECTION SCHEDULE SAVES TESTED AND PASSED 100%!\n";
