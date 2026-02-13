<?php
/**
 * Frontend Handler Class
 *
 * Hides categories from shop pages, widgets, and navigation on the frontend.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class WooHide_Frontend
 *
 * Filters product categories from frontend queries including shop pages,
 * widgets, navigation menus, and search results.
 *
 * @since 1.0.0
 */
class WooHide_Frontend {
    
    /**
     * Flag to prevent recursion during filtering
     *
     * @var bool
     */
    private $filtering = false;
    
    /**
     * Singleton instance
     *
     * @var WooHide_Frontend|null
     */
    private static $instance = null;
    
    /**
     * Constructor - Initialize frontend filters
     *
     * Sets up all WordPress and WooCommerce filters for hiding categories
     * on the frontend. Only activates when not in admin context.
     *
     * @since 1.0.0
     */
    public function __construct() {
        self::$instance = $this;
        
        if (!is_admin()) {
            // Filter categories from all queries unless user can preview
            add_filter('get_terms_args', [$this, 'filter_terms_args'], 10, 2);
            add_filter('get_terms', [$this, 'filter_terms'], 10, 4);
            
            // Filter WooCommerce specific queries
            add_filter('woocommerce_product_subcategories_args', [$this, 'filter_subcategories']);
            add_filter('woocommerce_product_categories_widget_args', [$this, 'filter_widget_args']);
            
            // Filter from search results
            add_action('pre_get_posts', [$this, 'filter_search'], 20);
        }
    }
    
    /**
     * Get the singleton instance
     *
     * @return WooHide_Frontend|null
     */
    public static function get_instance() {
        return self::$instance;
    }
    
    /**
     * Filter get_terms args to exclude hidden categories
     */
    public function filter_terms_args($args, $taxonomies) {
        // Prevent recursion
        if ($this->filtering) {
            return $args;
        }
        
        // Only filter product_cat taxonomy
        if (!in_array(WOOHIDE_TAXONOMY, (array) $taxonomies)) {
            return $args;
        }
        
        // Don't filter for admin preview
        if (woohide_can_preview_hidden()) {
            return $args;
        }
        
        return $args;
    }
    
    /**
     * Filter terms results
     */
    public function filter_terms($terms, $taxonomies, $args, $term_query) {
        // Prevent recursion
        if ($this->filtering) {
            return $terms;
        }
        
        // Only filter product_cat taxonomy
        if (!in_array(WOOHIDE_TAXONOMY, (array) $taxonomies)) {
            return $terms;
        }
        
        // Don't filter for admin preview
        if (woohide_can_preview_hidden()) {
            return $terms;
        }
        
        // Set filtering flag
        $this->filtering = true;
        
        // Get hidden category IDs
        $hidden_ids = woohide_get_hidden_category_ids(true);
        
        // Reset filtering flag
        $this->filtering = false;
        
        if (empty($hidden_ids)) {
            return $terms;
        }
        
        // Filter out hidden terms
        $filtered_terms = [];
        foreach ($terms as $term) {
            $term_id = is_object($term) ? $term->term_id : $term;
            if (!in_array($term_id, $hidden_ids)) {
                $filtered_terms[] = $term;
            }
        }
        
        return $filtered_terms;
    }
    
    /**
     * Filter subcategories from shop page
     */
    public function filter_subcategories($args) {
        if (woohide_can_preview_hidden()) {
            return $args;
        }
        
        $hidden_ids = woohide_get_hidden_category_ids(true);
        
        if (!empty($hidden_ids)) {
            // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Required for hiding categories
            $args['exclude'] = isset($args['exclude']) ? array_merge((array) $args['exclude'], $hidden_ids) : $hidden_ids;
        }
        
        return $args;
    }
    
    /**
     * Filter widget args
     */
    public function filter_widget_args($args) {
        if (woohide_can_preview_hidden()) {
            return $args;
        }
        
        $hidden_ids = woohide_get_hidden_category_ids(true);
        
        if (!empty($hidden_ids)) {
            // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Required for hiding categories in widgets
            $args['exclude'] = isset($args['exclude']) ? array_merge((array) $args['exclude'], $hidden_ids) : $hidden_ids;
        }
        
        return $args;
    }
    
    /**
     * Filter search results
     */
    public function filter_search($query) {
        if (!$query->is_search() || is_admin() || !$query->is_main_query()) {
            return;
        }
        
        if (woohide_can_preview_hidden()) {
            return;
        }
        
        $hidden_ids = woohide_get_hidden_category_ids(true);
        
        if (empty($hidden_ids)) {
            return;
        }
        
        $tax_query = $query->get('tax_query') ?: [];
        
        $tax_query[] = [
            'taxonomy' => 'product_cat',
            'field' => 'term_id',
            'terms' => $hidden_ids,
            'operator' => 'NOT IN'
        ];
        
        $query->set('tax_query', $tax_query);
    }
}
