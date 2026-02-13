<?php
/**
 * Helper Functions
 *
 * Core utility functions for Hide Categories for Woo plugin.
 *
 * @package WooHide_Categories
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check if a category is hidden
 *
 * @since 1.0.0
 * @param int $term_id Category term ID
 * @return bool True if category is hidden, false otherwise
 */
function woohide_is_category_hidden($term_id) {
    return get_term_meta($term_id, WOOHIDE_META_KEY, true) === 'yes';
}

/**
 * Get all hidden category IDs (including children if cascade is enabled)
 *
 * @param bool $include_children Whether to include child categories
 * @param bool $force_refresh Force cache regeneration
 * @return array Array of term IDs
 */
function woohide_get_hidden_category_ids($include_children = true, $force_refresh = false) {
    $transient_key = $include_children ? WOOHIDE_TRANSIENT_HIDDEN_IDS . '_with_children' : WOOHIDE_TRANSIENT_HIDDEN_IDS . '_without_children';
    
    // Try to get from transient cache first
    if (!$force_refresh) {
        $cached = get_transient($transient_key);
        if ($cached !== false) {
            return $cached;
        }
    }
    
    $hidden_ids = [];
    
    // Temporarily remove our filters to prevent recursion
    $frontend = WooHide_Frontend::get_instance();
    if ($frontend) {
        remove_filter('get_terms_args', [$frontend, 'filter_terms_args'], 10);
        remove_filter('get_terms', [$frontend, 'filter_terms'], 10);
    }
    
    // Get all product categories with hidden meta
    $args = [
        'taxonomy' => WOOHIDE_TAXONOMY,
        'hide_empty' => false,
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required for fetching hidden terms
        'meta_query' => [
            [
                'key' => WOOHIDE_META_KEY,
                'value' => 'yes',
                'compare' => '='
            ]
        ],
        'fields' => 'ids',
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query, WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- Required for fetching hidden terms without filters
        'suppress_filters' => true,
        'number' => WOOHIDE_MAX_TERMS_QUERY
    ];
    
    $hidden_terms = get_terms($args);
    
    // Error handling for get_terms
    if (is_wp_error($hidden_terms)) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional error logging for debugging
        error_log('Hide Categories for Woo: Error fetching hidden terms - ' . $hidden_terms->get_error_message());
        $hidden_terms = [];
    }
    
    if (!empty($hidden_terms)) {
        $hidden_ids = $hidden_terms;
        
        // Include children if cascade is enabled
        if ($include_children && get_option(WOOHIDE_OPTION_CASCADE, 'yes') === 'yes') {
            foreach ($hidden_terms as $term_id) {
                $children = get_term_children($term_id, WOOHIDE_TAXONOMY);
                if (!is_wp_error($children) && !empty($children)) {
                    $hidden_ids = array_merge($hidden_ids, $children);
                }
            }
        }
    }
    
    // Re-add filters
    if ($frontend) {
        add_filter('get_terms_args', [$frontend, 'filter_terms_args'], 10, 2);
        add_filter('get_terms', [$frontend, 'filter_terms'], 10, 4);
    }
    
    $hidden_ids = array_unique($hidden_ids);
    
    // Store in transient cache
    set_transient($transient_key, $hidden_ids, WOOHIDE_TRANSIENT_EXPIRATION);
    
    return $hidden_ids;
}

/**
 * Clear the hidden categories cache
 *
 * Clears all transient and static caches for hidden category IDs.
 * Should be called after any category hide/unhide operation.
 *
 * @since 1.0.0
 */
function woohide_clear_cache() {
    // Delete transient caches
    delete_transient(WOOHIDE_TRANSIENT_HIDDEN_IDS . '_with_children');
    delete_transient(WOOHIDE_TRANSIENT_HIDDEN_IDS . '_without_children');
    
    // Force refresh on next call (for any static caches)
    woohide_get_hidden_category_ids(true, true);
    woohide_get_hidden_category_ids(false, true);
}

/**
 * Check if current user can see hidden categories on frontend
 *
 * @since 1.0.0
 * @return bool True if user can preview hidden content, false otherwise
 */
function woohide_can_preview_hidden() {
    return current_user_can(WOOHIDE_CAPABILITY_MANAGE);
}

/**
 * Get count of hidden categories
 *
 * @since 1.0.0
 * @return int Number of hidden categories (without children)
 */
function woohide_get_hidden_count() {
    $hidden_ids = woohide_get_hidden_category_ids(false);
    return count($hidden_ids);
}
