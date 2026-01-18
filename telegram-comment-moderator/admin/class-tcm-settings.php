<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Settings {
    public function add_admin_menu() {
        add_options_page(
            'Telegram Comment Moderator',
            'Telegram Comment Moderator',
            'manage_options',
            'tcm-settings',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings() {
        register_setting('tcm_settings', 'tcm_bot_token', [$this, 'sanitize_bot_token']);
        register_setting('tcm_settings', 'tcm_bot_token_iv');
        register_setting('tcm_settings', 'tcm_moderators', [$this, 'sanitize_moderators']);
        register_setting('tcm_settings', 'tcm_notifications');
        register_setting('tcm_settings', 'tcm_log_retention_days');
        register_setting('tcm_settings', 'tcm_batch_enabled');
        register_setting('tcm_settings', 'tcm_batch_threshold');
        register_setting('tcm_settings', 'tcm_batch_interval');

        add_settings_section(
            'tcm_bot_section',
            'Telegram Bot Settings',
            [$this, 'render_bot_section'],
            'tcm-settings'
        );

        add_settings_field(
            'tcm_bot_token',
            'Bot Token',
            [$this, 'render_bot_token_field'],
            'tcm-settings',
            'tcm_bot_section'
        );

        add_settings_field(
            'tcm_webhook_url',
            'Webhook URL',
            [$this, 'render_webhook_url_field'],
            'tcm-settings',
            'tcm_bot_section'
        );

        add_settings_section(
            'tcm_moderators_section',
            'Moderators',
            [$this, 'render_moderators_section'],
            'tcm-settings'
        );

        add_settings_field(
            'tcm_moderators',
            'Moderator Chat IDs',
            [$this, 'render_moderators_field'],
            'tcm-settings',
            'tcm_moderators_section'
        );

        add_settings_section(
            'tcm_notifications_section',
            'Notification Settings',
            [$this, 'render_notifications_section'],
            'tcm-settings'
        );

        add_settings_field(
            'tcm_notifications',
            'Notification Types',
            [$this, 'render_notifications_field'],
            'tcm-settings',
            'tcm_notifications_section'
        );

        add_settings_section(
            'tcm_batch_section',
            'Batch Settings',
            [$this, 'render_batch_section'],
            'tcm-settings'
        );

        add_settings_field(
            'tcm_batch_settings',
            'Batch Processing',
            [$this, 'render_batch_settings_field'],
            'tcm-settings',
            'tcm_batch_section'
        );

        add_settings_section(
            'tcm_logs_section',
            'Log Settings',
            [$this, 'render_logs_section'],
            'tcm-settings'
        );

        add_settings_field(
            'tcm_log_retention',
            'Log Retention',
            [$this, 'render_log_retention_field'],
            'tcm-settings',
            'tcm_logs_section'
        );
    }

    public function render_settings_page() {
        if (isset($_POST['tcm_test_connection'])) {
            $this->test_connection();
        }

        if (isset($_POST['tcm_set_webhook'])) {
            $this->set_webhook();
        }

        include TCM_PLUGIN_DIR . 'admin/partials/settings-page.php';
    }

    private function test_connection() {
        check_admin_referer('tcm_settings');
        $token = $this->sanitize_bot_token($_POST['tcm_bot_token'] ?? '');

        if (empty($token)) {
            wp_die('Please enter a bot token.');
        }

        $encrypted = TCM_Encryption::encrypt($token);
        update_option('tcm_bot_token', $encrypted['data']);
        update_option('tcm_bot_token_iv', $encrypted['iv']);

        $api = new TCM_Telegram_API();
        $result = $api->get_me();

        if ($result['ok']) {
            echo '<div class="notice notice-success is-dismissible"><p><strong>Success!</strong> Bot connection established: ' . esc_html($result['result']['first_name']) . ' (@' . esc_html($result['result']['username']) . ')</p></div>';
        } else {
            echo '<div class="notice notice-error is-dismissible"><p><strong>Error!</strong> Bot token is invalid or API connection failed.</p></div>';
        }
    }

    private function set_webhook() {
        check_admin_referer('tcm_settings');
        $secret = get_option('tcm_webhook_secret', '');
        $webhook_url = rest_url('tcm/v1/webhook');

        $api = new TCM_Telegram_API();
        $result = $api->set_webhook($webhook_url, $secret);

        if ($result['ok']) {
            echo '<div class="notice notice-success is-dismissible"><p><strong>Success!</strong> Webhook configured.</p></div>';
        } else {
            echo '<div class="notice notice-error is-dismissible"><p><strong>Error!</strong> Failed to configure webhook: ' . esc_html($result['description'] ?? 'Unknown error') . '</p></div>';
        }
    }

    public function ajax_test_connection() {
        check_ajax_referer('tcm_admin_nonce', 'nonce');

        $token = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';

        if (empty($token)) {
            wp_send_json_error(['message' => 'Bot token required']);
        }

        $encrypted = TCM_Encryption::encrypt($token);
        update_option('tcm_bot_token', $encrypted['data']);
        update_option('tcm_bot_token_iv', $encrypted['iv']);

        $api = new TCM_Telegram_API();
        $result = $api->get_me();

        if ($result['ok']) {
            wp_send_json_success([
                'message' => 'Bot connection successful',
                'bot_name' => $result['result']['first_name'],
                'bot_username' => $result['result']['username']
            ]);
        } else {
            wp_send_json_error(['message' => 'Bot token is invalid']);
        }
    }

    private function sanitize_bot_token($token) {
        return sanitize_text_field($token);
    }

    private function sanitize_moderators($moderators) {
        if (!is_array($moderators)) {
            return [];
        }
        return array_map('sanitize_text_field', $moderators);
    }

    public function render_bot_section() {
        echo '<p>Enter the token from @BotFather to connect your Telegram bot.</p>';
    }

    public function render_bot_token_field() {
        $token = '';
        $encrypted = get_option('tcm_bot_token', '');
        $iv = get_option('tcm_bot_token_iv', '');

        if (!empty($encrypted) && !empty($iv)) {
            $token = '***SAVED***';
        }

        echo '<input type="password" id="tcm_bot_token" name="tcm_bot_token" value="' . esc_attr($token) . '" class="regular-text" />';
        echo '<button type="button" id="tcm_toggle_token" class="button">Show</button>';
        echo '<button type="submit" name="tcm_test_connection" class="button button-primary" value="1">Test Connection</button>';
        echo '<p class="description">Contact <a href="https://t.me/BotFather" target="_blank">@BotFather</a> to create a new bot.</p>';
    }

    public function render_webhook_url_field() {
        $webhook_url = rest_url('tcm/v1/webhook');
        echo '<input type="text" value="' . esc_url($webhook_url) . '" class="regular-text" readonly />';
        echo '<button type="submit" name="tcm_set_webhook" class="button" value="1">Set Webhook</button>';
        echo '<p class="description">Use this URL to configure your bot\'s webhook.</p>';
    }

    public function render_moderators_section() {
        echo '<p>Specify which users can moderate comments. Add each moderator\'s Telegram Chat ID.</p>';
    }

    public function render_moderators_field() {
        $moderators = get_option('tcm_moderators', []);
        echo '<div id="tcm_moderators_list">';
        if (!empty($moderators)) {
            foreach ($moderators as $index => $moderator) {
                echo '<div class="moderator-item"><input type="text" name="tcm_moderators[]" value="' . esc_attr($moderator) . '" class="regular-text" /> <button type="button" class="button remove-moderator">Remove</button></div>';
            }
        }
        echo '</div>';
        echo '<button type="button" id="tcm_add_moderator" class="button">Add Moderator</button>';
        echo '<p class="description">You can find your Chat ID using the <a href="https://t.me/userinfobot" target="_blank">@userinfobot</a> bot.</p>';
    }

    public function render_notifications_section() {
        echo '<p>Choose which types of comments should trigger notifications.</p>';
    }

    public function render_notifications_field() {
        $notifications = get_option('tcm_notifications', [
            'pending'  => true,
            'spam'     => true,
            'approved' => false
        ]);
        echo '<label><input type="checkbox" name="tcm_notifications[pending]" value="1" ' . checked($notifications['pending'] ?? false, true, false) . ' /> Pending comments</label><br>';
        echo '<label><input type="checkbox" name="tcm_notifications[spam]" value="1" ' . checked($notifications['spam'] ?? false, true, false) . ' /> Spam marked comments</label><br>';
        echo '<label><input type="checkbox" name="tcm_notifications[approved]" value="1" ' . checked($notifications['approved'] ?? false, true, false) . ' /> Auto-approved comments</label>';
    }

    public function render_batch_section() {
        echo '<p>Configure batch processing for high comment volume.</p>';
    }

    public function render_batch_settings_field() {
        $batch_enabled = get_option('tcm_batch_enabled', true);
        $batch_threshold = get_option('tcm_batch_threshold', 5);
        $batch_interval = get_option('tcm_batch_interval', 60);

        echo '<label><input type="checkbox" name="tcm_batch_enabled" value="1" ' . checked($batch_enabled, true, false) . ' /> Enable batch processing</label><br><br>';
        echo '<label>Threshold: <input type="number" name="tcm_batch_threshold" value="' . esc_attr($batch_threshold) . '" min="1" max="50" class="small-text" /> comments</label><br>';
        echo '<label>Wait time: <input type="number" name="tcm_batch_interval" value="' . esc_attr($batch_interval) . '" min="10" max="600" class="small-text" /> seconds</label>';
    }

    public function render_logs_section() {
        echo '<p>Specify how long logs should be retained.</p>';
    }

    public function render_log_retention_field() {
        $retention = get_option('tcm_log_retention_days', 30);
        echo '<input type="number" name="tcm_log_retention_days" value="' . esc_attr($retention) . '" min="0" class="small-text" /> days (0 = unlimited)';
    }
}
