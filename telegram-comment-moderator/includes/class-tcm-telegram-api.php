<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Telegram_API {
    private const API_BASE = 'https://api.telegram.org/bot';
    private $token;

    public function __construct() {
        $this->token = $this->get_decrypted_token();
    }

    public function send_message(string $chat_id, string $text, array $buttons = []): array {
        $params = [
            'chat_id'    => $chat_id,
            'text'       => $text,
            'parse_mode' => 'HTML'
        ];

        if (!empty($buttons)) {
            $params['reply_markup'] = json_encode([
                'inline_keyboard' => $buttons
            ]);
        }

        return $this->request('sendMessage', $params);
    }

    public function edit_message(string $chat_id, string $message_id, string $text): array {
        return $this->request('editMessageText', [
            'chat_id'    => $chat_id,
            'message_id' => $message_id,
            'text'       => $text,
            'parse_mode' => 'HTML'
        ]);
    }

    public function set_webhook(string $url, string $secret_token): array {
        return $this->request('setWebhook', [
            'url'          => $url,
            'secret_token' => $secret_token,
            'allowed_updates' => ['callback_query']
        ]);
    }

    public function delete_webhook(): array {
        return $this->request('deleteWebhook');
    }

    public function get_me(): array {
        return $this->request('getMe');
    }

    public function answer_callback_query(string $callback_id, string $text = ''): array {
        return $this->request('answerCallbackQuery', [
            'callback_query_id' => $callback_id,
            'text'              => $text
        ]);
    }

    private function request(string $method, array $params = []): array {
        if (empty($this->token)) {
            TCM_Logger::error('Telegram bot token not configured');
            return ['ok' => false, 'error' => 'Bot token not configured'];
        }

        $url = self::API_BASE . $this->token . '/' . $method;

        $response = wp_remote_post($url, [
            'timeout' => 30,
            'body'    => $params
        ]);

        if (is_wp_error($response)) {
            TCM_Logger::error('Telegram API Error: ' . $response->get_error_message(), [
                'method' => $method,
                'params' => $params
            ]);
            return ['ok' => false, 'error' => $response->get_error_message()];
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (!$body['ok']) {
            TCM_Logger::error('Telegram API Response Error', [
                'method'   => $method,
                'response' => $body
            ]);
        }

        return $body;
    }

    private function get_decrypted_token(): string {
        $encrypted = get_option('tcm_bot_token', '');
        $iv = get_option('tcm_bot_token_iv', '');

        if (empty($encrypted) || empty($iv)) {
            return '';
        }

        return TCM_Encryption::decrypt($encrypted, $iv);
    }
}
