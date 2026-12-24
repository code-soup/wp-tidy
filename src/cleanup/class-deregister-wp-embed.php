<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Deregisters the front-end wp-embed script (complements oEmbed route cleanup).
 */
final class Deregister_Wp_Embed implements Tweak_Interface {

	public static function id(): string {
		return 'cleanup.deregister_wp_embed';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'deregister' ), 100 );
	}

	public function deregister(): void {
		wp_deregister_script( 'wp-embed' );
	}
}