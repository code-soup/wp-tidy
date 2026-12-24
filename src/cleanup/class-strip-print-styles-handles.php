<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Strip_Print_Styles_Handles implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'cleanup.print_styles_strip';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		add_filter( 'print_styles_array', array( $this, 'filter' ), 100 );
	}

	/**
	 * @param array<int, string> $handles
	 * @return array<int, string>
	 */
	public function filter( array $handles ): array {
		$remove = $this->config->get( 'cleanup.print_styles_handles', array() );
		if ( ! is_array( $remove ) || array() === $remove ) {
			return $handles;
		}
		foreach ( $handles as $i => $handle ) {
			if ( in_array( $handle, $remove, true ) ) {
				unset( $handles[ $i ] );
			}
		}
		return $handles;
	}
}