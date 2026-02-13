<?php
/**
 * Admin Preview Handler Class
 *
 * Allows administrators to see hidden categories on the frontend.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class WooHide_Admin_Preview
 *
 * Provides visual indicators (badges) for administrators when viewing
 * hidden categories and products on the frontend for testing purposes.
 *
 * @since 1.0.0
 */
class WooHide_Admin_Preview {
    
    /**
     * Constructor - Initialize preview hooks
     *
     * Sets up filters and styles for admin preview badges on frontend.
     *
     * @since 1.0.0
     */
    public function __construct() {
        if (!is_admin()) {
            add_action('wp_head', [$this, 'add_preview_styles']);
            add_filter('woocommerce_product_loop_start', [$this, 'add_preview_notice']);
            add_filter('woocommerce_before_main_content', [$this, 'add_category_notice']);
        }
    }
    
    /**
     * Add CSS for preview badges
     */
    public function add_preview_styles() {
        if (!woohide_can_preview_hidden()) {
            return;
        }
        ?>
        <style>
            .woohide-preview-badge {
                display: inline-block;
                padding: 4px 8px;
                background: #d63638;
                color: white;
                font-size: 11px;
                font-weight: 600;
                border-radius: 3px;
                text-transform: uppercase;
                margin-left: 8px;
                vertical-align: middle;
            }
            .woohide-preview-notice {
                background: #fff3cd;
                border-left: 4px solid #d63638;
                padding: 12px 16px;
                margin-bottom: 20px;
                border-radius: 4px;
            }
            .woohide-preview-notice strong {
                color: #d63638;
            }
        </style>
        <?php
    }
    
    /**
     * Add notice on hidden category archives
     */
    public function add_category_notice() {
        if (!woohide_can_preview_hidden()) {
            return;
        }
        
        if (!is_product_category()) {
            return;
        }
        
        $queried_object = get_queried_object();
        
        if (!$queried_object || !woohide_is_category_hidden($queried_object->term_id)) {
            return;
        }
        
        echo '<div class="woohide-preview-notice">';
        echo '<strong>⚠ ADMIN PREVIEW:</strong> ';
        echo esc_html__('This category is HIDDEN from customers. Only you can see it because you are logged in as an administrator.', 'hide-categories-for-woo');
        echo '</div>';
    }
    
    /**
     * Add preview notice to product loop
     */
    public function add_preview_notice($html) {
        if (!woohide_can_preview_hidden()) {
            return $html;
        }
        
        // Check if any hidden categories exist
        $hidden_count = woohide_get_hidden_count();
        
        if ($hidden_count > 0 && (is_shop() || is_product_category())) {
            $notice = '<div class="woohide-preview-notice" style="margin-bottom: 20px;">';
            $notice .= '<strong>👁 ADMIN PREVIEW MODE:</strong> ';
            $notice .= sprintf(
                /* translators: 1: number of hidden categories, 2: singular or plural form of "category is/categories are" */
                esc_html__('You are viewing hidden categories and products. %1$d %2$s currently hidden from customers.', 'hide-categories-for-woo'),
                $hidden_count,
                esc_html(_n('category is', 'categories are', $hidden_count, 'hide-categories-for-woo'))
            );
            $notice .= '</div>';
            
            $html = $notice . $html;
        }
        
        return $html;
    }
}
