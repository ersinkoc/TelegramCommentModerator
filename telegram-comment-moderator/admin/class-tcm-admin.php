<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Admin {
    private $version;

    public function __construct($version) {
        $this->version = $version;
    }

    public function enqueue_styles($hook) {
        if (strpos($hook, 'tcm') === false && strpos($hook, 'dashboard') === false) {
            return;
        }

        wp_enqueue_style(
            'tcm-admin',
            TCM_PLUGIN_URL . 'assets/css/css/tcm-admin.css',
            [],
            $this->version,
            'all'
        );
    }

    public function enqueue_scripts($hook) {
        if (strpos($hook, 'tcm') === false && strpos($hook, 'dashboard') === false) {
            return;
        }

        wp_enqueue_script(
            'tcm-admin',
            TCM_PLUGIN_URL . 'assets/js/js/tcm-admin.js',
            ['jquery'],
            $this->version,
            false
        );

        wp_localize_script('tcm-admin', 'tcm_vars', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('tcm_admin_nonce')
        ]);
    }
}
