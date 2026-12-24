<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Unhooks default cross-sells and cart totals from the cart collaterals area.
 *
 * @package CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce
 */
final class Remove_Cart_Collaterals implements Tweak_Interface {

	public static function id(): string {
		return 'plugin_mods.woocommerce.remove_cart_collaterals';
	}

	/**
	 * Registers action `wp` (20) to remove collateral callbacks when `is_cart()`.
	 */
	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_action( 'wp', array( $this, 'removeCollaterals' ), 20 );
	}

	public function removeCollaterals(): void {
		if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
			return;
		}
		remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display', 10 );
		remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals', 10 );
	}
}