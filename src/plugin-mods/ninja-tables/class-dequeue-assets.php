<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\Ninja_Tables;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Dequeue_Assets implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'plugin_mods.ninja_tables.dequeue_assets';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		$priority     = (int) $config->get( 'plugin_mods.ninja_tables.dequeue_priority', 100 );
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue' ), $priority );
	}

	public function dequeue(): void {
		$styles = $this->config->get(
			'plugin_mods.ninja_tables.style_handles',
			array(
				'footable_styles-css',
				'ninja_table_builder_style-css',
			)
		);
		if ( ! is_array( $styles ) ) {
			return;
		}
		foreach ( $styles as $handle ) {
			if ( ! is_string( $handle ) || '' === $handle ) {
				continue;
			}
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
		}
	}
}