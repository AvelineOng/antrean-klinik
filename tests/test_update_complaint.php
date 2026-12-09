<?php

if (isset($argv[1]) && str_starts_with($argv[1], '--run-case=')) {
    $case = (int)str_replace('--run-case=', '', $argv[1]);

    require_once __DIR__ . '/../app/Config/App.php';
    require_once __DIR__ . '/../app/Config/Database.php';
    require_once __DIR__ . '/../app/Services/AuthService.php';
    require_once __DIR__ . '/../app/Controllers/ReceptionistController.php';

    $dbFile = sys_get_temp_dir() . '/test_complaint.sqlite';
    $sqlite = new PDO('sqlite:' . $dbFile);
    $sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $prop = new ReflectionProperty(\App\Config\Database::class, 'instance');
    $prop->setAccessible(true);
    $prop->setValue(null, $sqlite);

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'xmlhttprequest';
    $controller = new \App\Controllers\ReceptionistController();

    if ($case === 1) {
        $_SESSION['user'] = ['id' => 1, 'role' => 'receptionist'];
        $_POST = ['appointment_id' => 1, 'complaint' => 'Nyeri Pinggang, Saraf Terjepit'];
        $controller->updateComplaint();
    } elseif ($case === 2) {
        $_SESSION['user'] = ['id' => 1, 'role' => 'receptionist'];
        $_POST = ['appointment_id' => 1, 'complaint' => ''];
        $controller->updateComplaint();
    } elseif ($case === 3) {
        $_SESSION['user'] = ['id' => 2, 'role' => 'admin'];
        $_POST = ['appointment_id' => 1, 'complaint' => 'Kontrol Rutin Stroke (Admin)'];
        $controller->updateComplaint();
    }
    exit(0);
}

// Master Runner
echo "=== TEST: UPDATE COMPLAINT MATRIKS JADWAL ===\n\n";

$dbFile = sys_get_temp_dir() . '/test_complaint.sqlite';
if (file_exists($dbFile)) unlink($dbFile);

$sqlite = new PDO('sqlite:' . $dbFile);
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$sqlite->exec("
    CREATE TABLE appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patient_id INTEGER,
        therapist_id INTEGER,
        doctor_id INTEGER,
        room_id INTEGER,
        appointment_date TEXT,
        start_time TEXT,
        end_time TEXT,
        booking_code TEXT,
        registration_source TEXT,
        appointment_status TEXT DEFAULT 'booked',
        status TEXT DEFAULT 'waiting',
        complaint TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
");
$sqlite->exec("INSERT INTO appointments (id, patient_id, appointment_date, complaint) VALUES (1, 10, '2026-11-30', '')");
echo "[SETUP] Created test SQLite DB & appointment ID 1 with empty complaint.\n";

// Run Case 1: Update complaint
$out1 = shell_exec('php ' . escapeshellarg(__FILE__) . ' --run-case=1');
$res1 = json_decode(trim($out1), true);
assert($res1['success'] === true, "Case 1 must succeed");
assert($res1['complaint'] === 'Nyeri Pinggang, Saraf Terjepit');
echo "[PASS] Case 1 (Update complaint): " . $res1['complaint'] . "\n";

// Verify in DB
$row1 = $sqlite->query("SELECT complaint FROM appointments WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
assert($row1['complaint'] === 'Nyeri Pinggang, Saraf Terjepit');
echo "[PASS] Verified DB value after Case 1: " . $row1['complaint'] . "\n";

// Run Case 2: Clear complaint
$out2 = shell_exec('php ' . escapeshellarg(__FILE__) . ' --run-case=2');
$res2 = json_decode(trim($out2), true);
assert($res2['success'] === true, "Case 2 must succeed");
assert($res2['complaint'] === '');
echo "[PASS] Case 2 (Clear complaint): Success!\n";

$row2 = $sqlite->query("SELECT complaint FROM appointments WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
assert(empty($row2['complaint']));
echo "[PASS] Verified DB value after Case 2 is empty.\n";

// Run Case 3: Admin update
$out3 = shell_exec('php ' . escapeshellarg(__FILE__) . ' --run-case=3');
$res3 = json_decode(trim($out3), true);
assert($res3['success'] === true, "Case 3 must succeed");
assert($res3['complaint'] === 'Kontrol Rutin Stroke (Admin)');
echo "[PASS] Case 3 (Admin update): " . $res3['complaint'] . "\n";

$row3 = $sqlite->query("SELECT complaint FROM appointments WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
assert($row3['complaint'] === 'Kontrol Rutin Stroke (Admin)');
echo "[PASS] Verified DB value after Case 3: " . $row3['complaint'] . "\n";

$sqlite = null;
@unlink($dbFile);
echo "\n=== ALL 3 CASES PASSED PERFECTLY! ===\n";
