<?php
namespace App\Services;

use App\Config\Database;
use App\Models\Setting;
use PDO;

class WhatsAppChatbotStateMachine
{
    public const RATE_LIMIT_MAX_MESSAGES = 10;
    public const MAX_BOT_INTERACTIONS = 10;
    public const RATE_LIMIT_WINDOW_SECONDS = 600; // 10 minutes

    /** @var array<int, int[]> */
    private static array $rateTimestampsByConv = [];

    /**
     * Handover conversation to human staff / receptionist and silence the bot
     */
    public static function handoverToHuman(int $convId, string $phone, array $stateData, string $reason = 'user_request'): array
    {
        $stateData['handover_reason'] = $reason;
        $stateData['handover_at'] = date('Y-m-d H:i:s');
        $stateData['bot_interaction_count'] = 0;

        self::updateState($convId, 'HUMAN_HANDOVER', $stateData);
        self::setBotActive($convId, 0);

        if ($reason === 'interaction_limit') {
            $reply = "🧑‍💼 *Pengalihan Otomatis ke Petugas / Admin Klinik*\n\n" .
                     "Anda telah berinteraksi lebih dari 10 kali dengan chatbot otomatis kami.\n" .
                     "Untuk kenyamanan dan kepastian pelayanan, percakapan Anda otomatis kami alihkan ke petugas meja resepsionis / admin klinik kami. Petugas akan segera membalas pesan Anda secara langsung.\n\n" .
                     "_Catatan: Chatbot otomatis kini dinonaktifkan agar Anda dapat mengobrol langsung dengan petugas kami. Ketik *#BOT*, *MENU*, atau *0* kapan saja jika ingin kembali ke chatbot otomatis._";
        } else {
            $reply = "🧑‍💼 *Pengalihan ke Petugas / Admin Klinik*\n\n" .
                     "Percakapan Anda telah dialihkan ke petugas meja resepsionis / admin klinik kami. Petugas akan segera membalas pesan Anda secara langsung.\n\n" .
                     "_Catatan: Chatbot otomatis kini dinonaktifkan agar Anda dapat mengobrol langsung dengan petugas kami. Ketik *#BOT*, *MENU*, atau *0* kapan saja jika ingin kembali ke chatbot otomatis._";
        }

        WhatsAppCloudApiService::sendTextMessage($phone, $reply);

        return [
            'state' => 'HUMAN_HANDOVER',
            'reply' => $reply,
            'is_bot_active' => 0,
            'note' => ($reason === 'interaction_limit')
                ? 'Batas maksimal 10 interaksi tercapai. Otomatis dialihkan ke petugas.'
                : 'Dialihkan ke petugas atas permintaan pengguna.'
        ];
    }

    /**
     * Process an incoming WhatsApp message and return bot response
     */
    public static function processMessage(string $fromPhone, string $incomingText, ?int $nowTimestamp = null, ?string $senderProfileName = null): array
    {
        $pdo = Database::getConnection();
        $normalizedPhone = WhatsAppCloudApiService::normalizePhoneNumber($fromPhone);
        $cleanText = trim($incomingText);
        $upperText = strtoupper($cleanText);
        $now = $nowTimestamp ?? time();

        // 1. Fetch or create conversation state
        $stmtConv = $pdo->prepare("SELECT * FROM whatsapp_conversations WHERE phone_number = ?");
        $stmtConv->execute([$normalizedPhone]);
        $conv = $stmtConv->fetch();

        if (!$conv) {
            $stmtNew = $pdo->prepare("
                INSERT INTO whatsapp_conversations (phone_number, current_state, state_data, is_bot_active, last_interaction_at, created_at, updated_at)
                VALUES (?, 'MAIN_MENU', '{}', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmtNew->execute([$normalizedPhone]);
            $convId = (int) $pdo->lastInsertId();
            $currentState = 'MAIN_MENU';
            $stateData = [];
            $isBotActive = 1;
        } else {
            $convId = (int) $conv['id'];
            $currentState = $conv['current_state'];
            $stateData = json_decode($conv['state_data'] ?? '{}', true) ?: [];
            $isBotActive = (int) $conv['is_bot_active'];
        }

        // Store sender's WhatsApp profile name if supplied
        if (!empty($senderProfileName)) {
            $stateData['wa_profile_name'] = trim($senderProfileName);
        }

        // Global Admin toggle: pause automated replies if disabled globally
        if (Setting::get('whatsapp_bot_active', '1') === '0') {
            return [
                'state' => 'BOT_DISABLED_GLOBAL',
                'reply' => null,
                'is_bot_active' => 0,
                'note' => 'Chatbot dinonaktifkan secara global oleh Admin.'
            ];
        }

        $lower = strtolower($cleanText);
        $handoverTime = !empty($stateData['handover_at']) ? strtotime($stateData['handover_at']) : (!empty($conv['updated_at']) ? strtotime($conv['updated_at']) : 0);
        $timeSinceHandover = $handoverTime > 0 ? ($now - $handoverTime) : 0;
        // Session timeout untuk mode petugas: jika sudah lebih dari 12 jam sejak dialihkan ke petugas, sesi petugas otomatis selesai
        $isHandoverExpired = ($timeSinceHandover > 43200);

        $isExplicitBotResume = in_array($upperText, ['#BOT', 'BOT', 'BOT AKTIF', 'MENU', 'START', 'MULAI', 'RESTART'], true)
            || ($cleanText === '0')
            || in_array($lower, ['daftar', 'booking', 'antrean', 'jadwal', 'mau daftar', 'daftar antrean', 'buat janji', 'cek jadwal'], true)
            || str_starts_with($lower, 'daftar')
            || str_starts_with($lower, 'booking')
            || str_starts_with($lower, 'jadwal')
            || $isHandoverExpired;

        // 2. CEK JIKA BOT SEDANG NONAKTIF / PERCAKAPAN SEDANG DIALIHKAN KE PETUGAS (HUMAN_HANDOVER)
        if ($isBotActive === 0 || $currentState === 'HUMAN_HANDOVER') {
            if ($isExplicitBotResume) {
                // Pengguna kembali ke bot otomatis (bisa lewat perintah, kata kunci pendaftaran, atau sesi petugas sudah selesai)
                $isBotActive = 1;
                self::setBotActive($convId, 1);
                $stateData['bot_interaction_count'] = 0;
                $stateData['last_bot_reply_at'] = $now;
                unset($stateData['handover_reason'], $stateData['handover_at']);
                self::updateState($convId, 'MAIN_MENU', $stateData);

                // Jika user langsung ketik kata kunci pendaftaran ("daftar" / "booking"), langsung buka Langkah 1 Data Pasien
                if (in_array($lower, ['daftar', 'mau daftar', 'daftar antrean', 'buat janji'], true) || str_starts_with($lower, 'daftar') || str_starts_with($lower, 'booking')) {
                    return self::handleMainMenu($convId, $normalizedPhone, '1', $stateData);
                }

                // Jika user langsung ketik "jadwal", langsung tampilkan jadwal dokter
                if (in_array($lower, ['jadwal', 'cek jadwal'], true) || str_starts_with($lower, 'jadwal')) {
                    return self::handleMainMenu($convId, $normalizedPhone, '2', $stateData);
                }

                $welcomeBack = $isHandoverExpired
                    ? self::getMainMenuText()
                    : "🤖 *Chatbot Otomatis Diaktifkan Kembali*\n\n" . self::getMainMenuText();

                WhatsAppCloudApiService::sendTextMessage($normalizedPhone, $welcomeBack);
                return [
                    'state' => 'MAIN_MENU',
                    'reply' => $welcomeBack,
                    'is_bot_active' => 1
                ];
            }

            // Jika BUKAN perintah resume dan masih dalam sesi aktif dengan petugas (misal mengetik pesan bebas: "mami", "halo", "ok"):
            // BOT HARUS TETAP DIAM / TIDAK MEMBALAS SAMA SEKALI
            $pdo->prepare("UPDATE whatsapp_conversations SET last_interaction_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([$convId]);

            return [
                'state' => 'HUMAN_HANDOVER',
                'reply' => null,
                'is_bot_active' => 0,
                'note' => 'Percakapan dalam penanganan petugas manusia. Chatbot tidak membalas.'
            ];
        }

        // 3. CEK PERMINTAAN ALIH KE PETUGAS (OPSI 6 ATAU KATA KUNCI PETUGAS/ADMIN)
        $isAskPetugas = in_array($lower, ['petugas', 'admin', 'operator', 'cs', 'human', 'resepsionis', 'bantuan'], true)
            || str_contains($lower, 'petugas')
            || str_contains($lower, 'admin')
            || str_contains($lower, 'operator')
            || str_contains($lower, 'resepsionis')
            || str_contains($lower, 'bicara dengan petugas')
            || str_contains($lower, 'hubungi petugas')
            || ($currentState === 'MAIN_MENU' && $cleanText === '6');

        if ($isAskPetugas) {
            return self::handoverToHuman($convId, $normalizedPhone, $stateData, 'user_request');
        }

        // 4. BATAS MAKSIMAL INTERAKSI CHATBOT (MAKSIMAL 10 INTERAKSI BOT)
        $botInteractions = ((int) ($stateData['bot_interaction_count'] ?? 0)) + 1;
        $stateData['bot_interaction_count'] = $botInteractions;
        self::persistStateDataOnly($convId, $stateData);

        if ($botInteractions > self::RATE_LIMIT_MAX_MESSAGES) {
            // Melebihi 10 interaksi: otomatis alihkan ke petugas dan matikan bot!
            return self::handoverToHuman($convId, $normalizedPhone, $stateData, 'interaction_limit');
        }

        // 5. PENANGANAN UCAPAN TERIMA KASIH / SALAM PENUTUP (TIDAK MEMBALAS / SILENT)
        $isThankYou = in_array($lower, [
            'terima kasih', 'terimakasih', 'makasih', 'makasi', 'matur nuwun', 'suwun',
            'thank you', 'thanks', 'thx', 'oke terima kasih', 'ok terima kasih',
            'oke makasih', 'ok makasih', 'siap terima kasih', 'siap makasih',
            'baik terima kasih', 'baik makasih', 'oke makasi', 'ok makasi',
            'ok', 'oke', 'siap', 'baik', 'sip', 'ok dok', 'oke dok', 'siap dok',
            'ok siap', 'oke siap', 'siap terima kasih dok', 'terima kasih dok', 'makasih dok',
            'terima kasih banyak', 'makasih banyak', 'sama sama', 'sama-sama'
        ], true)
        || str_contains($lower, 'terima kasih')
        || str_contains($lower, 'terimakasih')
        || str_contains($lower, 'makasih')
        || str_contains($lower, 'matur nuwun')
        || str_contains($lower, 'thank you');

        if ($isThankYou && ($currentState === 'BOOKING_COMPLETED' || $currentState === 'MAIN_MENU')) {
            $pdo->prepare("UPDATE whatsapp_conversations SET last_interaction_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([$convId]);
            return [
                'state' => $currentState,
                'reply' => null,
                'note' => 'Pasien mengirim pesan terima kasih / salam penutup setelah selesai. Chatbot diam (tidak membalas).'
            ];
        }

        // 6. GLOBAL NAVIGATION & GREETINGS SAAT BOT AKTIF
        $isExitCommand = ($cleanText === '0') 
            || in_array($upperText, ['0', 'MENU', 'BATAL', 'RESTART', 'KEMBALI', '#BOT', 'START', 'BANTUAN'], true);

        // Greetings
        $greetings = ['halo', 'hai', 'hi', 'hello', 'assalamualaikum', 'permisi', 'pagi', 'siang', 'sore', 'malam', 'test', 'tes', 'p', 'start', 'mulai', 'bot', '#bot'];
        $isGreeting = in_array($lower, $greetings, true)
            || str_starts_with($lower, 'selamat')
            || (preg_match('/^\b(halo|hai|hello|assalamualaikum|tes|test|p)\b/i', $lower) && mb_strlen($lower) <= 25);

        // Penting: Jika user sedang berada di alur pendaftaran (REGISTER_PATIENT, REGISTER_PHONE, SELECT_DATE, SELECT_TIME, CONFIRM_BOOKING),
        // kata-kata biasa atau nama pasien (misal: "Tes 123", "Hai", "Budi") JANGAN PERNAH membatalkan alur ke Menu Utama!
        // Hanya perintah keluar eksplisit (0, MENU, BATAL, RESTART, KEMBALI) yang boleh membatalkan alur pendaftaran.
        $isInActiveFlow = !in_array($currentState, ['MAIN_MENU', 'BOOKING_COMPLETED', ''], true);
        $shouldTriggerMenu = $isExitCommand || (!$isInActiveFlow && ($isGreeting || $lower === 'daftar' || str_starts_with($lower, 'daftar')));

        if ($shouldTriggerMenu) {
            $lastBotReplyAt = (int) ($stateData['last_bot_reply_at'] ?? 0);
            $timeSinceLastReply = $now - $lastBotReplyAt;

            // Debounce burst greetings / repeated menu commands within 10 seconds:
            // Jika bot baru saja mengirim pesan dalam 10 detik terakhir, redam pengiriman ulang menu (anti-burst)
            if ($lastBotReplyAt > 0 && $timeSinceLastReply < 10) {
                $pdo->prepare("UPDATE whatsapp_conversations SET last_interaction_at = CURRENT_TIMESTAMP WHERE id = ?")
                    ->execute([$convId]);
                return [
                    'state' => 'MAIN_MENU',
                    'reply' => null,
                    'is_bot_active' => 1,
                    'note' => 'Debounce burst: menu utama baru saja dikirim kurang dari 10 detik lalu.'
                ];
            }

            $stateData['bot_interaction_count'] = 1;
            $stateData['last_bot_reply_at'] = $now;
            self::updateState($convId, 'MAIN_MENU', $stateData);
            $reply = self::getMainMenuText();
            WhatsAppCloudApiService::sendTextMessage($normalizedPhone, $reply);
            return ['state' => 'MAIN_MENU', 'reply' => $reply, 'is_bot_active' => 1];
        }

        // State Machine Dispatcher
        switch ($currentState) {
            case 'HUMAN_HANDOVER':
                return [
                    'state' => 'HUMAN_HANDOVER',
                    'reply' => null,
                    'is_bot_active' => 0,
                    'note' => 'Percakapan dalam mode petugas/manusia. Chatbot diam.'
                ];

            case 'BOOKING_COMPLETED':
                return self::handleBookingCompleted($convId, $normalizedPhone, $cleanText, $stateData);

            case 'MAIN_MENU':
                return self::handleMainMenu($convId, $normalizedPhone, $cleanText, $stateData);

            case 'IDENTIFY_PATIENT':
            case 'REGISTER_PATIENT':
                return self::handleRegisterPatient($convId, $normalizedPhone, $cleanText, $stateData);

            case 'REGISTER_PHONE':
                return self::handleRegisterPhone($convId, $normalizedPhone, $cleanText, $stateData);

            case 'SELECT_SLOT':
                return self::handleSelectSlot($convId, $normalizedPhone, $cleanText, $stateData);

            case 'SELECT_DATE':
                return self::handleSelectDate($convId, $normalizedPhone, $cleanText, $stateData);

            case 'SELECT_TIME':
                return self::handleSelectTime($convId, $normalizedPhone, $cleanText, $stateData);

            case 'CONFIRM_BOOKING':
                return self::handleConfirmBooking($convId, $normalizedPhone, $cleanText, $stateData);

            case 'CHECK_QUEUE':
                return self::handleCheckQueue($convId, $normalizedPhone, $cleanText);

            case 'CANCEL_BOOKING':
                return self::handleCancelBooking($convId, $normalizedPhone, $cleanText);

            default:
                self::updateState($convId, 'MAIN_MENU', []);
                $reply = self::getMainMenuText();
                WhatsAppCloudApiService::sendTextMessage($normalizedPhone, $reply);
                return ['state' => 'MAIN_MENU', 'reply' => $reply];
        }
    }

    /**
     * Step 1: Greeting & Main Menu
     */
    public static function getMainMenuText(): string
    {
        $clinicName = Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya');
        $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist(date('Y-m-d'));
        $therapistName = $activeTherapist['name'] ?? Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak');

        $customWelcome = Setting::get('whatsapp_welcome_message');
        if (!empty($customWelcome)) {
            $formatted = str_replace(
                ['{clinic_name}', '{therapist_name}'],
                [$clinicName, $therapistName],
                $customWelcome
            );
            return $formatted;
        }

        return "Selamat datang di *{$clinicName}*!\n\n" .
               "Kami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\n" .
               "Terapis: *{$therapistName}*\n\n" .
               "Silakan pilih menu berikut:\n" .
               "1️⃣ *Daftar antrean*\n" .
               "2️⃣ *Cek jadwal tersedia*\n" .
               "3️⃣ *Cek status antrean*\n" .
               "4️⃣ *Pembatalan jadwal*\n" .
               "5️⃣ *Informasi layanan*\n" .
               "6️⃣ *Hubungi petugas*\n\n" .
               "_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._";
    }

    private static function handleMainMenu(int $convId, string $phone, string $input, array $stateData = []): array
    {
        $pdo = Database::getConnection();

        if ($input === '1' || str_contains(strtolower($input), 'daftar')) {
            $clinicName = Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya');

            // Reset registration state, simpan default sender phone jika user hanya ketik nama
            self::updateState($convId, 'REGISTER_PATIENT', ['temp_phone' => $phone]);

            $displaySenderPhone = self::formatDisplayPhone($phone);
            $reply = "📋 *LANGKAH 1/3: DATA PASIEN*\n\n" .
                     "Silakan masukkan *Nomor Telepon / HP Pasien* yang akan berobat:\n" .
                     "Contoh: `081234567890`\n\n" .
                     "_(Atau ketik langsung: `Nama Pasien, Nomor HP` contoh: `Budi Santoso, 081234567890`)_\n" .
                     "_(Jika pasien adalah Anda sendiri, cukup ketik: `{$displaySenderPhone}` atau ketik Nama Anda)_\n\n" .
                     "_(Ketik 0 untuk batal / kembali ke Menu Utama)_";

            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'REGISTER_PATIENT', 'reply' => $reply];
        }

        if ($input === '2' || str_contains(strtolower($input), 'jadwal')) {
            $today = date('Y-m-d');
            $slots = SingleTherapistSchedulingService::getSlotsForDate($today);
            $dateStr = SingleTherapistSchedulingService::formatIndonesianDate($today);

            $reply = "📅 *JADWAL PRAKTEK TERAPIS HARI INI*\n{$dateStr} _(Saat ini " . date('H:i') . " WIB)_\n\n";
            $availCount = 0;
            foreach ($slots as $s) {
                $rem = $s['effective_online_remaining'] ?? ($s['online_remaining'] ?? 0);
                if ($s['status'] === 'break') {
                    $reply .= "• {$s['start_time']} - {$s['end_time']} WIB : ☕ Istirahat\n";
                } elseif (!empty($s['is_past'])) {
                    $reply .= "• {$s['start_time']} - {$s['end_time']} WIB : ⚫ Lewat\n";
                } elseif ($s['status'] === 'walkin_reserved') {
                    $reply .= "• {$s['start_time']} - {$s['end_time']} WIB : 🟡 Khusus Walk-in\n";
                } elseif ($rem > 0) {
                    $reply .= "• {$s['start_time']} - {$s['end_time']} WIB : 🟢 Tersedia (Sisa {$rem} slot)\n";
                    $availCount++;
                } else {
                    $reply .= "• {$s['start_time']} - {$s['end_time']} WIB : 🔴 Penuh (" . ($s['online_booked'] ?? 0) . "/" . ($s['quota_online'] ?? 8) . ")\n";
                }
            }

            if ($availCount === 0) {
                $reply .= "\n⏳ _Seluruh sesi hari ini sudah lewat atau penuh._\n";
                // Preview next open day with available slots
                for ($i = 1; $i <= 7; $i++) {
                    $nextDate = date('Y-m-d', strtotime("+{$i} days"));
                    if ((int) date('w', strtotime($nextDate)) === 0) {
                        continue;
                    }
                    $nextSlots = SingleTherapistSchedulingService::getSlotsForDate($nextDate);
                    $nextOpen = array_values(array_filter(
                        $nextSlots,
                        fn($ns) => empty($ns['is_past']) && ($ns['status'] === 'available' || $ns['status'] === 'walkin_released')
                    ));
                    if (!empty($nextOpen)) {
                        $nextLabel = SingleTherapistSchedulingService::formatIndonesianDate($nextDate);
                        $reply .= "\n📌 *Jadwal Tersedia Berikutnya ({$nextLabel}):*\n";
                        foreach ($nextOpen as $ns) {
                            $reply .= "• {$ns['start_time']} - {$ns['end_time']} WIB : 🟢 Tersedia\n";
                        }
                        break;
                    }
                }
            }

            $reply .= "\nKetik *1* untuk mendaftar antrean jadwal tersedia, atau *0* kembali ke Menu.";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'MAIN_MENU', 'reply' => $reply];
        }

        if ($input === '3' || str_contains(strtolower($input), 'status')) {
            self::updateState($convId, 'CHECK_QUEUE', []);
            $reply = "🔍 *Cek Status Antrean Pasien*\n\nSilakan masukkan *KODE BOOKING* Anda (Contoh: `KJ-001`):\n\n_Atau ketik 0 untuk kembali._";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'CHECK_QUEUE', 'reply' => $reply];
        }

        if ($input === '4' || str_contains(strtolower($input), 'batal')) {
            self::updateState($convId, 'CANCEL_BOOKING', []);
            $reply = "❌ *Pembatalan Jadwal Antrean*\n\nSilakan masukkan *KODE BOOKING* yang ingin Anda batalkan (Contoh: `KJ-001`):\n\n_Atau ketik 0 untuk kembali._";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'CANCEL_BOOKING', 'reply' => $reply];
        }

        if ($input === '5' || str_contains(strtolower($input), 'info')) {
            $clinicName = Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya');
            $address = Setting::get('clinic_address', 'Jl. Rinjani No. 88, Malang');
            $opStart = Setting::get('operational_start', '08:00');
            $opEnd = Setting::get('operational_end', '17:00');
            $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist(date('Y-m-d'));
            $therapistName = $activeTherapist['name'] ?? Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak');

            $reply = "🏥 *INFORMASI LAYANAN & OPERASIONAL*\n\n" .
                     "• *Klinik:* {$clinicName}\n" .
                     "• *Alamat:* {$address}\n" .
                     "• *Dokter Spesialis:* {$therapistName}\n" .
                     "• *Jam Buka:* {$opStart} - {$opEnd} WIB (Senin - Sabtu)\n" .
                     "• *Istirahat:* 12:00 - 13:00 WIB\n" .
                     "• *Metode:* Akupunktur Medik & Tusuk Jarum Steril Sekali Pakai\n" .
                     "• *Kapasitas:* 1 Pasien per Jam (Single Therapist)\n\n" .
                     "Ketik *1* untuk mendaftar antrean, atau *0* kembali ke menu utama.";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'MAIN_MENU', 'reply' => $reply];
        }

        if ($input === '6' || str_contains(strtolower($input), 'petugas') || str_contains(strtolower($input), 'admin')) {
            return self::handoverToHuman($convId, $phone, $stateData, 'user_request');
        }

        // Common greetings trigger warm welcome menu without warning prefix
        $lower = strtolower(trim($input));
        $greetings = ['halo', 'hai', 'hi', 'hello', 'assalamualaikum', 'permisi', 'pagi', 'siang', 'sore', 'malam', 'test', 'tes', 'p', 'start', 'mulai', 'daftar', 'menu', 'batal', 'kembali', 'bot', '#bot'];
        $isGreeting = in_array($lower, $greetings, true)
            || str_contains($lower, 'selamat')
            || str_contains($lower, 'halo')
            || str_contains($lower, 'tes')
            || str_contains($lower, 'hai')
            || str_contains($lower, 'menu')
            || ($lower === 'bot');
        if ($isGreeting) {
            $lastBotReplyAt = (int) ($stateData['last_bot_reply_at'] ?? 0);
            $timeSinceLastReply = time() - $lastBotReplyAt;
            if ($lastBotReplyAt > 0 && $timeSinceLastReply < 10) {
                return ['state' => 'MAIN_MENU', 'reply' => null, 'note' => 'Debounce greeting di menu utama.'];
            }
            $stateData['last_bot_reply_at'] = time();
            self::persistStateDataOnly($convId, $stateData);
            $reply = self::getMainMenuText();
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'MAIN_MENU', 'reply' => $reply];
        }

        // Invalid choice
        $isThankYou = in_array($lower, [
            'terima kasih', 'terimakasih', 'makasih', 'makasi', 'matur nuwun', 'suwun',
            'thank you', 'thanks', 'thx', 'oke terima kasih', 'ok terima kasih',
            'oke makasih', 'ok makasih', 'siap terima kasih', 'siap makasih',
            'baik terima kasih', 'baik makasih', 'oke makasi', 'ok makasi',
            'ok', 'oke', 'siap', 'baik', 'sip', 'ok dok', 'oke dok', 'siap dok',
            'ok siap', 'oke siap', 'siap terima kasih dok', 'terima kasih dok', 'makasih dok'
        ], true)
        || str_contains($lower, 'terima kasih')
        || str_contains($lower, 'terimakasih')
        || str_contains($lower, 'makasih')
        || str_contains($lower, 'matur nuwun')
        || str_contains($lower, 'thank you');

        if ($isThankYou) {
            $pdo->prepare("UPDATE whatsapp_conversations SET last_interaction_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([$convId]);
            return ['state' => 'MAIN_MENU', 'reply' => null, 'note' => 'Pasien mengucapkan terima kasih. Chatbot diam.'];
        }

        $reply = "⚠️ Pilihan tidak valid. Silakan balas dengan angka 1 sampai 6.\n\n" . self::getMainMenuText();
        WhatsAppCloudApiService::sendTextMessage($phone, $reply);
        return ['state' => 'MAIN_MENU', 'reply' => $reply];
    }

    /**
     * State Handler: BOOKING_COMPLETED
     * When registration has finished, chatbot remains silent on courtesy closing messages
     * (e.g. "oke terima kasih", "makasih", "ok", "siap", emojis, casual chat).
     * Only triggers when user chooses an explicit menu action.
     */
    private static function handleBookingCompleted(int $convId, string $phone, string $input, array $stateData): array
    {
        $clean = trim($input);
        $upper = strtoupper($clean);
        $lower = strtolower($clean);

        // 1. Explicit menu choices
        if ($clean === '1' || in_array($lower, ['daftar', 'booking', 'antrean', 'mau daftar'], true) || str_starts_with($lower, 'daftar')) {
            return self::handleMainMenu($convId, $phone, '1', []);
        }
        if ($clean === '2' || in_array($lower, ['jadwal', 'cek jadwal'], true) || str_starts_with($lower, 'jadwal')) {
            return self::handleMainMenu($convId, $phone, '2', []);
        }
        if ($clean === '3' || in_array($lower, ['status', 'cek status'], true) || str_starts_with($upper, 'KJ-')) {
            return self::handleMainMenu($convId, $phone, '3', []);
        }
        if ($clean === '4' || in_array($lower, ['batal', 'pembatalan'], true)) {
            return self::handleMainMenu($convId, $phone, '4', []);
        }
        if ($clean === '5' || in_array($lower, ['info', 'informasi'], true)) {
            return self::handleMainMenu($convId, $phone, '5', []);
        }
        if ($clean === '6' || str_contains($lower, 'petugas') || str_contains($lower, 'admin')) {
            return self::handoverToHuman($convId, $phone, $stateData, 'user_request');
        }

        // 2. Navigation & Greetings
        $greetings = ['halo', 'hai', 'hi', 'hello', 'assalamualaikum', 'permisi', 'pagi', 'siang', 'sore', 'malam', 'test', 'tes', 'p', 'start', 'mulai', 'menu'];
        $isGreeting = in_array($lower, $greetings, true)
            || str_contains($lower, 'selamat')
            || str_contains($lower, 'halo')
            || str_contains($lower, 'hai')
            || str_contains($lower, 'menu');

        if ($clean === '0' || in_array($upper, ['MENU', 'BATAL', 'RESTART', 'KEMBALI', '#BOT', 'START'], true) || $isGreeting) {
            $lastBotReplyAt = (int) ($stateData['last_bot_reply_at'] ?? 0);
            $timeSinceLastReply = time() - $lastBotReplyAt;
            if ($lastBotReplyAt > 0 && $timeSinceLastReply < 10) {
                return ['state' => 'MAIN_MENU', 'reply' => null, 'note' => 'Debounce burst menu dari status booking completed'];
            }
            $stateData['last_bot_reply_at'] = time();
            self::updateState($convId, 'MAIN_MENU', $stateData);
            $reply = self::getMainMenuText();
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'MAIN_MENU', 'reply' => $reply];
        }

        // 3. For ALL other closing messages ("oke terima kasih", "makasih dok", "siap", 👍, etc.):
        // CHATBOT REMAINS COMPLETELY SILENT (NO REPLY)
        $pdo = Database::getConnection();
        $pdo->prepare("UPDATE whatsapp_conversations SET last_interaction_at = CURRENT_TIMESTAMP WHERE id = ?")
            ->execute([$convId]);

        return [
            'state' => 'BOOKING_COMPLETED',
            'reply' => null,
            'note' => 'Pendaftaran selesai. Pasien mengirim pesan penutup, chatbot diam (tidak membalas).'
        ];
    }

    /**
     * Step 1/3: Patient Registration / Member Identification by Phone Number
     */
    private static function handleRegisterPatient(int $convId, string $phone, string $input, array $stateData): array
    {
        $cleanInput = trim($input);
        $lower = strtolower($cleanInput);

        // Allow changing patient / number
        if (in_array($lower, ['ganti', 'ganti nama', 'ganti nomor', 'bukan', 'ubah', 'reset'], true)) {
            self::updateState($convId, 'REGISTER_PATIENT', []);
            $reply = "Silakan masukkan *Nomor Telepon / HP Pasien* yang akan berobat:\nContoh: `081234567890`\n\n_(Atau ketik: `Nama Pasien, No HP` contoh: `Budi Santoso, 081234567890`)_";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'REGISTER_PATIENT', 'reply' => $reply];
        }

        // Case 0: Existing member confirmed by typing "1", "ya", "ok", "benar"
        if (!empty($stateData['is_existing_member']) && ($cleanInput === '1' || in_array($lower, ['ya', 'saya', 'benar', 'betul', 'ok', 'oke', 'yes'], true))) {
            return self::askDayAndTimeSlot($convId, $phone, $stateData);
        }

        $parsedPhone = self::extractPhoneFromText($cleanInput);
        $extractedName = self::stripPhoneAndLabels($cleanInput);

        // Case 1: Both Name and Phone entered in one message (e.g. "Budi Santoso, 08123456789" or "08123456789 Budi Santoso")
        if ($parsedPhone !== null && mb_strlen($extractedName) >= 2) {
            return self::completeMemberIdentityAndAskSlot($convId, $phone, $extractedName, $parsedPhone, $stateData);
        }

        // Case 2: Only Phone number submitted
        if ($parsedPhone !== null && mb_strlen($extractedName) < 2) {
            $existing = self::findPatientByPhone($parsedPhone);
            if ($existing) {
                // Pasien sudah terdaftar: langsung gunakan nama pasien dan langsung tampilkan pilihan jadwal
                return self::completeMemberIdentityAndAskSlot($convId, $phone, $existing['name'], $existing['phone'], $stateData);
            }

            // New phone number not in database yet -> Ask for Patient's Name
            $stateData['temp_phone'] = $parsedPhone;
            self::updateState($convId, 'REGISTER_PATIENT', $stateData);
            $formatted = self::formatDisplayPhone($parsedPhone);
            $reply = "Nomor *{$formatted}* belum terdaftar di klinik kami.\n\n" .
                     "Silakan ketik *Nama Lengkap Pasien*:\n" .
                     "Contoh: `Budi Santoso`\n\n" .
                     "_(Ketik 0 untuk batal)_";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'REGISTER_PATIENT', 'reply' => $reply];
        }

        // Case 3: User sends Name (with temp_phone or fallback to sender's WhatsApp phone)
        if (mb_strlen($cleanInput) >= 2 && $parsedPhone === null) {
            $memberPhone = $stateData['temp_phone'] ?? $phone;
            return self::completeMemberIdentityAndAskSlot($convId, $phone, $cleanInput, $memberPhone, $stateData);
        }

        // Case 4: Only Name submitted first (without phone) -> Ask for Phone number
        if (mb_strlen($extractedName) >= 2) {
            $stateData['temp_name'] = $extractedName;
            self::updateState($convId, 'REGISTER_PHONE', $stateData);

            $reply = "Halo Kak *{$extractedName}*!\n\n" .
                     "Silakan ketik *Nomor Telepon / HP Pasien* yang aktif:\n" .
                     "Contoh: `081234567890`\n\n" .
                     "_(Ketik 0 untuk batal)_";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'REGISTER_PHONE', 'reply' => $reply];
        }

        // Case 5: Invalid/too short
        $reply = "⚠️ Mohon masukkan *Nomor Telepon* atau *Nama Pasien* dengan benar.\nContoh: `081234567890` atau `Budi Santoso, 081234567890`";
        WhatsAppCloudApiService::sendTextMessage($phone, $reply);
        return ['state' => 'REGISTER_PATIENT', 'reply' => $reply];
    }

    private static function handleRegisterPhone(int $convId, string $phone, string $input, array $stateData): array
    {
        $parsedPhone = self::extractPhoneFromText($input);
        if ($parsedPhone === null) {
            $reply = "⚠️ Nomor telepon tidak valid. Mohon masukkan *Nomor Telepon / HP* aktif (9–15 digit angka, contoh: `081234567890`):";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'REGISTER_PHONE', 'reply' => $reply];
        }

        $patientName = trim((string) ($stateData['temp_name'] ?? 'Pasien'));
        return self::completeMemberIdentityAndAskSlot($convId, $phone, $patientName, $parsedPhone, $stateData);
    }

    private static function completeMemberIdentityAndAskSlot(int $convId, string $waSenderPhone, string $name, string $memberPhone, array $stateData): array
    {
        $member = self::findOrCreateMemberByPhone($name, $memberPhone);
        unset($stateData['temp_name'], $stateData['temp_phone']);
        $stateData['patient_id'] = $member['id'];
        $stateData['patient_name'] = $member['name'];
        $stateData['patient_phone'] = $member['phone'];
        $stateData['is_existing_member'] = $member['is_existing'];

        return self::askAvailableDays($convId, $waSenderPhone, $stateData);
    }

    private static function findPatientByPhone(string $normalizedPhone): ?array
    {
        $pdo = Database::getConnection();
        $digits = preg_replace('/[^\d]/', '', $normalizedPhone);
        if (strlen($digits) < 6) {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $core = substr($digits, 2);
            $local = '0' . $core;
            $intl = $digits;
        } elseif (str_starts_with($digits, '0')) {
            $core = substr($digits, 1);
            $local = $digits;
            $intl = '62' . $core;
        } else {
            $core = $digits;
            $local = '0' . $digits;
            $intl = '62' . $digits;
        }

        $stmt = $pdo->prepare("
            SELECT * FROM patients
            WHERE phone = ? OR phone = ? OR phone LIKE ?
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmt->execute([$local, $intl, '%' . $core . '%']);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private static function findOrCreateMemberByPhone(string $name, string $normalizedPhone): array
    {
        $existing = self::findPatientByPhone($normalizedPhone);
        if ($existing) {
            return [
                'id' => (int) $existing['id'],
                'name' => $existing['name'],
                'phone' => $existing['phone'],
                'is_existing' => true,
            ];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO patients (name, phone, gender, created_at, updated_at)
            VALUES (?, ?, 'L', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([$name, $normalizedPhone]);
        $newPatientId = (int) $pdo->lastInsertId();

        // Automatically prepare user account credentials (Phone + default pass: 'klinik123')
        PatientService::ensureUserAccount($pdo, $newPatientId, $name, $normalizedPhone, null, 'klinik123');

        return [
            'id' => $newPatientId,
            'name' => $name,
            'phone' => $normalizedPhone,
            'is_existing' => false,
        ];
    }

    private static function extractPhoneFromText(string $text): ?string
    {
        if (!preg_match('/(?:\+?62|0|8)[0-9\-\.\s]{6,18}[0-9]/', $text, $m)) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', $m[0]);
        if ($digits === '' || strlen($digits) < 8 || strlen($digits) > 15) {
            return null;
        }
        return WhatsAppCloudApiService::normalizePhoneNumber($digits);
    }

    private static function stripPhoneAndLabels(string $text): string
    {
        $withoutPhone = preg_replace('/(?:\+?62|0|8)[0-9\-\.\s]{6,18}[0-9]/', '', $text);
        $cleaned = preg_replace('/\b(nama|no\.?\s*hp|no\.?\s*telp|telepon|hp|wa|whatsapp)\b\s*:?/i', '', (string) $withoutPhone);
        $cleaned = trim((string) $cleaned, " \t\n\r\0\x0B,;-|/");
        return trim((string) preg_replace('/\s+/', ' ', $cleaned));
    }

    private static function formatDisplayPhone(string $normalizedPhone): string
    {
        return str_starts_with($normalizedPhone, '62') ? '0' . substr($normalizedPhone, 2) : $normalizedPhone;
    }

    /**
     * Step 2: Show up to 5 upcoming operational days that actually have OPEN slots
     */
    private static function askAvailableDays(int $convId, string $phone, array $stateData): array
    {
        $pdo = Database::getConnection();
        $daysList = [];
        $daysShown = 0;
        $targetDays = 5; // Maksimal 5 hari ke depan yang ada slotnya
        $listText = "";

        for ($i = 0; $i < 14 && $daysShown < $targetDays; $i++) {
            $d = date('Y-m-d', strtotime("+$i days"));
            $dow = (int) date('w', strtotime($d));
            $schedActive = $pdo->query("SELECT is_active FROM clinic_schedules WHERE day_of_week = {$dow} LIMIT 1")->fetchColumn();
            if ($schedActive !== false && (int) $schedActive === 0) {
                continue; // Libur / Tutup
            }

            $daySlots = SingleTherapistSchedulingService::getSlotsForDate($d);
            $openSlots = [];
            $totalRemainingSlots = 0;
            foreach ($daySlots as $s) {
                if (!$s['is_past'] && ($s['status'] === 'available' || $s['status'] === 'walkin_released')) {
                    $openSlots[] = $s;
                    $rem = $s['effective_online_remaining'] ?? ($s['online_remaining'] ?? 0);
                    $totalRemainingSlots += max(0, $rem);
                }
            }

            // HANYA tampilkan hari jika ADA slot yang tersedia!
            if (empty($openSlots)) {
                continue;
            }

            $daysShown++;
            $formattedDate = SingleTherapistSchedulingService::formatIndonesianDate($d);
            $badge = ($i === 0) ? ' (Hari Ini)' : (($i === 1) ? ' (Besok)' : '');
            $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist($d);
            $therapistName = $activeTherapist['name'] ?? Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak');

            $dayItem = [
                'date' => $d,
                'formatted_date' => $formattedDate,
                'day_badge' => trim($badge),
                'therapist_name' => $therapistName,
                'open_slots_count' => count($openSlots),
                'total_remaining' => $totalRemainingSlots,
            ];
            $daysList[] = $dayItem;

            $num = count($daysList);
            $remStr = ($totalRemainingSlots > 0) ? " _(Sisa {$totalRemainingSlots} slot)_" : " _(Tersedia)_";
            $listText .= "{$num}. *{$formattedDate}{$badge}*{$remStr}\n";
        }

        $displayPhone = self::formatDisplayPhone((string) ($stateData['patient_phone'] ?? $phone));
        $header = "👋 Halo Kak *{$stateData['patient_name']}*!\n" .
                  "Data pasien: *{$stateData['patient_name']}* ({$displayPhone}).\n\n";

        if (empty($daysList)) {
            $reply = $header . "Mohon maaf, seluruh jadwal praktek dalam 2 minggu ke depan sedang penuh atau libur.\n\nKetik *0* untuk kembali ke Menu Utama atau *6* untuk hubungi Petugas.";
            self::updateState($convId, 'MAIN_MENU', []);
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'MAIN_MENU', 'reply' => $reply];
        }

        $reply = $header .
                 "📅 *LANGKAH 2/3: PILIH HARI PRAKTEK*\n" .
                 "Silakan pilih hari jadwal yang Anda inginkan:\n\n" .
                 $listText . "\n" .
                 "_Ketik angka pilihan hari (*1 - " . count($daysList) . "*), atau ketik nama hari (contoh: *Hari Ini* atau *Rabu*). Ketik *GANTI* untuk ganti pasien, atau *0* batal._";

        $stateData['available_days'] = $daysList;
        self::updateState($convId, 'SELECT_DATE', $stateData);

        WhatsAppCloudApiService::sendTextMessage($phone, $reply);
        return ['state' => 'SELECT_DATE', 'reply' => $reply];
    }

    private static function handleSelectDate(int $convId, string $phone, string $input, array $stateData): array
    {
        $trimmed = trim($input);
        $lower = strtolower($trimmed);

        if (in_array($lower, ['ganti', 'ganti nama', 'ganti nomor', 'bukan', 'ubah'], true)) {
            self::updateState($convId, 'REGISTER_PATIENT', []);
            $reply = "Silakan masukkan *Nomor Telepon / HP Pasien* yang akan berobat:\nContoh: `081234567890`\n\n_(Atau ketik: `Nama Pasien, No HP` contoh: `Budi Santoso, 081234567890`)_";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'REGISTER_PATIENT', 'reply' => $reply];
        }

        $days = $stateData['available_days'] ?? [];
        $chosenDay = null;

        if (ctype_digit($trimmed)) {
            $idx = (int) $trimmed - 1;
            if (isset($days[$idx])) {
                $chosenDay = $days[$idx];
            }
        } else {
            // Natural matching: "hari ini", "besok", "selasa", "rabu", "kamis", "jumat", "sabtu", "17/11"
            foreach ($days as $d) {
                $badgeLower = strtolower($d['day_badge']);
                $dateLower = strtolower($d['formatted_date']);
                $dmy = date('d/m', strtotime($d['date']));
                $dmyShort = (int) date('j', strtotime($d['date'])) . '/' . (int) date('n', strtotime($d['date']));

                if (str_contains($lower, 'hari ini') && str_contains($badgeLower, 'hari ini')) {
                    $chosenDay = $d;
                    break;
                }
                if (str_contains($lower, 'besok') && str_contains($badgeLower, 'besok')) {
                    $chosenDay = $d;
                    break;
                }
                foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'] as $dowName) {
                    if (str_contains($lower, $dowName) && str_contains($dateLower, $dowName)) {
                        $chosenDay = $d;
                        break 2;
                    }
                }
                if (str_contains($lower, $dmy) || str_contains($lower, $dmyShort)) {
                    $chosenDay = $d;
                    break;
                }
            }
        }

        if (!$chosenDay) {
            $reply = "⚠️ Pilihan hari tidak ditemukan. Silakan ketik angka *1 - " . count($days) . "* sesuai daftar hari di atas (atau ketik contoh: *Hari Ini* / *Besok*):";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'SELECT_DATE', 'reply' => $reply];
        }

        $stateData['chosen_date'] = $chosenDay['date'];
        $stateData['chosen_date_formatted'] = $chosenDay['formatted_date'] . ($chosenDay['day_badge'] ? ' ' . $chosenDay['day_badge'] : '');
        $stateData['chosen_therapist_name'] = $chosenDay['therapist_name'];

        // Pengaman: Cek jika pasien sudah terdaftar di hari yang sama
        $patientId = (int) ($stateData['patient_id'] ?? 0);
        $patientPhone = $stateData['patient_phone'] ?? $phone;
        if ($patientId > 0 || !empty($patientPhone)) {
            $existingAppt = SingleTherapistSchedulingService::getPatientBookingOnDate($patientId, $stateData['chosen_date'], $patientPhone);
            if ($existingAppt) {
                $pName = $stateData['patient_name'] ?? ($existingAppt['patient_name'] ?? 'Pasien');
                $formattedDate = SingleTherapistSchedulingService::formatIndonesianDate($stateData['chosen_date']);
                $timeStr = substr($existingAppt['start_time'], 0, 5) . ' WIB';
                $bCode = $existingAppt['booking_code'] ?? '-';
                $qNum = !empty($existingAppt['queue_number']) ? " (No. Antrean: *{$existingAppt['queue_number']}*)" : "";

                $reply = "⚠️ *Anda Sudah Terdaftar pada Tanggal Ini*\n\n" .
                         "Pasien *{$pName}* sudah memiliki jadwal antrean aktif pada *{$formattedDate}* jam *{$timeStr}*{$qNum} (Kode Booking: `{$bCode}`).\n\n" .
                         "📌 *Ketentuan Klinik:* Setiap pasien hanya diperbolehkan mendaftar *1 kali dalam 1 hari*.\n\n" .
                         "Silakan pilih hari kunjungan yang lain di bawah ini, atau ketik *3* di Menu Utama untuk mengecek tiket antrean Anda:";
                WhatsAppCloudApiService::sendTextMessage($phone, $reply);
                return self::askAvailableDays($convId, $phone, $stateData);
            }
        }

        return self::askSlotsForChosenDay($convId, $phone, $stateData);
    }

    /**
     * Step 3: Show open time slots for the chosen day
     */
    private static function askSlotsForChosenDay(int $convId, string $phone, array $stateData): array
    {
        $chosenDate = $stateData['chosen_date'] ?? date('Y-m-d');
        $formattedDate = $stateData['chosen_date_formatted'] ?? SingleTherapistSchedulingService::formatIndonesianDate($chosenDate);
        $therapistName = $stateData['chosen_therapist_name'] ?? Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak');

        $daySlots = SingleTherapistSchedulingService::getSlotsForDate($chosenDate);
        $openSlots = [];
        $listText = "";

        foreach ($daySlots as $s) {
            if (!$s['is_past'] && ($s['status'] === 'available' || $s['status'] === 'walkin_released')) {
                $openSlots[] = $s;
                $num = count($openSlots);
                $rem = $s['effective_online_remaining'] ?? ($s['online_remaining'] ?? null);
                $remStr = ($rem !== null) ? " _(Sisa {$rem} slot)_" : "";
                $listText .= "   {$num}. *{$s['start_time']} - {$s['end_time']} WIB*{$remStr}\n";
            }
        }

        if (empty($openSlots)) {
            $reply = "⏳ Seluruh slot jam untuk hari *{$formattedDate}* baru saja terisi penuh.\n\nSilakan pilih hari lain:\n";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return self::askAvailableDays($convId, $phone, $stateData);
        }

        $reply = "⏰ *LANGKAH 3/3: PILIH JAM PELAYANAN*\n" .
                 "📌 *Hari:* {$formattedDate}\n" .
                 "👨‍⚕️ *Dokter:* {$therapistName}\n\n" .
                 "Silakan pilih jam yang Anda inginkan:\n" .
                 $listText . "\n" .
                 "_Ketik nomor jam pilihan Anda (*1 - " . count($openSlots) . "*), atau ketik jam langsung (contoh: *{$openSlots[0]['start_time']}*). Ketik *HARI* untuk ganti hari, atau *0* batal._";

        $stateData['available_day_slots'] = $openSlots;
        self::updateState($convId, 'SELECT_TIME', $stateData);

        WhatsAppCloudApiService::sendTextMessage($phone, $reply);
        return ['state' => 'SELECT_TIME', 'reply' => $reply];
    }

    private static function handleSelectTime(int $convId, string $phone, string $input, array $stateData): array
    {
        $trimmed = trim($input);
        $lower = strtolower($trimmed);

        if ($lower === 'hari' || $lower === 'ganti hari' || $lower === 'kembali') {
            return self::askAvailableDays($convId, $phone, $stateData);
        }

        if (in_array($lower, ['ganti', 'ganti nama', 'ganti nomor', 'bukan', 'ubah'], true)) {
            self::updateState($convId, 'REGISTER_PATIENT', []);
            $reply = "Silakan masukkan *Nomor Telepon / HP Pasien* yang akan berobat:\nContoh: `081234567890`\n\n_(Atau ketik: `Nama Pasien, No HP` contoh: `Budi Santoso, 081234567890`)_";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'REGISTER_PATIENT', 'reply' => $reply];
        }

        $slots = $stateData['available_day_slots'] ?? [];
        $chosenSlot = null;

        if (ctype_digit($trimmed)) {
            $idx = (int) $trimmed - 1;
            if (isset($slots[$idx])) {
                $chosenSlot = $slots[$idx];
            }
        } else {
            // Natural match e.g. "11:00", "11.00", "11", "jam 11"
            if (preg_match('/(\d{1,2})[:.](\d{2})/', $trimmed, $tm)) {
                $target = sprintf('%02d:%02d', (int) $tm[1], (int) $tm[2]);
                foreach ($slots as $s) {
                    if ($s['start_time'] === $target) {
                        $chosenSlot = $s;
                        break;
                    }
                }
            }
        }

        if (!$chosenSlot) {
            $reply = "⚠️ Pilihan jam tidak ditemukan. Silakan ketik angka *1 - " . count($slots) . "* sesuai daftar jam di atas (contoh: *1* atau *{$slots[0]['start_time']}*):";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'SELECT_TIME', 'reply' => $reply];
        }

        $chosenSlot['date'] = $stateData['chosen_date'];
        $chosenSlot['formatted_date'] = $stateData['chosen_date_formatted'] ?? SingleTherapistSchedulingService::formatIndonesianDate($chosenSlot['date']);
        $chosenSlot['therapist_name'] = $stateData['chosen_therapist_name'] ?? Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak');

        return self::proceedToConfirmation($convId, $phone, $stateData, $chosenSlot);
    }

    private static function handleSelectSlot(int $convId, string $phone, string $input, array $stateData): array
    {
        return self::handleSelectTime($convId, $phone, $input, $stateData);
    }

    private static function proceedToConfirmation(int $convId, string $phone, array $stateData, array $chosenSlot): array
    {
        $stateData['chosen_date'] = $chosenSlot['date'];
        $stateData['chosen_time'] = $chosenSlot['start_time'];
        $stateData['chosen_time_end'] = $chosenSlot['end_time'];

        $formattedDate = $chosenSlot['formatted_date'] ?? SingleTherapistSchedulingService::formatIndonesianDate($stateData['chosen_date']);
        $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist($stateData['chosen_date']);
        $therapistName = $chosenSlot['therapist_name'] ?? $activeTherapist['name'] ?? Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak');
        $displayPhone = self::formatDisplayPhone((string) ($stateData['patient_phone'] ?? $phone));

        $reply = "📋 *KONFIRMASI PENDAFTARAN ANTREAN*\n\n" .
                 "Mohon periksa kembali data pendaftaran Anda:\n\n" .
                 "• *Nama Pasien:* {$stateData['patient_name']}\n" .
                 "• *No. Telepon:* {$displayPhone}\n" .
                 "• *Dokter / Terapis:* {$therapistName}\n" .
                 "• *Tanggal:* {$formattedDate}\n" .
                 "• *Jam Pelayanan:* {$stateData['chosen_time']} - {$stateData['chosen_time_end']} WIB\n" .
                 "• *Sumber:* WhatsApp\n\n" .
                 "Apakah data sudah sesuai?\n" .
                 "👉 Ketik *YA* atau *1* untuk MENYIMPAN booking.\n" .
                 "👉 Ketik *BATAL* atau *0* untuk membatalkan.";

        self::updateState($convId, 'CONFIRM_BOOKING', $stateData);

        WhatsAppCloudApiService::sendTextMessage($phone, $reply);
        return ['state' => 'CONFIRM_BOOKING', 'reply' => $reply];
    }

    /**
     * Save Booking with Database Transaction & Concurrency Lock
     */
    private static function handleConfirmBooking(int $convId, string $phone, string $input, array $stateData): array
    {
        $upper = strtoupper(trim($input));

        if ($upper === 'YA' || $upper === '1' || $upper === 'OK' || $upper === 'SETUJU') {
            // Commit to database using SingleTherapistSchedulingService
            $res = SingleTherapistSchedulingService::createBookingWithLock([
                'patient_id' => $stateData['patient_id'],
                'appointment_date' => $stateData['chosen_date'],
                'start_time' => $stateData['chosen_time'],
                'registration_source' => 'whatsapp',
                'complaint' => ''
            ]);

            if (!$res['success']) {
                $reply = "❌ *Pendaftaran Tidak Dapat Diproses*\n\n" .
                         $res['error'] . "\n\n" .
                         "Ketik *1* untuk mencari jam lain, atau *0* untuk kembali ke Menu.";
                self::updateState($convId, 'MAIN_MENU', []);
                WhatsAppCloudApiService::sendTextMessage($phone, $reply);
                return ['state' => 'MAIN_MENU', 'reply' => $reply];
            }

            // Success Confirmation
            $appt = $res['appointment'];
            $formattedDate = SingleTherapistSchedulingService::formatIndonesianDate($appt['appointment_date']);
            $clinicName = Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya');

            $reply = "✅ *Pendaftaran Anda berhasil!*\n\n" .
                     "📋 *No. Antrean:* {$appt['queue_number']}\n" .
                     "🏷️ *Kode Booking:* {$appt['booking_code']}\n" .
                     "👤 *Nama:* {$appt['patient_name']}\n" .
                     "📅 *Tanggal:* {$formattedDate}\n" .
                     "⏰ *Jam:* " . substr($appt['start_time'], 0, 5) . " - " . substr($appt['end_time'], 0, 5) . " WIB\n\n" .
                     "⚠️ *Petunjuk Sebelum Tindakan:*\n" .
                     "1. Jangan datang dengan perut kosong.\n" .
                     "2. Kenakan pakaian longgar.\n" .
                     "3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\n\n" .
                     "Terima kasih telah menggunakan layanan *{$clinicName}*. Ketik *0* kapan saja untuk kembali ke Menu.";

            $completedData = [
                'completed_at' => date('Y-m-d H:i:s'),
                'last_booking_code' => $appt['booking_code'],
                'patient_name' => $appt['patient_name'],
                'bot_interaction_count' => 0
            ];
            self::updateState($convId, 'BOOKING_COMPLETED', $completedData);
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'BOOKING_COMPLETED', 'reply' => $reply];
        } elseif ($upper === 'BATAL' || $upper === '0' || $upper === 'TIDAK' || $upper === 'CANCEL') {
            self::updateState($convId, 'MAIN_MENU', []);
            $reply = "Pendaftaran telah dibatalkan. Anda kembali ke Menu Utama.\n\n" . self::getMainMenuText();
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'MAIN_MENU', 'reply' => $reply];
        } else {
            // Do not immediately cancel on typo; re-prompt for confirmation
            $displayPhone = self::formatDisplayPhone((string) ($stateData['patient_phone'] ?? $phone));
            $formattedDate = $stateData['chosen_date_formatted'] ?? SingleTherapistSchedulingService::formatIndonesianDate($stateData['chosen_date'] ?? date('Y-m-d'));
            $reply = "⚠️ Mohon konfirmasi pendaftaran booking Anda:\n\n" .
                     "• *Nama:* {$stateData['patient_name']}\n" .
                     "• *Jadwal:* {$formattedDate}, {$stateData['chosen_time']} WIB\n\n" .
                     "👉 Ketik *YA* atau *1* untuk MENYIMPAN booking.\n" .
                     "👉 Ketik *BATAL* atau *0* untuk membatalkan.";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'CONFIRM_BOOKING', 'reply' => $reply];
        }
    }

    /**
     * Check Queue by Booking Code
     */
    private static function handleCheckQueue(int $convId, string $phone, string $input): array
    {
        $pdo = Database::getConnection();
        $code = trim($input);

        $stmt = $pdo->prepare("
            SELECT a.*, p.name as patient_name, t.name as therapist_name, q.queue_number, q.status as queue_status
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN therapists t ON a.therapist_id = t.id
            LEFT JOIN queues q ON a.id = q.appointment_id
            WHERE UPPER(a.booking_code) = UPPER(?)
        ");
        $stmt->execute([$code]);
        $appt = $stmt->fetch();

        if (!$appt) {
            $reply = "❌ Kode booking *{$code}* tidak ditemukan. Mohon periksa kembali kode booking Anda.\n\n" .
                     "Ketik ulang kode booking Anda, atau ketik *0* untuk kembali ke Menu Utama:";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'CHECK_QUEUE', 'reply' => $reply];
        }

        $formattedDate = SingleTherapistSchedulingService::formatIndonesianDate($appt['appointment_date']);
        $statusLabels = [
            'booked' => '🟢 Terkonfirmasi (Menunggu jadwal)',
            'checked_in' => '🟡 Sudah Check-in di Klinik',
            'waiting' => '🟡 Menunggu di Ruang Tunggu',
            'called' => '📢 Sedang Dipanggil Masuk Tindakan',
            'in_progress' => '🔵 Sedang Tindakan Akupunktur',
            'completed' => '✅ Selesai Dilayani',
            'cancelled' => '❌ Dibatalkan',
            'no_show' => '⚠️ Pasien Tidak Hadir'
        ];
        $statusText = $statusLabels[$appt['appointment_status']] ?? $appt['appointment_status'];

        $reply = "📋 *STATUS ANTREAN PASIEN*\n\n" .
                 "• *Kode Booking:* {$appt['booking_code']}\n" .
                 "• *No. Antrean:* {$appt['queue_number']}\n" .
                 "• *Nama Pasien:* {$appt['patient_name']}\n" .
                 "• *Tanggal:* {$formattedDate}\n" .
                 "• *Jam:* " . substr($appt['start_time'], 0, 5) . " - " . substr($appt['end_time'], 0, 5) . " WIB\n" .
                 "• *Status:* *{$statusText}*\n\n" .
                 "_Ketik 0 untuk kembali ke Menu Utama._";

        self::updateState($convId, 'MAIN_MENU', []);
        WhatsAppCloudApiService::sendTextMessage($phone, $reply);
        return ['state' => 'MAIN_MENU', 'reply' => $reply];
    }

    /**
     * Cancel Booking by Booking Code
     */
    private static function handleCancelBooking(int $convId, string $phone, string $input): array
    {
        $pdo = Database::getConnection();
        $code = trim($input);

        $stmt = $pdo->prepare("
            SELECT a.*, p.name as patient_name 
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            WHERE UPPER(a.booking_code) = UPPER(?)
        ");
        $stmt->execute([$code]);
        $appt = $stmt->fetch();

        if (!$appt) {
            $reply = "❌ Kode booking *{$code}* tidak ditemukan.\n\n" .
                     "Ketik ulang kode booking Anda, atau ketik *0* untuk kembali:";
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'CANCEL_BOOKING', 'reply' => $reply];
        }

        if ($appt['appointment_status'] === 'cancelled') {
            $reply = "ℹ️ Jadwal booking *{$code}* memang sudah berstatus dibatalkan sebelumnya.\n\nKetik 0 untuk kembali ke Menu.";
            self::updateState($convId, 'MAIN_MENU', []);
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'MAIN_MENU', 'reply' => $reply];
        }

        if ($appt['appointment_status'] === 'completed') {
            $reply = "⚠️ Jadwal booking *{$code}* sudah selesai dilayani dan tidak dapat dibatalkan.\n\nKetik 0 untuk kembali ke Menu.";
            self::updateState($convId, 'MAIN_MENU', []);
            WhatsAppCloudApiService::sendTextMessage($phone, $reply);
            return ['state' => 'MAIN_MENU', 'reply' => $reply];
        }

        // Update appointment status to cancelled
        $stmtUp = $pdo->prepare("
            UPDATE appointments 
            SET appointment_status = 'cancelled', cancellation_reason = 'Dibatalkan oleh pasien via WhatsApp Bot', updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmtUp->execute([$appt['id']]);

        // Update queue status
        $pdo->prepare("UPDATE queues SET status = 'skipped', updated_at = CURRENT_TIMESTAMP WHERE appointment_id = ?")->execute([$appt['id']]);

        // Audit log
        $pdo->prepare("
            INSERT INTO audit_logs (action, entity_type, entity_id, new_values, ip_address, created_at)
            VALUES ('CANCEL_APPOINTMENT_WHATSAPP', 'appointment', ?, 'Dibatalkan oleh pasien via WhatsApp', '127.0.0.1', CURRENT_TIMESTAMP)
        ")->execute([$appt['id']]);

        $reply = "✅ *PEMBATALAN BERHASIL*\n\n" .
                 "Jadwal booking *{$appt['booking_code']}* atas nama *{$appt['patient_name']}* telah berhasil dibatalkan.\n\n" .
                 "Slot waktu telah dibuka kembali untuk pasien lain. Terima kasih telah menginformasikan kepada kami.\n\n" .
                 "Ketik *0* untuk kembali ke Menu Utama.";

        self::updateState($convId, 'MAIN_MENU', []);
        WhatsAppCloudApiService::sendTextMessage($phone, $reply);
        return ['state' => 'MAIN_MENU', 'reply' => $reply];
    }

    private static function persistStateDataOnly(int $convId, array $stateData): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE whatsapp_conversations
            SET state_data = ?, last_interaction_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([json_encode($stateData), $convId]);
    }

    private static function updateState(int $convId, string $newState, array $stateData): void
    {
        if (isset(self::$rateTimestampsByConv[$convId])) {
            $stateData['_msg_timestamps'] = self::$rateTimestampsByConv[$convId];
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE whatsapp_conversations 
            SET current_state = ?, state_data = ?, last_interaction_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP 
            WHERE id = ?
        ");
        $stmt->execute([$newState, json_encode($stateData), $convId]);
    }

    public static function setBotActive(int $convId, int $isActive): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE whatsapp_conversations 
            SET is_bot_active = ?, updated_at = CURRENT_TIMESTAMP 
            WHERE id = ?
        ");
        $stmt->execute([$isActive, $convId]);
    }
}

