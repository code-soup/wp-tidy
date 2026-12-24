<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Dequeues WooCommerce front-end CSS and JS on non-store routes (with shortcode/block exceptions).
 */
final class Dequeue_Assets_Off_Shop implements Tweak_Interface {

	private Config $config;

	/** @var list<string> */
	private const DEFAULT_STYLE_HANDLES = array(
		'woocommerce-general',
		'woocommerce-layout',
		'woocommerce-smallscreen',
		'woocommerce-inline',
		'woocommerce-coming-soon',
		'brands-styles',
	);

	/** @var list<string> */
	private const DEFAULT_SCRIPT_HANDLES = array(
		'woocommerce',
		'wc-add-to-cart',
		'wc-add-to-cart-variation',
		'wc-single-product',
		'wc-cart',
		'wc-checkout',
		'wc-country-select',
		'wc-address-i18n',
		'selectWoo',
		'select2',
		'wc-order-attribution',
	);

	public static function id(): string {
		return 'plugin_mods.woocommerce.dequeue_assets_off_shop';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		$priority     = $this->dequeuePriority();
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeueAssets' ), $priority );
	}

	public function dequeueAssets(): void {
		if ( is_admin() || $this->isWooCommerceRoute() || $this->pageNeedsWooCommerceAssets() ) {
			return;
		}
		$keep_scripts = $this->keepScriptHandles();
		foreach ( $this->styleHandles() as $handle ) {
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
		}
		foreach ( $this->scriptHandles() as $handle ) {
			if ( in_array( $handle, $keep_scripts, true ) ) {
				continue;
			}
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
		}
	}

	private function isWooCommerceRoute(): bool {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}
		if ( is_woocommerce() ) {
			return true;
		}
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return true;
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return true;
		}
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return true;
		}
		return false;
	}

	private function pageNeedsWooCommerceAssets(): bool {
		if ( $this->respectShortcodes() && $this->postHasConfiguredShortcode() ) {
			return true;
		}
		if ( $this->respectWooCommerceBlocks() && $this->postHasWooCommerceBlock() ) {
			return true;
		}
		return false;
	}

	private function postHasConfiguredShortcode(): bool {
		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}
		$content = (string) $post->post_content;
		if ( '' === $content ) {
			return false;
		}
		foreach ( $this->shortcodeTags() as $tag ) {
			if ( function_exists( 'has_shortcode' ) && has_shortcode( $content, $tag ) ) {
				return true;
			}
		}
		return false;
	}

	private function postHasWooCommerceBlock(): bool {
		if ( ! function_exists( 'has_block' ) ) {
			return false;
		}
		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}
		$prefix = $this->blockNamespacePrefix();
		if ( has_block( $prefix, $post ) ) {
			return true;
		}
		if ( ! function_exists( 'parse_blocks' ) ) {
			return false;
		}
		foreach ( parse_blocks( (string) $post->post_content ) as $block ) {
			if ( $this->blockNameMatchesPrefix( $block, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param array<string, mixed> $block
	 */
	private function blockNameMatchesPrefix( array $block, string $prefix ): bool {
		$name = isset( $block['blockName'] ) && is_string( $block['blockName'] ) ? $block['blockName'] : '';
		if ( '' !== $name && str_starts_with( $name, $prefix ) ) {
			return true;
		}
		$inner = $block['innerBlocks'] ?? array();
		if ( ! is_array( $inner ) ) {
			return false;
		}
		foreach ( $inner as $child ) {
			if ( is_array( $child ) && $this->blockNameMatchesPrefix( $child, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	private function dequeuePriority(): int {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.dequeue_off_shop_priority', 99 );
		return is_numeric( $value ) ? (int) $value : 99;
	}

	private function respectShortcodes(): bool {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.dequeue_off_shop_respect_shortcodes', true );
		return ! empty( $value );
	}

	private function respectWooCommerceBlocks(): bool {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.dequeue_off_shop_respect_blocks', true );
		return ! empty( $value );
	}

	private function blockNamespacePrefix(): string {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.dequeue_off_shop_block_namespace', 'woocommerce/' );
		return is_string( $value ) && '' !== $value ? $value : 'woocommerce/';
	}

	/**
	 * @return list<string>
	 */
	private function shortcodeTags(): array {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.dequeue_off_shop_shortcode_tags', array() );
		if ( is_array( $value ) && array() !== $value ) {
			return $this->stringList( $value, array() );
		}
		return array(
			'products',
			'product_page',
			'product_category',
			'product_categories',
			'add_to_cart',
			'product',
			'product_id',
			'product_add_to_cart',
			'woocommerce_cart',
			'woocommerce_checkout',
			'woocommerce_my_account',
			'woocommerce_order_tracking',
		);
	}

	/**
	 * @return list<string>
	 */
	private function styleHandles(): array {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.dequeue_off_shop_style_handles', array() );
		if ( is_array( $value ) && array() !== $value ) {
			return $this->stringList( $value, self::DEFAULT_STYLE_HANDLES );
		}
		return self::DEFAULT_STYLE_HANDLES;
	}

	/**
	 * @return list<string>
	 */
	private function scriptHandles(): array {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.dequeue_off_shop_script_handles', array() );
		if ( is_array( $value ) && array() !== $value ) {
			return $this->stringList( $value, self::DEFAULT_SCRIPT_HANDLES );
		}
		return self::DEFAULT_SCRIPT_HANDLES;
	}

	/**
	 * @return list<string>
	 */
	private function keepScriptHandles(): array {
		if ( ! $this->keepCartFragments() ) {
			return array();
		}
		/** @var mixed $value */
		$value = $this->config->get(
			'plugin_mods.woocommerce.dequeue_off_shop_keep_script_handles',
			array( 'wc-cart-fragments' )
		);
		if ( ! is_array( $value ) ) {
			return array( 'wc-cart-fragments' );
		}
		$list = $this->stringList( $value, array( 'wc-cart-fragments' ) );
		return $list ?: array( 'wc-cart-fragments' );
	}

	private function keepCartFragments(): bool {
		/** @var mixed $value */
		$value = $this->config->get( 'plugin_mods.woocommerce.dequeue_off_shop_keep_cart_fragments', false );
		return ! empty( $value );
	}

	/**
	 * @param array<mixed>       $items
	 * @param list<string>       $fallback
	 * @return list<string>
	 */
	private function stringList( array $items, array $fallback ): array {
		$out = array();
		foreach ( $items as $item ) {
			if ( is_string( $item ) && '' !== $item ) {
				$out[] = $item;
			}
		}
		return $out ?: $fallback;
	}
}