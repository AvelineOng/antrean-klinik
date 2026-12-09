<?php
namespace App\Services;

use App\Config\Database;
use App\Models\Setting;
use PDO;

class WhatsAppCloudApiService
{
    private static function resolveCredential(string $envKey, string $dbKey, string $default, bool $preferDb): string
    {
        $envVal = getenv($envKey);
        $envStr = ($envVal !== false) ? trim((string) $envVal) : '';
        $dbStr = trim((string) Setting::get($dbKey, ''));

        if ($preferDb) {
            return $dbStr !== '' ? $dbStr : ($envStr !== '' ? $envStr : $default);
        }

        return $envStr !== '' ? $envStr : ($dbStr !== '' ? $dbStr : $default);
    }

    public static function getCredentials(): array
    {
        $preferDb = Setting::get('whatsapp_ui_updated', '0') === '1';

        return [
            'mode' => self::resolveCredential('WHATSAPP_MODE', 'whatsapp_mode', 'simulation', $preferDb),
            'fonnte_token' => self::resolveCredential('FONNTE_TOKEN', 'fonnte_token', '', $preferDb),
            'phone_number_id' => self::resolveCredential('WHATSAPP_PHONE_NUMBER_ID', 'whatsapp_phone_number_id', '', $preferDb),
            'business_account_id' => self::resolveCredential('WHATSAPP_BUSINESS_ACCOUNT_ID', 'whatsapp_business_account_id', '', $preferDb),
            'access_token' => self::resolveCredential('WHATSAPP_ACCESS_TOKEN', 'whatsapp_access_token', '', $preferDb),
            'verify_token' => self::resolveCredential('WHATSAPP_VERIFY_TOKEN', 'whatsapp_verify_token', 'KLINIK_AKUPUNKTUR_VERIFY_TOKEN_2026', $preferDb),
            'app_secret' => self::resolveCredential('WHATSAPP_APP_SECRET', 'whatsapp_app_secret', '', $preferDb),
            'api_version' => self::resolveCredential('WHATSAPP_API_VERSION', 'whatsapp_api_version', 'v21.0', $preferDb),
            'bot_active' => Setting::get('whatsapp_bot_active', '1') === '1',
        ];
    }

    /**
     * Verify Meta Webhook Subscription (GET /api/whatsapp/webhook)
     */
    public static function verifyWebhookSubscription(string $mode, string $token, string $challenge): ?string
    {
        $creds = self::getCredentials();
        if ($mode === 'subscribe' && $token === $creds['verify_token']) {
            return $challenge;
        }
        return null;
    }

    /**
     * Validate Meta X-Hub-Signature-256 for inbound webhook requests
     */
    public static function verifyPayloadSignature(string $rawPayload, ?string $signatureHeader): bool
    {
        $creds = self::getCredentials();
        $secret = $creds['app_secret'];
        if (empty($secret) || empty($signatureHeader)) {
            // If secret is not configured or in simulation mode, allow payload
            return true;
        }

        if (!str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expectedHash = substr($signatureHeader, 7);
        $actualHash = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($expectedHash, $actualHash);
    }

    /**
     * Normalize Indonesian phone number to E.164 without plus: 628xxxxxxxxxx
     */
    public static function normalizePhoneNumber(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            $clean = '62' . $clean;
        }
        return $clean;
    }

    /**
     * Send standard Text Message via Meta WhatsApp Cloud API or Fonnte
     */
    public static function sendTextMessage(string $toPhone, string $messageText, bool $force = false): array
    {
        $normalizedPhone = self::normalizePhoneNumber($toPhone);
        $cleanText = trim($messageText);

        // Anti-Burst & Anti-Spam: Suppress duplicate identical outbound messages to the same recipient within 15 seconds
        if (!$force && self::isDuplicateOutbound($normalizedPhone, $cleanText, 15)) {
            return [
                'success' => true,
                'status' => 'suppressed_duplicate',
                'mode' => 'debounced',
                'phone' => $normalizedPhone,
                'body' => $cleanText,
                'note' => 'Pesan identik ke nomor ini diredam karena baru saja dikirim dalam 15 detik terakhir.'
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $normalizedPhone,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $messageText
            ]
        ];

        return self::dispatchMessage($toPhone, 'text', $messageText, $payload);
    }

    /**
     * Send Interactive Quick Reply Buttons via Meta WhatsApp Cloud API (or formatted text in Fonnte)
     */
    public static function sendInteractiveButtons(string $toPhone, string $bodyText, array $buttons): array
    {
        $creds = self::getCredentials();
        if (($creds['mode'] ?? '') === 'fonnte') {
            $textWithOptions = $bodyText;
            if (!empty($buttons)) {
                $textWithOptions .= "\n";
                foreach ($buttons as $idx => $btn) {
                    $num = $idx + 1;
                    $textWithOptions .= "\n{$num}. " . ($btn['title'] ?? $btn['id'] ?? '');
                }
            }
            return self::sendTextMessage($toPhone, $textWithOptions);
        }

        // Meta supports up to 3 quick reply buttons
        $buttonObjects = [];
        foreach (array_slice($buttons, 0, 3) as $btn) {
            $buttonObjects[] = [
                'type' => 'reply',
                'reply' => [
                    'id' => $btn['id'],
                    'title' => mb_substr($btn['title'], 0, 20) // max 20 chars
                ]
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => self::normalizePhoneNumber($toPhone),
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'body' => [
                    'text' => $bodyText
                ],
                'action' => [
                    'buttons' => $buttonObjects
                ]
            ]
        ];

        return self::dispatchMessage($toPhone, 'interactive', $bodyText, $payload);
    }

    /**
     * Core Dispatcher: Dispatches to Fonnte Gateway, Meta Graph API, or Simulation Outbox
     */
    private static function dispatchMessage(string $toPhone, string $type, string $bodyText, array $payload): array
    {
        $creds = self::getCredentials();
        $mode = $creds['mode'] ?? 'simulation';
        $normalizedPhone = self::normalizePhoneNumber($toPhone);

        // 1. Fonnte WhatsApp Gateway Mode
        if ($mode === 'fonnte') {
            if (empty($creds['fonnte_token'])) {
                $msgId = self::logMessage($normalizedPhone, 'outbound', $type, $bodyText, 'simulated', null, $payload);
                return [
                    'success' => true,
                    'status' => 'simulated',
                    'mode' => 'simulation',
                    'message_id' => $msgId,
                    'phone' => $normalizedPhone,
                    'body' => $bodyText,
                    'note' => 'Disimpan dalam mode simulasi (Fonnte Device Token belum diisi).'
                ];
            }

            return self::dispatchViaFonnte($normalizedPhone, $type, $bodyText, $creds['fonnte_token']);
        }

        // 2. Simulation Mode Check (Meta credentials missing or explicitly simulation)
        $isSimulation = ($mode === 'simulation') ||
                        empty($creds['access_token']) ||
                        str_starts_with($creds['access_token'], 'EAAGk38b...');

        if ($isSimulation) {
            $msgId = self::logMessage($normalizedPhone, 'outbound', $type, $bodyText, 'simulated', null, $payload);

            return [
                'success' => true,
                'status' => 'simulated',
                'mode' => 'simulation',
                'message_id' => $msgId,
                'phone' => $normalizedPhone,
                'body' => $bodyText,
                'note' => 'Disimpan dalam mode simulasi WhatsApp Cloud API (Kredensial belum aktif).'
            ];
        }

        // 3. Live Meta WhatsApp Cloud API Call
        $endpoint = "https://graph.facebook.com/{$creds['api_version']}/{$creds['phone_number_id']}/messages";

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $creds['access_token'],
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        $responseData = json_decode((string) $response, true) ?: [];
        $metaMessageId = $responseData['messages'][0]['id'] ?? null;
        $status = ($httpCode >= 200 && $httpCode < 300) ? 'sent' : 'failed';

        $msgId = self::logMessage(
            $normalizedPhone,
            'outbound',
            $type,
            $bodyText,
            $status,
            $metaMessageId,
            ['provider' => 'meta', 'http_code' => $httpCode, 'response' => $responseData, 'error' => $error]
        );

        return [
            'success' => ($status === 'sent'),
            'status' => $status,
            'mode' => 'live_cloud_api',
            'message_id' => $msgId,
            'meta_message_id' => $metaMessageId,
            'error' => $error ?: ($responseData['error']['message'] ?? null),
            'response' => $responseData
        ];
    }

    /**
     * Split very long messages (e.g. multi-day schedules > 1800 chars) into clean bubbles
     * Preserving day/slot boundaries cleanly.
     */
    public static function splitMessageForFonnte(string $text, int $maxLen = 1800): array
    {
        $text = trim($text);
        if (mb_strlen($text) <= $maxLen) {
            return [$text];
        }

        $lines = explode("\n", $text);
        $chunks = [];
        $current = '';

        foreach ($lines as $line) {
            $trimmed = trim($line);
            $isDayHeader = str_starts_with($trimmed, '📌');

            // If this is a new day and current chunk already has substantial content, split to keep days clean
            if ($isDayHeader && mb_strlen($current) >= 300) {
                $chunks[] = trim($current);
                $current = $line;
                continue;
            }

            $candidate = ($current === '') ? $line : $current . "\n" . $line;
            if (mb_strlen($candidate) <= $maxLen) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $chunks[] = trim($current);
                }
                $current = $line;
            }
        }

        if ($current !== '') {
            $chunks[] = trim($current);
        }

        return $chunks;
    }

    /**
     * Dispatch outbound WhatsApp message via Fonnte API (https://api.fonnte.com/send)
     */
    private static function dispatchViaFonnte(string $normalizedPhone, string $type, string $bodyText, string $token): array
    {
        $token = trim($token);
        $chunks = self::splitMessageForFonnte($bodyText, 1800);

        $lastResponseData = [];
        $lastHttpCode = 200;
        $lastCurlError = '';
        $allSuccess = true;
        $lastProviderMsgId = null;

        foreach ($chunks as $idx => $chunk) {
            if ($idx > 0) {
                usleep(300000); // 300ms pause between chunks to preserve bubble arrival order
            }

            $ch = curl_init('https://api.fonnte.com/send');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_POSTFIELDS => [
                    'target' => $normalizedPhone,
                    'message' => $chunk,
                    'countryCode' => '62',
                ],
                CURLOPT_HTTPHEADER => [
                    'Authorization: ' . $token,
                ],
            ]);

            $response = curl_exec($ch);
            $lastHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $lastCurlError = curl_error($ch);
            curl_close($ch);

            $responseData = json_decode((string) $response, true) ?: [];
            $fonnteOk = ($responseData['status'] ?? false) === true || ($responseData['status'] ?? '') === 'true';
            $isChunkSuccess = ($lastHttpCode >= 200 && $lastHttpCode < 300) && $fonnteOk && empty($lastCurlError);

            if (!$isChunkSuccess) {
                $allSuccess = false;
            }

            if (isset($responseData['id'][0])) {
                $lastProviderMsgId = (string) $responseData['id'][0];
            } elseif (isset($responseData['id']) && is_scalar($responseData['id'])) {
                $lastProviderMsgId = (string) $responseData['id'];
            }

            $lastResponseData = $responseData;
        }

        $isSuccess = $allSuccess;
        $providerMsgId = $lastProviderMsgId;
        $status = $isSuccess ? 'sent' : 'failed';
        $errMsg = $isSuccess ? null : ($lastCurlError ?: ($lastResponseData['reason'] ?? $lastResponseData['detail'] ?? 'Gagal mengirim pesan via Fonnte API.'));

        $msgId = self::logMessage(
            $normalizedPhone,
            'outbound',
            $type,
            $bodyText,
            $status,
            $providerMsgId,
            ['provider' => 'fonnte', 'http_code' => $lastHttpCode, 'response' => $lastResponseData, 'error' => $lastCurlError, 'chunks_count' => count($chunks)]
        );

        return [
            'success' => $isSuccess,
            'status' => $status,
            'mode' => 'fonnte',
            'message_id' => $msgId,
            'provider_message_id' => $providerMsgId,
            'error' => $errMsg,
            'response' => $responseData,
        ];
    }

    /**
     * Log message in whatsapp_messages table
     */
    public static function logMessage(
        string $phone, 
        string $direction, 
        string $type, 
        string $body, 
        string $status, 
        ?string $metaId = null, 
        $payload = null
    ): int {
        $pdo = Database::getConnection();
        
        // Find or create conversation
        $stmtConv = $pdo->prepare("SELECT id FROM whatsapp_conversations WHERE phone_number = ?");
        $stmtConv->execute([$phone]);
        $convId = $stmtConv->fetchColumn();

        if (!$convId) {
            $stmtNewConv = $pdo->prepare("
                INSERT INTO whatsapp_conversations (phone_number, current_state, is_bot_active, last_interaction_at, created_at, updated_at)
                VALUES (?, 'MAIN_MENU', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmtNewConv->execute([$phone]);
            $convId = $pdo->lastInsertId();
        } else {
            $pdo->prepare("UPDATE whatsapp_conversations SET last_interaction_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$convId]);
        }

        $stmt = $pdo->prepare("
            INSERT INTO whatsapp_messages (
                conversation_id, phone_number, direction, message_type, 
                message_body, status, meta_message_id, payload, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([
            $convId,
            $phone,
            $direction,
            $type,
            $body,
            $status,
            $metaId,
            $payload ? json_encode($payload) : null
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Check if inbound message is a duplicate webhook retry
     */
    public static function isDuplicateInbound(string $phone, string $bodyText, ?string $metaId = null): bool
    {
        try {
            $pdo = Database::getConnection();

            // 1. If unique message ID (from Meta or Fonnte) is provided:
            // Check if this exact message ID was already processed.
            if (!empty($metaId)) {
                $stmt = $pdo->prepare("SELECT id FROM whatsapp_messages WHERE meta_message_id = ? AND direction = 'inbound' LIMIT 1");
                $stmt->execute([$metaId]);
                return (bool) $stmt->fetchColumn();
            }

            // 2. Fallback when message ID is not provided (e.g. simulation or test):
            // Only consider it duplicate if the immediate previous message in the DB was ALSO inbound
            // with identical text within 2 seconds (rapid network packet stutter before bot reply).
            // NOTE: If an outbound reply was sent in between, this is a legitimate new user turn (e.g. user typing '1' to confirm)!
            $cleanPhone = self::normalizePhoneNumber($phone);
            $cleanBody = trim($bodyText);

            $stmt2 = $pdo->prepare("
                SELECT direction, message_body 
                FROM whatsapp_messages 
                WHERE phone_number = ? 
                ORDER BY id DESC 
                LIMIT 1
            ");
            $stmt2->execute([$cleanPhone]);
            $lastMsg = $stmt2->fetch();

            if ($lastMsg && $lastMsg['direction'] === 'inbound' && trim((string)$lastMsg['message_body']) === $cleanBody) {
                $isSqlite = Database::getDriver() === 'sqlite';
                $dateCondition = $isSqlite
                    ? "created_at >= datetime('now', '-2 seconds')"
                    : "created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)";

                $stmtTime = $pdo->prepare("
                    SELECT id FROM whatsapp_messages 
                    WHERE phone_number = ? 
                      AND direction = 'inbound' 
                      AND message_body = ? 
                      AND {$dateCondition}
                    ORDER BY id DESC 
                    LIMIT 1
                ");
                $stmtTime->execute([$cleanPhone, $cleanBody]);
                return (bool) $stmtTime->fetchColumn();
            }

            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Check if outbound message is identical to a recent outbound message to prevent burst spamming
     */
    public static function isDuplicateOutbound(string $phone, string $bodyText, int $windowSeconds = 15): bool
    {
        try {
            $pdo = Database::getConnection();
            $cleanPhone = self::normalizePhoneNumber($phone);
            $cleanBody = trim($bodyText);
            $isSqlite = Database::getDriver() === 'sqlite';
            $dateCondition = $isSqlite
                ? "created_at >= datetime('now', '-{$windowSeconds} seconds')"
                : "created_at >= DATE_SUB(NOW(), INTERVAL {$windowSeconds} SECOND)";

            $stmt = $pdo->prepare("
                SELECT id FROM whatsapp_messages 
                WHERE phone_number = ? 
                  AND direction = 'outbound' 
                  AND message_body = ? 
                  AND {$dateCondition}
                LIMIT 1
            ");
            $stmt->execute([$cleanPhone, $cleanBody]);
            return (bool) $stmt->fetchColumn();
        } catch (\Throwable $e) {
            return false;
        }
    }
}

