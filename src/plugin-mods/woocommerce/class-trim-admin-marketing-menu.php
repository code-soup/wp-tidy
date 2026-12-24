<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Removes the WooCommerce Marketing admin hub and keeps Coupons under WooCommerce.
 */
final class Trim_Admin_Marketing_Menu implements Tweak_Interface {

	public static function id(): string {
		return 'plugin_mods.woocommerce.trim_admin_marketing_menu';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_action( 'admin_menu', array( $this, 'removeMarketingHub' ), 999 );
		add_filter( 'woocommerce_register_post_type_shop_coupon', array( $this, 'couponsUnderWooCommerce' ), 20 );
	}

	public function removeMarketingHub(): void {
		remove_menu_page( 'woocommerce-marketing' );
	}

	/**
	 * @param array<string, mixed> $args
	 * @return array<string, mixed>
	 */
	public function couponsUnderWooCommerce( array $args ): array {
		$args['show_in_menu'] = 'woocommerce';
		return $args;
	}
}