<?php
/**
 * The scan: loads your own pages like a first-time visitor and lists everything
 * they load from other servers and every cookie they set.
 *
 * @package FairnetzwerkPrivacyCheck
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scanner.
 */
class FNPC_Scanner {

	const OPT_RESULT = 'fnpc_result';
	const OPT_EXTRA  = 'fnpc_extra_urls';
	const MAX_EXTRA  = 10;
	const MAX_CSS    = 30;
	const MAX_HOPS   = 3;

	/**
	 * Pages to scan: home, newest post, newest page and the extra pages from the settings.
	 *
	 * @return array
	 */
	public static function urls() {
		$urls = array( home_url( '/' ) );
		foreach ( array( 'post', 'page' ) as $type ) {
			$p = get_posts(
				array(
					'post_type'      => $type,
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'has_password'   => false,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'fields'         => 'ids',
				)
			);
			if ( $p ) {
				$urls[] = get_permalink( $p[0] );
			}
		}
		foreach ( (array) get_option( self::OPT_EXTRA, array() ) as $u ) {
			$urls[] = $u;
		}
		return array_values( array_unique( array_filter( $urls ) ) );
	}

	/**
	 * Clean the list of extra pages (only addresses of this site).
	 *
	 * @param string $text One address per line.
	 * @return array
	 */
	public static function clean_extra( $text ) {
		$out = array();
		foreach ( preg_split( '/[\r\n]+/', (string) $text ) as $line ) {
			$u = esc_url_raw( trim( $line ) );
			if ( '' !== $u && self::is_allowed( $u ) ) {
				$out[] = $u;
			}
		}
		return array_slice( array_values( array_unique( $out ) ), 0, self::MAX_EXTRA );
	}

	/**
	 * Base domain of the site (without www).
	 *
	 * @return array
	 */
	private static function own_hosts() {
		$hosts = array();
		foreach ( array( home_url(), site_url() ) as $u ) {
			$h = strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) );
			if ( '' !== $h ) {
				$hosts[] = preg_replace( '/^www\./', '', $h );
			}
		}
		return array_unique( $hosts );
	}

	/**
	 * Does a host belong to this site (same domain or a subdomain of it)?
	 *
	 * @param string $host Host.
	 * @return bool
	 */
	public static function is_own( $host ) {
		$host = strtolower( $host );
		foreach ( self::own_hosts() as $own ) {
			if ( $host === $own || ( strlen( $host ) > strlen( $own ) && substr( $host, -strlen( $own ) - 1 ) === '.' . $own ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * May the scanner open this address? Only http(s) addresses of this site.
	 *
	 * @param string $url Address.
	 * @return bool
	 */
	public static function is_allowed( $url ) {
		$p = wp_parse_url( $url );
		return is_array( $p )
			&& isset( $p['scheme'], $p['host'] )
			&& in_array( strtolower( $p['scheme'] ), array( 'http', 'https' ), true )
			&& ! isset( $p['user'] )
			&& ! isset( $p['pass'] )
			&& self::is_own( $p['host'] );
	}

	/**
	 * Open an address of this site. Redirects are followed one at a time, and every
	 * destination is validated before it is requested. wp_safe_remote_get() additionally
	 * rejects internal network addresses and unusual ports.
	 *
	 * @param string $url     Address.
	 * @param int    $timeout Timeout in seconds.
	 * @param array  $cookies Names of all cookies set on the way.
	 * @return array|WP_Error
	 */
	private static function fetch( $url, $timeout, array &$cookies = array() ) {
		for ( $hop = 0; $hop <= self::MAX_HOPS; $hop++ ) {
			if ( ! self::is_allowed( $url ) ) {
				return new WP_Error( 'fnpc_foreign', __( 'leads to an address outside this site and was not opened', 'fairnetzwerk-privacy-check' ) );
			}
			$r = wp_safe_remote_get(
				$url,
				array(
					'timeout'     => $timeout,
					'redirection' => 0,
					'headers'     => array( 'Cache-Control' => 'no-cache' ),
					'sslverify'   => apply_filters( 'https_local_ssl_verify', false, $url ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
				)
			);
			if ( is_wp_error( $r ) ) {
				return $r;
			}
			foreach ( wp_remote_retrieve_cookies( $r ) as $c ) {
				$cookies[] = (string) $c->name;
			}
			$location = wp_remote_retrieve_header( $r, 'location' );
			if ( is_array( $location ) ) {
				$location = end( $location );
			}
			if ( ! in_array( (int) wp_remote_retrieve_response_code( $r ), array( 301, 302, 303, 307, 308 ), true ) || '' === (string) $location ) {
				return $r;
			}
			$url = WP_Http::make_absolute_url( (string) $location, $url );
		}
		return new WP_Error( 'fnpc_redirects', __( 'too many redirects', 'fairnetzwerk-privacy-check' ) );
	}

	/**
	 * Run the scan and store the result.
	 *
	 * @return array
	 */
	public static function run() {
		$result = array(
			'time'     => time(),
			'pages'    => array(),
			'findings' => array(),
			'cookies'  => array(),
		);
		$css = array();
		foreach ( self::urls() as $url ) {
			$cookies = array();
			$r       = self::fetch( $url, 20, $cookies );
			foreach ( $cookies as $name ) {
				if ( ! isset( $result['cookies'][ $name ] ) ) {
					$result['cookies'][ $name ] = array();
				}
				$result['cookies'][ $name ][] = $url;
			}
			if ( is_wp_error( $r ) ) {
				$result['pages'][] = array(
					'url'   => $url,
					'code'  => 0,
					'error' => $r->get_error_message(),
				);
				continue;
			}
			$code              = (int) wp_remote_retrieve_response_code( $r );
			$result['pages'][] = array(
				'url'  => $url,
				'code' => $code,
			);
			if ( 200 !== $code ) {
				continue;
			}
			$body = (string) wp_remote_retrieve_body( $r );
			foreach ( self::external_urls( $body, $url ) as $ext ) {
				self::add_finding( $result['findings'], $ext, $url );
			}
			foreach ( self::own_stylesheets( $body ) as $sheet ) {
				if ( ! isset( $css[ $sheet ] ) && count( $css ) < self::MAX_CSS ) {
					$css[ $sheet ] = self::css_urls( $sheet );
				}
				foreach ( isset( $css[ $sheet ] ) ? $css[ $sheet ] : array() as $ext ) {
					self::add_finding( $result['findings'], $ext, $url );
				}
			}
		}
		$result['level'] = self::level( $result );
		update_option( self::OPT_RESULT, $result, false );
		return $result;
	}

	/**
	 * Add one external address to the findings, grouped by service.
	 *
	 * @param array  $findings Findings.
	 * @param string $ext      External address.
	 * @param string $page     Page where it was found.
	 */
	private static function add_finding( array &$findings, $ext, $page ) {
		$host             = strtolower( (string) wp_parse_url( $ext, PHP_URL_HOST ) );
		list( $name, $c ) = FNPC_Rules::classify( $host );
		if ( preg_match( '/(^|\.)google\.[a-z.]+$/', $host ) && false !== strpos( (string) wp_parse_url( $ext, PHP_URL_PATH ), '/maps' ) ) {
			$name = 'Google Maps';
			$c    = 'embed';
		}
		$key = $name;
		if ( ! isset( $findings[ $key ] ) ) {
			$findings[ $key ] = array(
				'name'     => $name,
				'category' => $c,
				'hosts'    => array(),
				'examples' => array(),
				'pages'    => array(),
			);
		}
		$f = &$findings[ $key ];
		if ( ! in_array( $host, $f['hosts'], true ) ) {
			$f['hosts'][] = $host;
		}
		if ( count( $f['examples'] ) < 3 && ! in_array( $ext, $f['examples'], true ) ) {
			$f['examples'][] = substr( $ext, 0, 200 );
		}
		if ( ! in_array( $page, $f['pages'], true ) ) {
			$f['pages'][] = $page;
		}
	}

	/**
	 * Does a link element load something? Links such as profile or canonical only name an address.
	 *
	 * @param string $rel Value of the rel attribute.
	 * @return bool
	 */
	private static function link_loads( $rel ) {
		$loading = array( 'stylesheet', 'icon', 'apple-touch-icon', 'apple-touch-icon-precomposed', 'mask-icon', 'manifest', 'preload', 'modulepreload', 'prefetch', 'prerender', 'preconnect', 'dns-prefetch' );
		return (bool) array_intersect( preg_split( '/\s+/', strtolower( trim( $rel ) ) ), $loading );
	}

	/**
	 * Stylesheets of this site that a page loads.
	 *
	 * @param string $html HTML.
	 * @return array
	 */
	public static function own_stylesheets( $html ) {
		$out = array();
		if ( '' === trim( $html ) ) {
			return $out;
		}
		$doc  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$home = wp_parse_url( home_url() );
		foreach ( $doc->getElementsByTagName( 'link' ) as $el ) {
			if ( ! in_array( 'stylesheet', preg_split( '/\s+/', strtolower( (string) $el->getAttribute( 'rel' ) ) ), true ) ) {
				continue;
			}
			$u = trim( (string) $el->getAttribute( 'href' ) );
			if ( 0 === strpos( $u, '//' ) ) {
				$u = $home['scheme'] . ':' . $u;
			} elseif ( 0 === strpos( $u, '/' ) ) {
				$u = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $u;
			}
			if ( preg_match( '#^https?://#i', $u ) && self::is_own( (string) wp_parse_url( $u, PHP_URL_HOST ) ) ) {
				$out[] = $u;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * External addresses inside one of the site's own stylesheets (for example imported web fonts).
	 *
	 * @param string $sheet Address of the stylesheet.
	 * @return array
	 */
	private static function css_urls( $sheet ) {
		$r = self::fetch( $sheet, 5 );
		if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
			return array();
		}
		return self::external_from_css( (string) wp_remote_retrieve_body( $r ) );
	}

	/**
	 * External addresses in CSS text: @import and url().
	 *
	 * @param string $text CSS.
	 * @return array
	 */
	public static function external_from_css( $text ) {
		$text  = (string) preg_replace( '#/\*.*?\*/#s', '', $text );
		$found = array();
		if ( preg_match_all( '#url\(\s*[\'"]?((?:https?:)?//[^\'")\s]+)#i', $text, $m ) ) {
			$found = $m[1];
		}
		if ( preg_match_all( '#@import\s+[\'"]((?:https?:)?//[^\'"]+)#i', $text, $m ) ) {
			$found = array_merge( $found, $m[1] );
		}
		return self::only_external( $found );
	}

	/**
	 * All external addresses a page loads.
	 *
	 * @param string $html HTML.
	 * @param string $page Page address.
	 * @return array
	 */
	public static function external_urls( $html, $page ) {
		$found = array();
		if ( '' === trim( $html ) ) {
			return $found;
		}
		$doc  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$attrs = array(
			'script' => array( 'src' ),
			'link'   => array( 'href' ),
			'img'    => array( 'src', 'srcset', 'data-src' ),
			'iframe' => array( 'src', 'data-src' ),
			'source' => array( 'src', 'srcset' ),
			'video'  => array( 'src', 'poster' ),
			'audio'  => array( 'src' ),
			'embed'  => array( 'src' ),
			'object' => array( 'data' ),
			'input'  => array( 'src' ),
		);
		foreach ( $attrs as $tag => $names ) {
			foreach ( $doc->getElementsByTagName( $tag ) as $el ) {
				if ( 'link' === $tag && ! self::link_loads( (string) $el->getAttribute( 'rel' ) ) ) {
					continue;
				}
				foreach ( $names as $n ) {
					$v = trim( (string) $el->getAttribute( $n ) );
					if ( '' === $v ) {
						continue;
					}
					foreach ( false !== strpos( $n, 'srcset' ) ? explode( ',', $v ) : array( $v ) as $part ) {
						$part    = trim( preg_replace( '/\s+\S+$/', '', trim( $part ) ) );
						$found[] = $part;
					}
				}
			}
		}
		// Addresses inside inline styles and scripts (e.g. url(...), @import, loaders).
		foreach ( array( 'style', 'script' ) as $tag ) {
			foreach ( $doc->getElementsByTagName( $tag ) as $el ) {
				if ( 'script' === $tag && ( '' !== (string) $el->getAttribute( 'src' ) || 'application/ld+json' === strtolower( (string) $el->getAttribute( 'type' ) ) ) ) {
					continue;
				}
				$text = (string) $el->textContent; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMNode property.
				if ( preg_match_all( '#(?:https?:)?\\\\?/\\\\?/[a-z0-9.-]+\.[a-z]{2,}[^\s"\'()<>\\\\]*#i', $text, $m ) ) {
					foreach ( $m[0] as $u ) {
						$u = str_replace( '\\/', '/', $u );
						// Only known services: inline scripts often mention addresses they never load.
						$h = strtolower( (string) wp_parse_url( 0 === strpos( $u, '//' ) ? 'https:' . $u : $u, PHP_URL_HOST ) );
						if ( 'style' === $tag || 'other' !== FNPC_Rules::classify( $h )[1] ) {
							$found[] = $u;
						}
					}
				}
			}
		}
		foreach ( $doc->getElementsByTagName( '*' ) as $el ) {
			$style = (string) $el->getAttribute( 'style' );
			if ( '' !== $style && preg_match_all( '#url\(\s*[\'"]?([^\'")]+)#i', $style, $m ) ) {
				foreach ( $m[1] as $u ) {
					$found[] = $u;
				}
			}
		}

		unset( $page );
		return self::only_external( $found );
	}

	/**
	 * Keep only addresses of other servers.
	 *
	 * @param array $found Addresses.
	 * @return array
	 */
	private static function only_external( array $found ) {
		$out = array();
		foreach ( $found as $u ) {
			$u = html_entity_decode( trim( $u ), ENT_QUOTES );
			if ( 0 === strpos( $u, '//' ) ) {
				$u = 'https:' . $u;
			}
			if ( ! preg_match( '#^https?://#i', $u ) ) {
				continue;
			}
			$host = strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) );
			if ( '' === $host || self::is_own( $host ) || ! preg_match( '/\.[a-z]{2,}$/', $host ) ) {
				continue;
			}
			$out[] = $u;
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Traffic light: green 0, yellow 1, red 2, grey 3 (nothing found, but not every page could be opened).
	 *
	 * @param array $result Scan result.
	 * @return int
	 */
	public static function level( array $result ) {
		$level = $result['cookies'] ? 1 : 0;
		foreach ( $result['findings'] as $f ) {
			$level = max( $level, FNPC_Rules::severity( $f['category'] ) );
		}
		if ( 0 === $level ) {
			foreach ( $result['pages'] as $p ) {
				if ( 200 !== (int) $p['code'] ) {
					return 3;
				}
			}
		}
		return $level;
	}

	/**
	 * Last stored result.
	 *
	 * @return array|null
	 */
	public static function last() {
		$r = get_option( self::OPT_RESULT );
		return is_array( $r ) ? $r : null;
	}
}
