<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Security;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Sanitize_Login_Errors implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'security.login_generic_errors';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		add_filter( 'login_errors', array( $this, 'filter' ) );
	}

	public function filter( string $error ): string {
		$message = $this->config->get( 'security.login_error_message', 'Invalid username or password.' );
		return is_string( $message ) && '' !== $message ? $message : 'Invalid username or password.';
	}
}