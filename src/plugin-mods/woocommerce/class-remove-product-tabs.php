<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Unsets selected keys from the single-product tabs array.
 *
 * @package CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce
 */
final class Remove_Product_Tabs implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'plugin_mods.woocommerce.remove_product_tabs';
	}

	/**
	 * Registers filter `woocommerce_product_tabs` (98) to remove configured tab keys.
	 */
	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		add_filter( 'woocommerce_product_tabs', array( $this, 'filterTabs' ), 98 );
	}

	/**
	 * @param array<string, mixed> $tabs
	 * @return array<string, mixed>
	 */
	public function filterTabs( array $tabs ): array {
		foreach ( $this->tabKeysToRemove() as $key ) {
			unset( $tabs[ $key ] );
		}
		return $tabs;
	}

	/**
	 * @return list<string>
	 */
	private function tabKeysToRemove(): array {
		/** @var mixed $keys */
		$keys = $this->config->get(
			'plugin_mods.woocommerce.product_tabs_remove',
			array( 'reviews', 'shipping', 'additional_information' )
		);
		if ( ! is_array( $keys ) ) {
			return array( 'reviews', 'shipping', 'additional_information' );
		}
		$out = array();
		foreach ( $keys as $key ) {
			if ( is_string( $key ) && '' !== $key ) {
				$out[] = $key;
			}
		}
		return $out;
	}
}