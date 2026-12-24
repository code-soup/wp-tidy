<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Disables the built-in WooCommerce Brands feature when the site does not use brand taxonomy.
 */
final class Disable_Brands_Feature implements Tweak_Interface {

	public static function id(): string {
		return 'plugin_mods.woocommerce.disable_brands_feature';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'woocommerce_feature_brands_enabled', '__return_false' );
		add_filter( 'woocommerce_should_load_brands_styles', '__return_false' );
		add_filter(
			'pre_option_wc_feature_woocommerce_brands_enabled',
			static function () {
				return 'no';
			}
		);
	}
}