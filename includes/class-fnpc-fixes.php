<?php
/**
 * One-click fixes for things WordPress itself loads from other servers.
 *
 * @package FairnetzwerkPrivacyCheck
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fixes.
 */
class FNPC_Fixes {

	const OPT = 'fnpc_fixes';

	/**
	 * Is a fix switched on?
	 *
	 * @param string $key Fix key.
	 * @return bool
	 */
	public static function on( $key ) {
		$o = get_option( self::OPT, array() );
		return is_array( $o ) && ! empty( $o[ $key ] );
	}

	/**
	 * Switch a fix on or off.
	 *
	 * @param string $key Fix key.
	 * @param bool   $on  On.
	 */
	public static function set( $key, $on ) {
		$o         = get_option( self::OPT, array() );
		$o         = is_array( $o ) ? $o : array();
		$o[ $key ] = $on ? 1 : 0;
		update_option( self::OPT, $o );
	}

	/**
	 * Apply the active fixes.
	 */
	public static function init() {
		if ( self::on( 'emoji' ) ) {
			add_action( 'init', array( __CLASS__, 'disable_emoji' ) );
		}
	}

	/**
	 * Stop WordPress from loading emoji images and scripts from wordpress.org.
	 */
	public static function disable_emoji() {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
	}
}
