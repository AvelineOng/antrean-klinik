<?php
namespace App\Controllers;

use App\Config\App;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppChatbotStateMachine;

class WhatsAppWebhookController
{
    /**
     * Webhook Verification / Health Check (GET /api/whatsapp/webhook or /api/fonnte/webhook)
     */
    public function verify(): void
    {
        $mode = $_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '';
        $token = $_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '';
        $challenge = $_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '';

        if ($mode === '' && $token === '' && $challenge === '') {
            App::json([
                'status' => 'WEBHOOK_READY',
                'message' => 'Endpoint Webhook WhatsApp (Fonnte & Meta Cloud API) siap menerima event POST.'
            ]);
            return;
        }

        $verified = WhatsAppCloudApiService::verifyWebhookSubscription($mode, $token, $challenge);

        if ($verified !== null) {
            http_response_code(200);
            header('Content-Type: text/plain');
            echo $verified;
            exit;
        }

        http_response_code(403);
        echo "403 Forbidden: Verification token mismatch.";
        exit;
    }

    /**
     * Unified Webhook Event Receiver for Meta Cloud API & Fonnte Gateway
     */
    public function handle(): void
    {
        $rawPayload = file_get_contents('php://input');
        $data = json_decode((string) $rawPayload, true);

        if (!is_array($data) || empty($data['sender'])) {
            if (!empty($_POST) && isset($_POST['sender'])) {
                $data = $_POST;
            } elseif (!empty($rawPayload)) {
                parse_str((string) $rawPayload, $parsedPost);
                if (!empty($parsedPost['sender'])) {
                    $data = $parsedPost;
                }
            }
        }

        // Detect Fonnte incoming webhook format (contains 'sender')
        if (is_array($data) && isset($data['sender'])) {
            $this->handleFonnteWebhook($data);
            return;
        }

        // FastCGI immediate 200 OK flush to prevent HTTP client timeouts for Meta
        if (function_exists('fastcgi_finish_request')) {
            ignore_user_abort(true);
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(200);
            echo json_encode(['status' => 'EVENT_RECEIVED', 'provider' => 'meta']);
            fastcgi_finish_request();
        }

        $signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? null;

        // Verify HMAC-SHA256 signature for Meta Cloud API if app secret is configured
        if (!WhatsAppCloudApiService::verifyPayloadSignature((string) $rawPayload, $signature)) {
            http_response_code(401);
            App::json(['error' => 'Invalid webhook signature'], 401);
            return;
        }

        if (!$data || !isset($data['entry'][0]['changes'][0]['value'])) {
            App::json(['status' => 'NO_MESSAGE_IN_PAYLOAD']);
            return;
        }

        $value = $data['entry'][0]['changes'][0]['value'];

        if (isset($value['messages'][0])) {
            $msg = $value['messages'][0];
            $from = WhatsAppCloudApiService::normalizePhoneNumber((string) ($msg['from'] ?? ''));
            $metaId = $msg['id'] ?? null;
            $profileName = $value['contacts'][0]['profile']['name'] ?? null;

            $text = '';
            if (($msg['type'] ?? '') === 'text') {
                $text = $msg['text']['body'] ?? '';
            } elseif (($msg['type'] ?? '') === 'interactive') {
                if (isset($msg['interactive']['button_reply'])) {
                    $text = $msg['interactive']['button_reply']['id'] ?? $msg['interactive']['button_reply']['title'] ?? '';
                } elseif (isset($msg['interactive']['list_reply'])) {
                    $text = $msg['interactive']['list_reply']['id'] ?? $msg['interactive']['list_reply']['title'] ?? '';
                }
            }

            if ($from !== '' && trim($text) !== '') {
                WhatsAppCloudApiService::logMessage($from, 'inbound', $msg['type'] ?? 'text', $text, 'received', $metaId, $data);
                WhatsAppChatbotStateMachine::processMessage($from, $text, null, $profileName);
            }
        }

        App::json(['status' => 'EVENT_RECEIVED', 'provider' => 'meta']);
    }

    /**
     * Process incoming webhook payload from Fonnte (https://fonnte.com)
     */
    private function handleFonnteWebhook(array $data): void
    {
        $botRes = self::processFonntePayload($data);

        header('Content-Type: application/json; charset=utf-8');
        http_response_code(200);

        // NOTE: Fonnte webhook auto-reply sends whatever is in the 'reply' key!
        // Because our state machine already dispatches outbound messages via WhatsAppCloudApiService::sendTextMessage,
        // we DO NOT return the 'reply' key in webhook response to avoid duplicate messages.
        echo json_encode([
            'status' => true,
            'message' => 'EVENT_PROCESSED',
            'state' => $botRes['state'] ?? 'MAIN_MENU',
        ]);
        exit;
    }

    /**
     * Parse and dispatch incoming Fonnte webhook payload cleanly (testable across CLI & HTTP)
     */
    public static function processFonntePayload(array $data): array
    {
        $fromRaw = trim((string) ($data['sender'] ?? ''));
        $memberRaw = trim((string) ($data['member'] ?? ''));
        $incomingText = trim((string) ($data['message'] ?? $data['text'] ?? ''));
        $inboxId = isset($data['inboxid']) ? (string) $data['inboxid'] : (isset($data['id']) ? (string) $data['id'] : null);
        $senderProfileName = isset($data['name']) && trim((string) $data['name']) !== '' ? trim((string) $data['name']) : null;

        // Ignore group chats to avoid unintended bot replies in WhatsApp groups
        if ($memberRaw !== '' || str_contains($fromRaw, '@g.us')) {
            return ['status' => 'IGNORED_GROUP_MESSAGE'];
        }

        $normalizedPhone = WhatsAppCloudApiService::normalizePhoneNumber($fromRaw);

        if ($normalizedPhone === '' || $incomingText === '') {
            return ['status' => 'IGNORED_EMPTY_PAYLOAD'];
        }

        // Prevent duplicate webhook retries / identical rapid incoming payloads
        if (WhatsAppCloudApiService::isDuplicateInbound($normalizedPhone, $incomingText, $inboxId)) {
            return [
                'status' => 'IGNORED_DUPLICATE_WEBHOOK',
                'reply' => null,
            ];
        }

        // Log inbound message to database
        WhatsAppCloudApiService::logMessage(
            $normalizedPhone,
            'inbound',
            'text',
            $incomingText,
            'received',
            $inboxId,
            $data
        );

        // Process message through State Machine (like website chatbot)
        $botRes = WhatsAppChatbotStateMachine::processMessage($normalizedPhone, $incomingText, null, $senderProfileName);

        return [
            'status' => true,
            'message' => 'EVENT_RECEIVED',
            'provider' => 'fonnte',
            'reply' => $botRes['reply'] ?? null,
            'state' => $botRes['state'] ?? 'MAIN_MENU',
        ];
    }
}

