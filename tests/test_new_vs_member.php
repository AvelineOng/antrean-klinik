<?php
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/WhatsAppChatbotStateMachine.php';

use App\Config\Database;
use App\Services\WhatsAppChatbotStateMachine;

$pdo = Database::getConnection();

echo "=== TEST SKENARIO PASIEN BARU VS MEMBER LAMA ===" . PHP_EOL . PHP_EOL;

// 1. Skenario: Pasien Baru (Belum Terdaftar) kirim pesan 1
$newPhone = '6289911223344';
$pdo->prepare('DELETE FROM whatsapp_messages WHERE phone_number = ?')->execute([$newPhone]);
$pdo->prepare('DELETE FROM whatsapp_conversations WHERE phone_number = ?')->execute([$newPhone]);
$pdo->prepare('DELETE FROM patients WHERE phone = ?')->execute([$newPhone]);

$r1 = WhatsAppChatbotStateMachine::processMessage($newPhone, '1', time(), 'Rina Wijaya');
echo "[1] Pasien Baru (WA: 089911223344) tekan 1:" . PHP_EOL;
echo "    -> State: {$r1['state']}" . PHP_EOL;
echo "    -> Bot Reply:" . PHP_EOL . $r1['reply'] . PHP_EOL . PHP_EOL;

assert($r1['state'] === 'REGISTER_PATIENT', "Harus masuk state REGISTER_PATIENT");
assert(str_contains($r1['reply'], 'belum tercatat'), "Harus ada keterangan belum tercatat");
assert(str_contains($r1['reply'], 'Nama Lengkap Pasien'), "Harus menyuruh isi nama lengkap pasien");
assert(!str_contains($r1['reply'], 'PILIH HARI & JAM'), "JADWAL TIDAK BOLEH MUNCUL SEBELUM ISI NAMA!");
echo "--> PASSED! Chatbot tidak menampilkan jadwal, melainkan meminta isi nama terlebih dahulu." . PHP_EOL . PHP_EOL;

// 2. Skenario: Pasien Baru membalas dengan mengetik namanya
$r2 = WhatsAppChatbotStateMachine::processMessage($newPhone, 'Rina Wijaya', time());
echo "[2] Pasien Baru mengetik namanya 'Rina Wijaya':" . PHP_EOL;
echo "    -> State: {$r2['state']}" . PHP_EOL;
echo "    -> Bot Reply:" . PHP_EOL . $r2['reply'] . PHP_EOL . PHP_EOL;

assert($r2['state'] === 'SELECT_SLOT', "Harus lanjut ke SELECT_SLOT setelah nama diisi");
assert(str_contains($r2['reply'], 'Rina Wijaya'), "Harus menyapa nama Rina Wijaya");
assert(str_contains($r2['reply'], 'PILIH HARI & JAM YANG TERSEDIA'), "Barulah jadwal hari & jam ditampilkan!");
echo "--> PASSED! Setelah nama diisi, chatbot langsung menyapa dan menampilkan jadwal." . PHP_EOL . PHP_EOL;

// 3. Skenario: Pasien Member Lama (Cyntia Angeline) kirim pesan 1
$memberPhone = '6287790834141';
$pdo->prepare('UPDATE whatsapp_conversations SET is_bot_active = 1, current_state = "MAIN_MENU", state_data = "{}" WHERE phone_number = ?')->execute([$memberPhone]);
$r3 = WhatsAppChatbotStateMachine::processMessage($memberPhone, '1', time() + 100);
echo "[3] Pasien Member Lama (Cyntia Angeline) tekan 1:" . PHP_EOL;
echo "    -> State: {$r3['state']}" . PHP_EOL;
echo "    -> Bot Reply:" . PHP_EOL . $r3['reply'] . PHP_EOL . PHP_EOL;

assert($r3['state'] === 'SELECT_SLOT', "Member lama harus langsung masuk SELECT_SLOT");
assert(str_contains($r3['reply'], 'Cyntia Angeline'), "Harus menyapa Cyntia Angeline");
assert(str_contains($r3['reply'], 'Senang bertemu kembali'), "Harus menyapa selamat datang kembali");
assert(str_contains($r3['reply'], 'PILIH HARI & JAM YANG TERSEDIA'), "Jadwal langsung ditampilkan");
echo "--> PASSED! Member lama langsung disapa namanya dan langsung disajikan jadwal!" . PHP_EOL . PHP_EOL;

// Cleanup
$pdo->prepare('DELETE FROM whatsapp_messages WHERE phone_number = ?')->execute([$newPhone]);
$pdo->prepare('DELETE FROM whatsapp_conversations WHERE phone_number = ?')->execute([$newPhone]);
$pdo->prepare('DELETE FROM patients WHERE phone = ?')->execute([$newPhone]);

echo "🎉 SELURUH SKENARIO VERIFIKASI PASIEN BARU VS MEMBER LAMA 100% SUKSES!" . PHP_EOL;

