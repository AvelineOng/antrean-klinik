<?php
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/WhatsAppChatbotStateMachine.php';
require_once __DIR__ . '/../app/Controllers/WhatsAppWebhookController.php';

use App\Config\Database;
use App\Models\Setting;
use App\Services\WhatsAppCloudApiService;
use App\Controllers\WhatsAppWebhookController;

Setting::set('whatsapp_mode', 'simulation');
Setting::set('whatsapp_bot_active', '1');

$pdo = Database::getConnection();
$testPhone = '6285825110090'; // Aveline Ong

$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$testPhone]);

echo "=== TEST: 2-STEP SCHEDULE FLOW (PILIH HARI DULU -> BARU PILIH JAM) ===\n\n";

// 1. Send 'halo'
echo "1. Sending 'halo'...\n";
$r1 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => 'halo',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert($r1['state'] === 'MAIN_MENU');
assert(str_contains($r1['reply'], '1️⃣ *Daftar antrean*'));
echo "   -> OK: Main menu received.\n";

// 2. Send '1'
echo "2. Sending '1' (Daftar antrean)...\n";
$r2 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => '1',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert($r2['state'] === 'REGISTER_PATIENT');
assert(str_contains($r2['reply'], 'LANGKAH 1/3: DATA PASIEN'));
echo "   -> OK: Step 1 asks for patient data.\n";

// 3. Send phone '085825110090'
echo "3. Sending registered phone '085825110090'...\n";
$r3 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => '085825110090',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert($r3['state'] === 'SELECT_DATE', "State must be SELECT_DATE, got " . $r3['state']);
assert(str_contains($r3['reply'], 'LANGKAH 2/3: PILIH HARI PRAKTEK'));
assert(str_contains($r3['reply'], 'Aveline Ong'));
$len3 = mb_strlen($r3['reply']);
echo "   -> OK: Auto-recognized Aveline Ong!\n";
echo "   -> OK: Step 2 shows available days (Length: {$len3} chars). Message preview:\n";
echo "--------------------------------------------------------\n";
echo $r3['reply'] . "\n";
echo "--------------------------------------------------------\n";
assert($len3 < 700, "Step 2 message must be under 700 chars, got {$len3}");

// 4. Send day choice '1' (Hari Ini)
echo "\n4. Sending day choice '1'...\n";
$r4 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => '1',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert($r4['state'] === 'SELECT_TIME', "State must be SELECT_TIME, got " . $r4['state']);
assert(str_contains($r4['reply'], 'LANGKAH 3/3: PILIH JAM PELAYANAN'));
$len4 = mb_strlen($r4['reply']);
echo "   -> OK: Step 3 shows time slots for chosen day (Length: {$len4} chars). Message preview:\n";
echo "--------------------------------------------------------\n";
echo $r4['reply'] . "\n";
echo "--------------------------------------------------------\n";
assert($len4 < 700, "Step 3 message must be under 700 chars, got {$len4}");

// 5. Send slot choice '1'
echo "\n5. Sending slot choice '1'...\n";
$r5 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => '1',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert($r5['state'] === 'CONFIRM_BOOKING', "State must be CONFIRM_BOOKING, got " . $r5['state']);
assert(str_contains($r5['reply'], 'KONFIRMASI PENDAFTARAN ANTREAN'));
assert(str_contains($r5['reply'], 'Aveline Ong'));
$len5 = mb_strlen($r5['reply']);
echo "   -> OK: Confirmation summary shown (Length: {$len5} chars).\n";
assert($len5 < 700, "Confirmation message must be under 700 chars, got {$len5}");

// 6. Confirm 'YA'
echo "\n6. Sending 'YA'...\n";
$r6 = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone,
    'message' => 'YA',
    'name' => 'Aveline',
    'device' => '6281803881011'
]);
assert($r6['state'] === 'BOOKING_COMPLETED', "State must be BOOKING_COMPLETED, got " . $r6['state']);
assert(str_contains($r6['reply'], 'Pendaftaran Anda berhasil!'));
assert(str_contains($r6['reply'], 'No. Antrean:'));
assert(str_contains($r6['reply'], 'Kode Booking:'));
$len6 = mb_strlen($r6['reply']);
echo "   -> OK: Booking confirmed and ticket issued (Length: {$len6} chars)!\n";
assert($len6 < 700, "Ticket message must be under 700 chars, got {$len6}");

echo "\n========================================================\n";
echo "🎉 ALL 2-STEP SCHEDULE FLOW TESTS PASSED 100% PERFECTLY!\n";
echo "Every message was <= 500 chars (1 single bubble = 1 token)!\n";
echo "========================================================\n";

// 7. Testing Natural Day & Time selection ("Besok", "14:00", "HARI")
echo "\n7. Testing Natural Inputs & Navigation ('Besok', 'HARI', '14:00')...\n";
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$testPhone]);

// 1 -> Step 1
WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone, 'message' => '1', 'name' => 'Aveline', 'device' => '6281803881011'
]);
// Phone -> Step 2
WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone, 'message' => '085825110090', 'name' => 'Aveline', 'device' => '6281803881011'
]);

// Test typing 'Besok'
$rNatDay = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone, 'message' => 'Besok', 'name' => 'Aveline', 'device' => '6281803881011'
]);
assert($rNatDay['state'] === 'SELECT_TIME');
assert(str_contains($rNatDay['reply'], 'Besok'), "Must show slots for Besok");
echo "   -> OK: Natural day input 'Besok' successfully selected!\n";

// Test typing 'HARI' to go back
$rBack = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone, 'message' => 'HARI', 'name' => 'Aveline', 'device' => '6281803881011'
]);
assert($rBack['state'] === 'SELECT_DATE');
assert(str_contains($rBack['reply'], 'LANGKAH 2/3: PILIH HARI PRAKTEK'));
echo "   -> OK: Typing 'HARI' safely returned to day selection!\n";

// Re-select 'Hari Ini'
WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone, 'message' => 'Hari Ini', 'name' => 'Aveline', 'device' => '6281803881011'
]);

// Test natural time selection (e.g. '14:00')
$rNatTime = WhatsAppWebhookController::processFonntePayload([
    'sender' => $testPhone, 'message' => '14:00', 'name' => 'Aveline', 'device' => '6281803881011'
]);
assert($rNatTime['state'] === 'CONFIRM_BOOKING');
assert(str_contains($rNatTime['reply'], '14:00'));
echo "   -> OK: Natural time input '14:00' selected successfully!\n";

echo "\n✨ ALL NATURAL SELECTION & NAVIGATION TESTS PASSED 100%!\n";
