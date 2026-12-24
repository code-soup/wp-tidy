# Module catalog (quick index)

Full scope, exclusions, theme notes, hooks, and risks: **[extraction-catalog.md](./extraction-catalog.md)**.  
Complete config tables with defaults: **[README](../README.md#complete-wp_tidy_config-reference)**.

**Defaults:** every `modules.*` toggle is **on** unless your theme sets it to `false` via `wp_tidy_config`.

## Security, Core, Cleanup, Login

See [extraction-catalog.md](./extraction-catalog.md) groups 1–4 for module lists and one-line plain-English summaries.

Notable modules adopters often turn **off**:

- `cleanup.disable_feeds` — RSS/Atom feeds return 404 when on.
- `security.disable_password_reset` — no self-service password email when on.
- `core.disable_wp_sitemaps` — core XML sitemaps off when on (use SEO plugin sitemaps).

## Plugin mods (`CodeSoup\Wp_Tidy\Plugin_Mods\`)

### Yoast SEO

- `plugin_mods.yoast.hide_version` — hides Yoast version in HTML (on by default).
- `plugin_mods.yoast.disable_debug_markers` — removes Yoast HTML comment markers (on by default).
- `plugin_mods.yoast.disable_json_ld` — stops Yoast JSON-LD output (on by default).

### Formidable Forms

- `plugin_mods.formidable.dequeue_front_styles` — removes default Formidable front-end CSS (on by default).
  - `plugin_mods.formidable.dequeue_mode`: `always` | `when_no_form_on_page`
  - `plugin_mods.formidable.style_handles` (default: `formidable`)
  - `plugin_mods.formidable.dequeue_priority` (default: `1001`)

### Ninja Tables

- `plugin_mods.ninja_tables.dequeue_assets` — dequeues Footable/builder assets (on by default).
- `plugin_mods.ninja_tables.disable_default_styling` — clears bundled default styling (on by default).

### Ninja Forms

- `plugin_mods.ninja_forms.dequeue_assets` — dequeues configured CSS/JS handles (on by default).
  - `plugin_mods.ninja_forms.style_handles[]`
  - `plugin_mods.ninja_forms.script_handles[]`

### Action Scheduler

- `plugin_mods.action_scheduler.cleanup` — daily purge of old actions (on by default).
  - `plugin_mods.action_scheduler.retention_days` (default: `7`)
  - `plugin_mods.action_scheduler.hook` (default: `wp_tidy_action_scheduler_cleanup`)

### WooCommerce

All modules **on** by default. Turn off per site when you need default WC UI, shipping choice, or sitemaps unchanged. Details: [extraction-catalog.md — WooCommerce](./extraction-catalog.md#plugin-mods-woocommerce).

- `plugin_mods.woocommerce.disable_default_styles` — stop bundled WC CSS (`woocommerce_enqueue_styles`)
- `plugin_mods.woocommerce.remove_single_summary_hooks` — single product: drop sale flash / rating / meta
  - `plugin_mods.woocommerce.single_summary_remove[]`: `sale_flash` \| `rating` \| `meta` (default: all three)
- `plugin_mods.woocommerce.remove_product_tabs` — unset tab keys on single product
  - `plugin_mods.woocommerce.product_tabs_remove[]` (default: `reviews`, `shipping`, `additional_information`)
- `plugin_mods.woocommerce.remove_cart_collaterals` — cart: no cross-sells / default totals collateral
- `plugin_mods.woocommerce.hide_paid_shipping_when_free` — checkout: hide paid rates when free shipping qualifies
  - `plugin_mods.woocommerce.free_shipping_rate_id_contains` (default: `free_shipping`)
  - `plugin_mods.woocommerce.paid_shipping_rate_id_contains[]` (default: `flat_rate`)
- `plugin_mods.woocommerce.dequeue_assets_off_shop` — dequeue WC CSS/JS off shop/cart/checkout/account (shortcode/block exceptions)
- `plugin_mods.woocommerce.disable_marketplace_suggestions` — admin marketplace promos off
- `plugin_mods.woocommerce.trim_admin_marketing_menu` — remove Marketing hub; Coupons under WooCommerce
- `plugin_mods.woocommerce.limit_cart_fragments` — `wc-cart-fragments` script data only on configured routes
- `plugin_mods.woocommerce.disable_brands_feature` — disable core Brands (WC 9.6+) when unused

### Gravity Forms

- `plugin_mods.gravity_forms.disable_css` — `gform_disable_css` (on by default).

### Generic

- `plugin_mods.dequeue_styles` — arbitrary `plugin_mods.dequeue_styles.handles[]` (on by default; empty list = no handles dequeued).