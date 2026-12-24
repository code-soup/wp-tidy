# wp-tidy

WordPress tweaks for security, core cleanup, login, and common plugins. One class per tweak. **Every module defaults on** after `Plugin::init()`; themes turn features off with `apply_filters( 'wp_tidy_config', … )` when a site should not run them.

Follows **WordPress file/class naming** (`class-block-author-enumeration.php`, `Block_Author_Enumeration`). Namespace root: `CodeSoup\Wp_Tidy\`. Autoload: Composer **classmap** on `src/`.

Plugin cleanups (Yoast, Formidable, Ninja Tables/Forms, Action Scheduler, **WooCommerce**, generic dequeues) live under `src/plugin-mods/`. Short bullet index: [`docs/catalog.md`](docs/catalog.md). Behavior, hooks, and risks: [`docs/extraction-catalog.md`](docs/extraction-catalog.md).

## Install

```bash
composer require code-soup/wp-tidy
```

## Bootstrap

```php
\CodeSoup\Wp_Tidy\Plugin::init();
```

Call from the theme or a must-use plugin after Composer autoload is available (e.g. theme `functions.php` or `includes/index.php`).

## Overriding defaults

### Mechanism

Package defaults come from `CodeSoup\Wp_Tidy\Config::defaults()`. At runtime, `Config::load()` passes that array through WordPress:

```php
apply_filters( 'wp_tidy_config', $defaults );
```

Your callback receives the defaults array (already merged with any **earlier** callbacks). Return the array with toggles and nested keys changed. `Config::load()` deep-merges your return value over defaults (list arrays such as `style_handles` are **replaced** when you set them, not merged item-by-item).

Register the filter **before** wp-tidy boots (see [Order of operations](#order-of-operations) below). If several themes or plugins adjust config, use explicit priorities — e.g. `add_filter( 'wp_tidy_config', $base, 10 );` and `add_filter( 'wp_tidy_config', $site_overrides, 20 );` so later callbacks win on conflicting keys.

**Do not** edit `Config::defaults()` inside `vendor/code-soup/wp-tidy` and do not fork the package for per-site toggles. Use the filter (or a small mu-plugin that only adds the filter).

Full adoption steps: [Consumer adoption checklist](./docs/extraction-catalog.md#consumer-adoption-checklist-themesite) in the extraction catalog.

### Patterns (with examples)

**Toggle one module off**

```php
add_filter( 'wp_tidy_config', function ( array $config ) {
	$config['modules']['security.block_author_enumeration'] = false;
	return $config;
} );
```

**Set nested options without enabling modules** (options apply only when the related module is `true`)

```php
add_filter( 'wp_tidy_config', function ( array $config ) {
	$config['core']['jpeg_quality'] = 82;
	$config['plugin_mods']['action_scheduler']['retention_days'] = 14;
	return $config;
} );
```

**Append to list config** (use `[]` on the nested array you received)

```php
add_filter( 'wp_tidy_config', function ( array $config ) {
	$config['security']['rest_discovery_extra_routes'][] = '/my-namespace/v1';
	$config['plugin_mods']['dequeue_styles']['handles'][] = 'some-plugin-style';
	$config['plugin_mods']['woocommerce']['product_tabs_remove'][] = 'custom_tab_key';
	$config['plugin_mods']['woocommerce']['paid_shipping_rate_id_contains'][] = 'local_pickup';
	return $config;
} );
```

**Replace a list entirely** (e.g. WooCommerce tab keys or summary pieces)

```php
$config['plugin_mods']['woocommerce']['single_summary_remove'] = array( 'rating' );
$config['plugin_mods']['woocommerce']['product_tabs_remove']   = array( 'reviews' );
```

**Login logo** — module is on by default; set a readable absolute path

```php
add_filter( 'wp_tidy_config', function ( array $config ) {
	$config['login']['logo_path']            = '/var/www/site/wp-content/themes/my-theme/assets/logo.svg';
	$config['login']['logo_link_url']        = null; // home URL
	$config['login']['logo_link_title']      = null; // site name
	return $config;
} );
```

Details: [Login logo config](./docs/extraction-catalog.md#login-logo-config).

**Turn off risky or site-specific modules** (defaults are all on; disable what you do not want)

```php
add_filter( 'wp_tidy_config', function ( array $config ) {
	$config['modules']['security.disable_password_reset'] = false;
	$config['modules']['cleanup.disable_feeds']             = false;

	// Non–WooCommerce site: turn off storefront-specific modules.
	if ( ! class_exists( 'WooCommerce' ) ) {
		foreach ( array_keys( $config['modules'] ) as $key ) {
			if ( str_starts_with( $key, 'plugin_mods.woocommerce.' ) ) {
				$config['modules'][ $key ] = false;
			}
		}
	}

	return $config;
}, 10 );
```

WooCommerce module behavior: [plugin mods — WooCommerce](./docs/extraction-catalog.md#plugin-mods-woocommerce).

### Order of operations

1. Theme / mu-plugin loads and registers `add_filter( 'wp_tidy_config', … )` (no special priority required unless you chain filters).
2. Theme calls `Plugin::init()` (typically from `functions.php`).
3. On `plugins_loaded` priority **5**, wp-tidy runs `Config::load()` (applies all `wp_tidy_config` filters) and registers enabled tweaks.

If `plugins_loaded` has already fired when you call `Plugin::init()`, config loads immediately — your filter must already be registered.

---

## Complete `wp_tidy_config` reference

Top-level keys: `modules`, `security`, `core`, `login`, `cleanup`, `plugin_mods`. Module toggles live under `modules` using dot IDs; nested arrays hold options. Defaults match `Config::defaults()` in the package.

**Modules:** every `modules.*` key defaults to **on** (`true`). Turn individual tweaks off in `wp_tidy_config` when a site should not run them (see [risks in the extraction catalog](./docs/extraction-catalog.md) for feeds, password reset, WooCommerce layout, and similar). Plugin-specific modules only affect behavior when that plugin is active; empty lists or missing paths usually mean the class does nothing harmful.

### `modules` — toggles (`true` = on, `false` = off)

#### Security

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['security.block_author_enumeration']` | on | Redirects logged-out visitors from author archive URLs to the home page. | [Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.remove_rest_users']` | on | Hides WordPress user endpoints in the REST API from logged-out visitors. | [Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.block_rest_discovery']` | on | Returns 404 for public REST “index” URLs so API namespaces are harder to browse. | [Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.oembed_remove_author']` | on | Removes author fields from oEmbed JSON when your content is embedded elsewhere. | [Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.feed_anonymize_author']` | on | Shows the site name instead of author names in RSS/Atom feed items. | [Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.login_generic_errors']` | on | Shows one generic message on failed login instead of hinting which field was wrong. | [Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.disable_user_sitemap']` | on | Stops WordPress core from listing user/author URLs in its XML sitemap. | [Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.disable_password_reset']` | on | Disables self-service “lost password” email reset for everyone. | [Security](./docs/extraction-catalog.md#group-1-security) |

#### Core

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['core.disable_xmlrpc']` | on | Turns off the legacy XML-RPC endpoint. | [Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.disable_wp_sitemaps']` | on | Disables WordPress core XML sitemaps (use SEO plugin sitemaps if needed). | [Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.enable_svg_upload']` | on | Allows SVG uploads in the Media Library with basic checks. | [Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.slug_underscores_to_dashes']` | on | Uses hyphens instead of underscores in auto-generated post slugs. | [Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.jpeg_quality']` | on | Applies `core.jpeg_quality` when WordPress saves JPEG images. | [Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.classic_widgets']` | on | Uses the classic widgets admin instead of the block widgets editor. | [Core](./docs/extraction-catalog.md#group-2-core) |

#### Cleanup

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['cleanup.wp_head']` | on | Strips generator, RSD, shortlink, and similar tags from HTML `<head>`. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_emojis']` | on | Stops loading emoji scripts, styles, and TinyMCE emoji support on the front end. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.dequeue_jquery_logged_out']` | on | Does not load jQuery for visitors who are not logged in. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.dequeue_block_styles']` | on | Removes default block library CSS on the front end. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_global_styles']` | on | Turns off theme.json global styles output on the front end. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_feeds']` | on | Turns off RSS/Atom feeds so feed URLs return 404. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.remove_rel_canonical']` | on | Removes WordPress’s default `rel="canonical"` link from the page head. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_oembed_routes']` | on | Disables oEmbed REST routes and related discovery tags. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.print_styles_strip']` | on | Removes listed style handles from WordPress “print styles” output. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.dequeue_dashicons_guests']` | on | Stops loading the Dashicons icon font for logged-out visitors. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.deregister_wp_embed']` | on | Unloads the `wp-embed` script used for inline embeds on the front end. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_speculation_rules']` | on | Disables browser speculation-rules prefetch hints WordPress may inject. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |

#### Login

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['login.remove_footer_links']` | on | Hides privacy, lost password, and “back to blog” links on the login screen. | [Login](./docs/extraction-catalog.md#group-4-login) |
| `modules['login.custom_logo']` | on | Shows a custom login logo when `login.logo_path` points to a readable file (otherwise no-op). | [Login logo](./docs/extraction-catalog.md#login-logo-config) |

#### Plugin mods — Yoast

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['plugin_mods.yoast.hide_version']` | on | Hides Yoast SEO version output in HTML. | [Yoast](./docs/extraction-catalog.md#plugin-mods-yoast) |
| `modules['plugin_mods.yoast.disable_debug_markers']` | on | Removes Yoast HTML comment markers around SEO output. | [Yoast](./docs/extraction-catalog.md#plugin-mods-yoast) |
| `modules['plugin_mods.yoast.disable_json_ld']` | on | Stops Yoast from printing JSON-LD structured data. | [Yoast](./docs/extraction-catalog.md#plugin-mods-yoast) |

#### Plugin mods — Formidable

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['plugin_mods.formidable.dequeue_front_styles']` | on | Removes Formidable’s default front-end CSS (per `style_handles`). | [Formidable](./docs/extraction-catalog.md#plugin-mods-formidable) |

#### Plugin mods — Ninja Tables

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['plugin_mods.ninja_tables.dequeue_assets']` | on | Dequeues Ninja Tables Footable/builder styles (and scripts if configured). | [Ninja Tables](./docs/extraction-catalog.md#plugin-mods-ninja-tables) |
| `modules['plugin_mods.ninja_tables.disable_default_styling']` | on | Clears Ninja Tables’ bundled default styling settings. | [Ninja Tables](./docs/extraction-catalog.md#plugin-mods-ninja-tables) |

#### Plugin mods — Ninja Forms

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['plugin_mods.ninja_forms.dequeue_assets']` | on | Dequeues configured Ninja Forms CSS/JS handles on the front end. | [Ninja Forms](./docs/extraction-catalog.md#plugin-mods-ninja-forms) |

#### Plugin mods — Action Scheduler

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['plugin_mods.action_scheduler.cleanup']` | on | Schedules a daily purge of old completed Action Scheduler actions and orphans. | [Action Scheduler](./docs/extraction-catalog.md#plugin-mods-action-scheduler) |

#### Plugin mods — WooCommerce

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['plugin_mods.woocommerce.disable_default_styles']` | on | Stops WooCommerce from registering its default storefront CSS. | [disable_default_styles](./docs/extraction-catalog.md#plugin-mods-woocommerce-disable-default-styles) |
| `modules['plugin_mods.woocommerce.remove_single_summary_hooks']` | on | Removes sale badge, rating, and/or meta from single product templates. | [remove_single_summary_hooks](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-single-summary-hooks) |
| `modules['plugin_mods.woocommerce.remove_product_tabs']` | on | Removes selected tabs on single product pages. | [remove_product_tabs](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-product-tabs) |
| `modules['plugin_mods.woocommerce.remove_cart_collaterals']` | on | Removes cross-sells and default cart totals from the cart collateral area. | [remove_cart_collaterals](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-cart-collaterals) |
| `modules['plugin_mods.woocommerce.hide_paid_shipping_when_free']` | on | At checkout, hides paid shipping rates when a free shipping rate is available. | [hide_paid_shipping_when_free](./docs/extraction-catalog.md#plugin-mods-woocommerce-hide-paid-shipping-when-free) |
| `modules['plugin_mods.woocommerce.dequeue_assets_off_shop']` | on | Dequeues WooCommerce CSS/JS on non-store pages when shortcode/block checks pass. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `modules['plugin_mods.woocommerce.disable_marketplace_suggestions']` | on | Turns off WooCommerce admin marketplace extension suggestions. | [disable_marketplace_suggestions](./docs/extraction-catalog.md#plugin-mods-woocommerce-disable-marketplace-suggestions) |
| `modules['plugin_mods.woocommerce.trim_admin_marketing_menu']` | on | Removes the Marketing admin menu; keeps Coupons under WooCommerce. | [trim_admin_marketing_menu](./docs/extraction-catalog.md#plugin-mods-woocommerce-trim-admin-marketing-menu) |
| `modules['plugin_mods.woocommerce.limit_cart_fragments']` | on | Limits `wc-cart-fragments` AJAX updates to configured store-related routes. | [limit_cart_fragments](./docs/extraction-catalog.md#plugin-mods-woocommerce-limit-cart-fragments) |
| `modules['plugin_mods.woocommerce.disable_brands_feature']` | on | Disables WooCommerce core Brands when you do not use brand taxonomy. | [disable_brands_feature](./docs/extraction-catalog.md#plugin-mods-woocommerce-disable-brands-feature) |

#### Plugin mods — Gravity Forms

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['plugin_mods.gravity_forms.disable_css']` | on | Sets Gravity Forms to not load its default form CSS. | [Gravity Forms](./docs/extraction-catalog.md#plugin-mods-gravity-forms) |

#### Plugin mods — generic dequeue

| Module key | Default | What it does | Docs |
|------------|---------|--------------|------|
| `modules['plugin_mods.dequeue_styles']` | on | Dequeues arbitrary style handles you list under `plugin_mods.dequeue_styles.handles`. | [Generic dequeues](./docs/extraction-catalog.md#plugin-mods-dequeue-styles) |

### `security` options

| Key | Default | What it does | Docs |
|-----|---------|--------------|------|
| `security['rest_discovery_extra_routes']` | `[]` | Extra REST URL path prefixes to block like discovery indexes (404). | [Security](./docs/extraction-catalog.md#group-1-security) |
| `security['login_error_message']` | `'Invalid username or password.'` | Wording shown for any failed login when generic errors are enabled. | [Security](./docs/extraction-catalog.md#group-1-security) |
| `security['log_author_enumeration']` | `false` | When true, logs blocked author-enumeration requests (module still on by default). | [Security](./docs/extraction-catalog.md#group-1-security) |

### `core` options

| Key | Default | What it does | Docs |
|-----|---------|--------------|------|
| `core['jpeg_quality']` | `100` | JPEG compression level (0–100) used when `modules['core.jpeg_quality']` is on. | [Core](./docs/extraction-catalog.md#group-2-core) |

### `login` options

| Key | Default | What it does | Docs |
|-----|---------|--------------|------|
| `login['logo_path']` | `''` | Absolute filesystem path to the login logo image (SVG, PNG, etc.). | [Login logo](./docs/extraction-catalog.md#login-logo-config) |
| `login['logo_link_url']` | `null` | URL the login logo links to; `null` uses the site home URL. | [Login logo](./docs/extraction-catalog.md#login-logo-config) |
| `login['logo_link_title']` | `null` | Accessible title for the logo link; `null` uses the site name. | [Login logo](./docs/extraction-catalog.md#login-logo-config) |

### `cleanup` options

| Key | Default | What it does | Docs |
|-----|---------|--------------|------|
| `cleanup['print_styles_handles']` | four core-related handles | Style handles stripped from print output when `cleanup.print_styles_strip` is on. | [Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |

### `plugin_mods` options

| Key | Default | What it does | Docs |
|-----|---------|--------------|------|
| `plugin_mods['formidable']['style_handles']` | `['formidable']` | Formidable CSS handles to dequeue when the Formidable module is on. | [Formidable](./docs/extraction-catalog.md#plugin-mods-formidable) |
| `plugin_mods['formidable']['dequeue_priority']` | `1001` | Hook priority for Formidable style dequeue. | [Formidable](./docs/extraction-catalog.md#plugin-mods-formidable) |
| `plugin_mods['formidable']['dequeue_mode']` | `'always'` | `always` or `when_no_form_on_page` for Formidable dequeue. | [Formidable](./docs/extraction-catalog.md#plugin-mods-formidable) |
| `plugin_mods['ninja_tables']['style_handles']` | Footable + builder handles | Ninja Tables style handles to dequeue/deregister. | [Ninja Tables](./docs/extraction-catalog.md#plugin-mods-ninja-tables) |
| `plugin_mods['ninja_tables']['dequeue_priority']` | `100` | Hook priority for Ninja Tables asset dequeue. | [Ninja Tables](./docs/extraction-catalog.md#plugin-mods-ninja-tables) |
| `plugin_mods['ninja_forms']['style_handles']` | `[]` | Ninja Forms CSS handles to dequeue (set per site). | [Ninja Forms](./docs/extraction-catalog.md#plugin-mods-ninja-forms) |
| `plugin_mods['ninja_forms']['script_handles']` | `[]` | Ninja Forms JS handles to dequeue (set per site). | [Ninja Forms](./docs/extraction-catalog.md#plugin-mods-ninja-forms) |
| `plugin_mods['ninja_forms']['dequeue_priority']` | `100` | Hook priority for Ninja Forms asset dequeue. | [Ninja Forms](./docs/extraction-catalog.md#plugin-mods-ninja-forms) |
| `plugin_mods['dequeue_styles']['handles']` | `[]` | Plugin style handles to dequeue when generic dequeue module is on. | [Generic dequeues](./docs/extraction-catalog.md#plugin-mods-dequeue-styles) |
| `plugin_mods['dequeue_styles']['priority']` | `100` | Hook priority for generic style dequeue. | [Generic dequeues](./docs/extraction-catalog.md#plugin-mods-dequeue-styles) |
| `plugin_mods['action_scheduler']['retention_days']` | `7` | Delete completed/failed/canceled actions older than this many days. | [Action Scheduler](./docs/extraction-catalog.md#plugin-mods-action-scheduler) |
| `plugin_mods['action_scheduler']['hook']` | `wp_tidy_action_scheduler_cleanup` | Recurring Action Scheduler hook name for the cleanup job. | [Action Scheduler](./docs/extraction-catalog.md#plugin-mods-action-scheduler) |
| `plugin_mods['woocommerce']['single_summary_remove']` | `sale_flash`, `rating`, `meta` | Which default single-product summary pieces to remove. | [remove_single_summary_hooks](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-single-summary-hooks) |
| `plugin_mods['woocommerce']['product_tabs_remove']` | `reviews`, `shipping`, `additional_information` | Product tab keys to remove on single product pages. | [remove_product_tabs](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-product-tabs) |
| `plugin_mods['woocommerce']['free_shipping_rate_id_contains']` | `free_shipping` | Substring in a rate ID that counts as “free shipping present”. | [hide_paid_shipping_when_free](./docs/extraction-catalog.md#plugin-mods-woocommerce-hide-paid-shipping-when-free) |
| `plugin_mods['woocommerce']['paid_shipping_rate_id_contains']` | `['flat_rate']` | Rate ID substrings to hide when free shipping qualifies. | [hide_paid_shipping_when_free](./docs/extraction-catalog.md#plugin-mods-woocommerce-hide-paid-shipping-when-free) |
| `plugin_mods['woocommerce']['dequeue_off_shop_priority']` | `99` | Priority for the off-shop WooCommerce asset dequeue hook. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_respect_shortcodes']` | `true` | Skip dequeue on pages that contain configured WooCommerce shortcodes. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_respect_blocks']` | `true` | Skip dequeue on pages with WooCommerce blocks. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_block_namespace']` | `woocommerce/` | Block name prefix that counts as WooCommerce content. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_shortcode_tags']` | `[]` | Extra shortcode tags to check; empty uses built-in WC list. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_style_handles']` | `[]` | WC style handles to dequeue off-shop; empty uses package defaults. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_script_handles']` | `[]` | WC script handles to dequeue off-shop; empty uses package defaults. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_keep_cart_fragments']` | `false` | When true, keeps cart-fragment scripts from the keep-list even off-shop. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_keep_script_handles']` | `['wc-cart-fragments']` | Script handles never dequeued off-shop when keep flag is true. | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['cart_fragments_allowed_on']` | shop, product, cart, checkout, account | Page contexts where cart-fragments script data is allowed. | [limit_cart_fragments](./docs/extraction-catalog.md#plugin-mods-woocommerce-limit-cart-fragments) |

### Example: full default shape

```php
// Illustrative structure — see Config::defaults() in the package for the canonical source.
return array(
	'modules'     => array(
		'security.block_author_enumeration' => true,
		// …every module key from the tables above…
		'plugin_mods.woocommerce.hide_paid_shipping_when_free' => true,
		'plugin_mods.woocommerce.disable_marketplace_suggestions' => true,
	),
	'security'    => array(
		'rest_discovery_extra_routes' => array(),
		'login_error_message'         => 'Invalid username or password.',
		'log_author_enumeration'      => false,
	),
	'core'        => array( 'jpeg_quality' => 100 ),
	'login'       => array(
		'logo_path'       => '',
		'logo_link_url'   => null,
		'logo_link_title' => null,
	),
	'cleanup'     => array(
		'print_styles_handles' => array(
			'core-block-supports',
			'core-block-supports-duotone',
			'global-styles',
			'wp-img-auto-sizes-contain',
		),
	),
	'plugin_mods' => array(
		'formidable'       => array(
			'style_handles'    => array( 'formidable' ),
			'dequeue_priority' => 1001,
			'dequeue_mode'     => 'always',
		),
		'ninja_tables'     => array(
			'style_handles'    => array( 'footable_styles-css', 'ninja_table_builder_style-css' ),
			'dequeue_priority' => 100,
		),
		'ninja_forms'      => array(
			'style_handles'    => array(),
			'script_handles'   => array(),
			'dequeue_priority' => 100,
		),
		'dequeue_styles'   => array( 'handles' => array(), 'priority' => 100 ),
		'action_scheduler' => array(
			'retention_days' => 7,
			'hook'           => 'wp_tidy_action_scheduler_cleanup',
		),
		'woocommerce'      => array(
			'single_summary_remove'          => array( 'sale_flash', 'rating', 'meta' ),
			'product_tabs_remove'            => array( 'reviews', 'shipping', 'additional_information' ),
			'free_shipping_rate_id_contains' => 'free_shipping',
			'paid_shipping_rate_id_contains' => array( 'flat_rate' ),
			'dequeue_off_shop_priority'        => 99,
			'dequeue_off_shop_respect_shortcodes' => true,
			'dequeue_off_shop_respect_blocks'    => true,
			'dequeue_off_shop_block_namespace'   => 'woocommerce/',
			'dequeue_off_shop_shortcode_tags'    => array(),
			'dequeue_off_shop_style_handles'     => array(),
			'dequeue_off_shop_script_handles'    => array(),
			'dequeue_off_shop_keep_cart_fragments' => false,
			'dequeue_off_shop_keep_script_handles' => array( 'wc-cart-fragments' ),
			'cart_fragments_allowed_on'          => array( 'shop', 'product', 'cart', 'checkout', 'account' ),
		),
	),
);
```

## License

MIT