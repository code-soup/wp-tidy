<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Dequeue_Block_Library_Styles implements Tweak_Interface {

	public static function id(): string {
		return 'cleanup.dequeue_block_styles';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue' ), 100 );
	}

	public function dequeue(): void {
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'wc-blocks-style' );
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
	}
}