<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://doctor2go.online
 * @since             1.0.0
 * @package           doctor2go-connect
 *
 * @wordpress-plugin
 * Plugin Name:       Doctor2Go Connect
 * Plugin URI:        https://demo-plugin.doctor2go.online/
 * Description:       Connects your website to doctor2go.online: public doctor profiles, online booking of video, physical and walk-in consultations, e-mail advice and a patient dashboard.
 * Version:           1.0.5
 * Author:            Webcamconsult
 * Author URI:        https://www.webcamconsult.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       doctor2go-connect
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'D2GC_PLUGIN_FILE', __FILE__ );
define( 'D2GC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'D2GC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Name under which the plugin stores something in WordPress, e.g. d2gc_doctor.
 *
 * The filter has to be added in a mu-plugin: names are already used while the plugins load.
 *
 * @param string $name name without prefix
 * @return string
 */
function d2gc_name( $name ) {
	return (string) apply_filters( 'd2gc_name', 'd2gc_' . $name, $name );
}

/**
 * The names (without prefix) of everything the plugin stores as post meta: doctors, pages and e-mail templates.
 *
 * @return string[]
 */
function d2gc_post_fields() {
	return array(
		// doctor: link to WCC and the WordPress user
		'user_id', 'wcc_user_id', 'user_key', 'organisation_key', 'organisation_subdomain', 'wcc_status', 'edit_url',
		// doctor: name, address, contact, registration
		'first_name', 'last_name', 'emp_title', 'organisation', 'main_email', 'address', 'zip', 'city', 'tel', 'mobile',
		'reg_nr', 'reg_country', 'reg_link', 'sub_title', 'edus', 'exps', 'pubs',
		// doctor: prices and consultation settings
		'walk_in_price', 'walk_in_currency', 'written_con_price', 'written_con_currency', 'written_con_type',
		'video_con_price', 'video_con_currency', 'avg_price', 'avg_price_currency', 'service_price', 'custom_service_price',
		'intake_type', 'intake_call', 'cal_code', 'tariffs', 'vat_rules', 'locations_to_go',
		// doctor: availability and absence
		'simple_booking_rules', 'vacation_periods', 'walk_in', 'availability_check', 'first_availability', 'tariffs_text',
		'last_synced', 'timecode',
		// pages and e-mail templates
		'page_identifier', 'page_accessebility', 'email_identifier',
	);
}

/**
 * The stored name of a field that comes from a form or a shortcode, with or without prefix:
 * d2g_city, city and d2gc_city all give d2gc_city. Fields that are not from the plugin keep their name.
 *
 * @param string $field
 * @return string
 */
function d2gc_field_name( $field ) {
	$field = (string) $field;
	// two fields with the same name after the prefix: the price text of the overview and the price list from WCC
	$name = 'd2g_tariffs' === $field ? 'tariffs_text' : preg_replace( '/^d2gc?_/', '', $field );
	return in_array( $name, d2gc_post_fields(), true ) ? d2gc_name( $name ) : $field;
}




/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-d2gConnect-activator.php
 */
function d2gc_activate() {
	require_once D2GC_PLUGIN_DIR. 'includes/class-d2g-connect-activator.php';
	D2gConnect_Activator::activate();
}
register_activation_hook( __FILE__, 'd2gc_activate' );

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-d2g-connect-deactivator.php
 */
function d2gc_deactivate() {
	require_once D2GC_PLUGIN_DIR. 'includes/class-d2g-connect-deactivator.php';
	D2gConnect_Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 'd2gc_deactivate' );

/**
 * Bundled translations (languages folder), only as long as there is no language pack: WordPress loads
 * translations from wp-content/languages/plugins (translate.wordpress.org) by itself, and those win.
 */
add_action(
	'init',
	function () {
		$locale = determine_locale();
		$pack   = WP_LANG_DIR . '/plugins/doctor2go-connect-' . $locale;
		$own    = D2GC_PLUGIN_DIR . 'languages/doctor2go-connect-' . $locale . '.mo';
		if ( ! file_exists( $pack . '.mo' ) && ! file_exists( $pack . '.l10n.php' ) && file_exists( $own ) ) {
			load_textdomain( 'doctor2go-connect', $own, $locale );
		}
	}
);

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-d2g-connect.php';



/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function d2gc_run() {

	$plugin = new D2gConnect();
	$plugin->run();
}
d2gc_run();
