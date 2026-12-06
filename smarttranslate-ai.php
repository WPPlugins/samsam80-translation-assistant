<?php
/**
 * Plugin Name: Translation Assistant with OpenAI and WPML
 * Description: Automatically translate WordPress posts with OpenAI and connect translations to WPML.
 * Author: samsam80
 * Version: 1.4.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: samsam80-translation-assistant
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('samsam80_ta_fs')) {
    function samsam80_ta_fs()
    {
        global $samsam80_ta_fs;

        if (!isset($samsam80_ta_fs)) {
            $sdkPath = dirname(__FILE__) . '/vendor/freemius/start.php';

            if (!file_exists($sdkPath)) {
                return null;
            }

            require_once $sdkPath;

            $samsam80_ta_fs = fs_dynamic_init([
                'id'               => '36887',
                'slug'             => 'smarttranslate-ai',
                'premium_slug'     => 'smarttranslate-ai-premium',
                'type'             => 'plugin',
                'public_key'       => 'pk_7259c64920c28547c40ce76fd7c1c',
                'is_premium'       => false,
                'has_addons'       => true,
                'has_paid_plans'   => false,
                'is_org_compliant' => true,
                'menu'             => [
                    'support' => false,
                ],
            ]);
        }

        return $samsam80_ta_fs;
    }
}

samsam80_ta_fs();
do_action('samsam80_ta_fs_loaded');


if (!defined('SAMSAM80_TA_PLUGIN_PATH')) {
    define('SAMSAM80_TA_PLUGIN_PATH', plugin_dir_path(__FILE__));
}

if (!defined('SAMSAM80_TA_PLUGIN_URL')) {
    define('SAMSAM80_TA_PLUGIN_URL', plugin_dir_url(__FILE__));
}

if (!defined('SAMSAM80_TA_VERSION')) {
    define('SAMSAM80_TA_VERSION', '1.4.0');
}

if (!defined('SAMSAM80_TA_IMAGES_URL')) {
    define('SAMSAM80_TA_IMAGES_URL', SAMSAM80_TA_PLUGIN_URL . 'assets/images/');
}



require_once SAMSAM80_TA_PLUGIN_PATH . 'includes/class-diagnostics.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'admin/class-diagnostics.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'admin/class-admin.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'includes/class-openai.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'includes/class-translator.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'includes/class-posts.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'includes/class-cron.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'includes/class-logger.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'includes/class-statistics.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'admin/class-dashboard.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'includes/class-history.php';
require_once SAMSAM80_TA_PLUGIN_PATH . 'admin/class-history.php';

add_action('init', static function (): void {
    // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Register the bundled French catalog for offline and manually installed copies.
    load_plugin_textdomain('samsam80-translation-assistant', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

register_activation_hook(__FILE__, ['SAMSAM80_TA_History', 'createTable']);

new SAMSAM80_TA_Admin();
new SAMSAM80_TA_Dashboard();
new SAMSAM80_TA_Cron();
new SAMSAM80_TA_History_Admin();
