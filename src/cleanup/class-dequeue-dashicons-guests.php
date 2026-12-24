<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Dequeues dashicons for visitors who are not logged in.
 */
final class Dequeue_Dashicons_Guests implements Tweak_Interface {

	public static function id(): string {
		return 'cleanup.dequeue_dashicons_guests';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue' ), 100 );
	}

	public function dequeue(): void {
		if ( is_user_logged_in() ) {
			return;
		}
		wp_dequeue_style( 'dashicons' );
		wp_deregister_style( 'dashicons' );
	}
}