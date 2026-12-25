<?php
/**
 * Box on the plugin's own settings page: the other free plugins of the Fairnetzwerk and a donation link.
 * Text only – nothing is loaded from other servers.
 *
 * @package FairnetzwerkPrivacyCheck
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print the box.
 */
function fnpc_network_box() {
	$overview = 'https://www.fairkosmos.de/apps-plugins.html';
	$items    = array(
		array( 'Fairnetzwerk SEO', __( 'Lightweight SEO: titles, descriptions, sitemap and Schema.org', 'fairnetzwerk-privacy-check' ), 'https://wordpress.org/plugins/fairnetzwerk-seo/' ),
		array( 'Fairnetzwerk Safe Updates', __( 'Backup before every update and automatic rollback', 'fairnetzwerk-privacy-check' ), '' ),
		array( 'Fairnetzwerk Anti-Spam', __( 'Spam protection without Google reCAPTCHA', 'fairnetzwerk-privacy-check' ), '' ),
		array( 'Fairnetzwerk Image Optimizer', __( 'WebP and AVIF on your own server', 'fairnetzwerk-privacy-check' ), '' ),
		array( 'Fairnetzwerk Mail Check', __( 'Test email, SPF/DKIM/DMARC check and SMTP', 'fairnetzwerk-privacy-check' ), '' ),
		array( 'Fairnetzwerk Link Watch', __( 'Broken links, redirects and 404 log', 'fairnetzwerk-privacy-check' ), '' ),
	);
	?>
	<div style="max-width:780px;margin-top:28px;background:#fff;border:1px solid #c3c4c7;border-left:4px solid #e8742a;padding:6px 16px 10px">
		<h2 style="margin-top:10px"><?php esc_html_e( 'More from the Fairnetzwerk', 'fairnetzwerk-privacy-check' ); ?></h2>
		<p><?php esc_html_e( 'Free WordPress plugins without tracking and without upsell nags:', 'fairnetzwerk-privacy-check' ); ?></p>
		<ul style="list-style:disc;margin-left:20px">
			<?php foreach ( $items as $item ) : ?>
				<li><a href="<?php echo esc_url( '' !== $item[2] ? $item[2] : $overview ); ?>" target="_blank" rel="noopener"><strong><?php echo esc_html( $item[0] ); ?></strong></a> – <?php echo esc_html( $item[1] ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p><a href="<?php echo esc_url( $overview ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'All plugins and apps of the Fairnetzwerk', 'fairnetzwerk-privacy-check' ); ?></a></p>
		<p><?php esc_html_e( 'Do you like this plugin? It stays free – a small donation helps to keep it that way.', 'fairnetzwerk-privacy-check' ); ?> <a href="https://paypal.me/olivereickelmann" target="_blank" rel="noopener"><?php esc_html_e( 'Donate', 'fairnetzwerk-privacy-check' ); ?></a></p>
	</div>
	<?php
}
