<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template, loaded inside a plugin function; the variable names are used by template overrides in themes
/**
 * Doctor Single Content Template
 *
 * This template can be overridden by copying it to yourtheme/d2g-connect/content-single-d2g_doctor.php.
 *
 * HOWEVER, on occasion d2g-connect will need to update template files and you (the theme developer).
 * will need to copy the new files to your theme to maintain compatibility. We try to do this.
 * as little as possible, but it does happen. When this occurs the version of the template file will.
 * be bumped and the readme will list any important changes.
 *
 * @see     https://plugin.doctor2go.online/docs/template-structure/
 * @author  Webcamconsult
 * @package d2g-connect
 * @since   1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $d2g_profile_data;
//
// patient data
//
$patient        = wp_get_current_user();
$patient_meta   = get_user_meta( $patient->ID );
$location_check = $d2g_profile_data->doctor_meta['locations_to_go'];
$post_ID		 = $d2g_profile_data->doctor_profile_ID;

?>

<article id="doctor_wrapper_v3" class="doctor_detail_v3 type-d2g_doctor  doc_details">
	<div id="content_wrapper">
		<div class="top mt-4 mt-md-5 mb-2 mb-md-5 <?php echo esc_attr(apply_filters('bootscore/class/container', 'container', 'single')); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of the Bootscore theme ?>">
            <div id="top_content" class="site-content card ">
                <div class="card-body position-relative">
                    <div class="position-absolute top-0 end-0 m-3"><?php do_action('d2gc_like_button', $post_ID);?></div>
                    <?php // phone header (above the picture); the desktop header sits next to it in #intro ?>
                        <header class="d-md-none pe-5 mb-3">
                            <h1 class="entry-title text-primary fw-semibold mb-1"><?php the_title(); ?></h1>
                            <?php if ( $d2g_profile_data->specialties !== false ) { ?>
                                <h2 class="specialties text-primary fs-6 fw-normal mb-0">
                                    <?php foreach ($d2g_profile_data->specialties as $specialty){ ?>
                                        <span><?php echo esc_html($specialty->name); ?></span>
                                    <?php } ?>
                                </h2>
                            <?php } ?>
                        </header>
                    <div class="row align-items-center">
                        <div class="col-4 col-sm-3">
                            <?php
                            // imgix parameters only when imgix is on; otherwise the square image size
                            $profile_pic = ( 1 == get_option( 'd2gc_use_imgix' ) )
                                ? $d2g_profile_data->feat_pic_full . '&w=230&h=230&fit=crop&crop=faces'
                                : $d2g_profile_data->feat_pic_square;
                            ?>
                            <figure class="mb-0"><img class="profile_pic shadow" src="<?php echo esc_url( $profile_pic ); ?>" alt="<?php the_title_attribute(); ?>"></figure>
                        </div>
                        <div class="col-8 col-sm-9" id="intro">
                            <div class="inner_wrapper">
                                    <header class="d-none d-md-block pe-5 mb-3">
                                        <h1 class="entry-title text-primary fw-semibold mb-1"><?php the_title(); ?></h1>
                                        <?php if ( $d2g_profile_data->specialties !== false ) { ?>
                                            <h2 class="specialties text-primary fs-5 fw-normal mb-0">
                                                <?php foreach ($d2g_profile_data->specialties as $specialty){ ?>
                                                    <span><?php echo esc_html($specialty->name); ?></span>
                                                <?php } ?>
                                            </h2>
                                        <?php } ?>
                                    </header>
                                <div id="short_info" class="fs-6">
                                    <?php do_action( 'd2gc_info_box', 'detail', 'col-2', '', 'top' ); ?>
                                </div>
                                
                            </div>
                        </div>
                    </div>
                    <h3 class="mt-4 mb-0 opener text-primary fs-6 fw-semibold"><?php echo esc_html__( 'About this doctor', 'doctor2go-connect' ); ?><span class="icon d2cif-Arrow-small-down"></span></h3>
                    <div class="simple_hide">
                        <div class="row pt-3">
                            <div class="col-sm-3"></div>
                            <div class="col-sm-9">
                                <div id="bio" class="mb-5">
                                    <?php the_content() ?>
                                </div>
                                <div id="exp_edu"><?php do_action( 'd2gc_doctor_extended_info' ); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
		<div class="entry-wrapper">
			<div id="main_content" class="site-content <?php echo esc_attr(apply_filters('bootscore/class/container', 'container', 'single')); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of the Bootscore theme ?> <?php echo esc_attr(apply_filters('bootscore/class/content/spacer', 'pt-3 pb-5', 'single')); ?>">
				<h2 class="text-primary d-flex align-items-center fw-semibold mb-3">
					<?php echo esc_html__( 'Consultation offers', 'doctor2go-connect' ); ?>&nbsp;&nbsp;
					<a href="#info_content" class="d2g-modal-trigger info_link text-decoration-none" aria-label="<?php echo esc_attr__( 'More info about the consultation types', 'doctor2go-connect' ); ?>">
						<span class="d2cif-Info-line icon"></span>
					</a>
				</h2>
				<!--ACTION HOOK CONSULTANCY TABS (?consult=video|email|walkin opens that tab, see d2g-public.js)-->
				<?php do_action( 'd2gc_doctor_consultancy_tabs' ); ?>
			</div>
		</div>
	</div>
	<?php do_action( 'd2gc_back_to_overview' ); ?>
</article>
<?php
$d2g_physician_schema = function_exists( 'd2gc_get_doctor_physician_schema' ) ? d2gc_get_doctor_physician_schema( $d2g_profile_data ) : false;
if ( $d2g_physician_schema ) :
    ?>
    <script type="application/ld+json">
        <?php
        echo wp_json_encode(
            array_merge( array( '@context' => 'https://schema.org' ), $d2g_physician_schema ),
            JSON_UNESCAPED_SLASHES
        );
        ?>
    </script>
<?php endif; ?>