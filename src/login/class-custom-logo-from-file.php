<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Login;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Custom_Logo_From_File implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'login.custom_logo';
	}

	public function register( Config $config ): void {
		$path = $config->get( 'login.logo_path', '' );
		if ( ! $config->enabled( self::id() ) || ! is_string( $path ) || '' === $path ) {
			return;
		}
		if ( ! is_readable( $path ) ) {
			return;
		}

		$this->config = $config;
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'login_headerurl', array( $this, 'logo_url' ) );
		add_filter( 'login_headertext', array( $this, 'logo_title' ) );
	}

	public function logo_url(): string {
		$url = $this->config->get( 'login.logo_link_url', null );
		return is_string( $url ) && '' !== $url ? $url : home_url();
	}

	public function logo_title(): string {
		$title = $this->config->get( 'login.logo_link_title', null );
		return is_string( $title ) && '' !== $title ? $title : get_bloginfo( 'name' );
	}

	public function enqueue(): void {
		$path = $this->config->get( 'login.logo_path', '' );
		if ( ! is_string( $path ) || ! is_readable( $path ) ) {
			return;
		}

		$inline_svg = '';
		$bg_url     = '';
		$filetype   = wp_check_filetype( basename( $path ) );
		$ext        = $filetype['ext'] ?? pathinfo( $path, PATHINFO_EXTENSION );

		if ( 'svg' === strtolower( (string) $ext ) ) {
			$contents = file_get_contents( $path );
			if ( is_string( $contents ) && '' !== $contents ) {
				$inline_svg = $contents;
			}
		} else {
			$mime = $filetype['type'] ?? '';
			if ( is_string( $mime ) && str_starts_with( $mime, 'image/' ) ) {
				$data = file_get_contents( $path );
				if ( is_string( $data ) && '' !== $data ) {
					$bg_url = 'data:' . $mime . ';base64,' . base64_encode( $data );
				}
			}
		}

		?>
		<style type="text/css">
			#login h1 a,
			.login h1 a {
				background-image: none !important;
				width: 100% !important;
				height: auto !important;
				display: flex;
				align-items: center;
				justify-content: center;
			}

			.login .wp-tidy-login-logo svg,
			.login .wp-tidy-login-logo-img {
				width: 50% !important;
				height: auto !important;
				max-width: 280px;
			}

			<?php if ( '' !== $bg_url ) : ?>
			#login h1 a,
			.login h1 a {
				background-image: url(<?php echo esc_url( $bg_url ); ?>) !important;
				background-size: contain;
				background-repeat: no-repeat;
				background-position: center;
				min-height: 80px;
			}
			<?php endif; ?>

			p:empty {
				display: none !important;
			}
		</style>
		<?php if ( '' !== $inline_svg ) : ?>
		<script type="text/javascript">
			document.addEventListener('DOMContentLoaded', function() {
				const logoSvg = <?php echo wp_json_encode( $inline_svg ); ?>;
				const logoLink = document.querySelector('#login h1 a, .login h1 a');
				if ( logoLink && logoSvg ) {
					const wrap = document.createElement('span');
					wrap.className = 'wp-tidy-login-logo';
					wrap.innerHTML = logoSvg;
					logoLink.innerHTML = '';
					logoLink.appendChild(wrap);
				}
			});
		</script>
		<?php endif; ?>
		<?php
	}
}