<?php
/**
 * Uninstall cleanup for ZeroPaywall Suite.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('zpw_settings');
