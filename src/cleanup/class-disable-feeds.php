<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Disable_Feeds implements Tweak_Interface {

	public static function id(): string {
		return 'cleanup.disable_feeds';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$feeds = array(
			'do_feed',
			'do_feed_rdf',
			'do_feed_rss',
			'do_feed_rss2',
			'do_feed_atom',
			'do_feed_rss2_comments',
			'do_feed_atom_comments',
		);
		foreach ( $feeds as $hook ) {
			add_action( $hook, array( $this, 'intercept' ), 1 );
		}
		add_filter( 'rewrite_rules_array', array( $this, 'strip_feed_rewrites' ) );
	}

	public function intercept(): void {
		global $wp_query;
		if ( $wp_query instanceof \WP_Query ) {
			$wp_query->is_404 = true;
		}
		status_header( 404 );
		nocache_headers();
		exit;
	}

	/**
	 * @param array<string, string> $rules
	 * @return array<string, string>
	 */
	public function strip_feed_rewrites( array $rules ): array {
		foreach ( $rules as $rule => $rewrite ) {
			if ( preg_match( '/(feed|rdf|rss|rss2|atom)/', (string) $rule ) ) {
				unset( $rules[ $rule ] );
			}
		}
		return $rules;
	}
}