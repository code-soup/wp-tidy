<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Stops wc-cart-fragments script data outside configured store routes (mini-cart still on listed routes).
 */
final class Limit_Cart_Fragments implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'plugin_mods.woocommerce.limit_cart_fragments';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		add_filter( 'woocommerce_get_script_data', array( $this, 'filterScriptData' ), 10, 2 );
	}

	/**
	 * @param mixed $data
	 * @return mixed
	 */
	public function filterScriptData( $data, string $handle ) {
		if ( 'wc-cart-fragments' !== $handle ) {
			return $data;
		}
		if ( $this->isAllowedFragmentRoute() ) {
			return $data;
		}
		return null;
	}

	private function isAllowedFragmentRoute(): bool {
		foreach ( $this->allowedContexts() as $context ) {
			if ( $this->matchesContext( $context ) ) {
				return true;
			}
		}
		return false;
	}

	private function matchesContext( string $context ): bool {
		switch ( $context ) {
			case 'shop':
				return function_exists( 'is_shop' ) && is_shop();
			case 'product':
				return function_exists( 'is_product' ) && is_product();
			case 'cart':
				return function_exists( 'is_cart' ) && is_cart();
			case 'checkout':
				return function_exists( 'is_checkout' ) && is_checkout();
			case 'account':
				return function_exists( 'is_account_page' ) && is_account_page();
			case 'woocommerce':
				return function_exists( 'is_woocommerce' ) && is_woocommerce();
			default:
				return false;
		}
	}

	/**
	 * @return list<string>
	 */
	private function allowedContexts(): array {
		/** @var mixed $value */
		$value = $this->config->get(
			'plugin_mods.woocommerce.cart_fragments_allowed_on',
			array( 'shop', 'product', 'cart', 'checkout', 'account' )
		);
		if ( ! is_array( $value ) ) {
			return array( 'shop', 'product', 'cart', 'checkout', 'account' );
		}
		$out = array();
		foreach ( $value as $context ) {
			if ( is_string( $context ) && '' !== $context ) {
				$out[] = $context;
			}
		}
		return $out ?: array( 'shop', 'product', 'cart', 'checkout', 'account' );
	}
}