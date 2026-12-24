<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Login;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Remove_Footer_Links implements Tweak_Interface {

	public static function id(): string {
		return 'login.remove_footer_links';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'login_link_separator', '__return_null' );
		add_filter( 'login_site_html_link', '__return_null' );
		add_filter( 'lost_password_html_link', '__return_null' );
		add_filter( 'the_privacy_policy_link', '__return_null' );
	}
}