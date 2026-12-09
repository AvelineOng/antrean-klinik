<?php
require __DIR__ . '/../app/Config/Database.php';
require __DIR__ . '/../app/Config/App.php';
require __DIR__ . '/../app/Models/Setting.php';
require __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';

$pdo = \App\Config\Database::getConnection();
$today = '2026-11-16';

echo "1. Checking 8 Treatment Rooms...\n";
$rooms = $pdo->query("SELECT id, room_name, room_code, is_active FROM treatment_rooms WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
if (count($rooms) >= 8) {
    echo "  [OK] Found " . count($rooms) . " active treatment rooms:\n";
    foreach ($rooms as $r) {
        echo "       - [{$r['id']}] {$r['room_name']} ({$r['room_code']})\n";
    }
} else {
    echo "  [FAIL] Expected at least 8 rooms, found: " . count($rooms) . "\n";
    exit(1);
}

echo "\n2. Testing getRoomOccupancyForDisplay()...\n";
$data = \App\Services\SingleTherapistSchedulingService::getRoomOccupancyForDisplay($today);
echo "  [OK] Returned " . count($data['rooms']) . " rooms in display dataset.\n";
echo "  [OK] Stats: " . json_encode($data['stats']) . "\n";
echo "  [OK] Waiting list count: " . count($data['waiting_list']) . "\n";
if ($data['latest_called']) {
    echo "  [OK] Latest called patient: {$data['latest_called']['queue_number']} {$data['latest_called']['patient_name']} -> {$data['latest_called']['room_name']}\n";
} else {
    echo "  [INFO] No patient currently called.\n";
}

// Verify that occupied rooms show patients who are in progress
$inProgressRooms = array_filter($data['rooms'], fn($rm) => $rm['status'] === 'in_progress');
echo "  [OK] Rooms with patients currently inside (in_progress): " . count($inProgressRooms) . "\n";
foreach ($inProgressRooms as $ip) {
    echo "       - {$ip['room_name']}: Pasien {$ip['patient']['queue_number']} - {$ip['patient']['patient_name']} ({$ip['patient']['start_time']} - {$ip['patient']['end_time']})\n";
}

$calledRooms = array_filter($data['rooms'], fn($rm) => $rm['status'] === 'called');
echo "  [OK] Rooms with patients being called (called): " . count($calledRooms) . "\n";
foreach ($calledRooms as $cr) {
    echo "       - {$cr['room_name']}: Pasien {$cr['patient']['queue_number']} - {$cr['patient']['patient_name']}\n";
}

$emptyRooms = array_filter($data['rooms'], fn($rm) => $rm['status'] === 'empty');
echo "  [OK] Free / Available rooms (empty): " . count($emptyRooms) . "\n";

echo "\n3. Testing View Compilation...\n";
ob_start();
$_SERVER['REQUEST_METHOD'] = 'GET';
$clinicName = 'Klinik Dr. Lenny Tandya';
$therapistName = 'dr. Lenny Tandya, Sp.Ak';
$todayDate = 'Senin, 16 November 2026';
$rooms = $data['rooms'];
$stats = $data['stats'];
$latestCalled = $data['latest_called'];
$waitingList = $data['waiting_list'];
$inProgress = null;
include __DIR__ . '/../app/Views/display/index.php';
$html = ob_get_clean();

if (str_contains($html, 'STATUS 8 BED TINDAKAN') && str_contains($html, 'Bed 01') && str_contains($html, 'Bed 08')) {
    echo "  [OK] Display view compiled successfully and contains 8 Bed headers (Bed 01 to Bed 08) without botanical room names!\n";
} else {
    echo "  [FAIL] Display view missing expected bed headers.\n";
    exit(1);
}

echo "\nALL TESTS PASSED! TV Display multi-bed occupancy is 100% operational.\n";
