<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Activator {
    public static function activate(): void {
        self::create_tables();
        self::set_default_options();
        self::schedule_cron();
        flush_rewrite_rules();
    }

    private static function create_tables(): void {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $logs_table = $wpdb->prefix . 'tcm_logs';
        $logs_sql = "CREATE TABLE {$logs_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            comment_id BIGINT UNSIGNED NOT NULL,
            comment_type VARCHAR(50) DEFAULT 'comment',
            telegram_msg_id VARCHAR(100) DEFAULT NULL,
            telegram_chat_id VARCHAR(100) DEFAULT NULL,
            moderator_id VARCHAR(100) DEFAULT NULL,
            action VARCHAR(20) NOT NULL,
            action_data TEXT DEFAULT NULL,
            error_message TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_comment_id (comment_id),
            INDEX idx_action (action),
            INDEX idx_created_at (created_at),
            INDEX idx_moderator (moderator_id)
        ) {$charset_collate};";

        $queue_table = $wpdb->prefix . 'tcm_queue';
        $queue_sql = "CREATE TABLE {$queue_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            comment_id BIGINT UNSIGNED NOT NULL,
            comment_type VARCHAR(50) DEFAULT 'comment',
            priority TINYINT UNSIGNED DEFAULT 10,
            attempts TINYINT UNSIGNED DEFAULT 0,
            max_attempts TINYINT UNSIGNED DEFAULT 3,
            status VARCHAR(20) DEFAULT 'pending',
            scheduled_at DATETIME NOT NULL,
            processed_at DATETIME DEFAULT NULL,
            error_message TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE INDEX idx_comment_unique (comment_id, comment_type),
            INDEX idx_status_scheduled (status, scheduled_at),
            INDEX idx_priority (priority)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($logs_sql);
        dbDelta($queue_sql);

        update_option('tcm_db_version', '1.0.0');
    }

    private static function set_default_options(): void {
        if (!get_option('tcm_webhook_secret')) {
            update_option('tcm_webhook_secret', wp_generate_password(32, false));
        }

        add_option('tcm_moderators', []);
        add_option('tcm_notifications', [
            'pending'  => true,
            'spam'     => true,
            'approved' => false
        ]);
        add_option('tcm_log_retention_days', 30);
        add_option('tcm_batch_enabled', true);
        add_option('tcm_batch_threshold', 5);
        add_option('tcm_batch_interval', 60);
    }

    private static function schedule_cron(): void {
        if (!wp_next_scheduled('tcm_process_queue')) {
            wp_schedule_event(time(), 'every_minute', 'tcm_process_queue');
        }

        if (!wp_next_scheduled('tcm_cleanup_logs')) {
            wp_schedule_event(time(), 'daily', 'tcm_cleanup_logs');
        }

        if (!wp_next_scheduled('tcm_cleanup_queue')) {
            wp_schedule_event(time(), 'daily', 'tcm_cleanup_queue');
        }
    }
}

add_filter('cron_schedules', function($schedules) {
    $schedules['every_minute'] = [
        'interval' => 60,
        'display'  => __('Every Minute', 'telegram-comment-moderator')
    ];
    return $schedules;
});
