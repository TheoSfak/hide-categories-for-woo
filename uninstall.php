<?php
/**
 * Uninstall Script
 *
 * Cleanup operations when the plugin is deleted (not just deactivated).
 * Removes all plugin options, term meta, and transient caches.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Load plugin constants
if (!defined('WOOHIDE_OPTION_CASCADE')) {
    define('WOOHIDE_OPTION_CASCADE', 'woohide_cascade_children');
    define('WOOHIDE_OPTION_URL_BEHAVIOR', 'woohide_url_behavior');
    define('WOOHIDE_OPTION_PRODUCT_BEHAVIOR', 'woohide_product_behavior');
    define('WOOHIDE_META_KEY', '_woohide_hidden');
    define('WOOHIDE_TRANSIENT_HIDDEN_IDS', 'woohide_hidden_category_ids');
}

// Delete plugin options
delete_option(WOOHIDE_OPTION_CASCADE);
delete_option(WOOHIDE_OPTION_URL_BEHAVIOR);
delete_option(WOOHIDE_OPTION_PRODUCT_BEHAVIOR);

// Delete all term meta
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required for uninstall, no WP functions available
$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->termmeta} WHERE meta_key = %s", WOOHIDE_META_KEY));

// Delete transient caches
delete_transient(WOOHIDE_TRANSIENT_HIDDEN_IDS . '_with_children');
delete_transient(WOOHIDE_TRANSIENT_HIDDEN_IDS . '_without_children');

// Clear any cached data
wp_cache_flush();
