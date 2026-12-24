<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Core;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Disables WordPress 7.2+ random content discovery URLs (`/random/`).
 *
 * Requires a WordPress version that registers the filter; harmless on older releases.
 */
final class Disable_Random_Content_Redirect implements Tweak_Interface {

	public static function id(): string {
		return 'core.disable_random_content_redirect';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'wp_enable_random_content_redirect', '__return_false' );
	}
}