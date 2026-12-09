<?php
/**
 * Automated Verification Script for Single Therapist Scheduling & WhatsApp Cloud API Chatbot
 */

require_once __DIR__ . '/../public/index.php'; // sets up autoloader & database

use App\Config\Database;
use App\Models\Setting;
use App\Services\SingleTherapistSchedulingService;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppChatbotStateMachine;
use App\Services\QrCodeService;

echo "=== RUNNING ACUPUNCTURE CLINIC VERIFICATION TESTS ===" . PHP_EOL . PHP_EOL;

$pdo = Database::getConnection();
$testDate = date('Y-m-d', strtotime('+3 days'));

// Clean up any previous test runs for testDate
$pdo->prepare("DELETE FROM queues WHERE queue_date = ?")->execute([$testDate]);
$pdo->prepare("DELETE FROM appointments WHERE appointment_date = ?")->execute([$testDate]);

// 1. Test Slots Generation
echo "1. Testing Slots Generation for date: {$testDate} ... ";
$slots = SingleTherapistSchedulingService::getSlotsForDate($testDate);
assert(count($slots) > 0, "Slots should not be empty");
$breakSlot = array_values(array_filter($slots, fn($s) => $s['start_time'] === '12:00'))[0] ?? null;
assert($breakSlot !== null && $breakSlot['is_break'] === true, "12:00 slot must be break time");
echo "PASSED! Generated " . count($slots) . " slots. 12:00 is break time." . PHP_EOL;

// 2. Test Multi-Capacity per Hour Quota System (Online 8 slots, Walk-in 3 slots)
echo "2. Testing Multi-Capacity per Hour Quota System ... " . PHP_EOL;

// Get or create test patient
$testPatientId = $pdo->query("SELECT id FROM patients LIMIT 1")->fetchColumn();
$quotaOnline = (int) Setting::get('quota_online_per_slot', '8');
$quotaWalkin = (int) Setting::get('quota_walkin_per_slot', '3');

echo "   - Booking Patient 1 at 09:00 (Online) ... ";
$bookingResult1 = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => $testPatientId,
    'appointment_date' => $testDate,
    'start_time' => '09:00',
    'registration_source' => 'website'
]);
assert($bookingResult1['success'] === true, "Slot 09:00 should be bookable initially");
echo "PASSED! Created Booking: {$bookingResult1['booking_code']} (Antrean: {$bookingResult1['queue_number']})." . PHP_EOL;

echo "   - Booking Patient 2 at the SAME 09:00 hour (Multiple capacity test) ... ";
$bookingResult2 = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => $testPatientId,
    'appointment_date' => $testDate,
    'start_time' => '09:00',
    'registration_source' => 'website'
]);
assert($bookingResult2['success'] === true, "Second booking for the same slot must succeed under multi-capacity quota!");
echo "PASSED! Created Booking 2: {$bookingResult2['booking_code']} (Antrean: {$bookingResult2['queue_number']})." . PHP_EOL;

echo "   - Filling remaining online slots up to quota ({$quotaOnline}) ... ";
for ($i = 3; $i <= $quotaOnline; $i++) {
    $bRes = SingleTherapistSchedulingService::createBookingWithLock([
        'patient_id' => $testPatientId,
        'appointment_date' => $testDate,
        'start_time' => '09:00',
        'registration_source' => 'website'
    ]);
    assert($bRes['success'] === true, "Booking #{$i} up to quota must succeed");
}
echo "PASSED! Successfully booked all {$quotaOnline} online slots." . PHP_EOL;

echo "   - Attempting to book Online Patient #" . ($quotaOnline + 1) . " (Exceeding Online Quota) ... ";
$bookingResultOver = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => $testPatientId,
    'appointment_date' => $testDate,
    'start_time' => '09:00',
    'registration_source' => 'website'
]);
assert($bookingResultOver['success'] === false, "Online booking exceeding online quota must be rejected!");
assert($bookingResultOver['error_code'] === 'THERAPIST_BUSY', "Error code must indicate online quota is full");
assert(!empty($bookingResultOver['alternatives']), "Must return alternative available slots");
echo "PASSED! Quota excess properly blocked with message: '{$bookingResultOver['error']}'" . PHP_EOL;

echo "   - Testing Walk-in booking at 09:00 while online quota is full ... ";
$bWalkin09 = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => $testPatientId,
    'appointment_date' => $testDate,
    'start_time' => '09:00',
    'registration_source' => 'walk_in'
]);
assert($bWalkin09['success'] === true, "Walk-in booking must succeed using its own walk-in quota even when online is full");
echo "PASSED! Walk-in successfully booked: {$bWalkin09['booking_code']} (Antrean: {$bWalkin09['queue_number']})." . PHP_EOL;

// 3. Test Walk-in Slot Quota Restriction
echo "3. Testing Walk-in Slot Quota Restriction ... " . PHP_EOL;
echo "   - Attempting to book 14:00 (designated walk-in slot) via WEBSITE booking ... ";
$resOnlineWalkin = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => $testPatientId,
    'appointment_date' => $testDate,
    'start_time' => '14:00',
    'registration_source' => 'website'
]);
assert($resOnlineWalkin['success'] === false, "Online booking of locked walk-in slot must fail");
assert($resOnlineWalkin['error_code'] === 'WALKIN_ONLY_RESTRICTED', "Error code must be WALKIN_ONLY_RESTRICTED");
echo "PASSED! Rejected with WALKIN_ONLY_RESTRICTED." . PHP_EOL;

echo "   - Attempting to book 14:00 via WALK-IN booking (Receptionist) ... ";
$resWalkin = SingleTherapistSchedulingService::createBookingWithLock([
    'patient_id' => $testPatientId,
    'appointment_date' => $testDate,
    'start_time' => '14:00',
    'registration_source' => 'walk_in'
]);
assert($resWalkin['success'] === true, "Receptionist must be able to book walk-in slot");
echo "PASSED! Receptionist successfully booked walk-in slot: {$resWalkin['booking_code']} (Antrean: {$resWalkin['queue_number']})." . PHP_EOL;

// 4 & 5. Isolate WhatsApp mode to simulation so live provider settings aren't disrupted or spammed
$origWaMode = Setting::get('whatsapp_mode', 'simulation');
$origWaUiFlag = Setting::get('whatsapp_ui_updated', '0');
$origBotActive = Setting::get('whatsapp_bot_active', '1');
Setting::set('whatsapp_ui_updated', '1');
Setting::set('whatsapp_mode', 'simulation');
Setting::set('whatsapp_bot_active', '1');

try {
// 4. Test Meta WhatsApp Cloud API Service & Webhook
echo "4. Testing WhatsApp Cloud API Service & Webhook Verification ... " . PHP_EOL;
$verifyRes = WhatsAppCloudApiService::verifyWebhookSubscription('subscribe', 'KLINIK_AKUPUNKTUR_VERIFY_TOKEN_2026', 'CHALLENGE_STRING_12345');
assert($verifyRes === 'CHALLENGE_STRING_12345', "Webhook challenge must match");
echo "   - Meta Webhook Subscription Verification: PASSED!" . PHP_EOL;

$sendRes = WhatsAppCloudApiService::sendTextMessage('081234567801', 'Halo, ini uji coba pesan WhatsApp Cloud API');
assert($sendRes['success'] === true, "Send message must succeed in simulation or live mode");
assert($sendRes['status'] === 'simulated' || $sendRes['status'] === 'sent', "Status must be simulated or sent");
echo "   - Outbound WhatsApp Message Dispatch: PASSED! (Status: {$sendRes['status']})" . PHP_EOL;

// 5. Test State-based WhatsApp Chatbot Flow
echo "5. Testing WhatsApp Chatbot State Machine ... " . PHP_EOL;
$testPhone = '6289998887771';
$pdo->prepare("DELETE FROM whatsapp_messages WHERE conversation_id IN (SELECT id FROM whatsapp_conversations WHERE phone_number = ?)")->execute([$testPhone]);
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$testPhone]);
$pdo->prepare("DELETE FROM appointments WHERE patient_id IN (SELECT id FROM patients WHERE phone = ?)")->execute([$testPhone]);
$pdo->prepare("DELETE FROM patients WHERE phone = ?")->execute([$testPhone]);

// Step 1: Greeting
$m1 = WhatsAppChatbotStateMachine::processMessage($testPhone, 'MENU');
assert($m1['state'] === 'MAIN_MENU', "Must be in MAIN_MENU");
assert(str_contains($m1['reply'], 'Selamat datang'), "Must contain greeting");
echo "   - Step 1 (Main Menu Greeting): PASSED!" . PHP_EOL;

// Step 1b: Cek Jadwal Hari Ini respects passed slots
$mSched = WhatsAppChatbotStateMachine::processMessage($testPhone, '2');
assert($mSched['state'] === 'MAIN_MENU', "Schedule check must remain in MAIN_MENU");
if (time() > strtotime(date('Y-m-d') . ' 08:00')) {
    assert(!str_contains($mSched['reply'], '08:00 - 09:00 WIB : 🟢 Tersedia'), "Passed 08:00 slot must never show Tersedia");
}
echo "   - Step 1b (Schedule Check Past Slots Guard): PASSED!" . PHP_EOL;

// Step 2: Choose 1 (Daftar Antrean) for unregistered WhatsApp number
$m2 = WhatsAppChatbotStateMachine::processMessage($testPhone, '1');
assert($m2['state'] === 'REGISTER_PATIENT', "Must enter REGISTER_PATIENT");
assert(str_contains($m2['reply'], 'LANGKAH 1/3') && str_contains($m2['reply'], 'Nama Lengkap Pasien'), "Must ask Name for unregistered phone as Langkah 1/3");
assert(!str_contains($m2['reply'], '1/4'), "Must never mention 1/4");
echo "   - Step 2 (Unregistered Phone -> Name Prompt): PASSED!" . PHP_EOL;

// Step 3: Input Patient Name -> phone automatically mapped, greets by name and goes directly to slot selection
$m3 = WhatsAppChatbotStateMachine::processMessage($testPhone, 'Ahmad Subagyo');
assert($m3['state'] === 'SELECT_SLOT', "Must transition to SELECT_SLOT, got {$m3['state']}");
assert(str_contains($m3['reply'], 'Ahmad Subagyo'), "Must greet registered patient by name");
assert(str_contains($m3['reply'], 'LANGKAH 2/3') && str_contains($m3['reply'], 'PILIH HARI & JAM YANG TERSEDIA'), "Must show available days and hours together");
echo "   - Step 3 (Name Input -> Registered, Greets by Name & Shows Slots): PASSED!" . PHP_EOL;

// Verify member uniqueness by phone number (no duplicate patient row when same phone re-registers)
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE phone = ?");
$cntStmt->execute([$testPhone]);
assert((int) $cntStmt->fetchColumn() === 1, "Member phone must uniquely identify patient record");

// Step 4: Pick combined Day+Time Slot (e.g. 1) -> goes directly to CONFIRM_BOOKING (Langkah 3/3)
$m4 = WhatsAppChatbotStateMachine::processMessage($testPhone, '1');
assert($m4['state'] === 'CONFIRM_BOOKING', "Must transition directly to CONFIRM_BOOKING");
assert(str_contains($m4['reply'], 'LANGKAH 3/3: KONFIRMASI PENDAFTARAN'), "Must show confirmation summary");
echo "   - Step 4 (Slot -> Direct Confirmation Summary): PASSED!" . PHP_EOL;

// Step 5: Confirm Booking (YA)
$m5 = WhatsAppChatbotStateMachine::processMessage($testPhone, 'YA');
assert($m5['state'] === 'BOOKING_COMPLETED', "Must complete booking");
assert(str_contains($m5['reply'], 'Pendaftaran Anda berhasil'), "Must report booking success");
assert(str_contains($m5['reply'], 'Kode Booking:'), "Must contain generated booking code");
echo "   - Step 5 (Save Booking & Queue Created): PASSED!" . PHP_EOL;

// Step 5b: Existing Member Recognition!
// Since $testPhone is now registered in DB, typing '1' must immediately recognize name and jump directly to SELECT_SLOT!
$mMenu = WhatsAppChatbotStateMachine::processMessage($testPhone, '0');
$mRecognized = WhatsAppChatbotStateMachine::processMessage($testPhone, '1');
assert($mRecognized['state'] === 'SELECT_SLOT', "Existing member pressing 1 must jump directly to SELECT_SLOT, got {$mRecognized['state']}");
assert(str_contains($mRecognized['reply'], 'Ahmad Subagyo'), "Must greet existing member Ahmad Subagyo by name");
assert(str_contains($mRecognized['reply'], 'Senang bertemu kembali'), "Must warmly recognize existing member");
assert(!str_contains($mRecognized['reply'], 'LANGKAH 1/3'), "Must NOT ask for registration name again");

// Return to MAIN_MENU for next tests
$mReset = WhatsAppChatbotStateMachine::processMessage($testPhone, '0');
assert($mReset['state'] === 'MAIN_MENU', "Must return to MAIN_MENU");
echo "   - Step 5b (Existing Member Instant Recognition -> Greets by Name & Direct Slot): PASSED!" . PHP_EOL;

// Step 6: Rate limiting (max 10 messages per 10 minutes per WhatsApp number)
$ratePhone = '6287776665550';
$pdo->prepare("DELETE FROM whatsapp_messages WHERE phone_number = ?")->execute([$ratePhone]);
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$ratePhone]);
$baseTime = time();
for ($k = 1; $k <= 10; $k++) {
    $rk = WhatsAppChatbotStateMachine::processMessage($ratePhone, 'MENU', $baseTime + $k);
    assert($rk['state'] === 'MAIN_MENU', "Message #{$k} within 10 mins must be allowed");
}
$blocked = WhatsAppChatbotStateMachine::processMessage($ratePhone, 'MENU', $baseTime + 11);
assert($blocked['state'] === 'RATE_LIMITED_WAIT_ADMIN', "11th message within 10 mins must be rate limited");
assert(str_contains($blocked['reply'], 'menunggu Admin'), "Rate limit reply must tell user to wait for Admin");
// After 10+ minutes pass, window slides and bot replies normally again
$afterWindow = WhatsAppChatbotStateMachine::processMessage($ratePhone, 'MENU', $baseTime + 620);
assert($afterWindow['state'] === 'MAIN_MENU', "After 10 minutes, chatbot must allow messages again");
$pdo->prepare("DELETE FROM whatsapp_messages WHERE phone_number = ?")->execute([$ratePhone]);
$pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$ratePhone]);
echo "   - Step 6 (10 msgs / 10 min Rate Limit -> Wait Admin): PASSED!" . PHP_EOL;

// Step 7: Human handover (6) can cleanly return to bot via 0 or MENU
$tHandover = time() + 700;
$h1 = WhatsAppChatbotStateMachine::processMessage($testPhone, '6', $tHandover);
assert($h1['state'] === 'HUMAN_HANDOVER', "Option 6 must switch to HUMAN_HANDOVER");
$h2 = WhatsAppChatbotStateMachine::processMessage($testPhone, 'Halo admin', $tHandover + 1);
assert($h2['state'] === 'HUMAN_HANDOVER' && $h2['reply'] === null, "Regular text during handover must stay silent for admin");
$h3 = WhatsAppChatbotStateMachine::processMessage($testPhone, '0', $tHandover + 2);
assert($h3['state'] === 'MAIN_MENU' && str_contains($h3['reply'], 'Chatbot otomatis telah diaktifkan kembali'), "Typing 0/Menu must exit handover and return to bot");
echo "   - Step 7 (Human Handover -> Exit Back to Bot via 0/MENU): PASSED!" . PHP_EOL;
} finally {
    $pdo->prepare("DELETE FROM queues WHERE appointment_id IN (SELECT id FROM appointments WHERE patient_id IN (SELECT id FROM patients WHERE phone = ?))")->execute([$testPhone]);
    $pdo->prepare("DELETE FROM appointments WHERE patient_id IN (SELECT id FROM patients WHERE phone = ?)")->execute([$testPhone]);
    $pdo->prepare("DELETE FROM whatsapp_messages WHERE phone_number = ?")->execute([$testPhone]);
    $pdo->prepare("DELETE FROM whatsapp_conversations WHERE phone_number = ?")->execute([$testPhone]);
    $pdo->prepare("DELETE FROM patients WHERE phone = ?")->execute([$testPhone]);
    Setting::set('whatsapp_mode', $origWaMode);
    Setting::set('whatsapp_ui_updated', $origWaUiFlag);
    Setting::set('whatsapp_bot_active', $origBotActive);
}

// 6. Test QR Code Generator
echo "6. Testing QR Code Generator ... ";
$svg = QrCodeService::generateSvg('KJ-001', 160);
assert(str_starts_with($svg, "<svg"), "Must produce valid SVG XML");
assert(str_contains($svg, "</svg>"), "Must close SVG tag");
echo "PASSED! Valid SVG QR Code generated." . PHP_EOL;

// 7. Test Doctor / Assistant Therapist Schedule Assignment
echo "7. Testing Doctor / Assistant Therapist Schedule Assignment ... " . PHP_EOL;
$origActiveTherapist = Setting::get('active_therapist_id', '1');
$saveRes = SingleTherapistSchedulingService::saveTherapist([
    'name' => 'Ns. Rini (Asisten dr. Lenny)',
    'title' => 'Asisten Dokter Akupunktur',
    'sip_number' => 'STR-TEST-001',
    'is_active' => 1
]);
assert($saveRes['success'] === true && $saveRes['id'] > 0, "Saving assistant therapist must succeed");
$assistantId = (int) $saveRes['id'];

$assignDate = date('Y-m-d', strtotime('+4 days'));
$assignDow = (int) date('w', strtotime($assignDate));
$origRow = $pdo->query("SELECT therapist_id, is_active FROM clinic_schedules WHERE day_of_week = {$assignDow} LIMIT 1")->fetch(PDO::FETCH_ASSOC);

try {
    // Assign assistant to assignDow
    $pdo->prepare("UPDATE clinic_schedules SET therapist_id = ?, is_active = 1 WHERE day_of_week = ?")
        ->execute([$assistantId, $assignDow]);

    $resolved = SingleTherapistSchedulingService::getActiveTherapist($assignDate);
    assert((int) $resolved['id'] === $assistantId, "Resolved therapist for {$assignDate} must match assigned assistant");
    assert(str_contains($resolved['name'], 'Asisten dr. Lenny'), "Resolved therapist name must match assistant");

    $pdo->prepare("DELETE FROM queues WHERE queue_date = ?")->execute([$assignDate]);
    $pdo->prepare("DELETE FROM appointments WHERE appointment_date = ?")->execute([$assignDate]);
    $bookRes = SingleTherapistSchedulingService::createBookingWithLock([
        'patient_id' => $testPatientId,
        'appointment_date' => $assignDate,
        'start_time' => '10:00',
        'registration_source' => 'website'
    ]);
    assert($bookRes['success'] === true, "Booking on assistant day must succeed");
    assert((int) $bookRes['appointment']['therapist_id'] === $assistantId, "Appointment must store assigned assistant therapist_id");
    assert($bookRes['appointment']['therapist_name'] === 'Ns. Rini (Asisten dr. Lenny)', "Appointment must return assistant therapist_name");
    echo "   - Assigned & booked with Assistant ({$resolved['name']}): PASSED!" . PHP_EOL;
} finally {
    $pdo->prepare("DELETE FROM queues WHERE queue_date = ?")->execute([$assignDate]);
    $pdo->prepare("DELETE FROM appointments WHERE appointment_date = ?")->execute([$assignDate]);
    if ($origRow) {
        $pdo->prepare("UPDATE clinic_schedules SET therapist_id = ?, is_active = ? WHERE day_of_week = ?")
            ->execute([$origRow['therapist_id'], $origRow['is_active'], $assignDow]);
    }
    $pdo->prepare("DELETE FROM therapists WHERE id = ?")->execute([$assistantId]);
    Setting::set('active_therapist_id', $origActiveTherapist);
}

echo PHP_EOL . "🎉 ALL 7 COMPREHENSIVE TEST SUITES PASSED FLAWLESSLY!" . PHP_EOL;
