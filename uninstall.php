<?php
/**
 * Uninstall: remove all stored data.
 *
 * @package FairnetzwerkPrivacyCheck
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'fnpc_result' );
delete_option( 'fnpc_extra_urls' );
delete_option( 'fnpc_fixes' );
