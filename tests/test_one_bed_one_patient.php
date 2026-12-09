<?php
require __DIR__ . '/../app/Config/Database.php';
require __DIR__ . '/../app/Config/App.php';
require __DIR__ . '/../app/Models/Setting.php';
require __DIR__ . '/../app/Services/AuthService.php';
require __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require __DIR__ . '/../app/Controllers/ReceptionistController.php';

$pdo = \App\Config\Database::getConnection();
$today = '2026-11-16';

echo "=== TEST: 1 BED 1 ORANG PADA JAM YANG SAMA ===\n\n";

// 1. Run ensureUniqueBedAssignments
echo "1. Running ensureUniqueBedAssignments for $today...\n";
\App\Services\SingleTherapistSchedulingService::ensureUniqueBedAssignments($today);

// 2. Check all slots on $today
echo "\n2. Verifying each time slot has STRICTLY UNIQUE beds...\n";
$stmt = $pdo->prepare("
    SELECT start_time, room_id, COUNT(*) as cnt, GROUP_CONCAT(q.queue_number) as queues
    FROM appointments a
    LEFT JOIN queues q ON a.id = q.appointment_id
    WHERE a.appointment_date = ?
    AND a.appointment_status NOT IN ('cancelled', 'no_show')
    GROUP BY start_time, room_id
    HAVING cnt > 1
");
$stmt->execute([$today]);
$duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($duplicates)) {
    echo "  [FAIL] Found duplicate bed assignments in the same slot:\n";
    print_r($duplicates);
    exit(1);
} else {
    echo "  [OK] Zero duplicates found! Every active patient in every slot has a unique Bed.\n";
}

// 3. Print out the 08:00 - 09:00 slot distribution
echo "\n3. Slot 08:00 - 09:00 Bed Breakdown:\n";
$stmtSlot = $pdo->prepare("
    SELECT a.id, a.start_time, a.room_id, r.room_name, q.queue_number, p.name as patient_name, a.appointment_status
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    LEFT JOIN treatment_rooms r ON a.room_id = r.id
    LEFT JOIN queues q ON a.id = q.appointment_id
    WHERE a.appointment_date = ?
    AND a.start_time = '08:00:00'
    AND a.appointment_status NOT IN ('cancelled', 'no_show')
    ORDER BY a.room_id ASC
");
$stmtSlot->execute([$today]);
$slotRows = $stmtSlot->fetchAll(PDO::FETCH_ASSOC);

$bedMap = [];
foreach ($slotRows as $sr) {
    echo "  -> {$sr['room_name']} (ID: {$sr['room_id']}): [{$sr['queue_number']}] {$sr['patient_name']} ({$sr['appointment_status']})\n";
    if (isset($bedMap[$sr['room_id']])) {
        echo "  [FAIL] Collision on {$sr['room_name']}!\n";
        exit(1);
    }
    $bedMap[$sr['room_id']] = true;
}

// 4. Test Collision Prevention in ReceptionistController::updateStatus()
echo "\n4. Testing Conflict Prevention when staff tries to assign an already occupied bed...\n";
// Suppose we try to change A-10 (which is in Bed 02) into Bed 01 (which is occupied by A-09)
$a09 = $pdo->query("SELECT a.id, a.room_id FROM appointments a JOIN queues q ON a.id = q.appointment_id WHERE q.queue_number = 'A-09' AND a.appointment_date = '$today'")->fetch(PDO::FETCH_ASSOC);
$a10 = $pdo->query("SELECT a.id, a.room_id FROM appointments a JOIN queues q ON a.id = q.appointment_id WHERE q.queue_number = 'A-10' AND a.appointment_date = '$today'")->fetch(PDO::FETCH_ASSOC);

if ($a09 && $a10) {
    $_SESSION['user'] = ['id' => 1, 'role' => 'admin'];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = [
        'appointment_id' => $a10['id'],
        'room_id' => $a09['room_id'], // Bed 01 (Occupied by A-09)
        'status' => 'called',
        'ajax' => '1'
    ];
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'xmlhttprequest';

    ob_start();
    (new \App\Controllers\ReceptionistController())->updateStatus();
    $respJson = ob_get_clean();
    $resp = json_decode($respJson, true);

    if (isset($resp['success']) && $resp['success'] === false && str_contains($resp['error'], 'sudah diisi')) {
        echo "  [OK] Successfully blocked collision! Response: " . $resp['error'] . "\n";
    } else {
        echo "  [FAIL] Did not block collision! Output: $respJson\n";
        exit(1);
    }
}

echo "\nALL TESTS PASSED! 1 Bed 1 Orang strictly guaranteed in all slots.\n";
