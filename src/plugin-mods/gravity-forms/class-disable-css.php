<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\Gravity_Forms;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

/**
 * Disables Gravity Forms default CSS so the theme can style forms.
 */
final class Disable_Css implements Tweak_Interface {

	public static function id(): string {
		return 'plugin_mods.gravity_forms.disable_css';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'gform_disable_css', '__return_true' );
	}
}