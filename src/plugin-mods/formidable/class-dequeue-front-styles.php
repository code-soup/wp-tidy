<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\Formidable;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Dequeue_Front_Styles implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'plugin_mods.formidable.dequeue_front_styles';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		$priority     = (int) $config->get( 'plugin_mods.formidable.dequeue_priority', 1001 );
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue' ), $priority );
	}

	public function dequeue(): void {
		$handles = $this->config->get( 'plugin_mods.formidable.style_handles', array( 'formidable' ) );
		if ( ! is_array( $handles ) ) {
			return;
		}

		$mode = $this->config->get( 'plugin_mods.formidable.dequeue_mode', 'always' );
		if ( 'when_no_form_on_page' === $mode && $this->currentPageHasFormidable() ) {
			return;
		}

		foreach ( $handles as $handle ) {
			if ( is_string( $handle ) && '' !== $handle ) {
				wp_dequeue_style( $handle );
			}
		}
	}

	private function currentPageHasFormidable(): bool {
		if ( is_admin() || ! is_singular() ) {
			return false;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}
		$content = (string) $post->post_content;
		if ( has_shortcode( $content, 'formidable' ) || has_shortcode( $content, 'formidable_register' ) ) {
			return true;
		}
		if ( function_exists( 'has_block' ) ) {
			return has_block( 'formidable/simple-form', $post ) || has_block( 'formidable/form-selector', $post );
		}
		return false;
	}
}