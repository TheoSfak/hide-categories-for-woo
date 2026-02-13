# Hide Categories for Woo - AI Agent Instructions

## Project Overview
WordPress plugin that hides WooCommerce product categories from frontend with smart product visibility handling. Uses WordPress hooks, term meta storage, and transient caching for performance.

## Architecture Pattern

### Singleton Classes with Hook Registration
All main classes (`WooHide_Frontend`, `WooHide_Settings`, etc.) use singleton pattern and register hooks in constructor:
```php
private static $instance = null;
public function __construct() {
    self::$instance = $this;
    add_filter('get_terms', [$this, 'filter_terms'], 10, 4);
}
```

### Constants-Based Configuration
All paths, keys, and limits defined as constants in `woohide-categories.php`:
- `WOOHIDE_META_KEY = '_woohide_hidden'` - Term meta key for storing visibility
- `WOOHIDE_TRANSIENT_HIDDEN_IDS` - Cache key prefix
- `WOOHIDE_CAPABILITY_MANAGE/TERMS` - Permission checks
- `WOOHIDE_MAX_*_QUERY` - Query limits for performance

### Data Storage
- **Category visibility**: Stored as term meta `_woohide_hidden = 'yes'`
- **Settings**: WordPress options (`woohide_cascade_children`, `woohide_url_behavior`, `woohide_product_behavior`)
- **Cache**: Transients with 12-hour expiration (`woohide_hidden_category_ids_with_children`)

## Critical Development Rules

### Text Domain Requirements
**MUST** match folder name exactly: `'hide-categories-for-woo'` (lowercase with hyphens)
- Plugin Name header: "Hide Categories for Woo" (display name)
- Text Domain header: `hide-categories-for-woo` (matches folder)
- All `__()`, `_e()`, `esc_html_e()` calls use `'hide-categories-for-woo'`

### WordPress Coding Standards
Use `phpcs:ignore` or `phpcs:disable/enable` blocks for intentional violations:
```php
// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified, intval() sanitizes
$term_id = intval($_POST['term_id']);

// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$query = $wpdb->prepare("... IN ({$sanitized_ids}) ...");
// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
```

### Recursion Prevention
Classes that modify `get_terms` queries must prevent recursion:
```php
private $filtering = false;
public function filter_terms($terms) {
    if ($this->filtering) return $terms;
    $this->filtering = true;
    // ... query hidden terms
    $this->filtering = false;
}
```
Or temporarily remove filters: `remove_filter('get_terms', [$this, 'filter_terms'])` before calling `get_terms()`.

### Security Patterns
1. **Nonce verification**: `check_admin_referer('action', 'nonce')` before processing forms
2. **Capability checks**: `current_user_can(WOOHIDE_CAPABILITY_MANAGE)` before admin actions
3. **Sanitization**: `absint()` for IDs, `sanitize_text_field(wp_unslash($_POST['field']))` for strings
4. **Escaping**: `esc_html_e()`, `esc_url()`, `absint()` for all output

### Cache Management
Clear transients when categories change:
```php
function woohide_clear_cache() {
    delete_transient(WOOHIDE_TRANSIENT_HIDDEN_IDS . '_with_children');
    delete_transient(WOOHIDE_TRANSIENT_HIDDEN_IDS . '_without_children');
}
```
Call after `update_term_meta()`, `delete_term_meta()`, or settings changes.

## File Structure

- `woohide-categories.php` - Main plugin file, constants, initialization
- `includes/woohide-functions.php` - Helper functions (`woohide_get_hidden_category_ids()`, `woohide_is_category_hidden()`)
- `includes/class-woohide-frontend.php` - Frontend filtering (shop pages, widgets, menus)
- `includes/class-woohide-products.php` - Product visibility logic (exclusive/all/none modes)
- `includes/class-woohide-settings.php` - Admin settings page, register_setting() with sanitization callbacks
- `includes/class-woohide-term-meta.php` - Category edit screen meta box
- `includes/class-woohide-bulk-actions.php` - Bulk hide/unhide actions
- `includes/class-woohide-admin-columns.php` - Quick toggle column, AJAX handler
- `uninstall.php` - Cleanup on plugin deletion

## Testing & Deployment

### WordPress.org Submission
1. Plugin must be in folder: `hide-categories-for-woo/` (lowercase, hyphens only)
2. Run coding standards: `phpcs --standard=WordPress,WordPress-Extra,WordPress-VIP`
3. Package: `Compress-Archive -Path hide-categories-for-woo -DestinationPath hide-categories-for-woo.zip`
4. `readme.txt` must follow WordPress.org format (see existing file)

### Git Workflow
```bash
git tag -a v1.0.0 -m "Version 1.0.0"
gh release create v1.0.0 hide-categories-for-woo.zip --title "Version 1.0.0" --notes "..."
```

### Key Commands
- Package plugin: `Compress-Archive -Path hide-categories-for-woo -DestinationPath hide-categories-for-woo.zip`
- Verify contents: `[System.IO.Compression.ZipFile]::OpenRead("path.zip").Entries`

## Common Patterns

### Adding New Settings
1. Add constant in `woohide-categories.php`: `define('WOOHIDE_OPTION_NAME', 'woohide_name');`
2. Register in `class-woohide-settings.php` `register_all_settings()` with sanitization callback
3. Add sanitization method: `public function sanitize_name_option($value) { return in_array($value, [...]) ? $value : 'default'; }`
4. Add settings field in `render_settings_page()`

### Adding New Admin Columns
1. Hook `manage_{$taxonomy}_custom_column` and `manage_edit-{$taxonomy}_columns`
2. Add AJAX handler with `check_ajax_referer()` and `current_user_can()`
3. Enqueue inline script with `wp_add_inline_script()` for click handlers
4. Call `woohide_clear_cache()` after meta changes

### Translators Comments
Required for all placeholder strings:
```php
/* translators: %d: number of categories */
sprintf(_n('%d category', '%d categories', $count, 'hide-categories-for-woo'), $count)
```
