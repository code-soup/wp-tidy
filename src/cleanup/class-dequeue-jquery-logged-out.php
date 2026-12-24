<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Dequeue_Jquery_Logged_Out implements Tweak_Interface {

	public static function id(): string {
		return 'cleanup.dequeue_jquery_logged_out';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_action( 'wp_footer', array( $this, 'dequeue' ), 10 );
	}

	public function dequeue(): void {
		if ( is_user_logged_in() ) {
			return;
		}
		wp_dequeue_script( 'jquery' );
		wp_dequeue_script( 'wp-a11y-js-translations' );
		wp_dequeue_script( 'wp-i18n-js-after' );
	}
}