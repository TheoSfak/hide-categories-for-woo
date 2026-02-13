<?php
/**
 * Admin Columns Handler Class
 *
 * Adds and manages the hidden status column in the categorylist table.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class WooHide_Admin_Columns
 *
 * Manages the custom "Hidden" column in the product categories admin list,
 * including AJAX quick toggle functionality for easy show/hide switching.
 *
 * @since 1.0.0
 */
class WooHide_Admin_Columns {
    
    /**
     * Constructor - Initialize column hooks
     *
     * Sets up custom column display and AJAX quick toggle functionality.
     *
     * @since 1.0.0
     */
    public function __construct() {
        add_filter('manage_edit-product_cat_columns', [$this, 'add_column']);
        add_filter('manage_product_cat_custom_column', [$this, 'column_content'], 10, 3);
        add_action('admin_head', [$this, 'column_style']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_quick_toggle_script']);
        add_action('wp_ajax_woohide_quick_toggle', [$this, 'ajax_quick_toggle']);
    }
    
    /**
     * Add custom column
     */
    public function add_column($columns) {
        $new_columns = [];
        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;
            // Add after the checkbox column
            if ($key === 'cb') {
                $new_columns['woohide_status'] = __('Hidden', 'hide-categories-for-woo');
            }
        }
        return $new_columns;
    }
    
    /**
     * Column content
     */
    public function column_content($content, $column_name, $term_id) {
        if ($column_name === 'woohide_status') {
            $hidden = woohide_is_category_hidden($term_id);
            
            if ($hidden) {
                $content = sprintf(
                    '<span class="woohide-toggle woohide-hidden" data-term-id="%d" title="%s">
                        <span class="dashicons dashicons-hidden" style="color: #d63638;"></span>
                        <strong style="color: #d63638;">%s</strong>
                    </span>',
                    $term_id,
                    __('Click to unhide', 'hide-categories-for-woo'),
                    __('Hidden', 'hide-categories-for-woo')
                );
            } else {
                $content = sprintf(
                    '<span class="woohide-toggle woohide-visible" data-term-id="%d" title="%s">
                        <span class="dashicons dashicons-visibility" style="color: #50575e;"></span>
                        <span style="color: #50575e;">%s</span>
                    </span>',
                    $term_id,
                    __('Click to hide', 'hide-categories-for-woo'),
                    __('Visible', 'hide-categories-for-woo')
                );
            }
        }
        return $content;
    }
    
    /**
     * Add column styles
     */
    public function column_style() {
        global $current_screen;
        if ($current_screen && $current_screen->id === 'edit-product_cat') {
            ?>
            <style>
                .column-woohide_status { width: 120px; }
                .woohide-toggle { cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
                .woohide-toggle:hover { opacity: 0.8; }
                .woohide-toggle .dashicons { font-size: 18px; width: 18px; height: 18px; }
                tr.woohide-row-hidden { background-color: #fff3cd; }
            </style>
            <?php
        }
    }
    
    /**
     * Enqueue quick toggle script
     */
    public function enqueue_quick_toggle_script($hook) {
        global $current_screen;
        if ($current_screen && $current_screen->id === 'edit-product_cat') {
            // Create inline script instead of separate file for simplicity
            $script = "
                jQuery(document).ready(function($) {
                    $('.woohide-toggle').on('click', function(e) {
                        e.preventDefault();
                        var \$toggle = $(this);
                        var termId = \$toggle.data('term-id');
                        var isHidden = \$toggle.hasClass('woohide-hidden');
                        
                        $.ajax({
                            url: woohideAdminColumns.ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'woohide_quick_toggle',
                                term_id: termId,
                                nonce: woohideAdminColumns.nonce
                            },
                            success: function(response) {
                                if (response.success) {
                                    location.reload();
                                }
                            }
                        });
                    });
                });
            ";
            
            wp_add_inline_script('jquery', $script);
            
            // Localize script data
            wp_localize_script('jquery', 'woohideAdminColumns', [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('woohide_quick_toggle')
            ]);
        }
    }
    
    /**
     * Handle AJAX quick toggle
     */
    public function ajax_quick_toggle() {
        check_ajax_referer('woohide_quick_toggle', 'nonce');
        
        // Check capability BEFORE processing any input
        if (!current_user_can(WOOHIDE_CAPABILITY_TERMS)) {
            wp_send_json_error();
        }
        
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above, sanitized with intval()
        $term_id = intval($_POST['term_id']);
        $is_hidden = woohide_is_category_hidden($term_id);
        
        if ($is_hidden) {
            delete_term_meta($term_id, WOOHIDE_META_KEY);
        } else {
            update_term_meta($term_id, WOOHIDE_META_KEY, 'yes');
        }
        
        woohide_clear_cache();
        wp_send_json_success();
    }
}
