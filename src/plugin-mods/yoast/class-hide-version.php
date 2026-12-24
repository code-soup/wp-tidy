<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\Yoast;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Hide_Version implements Tweak_Interface {

	public static function id(): string {
		return 'plugin_mods.yoast.hide_version';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'wpseo_hide_version', '__return_true' );
	}
}