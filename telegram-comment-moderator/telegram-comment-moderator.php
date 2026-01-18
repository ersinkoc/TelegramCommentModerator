<?php

if (!defined('ABSPATH')) {
    exit;
}

define('TCM_VERSION', '1.0.0');
define('TCM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TCM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TCM_PLUGIN_BASENAME', plugin_basename(__FILE__));

register_activation_hook(__FILE__, ['TCM_Activator', 'activate']);
register_deactivation_hook(__FILE__, ['TCM_Deactivator', 'deactivate']);

require_once TCM_PLUGIN_DIR . 'includes/class-tcm-loader.php';
$plugin = new TCM_Loader();
$plugin->run();
