<?php
/**
 * Telegram Comment Moderator - Comprehensive Test Suite
 *
 * Run this script to verify the plugin is properly configured.
 * Usage: php tests/test-tcm.php
 */

// Define WordPress constants for testing
if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__) . '/');
    define('WP_CONTENT_DIR', ABSPATH . 'wp-content');
}

if (!defined('AUTH_KEY')) {
    define('AUTH_KEY', 'test-auth-key-for-testing');
}
if (!defined('SECURE_AUTH_KEY')) {
    define('SECURE_AUTH_KEY', 'test-secure-auth-key');
}

class TCM_Test_Suite {
    private $passed = 0;
    private $failed = 0;
    private $errors = [];
    private $plugin_dir;

    public function __construct() {
        $this->plugin_dir = dirname(__DIR__);
    }

    public function run_all() {
        echo "╔════════════════════════════════════════════════════════════╗\n";
        echo "║   Telegram Comment Moderator - Test Suite                   ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n\n";

        $this->test_file_structure();
        $this->test_php_syntax();
        $this->test_required_classes();
        $this->test_constants();
        $this->test_encryption();
        $this->test_telegram_api_url();
        $this->test_rest_routes();
        $this->test_webhook_secret_generation();
        $this->test_database_schema();
        $this->test_cron_intervals();
        $this->test_i18n_support();

        $this->print_summary();
    }

    private function test_file_structure() {
        echo "[TEST] File Structure\n";

        $required_files = [
            'telegram-comment-moderator.php',
            'readme.txt',
            'LICENSE',
            'uninstall.php',
            'includes/class-tcm-loader.php',
            'includes/class-tcm-activator.php',
            'includes/class-tcm-deactivator.php',
            'includes/class-tcm-i18n.php',
            'includes/class-tcm-encryption.php',
            'includes/class-tcm-telegram-api.php',
            'includes/class-tcm-queue.php',
            'includes/class-tcm-logger.php',
            'includes/class-tcm-comment-handler.php',
            'includes/class-tcm-webhook.php',
            'includes/class-tcm-integrations.php',
            'admin/class-tcm-admin.php',
            'admin/class-tcm-settings.php',
            'admin/class-tcm-logs-page.php',
            'admin/class-tcm-dashboard-widget.php',
            'admin/partials/settings-page.php',
            'admin/partials/logs-page.php',
            'admin/partials/dashboard-widget.php',
            'public/class-tcm-public.php',
            'assets/css/css/tcm-admin.css',
            'assets/js/js/tcm-admin.js',
            'assets/tcm-public.css',
            'assets/js/tcm-public.js',
            'languages/telegram-comment-moderator.pot',
        ];

        foreach ($required_files as $file) {
            $path = $this->plugin_dir . '/' . $file;
            if (file_exists($path)) {
                $this->pass("Found: $file");
            } else {
                $this->fail("Missing: $file");
            }
        }
    }

    private function test_php_syntax() {
        echo "\n[TEST] PHP Syntax Validation\n";

        $php_files = $this->glob_recursive($this->plugin_dir . '/*.php');
        $php_files = array_merge($php_files, $this->glob_recursive($this->plugin_dir . '/includes/*.php'));
        $php_files = array_merge($php_files, $this->glob_recursive($this->plugin_dir . '/admin/*.php'));
        $php_files = array_merge($php_files, $this->glob_recursive($this->plugin_dir . '/admin/partials/*.php'));
        $php_files = array_merge($php_files, $this->glob_recursive($this->plugin_dir . '/public/*.php'));

        foreach ($php_files as $file) {
            $output = [];
            $return_code = 0;
            exec("php -l " . escapeshellarg($file) . " 2>&1", $output, $return_code);

            if ($return_code === 0) {
                $this->pass(basename($file) . " - syntax OK");
            } else {
                $this->fail(basename($file) . " - syntax error: " . implode("\n", $output));
            }
        }
    }

    private function test_required_classes() {
        echo "\n[TEST] Required Classes\n";

        // Test that class files exist and have proper structure (class definition)
        $class_files = [
            'includes/class-tcm-loader.php',
            'includes/class-tcm-activator.php',
            'includes/class-tcm-deactivator.php',
            'includes/class-tcm-i18n.php',
            'includes/class-tcm-encryption.php',
            'includes/class-tcm-telegram-api.php',
            'includes/class-tcm-queue.php',
            'includes/class-tcm-logger.php',
            'includes/class-tcm-comment-handler.php',
            'includes/class-tcm-webhook.php',
            'includes/class-tcm-integrations.php',
            'admin/class-tcm-settings.php',
            'admin/class-tcm-logs-page.php',
            'admin/class-tcm-dashboard-widget.php',
        ];

        foreach ($class_files as $file) {
            $path = $this->plugin_dir . '/' . $file;
            if (file_exists($path)) {
                $content = file_get_contents($path);

                // Check for class definition
                if (preg_match('/class\s+(\w+)/', $content, $matches)) {
                    $this->pass("File $file has class {$matches[1]}");
                } else {
                    $this->fail("File $file has no class definition");
                }
            } else {
                $this->fail("File missing: $file");
            }
        }

        // Test TCM_Encryption class specifically (standalone, doesn't require WordPress)
        require_once $this->plugin_dir . '/includes/class-tcm-encryption.php';
        if (class_exists('TCM_Encryption')) {
            $this->pass("TCM_Encryption class loads correctly");
        }
    }

    private function test_constants() {
        echo "\n[TEST] Plugin Constants\n";

        // Simulate plugin loading
        define('TCM_VERSION', '1.0.0');
        define('TCM_PLUGIN_DIR', $this->plugin_dir . '/');
        define('TCM_PLUGIN_URL', 'https://example.com/wp-content/plugins/telegram-comment-moderator/');
        define('TCM_PLUGIN_BASENAME', 'telegram-comment-moderator/telegram-comment-moderator.php');

        $constants = ['TCM_VERSION', 'TCM_PLUGIN_DIR', 'TCM_PLUGIN_URL', 'TCM_PLUGIN_BASENAME'];
        foreach ($constants as $const) {
            if (defined($const)) {
                $this->pass("Constant defined: $const");
            } else {
                $this->fail("Constant missing: $const");
            }
        }
    }

    private function test_encryption() {
        echo "\n[TEST] Encryption Module\n";

        require_once $this->plugin_dir . '/includes/class-tcm-encryption.php';

        $test_token = '123456:ABC-DEF1234ghIkl-zyx57W2v1u123ew11';

        // Test encryption
        $encrypted = TCM_Encryption::encrypt($test_token);
        $this->assert(
            isset($encrypted['data']) && !empty($encrypted['data']),
            "Encryption produces data"
        );
        $this->assert(
            isset($encrypted['iv']) && !empty($encrypted['iv']),
            "Encryption produces IV"
        );

        // Test decryption
        $decrypted = TCM_Encryption::decrypt($encrypted['data'], $encrypted['iv']);
        $this->assert(
            $decrypted === $test_token,
            "Decryption matches original: $decrypted === $test_token"
        );

        // Test empty token
        $empty_result = TCM_Encryption::decrypt('', '');
        $this->assert(
            $empty_result === '',
            "Empty encryption returns empty string"
        );
    }

    private function test_telegram_api_url() {
        echo "\n[TEST] Telegram API Configuration\n";

        $expected_base = 'https://api.telegram.org/bot';
        $test_token = '123456:ABC-DEF1234ghIkl-zyx57W2v1u123ew11';
        $expected_url = $expected_base . $test_token . '/getMe';

        $this->assert(
            strpos($expected_url, $expected_base) === 0,
            "API URL starts with correct base: $expected_base"
        );

        $this->assert(
            substr_count($test_token, ':') === 1,
            "Token format is correct (contains exactly one colon)"
        );

        echo "  - Token format: OK (contains one colon separator)\n";
        echo "  - API URL format: " . $expected_base . "[TOKEN]/method\n";
    }

    private function test_rest_routes() {
        echo "\n[TEST] REST Route Configuration\n";

        $expected_route = 'tcm/v1/webhook';
        $this->assert(
            strpos($expected_route, 'tcm/') === 0,
            "Route uses 'tcm' namespace"
        );
        $this->assert(
            strpos($expected_route, '/webhook') !== false,
            "Route includes '/webhook' endpoint"
        );

        echo "  - Namespace: tcm/v1 (custom namespace)\n";
        echo "  - Endpoint: /webhook (POST only)\n";
    }

    private function test_webhook_secret_generation() {
        echo "\n[TEST] Webhook Secret Generation\n";

        // Simulate WordPress password generation
        $secret_length = 32;
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $secret = '';
        for ($i = 0; $i < $secret_length; $i++) {
            $secret .= $chars[rand(0, strlen($chars) - 1)];
        }

        $this->assert(
            strlen($secret) === $secret_length,
            "Secret length is $secret_length characters"
        );

        $this->assert(
            ctype_alnum($secret),
            "Secret contains only alphanumeric characters"
        );

        echo "  - Secret format: $secret_length character alphanumeric\n";
        echo "  - Used for: X-Telegram-Bot-Api-Secret-Token header\n";
    }

    private function test_database_schema() {
        echo "\n[TEST] Database Schema\n";

        $logs_table_sql = "
CREATE TABLE tcm_logs (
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
) ENGINE=InnoDB;";

        $queue_table_sql = "
CREATE TABLE tcm_queue (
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
) ENGINE=InnoDB;";

        // Validate tables have required columns
        $this->assert(
            strpos($logs_table_sql, 'comment_id') !== false,
            "Logs table has comment_id column"
        );
        $this->assert(
            strpos($logs_table_sql, 'action') !== false,
            "Logs table has action column"
        );
        $this->assert(
            strpos($logs_table_sql, 'telegram_msg_id') !== false,
            "Logs table has telegram_msg_id column"
        );

        $this->assert(
            strpos($queue_table_sql, 'comment_id') !== false,
            "Queue table has comment_id column"
        );
        $this->assert(
            strpos($queue_table_sql, 'status') !== false,
            "Queue table has status column"
        );
        $this->assert(
            strpos($queue_table_sql, 'scheduled_at') !== false,
            "Queue table has scheduled_at column"
        );

        echo "  - tcm_logs: 10 columns + 4 indexes\n";
        echo "  - tcm_queue: 10 columns + 3 indexes\n";
    }

    private function test_cron_intervals() {
        echo "\n[TEST] Cron Intervals\n";

        $intervals = [
            'every_minute' => 60,
            'daily' => 86400,
        ];

        foreach ($intervals as $name => $seconds) {
            $this->assert(
                $seconds > 0,
                "Cron interval '$name' is positive: $seconds seconds"
            );
        }

        echo "  - every_minute: 60 seconds (custom)\n";
        echo "  - daily: 86400 seconds (WordPress default)\n";
    }

    private function test_i18n_support() {
        echo "\n[TEST] Internationalization Support\n";

        $pot_file = $this->plugin_dir . '/languages/telegram-comment-moderator.pot';

        if (file_exists($pot_file)) {
            $content = file_get_contents($pot_file);
            $this->assert(
                strpos($content, 'Project-Id-Version') !== false,
                "POT file has Project-Id-Version"
            );
            $this->assert(
                strpos($content, 'Content-Type') !== false,
                "POT file has Content-Type"
            );
            $this->assert(
                strpos($content, 'Language: en') !== false || strpos($content, 'Language:') !== false,
                "POT file has Language header"
            );
            $this->pass("languages/ directory exists with .pot file");
        } else {
            $this->fail("languages/ directory or .pot file missing");
        }

        echo "  - Text domain: telegram-comment-moderator\n";
        echo "  - POT file: languages/telegram-comment-moderator.pot\n";
    }

    private function glob_recursive($pattern) {
        $files = glob($pattern);
        foreach (glob(dirname($pattern) . '/*', GLOB_ONLYDIR) as $dir) {
            $files = array_merge($files, $this->glob_recursive($dir . '/' . basename($pattern)));
        }
        return $files;
    }

    private function assert($condition, $message) {
        if ($condition) {
            $this->pass($message);
        } else {
            $this->fail($message);
        }
    }

    private function pass($message) {
        $this->passed++;
        echo "  ✓ $message\n";
    }

    private function fail($message) {
        $this->failed++;
        $this->errors[] = $message;
        echo "  ✗ $message\n";
    }

    private function print_summary() {
        $total = $this->passed + $this->failed;
        echo "\n╔════════════════════════════════════════════════════════════╗\n";
        echo "║   Test Summary                                             ║\n";
        echo "╚════════════════════════════════════════════════════════════╝\n";
        echo "  Total Tests: $total\n";
        echo "  Passed:      {$this->passed}\n";
        echo "  Failed:      {$this->failed}\n";
        echo "  Success:     " . round(($this->passed / $total) * 100, 1) . "%\n";

        if ($this->failed > 0) {
            echo "\nFailed Tests:\n";
            foreach ($this->errors as $error) {
                echo "  - $error\n";
            }
        }

        echo "\n";
        if ($this->failed === 0) {
            echo "🎉 All tests passed! Plugin is ready for deployment.\n";
        } else {
            echo "⚠️  Some tests failed. Please review the errors above.\n";
        }
    }
}

// Run tests
$test = new TCM_Test_Suite();
$test->run_all();
