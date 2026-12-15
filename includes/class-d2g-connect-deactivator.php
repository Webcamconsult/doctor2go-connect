<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired during plugin deactivation
 *
 * @link       https://www.webcamconsult.com
 * @since      1.0.0
 *
 * @package    d2g-connect
 * @subpackage d2g-connect/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    d2g-connect
 * @subpackage d2g-connect/includes
 * @author     Webcamconsult
 */
class D2gConnect_Deactivator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function deactivate() {
		unregister_post_type( d2gc_name( 'doctor' ) );
		wp_clear_scheduled_hook( 'd2gc_sync_doctors' );
		wp_unschedule_hook( 'd2gc_sync_single_doctor' );
		wp_clear_scheduled_hook( 'd2gc_retry_leads' );
		wp_clear_scheduled_hook( 'd2gc_delete_expired_client_refs' );
	}
}
