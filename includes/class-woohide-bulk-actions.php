<?php
/**
 * Bulk Actions Handler Class
 *
 * Adds bulk hide/unhide actions to the product categories admin list table.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class WooHide_Bulk_Actions
 *
 * Provides bulk operations for hiding/unhiding multiple categories at once
 * with proper capability checks and admin notices.
 *
 * @since 1.0.0
 */
class WooHide_Bulk_Actions {
    
    /**
     * Constructor - Initialize bulk action hooks
     *
     * Registers bulk actions and handlers for the product categories list table.
     *
     * @since 1.0.0
     */
    public function __construct() {
        add_filter('bulk_actions-edit-product_cat', [$this, 'add_bulk_actions']);
        add_filter('handle_bulk_actions-edit-product_cat', [$this, 'handle_bulk_actions'], 10, 3);
        add_action('admin_notices', [$this, 'bulk_action_notices']);
    }
    
    /**
     * Add bulk actions
     */
    public function add_bulk_actions($actions) {
        $actions['woohide_hide'] = __('Hide Categories', 'hide-categories-for-woo');
        $actions['woohide_unhide'] = __('Unhide Categories', 'hide-categories-for-woo');
        return $actions;
    }
    
    /**
     * Handle bulk actions
     */
    public function handle_bulk_actions($redirect_to, $action, $term_ids) {
        // Check user capability
        if (!current_user_can(WOOHIDE_CAPABILITY_TERMS)) {
            return $redirect_to;
        }
        
        if ($action === 'woohide_hide') {
            foreach ($term_ids as $term_id) {
                update_term_meta($term_id, WOOHIDE_META_KEY, 'yes');
            }
            woohide_clear_cache();
            $redirect_to = add_query_arg('woohide_hidden', count($term_ids), $redirect_to);
        }
        
        if ($action === 'woohide_unhide') {
            foreach ($term_ids as $term_id) {
                delete_term_meta($term_id, WOOHIDE_META_KEY);
            }
            woohide_clear_cache();
            $redirect_to = add_query_arg('woohide_unhidden', count($term_ids), $redirect_to);
        }
        
        return $redirect_to;
    }
    
    /**
     * Display admin notices after bulk action
     */
    public function bulk_action_notices() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice display only, no data modification
        if (!empty($_REQUEST['woohide_hidden'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice display only, no data modification
            $count = intval($_REQUEST['woohide_hidden']);
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html(sprintf(
                    /* translators: %d: number of categories hidden */
                    _n('%d category hidden.', '%d categories hidden.', $count, 'hide-categories-for-woo'),
                    $count
                ))
            );
        }
        
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice display only, no data modification
        if (!empty($_REQUEST['woohide_unhidden'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice display only, no data modification
            $count = intval($_REQUEST['woohide_unhidden']);
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html(sprintf(
                    /* translators: %d: number of categories unhidden */
                    _n('%d category unhidden.', '%d categories unhidden.', $count, 'hide-categories-for-woo'),
                    $count
                ))
            );
        }
    }
}
