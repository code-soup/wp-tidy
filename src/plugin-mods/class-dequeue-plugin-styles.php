<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Dequeue arbitrary plugin style handles (theme supplies handles via config).
 */
final class Dequeue_Plugin_Styles implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'plugin_mods.dequeue_styles';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		$priority     = (int) $config->get( 'plugin_mods.dequeue_styles.priority', 100 );
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue' ), $priority );
	}

	public function dequeue(): void {
		$handles = $this->config->get( 'plugin_mods.dequeue_styles.handles', array() );
		if ( ! is_array( $handles ) ) {
			return;
		}
		foreach ( $handles as $handle ) {
			if ( is_string( $handle ) && '' !== $handle ) {
				wp_dequeue_style( $handle );
			}
		}
	}
}