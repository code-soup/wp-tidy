<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Core;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Restores the classic widgets admin screen instead of the block-based widgets UI.
 */
final class Classic_Widgets implements Tweak_Interface {

	public static function id(): string {
		return 'core.classic_widgets';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'use_widgets_block_editor', '__return_false' );
		add_filter( 'gutenberg_use_widgets_block_editor', '__return_false' );
	}
}