<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Prevents WooCommerce from enqueueing its default storefront stylesheets.
 *
 * @package CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce
 */
final class Disable_Default_Styles implements Tweak_Interface {

	public static function id(): string {
		return 'plugin_mods.woocommerce.disable_default_styles';
	}

	/**
	 * Registers filter `woocommerce_enqueue_styles` → empty array when the module is enabled.
	 */
	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
	}
}