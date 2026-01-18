<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_i18n {
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'telegram-comment-moderator',
            false,
            dirname(TCM_PLUGIN_BASENAME) . '/languages/'
        );
    }
}
