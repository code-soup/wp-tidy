# wp-tidy

Small, opt-in WordPress tweaks (security, core, cleanup, login, plugin mods). One class per tweak; enable via `apply_filters( 'wp_tidy_config', … )`.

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

**Login logo** — enable the module **and** set a readable absolute path

```php
add_filter( 'wp_tidy_config', function ( array $config ) {
	$config['modules']['login.custom_logo'] = true;
	$config['login']['logo_path']            = '/var/www/site/wp-content/themes/my-theme/assets/logo.svg';
	$config['login']['logo_link_url']        = null; // home URL
	$config['login']['logo_link_title']      = null; // site name
	return $config;
} );
```

Details: [Login logo config](./docs/extraction-catalog.md#login-logo-config).

**Full site-style filter** (FZWL WooCommerce + common security; adjust paths and toggles per site)

```php
add_filter( 'wp_tidy_config', function ( array $config ) {
	$config['modules']['security.block_author_enumeration'] = true;
	$config['modules']['security.disable_password_reset']   = true;

	$config['modules']['plugin_mods.woocommerce.disable_default_styles']       = true;
	$config['modules']['plugin_mods.woocommerce.remove_single_summary_hooks']  = true;
	$config['modules']['plugin_mods.woocommerce.remove_product_tabs']          = true;
	$config['modules']['plugin_mods.woocommerce.remove_cart_collaterals']        = true;
	$config['modules']['plugin_mods.woocommerce.hide_paid_shipping_when_free'] = true;

	$config['modules']['cleanup.dequeue_block_styles'] = true;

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

Top-level keys: `modules`, `security`, `core`, `login`, `cleanup`, `plugin_mods`. Module toggles live under `modules` using dot IDs; options use nested arrays as below. Defaults match `Config::defaults()` in the package.

### `modules` — toggles (`true` = on, `false` = off)

#### Security

| Module key | Default | Docs |
|------------|---------|------|
| `modules['security.block_author_enumeration']` | `true` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.remove_rest_users']` | `true` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.block_rest_discovery']` | `true` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.oembed_remove_author']` | `true` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.feed_anonymize_author']` | `true` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.login_generic_errors']` | `true` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.disable_user_sitemap']` | `true` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |
| `modules['security.disable_password_reset']` | `false` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |

#### Core

| Module key | Default | Docs |
|------------|---------|------|
| `modules['core.disable_xmlrpc']` | `true` | [Group 2 — Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.disable_wp_sitemaps']` | `false` | [Group 2 — Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.enable_svg_upload']` | `false` | [Group 2 — Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.slug_underscores_to_dashes']` | `true` | [Group 2 — Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.jpeg_quality']` | `false` | [Group 2 — Core](./docs/extraction-catalog.md#group-2-core) |
| `modules['core.classic_widgets']` | `false` | [Group 2 — Core](./docs/extraction-catalog.md#group-2-core) |

#### Cleanup

| Module key | Default | Docs |
|------------|---------|------|
| `modules['cleanup.wp_head']` | `true` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_emojis']` | `true` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.dequeue_jquery_logged_out']` | `false` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.dequeue_block_styles']` | `true` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_global_styles']` | `true` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_feeds']` | `false` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.remove_rel_canonical']` | `false` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_oembed_routes']` | `true` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.print_styles_strip']` | `false` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.dequeue_dashicons_guests']` | `false` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.deregister_wp_embed']` | `false` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |
| `modules['cleanup.disable_speculation_rules']` | `false` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) |

#### Login

| Module key | Default | Docs |
|------------|---------|------|
| `modules['login.remove_footer_links']` | `true` | [Group 4 — Login](./docs/extraction-catalog.md#group-4-login) |
| `modules['login.custom_logo']` | `false` | [Login logo](./docs/extraction-catalog.md#login-logo-config) |

#### Plugin mods — Yoast

| Module key | Default | Docs |
|------------|---------|------|
| `modules['plugin_mods.yoast.hide_version']` | `false` | [Yoast](./docs/extraction-catalog.md#plugin-mods-yoast) |
| `modules['plugin_mods.yoast.disable_debug_markers']` | `false` | [Yoast](./docs/extraction-catalog.md#plugin-mods-yoast) |
| `modules['plugin_mods.yoast.disable_json_ld']` | `false` | [Yoast](./docs/extraction-catalog.md#plugin-mods-yoast) |

#### Plugin mods — Formidable

| Module key | Default | Docs |
|------------|---------|------|
| `modules['plugin_mods.formidable.dequeue_front_styles']` | `false` | [Formidable](./docs/extraction-catalog.md#plugin-mods-formidable) |

#### Plugin mods — Ninja Tables

| Module key | Default | Docs |
|------------|---------|------|
| `modules['plugin_mods.ninja_tables.dequeue_assets']` | `false` | [Ninja Tables](./docs/extraction-catalog.md#plugin-mods-ninja-tables) |
| `modules['plugin_mods.ninja_tables.disable_default_styling']` | `false` | [Ninja Tables](./docs/extraction-catalog.md#plugin-mods-ninja-tables) |

#### Plugin mods — Ninja Forms

| Module key | Default | Docs |
|------------|---------|------|
| `modules['plugin_mods.ninja_forms.dequeue_assets']` | `false` | [Ninja Forms](./docs/extraction-catalog.md#plugin-mods-ninja-forms) |

#### Plugin mods — Action Scheduler

| Module key | Default | Docs |
|------------|---------|------|
| `modules['plugin_mods.action_scheduler.cleanup']` | `false` | [Action Scheduler](./docs/extraction-catalog.md#plugin-mods-action-scheduler) |

#### Plugin mods — WooCommerce

| Module key | Default | Docs |
|------------|---------|------|
| `modules['plugin_mods.woocommerce.disable_default_styles']` | `false` | [disable_default_styles](./docs/extraction-catalog.md#plugin-mods-woocommerce-disable-default-styles) |
| `modules['plugin_mods.woocommerce.remove_single_summary_hooks']` | `false` | [remove_single_summary_hooks](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-single-summary-hooks) |
| `modules['plugin_mods.woocommerce.remove_product_tabs']` | `false` | [remove_product_tabs](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-product-tabs) |
| `modules['plugin_mods.woocommerce.remove_cart_collaterals']` | `false` | [remove_cart_collaterals](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-cart-collaterals) |
| `modules['plugin_mods.woocommerce.hide_paid_shipping_when_free']` | `false` | [hide_paid_shipping_when_free](./docs/extraction-catalog.md#plugin-mods-woocommerce-hide-paid-shipping-when-free) |
| `modules['plugin_mods.woocommerce.dequeue_assets_off_shop']` | `false` | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `modules['plugin_mods.woocommerce.disable_marketplace_suggestions']` | `true` | [disable_marketplace_suggestions](./docs/extraction-catalog.md#plugin-mods-woocommerce-disable-marketplace-suggestions) |
| `modules['plugin_mods.woocommerce.trim_admin_marketing_menu']` | `false` | [trim_admin_marketing_menu](./docs/extraction-catalog.md#plugin-mods-woocommerce-trim-admin-marketing-menu) |
| `modules['plugin_mods.woocommerce.limit_cart_fragments']` | `false` | [limit_cart_fragments](./docs/extraction-catalog.md#plugin-mods-woocommerce-limit-cart-fragments) |
| `modules['plugin_mods.woocommerce.disable_brands_feature']` | `false` | [disable_brands_feature](./docs/extraction-catalog.md#plugin-mods-woocommerce-disable-brands-feature) |

#### Plugin mods — Gravity Forms

| Module key | Default | Docs |
|------------|---------|------|
| `modules['plugin_mods.gravity_forms.disable_css']` | `false` | [Gravity Forms](./docs/extraction-catalog.md#plugin-mods-gravity-forms) |

#### Plugin mods — generic dequeue

| Module key | Default | Docs |
|------------|---------|------|
| `modules['plugin_mods.dequeue_styles']` | `false` | [Generic dequeues](./docs/extraction-catalog.md#plugin-mods-dequeue-styles) |

### `security` options

| Key | Default | Docs |
|-----|---------|------|
| `security['rest_discovery_extra_routes']` | `[]` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |
| `security['login_error_message']` | `'Invalid username or password.'` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |
| `security['log_author_enumeration']` | `false` | [Group 1 — Security](./docs/extraction-catalog.md#group-1-security) |

### `core` options

| Key | Default | Docs |
|-----|---------|------|
| `core['jpeg_quality']` | `100` | [Group 2 — Core](./docs/extraction-catalog.md#group-2-core) (used when `modules['core.jpeg_quality']` is `true`) |

### `login` options

| Key | Default | Docs |
|-----|---------|------|
| `login['logo_path']` | `''` | [Login logo](./docs/extraction-catalog.md#login-logo-config) |
| `login['logo_link_url']` | `null` | [Login logo](./docs/extraction-catalog.md#login-logo-config) |
| `login['logo_link_title']` | `null` | [Login logo](./docs/extraction-catalog.md#login-logo-config) |

### `cleanup` options

| Key | Default | Docs |
|-----|---------|------|
| `cleanup['print_styles_handles']` | `core-block-supports`, `core-block-supports-duotone`, `global-styles`, `wp-img-auto-sizes-contain` | [Group 3 — Cleanup](./docs/extraction-catalog.md#group-3-cleanup) (used when `modules['cleanup.print_styles_strip']` is `true`) |

### `plugin_mods` options

| Key | Default | Docs |
|-----|---------|------|
| `plugin_mods['formidable']['style_handles']` | `['formidable']` | [Formidable](./docs/extraction-catalog.md#plugin-mods-formidable) |
| `plugin_mods['formidable']['dequeue_priority']` | `1001` | [Formidable](./docs/extraction-catalog.md#plugin-mods-formidable) |
| `plugin_mods['formidable']['dequeue_mode']` | `'always'` | [Formidable](./docs/extraction-catalog.md#plugin-mods-formidable) |
| `plugin_mods['ninja_tables']['style_handles']` | Footable + builder handles | [Ninja Tables](./docs/extraction-catalog.md#plugin-mods-ninja-tables) |
| `plugin_mods['ninja_tables']['dequeue_priority']` | `100` | [Ninja Tables](./docs/extraction-catalog.md#plugin-mods-ninja-tables) |
| `plugin_mods['ninja_forms']['style_handles']` | `[]` | [Ninja Forms](./docs/extraction-catalog.md#plugin-mods-ninja-forms) |
| `plugin_mods['ninja_forms']['script_handles']` | `[]` | [Ninja Forms](./docs/extraction-catalog.md#plugin-mods-ninja-forms) |
| `plugin_mods['ninja_forms']['dequeue_priority']` | `100` | [Ninja Forms](./docs/extraction-catalog.md#plugin-mods-ninja-forms) |
| `plugin_mods['dequeue_styles']['handles']` | `[]` | [Generic dequeues](./docs/extraction-catalog.md#plugin-mods-dequeue-styles) |
| `plugin_mods['dequeue_styles']['priority']` | `100` | [Generic dequeues](./docs/extraction-catalog.md#plugin-mods-dequeue-styles) |
| `plugin_mods['action_scheduler']['retention_days']` | `7` | [Action Scheduler](./docs/extraction-catalog.md#plugin-mods-action-scheduler) |
| `plugin_mods['action_scheduler']['hook']` | `wp_tidy_action_scheduler_cleanup` | [Action Scheduler](./docs/extraction-catalog.md#plugin-mods-action-scheduler) |
| `plugin_mods['woocommerce']['single_summary_remove']` | `sale_flash`, `rating`, `meta` | [remove_single_summary_hooks](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-single-summary-hooks) |
| `plugin_mods['woocommerce']['product_tabs_remove']` | `reviews`, `shipping`, `additional_information` | [remove_product_tabs](./docs/extraction-catalog.md#plugin-mods-woocommerce-remove-product-tabs) |
| `plugin_mods['woocommerce']['free_shipping_rate_id_contains']` | `free_shipping` | [hide_paid_shipping_when_free](./docs/extraction-catalog.md#plugin-mods-woocommerce-hide-paid-shipping-when-free) |
| `plugin_mods['woocommerce']['paid_shipping_rate_id_contains']` | `['flat_rate']` | [hide_paid_shipping_when_free](./docs/extraction-catalog.md#plugin-mods-woocommerce-hide-paid-shipping-when-free) |
| `plugin_mods['woocommerce']['dequeue_off_shop_priority']` | `99` | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_respect_shortcodes']` | `true` | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_respect_blocks']` | `true` | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_block_namespace']` | `woocommerce/` | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_shortcode_tags']` | `[]` (built-in WC list when empty) | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_style_handles']` | `[]` (package defaults when empty) | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_script_handles']` | `[]` (package defaults when empty) | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_keep_cart_fragments']` | `false` | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['dequeue_off_shop_keep_script_handles']` | `['wc-cart-fragments']` | [dequeue_assets_off_shop](./docs/extraction-catalog.md#plugin-mods-woocommerce-dequeue-assets-off-shop) |
| `plugin_mods['woocommerce']['cart_fragments_allowed_on']` | `shop`, `product`, `cart`, `checkout`, `account` | [limit_cart_fragments](./docs/extraction-catalog.md#plugin-mods-woocommerce-limit-cart-fragments) |

### Example: full default shape

```php
// Illustrative structure — see Config::defaults() in the package for the canonical source.
return array(
	'modules'     => array(
		'security.block_author_enumeration' => true,
		// …every module key from the tables above…
		'plugin_mods.woocommerce.hide_paid_shipping_when_free' => false,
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