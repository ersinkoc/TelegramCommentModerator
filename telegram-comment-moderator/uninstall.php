<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$delete_data = get_option('tcm_delete_data', null);

if ($delete_data === 'all') {
    global $wpdb;

    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}tcm_logs");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}tcm_queue");

    $options = [
        'tcm_bot_token',
        'tcm_bot_token_iv',
        'tcm_webhook_secret',
        'tcm_moderators',
        'tcm_notifications',
        'tcm_log_retention_days',
        'tcm_batch_enabled',
        'tcm_batch_threshold',
        'tcm_batch_interval',
        'tcm_delete_data',
        'tcm_db_version',
        'tcm_pending_uninstall_decision'
    ];

    foreach ($options as $option) {
        delete_option($option);
    }
}
