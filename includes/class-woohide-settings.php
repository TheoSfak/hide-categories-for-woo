<?php
/**
 * Settings Page Handler Class
 *
 * Manages the plugin settings interface in WooCommerce admin menu.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class WooHide_Settings
 *
 * Provides a comprehensive settings page under WooCommerce menu including
 * cascade behavior, product visibility modes, and URL handling options.
 *
 * @since 1.0.0
 */
class WooHide_Settings {
    
    /**
     * Constructor - Initialize settings page hooks
     *
     * Registers admin menu and settings initialization hooks.
     *
     * @since 1.0.0
     */
    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu_page']);
        add_action('admin_init', [$this, 'register_settings']);
    }
    
    /**
     * Add settings page to WooCommerce menu
     */
    public function add_menu_page() {
        add_submenu_page(
            'woocommerce',
            __('Hidden Categories', 'hide-categories-for-woo'),
            __('Hidden Categories', 'hide-categories-for-woo'),
            'manage_woocommerce',
            'woohide-settings',
            [$this, 'render_settings_page']
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('woohide_settings', WOOHIDE_OPTION_CASCADE, [
            'type' => 'string',
            'sanitize_callback' => [$this, 'sanitize_cascade_option'],
            'default' => 'yes'
        ]);
        register_setting('woohide_settings', WOOHIDE_OPTION_URL_BEHAVIOR, [
            'type' => 'string',
            'sanitize_callback' => [$this, 'sanitize_url_behavior_option'],
            'default' => '404'
        ]);
        register_setting('woohide_settings', WOOHIDE_OPTION_PRODUCT_BEHAVIOR, [
            'type' => 'string',
            'sanitize_callback' => [$this, 'sanitize_product_behavior_option'],
            'default' => 'exclusive'
        ]);
        
        add_settings_section(
            'woohide_general_section',
            __('General Settings', 'hide-categories-for-woo'),
            [$this, 'general_section_callback'],
            'woohide-settings'
        );
        
        add_settings_field(
            WOOHIDE_OPTION_CASCADE,
            __('Cascade to Children', 'hide-categories-for-woo'),
            [$this, 'cascade_field_callback'],
            'woohide-settings',
            'woohide_general_section'
        );
        
        add_settings_field(
            WOOHIDE_OPTION_PRODUCT_BEHAVIOR,
            __('Product Visibility', 'hide-categories-for-woo'),
            [$this, 'product_behavior_field_callback'],
            'woohide-settings',
            'woohide_general_section'
        );
        
        add_settings_field(
            WOOHIDE_OPTION_URL_BEHAVIOR,
            __('Direct URL Behavior', 'hide-categories-for-woo'),
            [$this, 'url_behavior_field_callback'],
            'woohide-settings',
            'woohide_general_section'
        );
    }
    
    /**
     * General section description
     */
    public function general_section_callback() {
        echo '<p>' . esc_html__('Configure how Hide Categories for Woo behaves on your store.', 'hide-categories-for-woo') . '</p>';
    }
    
    /**
     * Cascade field
     */
    public function cascade_field_callback() {
        $value = get_option(WOOHIDE_OPTION_CASCADE, 'yes');
        ?>
        <label>
            <input type="checkbox" name="<?php echo esc_attr(WOOHIDE_OPTION_CASCADE); ?>" value="yes" <?php checked($value, 'yes'); ?> />
            <?php esc_html_e('Automatically hide child categories when parent is hidden', 'hide-categories-for-woo'); ?>
        </label>
        <p class="description">
            <?php esc_html_e('When enabled, hiding a parent category will automatically hide all its child categories. When disabled, child categories remain independent.', 'hide-categories-for-woo'); ?>
        </p>
        <?php
    }
    
    /**
     * Product behavior field
     */
    public function product_behavior_field_callback() {
        $value = get_option(WOOHIDE_OPTION_PRODUCT_BEHAVIOR, 'exclusive');
        ?>
        <fieldset>
            <label>
                <input type="radio" name="<?php echo esc_attr(WOOHIDE_OPTION_PRODUCT_BEHAVIOR); ?>" value="exclusive" <?php checked($value, 'exclusive'); ?> />
                <strong><?php esc_html_e('Hide Only Exclusive Products (Recommended)', 'hide-categories-for-woo'); ?></strong>
                <p class="description" style="margin-left: 25px;">
                    <?php esc_html_e('Products that belong ONLY to hidden categories will be hidden. Products also assigned to visible categories will remain visible.', 'hide-categories-for-woo'); ?>
                </p>
            </label>
            <br>
            <label>
                <input type="radio" name="<?php echo esc_attr(WOOHIDE_OPTION_PRODUCT_BEHAVIOR); ?>" value="all" <?php checked($value, 'all'); ?> />
                <strong><?php esc_html_e('Hide All Products', 'hide-categories-for-woo'); ?></strong>
                <p class="description" style="margin-left: 25px;">
                    <?php esc_html_e('ALL products in hidden categories will be hidden, even if they belong to other visible categories.', 'hide-categories-for-woo'); ?>
                </p>
            </label>
            <br>
            <label>
                <input type="radio" name="<?php echo esc_attr(WOOHIDE_OPTION_PRODUCT_BEHAVIOR); ?>" value="none" <?php checked($value, 'none'); ?> />
                <strong><?php esc_html_e('Keep All Products Visible', 'hide-categories-for-woo'); ?></strong>
                <p class="description" style="margin-left: 25px;">
                    <?php esc_html_e('Products will remain visible everywhere. Only the category listings will be hidden.', 'hide-categories-for-woo'); ?>
                </p>
            </label>
        </fieldset>
        <p class="description">
            <?php esc_html_e('Choose how products in hidden categories should be handled on your shop pages.', 'hide-categories-for-woo'); ?>
        </p>
        <?php
    }
    
    /**
     * URL behavior field
     */
    public function url_behavior_field_callback() {
        $value = get_option(WOOHIDE_OPTION_URL_BEHAVIOR, '404');
        ?>
        <fieldset>
            <label>
                <input type="radio" name="<?php echo esc_attr(WOOHIDE_OPTION_URL_BEHAVIOR); ?>" value="404" <?php checked($value, '404'); ?> />
                <strong><?php esc_html_e('404 Error (Not Found)', 'hide-categories-for-woo'); ?></strong>
                <p class="description" style="margin-left: 25px;">
                    <?php esc_html_e('Return a 404 error page when someone tries to access a hidden category URL directly.', 'hide-categories-for-woo'); ?>
                </p>
            </label>
            <br>
            <label>
                <input type="radio" name="<?php echo esc_attr(WOOHIDE_OPTION_URL_BEHAVIOR); ?>" value="redirect" <?php checked($value, 'redirect'); ?> />
                <strong><?php esc_html_e('Redirect to Shop Page', 'hide-categories-for-woo'); ?></strong>
                <p class="description" style="margin-left: 25px;">
                    <?php esc_html_e('Automatically redirect visitors to the main shop page when they try to access a hidden category.', 'hide-categories-for-woo'); ?>
                </p>
            </label>
        </fieldset>
        <p class="description">
            <?php esc_html_e('Choose what happens when visitors try to access hidden category URLs directly (e.g., from bookmarks or external links).', 'hide-categories-for-woo'); ?>
        </p>
        <?php
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can(WOOHIDE_CAPABILITY_MANAGE)) {
            return;
        }
        
        // Handle form submission
        if (isset($_POST['woohide_settings_submit'])) {
            check_admin_referer('woohide_settings_action', 'woohide_settings_nonce');
            
            $cascade = isset($_POST[WOOHIDE_OPTION_CASCADE]) ? 'yes' : 'no';
            update_option(WOOHIDE_OPTION_CASCADE, $cascade);
            
            $product_behavior = isset($_POST[WOOHIDE_OPTION_PRODUCT_BEHAVIOR]) ? sanitize_text_field(wp_unslash($_POST[WOOHIDE_OPTION_PRODUCT_BEHAVIOR])) : 'exclusive';
            if (in_array($product_behavior, ['exclusive', 'all', 'none'])) {
                update_option(WOOHIDE_OPTION_PRODUCT_BEHAVIOR, $product_behavior);
            }
            
            $url_behavior = isset($_POST[WOOHIDE_OPTION_URL_BEHAVIOR]) ? sanitize_text_field(wp_unslash($_POST[WOOHIDE_OPTION_URL_BEHAVIOR])) : '404';
            if (in_array($url_behavior, ['404', 'redirect'])) {
                update_option(WOOHIDE_OPTION_URL_BEHAVIOR, $url_behavior);
            }
            
            woohide_clear_cache();
            
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Settings saved.', 'hide-categories-for-woo') . '</p></div>';
        }
        
        $hidden_categories = $this->get_hidden_categories_list();
        $hidden_count = woohide_get_hidden_count();
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <div class="woohide-dashboard" style="margin: 20px 0;">
                <div class="card" style="max-width: 100%;">
                    <h2><?php esc_html_e('Hidden Categories Overview', 'hide-categories-for-woo'); ?></h2>
                    
                    <?php if ($hidden_count > 0): ?>
                        <p style="font-size: 16px; margin: 15px 0;">
                            <span class="dashicons dashicons-hidden" style="color: #d63638; font-size: 20px; vertical-align: middle;"></span>
                            <strong style="color: #d63638; font-size: 18px;"><?php echo absint($hidden_count); ?></strong>
                            <?php echo esc_html(_n('category is currently hidden', 'categories are currently hidden', $hidden_count, 'hide-categories-for-woo')); ?>
                        </p>
                        
                        <h3><?php esc_html_e('Hidden Categories:', 'hide-categories-for-woo'); ?></h3>
                        <ul style="list-style: disc; margin-left: 20px;">
                            <?php foreach ($hidden_categories as $cat): ?>
                                <li>
                                    <strong><?php echo esc_html($cat->name); ?></strong>
                                    (<?php echo absint($cat->count); ?> <?php esc_html_e('products', 'hide-categories-for-woo'); ?>)
                                    - <a href="<?php echo esc_url(admin_url('term.php?taxonomy=product_cat&tag_ID=' . $cat->term_id)); ?>"><?php esc_html_e('Edit', 'hide-categories-for-woo'); ?></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="color: #50575e;">
                            <span class="dashicons dashicons-visibility" style="font-size: 20px; vertical-align: middle;"></span>
                            <?php esc_html_e('All categories are currently visible to customers.', 'hide-categories-for-woo'); ?>
                        </p>
                    <?php endif; ?>
                    
                    <p style="margin-top: 20px;">
                        <a href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=product_cat&post_type=product')); ?>" class="button button-primary">
                            <?php esc_html_e('Manage Categories', 'hide-categories-for-woo'); ?>
                        </a>
                    </p>
                </div>
            </div>
            
            <form method="post" action="">
                <?php wp_nonce_field('woohide_settings_action', 'woohide_settings_nonce'); ?>
                
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><?php esc_html_e('Cascade to Children', 'hide-categories-for-woo'); ?></th>
                            <td>
                                <?php $this->cascade_field_callback(); ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Product Visibility', 'hide-categories-for-woo'); ?></th>
                            <td>
                                <?php $this->product_behavior_field_callback(); ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Direct URL Behavior', 'hide-categories-for-woo'); ?></th>
                            <td>
                                <?php $this->url_behavior_field_callback(); ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <?php submit_button(__('Save Settings', 'hide-categories-for-woo'), 'primary', 'woohide_settings_submit'); ?>
            </form>
            
            <div class="card" style="margin-top: 30px; max-width: 600px;">
                <h2><?php esc_html_e('How It Works', 'hide-categories-for-woo'); ?></h2>
                <ul style="list-style: disc; margin-left: 20px;">
                    <li><?php esc_html_e('Hidden categories are removed from shop pages, navigation menus, and widgets', 'hide-categories-for-woo'); ?></li>
                    <li><?php esc_html_e('Product visibility behavior is configurable above (hide exclusive, hide all, or hide none)', 'hide-categories-for-woo'); ?></li>
                    <li><?php esc_html_e('Direct URLs to hidden categories can return 404 errors or redirect to shop (configurable above)', 'hide-categories-for-woo'); ?></li>
                    <li><?php esc_html_e('Administrators can preview hidden content on the frontend with visual indicators', 'hide-categories-for-woo'); ?></li>
                </ul>
            </div>
            
            <div class="card" style="margin-top: 30px; max-width: 700px; border-left: 4px solid #00a32a;">
                <h2 style="color: #00a32a;">❤️ <?php esc_html_e('Thank You for Using Hide Categories for Woo!', 'hide-categories-for-woo'); ?></h2>
                <p style="font-size: 15px; line-height: 1.6;">
                    <?php esc_html_e('This plugin is developed and maintained with passion by Theodore Sfakianakis. If you find it useful for your business or website, please consider supporting its continued development and improvement.', 'hide-categories-for-woo'); ?>
                </p>
                
                <h3 style="margin-top: 25px;">💝 <?php esc_html_e('Ways to Support', 'hide-categories-for-woo'); ?></h3>
                <div style="background: #f0f0f1; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                    <p style="margin: 10px 0;">
                        <strong>💳 PayPal:</strong><br>
                        <a href="https://paypal.me/TheodoreSfakianakis" target="_blank" style="font-size: 16px; color: #0073aa;">paypal.me/TheodoreSfakianakis</a>
                    </p>
                    <p style="margin: 10px 0;">
                        <strong>💰 Revolut:</strong><br>
                        <a href="https://revolut.me/theodocmx" target="_blank" style="font-size: 16px; color: #0073aa;">revolut.me/theodocmx</a>
                    </p>
                </div>
                
                <h3>🌟 <?php esc_html_e('Other Ways to Help', 'hide-categories-for-woo'); ?></h3>
                <ul style="list-style: none; padding-left: 0;">
                    <li style="margin: 10px 0;">⭐ <strong><?php esc_html_e('Rate the plugin', 'hide-categories-for-woo'); ?></strong> - <?php esc_html_e('Leave a 5-star review on WordPress.org', 'hide-categories-for-woo'); ?></li>
                    <li style="margin: 10px 0;">🐛 <strong><?php esc_html_e('Report bugs', 'hide-categories-for-woo'); ?></strong> - <?php esc_html_e('Help improve the plugin by reporting issues on GitHub', 'hide-categories-for-woo'); ?></li>
                    <li style="margin: 10px 0;">💡 <strong><?php esc_html_e('Suggest features', 'hide-categories-for-woo'); ?></strong> - <?php esc_html_e('Share your ideas for new features', 'hide-categories-for-woo'); ?></li>
                    <li style="margin: 10px 0;">🌍 <strong><?php esc_html_e('Spread the word', 'hide-categories-for-woo'); ?></strong> - <?php esc_html_e('Tell others about this plugin', 'hide-categories-for-woo'); ?></li>
                </ul>
                
                <p style="font-style: italic; color: #646970; margin-top: 20px;">
                    <?php esc_html_e('Every contribution, no matter how small, helps keep this plugin free and actively maintained.', 'hide-categories-for-woo'); ?>
                </p>
                
                <p style="font-size: 18px; margin-top: 20px;">
                    <strong><?php esc_html_e('Thank you for your support! ❤️', 'hide-categories-for-woo'); ?></strong>
                </p>
                
                <hr style="margin: 25px 0; border: none; border-top: 1px solid #ddd;">
                
                <h3>👨‍💻 <?php esc_html_e('About the Developer', 'hide-categories-for-woo'); ?></h3>
                <p style="line-height: 1.6;">
                    <?php esc_html_e('Theodore Sfakianakis is a passionate WordPress developer dedicated to creating powerful, user-friendly plugins. Hide Categories for Woo is built with a focus on simplicity, performance, and professional-grade features.', 'hide-categories-for-woo'); ?>
                </p>
            </div>
        </div>
        <?php
    }
    
    /**
     * Get list of hidden categories
     *
     * @return array|WP_Term[] Array of WP_Term objects, or empty array on error
     */
    private function get_hidden_categories_list() {
        $args = [
            'taxonomy' => WOOHIDE_TAXONOMY,
            'hide_empty' => false,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required for fetching hidden categories
            'meta_query' => [
                [
                    'key' => WOOHIDE_META_KEY,
                    'value' => 'yes',
                    'compare' => '='
                ]
            ]
        ];
        
        $terms = get_terms($args);
        
        if (is_wp_error($terms)) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional error logging for debugging
            error_log('Hide Categories for Woo: Error fetching hidden categories list - ' . $terms->get_error_message());
            return [];
        }
        
        return $terms;
    }

    /**
     * Sanitize cascade option
     *
     * @param string $value The value to sanitize.
     * @return string
     */
    public function sanitize_cascade_option($value) {
        return in_array($value, ['yes', 'no'], true) ? $value : 'yes';
    }

    /**
     * Sanitize URL behavior option
     *
     * @param string $value The value to sanitize.
     * @return string
     */
    public function sanitize_url_behavior_option($value) {
        return in_array($value, ['404', 'redirect'], true) ? $value : '404';
    }

    /**
     * Sanitize product behavior option
     *
     * @param string $value The value to sanitize.
     * @return string
     */
    public function sanitize_product_behavior_option($value) {
        return in_array($value, ['exclusive', 'all', 'none'], true) ? $value : 'exclusive';
    }
}
