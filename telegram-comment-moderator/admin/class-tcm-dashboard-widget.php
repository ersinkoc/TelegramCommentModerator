<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Dashboard_Widget {
    public function add_dashboard_widget() {
        if (!current_user_can('manage_options')) {
            return;
        }

        wp_add_dashboard_widget(
            'tcm_dashboard_widget',
            'Telegram Comment Moderator',
            [$this, 'render_widget']
        );
    }

    public function render_widget() {
        global $wpdb;

        $queue_table = $wpdb->prefix . 'tcm_queue';
        $logs_table = $wpdb->prefix . 'tcm_logs';

        $pending_count = $wpdb->get_var("SELECT COUNT(*) FROM {$queue_table} WHERE status = 'pending'");
        $today_logs = $wpdb->get_var("SELECT COUNT(*) FROM {$logs_table} WHERE DATE(created_at) = CURDATE()");
        $sent_today = $wpdb->get_var("SELECT COUNT(*) FROM {$logs_table} WHERE action = 'sent' AND DATE(created_at) = CURDATE()");
        $approved_today = $wpdb->get_var("SELECT COUNT(*) FROM {$logs_table} WHERE action = 'approved' AND DATE(created_at) = CURDATE()");
        $rejected_today = $wpdb->get_var("SELECT COUNT(*) FROM {$logs_table} WHERE action = 'rejected' AND DATE(created_at) = CURDATE()");

        $bot_token = get_option('tcm_bot_token', '');
        $webhook_secret = get_option('tcm_webhook_secret', '');
        $moderators = get_option('tcm_moderators', []);

        $is_configured = !empty($bot_token) && !empty($webhook_secret) && !empty($moderators);

        include TCM_PLUGIN_DIR . 'admin/partials/dashboard-widget.php';
    }
}
