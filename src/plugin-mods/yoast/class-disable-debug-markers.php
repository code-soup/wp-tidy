<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\Yoast;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Disable_Debug_Markers implements Tweak_Interface {

	public static function id(): string {
		return 'plugin_mods.yoast.disable_debug_markers';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'wpseo_debug_markers', '__return_false' );
	}
}