<?php
/**
 * Known external services and what to do about them.
 *
 * @package FairnetzwerkPrivacyCheck
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Knowledge base: host patterns (data/services.json), category and advice.
 *
 * Categories:
 * - tracking: analytics, ads and social pixels – need consent before loading.
 * - embed:    third-party content (videos, maps, social posts) – need consent or a click-to-load.
 * - fonts:    web fonts from a third party – transfer the visitor's IP address; host them yourself.
 * - cdn:      scripts or styles from a third-party server – transfer the IP address; host them yourself.
 * - other:    any other external server.
 */
class FNPC_Rules {

	/**
	 * Known services.
	 *
	 * @return array
	 */
	public static function services() {
		static $list = null;
		if ( null === $list ) {
			// Detection list only: host patterns to recognize what a page loads. Nothing is loaded from them.
			$json = file_get_contents( FNPC_DIR . 'data/services.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			$data = json_decode( (string) $json, true );
			$list = array();
			foreach ( is_array( $data ) ? $data : array() as $s ) {
				if ( isset( $s['pattern'], $s['name'], $s['category'] ) ) {
					$list[] = array( (string) $s['pattern'], (string) $s['name'], (string) $s['category'] );
				}
			}
		}
		return $list;
	}

	/**
	 * Name and category of an external host.
	 *
	 * @param string $host Host name.
	 * @return array{0:string,1:string}
	 */
	public static function classify( $host ) {
		foreach ( self::services() as $s ) {
			if ( preg_match( $s[0], $host ) ) {
				return array( $s[1], $s[2] );
			}
		}
		return array( $host, 'other' );
	}

	/**
	 * Severity of a category: 2 = red, 1 = yellow.
	 *
	 * @param string $category Category.
	 * @return int
	 */
	public static function severity( $category ) {
		return in_array( $category, array( 'tracking', 'embed', 'fonts' ), true ) ? 2 : 1;
	}

	/**
	 * Category label.
	 *
	 * @param string $category Category.
	 * @return string
	 */
	public static function category_label( $category ) {
		$l = array(
			'tracking' => __( 'Tracking', 'fairnetzwerk-privacy-check' ),
			'embed'    => __( 'Embedded third-party content', 'fairnetzwerk-privacy-check' ),
			'fonts'    => __( 'Fonts from a third party', 'fairnetzwerk-privacy-check' ),
			'cdn'      => __( 'Files from a third-party server', 'fairnetzwerk-privacy-check' ),
			'other'    => __( 'Other external server', 'fairnetzwerk-privacy-check' ),
			'cookie'   => __( 'Cookie', 'fairnetzwerk-privacy-check' ),
		);
		return isset( $l[ $category ] ) ? $l[ $category ] : $category;
	}

	/**
	 * Plain-language advice for a finding.
	 *
	 * @param string $name     Service name.
	 * @param string $category Category.
	 * @return string
	 */
	public static function advice( $name, $category ) {
		switch ( $name ) {
			case 'Google Fonts':
				return __( 'Every visit sends the visitor\'s IP address to Google. In Germany, loading Google Fonts like this has led to warning letters since a 2022 court ruling. Host the fonts on your own server (many themes have a setting for this).', 'fairnetzwerk-privacy-check' );
			case 'WordPress emoji':
				return __( 'WordPress loads emoji images from wordpress.org. Switch this off below – modern browsers show emoji by themselves.', 'fairnetzwerk-privacy-check' );
			case 'Gravatar':
				return __( 'Profile pictures in comments are loaded from Gravatar, which sends the IP address and a hash of the email address. Switch off avatars under Settings > Discussion or use a plugin for local avatars.', 'fairnetzwerk-privacy-check' );
			case 'YouTube':
			case 'Vimeo':
				return __( 'The video player connects before anyone presses play – the "no-cookie" variant of YouTube does too. Show a preview image and load the video only after a click.', 'fairnetzwerk-privacy-check' );
			case 'Google Maps':
			case 'OpenStreetMap':
				return __( 'The map is loaded from a third-party server on every visit. Show a picture of the map with a link instead, or load the map only after a click.', 'fairnetzwerk-privacy-check' );
		}
		switch ( $category ) {
			case 'tracking':
				return __( 'Tracking service: it may only load after the visitor has agreed. Remove it if you do not really need it – then you may not need a consent banner at all.', 'fairnetzwerk-privacy-check' );
			case 'embed':
				return __( 'Third-party content: the provider receives the visitor\'s IP address as soon as the page loads. Load it only after a click, or replace it with a link.', 'fairnetzwerk-privacy-check' );
			case 'fonts':
				return __( 'Fonts from a third party send the visitor\'s IP address there. Host the fonts on your own server.', 'fairnetzwerk-privacy-check' );
			case 'cdn':
				return __( 'Files from a third-party server send the visitor\'s IP address there. Put a copy on your own server.', 'fairnetzwerk-privacy-check' );
			case 'cookie':
				return __( 'This cookie is set for every visitor. Check which plugin sets it and whether it is technically necessary.', 'fairnetzwerk-privacy-check' );
		}
		return __( 'Your page loads something from this server. Find out which plugin or theme adds it and whether it can be hosted on your own server.', 'fairnetzwerk-privacy-check' );
	}
}
