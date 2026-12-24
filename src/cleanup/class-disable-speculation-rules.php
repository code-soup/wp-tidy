<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Disables WordPress speculation rules (prefetch/prerender hints) on the front end.
 */
final class Disable_Speculation_Rules implements Tweak_Interface {

	public static function id(): string {
		return 'cleanup.disable_speculation_rules';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'wp_speculation_rules_configuration', '__return_null' );
	}
}