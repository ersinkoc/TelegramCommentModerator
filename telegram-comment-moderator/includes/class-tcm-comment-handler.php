<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Comment_Handler {
    private $telegram_api;
    private $integrations;

    public function __construct() {
        $this->telegram_api = new TCM_Telegram_API();
        $this->integrations = new TCM_Integrations();
    }

    public function on_new_comment(int $comment_id, int|string $approved): void {
        $comment = get_comment($comment_id);
        if (!$comment) {
            return;
        }

        $settings = get_option('tcm_notifications', []);
        $should_notify = false;

        if ($approved === 0 && ($settings['pending'] ?? true)) {
            $should_notify = true;
        } elseif ($approved === 'spam' && ($settings['spam'] ?? true)) {
            $should_notify = true;
        } elseif ($approved === 1 && ($settings['approved'] ?? false)) {
            $should_notify = true;
        }

        $should_notify = apply_filters('tcm_should_send_notification', $should_notify, $comment, $approved);

        if (!$should_notify) {
            return;
        }

        $comment_type = $this->integrations->detect_comment_type($comment);

        $queue = new TCM_Queue();
        $queue->add($comment_id, $comment_type);
    }

    public function on_comment_status_change(string $new_status, string $old_status, WP_Comment $comment): void {
        if ($new_status === $old_status) {
            return;
        }

        if ($new_status === 'approved') {
            $this->on_new_comment($comment->comment_ID, 1);
        } elseif ($new_status === 'spam') {
            $this->on_new_comment($comment->comment_ID, 'spam');
        }
    }

    public function send_to_telegram(int $comment_id, string $comment_type = 'comment'): array {
        $comment = get_comment($comment_id);
        if (!$comment) {
            return ['success' => false, 'error' => 'Comment not found'];
        }

        $message = $this->format_message($comment, $comment_type);
        $buttons = $this->get_action_buttons($comment_id);

        $message = apply_filters('tcm_telegram_message_text', $message, $comment, $comment_type);
        $buttons = apply_filters('tcm_telegram_buttons', $buttons, $comment);

        do_action('tcm_before_send_telegram', $comment, $message);

        $moderators = get_option('tcm_moderators', []);
        $results = [];

        foreach ($moderators as $chat_id) {
            $response = $this->telegram_api->send_message($chat_id, $message, $buttons);

            if ($response['ok']) {
                $message_id = $response['result']['message_id'] ?? null;
                TCM_Logger::log($comment_id, 'sent', $message_id, $chat_id, $comment_type);
                $results[] = ['chat_id' => $chat_id, 'success' => true, 'message_id' => $message_id];
            } else {
                TCM_Logger::log($comment_id, 'error', null, $chat_id, $comment_type, $response['description'] ?? 'Unknown error');
                $results[] = ['chat_id' => $chat_id, 'success' => false, 'error' => $response['description'] ?? 'Unknown error'];
            }
        }

        do_action('tcm_after_send_telegram', $comment, $results);

        $success_count = count(array_filter($results, fn($r) => $r['success']));

        return [
            'success' => $success_count > 0,
            'results' => $results,
            'error'   => $success_count === 0 ? 'Failed to send to any moderator' : null
        ];
    }

    public function send_batch_to_telegram(array $comment_ids): array {
        $count = count($comment_ids);
        $comments = get_comments(['comment__in' => $comment_ids, 'orderby' => 'comment_date']);

        $site_name = get_bloginfo('name');
        $message = "📬 <b>{$count} new comments waiting</b>\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";

        foreach ($comments as $i => $comment) {
            $num = $i + 1;
            $author = esc_html($comment->comment_author);
            $excerpt = mb_substr(wp_strip_all_tags($comment->comment_content), 0, 50);
            $post_title = get_the_title($comment->comment_post_ID);

            $message .= "{$num}. <b>{$author}</b>\n";
            $message .= "   {$excerpt}...\n";
            $message .= "   📝 {$post_title}\n\n";
        }

        $message .= "━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "🌐 {$site_name}";

        $buttons = [
            [
                ['text' => '✅ Approve All', 'callback_data' => 'batch_approve:' . implode(',', $comment_ids)],
                ['text' => '❌ Reject All', 'callback_data' => 'batch_reject:' . implode(',', $comment_ids)]
            ],
            [
                ['text' => '🚫 Mark All as Spam', 'callback_data' => 'batch_spam:' . implode(',', $comment_ids)],
                ['text' => '📋 View Details', 'callback_data' => 'batch_detail:' . implode(',', $comment_ids)]
            ]
        ];

        $moderators = get_option('tcm_moderators', []);
        $success = false;
        $message_id = null;

        foreach ($moderators as $chat_id) {
            $response = $this->telegram_api->send_message($chat_id, $message, $buttons);
            if ($response['ok']) {
                $success = true;
                $message_id = $response['result']['message_id'] ?? null;
            }
        }

        return ['success' => $success, 'message_id' => $message_id];
    }

    private function format_message(WP_Comment $comment, string $comment_type): string {
        $post = get_post($comment->comment_post_ID);
        $post_title = $post ? $post->post_title : 'Unknown Post';
        $post_url = get_permalink($comment->comment_post_ID);

        $author = esc_html($comment->comment_author);
        $email = esc_html($comment->comment_author_email);
        $ip = $comment->comment_author_IP;
        $content = wp_strip_all_tags($comment->comment_content);
        $date = get_comment_date('d.m.Y H:i', $comment);
        $status = wp_get_comment_status($comment);

        $extras = $this->integrations->get_message_extras($comment, $comment_type);

        $status_emoji = '';
        switch ($status) {
            case 'approved':
                $status_emoji = '✅';
                break;
            case 'spam':
                $status_emoji = '🚫';
                break;
            case 'trash':
                $status_emoji = '🗑️';
                break;
            default:
                $status_emoji = '⏳';
                break;
        }

        $message = "💬 <b>New Comment</b> {$status_emoji}\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";

        $message .= "👤 <b>Author:</b> {$author}\n";
        $message .= "📧 <b>Email:</b> {$email}\n";
        $message .= "🌐 <b>IP:</b> {$ip}\n";
        $message .= "📅 <b>Date:</b> {$date}\n\n";

        if (!empty($extras)) {
            $message .= $extras . "\n";
        }

        $message .= "📝 <b>Post:</b> <a href=\"{$post_url}\">{$post_title}</a>\n\n";

        $message .= "💭 <b>Comment:</b>\n";
        $message .= "─────────────────────\n";
        $message .= $content . "\n";
        $message .= "─────────────────────\n\n";

        $message .= "🆔 Comment ID: {$comment->comment_ID}";

        return $message;
    }

    private function get_action_buttons(int $comment_id): array {
        return [
            [
                ['text' => '✅ Approve', 'callback_data' => "approve:{$comment_id}"],
                ['text' => '❌ Reject', 'callback_data' => "reject:{$comment_id}"],
                ['text' => '🚫 Spam', 'callback_data' => "spam:{$comment_id}"]
            ],
            [
                ['text' => '👁️ View', 'url' => admin_url("comment.php?action=editcomment&c={$comment_id}")]
            ]
        ];
    }

    public function process_action(string $action, int $comment_id, string $moderator_id): array {
        $comment = get_comment($comment_id);
        if (!$comment) {
            return ['success' => false, 'message' => 'Comment not found'];
        }

        $result = ['success' => false, 'message' => 'Invalid action'];

        if ($action === 'approve') {
            $result = $this->approve_comment($comment_id, $moderator_id);
        } elseif ($action === 'reject') {
            $result = $this->reject_comment($comment_id, $moderator_id);
        } elseif ($action === 'spam') {
            $result = $this->spam_comment($comment_id, $moderator_id);
        }

        return $result;
    }

    private function approve_comment(int $comment_id, string $moderator_id): array {
        do_action('tcm_before_approve', $comment_id, $moderator_id);

        $result = wp_set_comment_status($comment_id, 'approve');

        if ($result) {
            TCM_Logger::log($comment_id, 'approved', null, null, 'comment', null, $moderator_id);
            do_action('tcm_comment_approved', $comment_id, $moderator_id);
            return ['success' => true, 'message' => '✅ Comment approved'];
        }

        return ['success' => false, 'message' => 'Approval failed'];
    }

    private function reject_comment(int $comment_id, string $moderator_id): array {
        do_action('tcm_before_reject', $comment_id, $moderator_id);

        $result = wp_delete_comment($comment_id, true);

        if ($result) {
            TCM_Logger::log($comment_id, 'rejected', null, null, 'comment', null, $moderator_id);
            do_action('tcm_comment_rejected', $comment_id, $moderator_id);
            return ['success' => true, 'message' => '❌ Comment deleted'];
        }

        return ['success' => false, 'message' => 'Deletion failed'];
    }

    private function spam_comment(int $comment_id, string $moderator_id): array {
        do_action('tcm_before_spam', $comment_id, $moderator_id);

        $result = wp_spam_comment($comment_id);

        if ($result) {
            TCM_Logger::log($comment_id, 'spam', null, null, 'comment', null, $moderator_id);
            do_action('tcm_comment_spammed', $comment_id, $moderator_id);
            return ['success' => true, 'message' => '🚫 Marked as spam'];
        }

        return ['success' => false, 'message' => 'Spam marking failed'];
    }
}
