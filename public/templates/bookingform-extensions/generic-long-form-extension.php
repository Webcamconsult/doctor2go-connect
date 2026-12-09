<?php if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template, loaded inside a plugin function; the variable names are used by template overrides in themes
// Intake fields of the booking form for the long generic intake (medofenic_advice): the same fields and texts as the
// long generic e-mail advice form (email-advice/generic-medofenic-email-form.php). The ids are the booking ids that
// doctor2go-booking.js reads; images go through the hidden bookingdermapic fields, PDFs are sent as file_X_base64.
?>
<div class="card mb-5">
    <div class="card-body">
        <legend class="fs-5 mb-3">
            <strong><?php echo esc_html__( 'About your complaint', 'doctor2go-connect' ); ?></strong>
        </legend>
        <div class="mb-3">
            <label for="booking_beschrijf_de_klacht" class="form-label">
                <?php echo esc_html__( 'Describe the complaint', 'doctor2go-connect' ); ?> *
            </label>
            <textarea id="booking_beschrijf_de_klacht" name="complaint_description" class="form-control myrequired" rows="3" placeholder="<?php echo esc_attr__( 'For example: itchy red spots or bumps...', 'doctor2go-connect' ); ?>"></textarea>
        </div>
        <!-- images -->
        <fieldset class="mb-4">
            <legend class="fs-5 mb-3">
                <strong><?php echo esc_html__( 'Image uploads (optional), allowed files types: JPG, PNG, GIF ', 'doctor2go-connect' ); ?></strong>
            </legend>
            <div class="row mb-3">
                <?php
                $image_labels = array( 1 => __( 'Upload image 1', 'doctor2go-connect' ), 2 => __( 'Upload image 2', 'doctor2go-connect' ), 3 => __( 'Upload image 3', 'doctor2go-connect' ) );
                foreach ( $image_labels as $i => $image_label ) {
                    ?>
                    <div class="col-md-4">
                        <label for="booking_image_<?php echo esc_attr( $i ); ?>" class="form-label"><?php echo esc_html( $image_label ); ?></label>
                        <input class="form-control" type="file" name="booking_image_<?php echo esc_attr( $i ); ?>" id="booking_image_<?php echo esc_attr( $i ); ?>" accept="image/*,android/allowCamera">
                    </div>
                <?php } ?>
            </div>
        </fieldset>
        <!-- files (pdf) -->
        <fieldset class="mb-4">
            <legend class="fs-5 mb-3">
                <strong><?php echo esc_html__( 'PDF file uploads, max 1.5mb / per file (optional)', 'doctor2go-connect' ); ?></strong>
            </legend>
            <div class="row mb-3">
                <?php
                $file_labels = array( 1 => __( 'Upload file 1', 'doctor2go-connect' ), 2 => __( 'Upload file 2', 'doctor2go-connect' ), 3 => __( 'Upload file 3', 'doctor2go-connect' ) );
                foreach ( $file_labels as $i => $file_label ) {
                    ?>
                    <div class="col-md-4">
                        <label for="booking_file_<?php echo esc_attr( $i ); ?>" class="form-label"><?php echo esc_html( $file_label ); ?></label>
                        <input class="form-control" type="file" name="booking_file_<?php echo esc_attr( $i ); ?>" id="booking_file_<?php echo esc_attr( $i ); ?>" accept="application/pdf">
                    </div>
                <?php } ?>
            </div>
        </fieldset>
        <!-- medical history -->
        <legend class="fs-5 mb-3">
            <strong><?php echo esc_html__( 'Known medical conditions and current treatments', 'doctor2go-connect' ); ?></strong>
        </legend>
        <div class="mb-3">
            <label for="booking_history" class="form-label">
                <?php echo esc_html__( 'Please mention any important known medical conditions and current treatments.', 'doctor2go-connect' ); ?> *
            </label>
            <textarea id="booking_history" name="medical_history" class="form-control myrequired" rows="3" placeholder="<?php echo esc_attr__( 'For example: diabetes, high blood pressure, thyroid disorders, anticoagulant treatment, or any other important ongoing treatments.', 'doctor2go-connect' ); ?>"></textarea>
        </div>
        <input readonly type="hidden" id="bookingdermapic1" name="bookingdermapic1" value="">
        <input readonly type="hidden" id="bookingdermapic2" name="bookingdermapic2" value="">
        <input readonly type="hidden" id="bookingdermapic3" name="bookingdermapic3" value="">
    </div>
</div>
