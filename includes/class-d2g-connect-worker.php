<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class D2gConnect_Worker {

    /**
     * Sync a single doctor profile with latest availability data
     * and apply the same operational meta to all linked translations.
     *
     * @param int $doctor_id
     * @return void
     */
    public function sync_single_doctor( $doctor_id ) {
        $doctor_id = absint( $doctor_id );

        if ( ! $doctor_id || d2gc_name( 'doctor' ) !== get_post_type( $doctor_id ) ) {
            return;
        }

        $docKey = get_post_meta( $doctor_id, d2gc_name( 'user_key' ), true );

        if ( ! $docKey ) {
            return;
        }

        $profile = new \D2GC_Profile_Data( get_post( $doctor_id ) );
        $availabilityDataJson = $profile->d2gc_get_availability_data( $docKey );

        if ( ! $availabilityDataJson ) {
            return;
        }

        $availabilityDataObj = json_decode( $availabilityDataJson );

        if ( empty( $availabilityDataObj ) || ! is_object( $availabilityDataObj ) ) {
            return;
        }

        $timecode = time();

        $user_has_inloop = ! empty( $availabilityDataObj->user_has_inloop );
        $user_is_active  = ! empty( $availabilityDataObj->user_is_active );
        $walk_in_check   = ( $user_has_inloop && $user_is_active ) ? 1 : 0;

        $meta_updates = array(
            d2gc_name( 'walk_in' ) => $walk_in_check,
            d2gc_name( 'last_synced' ) => current_time( 'mysql' ),
            d2gc_name( 'timecode' ) => $timecode,
        );

        // no slots, or an error from WCC (then availabilities is an object with a message instead of a list)
        if ( empty( $availabilityDataObj->availabilities ) || ! is_array( $availabilityDataObj->availabilities ) ) {
            $meta_updates[ d2gc_name( 'availability_check' ) ] = 0;
            $meta_updates[ d2gc_name( 'first_availability' ) ] = 0;
            $meta_updates[ d2gc_name( 'tariffs_text' ) ]            = 0;
        } else {
            $meta_updates[ d2gc_name( 'availability_check' ) ] = 1;

            $first = $profile->d2gc_get_first_avialibility( $availabilityDataObj->availabilities, 'date' );
            $meta_updates[ d2gc_name( 'first_availability' ) ] = $first ? wp_strip_all_tags( $first ) : 0;

            $tariffs   = $profile->d2gc_get_tariffs( $availabilityDataObj->availabilities );
            $tariffStr = d2gc_get_tariff_string( $tariffs );

            $meta_updates[ d2gc_name( 'tariffs_text' ) ] = $tariffs ? $tariffStr : 0;
        }

        $doctor_ids = $this->get_doctor_translation_ids( $doctor_id );

        foreach ( $doctor_ids as $linked_doctor_id ) {
            foreach ( $meta_updates as $meta_key => $meta_value ) {
                update_post_meta( $linked_doctor_id, $meta_key, $meta_value );
            }
        }
    }

    /**
     * Get source doctor + all linked translation IDs.
     *
     * @param int $doctor_id
     * @return int[]
     */
    private function get_doctor_translation_ids( $doctor_id ) {
        return \D2GC_Translations::get_post_translation_ids( $doctor_id );
    }
}