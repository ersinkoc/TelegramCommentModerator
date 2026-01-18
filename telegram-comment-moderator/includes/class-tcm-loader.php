<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Loader {
    protected $actions = [];
    protected $filters = [];

    public function __construct() {
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->define_comment_hooks();
        $this->define_cron_hooks();
        $this->define_rest_hooks();
    }

    private function load_dependencies() {
        require_once TCM_PLUGIN_DIR . 'includes/class-tcm-i18n.php';
        require_once TCM_PLUGIN_DIR . 'includes/class-tcm-encryption.php';
        require_once TCM_PLUGIN_DIR . 'includes/class-tcm-telegram-api.php';
        require_once TCM_PLUGIN_DIR . 'includes/class-tcm-queue.php';
        require_once TCM_PLUGIN_DIR . 'includes/class-tcm-logger.php';
        require_once TCM_PLUGIN_DIR . 'includes/class-tcm-comment-handler.php';
        require_once TCM_PLUGIN_DIR . 'includes/class-tcm-webhook.php';
        require_once TCM_PLUGIN_DIR . 'includes/class-tcm-integrations.php';

        if (is_admin()) {
            require_once TCM_PLUGIN_DIR . 'admin/class-tcm-admin.php';
            require_once TCM_PLUGIN_DIR . 'admin/class-tcm-settings.php';
            require_once TCM_PLUGIN_DIR . 'admin/class-tcm-logs-page.php';
            require_once TCM_PLUGIN_DIR . 'admin/class-tcm-dashboard-widget.php';
        }

        require_once TCM_PLUGIN_DIR . 'public/class-tcm-public.php';
    }

    private function set_locale() {
        $plugin_i18n = new TCM_i18n();
        $this->add_action('plugins_loaded', $plugin_i18n, 'load_plugin_textdomain');
    }

    private function define_admin_hooks() {
        $plugin_admin = new TCM_Admin(TCM_VERSION);
        $plugin_settings = new TCM_Settings();
        $plugin_logs_page = new TCM_Logs_Page();
        $plugin_dashboard_widget = new TCM_Dashboard_Widget();

        $this->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        $this->add_action('admin_menu', $plugin_settings, 'add_admin_menu');
        $this->add_action('admin_init', $plugin_settings, 'register_settings');
        $this->add_action('wp_ajax_tcm_test_connection', $plugin_settings, 'ajax_test_connection');
        $this->add_action('admin_menu', $plugin_logs_page, 'add_logs_menu');
        $this->add_action('wp_dashboard_setup', $plugin_dashboard_widget, 'add_dashboard_widget');
        $this->add_action('admin_post_tcm_export_logs', $plugin_logs_page, 'export_logs');
    }

    private function define_public_hooks() {
        $plugin_public = new TCM_Public(TCM_VERSION);
        $this->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
        $this->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
    }

    private function define_comment_hooks() {
        $comment_handler = new TCM_Comment_Handler();
        $this->add_action('comment_post', $comment_handler, 'on_new_comment', 10, 2);
        $this->add_action('transition_comment_status', $comment_handler, 'on_comment_status_change', 10, 3);
    }

    private function define_cron_hooks() {
        $queue = new TCM_Queue();
        $this->add_action('tcm_process_queue', $queue, 'process');
        $this->add_action('tcm_cleanup_queue', $queue, 'cleanup');
        $this->add_action('tcm_cleanup_logs', [TCM_Logger::class, 'cleanup']);
    }

    private function define_rest_hooks() {
        $webhook = new TCM_Webhook();
        $this->add_action('rest_api_init', $webhook, 'register_routes');
    }

    public function add_action($hook, $component, $callback, $priority = 10, $args = 1) {
        $this->actions = $this->add($this->actions, $hook, $component, $callback, $priority, $args);
    }

    public function add_filter($hook, $component, $callback, $priority = 10, $args = 1) {
        $this->filters = $this->add($this->filters, $hook, $component, $callback, $priority, $args);
    }

    private function add($hooks, $hook, $component, $callback, $priority, $args) {
        $hooks[] = [
            'hook'      => $hook,
            'component' => $component,
            'callback'  => $callback,
            'priority'  => $priority,
            'args'      => $args
        ];
        return $hooks;
    }

    public function run() {
        foreach ($this->filters as $hook) {
            add_filter($hook['hook'], [$hook['component'], $hook['callback']], $hook['priority'], $hook['args']);
        }

        foreach ($this->actions as $hook) {
            add_action($hook['hook'], [$hook['component'], $hook['callback']], $hook['priority'], $hook['args']);
        }
    }
}
