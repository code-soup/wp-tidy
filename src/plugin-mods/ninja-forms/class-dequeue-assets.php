<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\Ninja_Forms;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Dequeue_Assets implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'plugin_mods.ninja_forms.dequeue_assets';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		$priority     = (int) $this->config->get( 'plugin_mods.ninja_forms.dequeue_priority', 100 );
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue' ), $priority );
	}

	public function dequeue(): void {
		$style_handles = $this->config->get( 'plugin_mods.ninja_forms.style_handles', array() );
		if ( is_array( $style_handles ) ) {
			foreach ( $style_handles as $handle ) {
				if ( is_string( $handle ) && '' !== $handle ) {
					wp_dequeue_style( $handle );
				}
			}
		}

		$script_handles = $this->config->get( 'plugin_mods.ninja_forms.script_handles', array() );
		if ( is_array( $script_handles ) ) {
			foreach ( $script_handles as $handle ) {
				if ( is_string( $handle ) && '' !== $handle ) {
					wp_dequeue_script( $handle );
				}
			}
		}
	}
}