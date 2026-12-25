<?php
/**
 * Admin screen under Tools > Privacy Check.
 *
 * @package FairnetzwerkPrivacyCheck
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin.
 */
class FNPC_Admin {

	const PAGE = 'fairnetzwerk-privacy-check';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_fnpc_scan', array( __CLASS__, 'handle_scan' ) );
		add_action( 'admin_post_fnpc_fix', array( __CLASS__, 'handle_fix' ) );
		add_action( 'admin_post_fnpc_pages', array( __CLASS__, 'handle_pages' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FNPC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_management_page(
			__( 'Fairnetzwerk Privacy Check', 'fairnetzwerk-privacy-check' ),
			__( 'Privacy Check', 'fairnetzwerk-privacy-check' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Link in the plugin list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Check now', 'fairnetzwerk-privacy-check' ) . '</a>' );
		return $links;
	}

	/**
	 * Page URL.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	private static function url( array $args = array() ) {
		return add_query_arg( $args, admin_url( 'tools.php?page=' . self::PAGE ) );
	}

	/**
	 * Permission check for actions.
	 */
	private static function guard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'fairnetzwerk-privacy-check' ), 403 );
		}
	}

	/**
	 * Run a scan.
	 */
	public static function handle_scan() {
		self::guard();
		check_admin_referer( 'fnpc_scan' );
		FNPC_Scanner::run();
		wp_safe_redirect( self::url( array( 'fnpc_done' => 1 ) ) );
		exit;
	}

	/**
	 * Switch a fix on or off.
	 */
	public static function handle_fix() {
		self::guard();
		check_admin_referer( 'fnpc_fix' );
		$fix = isset( $_POST['fix'] ) ? sanitize_key( wp_unslash( $_POST['fix'] ) ) : '';
		$on  = ! empty( $_POST['on'] );
		if ( 'emoji' === $fix ) {
			FNPC_Fixes::set( 'emoji', $on );
		}
		wp_safe_redirect( self::url( array( 'fnpc_fixed' => 1 ) ) );
		exit;
	}

	/**
	 * Save the extra pages.
	 */
	public static function handle_pages() {
		self::guard();
		check_admin_referer( 'fnpc_pages' );
		$text = isset( $_POST['pages'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pages'] ) ) : '';
		update_option( FNPC_Scanner::OPT_EXTRA, FNPC_Scanner::clean_extra( $text ), false );
		wp_safe_redirect( self::url( array( 'fnpc_saved' => 1 ) ) );
		exit;
	}

	/**
	 * Small action form.
	 *
	 * @param string $action Action.
	 * @param string $label  Button label.
	 * @param array  $fields Hidden fields.
	 * @param string $button_class Button class.
	 */
	private static function button( $action, $label, array $fields = array(), $button_class = 'secondary' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 6px 6px 0">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		foreach ( $fields as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
		}
		wp_nonce_field( $action );
		submit_button( $label, $button_class, 'submit', false );
		echo '</form>';
	}

	/**
	 * The page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$r      = FNPC_Scanner::last();
		$colors = array( '#1f7a4d', '#dba617', '#d63638', '#787c82' );
		$titles = array(
			__( 'Green: your pages load nothing from other servers and set no cookies.', 'fairnetzwerk-privacy-check' ),
			__( 'Yellow: your pages load files from other servers or set cookies. Usually easy to fix.', 'fairnetzwerk-privacy-check' ),
			__( 'Red: your pages use services that usually need your visitors\' consent before they load.', 'fairnetzwerk-privacy-check' ),
			__( 'No result: at least one page could not be opened, so there is no green light. See the list of checked pages below.', 'fairnetzwerk-privacy-check' ),
		);
		$fmt    = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Fairnetzwerk Privacy Check', 'fairnetzwerk-privacy-check' ); ?></h1>
			<p style="max-width:780px"><?php esc_html_e( 'The check opens your pages like a first-time visitor and lists everything they load from other servers and every cookie they set. The fewer there are, the less you have to explain in your privacy policy – and if nothing is left, you may not need a consent banner at all.', 'fairnetzwerk-privacy-check' ); ?></p>

			<?php self::button( 'fnpc_scan', $r ? __( 'Check again', 'fairnetzwerk-privacy-check' ) : __( 'Check now', 'fairnetzwerk-privacy-check' ), array(), 'primary' ); ?>

			<?php if ( $r ) : ?>
				<div style="display:flex;align-items:center;gap:16px;max-width:780px;background:#fff;border:1px solid #c3c4c7;padding:14px 18px;margin:12px 0">
					<span aria-hidden="true" style="flex:none;width:44px;height:44px;border-radius:50%;background:<?php echo esc_attr( $colors[ (int) $r['level'] ] ); ?>"></span>
					<div>
						<strong style="font-size:1.15em"><?php echo esc_html( $titles[ (int) $r['level'] ] ); ?></strong><br>
						<small>
							<?php
							/* translators: 1: date and time, 2: number of pages. */
							echo esc_html( sprintf( __( 'Checked on %1$s, %2$d pages.', 'fairnetzwerk-privacy-check' ), wp_date( $fmt, (int) $r['time'] ), count( $r['pages'] ) ) );
							?>
						</small>
					</div>
				</div>

				<?php
				$findings = $r['findings'];
				uasort(
					$findings,
					function ( $a, $b ) {
						return FNPC_Rules::severity( $b['category'] ) - FNPC_Rules::severity( $a['category'] );
					}
				);
				?>
				<?php if ( $findings || $r['cookies'] ) : ?>
					<h2><?php esc_html_e( 'Found', 'fairnetzwerk-privacy-check' ); ?></h2>
					<table class="widefat striped" style="max-width:1100px">
						<thead><tr><th style="width:24px"></th><th><?php esc_html_e( 'What', 'fairnetzwerk-privacy-check' ); ?></th><th><?php esc_html_e( 'Type', 'fairnetzwerk-privacy-check' ); ?></th><th><?php esc_html_e( 'What you can do', 'fairnetzwerk-privacy-check' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $findings as $f ) : ?>
							<tr>
								<td><span aria-hidden="true" style="display:inline-block;width:14px;height:14px;border-radius:50%;background:<?php echo esc_attr( $colors[ FNPC_Rules::severity( $f['category'] ) ] ); ?>"></span></td>
								<td><strong><?php echo esc_html( $f['name'] ); ?></strong><br><small><?php echo esc_html( implode( ', ', $f['hosts'] ) ); ?></small>
									<details><summary><small><?php esc_html_e( 'Details', 'fairnetzwerk-privacy-check' ); ?></small></summary>
										<small>
										<?php foreach ( $f['examples'] as $e ) : ?>
											<code style="word-break:break-all"><?php echo esc_html( $e ); ?></code><br>
										<?php endforeach; ?>
										<?php esc_html_e( 'On:', 'fairnetzwerk-privacy-check' ); ?>
										<?php echo esc_html( implode( ', ', $f['pages'] ) ); ?>
										</small>
									</details>
								</td>
								<td><?php echo esc_html( FNPC_Rules::category_label( $f['category'] ) ); ?></td>
								<td>
									<?php echo esc_html( FNPC_Rules::advice( $f['name'], $f['category'] ) ); ?>
									<?php if ( 'WordPress emoji' === $f['name'] && ! FNPC_Fixes::on( 'emoji' ) ) : ?>
										<br>
										<?php
										self::button(
											'fnpc_fix',
											__( 'Switch off emoji from wordpress.org', 'fairnetzwerk-privacy-check' ),
											array(
												'fix' => 'emoji',
												'on'  => '1',
											)
										);
										?>
									<?php endif; ?>
									<?php if ( 'Gravatar' === $f['name'] ) : ?>
										<br><a href="<?php echo esc_url( admin_url( 'options-discussion.php#show_avatars' ) ); ?>"><?php esc_html_e( 'Open Settings > Discussion', 'fairnetzwerk-privacy-check' ); ?></a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php foreach ( $r['cookies'] as $name => $pages ) : ?>
							<tr>
								<td><span aria-hidden="true" style="display:inline-block;width:14px;height:14px;border-radius:50%;background:<?php echo esc_attr( $colors[1] ); ?>"></span></td>
								<td><strong><?php echo esc_html( $name ); ?></strong><br><small><?php echo esc_html( implode( ', ', array_unique( $pages ) ) ); ?></small></td>
								<td><?php echo esc_html( FNPC_Rules::category_label( 'cookie' ) ); ?></td>
								<td><?php echo esc_html( FNPC_Rules::advice( $name, 'cookie' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<h2><?php esc_html_e( 'Checked pages', 'fairnetzwerk-privacy-check' ); ?></h2>
				<ul style="list-style:disc;margin-left:20px">
					<?php foreach ( $r['pages'] as $p ) : ?>
						<li><a href="<?php echo esc_url( $p['url'] ); ?>"><?php echo esc_html( $p['url'] ); ?></a>
							<?php
							if ( ! empty( $p['error'] ) ) {
								echo ' – ' . esc_html( $p['error'] );
							} elseif ( 200 !== (int) $p['code'] ) {
								/* translators: %d: HTTP status code. */
								echo ' – ' . esc_html( sprintf( __( 'answered with status %d', 'fairnetzwerk-privacy-check' ), (int) $p['code'] ) );
							}
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( FNPC_Fixes::on( 'emoji' ) ) : ?>
				<h2><?php esc_html_e( 'Active fixes', 'fairnetzwerk-privacy-check' ); ?></h2>
				<p><?php esc_html_e( 'Emoji from wordpress.org are switched off.', 'fairnetzwerk-privacy-check' ); ?> <?php self::button( 'fnpc_fix', __( 'Switch on again', 'fairnetzwerk-privacy-check' ), array( 'fix' => 'emoji' ), 'link' ); ?></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'More pages to check', 'fairnetzwerk-privacy-check' ); ?></h2>
			<p><?php esc_html_e( 'The home page, the newest post and the newest page are always checked. Add pages with a contact form, a map or videos here – one address of this site per line, up to 10.', 'fairnetzwerk-privacy-check' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fnpc_pages">
				<?php wp_nonce_field( 'fnpc_pages' ); ?>
				<textarea name="pages" rows="4" class="large-text code" style="max-width:780px"><?php echo esc_textarea( implode( "\n", (array) get_option( FNPC_Scanner::OPT_EXTRA, array() ) ) ); ?></textarea>
				<?php submit_button( __( 'Save pages', 'fairnetzwerk-privacy-check' ), 'secondary', 'submit', false ); ?>
			</form>

			<h2><?php esc_html_e( 'Good to know', 'fairnetzwerk-privacy-check' ); ?></h2>
			<ul style="list-style:disc;margin-left:20px;max-width:780px">
				<li><?php esc_html_e( 'The check sees what the pages load at first. Things that scripts load later, or cookies that scripts set in the browser, can be missing – the tracking services that do this are recognized by their script, though.', 'fairnetzwerk-privacy-check' ); ?></li>
				<li><?php esc_html_e( 'The check runs on your own server. It sends nothing anywhere and loads nothing from other servers.', 'fairnetzwerk-privacy-check' ); ?></li>
				<li><?php esc_html_e( 'This is a technical overview, not legal advice. Whether you need a consent banner also depends on things a program cannot see.', 'fairnetzwerk-privacy-check' ); ?></li>
			</ul>
			<?php fnpc_network_box(); ?>
		</div>
		<?php
	}
}
