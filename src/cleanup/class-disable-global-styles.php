<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Disable_Global_Styles implements Tweak_Interface {

	public static function id(): string {
		return 'cleanup.disable_global_styles';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_action( 'init', array( $this, 'boot' ) );
	}

	public function boot(): void {
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
		remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
	}
}