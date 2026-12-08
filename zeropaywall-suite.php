<?php
/**
 * Plugin Name: ZeroPaywall Suite
 * Plugin URI:  https://github.com/msrnayeem/zeropaywall-suite
 * Description: 100% Free modular WordPress toolkit: Core Web Vitals & Script Manager, Elementor Essentials (Custom CSS, Sticky, Display Conditions, Header/Footer), Cloudflare R2 Media Offloader, Smart Internal Linker, and BYOK AI Copilot. Zero upsells, zero bloat.
 * Version:     1.0.0
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * Author:      Md Shahidur Rahman Nayeem
 * Author URI:  https://nayeem-portfolio.pages.dev
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: zeropaywall-suite
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ZPW_VERSION', '1.0.0');
define('ZPW_PATH', plugin_dir_path(__FILE__));
define('ZPW_URL', plugin_dir_url(__FILE__));
define('ZPW_OPTION_KEY', 'zpw_settings');

/**
 * Default settings for all 5 modules.
 */
function zpw_get_default_settings(): array {
    return [
        'modules' => [
            'speed_cwv'         => 1,
            'elementor_unlocks' => 1,
            'r2_offloader'      => 0,
            'internal_linker'   => 1,
            'byok_ai'           => 1,
        ],
        'speed' => [
            'disable_emojis'     => 1,
            'disable_embeds'     => 1,
            'disable_xmlrpc'     => 1,
            'disable_dashicons'  => 1,
            'clean_head'         => 1,
            'heartbeat_control'  => '60',
            'lcp_preload'        => 1,
            'fix_cls_dimensions' => 1,
            'auto_webp'          => 1,
            'delay_js_enabled'   => 0,
            'delay_js_keywords'  => "gtag\nanalytics\nfbq\ntawk\ncrisp",
        ],
        'elementor' => [
            'custom_css'         => 1,
            'sticky_element'     => 1,
            'display_conditions' => 1,
            'header_template_id' => 0,
            'footer_template_id' => 0,
        ],
        'r2' => [
            'account_id'    => '',
            'access_key'    => '',
            'secret_key'    => '',
            'bucket'        => '',
            'public_url'    => '',
            'delete_local'  => 0,
        ],
        'ai' => [
            'provider' => 'gemini',
            'api_key'  => '',
            'model'    => 'gemini-2.5-flash',
        ],
    ];
}

/**
 * Get merged plugin settings.
 */
function zpw_get_settings(): array {
    $saved    = get_option(ZPW_OPTION_KEY, []);
    $defaults = zpw_get_default_settings();
    if (!is_array($saved)) {
        return $defaults;
    }
    foreach ($defaults as $section => $values) {
        if (!isset($saved[$section]) || !is_array($saved[$section])) {
            $saved[$section] = $values;
        } else {
            $saved[$section] = array_merge($values, $saved[$section]);
        }
    }
    return $saved;
}

/**
 * Check if a module is enabled.
 */
function zpw_module_enabled(string $module): bool {
    $settings = zpw_get_settings();
    return !empty($settings['modules'][$module]);
}

// Always load Admin UI
require_once ZPW_PATH . 'includes/class-admin-ui.php';

// Conditionally load only enabled modules (disabled modules = 0 overhead)
add_action('plugins_loaded', function () {
    new ZPW_Admin_UI();

    if (zpw_module_enabled('speed_cwv')) {
        require_once ZPW_PATH . 'modules/class-speed-cwv.php';
        new ZPW_Speed_CWV();
    }

    if (zpw_module_enabled('elementor_unlocks')) {
        require_once ZPW_PATH . 'modules/class-elementor-unlocks.php';
        new ZPW_Elementor_Unlocks();
    }

    if (zpw_module_enabled('r2_offloader')) {
        require_once ZPW_PATH . 'modules/class-r2-offloader.php';
        new ZPW_R2_Offloader();
    }

    if (zpw_module_enabled('internal_linker')) {
        require_once ZPW_PATH . 'modules/class-internal-linker.php';
        new ZPW_Internal_Linker();
    }

    if (zpw_module_enabled('byok_ai')) {
        require_once ZPW_PATH . 'modules/class-byok-ai.php';
        new ZPW_BYOK_AI();
    }
}, 20);

register_activation_hook(__FILE__, function () {
    if (get_option(ZPW_OPTION_KEY) === false) {
        add_option(ZPW_OPTION_KEY, zpw_get_default_settings());
    }
    flush_rewrite_rules();
});
