<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Turns off WooCommerce admin marketplace extension suggestions.
 */
final class Disable_Marketplace_Suggestions implements Tweak_Interface {

	public static function id(): string {
		return 'plugin_mods.woocommerce.disable_marketplace_suggestions';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'woocommerce_allow_marketplace_suggestions', '__return_false' );
	}
}