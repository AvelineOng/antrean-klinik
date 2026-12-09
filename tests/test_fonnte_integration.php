<?php
/**
 * Integration Test for Fonnte WhatsApp Gateway & Webhook Handling
 */

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/WhatsAppChatbotStateMachine.php';
require_once __DIR__ . '/../app/Controllers/WhatsAppWebhookController.php';

use App\Config\Database;
use App\Controllers\WhatsAppWebhookController;
use App\Models\Setting;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppChatbotStateMachine;

echo "=== RUNNING FONNTE INTEGRATION TESTS ===\n\n";

$pdo = Database::getConnection();

// Snapshot settings to restore cleanly afterward
$savedMode = Setting::get('whatsapp_mode', 'simulation');
$savedUiFlag = Setting::get('whatsapp_ui_updated', '0');
$savedFonnteToken = Setting::get('fonnte_token', '');
$savedBotActive = Setting::get('whatsapp_bot_active', '1');

$testPhone = '6289876543210';

try {
    // 1. Verify .env inline comment stripping worked
    echo "1. Testing .env inline comment stripping ... ";
    $envMode = getenv('WHATSAPP_MODE');
    assert(!str_contains((string)$envMode, '#'), "WHATSAPP_MODE must not contain inline comments, got: {$envMode}");
    echo "PASSED! (WHATSAPP_MODE='{$envMode}')\n";

    // 2. Verify Fonnte mode without token safely falls back to simulation (never claims fake 'sent')
    echo "2. Testing Fonnte mode without token falls back to simulation ... ";
    Setting::set('whatsapp_ui_updated', '1');
    Setting::set('whatsapp_mode', 'fonnte');
    Setting::set('fonnte_token', '');

    $creds = WhatsAppCloudApiService::getCredentials();
    assert($creds['mode'] === 'fonnte', 'Mode must resolve to fonnte when set in UI');

    $sendRes = WhatsAppCloudApiService::sendTextMessage($testPhone, 'Tes pesan Fonnte tanpa token');
    assert($sendRes['success'] === true && $sendRes['status'] === 'simulated', 'Empty token must safely use simulation');
    echo "PASSED!\n";

    // 3. Verify interactive buttons degrade gracefully to numbered text in Fonnte mode
    echo "3. Testing Interactive Buttons formatting in Fonnte mode ... ";
    $btnRes = WhatsAppCloudApiService::sendInteractiveButtons($testPhone, 'Silakan pilih:', [
        ['id' => '1', 'title' => 'Daftar Antrean'],
        ['id' => '2', 'title' => 'Cek Jadwal']
    ]);
    assert($btnRes['status'] === 'simulated', 'Still falls back to simulation without token');
    assert(str_contains($btnRes['body'], '1. Daftar Antrean') && str_contains($btnRes['body'], '2. Cek Jadwal'), 'Interactive buttons must be formatted as numbered text');
    echo "PASSED!\n";

    // 4. Verify Fonnte Webhook payload triggers chatbot state machine & logs DB messages
    echo "4. Testing Fonnte webhook payload processing ... ";
    $hookRes = WhatsAppWebhookController::processFonntePayload([
        'device' => '628111222333',
        'sender' => '089876543210',
        'message' => 'Halo',
        'name' => 'Pasien Tester',
        'inboxid' => 'fx-100'
    ]);
    assert($hookRes['status'] === 'EVENT_RECEIVED' && $hookRes['provider'] === 'fonnte', 'Webhook must accept Fonnte payload');
    assert($hookRes['state'] === 'MAIN_MENU', 'Bot must transition/reply MAIN_MENU');

    $stmt = $pdo->prepare("SELECT direction, message_body FROM whatsapp_messages WHERE phone_number = ? ORDER BY id DESC LIMIT 2");
    $stmt->execute([$testPhone]);
    $lastTwo = $stmt->fetchAll();
    assert(count($lastTwo) === 2, 'Expected inbound and outbound messages logged');
    assert($lastTwo[0]['direction'] === 'outbound' && str_contains($lastTwo[0]['message_body'], 'Selamat datang') && !str_contains($lastTwo[0]['message_body'], 'tidak valid'), 'Warm greeting must not show invalid warning');
    assert($lastTwo[1]['direction'] === 'inbound' && $lastTwo[1]['message_body'] === 'Halo', 'Inbound message must be logged');
    echo "PASSED!\n";

    // 5. Verify Group chat guard & Self-echo guard
    echo "5. Testing Fonnte group-chat and self-echo guards ... ";
    $groupRes = WhatsAppWebhookController::processFonntePayload([
        'device' => '628111222333',
        'sender' => '120363000000@g.us',
        'member' => $testPhone,
        'message' => 'Halo semua'
    ]);
    assert($groupRes['status'] === 'IGNORED_GROUP_MESSAGE', 'Group messages must be ignored');

    $selfRes = WhatsAppWebhookController::processFonntePayload([
        'device' => '08111222333',
        'sender' => '628111222333',
        'message' => 'Self echo'
    ]);
    assert($selfRes['status'] === 'IGNORED_SELF_MESSAGE', 'Self-echo messages must be ignored');
    echo "PASSED!\n";

    // 6. Verify global whatsapp_bot_active = '0' pauses automated replies
    echo "6. Testing global whatsapp_bot_active = 0 pause behavior ... ";
    Setting::set('whatsapp_bot_active', '0');
    $pausedRes = WhatsAppChatbotStateMachine::processMessage($testPhone, 'Halo');
    assert($pausedRes['state'] === 'BOT_DISABLED_GLOBAL' && $pausedRes['reply'] === null, 'Bot must pause when globally disabled');
    Setting::set('whatsapp_bot_active', '1');
    echo "PASSED!\n";

    echo "\n🎉 ALL 6 FONNTE INTEGRATION TESTS PASSED FLAWLESSLY!\n";
} finally {
    // Cleanup DB test state and messages
    $pdo->prepare("DELETE FROM whatsapp_messages WHERE phone_number = ?")->execute([$testPhone]);
    $pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$testPhone]);
    Setting::set('whatsapp_mode', $savedMode);
    Setting::set('whatsapp_ui_updated', $savedUiFlag);
    Setting::set('fonnte_token', $savedFonnteToken);
    Setting::set('whatsapp_bot_active', $savedBotActive);
}
