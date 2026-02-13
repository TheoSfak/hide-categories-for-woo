<?php
/**
 * Hide Categories for Woo
 *
 * Plugin Name: Hide Categories for Woo
 * Plugin URI: https://activeweb.gr/woohide-categories
 * Description: Hide WooCommerce product categories from frontend with advanced control over products and subcategories
 * Version: 1.0.0
 * Author: Theodore Sfakianakis
 * Author URI: https://activeweb.gr
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: hide-categories-for-woo
 * Domain Path: /languages
 * WC requires at least: 8.0
 * WC tested up to: 10.5
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package WooHide_Categories
 * @version 1.0.0
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Increase memory limit if needed
if (function_exists('wp_raise_memory_limit')) {
    wp_raise_memory_limit('admin');
}

// Plugin constants
define('WOOHIDE_VERSION', '1.0.0');
define('WOOHIDE_PLUGIN_FILE', __FILE__);
define('WOOHIDE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WOOHIDE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WOOHIDE_META_KEY', '_woohide_hidden');

// Taxonomy and capability constants
define('WOOHIDE_TAXONOMY', 'product_cat');
define('WOOHIDE_CAPABILITY_MANAGE', 'manage_woocommerce');
define('WOOHIDE_CAPABILITY_TERMS', 'manage_product_terms');

// Query limit constants
define('WOOHIDE_MAX_TERMS_QUERY', 500);
define('WOOHIDE_MAX_CATEGORIES_IN_QUERY', 100);
define('WOOHIDE_MAX_PRODUCTS_QUERY', 1000);

// Option keys
define('WOOHIDE_OPTION_CASCADE', 'woohide_cascade_children');
define('WOOHIDE_OPTION_URL_BEHAVIOR', 'woohide_url_behavior');
define('WOOHIDE_OPTION_PRODUCT_BEHAVIOR', 'woohide_product_behavior');

// Transient keys
define('WOOHIDE_TRANSIENT_HIDDEN_IDS', 'woohide_hidden_category_ids');
define('WOOHIDE_TRANSIENT_EXPIRATION', 12 * HOUR_IN_SECONDS);

/**
 * Check if WooCommerce is active
 *
 * Checks both single site and multisite installations for active WooCommerce.
 * 
 * @since 1.0.0
 * @return bool True if WooCommerce is active, false otherwise
 */
function woohide_is_woocommerce_active() {
    // Check for multisite
    if (is_multisite()) {
        $plugins = get_site_option('active_sitewide_plugins');
        if (isset($plugins['woocommerce/woocommerce.php'])) {
            return true;
        }
    }
    
    // Check for single site
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter
    return in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')));
}

/**
 * Initialize the plugin
 *
 * Loads all plugin classes and initializes functionality after plugins_loaded.
 * Checks for WooCommerce dependency before initialization.
 *
 * @since 1.0.0
 */
function woohide_init() {
    if (!woohide_is_woocommerce_active()) {
        add_action('admin_notices', 'woohide_woocommerce_missing_notice');
        return;
    }
    
    // Initialize components
    require_once WOOHIDE_PLUGIN_DIR . 'includes/class-woohide-term-meta.php';
    require_once WOOHIDE_PLUGIN_DIR . 'includes/class-woohide-admin-columns.php';
    require_once WOOHIDE_PLUGIN_DIR . 'includes/class-woohide-bulk-actions.php';
    require_once WOOHIDE_PLUGIN_DIR . 'includes/class-woohide-frontend.php';
    require_once WOOHIDE_PLUGIN_DIR . 'includes/class-woohide-products.php';
    require_once WOOHIDE_PLUGIN_DIR . 'includes/class-woohide-url-handler.php';
    require_once WOOHIDE_PLUGIN_DIR . 'includes/class-woohide-admin-preview.php';
    require_once WOOHIDE_PLUGIN_DIR . 'includes/class-woohide-settings.php';
    require_once WOOHIDE_PLUGIN_DIR . 'includes/woohide-functions.php';
    
    // Initialize classes
    new WooHide_Term_Meta();
    new WooHide_Admin_Columns();
    new WooHide_Bulk_Actions();
    new WooHide_Frontend();
    new WooHide_Products();
    new WooHide_URL_Handler();
    new WooHide_Admin_Preview();
    new WooHide_Settings();
}
add_action('plugins_loaded', 'woohide_init', 20);

/**
 * Declare compatibility with WooCommerce features
 *
 * Declares support for HPOS (High-Performance Order Storage) and
 * Cart/Checkout Blocks for WooCommerce compatibility.
 *
 * @since 1.0.0
 */
function woohide_declare_compatibility() {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
}
add_action('before_woocommerce_init', 'woohide_declare_compatibility');

/**
 * WooCommerce missing notice
 *
 * Displays admin notice when WooCommerce is not installed/activated.
 *
 * @since 1.0.0
 */
function woohide_woocommerce_missing_notice() {
    ?>
    <div class="notice notice-error">
        <p><?php esc_html_e('Hide Categories for Woo requires WooCommerce to be installed and activated.', 'hide-categories-for-woo'); ?></p>
    </div>
    <?php
}

/**
 * Activation hook
 *
 * Validates WooCommerce dependency and sets default plugin options.
 * Flushes rewrite rules for proper URL handling.
 *
 * @since 1.0.0
 */
function woohide_activate() {
    if (!woohide_is_woocommerce_active()) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(esc_html__('Hide Categories for Woo requires WooCommerce to be installed and activated.', 'hide-categories-for-woo'));
    }
    
    // Set default options with validation
    if (!get_option(WOOHIDE_OPTION_CASCADE)) {
        add_option(WOOHIDE_OPTION_CASCADE, 'yes');
    }
    if (!get_option(WOOHIDE_OPTION_URL_BEHAVIOR)) {
        add_option(WOOHIDE_OPTION_URL_BEHAVIOR, '404');
    }
    if (!get_option(WOOHIDE_OPTION_PRODUCT_BEHAVIOR)) {
        add_option(WOOHIDE_OPTION_PRODUCT_BEHAVIOR, 'exclusive');
    }
    
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'woohide_activate');

/**
 * Deactivation hook
 *
 * Flushes rewrite rules on plugin deactivation.
 *
 * @since 1.0.0
 */
function woohide_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'woohide_deactivate');
