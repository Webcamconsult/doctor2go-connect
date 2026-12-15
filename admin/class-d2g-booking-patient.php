<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Booking Ajax actions.
 *
 * @package d2g-connect
 */
class D2GC_Booking_User {
	public static function init() {

		// create appointment with intake form
		add_action( 'wp_ajax_d2gc_create_wcc_appointment', array( __CLASS__, 'd2gc_create_wcc_appointment' ) );
		add_action( 'wp_ajax_nopriv_d2gc_create_wcc_appointment', array( __CLASS__, 'd2gc_create_wcc_appointment' ) );


		// delete appointment
		add_action( 'wp_ajax_d2gc_delete_wcc_appointment', array( __CLASS__, 'd2gc_delete_wcc_appointment' ) );
		// not logged in: only with the client_token from the appointment e-mail, see d2gc_get_own_appointment()
		add_action( 'wp_ajax_nopriv_d2gc_delete_wcc_appointment', array( __CLASS__, 'd2gc_delete_wcc_appointment' ) );

		// walk in appointment
		add_action( 'wp_ajax_d2gc_create_wcc_walkin', array( __CLASS__, 'd2gc_create_wcc_walkin' ) );
		add_action( 'wp_ajax_nopriv_d2gc_create_wcc_walkin', array( __CLASS__, 'd2gc_create_wcc_walkin' ) );

		// written consult
		add_action( 'wp_ajax_d2gc_create_wcc_written_cosnsult', array( __CLASS__, 'd2gc_create_wcc_written_cosnsult' ) );
		add_action( 'wp_ajax_nopriv_d2gc_create_wcc_written_cosnsult', array( __CLASS__, 'd2gc_create_wcc_written_cosnsult' ) );
	}

	/*
	* this function creates an appointment in the WCC, with the intake answers of the booking form (intake type of the doctor)
	*/
	public static function d2gc_create_wcc_appointment() {

        $nonce = isset( $_POST['_wpnonce'] )
            ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) )
            : '';

        if ( ! wp_verify_nonce( $nonce, 'booking' ) ) {
            return false;
        }

        if ( get_option( 'd2gc_recaptcha_site_key' ) !== '' ) {
            $secret_key = get_option( 'd2gc_recaptcha_secret_key' );

            $recaptcha_response = isset( $_POST['g-recaptcha-response'] )
                ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) )
                : '';

            $remote_addr = isset( $_SERVER['REMOTE_ADDR'] )
                ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
                : '';

            $recaptcha_verify = wp_remote_post(
                'https://www.google.com/recaptcha/api/siteverify',
                array(
                    'body' => array(
                        'secret'   => $secret_key,
                        'response' => $recaptcha_response,
                        'remoteip' => $remote_addr,
                    ),
                )
            );

            $recaptcha_result = json_decode( wp_remote_retrieve_body( $recaptcha_verify ) );

            if ( empty( $recaptcha_result ) || empty( $recaptcha_result->success ) ) {
                $errors[] = __( 'CAPTCHA verification failed. Please try again.', 'doctor2go-connect' );
                return false;
            }
        }

        $wpDocID = isset( $_POST['wp_doc_id'] )
            ? absint( wp_unslash( $_POST['wp_doc_id'] ) )
            : 0;

        $docOrgKey = get_post_meta( $wpDocID, 'organisation_key', true );
        $docKey    = get_post_meta( $wpDocID, 'user_key', true );
        $docWCC_ID = get_post_meta( $wpDocID, 'wcc_user_id', true );

        $message            = d2gc_get_post_text( 'comment' );
        $appointment_date   = d2gc_get_post_text( 'start' );
        $endDate            = d2gc_get_post_text( 'end' );
        $patientEmail       = d2gc_get_post_text( 'email' );
        $patientTel         = d2gc_get_post_text( 'p_tel' );
        $patient_fname      = d2gc_get_post_text( 'patient_fname' );
        $patient_lname      = d2gc_get_post_text( 'patient_lname' );
        $location_id        = d2gc_get_post_text( 'location_id' );
        $docPrice           = d2gc_get_post_text( 'docPrice' );
        $currency           = d2gc_get_post_text( 'currency' );
        $vat                = d2gc_get_post_text( 'vat' );
        // intake form of the doctor; the questionnaire of the calendar slot is ignored, WCC creates the questionnaire
        $intake_type        = d2gc_get_post_text( 'intake_type' );
        $intake_type        = array_key_exists( $intake_type, d2gc_get_questionnaire_types( true ) ) ? $intake_type : 'none';
        $client_gender      = isset( $_POST['gender'] ) ? sanitize_text_field( wp_unslash( $_POST['gender'] ) ) : '';
        $client_bday        = isset( $_POST['bday'] ) ? sanitize_text_field( wp_unslash( $_POST['bday'] ) ) : '';

        $complaint_description = isset( $_POST['complaint_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['complaint_description'] ) ) : '';
        $first_noticed         = isset( $_POST['first_noticed'] ) ? sanitize_textarea_field( wp_unslash( $_POST['first_noticed'] ) ) : '';
        $medical_history       = isset( $_POST['medical_history'] ) ? sanitize_textarea_field( wp_unslash( $_POST['medical_history'] ) ) : '';
        $treatment_history     = isset( $_POST['treatment_history'] ) ? sanitize_textarea_field( wp_unslash( $_POST['treatment_history'] ) ) : '';
        $complaint_location    = isset( $_POST['complaint_location'] ) ? sanitize_text_field( wp_unslash( $_POST['complaint_location'] ) ) : '';
        $booking_ai_info       = isset( $_POST['booking_ai_info'] ) ? sanitize_textarea_field( wp_unslash( $_POST['booking_ai_info'] ) ) : '';

        // PDFs of the long generic intake, base64 from JS (file_X_base64) like the e-mail advice; only a PDF data URI is accepted
        $pdf_files = array( 1 => '', 2 => '', 3 => '' );
        foreach ( array_keys( $pdf_files ) as $i ) {
            $key = 'file_' . $i . '_base64';
            $raw = ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) ? trim( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated on the next line
            $pdf_files[ $i ] = preg_match( '#^data:application/pdf;base64,[A-Za-z0-9+/=]+$#', $raw ) ? $raw : '';
        }

        // Images: uploaded file wins; if not present, fall back to hidden base64.
        $image_1 = $image_2 = $image_3 = '';
        $allowed_mimes = array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' );

        foreach ( array(
            'booking_image_1' => 'derma_pic_1',
            'booking_image_2' => 'derma_pic_2',
            'booking_image_3' => 'derma_pic_3',
        ) as $file_key => $hidden_key ) {

            $value = '';

            if (
                isset( $_FILES[ $file_key ] )
                && isset( $_FILES[ $file_key ]['tmp_name'], $_FILES[ $file_key ]['name'], $_FILES[ $file_key ]['error'] )
                && UPLOAD_ERR_OK === (int) $_FILES[ $file_key ]['error']
                && ! empty( $_FILES[ $file_key ]['tmp_name'] )
            ) {
                $tmp_name  = $_FILES[ $file_key ]['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
                $orig_name = sanitize_file_name( wp_unslash( $_FILES[ $file_key ]['name'] ) );

                $file_type = wp_check_filetype_and_ext( $tmp_name, $orig_name );

                if ( ! empty( $file_type['type'] ) && in_array( $file_type['type'], $allowed_mimes, true ) ) {
                    $img_type = $file_type['type'];

                    // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContents
                    $file_contents = file_get_contents( $tmp_name );
                    if ( false !== $file_contents ) {
                        $value = 'data:' . $img_type . ';base64,' . base64_encode( $file_contents );
                    }
                }
            }

            if ( '' === $value && ! empty( $_POST[ $hidden_key ] ) && is_string( $_POST[ $hidden_key ] ) ) {
                // only an image as data URI (from the AI check), anything else is dropped
                $hidden_value = trim( wp_unslash( $_POST[ $hidden_key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated on the next line
                if ( preg_match( '#^data:image/[a-z0-9.+-]+;base64,[A-Za-z0-9+/=]+$#i', $hidden_value ) ) {
                    $value = $hidden_value;
                }
            }

            if ( 'booking_image_1' === $file_key ) {
                $image_1 = $value;
            } elseif ( 'booking_image_2' === $file_key ) {
                $image_2 = $value;
            } elseif ( 'booking_image_3' === $file_key ) {
                $image_3 = $value;
            }
        }

        $language = sanitize_text_field( wp_unslash( explode( '_', get_locale() )[0] ) );
        $currLang = explode( '_', get_locale() )[0];

        $userAction = '';
        $payCheck   = 'true';

        $currUser = wp_get_current_user();

        if ( $currUser->ID != 0 ) {

            $user_action = isset( $_POST['user_action'] ) ? sanitize_text_field( wp_unslash( $_POST['user_action'] ) ) : '';
            $wp_user_id  = isset( $_POST['wp_user_id'] ) ? absint( wp_unslash( $_POST['wp_user_id'] ) ) : 0;

            if ( 'update_user' === $user_action && $wp_user_id > 0 ) {
                update_user_meta( $wp_user_id, 'first_name', $patient_fname );
                update_user_meta( $wp_user_id, 'last_name', $patient_lname );
                update_user_meta( $wp_user_id, 'p_tel', $patientTel );
            }

        } 

        $myTime   = new DateTime();
        $unixTime = $myTime->format( 'U' );
        $superKey = get_option( 'd2gc_wcc_token' );
        $myHash   = hash( 'sha256', $unixTime . '_' . $docKey . '_' . $superKey );

        $postfields = array(
            'client_email'          => $patientEmail,
            'optie_naam'            => $patient_lname,
			'optie_first_name'      => $patient_fname,
			'optie_aanhef'          => $client_gender,
			'optie_geboortedatum'   => $client_bday . '-01',
            'date'                  => $appointment_date,
            'end_date'              => $endDate,
            'payment_price'         => $docPrice,
            'payment_vat'           => $vat,
            'language'              => $currLang,
            'payment_currency'      => $currency,
            'intake_type'           => $intake_type, // may not be used by WCC yet
            'requires_payment'      => $payCheck,
            'consultant_id'         => $docWCC_ID,
            'location_id'           => $location_id,
            'custom_message'        => $message,
            'complaint_desc'        => $complaint_description,
            'first_noticed'         => $first_noticed,
            'medical_history'       => $medical_history,
            'treatment_history'     => $treatment_history,
            'complaint_location'    => $complaint_location,
            'ai_assessment'         => $booking_ai_info, // placeholder for future AI assessment field
            'image_1'               => $image_1,
            'image_2'               => $image_2,
            'image_3'               => $image_3,
            'file_1'                => $pdf_files[1],
            'file_2'                => $pdf_files[2],
            'file_3'                => $pdf_files[3],
            'handshake'   => array(
                'time'  => $unixTime,
                'token' => $docKey,
                'hash'  => $myHash,
                'type'  => 'user',
            ),
        );



        $postfields = self::d2gc_booking_payload( $postfields, 'video', $wpDocID );

        $response = wp_remote_post(
            get_option( 'd2gc_api_url_short' ) . 'doclisting/video_consult_complete/',
            array(
                'method'      => 'POST',
                'headers'     => array(
                    'Content-Type' => 'application/json',
                ),
                'body'        => wp_json_encode( $postfields ),
                'timeout'     => 30,
                'redirection' => 10,
            )
        );

        if ( is_wp_error( $response ) ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( 'API Error: ' . $response->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- only with WP_DEBUG
            }
            wp_send_json( 'error' );
            wp_die();
        }

        $body        = wp_remote_retrieve_body( $response );
        $appointment = json_decode( $body, true );


        // the token stays on the server; the appointment link in the confirmation box gets a reference instead. The box
        // is shown only once, right after booking (later the patient uses the link in the WCC mail): 24 hours is enough.
        $client_ref = '';
        if ( isset( $appointment['client']['id'] ) ) {
            $client_ref = D2GC_Client_Refs::store(
                array(
                    'email'          => $patientEmail,
                    'org_key'        => $docOrgKey,
                    'client_id'      => $appointment['client']['id'],
                    'token'          => $appointment['client']['authentication_token'] ?? '',
                    'type'           => 'video',
                    'doctor_post_id' => $wpDocID,
                    'appointment_id' => $appointment['appointment_id'] ?? '',
                    'ref_until'      => time() + DAY_IN_SECONDS,
                )
            );
        }


        if ( isset( $appointment['url'] ) ) {

            d2gc_newsletter_subscribe( $patientEmail, $patient_fname, $patient_lname );

            self::d2gc_consult_created( 'video', $wpDocID, $patientEmail, $patient_fname, $patient_lname, $patientTel, $docPrice, $currency );

            $booking_data = array(
                'appointment_id' => $appointment['appointment_id'],
                'ref'            => $client_ref,
            );

            wp_send_json( $booking_data );

        } else {
            wp_send_json( 'error' );
        }

        wp_die();
    }

	/**
	 * WCC client tokens of the patient making the request:
	 * a reference (confirmation page after a booking) -> the token of that booking, looked up on the server;
	 * logged in -> the tokens stored with the user; not logged in -> the client_token from the link in the
	 * appointment e-mail (appointment confirmation page). That token is the patient's proof of identity.
	 *
	 * @return string[]
	 */
	public static function d2gc_get_request_client_tokens() {
		if ( D2GC_Client_Refs::request_has_ref() ) {
			$ref_row = D2GC_Client_Refs::find_from_request();
			return $ref_row ? array( $ref_row['token'] ) : array();
		}

		if ( is_user_logged_in() ) {
			$tokens = maybe_unserialize( get_user_meta( get_current_user_id(), 'tokens', true ) );
			return ( is_array( $tokens ) ) ? array_values( array_filter( $tokens ) ) : array();
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce is verified in the calling AJAX handler
		$client_token = isset( $_POST['client_token'] ) ? sanitize_text_field( wp_unslash( $_POST['client_token'] ) ) : '';
		return '' !== $client_token ? array( $client_token ) : array();
	}

	/**
	 * Signed request to the WCC client API (same handshake as the patient dashboard).
	 *
	 * @param string   $path   e.g. 'doclisting/appointments/client'
	 * @param string[] $tokens client tokens
	 * @return mixed decoded JSON, null on failure
	 */
	private static function d2gc_wcc_client_request( $path, $tokens ) {
		if ( empty( $tokens ) ) {
			return null;
		}

		$unixTime = time();
		$response = wp_remote_request(
			get_option( 'd2gc_api_url_short' ) . $path,
			array(
				'method'  => 'POST',
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'time'   => (string) $unixTime,
						'token'  => $tokens[0],
						'hash'   => hash( 'sha256', $unixTime . '_' . $tokens[0] . '_' . get_option( 'd2gc_wcc_token' ) ),
						'type'   => 'client',
						'tokens' => $tokens,
					)
				),
			)
		);

		return is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ) );
	}

	/**
	 * E-mail address of the patient as known in WCC (for not logged-in patients, never taken from the request).
	 *
	 * @return string empty when unknown
	 */
	public static function d2gc_get_request_client_email() {
		$client = self::d2gc_wcc_client_request( 'doclisting/client', self::d2gc_get_request_client_tokens() );
		if ( is_array( $client ) ) {
			$client = $client[0] ?? null;
		}
		if ( is_object( $client ) && isset( $client->client ) && is_object( $client->client ) ) {
			$client = $client->client;
		}
		return ( is_object( $client ) && ! empty( $client->email ) && is_email( $client->email ) ) ? sanitize_email( $client->email ) : '';
	}

	/**
	 * Finds an appointment of the patient making the request in WCC (logged in: own tokens, not logged in: client_token
	 * from the e-mail link). Used to make sure a patient can only act on their own appointments; the doctor, date etc.
	 * are taken from here, never from the request.
	 *
	 * @param string $app_id WCC appointment id
	 * @return object|null the appointment (with _id, user_id = doctor WCC id, date, ...), null when it is not one of this patient
	 */
	public static function d2gc_get_own_appointment( $app_id ) {
		if ( '' === (string) $app_id ) {
			return null;
		}

		// a reference opens only the appointment it was made for
		if ( D2GC_Client_Refs::request_has_ref() ) {
			$ref_row = D2GC_Client_Refs::find_from_request();
			if ( ! $ref_row || (string) $ref_row['appointment_id'] !== (string) $app_id ) {
				return null;
			}
		}

		$appointments = self::d2gc_wcc_client_request( 'doclisting/appointments/client', self::d2gc_get_request_client_tokens() );
		if ( ! is_array( $appointments ) ) {
			return null;
		}
		foreach ( $appointments as $appointment ) {
			if ( isset( $appointment->_id ) && (string) $appointment->_id === (string) $app_id ) {
				return $appointment;
			}
		}

		return null;
	}

	/*
	* this function is used to delete an appointment in the D2G software
	* only the own appointments of the patient (logged in, or with the client_token from the e-mail link), see d2gc_get_own_appointment()
	*/
	public static function d2gc_delete_wcc_appointment() {

		// Nonce check
		check_ajax_referer( 'd2gc_delete_wcc_appointment_nonce', 'security' );

		$app_id      = isset( $_POST['app_id'] ) ? sanitize_text_field( wp_unslash( $_POST['app_id'] ) ) : '';
		$appointment = self::d2gc_get_own_appointment( $app_id );
		$not_allowed = __( 'Your appointment cloud not be canceled. Please contact your doctor.', 'doctor2go-connect' );

		if ( ! $appointment ) {
			echo esc_html( $not_allowed ); // HTTP 200 on purpose: the dashboard JS shows this text in the appointment row
			wp_die();
		}

		// same rule as the cancel button in the patient dashboard: not within the last 24 hours before the appointment
		$diffInSeconds = ( new DateTime( $appointment->date ) )->getTimestamp() - time();
		if ( $diffInSeconds > 0 && $diffInSeconds <= 86400 ) {
			echo esc_html( $not_allowed ); // HTTP 200 on purpose: the dashboard JS shows this text in the appointment row
			wp_die();
		}

		// the doctor (and with it the organisation key) comes from the appointment, not from the request
		$docObj = self::d2gc_get_doctor_by_wcc_id( $appointment->user_id )[0] ?? null;
		if ( ! $docObj ) {
			echo esc_html( $not_allowed );
			wp_die();
		}

		$orgKey = get_post_meta( $docObj->ID, 'organisation_key', true );

		$response = wp_remote_request(
			get_option( 'd2gc_api_url_short' ) . 'appointments/' . $app_id . '.json',
			array(
				'method'  => 'DELETE',
				'headers' => array(
					'Authorization' => 'Token token=' . sanitize_text_field( $orgKey ),
				),
				'timeout' => 10,
			)
		);
		if ( is_wp_error( $response ) ) {
			echo esc_html__( 'Your appointment cloud not be canceled. Please contact your doctor.', 'doctor2go-connect' );
			wp_die();
		}

		$body     = wp_remote_retrieve_body( $response );
		$response = json_decode( $body );


		if ( isset( $response->message ) && $response->message === 'Your appointment was destroyed.' ) {
			$message = __( 'Your appointment has been canceled.', 'doctor2go-connect' );
		} else {
			$message = __( 'Your appointment cloud not be canceled. Please contact your doctor.', 'doctor2go-connect' );
		}

		echo esc_html( $message );
		wp_die();
	}



	
    // this retrieves a URL for the walk-in appointment
	// if success user gets redirected to the doctor waiting room
	public static function d2gc_create_wcc_walkin() {

		if ( ! isset( $_POST['d2gc_walkin_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['d2gc_walkin_nonce'] ) ), 'd2gc_walkin' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'doctor2go-connect' ) ), 403 );
		}

		// Validate CAPTCHA
		$secret_key = get_option( 'd2gc_recaptcha_secret_key' );
		if ( ! empty( $secret_key ) ) {
			$recaptcha_response = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '';

			$recaptcha_verify = wp_remote_post(
				'https://www.google.com/recaptcha/api/siteverify',
				[
					'body'    => [
						'secret'   => $secret_key,
						'response' => $recaptcha_response,
						'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
					],
					'timeout' => 10,
				]
			);

			if ( is_wp_error( $recaptcha_verify ) ) {
				return false;
			}

			$recaptcha_result = json_decode( wp_remote_retrieve_body( $recaptcha_verify ) );

			if ( empty( $recaptcha_result ) || ! $recaptcha_result->success ) {
				return false;
			}
		}

		$wpDocID        = isset( $_POST['wp_doc_id'] ) ? absint( wp_unslash( $_POST['wp_doc_id'] ) ) : 0;
		$client_name    = isset( $_POST['client_name'] ) ? sanitize_text_field( wp_unslash( $_POST['client_name'] ) ) : '';
		$client_email   = isset( $_POST['client_email'] ) ? sanitize_email( wp_unslash( $_POST['client_email'] ) ) : '';
		$client_tel     = isset( $_POST['optie_telefoonnummer'] ) ? sanitize_text_field( wp_unslash( $_POST['optie_telefoonnummer'] ) ) : '';
		$client_bday    = isset( $_POST['optie_geboortedatum'] ) ? sanitize_text_field( wp_unslash( $_POST['optie_geboortedatum'] ) ) : '';
		$client_gender  = isset( $_POST['optie_aanhef'] ) ? sanitize_text_field( wp_unslash( $_POST['optie_aanhef'] ) ) : '';
		$client_country = isset( $_POST['optie_land'] ) ? sanitize_text_field( wp_unslash( $_POST['optie_land'] ) ) : '';
		$client_reason  = isset( $_POST['optie_reason'] ) ? sanitize_text_field( wp_unslash( $_POST['optie_reason'] ) ) : '';
		$currLang       = explode( '_', get_locale() )[0];

		$docKey     = get_post_meta( $wpDocID, 'user_key', true );
		$docOrgKey  = get_post_meta( $wpDocID, 'organisation_key', true ); 
		$docWCC_ID  = get_post_meta( $wpDocID, 'wcc_user_id', true );
		$orgSlug    = get_post_meta( $wpDocID, 'organisation_subdomain', true ) . '.';
		$price      = get_post_meta( $wpDocID, 'walk_in_price', true );
		$currency   = get_post_meta( $wpDocID, 'walk_in_currency', true );
		$baseUrl    = get_option( 'd2gc_wcc_base_url' );

		$unixTime = time();
		$superKey = get_option( 'd2gc_wcc_token' );
		$myHash   = hash( 'sha256', $unixTime . '_' . $docKey . '_' . $superKey );

		$payload = [
			'consultant_id'        => (string) $docWCC_ID,
			'requires_payment'     => 'true',
			'payment_price'        => (string) $price,
			'payment_currency'     => (string) $currency,
			'client_email'         => $client_email,
			'client_name'          => $client_name,
			'language'             => $currLang,
			'optie_telefoonnummer' => $client_tel,
			'optie_geboortedatum'  => $client_bday,
			'optie_aanhef'         => $client_gender,
			'optie_land'           => $client_country,
			'optie_reason'         => $client_reason,
			'handshake' => [
				'time'  => (string) $unixTime,
				'token' => $docKey,
				'hash'  => $myHash,
				'type'  => 'user',
			],
		];

		$payload = self::d2gc_booking_payload( $payload, 'walk_in', $wpDocID );

		$response = wp_remote_post(
			get_option( 'd2gc_api_url_short' ) . 'doclisting/inloopspreekuur',
			[
				'headers' => [
					'Content-Type' => 'application/json',
				],
				'body'    => wp_json_encode( $payload ),
				'timeout' => 20,
			]
		);

		if ( is_wp_error( $response ) ) {
			wp_die( esc_html__( 'There has been an error.', 'doctor2go-connect' ) );
		}

		$response_body = json_decode( wp_remote_retrieve_body( $response ) );

		// walk-in goes straight to the waiting room: no reference, the row only waits for linking (guests)
		if ( isset( $response_body->client->id ) ) {
			D2GC_Client_Refs::store(
				array(
					'email'     => $client_email,
					'org_key'   => $docOrgKey,
					'client_id' => $response_body->client->id,
					'token'     => $response_body->client->authentication_token ?? '',
					'type'      => 'walk_in',
					'doctor_post_id' => $wpDocID,
				)
			);
		}

		if ( isset( $response_body->url ) ) {
			// the walk-in form has one name field
			d2gc_newsletter_subscribe( $client_email, $client_name );
			self::d2gc_consult_created( 'walk_in', $wpDocID, $client_email, $client_name, '', $client_tel, $price, $currency );

			$waiting_room_full_url = 'https://' . $orgSlug . $baseUrl . $response_body->url;
			wp_send_json_success( [ 'redirect_url' => $waiting_room_full_url ] );
		}

		wp_die( esc_html__( 'There has been an error.', 'doctor2go-connect' ) );
	}


	/**
	 * Fires the d2gc_consult_created action after doctor2go.online accepted a consult request,
	 * so themes and other plugins can react (e.g. conversion tracking).
	 *
	 * @param string $type       video|walk_in|email_advice
	 * @param int    $doctor_id  doctor post id
	 * @param string $email
	 * @param string $first_name the walk-in form has one name field, it is passed here
	 * @param string $last_name
	 * @param string $phone
	 * @param mixed  $price
	 * @param string $currency
	 */
	/**
	 * Runs the d2gc_booking_payload filter on a booking request for doctor2go.online.
	 * The filter's own fields can not replace the ones the plugin sets (handshake, prices, ...).
	 *
	 * @param array  $payload   the request body
	 * @param string $type      video|walk_in|email_advice
	 * @param int    $doctor_id doctor post id
	 * @return array
	 */
	protected static function d2gc_booking_payload( $payload, $type, $doctor_id ) {
		/**
		 * Lets themes and plugins add fields to a booking request for doctor2go.online, e.g. campaign or consent data.
		 *
		 * @param array  $extra     fields to add (empty)
		 * @param string $type      video|walk_in|email_advice
		 * @param int    $doctor_id doctor post id
		 * @param array  $payload   the request body as the plugin built it (read only)
		 */
		$extra = apply_filters( 'd2gc_booking_payload', array(), $type, (int) $doctor_id, $payload );
		return is_array( $extra ) ? $payload + $extra : $payload;
	}

	protected static function d2gc_consult_created( $type, $doctor_id, $email, $first_name, $last_name, $phone, $price, $currency ) {
		/**
		 * A consult request was accepted by doctor2go.online.
		 *
		 * @param string $type    video|walk_in|email_advice
		 * @param array  $details doctor_id, email, first_name, last_name, phone, price (float), currency
		 */
		do_action(
			'd2gc_consult_created',
			$type,
			array(
				'doctor_id'  => (int) $doctor_id,
				'email'      => (string) $email,
				'first_name' => (string) $first_name,
				'last_name'  => (string) $last_name,
				'phone'      => (string) $phone,
				'price'      => (float) $price,
				'currency'   => (string) $currency,
			)
		);
	}

    //email advice
	public static function d2gc_create_wcc_written_cosnsult() {

		// Verify nonce early and bail on failure.
		if ( ! isset( $_POST['email_advice_form_nonce'] )|| ! wp_verify_nonce(sanitize_text_field( wp_unslash( $_POST['email_advice_form_nonce'] ) ), 'email_advice_form_action')) {
			if ( get_option( 'd2g_debug' ) == 1 ) {
				error_log( 'D2GC written consult: nonce missing or invalid.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug logging.
			}
			return false; // stop processing immediately
		}

		// Validate CAPTCHA.
		$secret_key = get_option( 'd2gc_recaptcha_secret_key' );
		if ( '' !== $secret_key ) {
			$recaptcha_response = isset( $_POST['g-recaptcha-response'] )? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ): '';
			$remote_ip = isset( $_SERVER['REMOTE_ADDR'] )? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ): '';

			$recaptcha_verify = wp_remote_post(
				'https://www.google.com/recaptcha/api/siteverify',
				array(
					'body'    => array(
						'secret'   => $secret_key,
						'response' => $recaptcha_response,
						'remoteip' => $remote_ip,
					),
					'timeout' => 10,
				)
			);

			if ( is_wp_error( $recaptcha_verify ) ) {
				if ( get_option( 'd2g_debug' ) == 1 ) {
					error_log( 'D2GC written consult: reCAPTCHA request failed: ' . $recaptcha_verify->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug logging.
				}
				return false;
			}

			$recaptcha_result = json_decode( wp_remote_retrieve_body( $recaptcha_verify ) );

			if ( empty( $recaptcha_result ) || empty( $recaptcha_result->success ) ) {
				if ( get_option( 'd2g_debug' ) == 1 ) {
					error_log( 'D2GC written consult: reCAPTCHA verification unsuccessful: ' . print_r( $recaptcha_result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log,WordPress.PHP.DevelopmentFunctions.error_log_print_r -- Debug logging.
				}
				return false;
			}
		}

		// POST fields (nonce already verified).
		$wpDocID         = isset( $_POST['wp_doc_id'] ) ? absint( wp_unslash( $_POST['wp_doc_id'] ) ) : 0;
		$first_name      = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name       = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$client_email    = isset( $_POST['client_email'] ) ? sanitize_email( wp_unslash( $_POST['client_email'] ) ) : '';
		$client_gender   = isset( $_POST['optie_aanhef'] ) ? sanitize_text_field( wp_unslash( $_POST['optie_aanhef'] ) ) : '';
        $client_bday     = isset( $_POST['option_bday'] ) ? sanitize_text_field( wp_unslash( $_POST['option_bday'] ) ) : '';
		$complaint       = isset( $_POST['complaint_description'] ) ? sanitize_text_field( wp_unslash( $_POST['complaint_description'] ) ) : '';
		$medical_history = isset( $_POST['medical_history'] ) ? sanitize_text_field( wp_unslash( $_POST['medical_history'] ) ) : '';
        $treatment_history = isset( $_POST['treatment_history'] ) ? sanitize_text_field( wp_unslash( $_POST['treatment_history'] ) ) : '';
		$first_noticed   = isset( $_POST['first_noticed'] ) ? sanitize_text_field( wp_unslash( $_POST['first_noticed'] ) ) : '';
		$location        = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : '';
		$type            = isset( $_POST['written_con_type'] ) ? sanitize_text_field( wp_unslash( $_POST['written_con_type'] ) ) : '';
        $email_ai_info   = isset( $_POST['email_ai_info'] ) ? sanitize_textarea_field( wp_unslash( $_POST['email_ai_info'] ) ) : '';

		// Images: uploaded file wins; if not present, fall back to hidden base64.
		$image_1 = $image_2 = $image_3 = '';
		$allowed_mimes = array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' );

		foreach ( array( 'image_1', 'image_2', 'image_3' ) as $index => $img ) {

			$value = ''; // final data URI for this slot

			// 1) Prefer a newly uploaded file in $_FILES.
			if (
				isset( $_FILES[ $img ] )
				&& isset( $_FILES[ $img ]['tmp_name'], $_FILES[ $img ]['name'], $_FILES[ $img ]['error'] )
				&& UPLOAD_ERR_OK === (int) $_FILES[ $img ]['error']
				&& ! empty( $_FILES[ $img ]['tmp_name'] )
			) {
				$tmp_name  = $_FILES[ $img ]['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$orig_name = sanitize_file_name( wp_unslash( $_FILES[ $img ]['name'] ) );

				$file_type = wp_check_filetype_and_ext( $tmp_name, $orig_name );

				if ( ! empty( $file_type['type'] ) && in_array( $file_type['type'], $allowed_mimes, true ) ) {
					$img_type = $file_type['type'];

					// phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContents
					$file_contents = file_get_contents( $tmp_name );
					if ( false !== $file_contents ) {
						$value = 'data:' . $img_type . ';base64,' . base64_encode( $file_contents );
					}
				}
			}

			// 2) If no uploaded file was used, fall back to hidden field derma_pic_X (base64 already).
			if ( '' === $value ) {
				$hidden_key = 'derma_pic_' . ( $index + 1 );
				if ( ! empty( $_POST[ $hidden_key ] ) ) {
					$value = sanitize_text_field( wp_unslash( $_POST[ $hidden_key ] ) );
				}
			}

			// 3) Assign into the correct variable $image_1, $image_2, $image_3.
			if ( 'image_1' === $img ) {
				$image_1 = $value;
			} elseif ( 'image_2' === $img ) {
				$image_2 = $value;
			} elseif ( 'image_3' === $img ) {
				$image_3 = $value;
			}
		}

		// NEW: PDFs already base64 from JS (file_X_base64)
		$file_1_base64 = isset( $_POST['file_1_base64'] ) ? wp_kses_post( wp_unslash( $_POST['file_1_base64'] ) ) : '';
		$file_2_base64 = isset( $_POST['file_2_base64'] ) ? wp_kses_post( wp_unslash( $_POST['file_2_base64'] ) ) : '';
		$file_3_base64 = isset( $_POST['file_3_base64'] ) ? wp_kses_post( wp_unslash( $_POST['file_3_base64'] ) ) : '';

		$docKey    = get_post_meta( $wpDocID, 'user_key', true );
		$docOrgKey = get_post_meta( $wpDocID, 'organisation_key', true );
		$docWCC_ID = get_post_meta( $wpDocID, 'wcc_user_id', true );
		$orgSlug   = get_post_meta( $wpDocID, 'organisation_subdomain', true ) . '.';
		$baseUrl   = get_option( 'd2gc_wcc_base_url' );
		$price     = get_post_meta( $wpDocID, 'written_con_price', true );
		$currency  = get_post_meta( $wpDocID, 'written_con_currency', true );

		$unixTime = time();
		$superKey = get_option( 'd2gc_wcc_token' );
		$myHash   = hash( 'sha256', $unixTime . '_' . $docKey . '_' . $superKey );

		$d2gAdmin         = new D2GC_Doctor_Profile();
		$currLang         = explode( '_', get_locale() )[0];
		$confirmation_url = $d2gAdmin::d2gc_page_url( $currLang, 'email_advice_confirmation', false );

		$currUser        = wp_get_current_user();
		$require_payment = (float) $price > 0;

		$payload = array(
			'consultant_id'       => (string) $docWCC_ID,
			'requires_payment'    => (string) $require_payment,
			'payment_price'       => (string) $price,
			'payment_currency'    => (string) $currency,
			'type'                => $type,
			'client_email'        => $client_email,
			'optie_naam'          => $last_name,
			'optie_first_name'    => $first_name,
			'optie_aanhef'        => $client_gender,
			'optie_geboortedatum' => $client_bday . '-01',
			'language'            => $currLang,
			'complaint_desc'      => $complaint,
			'medical_history'     => $medical_history,
            'treatment_history'   => $treatment_history,
			'first_noticed'       => $first_noticed,
            'ai_assessment'       => $email_ai_info, // placeholder for future AI assessment field
			'complaint_location'  => $location,
			'image_1'             => $image_1,
			'image_2'             => $image_2,
			'image_3'             => $image_3,
			// NEW: PDFs
			'file_1'              => $file_1_base64,
			'file_2'              => $file_2_base64,
			'file_3'              => $file_3_base64,
			'handshake'           => array(
				'time'  => (string) $unixTime,
				'token' => $docKey,
				'hash'  => $myHash,
				'type'  => 'user',
			),
		);


		$payload = self::d2gc_booking_payload( $payload, 'email_advice', $wpDocID );

		$response = wp_remote_post(
			get_option( 'd2gc_api_url_short' ) . 'doclisting/written_consult_complete',
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
				'timeout' => 20,
			)
		);

		if ( is_wp_error( $response ) ) {
			if ( get_option( 'd2g_debug' ) == 1 ) {
				error_log( 'D2GC written consult: WCC API request failed: ' . $response->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug logging.
			}
			wp_die( esc_html__( 'There has been an error.', 'doctor2go-connect' ) );
		}

		$response_body = json_decode( wp_remote_retrieve_body( $response ) );


		// the email advice confirmation page shows no client data: no reference, the row only waits for linking (guests)
		if ( isset( $response_body->client->id ) ) {
			D2GC_Client_Refs::store(
				array(
					'email'     => $client_email,
					'org_key'   => $docOrgKey,
					'client_id' => $response_body->client->id,
					'token'     => $response_body->client->authentication_token ?? '',
					'type'      => 'email_advice',
					'doctor_post_id' => $wpDocID,
				)
			);
		}

		if ( isset( $response_body->url ) ) {
			d2gc_newsletter_subscribe( $client_email, $first_name, $last_name );
			self::d2gc_consult_created( 'email_advice', $wpDocID, $client_email, $first_name, $last_name, '', $price, $currency );

			// WCC's payment page for this email advice (the questionnaire was already sent with the form)
			$payment_url  = 'https://' . $orgSlug . $baseUrl . $response_body->url;
			// booked_consult=email in the return address itself: the thank-you page reads it (e.g. for tracking)
			$return_url   = add_query_arg( 'booked_consult', 'email', $confirmation_url );
			$redirect_url = $payment_url . '?redirect_url=' . urlencode( $return_url ) . '&booked_consult=email&skip_cookie_wall=true&locale=' . $currLang;

			wp_send_json_success(
				array(
					'redirect_url' => $redirect_url,
				)
			);
		}

		if ( get_option( 'd2g_debug' ) == 1 ) {
			error_log( 'D2GC written consult: WCC API responded without a url. Response body: ' . wp_remote_retrieve_body( $response ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug logging.
		}
		wp_die( esc_html__( 'There has been an error.', 'doctor2go-connect' ) );
	}


	/**
	 * @param $currUser
	 * @param $userMeta
	 * @param $docOrgKey
	 * @param $email
	 * @return mixed
	 */
	protected static function d2g_create_wcc_client_new($currUser, $userMeta, $docKey, $email, $mobile_number, $docOrgKey) {

		if ( $currUser->ID == 0 ) {
			$d1           = new DateTime();
			$currUser->ID = 'anonymous-' . $d1->format( 'U' );
		}

		$timeZone = ! empty( $userMeta['p_timezone'][0] )
			? $userMeta['p_timezone'][0]
			: d2gc_get_user_timezone();

		$language = explode( '_', get_locale() )[0];

		$unixTime = time();
		$superKey = get_option( 'd2gc_wcc_token' );
		$myHash   = hash( 'sha256', $unixTime . '_' . $docKey . '_' . $superKey );

		$payload = array(
			'client'    => array(
				'email'          => sanitize_email( $email ),
				'mobile_number'  => sanitize_text_field( $mobile_number ),
				'first_name'     => sanitize_text_field( $userMeta['first_name'][0] ?? '' ),
				'last_name'      => sanitize_text_field( $userMeta['last_name'][0] ?? '' ),
				'time_zone'      => $timeZone,
				'language'       => $language,
				'date_of_birth'  => '2000-01-01T00:00:00.000+01:00',
				'reference_code' => 'DL-' . $currUser->ID,
			),
			'handshake' => array(
				'time'  => (string) $unixTime,
				'token' => $docKey,
				'hash'  => $myHash,
				'type'  => 'user',
			),
		);

		$response = wp_remote_post(
			get_option( 'd2gc_api_url_short' ) . 'doclisting/create_client',
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
				'timeout' => 20,
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$client = json_decode( wp_remote_retrieve_body( $response ) );

		if ( ! $client ) {
			return false;
		}

		if ( $currUser->ID != 0 ) {
			// update the list of client tokens from organisations
			$ids               = array_filter( (array) get_user_meta( $currUser->ID, 'ids', true ) );
			$ids[ $docOrgKey ] = $client->_id;
			update_user_meta( $currUser->ID, 'ids', $ids );

			$tokens               = array_filter( (array) get_user_meta( $currUser->ID, 'tokens', true ) );
			$tokens[ $docOrgKey ] = $client->authentication_token;
			update_user_meta( $currUser->ID, 'tokens', $tokens );
		}

		return $client;
	}


	/**
	 * @param $email
	 * @param $token
	 * @return mixed
	 */
	protected static function d2g_get_wcc_client_by_mail( $email, $token ) {

		$response = wp_remote_post(
			get_option( 'd2gc_api_url_short' ) . 'clients/get_client_by_email',
			array(
				'headers' => array(
					'Authorization' => 'Token token=' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'email' => $email,
					)
				),
				'timeout' => 10,
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		return wp_remote_retrieve_body( $response );
	}



	/*
	* create patient user during booking process
	*/
	protected static function d2g_create_patient_user( $user_data ) {

		$user_login = 'test-patient';

		$user_input = array(
			'user_login'   => $user_login,
			'user_pass'    => $user_data['pass'],
			'user_email'   => $user_data['user_email'],
			'first_name'   => $user_data['user_first_name'],
			'last_name'    => $user_data['user_last_name'],
			'display_name' => $user_data['user_full_name'],
			'role'         => 'patient',
		);

		$user = wp_insert_user( $user_input );

		update_user_meta( $user, 'p_tel', $user_data['p_tel'] );

		// $response = programmatic_login( $user_login );

		wp_send_json_success( $user );
	}

	/**
	 * @param $string
	 * @return mixed
	 */
	protected static function d2gc_clean_name( $string ) {
		$string = str_replace( ' ', '', $string ); // Replaces all spaces with hyphens.
		$string = preg_replace( '/[^A-Za-z0-9\-]/', '', $string ); // Removes special chars.
		$string = strtolower( $string );

		return preg_replace( '/-+/', '-', $string ); // Replaces multiple hyphens with single one.
	}


	/**
	 * @param $wcc_user_id
	 * @return int[]|WP_Post[]
	 */
	public static function d2gc_get_doctor_by_wcc_id( $wcc_user_id ) {
		$args   = array(
			'post_type'  => 'd2g_doctor',
			'meta_query' => array(
				array(
					'key'   => 'wcc_user_id',
					'value' => $wcc_user_id,
				),
			),
		);
		$doctor = get_posts( $args );
		return $doctor;
	}
}

D2GC_Booking_User::init();
