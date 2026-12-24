<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Contract;

use CodeSoup\Wp_Tidy\Config;

interface Tweak_Interface {

	public static function id(): string;

	public function register( Config $config ): void;
}