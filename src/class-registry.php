<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy;

use CodeSoup\Wp_Tidy\Cleanup\Dequeue_Block_Library_Styles;
use CodeSoup\Wp_Tidy\Cleanup\Dequeue_Jquery_Logged_Out;
use CodeSoup\Wp_Tidy\Cleanup\Disable_Emojis;
use CodeSoup\Wp_Tidy\Cleanup\Disable_Feeds;
use CodeSoup\Wp_Tidy\Cleanup\Disable_Global_Styles;
use CodeSoup\Wp_Tidy\Cleanup\Disable_Oembed_Routes;
use CodeSoup\Wp_Tidy\Cleanup\Remove_Rel_Canonical;
use CodeSoup\Wp_Tidy\Cleanup\Remove_Wp_Head_Noise;
use CodeSoup\Wp_Tidy\Cleanup\Dequeue_Dashicons_Guests;
use CodeSoup\Wp_Tidy\Cleanup\Deregister_Wp_Embed;
use CodeSoup\Wp_Tidy\Cleanup\Disable_Speculation_Rules;
use CodeSoup\Wp_Tidy\Cleanup\Strip_Print_Styles_Handles;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;
use CodeSoup\Wp_Tidy\Core\Disable_Core_Sitemaps;
use CodeSoup\Wp_Tidy\Core\Disable_Random_Content_Redirect;
use CodeSoup\Wp_Tidy\Core\Disable_Xml_Rpc;
use CodeSoup\Wp_Tidy\Core\Enable_Svg_Upload;
use CodeSoup\Wp_Tidy\Core\Jpeg_Quality;
use CodeSoup\Wp_Tidy\Core\Classic_Widgets;
use CodeSoup\Wp_Tidy\Core\Slug_Underscores_To_Dashes;
use CodeSoup\Wp_Tidy\Login\Custom_Logo_From_File;
use CodeSoup\Wp_Tidy\Login\Remove_Footer_Links;
use CodeSoup\Wp_Tidy\Plugin_Mods\Action_Scheduler\Action_Scheduler_Cleanup;
use CodeSoup\Wp_Tidy\Plugin_Mods\Dequeue_Plugin_Styles;
use CodeSoup\Wp_Tidy\Plugin_Mods\Formidable\Dequeue_Front_Styles;
use CodeSoup\Wp_Tidy\Plugin_Mods\Gravity_Forms\Disable_Css as Gravity_Forms_Disable_Css;
use CodeSoup\Wp_Tidy\Plugin_Mods\Ninja_Forms\Dequeue_Assets as Ninja_Forms_Dequeue_Assets;
use CodeSoup\Wp_Tidy\Plugin_Mods\Ninja_Tables\Dequeue_Assets as Ninja_Tables_Dequeue_Assets;
use CodeSoup\Wp_Tidy\Plugin_Mods\Ninja_Tables\Disable_Default_Styling;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Dequeue_Assets_Off_Shop;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Disable_Brands_Feature;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Disable_Default_Styles;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Disable_Marketplace_Suggestions;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Hide_Paid_Shipping_When_Free;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Limit_Cart_Fragments;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Remove_Cart_Collaterals;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Remove_Product_Tabs;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Remove_Single_Product_Summary_Hooks;
use CodeSoup\Wp_Tidy\Plugin_Mods\WooCommerce\Trim_Admin_Marketing_Menu;
use CodeSoup\Wp_Tidy\Plugin_Mods\Yoast\Disable_Debug_Markers;
use CodeSoup\Wp_Tidy\Plugin_Mods\Yoast\Disable_Json_Ld;
use CodeSoup\Wp_Tidy\Plugin_Mods\Yoast\Hide_Version;
use CodeSoup\Wp_Tidy\Security\Anonymize_Feed_Author;
use CodeSoup\Wp_Tidy\Security\Block_Author_Enumeration;
use CodeSoup\Wp_Tidy\Security\Block_Rest_Route_Discovery;
use CodeSoup\Wp_Tidy\Security\Block_User_Sitemap_Provider;
use CodeSoup\Wp_Tidy\Security\Disable_Password_Reset;
use CodeSoup\Wp_Tidy\Security\Remove_Oembed_Author_Data;
use CodeSoup\Wp_Tidy\Security\Remove_Rest_User_Endpoints;
use CodeSoup\Wp_Tidy\Security\Sanitize_Login_Errors;

final class Registry {

	/** @var list<class-string<Tweak_Interface>> */
	private const TWEAKS = array(
		Block_Author_Enumeration::class,
		Remove_Rest_User_Endpoints::class,
		Block_Rest_Route_Discovery::class,
		Remove_Oembed_Author_Data::class,
		Anonymize_Feed_Author::class,
		Sanitize_Login_Errors::class,
		Block_User_Sitemap_Provider::class,
		Disable_Password_Reset::class,
		Disable_Xml_Rpc::class,
		Classic_Widgets::class,
		Disable_Core_Sitemaps::class,
		Disable_Random_Content_Redirect::class,
		Enable_Svg_Upload::class,
		Slug_Underscores_To_Dashes::class,
		Jpeg_Quality::class,
		Remove_Wp_Head_Noise::class,
		Disable_Emojis::class,
		Dequeue_Jquery_Logged_Out::class,
		Dequeue_Block_Library_Styles::class,
		Disable_Global_Styles::class,
		Disable_Feeds::class,
		Remove_Rel_Canonical::class,
		Disable_Oembed_Routes::class,
		Strip_Print_Styles_Handles::class,
		Dequeue_Dashicons_Guests::class,
		Deregister_Wp_Embed::class,
		Disable_Speculation_Rules::class,
		Remove_Footer_Links::class,
		Custom_Logo_From_File::class,
		Hide_Version::class,
		Disable_Debug_Markers::class,
		Disable_Json_Ld::class,
		Dequeue_Front_Styles::class,
		Ninja_Tables_Dequeue_Assets::class,
		Disable_Default_Styling::class,
		Ninja_Forms_Dequeue_Assets::class,
		Dequeue_Plugin_Styles::class,
		Action_Scheduler_Cleanup::class,
		Disable_Default_Styles::class,
		Remove_Single_Product_Summary_Hooks::class,
		Remove_Product_Tabs::class,
		Remove_Cart_Collaterals::class,
		Hide_Paid_Shipping_When_Free::class,
		Dequeue_Assets_Off_Shop::class,
		Disable_Marketplace_Suggestions::class,
		Trim_Admin_Marketing_Menu::class,
		Limit_Cart_Fragments::class,
		Disable_Brands_Feature::class,
		Gravity_Forms_Disable_Css::class,
	);

	public static function register_all( Config $config ): void {
		foreach ( self::TWEAKS as $class ) {
			$instance = new $class();
			$instance->register( $config );
		}
	}
}