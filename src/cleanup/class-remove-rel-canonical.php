<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Cleanup;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Remove_Rel_Canonical implements Tweak_Interface {

	public static function id(): string {
		return 'cleanup.remove_rel_canonical';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_action( 'after_setup_theme', static function (): void {
			remove_action( 'wp_head', 'rel_canonical' );
		}, 20 );
	}
}