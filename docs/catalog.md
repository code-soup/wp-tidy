# Module catalog

Single source of truth for every `modules.*` toggle and nested `wp_tidy_config` options. Onboarding: **[README](../README.md)**.

**Defaults:** every `modules.*` entry is **on** unless your theme sets it to `false` via `apply_filters( 'wp_tidy_config', … )`.

**WordPress 7.2 core:** `core.disable_random_content_redirect` turns off the core `/random/` content-discovery redirect (harmless on older WordPress versions).

---

## Security

| Module | What it does |
|--------|--------------|
| `security.block_author_enumeration` | Logged-out author archives redirect to the home page (301). |
| `security.remove_rest_users` | `/wp/v2/users` and related user routes hidden for logged-out REST clients. |
| `security.block_rest_discovery` | Public REST discovery/index URLs return 404. |
| `security.oembed_remove_author` | Author fields stripped from oEmbed JSON responses. |
| `security.feed_anonymize_author` | Feed items show the site name instead of post author names. |
| `security.login_generic_errors` | Failed logins show one generic error string. |
| `security.disable_user_sitemap` | Core XML sitemap provider for users is removed. |
| `security.disable_password_reset` | `allow_password_reset` is false; no lost-password emails. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `security.block_author_enumeration` | on | `template_redirect` (author + logged-out) | Breaks intentional public author archives for guests. |
| `security.remove_rest_users` | on | `rest_endpoints` | Public apps that list WP users via REST will break for guests. |
| `security.block_rest_discovery` | on | `rest_authentication_errors`, route handling on index paths | Integrations that crawl `/wp-json/` discovery may fail; use `security.rest_discovery_extra_routes` only for extra prefixes. |
| `security.oembed_remove_author` | on | `oembed_response_data` | None typical. |
| `security.feed_anonymize_author` | on | `the_author`, feed filters | Hides real author names in syndicated feeds. |
| `security.login_generic_errors` | on | `login_errors`, `wp_login_failed` | Slightly less specific UX for legitimate users. |
| `security.disable_user_sitemap` | on | `wp_sitemaps_add_provider` | Reduces user URL exposure in core sitemaps. |
| `security.disable_password_reset` | on | `allow_password_reset` | **Turn off** on sites that need email password recovery. |

### Security — nested options (not modules)

| Key | Default | What it does |
|-----|---------|--------------|
| `security.rest_discovery_extra_routes` | `[]` | Additional REST URL path prefixes to treat like blocked discovery indexes (404). |
| `security.login_error_message` | `Invalid username or password.` | Wording shown for any failed login when generic errors are enabled. |
| `security.log_author_enumeration` | `false` | When true, logs blocked author-enumeration attempts. |

---

## Core

| Module | What it does |
|--------|--------------|
| `core.disable_xmlrpc` | XML-RPC is disabled. |
| `core.disable_wp_sitemaps` | Core `wp_sitemaps` XML sitemaps are turned off. |
| `core.disable_random_content_redirect` | WordPress 7.2+ `/random/` redirect to random public content is disabled. |
| `core.enable_svg_upload` | SVG allowed in Media Library with MIME/filetype checks. |
| `core.slug_underscores_to_dashes` | Auto-generated titles/slugs favor hyphens over underscores. |
| `core.jpeg_quality` | JPEG save quality follows `core.jpeg_quality`. |
| `core.classic_widgets` | Block widgets editor disabled; classic widgets screen used. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `core.disable_xmlrpc` | on | `xmlrpc_enabled`, `wp_xmlrpc_server_class` | Breaks remote publishing/clients that need XML-RPC. |
| `core.disable_wp_sitemaps` | on | `wp_sitemaps_enabled` | **Turn off** if you rely on core sitemaps without Yoast or similar. |
| `core.disable_random_content_redirect` | on | `wp_enable_random_content_redirect` | **Turn off** only if the site should expose core random content discovery URLs. |
| `core.enable_svg_upload` | on | `upload_mimes`, `wp_check_filetype_and_ext`, admin script | SVG upload increases XSS risk if untrusted users can upload — restrict caps. |
| `core.slug_underscores_to_dashes` | on | `sanitize_title` | May surprise editors used to underscore slugs. |
| `core.jpeg_quality` | on | `jpeg_quality`, `wp_editor_set_quality` | Lower quality saves space but reduces fidelity. |
| `core.classic_widgets` | on | `use_widgets_block_editor`, `gutenberg_use_widgets_block_editor` | Sites that want block widgets should disable this module. |

### Core — nested options

| Key | Default | What it does |
|-----|---------|--------------|
| `core.jpeg_quality` | `100` | JPEG compression level (0–100) when the `core.jpeg_quality` module is on. |

---

## Cleanup

| Module | What it does |
|--------|--------------|
| `cleanup.wp_head` | Removes generator, RSD, wlwmanifest, shortlink, REST link, adjacent post links, and similar `<head>` noise. |
| `cleanup.disable_emojis` | Disables emoji scripts/styles, TinyMCE emoji, and related front-end emoji loading. |
| `cleanup.dequeue_jquery_logged_out` | jQuery is not enqueued for logged-out visitors. |
| `cleanup.dequeue_block_styles` | Dequeues block library / related front-end block CSS handles. |
| `cleanup.disable_global_styles` | Disables theme.json global styles and related SVG filter hooks on the front end. |
| `cleanup.disable_feeds` | Feeds return 404; feed rewrite rules are stripped. |
| `cleanup.remove_rel_canonical` | Core `rel_canonical` output is removed from `<head>`. |
| `cleanup.disable_oembed_routes` | oEmbed REST routes and oEmbed discovery are disabled. |
| `cleanup.print_styles_strip` | Configured handles are removed from WordPress print-styles output. |
| `cleanup.dequeue_dashicons_guests` | Dashicons stylesheet is dequeued for logged-out visitors. |
| `cleanup.deregister_wp_embed` | `wp-embed` script is deregistered on the front end. |
| `cleanup.disable_speculation_rules` | Speculation-rules prefetch configuration is nulled. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `cleanup.wp_head` | on | `remove_action` on `wp_head` | Rare; ensure theme does not depend on removed tags. |
| `cleanup.disable_emojis` | on | `emoji_svg_url`, `wp_enqueue_scripts`, TinyMCE filters | Emoji may not render in older browsers without polyfills. |
| `cleanup.dequeue_jquery_logged_out` | on | `wp_enqueue_scripts` | **Breaks** front-end scripts that require jQuery for guests. |
| `cleanup.dequeue_block_styles` | on | `wp_enqueue_scripts` | Block content may look unstyled until the theme replaces CSS. |
| `cleanup.disable_global_styles` | on | `wp_enqueue_scripts`, `wp_footer` | Same as block styles; affects global style presets. |
| `cleanup.disable_feeds` | on | `do_feed*`, `feed_links`, rewrite rules | **Turn off** if subscribers or integrations need RSS/Atom. |
| `cleanup.remove_rel_canonical` | on | `remove_action( 'wp_head', 'rel_canonical' )` | Only safe when another plugin outputs canonical URLs. |
| `cleanup.disable_oembed_routes` | on | `rest_endpoints`, discovery tags | oEmbed consumers may not discover embed endpoints. |
| `cleanup.print_styles_strip` | on | `print_styles_array` | Listed handles never print; verify theme coverage. |
| `cleanup.dequeue_dashicons_guests` | on | `wp_enqueue_scripts` | Icons missing if guest UI expects Dashicons. |
| `cleanup.deregister_wp_embed` | on | `wp_enqueue_scripts` | Inline embed script behaviors on front may break. |
| `cleanup.disable_speculation_rules` | on | `wp_speculation_rules_configuration` | Disables WP core prefetch speculation hints. |

### Cleanup — nested options

| Key | Default | What it does |
|-----|---------|--------------|
| `cleanup.print_styles_handles` | `core-block-supports`, `core-block-supports-duotone`, `global-styles`, `wp-img-auto-sizes-contain` | Style handle names stripped when `cleanup.print_styles_strip` is on. |

---

## Login

| Module | What it does |
|--------|--------------|
| `login.remove_footer_links` | Privacy, lost password, back-to-blog, and separator links hidden on `wp-login.php`. |
| `login.custom_logo` | Custom logo from `login.logo_path` when the path is non-empty and readable. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `login.remove_footer_links` | on | `login_footer` filters | Lost-password link hidden even if password reset is enabled elsewhere — align with `security.disable_password_reset`. |
| `login.custom_logo` | on | `login_enqueue_scripts`, `login_headerurl`, `login_headertext` | No visual change until `login.logo_path` is set. |

### Login — nested options

| Key | Default | What it does |
|-----|---------|--------------|
| `login.logo_path` | `''` | Absolute filesystem path to the login logo image; must be readable. |
| `login.logo_link_url` | `null` | URL the login logo links to; `null` uses the site home URL. |
| `login.logo_link_title` | `null` | Accessible title for the logo link; `null` uses the site name. |

SVG logos may be inlined; raster formats use a data URI where needed.

---

## Plugin mods — Yoast SEO

| Module | What it does |
|--------|--------------|
| `plugin_mods.yoast.hide_version` | Yoast version strings hidden in HTML output. |
| `plugin_mods.yoast.disable_debug_markers` | Yoast HTML comment debug markers disabled. |
| `plugin_mods.yoast.disable_json_ld` | Yoast JSON-LD structured data output disabled. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `plugin_mods.yoast.hide_version` | on | `wpseo_hide_version` | None typical. |
| `plugin_mods.yoast.disable_debug_markers` | on | `wpseo_debug_markers` → false | None typical. |
| `plugin_mods.yoast.disable_json_ld` | on | `wpseo_json_ld_output` → false | **Turn off** if you depend on Yoast JSON-LD and have no replacement. |

---

## Plugin mods — Formidable Forms

| Module | What it does |
|--------|--------------|
| `plugin_mods.formidable.dequeue_front_styles` | Default Formidable front-end CSS dequeued per configured handles and mode. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `plugin_mods.formidable.dequeue_front_styles` | on | `wp_enqueue_scripts` (priority from config) | Forms look unstyled until the theme supplies CSS. |

| Key | Default | What it does |
|-----|---------|--------------|
| `plugin_mods.formidable.style_handles` | `formidable` | CSS handles to dequeue when the module is on. |
| `plugin_mods.formidable.dequeue_priority` | `1001` | Hook priority for the dequeue callback. |
| `plugin_mods.formidable.dequeue_mode` | `always` | `always` or `when_no_form_on_page` — skip dequeue when a Formidable form is on the current page. |

---

## Plugin mods — Ninja Tables

| Module | What it does |
|--------|--------------|
| `plugin_mods.ninja_tables.dequeue_assets` | Footable and Ninja Tables builder styles dequeued/deregistered. |
| `plugin_mods.ninja_tables.disable_default_styling` | Bundled default styling library options cleared. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `plugin_mods.ninja_tables.dequeue_assets` | on | `wp_enqueue_scripts` | Tables unstyled until theme CSS covers Ninja Tables markup. |
| `plugin_mods.ninja_tables.disable_default_styling` | on | Ninja Tables option filters | Visual defaults from the plugin no longer apply. |

| Key | Default | What it does |
|-----|---------|--------------|
| `plugin_mods.ninja_tables.style_handles` | `footable_styles-css`, `ninja_table_builder_style-css` | Style handles to dequeue. |
| `plugin_mods.ninja_tables.dequeue_priority` | `100` | Hook priority for asset dequeue. |

---

## Plugin mods — Ninja Forms

| Module | What it does |
|--------|--------------|
| `plugin_mods.ninja_forms.dequeue_assets` | Configured Ninja Forms CSS/JS handles dequeued on the front end. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `plugin_mods.ninja_forms.dequeue_assets` | on | `wp_enqueue_scripts` | Empty handle lists = no assets removed; set handles per site. |

| Key | Default | What it does |
|-----|---------|--------------|
| `plugin_mods.ninja_forms.style_handles` | `[]` | CSS handles to dequeue (set per site, e.g. `display-structure`, `nf-display`). |
| `plugin_mods.ninja_forms.script_handles` | `[]` | JS handles to dequeue. |
| `plugin_mods.ninja_forms.dequeue_priority` | `100` | Hook priority for asset dequeue. |

---

## Plugin mods — Action Scheduler

| Module | What it does |
|--------|--------------|
| `plugin_mods.action_scheduler.cleanup` | Daily purge of complete/failed/canceled actions older than retention; prunes orphan logs/claims. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `plugin_mods.action_scheduler.cleanup` | on | Recurring Action Scheduler hook from `plugin_mods.action_scheduler.hook` | When migrating from a theme hook (e.g. `hp_action_scheduler_cleanup`), unschedule the old action once so two jobs do not run. |

| Key | Default | What it does |
|-----|---------|--------------|
| `plugin_mods.action_scheduler.retention_days` | `7` | Delete actions older than this many days. |
| `plugin_mods.action_scheduler.hook` | `wp_tidy_action_scheduler_cleanup` | Recurring Action Scheduler hook name for the cleanup job. |

---

## Plugin mods — WooCommerce

| Module | What it does |
|--------|--------------|
| `plugin_mods.woocommerce.disable_default_styles` | Bundled WooCommerce storefront CSS not registered. |
| `plugin_mods.woocommerce.remove_single_summary_hooks` | Selected single-product summary callbacks removed (sale flash, rating, meta). |
| `plugin_mods.woocommerce.remove_product_tabs` | Selected product tabs unset on single product. |
| `plugin_mods.woocommerce.remove_cart_collaterals` | Cart cross-sells and default totals collateral unhooked. |
| `plugin_mods.woocommerce.hide_paid_shipping_when_free` | Paid shipping rates hidden when a free-shipping rate qualifies at checkout. |
| `plugin_mods.woocommerce.dequeue_assets_off_shop` | WC CSS/JS dequeued off shop routes except configured shortcode/block pages. |
| `plugin_mods.woocommerce.disable_marketplace_suggestions` | Admin marketplace suggestions disabled. |
| `plugin_mods.woocommerce.trim_admin_marketing_menu` | Marketing top-level menu removed; Coupons stay under WooCommerce. |
| `plugin_mods.woocommerce.limit_cart_fragments` | `wc-cart-fragments` script data limited to configured route contexts. |
| `plugin_mods.woocommerce.disable_brands_feature` | Core Brands feature (WC 9.6+) disabled when unused. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `plugin_mods.woocommerce.disable_default_styles` | on | `woocommerce_enqueue_styles` → empty array | Storefront unstyled unless theme replaces WC CSS. |
| `plugin_mods.woocommerce.remove_single_summary_hooks` | on | `wp` (20) + `remove_action` on summary hooks | Hides badge, ratings, meta visitors may expect; invalid piece IDs ignored. |
| `plugin_mods.woocommerce.remove_product_tabs` | on | `woocommerce_product_tabs` (98) | Reviews/shipping/attributes tabs gone unless theme replaces them. |
| `plugin_mods.woocommerce.remove_cart_collaterals` | on | `wp` (20) when `is_cart()` | Default cart sidebar cross-sells and totals markup removed. |
| `plugin_mods.woocommerce.hide_paid_shipping_when_free` | on | `woocommerce_package_rates` (10) | Customers cannot pick paid shipping when free qualifies; tune ID substrings per zone. |
| `plugin_mods.woocommerce.dequeue_assets_off_shop` | on | `wp_enqueue_scripts` (priority from config) | Mini-cart/add-to-cart on content pages may break unless keep-lists/shortcode detection cover them. |
| `plugin_mods.woocommerce.disable_marketplace_suggestions` | on | `woocommerce_allow_marketplace_suggestions` → false | Admin-only; teams wanting in-dashboard promos should disable. |
| `plugin_mods.woocommerce.trim_admin_marketing_menu` | on | `admin_menu` (999), `woocommerce_register_post_type_shop_coupon` (20) | Marketing hub workflows unavailable; WC Admin still loads for other features. |
| `plugin_mods.woocommerce.limit_cart_fragments` | on | `woocommerce_get_script_data` (10) | Header mini-cart on blog/content pages stops live-updating unless contexts expanded. |
| `plugin_mods.woocommerce.disable_brands_feature` | on | `woocommerce_feature_brands_enabled`, `woocommerce_should_load_brands_styles`, `pre_option_wc_feature_woocommerce_brands_enabled` | **Turn off** if core Brands are used; flush permalinks after enable if brand URLs changed. |

**Related (not a Woo module):** dequeue `wc-blocks-style` via `cleanup.dequeue_block_styles`.

### WooCommerce — nested options

| Key | Default | What it does |
|-----|---------|--------------|
| `plugin_mods.woocommerce.single_summary_remove` | `sale_flash`, `rating`, `meta` | Piece IDs to remove from single product templates. |
| `plugin_mods.woocommerce.product_tabs_remove` | `reviews`, `shipping`, `additional_information` | Tab array keys to `unset` on single product. |
| `plugin_mods.woocommerce.free_shipping_rate_id_contains` | `free_shipping` | Substring match on rate IDs that count as “free shipping present”. |
| `plugin_mods.woocommerce.paid_shipping_rate_id_contains` | `flat_rate` | Substrings for paid rates removed when free shipping qualifies. |
| `plugin_mods.woocommerce.dequeue_off_shop_priority` | `99` | Priority for off-shop asset dequeue. |
| `plugin_mods.woocommerce.dequeue_off_shop_respect_shortcodes` | `true` | Skip dequeue when configured WC shortcodes appear on the page. |
| `plugin_mods.woocommerce.dequeue_off_shop_respect_blocks` | `true` | Skip dequeue when blocks in `dequeue_off_shop_block_namespace` are present. |
| `plugin_mods.woocommerce.dequeue_off_shop_block_namespace` | `woocommerce/` | Block namespace prefix that counts as storefront content. |
| `plugin_mods.woocommerce.dequeue_off_shop_shortcode_tags` | `[]` | Extra shortcode tags to respect (empty = built-in WC list). |
| `plugin_mods.woocommerce.dequeue_off_shop_style_handles` | `[]` | Style handles to dequeue off-shop (`[]` = package built-in list). |
| `plugin_mods.woocommerce.dequeue_off_shop_script_handles` | `[]` | Script handles to dequeue off-shop (`[]` = package built-in list). |
| `plugin_mods.woocommerce.dequeue_off_shop_keep_cart_fragments` | `false` | When true, keep cart fragment script per `dequeue_off_shop_keep_script_handles`. |
| `plugin_mods.woocommerce.dequeue_off_shop_keep_script_handles` | `wc-cart-fragments` | Script handles preserved when keep flag is true. |
| `plugin_mods.woocommerce.cart_fragments_allowed_on` | `shop`, `product`, `cart`, `checkout`, `account` | Route contexts where `limit_cart_fragments` allows fragment script data. |

---

## Plugin mods — Gravity Forms

| Module | What it does |
|--------|--------------|
| `plugin_mods.gravity_forms.disable_css` | Gravity Forms default CSS disabled via `gform_disable_css`. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `plugin_mods.gravity_forms.disable_css` | on | `gform_disable_css` → true | Forms unstyled until the theme supplies Gravity Forms CSS. |

---

## Plugin mods — generic dequeue

| Module | What it does |
|--------|--------------|
| `plugin_mods.dequeue_styles` | Arbitrary plugin style handles dequeued from `plugin_mods.dequeue_styles.handles`. |

| Module | Default | Hooks | Risks |
|--------|---------|-------|-------|
| `plugin_mods.dequeue_styles` | on | `wp_enqueue_scripts` (priority from config) | Empty `handles` = no dequeue; wrong handles can break plugin UI. |

| Key | Default | What it does |
|-----|---------|--------------|
| `plugin_mods.dequeue_styles.handles` | `[]` | Plugin style handles to dequeue when the module is on. |
| `plugin_mods.dequeue_styles.priority` | `100` | Hook priority for generic style dequeue. |

---

## Adoption checklist

- [ ] `composer require code-soup/wp-tidy`
- [ ] `\CodeSoup\Wp_Tidy\Plugin::init()` from the theme or mu-plugin after autoload
- [ ] Register `wp_tidy_config` **before** `Plugin::init()`
- [ ] Turn **off** modules the site does not need (defaults are all on) and set nested keys via the filter — do not edit vendor files
- [ ] When not running WooCommerce, disable `plugin_mods.woocommerce.*` modules (see README example)