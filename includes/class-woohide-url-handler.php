<?php
/**
 * URL Handler Class
 *
 * Handles direct URL access to hidden categories with configurable behavior.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class WooHide_URL_Handler
 *
 * Manages what happens when users attempt to access hidden category URLs directly,
 * supporting both 404 errors and redirects to shop page.
 *
 * @since 1.0.0
 */
class WooHide_URL_Handler {
    
    /**
     * Constructor - Initialize URL handling hooks
     *
     * Sets up template redirect filter to handle direct category URL access.
     *
     * @since 1.0.0
     */
    public function __construct() {
        add_action('template_redirect', [$this, 'handle_direct_access']);
    }
    
    /**
     * Check if accessing a hidden category directly and handle it
     */
    public function handle_direct_access() {
        // Only on frontend
        if (is_admin()) {
            return;
        }
        
        // Don't block for admin preview
        if (woohide_can_preview_hidden()) {
            return;
        }
        
        // Check if we're on a product category archive
        if (!is_product_category()) {
            return;
        }
        
        $queried_object = get_queried_object();
        
        if (!$queried_object || !isset($queried_object->term_id)) {
            return;
        }
        
        // Check if this category is hidden
        $hidden_ids = woohide_get_hidden_category_ids(true);
        
        if (in_array($queried_object->term_id, $hidden_ids)) {
            $behavior = get_option(WOOHIDE_OPTION_URL_BEHAVIOR, '404');
            
            if ($behavior === 'redirect') {
                // Redirect to shop page
                wp_safe_redirect(wc_get_page_permalink('shop'));
                exit;
            } else {
                // Return 404 error
                global $wp_query;
                $wp_query->set_404();
                status_header(404);
                nocache_headers();
            }
        }
    }
}
