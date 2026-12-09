<?php
require_once __DIR__ . '/../public/index.php';

use App\Services\WhatsAppChatbotStateMachine;
use App\Services\WhatsAppCloudApiService;
use App\Config\Database;

$testPhone = '085825110090';
$normPhone = WhatsAppCloudApiService::normalizePhoneNumber($testPhone);

echo "Testing Chatbot with phone: {$normPhone}\n";

// Reset conversation state
$pdo = Database::getConnection();
$stmt = $pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?");
$stmt->execute([$normPhone]);

// Step 1: Send "1"
echo "\n--- Input 1: '1' ---\n";
$res1 = WhatsAppChatbotStateMachine::processMessage($normPhone, '1', null, 'Aveline');
echo "State: " . ($res1['state'] ?? 'none') . "\n";
echo "Reply preview:\n" . substr($res1['reply'] ?? '', 0, 150) . "...\n";

// Step 2: Send "Aveline Ong"
echo "\n--- Input 2: 'Aveline Ong' ---\n";
$res2 = WhatsAppChatbotStateMachine::processMessage($normPhone, 'Aveline Ong');
echo "State: " . ($res2['state'] ?? 'none') . "\n";
echo "Reply preview:\n" . ($res2['reply'] ?? '') . "\n";

// Step 3: Send "1" (select slot 1)
echo "\n--- Input 3: '1' ---\n";
$res3 = WhatsAppChatbotStateMachine::processMessage($normPhone, '1');
echo "State: " . ($res3['state'] ?? 'none') . "\n";
echo "Reply preview:\n" . ($res3['reply'] ?? '') . "\n";

// Step 4: Send "YA" (confirm)
echo "\n--- Input 4: 'YA' ---\n";
$res4 = WhatsAppChatbotStateMachine::processMessage($normPhone, 'YA');
echo "State: " . ($res4['state'] ?? 'none') . "\n";
echo "Reply preview:\n" . ($res4['reply'] ?? '') . "\n";
