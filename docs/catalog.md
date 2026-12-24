# Module catalog (quick index)

Full scope, exclusions, and theme notes: **[extraction-catalog.md](./extraction-catalog.md)**.

## Plugin mods (`CodeSoup\Wp_Tidy\Plugin_Mods\`)

### Yoast SEO

- `plugin_mods.yoast.hide_version`
- `plugin_mods.yoast.disable_debug_markers`
- `plugin_mods.yoast.disable_json_ld`

### Formidable Forms

- `plugin_mods.formidable.dequeue_front_styles`
  - `plugin_mods.formidable.dequeue_mode`: `always` | `when_no_form_on_page`
  - `plugin_mods.formidable.style_handles` (default: `formidable`)
  - `plugin_mods.formidable.dequeue_priority` (default: `1001`)

### Ninja Tables

- `plugin_mods.ninja_tables.dequeue_assets`
- `plugin_mods.ninja_tables.disable_default_styling`

### Ninja Forms

- `plugin_mods.ninja_forms.dequeue_assets`
  - `plugin_mods.ninja_forms.style_handles[]`
  - `plugin_mods.ninja_forms.script_handles[]`

### Action Scheduler

- `plugin_mods.action_scheduler.cleanup`
  - `plugin_mods.action_scheduler.retention_days` (default: `7`)
  - `plugin_mods.action_scheduler.hook` (default: `wp_tidy_action_scheduler_cleanup`)

### Generic

- `plugin_mods.dequeue_styles` — `plugin_mods.dequeue_styles.handles[]`

## Security, Core, Cleanup, Login

See [extraction-catalog.md](./extraction-catalog.md) groups 1–4.