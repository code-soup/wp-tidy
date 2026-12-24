<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy;

final class Config {

	/** @var array<string, mixed> */
	private array $data;

	/**
	 * @param array<string, mixed> $data
	 */
	public function __construct( array $data ) {
		$this->data = $data;
	}

	public static function load(): self {
		$defaults = self::defaults();
		if ( function_exists( 'apply_filters' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			$merged = apply_filters( 'wp_tidy_config', $defaults );
			if ( is_array( $merged ) ) {
				return new self( self::mergeRecursive( $defaults, $merged ) );
			}
		}
		return new self( $defaults );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'modules'       => array(
				'security.block_author_enumeration'     => true,
				'security.remove_rest_users'            => true,
				'security.block_rest_discovery'         => true,
				'security.oembed_remove_author'         => true,
				'security.feed_anonymize_author'        => true,
				'security.login_generic_errors'         => true,
				'security.disable_user_sitemap'         => true,
				'security.disable_password_reset'       => false,
				'core.disable_xmlrpc'                   => true,
				'core.disable_wp_sitemaps'              => false,
				'core.enable_svg_upload'                => false,
				'core.slug_underscores_to_dashes'       => true,
				'core.jpeg_quality'                     => false,
				'core.classic_widgets'                  => false,
				'cleanup.wp_head'                       => true,
				'cleanup.disable_emojis'                => true,
				'cleanup.dequeue_jquery_logged_out'     => false,
				'cleanup.dequeue_block_styles'          => true,
				'cleanup.disable_global_styles'         => true,
				'cleanup.disable_feeds'                 => false,
				'cleanup.remove_rel_canonical'          => false,
				'cleanup.disable_oembed_routes'         => true,
				'cleanup.print_styles_strip'            => false,
				'cleanup.dequeue_dashicons_guests'      => false,
				'cleanup.deregister_wp_embed'           => false,
				'cleanup.disable_speculation_rules'     => false,
				'login.remove_footer_links'                    => true,
				'login.custom_logo'                            => false,
				'plugin_mods.yoast.hide_version'               => false,
				'plugin_mods.yoast.disable_debug_markers'      => false,
				'plugin_mods.yoast.disable_json_ld'            => false,
				'plugin_mods.formidable.dequeue_front_styles'  => false,
				'plugin_mods.ninja_tables.dequeue_assets'      => false,
				'plugin_mods.ninja_tables.disable_default_styling' => false,
				'plugin_mods.ninja_forms.dequeue_assets'       => false,
				'plugin_mods.dequeue_styles'                   => false,
				'plugin_mods.action_scheduler.cleanup'         => false,
				'plugin_mods.woocommerce.disable_default_styles'      => false,
				'plugin_mods.woocommerce.remove_single_summary_hooks' => false,
				'plugin_mods.woocommerce.remove_product_tabs'         => false,
				'plugin_mods.woocommerce.remove_cart_collaterals'     => false,
				'plugin_mods.woocommerce.hide_paid_shipping_when_free' => false,
				'plugin_mods.woocommerce.dequeue_assets_off_shop'        => false,
				'plugin_mods.woocommerce.disable_marketplace_suggestions' => true,
				'plugin_mods.woocommerce.trim_admin_marketing_menu'      => false,
				'plugin_mods.woocommerce.limit_cart_fragments'             => false,
				'plugin_mods.woocommerce.disable_brands_feature'           => false,
				'plugin_mods.gravity_forms.disable_css'                    => false,
			),
			'security'      => array(
				'rest_discovery_extra_routes' => array(),
				'login_error_message'         => 'Invalid username or password.',
				'log_author_enumeration'      => false,
			),
			'core'          => array(
				'jpeg_quality' => 100,
			),
			'login'         => array(
				'logo_path'        => '',
				'logo_link_url'    => null,
				'logo_link_title'  => null,
			),
			'cleanup'       => array(
				'print_styles_handles' => array(
					'core-block-supports',
					'core-block-supports-duotone',
					'global-styles',
					'wp-img-auto-sizes-contain',
				),
			),
			'plugin_mods'   => array(
				'formidable'       => array(
					'style_handles'    => array( 'formidable' ),
					'dequeue_priority' => 1001,
					'dequeue_mode'     => 'always',
				),
				'ninja_tables'     => array(
					'style_handles'    => array(
						'footable_styles-css',
						'ninja_table_builder_style-css',
					),
					'dequeue_priority' => 100,
				),
				'ninja_forms'      => array(
					'style_handles'    => array(),
					'script_handles'   => array(),
					'dequeue_priority' => 100,
				),
				'dequeue_styles'   => array(
					'handles'  => array(),
					'priority' => 100,
				),
				'action_scheduler' => array(
					'retention_days' => 7,
					'hook'           => 'wp_tidy_action_scheduler_cleanup',
				),
				'woocommerce'      => array(
					'single_summary_remove'            => array( 'sale_flash', 'rating', 'meta' ),
					'product_tabs_remove'              => array( 'reviews', 'shipping', 'additional_information' ),
					'free_shipping_rate_id_contains'   => 'free_shipping',
					'paid_shipping_rate_id_contains'   => array( 'flat_rate' ),
					'dequeue_off_shop_priority'        => 99,
					'dequeue_off_shop_respect_shortcodes' => true,
					'dequeue_off_shop_respect_blocks'    => true,
					'dequeue_off_shop_block_namespace'   => 'woocommerce/',
					'dequeue_off_shop_shortcode_tags'    => array(),
					'dequeue_off_shop_style_handles'     => array(),
					'dequeue_off_shop_script_handles'    => array(),
					'dequeue_off_shop_keep_cart_fragments' => false,
					'dequeue_off_shop_keep_script_handles' => array( 'wc-cart-fragments' ),
					'cart_fragments_allowed_on'          => array( 'shop', 'product', 'cart', 'checkout', 'account' ),
				),
			),
		);
	}

	public function enabled( string $module_id ): bool {
		$modules = $this->data['modules'] ?? array();
		return ! empty( $modules[ $module_id ] );
	}

	/**
	 * @return mixed
	 */
	public function get( string $path, $default = null ) {
		$parts = explode( '.', $path );
		$node  = $this->data;
		foreach ( $parts as $part ) {
			if ( ! is_array( $node ) || ! array_key_exists( $part, $node ) ) {
				return $default;
			}
			$node = $node[ $part ];
		}
		return $node;
	}

	/**
	 * @param array<string, mixed> $base
	 * @param array<string, mixed> $over
	 * @return array<string, mixed>
	 */
	private static function mergeRecursive( array $base, array $over ): array {
		foreach ( $over as $key => $value ) {
			if ( is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) && self::isList( $base[ $key ] ) && self::isList( $value ) ) {
				$base[ $key ] = $value;
				continue;
			}
			if ( is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) && ! self::isList( $base[ $key ] ) ) {
				$base[ $key ] = self::mergeRecursive( $base[ $key ], $value );
				continue;
			}
			$base[ $key ] = $value;
		}
		return $base;
	}

	/**
	 * @param array<mixed> $array
	 */
	private static function isList( array $array ): bool {
		if ( array() === $array ) {
			return true;
		}
		return array_keys( $array ) === range( 0, count( $array ) - 1 );
	}
}