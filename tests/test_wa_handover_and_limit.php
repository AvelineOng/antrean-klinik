<?php
/**
 * Test: WhatsApp Human Handover (Option 6 & Keyword Petugas) & 10 Chatbot Max Interactions Limit
 */
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/PatientService.php';
require_once __DIR__ . '/../app/Services/WhatsAppChatbotStateMachine.php';
require_once __DIR__ . '/../app/Controllers/WhatsAppWebhookController.php';

use App\Controllers\WhatsAppWebhookController;
use App\Services\WhatsAppChatbotStateMachine;
use App\Config\Database;

// Setup in-memory SQLite for reliable isolated testing
$sqlite = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$sqlite->exec("
    CREATE TABLE queue_settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        key TEXT NOT NULL UNIQUE,
        value TEXT NULL,
        description TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
");

$sqlite->exec("
    CREATE TABLE whatsapp_conversations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        phone_number TEXT NOT NULL UNIQUE,
        current_state TEXT NOT NULL DEFAULT 'MAIN_MENU',
        state_data TEXT NULL,
        is_bot_active INTEGER DEFAULT 1,
        last_interaction_at TEXT DEFAULT CURRENT_TIMESTAMP,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
");

$sqlite->exec("
    CREATE TABLE whatsapp_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        conversation_id INTEGER NULL,
        phone_number TEXT NOT NULL,
        direction TEXT NOT NULL DEFAULT 'inbound',
        message_type TEXT NOT NULL DEFAULT 'text',
        message_body TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'received',
        meta_message_id TEXT NULL,
        payload TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
");

$sqlite->exec("
    CREATE TABLE clinic_schedules (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        day_of_week TEXT NULL,
        is_active INTEGER DEFAULT 1,
        therapist_id INTEGER NULL
    );
");

$sqlite->exec("
    CREATE TABLE therapists (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        is_active INTEGER DEFAULT 1
    );
    CREATE TABLE patients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NULL,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        nik TEXT NULL,
        gender TEXT NULL,
        date_of_birth TEXT NULL,
        address TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NULL,
        phone TEXT NULL,
        username TEXT NULL,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'patient',
        patient_id INTEGER NULL,
        is_active INTEGER DEFAULT 1,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patient_id INTEGER,
        therapist_id INTEGER,
        room_id INTEGER NULL,
        appointment_date TEXT,
        start_time TEXT,
        end_time TEXT,
        appointment_status TEXT DEFAULT 'booked',
        registration_source TEXT DEFAULT 'whatsapp',
        booking_code TEXT,
        complaint TEXT,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE queues (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        appointment_id INTEGER,
        queue_number TEXT,
        queue_date TEXT NULL,
        status TEXT DEFAULT 'waiting',
        called_at TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE treatment_rooms (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        room_name TEXT,
        room_code TEXT,
        is_active INTEGER DEFAULT 1
    );
    CREATE TABLE audit_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NULL,
        action TEXT,
        entity_type TEXT NULL,
        entity_id INTEGER NULL,
        old_values TEXT NULL,
        new_values TEXT NULL,
        ip_address TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
");

Database::setConnection($sqlite, 'sqlite');

echo "=== TEST: WHATSAPP HUMAN HANDOVER & 10-MESSAGE INTERACTION LIMIT ===\n\n";

$testPhone = '628999888123';

// ---------------------------------------------------------------------------------
// CASE 1: User enters Main Menu, then presses "6" to hand over to staff
// ---------------------------------------------------------------------------------
echo "[CASE 1.1] User greets 'halo' -> Bot shows Main Menu\n";
$res1 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => 'halo',
    'name' => 'Pasien Tester',
]);
assert($res1['status'] === true);
assert(!empty($res1['reply']), 'Must return main menu');
assert(str_contains($res1['reply'], '1️⃣ *Daftar antrean*'));
echo "  -> OK: Bot returned Main Menu.\n";

echo "[CASE 1.2] User chooses option '6' (Hubungi Petugas)\n";
$res2 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => '6',
    'name' => 'Pasien Tester',
]);
assert($res2['status'] === true);
assert($res2['state'] === 'HUMAN_HANDOVER', 'State must be HUMAN_HANDOVER');
assert(!empty($res2['reply']), 'Must return handover notice');
assert(str_contains($res2['reply'], 'Pengalihan ke Petugas / Admin Klinik'), 'Must contain handover text');
echo "  -> OK: Bot acknowledged handover and informed the patient.\n";

// Verify DB record
$stmt = $sqlite->prepare("SELECT * FROM whatsapp_conversations WHERE phone_number = ?");
$stmt->execute([$testPhone]);
$conv = $stmt->fetch();
assert((int)$conv['is_bot_active'] === 0, 'is_bot_active must be 0 in database');
assert($conv['current_state'] === 'HUMAN_HANDOVER', 'current_state must be HUMAN_HANDOVER');
echo "  -> OK: Database record has is_bot_active=0 and current_state=HUMAN_HANDOVER.\n";

echo "[CASE 1.3] User sends 'mami' (like in screenshot) -> Chatbot MUST BE SILENT\n";
$res3 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => 'mami',
    'name' => 'Pasien Tester',
]);
assert($res3['status'] === true);
assert($res3['reply'] === null, 'Reply must be NULL so Fonnte/WhatsApp stays silent!');
assert($res3['state'] === 'HUMAN_HANDOVER');
echo "  -> OK: Chatbot did NOT reply to 'mami' (Silence maintained)!\n";

echo "[CASE 1.4] User sends follow-up 'halo mbak tolong dibalas' -> Chatbot STILL SILENT\n";
$res4 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => 'halo mbak tolong dibalas',
    'name' => 'Pasien Tester',
]);
assert($res4['reply'] === null, 'Reply must remain NULL');
echo "  -> OK: Chatbot remains silent while talking to human receptionist!\n";

echo "[CASE 1.5] User sends explicit resume command '#BOT' -> Bot reactivates\n";
$res5 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => '#BOT',
    'name' => 'Pasien Tester',
]);
assert(!empty($res5['reply']), 'Reply must return main menu upon #BOT');
assert(str_contains($res5['reply'], 'Chatbot Otomatis Diaktifkan Kembali'));
assert($res5['state'] === 'MAIN_MENU');

$stmt->execute([$testPhone]);
$conv = $stmt->fetch();
assert((int)$conv['is_bot_active'] === 1, 'is_bot_active must be 1 after #BOT');
echo "  -> OK: Chatbot reactivated on explicit command '#BOT'!\n\n";

// ---------------------------------------------------------------------------------
// CASE 2: Maximum 10 Chatbot Interactions Auto-Handover
// ---------------------------------------------------------------------------------
echo "[CASE 2] Testing Auto-Handover when exceeding 10 Chatbot Interactions...\n";
$phoneLimitTest = '628999777555';

// Send 10 messages that keep bot chatting (e.g. invalid inputs or menu inquiries)
for ($i = 1; $i <= 10; $i++) {
    $r = WhatsAppWebhookController::processFonntePayload([
        'sender' => $phoneLimitTest,
        'message' => "pertanyaan $i",
        'name' => 'Pasien Banyak Tanya',
    ]);
    assert(!empty($r['reply']), "Interaction #$i should receive bot response");
    assert($r['state'] !== 'HUMAN_HANDOVER', "Interaction #$i should still be active bot");
}
echo "  -> Sent 10 active chatbot interactions successfully.\n";

echo "  -> Sending 11th message (>10 interactions limit)...\n";
$r11 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneLimitTest,
    'message' => "pertanyaan 11",
    'name' => 'Pasien Banyak Tanya',
]);
assert($r11['state'] === 'HUMAN_HANDOVER', 'State on 11th message must switch to HUMAN_HANDOVER');
assert(!empty($r11['reply']), '11th message should receive auto-handover notification');
assert(str_contains($r11['reply'], 'Pengalihan Otomatis ke Petugas'), 'Must contain auto-handover message');
assert(str_contains($r11['reply'], '10'), 'Must mention 10 limit');
echo "  -> OK: Bot sent auto-handover notification after exceeding 10 interactions!\n";

echo "  -> Sending 12th message ('halo apakah ada orang?') -> Chatbot MUST BE SILENT\n";
$r12 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneLimitTest,
    'message' => "halo apakah ada orang?",
    'name' => 'Pasien Banyak Tanya',
]);
assert($r12['reply'] === null, '12th message must have NULL reply (bot silenced)!');
assert($r12['state'] === 'HUMAN_HANDOVER');
echo "  -> OK: Chatbot stays completely silent after auto-handover limit!\n\n";

// ---------------------------------------------------------------------------------
// CASE 3: Receptionist Web Dashboard Toggles Bot
// ---------------------------------------------------------------------------------
echo "[CASE 3] Testing Receptionist Manual Toggle from Dashboard...\n";
$stmt = $sqlite->prepare("SELECT id FROM whatsapp_conversations WHERE phone_number = ?");
$stmt->execute([$phoneLimitTest]);
$limitConvId = (int) $stmt->fetchColumn();

// Staff toggles bot back to active
$sd = ['bot_interaction_count' => 0];
$sqlite->prepare("UPDATE whatsapp_conversations SET is_bot_active = 1, current_state = 'MAIN_MENU', state_data = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
    ->execute([json_encode($sd), $limitConvId]);

$r13 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneLimitTest,
    'message' => "halo",
    'name' => 'Pasien Kembali',
]);
assert(!empty($r13['reply']), 'Should reply after receptionist re-activates bot');
assert($r13['state'] === 'MAIN_MENU');
echo "  -> OK: Receptionist successfully re-activated bot!\n\n";

// ---------------------------------------------------------------------------------
// CASE 4: Patient returns 5 days later after being in handover mode
// ---------------------------------------------------------------------------------
echo "[CASE 4] Testing Patient Returning 5 Days Later (Auto-Expire Handover)...\n";
$phone5Days = '628111222333';
$pastDate = date('Y-m-d H:i:s', strtotime('-5 days'));

$stateDataPast = json_encode([
    'handover_reason' => 'user_request',
    'handover_at' => $pastDate,
]);

// Setup conversation in HUMAN_HANDOVER 5 days ago
$sqlite->prepare("
    INSERT INTO whatsapp_conversations (phone_number, current_state, state_data, is_bot_active, last_interaction_at, created_at, updated_at)
    VALUES (?, 'HUMAN_HANDOVER', ?, 0, ?, ?, ?)
")->execute([$phone5Days, $stateDataPast, $pastDate, $pastDate, $pastDate]);

// Patient texts 5 days later: "halo selamat pagi dokter"
$r5Days = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phone5Days,
    'message' => "halo selamat pagi dokter",
    'name' => 'Pasien 5 Hari Lalu',
]);
assert(!empty($r5Days['reply']), 'Bot must automatically welcome back after 5 days');
assert(str_contains($r5Days['reply'], 'Selamat datang di'), 'Must show welcome menu');
assert($r5Days['state'] === 'MAIN_MENU', 'State must be MAIN_MENU');

// Verify DB is active again
$stmtCheck = $sqlite->prepare("SELECT * FROM whatsapp_conversations WHERE phone_number = ?");
$stmtCheck->execute([$phone5Days]);
$conv5 = $stmtCheck->fetch();
assert((int)$conv5['is_bot_active'] === 1, 'is_bot_active must be 1 after 5 days session expire');
echo "  -> OK: Patient returning 5 days later is automatically greeted by the bot without having to type any special code!\n\n";

// ---------------------------------------------------------------------------------
// CASE 5: Patient in handover mode directly types "daftar"
// ---------------------------------------------------------------------------------
echo "[CASE 5] Testing Patient in Handover mode typing 'daftar'...\n";
$phoneDaftar = '628444555666';
$sqlite->prepare("
    INSERT INTO whatsapp_conversations (phone_number, current_state, state_data, is_bot_active, last_interaction_at, created_at, updated_at)
    VALUES (?, 'HUMAN_HANDOVER', '{\"handover_reason\":\"user_request\"}', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
")->execute([$phoneDaftar]);

$rDaftar = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneDaftar,
    'message' => "daftar",
    'name' => 'Pasien Mau Daftar',
]);
assert(!empty($rDaftar['reply']), 'Bot must wake up and enter registration');
assert(str_contains($rDaftar['reply'], 'LANGKAH 1/3: DATA PASIEN'), 'Must go straight to Langkah 1');
assert($rDaftar['state'] === 'REGISTER_PATIENT');
echo "  -> OK: Typing 'daftar' immediately wakes up the bot and starts registration!\n\n";

// ---------------------------------------------------------------------------------
// CASE 6: Post-Registration Silence (User says "oke terima kasih" -> Bot Silent)
// ---------------------------------------------------------------------------------
echo "[CASE 6] Testing Post-Registration Silence ('oke terima kasih' -> Bot Silent)...\n";
$phonePostBooking = '628777888999';
$sqlite->prepare("
    INSERT INTO whatsapp_conversations (phone_number, current_state, state_data, is_bot_active, last_interaction_at, created_at, updated_at)
    VALUES (?, 'BOOKING_COMPLETED', '{\"last_booking_code\":\"KJ-20261121-003\"}', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
")->execute([$phonePostBooking]);

// Patient replies "oke terima kasih" right after getting booking code
$rPost1 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phonePostBooking,
    'message' => "oke terima kasih",
    'name' => 'Apeline',
]);
assert($rPost1['reply'] === null, "Bot must be completely SILENT on 'oke terima kasih' after booking!");
assert($rPost1['state'] === 'BOOKING_COMPLETED');
echo "  -> OK: Bot did NOT reply to 'oke terima kasih' (Silence maintained, no invalid choice error)!\n";

// Patient replies "makasih dok"
$rPost2 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phonePostBooking,
    'message' => "makasih dok",
    'name' => 'Apeline',
]);
assert($rPost2['reply'] === null, "Bot must remain SILENT on 'makasih dok'!");
echo "  -> OK: Bot did NOT reply to 'makasih dok'!\n";

// Patient later sends "0" to return to menu
$rPost3 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phonePostBooking,
    'message' => "0",
    'name' => 'Apeline',
]);
assert(!empty($rPost3['reply']), "Bot must return Main Menu on '0'");
assert($rPost3['state'] === 'MAIN_MENU');
echo "  -> OK: Bot returns Main Menu when patient explicitly presses '0'!\n\n";

// ---------------------------------------------------------------------------------
// CASE 7: Connection Lag / Burst Suppression (User sends: 0, halo, halo, tes, BOT, MENU)
// Chatbot must send EXACTLY 1 message and debounce/suppress the remaining 5 messages!
// ---------------------------------------------------------------------------------
echo "[CASE 7] Testing Lag / Burst Suppression (User sends 6 burst messages: 0, halo, halo, tes, BOT, MENU)...\n";
$phoneBurstTest = '628777666111';

// Message 1: "0" -> Sent
$burst1 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneBurstTest,
    'message' => '0',
    'name' => 'Pasien Lag Test',
]);
assert(!empty($burst1['reply']), 'Message 1 must receive Main Menu');
echo "  -> OK: Message 1 ('0') received Main Menu reply.\n";

// Message 2: "halo" arrives immediately (<10s) -> Suppressed by debounce
$burst2 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneBurstTest,
    'message' => 'halo',
    'name' => 'Pasien Lag Test',
]);
assert($burst2['reply'] === null, "Message 2 ('halo') must be suppressed by debounce!");
echo "  -> OK: Message 2 ('halo') was debounced and suppressed!\n";

// Message 3: "halo" duplicate incoming text -> Suppressed by duplicate check or debounce
$burst3 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneBurstTest,
    'message' => 'halo',
    'name' => 'Pasien Lag Test',
]);
assert($burst3['reply'] === null, "Message 3 ('halo') must be suppressed!");
echo "  -> OK: Message 3 ('halo') was debounced and suppressed!\n";

// Message 4: "tes" arrives immediately (<10s) -> Suppressed by debounce
$burst4 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneBurstTest,
    'message' => 'tes',
    'name' => 'Pasien Lag Test',
]);
assert($burst4['reply'] === null, "Message 4 ('tes') must be suppressed by debounce!");
echo "  -> OK: Message 4 ('tes') was debounced and suppressed!\n";

// Message 5: "BOT" arrives immediately (<10s) -> Suppressed by debounce
$burst5 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneBurstTest,
    'message' => 'BOT',
    'name' => 'Pasien Lag Test',
]);
assert($burst5['reply'] === null, "Message 5 ('BOT') must be suppressed by debounce!");
echo "  -> OK: Message 5 ('BOT') was debounced and suppressed!\n";

// Message 6: "MENU" arrives immediately (<10s) -> Suppressed by debounce
$burst6 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneBurstTest,
    'message' => 'MENU',
    'name' => 'Pasien Lag Test',
]);
assert($burst6['reply'] === null, "Message 6 ('MENU') must be suppressed by debounce!");
echo "  -> OK: Message 6 ('MENU') was debounced and suppressed!\n";

// Verify in database: Exactly ONE outbound message was sent to this phone number!
$stmtOutbound = $sqlite->prepare("
    SELECT COUNT(*) FROM whatsapp_messages 
    WHERE phone_number = ? AND direction = 'outbound'
");
$stmtOutbound->execute([$phoneBurstTest]);
$outboundCount = (int) $stmtOutbound->fetchColumn();

assert($outboundCount === 1, "Database must have recorded EXACTLY 1 outbound message, found: {$outboundCount}");
echo "  -> SUCCESS: Out of 6 burst messages, EXACTLY 1 outbound bot message was dispatched (5 were cleanly suppressed)!\n\n";

// ---------------------------------------------------------------------------------
// CASE 8: Consecutive '1' inputs (Choosing slot '1' -> Immediate Confirm '1')
// The user MUST NOT have to send chat 2-3 times! It must confirm on the FIRST '1'!
// ---------------------------------------------------------------------------------
echo "[CASE 8] Testing Consecutive '1' (Slot choice '1' -> Immediate Confirmation '1')...\n";
$phoneConsecutive = '628813120122';

// Set up conversation in CONFIRM_BOOKING state where previous step input was '1'
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$tomorrowDayOfWeek = (int) date('w', strtotime($tomorrow));

$sqlite->exec("
    INSERT OR IGNORE INTO therapists (id, name, is_active) VALUES (1, 'dr. Lenny Tandya, Sp.Ak', 1);
    INSERT INTO patients (id, name, phone) VALUES (99, 'Sujanto', '{$phoneConsecutive}');
    INSERT INTO clinic_schedules (id, day_of_week, is_active, therapist_id) VALUES (99, {$tomorrowDayOfWeek}, 1, 1);
");
$stateDataConfirm = [
    'patient_id' => 99,
    'patient_name' => 'Sujanto',
    'patient_phone' => $phoneConsecutive,
    'chosen_date' => $tomorrow,
    'chosen_time' => '08:00:00'
];
$sqlite->prepare("
    INSERT INTO whatsapp_conversations (phone_number, current_state, state_data, is_bot_active, last_interaction_at)
    VALUES (?, 'CONFIRM_BOOKING', ?, 1, CURRENT_TIMESTAMP)
")->execute([$phoneConsecutive, json_encode($stateDataConfirm)]);

// Simulate previous inbound message was '1' (slot selection)
\App\Services\WhatsAppCloudApiService::logMessage($phoneConsecutive, 'inbound', 'text', '1', 'received');
// Simulate bot replied with confirmation prompt
\App\Services\WhatsAppCloudApiService::logMessage($phoneConsecutive, 'outbound', 'text', '📋 KONFIRMASI PENDAFTARAN ANTREAN', 'sent');

// Now user IMMEDIATELY sends '1' to confirm (within 2 seconds!)
$resConfirm = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneConsecutive,
    'message' => '1',
    'name' => 'Sujanto',
    'id' => 'msg-conf-1'
]);

assert($resConfirm['status'] === true, 'Payload must be accepted, not ignored!');
assert(!empty($resConfirm['reply']), 'Confirmation must produce a bot reply on the VERY FIRST attempt!');
assert(str_contains($resConfirm['reply'], 'Pendaftaran Anda berhasil'), 'Bot reply must confirm booking successfully!');
assert($resConfirm['state'] === 'BOOKING_COMPLETED', 'State must be BOOKING_COMPLETED');
echo "  -> SUCCESS: Patient typing '1' at confirmation was processed INSTANTLY on the FIRST message (no 2-3x delays)!\n\n";

// ---------------------------------------------------------------------------------
// CASE 9: Patient Name with "Tes" (e.g. "Tes 123") must NOT trigger Main Menu!
// Must proceed directly to Langkah 2/3: Pilih Jadwal Pelayanan.
// ---------------------------------------------------------------------------------
echo "[CASE 9] Testing Registration with Unregistered Phone and Name 'Tes 123'...\n";
$phoneNewPatient = '62888888888';

// User selects '1' to start registration
$rRegStart = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneNewPatient,
    'message' => '1',
    'name' => 'Calon Pasien',
]);
assert($rRegStart['state'] === 'REGISTER_PATIENT', 'Must be in REGISTER_PATIENT state');

// User inputs unregistered phone number: "0888888888"
$rRegPhone = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneNewPatient,
    'message' => '0888888888',
    'name' => 'Calon Pasien',
]);
assert($rRegPhone['state'] === 'REGISTER_PATIENT', 'Must ask for patient name');
assert(str_contains($rRegPhone['reply'], 'belum terdaftar di klinik kami'), 'Bot must ask for patient full name');

// User now inputs patient name: "Tes 123" (contains "Tes")
$rRegName = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneNewPatient,
    'message' => 'Tes 123',
    'name' => 'Calon Pasien',
]);
assert($rRegName['state'] === 'SELECT_DATE', 'State must advance to SELECT_DATE, not reset to MAIN_MENU!');
assert(!empty($rRegName['reply']), 'Bot must reply with schedule date selection');
assert(str_contains($rRegName['reply'], 'LANGKAH 2/3: PILIH HARI PRAKTEK'), 'Must show Langkah 2/3: PILIH HARI PRAKTEK');
echo "  -> SUCCESS: Entering name 'Tes 123' advances to Langkah 2/3 (Pilih Tanggal) without being hijacked by greeting filter!\n\n";

// ---------------------------------------------------------------------------------
// CASE 10: 8-digit Phone & Name entered in single message (e.g. "08888888, tess1233")
// ---------------------------------------------------------------------------------
echo "[CASE 10] Testing Single-Message 8-digit Phone and Name ('08888888, tess1233')...\n";
$phoneSingleMsg = '628999888777';

// User starts registration
WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneSingleMsg,
    'message' => '1',
    'name' => 'Pasien Single Msg',
]);

// User enters: "08888888, tess1233"
$rSingle = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneSingleMsg,
    'message' => '08888888, tess1233',
    'name' => 'Pasien Single Msg',
]);
assert($rSingle['state'] === 'SELECT_DATE', 'Single message phone+name must advance directly to SELECT_DATE');
assert(str_contains($rSingle['reply'], 'LANGKAH 2/3: PILIH HARI PRAKTEK'), 'Must show available dates');
echo "  -> SUCCESS: Single message '08888888, tess1233' parsed 8-digit phone & name and advanced straight to date selection!\n\n";

// ---------------------------------------------------------------------------------
// CASE 11: Dynamic Clinic Name Setting in Welcome / Greeting Message
// ---------------------------------------------------------------------------------
echo "[CASE 11] Testing Dynamic Clinic Name Setting in Main Menu Greeting...\n";
\App\Models\Setting::set('clinic_name', 'Klinik Dr. Lenny Tandya');
$menuText = WhatsAppChatbotStateMachine::getMainMenuText();
assert(str_contains($menuText, 'Selamat datang di *Klinik Dr. Lenny Tandya*!'), 'Main Menu must use the clinic_name setting');

\App\Models\Setting::set('clinic_name', 'Klinik Dr. Lenny Tandya - Spesialis Akupunktur');
$menuTextUpdated = WhatsAppChatbotStateMachine::getMainMenuText();
assert(str_contains($menuTextUpdated, 'Selamat datang di *Klinik Dr. Lenny Tandya - Spesialis Akupunktur*!'), 'Updated clinic_name must reflect immediately in greeting');
echo "  -> SUCCESS: Updating clinic_name immediately updates the chatbot greeting message!\n\n";

echo "ALL TESTS PASSED 100% SUCCESSFULLY!\n";
