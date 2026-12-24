<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy;

final class Plugin {

	private static bool $booted = false;

	public static function init(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		if ( ! function_exists( 'add_action' ) ) {
			return;
		}

		$boot = static function (): void {
			Registry::register_all( Config::load() );
		};

		if ( did_action( 'plugins_loaded' ) ) {
			$boot();
			return;
		}

		add_action( 'plugins_loaded', $boot, 5 );
	}
}