<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Queue {
    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'tcm_queue';
    }

    public function add(int $comment_id, string $comment_type = 'comment', int $priority = 10): bool {
        global $wpdb;

        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$this->table_name} WHERE comment_id = %d AND comment_type = %s AND status = 'pending'",
            $comment_id,
            $comment_type
        ));

        if ($exists) {
            return false;
        }

        $scheduled_at = current_time('mysql');

        if (get_option('tcm_batch_enabled', true)) {
            $interval = (int) get_option('tcm_batch_interval', 60);
            $scheduled_at = gmdate('Y-m-d H:i:s', time() + $interval);
        }

        $result = $wpdb->insert($this->table_name, [
            'comment_id'   => $comment_id,
            'comment_type' => $comment_type,
            'priority'     => $priority,
            'status'       => 'pending',
            'scheduled_at' => $scheduled_at,
            'created_at'   => current_time('mysql')
        ]);

        if ($result) {
            TCM_Logger::log($comment_id, 'queued', null, null, $comment_type);
            do_action('tcm_comment_queued', $comment_id, $comment_type);
        }

        return $result !== false;
    }

    public function process(): void {
        global $wpdb;

        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->table_name}
             WHERE status = 'pending'
             AND scheduled_at <= %s
             ORDER BY priority ASC, created_at ASC
             LIMIT 20",
            current_time('mysql')
        ));

        if (empty($items)) {
            return;
        }

        $batch_enabled = get_option('tcm_batch_enabled', true);
        $batch_threshold = (int) get_option('tcm_batch_threshold', 5);

        if ($batch_enabled && count($items) >= $batch_threshold) {
            $this->send_batch($items);
        } else {
            foreach ($items as $item) {
                $this->send_single($item);
            }
        }
    }

    private function send_single(object $item): void {
        global $wpdb;

        $wpdb->update(
            $this->table_name,
            ['status' => 'processing', 'attempts' => $item->attempts + 1],
            ['id' => $item->id]
        );

        $handler = new TCM_Comment_Handler();
        $result = $handler->send_to_telegram($item->comment_id, $item->comment_type);

        if ($result['success']) {
            $wpdb->update(
                $this->table_name,
                ['status' => 'sent', 'processed_at' => current_time('mysql')],
                ['id' => $item->id]
            );
        } else {
            $new_status = ($item->attempts + 1 >= $item->max_attempts) ? 'failed' : 'pending';
            $wpdb->update(
                $this->table_name,
                [
                    'status'        => $new_status,
                    'error_message' => $result['error'],
                    'scheduled_at'  => gmdate('Y-m-d H:i:s', time() + 300)
                ],
                ['id' => $item->id]
            );
        }
    }

    private function send_batch(array $items): void {
        global $wpdb;

        $comment_ids = array_column($items, 'comment_id');
        $handler = new TCM_Comment_Handler();
        $result = $handler->send_batch_to_telegram($comment_ids);

        $new_status = $result['success'] ? 'batched' : 'failed';
        $ids = array_column($items, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        $wpdb->query($wpdb->prepare(
            "UPDATE {$this->table_name}
             SET status = %s, processed_at = %s
             WHERE id IN ($placeholders)",
            array_merge([$new_status, current_time('mysql')], $ids)
        ));

        if ($result['success']) {
            foreach ($items as $item) {
                TCM_Logger::log($item->comment_id, 'batch_sent', $result['message_id'] ?? null, null, $item->comment_type);
            }
        }
    }

    public function cleanup(): void {
        global $wpdb;

        $wpdb->query(
            "DELETE FROM {$this->table_name}
             WHERE status IN ('sent', 'batched', 'failed')
             AND processed_at < DATE_SUB(NOW(), INTERVAL 7 DAY)"
        );
    }
}
