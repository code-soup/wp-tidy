<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Security;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Block_Rest_Route_Discovery implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'security.block_rest_discovery';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		add_filter( 'rest_pre_dispatch', array( $this, 'filter' ), 10, 3 );
	}

	/**
	 * @param mixed $result
	 * @return mixed
	 */
	public function filter( $result, $server, $request ) {
		if ( ! $request instanceof \WP_REST_Request ) {
			return $result;
		}

		$method = $request->get_method();
		if ( 'GET' !== $method && 'HEAD' !== $method ) {
			return $result;
		}

		$route = $request->get_route();
		if ( ! is_string( $route ) ) {
			return $result;
		}

		$route = untrailingslashit( $route );
		if ( '' === $route || '/' === $route ) {
			return new \WP_Error( 'rest_not_found', '', array( 'status' => 404 ) );
		}

		$extra = $this->config->get( 'security.rest_discovery_extra_routes', array() );
		if ( is_array( $extra ) ) {
			foreach ( $extra as $extra_route ) {
				if ( ! is_string( $extra_route ) || '' === $extra_route ) {
					continue;
				}
				if ( untrailingslashit( $route ) === untrailingslashit( $extra_route ) ) {
					return new \WP_Error( 'rest_not_found', '', array( 'status' => 404 ) );
				}
			}
		}

		if ( preg_match( '#^/[^/]+/[^/]+$#', $route ) ) {
			return new \WP_Error( 'rest_not_found', '', array( 'status' => 404 ) );
		}

		return $result;
	}
}