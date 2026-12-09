<?php
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/WhatsAppChatbotStateMachine.php';

use App\Config\Database;
use App\Models\Setting;
use App\Services\WhatsAppChatbotStateMachine;

Setting::set('whatsapp_mode', 'simulation');
Setting::set('whatsapp_bot_active', '1');

$testPhone = '6289900011122';
$pdo = Database::getConnection();
$pdo->prepare("DELETE FROM whatsapp_messages WHERE conversation_id IN (SELECT id FROM whatsapp_conversations WHERE phone_number = ?)")->execute([$testPhone]);
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$testPhone]);

echo "=== TESTING 5-DAY SCHEDULE SLOT DISPLAY IN LANGKAH 2/3 ===\n";

// 1. Send '1'
$m1 = WhatsAppChatbotStateMachine::processMessage($testPhone, '1');
// 2. Send Name & Phone
$m2 = WhatsAppChatbotStateMachine::processMessage($testPhone, 'Dewi Lestari, 081234567811');

assert($m2['state'] === 'SELECT_SLOT', "Should be in SELECT_SLOT");
echo "Bot Reply Preview:\n----------------------------------------------------\n";
echo $m2['reply'] . "\n----------------------------------------------------\n";

// Count days shown (marked by 📌)
$dayMatches = preg_match_all('/📌\s+\*([^\*]+)\*/', $m2['reply'], $matches);
echo "Jumlah hari yang ditampilkan: {$dayMatches} hari\n";
foreach ($matches[1] as $idx => $dName) {
    echo "  " . ($idx + 1) . ". {$dName}\n";
}

assert($dayMatches >= 4, "Should display at least 4-5 open operational days!");

// Test selecting a slot by index dynamically
preg_match('/(\d+)\.\s+\*14:00\s+-\s+15:00\s+WIB\*/', $m2['reply'], $matchSlot);
$slotNum = $matchSlot[1] ?? '1';
echo "\nTesting selecting slot $slotNum (14:00 - 15:00) ...\n";
$m3 = WhatsAppChatbotStateMachine::processMessage($testPhone, $slotNum);
assert($m3['state'] === 'CONFIRM_BOOKING', "State should be CONFIRM_BOOKING");
assert(str_contains($m3['reply'], '14:00 - 15:00 WIB'), "Should be 14:00");
echo "  -> CONFIRMATION SUMMARY OK: Selected slot $slotNum at 14:00 - 15:00 WIB!\n";

echo "\n✨ 5-DAY SCHEDULE VERIFICATION PASSED 100%!\n";
