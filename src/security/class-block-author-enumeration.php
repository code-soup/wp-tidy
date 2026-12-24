<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Security;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Block_Author_Enumeration implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'security.block_author_enumeration';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		add_action( 'template_redirect', array( $this, 'handle' ) );
	}

	public function handle(): void {
		if ( ! function_exists( 'is_author' ) || ! is_author() || is_user_logged_in() ) {
			return;
		}
		if ( $this->config->get( 'security.log_author_enumeration', false ) ) {
			error_log( 'wp-tidy: blocked author enumeration request' );
		}
		wp_safe_redirect( home_url(), 301 );
		exit;
	}
}