<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Security;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Block_User_Sitemap_Provider implements Tweak_Interface {

	public static function id(): string {
		return 'security.disable_user_sitemap';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'filter' ), 10, 2 );
	}

	/**
	 * @param mixed $provider
	 * @return mixed
	 */
	public function filter( $provider, string $name ) {
		if ( 'users' === $name ) {
			return false;
		}
		return $provider;
	}
}