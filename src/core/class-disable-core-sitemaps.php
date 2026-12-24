<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Core;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Disable_Core_Sitemaps implements Tweak_Interface {

	public static function id(): string {
		return 'core.disable_wp_sitemaps';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'wp_sitemaps_enabled', '__return_false' );
	}
}