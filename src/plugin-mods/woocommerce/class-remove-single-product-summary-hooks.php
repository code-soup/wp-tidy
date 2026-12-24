<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Removes configurable default callbacks from the single-product template.
 *
 * @package CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce
 */
final class Remove_Single_Product_Summary_Hooks implements Tweak_Interface {

	private Config $config;

	/** @var array<string, array{hook: string, callback: string, priority: int}> */
	private const REMOVAL_MAP = array(
		'sale_flash' => array(
			'hook'     => 'woocommerce_before_single_product_summary',
			'callback' => 'woocommerce_show_product_sale_flash',
			'priority' => 10,
		),
		'rating'     => array(
			'hook'     => 'woocommerce_single_product_summary',
			'callback' => 'woocommerce_template_single_rating',
			'priority' => 10,
		),
		'meta'       => array(
			'hook'     => 'woocommerce_single_product_summary',
			'callback' => 'woocommerce_template_single_meta',
			'priority' => 40,
		),
	);

	public static function id(): string {
		return 'plugin_mods.woocommerce.remove_single_summary_hooks';
	}

	/**
	 * Registers action `wp` (20) to remove summary hooks when `is_product()`.
	 */
	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		add_action( 'wp', array( $this, 'removeHooks' ), 20 );
	}

	public function removeHooks(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		foreach ( $this->piecesToRemove() as $piece ) {
			if ( ! isset( self::REMOVAL_MAP[ $piece ] ) ) {
				continue;
			}
			$def = self::REMOVAL_MAP[ $piece ];
			remove_action( $def['hook'], $def['callback'], $def['priority'] );
		}
	}

	/**
	 * @return list<string>
	 */
	private function piecesToRemove(): array {
		/** @var mixed $pieces */
		$pieces = $this->config->get( 'plugin_mods.woocommerce.single_summary_remove', array( 'sale_flash', 'rating', 'meta' ) );
		if ( ! is_array( $pieces ) ) {
			return array( 'sale_flash', 'rating', 'meta' );
		}
		$out = array();
		foreach ( $pieces as $piece ) {
			if ( is_string( $piece ) && '' !== $piece ) {
				$out[] = $piece;
			}
		}
		return $out;
	}
}