<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Disable_Emojis implements Tweak_Interface {

	public static function id(): string {
		return 'cleanup.disable_emojis';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_action( 'init', array( $this, 'boot' ) );
	}

	public function boot(): void {
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'embed_head', 'print_emoji_detection_script', 7 );

		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

		add_filter(
			'tiny_mce_plugins',
			static function ( $plugins ) {
				if ( ! is_array( $plugins ) ) {
					return array();
				}
				return array_diff( $plugins, array( 'wpemoji' ) );
			}
		);

		add_filter(
			'wp_resource_hints',
			static function ( $urls, $relation_type ) {
				if ( 'dns-prefetch' !== $relation_type || ! is_array( $urls ) ) {
					return $urls;
				}
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				$emoji_svg_url = apply_filters( 'emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/' );
				return array_diff( $urls, array( $emoji_svg_url ) );
			},
			10,
			2
		);
	}
}