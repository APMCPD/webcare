<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function webcare_register_quarterly_report_route() {
    try {
        if ( ! apply_filters( 'webcare_quarterly_report_endpoint', true ) ) {
            return;
        }
        register_rest_route( 'webcare/v1', '/quarterly-report', [
            'methods'             => 'POST',
            'permission_callback' => 'webcare_quarterly_report_permission',
            'callback'            => 'webcare_rest_quarterly_report',
        ] );
        // WordPress checks JSON syntax before the route permission callback.
        add_filter( 'rest_pre_dispatch', 'webcare_quarterly_report_before_json', 10, 3 );
    } catch ( \Throwable $e ) {
        return;
    }
}

function webcare_quarterly_report_permission( $request ) {
    return webcare_signed_push_permission( $request, '/webcare/v1/quarterly-report' );
}

function webcare_quarterly_report_before_json( $result, $server, $request ) {
    if ( null === $result && 'POST' === $request->get_method() && '/webcare/v1/quarterly-report' === strtolower( rtrim( $request->get_route(), '/' ) ) ) {
        $permission = webcare_quarterly_report_permission( $request );
        if ( true !== $permission ) {
            return $permission;
        }
        if ( strlen( $request->get_body() ) > 65536 ) {
            return webcare_quarterly_report_invalid();
        }
    }
    return $result;
}

function webcare_quarterly_report_invalid() {
    return new WP_Error( 'webcare_quarterly_report_invalid', __( 'The quarterly report could not be read.', 'webcare' ), [ 'status' => 400 ] );
}

function webcare_quarterly_report_text( $item, $field, $limit = 0 ) {
    if ( ! isset( $item->$field ) || ! is_string( $item->$field ) ) {
        throw new UnexpectedValueException();
    }
    $text = wp_strip_all_tags( $item->$field );
    $text = in_array( $field, [ 'summary', 'body' ], true ) ? sanitize_textarea_field( $text ) : sanitize_text_field( $text );
    // PCRE counts Unicode characters even on hosts without mbstring.
    if ( $limit && preg_match( '/^.{0,' . $limit . '}/us', $text, $matches ) ) {
        return $matches[0];
    }
    return $text;
}

function webcare_quarterly_report_rows( $data, $field, $max, $fields ) {
    $rows = property_exists( $data, $field ) ? $data->$field : [];
    if ( ! is_array( $rows ) || count( $rows ) > $max ) {
        throw new UnexpectedValueException();
    }
    $result = [];
    foreach ( $rows as $item ) {
        if ( ! is_object( $item ) ) {
            throw new UnexpectedValueException();
        }
        $row = [];
        foreach ( $fields as $name => $limit ) {
            $row[ $name ] = webcare_quarterly_report_text( $item, $name, $limit );
        }
        if ( 'lights' === $field && ( ! in_array( $item->key, [ 'find', 'engage', 'safe' ], true ) || ! in_array( $item->light, [ 'green', 'amber', 'red', 'grey' ], true ) ) ) {
            continue;
        }
        if ( 'todo' === $field && ! in_array( $item->who, [ 'us', 'look', 'you', 'provider', 'developer' ], true ) ) {
            throw new UnexpectedValueException();
        }
        $result[] = $row;
    }
    return $result;
}

function webcare_rest_quarterly_report( $request ) {
    try {
        $raw = $request->get_body();
        if ( ! is_string( $raw ) || strlen( $raw ) > 65536 ) {
            return webcare_quarterly_report_invalid();
        }
        $data = json_decode( $raw );
        if ( ! isset( $data->version, $data->generated_at, $data->report_id ) || 1 !== $data->version
            || ! is_int( $data->generated_at ) || $data->generated_at < 1 || $data->generated_at > time() + DAY_IN_SECONDS
            || ! is_int( $data->report_id ) || $data->report_id < 1 ) {
            return webcare_quarterly_report_invalid();
        }
        $date = $data->checked_on ?? '';
        $new  = [
            'version'      => 1,
            'generated_at' => $data->generated_at,
            'report_id'    => $data->report_id,
            'period'       => webcare_quarterly_report_text( $data, 'period', 60 ),
            'checked_on'   => is_string( $date ) && preg_match( '/^(\d{4})-(\d{2})-(\d{2})\z/', $date, $m ) && checkdate( $m[2], $m[3], $m[1] ) ? $date : '',
            'summary'      => webcare_quarterly_report_text( $data, 'summary', 2000 ),
            'lights'       => webcare_quarterly_report_rows( $data, 'lights', 3, [ 'key' => 0, 'ask' => 100, 'light' => 0, 'label' => 40, 'line' => 400 ] ),
            'todo'         => webcare_quarterly_report_rows( $data, 'todo', 3, [ 'title' => 150, 'body' => 600, 'when' => 40, 'who' => 0, 'who_label' => 60 ] ),
            'figures'      => webcare_quarterly_report_rows( $data, 'figures', 8, [ 'label' => 80, 'value' => 40, 'change' => 80 ] ),
        ];
        if ( '' === $new['summary'] || '' === $new['period'] ) {
            return webcare_quarterly_report_invalid();
        }
        $saved = webcare_quarterly_report_update( $new );
        if ( is_wp_error( $saved ) ) {
            return $saved;
        }
        $response = new WP_REST_Response( [ 'ok' => true ], 200 );
        webcare_feed_add_no_cache_headers( $response );
        return $response;
    } catch ( \Throwable $e ) {
        return webcare_quarterly_report_invalid();
    }
}

// Is there a saved report the client hasn't opened yet? Safe if the stored value is incomplete.
function webcare_quarterly_report_unseen( $stored ) {
    return is_array( $stored ) && ! empty( $stored['current'] )
        && (int) ( $stored['received_at'] ?? 0 ) > (int) ( $stored['seen_at'] ?? 0 );
}

// Saves a newly received report ($new), or, with $new = null, marks the saved one as seen.
// Kept in an option that is not loaded on ordinary page views (same approach as the reviews).
// Pushes are rare (a person presses Send in Reach), so plain get/update_option is enough.
function webcare_quarterly_report_update( $new, $viewed = null ) {
    $name = 'webcare_quarterly_report';
    $old  = get_option( $name, [] );
    if ( ! is_array( $old ) ) {
        $old = [];
    }
    $seen     = isset( $old['seen_at'] ) ? (int) $old['seen_at'] : 0;
    $received = isset( $old['received_at'] ) ? (int) $old['received_at'] : 0;

    if ( null === $new ) {
        if ( empty( $old['current'] ) || $seen >= $received ) {
            return true;
        }
        $old['seen_at'] = time();
        update_option( $name, $old, false );
        return true;
    }

    $current = ( isset( $old['current'] ) && is_array( $old['current'] ) ) ? $old['current'] : null;
    // Never go backwards: an older report than the one we hold is refused (an equal one is fine).
    if ( $current && (int) $new['generated_at'] < (int) $current['generated_at'] ) {
        return new WP_Error( 'webcare_quarterly_report_stale', __( 'A newer quarterly report is already saved.', 'webcare' ), [ 'status' => 409 ] );
    }
    $now  = time();
    $next = [
        'current'     => $new,
        // The same report sent again replaces itself; a different one moves the old one into "previous".
        'previous'    => ( $current && (int) $current['report_id'] !== (int) $new['report_id'] ) ? $current : ( $old['previous'] ?? null ),
        'received_at' => $now,
        // A delivery in the same second as a view still needs a notice.
        'seen_at'     => min( $seen, $now - 1 ),
    ];
    update_option( $name, $next, false );
    return true;
}
