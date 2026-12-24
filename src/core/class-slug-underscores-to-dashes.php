<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Core;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Slug_Underscores_To_Dashes implements Tweak_Interface {

	public static function id(): string {
		return 'core.slug_underscores_to_dashes';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'sanitize_title', array( $this, 'filter' ), 10, 3 );
	}

	public function filter( string $title, string $raw_title, string $context ): string {
		if ( 'dashed' === $context ) {
			return str_replace( '_', '-', $title );
		}
		return $title;
	}
}