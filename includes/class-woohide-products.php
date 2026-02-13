<?php
/**
 * Products Handler Class
 *
 * Manages hiding of products based on hidden category associations.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class WooHide_Products
 *
 * Filters products from shop queries based on their category relationships
 * with hidden categories. Supports multiple visibility modes.
 *
 * @since 1.0.0
 */
class WooHide_Products {
    
    /**
     * Flag to prevent recursion during filtering
     *
     * @var bool
     */
    private $filtering = false;
    
    /**
     * Constructor - Initialize product filters
     *
     * Sets up filters to hide products based on their category associations
     * according to the configured visibility mode.
     *
     * @since 1.0.0
     */
    public function __construct() {
        if (!is_admin()) {
            add_action('pre_get_posts', [$this, 'filter_products'], 30);
        }
    }
    
    /**
     * Filter products that are exclusively in hidden categories
     */
    public function filter_products($query) {
        // Prevent recursion
        if ($this->filtering) {
            return;
        }
        
        // Only for main product queries on frontend
        if (is_admin() || !$query->is_main_query()) {
            return;
        }
        
        // Only for product archives and shop pages
        if (!is_shop() && !is_product_category() && !is_product_tag() && !$query->is_search()) {
            return;
        }
        
        // Don't filter for admin preview
        if (woohide_can_preview_hidden()) {
            return;
        }
        
        // Check product behavior setting
        $behavior = get_option(WOOHIDE_OPTION_PRODUCT_BEHAVIOR, 'exclusive');
        
        // If set to 'none', don't hide any products
        if ($behavior === 'none') {
            return;
        }
        
        $this->filtering = true;
        $hidden_ids = woohide_get_hidden_category_ids(true);
        $this->filtering = false;
        
        if (empty($hidden_ids)) {
            return;
        }
        
        // Get products to hide based on behavior setting
        if ($behavior === 'all') {
            // Hide ALL products in hidden categories
            $products_to_hide = $this->get_all_products_in_categories($hidden_ids);
        } else {
            // Default: Hide only exclusive products
            $products_to_hide = $this->get_exclusive_products($hidden_ids);
        }
        
        if (!empty($products_to_hide)) {
            $post__not_in = $query->get('post__not_in') ?: [];
            $post__not_in = array_merge($post__not_in, $products_to_hide);
            $query->set('post__not_in', $post__not_in);
        }
    }
    
    /**
     * Get products that belong ONLY to hidden categories
     *
     * @param array $hidden_category_ids Array of category term IDs
     * @return array Product IDs
     */
    private function get_exclusive_products($hidden_category_ids) {
        return $this->get_products_in_categories($hidden_category_ids, true);
    }
    
    /**
     * Get ALL products in hidden categories (regardless of other categories)
     *
     * @param array $hidden_category_ids Array of category term IDs
     * @return array Product IDs
     */
    private function get_all_products_in_categories($hidden_category_ids) {
        return $this->get_products_in_categories($hidden_category_ids, false);
    }
    
    /**
     * Get products in hidden categories
     *
     * @param array $hidden_category_ids Array of category term IDs
     * @param bool $exclusive_only If true, only returns products that belong ONLY to hidden categories
     * @return array Product IDs
     */
    private function get_products_in_categories($hidden_category_ids, $exclusive_only = false) {
        global $wpdb;
        
        // Limit the query to avoid memory issues
        if (count($hidden_category_ids) > WOOHIDE_MAX_CATEGORIES_IN_QUERY) {
            return [];
        }
        
        // Sanitize IDs - all must be integers
        $hidden_category_ids = array_map('absint', $hidden_category_ids);
        
        if (empty($hidden_category_ids)) {
            return [];
        }
        
        // Create safe placeholders string (IDs are already sanitized with absint)
        $placeholders_str = implode(',', $hidden_category_ids);
        
        if ($exclusive_only) {
            // Get products that belong ONLY to hidden categories
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $query = $wpdb->prepare(
                "SELECT tr.object_id, COUNT(DISTINCT tt.term_id) as cat_count,
                       SUM(CASE WHEN tt.term_id IN ({$placeholders_str}) THEN 1 ELSE 0 END) as hidden_count
                FROM {$wpdb->term_relationships} tr
                INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                WHERE tt.taxonomy = %s
                GROUP BY tr.object_id
                HAVING cat_count > 0 AND cat_count = hidden_count
                LIMIT %d",
                WOOHIDE_TAXONOMY,
                WOOHIDE_MAX_PRODUCTS_QUERY
            );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        } else {
            // Get all products in hidden categories
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $query = $wpdb->prepare(
                "SELECT DISTINCT tr.object_id
                FROM {$wpdb->term_relationships} tr
                INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                WHERE tt.taxonomy = %s
                AND tt.term_id IN ({$placeholders_str})
                LIMIT %d",
                WOOHIDE_TAXONOMY,
                WOOHIDE_MAX_PRODUCTS_QUERY
            );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }
        
        $results = $wpdb->get_col($query);  // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        
        return $results ? array_map('intval', $results) : [];
    }
}
