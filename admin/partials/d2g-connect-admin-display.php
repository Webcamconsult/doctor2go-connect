<?php
/**
 * Settings page of the plugin.
 *
 * All settings are in ONE form (options.php saves every option of the group on each save, an option that is
 * missing in the form would be emptied), the tabs only show/hide panels of that form (see d2g-connect-admin.js).
 * The translations tool is outside the form, it works via AJAX (D2GC_Doctor_Sync::ajax_check / ajax_align).
 *
 * @link       https://demo-plugin.doctor2go.online
 * @since      1.0.0
 *
 * @package    doctor2go-connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A toggle switch row (the input stays a normal checkbox with value 1, so the saved values do not change).
 *
 * @param string $name        option name
 * @param string $title
 * @param string $description
 */
$d2gc_toggle = function ( $name, $title, $description = '' ) {
	?>
	<div class="d2gc-setting d2gc-setting--toggle">
		<label class="d2gc-toggle" for="<?php echo esc_attr( $name ); ?>">
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( get_option( $name ), '1' ); ?>>
			<span class="d2gc-toggle__slider" aria-hidden="true"></span>
		</label>
		<div class="d2gc-setting__text">
			<label for="<?php echo esc_attr( $name ); ?>" class="d2gc-setting__title"><?php echo esc_html( $title ); ?></label>
			<?php if ( $description ) { ?>
				<p class="d2gc-setting__description"><?php echo esc_html( $description ); ?></p>
			<?php } ?>
		</div>
	</div>
	<?php
};

/**
 * A text field row.
 *
 * @param string $name
 * @param string $title
 * @param string $description
 * @param string $type text|password|email|url
 */
$d2gc_field = function ( $name, $title, $description = '', $type = 'text' ) {
	?>
	<div class="d2gc-setting">
		<label for="<?php echo esc_attr( $name ); ?>" class="d2gc-setting__title"><?php echo esc_html( $title ); ?></label>
		<input class="regular-text d2gc-input" type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( get_option( $name ) ); ?>" autocomplete="off">
		<?php if ( $description ) { ?>
			<p class="d2gc-setting__description"><?php echo esc_html( $description ); ?></p>
		<?php } ?>
	</div>
	<?php
};

$d2gc_has_translations = '' !== D2GC_Translations::provider();

$d2gc_tabs = array(
	'connection' => __( 'Connection', 'doctor2go-connect' ),
	'display'    => __( 'Display', 'doctor2go-connect' ),
	'doctors'    => __( 'Doctors', 'doctor2go-connect' ),
	'patients'   => __( 'Patients', 'doctor2go-connect' ),
	'email'      => __( 'E-mail', 'doctor2go-connect' ),
	'security'   => __( 'Security', 'doctor2go-connect' ),
	'advanced'   => __( 'Advanced', 'doctor2go-connect' ),
);
if ( $d2gc_has_translations ) {
	$d2gc_tabs['translations'] = __( 'Translations', 'doctor2go-connect' );
}
?>
<div class="wrap d2g-settings-wrap d2gc-settings">
	<h1 class="d2gc-settings__title"><?php echo esc_html__( 'Doctor2Go Connect', 'doctor2go-connect' ); ?></h1>
	<p class="d2gc-settings__subtitle"><?php echo esc_html__( 'Connects your website to the doctor2go.online online practice software.', 'doctor2go-connect' ); ?></p>
	<p class="d2gc-settings__manuals">
		<?php echo esc_html__( 'Manuals (PDF):', 'doctor2go-connect' ); ?>
		<?php
		$d2gc_manuals = array(
			'Website-Admin' => __( 'Website admin', 'doctor2go-connect' ),
			'Doctor'        => __( 'Doctors', 'doctor2go-connect' ),
			'Patient'       => __( 'Patients', 'doctor2go-connect' ),
		);
		$d2gc_links   = array();
		foreach ( $d2gc_manuals as $d2gc_file => $d2gc_label ) {
			$d2gc_links[] = '<a href="' . esc_url( 'https://demo-plugin.doctor2go.online/app/uploads/2026/12/Doctor2Go-Connect-' . $d2gc_file . '-Manual.pdf' ) . '" target="_blank" rel="noopener">' . esc_html( $d2gc_label ) . '</a>';
		}
		echo wp_kses( implode( ' · ', $d2gc_links ), array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) );
		?>
	</p>

	<nav class="nav-tab-wrapper d2gc-tabs" role="tablist">
		<?php foreach ( $d2gc_tabs as $d2gc_tab => $d2gc_label ) { ?>
			<a href="#<?php echo esc_attr( $d2gc_tab ); ?>" class="nav-tab" role="tab" data-tab="<?php echo esc_attr( $d2gc_tab ); ?>" aria-controls="d2gc-panel-<?php echo esc_attr( $d2gc_tab ); ?>"><?php echo esc_html( $d2gc_label ); ?></a>
		<?php } ?>
	</nav>

	<form method="post" action="options.php" id="ac_settings">
		<?php
		settings_fields( 'd2gc-option-group' );
		do_settings_sections( 'd2gc-option-group' );
		?>

		<?php /* ##########  CONNECTION  ########## */ ?>
		<div class="d2gc-panel" id="d2gc-panel-connection" role="tabpanel" data-tab="connection">
			<div class="d2gc-grid">
				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'doctor2go.online API', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'The connection to your doctor2go.online account. You receive these details from doctor2go.online.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php
						$d2gc_field( 'd2gc_wcc_token', __( 'Organisation API', 'doctor2go-connect' ), __( 'With this key, doctor2go.online can create doctor accounts on this site, keep the doctor profiles up to date and take them online or offline. It can only change accounts that have nothing but the doctor role, never an administrator or another account with more rights.', 'doctor2go-connect' ), 'password' );
						$d2gc_field( 'd2gc_api_url_short', __( 'URL used for API', 'doctor2go-connect' ), '', 'url' );
						$d2gc_field( 'd2gc_waiting_room_url', __( 'URL used for waiting room from the Doctor2go software', 'doctor2go-connect' ), '', 'url' );
						$d2gc_field( 'd2gc_wcc_base_url', __( 'Base URL from the Doctor2go software', 'doctor2go-connect' ) );
						?>
						<div class="d2gc-setting">
							<label for="d2gc_doctor_sync_url" class="d2gc-setting__title"><?php echo esc_html__( 'Doctor sync URL', 'doctor2go-connect' ); ?></label>
							<input class="regular-text d2gc-input" type="text" id="d2gc_doctor_sync_url" value="<?php echo esc_attr( D2GC_Rest::get_doctor_sync_url() ); ?>" readonly data-d2gc-select>
							<p class="d2gc-setting__description"><?php echo esc_html__( 'doctor2go.online sends new and changed doctors to this address.', 'doctor2go-connect' ); ?></p>
						</div>
						<div class="d2gc-setting">
							<label for="d2gc_doctor_status_url" class="d2gc-setting__title"><?php echo esc_html__( 'Doctor status URL', 'doctor2go-connect' ); ?></label>
							<input class="regular-text d2gc-input" type="text" id="d2gc_doctor_status_url" value="<?php echo esc_attr( D2GC_Rest::get_doctor_status_url() ); ?>" readonly data-d2gc-select>
							<p class="d2gc-setting__description"><?php echo esc_html__( 'doctor2go.online reads the status of a doctor profile and its translations from this address, and takes the profile online or offline.', 'doctor2go-connect' ); ?></p>
						</div>
					</div>
				</section>

				<?php
				// newest first, so the first doctor-sync entry is the last push
				$d2gc_last_push = null;
				foreach ( D2GC_Rest::get_log() as $d2gc_entry ) {
					if ( 'doctor-sync' === ( $d2gc_entry['route'] ?? 'doctor-sync' ) ) {
						$d2gc_last_push = $d2gc_entry;
						break;
					}
				}
				?>
				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'How doctor data is synced', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'doctor2go.online is the source for doctor accounts, booking rules, vacation periods and prices.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<ul class="d2gc-list">
							<li><?php echo esc_html__( 'doctor2go.online sends a doctor to the doctor sync URL whenever the doctor is created or changed there: profile data, booking rules, vacation periods and prices. The website stores it in the doctor profile and in all its translations.', 'doctor2go-connect' ); ?></li>
							<li><?php echo esc_html__( 'doctor2go.online uses the doctor status URL to check whether a profile is online, whether all translations exist and whether the required fields are filled in, and to take a profile online or offline.', 'doctor2go-connect' ); ?></li>
							<li><?php echo esc_html__( 'Every 15 minutes the website fetches the free slots and the walk-in status of each doctor (see "Availability sync" on the Doctors tab).', 'doctor2go-connect' ); ?></li>
							<li><?php echo esc_html__( 'Data received from doctor2go.online is never sent back.', 'doctor2go-connect' ); ?></li>
						</ul>
						<p><strong><?php echo esc_html__( 'Profile editor (Doctors tab):', 'doctor2go-connect' ); ?></strong></p>
						<ul class="d2gc-list">
							<li><?php echo esc_html__( '"Booking rules" tab deactivated: booking rules, vacation periods and prices are only edited in doctor2go.online. On the website they are read-only.', 'doctor2go-connect' ); ?></li>
							<li><?php echo esc_html__( '"Booking rules" tab active: doctors can also edit them on the website. Booking rules and vacation periods are sent to doctor2go.online when they are saved. The next update from doctor2go.online always wins.', 'doctor2go-connect' ); ?></li>
						</ul>
						<p>
							<strong><?php echo esc_html__( 'Last update received:', 'doctor2go-connect' ); ?></strong>
							<?php
							if ( $d2gc_last_push ) {
								echo esc_html( ( $d2gc_last_push['time'] ?? '' ) . ' · ' . ( $d2gc_last_push['status'] ?? '' ) . ( ! empty( $d2gc_last_push['user_email'] ) ? ' · ' . $d2gc_last_push['user_email'] : '' ) );
							} else {
								echo esc_html__( 'none yet', 'doctor2go-connect' );
							}
							?>
							<br><span class="description"><?php echo esc_html__( 'All requests are listed in the doctor sync log on the Advanced tab.', 'doctor2go-connect' ); ?></span>
						</p>
					</div>
				</section>
			</div>
		</div>

		<?php /* ##########  DISPLAY  ########## */ ?>
		<div class="d2gc-panel" id="d2gc-panel-display" role="tabpanel" data-tab="display">
			<div class="d2gc-grid">
				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'CSS & JS', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'You can Choose to load the custom doctor styling or not, it is an extension to the bootstarp 5 styles.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<div class="d2gc-setting">
							<label for="d2gc_theme_css" class="d2gc-setting__title"><?php echo esc_html__( 'Doctor styling', 'doctor2go-connect' ); ?></label>
							<select id="d2gc_theme_css" name="d2gc_theme_css">
								<option <?php selected( in_array( get_option( 'd2gc_theme_css' ), array( 'light', '' ), true ) ); ?> value="light"><?php echo esc_html__( 'load extra custom styles (light)', 'doctor2go-connect' ); ?></option>
								<option <?php selected( get_option( 'd2gc_theme_css' ), 'no-style' ); ?> value="no-style"><?php echo esc_html__( 'no extra styling', 'doctor2go-connect' ); ?></option>
							</select>
						</div>
						<?php
						$d2gc_toggle( 'd2gc_bootstrap_css', __( 'Deactivate bootstrap css', 'doctor2go-connect' ), __( 'You can deactivate the following css file if your theme already contains a bootstrap css.', 'doctor2go-connect' ) );
						$d2gc_toggle( 'd2gc_bootstrap_js', __( 'Deactivate bootstrap JS', 'doctor2go-connect' ), __( 'You can deactivate the following JS file if your theme already contains a bootstrap5 JS file.', 'doctor2go-connect' ) );
						?>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Detail page settings', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Layout of the doctor profile pages.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<div class="d2gc-setting">
							<label for="d2gc_detail_page_view" class="d2gc-setting__title"><?php echo esc_html__( 'Layout', 'doctor2go-connect' ); ?></label>
							<select id="d2gc_detail_page_view" name="d2gc_detail_page_view">
								<?php // single-v1 (sidebar layout) is no longer offered, existing v1 settings fall back to v2, see d2gc_get_detail_page_view() ?>
								<option <?php selected( d2gc_get_detail_page_view(), 'single-v2' ); ?> value="single-v2"><?php echo esc_html__( 'Full width (no sidebar, hidden forms in a popup)', 'doctor2go-connect' ); ?></option>
								<option <?php selected( d2gc_get_detail_page_view(), 'single-v3' ); ?> value="single-v3"><?php echo esc_html__( 'Full width (no sidebar, consultation tabs)', 'doctor2go-connect' ); ?></option>
							</select>
						</div>
						<?php $d2gc_toggle( 'd2gc_single_header_footer', __( 'Deactivate header and footer in single-d2g_doctor.php', 'doctor2go-connect' ), __( 'If you are using a base file in your theme, where you load the footer and header, than you can deactivate loading those in youre single-d2g_doctor.php file.', 'doctor2go-connect' ) ); ?>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Consult types', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'The names and icons patients see for the three ways to consult a doctor. They appear in the overview of consult types, on the consult buttons and on the consult tabs of the doctor pages. Leave a name empty to use the standard name. With Polylang or WPML, translate your own names under String translations.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php
						$d2gc_consult_admin = array(
							'email'       => array(
								'label' => __( 'E-mail advice', 'doctor2go-connect' ),
								'info'  => __( 'The patient describes the complaint in a form, optionally with photos, and gets a written answer from the doctor by e-mail.', 'doctor2go-connect' ),
							),
							'appointment' => array(
								'label' => __( 'Consult on appointment (video and physical consult)', 'doctor2go-connect' ),
								'info'  => __( 'The patient books a time in the doctor\'s calendar. This covers both video consults and physical consults at the practice: both are in the same calendar, so they share one name and one tab. Choose a name that fits both, for example "Consult on appointment". The booking form shows whether the chosen time is by video or at a location.', 'doctor2go-connect' ),
							),
							'walkin'      => array(
								'label' => __( 'Walk-in consult', 'doctor2go-connect' ),
								'info'  => __( 'The patient joins the doctor\'s virtual waiting room right away, without an appointment, while the doctor is available.', 'doctor2go-connect' ),
							),
						);
						foreach ( d2gc_consult_types() as $d2gc_type => $d2gc_consult_type ) {
							$d2gc_option = $d2gc_consult_type['option'];
							?>
							<div class="d2gc-setting">
								<div class="d2gc-setting__head">
									<label for="<?php echo esc_attr( $d2gc_option ); ?>" class="d2gc-setting__title"><?php echo esc_html( $d2gc_consult_admin[ $d2gc_type ]['label'] ); ?></label>
									<button type="button" class="d2gc-info-toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $d2gc_option ); ?>_info" data-d2gc-toggle="<?php echo esc_attr( $d2gc_option ); ?>_info">
										<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
										<span class="screen-reader-text"><?php echo esc_html__( 'More information', 'doctor2go-connect' ); ?></span>
									</button>
								</div>
								<div class="d2gc-info" id="<?php echo esc_attr( $d2gc_option ); ?>_info" hidden><p><?php echo esc_html( $d2gc_consult_admin[ $d2gc_type ]['info'] ); ?></p></div>
								<?php
								$d2gc_icon_option = $d2gc_consult_type['icon_option'];
								$d2gc_icon        = d2gc_consult_icon( $d2gc_type );
								?>
								<div class="d2gc-consult-row">
									<div class="d2gc-consult-row__name">
										<label class="d2gc-consult-row__label" for="<?php echo esc_attr( $d2gc_option ); ?>"><?php echo esc_html__( 'Name', 'doctor2go-connect' ); ?></label>
										<input class="d2gc-input" type="text" name="<?php echo esc_attr( $d2gc_option ); ?>" id="<?php echo esc_attr( $d2gc_option ); ?>" value="<?php echo esc_attr( get_option( $d2gc_option ) ); ?>" placeholder="<?php echo esc_attr( $d2gc_consult_type['default'] ); ?>" autocomplete="off">
									</div>
									<div class="d2gc-consult-row__icon">
										<label class="d2gc-consult-row__label" for="<?php echo esc_attr( $d2gc_icon_option ); ?>"><?php echo esc_html__( 'Icon', 'doctor2go-connect' ); ?></label>
										<div class="d2gc-consult-row__select">
											<span class="d2gc-icon-preview icon <?php echo esc_attr( $d2gc_icon ); ?>" aria-hidden="true"></span>
											<select name="<?php echo esc_attr( $d2gc_icon_option ); ?>" id="<?php echo esc_attr( $d2gc_icon_option ); ?>" class="d2gc-icon-select">
												<?php foreach ( d2gc_consult_icons() as $d2gc_icon_class => $d2gc_icon_label ) { ?>
													<option value="<?php echo esc_attr( $d2gc_icon_class ); ?>" <?php selected( $d2gc_icon, $d2gc_icon_class ); ?>><?php echo esc_html( $d2gc_icon_label ); ?></option>
												<?php } ?>
											</select>
										</div>
									</div>
								</div>
							</div>
							<?php
							// right under the name of the consult on appointment, which it belongs to
							if ( 'appointment' === $d2gc_type ) {
								$d2gc_toggle(
									'd2gc_show_consult_kinds',
									__( 'Show the offered consult types behind the name', 'doctor2go-connect' ),
									__( 'Shows behind the name whether the doctor currently offers video, physical or both, e.g. "Consult on appointment (video / physical)". This updates by itself with the free time slots of the doctor.', 'doctor2go-connect' )
								);
							}
						}
						?>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Info popup consult types', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'The text of the popup that opens with the info icon next to the consult types of a doctor. Leave it empty to show the standard texts. With Polylang or WPML, translate your text under String translations.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<div class="d2gc-setting">
							<?php
							wp_editor(
								(string) get_option( 'd2gc_consult_info_text', '' ),
								'd2gc_consult_info_text',
								array(
									'textarea_name' => 'd2gc_consult_info_text',
									'textarea_rows' => 14,
									'media_buttons' => false,
									'teeny'         => true,
								)
							);
							?>
						</div>
					</div>
				</section>
			</div>
		</div>

		<?php /* ##########  DOCTORS  ########## */ ?>
		<div class="d2gc-panel" id="d2gc-panel-doctors" role="tabpanel" data-tab="doctors">
			<div class="d2gc-grid">
				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Doctor accounts', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'How doctor users and their public profiles are created and how doctors log in.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php
						$d2gc_toggle( 'd2gc_local_user', __( 'Create doctor user and profile locally', 'doctor2go-connect' ), __( 'If you create the user account and profile locally you will not need to set the API connection', 'doctor2go-connect' ) );
						$d2gc_toggle( 'd2gc_admin_access', __( 'Give doctor access to wp-admin', 'doctor2go-connect' ) );
						$d2gc_toggle( 'd2gc_activate_sso', __( 'Activate Single Sign On Login for doctors', 'doctor2go-connect' ), __( 'Doctors can log in to your site directly from doctor2go.online, with a signed link that works once. Only accounts that have nothing but the doctor role, never an administrator.', 'doctor2go-connect' ) );
						?>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Profile editor', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'What doctors can edit in the profile editor on the website.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php
						$d2gc_toggle(
							'd2gc_disable_booking_rules_editor',
							__( 'Deactivate the "Booking rules (availabilities & prices)" tab', 'doctor2go-connect' ),
							__( 'Doctors can also set their availabilities, prices and vacation periods in the doctor2go.online software. Turn this on if they should do that there: the tab is hidden in the profile editor and nothing is sent from the website. The questionnaires are on the first tab of the profile editor and stay editable.', 'doctor2go-connect' )
						);
						?>
					</div>
				</section>
				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Placeholder image for doctors', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Shown for doctors without a profile picture.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<div class="d2gc-setting d2gc-media">
							<?php if ( get_option( 'd2gc_placeholder' ) ) { ?>
								<img class="d2gc-media__preview" src="<?php echo esc_url( wp_get_attachment_image_src( get_option( 'd2gc_placeholder' ), d2gc_name( 'doc_pic' ) )[0] ?? '' ); ?>" alt="">
							<?php } ?>
							<input readonly class="hide" type="text" name="d2gc_placeholder" value="<?php echo esc_attr( get_option( 'd2gc_placeholder' ) ); ?>"/>
							<p><button class="button wpse-228085-upload"><?php echo esc_html__( 'Upload', 'doctor2go-connect' ); ?></button></p>
						</div>
					</div>
				</section>
				<?php
				$d2gc_sync = D2gConnect_Cron::get_status();
				$d2gc_when = function ( $timestamp ) {
					return $timestamp ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp ) : __( 'never', 'doctor2go-connect' );
				};
				?>
				<section class="d2gc-card" id="d2gc-availability-sync" data-nonce="<?php echo esc_attr( wp_create_nonce( 'd2gc_availability_sync' ) ); ?>">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Availability sync', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Every 15 minutes the plugin fetches the free slots and the walk-in status of each doctor from doctor2go.online (via WP-Cron). Here you can see when that last happened and run it right away.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<table class="d2gc-status">
							<tr>
								<th><?php echo esc_html__( 'Next automatic run', 'doctor2go-connect' ); ?></th>
								<td><?php echo $d2gc_sync['next_run'] ? esc_html( $d2gc_when( $d2gc_sync['next_run'] ) ) : '<strong>' . esc_html__( 'not scheduled', 'doctor2go-connect' ) . '</strong>'; ?></td>
							</tr>
							<tr>
								<th><?php echo esc_html__( 'Last automatic run', 'doctor2go-connect' ); ?></th>
								<td><?php echo esc_html( $d2gc_when( $d2gc_sync['last_run'] ) ); ?></td>
							</tr>
							<tr>
								<th><?php echo esc_html__( 'Most recently synced doctor', 'doctor2go-connect' ); ?></th>
								<td id="d2gc-sync-newest"><?php echo esc_html( $d2gc_sync['newest'] ? $d2gc_sync['newest'] : __( 'never', 'doctor2go-connect' ) ); ?></td>
							</tr>
							<tr>
								<th><?php echo esc_html__( 'Longest not synced doctor', 'doctor2go-connect' ); ?></th>
								<td id="d2gc-sync-oldest"><?php echo esc_html( $d2gc_sync['oldest'] ? $d2gc_sync['oldest'] : __( 'never', 'doctor2go-connect' ) ); ?></td>
							</tr>
						</table>
						<p class="d2gc-actions">
							<button type="button" class="button button-primary" id="d2gc-availability-sync-run">
								<?php
								/* translators: %d: number of doctors */
								echo esc_html( sprintf( __( 'Sync all doctors now (%d)', 'doctor2go-connect' ), $d2gc_sync['doctors'] ) );
								?>
							</button>
							<span class="spinner" id="d2gc-availability-sync-spinner"></span>
						</p>
						<div id="d2gc-availability-sync-result" aria-live="polite"></div>
					</div>
				</section>
			</div>
		</div>

		<?php /* ##########  PATIENTS  ########## */ ?>
		<div class="d2gc-panel" id="d2gc-panel-patients" role="tabpanel" data-tab="patients">
			<div class="d2gc-grid">
				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Patient accounts', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Registration and login for patients.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php
						$d2gc_toggle( 'd2gc_activate_custom_login_registration', __( 'Activate custom login and registration for patients', 'doctor2go-connect' ) );
						?>
					</div>
				</section>
			</div>
		</div>

		<?php /* ##########  E-MAIL  ########## */ ?>
		<div class="d2gc-panel" id="d2gc-panel-email" role="tabpanel" data-tab="email">
			<div class="d2gc-grid">
				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'E-mail settings', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Sender and layout of the e-mails the plugin sends.', 'doctor2go-connect' ); ?></p>
						<p><?php echo esc_html__( 'Sample texts for all e-mail types: import sample-emails.xml from the plugin folder under Tools → Import → WordPress, then adapt them under D2GC E-mail.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php
						$d2gc_field( 'd2gc_sender_address', __( 'sender address', 'doctor2go-connect' ), '', 'email' );
						$d2gc_field( 'd2gc_sender_name', __( 'sender name', 'doctor2go-connect' ) );
						$d2gc_field( 'd2gc_recipient_address', __( 'recipient address', 'doctor2go-connect' ), '', 'email' );
						$d2gc_toggle( 'd2gc_activate_custom_password_mail', __( 'Activate custom password reset email', 'doctor2go-connect' ) );
						?>
						<div class="d2gc-setting d2gc-media">
							<span class="d2gc-setting__title"><?php echo esc_html__( 'logo used in e-mail', 'doctor2go-connect' ); ?></span>
							<?php if ( get_option( 'd2gc_logo' ) ) { ?>
								<img class="d2gc-media__preview" src="<?php echo esc_url( wp_get_attachment_image_src( get_option( 'd2gc_logo' ), 'full' )[0] ?? '' ); ?>" alt="">
							<?php } ?>
							<input readonly class="hide" type="text" name="d2gc_logo" value="<?php echo esc_attr( get_option( 'd2gc_logo' ) ); ?>"/>
							<p><button class="button wpse-upload"><?php echo esc_html__( 'Upload', 'doctor2go-connect' ); ?></button></p>
						</div>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'E-mail layout', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'The layout with the logo is used for all e-mails of the plugin. To change it, copy templates/email/email-template.php of the plugin to d2g/email/email-template.php in your theme.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<div class="d2gc-setting">
							<label for="<?php echo esc_attr( D2GC_Email::OPT_FOOTER ); ?>" class="d2gc-setting__title"><?php echo esc_html__( 'Footer text', 'doctor2go-connect' ); ?></label>
							<textarea class="large-text d2gc-input" rows="4" name="<?php echo esc_attr( D2GC_Email::OPT_FOOTER ); ?>" id="<?php echo esc_attr( D2GC_Email::OPT_FOOTER ); ?>"><?php echo esc_textarea( get_option( D2GC_Email::OPT_FOOTER, '' ) ); ?></textarea>
							<p class="d2gc-setting__description">
								<?php
								echo esc_html__( 'Shown below every e-mail, e.g. your contact details. E-mail addresses and links become clickable, simple HTML is allowed. Empty = no footer.', 'doctor2go-connect' );
								if ( $d2gc_has_translations ) {
									echo ' ' . esc_html__( 'After saving, translate it with your multilingual plugin (Polylang: Languages → Translations, WPML: String Translation).', 'doctor2go-connect' );
								}
								?>
							</p>
						</div>
						<?php
						$d2gc_toggle(
							D2GC_Email::OPT_WRAP_ALL,
							__( 'Use this layout for all e-mails of the website', 'doctor2go-connect' ),
							__( 'Also for e-mails of other plugins (e.g. Contact Form 7) and of WordPress itself (e.g. password reset). E-mails that already have their own layout stay as they are.', 'doctor2go-connect' )
						);
						if ( defined( 'WPCF7_VERSION' ) ) {
							?>
							<div class="d2gc-setting__description">
								<p><strong><?php echo esc_html__( 'Contact Form 7', 'doctor2go-connect' ); ?></strong></p>
								<ul style="list-style: disc; padding-left: 1.5em;">
									<li><?php echo esc_html__( 'With the switch on, the e-mails of all forms get this layout and footer automatically, nothing to change per form.', 'doctor2go-connect' ); ?></li>
									<li><?php echo esc_html__( 'Form → Mail tab, "Use HTML content type": ticked, you can use HTML in the message body (e.g. <strong>, links). Not ticked, the message is plain text; line breaks stay and e-mail addresses and links become clickable.', 'doctor2go-connect' ); ?></li>
									<li><?php echo esc_html__( 'Only write the message itself in the message body, no complete HTML page with its own layout: such an e-mail keeps its own layout and gets no footer.', 'doctor2go-connect' ); ?></li>
									<li><?php echo esc_html__( 'The footer is in the language of the page on which the form was sent.', 'doctor2go-connect' ); ?></li>
								</ul>
							</div>
							<?php
						}
						if ( isset( $GLOBALS['wp_better_emails'] ) ) {
							?>
							<p class="d2gc-setting__description"><strong><?php echo esc_html__( 'WP Better Emails is active: deactivate it before you switch this on, otherwise e-mails can get two layouts.', 'doctor2go-connect' ); ?></strong></p>
							<?php
						}
						?>
					</div>
				</section>
			</div>
		</div>

		<?php /* ##########  SECURITY  ########## */ ?>
		<div class="d2gc-panel" id="d2gc-panel-security" role="tabpanel" data-tab="security">
			<div class="d2gc-grid">
				<section class="d2gc-card d2gc-card--wide">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'ALTCHA spam protection', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'This plugin is compatible with ALTCHA, a privacy-friendly alternative to Google reCAPTCHA.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<div class="d2gc-info">
							<p>
								<strong><?php echo esc_html__( 'Status:', 'doctor2go-connect' ); ?></strong>
								<?php
								echo shortcode_exists( 'altcha' )
									? esc_html__( 'ALTCHA is active.', 'doctor2go-connect' )
									: esc_html__( 'ALTCHA is not installed or not active.', 'doctor2go-connect' );
								?>
							</p>
							<ul>
								<li><?php echo esc_html__( 'You only need the settings of the ALTCHA plugin itself, nothing has to be set here. The login, registration and password reset forms of this plugin show the ALTCHA widget automatically.', 'doctor2go-connect' ); ?></li>
								<li><?php echo esc_html__( 'Depending on your theme, different ALTCHA settings might be needed (for example which forms or pages are protected).', 'doctor2go-connect' ); ?></li>
								<li><strong><?php echo esc_html__( 'Recommended: always protect the doctor detail pages with ALTCHA, they contain many forms (booking, e-mail advice, walk-in).', 'doctor2go-connect' ); ?></strong></li>
							</ul>
						</div>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Google reCAPTCHA', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Create a Google reCAPTCHA account specifically for your website and enter the generated keys into the appropriate settings within your site’s configuration.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php
						$d2gc_field( 'd2gc_recaptcha_site_key', __( 'site key', 'doctor2go-connect' ) );
						$d2gc_field( 'd2gc_recaptcha_secret_key', __( 'secret key', 'doctor2go-connect' ), '', 'password' );
						$d2gc_toggle( 'd2gc_deactivate_recapctha_script', __( 'Deactivate loading google recaptcha script', 'doctor2go-connect' ), __( 'You can deactivate the loading from the Google recaptcha script  if necessary, particularly if it is already being loaded from another source.', 'doctor2go-connect' ) );
						?>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Two-factor authentication', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Install the "Solid Security Basic" plugin and configure two-factor authentication (2FA) for all individuals with access to the user accounts. This is can be crucial to ensure the highest level of security for sensitive patient data.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php $d2gc_toggle( 'd2gc_activate_2fa_link', __( 'I have installed "Solid Security Basic" and I have activated 2FA', 'doctor2go-connect' ) ); ?>
					</div>
				</section>
			</div>
		</div>

		<?php /* ##########  ADVANCED  ########## */ ?>
		<div class="d2gc-panel" id="d2gc-panel-advanced" role="tabpanel" data-tab="advanced">
			<div class="d2gc-grid">
				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Special settings', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Site wide options, use with care.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php
						$d2gc_toggle( 'd2gc_use_imgix', __( 'Use imgix image processing', 'doctor2go-connect' ), __( 'Please find more info\'s about imigix on their website.', 'doctor2go-connect' ) );
						?>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Newsletter', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Works with the Newsletter plugin.', 'doctor2go-connect' ); ?> <a href="https://www.thenewsletterplugin.com/" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Read more', 'doctor2go-connect' ); ?></a></p>
					</header>
					<div class="d2gc-card__body">
						<?php if ( class_exists( 'TNP' ) ) { ?>
							<?php $d2gc_toggle( 'd2gc_newsletter_signup', __( 'Newsletter sign up in the consult forms', 'doctor2go-connect' ), __( 'Shows a checkbox "I want to sign up for the newsletter" below the terms in the video consult, walk-in and e-mail advice forms. Double opt-in and the confirmation e-mail follow the settings of the Newsletter plugin.', 'doctor2go-connect' ) ); ?>
							<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=newsletter_subscription_options' ) ); ?>"><?php echo esc_html__( 'Newsletter subscription settings', 'doctor2go-connect' ); ?></a></p>
						<?php } else { ?>
							<?php // a disabled checkbox is not submitted, so saving the settings switches the option off ?>
							<div class="d2gc-setting d2gc-setting--toggle">
								<label class="d2gc-toggle" for="d2gc_newsletter_signup">
									<input type="checkbox" id="d2gc_newsletter_signup" value="1" disabled>
									<span class="d2gc-toggle__slider" aria-hidden="true"></span>
								</label>
								<div class="d2gc-setting__text">
									<label for="d2gc_newsletter_signup" class="d2gc-setting__title"><?php echo esc_html__( 'Newsletter sign up in the consult forms', 'doctor2go-connect' ); ?></label>
									<p class="d2gc-setting__description"><?php echo esc_html__( 'The Newsletter plugin is not installed or not active. Activate it to use this option.', 'doctor2go-connect' ); ?></p>
								</div>
							</div>
							<p><a class="button button-secondary" href="https://wordpress.org/plugins/newsletter/" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Newsletter plugin on wordpress.org', 'doctor2go-connect' ); ?></a></p>
						<?php } ?>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Lead boxes', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Boxes where visitors leave their e-mail address to receive a link by e-mail (see Leads). Each box only appears when it is switched on.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php
						$d2gc_toggle( D2GC_Lead_Form::OPT_DOCTOR, __( 'Lead box on doctor pages', 'doctor2go-connect' ), __( 'A small box in the corner of the doctor pages, after the visitor did nothing for a while. The visitor receives a link to this doctor by e-mail.', 'doctor2go-connect' ) );

						$d2gc_timing   = D2GC_Lead_Form::doctor_popup_timing();
						$d2gc_defaults = D2GC_Lead_Form::doctor_default_texts();
						$d2gc_lead_fields = array(
							array( D2GC_Lead_Form::OPT_DOCTOR_DELAY, __( 'Seconds without activity before the box appears', 'doctor2go-connect' ), 'number', (string) $d2gc_timing['delay'] ),
							array( D2GC_Lead_Form::OPT_DOCTOR_DAYS, __( 'Days the box stays away after it was closed or sent', 'doctor2go-connect' ), 'number', (string) $d2gc_timing['popup_days'] ),
							array( D2GC_Lead_Form::DOCTOR_TEXTS['title'], __( 'Title', 'doctor2go-connect' ), 'text', $d2gc_defaults['title'] ),
							array( D2GC_Lead_Form::DOCTOR_TEXTS['text'], __( 'Text', 'doctor2go-connect' ), 'textarea', $d2gc_defaults['text'] ),
							array( D2GC_Lead_Form::DOCTOR_TEXTS['button'], __( 'Button', 'doctor2go-connect' ), 'text', $d2gc_defaults['button'] ),
						);
						foreach ( $d2gc_lead_fields as $d2gc_lead_field ) {
							list( $d2gc_name, $d2gc_title, $d2gc_type, $d2gc_placeholder ) = $d2gc_lead_field;
							?>
							<div class="d2gc-setting">
								<label for="<?php echo esc_attr( $d2gc_name ); ?>" class="d2gc-setting__title"><?php echo esc_html( $d2gc_title ); ?></label>
								<?php if ( 'textarea' === $d2gc_type ) { ?>
									<textarea class="large-text d2gc-input" rows="3" name="<?php echo esc_attr( $d2gc_name ); ?>" id="<?php echo esc_attr( $d2gc_name ); ?>" placeholder="<?php echo esc_attr( $d2gc_placeholder ); ?>"><?php echo esc_textarea( get_option( $d2gc_name, '' ) ); ?></textarea>
								<?php } else { ?>
									<input class="<?php echo 'number' === $d2gc_type ? 'small-text' : 'regular-text'; ?> d2gc-input" type="<?php echo esc_attr( $d2gc_type ); ?>" <?php echo 'number' === $d2gc_type ? 'min="0" step="1"' : ''; ?> name="<?php echo esc_attr( $d2gc_name ); ?>" id="<?php echo esc_attr( $d2gc_name ); ?>" value="<?php echo esc_attr( get_option( $d2gc_name, '' ) ); ?>" placeholder="<?php echo esc_attr( $d2gc_placeholder ); ?>" autocomplete="off">
								<?php } ?>
							</div>
							<?php
						}
						?>
						<p class="d2gc-setting__description">
							<?php
							echo esc_html__( 'Empty fields use the default text shown in grey.', 'doctor2go-connect' );
							if ( $d2gc_has_translations ) {
								echo ' ' . esc_html__( 'Texts you enter can be translated with your multilingual plugin (Polylang: Languages → Translations).', 'doctor2go-connect' );
							}
							?>
						</p>
						<?php
						/**
						 * More lead box settings of other plugins. Register their options in the group "d2gc-option-group".
						 *
						 * @param callable $toggle function( $option_name, $title, $description = '' ) for a switch row
						 */
						do_action( 'd2gc_settings_lead_boxes', $d2gc_toggle );
						?>
					</div>
				</section>

				<section class="d2gc-card">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Troubleshooting', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'Only enable while investigating an issue.', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php $d2gc_toggle( 'd2gc_debug', __( 'Activate debug logging', 'doctor2go-connect' ), __( 'Writes extra details to the PHP error log when a request fails (e.g. the written consultation form). Only enable temporarily while investigating an issue.', 'doctor2go-connect' ) ); ?>
					</div>
				</section>

				<section class="d2gc-card d2gc-card--wide">
					<header class="d2gc-card__header">
						<h2><?php echo esc_html__( 'Doctor sync log', 'doctor2go-connect' ); ?></h2>
						<p><?php echo esc_html__( 'The last 50 requests from doctor2go.online to the doctor sync and doctor status URLs, newest first. With "Activate debug logging" on, the full request is stored too (hash, keys and passwords shortened).', 'doctor2go-connect' ); ?></p>
					</header>
					<div class="d2gc-card__body">
						<?php $d2gc_sync_log = D2GC_Rest::get_log(); ?>
						<?php if ( empty( $d2gc_sync_log ) ) { ?>
							<p><?php echo esc_html__( 'No requests yet.', 'doctor2go-connect' ); ?></p>
						<?php } else { ?>
							<div class="d2gc-log">
								<table class="widefat striped">
									<thead>
										<tr>
											<th><?php echo esc_html__( 'Time', 'doctor2go-connect' ); ?></th>
											<th><?php echo esc_html__( 'Status', 'doctor2go-connect' ); ?></th>
											<th><?php echo esc_html__( 'Result', 'doctor2go-connect' ); ?></th>
											<th><?php echo esc_html__( 'Doctor', 'doctor2go-connect' ); ?></th>
											<th><?php echo esc_html__( 'Request', 'doctor2go-connect' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $d2gc_sync_log as $d2gc_entry ) { ?>
											<tr>
												<td><?php echo esc_html( $d2gc_entry['time'] ?? '' ); ?></td>
												<td><strong><?php echo esc_html( $d2gc_entry['status'] ?? '' ); ?></strong><br><code><?php echo esc_html( $d2gc_entry['code'] ?? '' ); ?></code></td>
												<td><?php echo esc_html( $d2gc_entry['result'] ?? '' ); ?></td>
												<td><?php echo esc_html( $d2gc_entry['user_email'] ?? '' ); ?><br><code><?php echo esc_html( $d2gc_entry['wcc_user_id'] ?? '' ); ?></code></td>
												<td>
													<?php echo esc_html( ( $d2gc_entry['route'] ?? 'doctor-sync' ) . ' · ' . ( $d2gc_entry['method'] ?? '' ) . ' · ' . ( $d2gc_entry['content_type'] ?: '-' ) . ' · ' . ( $d2gc_entry['body_bytes'] ?? 0 ) . ' bytes · IP ' . ( $d2gc_entry['ip'] ?? '' ) . ' · signature: ' . ( $d2gc_entry['signature'] ?? 'old' ) ); ?><br>
													<span class="description"><?php echo esc_html( $d2gc_entry['keys'] ?? '' ); ?></span>
													<?php if ( isset( $d2gc_entry['payload'] ) ) { ?>
														<details>
															<summary><?php echo esc_html__( 'Request and response', 'doctor2go-connect' ); ?></summary>
															<pre><?php echo esc_html( wp_json_encode( array( 'request' => $d2gc_entry['payload'], 'response' => $d2gc_entry['response'] ?? null ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); ?></pre>
														</details>
													<?php } ?>
												</td>
											</tr>
										<?php } ?>
									</tbody>
								</table>
							</div>
						<?php } ?>
					</div>
				</section>
			</div>
		</div>

		<div class="d2gc-savebar">
			<?php submit_button( null, 'primary', 'submit', false ); ?>
		</div>
	</form>

	<?php if ( $d2gc_has_translations ) { ?>
		<?php /* ##########  TRANSLATIONS (outside the form, AJAX)  ########## */ ?>
		<div class="d2gc-panel" id="d2gc-panel-translations" role="tabpanel" data-tab="translations">
			<section class="d2gc-card" id="d2gc-translations" data-nonce="<?php echo esc_attr( wp_create_nonce( 'd2gc_translations' ) ); ?>">
				<header class="d2gc-card__header">
					<h2><?php echo esc_html__( 'Translations of doctor profiles', 'doctor2go-connect' ); ?></h2>
					<p>
						<?php echo esc_html__( 'Doctor data that is the same in every language (contact details, prices, booking rules, vacation periods, profile picture, specialties, languages and country) is kept the same in all translations when a profile is saved.', 'doctor2go-connect' ); ?>
						<?php echo esc_html__( 'Here you can check existing doctors and align their translations. The most recently edited translation of a doctor is used as the source. The publication status is not changed.', 'doctor2go-connect' ); ?>
					</p>
				</header>
				<div class="d2gc-card__body">
					<p class="d2gc-actions">
						<button type="button" class="button" id="d2gc-translations-check"><?php echo esc_html__( 'Check translations', 'doctor2go-connect' ); ?></button>
						<button type="button" class="button button-primary" id="d2gc-translations-align" disabled><?php echo esc_html__( 'Align all', 'doctor2go-connect' ); ?></button>
						<span class="spinner" id="d2gc-translations-spinner"></span>
					</p>
					<div id="d2gc-translations-result" aria-live="polite"></div>
				</div>
			</section>
		</div>
	<?php } ?>
</div>
