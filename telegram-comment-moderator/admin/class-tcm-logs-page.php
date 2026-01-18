<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Logs_Page {
    public function add_logs_menu() {
        add_options_page(
            'TCM Logs',
            'TCM Logs',
            'manage_options',
            'tcm-logs',
            [$this, 'render_logs_page']
        );
    }

    public function render_logs_page() {
        $page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 20;

        $filters = [];

        if (isset($_GET['action']) && !empty($_GET['action'])) {
            $filters['action'] = sanitize_text_field($_GET['action']);
        }

        if (isset($_GET['comment_id']) && !empty($_GET['comment_id'])) {
            $filters['comment_id'] = intval($_GET['comment_id']);
        }

        if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
            $filters['date_from'] = sanitize_text_field($_GET['date_from']);
        }

        if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
            $filters['date_to'] = sanitize_text_field($_GET['date_to']);
        }

        $logs = TCM_Logger::get_logs($page, $per_page, $filters);

        include TCM_PLUGIN_DIR . 'admin/partials/logs-page.php';
    }

    public function export_logs() {
        check_admin_referer('tcm_export_logs');

        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions.');
        }

        $filters = [];

        if (isset($_POST['action_filter']) && !empty($_POST['action_filter'])) {
            $filters['action'] = sanitize_text_field($_POST['action_filter']);
        }

        if (isset($_POST['date_from']) && !empty($_POST['date_from'])) {
            $filters['date_from'] = sanitize_text_field($_POST['date_from']);
        }

        if (isset($_POST['date_to']) && !empty($_POST['date_to'])) {
            $filters['date_to'] = sanitize_text_field($_POST['date_to']);
        }

        $csv = TCM_Logger::export_csv($filters);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=tcm-logs-' . date('Y-m-d') . '.csv');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $csv;
        exit;
    }
}
