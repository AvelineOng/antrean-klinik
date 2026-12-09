<?php
/**
 * Test Suite for Asisten Medis (Medical Assistant) Role & Admin KPI Dashboard
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/MedicalRecordService.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/AssistantService.php';
require_once __DIR__ . '/../app/Controllers/AssistantController.php';
require_once __DIR__ . '/../app/Controllers/DoctorController.php';
require_once __DIR__ . '/../app/Controllers/AdminController.php';

use App\Config\Database;
use App\Services\AuthService;
use App\Services\AssistantService;
use App\Controllers\AssistantController;
use App\Controllers\DoctorController;
use App\Controllers\AdminController;

echo "=== RUNNING ASISTEN MEDIS & KPI TESTS ===\n\n";

$pdo = Database::getConnection();
$createdRecordId = 0;

try {
    // 1. Verify Asisten Medis default demo account exists and has role 'asisten'
    echo "1. Testing Asisten Medis default account login ... ";
    AssistantService::ensureTableSchema();

    $asisten = AuthService::login('asisten@klinik.com', 'asisten123');
    if (!$asisten) {
        // Fallback with 'password'
        $asisten = AuthService::login('asisten@klinik.com', 'password');
    }
    assert($asisten !== null, "Asisten Medis login failed");
    assert($asisten['role'] === 'asisten', "Role must be 'asisten', got: " . ($asisten['role'] ?? ''));
    echo "PASSED (User ID: {$asisten['id']}, Name: {$asisten['name']})\n";

    // 2. Fetch a valid patient for testing
    echo "2. Testing assistant queue appointments & patient context ... ";
    $today = date('Y-m-d');
    $queue = AssistantService::getAssistantQueueAppointments($today);
    
    // Get any patient from patients table
    $patient = $pdo->query("SELECT id, name FROM patients ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assert(!empty($patient), "Patient record must exist in database");
    $patientId = (int) $patient['id'];
    echo "PASSED (Testing with Patient: {$patient['name']}, ID: {$patientId})\n";

    // 3. Save Assistant Record with Tensi, optional vitals omitted (testing optionality)
    echo "3. Testing save record with Tensi & optional vitals omitted ... ";
    $postData = [
        'patient_id'          => $patientId,
        'appointment_id'      => !empty($queue[0]['id']) ? (int) $queue[0]['id'] : null,
        'record_date'         => $today,
        'systolic'            => 125,
        'diastolic'           => 82,
        'pulse_rate'          => '', // OMITTED - OPTIONAL
        'temperature'         => '', // OMITTED - OPTIONAL
        'spo2'                => '', // OMITTED - OPTIONAL
        'weight_kg'           => 65.5,
        'chief_complaint'     => 'Nyeri leher dan pundak kaku sejak pagi',
        'triage_notes'        => 'Pasien tampak tenang, tensi stabil',
        'tasks_checklist'     => ['vital_signs', 'disinfection', 'bed_prep', 'device_setup'],
        'prepared_modalities' => ['Lampu TDP / Infrared', 'Electro-Stimulator'],
        'duration_minutes'    => 12
    ];

    $res = AssistantService::saveRecord($postData, (int) $asisten['id']);
    assert($res['success'] === true, "Failed to save assistant record: " . ($res['error'] ?? ''));
    $createdRecordId = (int) $res['record_id'];
    assert($createdRecordId > 0, "Record ID must be positive integer");
    echo "PASSED (Created Record ID: {$createdRecordId})\n";

    // 4. Verify record in database
    echo "4. Verifying stored record content & optional vitals are null ... ";
    $stored = AssistantService::getRecordForAppointmentOrPatient($postData['appointment_id'], $patientId, $today);
    assert(!empty($stored), "Stored record not found");
    assert((int)$stored['systolic'] === 125, "Systolic must be 125");
    assert((int)$stored['diastolic'] === 82, "Diastolic must be 82");
    assert($stored['pulse_rate'] === null, "Pulse rate must be null (optional)");
    assert($stored['temperature'] === null, "Temperature must be null (optional)");
    assert($stored['spo2'] === null, "SpO2 must be null (optional)");
    
    $tasksDecoded = json_decode($stored['tasks_checklist'], true);
    assert(in_array('vital_signs', $tasksDecoded, true), "Tasks must contain vital_signs");
    assert(in_array('device_setup', $tasksDecoded, true), "Tasks must contain device_setup");

    $modsDecoded = json_decode($stored['prepared_modalities'], true);
    assert(in_array('Lampu TDP / Infrared', $modsDecoded, true), "Modalities must contain Lampu TDP");
    echo "PASSED (Tensi: {$stored['systolic']}/{$stored['diastolic']}, Tasks: " . count($tasksDecoded) . ", Modalities: " . count($modsDecoded) . ")\n";

    // 5. Test Doctor Integration: Doctor can read assistant record
    echo "5. Testing Doctor view integration ... ";
    $apptId = $postData['appointment_id'];
    $doctorAssistantData = AssistantService::getRecordForAppointmentOrPatient($apptId, $patientId, $today);
    assert(!empty($doctorAssistantData), "Doctor must be able to load assistant record");
    assert(!empty($doctorAssistantData['assistant_name']), "Assistant name must be populated for doctor");
    echo "PASSED (Doctor can view Assistant: {$doctorAssistantData['assistant_name']}, Tensi: {$doctorAssistantData['systolic']}/{$doctorAssistantData['diastolic']})\n";

    // 6. Test Admin KPI Summary & Performance Analytics
    echo "6. Testing Admin KPI calculation ... ";
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
    $kpi = AssistantService::getKpiSummary($startDate, $endDate);

    assert($kpi['total_records'] >= 1, "Total records must be >= 1");
    assert($kpi['count_with_bp'] >= 1, "Count with BP must be >= 1");
    assert($kpi['bp_compliance_pct'] > 0, "BP compliance must be > 0%");
    assert(!empty($kpi['assistant_rankings']), "Assistant rankings must not be empty");
    assert(!empty($kpi['modality_stats']), "Modality stats must not be empty");
    assert(isset($kpi['modality_stats']['Lampu TDP / Infrared']), "Modalities must include Lampu TDP");
    echo "PASSED (Total Sesi: {$kpi['total_records']}, Kepatuhan Tensi: {$kpi['bp_compliance_pct']}%, Alat: " . count($kpi['modality_stats']) . " tipe)\n";

    // 7. Test Admin KPI Audit Trail Logs
    echo "7. Testing Admin KPI audit trail logs ... ";
    $logs = AssistantService::getKpiLogs($startDate, $endDate, null, 10);
    assert(!empty($logs), "Logs must not be empty");
    assert(!empty($logs[0]['assistant_name']), "Log row must have assistant_name");
    assert(!empty($logs[0]['patient_name']), "Log row must have patient_name");
    echo "PASSED (Retrieved " . count($logs) . " audit log rows)\n";

    echo "\n=== ALL ASISTEN MEDIS & KPI TESTS PASSED (100%) ===\n";

} catch (\Throwable $e) {
    echo "\nFAILED: " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
} finally {
    // Cleanup test record
    if ($createdRecordId > 0) {
        $pdo->prepare("DELETE FROM assistant_medical_records WHERE id = ?")->execute([$createdRecordId]);
    }
}
