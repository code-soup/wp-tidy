# wp-tidy

Small, opt-in WordPress tweaks (security, core, cleanup, login, plugin mods). One class per tweak; enable via `apply_filters( 'wp_tidy_config', … )`.

Follows **WordPress file/class naming** (`class-block-author-enumeration.php`, `Block_Author_Enumeration`). Namespace root: `CodeSoup\Wp_Tidy\`. Autoload: Composer **classmap** on `src/`.

Plugin cleanups (Yoast, Formidable, Ninja Tables/Forms, Action Scheduler, **WooCommerce**, generic dequeues) live under `src/plugin-mods/` — see `docs/catalog.md`.

## Install

```bash
composer require code-soup/wp-tidy
```

## Bootstrap

```php
\CodeSoup\Wp_Tidy\Plugin::init();
```

Call after WordPress loads (e.g. theme `functions.php` or `includes/index.php`).

## Config

Defaults live in `CodeSoup\Wp_Tidy\Config::defaults()`. Merge with a filter:

```php
add_filter( 'wp_tidy_config', function ( array $config ) {
	$config['modules']['login.custom_logo'] = true;
	$config['login']['logo_path']           = '/absolute/path/to/logo.svg';
	$config['security']['rest_discovery_extra_routes'][] = '/my-namespace/v1';
	$config['modules']['plugin_mods.formidable.dequeue_front_styles'] = true;
	$config['modules']['plugin_mods.action_scheduler.cleanup']        = true;
	return $config;
} );
```

### Login logo

Set `login.logo_path` to an **absolute filesystem path** (readable by PHP). Optional `logo_link_url` and `logo_link_title` (null = home URL and site name).

### Module keys

See [`docs/extraction-catalog.md`](docs/extraction-catalog.md) (full scope) and [`docs/catalog.md`](docs/catalog.md) (quick index).

## License

MIT