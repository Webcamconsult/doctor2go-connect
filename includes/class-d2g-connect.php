<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://www.webcamconsult.com
 * @since      1.0.0
 *
 * @package    d2g-connect
 * @subpackage d2g-connect/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    d2g-connect
 * @subpackage d2g-connect/includes
 * @author     Webcamconsult
 */
class D2gConnect {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      \D2gConnect_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {

		$this->plugin_name = 'doctor2go-connect';
		$this->version     = '1.0.4';

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->define_cron_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - \D2gConnect_Loader. Orchestrates the hooks of the plugin.
	 * - \D2gConnect_Admin. Defines all hooks for the admin area.
	 * - \D2gConnect_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		// The class responsible for orchestrating the actions and filters of the core plugin.
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-loader.php';

		// The class responsible for defining all actions that occur in the admin area.
		require_once D2GC_PLUGIN_DIR . 'admin/class-d2g-connect-admin.php';

		// booking functions & patient functions
		require_once D2GC_PLUGIN_DIR . 'admin/class-d2g-booking-patient.php';

		// create update doc user and doc profile functions
		require_once D2GC_PLUGIN_DIR . 'admin/class-d2g-doc-user-profile.php';

        // AI translations from doctor meta data
		require_once D2GC_PLUGIN_DIR . 'admin/class-d2g-ai-translate-doctor-meta.php';

		// The class responsible for defining all actions that occur in the public-facing side of the site.
		require_once D2GC_PLUGIN_DIR . 'public/class-d2g-connect-public.php';

		// functions needed for the view
		require_once D2GC_PLUGIN_DIR . 'public/template-functions.php';

		// creates a full doctor profile data obj.
		require_once D2GC_PLUGIN_DIR . 'public/class-d2g-profile-data.php';

		// this is the class responsible for handling the cron functions of the plugin
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-d2g-connect-cron.php';

		// this is the class responsible for handling the worker functions of the plugin
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-d2g-connect-worker.php';

		// translations of doctor posts (Polylang / WPML), used to sync language independent data
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-translations.php';
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-doctor-sync.php';
		D2GC_Doctor_Sync::init();

		// leads for doctor2go.online (e-mail sign-ups that doctor2go.online follows up)
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-leads.php';
		D2GC_Leads::init();
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-lead-form.php';
		D2GC_Lead_Form::init();
		require_once D2GC_PLUGIN_DIR . 'admin/class-d2g-connect-leads-admin.php';
		D2GC_Leads_Admin::init();

		// WCC clients from bookings, kept on the server (references for the confirmation page, guest bookings),
		// with the admin pages Client references and Client reference log
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-client-refs.php';
		D2GC_Client_Refs::init();
		require_once D2GC_PLUGIN_DIR . 'admin/class-d2g-connect-client-refs-admin.php';
		D2GC_Client_Refs_Admin::init();

		// layout of the e-mails, optionally for all e-mails of the website
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-email.php';
		D2GC_Email::init();

		// e-mail verification of patient accounts (guest bookings are linked only to a confirmed address)
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-email-verification.php';
		D2GC_Email_Verification::init();

		// Tools → Export / Erase Personal Data: bookings, leads and the patient account, by e-mail address
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-privacy.php';
		D2GC_Privacy::init();

		// REST route doctor2go.online calls to create/update doctors (replaces endpoints/doctor.php)
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-signature.php';
		require_once D2GC_PLUGIN_DIR . 'includes/class-d2g-connect-rest.php';
		D2GC_Rest::init();

		$this->loader = new \D2gConnect_Loader();
	}


	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		// this might becomde dynamic from a settings page
		$taxonomies = array(
			'country-operation',
			'country-origin',
			'doctor-language',
			'disease',
			'doctor-degree',
			'doctor-specialty',
		);

		$plugin_admin = new \D2gConnect_Admin( $this->get_plugin_name(), $this->get_version() );

		// functions to add scripts
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'd2gc_enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'd2gc_enqueue_scripts' );

		// adds the admin settings pages menu item & register settings function
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'd2gc_register_menu' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'd2gc_register_d2g_settings' );

		// adds custom post type + custom taxonmies
		$this->loader->add_action( 'init', $plugin_admin, 'd2gc_activate_myplugin_cpt' );
		$this->loader->add_filter( 'pll_get_post_types', $plugin_admin, 'd2gc_pll_email_post_type', 10, 2 );
		$this->loader->add_action( 'init', $plugin_admin, 'd2gc_activate_myplugin_tax' );

		// adds image sizes
		$this->loader->add_action( 'init', $plugin_admin, 'd2gc_d2g_image_sizes' );
		$this->loader->add_action( 'init', $plugin_admin, 'd2gc_hide_admin_bar' );

		// this changes the admin columns for doctors
		$this->loader->add_filter( 'manage_' . d2gc_name( 'doctor' ) . '_posts_columns', $plugin_admin, 'd2gc_filter_posts_columns' );
		$this->loader->add_filter( 'manage_pages_columns', $plugin_admin, 'd2gc_filter_page_columns' );
		$this->loader->add_filter( 'manage_' . d2gc_name( 'emails' ) . '_posts_columns', $plugin_admin, 'd2gc_filter_email_columns' );
		$this->loader->add_action( 'manage_' . d2gc_name( 'doctor' ) . '_posts_custom_column', $plugin_admin, 'd2gc_doctor_column', 10, 2 );
		$this->loader->add_action( 'manage_pages_custom_column', $plugin_admin, 'd2gc_page_column', 10, 2 );
		$this->loader->add_action( 'manage_' . d2gc_name( 'emails' ) . '_posts_custom_column', $plugin_admin, 'd2gc_email_column', 10, 2 );

		$this->loader->add_filter( 'manage_edit-' . d2gc_name( 'doctor' ) . '_sortable_columns', $plugin_admin, 'd2gc_doctor_sortable_columns' );
		$this->loader->add_action( 'pre_get_posts', $plugin_admin, 'd2gc_posts_orderby' );

		// this changes the admin columns for users
		$this->loader->add_filter( 'manage_users_columns', $plugin_admin, 'd2gc_modify_user_table' );
		$this->loader->add_filter( 'manage_users_custom_column', $plugin_admin, 'd2gc_new_modify_user_table_row', 10, 3 );

		// metaboxes
		$this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'd2gc_meta_box_add' );
		$this->loader->add_action( 'save_post', $plugin_admin, 'd2gc_meta_box_save' );
		$this->loader->add_filter( 'wp_insert_post_data', $plugin_admin, 'd2gc_check_required_filters', 10, 2 );
		$this->loader->add_action( 'admin_notices', $plugin_admin, 'd2gc_required_filters_notice' );
		$this->loader->add_action( 'edit_form_after_title', $plugin_admin, 'd2gc_doctor_edit_tabs' );
		$this->loader->add_filter( 'get_user_option_metaboxhidden_' . d2gc_name( 'doctor' ), $plugin_admin, 'd2gc_doctor_never_hide_tab_boxes' );
		$this->loader->add_filter( 'get_user_option_meta-box-order_' . d2gc_name( 'doctor' ), $plugin_admin, 'd2gc_doctor_meta_box_order' );

		add_action(
			'admin_enqueue_scripts',
			function () {
				// if possible try not to queue this all over the admin by adding your settings GET page val into next
				$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin page conditional, no action performed
				if ( empty( $page ) || 'd2g-connect-admin-display' !== $page ) {
					return; }

				wp_enqueue_media();
			}
		);

		
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$plugin_public = new \D2gConnect_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'd2gc_enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'd2gc_enqueue_scripts' );

		$this->loader->add_action( 'init', $plugin_public, 'd2gc_register_shortcodes' );

		// load more doctors
		$this->loader->add_action( 'wp_ajax_d2gc_doctor_call', $plugin_public, 'd2gc_doctor_call' );
		$this->loader->add_action( 'wp_ajax_nopriv_d2gc_doctor_call', $plugin_public, 'd2gc_doctor_call' );
		$this->loader->add_action( 'wp_ajax_d2gc_doctor_count_call', $plugin_public, 'd2gc_doctor_count_call' );
		$this->loader->add_action( 'wp_ajax_nopriv_d2gc_doctor_count_call', $plugin_public, 'd2gc_doctor_count_call' );

		if(get_option('d2gc_activate_sso', 0) == 1) {
			// single sign on hook for doctors coming from the D2G software
			$this->loader->add_action( 'template_redirect', $plugin_public, 'd2gc_sso' );
		}

		if(get_option('d2gc_activate_custom_password_mail', 0) == 1) {
			// function to override the standard lost password mail
			$this->loader->add_filter( 'retrieve_password_message', $plugin_public, 'd2gc_retrieve_password_message', 10, 4 );
			$this->loader->add_filter( 'wp_mail_from', $plugin_public, 'd2gc_wp_mail_from', 10, 1 );
			$this->loader->add_filter( 'wp_mail_from_name', $plugin_public, 'd2gc_wp_mail_from_name', 10, 1 );
		}

		if(get_option('d2gc_activate_custom_login_registration', 0) == 1) {
			// redirect users after login
			$this->loader->add_filter( 'login_redirect', $plugin_public, 'd2gc_login_redirect', 10, 3 );
		}
		

		// ajax function for handling liked posts
		$this->loader->add_action( 'wp_ajax_d2gc_handle_like', $plugin_public, 'd2gc_handle_like' );
		$this->loader->add_action( 'wp_ajax_nopriv_d2gc_handle_like', $plugin_public, 'd2gc_handle_like' );

		// send d2gc email
		$this->loader->add_action( 'wp_ajax_d2gc_send_ajax_d2g_email', $plugin_public, 'd2gc_send_ajax_d2g_email' );
		// not logged in: only with the client_token from the appointment e-mail (appointment confirmation page)
		$this->loader->add_action( 'wp_ajax_nopriv_d2gc_send_ajax_d2g_email', $plugin_public, 'd2gc_send_ajax_d2g_email' );

        // update booking roles in WCC
		$this->loader->add_action( 'wp_ajax_d2gc_update_booking_rules', $plugin_public, 'd2gc_update_booking_rules' );
		$this->loader->add_action( 'wp_ajax_d2gc_update_vacation_periods', $plugin_public, 'd2gc_update_vacation_periods' );
	}


	// this function defines the cron hooks for the plugin
	private function define_cron_hooks() {
		$cron   = new D2gConnect_Cron();
		$worker = new D2gConnect_Worker();

		// Add custom cron interval
		$this->loader->add_filter('cron_schedules', $cron, 'add_cron_schedules');

		// Queue all doctors (main cron)
		$this->loader->add_action( D2gConnect_Cron::HOOK, $cron, 'queue_doctors');

		// Background worker: 1 doctor = 1 job
		$this->loader->add_action( D2gConnect_Cron::DOCTOR_HOOK, $worker, 'sync_single_doctor', 10, 1);

		// Reschedule the main cron when it got lost (it used to be scheduled on activation only)
		$this->loader->add_action('init', $cron, 'ensure_scheduled');

		// Manual "Sync all doctors now" on the settings page (Doctors tab)
		$this->loader->add_action('wp_ajax_d2gc_availability_sync_list', $cron, 'ajax_list');
		$this->loader->add_action('wp_ajax_d2gc_availability_sync_run', $cron, 'ajax_run');
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    \D2gConnect_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}
}
