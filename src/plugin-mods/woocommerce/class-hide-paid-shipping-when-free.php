<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Hides paid shipping rates when a free-shipping rate is available for the package.
 *
 * @package CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce
 */
final class Hide_Paid_Shipping_When_Free implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'plugin_mods.woocommerce.hide_paid_shipping_when_free';
	}

	/**
	 * Registers filter `woocommerce_package_rates` (10) to drop matching paid rates.
	 */
	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		add_filter( 'woocommerce_package_rates', array( $this, 'filterRates' ), 10, 2 );
	}

	/**
	 * @param array<string, mixed> $rates
	 * @param array<string, mixed> $package
	 * @return array<string, mixed>
	 */
	public function filterRates( array $rates, array $package ): array {
		if ( ! $this->hasFreeShippingRate( $rates ) ) {
			return $rates;
		}
		foreach ( array_keys( $rates ) as $rate_id ) {
			if ( $this->isPaidRateToHide( (string) $rate_id ) ) {
				unset( $rates[ $rate_id ] );
			}
		}
		return $rates;
	}

	/**
	 * @param array<string, mixed> $rates
	 */
	private function hasFreeShippingRate( array $rates ): bool {
		$needle = $this->freeShippingIdContains();
		foreach ( array_keys( $rates ) as $rate_id ) {
			if ( false !== strpos( (string) $rate_id, $needle ) ) {
				return true;
			}
		}
		return false;
	}

	private function isPaidRateToHide( string $rate_id ): bool {
		foreach ( $this->paidRateIdContains() as $substring ) {
			if ( false !== strpos( $rate_id, $substring ) ) {
				return true;
			}
		}
		return false;
	}

	private function freeShippingIdContains(): string {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.free_shipping_rate_id_contains', 'free_shipping' );
		return is_string( $value ) && '' !== $value ? $value : 'free_shipping';
	}

	/**
	 * @return list<string>
	 */
	private function paidRateIdContains(): array {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.paid_shipping_rate_id_contains', array( 'flat_rate' ) );
		if ( ! is_array( $value ) ) {
			return array( 'flat_rate' );
		}
		$out = array();
		foreach ( $value as $substring ) {
			if ( is_string( $substring ) && '' !== $substring ) {
				$out[] = $substring;
			}
		}
		return $out ?: array( 'flat_rate' );
	}
}