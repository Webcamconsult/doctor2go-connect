<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://demo-plugin.doctor2go.online
 * @since      1.0.0
 *
 * @package    d2g-connect
 * @subpackage d2g-connect/public
 * @author     Webcamconsult
 */

class D2gConnect_Public {

	/**
	 * The loader that's responsible for short codes
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      \D2gConnect_Loader    $shortcode_loader    Maintains and registers all shortcode hooks for the plugin.
	 */
	protected $shortcode_loader;

	/**
	 * The loader that's responsible for ajax functions
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      \D2gConnect_Loader    $ajax_loader    Maintains and registers all ajax hooks for the plugin.
	 */
	protected $ajax_loader;

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of the plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;

		$this->load_dependencies();
	}


	/**
	 * Load the required dependencies for this class (functions file with all shortcode functions and helpers)
	 *
	 * Create an instance of the shortcode loader which will be used to register the shortcodes
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		require_once D2GC_PLUGIN_DIR . 'public/d2g-connect-shortcodes.php';

		$this->shortcode_loader = new \D2gConnect_Shortcodes( $this->plugin_name, $this->version );
	}



	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function d2gc_enqueue_styles() {
		if ( get_option( 'd2gc_bootstrap_css' ) != '1' ) {
			wp_enqueue_style( $this->plugin_name . '-bootstrap', plugin_dir_url( __FILE__ ) . 'css/bootstrap.min.css', array(), $this->version, 'all' );
		}
		wp_enqueue_style( $this->plugin_name . '-select', plugin_dir_url( __FILE__ ) . 'css/select2.min.css', array(), $this->version, 'all' );
        wp_enqueue_style( $this->plugin_name . '-custom', plugin_dir_url( __FILE__ ) . 'fonts/d2gc-custom-font/style.css', array(), $this->version, 'all' );

		if ( get_option( 'd2gc_theme_css' ) != 'no-style' ) {
			if ( get_option( 'd2gc_theme_css' ) == 'light' || get_option( 'd2gc_theme_css' ) == '' ) {
				wp_enqueue_style( $this->plugin_name . '-d2g-light', plugin_dir_url( __FILE__ ) . 'css/d2g-light.css', array(), $this->version, 'all' );
			}
		}
	}

	/**
	 * (init) Registers the scripts that get data from the shortcodes (wp_localize_script). Block themes run the
	 * shortcodes before wp_enqueue_scripts: without this the data would be lost there.
	 */
	public function d2gc_register_scripts() {
		wp_register_script( 'd2gc-load-doctors', plugin_dir_url( __FILE__ ) . 'js/load-doctors.js', array( 'jquery' ), $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'js/load-doctors.js' ), true );
		wp_register_script( 'd2gc-public', plugin_dir_url( __FILE__ ) . 'js/d2g-public.js', array( 'jquery' ), $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'js/d2g-public.js' ), true );
	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function d2gc_enqueue_scripts() {
		if ( get_option( 'd2gc_bootstrap_js' ) != '1' ) {
			wp_enqueue_script( $this->plugin_name . '-bootstrap', plugin_dir_url( __FILE__ ) . 'js/bootstrap.bundle.min.js', array( 'jquery' ), $this->version, true );
		}
		wp_enqueue_script( $this->plugin_name . '-select', plugin_dir_url( __FILE__ ) . 'js/select2.full.min.js', array( 'jquery' ), $this->version, true );
		wp_enqueue_script( $this->plugin_name . '-scrollTo', plugin_dir_url( __FILE__ ) . 'js/jquery.scrollTo.min.js', array( 'jquery' ), $this->version, true );
		wp_enqueue_script( 'moment' );
		wp_enqueue_script( $this->plugin_name . '-moment-timezone', plugin_dir_url( __FILE__ ) . 'js/moment-timezone-with-data.min.js', array( 'jquery', 'moment' ), $this->version, true );
		wp_enqueue_script( $this->plugin_name . '-full-cal-bundle', plugin_dir_url( __FILE__ ) . 'js/fc-index.global.min.js', array( 'jquery' ), $this->version, true );
		wp_enqueue_script( $this->plugin_name . '-connector', plugin_dir_url( __FILE__ ) . 'js/fc-tz-index.global.min.js', array( 'jquery' ), $this->version, true );

		if ( get_option( 'd2gc_recaptcha_site_key' ) != '' && get_option( 'd2gc_deactivate_recapctha_script' ) != 1 ) {
			$recaptcha_site_key = get_option( 'd2gc_recaptcha_site_key' );
			wp_enqueue_script('d2gc-google-recaptcha', 'https://www.google.com/recaptcha/api.js?onload=d2gcOnloadCallback&render=explicit', array(), $this->version, true );
			wp_enqueue_script('d2gc-recaptcha', plugin_dir_url( __FILE__ ) . 'js/d2g-recaptcha.js', array( 'd2gc-google-recaptcha' ), '1.0', true);
			wp_localize_script(
				'd2gc-recaptcha',
				'd2gcRecaptchaVars',
				array(
					'siteKey' => esc_attr( $recaptcha_site_key ),
					'elementIdRegistration' => 'captcha_registration',
					'elementIdLogin' 		=> 'captcha_login',
					'elementIdWalkin' 		=> 'captcha_walkin',
					'elementIdEmail' 		=> 'captcha_email',
					'elementIdCalendar' 	=> 'captcha_calendar'
				)
			);
		}

		//load doctors
		wp_enqueue_script( 'd2gc-load-doctors' ); // registered in d2gc_register_scripts()

        //edit booking rules doctors (not when the admin lets doctors do this in doctor2go.online)
		if ( d2gc_booking_rules_editor_enabled() ) {
			wp_enqueue_script( 'd2gc-booking-editor', plugin_dir_url( __FILE__ ) . 'js/booking-editor.js', array( 'jquery' ), $this->version, true );
	        wp_localize_script(
	            'd2gc-booking-editor',
	            'd2gcBookingRulesData',
	            array(

	                /* AJAX + security */
	                'ajax' => array(
	                    'url'                     => admin_url( 'admin-ajax.php' ),
	                    'send_booking_rules_nonce'=> wp_create_nonce( 'send_booking_rules_nonce' ),
	                    'vacation_nonce'          => wp_create_nonce( 'd2gc_vacation_nonce' ),
	                ),

	                /* user */
	                'user' => array(
	                    'role'         => ! empty( $current_user->roles ) ? $current_user->roles[0] : null,
	                    'is_logged_in' => is_user_logged_in(),
	                ),

	                /* i18n */
	                'i18n' => array(
	                    'unavailable'                   => esc_html__( 'Unavailable', 'doctor2go-connect' ),
	                    'end_time_after_start'          => esc_html__( 'End time must be after the start time.', 'doctor2go-connect' ),
	                    'time_window_overlap'           => esc_html__( 'This time window overlaps with an existing slot on this day.', 'doctor2go-connect' ),
	                    'missing_ajax_url'              => esc_html__( 'd2gcBookingRulesData.ajax.url is missing', 'doctor2go-connect' ),
	                    'request_failed'                => esc_html__( 'Request failed', 'doctor2go-connect' ),
	                    'parse_incoming_rules_error'    => esc_html__( 'Could not parse incoming rules data for simple layout:', 'doctor2go-connect' ),
	                    'parse_existing_rules_error'    => esc_html__( 'Could not parse existing rules:', 'doctor2go-connect' ),
	                    'add_rule_to_list'              => esc_html__( 'Add Rule to List', 'doctor2go-connect' ),
	                    'update_rule'                   => esc_html__( 'Update Rule', 'doctor2go-connect' ),
	                    'sunday'                        => esc_html__( 'Sunday', 'doctor2go-connect' ),
	                    'monday'                        => esc_html__( 'Monday', 'doctor2go-connect' ),
	                    'tuesday'                       => esc_html__( 'Tuesday', 'doctor2go-connect' ),
	                    'wednesday'                     => esc_html__( 'Wednesday', 'doctor2go-connect' ),
	                    'thursday'                      => esc_html__( 'Thursday', 'doctor2go-connect' ),
	                    'friday'                        => esc_html__( 'Friday', 'doctor2go-connect' ),
	                    'saturday'                      => esc_html__( 'Saturday', 'doctor2go-connect' ),
	                    '1st'                           => esc_html__( '1st', 'doctor2go-connect' ),
	                    '2nd'                           => esc_html__( '2nd', 'doctor2go-connect' ),
	                    '3rd'                           => esc_html__( '3rd', 'doctor2go-connect' ),
	                    '4th'                           => esc_html__( '4th', 'doctor2go-connect' ),
	                    'last'                          => esc_html__( 'Last', 'doctor2go-connect' ),
	                    'between'                       => esc_html__( 'between', 'doctor2go-connect' ),
	                    'and'                           => esc_html__( 'and', 'doctor2go-connect' ),
	                    'every'                         => esc_html__( 'Every', 'doctor2go-connect' ),
	                    'week'                          => esc_html__( 'week', 'doctor2go-connect' ),
	                    'weeks'                         => esc_html__( 'weeks', 'doctor2go-connect' ),
	                    'on'                            => esc_html__( 'on', 'doctor2go-connect' ),
	                    'of_the_month'                  => esc_html__( 'of the month', 'doctor2go-connect' ),
	                    'month'                         => esc_html__( 'month', 'doctor2go-connect' ),
	                    'months'                        => esc_html__( 'months', 'doctor2go-connect' ),
	                    'the'                           => esc_html__( 'the', 'doctor2go-connect' ),
	                    'th_day'                        => esc_html__( 'th day', 'doctor2go-connect' ),
	                    'custom_rule'                   => esc_html__( 'Custom Rule', 'doctor2go-connect' ),
	                    'vacation_dates_required'       => esc_html__( 'Please choose a start and an end date.', 'doctor2go-connect' ),
	                    'vacation_end_before_start'     => esc_html__( 'The end date cannot be before the start date.', 'doctor2go-connect' ),
	                    'vacation_update'               => esc_html__( 'Update', 'doctor2go-connect' ),
	                    'vacation_add'                  => esc_html__( 'Add', 'doctor2go-connect' ),
	                    'price_required'                => esc_html__( 'Please enter a valid video consultation price and currency first.', 'doctor2go-connect' ),
	                    'success_msg'                   => esc_html__( 'Your booking rules have been saved, it can take up to 24 hours to become active.', 'doctor2go-connect' ),
	                ),
	            )
	        );
		}

		//booking via calendar
		wp_enqueue_script( $this->plugin_name . '-booking', plugin_dir_url( __FILE__ ) . 'js/doctor2go-booking.js', array( 'jquery' ), $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'js/doctor2go-booking.js' ), true );

		$site_key     = get_option( 'd2gc_recaptcha_site_key' );
		$d2gAdmin     = new D2GC_Doctor_Profile();
		$currLang     = explode( '_', get_locale() )[0];
		$only_cal     = false; // keep your original logic here if needed
		$patient_meta = get_user_meta( get_current_user_id() );
		$in_tabs      = false; // keep your original logic here if needed
		$currentDate  = new DateTime();

		$booking_vars = array(
            'ajax_url'              => admin_url( 'admin-ajax.php' ),
            'load_data_nonce'       => wp_create_nonce( 'load_data_nonce' ),
            'current_date'          => $currentDate->format( 'Y-m-d' ),
            'locale'                => $currLang,
            'only_cal'              => (bool) $only_cal,
            'in_tabs'               => (bool) $in_tabs,
            'd2gc_waiting_room_url' => get_option( 'd2gc_waiting_room_url' ),
            'recaptcha_site_key'    => (string) $site_key,
            'timezone'              => ! empty( $patient_meta[ d2gc_name( 'p_timezone' ) ][0] ) ? $patient_meta[ d2gc_name( 'p_timezone' ) ][0] : '',
            'is_user_logged_in'     => is_user_logged_in(),
            'appointments_url'      => $d2gAdmin::d2gc_page_url( $currLang, 'appointments', true )['url'],
            'appointment_conf_url'  => $d2gAdmin::d2gc_page_url( $currLang, 'appointment_confirmation', true )['url'],
            // active vacation of the doctor on this page (the_post has not run yet here, so the queried post is used)
            'vacation'              => d2gc_get_vacation_notice_data( is_singular( d2gc_name( 'doctor' ) ) ? get_queried_object_id() : 0 ),
            'i18n'                  => array(
                'walk_in_consult'          => esc_html__( 'walk-in consult', 'doctor2go-connect' ),
                'not_available'            => esc_html__( 'not available', 'doctor2go-connect' ),
                'at'                       => esc_html__( 'at', 'doctor2go-connect' ),
                'video'                    => esc_html__( 'Video', 'doctor2go-connect' ),
                /* translators: %s: name of the location */
                'map_of'                   => esc_html__( 'Map of %s', 'doctor2go-connect' ),
                'video_consultation_title' => esc_html__( 'Video consultation confirmation', 'doctor2go-connect' ),
                'your_appointment'         => esc_html__( 'Your appointment', 'doctor2go-connect' ),
                'fill_required'            => esc_html__( 'Please fill in all marked fields. ', 'doctor2go-connect' ),
                'invalid_email'            => esc_html__( ' You have entered an invalid e-mail. ', 'doctor2go-connect' ),
                'recaptcha_required'       => esc_html__( ' Please verify that you are not a robot. ', 'doctor2go-connect' ),
                'reservation_success'      => esc_html__( 'Your reservation has been completed successfully.', 'doctor2go-connect' ),
                'reservation_payment_info' => esc_html__( 'Online consultation reservations are valid for 24 hours and require payment within this period. Otherwise, they will be canceled.', 'doctor2go-connect' ),
                'reservation_link_text'    => esc_html__( 'Click here to manage your appointment.', 'doctor2go-connect' ),
                'pay_now'                  => esc_html__( 'pay now', 'doctor2go-connect' ),
                'error_general'            => esc_html__( 'There has been an error, please try another slot or try later. In case of further issues, please contact the support.', 'doctor2go-connect' ),
                'more_slots_text'          => esc_html__( 'available', 'doctor2go-connect' ),
                'legal_check'              => esc_html__( 'You must accept the privacy rules, disclaimer and the terms and conditions.', 'doctor2go-connect' ),
                /* translators: %s: file name */
                'file_too_large'           => esc_html__( '%s is larger than 1.5 MB.', 'doctor2go-connect' ),
            ),
        );

		wp_add_inline_script( $this->plugin_name . '-booking', 'const d2gcBookingVars = ' . wp_json_encode( $booking_vars ) . ';', 'before' );



		// like button
		wp_enqueue_script( $this->plugin_name . '-likebtn', plugin_dir_url( __FILE__ ) . 'js/like-button.js', array( 'jquery' ), $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'js/like-button.js' ), true );
		wp_localize_script($this->plugin_name . '-likebtn','d2gcLikeButtonData',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => is_user_logged_in() ? wp_create_nonce( 'like_nonce' ) : '', // empty: the likes of visitors stay in the browser
			)
		);

        ////////////////////////////////////////////////////
        // do not touch this
        // this is the big file with all small functions
		// custom js needs to come last
        ////////////////////////////////////
		$current_user = wp_get_current_user();
		wp_enqueue_script( 'd2gc-public' ); // registered in d2gc_register_scripts()
		wp_localize_script(
			'd2gc-public',
			'd2gcPublicData',
			array(

				/* AJAX + security */
				'ajax' => array(
					'url'          => admin_url( 'admin-ajax.php' ),
					'delete_nonce' => wp_create_nonce( 'd2gc_delete_wcc_appointment_nonce' ),
					'mail_nonce'   => wp_create_nonce( 'd2gc_send_ajax_d2g_email' ),
					'delete_pic'   => wp_create_nonce( 'd2gc_delete_pic' ),
				),

				/* user */
				'user' => array(
					'role'         => ! empty( $current_user->roles ) ? $current_user->roles[0] : null,
					'is_logged_in' => is_user_logged_in(),
				),

				/* page state */
				'page' => array(
					'edit_id'   => absint( d2gc_url_param( 'edit' ) ),
					'open'      => sanitize_key( d2gc_url_param( 'open' ) ),
					'scroll_to' => sanitize_key( d2gc_url_param( 'scroll_to' ) ),
				),

				/* mail sender */
				'mail' => array(
					'sender_name'  => get_option( 'd2gc_sender_name' ),
					'sender_email' => get_option( 'd2gc_sender_address' ),
				),

				/* recaptcha */
				'recaptcha' => array(
					'enabled' => get_option( 'd2gc_recaptcha_site_key' ) ? 1 : 0,
				),

				/* UI messages */
				'msg' => array(
					'check1'          => esc_html__( 'Kindly review all fields, as some required information is still missing.', 'doctor2go-connect' ),
					'check2'          => esc_html__( 'You need to provide us with information about the languages that you speak.', 'doctor2go-connect' ),
					'check3'          => esc_html__( 'Please make sure to fill in all required fields.', 'doctor2go-connect' ),

					'privacy'         => esc_html__( 'You must accept the privacy rules, disclaimer and the terms and conditions.', 'doctor2go-connect' ),
					'terms'           => esc_html__( 'You must accept the privacy rules, disclaimer and the terms and conditions.', 'doctor2go-connect' ),
					'disclaimer'      => esc_html__( 'You must accept the privacy rules, disclaimer and the terms and conditions.', 'doctor2go-connect' ),
					'robot'           => esc_html__( 'Please verify that you are not a robot.', 'doctor2go-connect' ),

					'cancel_title'    => esc_html__( 'Cancellation request for appointment.', 'doctor2go-connect' ),
					'mail_patient_ok' => esc_html__( 'Mail to patient has successfully been send.', 'doctor2go-connect' ),
					'mail_patient_err'=> esc_html__( 'There has been a problem sending the mail to the patient.', 'doctor2go-connect' ),
					'mail_doc_ok'     => esc_html__( 'Mail to doctor has successfully been send.', 'doctor2go-connect' ),
					'mail_doc_err'    => esc_html__( 'There has been a problem sending the mail to the doctor.', 'doctor2go-connect' ),

					// written consultation
					'invalid_email'   => esc_html__( 'You have entered an invalid e-mail.', 'doctor2go-connect' ),
                    'error_general'     => esc_html__( 'Something went wrong. Please try again.', 'doctor2go-connect' ),
                    /* translators: %s: file name */
                    'file_too_large'    => esc_html__( '%s is larger than 1.5 MB.', 'doctor2go-connect' ),
                    'file_error'        => esc_html__( 'An error occurred while processing the files.', 'doctor2go-connect' ),
                    'show_password'     => esc_html__( 'Show password', 'doctor2go-connect' ),
                    'hide_password'     => esc_html__( 'Hide password', 'doctor2go-connect' ),
                    'img_to_big'        => esc_html__( 'The image is too big (max 10MB), please upload a smaller image.', 'doctor2go-connect' ),
				),

				/* strings used for dynamic form rows */
				'str' => array(
					'start'             => esc_html__( 'start date', 'doctor2go-connect' ),
					'end'               => esc_html__( 'end date', 'doctor2go-connect' ),
					'study_area'        => esc_html__( 'study area', 'doctor2go-connect' ),
					'degree'            => esc_html__( 'degree', 'doctor2go-connect' ),
					'institution'       => esc_html__( 'institution', 'doctor2go-connect' ),
					'expertise'         => esc_html__( 'expertise', 'doctor2go-connect' ),
					'position'          => esc_html__( 'position', 'doctor2go-connect' ),
					'organisation'      => esc_html__( 'organisation / company', 'doctor2go-connect' ),
					'title'             => esc_html__( 'title', 'doctor2go-connect' ),
					'web_link'          => esc_html__( 'web link', 'doctor2go-connect' ),
					'journal'           => esc_html__( 'journal', 'doctor2go-connect' ),
					'type_publication'  => esc_html__( 'type of publication', 'doctor2go-connect' ),
					'author'            => esc_html__( 'author', 'doctor2go-connect' ),
					'publication_date'  => esc_html__( 'publication date', 'doctor2go-connect' ),
				),

				/* password messages */
				'password' => array(
					'short'  => esc_html__( 'Your password is too short!', 'doctor2go-connect' ),
					'weak'   => esc_html__( 'Your password is weak!', 'doctor2go-connect' ),
					'good'   => esc_html__( 'Your password is good!', 'doctor2go-connect' ),
					'strong' => esc_html__( 'Your password is strong!', 'doctor2go-connect' ),
				),

			)
		);

	}


	/*
	* in this hook all shortcodes are declared
	*/
	public function d2gc_register_shortcodes() {
		add_shortcode( 'd2gc_profile_edit', array( $this->shortcode_loader, 'd2gc_profile_edit' ) );
		add_shortcode( 'd2gc_doctors_listing', array( $this->shortcode_loader, 'd2gc_doctors_listing' ) );
		add_shortcode( 'd2gc_single_doctor_info', array( $this->shortcode_loader, 'd2gc_single_doctor_info' ) );
		add_shortcode( 'd2gc_single_doctor_locations', array( $this->shortcode_loader, 'd2gc_single_doctor_locations' ) );
		add_shortcode( 'd2gc_single_doctor_calendar', array( $this->shortcode_loader, 'd2gc_single_doctor_calendar' ) );
		// custom login and registration shortcodes
		if(get_option('d2gc_activate_custom_login_registration', 0) == 1) {
			add_shortcode( 'd2gc_login_form', array( $this->shortcode_loader, 'd2gc_login_form' ) );
			add_shortcode( 'd2gc_lost_password_form', array( $this->shortcode_loader, 'd2gc_lost_password_form' ) );
			add_shortcode( 'd2gc_reset_password_form', array( $this->shortcode_loader, 'd2gc_reset_password_form' ) );
			add_shortcode( 'd2gc_registration_form', array( $this->shortcode_loader, 'd2gc_registration_form' ) );
		} else {
			// the pages exist from activation on: show nothing instead of the shortcode itself
			foreach ( array( 'd2gc_login_form', 'd2gc_lost_password_form', 'd2gc_reset_password_form', 'd2gc_registration_form' ) as $tag ) {
				add_shortcode( $tag, '__return_empty_string' );
			}
		}
		add_shortcode( 'd2gc_account_settings', array( $this->shortcode_loader, 'd2gc_account_settings' ) );
		add_action( 'template_redirect', array( $this->shortcode_loader, 'd2gc_save_account_settings' ) );
		add_shortcode( 'd2gc_patient_appointments', array( $this->shortcode_loader, 'd2gc_patient_appointments' ) );
		add_shortcode( 'd2gc_patient_dashboard', array( $this->shortcode_loader, 'd2gc_patient_dashbaord' ) );
		// old misspelled name, kept so existing pages keep working
		add_shortcode( 'd2gc_patient_dashbaord', array( $this->shortcode_loader, 'd2gc_patient_dashbaord' ) );
		add_shortcode( 'd2gc_patient_menu', array( $this->shortcode_loader, 'd2gc_patient_menu' ) );
		add_shortcode( 'd2gc_search_mask', array( $this->shortcode_loader, 'd2gc_search_mask' ) );
		add_shortcode( 'd2gc_liked_posts', array( $this->shortcode_loader, 'd2gc_liked_posts' ) );
		add_shortcode( 'd2gc_patient_portal', array( $this->shortcode_loader, 'd2gc_patient_portal' ) );
		add_shortcode( 'd2gc_appointment_confirmation', array( $this->shortcode_loader, 'd2gc_appointment_confirmation' ) );
		add_shortcode( 'd2gc_doctor_consultancy_tabs', array( $this->shortcode_loader, 'd2gc_single_doctor_consultancy_tabs' ) );
	}





	/*
	* this function loads more doctors in the listing
	*/
	public function d2gc_doctor_call() {

		// Verify nonce first
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'doc_call' ) ) {
			wp_die( 'Security failed' );
		}

		global $d2gc_css_class;

		// Safely get POST variables with defaults
		$posts_per_page = isset( $_POST['posts_per_page'] ) ? absint( wp_unslash( $_POST['posts_per_page'] ) ) : 10;
		$page           = isset( $_POST['page'] ) ? absint( wp_unslash( $_POST['page'] ) ) : 1;
		$orderby        = isset( $_POST['orderby'] ) ? sanitize_text_field( wp_unslash( $_POST['orderby'] ) ) : '';
		$order          = isset( $_POST['order'] ) ? sanitize_text_field( wp_unslash( $_POST['order'] ) ) : '';
		$meta_key       = isset( $_POST['meta_key'] ) ? sanitize_key( wp_unslash( $_POST['meta_key'] ) ) : '';
		$d2gc_css_class       = isset( $_POST['cssClass'] ) ? sanitize_html_class( wp_unslash( $_POST['cssClass'] ) ) : '';
		$specialty      = isset( $_POST['specialty'] ) ? absint( wp_unslash( $_POST['specialty'] ) ) : '';
		$doctorLanguage = isset( $_POST['doctor-language'] ) ? absint( wp_unslash( $_POST['doctor-language'] ) ) : '';
		$country        = isset( $_POST['country-origin'] ) ? absint( wp_unslash( $_POST['country-origin'] ) ) : '';
		$intake         = isset( $_POST['intake'] ) ? absint( wp_unslash( $_POST['intake'] ) ) : '';
		$post_id        = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		$template       = isset( $_POST['template'] ) ? sanitize_file_name( wp_unslash( $_POST['template'] ) ) : '';
		$consult_type 	= isset( $_POST['consult_type'] ) ? sanitize_text_field( wp_unslash( $_POST['consult_type'] ) ) : '';



		$args = array(
			'post_type'      => d2gc_name( 'doctor' ),
			'posts_per_page' => $posts_per_page,
			'paged'          => $page,
			'post_status'    => 'publish',
		);


		if ( $orderby !== '' ) {
			$args['orderby'] = $orderby;
		}

		if ( $order !== '' ) {
			$args['order'] = $order;
		}

		if ( $meta_key !== '' ) {
			$args['meta_key'] = d2gc_field_name( $meta_key );
		}

		$checker = 0;

		if ( $specialty !== '' && $specialty !== 0 ) {
			$args['tax_query'][] = array(
				'taxonomy' => d2gc_name( 'specialty' ),
				'field'    => 'term_id',
				'terms'    => array( $specialty ),
			);
			++$checker;
		}

		if ( $doctorLanguage !== '' && $doctorLanguage !== 0 ) {
			$args['tax_query'][] = array(
				'taxonomy' => d2gc_name( 'language' ),
				'field'    => 'term_id',
				'terms'    => array( $doctorLanguage ),
			);
			++$checker;
		}

		if ( $country !== '' && $country !== 0 ) {
			$args['tax_query'][] = array(
				'taxonomy' => d2gc_name( 'country_origin' ),
				'field'    => 'term_id',
				'terms'    => array( $country ),
			);
			++$checker;
		}

		if ( $checker > 1 ) {
			$args['tax_query']['relation'] = 'AND';
		}

		// prepare meta_query if you already have one
		if ( empty( $args['meta_query'] ) ) {
			$args['meta_query'] = array();
		}

		// email consult: written_con_price not empty
		if ( 'email' === $consult_type ) {
			$args['meta_query'][] = array(
				'key'     => d2gc_name( 'written_con_price' ),
				'value'   => '',
				'compare' => '!=',
			);
		}

		// video consult: availability_check = 1
		if ( 'video' === $consult_type ) {
			$args['meta_query'][] = array(
				'key'     => d2gc_name( 'availability_check' ),
				'value'   => '1',
				'compare' => '=',
			);
		}

		if ( 'walkin' === $consult_type ) {
			$args['meta_query'][] = array(
				'key'     => d2gc_name( 'walk_in' ),
				'value'   => '1',
				'compare' => '=',
			);
		}
		
		if ( $post_id !== 0 ) {
			$args = array(
				'post_type' => d2gc_name( 'doctor' ),
				'p'         => $post_id,
			);
		}

		$doctor_query = new WP_Query( $args );
		$maxPage      = $doctor_query->max_num_pages;

		if ( $doctor_query->have_posts() ) {
			while ( $doctor_query->have_posts() ) {
				$doctor_query->the_post();
				if ( $template ) {
					include d2gc_locate_template( "overview-content/content-doctor-{$template}.php" );
				}
			}
		} else {
			echo '<div class="error">' . esc_html__( 'We are very sorry but we could not find any doctors for your search query. Please try using less filters to find a suitable doctor.', 'doctor2go-connect' ) . '</div>';
		}

		wp_reset_postdata();
		wp_die();
	}



	/*
	* this function gets the count from doctors
	*/
	public function d2gc_doctor_count_call() {

		// Verify nonce first
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'doc_call' ) ) {
			wp_die( 'Security failed' );
		}

		// Safely get POST variables with defaults
		$posts_per_page = isset( $_POST['posts_per_page'] ) ? absint( wp_unslash( $_POST['posts_per_page'] ) ) : 10;
		$page           = isset( $_POST['page'] ) ? absint( wp_unslash( $_POST['page'] ) ) : 1;
		$orderby        = isset( $_POST['orderby'] ) ? sanitize_text_field( wp_unslash( $_POST['orderby'] ) ) : '';
		$order          = isset( $_POST['order'] ) ? sanitize_text_field( wp_unslash( $_POST['order'] ) ) : '';
		$d2gc_css_class       = isset( $_POST['cssClass'] ) ? sanitize_html_class( wp_unslash( $_POST['cssClass'] ) ) : '';
		$specialty      = isset( $_POST['specialty'] ) ? absint( wp_unslash( $_POST['specialty'] ) ) : '';
		$doctorLanguage = isset( $_POST['doctor-language'] ) ? absint( wp_unslash( $_POST['doctor-language'] ) ) : '';
		$country        = isset( $_POST['country-origin'] ) ? absint( wp_unslash( $_POST['country-origin'] ) ) : '';
		$intake         = isset( $_POST['intake'] ) ? absint( wp_unslash( $_POST['intake'] ) ) : 0;
		$post_id        = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		$consult_type 	= isset( $_POST['consult_type'] ) ? sanitize_text_field( wp_unslash( $_POST['consult_type'] ) ) : '';

		global $d2gc_css_class;

		$args = array(
			'post_type'      => d2gc_name( 'doctor' ),
			'posts_per_page' => $posts_per_page,
			'paged'          => $page,
			'post_status'    => 'publish',
		);

		if ( $orderby !== '' ) {
			$args['orderby'] = $orderby;
		}

		if ( $order !== '' ) {
			$args['order'] = $order;
		}

		$checker = 0;

		if ( $specialty !== '' && $specialty !== 0 ) {
			$args['tax_query'][] = array(
				'taxonomy' => d2gc_name( 'specialty' ),
				'field'    => 'term_id',
				'terms'    => array( $specialty ),
			);
			++$checker;
		}

		if ( $doctorLanguage !== '' && $doctorLanguage !== 0 ) {
			$args['tax_query'][] = array(
				'taxonomy' => d2gc_name( 'language' ),
				'field'    => 'term_id',
				'terms'    => array( $doctorLanguage ),
			);
			++$checker;
		}

		if ( $country !== '' && $country !== 0 ) {
			$args['tax_query'][] = array(
				'taxonomy' => d2gc_name( 'country_origin' ),
				'field'    => 'term_id',
				'terms'    => array( $country ),
			);
			++$checker;
		}

		if ( $checker > 1 ) {
			$args['tax_query']['relation'] = 'AND';
		}

		

		// email consult: written_con_price not empty
		if ( 'email' === $consult_type ) {
			$args['meta_query'][] = array(
				'key'     => d2gc_name( 'written_con_price' ),
				'value'   => '',
				'compare' => '!=',
			);
		}

		// video consult: availability_check = 1
		if ( 'video' === $consult_type ) {
			$args['meta_query'][] = array(
				'key'     => d2gc_name( 'availability_check' ),
				'value'   => '1',
				'compare' => '=',
			);
		}

		if ( 'walkin' === $consult_type ) {
			$args['meta_query'][] = array(
				'key'     => d2gc_name( 'walk_in' ),
				'value'   => '1',
				'compare' => '=',
			);
		}
		
		if ( $post_id !== 0 ) {
			$args = array(
				'post_type' => d2gc_name( 'doctor' ),
				'p'         => $post_id,
			);
		}

		if ( $post_id !== 0 ) {
			$args = array(
				'post_type' => d2gc_name( 'doctor' ),
				'p'         => $post_id,
			);
		}

		$doctor_query = new \WP_Query( $args );
		$count        = $doctor_query->found_posts;

		echo esc_html( $count );

		wp_reset_postdata();
		wp_die();
	}



	// sender of all e-mails of the website, only with the setting for the custom password e-mail
	public function d2gc_wp_mail_from( $original_email_address ) {
		return d2gc_mail_sender()['email'];
	}

	public function d2gc_wp_mail_from_name( $original_email_from ) {
		return d2gc_mail_sender()['name'];
	}


	// this overwrites the reset password mail to return the url to the custom password reset form
	public function d2gc_retrieve_password_message( $retrieve_password_message, $key, $user_login, $user_data ) {
		$wp_lang  = determine_locale();
		$currLang = explode( '_', $wp_lang )[0];

		$d2gAdmin = new D2GC_Doctor_Profile();
		$pageData = $d2gAdmin::d2gc_page_url( $currLang, 'reset_password', true );

		$content  = esc_html__( 'Someone has requested a password reset.', 'doctor2go-connect' ) . "\n\n";
		$content .= esc_html__( 'Website name: ', 'doctor2go-connect' ) .' ' . esc_html( get_option( 'blogname' ) ) . "\n";
		$content .= esc_html__( 'User name: ', 'doctor2go-connect' ) . esc_html( $user_data->data->user_email ) . "\n\n";
		$content .= esc_html__( 'If this was not intended, simply ignore this e-mail. Nothing will happen. ', 'doctor2go-connect' ) . "\n\n";
		$content .= esc_html__( 'To reset your password, visit the following address: ', 'doctor2go-connect' ) . "\n";
		$content .= add_query_arg(
			array(
				'action'  => 'rp',
				'key'     => $key,
				'login'   => rawurlencode( $user_login ),
				'wp_lang' => $wp_lang,
			),
			$pageData['url']
		);
		$content = wpautop( $content );

		return d2gc_html_email( $content );
	}



	// cancellation request mails (to the patient and to the doctor) from the patient dashboard and the appointment
	// confirmation page. Only about the patient's own appointment (logged in, or with the client_token from the
	// appointment e-mail): recipients, appointment date, link and subject are taken from the appointment in WCC,
	// never from the request (otherwise this could be used to send any mail to anyone).
	public function d2gc_send_ajax_d2g_email() {

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'd2gc_send_ajax_d2g_email' ) ) {
			wp_send_json_error( esc_html__( 'Security check failed.', 'doctor2go-connect' ), 403 );
		}

		$type = isset( $_POST['e-mail'] ) ? sanitize_key( wp_unslash( $_POST['e-mail'] ) ) : '';
		if ( ! in_array( $type, array( 'cancellation_patient', 'cancellation_doctor' ), true ) ) {
			wp_send_json( array( 'message' => 'error' ) );
		}

		$app_id      = isset( $_POST['app_id'] ) ? sanitize_text_field( wp_unslash( $_POST['app_id'] ) ) : '';
		$appointment = D2GC_Booking_User::d2gc_get_own_appointment( $app_id );
		$docObj      = $appointment ? ( D2GC_Booking_User::d2gc_get_doctor_by_wcc_id( $appointment->user_id )[0] ?? null ) : null;
		if ( ! $docObj ) {
			wp_send_json( array( 'message' => 'error' ), 403 );
		}

		// at most one mail of each type per appointment and minute (protects the doctor against repeated clicks/loops)
		$throttle = 'd2gc_mail_' . md5( $app_id . $type );
		if ( get_transient( $throttle ) ) {
			wp_send_json( array( 'message' => 'error' ) );
		}
		set_transient( $throttle, 1, MINUTE_IN_SECONDS );

		// people involved: from the logged-in user / the WCC client and the appointment, never from the request
		$currUser     = wp_get_current_user();
		$patient_mail = is_user_logged_in() ? $currUser->user_email : D2GC_Booking_User::d2gc_get_request_client_email();
		$patient_name = isset( $_POST['client_name'] ) ? sanitize_text_field( wp_unslash( $_POST['client_name'] ) ) : '';
		$patient_name = '' !== $patient_name ? $patient_name : $currUser->display_name;
		$doctor_mail  = sanitize_email( get_post_meta( $docObj->ID, d2gc_name( 'main_email' ), true ) );
		$doctor_name  = $docObj->post_title;
		$site_mail    = $this->d2gc_wp_mail_from( '' );
		$site_name    = $this->d2gc_wp_mail_from_name( '' );

		// appointment date in the patient's time zone, same format as in the patient dashboard
		$timezone = ( is_user_logged_in() ? get_user_meta( $currUser->ID, d2gc_name( 'p_timezone' ), true ) : '' ) ?: ( d2gc_get_user_timezone() ?: 'Europe/Amsterdam' );
		$date     = new DateTime( $appointment->date );
		$date->setTimezone( new DateTimeZone( $timezone ) );
		$app_date = $date->format( 'd/m/Y' ) . ' ' . __( ' at ', 'doctor2go-connect' ) . ' ' . $date->format( 'H:i' ) . '  (' . $timezone . ')';
		$link     = get_option( 'd2gc_waiting_room_url' ) . 'admin/appointments/' . $appointment->_id;

		if ( 'cancellation_patient' === $type ) {
			$to_email = $patient_mail;
			$to_name  = $patient_name;
			$from_name  = $doctor_name;
			$from_email = $site_mail;
			$reply_to   = $doctor_mail;
			$title      = $site_name . ': ' . __( 'Cancellation request for appointment.', 'doctor2go-connect' ) . ' (' . $doctor_name . ')';
		} else {
			$to_email = $doctor_mail;
			$to_name  = $doctor_name;
			$from_name  = $patient_name;
			$from_email = $site_mail; // sent from the site address, a patient address as sender would fail SPF
			$reply_to   = $patient_mail;
			$title      = $site_name . ': ' . __( 'Cancellation request for appointment.', 'doctor2go-connect' ) . ' (' . $patient_name . ')';
		}

		// free text of the patient
		$iban    = isset( $_POST['iban'] ) ? sanitize_text_field( wp_unslash( $_POST['iban'] ) ) : __( 'use IBAN from where the payment was done', 'doctor2go-connect' );
		$bic     = isset( $_POST['bic'] ) ? sanitize_text_field( wp_unslash( $_POST['bic'] ) ) : __( 'use BIC from where the payment was done', 'doctor2go-connect' );
		$comment = isset( $_POST['comment'] ) ? sanitize_textarea_field( wp_unslash( $_POST['comment'] ) ) : '';

		// template in the current language (Polylang/WPML), otherwise any language
		$template  = D2GC_Leads::email_template( $type );
		$emailData = $template ? array( $template ) : array();

		if ( empty( $emailData ) || empty( $to_email ) ) {
			wp_send_json( array( 'message' => 'error' ) );
		}

		$content = str_replace( '%to_name%', esc_html( $to_name ), $emailData[0]->post_content );
		$content = str_replace( '%from_name%', esc_html( $from_name ), $content );
		$content = str_replace( '%link%', esc_url( $link ), $content );
		$content = str_replace( '%from_email%', esc_html( $reply_to ), $content ); // the address of the other person (sender address is the site)
		$content = str_replace( '%to_email%', esc_html( $to_email ), $content );
		$content = str_replace( '%bic%', esc_html( $bic ), $content );
		$content = str_replace( '%iban%', esc_html( $iban ), $content );
		$content = str_replace( '%app_date%', esc_html( $app_date ), $content );
		$content = str_replace( '%comment%', esc_html( $comment ), $content );

		$content = wpautop( $content );

		$msg = d2gc_html_email( $content );

	

		// set header for email and send mail (names/addresses are sanitized, so no header injection)
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . $from_name . ' <' . $from_email . '>',
		);
		if ( is_email( $reply_to ) ) {
			$headers[] = 'Reply-To: ' . $reply_to;
		}
		$resp = wp_mail( $to_email, $title, $msg, $headers );

		if ( $resp == true ) {
			wp_send_json( array( 'message' => 'mail_send_' . $type ) );
		} else {
			wp_send_json( array( 'message' => 'error' ) );
		}

		wp_die();
	}

	//
	// single sign on login (this is called when user clicks link in WCC software)
	public function d2gc_sso() {
		if ( ! is_admin() ) {
			setcookie( 'wp_lang', get_locale(), time() + 3600, '/' );
		}

		global $post;

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- link from doctor2go.online: the login is checked with the signed hash below
		$redirect_url = isset( $_GET['redirect_url'] ) ? sanitize_text_field( wp_unslash( $_GET['redirect_url'] ) ) : '';
		$wcc_redirect = isset( $_GET['wcc_redirect'] ) ? sanitize_text_field( wp_unslash( $_GET['wcc_redirect'] ) ) : '';
		$lang         = isset( $_GET['lang'] ) ? sanitize_text_field( wp_unslash( $_GET['lang'] ) ) : '';
		$redirect_to  = isset( $_GET['redirect_to'] ) ? sanitize_text_field( wp_unslash( $_GET['redirect_to'] ) ) : '';
		$user_key     = isset( $_GET['user_key'] ) ? sanitize_text_field( wp_unslash( $_GET['user_key'] ) ) : '';
		$time         = isset( $_GET['time'] ) ? absint( wp_unslash( $_GET['time'] ) ) : 0;
		$hash         = isset( $_GET['hash'] ) ? sanitize_text_field( wp_unslash( $_GET['hash'] ) ) : '';
		// doctor2go.online sends the new signature next to the old hash
		$hash         = ! empty( $_GET['signature'] ) ? sanitize_text_field( wp_unslash( $_GET['signature'] ) ) : $hash;
		$app_id       = isset( $_GET['app'] ) ? sanitize_text_field( wp_unslash( $_GET['app'] ) ) : 0;
		$client_token = isset( $_GET['client_token'] ) ? sanitize_text_field( wp_unslash( $_GET['client_token'] ) ) : '';
        $client_id    = isset( $_GET['client_id'] ) ? sanitize_text_field( wp_unslash( $_GET['client_id'] ) ) : 0;
		$client_auth = isset( $_GET['client_auth'] ) ? sanitize_text_field( wp_unslash( $_GET['client_auth'] ) ) : '';
		// phpcs:enable

		if ( $user_key ) {
			$error = D2GC_Signature::check_login_link( $time, $user_key, $hash, (string) get_option( 'd2gc_wcc_token' ) );
			if ( 'no_token' === $error ) {
				wp_die( esc_html__( 'Login failed', 'doctor2go-connect' ), '', array( 'response' => 403 ) );
			}
			if ( 'invalid' === $error ) {
				wp_die( esc_html__( 'A wrong login hash has been sent', 'doctor2go-connect' ), '', array( 'response' => 403 ) );
			}
			if ( $error ) {
				wp_die( esc_html__( 'The link is not valid anymore', 'doctor2go-connect' ), '', array( 'response' => 403 ) );
			}

			$my_user = get_users(
				array(
					'meta_key'   => d2gc_name( 'user_key' ),
					'meta_value' => $user_key,
					'number'     => 1,
				)
			);

			// only doctor-only accounts, never an administrator or another account with more rights
			if ( ! empty( $my_user[0] ) && D2GC_Doctor_Profile::d2gc_is_doctor_only( $my_user[0] ) ) {
				$response = d2gc_programmatic_login( $my_user[0]->user_login );

				if ( true === $response ) {
					$currLang = explode( '_', get_locale() )[0];
					$d2gAdmin = new D2GC_Doctor_Profile();
					$pageData = $d2gAdmin::d2gc_page_url( $currLang, 'my_profile', true );
					wp_safe_redirect( $pageData['url'] );
					exit;
				}
			}

			wp_die( esc_html__( 'Login failed', 'doctor2go-connect' ), '', array( 'response' => 403 ) );
		}

		// Link from doctor2go.online to a page of this site: only a redirect (wp_safe_redirect to own pages),
		// nothing is changed, so no nonce is needed.
		if ( $redirect_url && ! $wcc_redirect ) {
			$d2gAdmin = new D2GC_Doctor_Profile();
			$pageData  = $d2gAdmin::d2gc_page_url( $lang, 'login', true );
			$pageData2 = $d2gAdmin::d2gc_page_url( $lang, $redirect_to, true );

			if ( $redirect_url === 'appointment_confirmation' ) {
				$url = $d2gAdmin::d2gc_page_url( $lang, $redirect_url, false );
				$url = add_query_arg(
					array(
						'app'          => $app_id,
						'client_token' => $client_token,
					),
					$url
				);
				wp_safe_redirect( $url );
				exit;
			}


            if ( $redirect_url === 'patient_registration' ) {
				$url = $d2gAdmin::d2gc_page_url( $lang, $redirect_url, false );
				$url = add_query_arg(
					array(
                        'client_id'   => $client_id,
						'client_auth' => $client_auth,
					),
					$url
				);
				wp_safe_redirect( $url );
				exit;
			}

            if ( $redirect_url === 'doctors' ) {
				$url = $d2gAdmin::d2gc_page_url( $lang, $redirect_url, false );
				wp_safe_redirect( $url );
				exit;
			}

			if ( is_user_logged_in() ) {
				wp_safe_redirect( $pageData2['url'] );
			} else {
				wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $pageData2['url'] ), $pageData['url'] ) );
			}

			exit;
		}

		if ( ! $post || empty( $post->ID ) ) {
			return;
		}

		$post_meta = get_post_meta( $post->ID );

		if ( isset( $post_meta[ d2gc_name( 'page_accessebility' ) ][0] ) && 'protected' === $post_meta[ d2gc_name( 'page_accessebility' ) ][0] && ! is_user_logged_in() ) {
			$currLang = explode( '_', get_locale() )[0];
			$d2gAdmin = new D2GC_Doctor_Profile();
			$pageData = $d2gAdmin::d2gc_page_url( $currLang, 'login', true );
			wp_safe_redirect( $pageData['url'] );
			exit;
		}
	}

	// redirects are defined for when wp-login.php is triggered
	public function d2gc_login_redirect( $redirect_to, $requested_redirect_to, $user ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- WordPress has handled the login, this only reads where to go next
		$is_login_popup = isset( $_REQUEST['interim-login'] ) || isset( $_REQUEST['wp-auth-check'] );
		$url_redirect   = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
		// phpcs:enable

		if ( $is_login_popup ) {
			return $redirect_to;
		}

		$currLang = explode( '_', get_locale() )[0];
		$d2gAdmin = new D2GC_Doctor_Profile();

		if ( is_wp_error( $user ) ) {

			$error_types = array_keys( $user->errors );

			if ( is_array( $error_types ) && count( $error_types ) > 1 ) {
				wp_safe_redirect( home_url( '/login?logout=1' ) );
				exit;
			}

			$redirect_to = '' !== $url_redirect ? wp_validate_redirect( $url_redirect, home_url() ) : home_url();

			$redirect_url = add_query_arg(
				'login',
				'failed',
				$redirect_to
			);

			wp_safe_redirect( $redirect_url );
			exit;

		} else {

			$pageData = $d2gAdmin::d2gc_page_url( $currLang, 'login', true );

			$redirect_to = '' !== $url_redirect ? wp_validate_redirect( $url_redirect, '' ) : '';

			// Valid custom redirect (not login page itself)
			if ( ! empty( $redirect_to ) && $redirect_to !== $pageData['url'] ) {
				wp_safe_redirect( $redirect_to );
				exit;
			}

			if ( in_array( d2gc_name( 'patient_role' ), $user->roles, true ) ) {

				$pageData = $d2gAdmin::d2gc_page_url( $currLang, 'patient_dashboard', true );

				wp_safe_redirect( $pageData['url'] );
				exit;

			} elseif ( user_can( $user, 'manage_options' ) ) { // also network admins without a role on this site

				wp_safe_redirect( admin_url() );
				exit;

			} else {

				$pageData = $d2gAdmin::d2gc_page_url( $currLang, 'login', true );

				wp_safe_redirect( $pageData['url'] );
				exit;
			}
		}
	}

	// ajax function for handeling liked posts
	function d2gc_handle_like() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_key( wp_unslash( $_POST['nonce'] ) ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'like_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
			wp_die();
		}
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			wp_send_json_error( array( 'message' => 'Invalid post ID' ) );
			wp_die();
		}

		if ( is_user_logged_in() ) {
			$user_id     = get_current_user_id();
			$liked_posts = get_user_meta( $user_id, d2gc_name( 'liked_posts' ), true );
			$liked_posts = $liked_posts ? $liked_posts : array();

			if ( in_array( $post_id, $liked_posts, true ) ) {
				$liked_posts = array_diff( $liked_posts, array( $post_id ) );
				$action      = 'unliked';
			} else {
				$liked_posts[] = $post_id;
				$action        = 'liked';
			}

			update_user_meta( $user_id, d2gc_name( 'liked_posts' ), $liked_posts );
			wp_send_json_success(
				array(
					'message' => 'Success',
					'action'  => $action,
				)
			);
		} else {
			wp_send_json_error( array( 'message' => 'User not logged in' ) );
		}

		wp_die();
	}


    /**
     * Price of a booking rule as a JSON number, never a string: whole amounts as integer (50), otherwise max. 2 decimals (40.5).
     * Returns null when invalid.
     *
     * @param mixed $price
     * @return int|float|null
     */
    public static function d2gc_clean_rule_price( $price ) {
        $price = str_replace( ',', '.', trim( (string) $price ) );
        if ( ! preg_match( '/^\d+(\.\d{1,2})?$/', $price ) || (float) $price <= 0 ) {
            return null;
        }
        return ( floor( (float) $price ) == (float) $price ) ? (int) $price : round( (float) $price, 2 );
    }

    /**
     * A booking rule of the editor (booking-editor.js) with only the known fields. Three kinds of rules: every x weeks
     * (wdays, week_interval), e.g. the 2nd Monday of the month (week_of_month, wdays) and every x months on a date
     * (mdays, month_interval).
     *
     * @param array $rule
     * @return array price and currency are null when invalid
     */
    public static function d2gc_clean_booking_rule( $rule ) {
        $currency = strtoupper( (string) ( $rule['currency'] ?? '' ) );
        $clean    = array(
            'anchor_date' => is_numeric( $rule['anchor_date'] ?? null ) ? absint( $rule['anchor_date'] ) : null,
            'start_time'  => sanitize_text_field( $rule['start_time'] ?? '' ),
            'end_time'    => sanitize_text_field( $rule['end_time'] ?? '' ),
        );

        if ( isset( $rule['mdays'] ) ) {
            $clean['mdays']          = absint( $rule['mdays'] );
            $clean['month_interval'] = absint( $rule['month_interval'] ?? 1 );
        } elseif ( isset( $rule['week_of_month'] ) ) {
            $clean['week_of_month'] = (int) $rule['week_of_month']; // -1 = the last one
            $clean['wdays']         = absint( $rule['wdays'] ?? 0 );
        } else {
            $clean['wdays']         = absint( $rule['wdays'] ?? 0 );
            $clean['week_interval'] = absint( $rule['week_interval'] ?? 1 );
        }

        $clean['price']    = self::d2gc_clean_rule_price( $rule['price'] ?? null );
        $clean['currency'] = preg_match( '/^[A-Z]{3}$/', $currency ) ? $currency : null;

        // set by doctor2go.online, kept as it is
        if ( isset( $rule['questionnaire'] ) && is_scalar( $rule['questionnaire'] ) && '' !== (string) $rule['questionnaire'] ) {
            $clean['questionnaire'] = sanitize_text_field( (string) $rule['questionnaire'] );
        }
        return $clean;
    }

    function d2gc_update_booking_rules() {
        check_ajax_referer( 'send_booking_rules_nonce', 'send_booking_rules_nonce' );
        if ( ! d2gc_booking_rules_editor_enabled() ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Booking rules are managed in doctor2go.online.', 'doctor2go-connect' ) ) );
        }

        $wpDocID        = isset( $_POST['wp_doc_id'] ) ? absint( wp_unslash( $_POST['wp_doc_id'] ) ) : 0;
        $anchor_date    = isset( $_POST['anchor_date'] ) ? sanitize_text_field( wp_unslash( $_POST['anchor_date'] ) ) : '';
        $type           = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : '';


        

        if ( ! $wpDocID ) {
            wp_send_json_error(
                array(
                    'message' => 'Missing or invalid doctor ID.',
                )
            );
        }

        if ( ! D2GC_Doctor_Profile::d2gc_current_user_can_edit_doctor( $wpDocID ) ) {
            wp_send_json_error(
                array(
                    'message' => __( 'You are not allowed to edit this profile.', 'doctor2go-connect' ),
                ),
                403
            );
        }

        // only the cleaned rules are used from here on, for saving and for the API
        $rules_data  = isset( $_POST['simple_rules_json'] ) ? map_deep( json_decode( sanitize_textarea_field( wp_unslash( $_POST['simple_rules_json'] ) ), true ), 'sanitize_text_field' ) : null;
        $clean_rules = array();

        if ( ! is_array( $rules_data ) ) {
            wp_send_json_error( array( 'message' => 'Invalid rules JSON.' ) );
        }

        if ( ! empty( $rules_data['rules'] ) && is_array( $rules_data['rules'] ) ) {
            foreach ( $rules_data['rules'] as $rule ) {
                if ( is_array( $rule ) ) {
                    $clean_rules[] = self::d2gc_clean_booking_rule( $rule );
                }
            }
        }

        foreach ( $clean_rules as $clean_rule ) {
            if ( null === $clean_rule['price'] || null === $clean_rule['currency'] ) {
                wp_send_json_error(
                    array(
                        'message' => __( 'Please enter a valid video consultation price and currency first.', 'doctor2go-connect' ),
                    )
                );
            }
        }

        $docKey    = get_post_meta( $wpDocID, d2gc_name( 'user_key' ), true );
        $docOrgKey = get_post_meta( $wpDocID, d2gc_name( 'organisation_key' ), true );
        $docWCC_ID = get_post_meta( $wpDocID, d2gc_name( 'wcc_user_id' ), true );

        if ( empty( $docKey ) ) {
            wp_send_json_error(
                array(
                    'message' => 'Doctor token not found.',
                )
            );
        }

        update_post_meta($wpDocID, d2gc_name( 'simple_booking_rules' ), $clean_rules);
        D2GC_Doctor_Sync::sync( $wpDocID, array( d2gc_name( 'simple_booking_rules' ) ), false ); // same rules in all languages

        $myTime   = new DateTime();
        $unixTime = $myTime->format( 'U' );
        $superKey = get_option( 'd2gc_wcc_token' );
        $myHash   = hash( 'sha256', $unixTime . '_' . $docKey . '_' . $superKey );

        $url = trailingslashit( get_option( 'd2gc_api_url_short' ) ) . 'doclisting/update_bookings_rules_for_user';

        if($type == 'adv'){
            $body = array(
                'handshake' => array(
                    'time'  => (string) $unixTime,
                    'token' => $docKey,
                    'hash'  => $myHash,
                    'type'  => 'user',
                ),
                'rules_json'               => wp_json_encode( array( 'rules' => $clean_rules ) ),
                'user_id'                  => $docWCC_ID,
                'is_simple_form'           => false 
            );
        } else {
            $body = array(
                'handshake' => array(
                    'time'  => (string) $unixTime,
                    'token' => $docKey,
                    'hash'  => $myHash,
                    'type'  => 'user',
                ),
                // plain list of rules, the API stores it under "rules" itself (sending {"rules": [...]} nests it twice)
                'simple_rules_json'        => wp_json_encode( $clean_rules ),
                'user_id'                  => $docWCC_ID,
                'is_simple_form'           => true 
            );
        }

        

        $args = array(
            'method'      => 'POST',
            'timeout'     => 30,
            'headers'     => array(
                'Content-Type'  => 'application/json',
                'Cache-Control' => 'no-cache',
                'Pragma'        => 'no-cache',
            ),
            'body'        => wp_json_encode( $body ),
            'data_format' => 'body',
        );

        $response = wp_remote_request( $url, $args );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error(
                array(
                    'message' => __('Remote request failed.', 'doctor2go-connect'),
                    'error'   => $response->get_error_message(),
                )
            );
        }

        $status_code   = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );
        $resp          = json_decode( $response_body );

        if ( 200 !== (int) $status_code ) {
            wp_send_json_error(
                array(
                    'message'      => __('API returned an unexpected status code.', 'doctor2go-connect'),
                    'status_code'  => $status_code,
                    'raw_response' => $response_body,
                )
            );
        }

        // WCC answers with HTTP 200 and a descriptive message ("created N availabilities"), not "ok";
        // a failure contains an "errors" key (same as the vacation endpoint)
        if ( is_object( $resp ) && empty( $resp->errors ) ) {
            wp_send_json_success(
                array(
                    'message'        => __('Booking rules updated successfully.', 'doctor2go-connect'),
                    'rules'          => $clean_rules,
                    'api_response'   => $resp,
                )
            );
        } else {
            wp_send_json_error(
                array(
                    'message'      => __('API returned an unexpected status code.', 'doctor2go-connect'),
                    'rules'          => $clean_rules,
                    'api_response'   => $resp,
                )
            );
        }
    }

    /**
     * Validates vacation periods: dates as Y-m-d, end not before start, sorted by start date, without duplicates.
     *
     * @param mixed $periods decoded "periods" array from the editor
     * @return array|WP_Error list of array( 'start_date' => 'Y-m-d', 'end_date' => 'Y-m-d' )
     */
    public static function d2gc_clean_vacation_periods( $periods ) {
        if ( ! is_array( $periods ) ) {
            return new WP_Error( 'invalid', __( 'Invalid vacation periods.', 'doctor2go-connect' ) );
        }

        $is_date = function ( $date ) {
            $d = DateTime::createFromFormat( '!Y-m-d', (string) $date );
            return $d && $d->format( 'Y-m-d' ) === $date;
        };

        $clean = array();
        foreach ( $periods as $period ) {
            $start = isset( $period['start_date'] ) ? sanitize_text_field( $period['start_date'] ) : '';
            $end   = isset( $period['end_date'] ) ? sanitize_text_field( $period['end_date'] ) : '';

            if ( ! $is_date( $start ) || ! $is_date( $end ) || $end < $start ) {
                return new WP_Error( 'invalid', __( 'Every vacation period needs a valid start and end date, the end date cannot be before the start date.', 'doctor2go-connect' ) );
            }
            $clean[ $start . '_' . $end ] = array( 'start_date' => $start, 'end_date' => $end );
        }

        ksort( $clean );
        return array_values( $clean );
    }

    /**
     * Sends the vacation periods of a doctor to WCC (doclisting/update_vacation_period_for_user), same handshake as the booking rules.
     * vacation_json is the same JSON string the WCC vacation form posts: {"periods":[{"start_date":"Y-m-d","end_date":"Y-m-d"}]}
     *
     * @param int   $wpDocID
     * @param array $periods
     * @return true|null|WP_Error true when sent, null when no endpoint is set (filter returns ''), WP_Error on failure
     */
    private function d2gc_send_vacation_periods_to_wcc( $wpDocID, $periods ) {
        $endpoint = apply_filters( 'd2gc_vacation_endpoint', 'doclisting/update_vacation_period_for_user' );
        if ( '' === $endpoint ) {
            return null;
        }

        $docKey = get_post_meta( $wpDocID, d2gc_name( 'user_key' ), true );
        if ( empty( $docKey ) ) {
            return new WP_Error( 'no_token', __( 'Doctor token not found.', 'doctor2go-connect' ) );
        }

        $unixTime = (string) time();
        $body     = array(
            'handshake'        => array(
                'time'  => $unixTime,
                'token' => $docKey,
                'hash'  => hash( 'sha256', $unixTime . '_' . $docKey . '_' . get_option( 'd2gc_wcc_token' ) ),
                'type'  => 'user',
            ),
            // WCC: vacation_periods = JSON.parse(params[:simple_rules_json]), stored as {"periods"=>[...]}
            'simple_rules_json' => wp_json_encode( array( 'periods' => $periods ) ),
            'user_id'           => get_post_meta( $wpDocID, d2gc_name( 'wcc_user_id' ), true ),
        );

        $response = wp_remote_request(
            trailingslashit( get_option( 'd2gc_api_url_short' ) ) . ltrim( $endpoint, '/' ),
            array(
                'method'      => 'POST',
                'timeout'     => 30,
                'headers'     => array( 'Content-Type' => 'application/json' ),
                'body'        => wp_json_encode( $body ),
                'data_format' => 'body',
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }
        $response_body = wp_remote_retrieve_body( $response );
        if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
            return new WP_Error( 'api_status', __( 'API returned an unexpected status code.', 'doctor2go-connect' ), $response_body );
        }

        // WCC answers with HTTP 200 in both cases: success {"message":"created N availabilities ...","rules":...},
        // failure {"message":"could not save vacation periods ...","errors":{...}}
        $resp = json_decode( $response_body );
        if ( ! is_object( $resp ) || ! empty( $resp->errors ) ) {
            return new WP_Error( 'api_message', __( 'The online practice software could not save the vacation periods.', 'doctor2go-connect' ), $response_body );
        }

        return true;
    }

    /**
     * AJAX: save the vacation periods of a doctor in WordPress (field vacation_periods) and send them to WCC.
     * Logged-in only, the user must be allowed to edit this doctor profile.
     */
    function d2gc_update_vacation_periods() {
        check_ajax_referer( 'd2gc_vacation_nonce', 'nonce' );
        if ( ! d2gc_booking_rules_editor_enabled() ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Booking rules are managed in doctor2go.online.', 'doctor2go-connect' ) ) );
        }

        $wpDocID = isset( $_POST['wp_doc_id'] ) ? absint( wp_unslash( $_POST['wp_doc_id'] ) ) : 0;
        if ( ! D2GC_Doctor_Profile::d2gc_current_user_can_edit_doctor( $wpDocID ) ) {
            wp_send_json_error( array( 'message' => __( 'You are not allowed to edit this profile.', 'doctor2go-connect' ) ), 403 );
        }

        $decoded = isset( $_POST['vacation_json'] ) ? map_deep( json_decode( sanitize_textarea_field( wp_unslash( $_POST['vacation_json'] ) ), true ), 'sanitize_text_field' ) : null;
        $periods = $this->d2gc_clean_vacation_periods( is_array( $decoded ) && isset( $decoded['periods'] ) ? $decoded['periods'] : null );

        if ( is_wp_error( $periods ) ) {
            wp_send_json_error( array( 'message' => $periods->get_error_message() ) );
        }

        update_post_meta( $wpDocID, d2gc_name( 'vacation_periods' ), $periods );
        D2GC_Doctor_Sync::sync( $wpDocID, array( d2gc_name( 'vacation_periods' ) ), false ); // same periods in all languages

        $sent = $this->d2gc_send_vacation_periods_to_wcc( $wpDocID, $periods );
        if ( is_wp_error( $sent ) ) {
            wp_send_json_error(
                array(
                    'message' => __( 'The vacation periods were saved, but could not be sent to the online practice software.', 'doctor2go-connect' ),
                    'error'   => $sent->get_error_message(),
                    'periods' => $periods,
                )
            );
        }

        wp_send_json_success(
            array(
                'message'      => __( 'Your vacation periods have been saved.', 'doctor2go-connect' ),
                'periods'      => $periods,
                'sent_to_wcc'  => ( true === $sent ),
            )
        );
    }
}
