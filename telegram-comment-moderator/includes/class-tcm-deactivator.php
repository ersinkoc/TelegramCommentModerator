<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Deactivator {
    public static function deactivate(): void {
        wp_clear_scheduled_hook('tcm_process_queue');
        wp_clear_scheduled_hook('tcm_cleanup_logs');
        wp_clear_scheduled_hook('tcm_cleanup_queue');

        $api = new TCM_Telegram_API();
        $api->delete_webhook();

        update_option('tcm_pending_uninstall_decision', true);
    }
}
