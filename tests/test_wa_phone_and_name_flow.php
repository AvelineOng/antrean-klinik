<?php
/**
 * Test WhatsApp Chatbot: Phone Number & Name Input Flow
 */

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/WhatsAppChatbotStateMachine.php';

use App\Config\Database;
use App\Models\Setting;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppChatbotStateMachine;

$pdo = Database::getConnection();

// Enable simulation mode
Setting::set('whatsapp_mode', 'simulation');
Setting::set('whatsapp_bot_active', '1');

echo "=== TESTING NEW WHATSAPP CHATBOT REGISTRATION FLOW ===\n\n";

$testSenderPhone = '6289912345678';
$pdo->prepare("DELETE FROM appointments WHERE patient_id IN (SELECT id FROM patients WHERE phone LIKE '%81234567800%')")->execute();
$pdo->prepare("DELETE FROM patients WHERE phone LIKE '%81234567800%'")->execute();
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$testSenderPhone]);

// 1. User sends 1 (Daftar Antrean)
echo "1. User sends '1' to register ...\n";
$m1 = WhatsAppChatbotStateMachine::processMessage($testSenderPhone, '1');
assert($m1['state'] === 'REGISTER_PATIENT', "State should be REGISTER_PATIENT");
assert(!str_contains($m1['reply'], 'Nomor WhatsApp Anda'), "Should NOT auto-read sender WA phone!");
assert(str_contains($m1['reply'], 'LANGKAH 1/3: DATA PASIEN'), "Should show Langkah 1/3 Data Pasien");
assert(str_contains($m1['reply'], 'Nomor Telepon / HP Pasien'), "Should prompt for patient phone");
echo "   -> PASSED! Prompted for patient phone number without auto-binding sender phone.\n\n";

// 2. User inputs phone number of a new patient: 081298765432
$patientPhone = '081298765432';
$normPatientPhone = WhatsAppCloudApiService::normalizePhoneNumber($patientPhone);
$pdo->prepare("DELETE FROM appointments WHERE patient_id IN (SELECT id FROM patients WHERE phone LIKE '%81298765432%')")->execute();
$pdo->prepare("DELETE FROM patients WHERE phone LIKE '%81298765432%'")->execute();

echo "2. User inputs phone number '{$patientPhone}' ...\n";
$m2 = WhatsAppChatbotStateMachine::processMessage($testSenderPhone, $patientPhone);
assert($m2['state'] === 'REGISTER_PATIENT', "State should remain REGISTER_PATIENT while asking for name");
assert(str_contains($m2['reply'], 'belum terdaftar'), "Should note that phone is not registered yet");
assert(str_contains($m2['reply'], 'Nama Lengkap Pasien'), "Should ask for patient full name");
echo "   -> PASSED! Bot asked for patient full name.\n\n";

// 3. User inputs patient name: "Hendra Gunawan"
echo "3. User inputs patient name 'Hendra Gunawan' ...\n";
$m3 = WhatsAppChatbotStateMachine::processMessage($testSenderPhone, 'Hendra Gunawan');
assert($m3['state'] === 'SELECT_SLOT', "State should transition to SELECT_SLOT (Langkah 2)");
assert(str_contains($m3['reply'], 'Hendra Gunawan'), "Should greet patient by name");
assert(str_contains($m3['reply'], 'LANGKAH 2/3: PILIH HARI & JAM'), "Should show Langkah 2/3 schedule options");
echo "   -> PASSED! Bot greeted Hendra Gunawan and displayed available slots.\n\n";

// 4. User selects slot: "1"
echo "4. User selects slot '1' ...\n";
$m4 = WhatsAppChatbotStateMachine::processMessage($testSenderPhone, '1');
assert($m4['state'] === 'CONFIRM_BOOKING', "State should transition to CONFIRM_BOOKING (Langkah 3)");
assert(str_contains($m4['reply'], 'LANGKAH 3/3: KONFIRMASI PENDAFTARAN'), "Should show Langkah 3/3 confirmation");
assert(str_contains($m4['reply'], 'Hendra Gunawan'), "Should show patient name in confirmation");
assert(str_contains($m4['reply'], '081298765432'), "Should show patient phone in confirmation");
echo "   -> PASSED! Bot displayed confirmation summary with correct name and phone.\n\n";

// 5. User confirms with "YA"
echo "5. User confirms registration with 'YA' ...\n";
$m5 = WhatsAppChatbotStateMachine::processMessage($testSenderPhone, 'YA');
assert($m5['state'] === 'BOOKING_COMPLETED', "State should be BOOKING_COMPLETED");
assert(str_contains($m5['reply'], 'Kode Booking:'), "Should contain booking code");
assert(str_contains($m5['reply'], 'No. Antrean:'), "Should contain queue number");
assert(str_contains($m5['reply'], 'Hendra Gunawan'), "Should confirm patient name");
echo "   -> PASSED! Booking created successfully in database.\n\n";

// 6. Test Two-in-One Input: Name & Phone together
echo "6. Testing two-in-one input: 'Budi Santoso, 081234567800' ...\n";
WhatsAppChatbotStateMachine::processMessage($testSenderPhone, '0'); // back to main menu
WhatsAppChatbotStateMachine::processMessage($testSenderPhone, '1'); // select daftar
$mTwoInOne = WhatsAppChatbotStateMachine::processMessage($testSenderPhone, 'Budi Santoso, 081234567800');
assert($mTwoInOne['state'] === 'SELECT_SLOT', "Should immediately proceed to SELECT_SLOT");
assert(str_contains($mTwoInOne['reply'], 'Budi Santoso'), "Should greet Budi Santoso");
echo "   -> PASSED! Extracted name and phone simultaneously.\n\n";

// 7. Test Existing Patient Phone Lookup
echo "7. Testing existing patient phone lookup with '081298765432' (Hendra Gunawan) ...\n";
$testSenderPhone2 = '6289912345679';
$pdo->prepare("DELETE FROM whatsapp_messages WHERE conversation_id IN (SELECT id FROM whatsapp_conversations WHERE phone_number = ?)")->execute([$testSenderPhone2]);
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$testSenderPhone2]);
WhatsAppChatbotStateMachine::processMessage($testSenderPhone2, '1'); // select daftar
$mExisting = WhatsAppChatbotStateMachine::processMessage($testSenderPhone2, '081298765432');
assert(str_contains($mExisting['reply'], 'DATA PASIEN DITEMUKAN'), "Should report patient found");
assert(str_contains($mExisting['reply'], 'Hendra Gunawan'), "Should display existing patient name");
$mConfirmExisting = WhatsAppChatbotStateMachine::processMessage($testSenderPhone2, '1');
assert($mConfirmExisting['state'] === 'SELECT_SLOT', "Should proceed to SELECT_SLOT when user confirms");
echo "   -> PASSED! Recognized existing patient and allowed quick booking.\n\n";

echo "✨ ALL WHATSAPP PHONE & NAME REGISTRATION SCENARIOS PASSED 100%!\n";
