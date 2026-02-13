<?php
/**
 * Term Meta Handler Class
 *
 * Adds hide checkbox to category edit screens and handles saving.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class WooHide_Term_Meta
 *
 * Manages the category hide/unhide functionality in the WordPress admin
 * term editing interface with proper security checks.
 *
 * @since 1.0.0
 */
class WooHide_Term_Meta {
    
    /**
     * Constructor - Initialize term meta hooks
     *
     * Registers all hooks for adding hide checkbox to category forms
     * and handling save operations with proper security checks.
     *
     * @since 1.0.0
     */
    public function __construct() {
        // Add fields to category forms
        add_action(WOOHIDE_TAXONOMY . '_add_form_fields', [$this, 'add_category_field']);
        add_action(WOOHIDE_TAXONOMY . '_edit_form_fields', [$this, 'edit_category_field'], 10, 2);
        
        // Save fields
        add_action('created_' . WOOHIDE_TAXONOMY, [$this, 'save_category_field']);
        add_action('edited_' . WOOHIDE_TAXONOMY, [$this, 'save_category_field']);
        
        // Clear cache when saving
        add_action('edited_' . WOOHIDE_TAXONOMY, [$this, 'clear_cache']);
        add_action('created_' . WOOHIDE_TAXONOMY, [$this, 'clear_cache']);
    }
    
    /**
     * Add field to "Add Category" form
     */
    public function add_category_field() {
        wp_nonce_field('woohide_save_category', 'woohide_category_nonce');
        ?>
        <div class="form-field">
            <label for="woohide_hidden">
                <input type="checkbox" name="woohide_hidden" id="woohide_hidden" value="yes" />
                <?php esc_html_e('Hide this category', 'hide-categories-for-woo'); ?>
            </label>
            <p class="description">
                <?php esc_html_e('Hidden categories will not appear on the shop page, navigation menus, or category widgets. Products exclusively in hidden categories will also be hidden.', 'hide-categories-for-woo'); ?>
            </p>
        </div>
        <?php
    }
    
    /**
     * Add field to "Edit Category" form
     */
    public function edit_category_field($term, $taxonomy) {
        $hidden = get_term_meta($term->term_id, WOOHIDE_META_KEY, true);
        wp_nonce_field('woohide_save_category', 'woohide_category_nonce');
        ?>
        <tr class="form-field">
            <th scope="row">
                <label for="woohide_hidden"><?php esc_html_e('Visibility', 'hide-categories-for-woo'); ?></label>
            </th>
            <td>
                <label>
                    <input type="checkbox" name="woohide_hidden" id="woohide_hidden" value="yes" <?php checked($hidden, 'yes'); ?> />
                    <?php esc_html_e('Hide this category from frontend', 'hide-categories-for-woo'); ?>
                </label>
                <p class="description">
                    <?php esc_html_e('Hidden categories will not appear on the shop page, navigation menus, or category widgets. Products exclusively in hidden categories will also be hidden.', 'hide-categories-for-woo'); ?>
                </p>
                <?php if ($hidden === 'yes'): ?>
                    <p class="description" style="color: #d63638; font-weight: 600;">
                        ⚠ <?php esc_html_e('This category is currently HIDDEN from customers.', 'hide-categories-for-woo'); ?>
                    </p>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }
    
    /**
     * Save category field
     */
    public function save_category_field($term_id) {
        // Verify nonce
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wp_verify_nonce() handles sanitization
        if (!isset($_POST['woohide_category_nonce']) || !wp_verify_nonce($_POST['woohide_category_nonce'], 'woohide_save_category')) {
            return;
        }
        
        // Check user capability
        if (!current_user_can(WOOHIDE_CAPABILITY_TERMS)) {
            return;
        }
        
        // Save or delete term meta
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Input validated by nonce check and strict comparison with 'yes'
        if (isset($_POST['woohide_hidden']) && $_POST['woohide_hidden'] === 'yes') {
            update_term_meta($term_id, WOOHIDE_META_KEY, 'yes');
        } else {
            delete_term_meta($term_id, WOOHIDE_META_KEY);
        }
    }
    
    /**
     * Clear cache
     */
    public function clear_cache() {
        woohide_clear_cache();
    }
}
