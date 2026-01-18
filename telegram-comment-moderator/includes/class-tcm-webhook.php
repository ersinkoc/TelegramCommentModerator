<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Webhook {
    public function register_routes(): void {
        register_rest_route('tcm/v1', '/webhook', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle_webhook'],
            'permission_callback' => [$this, 'verify_webhook']
        ]);
    }

    public function verify_webhook(WP_REST_Request $request): bool {
        $secret = get_option('tcm_webhook_secret', '');
        $header_secret = $request->get_header('X-Telegram-Bot-Api-Secret-Token');

        if (empty($secret) || empty($header_secret)) {
            TCM_Logger::error('Webhook verification failed: Missing secret token');
            return false;
        }

        if (!hash_equals($secret, $header_secret)) {
            TCM_Logger::error('Webhook verification failed: Invalid secret token');
            return false;
        }

        return true;
    }

    public function handle_webhook(WP_REST_Request $request): WP_REST_Response {
        $body = $request->get_json_params();

        do_action('tcm_webhook_received', $body);

        if (isset($body['callback_query'])) {
            return $this->handle_callback_query($body['callback_query']);
        }

        return new WP_REST_Response(['ok' => true], 200);
    }

    private function handle_callback_query(array $callback): WP_REST_Response {
        $callback_id = $callback['id'];
        $data = $callback['data'] ?? '';
        $moderator_id = (string) $callback['from']['id'];
        $chat_id = (string) $callback['message']['chat']['id'];
        $message_id = (string) $callback['message']['message_id'];

        $moderators = get_option('tcm_moderators', []);
        if (!in_array($moderator_id, $moderators)) {
            $this->answer_callback('You are not authorized to perform this action', $callback_id);
            return new WP_REST_Response(['ok' => true], 200);
        }

        $parts = explode(':', $data, 2);
        $action = $parts[0] ?? '';
        $payload = $parts[1] ?? '';

        if (strpos($action, 'batch_') === 0) {
            return $this->handle_batch_action($action, $payload, $callback_id, $chat_id, $message_id, $moderator_id);
        }

        $comment_id = (int) $payload;
        $handler = new TCM_Comment_Handler();
        $result = $handler->process_action($action, $comment_id, $moderator_id);

        $this->answer_callback($result['message'], $callback_id);

        if ($result['success']) {
            $this->update_message_after_action($chat_id, $message_id, $action, $comment_id, $moderator_id);
        }

        return new WP_REST_Response(['ok' => true], 200);
    }

    private function handle_batch_action(
        string $action,
        string $payload,
        string $callback_id,
        string $chat_id,
        string $message_id,
        string $moderator_id
    ): WP_REST_Response {
        $comment_ids = array_map('intval', explode(',', $payload));
        $real_action = str_replace('batch_', '', $action);

        if ($real_action === 'detail') {
            $handler = new TCM_Comment_Handler();
            foreach ($comment_ids as $cid) {
                $handler->send_to_telegram($cid);
            }
            $this->answer_callback('Detailed notifications sent', $callback_id);
            return new WP_REST_Response(['ok' => true], 200);
        }

        $handler = new TCM_Comment_Handler();
        $success_count = 0;

        foreach ($comment_ids as $cid) {
            $result = $handler->process_action($real_action, $cid, $moderator_id);
            if ($result['success']) {
                $success_count++;
            }
        }

        $total = count($comment_ids);

        $action_text = '';
        switch ($real_action) {
            case 'approve':
                $action_text = 'approved';
                break;
            case 'reject':
                $action_text = 'deleted';
                break;
            case 'spam':
                $action_text = 'marked as spam';
                break;
            default:
                $action_text = 'processed';
                break;
        }

        $this->answer_callback("{$success_count}/{$total} comments {$action_text}", $callback_id);

        $emoji = '';
        switch ($real_action) {
            case 'approve':
                $emoji = '✅';
                break;
            case 'reject':
                $emoji = '❌';
                break;
            case 'spam':
                $emoji = '🚫';
                break;
            default:
                $emoji = '✔️';
                break;
        }

        $api = new TCM_Telegram_API();
        $api->edit_message(
            $chat_id,
            $message_id,
            "{$emoji} <b>Batch operation completed</b>\n\n{$success_count}/{$total} comments {$action_text}.\n\n👤 Processed by: Moderator #{$moderator_id}"
        );

        return new WP_REST_Response(['ok' => true], 200);
    }

    private function update_message_after_action(
        string $chat_id,
        string $message_id,
        string $action,
        int $comment_id,
        string $moderator_id
    ): void {
        $emoji = '';
        switch ($action) {
            case 'approve':
                $emoji = '✅';
                break;
            case 'reject':
                $emoji = '❌';
                break;
            case 'spam':
                $emoji = '🚫';
                break;
            default:
                $emoji = '✔️';
                break;
        }

        $action_text = '';
        switch ($action) {
            case 'approve':
                $action_text = 'Approved';
                break;
            case 'reject':
                $action_text = 'Deleted';
                break;
            case 'spam':
                $action_text = 'Marked as spam';
                break;
            default:
                $action_text = 'Processed';
                break;
        }

        $api = new TCM_Telegram_API();
        $api->edit_message(
            $chat_id,
            $message_id,
            "{$emoji} <b>{$action_text}</b>\n\n🆔 Comment ID: {$comment_id}\n👤 Processed by: Moderator #{$moderator_id}\n📅 " . current_time('d.m.Y H:i')
        );
    }

    private function answer_callback(string $text, string $callback_id): void {
        $api = new TCM_Telegram_API();
        $api->answer_callback_query($callback_id, $text);
    }
}
