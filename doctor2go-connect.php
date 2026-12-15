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
 * Version:           1.0.4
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
 * Settings from before the d2g_ → d2gc_ rename: copy each old d2g_* option to its d2gc_* name once,
 * only when the new one doesn't exist yet (settings saved under the new name win). Runs per site,
 * so also on every site of a multisite. The old options stay, so a rollback still works.
 */
add_action(
	'plugins_loaded',
	function () {
		$migrated = (int) get_option( 'd2gc_options_migrated' );
		if ( $migrated >= 2 ) {
			return;
		}

		// 2: the debug setting and the cron jobs got the d2gc_ prefix in 1.0.4 (missing jobs are scheduled again on init)
		if ( null === get_option( 'd2gc_debug', null ) && null !== get_option( 'd2g_debug', null ) ) {
			add_option( 'd2gc_debug', (int) get_option( 'd2g_debug' ) );
		}
		wp_unschedule_hook( 'd2g_sync_doctors' );
		wp_unschedule_hook( 'd2g_sync_single_doctor' );
		wp_unschedule_hook( 'd2gc_retry_leads' ); // used the old interval
		update_option( 'd2gc_options_migrated', 2 );
		if ( 1 === $migrated ) {
			return;
		}

		global $wpdb;
		$old = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'd2g_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $old as $row ) {
			$new = 'd2gc_' . substr( $row->option_name, 4 );
			if ( null === get_option( $new, null ) ) {
				add_option( $new, maybe_unserialize( $row->option_value ) );
			}
		}
	}
);

/**
 * Old shortcode names: every [d2gc_*] shortcode also works as [d2g_*], so pages made
 * before the rename keep working.
 */
add_action(
	'init',
	function () {
		global $shortcode_tags;
		foreach ( $shortcode_tags as $tag => $callback ) {
			if ( 0 === strpos( $tag, 'd2gc_' ) ) {
				$old = 'd2g_' . substr( $tag, 5 );
				if ( ! shortcode_exists( $old ) ) {
					add_shortcode( $old, $callback );
				}
			}
		}
	},
	99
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
