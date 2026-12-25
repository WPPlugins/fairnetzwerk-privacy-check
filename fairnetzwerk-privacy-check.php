<?php
/**
 * Plugin Name:       Fairnetzwerk Privacy Check
 * Plugin URI:        https://www.fairkosmos.de/apps-plugins.html
 * Description:       Shows as a traffic light what your site loads from other servers and which cookies it sets – and what you can do so you may not need a consent banner at all.
 * Version:           1.0.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            heimundmobil
 * Author URI:        https://www.fairkosmos.de/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fairnetzwerk-privacy-check
 *
 * @package FairnetzwerkPrivacyCheck
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FNPC_VERSION', '1.0.1' );
define( 'FNPC_FILE', __FILE__ );
define( 'FNPC_DIR', plugin_dir_path( __FILE__ ) );

require_once FNPC_DIR . 'includes/class-fnpc-rules.php';
require_once FNPC_DIR . 'includes/class-fnpc-scanner.php';
require_once FNPC_DIR . 'includes/class-fnpc-fixes.php';
require_once FNPC_DIR . 'includes/class-fnpc-admin.php';
require_once FNPC_DIR . 'includes/network-box.php';

FNPC_Fixes::init();

if ( is_admin() ) {
	FNPC_Admin::init();
}
