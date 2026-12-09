<?php
require_once __DIR__ . '/../public/index.php';

use App\Services\WhatsAppChatbotStateMachine;
use App\Controllers\WhatsAppWebhookController;
use App\Config\Database;

$pdo = Database::getConnection();

echo "=== TEST: EXACT USER REGISTRATION SCENARIOS ===\n\n";

$existingPhone = '6285825110090'; // Aveline Ong

// Reset conversation state
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$existingPhone]);

// -------------------------------------------------------------
// SCENARIO A: Existing Patient (Aveline Ong)
// -------------------------------------------------------------
echo "[SCENARIO A] Registered Patient Flow (No Extra Confirmation Question)...\n";

// A1: User sends "halo"
echo "  A1. Sending 'halo'...\n";
$r1 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $existingPhone,
    'message' => 'halo',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert(str_contains($r1['reply'], 'Selamat datang di'), 'Must show welcome main menu');
assert(str_contains($r1['reply'], '1️⃣ *Daftar antrean*'), 'Must show menu 1');
echo "      -> OK: Main menu received.\n";

// A2: User sends "1"
echo "  A2. Sending '1' (Daftar antrean)...\n";
$r2 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $existingPhone,
    'message' => '1',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert(str_contains($r2['reply'], 'LANGKAH 1/3: DATA PASIEN'), 'Must ask for patient data');
echo "      -> OK: Asks for patient phone/name.\n";

// A3: User sends registered phone "085825110090"
echo "  A3. Sending registered phone '085825110090'...\n";
$r3 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $existingPhone,
    'message' => '085825110090',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert(str_contains($r3['reply'], 'Aveline Ong'), 'Must automatically recognize Aveline Ong');
assert(str_contains($r3['reply'], 'LANGKAH 2/3: PILIH HARI PRAKTEK'), 'Must show Step 2/3 Available Days');
assert(mb_strlen($r3['reply']) <= 700, "Step 2 message must be <= 700 chars, got " . mb_strlen($r3['reply']));
echo "      -> OK: Automatically took name 'Aveline Ong' and showed open days list (Length: " . strlen($r3['reply']) . " chars in 1 bubble)!\n";

// A4: User selects day "1"
echo "  A4. Sending day '1'...\n";
$r4 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $existingPhone,
    'message' => '1',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert(str_contains($r4['reply'], 'LANGKAH 3/3: PILIH JAM PELAYANAN'), 'Must show Step 3/3 Time Slots');
assert(mb_strlen($r4['reply']) <= 700, "Step 3 message must be <= 700 chars, got " . mb_strlen($r4['reply']));
echo "      -> OK: Open time slots for selected day shown (Length: " . strlen($r4['reply']) . " chars in 1 bubble)!\n";

// A5: User selects time "1"
echo "  A5. Sending slot '1'...\n";
$r5 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $existingPhone,
    'message' => '1',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert(str_contains($r5['reply'], 'KONFIRMASI PENDAFTARAN ANTREAN'), 'Must show confirmation');
assert(str_contains($r5['reply'], 'Aveline Ong'), 'Must confirm for Aveline Ong');
echo "      -> OK: Confirmation summary shown.\n";

// A6: User confirms "YA"
echo "  A6. Sending 'YA'...\n";
$r6 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $existingPhone,
    'message' => 'YA',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert(str_contains($r6['reply'], 'Pendaftaran Anda berhasil'), 'Booking confirmed');
assert(str_contains($r6['reply'], 'Kode Booking:'), 'Booking code issued');
assert(str_contains($r6['reply'], 'No. Antrean:'), 'Queue number issued');
echo "      -> OK: Booking confirmed and ticket issued!\n\n";

// -------------------------------------------------------------
// SCENARIO B: Anti-"Halo Kak halo" Check (Greeting anywhere resets to menu)
// -------------------------------------------------------------
echo "[SCENARIO B] Anti-'Halo Kak halo' Regression Test...\n";
// Enter step 1
WhatsAppWebhookController::processFonntePayload([
    'sender' => $existingPhone,
    'message' => '1',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
// Now in REGISTER_PATIENT, user types "halo"
$rB = WhatsAppWebhookController::processFonntePayload([
    'sender' => $existingPhone,
    'message' => 'halo',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert(!str_contains($rB['reply'], 'Halo Kak halo'), "Must NEVER greet with 'Halo Kak halo'");
assert(str_contains($rB['reply'], 'Selamat datang di'), "Must reset to Main Menu");
echo "  -> OK: Typing 'halo' cleanly resets to Main Menu without naming patient 'halo'!\n\n";

// -------------------------------------------------------------
// SCENARIO C: New Unregistered Patient Flow
// -------------------------------------------------------------
echo "[SCENARIO C] New Patient Flow...\n";
$newPhone = '628999888123';
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$newPhone]);
$pdo->prepare("DELETE FROM patients WHERE phone = ? OR phone = ?")->execute([$newPhone, '08999888123']);

// Start registration
WhatsAppWebhookController::processFonntePayload([
    'sender' => $newPhone,
    'message' => '1',
    'name' => 'New User',
    'device' => '6281803881011'
]);

// Send new phone
$rC1 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $newPhone,
    'message' => '08999888123',
    'name' => 'New User',
    'device' => '6281803881011'
]);
assert(str_contains($rC1['reply'], 'belum terdaftar di klinik'), 'Must inform number is not registered');
assert(str_contains($rC1['reply'], 'Nama Lengkap Pasien'), 'Must ask for patient name');
echo "  C1. Asked for patient name.\n";

// Send patient name
$rC2 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $newPhone,
    'message' => 'Ratna Sari',
    'name' => 'New User',
    'device' => '6281803881011'
]);
assert(str_contains($rC2['reply'], 'Ratna Sari'), 'Must address Ratna Sari');
assert(str_contains($rC2['reply'], 'LANGKAH 2/3: PILIH HARI PRAKTEK'), 'Must show open days list');
echo "  C2. Registered 'Ratna Sari' and showed open days list!\n\n";

// -------------------------------------------------------------
echo "[SCENARIO D] Direct Name Input at Step 1 (No Phone Re-prompt)...\n";
$phoneD = '6287711223344';
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$phoneD]);
$pdo->prepare("DELETE FROM patients WHERE phone = ? OR phone = ?")->execute([$phoneD, '087711223344']);

// 1. Choose Menu 1
WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneD,
    'message' => '1',
    'name' => 'Budi',
    'device' => '6281803881011'
]);

// 2. User directly types just their name "Budi Darmawan"
$rD = WhatsAppWebhookController::processFonntePayload([
    'sender' => $phoneD,
    'message' => 'Budi Darmawan',
    'name' => 'Budi',
    'device' => '6281803881011'
]);
assert(str_contains($rD['reply'], 'Budi Darmawan'), 'Must address Budi Darmawan');
assert(str_contains($rD['reply'], 'LANGKAH 2/3: PILIH HARI PRAKTEK'), 'Must directly show open days list without re-asking phone');
echo "  -> OK: Directly typed name 'Budi Darmawan', bound to WhatsApp phone, and immediately received Step 2/3 open days list!\n\n";

echo "ALL SCENARIOS PASSED 100% PERFECTLY!\n";
