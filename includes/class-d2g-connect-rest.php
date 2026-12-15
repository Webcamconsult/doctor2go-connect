<?php
/**
 * REST routes that doctor2go.online (WCC) calls.
 *
 * Every request is signed with headers (see D2GC_Signature): X-D2GC-Timestamp, X-D2GC-User-Key, X-D2GC-Signature.
 * The old handshake (timestamp, user_key and hash in the body or query string) is refused, unless the site allows it
 * with the filter d2gc_accept_old_signatures.
 *
 * POST /wp-json/d2gc/v1/doctor-sync
 * Creates or updates a doctor. Body (JSON): the doctor data (user_email, user_id, user_first_name, ...).
 *
 * GET /wp-json/d2gc/v1/doctor-status/{wcc_user_id}
 * The status of the doctor post and its translations. The user key has to be the one of that doctor.
 *
 * POST /wp-json/d2gc/v1/doctor-status/{wcc_user_id}
 * Body (JSON): status "publish" or "draft". Takes the doctor online or offline in every translation and answers with
 * the new status (same as the GET).
 *
 * Response (JSON): { "message": "..." } on success, { "errors": [ "..." ] } on failure, with a matching HTTP status.
 *
 * @package d2g-connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class D2GC_Rest {

	const REST_NAMESPACE = 'd2gc/v1';

	/** Option with the last requests to the routes of this namespace (shown on the settings page, Advanced tab). */
	const LOG_OPTION = 'd2gc_doctor_sync_log';
	const LOG_MAX    = 50;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'format_errors' ), 10, 3 );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'log_request' ), 20, 3 );
	}

	/**
	 * The JSON body, also when it is not sent with Content-Type: application/json (the old endpoints/doctor.php read
	 * php://input as JSON regardless of the header). Form fields, then the query string (GET) as a last resort.
	 *
	 * @param WP_REST_Request $request
	 * @return array
	 */
	public static function get_payload( $request ) {
		// signed with headers: only the signed body counts, never the query string; the user key comes from the header
		if ( D2GC_Signature::is_signed_request( $request ) ) {
			$data             = json_decode( (string) $request->get_body(), true );
			$data             = is_array( $data ) ? $data : array();
			$data['user_key'] = (string) $request->get_header( 'x_d2gc_user_key' );
			return $data;
		}

		$data = $request->get_json_params();
		if ( ! is_array( $data ) || ! $data ) {
			$data = json_decode( (string) $request->get_body(), true );
		}
		if ( ! is_array( $data ) || ! $data ) {
			$data = $request->get_body_params();
		}
		if ( ! is_array( $data ) || ! $data ) {
			$data = $request->get_query_params();
		}
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Logs every request to the routes of this namespace: always a summary (time, IP, Content-Type, status, error), with
	 * "Activate debug logging" (d2g_debug) also the request body (secrets masked) and a line in the PHP error log.
	 *
	 * @param WP_HTTP_Response $response
	 * @param WP_REST_Server   $server
	 * @param WP_REST_Request  $request
	 * @return WP_HTTP_Response
	 */
	public static function log_request( $response, $server, $request ) {
		$route = self::get_route_name( $request );
		if ( ! in_array( $route, array( 'doctor-sync', 'doctor-status' ), true ) ) {
			return $response;
		}
		$wcc_user_id = 'doctor-status' === $route ? ( $request->get_url_params()['wcc_user_id'] ?? '' ) : ( self::get_payload( $request )['user_id'] ?? '' );

		$payload = self::get_payload( $request );
		$data    = $response->get_data();
		$debug   = 1 === (int) get_option( 'd2gc_debug' );

		$entry = array(
			'time'         => current_time( 'mysql' ),
			'route'        => $route,
			'method'       => $request->get_method(),
			'signature'    => D2GC_Signature::is_signed_request( $request ) ? 'new' : 'old',
			'ip'           => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
			'content_type' => (string) $request->get_header( 'content_type' ),
			'body_bytes'   => strlen( (string) $request->get_body() ),
			'status'       => $response->get_status(),
			'code'         => is_array( $data ) && isset( $data['code'] ) ? (string) $data['code'] : '',
			'result'       => is_array( $data ) ? ( isset( $data['errors'] ) ? implode( ' | ', (array) $data['errors'] ) : (string) ( $data['message'] ?? '' ) ) : '',
			'user_email'   => isset( $payload['user_email'] ) && is_scalar( $payload['user_email'] ) ? (string) $payload['user_email'] : '',
			'wcc_user_id'  => is_scalar( $wcc_user_id ) ? (string) $wcc_user_id : '',
			'keys'         => implode( ', ', array_keys( $payload ) ),
		);
		if ( $debug ) {
			$entry['payload']  = self::mask_secrets( $payload );
			$entry['response'] = $data;
			error_log( 'D2GC ' . $route . ': ' . wp_json_encode( $entry ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- only with "Activate debug logging"
		}

		$log = get_option( self::LOG_OPTION, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift( $log, $entry );
		update_option( self::LOG_OPTION, array_slice( $log, 0, self::LOG_MAX ), false );

		return $response;
	}

	/**
	 * @param WP_REST_Request $request
	 * @return string the route below the namespace without parameters (doctor-sync, doctor-status), '' for other routes
	 */
	private static function get_route_name( $request ) {
		$prefix = '/' . self::REST_NAMESPACE . '/';
		if ( 0 !== strpos( $request->get_route(), $prefix ) ) {
			return '';
		}
		return strtok( substr( $request->get_route(), strlen( $prefix ) ), '/' );
	}

	/**
	 * @param array $payload
	 * @return array the payload with hash, password and keys shortened
	 */
	private static function mask_secrets( $payload ) {
		foreach ( $payload as $key => $value ) {
			if ( is_array( $value ) ) {
				$payload[ $key ] = self::mask_secrets( $value );
			} elseif ( is_scalar( $value ) && preg_match( '/hash|pass|token|secret|key$/i', (string) $key ) && '' !== (string) $value ) {
				$value           = (string) $value;
				$payload[ $key ] = strlen( $value ) > 8 ? substr( $value, 0, 4 ) . '…' . substr( $value, -2 ) . ' (' . strlen( $value ) . ')' : '***';
			}
		}
		return $payload;
	}

	/**
	 * @return array the logged requests, newest first
	 */
	public static function get_log() {
		$log = get_option( self::LOG_OPTION, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Errors of this namespace (also the ones from the permission check) in the same format: { code, errors: [] }.
	 *
	 * @param WP_HTTP_Response $response
	 * @param WP_REST_Server   $server
	 * @param WP_REST_Request  $request
	 * @return WP_HTTP_Response
	 */
	public static function format_errors( $response, $server, $request ) {
		if ( 0 !== strpos( $request->get_route(), '/' . self::REST_NAMESPACE . '/' ) || $response->get_status() < 400 ) {
			return $response;
		}
		$data = $response->get_data();
		if ( is_array( $data ) && isset( $data['message'] ) && ! isset( $data['errors'] ) ) {
			$response->set_data(
				array(
					'code'   => isset( $data['code'] ) ? $data['code'] : 'd2gc_error',
					'errors' => array( $data['message'] ),
				)
			);
		}
		return $response;
	}

	public static function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/doctor-sync',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'doctor_sync' ),
				'permission_callback' => array( __CLASS__, 'check_wcc_request' ),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/doctor-status/(?P<wcc_user_id>[A-Za-z0-9_-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'doctor_status' ),
					'permission_callback' => array( __CLASS__, 'check_doctor_status_request' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'set_doctor_status' ),
					'permission_callback' => array( __CLASS__, 'check_doctor_status_request' ),
				),
			)
		);
	}

	/**
	 * The URL WCC has to call (shown on the settings page).
	 *
	 * @return string
	 */
	public static function get_doctor_sync_url() {
		return rest_url( self::REST_NAMESPACE . '/doctor-sync' );
	}

	/**
	 * The status URL for WCC (shown on the settings page), with {wcc_user_id} as placeholder.
	 *
	 * @return string
	 */
	public static function get_doctor_status_url() {
		return rest_url( self::REST_NAMESPACE . '/doctor-status/' ) . '{wcc_user_id}';
	}

	/**
	 * Only requests signed with the organisation API token and with a recent timestamp.
	 *
	 * @param WP_REST_Request $request
	 * @return true|WP_Error
	 */
	public static function check_wcc_request( $request ) {
		$data      = self::get_payload( $request );
		$super_key = (string) get_option( 'd2gc_wcc_token' );

		if ( '' === $super_key ) {
			return new WP_Error( 'd2gc_not_configured', 'The organisation API token is not set on this website.', array( 'status' => 503 ) );
		}

		if ( D2GC_Signature::is_signed_request( $request ) ) {
			$timestamp = (string) $request->get_header( 'x_d2gc_timestamp' );
			if ( ! ctype_digit( $timestamp ) || '' === $data['user_key'] ) {
				return new WP_Error( 'd2gc_missing_auth', 'X-D2GC-Timestamp (Unix seconds), X-D2GC-User-Key and X-D2GC-Signature are required.', array( 'status' => 400 ) );
			}
			if ( ! D2GC_Signature::verify_request( $request, $super_key ) ) {
				return new WP_Error( 'd2gc_invalid_signature', 'The signature is incorrect for this request.', array( 'status' => 403 ) );
			}
		} else {
			if ( ! D2GC_Signature::accept_old() ) {
				return new WP_Error( 'd2gc_missing_auth', 'X-D2GC-Timestamp, X-D2GC-User-Key and X-D2GC-Signature are required.', array( 'status' => 401 ) );
			}
			if ( empty( $data['timestamp'] ) || empty( $data['user_key'] ) || empty( $data['hash'] ) || ! is_string( $data['hash'] ) ) {
				return new WP_Error( 'd2gc_missing_auth', 'timestamp, user_key and hash are required.', array( 'status' => 400 ) );
			}
			if ( ! hash_equals( D2GC_Signature::old_hash( $data['timestamp'], $data['user_key'], $super_key ), $data['hash'] ) ) {
				return new WP_Error( 'd2gc_invalid_hash', 'The hash is incorrect for this request.', array( 'status' => 403 ) );
			}
			$timestamp = $data['timestamp'];
		}

		/**
		 * Filters how old (in seconds, both directions for clock differences) the timestamp of a request from WCC (doctor
		 * sync and doctor status) may be. 0 switches the check off.
		 *
		 * @param int $max_age
		 */
		$max_age = (int) apply_filters( 'd2gc_doctor_sync_max_age', 15 * MINUTE_IN_SECONDS );
		if ( $max_age > 0 ) {
			$time = self::parse_timestamp( $timestamp );
			if ( null === $time ) {
				return new WP_Error( 'd2gc_invalid_timestamp', 'The timestamp could not be read.', array( 'status' => 400 ) );
			}
			if ( abs( time() - $time ) > $max_age ) {
				return new WP_Error( 'd2gc_expired', 'The request is too old (or the clocks differ too much).', array( 'status' => 403 ) );
			}
		}

		return true;
	}

	/**
	 * Signed like every WCC request, and the user_key has to belong to the requested doctor: a valid signature of one
	 * doctor must not read the others. Unknown WCC ids pass here and get a 404 from doctor_status().
	 *
	 * @param WP_REST_Request $request
	 * @return true|WP_Error
	 */
	public static function check_doctor_status_request( $request ) {
		$check = self::check_wcc_request( $request );
		if ( true !== $check ) {
			return $check;
		}

		$user_key = (string) self::get_payload( $request )['user_key'];
		$docs     = D2GC_Doctor_Profile::d2gc_get_doctors_by_wcc_id( ( $request->get_url_params()['wcc_user_id'] ?? '' ) );
		foreach ( $docs as $doc ) {
			if ( hash_equals( (string) get_post_meta( $doc->ID, 'user_key', true ), $user_key ) ) {
				return true;
			}
		}
		if ( $docs ) {
			return new WP_Error( 'd2gc_wrong_user_key', 'The user_key does not belong to this doctor.', array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Unix seconds, unix milliseconds or a date string (e.g. ISO 8601).
	 *
	 * @param mixed $timestamp
	 * @return int|null
	 */
	private static function parse_timestamp( $timestamp ) {
		if ( is_numeric( $timestamp ) ) {
			$time = (int) $timestamp;
			return $time > 100000000000 ? (int) floor( $time / 1000 ) : $time;
		}
		if ( is_string( $timestamp ) ) {
			$time = strtotime( $timestamp );
			return false === $time ? null : $time;
		}
		return null;
	}

	/**
	 * Creates or updates the doctor (see D2GC_Doctor_Profile::d2gc_sync_doctor_from_wcc()).
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public static function doctor_sync( $request ) {
		try {
			$result = D2GC_Doctor_Profile::d2gc_sync_doctor_from_wcc( self::get_payload( $request ) );
		} catch ( Throwable $e ) {
			$result = new WP_Error( 'd2gc_exception', $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')', array( 'status' => 500 ) );
		}

		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			return new WP_REST_Response(
				array(
					'code'   => $result->get_error_code(),
					'errors' => $result->get_error_messages(),
				),
				is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 500
			);
		}

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * The status of the doctor post and its translations (every language and status).
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public static function doctor_status( $request ) {
		return self::get_status_response( (string) ( $request->get_url_params()['wcc_user_id'] ?? '' ) );
	}

	/**
	 * Takes the doctor online (publish, wcc_status active) or offline (draft, wcc_status inactive: the doctor cannot
	 * publish the profile again in the profile editor), always in every translation. Answers with the new status, like the GET.
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public static function set_doctor_status( $request ) {
		$wcc_user_id = (string) ( $request->get_url_params()['wcc_user_id'] ?? '' );
		$status      = self::get_payload( $request )['status'] ?? '';
		$docs        = D2GC_Doctor_Profile::d2gc_get_doctors_by_wcc_id( $wcc_user_id );

		if ( ! in_array( $status, array( 'publish', 'draft' ), true ) ) {
			return new WP_REST_Response(
				array(
					'code'   => 'd2gc_invalid_status',
					'errors' => array( 'status has to be "publish" or "draft".' ),
				),
				400
			);
		}

		if ( $docs ) {
			$wcc_status = 'publish' === $status ? 'active' : 'inactive';
			// meta first: the status change of the first post is synced to the translations right away
			foreach ( $docs as $doc ) {
				update_post_meta( $doc->ID, 'wcc_status', $wcc_status );
			}
			foreach ( $docs as $doc ) {
				if ( get_post_status( $doc->ID ) !== $status ) {
					wp_update_post(
						array(
							'ID'          => $doc->ID,
							'post_status' => $status,
						)
					);
				}
			}
			do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of the Breeze cache plugin
		}

		return self::get_status_response( $wcc_user_id );
	}

	/**
	 * @param string $wcc_user_id
	 * @return WP_REST_Response the status of all translations, 404 if there is no doctor with this id
	 */
	private static function get_status_response( $wcc_user_id ) {
		$docs = D2GC_Doctor_Profile::d2gc_get_doctors_by_wcc_id( $wcc_user_id );

		if ( ! $docs ) {
			$response = new WP_REST_Response(
				array(
					'code'   => 'd2gc_not_found',
					'errors' => array( 'No doctor with this WCC user id on this website.' ),
				),
				404
			);
		} else {
			$doctors        = array();
			$post_languages = array();
			$all_complete   = true;
			foreach ( $docs as $doc ) {
				$language         = D2GC_Translations::get_post_language( $doc->ID );
				$post_languages[] = $language;

				$missing_taxonomies = array();
				foreach ( D2gConnect_Admin::d2gc_get_required_taxonomies() as $taxonomy ) {
					if ( taxonomy_exists( $taxonomy ) && ! wp_get_object_terms( $doc->ID, $taxonomy, array( 'fields' => 'ids' ) ) ) {
						$missing_taxonomies[] = array_search( $taxonomy, D2gConnect_Admin::d2gc_get_d2g_taxonomies(), true ) ?: $taxonomy;
					}
				}

				$missing_fields = array();
				foreach ( D2gConnect_Admin::d2gc_get_required_fields() as $field ) {
					// a price of 0 is valid, so only empty counts as missing
					if ( '' === trim( (string) get_post_meta( $doc->ID, $field, true ) ) ) {
						$missing_fields[] = $field;
					}
				}

				$complete     = ! $missing_taxonomies && ! $missing_fields;
				$all_complete = $all_complete && $complete;

				$doctors[] = array(
					'post_id'            => $doc->ID,
					'language'           => $language,
					'post_status'        => $doc->post_status,
					'wcc_status'         => (string) get_post_meta( $doc->ID, 'wcc_status', true ),
					'title'              => $doc->post_title,
					// only published profiles have a public address
					'url'                => 'publish' === $doc->post_status ? get_permalink( $doc ) : null,
					'modified'           => $doc->post_modified,
					'complete'           => $complete,
					'missing_taxonomies' => $missing_taxonomies,
					'missing_fields'     => $missing_fields,
				);
			}

			$languages         = D2GC_Translations::get_languages();
			$missing_languages = array_values( array_diff( $languages, $post_languages ) );

			$response = new WP_REST_Response(
				array(
					'wcc_user_id'  => $wcc_user_id,
					// all translations exist and every translation has its required data
					'complete'     => $all_complete && ! $missing_languages,
					'translations' => array(
						'complete'  => ! $missing_languages,
						'languages' => $languages,
						'missing'   => $missing_languages,
					),
					'doctors'      => $doctors,
				),
				200
			);
		}

		// the site has a page cache in front, WCC must always get the current status
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		return $response;
	}
}
