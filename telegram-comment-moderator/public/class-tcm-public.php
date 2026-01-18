<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Public {
    private $version;

    public function __construct($version) {
        $this->version = $version;
    }

    public function enqueue_styles() {
        wp_enqueue_style(
            'tcm-public',
            TCM_PLUGIN_URL . 'assets/tcm-public.css',
            [],
            $this->version,
            'all'
        );
    }

    public function enqueue_scripts() {
        wp_enqueue_script(
            'tcm-public',
            TCM_PLUGIN_URL . 'assets/js/tcm-public.js',
            ['jquery'],
            $this->version,
            false
        );
    }
}
