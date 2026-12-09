<?php
/**
 * Test: Full End-to-End Flow for WhatsApp Chatbot (Fonnte & Webhook)
 */
require_once __DIR__ . '/../public/index.php';

use App\Controllers\WhatsAppWebhookController;
use App\Services\WhatsAppChatbotStateMachine;
use App\Services\WhatsAppCloudApiService;
use App\Config\Database;

$pdo = Database::getConnection();

echo "=== FULL TEST: WHATSAPP CHATBOT REGISTRATION & GREETING FLOW ===\n\n";

$testSenderPhone = '6287771234999';

// Reset conversation state for clean test
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$testSenderPhone]);

// -------------------------------------------------------------
// STEP 1: Greeting "halo tes"
// -------------------------------------------------------------
echo "[STEP 1] Testing Greeting 'halo tes' via Fonnte Webhook Payload...\n";
$res1 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testSenderPhone,
    'message' => 'halo tes',
    'name' => 'Budi Tester',
    'device' => '6281803881011'
]);
echo "RES1: " . json_encode($res1) . "\n";

assert($res1['status'] === true, 'Webhook must accept event');
assert(!empty($res1['reply']), 'Reply must NOT be empty');
assert(str_contains($res1['reply'], 'Selamat datang di'), 'Reply must contain clinic welcome message');
assert(str_contains($res1['reply'], '1️⃣ *Daftar antrean*'), 'Reply must show Main Menu option 1');
assert(str_contains($res1['reply'], '2️⃣ *Cek jadwal tersedia*'), 'Reply must show Main Menu option 2');
echo "  -> OK: Chatbot responds to 'halo tes' with complete Main Menu!\n\n";

// -------------------------------------------------------------
// STEP 2: Choose menu "1" (Daftar antrean)
// -------------------------------------------------------------
echo "[STEP 2] Testing User Selection '1' (Daftar antrean)...\n";
$res2 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testSenderPhone,
    'message' => '1',
    'name' => 'Budi Tester',
    'device' => '6281803881011'
]);

assert($res2['status'] === true);
assert(str_contains($res2['reply'], 'LANGKAH 1/3: DATA PASIEN'), 'Must ask for patient data');
assert(str_contains($res2['reply'], 'Nomor Telepon / HP Pasien'), 'Must prompt for phone number');
echo "  -> OK: Chatbot enters Step 1/3 and asks for patient phone / name!\n\n";

// -------------------------------------------------------------
// STEP 3: Provide Name & Phone: "Budi Santoso, 087771234999"
// -------------------------------------------------------------
echo "[STEP 3] Testing Patient Identity Input 'Budi Santoso, 087771234999'...\n";
$res3 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testSenderPhone,
    'message' => 'Budi Santoso, 087771234999',
    'name' => 'Budi Tester',
    'device' => '6281803881011'
]);

assert($res3['status'] === true);
assert(str_contains($res3['reply'], 'LANGKAH 2/3: PILIH HARI PRAKTEK'), 'Must show available days list');
assert(str_contains($res3['reply'], 'Budi Santoso'), 'Must greet with patient name');
assert(str_contains($res3['reply'], '1. *'), 'Must display numbered day choices starting at 1');
echo "  -> OK: Chatbot displays up to 5-day open schedule list (Langkah 2/3)!\n\n";

// -------------------------------------------------------------
// STEP 4: Pick Day "1"
// -------------------------------------------------------------
echo "[STEP 4] Testing Day Selection '1'...\n";
$res4 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testSenderPhone,
    'message' => '1',
    'name' => 'Budi Tester',
    'device' => '6281803881011'
]);

assert($res4['status'] === true);
assert(str_contains($res4['reply'], 'LANGKAH 3/3: PILIH JAM PELAYANAN'), 'Must show open time slots');
echo "  -> OK: Chatbot displays time slots for chosen day (Langkah 3/3)!\n\n";

// -------------------------------------------------------------
// STEP 5: Pick Time "1"
// -------------------------------------------------------------
echo "[STEP 5] Testing Time Selection '1'...\n";
$res5 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testSenderPhone,
    'message' => '1',
    'name' => 'Budi Tester',
    'device' => '6281803881011'
]);

assert($res5['status'] === true);
assert(str_contains($res5['reply'], 'KONFIRMASI PENDAFTARAN ANTREAN'), 'Must show confirmation summary');
assert(str_contains($res5['reply'], 'Budi Santoso'), 'Confirmation must mention patient name');
assert(str_contains($res5['reply'], 'Ketik *YA* atau *1* untuk MENYIMPAN booking'), 'Must ask for final confirmation');
echo "  -> OK: Chatbot shows confirmation summary!\n\n";

// -------------------------------------------------------------
// STEP 6: Confirm booking "YA"
// -------------------------------------------------------------
echo "[STEP 6] Testing Final Confirmation 'YA'...\n";
$res6 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testSenderPhone,
    'message' => 'YA',
    'name' => 'Budi Tester',
    'device' => '6281803881011'
]);

assert($res6['status'] === true);
assert(str_contains($res6['reply'], 'Pendaftaran Anda berhasil'), 'Must confirm successful booking');
assert(str_contains($res6['reply'], 'No. Antrean:'), 'Must issue queue number');
assert(str_contains($res6['reply'], 'Kode Booking:'), 'Must issue booking code');
echo "  -> OK: Appointment successfully registered with official Queue & Booking Code!\n\n";

// -------------------------------------------------------------
// STEP 7: Anti-Block Check: Rapid messaging should NOT get blocked
// -------------------------------------------------------------
echo "[STEP 7] Testing Rapid Messaging (Anti-Rate-Limit & Anti-Duplicate Check)...\n";
for ($i = 1; $i <= 5; $i++) {
    $rapidRes = WhatsAppWebhookController::processFonntePayload([
        'sender' => $testSenderPhone,
        'message' => 'halo tes',
        'name' => 'Budi Tester',
        'device' => '6281803881011'
    ]);
    assert(!str_contains($rapidRes['reply'] ?? '', 'Batas Pesan Chatbot Tercapai'), "Rapid message $i must NOT be rate-limited");
    assert(!empty($rapidRes['reply']), "Rapid message $i must NOT be dropped");
}
echo "  -> OK: Rapid messages are accepted smoothly without blocking!\n\n";

echo "ALL CHATBOT TESTS PASSED 100% SUCCESSFULLY!\n";
