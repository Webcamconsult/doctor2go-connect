<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired during plugin activation
 *
 * @link       https://www.webcamconsult.com
 * @since      1.0.0
 *
 * @package    d2g-connect
 * @subpackage d2g-connect/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    d2g-connect
 * @subpackage d2g-connect/includes
 * @author     Webcamconsult
 */
class D2gConnect_Activator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function activate(){		
		self::add_consult_info_text();

		// new installation (no connection to doctor2go.online yet): show "(video / physical)" behind the consult on
		// appointment. Existing websites keep their setting.
		if ( '' === (string) get_option( 'd2gc_api_url_short', '' ) ) {
			add_option( 'd2gc_show_consult_kinds', '1' );
		}

 		$protectedPages = array(
			'My profile'            => '[d2gc_profile_edit]',
			'Patient dashboard'     => '[d2gc_patient_dashboard]',
			'Appointments'          => '[d2gc_patient_appointments]',
			'Account settings'      => '[d2gc_account_settings]',
			'Liked doctors'         => '[d2gc_liked_posts]',
			'Secure patient portal' => '[d2gc_patient_portal]',

		);
		

		foreach ( $protectedPages as $title => $content ) {
			self::create_page( $title, $content, true );
		}

		$otherPages = array(
			'Doctors'                   => '[d2gc_doctors_listing]',
			'Lost password'             => '[d2gc_lost_password_form]',
			'Reset password'            => '[d2gc_reset_password_form]',
			'Login'                     => '[d2gc_login_form]',
			'Patient registration'      => '[d2gc_registration_form]',
			'Appointment confirmation'  => '[d2gc_appointment_confirmation]',
			'Email advice confirmation' => 'Your email advice has been successfully submitted. Our doctors will get back to you within two working days.',
			'Password reset sent'       => 'We have received your request for a password reset, please check your email and click on the link to reset your password.',

		);

		foreach ( $otherPages as $title => $content ) {
			self::create_page( $title, $content, false );
		}

		// legal pages only have a placeholder text: they start as draft, the site owner writes and publishes them
		$legalPages = array(
			'Privacy policy'       => 'To be compliant with GDPR you will need to fill this page in.',
			'Terms and conditions' => 'Here comes the terms &  conditions from your company.',
			'Disclaimer'           => 'Here comes the disclaimer from your company.',
		);

		foreach ( $legalPages as $title => $content ) {
			self::create_page( $title, $content, false, 'draft' );
		}

		// WordPress builds the URL rules again on the next page view; here the post types are not registered yet
		delete_option( 'rewrite_rules' );

		add_role(
			d2gc_name( 'doctor_role' ),
			__( 'Doctor', 'doctor2go-connect' ),
			array(
				'read'          => true,
				'edit_posts'    => true,
				'upload_files'  => true,
				'publish_posts' => true,
			)
		);

		add_role(
			d2gc_name( 'patient_role' ),
			__( 'Patient', 'doctor2go-connect' ),
			array( 'read' => true )
		);
	}

	/**
	 * Fill the text of the consult types info popup (settings, Display tab) when it is still empty, in the
	 * language of the site. A website that never activates the plugin again keeps the standard texts.
	 */
	private static function add_consult_info_text() {
		if ( '' !== trim( (string) get_option( 'd2gc_consult_info_text', '' ) ) ) {
			return;
		}

		// during the activation the translations of the plugin are not loaded yet: load them for the site language
		$locale = get_locale();
		$pack   = WP_LANG_DIR . '/plugins/doctor2go-connect-' . $locale . '.mo';
		$own    = D2GC_PLUGIN_DIR . 'languages/doctor2go-connect-' . $locale . '.mo';
		unload_textdomain( 'doctor2go-connect' );
		if ( file_exists( $pack ) ) {
			load_textdomain( 'doctor2go-connect', $pack, $locale );
		} elseif ( file_exists( $own ) ) {
			load_textdomain( 'doctor2go-connect', $own, $locale );
		}

		$sections = array(
			__( 'Consult on appointment', 'doctor2go-connect' ) => __( 'You book a time in the doctor\'s calendar. Depending on the time you choose, the consult takes place by video, from the comfort of your own home, or in person at the doctor\'s practice. The booking form shows which one it is. Because the consult takes place in real time, the doctor can discuss your complaint in detail and arrange further treatment steps directly.', 'doctor2go-connect' ),
			__( 'E-mail advice', 'doctor2go-connect' )          => __( 'You describe your complaint in a form, optionally with photos, and receive a professional assessment from the doctor by e-mail. The doctor gives their evaluation and recommendations in writing. If your situation needs further treatment steps, the doctor will recommend a consult on appointment instead.', 'doctor2go-connect' ),
			__( 'Walk-in consult', 'doctor2go-connect' )        => __( 'You speak to the doctor by video right away, without an appointment. You enter a virtual waiting room, and the doctor will attend to you as soon as possible.', 'doctor2go-connect' ),
		);
		$html = '';
		foreach ( $sections as $title => $text ) {
			$html .= '<h3>' . esc_html( $title ) . '</h3>' . "\n" . '<p>' . esc_html( $text ) . '</p>' . "\n";
		}
		update_option( 'd2gc_consult_info_text', $html );

		unload_textdomain( 'doctor2go-connect' );
	}

	/**
	 * Create a plugin page, unless it already exists.
	 *
	 * A page exists when a page (any status except trash) has the same
	 * d2g_page_identifier, or, for older installs without that meta, the same slug.
	 * Without this check every (re)activation added a new set of pages.
	 *
	 * @param string $title     Page title.
	 * @param string $content   Page content.
	 * @param bool   $protected Whether the page is only for logged-in patients.
	 * @param string $status    Status of a new page (publish or draft); an existing page keeps its status.
	 */
	private static function create_page( $title, $content, $protected, $status = 'publish' ) {
		$page_type = strtolower( str_replace( ' ', '_', $title ) );

		$existing = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => 'any',
				'numberposts'      => 1,
				'fields'           => 'ids',
				'meta_key'         => d2gc_name( 'page_identifier' ),
				'meta_value'       => $page_type,
				'lang'             => '', // Polylang: all languages (get_posts() suppresses filters by default, so WPML doesn't filter either)
			)
		);
		$post_id = $existing ? (int) $existing[0] : 0;

		if ( ! $post_id ) {
			$page = get_page_by_path( sanitize_title( $title ) );
			if ( $page && 'trash' !== $page->post_status ) {
				$post_id = $page->ID;
			}
		}

		if ( ! $post_id ) {
			$post_id = wp_insert_post(
				array(
					'post_title'   => wp_strip_all_tags( $title ),
					'post_content' => $content,
					'post_status'  => $status,
					'post_author'  => get_current_user_id() ? get_current_user_id() : 1,
					'post_type'    => 'page',
				)
			);
			if ( ! $post_id || is_wp_error( $post_id ) ) {
				return;
			}
		}

		update_post_meta( $post_id, d2gc_name( 'page_identifier' ), $page_type );
		if ( $protected ) {
			update_post_meta( $post_id, d2gc_name( 'page_accessebility' ), 'protected' );
		}
	}
}
