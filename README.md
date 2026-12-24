# WP Tidy

**WP Tidy** is a Composer package of WordPress tweaks for security, core cleanup, login, and common plugins. One class per tweak. **Every module defaults on** after `Plugin::init()`; themes turn features off with `apply_filters( 'wp_tidy_config', … )` when a site should not run them.

Namespace: `CodeSoup\Wp_Tidy\`. Composer **classmap** autoload on `src/`.

**Detailed reference** (hooks, risks, nested option keys, defaults): **[docs/catalog.md](./docs/catalog.md)**

## Install

```bash
composer require code-soup/wp-tidy
```

## Bootstrap

```php
\CodeSoup\Wp_Tidy\Plugin::init();
```

Call from the theme or a must-use plugin after Composer autoload is available (e.g. theme `functions.php`).

## Config

Defaults come from `CodeSoup\Wp_Tidy\Config::defaults()`. At boot, `Config::load()` applies:

```php
apply_filters( 'wp_tidy_config', $defaults );
```

Register your callback **before** `Plugin::init()`. Return the defaults array with `modules.*` toggles and nested keys changed. List arrays (handles, routes, etc.) are **replaced** when you set them, not merged item-by-item. Chain multiple callbacks with explicit priorities if needed.

Nested options live under top-level keys `security`, `core`, `login`, `cleanup`, and `plugin_mods` — see [catalog.md](./docs/catalog.md).

Do not edit `vendor/code-soup/wp-tidy` or fork the package for per-site toggles.

### Order of operations

1. Register `add_filter( 'wp_tidy_config', … )` in the theme or mu-plugin.
2. Call `Plugin::init()` (typically from `functions.php`).
3. On `plugins_loaded` priority **5**, wp-tidy runs `Config::load()` and registers enabled tweaks.

If `plugins_loaded` already fired when you call `Plugin::init()`, config loads immediately — your filter must already be registered.

### Example

```php
add_filter( 'wp_tidy_config', function ( array $config ) {
	$config['modules']['security.block_author_enumeration'] = false;
	$config['modules']['security.disable_password_reset']     = false;
	$config['modules']['cleanup.disable_feeds']               = false;

	$config['core']['jpeg_quality'] = 82;

	$config['login']['logo_path'] = get_theme_file_path( 'assets/logo.svg' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		foreach ( array_keys( $config['modules'] ) as $key ) {
			if ( str_starts_with( $key, 'plugin_mods.woocommerce.' ) ) {
				$config['modules'][ $key ] = false;
			}
		}
	}

	return $config;
} );
```

## Modules

All `modules.*` toggles default **on**. Set a key to `false` in `wp_tidy_config` to disable.

### Security

| Module | What it does |
|--------|--------------|
| `security.block_author_enumeration` | Redirect logged-out visitors from author archive URLs to the home page. |
| `security.remove_rest_users` | Hide WordPress user endpoints in the REST API from logged-out visitors. |
| `security.block_rest_discovery` | Return 404 for public REST index URLs (`/wp-json/`, namespace indexes). |
| `security.oembed_remove_author` | Remove author fields from oEmbed JSON when your content is embedded elsewhere. |
| `security.feed_anonymize_author` | Show the site name instead of author names in RSS/Atom feed items. |
| `security.login_generic_errors` | Show one generic message on failed login instead of hinting which field was wrong. |
| `security.disable_user_sitemap` | Stop WordPress core from listing user/author URLs in its XML sitemap. |
| `security.disable_password_reset` | Disable self-service “lost password” email reset. |

### Core

| Module | What it does |
|--------|--------------|
| `core.disable_xmlrpc` | Turn off the legacy XML-RPC endpoint. |
| `core.disable_wp_sitemaps` | Disable WordPress core XML sitemaps (use an SEO plugin if you need sitemaps). |
| `core.disable_random_content_redirect` | Disable WordPress 7.2+ `/random/` URLs that redirect to arbitrary site content (on by default for agency sites). |
| `core.enable_svg_upload` | Allow SVG uploads in the Media Library with basic checks. |
| `core.slug_underscores_to_dashes` | Use hyphens instead of underscores in auto-generated post slugs. |
| `core.jpeg_quality` | Apply `core.jpeg_quality` when WordPress saves JPEG images. |
| `core.classic_widgets` | Use the classic widgets admin instead of the block widgets editor. |

### Cleanup

| Module | What it does |
|--------|--------------|
| `cleanup.wp_head` | Strip generator, RSD, shortlink, and similar tags from HTML `<head>`. |
| `cleanup.disable_emojis` | Stop loading emoji scripts, styles, and TinyMCE emoji support on the front end. |
| `cleanup.dequeue_jquery_logged_out` | Do not load jQuery for visitors who are not logged in. |
| `cleanup.dequeue_block_styles` | Remove default block library CSS on the front end. |
| `cleanup.disable_global_styles` | Turn off theme.json global styles output on the front end. |
| `cleanup.disable_feeds` | Turn off RSS/Atom feeds so feed URLs return 404. |
| `cleanup.remove_rel_canonical` | Remove WordPress’s default `rel="canonical"` link from the page head. |
| `cleanup.disable_oembed_routes` | Disable oEmbed REST routes and related discovery tags. |
| `cleanup.print_styles_strip` | Remove listed style handles from WordPress “print styles” output. |
| `cleanup.dequeue_dashicons_guests` | Stop loading the Dashicons icon font for logged-out visitors. |
| `cleanup.deregister_wp_embed` | Unload the `wp-embed` script used for inline embeds on the front end. |
| `cleanup.disable_speculation_rules` | Disable browser speculation-rules prefetch hints WordPress may inject. |

### Login

| Module | What it does |
|--------|--------------|
| `login.remove_footer_links` | Hide privacy, lost password, and “back to blog” links on the login screen. |
| `login.custom_logo` | Show a custom login logo when `login.logo_path` points to a readable file (otherwise no-op). |

### Plugin mods — Yoast SEO

| Module | What it does |
|--------|--------------|
| `plugin_mods.yoast.hide_version` | Hide Yoast SEO version output in HTML. |
| `plugin_mods.yoast.disable_debug_markers` | Remove Yoast HTML comment markers around SEO output. |
| `plugin_mods.yoast.disable_json_ld` | Stop Yoast from printing JSON-LD structured data. |

### Plugin mods — Formidable Forms

| Module | What it does |
|--------|--------------|
| `plugin_mods.formidable.dequeue_front_styles` | Remove Formidable’s default front-end CSS so the theme styles forms. |

### Plugin mods — Ninja Tables

| Module | What it does |
|--------|--------------|
| `plugin_mods.ninja_tables.dequeue_assets` | Dequeue Ninja Tables Footable and builder styles. |
| `plugin_mods.ninja_tables.disable_default_styling` | Clear Ninja Tables’ bundled default styling options. |

### Plugin mods — Ninja Forms

| Module | What it does |
|--------|--------------|
| `plugin_mods.ninja_forms.dequeue_assets` | Dequeue configured Ninja Forms CSS/JS handles on the front end. |

### Plugin mods — Action Scheduler

| Module | What it does |
|--------|--------------|
| `plugin_mods.action_scheduler.cleanup` | Run a daily purge of old completed Action Scheduler actions and orphan data. |

### Plugin mods — WooCommerce

| Module | What it does |
|--------|--------------|
| `plugin_mods.woocommerce.disable_default_styles` | Stop WooCommerce from registering bundled storefront CSS. |
| `plugin_mods.woocommerce.remove_single_summary_hooks` | On single product, remove sale badge, star rating, and/or SKU meta per config. |
| `plugin_mods.woocommerce.remove_product_tabs` | Remove selected tabs (reviews, shipping, additional information) on single product. |
| `plugin_mods.woocommerce.remove_cart_collaterals` | On cart, unhook cross-sells and default totals collateral. |
| `plugin_mods.woocommerce.hide_paid_shipping_when_free` | At checkout, hide paid shipping rates when free shipping qualifies. |
| `plugin_mods.woocommerce.dequeue_assets_off_shop` | Dequeue WooCommerce CSS/JS off shop/cart/checkout/account routes (with shortcode/block exceptions). |
| `plugin_mods.woocommerce.disable_marketplace_suggestions` | Turn off WooCommerce admin marketplace extension suggestions. |
| `plugin_mods.woocommerce.trim_admin_marketing_menu` | Remove Marketing hub; keep Coupons under WooCommerce. |
| `plugin_mods.woocommerce.limit_cart_fragments` | Limit `wc-cart-fragments` script data to configured storefront routes. |
| `plugin_mods.woocommerce.disable_brands_feature` | Disable WooCommerce core Brands (WC 9.6+) when unused. |

### Plugin mods — Gravity Forms

| Module | What it does |
|--------|--------------|
| `plugin_mods.gravity_forms.disable_css` | Stop Gravity Forms from loading its default form CSS. |

### Plugin mods — generic

| Module | What it does |
|--------|--------------|
| `plugin_mods.dequeue_styles` | Dequeue arbitrary plugin style handles listed under `plugin_mods.dequeue_styles.handles`. |

## License

MIT