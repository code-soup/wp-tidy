<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Core;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Enable_Svg_Upload implements Tweak_Interface {

	public static function id(): string {
		return 'core.enable_svg_upload';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'upload_mimes', array( $this, 'mimes' ) );
		add_filter( 'wp_check_filetype_and_ext', array( $this, 'filetype' ), 10, 4 );
		add_filter( 'wp_prepare_attachment_for_js', array( $this, 'preview' ), 10, 2 );
	}

	/**
	 * @param array<string, string> $mimes
	 * @return array<string, string>
	 */
	public function mimes( array $mimes ): array {
		$mimes['svg'] = 'image/svg+xml';
		return $mimes;
	}

	/**
	 * @param array<string, mixed> $data
	 * @param array<string, string> $mimes
	 * @return array<string, mixed>
	 */
	public function filetype( array $data, string $file, string $filename, array $mimes ): array {
		$wp_filetype     = wp_check_filetype( $filename, $mimes );
		$data['ext']     = $wp_filetype['ext'];
		$data['type']    = $wp_filetype['type'];
		$data['proper_filename'] = $data['proper_filename'] ?? $filename;
		return $data;
	}

	/**
	 * @param array<string, mixed> $response
	 * @return array<string, mixed>
	 */
	public function preview( array $response, $attachment ): array {
		if ( isset( $response['subtype'] ) && 'svg+xml' === $response['subtype'] ) {
			$response['sizes'] = array(
				'full' => array(
					'height'      => 150,
					'width'       => 150,
					'url'         => $response['url'],
					'orientation' => 'landscape',
				),
			);
		}
		return $response;
	}
}