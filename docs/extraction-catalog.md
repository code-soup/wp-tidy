# WP Tidy — package scope & extraction catalog

**Package:** [code-soup/wp-tidy](https://github.com/code-soup/wp-tidy) (`~/www/codesoup/projects/wp-tidy`).  
**Consumers:** Themes (e.g. HelloPublic) keep **site-specific** behavior; generic tweaks live here.

---

## Package rules

1. **One tweak = one PHP class** under a logical group namespace. **WP naming:** `Word_Class_Name` in `class-word-class-name.php` (Composer classmap on `src/`).
2. **Config:** `apply_filters( 'wp_tidy_config', $defaults )` — all `modules.*` toggles default **on**; themes/plugins turn modules off and pass nested options.
3. **No HelloPublic-only behavior** in the package (no `public.com` hosts, no `hp/nmspc/v1`, no Public CPT rewrite lists, no custom redirect tables, no product REST routes).
4. **Theme code stays** until explicitly requested: wire `wp-tidy` alongside existing `mods-wp` / `mods-plugins`; do **not** delete or gut theme classes as part of package work.

### Explicitly **out of** `wp-tidy`

| Old ID | Reason |
|--------|--------|
| **C-01** | Security headers (HSTS, XFO, etc.) — host / infra / per-environment |
| **C-07** | Custom avatars from theme user meta |
| **CL-09** | Hide admin bar on front |
| **CL-12** | `drops` post type editor support (Public CPT) |
| **L-01** (theme SVG) | Hard-coded theme asset path — replaced by **config `login.logo_path`** (absolute filesystem path) |

### Stays in **HelloPublic theme** only (example)

- `HP_REST_Routes`, service REST, community rate limits tied to product APIs  
- `URL_Utils` / Yoast `public.com` sitemap host normalization  
- Formidable `public-urls.php`, how-to-buy redirects, `HP_Redirect`, admin URL filters, `Api_Http` (`hellopublic.com`)  
- `class-theme-cleanup.php` → **CL-08** rewrite pruning (long Public CPT allowlist), **CL-07** body classes, **CL-09**, **CL-12**  
- `class-core-modifier.php` → **C-01**, **C-07**, **C-08** lazy images  
- Embed CSP, fragment cache, template loader, etc.

---

## Logical groups in `wp-tidy`

```
CodeSoup\Wp_Tidy\
  class-plugin.php
  class-config.php
  class-registry.php
  contract/interface-tweak-interface.php
  security/   core/   cleanup/   login/     # class-*.php per tweak
  plugin-mods/
    yoast/ formidable/ ninja-tables/ ninja-forms/ action-scheduler/ woocommerce/ gravity-forms/
```

---

<a id="group-1-security"></a>

## Group 1 — Security

| Module ID | Class (sketch) | Behavior | Plain English | Default |
|-----------|----------------|----------|---------------|---------|
| `security.block_author_enumeration` | `Security\Block_Author_Enumeration` | Logged-out `is_author` → 301 home | Redirects logged-out visitors from author archive URLs to the home page. | on |
| `security.remove_rest_users` | `Security\Remove_Rest_User_Endpoints` | Hide `/wp/v2/users` for logged-out | Hides WordPress user endpoints in the REST API from logged-out visitors. | on |
| `security.block_rest_discovery` | `Security\Block_Rest_Route_Discovery` | 404 on `/wp-json/`, `/wp/v2`-style namespace indexes | Returns 404 for public REST index URLs so API namespaces are harder to browse. | on |
| `security.block_rest_discovery_extra` | *(config only)* | Extra full route prefixes to 404, e.g. custom REST namespaces | Extra REST path prefixes to block like discovery indexes (config: `security.rest_discovery_extra_routes`). | `[]` |
| `security.oembed_remove_author` | `Security\Remove_Oembed_Author_Data` | Strip author from oEmbed JSON | Removes author fields from oEmbed JSON when your content is embedded elsewhere. | on |
| `security.feed_anonymize_author` | `Security\Anonymize_Feed_Author` | Feed author → site name | Shows the site name instead of author names in RSS/Atom feed items. | on |
| `security.login_generic_errors` | `Security\Sanitize_Login_Errors` | Uniform login error string | Shows one generic message on failed login instead of hinting which field was wrong. | on |
| `security.disable_user_sitemap` | `Security\Block_User_Sitemap_Provider` | No core users sitemap provider | Stops WordPress core from listing user/author URLs in its XML sitemap. | on |
| `security.disable_password_reset` | `Security\Disable_Password_Reset` | `allow_password_reset` false | Disables self-service “lost password” email reset for everyone. | on |

**Config keys (not modules):**

| Key | Default | Plain English |
|-----|---------|---------------|
| `security.rest_discovery_extra_routes` | `[]` | Additional REST URL prefixes to return 404 like discovery indexes. |
| `security.login_error_message` | `'Invalid username or password.'` | Wording shown for any failed login when generic errors are enabled. |
| `security.log_author_enumeration` | `false` | When true, logs blocked author-enumeration attempts. |

**Risks:** Turn off `security.disable_password_reset` on sites that need email password recovery. `block_rest_discovery` and `remove_rest_users` can break integrations that rely on public REST discovery — scope overrides per site.

**Theme filter example (extra namespace index only — route stays in theme):**

```php
add_filter( 'wp_tidy_config', function ( array $c ) {
	$c['security']['rest_discovery_extra_routes'][] = '/hp/nmspc/v1';
	return $c;
} );
```

---

<a id="group-2-core"></a>

## Group 2 — Core

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `core.disable_xmlrpc` | `Core\Disable_Xml_Rpc` | Disable XML-RPC | Turns off the legacy XML-RPC endpoint. | on |
| `core.disable_wp_sitemaps` | `Core\Disable_Core_Sitemaps` | `wp_sitemaps_enabled` false | Disables WordPress core XML sitemaps (use an SEO plugin if you need sitemaps). | on |
| `core.enable_svg_upload` | `Core\Enable_Svg_Upload` | MIME + filetype + JS preview fix | Allows SVG uploads in the Media Library with basic checks. | on |
| `core.slug_underscores_to_dashes` | `Core\Slug_Underscores_To_Dashes` | `sanitize_title` dashed context | Uses hyphens instead of underscores in auto-generated post slugs. | on |
| `core.jpeg_quality` | `Core\Jpeg_Quality` | Set JPEG/editor quality | Applies `core.jpeg_quality` when WordPress saves JPEG images. | on |
| `core.classic_widgets` | `Core\Classic_Widgets` | `use_widgets_block_editor` + `gutenberg_use_widgets_block_editor` false | Uses the classic widgets admin instead of the block widgets editor. | on |

| Key | Default | Plain English |
|-----|---------|---------------|
| `core.jpeg_quality` | `100` | JPEG compression level (0–100) used when the `core.jpeg_quality` module is on. |

**Risks:** Disable `core.disable_wp_sitemaps` if you rely on core sitemaps without Yoast or similar. SVG upload increases XSS risk if untrusted users can upload — restrict caps. Lower JPEG quality saves space but reduces image fidelity.

---

<a id="group-3-cleanup"></a>

## Group 3 — Cleanup

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `cleanup.wp_head` | `Cleanup\Remove_Wp_Head_Noise` | generator, RSD, wlwmanifest, shortlink, REST link, adjacent links, etc. | Strips generator, RSD, shortlink, and similar tags from HTML `<head>`. | on |
| `cleanup.disable_emojis` | `Cleanup\Disable_Emojis` | Emoji scripts/styles/TinyMCE, `wp_enqueue_emoji_styles`, embed head script | Stops loading emoji scripts, styles, and TinyMCE emoji support on the front end. | on |
| `cleanup.dequeue_jquery_logged_out` | `Cleanup\Dequeue_Jquery_Logged_Out` | Dequeue jQuery for guests | Does not load jQuery for visitors who are not logged in. | on |
| `cleanup.dequeue_block_styles` | `Cleanup\Dequeue_Block_Library_Styles` | block library / global-styles handles | Removes default block library CSS on the front end. | on |
| `cleanup.disable_global_styles` | `Cleanup\Disable_Global_Styles` | Global styles + SVG filters hooks | Turns off theme.json global styles output on the front end. | on |
| `cleanup.disable_feeds` | `Cleanup\Disable_Feeds` | Feeds → 404; strip feed rewrites | Turns off RSS/Atom feeds so feed URLs return 404. | on |
| `cleanup.remove_rel_canonical` | `Cleanup\Remove_Rel_Canonical` | Remove core `rel_canonical` from head | Removes WordPress’s default `rel="canonical"` link from the page head. | on |
| `cleanup.disable_oembed_routes` | `Cleanup\Disable_Oembed_Routes` | oEmbed REST route + discovery off | Disables oEmbed REST routes and related discovery tags. | on |
| `cleanup.print_styles_strip` | `Cleanup\Strip_Print_Styles_Handles` | Remove handles from `print_styles_array` | Removes listed style handles from WordPress “print styles” output. | on |
| `cleanup.dequeue_dashicons_guests` | `Cleanup\Dequeue_Dashicons_Guests` | Dequeue `dashicons` for logged-out visitors | Stops loading the Dashicons icon font for logged-out visitors. | on |
| `cleanup.deregister_wp_embed` | `Cleanup\Deregister_Wp_Embed` | `wp_deregister_script( 'wp-embed' )` on front | Unloads the `wp-embed` script used for inline embeds on the front end. | on |
| `cleanup.disable_speculation_rules` | `Cleanup\Disable_Speculation_Rules` | `wp_speculation_rules_configuration` → null | Disables browser speculation-rules prefetch hints WordPress may inject. | on |

| Key | Default | Plain English |
|-----|---------|---------------|
| `cleanup.print_styles_handles` | four core-related handles | Style handle names stripped when `cleanup.print_styles_strip` is on. |

**Risks:** Disable `cleanup.disable_feeds` if subscribers or integrations need RSS/Atom. `dequeue_jquery_logged_out` breaks front-end scripts that depend on jQuery for guests. `remove_rel_canonical` only makes sense when another plugin outputs canonical URLs. `dequeue_block_styles` / `disable_global_styles` can unstyle block content until the theme replaces CSS.

**Not in package:** `cleanup.rewrite_rules` (Public CL-08 list), `cleanup.body_class` (CL-07).

---

<a id="group-4-login"></a>

## Group 4 — Login

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `login.remove_footer_links` | `Login\Remove_Footer_Links` | Privacy, lost password, back-to-blog, separators | Hides privacy, lost password, and “back to blog” links on the login screen. | on |
| `login.custom_logo` | `Login\Custom_Logo_From_File` | Only registers if `login.logo_path` is non-empty | Shows a custom login logo when `login.logo_path` points to a readable file (otherwise no-op). | on |

<a id="login-logo-config"></a>

### Login logo config (replaces theme L-01)

| Key | Type | Plain English |
|-----|------|---------------|
| `login.logo_path` | string | Absolute filesystem path to the login logo image; must be readable. |
| `login.logo_link_url` | string\|null | URL the login logo links to; `null` uses the site home URL. |
| `login.logo_link_title` | string\|null | Accessible title for the logo link; `null` uses the site name. |

```php
add_filter( 'wp_tidy_config', function ( array $c ) {
	$c['login']['logo_path'] = '/var/www/.../public-logo-color.svg';
	$c['login']['logo_link_url'] = 'https://example.com';
	return $c;
} );
```

SVG logos are inlined (same approach as theme); raster formats use data URI where needed.

---

<a id="group-5-plugin-mods"></a>

## Group 5 — Plugin mods (`Plugin_Mods\`)

Third-party cleanups live under `src/plugin-mods/`, not in core Security/Cleanup.

<a id="plugin-mods-yoast"></a>

### Yoast SEO

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `plugin_mods.yoast.hide_version` | `Plugin_Mods\Yoast\Hide_Version` | `wpseo_hide_version` | Hides Yoast SEO version output in HTML. | on |
| `plugin_mods.yoast.disable_debug_markers` | `Plugin_Mods\Yoast\Disable_Debug_Markers` | `wpseo_debug_markers` false | Removes Yoast HTML comment markers around SEO output. | on |
| `plugin_mods.yoast.disable_json_ld` | `Plugin_Mods\Yoast\Disable_Json_Ld` | `wpseo_json_ld_output` false | Stops Yoast from printing JSON-LD structured data. | on |

**Theme-only:** sitemap `public.com` host, canonical/OG URL rewrites, custom learn sitemaps (`seo-analysis.php`).

<a id="plugin-mods-formidable"></a>

### Formidable Forms

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `plugin_mods.formidable.dequeue_front_styles` | `Plugin_Mods\Formidable\Dequeue_Front_Styles` | Dequeue default `formidable` CSS (and other `style_handles`) | Removes Formidable’s default front-end CSS so the theme styles forms. | on |

| Config key | Default | Plain English |
|------------|---------|---------------|
| `plugin_mods.formidable.style_handles` | `formidable` | CSS handles to dequeue when the module is on. |
| `plugin_mods.formidable.dequeue_priority` | `1001` | Hook priority for Formidable style dequeue. |
| `plugin_mods.formidable.dequeue_mode` | `always` (`always` \| `when_no_form_on_page`) | Dequeue always or only when no Formidable form is on the page. |

**Theme-only:** `public-urls.php`, Braze waitlist, ACF form picker SQL.

<a id="plugin-mods-ninja-tables"></a>

### Ninja Tables

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `plugin_mods.ninja_tables.dequeue_assets` | `Plugin_Mods\Ninja_Tables\Dequeue_Assets` | Dequeue/deregister Footable + builder styles | Dequeues Ninja Tables Footable and builder styles (per handles). | on |
| `plugin_mods.ninja_tables.disable_default_styling` | `Plugin_Mods\Ninja_Tables\Disable_Default_Styling` | Clear `default_styling_library` / `default_table_style` | Clears Ninja Tables’ bundled default styling options. | on |

| Config key | Default | Plain English |
|------------|---------|---------------|
| `plugin_mods.ninja_tables.style_handles` | `footable_styles-css`, `ninja_table_builder_style-css` | Style handles to dequeue/deregister. |
| `plugin_mods.ninja_tables.dequeue_priority` | `100` | Hook priority for asset dequeue. |

<a id="plugin-mods-ninja-forms"></a>

### Ninja Forms

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `plugin_mods.ninja_forms.dequeue_assets` | `Plugin_Mods\Ninja_Forms\Dequeue_Assets` | Dequeue configured style/script handles | Dequeues configured Ninja Forms CSS/JS handles on the front end. | on |

| Config key | Default | Plain English |
|------------|---------|---------------|
| `plugin_mods.ninja_forms.style_handles` | `[]` (set per site, e.g. `display-structure`, `nf-display`) | CSS handles to dequeue (set per site). |
| `plugin_mods.ninja_forms.script_handles` | `[]` | JS handles to dequeue (set per site). |
| `plugin_mods.ninja_forms.dequeue_priority` | `100` | Hook priority for asset dequeue. |

<a id="plugin-mods-action-scheduler"></a>

### Action Scheduler

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `plugin_mods.action_scheduler.cleanup` | `Plugin_Mods\Action_Scheduler\Action_Scheduler_Cleanup` | Daily job: delete complete/failed/canceled actions older than retention; prune orphaned logs/claims | Runs a daily purge of old completed Action Scheduler actions and orphan data. | on |

| Config key | Default | Plain English |
|------------|---------|---------------|
| `plugin_mods.action_scheduler.retention_days` | `7` | Delete actions older than this many days. |
| `plugin_mods.action_scheduler.hook` | `wp_tidy_action_scheduler_cleanup` | Recurring Action Scheduler hook name for the cleanup job. |

Ported from HelloPublic `class-action-scheduler-cleanup.php`. **Theme-only:** `Action_Scheduler_Logger`, AS admin menu filter, vendored AS bootstrap path.

When switching from theme hook `hp_action_scheduler_cleanup`, unschedule the old action once so two jobs do not run.

<a id="plugin-mods-woocommerce"></a>

### WooCommerce

Generic storefront UI clutter only. Ported from FZWL `includes/plugin-mods/woocommerce/` where noted; **not** HUB3, checkout fields, PDF invoices, payment rules, variations, or availability copy — those stay in the theme.

**Related (not WooCommerce plugin mods):** dequeue `wc-blocks-style` via `cleanup.dequeue_block_styles` (same overlap as HelloPublic `Theme_Cleanup`).

All WooCommerce plugin modules default **on** (same as every `modules.*` toggle). Themes should turn off layout, shipping, and asset tweaks on sites that need default WooCommerce behavior or do not run WooCommerce. Risk sections below describe when to disable each module.

<a id="plugin-mods-woocommerce-disable-default-styles"></a>

#### `plugin_mods.woocommerce.disable_default_styles`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Disable_Default_Styles` |
| **What it does** | Stops WooCommerce from registering its bundled storefront CSS (general, layout, smallscreen, etc.) so the theme supplies styles. |
| **Hooks / filters** | `woocommerce_enqueue_styles` → empty array (`__return_empty_array`) |
| **Config keys** | None beyond the module toggle |
| **Module default** | **on** |
| **Risks / when NOT to enable** | Product, cart, checkout, and account pages will look unstyled unless the theme (or another layer) replaces WC CSS. Do not enable on sites that rely on default WooCommerce styling or block-checkout-only setups without equivalent rules. |
| **Source** | FZWL `shop/class-general-settings.php` — `register_hooks()` filter on `woocommerce_enqueue_styles` |

<a id="plugin-mods-woocommerce-remove-single-summary-hooks"></a>

#### `plugin_mods.woocommerce.remove_single_summary_hooks`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Remove_Single_Product_Summary_Hooks` |
| **What it does** | On single product pages, removes selected default template callbacks (sale badge, star rating, SKU/categories meta) so the theme can render its own layout. |
| **Hooks / filters** | `wp` (priority 20): `remove_action()` on `woocommerce_before_single_product_summary` / `woocommerce_single_product_summary` when `is_product()` |
| **Config keys** | `plugin_mods.woocommerce.single_summary_remove` — list of piece IDs: `sale_flash`, `rating`, `meta` (default: all three) |
| **Module default** | **on** |
| **Risks / when NOT to enable** | Hides core WC elements visitors may expect (reviews link via meta, sale badge, ratings). Only enable when the theme reimplements those elements or deliberately omits them. Invalid piece IDs in the list are ignored. |
| **Source** | FZWL `product/class-product-display.php` — `remove_default_actions()` |

Piece → callback map (for config values):

| Piece ID | Hook | Callback | Priority |
|----------|------|----------|----------|
| `sale_flash` | `woocommerce_before_single_product_summary` | `woocommerce_show_product_sale_flash` | 10 |
| `rating` | `woocommerce_single_product_summary` | `woocommerce_template_single_rating` | 10 |
| `meta` | `woocommerce_single_product_summary` | `woocommerce_template_single_meta` | 40 |

<a id="plugin-mods-woocommerce-remove-product-tabs"></a>

#### `plugin_mods.woocommerce.remove_product_tabs`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Remove_Product_Tabs` |
| **What it does** | Removes selected tabs from the single-product tabbed area (description remains unless its key is listed). |
| **Hooks / filters** | `woocommerce_product_tabs` (priority 98) — `unset()` configured tab keys |
| **Config keys** | `plugin_mods.woocommerce.product_tabs_remove` — tab array keys (default: `reviews`, `shipping`, `additional_information`) |
| **Module default** | **on** |
| **Risks / when NOT to enable** | Drops reviews, shipping info, or attributes for all products. Custom tabs added by other plugins use their own keys — only listed keys are removed. Sites that depend on core reviews or attribute tables should not enable without theme replacements. |
| **Source** | FZWL `product/class-product-display.php` — `customize_product_tabs()` |

<a id="plugin-mods-woocommerce-remove-cart-collaterals"></a>

#### `plugin_mods.woocommerce.remove_cart_collaterals`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Remove_Cart_Collaterals` |
| **What it does** | On the cart page, unhooks cross-sells and the default cart totals block from `woocommerce_cart_collaterals` (for custom cart templates that render totals elsewhere). |
| **Hooks / filters** | `wp` (priority 20) when `is_cart()`: `remove_action( 'woocommerce_cart_collaterals', … )` for `woocommerce_cross_sell_display` (10) and `woocommerce_cart_totals` (10) |
| **Config keys** | None beyond the module toggle |
| **Module default** | **on** |
| **Risks / when NOT to enable** | Default cart templates lose sidebar cross-sells and the standard totals markup unless the theme outputs equivalents. Do not enable on stock WooCommerce cart layouts. |
| **Source** | FZWL `shop/class-general-settings.php` — `remove_cart_collaterals()` |

<a id="plugin-mods-woocommerce-hide-paid-shipping-when-free"></a>

#### `plugin_mods.woocommerce.hide_paid_shipping_when_free`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Hide_Paid_Shipping_When_Free` |
| **What it does** | At checkout, when any shipping rate ID contains the configured free-shipping substring, removes rates whose IDs match any configured paid substring (default: hide `flat_rate` when `free_shipping` is available). |
| **Hooks / filters** | `woocommerce_package_rates` (priority 10, 2 args) |
| **Config keys** | `plugin_mods.woocommerce.free_shipping_rate_id_contains` (default: `free_shipping`); `plugin_mods.woocommerce.paid_shipping_rate_id_contains[]` (default: `flat_rate`) — substring match on rate array keys, not labels |
| **Module default** | **on** |
| **Risks / when NOT to enable** | Customers cannot pick paid shipping when free shipping qualifies, including local pickup or express if their rate IDs match `paid_shipping_rate_id_contains`. Tune substrings per zone/method naming. Multiple paid methods matching the list are all removed. Does not affect admin or non-checkout contexts. |
| **Source** | FZWL `shop/class-shipping-rules.php` — `hide_shipping_when_free_available()` |

<a id="plugin-mods-woocommerce-dequeue-assets-off-shop"></a>

#### `plugin_mods.woocommerce.dequeue_assets_off_shop`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Dequeue_Assets_Off_Shop` |
| **What it does** | On non-store front-end routes, dequeues configured WooCommerce CSS/JS handles. Skips shop, cart, checkout, account, and pages with listed shortcodes or `woocommerce/*` blocks. |
| **Hooks / filters** | `wp_enqueue_scripts` (priority `plugin_mods.woocommerce.dequeue_off_shop_priority`, default `99`) |
| **Config keys** | `dequeue_off_shop_priority` (default `99`); `dequeue_off_shop_respect_shortcodes` (default `true`); `dequeue_off_shop_respect_blocks` (default `true`); `dequeue_off_shop_block_namespace` (default `woocommerce/`); `dequeue_off_shop_shortcode_tags` (default `[]` → built-in WC shortcode list); `dequeue_off_shop_style_handles` / `dequeue_off_shop_script_handles` (default `[]` → package built-in handle lists); `dequeue_off_shop_keep_cart_fragments` (default `false`); `dequeue_off_shop_keep_script_handles` (default `wc-cart-fragments`, used when keep flag is `true`) |
| **Module default** | **on** |
| **Risks / when NOT to enable** | Breaks mini-cart or add-to-cart on content pages unless `dequeue_off_shop_keep_cart_fragments` is `true` or shortcode/block detection covers those pages. Verify product grids in page builders and non-standard templates. |
| **Source** | Agency debloat patterns; WC cart fragments guidance ([Woo developer blog](https://developer.woocommerce.com/2023/06/16/best-practices-for-the-use-of-the-cart-fragments-api/)) |

<a id="plugin-mods-woocommerce-disable-marketplace-suggestions"></a>

#### `plugin_mods.woocommerce.disable_marketplace_suggestions`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Disable_Marketplace_Suggestions` |
| **What it does** | Disables WooCommerce admin marketplace extension suggestions. |
| **Hooks / filters** | `woocommerce_allow_marketplace_suggestions` → false |
| **Config keys** | None beyond the module toggle |
| **Module default** | **on** (admin-only) |
| **Risks / when NOT to enable** | None for storefront; teams that want in-dashboard extension promos can set the module to `false`. |
| **Source** | [WooCommerce developer docs](https://developer.woocommerce.com/docs/code-snippets/disabling_marketplace_suggestions_programmatically/) |

<a id="plugin-mods-woocommerce-trim-admin-marketing-menu"></a>

#### `plugin_mods.woocommerce.trim_admin_marketing_menu`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Trim_Admin_Marketing_Menu` |
| **What it does** | Removes the Marketing top-level admin menu; keeps Coupons under **WooCommerce** via coupon post-type `show_in_menu`. Does **not** set `woocommerce_admin_disabled`. |
| **Hooks / filters** | `admin_menu` (999): `remove_menu_page( 'woocommerce-marketing' )`; `woocommerce_register_post_type_shop_coupon` (20): `show_in_menu` → `woocommerce` |
| **Config keys** | None beyond the module toggle |
| **Module default** | **on** |
| **Risks / when NOT to enable** | Staff workflows that use Marketing hub features (campaigns, built-in integrations tied to that screen). WooPayments / Google Listings still need WC Admin — this module only removes the Marketing menu page. |
| **Source** | Community admin cleanup snippets (Rocksolid-style); WC 11.1+ menu structure |

<a id="plugin-mods-woocommerce-limit-cart-fragments"></a>

#### `plugin_mods.woocommerce.limit_cart_fragments`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Limit_Cart_Fragments` |
| **What it does** | Returns `null` from `woocommerce_get_script_data` for `wc-cart-fragments` outside configured route contexts so the fragment script does not AJAX-refresh the cart on content pages. |
| **Hooks / filters** | `woocommerce_get_script_data` (10, 2 args) |
| **Config keys** | `plugin_mods.woocommerce.cart_fragments_allowed_on` — list of contexts: `shop`, `product`, `cart`, `checkout`, `account`, `woocommerce` (default: shop, product, cart, checkout, account) |
| **Module default** | **on** |
| **Risks / when NOT to enable** | Header mini-cart on blog/content pages stops live-updating unless those routes are added to `cart_fragments_allowed_on` or the theme does not rely on fragments. Pair with `dequeue_assets_off_shop` keep-list when both are enabled. |
| **Source** | [Woo cart fragments best practices](https://developer.woocommerce.com/2023/06/16/best-practices-for-the-use-of-the-cart-fragments-api/) |

<a id="plugin-mods-woocommerce-disable-brands-feature"></a>

#### `plugin_mods.woocommerce.disable_brands_feature`

| | |
|--|--|
| **Class** | `Plugin_Mods\WooCommerce\Disable_Brands_Feature` |
| **What it does** | Disables WooCommerce core Brands feature (WC 9.6+) when the site does not use brand taxonomy. |
| **Hooks / filters** | `woocommerce_feature_brands_enabled` → false; `woocommerce_should_load_brands_styles` → false; `pre_option_wc_feature_woocommerce_brands_enabled` → `no` |
| **Config keys** | None beyond the module toggle |
| **Module default** | **on** |
| **Risks / when NOT to enable** | Only enable when brand taxonomy is unused. If brands were previously public or URLs changed when switching from a brands plugin, **flush permalinks** after enabling. Sites actively using core Brands should leave this off. |
| **Source** | [WC Brands 9.6 update](https://developer.woocommerce.com/2025/01/17/enabling-brands-update-for-woocommerce-9-6/) |

<a id="plugin-mods-gravity-forms"></a>

### Gravity Forms

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `plugin_mods.gravity_forms.disable_css` | `Plugin_Mods\Gravity_Forms\Disable_Css` | `gform_disable_css` true | Sets Gravity Forms to not load its default form CSS. | on |

**Source:** FZWL theme one-liner pattern; theme supplies form CSS.

**FZWL / shop theme example filter:**

```php
add_filter( 'wp_tidy_config', function ( array $c ) {
	$c['modules']['plugin_mods.woocommerce.disable_default_styles']      = true;
	$c['modules']['plugin_mods.woocommerce.remove_single_summary_hooks'] = true;
	$c['modules']['plugin_mods.woocommerce.remove_product_tabs']         = true;
	$c['modules']['plugin_mods.woocommerce.remove_cart_collaterals']     = true;
	$c['modules']['plugin_mods.woocommerce.hide_paid_shipping_when_free'] = true;
	// Optional overrides (defaults match FZWL ProductDisplay / ShippingRules):
	// $c['plugin_mods']['woocommerce']['single_summary_remove'] = array( 'sale_flash', 'rating', 'meta' );
	// $c['plugin_mods']['woocommerce']['product_tabs_remove']   = array( 'reviews', 'shipping', 'additional_information' );
	// $c['plugin_mods']['woocommerce']['paid_shipping_rate_id_contains'] = array( 'flat_rate' );
	return $c;
} );
```

<a id="plugin-mods-dequeue-styles"></a>

### Generic plugin dequeues

| Module ID | Class | Behavior | Plain English | Default |
|-----------|-------|----------|---------------|---------|
| `plugin_mods.dequeue_styles` | `Plugin_Mods\Dequeue_Plugin_Styles` | Arbitrary `wp_dequeue_style` handles | Dequeues style handles you list under `plugin_mods.dequeue_styles.handles`. | on |

| Config key | Default | Plain English |
|------------|---------|---------------|
| `plugin_mods.dequeue_styles.handles` | `[]` | Plugin style handles to dequeue when the module is on. |
| `plugin_mods.dequeue_styles.priority` | `100` | Hook priority for generic style dequeue. |

**HelloPublic example filter:**

```php
add_filter( 'wp_tidy_config', function ( array $c ) {
	$c['modules']['plugin_mods.yoast.hide_version']          = true;
	$c['modules']['plugin_mods.yoast.disable_debug_markers'] = true;
	$c['modules']['plugin_mods.yoast.disable_json_ld']       = true;
	$c['modules']['plugin_mods.formidable.dequeue_front_styles'] = true;
	$c['modules']['plugin_mods.ninja_tables.dequeue_assets'] = true;
	$c['modules']['plugin_mods.ninja_tables.disable_default_styling'] = true;
	$c['modules']['plugin_mods.action_scheduler.cleanup']    = true;
	$c['plugin_mods']['action_scheduler']['retention_days']  = 7;
	return $c;
} );
```

---

## Not planned for `wp-tidy` (track in theme / Jira)

| Item | Note |
|------|------|
| WP-61 | `Abstract_REST_API` GET default permission — theme abstract |
| WP-62 | Formidable ACF SQL — fix in theme or Formidable integration plugin |
| WP-59 | `getWPErrorMessage` / XSS — JS |
| WP-57 / WP-64 | Build secrets / CSP infra |
| WP-48 | Conditional Formidable CSS — `plugin_mods.formidable.dequeue_mode` = `when_no_form_on_page` or per-page handles |
| Glossary WP-63 | Edge + `sanitize_text_field`; optional future tidy validator |

---

<a id="consumer-adoption-checklist-themesite"></a>

## Consumer adoption checklist (theme / site)

- [ ] `composer require code-soup/wp-tidy`
- [ ] `\CodeSoup\Wp_Tidy\Plugin::init()` from `functions.php` or `includes/index.php`
- [ ] Register `wp_tidy_config` **before** `Plugin::init()` — see [README: Overriding defaults](../README.md#overriding-defaults) and [Complete config reference](../README.md#complete-wp_tidy_config-reference)
- [ ] Turn **off** modules you do not want (defaults are all on) and set nested keys (`login.logo_path`, `plugin_mods.*`, `security.rest_discovery_extra_routes`, etc.) via the filter; do not edit vendor defaults
- [ ] **When you ask:** dedupe theme by removing overlaps from security/cleanup/core/login/AS classes (not before)
- [ ] Keep theme-only behavior for CL-08, C-01, C-07, CL-09, CL-12, branding, Yoast URL fixes, Formidable Braze, etc.

---

## Implementation

Namespace `CodeSoup\Wp_Tidy\`, Composer classmap `src/`.