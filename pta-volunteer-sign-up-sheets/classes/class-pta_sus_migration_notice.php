<?php
/**
 * Migration notice + one-time admin email for the final wordpress.org release (5.5.x).
 *
 * The wordpress.org copy of this plugin is no longer maintained. This class tells site admins
 * to switch to the free, maintained version from stephensherrardplugins.com:
 *  - Plugins page and this plugin's own admin pages: notice is always shown (not dismissible).
 *  - Other admin screens: notice can be dismissed per user, and returns after 30 days.
 *  - One plain-text email to the site's admin email address, sent once.
 *
 * Nothing here downloads or installs code; it only links to the download page.
 *
 * @since 5.5.10
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'PTA_SUS_Migration_Notice' ) ) :

class PTA_SUS_Migration_Notice {

	const DOWNLOAD_URL      = 'https://stephensherrardplugins.com/plugins/pta-volunteer-sign-up-sheets/';
	const DISMISS_META_KEY  = 'pta_sus_migration_notice_dismissed';
	const EMAIL_SENT_OPTION = 'pta_sus_migration_email_sent';
	const DISMISS_DAYS      = 30;

	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'render_notice' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_dismiss' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_send_email' ) );
	}

	/**
	 * True on the Plugins screen and on this plugin's own admin pages.
	 */
	private static function is_priority_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		return in_array( $screen->id, array( 'plugins', 'plugins-network' ), true )
			|| false !== strpos( $screen->id, 'pta-sus-settings' );
	}

	public static function render_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$priority = self::is_priority_screen();
		if ( ! $priority ) {
			$dismissed = (int) get_user_meta( get_current_user_id(), self::DISMISS_META_KEY, true );
			if ( $dismissed && ( time() - $dismissed ) < self::DISMISS_DAYS * DAY_IN_SECONDS ) {
				return;
			}
		}

		echo '<div class="notice notice-error"><p><strong>';
		esc_html_e( 'Volunteer Sign Up Sheets: this wordpress.org version is no longer maintained and will not receive further updates here.', 'pta-volunteer-sign-up-sheets' );
		echo '</strong></p><p>';
		echo esc_html( sprintf(
			/* translators: %s: plugin version number */
			__( 'Version %s fixes the security issues known today, but future security fixes, bug fixes and new features are only released in the free version from the plugin author\'s website. Please switch to it:', 'pta-volunteer-sign-up-sheets' ),
			PTA_VOLUNTEER_SUS_VERSION_NUM
		) );
		echo '</p><ol>';
		echo '<li>' . sprintf(
			/* translators: %s: link to the download page */
			esc_html__( 'Download the free plugin from %s.', 'pta-volunteer-sign-up-sheets' ),
			'<a href="' . esc_url( self::DOWNLOAD_URL ) . '" target="_blank" rel="noopener noreferrer">stephensherrardplugins.com</a>'
		) . '</li>';
		echo '<li>' . esc_html__( 'Go to Plugins > Add New Plugin > Upload Plugin, choose the downloaded zip file, and click "Replace current with uploaded". Your sheets, sign-ups and settings are kept.', 'pta-volunteer-sign-up-sheets' ) . '</li>';
		echo '<li>' . esc_html__( 'Enter your free license key under Sign-up Sheets > Licenses to keep receiving automatic updates.', 'pta-volunteer-sign-up-sheets' ) . '</li>';
		echo '</ol>';

		if ( ! $priority ) {
			$dismiss_url = wp_nonce_url(
				add_query_arg( 'pta_sus_dismiss_migration', '1' ),
				'pta_sus_dismiss_migration',
				'pta_sus_migration_nonce'
			);
			echo '<p><a href="' . esc_url( $dismiss_url ) . '">' . esc_html__( 'Remind me in 30 days', 'pta-volunteer-sign-up-sheets' ) . '</a></p>';
		}
		echo '</div>';
	}

	public static function handle_dismiss() {
		if ( empty( $_GET['pta_sus_dismiss_migration'] ) || empty( $_GET['pta_sus_migration_nonce'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['pta_sus_migration_nonce'] ) ), 'pta_sus_dismiss_migration' ) ) {
			return;
		}
		update_user_meta( get_current_user_id(), self::DISMISS_META_KEY, time() );
		wp_safe_redirect( remove_query_arg( array( 'pta_sus_dismiss_migration', 'pta_sus_migration_nonce' ) ) );
		exit;
	}

	/**
	 * Send one plain-text email to the site admin address, the first time an administrator
	 * loads an admin page after updating. The flag is saved before sending so it never repeats.
	 */
	public static function maybe_send_email() {
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) || get_option( self::EMAIL_SENT_OPTION ) ) {
			return;
		}
		update_option( self::EMAIL_SENT_OPTION, time(), false );

		$to = get_option( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return;
		}
		$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$site_url  = home_url();

		/* translators: %s: site name */
		$subject = sprintf( __( '[%s] Action needed: switch your Volunteer Sign Up Sheets plugin', 'pta-volunteer-sign-up-sheets' ), $site_name );

		$lines = array(
			/* translators: %s: site URL */
			sprintf( __( 'Your website %s uses the Volunteer Sign Up Sheets plugin from wordpress.org.', 'pta-volunteer-sign-up-sheets' ), $site_url ),
			'',
			/* translators: %s: plugin version number */
			sprintf( __( 'It was just updated to version %s, which fixes the security issues known today. This is the final release on wordpress.org: the wordpress.org copy is no longer maintained, so future security fixes, bug fixes and new features are only available in the free version from the plugin author\'s website.', 'pta-volunteer-sign-up-sheets' ), PTA_VOLUNTEER_SUS_VERSION_NUM ),
			'',
			__( 'To switch (your sheets, sign-ups and settings are kept):', 'pta-volunteer-sign-up-sheets' ),
			/* translators: %s: download page URL */
			sprintf( __( '1. Download the free plugin: %s', 'pta-volunteer-sign-up-sheets' ), self::DOWNLOAD_URL ),
			__( '2. In your WordPress admin, go to Plugins > Add New Plugin > Upload Plugin, choose the zip file, and click "Replace current with uploaded".', 'pta-volunteer-sign-up-sheets' ),
			__( '3. Enter your free license key under Sign-up Sheets > Licenses to keep receiving automatic updates.', 'pta-volunteer-sign-up-sheets' ),
			'',
			__( 'This is a one-time message sent by the plugin from your own website. It will not be sent again.', 'pta-volunteer-sign-up-sheets' ),
		);

		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}
}

PTA_SUS_Migration_Notice::init();

endif;
