<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Core;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Disable_Xml_Rpc implements Tweak_Interface {

	public static function id(): string {
		return 'core.disable_xmlrpc';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', '__return_empty_array' );
	}
}