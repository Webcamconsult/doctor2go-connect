<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Template Functions.
 *
 * @package d2g-connect
 */
// script that keeps the timezone of the visitor in a cookie
add_action( 'wp_enqueue_scripts', 'd2gc_enqueue_timezone_script' );

add_action( 'after_setup_theme', 'd2gc_load_single_d2g_doctor_hooks' );

add_filter( 'body_class', 'd2gc_body_class', 100, 2 );

if ( ! is_admin() || wp_doing_ajax() ) {
	add_action( 'the_post', 'd2gc_setup_profile_data' );
}

// Register AJAX handler for loading availibility data in query loop for mulitple doctors
add_action( 'wp_ajax_d2gc_load_availability_data', 'd2gc_load_availability_data' );
add_action( 'wp_ajax_nopriv_d2gc_load_availability_data', 'd2gc_load_availability_data' );

add_action( 'd2gc_info_box', 'd2gc_cb_d2g_info_box', 10, 4 );

add_action( 'd2gc_like_button', 'd2gc_cb_d2g_like_button', 10, 1 );

add_action( 'd2gc_consult_buttons', 'd2gc_show_consult_buttons', 10, 2 );

// hooks for single page
add_action( 'd2gc_single_d2g_doctor_main_content', 'd2gc_single_d2g_doctor_content' );

// this sets the path to the single template file for doctors
add_filter( 'single_template', 'd2gc_redirect_single_template' );

/**
 * Load single dooctor hooks (to extend later with layout options)
 *
 * @since v1.0.0
 */
function d2gc_load_single_d2g_doctor_hooks() {
	if ( d2gc_get_detail_page_view() != 'single-v2' && '' === d2gc_url_param( 'view' ) ) {
		add_action( 'd2gc_single_sidebar', 'd2gc_cb_d2g_single_sidebar', 10, 1 );
	}
	add_action( 'd2gc_doctor_locations', 'd2gc_show_doctor_locations_by_id', 10, 1 );
	add_action( 'd2gc_doctor_extended_info', 'd2gc_show_doctor_extended_info' );
	add_action( 'd2gc_booking_calendar', 'd2gc_show_booking_calendar', 10, 1 );
	add_action( 'd2gc_doctor_walkin_form', 'd2gc_show_walkin_form' );
	add_action( 'd2gc_doctor_written_con_form', 'd2gc_show_written_con_form' );
	add_action( 'd2gc_doctor_consultancy_tabs', 'd2gc_show_consultancy_tabs' );
	add_action( 'd2gc_back_to_overview', 'd2gc_show_back_btn' );
}
/**
 * The detail page layout to use. The sidebar layout (single-v1) is no longer offered,
 * so an empty or single-v1 setting falls back to the full width layout (single-v2).
 *
 * @return string single-v2|single-v3
 */
function d2gc_get_detail_page_view() {
	return 'single-v3' === get_option( 'd2gc_detail_page_view' ) ? 'single-v3' : 'single-v2';
}

/**
 * The consult types and their names: the standard name, or the own name from the settings ("Display" tab).
 *
 * @return array type => array( 'option' => option name, 'default' => standard name )
 */
function d2gc_consult_types() {
	return array(
		'email'       => array(
			'option'       => 'd2gc_consult_name_email',
			'default'      => __( 'E-mail advice', 'doctor2go-connect' ),
			'icon_option'  => 'd2gc_consult_icon_email',
			'icon_default' => 'd2cif-mail',
		),
		'appointment' => array(
			'option'       => 'd2gc_consult_name_appointment',
			'default'      => __( 'Consult on appointment', 'doctor2go-connect' ),
			'icon_option'  => 'd2gc_consult_icon_appointment',
			'icon_default' => 'd2cif-calendar',
		),
		'walkin'      => array(
			'option'       => 'd2gc_consult_name_walkin',
			'default'      => __( 'Walk-in consult', 'doctor2go-connect' ),
			'icon_option'  => 'd2gc_consult_icon_walkin',
			'icon_default' => 'd2cif-Video-waiting',
		),
	);
}

/**
 * The icons of the plugin's icon font that can be chosen for a consult type (settings, Display tab).
 *
 * @return array icon class => label
 */
function d2gc_consult_icons() {
	return array(
		'd2cif-mail'          => __( 'Envelope', 'doctor2go-connect' ),
		'd2cif-calendar'      => __( 'Calendar', 'doctor2go-connect' ),
		'd2cif-video'         => __( 'Video camera', 'doctor2go-connect' ),
		'd2cif-Video-waiting' => __( 'Video waiting room', 'doctor2go-connect' ),
		'd2cif-waiting'       => __( 'Waiting room', 'doctor2go-connect' ),
		'd2cif-clock-time'    => __( 'Clock', 'doctor2go-connect' ),
		'd2cif-laptop-person' => __( 'Laptop with person', 'doctor2go-connect' ),
		'd2cif-bubble'        => __( 'Speech bubble', 'doctor2go-connect' ),
		'd2cif-user'          => __( 'Person', 'doctor2go-connect' ),
		'd2cif-medical'       => __( 'Medical cross', 'doctor2go-connect' ),
		'd2cif-home'          => __( 'House', 'doctor2go-connect' ),
		'd2cif-landmark'      => __( 'Building', 'doctor2go-connect' ),
	);
}

/**
 * The icon class of a consult type: the one chosen in the settings, else the standard icon.
 *
 * @param string $type email, appointment or walkin
 * @return string icon class, not escaped
 */
function d2gc_consult_icon( $type ) {
	$types = d2gc_consult_types();
	if ( ! isset( $types[ $type ] ) ) {
		return '';
	}
	$own = (string) get_option( $types[ $type ]['icon_option'], '' );
	return isset( d2gc_consult_icons()[ $own ] ) ? $own : $types[ $type ]['icon_default'];
}

/**
 * The name of a consult type for visitors (info box, consult buttons, consult tabs). An own name from the settings is
 * translated with Polylang / WPML (String translations).
 *
 * @param string $type email, appointment or walkin
 * @return string not escaped
 */
function d2gc_consult_name( $type ) {
	$types = d2gc_consult_types();
	if ( ! isset( $types[ $type ] ) ) {
		return '';
	}
	$own = trim( (string) get_option( $types[ $type ]['option'], '' ) );
	return '' === $own ? $types[ $type ]['default'] : D2GC_Translations::translate_string( $types[ $type ]['option'], $own );
}

/**
 * (admin_init) Own consult names can be translated with Polylang / WPML.
 */
function d2gc_register_consult_names() {
	foreach ( d2gc_consult_types() as $type ) {
		$own = trim( (string) get_option( $type['option'], '' ) );
		if ( '' !== $own ) {
			D2GC_Translations::register_string( $type['option'], $own );
		}
	}
	$info = trim( (string) get_option( 'd2gc_consult_info_text', '' ) );
	if ( '' !== $info ) {
		D2GC_Translations::register_string( 'd2gc_consult_info_text', $info, true );
	}
}

/**
 * The own text of the consult types info popup (settings, Display tab), translated with Polylang / WPML.
 * Empty when no own text is set: the popup then shows the standard texts.
 *
 * @return string HTML, not escaped
 */
function d2gc_consult_info_text() {
	$own = trim( (string) get_option( 'd2gc_consult_info_text', '' ) );
	return '' === $own ? '' : D2GC_Translations::translate_string( 'd2gc_consult_info_text', $own );
}
add_action( 'admin_init', 'd2gc_register_consult_names' );

/**
 * Whether doctors edit their booking rules (availabilities & prices) and vacation periods in the profile editor
 * on the website. Off when the admin chose to let doctors do this in the doctor2go.online software.
 *
 * @return bool
 */
function d2gc_booking_rules_editor_enabled() {
	return '1' !== (string) get_option( 'd2gc_disable_booking_rules_editor' );
}

/**
 * The questionnaire types a doctor can choose: for the e-mail advice (written_con_type) and for the
 * intake of video consultations (intake_type, which also has "no intake").
 *
 * @param bool $with_none include 'none' (intake only)
 * @return string[] type => label
 */
function d2gc_get_questionnaire_types( $with_none = false ) {
	$types = array(
		'short'              => __( 'Short generic', 'doctor2go-connect' ),
		'medofenic_advice'   => __( 'Long generic', 'doctor2go-connect' ),
		'derma_email_advice' => __( 'Dermatology', 'doctor2go-connect' ),
	);
	return $with_none ? array( 'none' => __( 'No intake', 'doctor2go-connect' ) ) + $types : $types;
}

/**
 * Intake form of a doctor for video consultation bookings.
 * Not set yet: the same type as the e-mail consult questionnaire (the behaviour before the intake setting existed).
 *
 * @param array $doctor_meta get_post_meta( $doctor_id ) of the doctor
 * @return string none|short|medofenic_advice|derma_email_advice
 */
function d2gc_get_doctor_intake_type( $doctor_meta ) {
	$types  = d2gc_get_questionnaire_types( true );
	$intake = $doctor_meta[ d2gc_name( 'intake_type' ) ][0] ?? '';
	if ( isset( $types[ $intake ] ) ) {
		return $intake;
	}
	$written = $doctor_meta[ d2gc_name( 'written_con_type' ) ][0] ?? '';
	return ( isset( $types[ $written ] ) && 'none' !== $written ) ? $written : 'short';
}

/**
 * The vacation period of a doctor that is active on $date, or null.
 * The periods (field vacation_periods) are saved on the doctor post that is edited in the front end,
 * the translations of the post (Polylang, WPML) are checked as well.
 *
 * @param int    $doctor_id
 * @param string $date Y-m-d, default today in the site timezone
 * @return array|null array( 'start_date' => 'Y-m-d', 'end_date' => 'Y-m-d' )
 */
function d2gc_get_active_vacation( $doctor_id, $date = '' ) {
	$doctor_id = (int) $doctor_id;
	if ( ! $doctor_id ) {
		return null;
	}
	$date = $date ? $date : wp_date( 'Y-m-d' );

	foreach ( D2GC_Translations::get_post_translation_ids( $doctor_id ) as $id ) {
		$periods = get_post_meta( $id, d2gc_name( 'vacation_periods' ), true );
		if ( ! is_array( $periods ) ) {
			continue;
		}
		foreach ( $periods as $period ) {
			// Y-m-d strings compare correctly as text
			if ( isset( $period['start_date'], $period['end_date'] ) && $period['start_date'] <= $date && $date <= $period['end_date'] ) {
				return $period;
			}
		}
	}

	return null;
}

/**
 * Texts for the vacation notice on the doctor profile (dates in the site's date format), or null when there is no active vacation.
 *
 * @param int $doctor_id
 * @return array|null
 */
function d2gc_get_vacation_notice_data( $doctor_id ) {
	$vacation = d2gc_get_active_vacation( $doctor_id );
	if ( ! $vacation ) {
		return null;
	}

	$format = get_option( 'date_format' );
	$tz     = wp_timezone();
	$start  = new DateTimeImmutable( $vacation['start_date'], $tz );
	$end    = new DateTimeImmutable( $vacation['end_date'], $tz );
	$back   = $end->modify( '+1 day' );

	return array(
		'start_date' => $vacation['start_date'],
		'end_date'   => $vacation['end_date'],
		'icon'       => d2gc_get_info_icon_svg(),
		'title'      => __( 'Currently on vacation', 'doctor2go-connect' ),
		'email_text' => __( 'E-mail advice is paused during the vacation of this doctor.', 'doctor2go-connect' ),
		/* translators: 1: first day of the vacation, 2: last day of the vacation */
		'text'       => sprintf( __( 'This doctor is away from %1$s until %2$s. E-mail advice is not available during this period.', 'doctor2go-connect' ), wp_date( $format, $start->getTimestamp() ), wp_date( $format, $end->getTimestamp() ) ),
		/* translators: %s: first day after the vacation */
		'back'       => sprintf( __( 'Available again from %s.', 'doctor2go-connect' ), wp_date( $format, $back->getTimestamp() ) ),
	);
}

/**
 * Small info icon (inline SVG, does not depend on an icon font being loaded).
 *
 * @return string
 */
function d2gc_get_info_icon_svg() {
	return '<svg class="flex-shrink-0 mt-1" width="20" height="20" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false">'
		. '<path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>'
		. '<path d="m8.93 6.588-2.29.287-.082.38.45.083c.294.07.352.176.288.469l-.738 3.468c-.194.897.105 1.319.808 1.319.545 0 1.178-.252 1.465-.598l.088-.416c-.2.176-.492.246-.686.246-.275 0-.375-.193-.304-.533zM9 4.5a1 1 0 1 1-2 0 1 1 0 0 1 2 0"/>'
		. '</svg>';
}

/**
 * Short vacation notice for the e-mail advice tab (replaces the form during a vacation), empty string when not on vacation.
 * The full notice with the dates is shown at the top of the profile by doctor2go-booking.js.
 *
 * @param int $doctor_id
 * @return string
 */
function d2gc_get_vacation_notice_html( $doctor_id ) {
	$notice = d2gc_get_vacation_notice_data( $doctor_id );
	if ( ! $notice ) {
		return '';
	}

	return '<div class="alert alert-warning d-flex align-items-start gap-3 d2g-vacation-notice" role="status">'
		. $notice['icon'] // static markup
		. '<div>' . esc_html( $notice['email_text'] ) . ' <strong>' . esc_html( $notice['back'] ) . '</strong></div>'
		. '</div>';
}

/*
* sets the path to the corre3ct template file for the view from a single doctor
*/
function d2gc_redirect_single_template( $template ) {
	global $post;

	if ( $post->post_type == d2gc_name( 'doctor' ) && ( 'single.php' == basename( $template ) || 'template-canvas.php' == basename( $template ) ) ) {
		$template = D2GC_PLUGIN_DIR . 'public/templates/single-d2g_doctor.php';
	}

	return $template;
}

/**
 * Header for the plugin's own page templates. Classic themes: get_header(). Block themes (e.g. Twenty
 * Twenty-Five) have no header.php, so get_header() would fall back to WordPress' bare default header;
 * there the document is opened here and the theme's "header" template part is used.
 */
function d2gc_get_header() {
	if ( ! wp_is_block_theme() ) {
		get_header();
		return;
	}
	// Render the parts before wp_head(), so the styles they need are printed in the head (as core does).
	$header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
	$GLOBALS['d2gc_block_footer'] = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php
	d2gc_print_blocks( $header );
	echo '<main class="wp-block-group">';
}

/**
 * Footer counterpart of d2gc_get_header().
 */
function d2gc_get_footer() {
	if ( ! wp_is_block_theme() ) {
		get_footer();
		return;
	}
	echo '</main>';
	d2gc_print_blocks( $GLOBALS['d2gc_block_footer'] ?? '' );
	?>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
}

/**
 * Hook call back for single doctor profile (d2g_doctor). This will be extended for a choice of other template parts.
 *
 * @return void
 */
function d2gc_single_d2g_doctor_content() {
	$view = d2gc_url_param( 'view' );
	// the sidebar layout (content-single-d2g_doctor.php, single-v1) is no longer used
	if ( d2gc_get_detail_page_view() == 'single-v2' || $view == 'v2' ) {
		include d2gc_locate_template( 'single-content/content-single-d2g_doctor-v2.php' );
	} else {
		include d2gc_locate_template( 'single-content/content-single-d2g_doctor-v3.php' );
	}
}


/**
 * When the_post is called, put profile data into a global.
 *
 * @param mixed $post Post object or post id.
 * @return global $d2gc_profile_data
 */
function d2gc_setup_profile_data( $post ) {
	global $wp_query;

	if ( $post->post_type == d2gc_name( 'doctor' ) ) {
		return d2gc_set_profile_data( new D2GC_Profile_Data( $post ) );
	}
}


/**
 * Build a schema.org Physician array from a doctor's profile data object.
 *
 * @param D2GC_Profile_Data $profile_data Doctor profile data (e.g. global $d2gc_profile_data).
 * @return array|false Physician schema data, or false when there's no doctor to describe.
 */
function d2gc_get_doctor_physician_schema( $profile_data ) {
	if ( ! $profile_data || empty( $profile_data->doctor ) ) {
		return false;
	}

	$meta  = $profile_data->doctor_meta;
	$title = trim( $meta[ d2gc_name( 'emp_title' ) ][0] ?? '' );
	if ( $title !== '' && substr( $title, -1 ) !== '.' ) {
		$title .= '.';
	}
	$name = trim( $title . ' ' . ( $meta[ d2gc_name( 'first_name' ) ][0] ?? '' ) . ' ' . ( $meta[ d2gc_name( 'last_name' ) ][0] ?? '' ) );
	if ( $name === '' ) {
		$name = get_the_title( $profile_data->doctor );
	}

	$schema = array(
		'@type' => 'Physician',
		'name'  => $name,
		'url'   => get_permalink( $profile_data->doctor ),
	);

	if ( ! empty( $profile_data->feat_pic_full ) ) {
		$schema['image'] = $profile_data->feat_pic_full;
	}

	if ( is_array( $profile_data->specialties ) ) {
		// Not schema.org's fixed MedicalSpecialty enum: our specialty terms are freeform
		// clinic labels (e.g. "Mohs surgery"), so knowsAbout is the valid, unrestricted fit.
		$schema['knowsAbout'] = wp_list_pluck( $profile_data->specialties, 'name' );
	}

	if ( is_array( $profile_data->languages ) ) {
		// availableLanguage isn't a recognized Physician property; it belongs on a ContactPoint.
		$schema['contactPoint'] = array(
			'@type'             => 'ContactPoint',
			'availableLanguage' => wp_list_pluck( $profile_data->languages, 'name' ),
		);
	}

	$address = array( '@type' => 'PostalAddress' );

	if ( ! empty( $meta[ d2gc_name( 'address' ) ][0] ) ) {
		$address['streetAddress'] = $meta[ d2gc_name( 'address' ) ][0];
	}

	if ( ! empty( $meta[ d2gc_name( 'zip' ) ][0] ) ) {
		$address['postalCode'] = $meta[ d2gc_name( 'zip' ) ][0];
	}

	if ( ! empty( $meta[ d2gc_name( 'city' ) ][0] ) ) {
		$address['addressLocality'] = $meta[ d2gc_name( 'city' ) ][0];
	}

	if ( is_array( $profile_data->countries ) && ! empty( $profile_data->countries[0]->slug ) ) {
		$address['addressCountry'] = strtoupper( $profile_data->countries[0]->slug );
	} elseif ( ! empty( $meta[ d2gc_name( 'reg_country' ) ][0] ) ) {
		$address['addressCountry'] = $meta[ d2gc_name( 'reg_country' ) ][0];
	}

	if ( count( $address ) > 1 ) {
		$schema['address'] = $address;
	}

	if ( ! empty( $meta[ d2gc_name( 'tel' ) ][0] ) ) {
		$schema['telephone'] = $meta[ d2gc_name( 'tel' ) ][0];
	} elseif ( ! empty( $meta[ d2gc_name( 'mobile' ) ][0] ) ) {
		$schema['telephone'] = $meta[ d2gc_name( 'mobile' ) ][0];
	}

	if ( ! empty( $meta[ d2gc_name( 'reg_nr' ) ][0] ) ) {
		$schema['identifier'] = array(
			'@type' => 'PropertyValue',
			'name'  => __( 'Medical registration number', 'doctor2go-connect' ),
			'value' => $meta[ d2gc_name( 'reg_nr' ) ][0],
		);
	}

	$offers = array();

	if ( ! empty( $meta[ d2gc_name( 'written_con_price' ) ][0] ) ) {
		$offers[] = array(
			'@type'         => 'Offer',
			'name'          => d2gc_dermatology_texts() ? __( 'Email dermatology advice', 'doctor2go-connect' ) : __( 'Email advice', 'doctor2go-connect' ),
			'price'         => $meta[ d2gc_name( 'written_con_price' ) ][0],
			'priceCurrency' => $meta[ d2gc_name( 'written_con_currency' ) ][0] ?? 'EUR',
			'availability'  => 'https://schema.org/InStock',
		);
	}

	// no availability: walk-in goes on and off within minutes, search engines would show an old state
	if ( ! empty( $meta[ d2gc_name( 'walk_in_price' ) ][0] ) ) {
		$offers[] = array(
			'@type'         => 'Offer',
			'name'          => __( 'Walk-in video consultation', 'doctor2go-connect' ),
			'price'         => $meta[ d2gc_name( 'walk_in_price' ) ][0],
			'priceCurrency' => $meta[ d2gc_name( 'walk_in_currency' ) ][0] ?? 'EUR',
		);
	}

	// consult on appointment, video and physical apart: price ranges and practices stored by
	// D2gConnect_Worker::save_availability_meta()
	if ( ! empty( $meta[ d2gc_name( 'availability_check' ) ][0] ) ) {
		$kinds = array(
			'video'    => __( 'Video consult', 'doctor2go-connect' ),
			'physical' => __( 'Physical consult', 'doctor2go-connect' ),
		);
		foreach ( $kinds as $kind => $offer_name ) {
			$low      = (float) ( $meta[ d2gc_name( $kind . '_price_low' ) ][0] ?? 0 );
			$high     = (float) ( $meta[ d2gc_name( $kind . '_price_high' ) ][0] ?? 0 );
			$currency = (string) ( $meta[ d2gc_name( $kind . '_currency' ) ][0] ?? '' );
			if ( $low <= 0 || '' === $currency ) {
				continue;
			}
			$offer = array(
				'@type'         => 'AggregateOffer',
				'name'          => $offer_name,
				'lowPrice'      => d2gc_format_price( $low ),
				'highPrice'     => d2gc_format_price( max( $low, $high ) ),
				'priceCurrency' => $currency,
				'availability'  => 'https://schema.org/InStock',
			);
			if ( 'physical' === $kind ) {
				$places = array();
				foreach ( (array) maybe_unserialize( $meta[ d2gc_name( 'physical_locations' ) ][0] ?? '' ) as $location ) {
					if ( is_array( $location ) && ( ! empty( $location['name'] ) || ! empty( $location['address'] ) ) ) {
						$places[] = array_filter(
							array(
								'@type'   => 'Place',
								'name'    => (string) ( $location['name'] ?? '' ),
								'address' => (string) ( $location['address'] ?? '' ),
							)
						);
					}
				}
				if ( $places ) {
					$offer['availableAtOrFrom'] = $places;
				}
			}
			$offers[] = $offer;
		}
	}

	if ( ! empty( $offers ) ) {
		$schema['makesOffer'] = $offers;
	}

	// worksFor is a Person property; Physician is typed as an Organization, so use parentOrganization instead.
	$schema['parentOrganization'] = array(
		'@type' => 'MedicalOrganization',
		'name'  => get_bloginfo( 'name' ),
		'url'   => home_url( '/' ),
	);

	return $schema;
}


/*
*retrives the template file
*/
function d2gc_locate_template( $template_name, $folder = 'templates', $debugMode = false ) {

	static $loadedFiles;

    $loadedFiles = is_array( $loadedFiles ) ? $loadedFiles : array();

	if ( ! $template_name ) {
		return;
	}
	$located = false;

	$templatePath  = dirname( $template_name );
	$template_name = basename( $template_name );

	if ( isset( $loadedFiles[ $template_name ] ) ) {
		$located = $loadedFiles[ $template_name ];
	} else {
		$arrPath = array(
			get_stylesheet_directory() . "/d2g/$templatePath/",
			get_template_directory() . "/d2g/$templatePath/",
			plugin_dir_path( __FILE__ ) . $folder . "/$templatePath/",
		);
		foreach ( $arrPath as $sPath ) {
			$sPath .= $template_name;
			if ( $debugMode ) {
				echo 'search for ' . esc_html( $sPath );
			}
			if ( file_exists( "$sPath" ) ) {
				$located = $sPath;
				if ( $debugMode ) {
					echo ':found<br/>';
				}
				break;
			} elseif ( $debugMode ) {
					echo ':not found<br/>';
			}
		}
	}
	if ( $located ) {
		$loadedFiles[ $template_name ] = $located;
		if ( 0 !== strpos( $located, plugin_dir_path( __FILE__ ) ) ) {
			do_action( 'd2gc_theme_template' ); // override in a theme
		}
		return $located;
	} else {
		$loadedFiles[ $template_name ] = false;
	}
	return false;
}

/*
*article (post) css classmanipulation
*/

function d2gc_getArticleClass( $class = null, $post_id = null ) {
	$classes = get_post_class( $class, $post_id );
	// the CSS and JS use this class, whatever the name of the post type
	if ( d2gc_name( 'doctor' ) === get_post_type( $post_id ) && ! in_array( 'type-d2g_doctor', $classes, true ) ) {
		$classes[] = 'type-d2g_doctor';
	}
	return join( ' ', $classes );
}


/*
*creates custom excerpt with possibility to show full content with HTML
*/
function d2gc_ttruncat( $text, $numb ) {

	if ( $numb != 'full' ) {
		$text = wp_strip_all_tags( $text );
		$text = preg_replace( "/\r|\n/", '&nbsp;', $text );
		if ( strlen( $text ) > $numb ) {
			$text = substr( $text, 0, $numb );
			$text = substr( $text, 0, strrpos( $text, ' ' ) );
			$etc  = ' ...';
			$text = $text . $etc;
		}
	} else {
		$text = apply_filters( 'the_content', $text ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook
	}
	return $text;
}

/**
 * Filter Body Class.
 *
 * @param  array  $classes [description].
 * @param  String $class   [description].
 * @return array
 */
function d2gc_body_class( $classes, $class ) {
	global $post;
	$currMeta = $post ? get_post_meta( $post->ID ) : array(); // no $post on 404, search, archives
	if ( is_singular( d2gc_name( 'doctor' ) ) ) {
		$classes[] = 'd2g-single-doctor';
		// the CSS and JS use this class, whatever the name of the post type
		if ( ! in_array( 'single-d2g_doctor', $classes, true ) ) {
			$classes[] = 'single-d2g_doctor';
		}
		if ( d2gc_get_detail_page_view() != 'single-v2' ) {
			$classes[] = 'sidebar-menu';
		} else {
			$classes[] = 'full-width';
		}
	} else {
		$dashboardPages = array(
			'patient_dashboard',
			'appointments',
			'account_settings',
			'liked_doctors',
			'questionnaires',
			'secure_patient_portal',
		);
		// pages without identifier (all non-plugin pages) and archives/search: no meta
		$page_identifier = $currMeta[ d2gc_name( 'page_identifier' ) ][0] ?? '';
		if ( in_array( $page_identifier, $dashboardPages, true ) ) {
			$classes[] = 'dashboard_pages';
		}
		if ( 'doctors' === $page_identifier ) {
			$classes[] = 'd2g-doctor-overview';
		}
	}

	if ( is_user_logged_in() ) {
		$userRoles = (array) wp_get_current_user()->roles;
		if ( in_array( d2gc_name( 'patient_role' ), $userRoles, true ) ) {
			$classes[] = 'logged_patient';
		}
		if ( in_array( d2gc_name( 'doctor_role' ), $userRoles, true ) ) {
			$classes[] = 'logged_doctor';
		}
		if ( in_array( 'administrator', $userRoles, true ) ) {
			$classes[] = 'logged_admin';
		}
	}

	// Give me my new, modified $classes.
	return $classes;
}




// like button
function d2gc_cb_d2g_like_button( $post_id ) {
	?>
	<?php
		$liked_posts = d2gc_get_liked_posts();
		$is_liked    = in_array( $post_id, $liked_posts );
	?>
	<button class="like-button icon <?php echo $is_liked ? 'd2cif-heart-full' : 'd2cif-heart'; ?>" data-post-id="<?php echo esc_attr( $post_id ); ?>">
	    <span class="text simple_hide"><?php echo $is_liked ? 'Unlike' : 'Like'; ?></span>
	</button>
	<?php
}


/*
*displays the info box from a doctor profile
*/
/**
 * The use_ai_info URL parameter (1 = the visitor comes from the AI check), only used to show and pass on.
 *
 * @return string
 */
function d2gc_get_use_ai_info() {
	$use_ai_info = d2gc_url_param( 'use_ai_info' );
	return '' !== $use_ai_info ? $use_ai_info : '0';
}

function d2gc_cb_d2g_info_box( $temp_file, $version, $post = '', $part = '' ) {
	if ( $post == '' ) {
		$d2gc_profile_data = $GLOBALS['d2gc_profile_data'] ?? null;
	} else {
		$d2gc_profile_data = new D2GC_Profile_Data( $post, true );
	}

	$rowClass = '';
	$liClass  = '';
	if ( $temp_file == 'detail' || $version == 'col-2' ) {
		$rowClass = 'row';
		$liClass  = 'col-sm-6';
	}
	$currUser  = wp_get_current_user();
	$user_meta = get_user_meta( $currUser->ID );
	?>
	<?php if($part == 'top'){?>
        <ul class="icon_list specs <?php echo ($temp_file != 'detail')?'list-group mb-3':''?>  <?php echo esc_attr( $rowClass ); ?>" id="icon_list_<?php echo esc_attr( $d2gc_profile_data->doctor_profile_ID ); ?>">
            <li class="list-group-item <?php echo esc_attr( $liClass ); ?>">
                <span class="icon d2cif-home "></span>&nbsp;
                <span>
                    <?php echo esc_html( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'zip' ) ][0] ?? '' ) ); ?> <?php echo esc_html( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'city' ) ][0] ?? '' ) ); ?> 
                    <?php if ( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'zip' ) ][0] ?? '' ) . ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'city' ) ][0] ?? '' ) != '' ) { ?>
                        -
                    <?php } ?>
                    <?php if ( $d2gc_profile_data->countries !== false ) { ?>
                        <?php foreach ( $d2gc_profile_data->countries as $country ) { ?>
                            <?php echo esc_html( $country->name ); ?>
                        <?php } ?>
                    <?php } ?>
                </span>
            </li>
            <?php if ( $d2gc_profile_data->languages !== false ) { ?>
                <li class="list-group-item <?php echo esc_attr( $liClass ); ?>">
                    <span class="icon d2cif-earth"></span>&nbsp;
                    <?php foreach ( $d2gc_profile_data->languages as $language ) { ?>
                        <span><?php echo esc_html( $language->name ); ?></span>
                    <?php } ?>
                </li>
            <?php } ?>
            <?php if ( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'reg_nr' ) ][0] ?? '' ) != '' ) { ?>
                <li class="list-group-item <?php echo esc_attr( $liClass ); ?>">
                    <span class="icon d2cif-reg-no"></span>&nbsp;
                    <?php echo esc_html__( 'Reg. Nr.', 'doctor2go-connect' ); ?> <?php echo esc_html( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'reg_nr' ) ][0] ?? '' ) ); ?>
                </li>
            <?php } ?>
            <?php if ( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'reg_country' ) ][0] ?? '' ) != '' && is_single() ) { ?>
                <li class="list-group-item <?php echo esc_attr( $liClass ); ?>">
                    <span class="icon d2cif-landmark"></span>&nbsp;
                    <?php echo esc_html__( 'Reg. country', 'doctor2go-connect' ); ?>: <?php echo esc_html( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'reg_country' ) ][0] ?? '' ) ); ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>   
	<?php 
	if($temp_file != 'detail' && ($part == 'bottom' || $part == '')){
		if(( $d2gc_profile_data->doctor_meta[ d2gc_name( 'first_availability' ) ][0] ?? '' ) != '' && ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'first_availability' ) ][0] ?? '' ) != 0){
			$datetimeObj = DateTime::createFromFormat( 'Y-m-d\TH:i:s+', ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'first_availability' ) ][0] ?? '' ) );
			$timezone    = ( d2gc_get_user_timezone() != '' ) ? d2gc_get_user_timezone() : 'Europe/Amsterdam';

			if ( ( $user_meta[ d2gc_name( 'p_timezone' ) ][0] ?? '' ) ) {
				$timezone = ( $user_meta[ d2gc_name( 'p_timezone' ) ][0] ?? '' );
			}

			$timeZoneChange = new DateTimeZone( $timezone );
			$datetimeObj->setTimezone( $timeZoneChange );
			$firstAvailibility = $datetimeObj->format( 'd/m/Y' ) . ' ' . esc_html__( ' - ', 'doctor2go-connect' ) . ' ' . $datetimeObj->format( 'H:i' ) . '  (' . d2gc_get_timezone_city( $timezone ) . ')';

		} else {
			$firstAvailibility = '';
		}
		$error_code 	= '<span class="text-danger">&#10060;</span>';
		$success_code 	= '<span class="text-success">&#10004;</span>';
		?>
        <h4 class="text-primary d-flex <?php echo esc_attr( $liClass ); ?> align-items-center mb-2 h4-list-group-item">
            <span class="flex-grow-1"><?php echo esc_html__('Consultation offers', 'doctor2go-connect');?>&nbsp;&nbsp;</span>
            <a href="#info_content" class="d2g-modal-trigger text-decoration-none">
                <span class="d2cif-Info-line icon"></span>
            </a>
        </h4>
		<ul class="icon_list specs consult_list <?php echo ($temp_file != 'detail')?'list-group':''?>  <?php echo esc_attr( $rowClass ); ?>" id="icon_list_<?php echo esc_attr( $d2gc_profile_data->doctor_profile_ID ); ?>">
			
			<?php 
			if( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'tariffs_text' ) ][0] ?? '' ) != '' && ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'tariffs_text' ) ][0] ?? '' ) != 0 ){
				$video = true;
			} else {
				$video = false;
			}
			?>
			<li class="<?php echo ($video == true)?'available' : 'not_available'; ?> list-group-item d-flex justify-content-between <?php echo esc_attr( $liClass ); ?>">
                <span class="icon <?php echo esc_attr( d2gc_consult_icon( 'appointment' ) ); ?>"></span>
				<div class="ms-2 me-auto">
                    <?php if($video == true){ ?>
                        <a class="video_con_trigger<?php echo ( $video !== true ) ? ' d2g-modal-trigger' : ''; ?>" href="<?php echo $video ? esc_url(add_query_arg(['consult' => 'video', 'use_ai_info' => d2gc_get_use_ai_info()], get_permalink())) : '#info_not_available'; ?>">
                    <?php } ?>
						<div class="fw-bold"><?php echo esc_html( d2gc_consult_name( 'appointment' ) ); ?></div>
						<?php $d2gc_consult_kinds = $video ? d2gc_consult_kinds_text( $d2gc_profile_data->doctor_meta ) : ''; ?>
						<?php if ( '' !== $d2gc_consult_kinds ) { ?>
							<?php // own line, in the colour of the name (inside the same link) ?>
							<div class="d2gc-consult-kinds small">(<?php echo esc_html( $d2gc_consult_kinds ); ?>)</div>
						<?php } ?>
                    <?php if($video == true){ ?>
                        </a>
                    <?php } ?>
					
                    <span class="form-text"><?php echo  ($video == true)?esc_html( rtrim( __( 'first availability: ', 'doctor2go-connect' ) ) ) . ' ' . wp_kses_post( $firstAvailibility ):''?></span>
                    
				</div>
                <?php if($video == true){ ?>
                    <a class="video_con_trigger<?php echo ( $video !== true ) ? ' d2g-modal-trigger' : ''; ?>" href="<?php echo $video ? esc_url(add_query_arg(['consult' => 'video', 'use_ai_info' => d2gc_get_use_ai_info()], get_permalink())) : '#info_not_available'; ?>">
                <?php } ?>
                    <span class="badge text-bg-primary rounded-pill">
                        <?php echo ( $video == true) ? wp_kses_post( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'tariffs_text' ) ][0] ?? '' ) ):esc_html__('n/a', 'doctor2go-connect')?>
                    </span>
                <?php if($video == true){ ?>
                    </a>
                <?php } ?>
			</li>
			<?php 
			if( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_price' ) ][0] ?? '' ) != '' ){
				$email = true;
			} else {
				$email = false;
			}
			?>
			<li class="<?php echo ($email == true)?'available' : 'not_available'; ?> icon-mail-1 list-group-item d-flex justify-content-between <?php echo esc_attr( $liClass ); ?>">
                <span class="icon <?php echo esc_attr( d2gc_consult_icon( 'email' ) ); ?>"></span>
				<div class="ms-2 me-auto">
					<?php if($email == true){ ?>
						<a class="email_con_trigger<?php echo ( $email !== true ) ? ' d2g-modal-trigger' : ''; ?>" href="<?php echo $email ? esc_url(add_query_arg(['consult' => 'email', 'use_ai_info' => d2gc_get_use_ai_info()], get_permalink())) : '#info_not_available'; ?>">
					<?php } ?>
						<div class="fw-bold"><?php echo esc_html( d2gc_consult_name( 'email' ) ); ?></div>
					<?php if($email == true){ ?>
						</a>
					<?php } ?>
					<span class="form-text"><?php echo ($email == true)?esc_html__('available at any time', 'doctor2go-connect'): '' ?></span>
				</div>
                <?php if($email == true){ ?>
                    <a class="email_con_trigger<?php echo ( $email !== true ) ? ' d2g-modal-trigger' : ''; ?>" href="<?php echo $email ? esc_url(add_query_arg(['consult' => 'email', 'use_ai_info' => d2gc_get_use_ai_info()], get_permalink())) : '#info_not_available'; ?>">
                <?php } ?>
                    <span class="badge text-bg-primary rounded-pill">
                        <?php echo ($email == true) ? esc_html( d2gc_format_money( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_price' ) ][0] ?? '' ), ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_currency' ) ][0] ?? '' ) ) ):esc_html__('n/a', 'doctor2go-connect')?>
                    </span>
                <?php if($email == true){ ?>
                    </a>
                <?php } ?>
			</li>
			<?php 
			if( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in' ) ][0] ?? '' ) != '' && ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in' ) ][0] ?? '' ) != 0 && ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_price' ) ][0] ?? '' ) != '' ){
				$walkin = true;
			} else {
				$walkin = false;
			}
			?>
			<li class="<?php echo ($walkin == true)?'available' : 'not_available'; ?> flaticon-online-meeting flaticon-wcc list-group-item d-flex justify-content-between <?php echo esc_attr( $liClass ); ?>">
                <span class="icon <?php echo esc_attr( d2gc_consult_icon( 'walkin' ) ); ?>"></span>
				<div class="ms-2 me-auto">
					<?php if($walkin == true){ ?>
						<a class="walkin_con_trigger<?php echo ( $walkin !== true ) ? ' d2g-modal-trigger' : ''; ?>" href="<?php echo $walkin ? esc_url(add_query_arg(['consult' => 'walkin', 'use_ai_info' => d2gc_get_use_ai_info()], get_permalink())) : '#info_not_available'; ?>">
                    <?php } ?>
							<div class="fw-bold"><?php echo esc_html( d2gc_consult_name( 'walkin' ) ); ?></div>
                    <?php if($walkin == true){ ?>
						</a>
					<?php } ?>
					<span class="form-text"><?php echo ($walkin == true)?esc_html__('now available', 'doctor2go-connect'): '' ?></span>
				</div>
                <?php if($walkin == true){ ?>
                    <a class="walkin_con_trigger<?php echo ( $walkin !== true ) ? ' d2g-modal-trigger' : ''; ?>" href="<?php echo $walkin ? esc_url(add_query_arg(['consult' => 'walkin', 'use_ai_info' => d2gc_get_use_ai_info()], get_permalink())) : '#info_not_available'; ?>">
                <?php } ?>
                        <span class="badge text-bg-primary rounded-pill">
                            <?php echo ($walkin == true) ? esc_html( d2gc_format_money( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_price' ) ][0] ?? '' ), ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_currency' ) ][0] ?? '' ) ) ):esc_html__('n/a', 'doctor2go-connect')?>
                        </span>
                <?php if($walkin == true){ ?>
                    </a>
                <?php } ?>
			</li>
		</ul>
	<?php }
}


function d2gc_cb_d2g_single_sidebar( $d2gc_profile_data = '' ) {
	if ( $d2gc_profile_data == '' ) {
		global $d2gc_profile_data;
	}
	$post_id = get_the_ID();
	if ( get_option( 'd2gc_use_imgix' ) == 1 ) {
		$doc_pic = $d2gc_profile_data->feat_pic_full . '&w=300&h=300&fit=crop&crop=faces&auto=format,compress';
	} else {
		$doc_pic = $d2gc_profile_data->feat_pic_square;
	}
	?>
	<div class="col-sm-3 sidebar not_mobile">
		<div class="sidebar_inner">
			
			<?php if ( $d2gc_profile_data->walk_in_check == true ) { ?>
				<span class="css_shape_doctor"></span>
			<?php } ?>
			<figure class="card p-5 mb-3">
				<img style="width:100%; border-radius:100%;" src="<?php echo esc_url( $doc_pic ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>">
				<?php do_action( 'd2gc_like_button', $post_id ); ?>
			</figure>
			<?php do_action( 'd2gc_consult_buttons', 'detail', 'small' ); ?>
			<ul class="margin-bottom-standard anchor_links list-group">
				<li class="list-group-item icon-right-open"><a class="scroll_to" href="#info"><?php echo esc_html__( 'Short info', 'doctor2go-connect' ); ?></a></li>
				<li class="list-group-item icon-right-open"><a class="scroll_to" href="#bio"><?php echo esc_html__( 'About', 'doctor2go-connect' ); ?></a></li>
				<?php if ( $d2gc_profile_data->locations ) { ?>
					<li class="list-group-item icon-right-open"><a class="scroll_to" href="#location_wrapper"><?php echo esc_html__( 'Location(s)', 'doctor2go-connect' ); ?></a></li>
				<?php } ?>
				<?php if ( $d2gc_profile_data->exps ) { ?>
					<li class="list-group-item icon-right-open"><a class="scroll_to" href="#exp"><?php echo esc_html__( 'Experience', 'doctor2go-connect' ); ?></a></li>
				<?php } ?>                
				<?php if ( $d2gc_profile_data->edus ) { ?>
					<li class="list-group-item icon-right-open"><a class="scroll_to" href="#edu"><?php echo esc_html__( 'Education', 'doctor2go-connect' ); ?></a></li>
				<?php } ?>
				<?php if ( $d2gc_profile_data->pubs ) { ?>
					<li class="list-group-item icon-right-open"><a class="scroll_to" href="#pub"><?php echo esc_html__( 'Publications', 'doctor2go-connect' ); ?></a></li>
				<?php } ?>
				<?php if ( $d2gc_profile_data->walk_in_check == true ) { ?>
					<li class="list-group-item icon-right-open"><a class="highlight scroll_to" href="#inloop"><?php echo esc_html__( 'Walk in now', 'doctor2go-connect' ); ?></a></li>
				<?php } ?>
			</ul>
		</div>
	</div>
	<?php
}


function d2gc_show_doctor_locations_by_id( $docID = '', $show_title = true ) {
	if ( $docID == '' ) {
		global $d2gc_profile_data;
		$locations = $d2gc_profile_data->locations;
	} else {
		$locations = get_post_meta( $docID, d2gc_name( 'locations_to_go' ) )[0];
	}

	$checker = 0;

	if ( $locations != '' ) {
		?>
		<div id="location_wrapper" class="locations section">
			<?php if ( $show_title == true ) { ?>
				<h3 class="section_title"><?php echo esc_html__( 'Location(s)', 'doctor2go-connect' ); ?></h3>
			<?php } ?>
			<?php if ( count( $locations ) > 0 ) { ?>
				<ul class="location_tabs">
					<?php foreach ( $locations as $location ) { ?>
						<li class="tab_link" ref-loc="#<?php echo esc_attr( $location['_id'] ); ?>"><?php echo esc_html( $location['name'] . ' (' . $location['city'] . ' - ' . $location['country'] . ')' ); ?></li>
					<?php } ?>
				</ul>
			<?php } ?>
			
			<?php foreach ( $locations as $location ) { ?>
				<div class="d2g_tab_content_wrapper <?php echo ( count( $locations ) > 0 && $checker != 0 ) ? 'hide' : ''; ?>" id="<?php echo esc_attr( $location['_id'] ); ?>">
					<div class="d2g_tab_content">
						<div class="row">
							<div class="col-sm-8 no_pad_right">
								<?php
								$d2gc_map_address = $location['street'] . ' ' . $location['number'] . ',' . $location['postal_code'] . ' ' . $location['city'];
								?>
								<?php // Google Maps only loads after the visitor clicks (it receives the IP address), see d2g-public.js ?>
								<div class="d2gc-map d-flex flex-column align-items-center justify-content-center text-center bg-light border rounded p-4" style="width:100%;height:600px" data-d2gc-map-src="<?php echo esc_url( 'https://maps.google.com/maps?q=' . rawurlencode( $d2gc_map_address ) . '&z=10&output=embed&hl=' . explode( '_', get_locale() )[0] ); ?>" data-d2gc-map-title="<?php echo esc_attr( sprintf( /* translators: %s: name of the location */ __( 'Map of %s', 'doctor2go-connect' ), $location['name'] ) ); ?>">
									<p class="mb-3"><?php echo esc_html__( 'The map is loaded from Google Maps. Google then receives your IP address.', 'doctor2go-connect' ); ?></p>
									<button type="button" class="btn btn-primary d2gc-map-show"><?php echo esc_html__( 'Show map', 'doctor2go-connect' ); ?></button>
									<a class="mt-3" href="<?php echo esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $d2gc_map_address ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Open in Google Maps', 'doctor2go-connect' ); ?></a>
								</div>
							</div>
							<div class="col-sm-4 ">
								<div class="inner_wrapper">
									<h3><?php echo esc_html( $location['name'] ); ?></h3>
									<?php if ( $location['description'] != '' ) { ?>
										<p class="lightGrey"><?php echo esc_html( $location['description'] ); ?></p>
									<?php } ?>
									<div class="address_wrapper">
										<h4><?php echo esc_html__( 'Address', 'doctor2go-connect' ); ?></h4>
										<p><?php echo esc_html( $location['country'] ); ?></p>
										<p><?php echo esc_html( $location['street'] ); ?> <?php echo esc_html( $location['number'] ); ?></p>
										<p><?php echo esc_html( $location['postal_code'] ); ?> <?php echo esc_html( $location['city'] ); ?></p>
										<p><?php echo esc_html( $location['country'] ); ?></p>
									</div>
									<?php if ( $location['how_to_get_there'] != '' ) { ?>
										<div class="extra_info">
											<h4><?php echo esc_html__( 'How to get there', 'doctor2go-connect' ); ?></h4>
											<p><?php echo esc_html( $location['how_to_get_there'] ); ?></p>
										</div>
									<?php } ?>
								</div>
							</div>
						</div>
					</div>
				</div>
				<?php ++$checker; ?>
			<?php } ?>
		</div>
		<?php
	}
}


function d2gc_show_doctor_extended_info() {
	global $d2gc_profile_data;
	?>
	<?php if ( $d2gc_profile_data->exps ) { ?>
		<div id="exp" class="exp section mb-5">
			<h3 class="section_title"><?php echo esc_html__( 'Working experience', 'doctor2go-connect' ); ?></h3>
			<div class="row exp_exp">
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'Date', 'doctor2go-connect' ); ?></strong>
				</div>
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'Expertise', 'doctor2go-connect' ); ?></strong>
				</div>
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'Position', 'doctor2go-connect' ); ?></strong>
				</div>
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'Organisation / Hospital', 'doctor2go-connect' ); ?></strong>
				</div>
			</div>
			<?php foreach ( $d2gc_profile_data->exps as $exp ) { ?>
				<div class="row exp_exp">
					<div class="col-sm-3">
						<?php echo esc_html( $exp['d2g_exp_edu_start_date'] ); ?> - <?php echo esc_html( $exp['d2g_exp_edu_end_date'] ); ?>
					</div>
					<div class="col-sm-3">
						<?php echo esc_html( $exp['d2g_exp_edu_expertise'] ); ?>
					</div>
					<div class="col-sm-3">
						<?php echo esc_html( $exp['d2g_exp_edu_title'] ); ?>
					</div>
					<div class="col-sm-3">
						<?php echo esc_html( $exp['d2g_exp_edu_org'] ); ?>
					</div>
				</div>
			<?php } ?>
		</div>
	<?php } ?>
	<?php if ( $d2gc_profile_data->edus ) { ?>
		<div id="edu" class="edu section mb-5">
			<h3 class="section_title"><?php echo esc_html__( 'Education', 'doctor2go-connect' ); ?></h3>
			<div class="row exp_edu">
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'Date', 'doctor2go-connect' ); ?></strong>
				</div>
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'Study area', 'doctor2go-connect' ); ?></strong>
				</div>
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'Degree', 'doctor2go-connect' ); ?></strong>
				</div>
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'Institution', 'doctor2go-connect' ); ?></strong>
				</div>
			</div>
			<?php foreach ( $d2gc_profile_data->edus as $edu ) { ?>
				<div class="row exp_edu">
					<div class="col-sm-3">
						<?php echo esc_html( $edu['d2g_exp_edu_start_date'] ); ?> - <?php echo esc_html( $edu['d2g_exp_edu_end_date'] ); ?>
					</div>
					<div class="col-sm-3">
						<?php echo esc_html( $edu['d2g_exp_edu_study'] ); ?>
					</div>
					<div class="col-sm-3">
						<?php echo esc_html( $edu['d2g_exp_edu_title'] ); ?>
					</div>
					<div class="col-sm-3">
						<?php echo esc_html( $edu['d2g_exp_edu_org'] ); ?>
					</div>
				</div>
			<?php } ?>
		</div>
	<?php } ?>
	<?php if ( $d2gc_profile_data->pubs ) { ?>
		<div id="pub" class="pub section mb-5">
			<h3 class="section_title"><?php echo esc_html__( 'Publications', 'doctor2go-connect' ); ?></h3>
			<div class="row exp_edu">
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'title', 'doctor2go-connect' ); ?></strong>
				</div>
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'journal / website', 'doctor2go-connect' ); ?></strong>
				</div>
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'type of publication', 'doctor2go-connect' ); ?></strong>
				</div>
				<div class="col-sm-3">
					<strong><?php echo esc_html__( 'publication Date', 'doctor2go-connect' ); ?></strong>
				</div>
			</div>
			<?php
			$temp_counter = 1;
			foreach ( $d2gc_profile_data->pubs as $pub ) {
				?>
				<div class="row exp_edu pub">
					<div class="col-sm-3">
						<p><?php echo esc_html( $pub['d2g_pub_title'] ); ?></p>
						<?php if ( ! empty( $pub['d2g_pub_link'] ) ) { ?>
							<p><a target="_blank" href="<?php echo esc_url( $pub['d2g_pub_link'] ); ?>"><?php echo esc_html__( 'read online', 'doctor2go-connect' ); ?> <span style="font-size: 12px;" class="icon-right-open"></span></a></p>
						<?php } ?>
					</div>
					<div class="col-sm-3">
						<?php echo esc_html( $pub['d2g_pub_journal'] ); ?>
					</div>
					<div class="col-sm-3">
						<?php echo esc_html( $pub['d2g_pub_type'] ); ?>
					</div>
					<div class="col-sm-3">
						<?php echo esc_html( $pub['d2g_pub_date'] ); ?>
					</div>
				</div>
				<?php
				++$temp_counter;
			}
			?>
		</div>
		<?php
	}
}


function d2gc_show_booking_calendar( $post = '', $only_cal = false, $in_tabs = false ) {



	if ( $post == '' ) {
		$d2gc_profile_data = $GLOBALS['d2gc_profile_data'] ?? null;
	} else {
		$d2gc_profile_data = new D2GC_Profile_Data( $post, true );
	}
	$post_id = $d2gc_profile_data->doctor_profile_ID;
    
	// patient data
	$patient      = wp_get_current_user();
	$patient_meta = get_user_meta( $patient->ID );
	$site_key     = get_option( 'd2gc_recaptcha_site_key' );
	$redirectURL  = get_the_permalink( $post_id ) . '?book=1';

	$d2gAdmin  = new D2GC_Doctor_Profile();
	$currLang  = explode( '_', get_locale() )[0];
	$pageLogin = $d2gAdmin::d2gc_page_url( $currLang, 'login', true )['url'] . '?redirect_to=' . urlencode( $redirectURL );
	$pageRegis = $d2gAdmin::d2gc_page_url( $currLang, 'patient_registration', true )['url'] . '?redirect_to=' . urlencode( $redirectURL );
	?>
	<!--booking calendar-->
	<div id="booking_area_wrapper" class="booking_wrapper d2g_wrapper">
			
		<div id="calendar_wrapper" class="calendar section mb-5 card">
            <div class="card-body">
                <legend class="fs-5 mb-3">
                    <strong><?php echo esc_html__('Booking calendar', 'doctor2go-connect')?></strong>
                </legend>
                <div  id="booking_intro">
                    <p class="opener"><?php echo esc_html__('Booking instructions', 'doctor2go-connect')?> <span class="icon d2cif-Arrow-small-down"></span></p>
                    <ol class="list-group list-group-numbered simple_hide">
                        <li class="list-group-item">
                            <?php echo esc_html__( 'In the calendar, select a day that has available appointments. The available days are marked with a button showing the number of free slots (for example, "3 slots").', 'doctor2go-connect' ); ?>
                        </li>
                        <li class="list-group-item">
                            <?php echo esc_html__( 'Click the button for your preferred day to choose a time.', 'doctor2go-connect' ); ?>
                        </li>
                        <li class="list-group-item">
                            <?php echo esc_html__( 'After selecting your time, fill in the booking form with your details and submit it to complete your reservation.', 'doctor2go-connect' ); ?>
                        </li>
                        <li class="list-group-item">
                            <?php echo esc_html__( 'You will then receive an email with further instructions.', 'doctor2go-connect' ); ?>
                        </li>
                    </ol>
                </div>
                <div id="calendar"></div>
            </div>
		</div>
		<!--booking form-->
        <div id="booking_form_wrapper" class="simple_hide">
            <form name="booking_form" id="booking_form">
                <div class="card cal_form_wrapper mb-5">
                    <div  class="card-body ">
                        <div id="error" class="alert alert-danger simple_hide"></div>
                        <legend class="fs-5 mb-3">
                            <strong><?php echo esc_html__('Booking details', 'doctor2go-connect')?></strong>
                        </legend>
                        <div id="app_details" class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-bold"><span class="icon d2cif-medical"></span> <?php echo esc_html__( 'Doctor', 'doctor2go-connect' ); ?></label>
                                <div id="doctor" class="form-control-plaintext"><?php echo esc_html( get_the_title( $d2gc_profile_data->doctor_profile_ID ) ); ?></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold"><span class="icon d2cif-card-payment"></span> <?php echo esc_html__( 'Costs', 'doctor2go-connect' ); ?></label>
                                <div class="form-control-plaintext  d-flex align-items-center">
                                    <span id="pay_price"></span>&nbsp;/&nbsp;<?php echo esc_html__( 'consultation', 'doctor2go-connect' ); ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><span class="icon d2cif-clock-time"></span> <?php echo esc_html__( 'Start', 'doctor2go-connect' ); ?></label>
                                <div id="start" class="form-control-plaintext"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><span class="icon d2cif-clock-time"></span> <?php echo esc_html__( 'End', 'doctor2go-connect' ); ?></label>
                                <div id="end" class="form-control-plaintext"></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold"><span class="icon d2cif-landmark"></span> <?php echo esc_html__( 'Location', 'doctor2go-connect' ); ?></label>
                                <div id="location" class="form-control-plaintext"></div>
                                <?php // slot at a location: Google Maps only loads after the visitor clicks (it receives the IP address), see doctor2go-booking.js ?>
                                <div id="d2gc_booking_map" class="d2gc-booking-map" hidden>
                                    <p class="small text-muted mb-2"><?php echo esc_html__( 'The map is loaded from Google Maps. Google then receives your IP address.', 'doctor2go-connect' ); ?></p>
                                    <button type="button" class="btn btn-outline-primary btn-sm d2gc-booking-map-show"><?php echo esc_html__( 'Show map', 'doctor2go-connect' ); ?></button>
                                    <a class="ms-3 small d2gc-booking-map-link" href="#" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Open in Google Maps', 'doctor2go-connect' ); ?></a>
                                    <div class="d2gc-booking-map-frame mt-3"></div>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-bold"><span class="icon d2cif-user"></span> <?php echo esc_html__( 'Your info', 'doctor2go-connect' ); ?></label>
                                <div id="patient" class="row g-3">
                                    <?php if ( is_user_logged_in() ) {
                                        $first_name = !empty( $patient_meta['first_name'][0] ) ? $patient_meta['first_name'][0] : '';
                                        $last_name  = !empty( $patient_meta['last_name'][0] ) ? $patient_meta['last_name'][0] : '';
                                        $email      = !empty( $patient->data->user_email ) ? $patient->data->user_email : '';

                                        // Show warning only if one of the required fields is empty
                                        if ( empty($first_name) || empty($last_name) || empty($email) ) { ?>
                                            <div class="col-12">
                                                <div class="alert alert-warning mb-2">
                                                    <?php echo esc_html__( 'Your account data is not complete yet. Please fill in all required fields.', 'doctor2go-connect' ); ?>
                                                </div>
                                                <input type="hidden" value="update_user" name="user_action" id="user_action">
                                            </div>
                                        <?php } else { ?>
                                            <input type="hidden" value="none" name="user_action" id="user_action">
                                        <?php }
                                    } else { ?>
                                        <input type="hidden" value="none" name="user_action" id="user_action">
                                    <?php } ?>
                                    <div class="col-md-6">
                                        <label class="form-label" for="patient_fname"><?php echo esc_html__( 'First name  ', 'doctor2go-connect' ); ?></label>
                                        <input autocomplete="off" type="text" class="form-control myrequired noMargBot" id="patient_fname" value="<?php echo esc_attr( ( $patient_meta['first_name'][0] ?? '' ) ); ?>" placeholder="<?php echo esc_attr__( 'First name', 'doctor2go-connect' ); ?> *">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="patient_lname"><?php echo esc_html__( 'Last name  ', 'doctor2go-connect' ); ?></label>
                                        <input autocomplete="off" type="text" class="form-control myrequired noMargBot" id="patient_lname" value="<?php echo esc_attr( ( $patient_meta['last_name'][0] ?? '' ) ); ?>" placeholder="<?php echo esc_attr__( 'Last name', 'doctor2go-connect' ); ?> *">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="patient_email"><?php echo esc_html__( 'E-mail  ', 'doctor2go-connect' ); ?></label>
                                        <input autocomplete="off" type="text" class="form-control myrequired" id="patient_email" value="<?php echo esc_attr( $patient->data->user_email ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'E-mail', 'doctor2go-connect' ); ?> *">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="p_tel"><?php echo esc_html__( 'Tel  ', 'doctor2go-connect' ); ?></label>
                                        <input autocomplete="off" type="text" class="form-control" id="p_tel" value="<?php echo esc_attr( ( $patient_meta[ d2gc_name( 'p_tel' ) ][0] ?? '' ) ); ?>" placeholder="<?php echo esc_attr__( 'Tel', 'doctor2go-connect' ); ?>">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="booking_option_bday"><?php echo esc_html__( 'Date of Birth: month/year  ', 'doctor2go-connect' ); ?></label>
                                        <input class="form-control" type="month" name="booking_option_bday" id="booking_option_bday" value="<?php echo esc_attr( substr( (string) ( $patient_meta[ d2gc_name( 'p_bday' ) ][0] ?? '' ), 0, 7 ) ); // month field: older accounts have a full date ?>" placeholder="<?php echo esc_attr__( 'Select your date of birth', 'doctor2go-connect' ); ?>">
                                    </div>
                                    <div class="col-sm-6">                                        
                                        <label class="form-label" for="booking_optie_aanhef"><?php echo esc_html__( 'Gender', 'doctor2go-connect' ); ?></label>
                                        <select name="booking_optie_aanhef" class="form-select" id="booking_optie_aanhef" placeholder="<?php echo esc_attr__( 'Select your gender', 'doctor2go-connect' ); ?>">
                                            <option <?php echo ( '0' == ( $patient_meta[ d2gc_name( 'p_gender' ) ][0] ?? '' ) ) ? 'selected' : ''; ?> value="0"><?php echo esc_html__( 'make a choice', 'doctor2go-connect' ); ?></option>
                                            <option <?php echo ( 'male' == ( $patient_meta[ d2gc_name( 'p_gender' ) ][0] ?? '' ) ) ? 'selected' : ''; ?> value="<?php echo esc_attr__( 'male', 'doctor2go-connect' ); ?>"><?php echo esc_html__( 'male', 'doctor2go-connect' ); ?></option>
                                            <option <?php echo ( 'female' == ( $patient_meta[ d2gc_name( 'p_gender' ) ][0] ?? '' ) ) ? 'selected' : ''; ?> value="<?php echo esc_attr__( 'female', 'doctor2go-connect' ); ?>"><?php echo esc_html__( 'female', 'doctor2go-connect' ); ?></option>
                                            <option <?php echo ( 'other' == ( $patient_meta[ d2gc_name( 'p_gender' ) ][0] ?? '' ) ) ? 'selected' : ''; ?> value="<?php echo esc_attr__( 'other', 'doctor2go-connect' ); ?>"><?php echo esc_html__( 'other', 'doctor2go-connect' ); ?></option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>        
                <?php
                // intake fields per intake type of the doctor, nothing for "no intake"
                global $d2gc_form_type;
                $d2gc_form_type = d2gc_get_doctor_intake_type( $d2gc_profile_data->doctor_meta );
                if ( 'none' !== $d2gc_form_type ) {
                    // overridable in the theme like the other templates: <theme>/d2g/bookingform-extensions/...
                    // long generic: the same fields as the long generic e-mail advice form
                    $intake_template = ( 'medofenic_advice' === $d2gc_form_type ) ? 'generic-long-form-extension.php' : 'standard-derma-form-extension.php';
                    include d2gc_locate_template( 'bookingform-extensions/' . $intake_template );
                }
                ?>
                <input type="hidden" id="intake_type" value="<?php echo esc_attr( $d2gc_form_type ); ?>">
                <div class="card mt-5 mb-5">
                    <div class="card-body">
                        <legend class="fs-5 mb-3">
                            <strong><?php echo esc_html__('Your consultation', 'doctor2go-connect')?></strong>
                        </legend>
                        <p>
                            <?php
                            echo esc_html__( 'You will receive a confirmation email with further details.', 'doctor2go-connect' );
                            ?>
                        </p>
                        <p class="mb-3 border-top border-bottom py-3 d-flex h4 align-items-center justify-content-between">
                            <span class="me-3"><strong><?php echo esc_html__( 'Video consult', 'doctor2go-connect' ); ?></strong></span>
                            <span class="price_wrapper">
                                <span id="pay_price2"></span>
                            </span>
                        </p>
                        <p class="text-muted mt-3"><?php echo esc_html__( '* These are mandatory fields', 'doctor2go-connect' ); ?></p>
                        <div class="simple_hide">
                            <input readonly type="text" id="wp_doc_id" class="form-control mb-2" value="<?php echo esc_attr( $post_id ); ?>">
                            <input readonly type="text" id="location_id" class="form-control mb-2" value="">
                            <input readonly type="text" id="start_str" class="form-control mb-2">
                            <input readonly type="text" id="end_str" class="form-control mb-2">
                            <input readonly type="text" id="hourly_price" class="form-control mb-2" value="">
                            <input readonly type="text" id="vat" class="form-control mb-2" value="">
                            <input readonly type="text" id="currency" class="form-control mb-2" value="">
                        </div>
                        <?php if ( get_option( 'd2gc_recaptcha_site_key' ) ) { ?>
                            <div class="g-recaptcha my-3" data-sitekey="<?php echo esc_attr( $site_key ); ?>"></div>
                            <div id="captcha_calendar"></div>
                        <?php } ?>
                        <?php wp_nonce_field( 'booking' ); ?>
                        <div class="mb-3">
                            <?php d2gc_confirmation_checkboxes( '_vc' ); ?>
                        </div>
                        <input name='user[tel_number]' id="tel_number" type="checkbox" value="1" tabindex="-1" style="display:none" autocomplete="false"/>
                        <div class="mt-3">
                            <input id="submit_booking" type="submit" class="btn btn-primary" value="<?php esc_html_e( 'submit', 'doctor2go-connect' ); ?>">
                            <div id="loader_booking" class="spinner-border text-primary ms-2" role="status" style="display:none;">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
	</div>
<?php }

/**
 * Consent box of the register page, the consult forms and the lead form: accept the terms & conditions, privacy rules
 * and disclaimer (checkbox meta[conf_terms], id conf_all + $form).
 *
 * @param string $form       suffix of the ids, e.g. _vc, so several boxes can be on one page
 * @param bool   $disclaimer also the disclaimer
 * @param bool   $newsletter the newsletter sign up (consult forms); off where the form has its own
 */
function d2gc_confirmation_checkboxes( $form = '', $disclaimer = true, $newsletter = true ) {
	$currLang      = explode( '_', get_locale() )[0];
	$d2gAdmin      = new D2GC_Doctor_Profile();
	$pageDataPriv  = $d2gAdmin::d2gc_page_url( $currLang, 'privacy_policy', true );
	$pageDataTerms = $d2gAdmin::d2gc_page_url( $currLang, 'terms_and_conditions', true );
	$pageDataDiscl = $d2gAdmin::d2gc_page_url( $currLang, 'disclaimer', true );

	// a legal page that is not published (e.g. still the draft from the activation) has no URL: its name without a link
	$not_published = array();
	$legal_link    = function ( $page_data, $label ) use ( &$not_published ) {
		if ( empty( $page_data['url'] ) ) {
			$not_published[] = $label;
			return esc_html( $label );
		}
		return '<a target="_blank" href="' . esc_url( $page_data['url'] ) . '">' . esc_html( $label ) . '</a>';
	};
	$terms_link = $legal_link( $pageDataTerms, __( 'terms & conditions', 'doctor2go-connect' ) );
	$priv_link  = $legal_link( $pageDataPriv, __( 'privacy rules', 'doctor2go-connect' ) );
	$discl_link = $disclaimer === true ? $legal_link( $pageDataDiscl, __( 'disclaimer', 'doctor2go-connect' ) ) : '';
	?>
	<div id="conf_boxes">
		<p>
			<label for="conf_all<?php echo esc_attr( $form ); ?>"><input id="conf_all<?php echo esc_attr( $form ); ?>" name="meta[conf_terms]" type="checkbox" value="yes"> <?php echo esc_html__( 'I accept the:', 'doctor2go-connect' ); ?></label>&nbsp;
			<?php echo wp_kses_post( $terms_link ); ?>, 
            <?php echo wp_kses_post( $priv_link ); ?>  
            <?php if ( $disclaimer === true ) {?>
			<?php echo esc_html__( 'and', 'doctor2go-connect' ); ?> <?php echo wp_kses_post( $discl_link ); ?>
		    <?php } ?>

		</p>
		<?php // only for people who can publish the pages, never for visitors ?>
		<?php if ( $not_published && current_user_can( 'edit_pages' ) ) { ?>
			<p class="alert alert-warning small">
				<?php
				/* translators: %s: names of pages, e.g. "terms & conditions, disclaimer" */
				echo esc_html( sprintf( __( 'Not published yet: %s. Publish these pages before you go online.', 'doctor2go-connect' ), implode( ', ', $not_published ) ) );
				?>
			</p>
		<?php } ?>
		<?php // newsletter sign up only on the consult forms (video, walk-in, e-mail advice), not on the registration form ?>
		<?php if ( $newsletter && '' !== $form && d2gc_newsletter_enabled() ) { ?>
		<p class="d2gc-newsletter-signup">
			<label for="newsletter<?php echo esc_attr( $form ); ?>"><input id="newsletter<?php echo esc_attr( $form ); ?>" name="newsletter" type="checkbox" value="1"> <?php echo esc_html__( 'I want to sign up for the newsletter', 'doctor2go-connect' ); ?></label>
		</p>
		<?php } ?>
	</div>
	<?php
}

/**
 * Whether the consult forms show the newsletter sign up: the setting is on and the Newsletter plugin is active.
 *
 * @return bool
 */
function d2gc_newsletter_enabled() {
	return get_option( 'd2gc_newsletter_signup' ) == 1 && class_exists( 'TNP' );
}

/**
 * Signs a visitor up for the newsletter (Newsletter plugin) when the newsletter checkbox of a form was ticked.
 * A failed sign up never stops the consult request, it is only logged with debug logging on.
 * The Newsletter plugin's own settings decide about double opt-in and the welcome / confirmation e-mail.
 *
 * @param bool   $wanted the newsletter checkbox was ticked (read by the form handler after its nonce check)
 * @param string $email
 * @param string $first_name
 * @param string $last_name
 * @return bool true when the visitor was signed up
 */
function d2gc_newsletter_subscribe( $wanted, $email, $first_name = '', $last_name = '' ) {
	if ( ! $wanted || ! d2gc_newsletter_enabled() || ! is_email( $email ) ) {
		return false;
	}

	$result = TNP::subscribe(
		array(
			'email'       => $email,
			'name'        => $first_name,
			'surname'     => $last_name,
			'send_emails' => true,
		)
	);

	if ( is_wp_error( $result ) ) {
		d2gc_log( 'D2GC newsletter sign up failed: ' . $result->get_error_message() );
		return false;
	}
	return true;
}

// this creates the back to overview button for on the doctor detail pages
function d2gc_show_back_btn() {
	$currLang   = explode( '_', get_locale() )[0];
	$d2gAdmin   = new D2GC_Doctor_Profile();
	$doctorsURL = $d2gAdmin::d2gc_page_url( $currLang, 'doctors', false );
	?>
	<div class="btn_wrapper text-center my-5">
		<a id="backLink" class="btn btn-secondary wp-block-button__link" href="<?php echo esc_url( $doctorsURL ); ?>"><?php echo esc_html__( 'back to overview', 'doctor2go-connect' ); ?></a>
	</div>
	
	<?php
}

/**
 * @param $objects
 * @return array from taxonmy objects in only key value pairs
 */
function d2gc_prepMyArray( $objects ) {
	$prepArray = array();
	foreach ( $objects as $object ) {
		$prepArray[ $object->slug ] = $object->name;
	}
	return $prepArray;
}

// this will create the walkin form
/**
 * Walk-in consult form.
 *
 * @param string $context 'tab' when shown inside the consultancy tabs (v3), anything else (default) when it is
 *                        opened in a popup via the walk-in button (v2), then it is hidden on the page.
 */
function d2gc_show_walkin_form( $context = '' ) {
	global $d2gc_profile_data;
    $doctor_name = $d2gc_profile_data->doctor->post_title;
	$currLang  = explode( '_', get_locale() )[0];
	// countries
	$argsCountry    = array(
		'taxonomy'   => d2gc_name( 'country_origin' ), // empty string(''), false, 0 don't work, and return empty array
		'orderby'    => 'name',
		'order'      => 'ASC',
		'hide_empty' => false,
	);
	$allCountries = get_terms( $argsCountry );
	$allCountriesArray = ( $allCountries !== false ) ? d2gc_prepMyArray( $allCountries ) : '';

	$site_key = get_option( 'd2gc_recaptcha_site_key' );
    $user_email = '';
	if ( is_user_logged_in() ) {
		$currUser   = wp_get_current_user();
        $user_email = $currUser->data->user_email;
		$currUserID = $currUser->ID;
		$userMeta   = get_user_meta( $currUserID );
	} else {
		$detail_link    = get_the_permalink();
		$d2gAdmin       = new D2GC_Doctor_Profile();
		$currLang       = explode( '_', get_locale() )[0];
		$pageLogin      = $d2gAdmin::d2gc_page_url( $currLang, 'login', true );
		$pageRegis      = $d2gAdmin::d2gc_page_url( $currLang, 'patient_registration', true );
		$action_buttons = array(
			'link_login' => $pageLogin['url'] . '?redirect_to=' . urlencode( $detail_link . '?open=walk_in_link' ),
			'link_regis' => $pageRegis['url'] . '?redirect_to=' . urlencode( $detail_link . '?open=walk_in_link' ),
		);
	}

	?>
    <form id="walkin_form" class="<?php echo ( 'tab' === $context ) ? '' : 'simple_hide'; ?>" method="post" action="" enctype="multipart/form-data">
        <?php wp_nonce_field( 'd2gc_walkin', 'd2gc_walkin_nonce', false ); ?>
        <div id="inloop" class="walkin_form_wrapper card">
            <div class="card-body">
                <h3 class="section_title"><?php echo esc_html__( 'Walk-in consultation', 'doctor2go-connect' ); ?></h3>
                <div class="alert alert-info info_notes mb-3">
                <?php
                echo esc_html__(
                    'This doctor is currently available for an immediate walk-in consultation. Complete the form and click “Pay and Continue” to proceed.','doctor2go-connect')?>
                </div>
                
                <div class="error simple_hide alert alert-danger" id="walkin_error"></div>
                <?php wp_nonce_field( 'walkin_form_action', 'walkin_form_nonce' ); ?>
                <input type="hidden" name="wp_doc_id" value="<?php echo esc_attr( $d2gc_profile_data->doctor_profile_ID ); ?>"> 
                <div class="row mb-3">
                    <div class="col-sm-4">
                        <div>
                            <label class="form-label" for="client_name"><?php echo esc_html__( 'Patient name', 'doctor2go-connect' ); ?> *</label>
                            <input class="required_walk form-control" type="text" value="<?php echo esc_attr( ( $userMeta['first_name'][0] ?? '' ) . ' ' . ( $userMeta['last_name'][0] ?? '' ) ); ?>" name="client_name" id="client_name">
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div>
                            <label class="form-label" for="client_email"><?php echo esc_html__( 'Patient email', 'doctor2go-connect' ); ?> *</label>
                            <input class="required_walk form-control" type="text" value="<?php echo esc_attr( $user_email ); ?>" name="client_email" id="client_email">
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div>
                            <label class="form-label" for="optie_telefoonnummer"><?php echo esc_html__( 'Patient phone', 'doctor2go-connect' ); ?></label>
                            <input class="form-control" type="text" value="<?php echo esc_attr( ( $userMeta[ d2gc_name( 'p_tel' ) ][0] ?? '' ) ); ?>" name="optie_telefoonnummer" id="optie_telefoonnummer">
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-sm-4">
                        <div>
                            <label class="form-label" for="optie_geboortedatum"><?php echo esc_html__( 'Date of Birth: day/month/year  ', 'doctor2go-connect' ); ?> *</label>
                            <input class="required_walk form-control" type="date"  name="optie_geboortedatum" id="optie_geboortedatum"  value="<?php echo esc_attr( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $userMeta[ d2gc_name( 'p_bday' ) ][0] ?? '' ) ) ? $userMeta[ d2gc_name( 'p_bday' ) ][0] : '' ); // a full date only: accounts store month/year ?>">
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div>
                            <label class="form-label" for="optie_aanhef"><?php echo esc_html__( 'Gender', 'doctor2go-connect' ); ?></label>
                            <select name="optie_aanhef" class="form-select" id="optie_aanhef">
                                <option <?php echo ( '0' == ( $userMeta[ d2gc_name( 'p_gender' ) ][0] ?? '' ) ) ? 'selected' : ''; ?> value="0"><?php echo esc_html__( 'make a choice', 'doctor2go-connect' ); ?></option>
                                <option <?php echo ( 'male' == ( $userMeta[ d2gc_name( 'p_gender' ) ][0] ?? '' ) ) ? 'selected' : ''; ?> value="male"><?php echo esc_html__( 'male', 'doctor2go-connect' ); ?></option>
                                <option <?php echo ( 'female' == ( $userMeta[ d2gc_name( 'p_gender' ) ][0] ?? '' ) ) ? 'selected' : ''; ?> value="female"><?php echo esc_html__( 'female', 'doctor2go-connect' ); ?></option>
                                <option <?php echo ( 'other' == ( $userMeta[ d2gc_name( 'p_gender' ) ][0] ?? '' ) ) ? 'selected' : ''; ?> value="other"><?php echo esc_html__( 'other', 'doctor2go-connect' ); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div>
                            <label class="form-label"><?php echo esc_html__( 'Country', 'doctor2go-connect' ); ?></label>
                            <select name="optie_land">
                                <option value="0"><?php echo esc_html__( 'Country', 'doctor2go-connect' ); ?></option>
                                <?php
                                foreach ( $allCountriesArray as $slug => $name ) {
                                    $selected = '';
                                    if ( isset( $countriesArray[ $slug ] ) ) {
                                        $selected = 'selected';
                                    }
                                    ?>
                                    <option <?php echo esc_html( $selected ); ?> value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></option>
                                    <?php
                                }
                                ?>
                            </select>
                        </div>
                    </div>  
                </div>
                <div class="mb-3">
                    <label for="optie_reason" class="form-label"><?php echo esc_html__( 'Reason for consult', 'doctor2go-connect' ); ?>*</label>
                    <textarea class="required_walk form-control w-100" name="optie_reason" rows="3" id="optie_reason"></textarea>
                </div>
            </div>
        </div>
        <div class="card mt-5">
            <div class="card-body">

                <legend class="fs-5 mb-3">
                    <strong><?php echo esc_html__('Your consultation', 'doctor2go-connect')?></strong>
                </legend>
                <p>
                    <?php
                    /* translators: %s is the doctor's name. */
                    echo esc_html(
                        sprintf(
                            __( 'After your payment is confirmed, you’ll be placed in the waiting room. If others are ahead of you, a short wait may apply.', 'doctor2go-connect' ),
                            $doctor_name
                        )
                    );
                    ?>
                </p>
                <p class="mb-3 border-top border-bottom py-3 d-flex h4 align-items-center justify-content-between">
                    <span class="me-3"><strong><?php echo esc_html__( 'Walk-in consult', 'doctor2go-connect' ); ?></strong></span>
                    <span class="price_wrapper">
                        <strong><?php echo esc_html( d2gc_format_money( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_price' ) ][0] ?? '' ), ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_currency' ) ][0] ?? '' ) ) ); ?></strong>                    
                    </span>
                </p>


                <div class="mb-3">
                    <?php d2gc_confirmation_checkboxes( '_wf' ); ?>
                    <!-- reCAPTCHA Widget -->
                    <?php if ( get_option( 'd2gc_recaptcha_site_key' ) ) { ?>
                        <div class="g-recaptcha mb-s" data-sitekey="<?php echo esc_attr( $site_key ); ?>"></div>
                        <div id="captcha_walkin"></div>
                    <?php } ?>
                </div>
                <p class="mb-3"><button class="btn btn-primary wp-block-button__link request_walkin button" tabindex="6" id="save"><?php esc_html_e( 'pay and continue', 'doctor2go-connect' ); ?></button></p>

                <p><?php echo esc_html__( '* required fields.', 'doctor2go-connect' ); ?></p>
            </div>
        </div>
    </form>
<?php }


// this will create the walkin form
function d2gc_show_written_con_form() {
	global $d2gc_profile_data, $d2gc_advice_type;

	if ( get_option( 'd2gc_use_imgix' ) == 1 ) {
		$doc_pic = $d2gc_profile_data->feat_pic_full . '&w=120&h=120&fit=crop&crop=faces&auto=format,compress';
	} else {
		$doc_pic = $d2gc_profile_data->feat_pic_square;
	}

	$d2gc_advice_type = $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_type' ) ][0] ?? '';

	$site_key = get_option( 'd2gc_recaptcha_site_key' );
	if ( is_user_logged_in() ) {
		$currUser   = wp_get_current_user();
		$currUserID = $currUser->ID;
		$userMeta   = get_user_meta( $currUserID );
	} else {
		$detail_link    = get_the_permalink();
		$d2gAdmin       = new D2GC_Doctor_Profile();
		$currLang       = explode( '_', get_locale() )[0];
		$pageLogin      = $d2gAdmin::d2gc_page_url( $currLang, 'login', true );
		$pageRegis      = $d2gAdmin::d2gc_page_url( $currLang, 'patient_registration', true );
		$action_buttons = array(
			'link_login' => $pageLogin['url'] . '?redirect_to=' . urlencode( $detail_link . '?open=written_con_link' ),
			'link_regis' => $pageRegis['url'] . '?redirect_to=' . urlencode( $detail_link . '?open=written_con_link' ),
		);
	}



	// e-mail advice form per "E-mail consult questionnaire" of the doctor (written_con_type)
	if ( 'medofenic_advice' === $d2gc_advice_type ) {
		$template_path = d2gc_locate_template( 'email-advice/generic-medofenic-email-form.php' );
	} elseif ( 'short' === $d2gc_advice_type ) {
		$template_path = d2gc_locate_template( 'email-advice/generic-short-email-form.php' );
	} else {
		$template_path = d2gc_locate_template( 'email-advice/standard-derma-email-adv-form.php' );
	}


    if ( file_exists( $template_path ) ) {
        include $template_path;
    } else {
        echo "Error: Template file not found.";
    }
}



function d2gc_show_consultancy_tabs($post = '', $stand_alone = false){ 
	if ( $post == '' ) {
		global $d2gc_profile_data;
	} else {
		global $d2gc_profile_data;
		d2gc_set_profile_data( new D2GC_Profile_Data( $post, true ) );
	}
	$post_ID		 = $d2gc_profile_data->doctor_profile_ID;
	?>
	<ul class="nav nav-tabs mb-3" id="myTab" role="tablist">
		<?php if ( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_price' ) ][0] ?? '' ) != '' ) {?>
			<li class="nav-item" role="presentation">
				<button class="nav-link active h-100" id="email-tab" data-bs-toggle="tab" data-bs-target="#email-tab-pane" type="button" role="tab" aria-controls="email-tab-pane" aria-selected="true">
                    <span class="icon <?php echo esc_attr( d2gc_consult_icon( 'email' ) ); ?> font-medium"></span>
                    <span class="not_mobile me-2"><?php echo esc_html( d2gc_consult_name( 'email' ) ); ?></span>
					<strong><?php echo esc_html( d2gc_format_money( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_price' ) ][0] ?? '' ), ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_currency' ) ][0] ?? '' ) ) ); ?></strong>
				</button>
			</li>
		<?php } ?>
		<li class="nav-item calendar_button simple_hide" role="presentation">
			<button class="nav-link h-100" id="calendar-tab" data-bs-toggle="tab" data-bs-target="#calendar-tab-pane" type="button" role="tab" aria-controls="calendar-tab-pane" aria-selected="false">
                <span class="icon <?php echo esc_attr( d2gc_consult_icon( 'appointment' ) ); ?> font-medium"></span>
				<?php // name, price and the second line in one block next to the icon: the second line starts under the name ?>
				<span class="d-inline-block align-top text-start">
					<span class="not_mobile me-2"><?php echo esc_html( d2gc_consult_name( 'appointment' ) ); ?></span>
					<strong class="fillup_<?php echo esc_attr( $post_ID ); ?>"><?php echo  wp_kses_post(( $d2gc_profile_data->doctor_meta[ d2gc_name( 'tariffs_text' ) ][0] ?? '' )) ; ?></strong>
					<?php $d2gc_consult_kinds = d2gc_consult_kinds_text( $d2gc_profile_data->doctor_meta ); ?>
					<?php if ( '' !== $d2gc_consult_kinds ) { ?>
						<span class="d2gc-consult-kinds not_mobile small d-block">(<?php echo esc_html( $d2gc_consult_kinds ); ?>)</span>
					<?php } ?>
				</span>
			</button>
		</li>
		<?php if ( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_price' ) ][0] ?? '' ) != '' ) { ?>
			<li class="nav-item  walk_in_button simple_hide" role="presentation">
				<button class="nav-link h-100" id="walkin-tab" data-bs-toggle="tab" data-bs-target="#walkin-tab-pane" type="button" role="tab" aria-controls="walkin-tab-pane" aria-selected="false">
                    <span class="icon <?php echo esc_attr( d2gc_consult_icon( 'walkin' ) ); ?> font-medium"></span>
                    <span class="not_mobile me-2"><?php echo esc_html( d2gc_consult_name( 'walkin' ) ); ?></span>
					<strong><?php echo esc_html( d2gc_format_money( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_price' ) ][0] ?? '' ), ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_currency' ) ][0] ?? '' ) ) ); ?></strong>
				</button>
			</li>
		<?php } ?>
	</ul>

	<div class="tab-content mb-5" id="myTabContent">
		<?php if ( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_price' ) ][0] ?? '' ) != '' ) {?>
			<div class="tab-pane fade show active" id="email-tab-pane" role="tabpanel" aria-labelledby="email-tab" tabindex="0">
				<?php $vacation_notice = d2gc_get_vacation_notice_html( $post_ID ); ?>
				<?php if ( $vacation_notice ) { ?>
					<?php // no e-mail advice during a vacation period, the notice explains why and from when it is available again ?>
					<?php echo wp_kses( $vacation_notice, d2gc_allowed_form_html() ); ?>
				<?php } else { ?>
                <div class="card alert alert-info mb-5" role="alert">
                    <h3 class="mb-0"><?php echo esc_html__( 'Request e-mail advice from:', 'doctor2go-connect' ); ?> <?php the_title(); ?></h3>
                </div>
				<?php do_action( 'd2gc_doctor_written_con_form' ); ?>
				<?php } ?>
			</div>
		<?php } ?>
		<div class="tab-pane fade" id="calendar-tab-pane" role="tabpanel" aria-labelledby="calendar-tab" tabindex="0">
            <div class="card alert alert-info mb-5" role="alert">
                <h3 class="mb-0"><?php echo esc_html__( 'Make an appointment for a video call with:', 'doctor2go-connect' ); ?> <?php the_title(); ?></h3>
            </div>
			<?php if($stand_alone === true){
				d2gc_show_booking_calendar( $post, true, true );
			} else {
				do_action( 'd2gc_booking_calendar' );
			} ?>
		</div>
		<?php if ( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_price' ) ][0] ?? '' ) != '' ) {?>
			<div class="tab-pane fade" id="walkin-tab-pane" role="tabpanel" aria-labelledby="walkin-tab" tabindex="0">
                <div class="card alert alert-info mb-5" role="alert">
                    <h3 class="mb-0"><?php echo esc_html__( 'You are lucky the doctor is now available for a walk-in consultation:', 'doctor2go-connect' ); ?> <?php the_title(); ?></h3>
                </div>
				<?php do_action( 'd2gc_doctor_walkin_form', 'tab' );?>
			</div>
		<?php } ?>
	</div>
<?php }


// this will create the buttons on the doctor detail page and hide them when they are not needed
function d2gc_show_consult_buttons( $template = '', $size = '' ) {
	global $d2gc_profile_data;
	$detail_link    = get_the_permalink();
	$post_id        = get_the_ID();
	$d2gAdmin       = new D2GC_Doctor_Profile();
	$currLang       = explode( '_', get_locale() )[0];
	$pageLogin      = $d2gAdmin::d2gc_page_url( $currLang, 'login', true );
	$pageRegis      = $d2gAdmin::d2gc_page_url( $currLang, 'patient_registration', true );
	$holiday        = false;

	// e-mail advice is not offered during a vacation period (set in the "Extended absence settings" of the profile editor)
	if ( d2gc_get_active_vacation( $d2gc_profile_data->doctor_profile_ID ) ) {
		$holiday = true;
	}

	$consult_buttons = array(
		
		'walk_in'      => array(
			'image'       => ( $size == 'small' ) ? 'walk-in-small.png' : 'walk-in.png',
			'name'        => d2gc_consult_name( 'walkin' ),
			'show'        => ( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_price' ) ][0] ?? '' ) != '' ) ? true : false,
			'li_class'    => 'simple_hide',
			'a_class'     => ( $template == 'detail' ) ? 'd2g-modal-trigger variant' : 'variant',
			'a_class_out' => 'd2g-modal-trigger',
			'link'        => ( $template == 'detail' ) ? '#walkin_form' : $detail_link . '?open=walk_in_link',
			'price'       => ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_price' ) ][0] ?? '' ),
			'currency'    => ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'walk_in_currency' ) ][0] ?? '' ),
			'link_login'  => $pageLogin['url'] . '?redirect_to=' . urlencode( $detail_link . '?open=walk_in_link' ),
			'link_regis'  => $pageRegis['url'] . '?redirect_to=' . urlencode( $detail_link . '?open=walk_in_link' ),
			'price_class' => '',
		),
		'written_con'  => array(
			'image'       => ( $size == 'small' ) ? 'written-consult-small.png' : 'written-consult.png',
			'name'        => d2gc_consult_name( 'email' ),
			'show'        => ( ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_price' ) ][0] ?? '' ) != '' && $holiday == false ) ? true : false,
			'li_class'    => '',
			'a_class'     => ( $template == 'detail' ) ? 'd2g-modal-trigger' : '',
			'a_class_out' => 'd2g-modal-trigger',
			'link'        => ( $template == 'detail' ) ? '#written_consult' : $detail_link . '?open=written_con_link',
			'price'       => ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_price' ) ][0] ?? '' ),
			'currency'    => ( $d2gc_profile_data->doctor_meta[ d2gc_name( 'written_con_currency' ) ][0] ?? '' ),
			'link_login'  => $pageLogin['url'] . '?redirect_to=' . urlencode( $detail_link . '?open=written_con_link' ),
			'link_regis'  => $pageRegis['url'] . '?redirect_to=' . urlencode( $detail_link . '?open=written_con_link' ),
			'price_class' => '',
		),
		
		// video and physical consults are in the same calendar: one button ("Consult on appointment")
		'video_con'    => array(
			'image'       => ( $size == 'small' ) ? 'video-consult-small.png' : 'video-consult.png',
			'name'        => d2gc_consult_name( 'appointment' ),
			'show'        => true,
			'li_class'    => 'simple_hide booking_con',
			'a_class'     => ( $template == 'detail' ) ? 'scroll_to variant' : 'variant',
			'a_class_out' => 'scroll_to variant',
			'link'        => ( $template == 'detail' ) ? '#calendar_wrapper' : $detail_link . '#calendar_wrapper',
			'price'       => '0',
			'currency'    => '',
			'link_login'  => $pageLogin['url'] . '?redirect_to=' . urlencode( $detail_link . '?scroll_to=calendar_wrapper' ),
			'link_regis'  => $pageRegis['url'] . '?redirect_to=' . urlencode( $detail_link . '?scroll_to=calendar_wrapper' ),
			'price_class' => 'fillup',
		),

	);
	?>
	
	<ul class="consult_buttons d-flex list-unstyled">
		<?php
		foreach ( $consult_buttons as $id => $button ) {
			if ( ( ! is_user_logged_in() ) && $id != 'walk_in' && $id != 'show_doc' && $id != 'written_con' && $id != 'video_con' ) {
				$myLink = '#' . $id . '_message_' . $post_id;
			} else {
				$myLink = $button['link'];
			}
			?>
			<?php if ( $button['show'] == true ) { ?> 
				<li id="<?php echo esc_attr( $id ); ?>_button" class="<?php echo esc_attr( $id ); ?>_button <?php echo esc_attr( $button['li_class'] ); ?>">
					<a id="<?php echo esc_attr( $id . '_link' ); ?>" class="<?php echo esc_attr( $id . '_link' ); ?> btn btn-primary button <?php echo ( is_user_logged_in() ) ? esc_attr( $button['a_class'] ) : esc_attr( $button['a_class_out'] ); ?>" href="<?php echo esc_url( $myLink ); ?>">
						<div class="image"><img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . 'images/' . $button['image'] ); ?>"></div>
						<div class="name"><?php echo esc_html( $button['name'] ); ?></div>
						<div class="price <?php echo esc_attr( $button['price_class'] . '_' . get_the_ID() ); ?>" id="price_<?php echo esc_attr( $id ); ?>"><?php echo esc_html( d2gc_format_money( $button['price'], $button['currency'] ) ); ?></div>
					</a>
				</li>
			<?php } ?>
		<?php } ?>
	</ul>
	<div class="consult_buttons info_btn_wrapper">
		<a href="#info_content" class="d2g-modal-trigger link">
			<span class="d2cif-Info-line icon"></span>
			<span class="link_name"><?php echo esc_html__( 'More info about the consultation types', 'doctor2go-connect' ); ?></span>
		</a>
	</div>
	<?php foreach ( $consult_buttons as $id => $button ) { ?>
		<?php if ( $id != 'show_doc' && $id != 'walk_in' ) { ?>
			<div class="simple_hide" id="<?php echo esc_attr( $id . '_message_' . $post_id ); ?>" style="max-width:400px;">
				<h3 class="mb-m error center"><?php echo esc_html__( 'To start your chosen consult, you first need to log in or register an account.', 'doctor2go-connect' ); ?></h3>
				<div class="btn_wrapper center">
					<a class="btn btn-default button" href="<?php echo esc_url( $button['link_login'] ); ?>"><?php echo esc_html__( 'login', 'doctor2go-connect' ); ?></a>&nbsp;&nbsp;&nbsp;
					<a class="btn btn-default button" href="<?php echo esc_url( $button['link_regis'] ); ?>"><?php echo esc_html__( 'register', 'doctor2go-connect' ); ?></a>
				</div>
			</div>
		<?php } ?>
		<?php
	}
}


/**
 * @param string $client_ref reference from the confirmation box after a booking: the buttons and the payment return link
 *                           then carry the reference instead of the token (the token stays on the server)
 */
function d2gc_single_appointment($appointment, $docObj, $client_token, $timezone, $currLang, $d2gAdmin, $show_intake, $doc_email = '', $client_ref = ''){
	// how the buttons prove whose appointment it is (see D2GC_Booking_User::d2gc_get_request_client_tokens())
	$credentialAttr = '' !== $client_ref
		? ' data-client-ref="' . esc_attr( $client_ref ) . '"'
		: ' data-client-token="' . esc_attr( $client_token ) . '"';
	$credentialArg  = '' !== $client_ref ? '&ref=' . rawurlencode( $client_ref ) : '&client_token=' . $client_token;

	// doctor image
	if(get_option('d2gc_use_imgix') == 1){
		$feat_pic = wp_get_attachment_image_src( get_post_thumbnail_id( $docObj->ID ), 'full' )[0].'&w=200&h=200&fit=crop&crop=faces';
	} else {
		$feat_pic = wp_get_attachment_image_src( get_post_thumbnail_id( $docObj->ID ), 'thumbnail' )[0];
	}
	
	if ( $feat_pic == '' ) {
		if ( get_option( 'd2gc_placeholder' ) != '' ) {
			$feat_pic = wp_get_attachment_image_src( get_option( 'd2gc_placeholder' ), 'thumbnail' )[0];
		} else {
			$feat_pic = plugin_dir_url( __FILE__ ) . 'images/doctor-placeholder.jpg';

		}
	}
	// doctor specialties
	$specialties   = get_the_terms( $docObj->ID, 'specialty' );
	$specialty_str = '';
	if ( $specialties !== false ) {
		foreach ( $specialties as $specialty ) {
			$specialty_str .= '<span>' . $specialty->name . '</span>';
		}
	}

	// appointment date
	$date     = new DateTime( $appointment->date );
	$date_now = new DateTime();
	// Calculate difference in seconds
	$diffInSeconds = $date->getTimestamp() - $date_now->getTimestamp();

	$date->setTimezone( new DateTimeZone( $timezone ) );

	// create the links
	$delBtn             = '';
	$payment_link		= '';
	$payment_info		= '';
	$pageAppConf 		= $d2gAdmin::d2gc_page_url( $currLang, 'appointment_confirmation', false );
	$termsPageURL 		= $d2gAdmin::d2gc_page_url( $currLang, 'd2g_policies', false );
	$termsLink			= '<a href=\"'.$termsPageURL.'\">'. esc_html__( 'View terms & conditions.', 'doctor2go-connect' ) . '</a>';
	$consultLink 		= '<a class="button btn-primary btn invert mb-2 w-100" target="_blank" href="' . get_option( 'd2gc_waiting_room_url' ) . 'wachtkamer/' . $appointment->token . '?locale=' . explode( '_', get_locale() )[0] . '">' . esc_html__( 'go to consultation', 'doctor2go-connect' ) . '</a>';
	$contactBtn      	= '<a class="prep_cancellation_email contact_link w-100 d2g-modal-trigger" href="#cancellation_form_wrapper" data-app-id="'.esc_attr( $appointment->_id ).'"' . $credentialAttr . ' data-app-date="'.$date->format("d/m/Y").' '. esc_html__(' at ', 'doctor2go-connect').' ' .$date->format("H:i").'  ('.$timezone.')" data-app-link="'.get_option('d2gc_waiting_room_url').'admin/appointments/'.$appointment->_id.'" data-doc-email="'.$doc_email.'" data-doc-name="'.$docObj->post_title.'"><span class="d2cif-mail icon"></span> '. esc_html__('contact doctor', 'doctor2go-connect').'</a>';
	
	if ( $diffInSeconds <= 0 || $diffInSeconds > 86400 ) {
		$delBtn 		= '<a class="del_app button btn-danger btn w-100 mb-2" href="#" data-app-id="' . esc_attr( $appointment->_id ) . '"' . $credentialAttr . '><span class=" icon-cancel-circled"></span> ' . esc_html__( 'cancel appointment', 'doctor2go-connect' ) . '<span class="btn-spinner spinner-border spinner-border-sm ms-2" role="status" aria-hidden="true"></span></a>';
	} else {
		$delBtn 		= '<div class="icon-info-outline alert alert-danger w-100 mb-2 p-btn text-center" 
		data-bs-toggle="tooltip" 
		data-bs-custom-class="custom-tooltip" 
		data-bs-placement="top" 
		data-bs-title="' . esc_attr__( 'Cancellations are generally permitted up to 24 hours before the scheduled appointment. Please review our cancellation and refund policy on the Terms and Conditions page.
		If the cancellation option is no longer available, you may still contact the doctor using the Contact Doctor button.', 'doctor2go-connect' ) . '">
		' . esc_html__( 'cancellation deactivated', 'doctor2go-connect' ) . '<br>' .$termsLink . '</div>';
	}

	if ( $appointment->payment_has_paid == true ) {
		$payment_info 	= '<div class="alert alert-success m-3 mb-0 icon-info-outline"><strong>' . esc_html__( 'Your appointment has been paid.', 'doctor2go-connect' ) . '</strong></div>';
		$delBtn 		= '<div class="icon-info-outline alert alert-danger w-100 mb-2 p-btn text-center" 
		data-bs-toggle="tooltip" 
		data-bs-custom-class="custom-tooltip" 
		data-bs-placement="top" 
		data-bs-title="' . esc_attr__( 'Your appointment has already been paid for; therefore, the cancellation option has been deactivated. Please refer to our Terms and Conditions page for details.
		If cancellation is deactivated, you can still contact the doctor using the Contact Doctor button to request a cancellation and refund.', 'doctor2go-connect' ) . '">
		' . esc_html__( 'cancellation deactivated', 'doctor2go-connect' ) . '<br>' . $termsLink . '</div>';
	} else {
		
		$redirectURL 	= '&redirect_url=' . urlencode( $pageAppConf . '?app=' . $appointment->_id . $credentialArg ) ;
		$payment_info 	= '<p class="payment_needed alert alert-info m-3 mb-0 icon-info-outline" data-bs-toggle="tooltip" data-bs-custom-class="custom-tooltip" data-bs-placement="top" data-bs-title="' . esc_attr__( 'Payment may be made in advance or upon arrival at your appointment. Please note that appointments paid upfront cannot be cancelled.', 'doctor2go-connect' ) . '"><strong>' . esc_html__( 'A payment is required for this appointment.', 'doctor2go-connect' ) . '</strong></p>';
		$payment_link 	= '<a class="icon-cc-mastercard btn btn-secondary payment_btn w-100 mb-2" target="_blank" href="' . get_option( 'd2gc_waiting_room_url' ) . 'payment/' . $appointment->_id . '?locale=' . explode( '_', get_locale() )[0] . $redirectURL . '"> ' . esc_html__( 'pay now', 'doctor2go-connect' ) . '</a>';
	}

	// create the appointment rows and save in array to sort them later
	if ( $appointment->location_to_go != null ) {
		$structuredAppointments[ $appointment->date ] = '<div class="outer_app_wrapper card mb-5"><div id="app-' . $appointment->_id . '" class="app_row d-flex justify-content-between">
			<div class="feat_pic p-3"><img src="' . $feat_pic . '"></div>
			<div class="content_outer p-3">
				<div class="content">
					<p class="consult_type"><strong>' . esc_html__( 'Physical consultation', 'doctor2go-connect' ) . '</strong></p>
					<h3 class="mb-1"><span class="icon me-2 d2cif-calendar"></span> ' . $date->format( 'd/m/Y' ) . '<br><span class="icon me-2 d2cif-clock-time"></span> <span class="thin">' . $date->format( 'H:i' ) . ' (' . $timezone . ')</span></h3>
					<a href="' . get_the_permalink( $docObj->ID ) . '"><h4>' . $docObj->post_title . '</h4></a>
					<p class="address">' . $appointment->location_to_go->location_name . ': ' . $appointment->location_to_go->location_full_adress_url . '</p>
                    ' . $contactBtn . '
				</div> 
			</div>
			<div class="btn_wrap p-3 ms-auto">'. $payment_link . $delBtn . '</div>
			</div></div>';
	} else {
		$structuredAppointments[ $appointment->date ] = '<div class="outer_app_wrapper card mb-5">'.$payment_info.'<div id="app-' . $appointment->_id . '" class="app_row d-flex justify-content-between">
			<div class="feat_pic p-3"><img src="' . $feat_pic . '"></div>
			<div class="content_outer p-3">
				<div class="content">
					<p class="consult_type"><strong>' . esc_html__( 'Online consultation', 'doctor2go-connect' ) . '</strong></p>
					<h3 class="mb-1"><span class="icon me-2 d2cif-calendar"></span> ' . $date->format( 'd/m/Y' ) . '<br><span class="icon me-2 d2cif-clock-time"></span> <span class="thin">' . $date->format( 'H:i' ) . ' (' . $timezone . ')</span></h3>
					<a href="' . get_the_permalink( $docObj->ID ) . '"><h4>' . $docObj->post_title . '</h4></a>
                    ' . $contactBtn . '
				</div> 	
			</div>
			<div class="btn_wrap p-3 ms-auto">'. $payment_link  . $consultLink  . $delBtn . '</div>
			</div></div>';
	}

	return $structuredAppointments;

	
}



function d2gc_cancelation_request_form( $currUser, $user_meta ) {

    $first_name = isset( $user_meta['first_name'][0] ) && $user_meta['first_name'][0] !== '' ? $user_meta['first_name'][0] : '';
    $last_name  = isset( $user_meta['last_name'][0] ) && $user_meta['last_name'][0] !== '' ? $user_meta['last_name'][0] : '';
    $full_name  = trim( $first_name . ' ' . $last_name );
    $user_email = isset( $currUser->data->user_email ) && $currUser->data->user_email !== '' ? $currUser->data->user_email : '';

    ?>

<div id="cancellation_form_wrapper" class="simple_hide list_app walkin_form_wrapper mb-xl" style="max-width:500px">
	<div class="inner_wrapper">
		<h2 class="mb-3"><?php echo esc_html__( 'Contact:', 'doctor2go-connect' ); ?> <span id="doc_name_visible"></span></h2>
		<p class="alert alert-warning"><?php echo esc_html__( 'Please use this form only for appointment-related requests (for example, if your appointment has already been paid for but you wish to cancel or reschedule it).
		Kindly note that medical questions or requests for medical advice cannot be submitted through this form.', 'doctor2go-connect' ); ?></p>
		<div id="return1" class="simple_hide mb-m center"></div>
		<div id="return2" class="simple_hide mb-m center"></div>
		<form id="cancellation_form" method="post" action="">
			<div class="row mb-m">
				<div class="col-sm-6 mb-2">
					<div>
						<label for="client_name" class="form-label"><?php echo esc_html__( 'Patient name', 'doctor2go-connect' ); ?> *</label>
						<input class="form-control required" type="text" value="<?php echo esc_attr( $full_name ); ?>" name="client_name" id="client_name">
					</div>
				</div>
				<div class="col-sm-6 mb-2">
					<div>
						<label for="client_email" class="form-label"><?php echo esc_html__( 'Patient email', 'doctor2go-connect' ); ?> *</label>
						<input class="form-control required" type="email" value="<?php echo esc_attr( sanitize_email( $user_email ) ); ?>" name="client_email" id="client_email">
					</div>
				</div>
				<div class="col-sm-6 simple_hide">
					<div>
						<label for="doc_name" class="form-label"><?php echo esc_html__( 'Doctor name', 'doctor2go-connect' ); ?> *</label>
						<input readonly class="form-control required" type="text" value="" name="doc_name" id="doc_name">
					</div>
				</div>
				<div class="col-sm-6  simple_hide">
					<div>
						<label for="doc_email" class="form-label"><?php echo esc_html__( 'Doctor email', 'doctor2go-connect' ); ?> *</label>
						<input readonly class="form-control required" type="email" value="" name="doc_email" id="doc_email">
					</div>
				</div>
				<div class="col-sm-12 mb-2">
					<div>
						<label for="app_date" class="form-label"><?php echo esc_html__( 'Appointment date and time', 'doctor2go-connect' ); ?> *</label>
						<input readonly class="form-control required" type="text" value="" name="app_date" id="app_date">
					</div>
				</div>
				<div class="col-sm-12 simple_hide">
					<div>
						<label for="app_link" class="form-label"><?php echo esc_html__( 'Appointment link for doctor', 'doctor2go-connect' ); ?> *</label>
						<input readonly class="form-control required" type="text" value="" name="app_link" id="app_link">
					</div>
				</div>
			</div>
			<div class="row mb-3">
				<div class="col-sm-12">
					<div>
						<label for="comment" class="form-label"><?php echo esc_html__( 'Message', 'doctor2go-connect' ); ?></label>
						<textarea class="form-control" id="comment" name="comment"></textarea>
					</div>
				</div>
			</div>
			<button type="button" class="btn btn-primary wp-block-button__link request_cancellation button" id="request_cancellation">
				<?php esc_html_e( 'send', 'doctor2go-connect' ); ?>
				<span class="btn-spinner spinner-border spinner-border-sm ms-2" role="status" aria-hidden="true"></span>
			</button>
		</form>
	</div>
</div>
<?php
}




function d2gc_footer_html() {
	?>
	<div class="simple_hide" id="info_content" style="max-width: 800px;">
		<h2><?php echo esc_html__( 'Consultation types', 'doctor2go-connect' ); ?></h2>
		<?php $d2gc_info_text = d2gc_consult_info_text(); ?>
		<?php if ( '' !== $d2gc_info_text ) { ?>
		<div class="consult_info_wrapper consult_info_own">
			<?php echo wp_kses_post( wpautop( $d2gc_info_text ) ); ?>
		</div>
		<?php } else { ?>
		<div class="consult_info_wrapper">
			<div class="consult_info">
				<h3><?php echo esc_html__( 'Walk-in Consultation', 'doctor2go-connect' ); ?></h3>
				<p><?php echo d2gc_dermatology_texts() ? esc_html__( 'A walk-in consultation allows you to have a real-time video consultation with the doctor without a prior appointment. You will enter a virtual waiting room, and the dermatologist will attend to you as soon as possible.', 'doctor2go-connect' ) : esc_html__( 'A walk-in consultation allows you to have a real-time video consultation with the doctor without a prior appointment. You will enter a virtual waiting room, and the doctor will attend to you as soon as possible.', 'doctor2go-connect' ); ?></p>
			</div>
			<div class="consult_info">
				<h3><?php echo esc_html__( 'E-mail advice', 'doctor2go-connect' ); ?></h3>
				<p><?php echo d2gc_dermatology_texts() ? esc_html__( 'Email advice allows you to receive a professional assessment from a certified dermatologist via email within two working days. Based on your input or AI assessment, the doctor will provide their evaluation and recommendations in writing. Email advice is limited to written guidance. If your situation requires further treatment steps to be arranged, the doctor will recommend a video or walk-in consultation instead.', 'doctor2go-connect' ) : esc_html__( 'Email advice allows you to receive a professional assessment from a doctor via email within two working days. Based on your input or AI assessment, the doctor will provide their evaluation and recommendations in writing. Email advice is limited to written guidance. If your situation requires further treatment steps to be arranged, the doctor will recommend a video or walk-in consultation instead.', 'doctor2go-connect' ); ?></p>
			</div>
			<div class="consult_info">
				<h3><?php echo esc_html__( 'Physical Consultation', 'doctor2go-connect' ); ?></h3>
				<p><?php echo esc_html__( 'A physical consultation involves an in-person visit to the doctor\'s clinic or designated location. You will have the opportunity to discuss your skin concerns face-to-face and receive a thorough examination and treatment plan.', 'doctor2go-connect' ); ?></p>
			</div>
			<div class="consult_info">
				<h3><?php echo esc_html__( 'Video Consultation', 'doctor2go-connect' ); ?></h3>
				<p><?php echo esc_html__( 'A video consultation allows you to have a remote appointment with the doctor via a secure video platform, from the comfort of your own home. Because the consultation takes place in real time, the doctor can discuss your skin concern in more detail and arrange any further treatment steps directly during the appointment.', 'doctor2go-connect' ); ?></p>
			</div>
		</div>
		<?php } ?>
	</div>
    <div class="simple_hide" id="info_not_available" style="max-width: 500px;">
		<h3><?php echo esc_html__( 'We are very sorry!', 'doctor2go-connect' ); ?></h3>
        <p><strong><?php echo esc_html__( 'This consultation type is currently not available for this doctor.', 'doctor2go-connect' ); ?></strong></p>
	</div>
	<!-- Popup for all .d2g-modal-trigger links, the linked content is moved into .modal-body while open (see d2g-public.js) -->
	<div class="modal fade" id="d2gc_modal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
			<div class="modal-content">
				<div class="modal-header border-0 pb-0">
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo esc_attr__( 'Close', 'doctor2go-connect' ); ?>"></button>
				</div>
				<div class="modal-body pt-0"></div>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'd2gc_footer_html' );

/**
 * @param $type
 * @param $user_email
 * @param $user_name
 * @param $admin_email
 * @param string $code
 * @param string $link
 * @param array  $extraData
 * @return string
 */
function d2gc_user_email( $type, $user_email, $user_name, $admin_email = '', $link = '' ) {
	// template in the current language (Polylang/WPML), otherwise any language
	$template  = D2GC_Leads::email_template( $type );
	$emailData = $template ? array( $template ) : array();
	if ( ! $template ) {
		return '';
	}

	// placeholder replacements general + DE
	$title   = str_replace( '%to_name%', $user_name, $emailData[0]->post_title );
	$content = str_replace( '%to_name%', esc_html( $user_name ), $emailData[0]->post_content );
	$content = str_replace( '%email%', esc_html( $user_email ), $content );

	// %link% = e.g. the e-mail confirmation link of the registration; added at the end when the mail text has no
	// placeholder, so the mail never goes out without it. The admin copy gets no working link.
	$admin_content = str_replace( '%link%', '', $content );
	if ( '' !== $link ) {
		if ( false !== strpos( $content, '%link%' ) ) {
			$content = str_replace( '%link%', esc_url( $link ), $content );
		} else {
			$content .= '<p>' . esc_html__( 'Please confirm your e-mail address:', 'doctor2go-connect' ) . '<br><a href="' . esc_url( $link ) . '">' . esc_html__( 'Confirm my e-mail address', 'doctor2go-connect' ) . '</a></p>';
		}
	}

	$msg = d2gc_html_email( $content );

	// set header for confirmation mail (visitor / patient) and send mail
	$sender  = d2gc_mail_sender();
	$headers = 'From: ' . $sender['name'] . ' <' . $sender['email'] . '>' . "\r\n";
	$headers .= 'Content-Type: text/html; charset=UTF-8' . "\r\n";
	wp_mail( $user_email, $title, $msg, $headers );

	// set headers for admin notification mail and send mail
	$headers = 'From: ' . $user_name . ' <' . $user_email . '>' . "\r\n";
	$headers .= 'Content-Type: text/html; charset=UTF-8' . "\r\n";
	wp_mail( get_option( 'd2gc_recipient_address' ), $title, d2gc_html_email( $admin_content ), $headers );

	return 'mail send';
}

/**
 * Whether the texts for patients speak of a dermatologist instead of a doctor.
 *
 * @return bool
 */
function d2gc_dermatology_texts() {
	/**
	 * For websites with dermatologists only: add_filter( 'd2gc_dermatology_texts', '__return_true' );
	 *
	 * @param bool $dermatology default false
	 */
	return (bool) apply_filters( 'd2gc_dermatology_texts', false );
}

/**
 * Sender of the e-mails of the plugin: the settings, otherwise the site title and the admin e-mail address.
 *
 * @return array name, email
 */
function d2gc_mail_sender() {
	return array(
		'name'  => get_option( 'd2gc_sender_name' ) ?: wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'email' => get_option( 'd2gc_sender_address' ) ?: get_option( 'admin_email' ),
	);
}

/**
 * Puts content into the e-mail layout (template email/email-template.php, see D2GC_Email).
 *
 * @param string $content  HTML
 * @param string $language language of the footer, e.g. nl, empty = the current language
 * @return string
 */
function d2gc_html_email( $content, $language = '' ) {
	return D2GC_Email::render( $content, $language );
}


/**
 * Logs a user in without a password. Only called after the plugin has checked who it is: a new patient directly after
 * the registration form, or a doctor with a signed login link from doctor2go.online (D2GC_Signature::check_login_link()).
 *
 * @param string $username
 * @return bool True if the login was successful; false if it wasn't
 */
function d2gc_programmatic_login( $username ) {

	if ( is_user_logged_in() ) {
		wp_logout();
	}

	$user = get_user_by( 'login', $username );
	if ( ! $user || ( is_multisite() && is_user_spammy( $user ) ) ) {
		return false;
	}

	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID );
	// the same action as after a login with a password, e.g. for two-factor plugins
	do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook

	return true;
}

// ✅ reCAPTCHA validation for the plugin's login form ([d2gc_login_form]).
// Only logins from that form are checked (marked by the hidden d2gc_login_form field), so wp-login.php
// and other login forms without a reCAPTCHA widget keep working.
if ( get_option( 'd2gc_recaptcha_site_key' ) ) {
	add_filter(
		'wp_authenticate_user',
		function ( $user ) {

			$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';

			$is_plugin_login_form = '' !== d2gc_get_post_text( 'd2gc_login_form' );

			// Only run for POST requests from the plugin's login form
			if ( $request_method === 'POST' && $is_plugin_login_form && ! is_wp_error( $user ) ) {

				$recaptcha_secret_key = get_option( 'd2gc_recaptcha_secret_key' );

				$recaptcha_response = d2gc_get_post_text( 'g-recaptcha-response' );

				$remote_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

				// Verify reCAPTCHA response with Google
				$response = wp_remote_post(
					'https://www.google.com/recaptcha/api/siteverify',
					array(
						'body' => array(
							'secret'   => $recaptcha_secret_key,
							'response' => $recaptcha_response,
							'remoteip' => $remote_ip,
						),
					)
				);

				$response_body = json_decode( wp_remote_retrieve_body( $response ), true );

				if ( empty( $response_body['success'] ) || ! $response_body['success'] ) {
					return new WP_Error(
						'recaptcha_failed',
						__( 'reCAPTCHA verification failed. Please try again.', 'doctor2go-connect' )
					);
				}
			}

			return $user;
		}
	);
}

/**
 * Recursively sort an array of taxonomy terms hierarchically. Child categories will be
 * placed under a 'children' member of their parent term.
 *
 * @param Array   $cats     taxonomy term objects to sort
 * @param integer $parentId the current parent ID to put them in
 */
function d2gc_sort_terms_hierarchicaly( array $cats, $parentId = 0 ) {
	$into = array();
	foreach ( $cats as $i => $cat ) {
		if ( $cat->parent == $parentId ) {
			$cat->children         = d2gc_sort_terms_hierarchicaly( $cats, $cat->term_id );
			$into[ $cat->term_id ] = $cat;
		}
	}
	return $into;
}


function d2gc_enqueue_timezone_script() {
	wp_enqueue_script( 'd2gc-timezone', D2GC_PLUGIN_URL . 'public/js/timezone.js', array(), (string) filemtime( D2GC_PLUGIN_DIR . 'public/js/timezone.js' ), true );

	// where the cookie is valid
	wp_localize_script( 'd2gc-timezone', 'd2gcTimezone', array( 'path' => COOKIEPATH ? COOKIEPATH : '/', 'domain' => (string) COOKIE_DOMAIN ) );
}


/**
 * Timezone of the visitor from the cookie, only when PHP knows it.
 *
 * @return string e.g. Europe/Amsterdam, '' when unknown
 */
function d2gc_get_user_timezone() {
	$timezone = isset( $_COOKIE['d2gc_user_timezone'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['d2gc_user_timezone'] ) ) : '';
	return in_array( $timezone, timezone_identifiers_list( DateTimeZone::ALL_WITH_BC ), true ) ? $timezone : '';
}

/**
 * @param string $timezone e.g. Europe/Amsterdam
 * @return string Amsterdam; the whole name when there is no city (UTC)
 */
function d2gc_get_timezone_city( $timezone ) {
	$parts = explode( '/', $timezone );
	return $parts[1] ?? $timezone;
}

// creates an array for timezones
function d2gc_timezones() {
	// time zones list from PHP
	$cont                 = '';
	$timezone_identifiers = ( $cont == null ) ? DateTimeZone::listIdentifiers() : DateTimeZone::listIdentifiers();
	$continent            = '';
	$i                    = '';
	$timezones            = array();
	$phpTime              = gmdate( 'Y-m-d H:i:s' );

	foreach ( $timezone_identifiers as $key => $value ) {
		if ( preg_match( '/^(Europe|America|Asia|Antarctica|Arctic|Atlantic|Indian|Pacific)\//', $value ) ) {
			$ex = explode( '/', $value ); // obtain continent, city
			if ( $continent != $ex[0] ) {
				$i = $ex[0];
			}

			$timezone     = new DateTimeZone( $value ); // Get default system timezone to create a new DateTimeZone object
			$offset       = $timezone->getOffset( new \DateTime( $phpTime ) );
			$offsetHours  = round( abs( $offset ) / 3600 );
			$offsetString = ( $offset < 0 ? '-' : '+' );
			if ( $offsetHours == 1 or $offsetHours == -1 ) {
				$label = 'Hour';
			} else {
				$label = 'Hours';
			}

			$city                      = $ex[1];
			$continent                 = $ex[0];
			$c[ $i ][ $value ]         = isset( $ex[2] ) ? $ex[1] . ' - ' . $ex[2] : $ex[1];
			$timezones[ $i ][ $value ] = $c[ $i ][ $value ] . ' (' . $offsetString . $offsetHours . ' ' . $label . ')';
		}
	}

	return $timezones;
}

// Function to show liked posts for logged-in users
function d2gc_get_liked_posts() {
	if ( is_user_logged_in() ) {
		$user_id     = get_current_user_id();
		$liked_posts = get_user_meta( $user_id, d2gc_name( 'liked_posts' ), true );
		return $liked_posts ? $liked_posts : array();
	}

	return array();
}


// Enable shortcode processing in menu items
add_filter( 'wp_nav_menu_items', 'd2gc_run_shortcodes_in_menu', 10, 2 );
function d2gc_run_shortcodes_in_menu( $items, $args ) {
	return do_shortcode( $items );
}

// Same for the Navigation block of block themes (e.g. Twenty Twenty-Five), which doesn't use wp_nav_menu.
// The label is also printed in attributes (aria-label), where only the plain name may go.
add_filter( 'render_block_core/navigation-link', 'd2gc_user_name_in_navigation_block' );
add_filter( 'render_block_core/navigation-submenu', 'd2gc_user_name_in_navigation_block' );
function d2gc_user_name_in_navigation_block( $block_content ) {
	$block_content = str_replace( '[d2g_user_name]', '[d2gc_user_name]', $block_content ); // old name
	if ( false === strpos( $block_content, '[d2gc_user_name]' ) ) {
		return $block_content;
	}

	// Inside attribute values: plain text name.
	$block_content = preg_replace_callback(
		'/="[^"]*\[d2gc_user_name\][^"]*"/',
		function ( $match ) {
			return str_replace( '[d2gc_user_name]', esc_attr( d2gc_user_display_name() ), $match[0] );
		},
		$block_content
	);

	// In the visible label: the shortcode output with icon.
	return str_replace( '[d2gc_user_name]', d2gc_user_name_shortcode(), $block_content );
}

// First and last name of the logged-in user, empty when logged out.
function d2gc_user_display_name() {
	if ( ! is_user_logged_in() ) {
		return '';
	}
	$user_id = get_current_user_id();
	return trim( get_user_meta( $user_id, 'first_name', true ) . ' ' . get_user_meta( $user_id, 'last_name', true ) );
}

// shortcode for user name
function d2gc_user_name_shortcode() {
	if ( ! is_user_logged_in() ) {
		return '';
	}
	return '<span class="d2cif-user icon"></span>  ' . esc_html( d2gc_user_display_name() );
}
add_shortcode( 'd2gc_user_name', 'd2gc_user_name_shortcode' );


// ajax callback funcrtion for loading the availability data in the calendar on the detail page
function d2gc_load_availability_data() {
	if ( ! isset( $_POST['load_data_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['load_data_nonce'] ) ), 'load_data_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid security token.', 'doctor2go-connect' ) ), 403 );
	}

	$doc_id = isset( $_POST['doc_id'] ) ? absint( wp_unslash( $_POST['doc_id'] ) ) : 0;

	// only doctors that visitors can see (and the own draft of a doctor or editor)
	if ( d2gc_name( 'doctor' ) !== get_post_type( $doc_id ) || ( 'publish' !== get_post_status( $doc_id ) && ! D2GC_Doctor_Profile::d2gc_current_user_can_edit_doctor( $doc_id ) ) ) {
		wp_send_json_error( array( 'message' => 'Invalid doctor ID' ) );
	}

	$profileClass         = new D2GC_Profile_Data( $doc_id );
	$doctor_meta          = get_post_meta( $doc_id );
	$availabilityDataJson = $profileClass->d2gc_get_availability_data( ( $doctor_meta[ d2gc_name( 'user_key' ) ][0] ?? '' ) );
	$availabilityDataObj  = json_decode( $availabilityDataJson );

	$saved = D2gConnect_Worker::save_availability_meta( $doc_id, $availabilityDataObj, $profileClass );

	$availibily_data_set = array(
		'walkin_check'       => $saved['walk_in'] ?: '',
		'tariffs'            => $saved['tariffs_text'],
		'first_availibility' => $saved['slots'] ? $profileClass->d2gc_get_first_avialibility( $saved['slots'] ) : '',
		'doc_slots'          => $saved['slots'],
	);

	wp_send_json_success( $availibily_data_set );
	wp_die();
}


// Function to generate tariff string
/**
 * Prices of the available slots as text: one price "EUR 40", several prices as range per currency "EUR 40 – 60",
 * different currencies separated by " / ".
 *
 * @param array $tariffs price => array( 'payment_currency' => 'EUR' ), see D2GC_Profile_Data::d2gc_get_tariffs()
 * @return string
 */
function d2gc_get_tariff_string( $tariffs ) {
	if ( empty( $tariffs ) || ! is_array( $tariffs ) ) {
		return '';
	}

	$by_currency = array();
	foreach ( $tariffs as $tariff => $currency ) {
		$by_currency[ $currency['payment_currency'] ][] = (float) $tariff;
	}

	$parts = array();
	foreach ( $by_currency as $currency => $prices ) {
		$min   = min( $prices );
		$max   = max( $prices );
		$range = ( $min === $max ) ? d2gc_format_price( $min ) : d2gc_format_price( $min ) . ' – ' . d2gc_format_price( $max );
		$parts[] = '<span class="tariff">' . esc_html( d2gc_format_money( $range, $currency ) ) . '</span>';
	}

	return implode( ' / ', $parts );
}

/**
 * 40 -> "40", 40.5 -> "40.50"
 *
 * @param float $price
 * @return string
 */
function d2gc_format_price( $price ) {
	return ( floor( $price ) == $price ) ? (string) (int) $price : number_format( $price, 2, '.', '' );
}

/**
 * The kinds of consult on appointment a doctor offers, e.g. "video / physical", for behind the name of the consult
 * on appointment. Only when the setting is on (Display tab) and only kinds with free slots (flags of
 * D2gConnect_Worker::save_availability_meta()).
 *
 * @param array $doctor_meta get_post_meta() of the doctor
 * @return string '' when the setting is off or the doctor has no slots
 */
function d2gc_consult_kinds_text( $doctor_meta ) {
	if ( '1' !== (string) get_option( 'd2gc_show_consult_kinds' ) ) {
		return '';
	}
	$kinds = array();
	if ( ! empty( $doctor_meta[ d2gc_name( 'has_video_slots' ) ][0] ) ) {
		$kinds[] = __( 'video', 'doctor2go-connect' );
	}
	if ( ! empty( $doctor_meta[ d2gc_name( 'has_physical_slots' ) ][0] ) ) {
		$kinds[] = __( 'physical', 'doctor2go-connect' );
	}
	return implode( ' / ', $kinds );
}

/**
 * Meta query of the consult type filter in the doctor overview (all listings and the AJAX filter use this).
 * The flags are stored by D2gConnect_Worker::save_availability_meta(), the e-mail advice price by the doctor sync.
 *
 * @param string $consult_type email, video (slots without location), physical (slots at a location) or walkin
 * @return array one meta query clause, empty for all consult types
 */
function d2gc_consult_type_meta_query( $consult_type ) {
	$flags = array(
		'video'    => 'has_video_slots',
		'physical' => 'has_physical_slots',
		'walkin'   => 'walk_in',
	);
	if ( 'email' === $consult_type ) {
		return array(
			'key'     => d2gc_name( 'written_con_price' ),
			'value'   => '',
			'compare' => '!=',
		);
	}
	if ( isset( $flags[ $consult_type ] ) ) {
		return array(
			'key'     => d2gc_name( $flags[ $consult_type ] ),
			'value'   => '1',
			'compare' => '=',
		);
	}
	return array();
}

/**
 * Symbols of the currencies that are written in front of the price (€ 55). Other currencies are shown with their
 * code behind the price (55 CHF). What is stored and sent to doctor2go.online is always the code.
 *
 * @return array currency code => symbol
 */
function d2gc_currency_symbols() {
	$symbols = array(
		'EUR' => '€',
		'USD' => '$',
		'GBP' => '£',
		'INR' => '₹',
		'TRY' => '₺',
		'BRL' => 'R$',
		'ZAR' => 'R',
		'AUD' => 'A$',
		'CAD' => 'CA$',
		'NZD' => 'NZ$',
		'MXN' => 'MX$',
	);

	/**
	 * Changes the currency symbols, e.g. to add one: $symbols['CHF'] = 'Fr.'.
	 *
	 * @param array $symbols currency code => symbol
	 */
	return (array) apply_filters( 'd2gc_currency_symbols', $symbols );
}

/**
 * A price with its currency as text for visitors: "€ 55" with a symbol, "55 CHF" without one.
 * Not escaped: escape it where it is printed.
 *
 * @param float|string $price    a number, or an already formatted text such as a range "40 – 60"
 * @param string       $currency currency code, e.g. EUR
 * @return string '' without a price
 */
function d2gc_format_money( $price, $currency ) {
	$price    = is_numeric( $price ) ? d2gc_format_price( (float) $price ) : trim( (string) $price );
	$currency = strtoupper( trim( (string) $currency ) );
	if ( '' === $price || '' === $currency ) {
		return $price;
	}
	$symbols = d2gc_currency_symbols();
	if ( isset( $symbols[ $currency ] ) ) {
		return $symbols[ $currency ] . "\u{00A0}" . $price; // non-breaking space: symbol and price stay on one line
	}
	return $price . "\u{00A0}" . $currency;
}

/**
 * Writes a line to the PHP error log, only with "Activate debug logging" in the settings.
 *
 * @param string $message
 */
function d2gc_log( $message ) {
	if ( 1 === (int) get_option( 'd2gc_debug' ) ) {
		error_log( $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- the debug logging setting
	}
}

/**
 * Empties the page cache of the Breeze plugin after a doctor changed. Does nothing without Breeze.
 */
function d2gc_clear_page_cache() {
	do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of the Breeze plugin
}

/**
 * Prints blocks that do_blocks() has rendered (the header and footer of a block theme).
 *
 * @param string $html
 */
function d2gc_print_blocks( $html ) {
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by WordPress from the theme's own template parts
}

/**
 * A value from the URL, e.g. a filter or a page number. Only for showing and filtering: a request that changes
 * something checks its own nonce (or signature) and does not use this function.
 *
 * @param string $key
 * @return string sanitized, '' when it is not in the URL
 */
function d2gc_url_param( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only for showing and filtering, nothing is changed
	return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
}

/**
 * Sanitize and return a scalar POST value.
 *
 * IMPORTANT: Call this only after the calling form handler has verified the request.
 *
 * @param string $key POST field name.
 * @return string
 */
function d2gc_get_post_text( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the calling form handler has verified the request
	return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
}


/**
 * A posted password, read the same way as wp-login.php does: not sanitized and not unslashed, otherwise the saved
 * password differs from the one typed at the next login. The nonce is verified in the calling form.
 *
 * @param string $key
 * @return string
 */
function d2gc_get_post_password( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- see above
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( $_POST[ $key ] ) : '';
}

/**
 * The password rule, shown in the forms and as error. Same rule as checkStrength() in d2g-public.js.
 *
 * @return string
 */
function d2gc_password_rules_text() {
	return __( 'Your password must be at least 12 characters long and contain at least one uppercase letter, one lowercase letter, one number, and one special character.', 'doctor2go-connect' );
}

/**
 * @param string $password from d2gc_get_post_password()
 * @return bool
 */
function d2gc_is_strong_password( $password ) {
	$password = wp_unslash( $password );
	return mb_strlen( $password ) >= 12
		&& preg_match( '/[a-z]/', $password )
		&& preg_match( '/[A-Z]/', $password )
		&& preg_match( '/[0-9]/', $password )
		&& preg_match( '/[^A-Za-z0-9]/', $password );
}

/**
 * Allowed HTML for wp_kses(): the same as in posts, plus form fields and SVG icons.
 *
 * @return array
 */
function d2gc_allowed_form_html() {
	$allowed = wp_kses_allowed_html( 'post' );
	$common  = array_fill_keys( array( 'id', 'class', 'style', 'title', 'role', 'hidden', 'tabindex', 'data-*', 'aria-*', 'aria-hidden', 'aria-label', 'aria-labelledby', 'aria-describedby', 'aria-live' ), true );
	$fields  = array(
		'form'     => array( 'method', 'action', 'novalidate', 'autocomplete' ),
		'input'    => array( 'type', 'name', 'value', 'placeholder', 'required', 'checked', 'disabled', 'readonly', 'autocomplete', 'maxlength', 'inputmode' ),
		'select'   => array( 'name', 'required', 'disabled' ),
		'option'   => array( 'value', 'selected' ),
		'textarea' => array( 'name', 'rows', 'cols', 'placeholder', 'required' ),
		'label'    => array( 'for' ),
		'button'   => array( 'type', 'name', 'value', 'disabled' ),
		'svg'      => array( 'xmlns', 'width', 'height', 'viewbox', 'fill', 'stroke', 'focusable' ),
		'g'        => array( 'fill', 'stroke' ),
		'path'     => array( 'd', 'fill', 'fill-rule', 'clip-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin' ),
		'circle'   => array( 'cx', 'cy', 'r', 'fill', 'stroke', 'stroke-width' ),
		'rect'     => array( 'x', 'y', 'width', 'height', 'rx', 'ry', 'fill', 'stroke', 'stroke-width' ),
		'line'     => array( 'x1', 'x2', 'y1', 'y2', 'stroke', 'stroke-width' ),
	);
	foreach ( $fields as $tag => $attributes ) {
		$allowed[ $tag ] = array_merge( (array) ( $allowed[ $tag ] ?? array() ), $common, array_fill_keys( $attributes, true ) );
	}
	return $allowed;
}

/**
 * Sets the profile data of the current doctor for the templates: $d2gc_profile_data.
 *
 * @param D2GC_Profile_Data $profile_data Doctor profile data.
 * @return D2GC_Profile_Data
 */
function d2gc_set_profile_data( $profile_data ) {
	$GLOBALS['d2gc_profile_data'] = $profile_data;
	if ( is_dir( get_stylesheet_directory() . '/d2g' ) || is_dir( get_template_directory() . '/d2g' ) ) {
		/**
		 * The theme has own versions of the templates (<theme>/d2g/) and the template variables are set.
		 */
		do_action( 'd2gc_theme_template' );
	}
	return $profile_data;
}

/**
 * Show the content of the doctor post instead of the profile template (filter d2gc_enable_profile_content).
 *
 * @return bool
 */
function d2gc_enable_profile_content() {
	return (bool) apply_filters( 'd2gc_enable_profile_content', false );
}
