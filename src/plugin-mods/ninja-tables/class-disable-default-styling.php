<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\Ninja_Tables;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Disable_Default_Styling implements Tweak_Interface {

	public static function id(): string {
		return 'plugin_mods.ninja_tables.disable_default_styling';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		add_filter( 'ninja_tables_rendering_table_settings', array( $this, 'filter' ), 10, 3 );
	}

	/**
	 * @param array<string, mixed> $table_settings
	 * @return array<string, mixed>
	 */
	public function filter( array $table_settings, $short_code_data, $table ): array {
		if ( isset( $table_settings['default_styling_library'] ) ) {
			$table_settings['default_styling_library'] = '';
		}
		if ( isset( $table_settings['default_table_style'] ) ) {
			$table_settings['default_table_style'] = '';
		}
		return $table_settings;
	}
}