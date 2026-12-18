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
        $availabilityDataObj = json_decode( (string) $profile->d2gc_get_availability_data( $docKey ) );

        self::save_availability_meta( $doctor_id, $availabilityDataObj, $profile );
    }

    /**
     * Stores the availability of a doctor on the doctor and all its translations. The only place where these fields
     * are written: by the sync above and when the booking calendar loads (d2gc_load_availability_data()).
     *
     * No answer from doctor2go.online (e.g. it is down) = no slots and no walk-in: the doctor shows as not available
     * instead of offering an empty calendar. The next sync after it is back sets the doctor available again.
     *
     * Also stores which kinds of slots there are, for the consult type filter (d2gc_consult_type_meta_query()):
     * d2gc_has_video_slots (slot without location) and d2gc_has_physical_slots (slot at a location).
     * d2gc_availability_check stays "any slot": other code reads it.
     *
     * And for the structured data of the doctor page (d2gc_get_doctor_physician_schema()), per kind the lowest and
     * highest slot price with its currency: d2gc_video_price_low / _high / d2gc_video_currency and the same with
     * physical_, plus the practices of the physical slots: d2gc_physical_locations (name, address).
     *
     * @param int                $doctor_id
     * @param object|null        $availability answer of doctor2go.online (availabilities, user_has_inloop, user_is_active)
     * @param \D2GC_Profile_Data $profile
     * @return array walk_in (bool), tariffs_text (string, '' without slots), slots (array, empty without slots)
     */
    public static function save_availability_meta( $doctor_id, $availability, $profile ) {
        $availability = is_object( $availability ) ? $availability : (object) array();
        $walk_in = ! empty( $availability->user_has_inloop ) && ! empty( $availability->user_is_active );

        // no slots, or an error from WCC (then availabilities is an object with a message instead of a list)
        $slots = ( ! empty( $availability->availabilities ) && is_array( $availability->availabilities ) ) ? $availability->availabilities : array();

        $has_video    = false;
        $has_physical = false;
        foreach ( $slots as $slot ) {
            if ( empty( $slot->location ) ) {
                $has_video = true;
            } else {
                $has_physical = true;
            }
        }

        $tariffs_text = '';
        $first        = '';
        if ( $slots ) {
            $tariffs = $profile->d2gc_get_tariffs( $slots );
            // made from the answer of doctor2go.online: cleaned before they are stored
            $tariffs_text = wp_kses_post( d2gc_get_tariff_string( $tariffs ) );
            $first        = sanitize_text_field( (string) $profile->d2gc_get_first_avialibility( $slots, 'date' ) );
        }

        $video_slots    = array();
        $physical_slots = array();
        $locations      = array();
        foreach ( $slots as $slot ) {
            if ( empty( $slot->location ) ) {
                $video_slots[] = $slot;
                continue;
            }
            $physical_slots[] = $slot;
            $name             = sanitize_text_field( (string) ( $slot->location->location_name ?? '' ) );
            $address          = sanitize_text_field( (string) ( $slot->location->location_full_adress_url ?? '' ) );
            if ( '' !== $name || '' !== $address ) {
                $locations[ $name . '|' . $address ] = array(
                    'name'    => $name,
                    'address' => $address,
                );
            }
        }
        $video_prices    = self::slot_price_range( $video_slots );
        $physical_prices = self::slot_price_range( $physical_slots );

        $meta_updates = array(
            d2gc_name( 'walk_in' )             => $walk_in ? 1 : 0,
            d2gc_name( 'availability_check' )  => $slots ? 1 : 0,
            d2gc_name( 'has_video_slots' )     => $has_video ? 1 : 0,
            d2gc_name( 'has_physical_slots' )  => $has_physical ? 1 : 0,
            d2gc_name( 'first_availability' )  => '' !== $first ? $first : 0,
            d2gc_name( 'tariffs_text' )        => '' !== $tariffs_text ? $tariffs_text : 0,
            d2gc_name( 'video_price_low' )     => $video_prices['low'],
            d2gc_name( 'video_price_high' )    => $video_prices['high'],
            d2gc_name( 'video_currency' )      => $video_prices['currency'],
            d2gc_name( 'physical_price_low' )  => $physical_prices['low'],
            d2gc_name( 'physical_price_high' ) => $physical_prices['high'],
            d2gc_name( 'physical_currency' )   => $physical_prices['currency'],
            d2gc_name( 'physical_locations' )  => array_slice( array_values( $locations ), 0, 20 ),
            d2gc_name( 'last_synced' )         => current_time( 'mysql' ), // site time, see D2gConnect_Cron
            d2gc_name( 'timecode' )            => time(),
        );

        foreach ( \D2GC_Translations::get_post_translation_ids( $doctor_id ) as $linked_doctor_id ) {
            foreach ( $meta_updates as $meta_key => $meta_value ) {
                update_post_meta( $linked_doctor_id, $meta_key, $meta_value );
            }
        }

        return array(
            'walk_in'      => $walk_in,
            'tariffs_text' => $tariffs_text,
            'slots'        => $slots,
        );
    }

    /**
     * Lowest and highest price of time slots, in the currency of the lowest price (other currencies are left out).
     *
     * @param array $slots time slots of doctor2go.online (payment_price, payment_currency)
     * @return array low (float), high (float), currency (string); 0, 0, '' without a valid price
     */
    private static function slot_price_range( $slots ) {
        $prices = array();
        foreach ( $slots as $slot ) {
            $price = (float) ( $slot->payment_price ?? 0 );
            $code  = strtoupper( sanitize_text_field( (string) ( $slot->payment_currency ?? '' ) ) );
            if ( $price > 0 && preg_match( '/^[A-Z]{3}$/', $code ) ) {
                $prices[ $code ][] = $price;
            }
        }
        $range = array( 'low' => 0, 'high' => 0, 'currency' => '' );
        foreach ( $prices as $code => $list ) {
            if ( '' === $range['currency'] || min( $list ) < $range['low'] ) {
                $range = array( 'low' => min( $list ), 'high' => max( $list ), 'currency' => $code );
            }
        }
        return $range;
    }
}
