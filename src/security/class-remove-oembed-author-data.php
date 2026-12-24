<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Security;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Remove_Oembed_Author_Data implements Tweak_Interface {

	public static function id(): string {
		return 'security.oembed_remove_author';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'oembed_response_data', array( $this, 'filter' ) );
	}

	/**
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>
	 */
	public function filter( array $data ): array {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}
}