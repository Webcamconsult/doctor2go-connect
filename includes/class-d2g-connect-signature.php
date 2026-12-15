<?php
/**
 * Signatures of doctor2go.online (WCC): requests to the REST routes (D2GC_Rest) and login links (d2gc_sso()).
 *
 * HMAC-SHA256 (hex) with the organisation API token as key, over these lines joined with "\n":
 * - request:    method, route (e.g. /d2gc/v1/doctor-sync), timestamp, user key, raw body (empty for GET)
 * - login link: "sso", time, user key
 * So a signature is only valid for exactly that request, and never as a login link.
 *
 * @package d2g-connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class D2GC_Signature {

	/** A login link is made when the doctor clicks, so it is only seconds old. */
	const SSO_MAX_AGE = MINUTE_IN_SECONDS;

	/**
	 * Whether the old signatures, sha256( time_userkey_token ), still work: no, unless a site allows them while
	 * its doctor2go.online server has not switched yet.
	 *
	 * @return bool
	 */
	public static function accept_old() {
		/**
		 * Filters whether the old signatures of doctor2go.online are accepted next to the new ones.
		 *
		 * @param bool $accept default false
		 */
		return (bool) apply_filters( 'd2gc_accept_old_signatures', false );
	}

	/** @return string the old hash */
	public static function old_hash( $time, $user_key, $token ) {
		return hash( 'sha256', $time . '_' . $user_key . '_' . $token );
	}

	/**
	 * @param string[] $lines
	 * @param string   $token organisation API token
	 * @return string
	 */
	public static function sign( $lines, $token ) {
		return hash_hmac( 'sha256', implode( "\n", $lines ), $token );
	}

	/**
	 * @param WP_REST_Request $request
	 * @return bool whether the request has a signature header (then the old handshake is not looked at)
	 */
	public static function is_signed_request( $request ) {
		return null !== $request->get_header( 'x_d2gc_signature' );
	}

	/**
	 * @param WP_REST_Request $request
	 * @param string          $token
	 * @return bool
	 */
	public static function verify_request( $request, $token ) {
		$lines = array(
			$request->get_method(),
			$request->get_route(),
			(string) $request->get_header( 'x_d2gc_timestamp' ),
			(string) $request->get_header( 'x_d2gc_user_key' ),
			(string) $request->get_body(),
		);
		return '' !== $token && hash_equals( self::sign( $lines, $token ), (string) $request->get_header( 'x_d2gc_signature' ) );
	}

	/**
	 * Checks a login link and marks it as used: it works once and for SSO_MAX_AGE seconds (in both directions, for
	 * clock differences between the servers).
	 *
	 * @param int    $time
	 * @param string $user_key
	 * @param string $hash
	 * @param string $token
	 * @return string '' when valid, otherwise 'no_token', 'invalid', 'expired' or 'used'
	 */
	public static function check_login_link( $time, $user_key, $hash, $token ) {
		if ( '' === $token ) {
			return 'no_token'; // everybody could calculate the hash
		}

		$valid = hash_equals( self::sign( array( 'sso', $time, $user_key ), $token ), $hash );
		if ( ! $valid && self::accept_old() ) {
			$valid = hash_equals( self::old_hash( $time, $user_key, $token ), $hash );
		}
		if ( ! $valid ) {
			return 'invalid';
		}
		if ( abs( time() - $time ) > self::SSO_MAX_AGE ) {
			return 'expired';
		}

		$used = 'd2gc_sso_' . md5( $time . '_' . $user_key );
		if ( get_transient( $used ) ) {
			return 'used';
		}
		set_transient( $used, 1, 2 * self::SSO_MAX_AGE + 10 );
		return '';
	}
}
