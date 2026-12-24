<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Core;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Jpeg_Quality implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'core.jpeg_quality';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		add_filter( 'jpeg_quality', array( $this, 'quality' ) );
		add_filter( 'wp_editor_set_quality', array( $this, 'quality' ) );
	}

	/**
	 * @param int|string $quality
	 * @return int
	 */
	public function quality( $quality ): int {
		$configured = $this->config->get( 'core.jpeg_quality', 100 );
		return is_numeric( $configured ) ? (int) $configured : 100;
	}
}