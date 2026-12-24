<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Security;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Anonymize_Feed_Author implements Tweak_Interface {

	public static function id(): string {
		return 'security.feed_anonymize_author';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'the_author', array( $this, 'filter' ) );
	}

	public function filter( string $author ): string {
		if ( function_exists( 'is_feed' ) && is_feed() ) {
			return get_bloginfo( 'name' );
		}
		return $author;
	}
}