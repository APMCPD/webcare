<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ------------------------------------------------------------------
 * Menu + assets
 * ---------------------------------------------------------------- */

function webcare_register_menu() {
    add_menu_page(
        __( 'Webcare Connect', 'webcare' ),
        __( 'Webcare Connect', 'webcare' ),
        WEBCARE_CAPABILITY,
        'webcare',
        'webcare_render_page',
        'dashicons-heart',
        '2.9' // Just below Dashboard; a decimal string avoids clashing with other menus.
    );
}

// Load the stylesheet only on the Webcare page and the Dashboard.
function webcare_enqueue_assets( $hook ) {
    $business_hook = function_exists( 'webcare_business_hook_suffix' ) ? webcare_business_hook_suffix() : '';
    $is_business   = ( '' !== $business_hook && $business_hook === $hook );
    if ( 'toplevel_page_webcare' !== $hook && 'index.php' !== $hook && ! $is_business ) {
        return;
    }
    if ( ! current_user_can( WEBCARE_CAPABILITY ) ) {
        return;
    }
    wp_enqueue_style( 'webcare-admin', WEBCARE_URL . 'assets/webcare-admin.css', [], WEBCARE_VERSION );
}

/* ------------------------------------------------------------------
 * Page
 * ---------------------------------------------------------------- */

// Fixed messages for the ?webcare_msg= value. We never print the raw query value.
function webcare_messages() {
    $support = webcare_get_support_email();
    return [
        'sent'         => [ 'success', __( 'Thanks, your request has been sent. We\'ll email you a confirmation shortly.', 'webcare' ) ],
        'invalid'      => [ 'error', __( 'Please check the form: your name, a valid email address and a description of the change are all needed.', 'webcare' ) ],
        'too_long'     => [ 'error', __( 'Sorry, something you typed was too long. Please shorten it and try again.', 'webcare' ) ],
        'rate_limited' => [ 'error', __( 'Please wait a minute before sending another request.', 'webcare' ) ],
        'business_saved'       => [ 'success', __( 'Thanks, your business details have been saved. Changes can take a few minutes to appear because of page caching.', 'webcare' ) ],
        'business_saved_hours' => [ 'warning', __( 'Your business details have been saved, but some opening times were not valid (or closing was not after opening) and have been left out. Please check the opening hours below.', 'webcare' ) ],
        'business_saved_blank_days' => [ 'warning', __( 'Saved. Days left blank will be shown to Google as closed.', 'webcare' ) ],
        'business_saved_booking' => [ 'warning', __( 'Your business details have been saved, but the online booking link could not be used and was left out. It needs to be the web address of a booking page, for example https://yourclinic.cliniko.com or yourwebsite.co.uk/book.', 'webcare' ) ],
        'business_invalid'     => [ 'error', __( 'Nothing was saved. Please check the business type and email address, then try again.', 'webcare' ) ],
        'key_renewed'  => [ 'success', __( 'A new connection key has been created. The old key has stopped working, so please give the new key to APM.', 'webcare' ) ],
        'not_setup'    => [ 'error', __( 'Online requests aren\'t set up yet. Please contact us directly.', 'webcare' ) ],
        'update_ring_saved'   => [ 'success', __( 'Update settings saved.', 'webcare' ) ],
        'update_ring_invalid' => [ 'error', __( 'Please choose Test site or Ordinary site.', 'webcare' ) ],
        'email_test_sent'         => [ 'success', __( 'Test email sent to your account\'s email address. Please check your inbox (and spam or junk folder) in the next few minutes. If it hasn\'t arrived within 15 minutes, please let us know.', 'webcare' ) ],
        'email_test_failed'       => [
            'error',
            $support
                ? sprintf(
                    /* translators: %s: support email address */
                    __( 'The test email could not be sent, so your website may not be sending emails such as contact form messages. Please let us know at %s.', 'webcare' ),
                    $support
                )
                : __( 'The test email could not be sent, so your website may not be sending emails such as contact form messages. Please let us know.', 'webcare' ),
        ],
        'email_test_rate_limited' => [ 'error', __( 'Please wait a minute before sending another test email.', 'webcare' ) ],
        'email_test_no_address'   => [ 'error', __( 'Your account doesn\'t have a valid email address, so the test can\'t be sent. Please update it on your Profile page.', 'webcare' ) ],
        'email_test_bad_address'  => [ 'error', __( 'That doesn\'t look like a valid email address. Please check it and try again.', 'webcare' ) ],
        'send_failed'  => [
            'error',
            $support
                ? sprintf(
                    /* translators: %s: support email address */
                    __( 'Sorry, your request couldn\'t be sent. Please email us directly at %s.', 'webcare' ),
                    $support
                )
                : __( 'Sorry, your request couldn\'t be sent. Please contact us directly.', 'webcare' ),
        ],
    ];
}

function webcare_render_notice() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only key, mapped to fixed text.
    if ( empty( $_GET['webcare_msg'] ) ) {
        return;
    }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $key      = sanitize_key( wp_unslash( $_GET['webcare_msg'] ) );
    $messages = webcare_messages();
    if ( ! isset( $messages[ $key ] ) ) {
        return;
    }
    printf(
        '<div class="notice notice-%1$s is-dismissible" role="alert"><p>%2$s</p></div>',
        esc_attr( $messages[ $key ][0] ),
        esc_html( $messages[ $key ][1] )
    );
}

function webcare_render_page() {
    if ( ! current_user_can( WEBCARE_CAPABILITY ) ) {
        wp_die( esc_html__( 'Unauthorised', 'webcare' ), 403 );
    }
    ?>
    <div class="wrap webcare-wrap">
        <h1><?php echo esc_html__( 'Webcare Connect', 'webcare' ); ?></h1>
        <?php webcare_render_notice(); ?>
        <?php webcare_render_glance(); ?>

        <?php webcare_render_health_section(); ?>

        <div class="webcare-card" id="webcare-enquiries">
            <h2><?php echo esc_html__( 'Your website this quarter', 'webcare' ); ?></h2>
            <p class="webcare-source"><?php esc_html_e( 'Counted on your website by Webcare Connect', 'webcare' ); ?></p>
            <?php webcare_render_activity_section(); ?>
        </div>

        <div class="webcare-card" id="webcare-request">
            <h2><?php echo esc_html__( 'Request a change', 'webcare' ); ?></h2>
            <?php webcare_render_request_form(); ?>
            <?php webcare_render_recent_requests(); ?>
        </div>

        <div class="webcare-card">
            <h2><?php echo esc_html__( 'Business details for Google & AI', 'webcare' ); ?></h2>
            <p><?php echo esc_html__( 'Help Google & AI find you. Check your business details.', 'webcare' ); ?></p>
            <p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=webcare-business' ) ); ?>"><?php echo esc_html__( 'Check your business details', 'webcare' ); ?></a></p>
        </div>

        <div class="webcare-card" id="webcare-email">
            <h2><?php echo esc_html__( 'Email check', 'webcare' ); ?></h2>
            <?php webcare_render_email_check_section(); ?>
        </div>

        <?php
        $msg = sanitize_key( wp_unslash( $_GET['webcare_msg'] ?? '' ) );
        $fetch = get_option( 'webcare_feed_last_fetch', 0 );
        $open = current_user_can( 'manage_options' ) && (
            in_array( $msg, [ 'key_renewed', 'update_ring_saved', 'update_ring_invalid' ], true )
            || ! webcare_report_feed_enabled() || '' === webcare_get_connection_key( false )
            || ! is_numeric( $fetch ) || (int) $fetch <= 0
        );
        ?>
        <div class="webcare-card" id="webcare-about">
        <details<?php echo $open ? ' open' : ''; ?>>
            <summary><?php esc_html_e( 'About your Webcare service', 'webcare' ); ?></summary>
            <h2><?php echo esc_html__( 'Your service', 'webcare' ); ?></h2>
            <?php webcare_render_service_section(); ?>
            <?php webcare_render_updates_card(); ?>
            <?php webcare_render_connection_card(); ?>
        </details>
        </div>
    </div>
    <?php
}

function webcare_next_report_due() {
    $next = webcare_quarter_info( 1 );
    $when = gmmktime( 12, 0, 0, $next['first'], 15, $next['year'] );
    return sprintf( __( 'Your next report is due in %s', 'webcare' ), wp_date( 'F Y', $when ) );
}

function webcare_render_glance() {
    $line = __( 'Not counting yet', 'webcare' );
    $started = webcare_tracking_enabled() ? webcare_tracking_started_date() : '';
    if ( $started ) {
        list( $last, $month ) = webcare_recent_month_keys( 2 );
        $now = webcare_enquiry_total( webcare_get_enquiry_counts( $month, $month ) );
        $before = webcare_enquiry_total( webcare_get_enquiry_counts( $last, $last ) );
        if ( $last < webcare_started_month_key( $started ) ) {
            $line = sprintf( __( '%d so far this month', 'webcare' ), $now );
        } elseif ( $now === $before ) {
            $line = sprintf( __( '%d, the same as last month', 'webcare' ), $now );
        } else {
            $line = sprintf( $now > $before ? __( '%d, up from %d last month', 'webcare' ) : __( '%d, down from %d last month', 'webcare' ), $now, $before );
        }
    }
    $tiles[] = [ __( 'Enquiries this month', 'webcare' ), $line, $started ? 'green' : 'grey', '#webcare-enquiries' ];
    $test = webcare_email_get_last_test();
    $failures = get_option( 'webcare_mail_failures', [] );
    $failed = (int) ( $failures['months'][ wp_date( 'Y_m' ) ] ?? 0 );
    $colour = 'amber';
    if ( ! $test ) {
        $line = __( 'No test sent yet', 'webcare' );
    } elseif ( ! $test['ok'] ) {
        $colour = 'red';
        $line = __( 'Last test failed', 'webcare' );
    } elseif ( $failed ) {
        $line = sprintf( __( 'Failed emails this month: %d', 'webcare' ), $failed );
    } else {
        $colour = 'green';
        $line = __( 'Last test sent successfully', 'webcare' );
    }
    $tiles[] = [ __( 'Emails', 'webcare' ), $line, $colour, '#webcare-email' ];
    $waiting = 0;
    foreach ( [ 'update_plugins', 'update_themes' ] as $key ) {
        $response = get_site_transient( $key )->response ?? [];
        $waiting += is_array( $response ) ? count( $response ) : 0;
    }
    $offers = get_site_transient( 'update_core' )->updates ?? [];
    foreach ( is_array( $offers ) ? $offers : [] as $offer ) {
        if ( 'upgrade' === ( $offer->response ?? '' ) ) {
            ++$waiting;
        }
    }
    $tiles[] = [ __( 'Updates', 'webcare' ), $waiting ? sprintf( __( '%d waiting, APM looks after these', 'webcare' ), $waiting ) : __( 'Up to date', 'webcare' ), $waiting ? 'amber' : 'green', '#webcare-about' ];
    $report = get_option( 'webcare_quarterly_report', [] )['current'] ?? [];
    echo '<h2>' . esc_html__( 'At a glance', 'webcare' ) . '</h2><div class="webcare-tiles webcare-glance">';
    foreach ( $tiles as list( $title, $text, $colour, $anchor ) ) {
        echo '<div class="webcare-tile webcare-light-' . esc_attr( $colour ) . '"><strong><a href="' . esc_url( $anchor ) . '">' . esc_html( $title ) . '</a></strong><p>' . esc_html( $text ) . '</p></div>';
    }
    echo '<div class="webcare-tile webcare-light-' . ( $report ? 'green' : 'grey' ) . '"><strong>' . esc_html__( 'Latest report', 'webcare' ) . '</strong><p>';
    echo esc_html( $report['period'] ?? __( 'Your first report is on its way', 'webcare' ) );
    if ( $report ) {
        echo ' <a href="#webcare-report">' . esc_html__( 'Read it', 'webcare' ) . '</a>';
    }
    echo '</p><p>' . esc_html( webcare_next_report_due() ) . '</p></div></div>';
}

function webcare_render_health_section() {
    $stored = get_option( 'webcare_quarterly_report', [] );
    if ( ! empty( $stored['current'] ) ) {
        webcare_render_quarterly_report( $stored['current'] );
        if ( webcare_quarterly_report_unseen( $stored ) ) {
            webcare_quarterly_report_update( null, $stored );
        }
    }
    echo '<div class="webcare-card"><h2>' . esc_html__( 'Your Webcare setup', 'webcare' ) . '</h2>';
    webcare_render_setup_checklist( ! empty( $stored['current'] ) );
    echo '</div>';
}

function webcare_render_quarterly_report( $report ) {
    echo '<div class="webcare-card" id="webcare-report"><h2>' . esc_html__( 'Your quarterly report', 'webcare' ) . '</h2>';
    echo '<p class="webcare-source">' . esc_html__( "From APM's checks", 'webcare' ) . '</p>';
    echo '<p><strong>' . esc_html( $report['period'] ) . '</strong>';
    if ( '' !== $report['checked_on'] ) {
        echo ' &middot; ' . esc_html( sprintf( __( 'Checked on %s', 'webcare' ), webcare_date_text( $report['checked_on'] ) ) );
    }
    echo '</p>' . wpautop( esc_html( $report['summary'] ) );
    if ( $report['lights'] ) {
        echo '<div class="webcare-tiles">';
        foreach ( $report['lights'] as $tile ) {
            echo '<div class="webcare-tile webcare-light-' . esc_attr( $tile['light'] ) . '"><strong>' . esc_html( $tile['ask'] ) . '</strong><p>'
                . esc_html( ucfirst( $tile['light'] ) . ': ' . $tile['label'] ) . '</p>' . esc_html( $tile['line'] ) . '</div>';
        }
        echo '</div>';
    }
    if ( $report['todo'] ) {
        echo '<h3>' . esc_html__( 'Things to sort out', 'webcare' ) . '</h3><ul>';
        foreach ( $report['todo'] as $item ) {
            echo '<li><strong>' . esc_html( $item['title'] ) . '</strong> <span class="webcare-who">' . esc_html( $item['who_label'] ) . '</span> '
                . esc_html( $item['when'] ) . wpautop( esc_html( $item['body'] ) ) . '</li>';
        }
        echo '</ul>';
    }
    if ( $report['figures'] ) {
        echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Figure', 'webcare' ) . '</th><th>' . esc_html__( 'Value', 'webcare' ) . '</th><th>' . esc_html__( 'Change', 'webcare' ) . '</th><th>' . esc_html__( "Where it's from", 'webcare' ) . '</th></tr></thead><tbody>';
        foreach ( $report['figures'] as $figure ) {
            echo '<tr><th scope="row">' . esc_html( $figure['label'] ) . '</th><td>' . esc_html( $figure['value'] ) . '</td><td>' . esc_html( $figure['change'] ) . '</td><td>' . esc_html( false !== stripos( $figure['label'], 'Google' ) ? __( 'Your Google profile', 'webcare' ) : __( 'Counted on your website', 'webcare' ) ) . '</td></tr>';
        }
        echo '</tbody></table>';
        $dates = array_filter( [ webcare_visits_started_date(), webcare_tracking_started_date() ] );
        if ( $dates && in_array( 'Not counted yet', array_column( $report['figures'], 'value' ), true ) ) {
            echo '<p>' . esc_html( sprintf( __( "Figures marked 'Not counted yet' are from before your website started counting on %s.", 'webcare' ), webcare_date_text( min( $dates ) ) ) ) . '</p>';
        }
    }
    echo '<p>' . esc_html( webcare_next_report_due() ) . '</p></div>';
}

function webcare_quarterly_report_notice() {
    $screen = get_current_screen();
    // Not shown on Webcare Connect's own pages (the report card or its menu is already in view there).
    if ( ! current_user_can( WEBCARE_CAPABILITY ) || ( $screen && false !== strpos( (string) $screen->id, 'webcare' ) ) ) {
        return;
    }
    $stored = get_option( 'webcare_quarterly_report', [] );
    if ( webcare_quarterly_report_unseen( $stored ) ) {
        echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Your new quarterly website report from APM is ready.', 'webcare' )
            . ' <a href="' . esc_url( admin_url( 'admin.php?page=webcare#webcare-report' ) ) . '">' . esc_html__( 'Read your report', 'webcare' ) . '</a></p></div>';
    }
}

/* ------------------------------------------------------------------
 * Enquiry actions card
 * ---------------------------------------------------------------- */

// "Oct to Dec 2026" for a quarter from webcare_quarter_info().
function webcare_quarter_label( $info ) {
    $name = function ( $month_number ) {
        $stamp = gmmktime( 12, 0, 0, (int) $month_number, 15, 2020 );
        $text  = function_exists( 'wp_date' ) ? wp_date( 'M', $stamp, new DateTimeZone( 'UTC' ) ) : false;
        return is_string( $text ) ? $text : gmdate( 'M', $stamp );
    };
    return sprintf(
        /* translators: 1: first month, 2: last month, 3: year, e.g. "Oct to Dec 2026" */
        __( '%1$s to %2$s %3$s', 'webcare' ),
        $name( $info['first'] ),
        $name( $info['last'] ),
        (int) $info['year']
    );
}

// The day enquiry counting began, as "2026-08-20" ('' if not known yet).
function webcare_tracking_started_date() {
    webcare_ensure_tracking_started();
    $started = get_option( 'webcare_tracking_started', '' );
    return ( is_string( $started ) && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $started ) ) ? $started : '';
}

// The day the first page view was recorded, as "2026-08-20" ('' if none yet). Page views are
// dated separately from enquiries because they were added later.
function webcare_visits_started_date() {
    $started = get_option( 'webcare_visits_started', '' );
    return ( is_string( $started ) && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $started ) ) ? $started : '';
}

// A "2026-08-20" date written the way the site's settings show dates ('' if not given).
function webcare_date_text( $date ) {
    if ( '' !== $date && function_exists( 'mysql2date' ) ) {
        return (string) mysql2date( get_option( 'date_format' ), $date . ' 00:00:00' );
    }
    return $date;
}

// The enquiry start day, written out.
function webcare_tracking_since_text() {
    return webcare_date_text( webcare_tracking_started_date() );
}

// A stored page address made readable for people ("/caf%C3%A9" shows as "/café"). Still escaped
// by the caller. If it isn't valid text once decoded, the original address is shown instead.
function webcare_readable_path( $path ) {
    $path    = (string) $path;
    $decoded = wp_check_invalid_utf8( rawurldecode( $path ) );
    return ( '' !== $decoded ) ? $decoded : $path;
}

// A whole number as a percentage of a total, e.g. 62.
function webcare_percent( $part, $total ) {
    return ( $total > 0 ) ? (int) round( ( $part / $total ) * 100 ) : 0;
}

// One card, two parts: visitor numbers, then enquiry actions, then a single privacy note.
function webcare_render_activity_section() {
    $visits_on = function_exists( 'webcare_visits_enabled' ) && webcare_visits_enabled();
    $clicks_on = function_exists( 'webcare_tracking_enabled' ) && webcare_tracking_enabled();

    if ( ! $visits_on && ! $clicks_on ) {
        echo '<p>' . esc_html__( 'Visitor and enquiry tracking is switched off on this website.', 'webcare' ) . '</p>';
        return;
    }

    // Headline numbers and the six-month chart first (1.6.0), then the detail.
    webcare_render_summary_tiles( $visits_on, $clicks_on );
    webcare_render_trend_chart( $visits_on, $clicks_on );

    if ( $visits_on ) {
        webcare_render_visitor_section();
    }
    if ( $clicks_on ) {
        webcare_render_enquiry_section();
    }

    echo '<p class="webcare-help"><strong>' . esc_html__( 'Privacy:', 'webcare' ) . '</strong> ' . esc_html__( 'Webcare keeps anonymous totals and the most-viewed page addresses. It sets no cookies and stores only an opt-out choice in the browser. To limit spam, it normally keeps a scrambled code based on the connection address for 10 minutes. WordPress normally clears expired codes within a day. Suggested privacy statement: "We count visits, page views and clicks on phone, email and booking links. You can opt out on this page." Add [webcare_optout] to your privacy page.', 'webcare' );
    if ( webcare_requires_consent() ) {
        echo ' ' . esc_html__( 'Counting only starts after a visitor accepts statistics cookies in your cookie banner, so the figures cover those visitors only.', 'webcare' );
    }
    echo '</p>';
}

// Part one: visitors.
function webcare_render_visitor_section() {
    // Page views have their own start day. Until the first one is recorded there is no date, so last
    // quarter only shows figures if there happen to be some.
    $started       = webcare_visits_started_date();
    $this_info     = webcare_quarter_info( 0 );
    $last_info     = webcare_quarter_info( -1 );
    $this_v        = webcare_get_quarter_visits( 0 );
    $last_v        = webcare_get_quarter_visits( -1 );
    $started_month = ( '' !== $started ) ? str_replace( '-', '_', substr( $started, 0, 7 ) ) : '';
    if ( '' !== $started_month ) {
        $last_none = ( $last_info['to_month'] < $started_month );
    } else {
        $last_none = ( $last_v['views'] < 1 && $last_v['visits'] < 1 );
    }

    echo '<h3>' . esc_html__( 'Visitors', 'webcare' ) . '</h3>';
    ?>
    <details class="webcare-compare">
    <summary><?php echo esc_html__( 'Compare visits with last quarter', 'webcare' ); ?></summary>
    <table class="webcare-stats">
        <thead>
            <tr>
                <th scope="col"><span class="screen-reader-text"><?php echo esc_html__( 'Measure', 'webcare' ); ?></span></th>
                <th scope="col"><?php echo esc_html( sprintf( /* translators: %s: quarter such as "Oct to Dec 2026" */ __( 'This quarter (%s)', 'webcare' ), webcare_quarter_label( $this_info ) ) ); ?></th>
                <th scope="col"><?php echo esc_html( sprintf( /* translators: %s: quarter such as "Jul to Sep 2026" */ __( 'Last quarter (%s)', 'webcare' ), webcare_quarter_label( $last_info ) ) ); ?></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th scope="row"><?php echo esc_html__( 'Visits', 'webcare' ); ?></th>
                <td><?php echo esc_html( number_format_i18n( $this_v['visits'] ) ); ?></td>
                <td><?php echo $last_none ? esc_html__( 'N/A', 'webcare' ) : esc_html( number_format_i18n( $last_v['visits'] ) ); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php echo esc_html__( 'Page views', 'webcare' ); ?></th>
                <td><?php echo esc_html( number_format_i18n( $this_v['views'] ) ); ?></td>
                <td><?php echo $last_none ? esc_html__( 'N/A', 'webcare' ) : esc_html( number_format_i18n( $last_v['views'] ) ); ?></td>
            </tr>
        </tbody>
    </table>
    </details>
    <?php
    if ( $this_v['visits'] < 1 && $this_v['views'] < 1 ) {
        echo '<p class="webcare-help">' . esc_html__( 'No visits counted yet this quarter.', 'webcare' ) . '</p>';
    } else {
        // The home page almost always tops the list and hides the more telling pages, so it is shown
        // on its own line and the "most-viewed" list covers the other pages only.
        $home_path  = webcare_normalise_path( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
        $home_path  = ( '' === $home_path ) ? '/' : $home_path;
        $home_views = isset( $this_v['pages'][ $home_path ] ) ? (int) $this_v['pages'][ $home_path ] : 0;
        $others     = $this_v['pages'];
        unset( $others[ $home_path ] );

        echo '<p><strong>' . esc_html__( 'Home page:', 'webcare' ) . '</strong> ' . esc_html(
            sprintf(
                /* translators: %s: number of page views */
                _n( '%s view', '%s views', $home_views, 'webcare' ),
                number_format_i18n( $home_views )
            )
        ) . '</p>';

        // Most-viewed other pages (the address is shown as plain text).
        echo '<h4>' . esc_html__( 'Most-viewed other pages this quarter', 'webcare' ) . '</h4>';
        $top = array_slice( $others, 0, 5, true );
        if ( empty( $top ) ) {
            echo '<p class="webcare-help">' . esc_html__( 'No other pages viewed yet.', 'webcare' ) . '</p>';
        } else {
            echo '<ol class="webcare-top-pages">';
            foreach ( $top as $path => $views ) {
                echo '<li><code>' . esc_html( webcare_readable_path( $path ) ) . '</code>: ' . esc_html(
                    sprintf(
                        /* translators: %s: number of page views */
                        _n( '%s view', '%s views', (int) $views, 'webcare' ),
                        number_format_i18n( (int) $views )
                    )
                ) . '</li>';
            }
            echo '</ol>';
        }

        // Where visits came from, as a share of all visits (a stacked bar since 1.6.0).
        webcare_render_sources_chart( $this_v, $last_v );

        // Which kind of device (counted once per visit).
        $device_labels = [
            'mobile'  => __( 'Mobile', 'webcare' ),
            'tablet'  => __( 'Tablet', 'webcare' ),
            'desktop' => __( 'Desktop', 'webcare' ),
        ];
        $device_total = array_sum( $this_v['devices'] );
        echo '<h4>' . esc_html__( 'Devices', 'webcare' ) . '</h4>';
        if ( $device_total < 1 ) {
            echo '<p class="webcare-help">' . esc_html__( 'No visits counted yet this quarter.', 'webcare' ) . '</p>';
        } else {
            $parts = [];
            foreach ( $device_labels as $key => $label ) {
                $parts[] = $label . ' ' . webcare_percent( $this_v['devices'][ $key ], $device_total ) . '%';
            }
            echo '<p>' . esc_html( implode( ' · ', $parts ) ) . '</p>';
        }
    }

    if ( ! empty( $this_v['capped'] ) ) {
        echo '<p class="webcare-help">' . esc_html__( 'Some visits this quarter weren\'t counted because of unusually heavy traffic (spam protection).', 'webcare' ) . '</p>';
    }

    $since = webcare_date_text( $started );
    $note  = __( 'Visits are counted when someone arrives from outside your website; they aren\'t a count of unique people.', 'webcare' );
    if ( '' !== $since ) {
        /* translators: 1: date counting began, 2: explanation of visits */
        $note = sprintf( __( 'Counted since tracking started on %1$s. %2$s', 'webcare' ), $since, $note );
    }
    echo '<p class="webcare-help">' . esc_html( $note ) . '</p>';
}

// Part two: enquiry actions.
function webcare_render_enquiry_section() {
    $started = webcare_tracking_started_date();

    $this_info = webcare_quarter_info( 0 );
    $last_info = webcare_quarter_info( -1 );
    $this_qtr  = webcare_get_quarter_counts( 0 );
    $last_qtr  = webcare_get_quarter_counts( -1 );

    // A quarter that ended before counting began has nothing to show.
    $started_month    = ( '' !== $started ) ? str_replace( '-', '_', substr( $started, 0, 7 ) ) : '';
    $last_not_tracked = ( '' !== $started_month && $last_info['to_month'] < $started_month );

    echo '<h3>' . esc_html__( 'How people got in touch this quarter', 'webcare' ) . '</h3>';
    webcare_render_enquiry_bars( $this_qtr );

    $rows = [
        'phone'   => __( 'Phone number clicks', 'webcare' ),
        'email'   => __( 'Email link clicks', 'webcare' ),
        'booking' => __( 'Online booking link clicks', 'webcare' ),
        'form'    => __( 'Contact form sends', 'webcare' ),
    ];
    ?>
    <details class="webcare-compare">
    <summary><?php echo esc_html__( 'Compare enquiries with last quarter', 'webcare' ); ?></summary>
    <table class="webcare-stats">
        <thead>
            <tr>
                <th scope="col"><span class="screen-reader-text"><?php echo esc_html__( 'Action', 'webcare' ); ?></span></th>
                <th scope="col"><?php echo esc_html( sprintf( /* translators: %s: quarter such as "Oct to Dec 2026" */ __( 'This quarter (%s)', 'webcare' ), webcare_quarter_label( $this_info ) ) ); ?></th>
                <th scope="col"><?php echo esc_html( sprintf( /* translators: %s: quarter such as "Jul to Sep 2026" */ __( 'Last quarter (%s)', 'webcare' ), webcare_quarter_label( $last_info ) ) ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $rows as $type => $label ) : ?>
                <tr>
                    <th scope="row"><?php echo esc_html( $label ); ?></th>
                    <td><?php echo esc_html( number_format_i18n( $this_qtr[ $type ] ) ); ?></td>
                    <td><?php echo $last_not_tracked ? esc_html__( 'N/A', 'webcare' ) : esc_html( number_format_i18n( $last_qtr[ $type ] ) ); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </details>
    <?php
    $since = webcare_tracking_since_text();
    if ( '' !== $since ) {
        echo '<p class="webcare-help">' . esc_html(
            sprintf(
                /* translators: %s: date counting began */
                __( 'Counted since tracking started on %s. Clicks show interest. A booking click isn\'t a confirmed appointment.', 'webcare' ),
                $since
            )
        ) . '</p>';
    } else {
        echo '<p class="webcare-help">' . esc_html__( 'Clicks show interest. A booking click isn\'t a confirmed appointment.', 'webcare' ) . '</p>';
    }

}

/* ------------------------------------------------------------------
 * Connection to APM card (Administrators only)
 * ---------------------------------------------------------------- */

// The secret key APM's health check app uses to fetch this website's figures. Shown only to
// Administrators (manage_options), never to Editors. The key is made the first time an Administrator looks.
function webcare_render_connection_card() {
    if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'webcare_get_connection_key' ) ) {
        return;
    }

    try {
        $feed_on = webcare_report_feed_enabled();
        $key     = $feed_on ? webcare_get_connection_key( true ) : '';

        $last      = get_option( 'webcare_feed_last_fetch', 0 );
        $last_text = __( 'not yet', 'webcare' );
        if ( is_numeric( $last ) && (int) $last > 0 ) {
            $format = trim( (string) get_option( 'date_format', '' ) . ' ' . (string) get_option( 'time_format', '' ) );
            $when   = wp_date( '' !== $format ? $format : 'j F Y, H:i', (int) $last );
            if ( is_string( $when ) && '' !== $when ) {
                $last_text = $when;
            }
        }
    } catch ( \Throwable $e ) {
        return;
    }
    ?>
    <div id="webcare-connection">
        <h2><?php echo esc_html__( 'Connection to APM', 'webcare' ); ?></h2>
        <?php if ( ! $feed_on ) : ?>
            <p><?php echo esc_html__( 'The connection to APM is switched off on this website.', 'webcare' ); ?></p>
        <?php elseif ( '' === $key ) : ?>
            <p><?php echo esc_html__( 'The connection key could not be created. Please contact APM.', 'webcare' ); ?></p>
        <?php else : ?>
            <p class="webcare-help"><?php echo esc_html__( 'APM uses this to fetch your website figures for your quarterly report. Keep it private.', 'webcare' ); ?></p>
            <p>
                <label class="screen-reader-text" for="webcare-connection-key"><?php echo esc_html__( 'Connection key', 'webcare' ); ?></label>
                <input type="text" id="webcare-connection-key" class="large-text code" readonly="readonly" value="<?php echo esc_attr( $key ); ?>" onfocus="this.select();">
            </p>
            <p class="webcare-help"><?php echo esc_html( sprintf( /* translators: %s: date and time, or "not yet" */ __( 'Last fetched by APM: %s', 'webcare' ), $last_text ) ); ?></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Create a new key? The current key stops working straight away, and APM cannot fetch your figures until it is given the new one.', 'webcare' ) ); ?>');">
                <input type="hidden" name="action" value="webcare_new_key">
                <?php wp_nonce_field( 'webcare_new_key' ); ?>
                <p><button type="submit" class="button"><?php echo esc_html__( 'Create a new key', 'webcare' ); ?></button></p>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

function webcare_render_service_section() {
    $info = webcare_service_info();
    $get  = function ( $key ) use ( $info ) {
        return isset( $info[ $key ] ) ? $info[ $key ] : '';
    };

    if ( $get( 'name' ) ) {
        echo '<p><strong>' . esc_html( $get( 'name' ) ) . '</strong></p>';
    }

    $lists = [
        [ 'included_title', 'included' ],
    ];
    foreach ( $lists as $pair ) {
        $items = $get( $pair[1] );
        if ( empty( $items ) || ! is_array( $items ) ) {
            continue;
        }
        if ( $get( $pair[0] ) ) {
            echo '<h3>' . esc_html( $get( $pair[0] ) ) . '</h3>';
        }
        echo '<ul class="webcare-list">';
        foreach ( $items as $item ) {
            if ( '' !== (string) $item ) {
                echo '<li>' . esc_html( $item ) . '</li>';
            }
        }
        echo '</ul>';
    }

    if ( $get( 'response_times' ) ) {
        echo '<h3>' . esc_html__( 'Response times', 'webcare' ) . '</h3>';
        echo '<p>' . esc_html( $get( 'response_times' ) ) . '</p>';
    }

    if ( $get( 'bigger' ) ) {
        if ( $get( 'bigger_title' ) ) {
            echo '<h3>' . esc_html( $get( 'bigger_title' ) ) . '</h3>';
        }
        echo '<p>' . esc_html( $get( 'bigger' ) ) . '</p>';
    }

    if ( $get( 'email' ) || $get( 'phone' ) ) {
        echo '<h3>' . esc_html__( 'Contact us', 'webcare' ) . '</h3><p>';
        if ( $get( 'email' ) ) {
            echo esc_html__( 'Email:', 'webcare' ) . ' <a href="' . esc_url( 'mailto:' . $get( 'email' ) ) . '">' . esc_html( $get( 'email' ) ) . '</a>';
        }
        if ( $get( 'email' ) && $get( 'phone' ) ) {
            echo '<br>';
        }
        if ( $get( 'phone' ) ) {
            echo esc_html__( 'Phone:', 'webcare' ) . ' ' . esc_html( $get( 'phone' ) );
        }
        echo '</p>';
    }

    if ( $get( 'ownership' ) ) {
        echo '<h3>' . esc_html__( 'Your website belongs to you', 'webcare' ) . '</h3>';
        echo '<p>' . esc_html( $get( 'ownership' ) ) . '</p>';
    }
}

function webcare_render_update_history() {
    try {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
        $rows = webcare_update_history();
        echo '<h3>' . esc_html__( 'Update history', 'webcare' ) . '</h3>';
        if ( $rows ) {
            echo '<table class="widefat striped"><thead><tr>';
            foreach ( [ __( 'Date', 'webcare' ), __( 'Item', 'webcare' ), __( 'Change', 'webcare' ), __( 'How', 'webcare' ) ] as $heading ) {
                echo '<th scope="col">' . esc_html( $heading ) . '</th>';
            }
            echo '</tr></thead><tbody>';
            $methods = [ 'auto' => __( 'automatic', 'webcare' ), 'manual' => __( 'by hand', 'webcare' ), '' => '' ];
            foreach ( $rows as $row ) {
                $change = '' !== $row['from'] ? $row['from'] . ' ' . "→" . ' ' . $row['to'] : sprintf( __( 'now %s', 'webcare' ), $row['to'] );
                echo '<tr><td>' . esc_html( wp_date( $format, $row['at'] ) ) . '</td><td>' . esc_html( $row['label'] )
                    . '</td><td>' . esc_html( $change ) . '</td><td>' . esc_html( $methods[ $row['how'] ] ) . '</td></tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>' . esc_html__( 'No updates recorded yet.', 'webcare' ) . '</p>';
        }
        $next = webcare_next_auto_update();
        if ( $next ) {
            echo '<p>' . esc_html( sprintf( __( 'Next automatic update check: %s', 'webcare' ), wp_date( $format, $next ) ) ) . '</p>';
        }
    } catch ( Throwable $ignored ) {}
}

function webcare_render_updates_card() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $test    = webcare_is_test_site();
    $days    = webcare_update_delay_days();
    $updates = get_site_transient( 'update_plugins' );
    $plugin  = plugin_basename( WEBCARE_PATH . 'webcare.php' );
    $response = $updates->response ?? null;
    $version = is_array( $response ) ? ( $response[ $plugin ]->new_version ?? '' ) : '';
    ?>
    <div id="webcare-updates">
        <h2><?php esc_html_e( 'Updates', 'webcare' ); ?></h2>
        <p><?php echo esc_html( webcare_update_count_text() ); ?></p>
        <?php webcare_render_update_history(); ?>
        <p><?php echo esc_html( sprintf( __( 'Installed version: %s', 'webcare' ), WEBCARE_VERSION ) ); ?></p>
        <p><?php echo esc_html( $test ? __( 'This site gets updates: straight away (test site)', 'webcare' ) : sprintf( _n( 'This site gets updates: %d day after each release', 'This site gets updates: %d days after each release', $days, 'webcare' ), $days ) ); ?></p>
        <?php
        if ( is_string( $version ) && version_compare( $version, WEBCARE_VERSION, '>' ) ) {
            $at  = webcare_update_seen_at( $version );
            $due = $at + $days * DAY_IN_SECONDS;
            if ( $test || ( $at && $due <= time() ) ) {
                $message = sprintf( __( 'Version %s is waiting and will install at the next automatic update check.', 'webcare' ), $version );
            } elseif ( $at ) {
                $message = sprintf( __( 'Version %1$s is waiting and will install automatically from %2$s.', 'webcare' ), $version, webcare_email_time_text( $due ) );
            } else {
                $message = sprintf( __( 'Version %s is waiting. The delay starts at the next automatic update check.', 'webcare' ), $version );
            }
            echo '<p>' . esc_html( $message ) . '</p>';
            if ( ! $test ) {
                echo '<p class="description">' . esc_html__( 'While it waits, the Plugins screen may say automatic updates are disabled for Webcare Connect. That is expected: it will still install on the date above.', 'webcare' ) . '</p>';
            }
        }
        ?>
        <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
            <input type="hidden" name="action" value="webcare_update_ring">
            <?php wp_nonce_field( 'webcare_update_ring' ); ?>
            <label for="webcare-update-ring"><?php esc_html_e( 'Update schedule', 'webcare' ); ?></label>
            <select id="webcare-update-ring" name="webcare_update_ring">
                <option value="standard" <?php selected( ! $test ); ?>><?php esc_html_e( 'Ordinary site', 'webcare' ); ?></option>
                <option value="test" <?php selected( $test ); ?>><?php esc_html_e( 'Test site', 'webcare' ); ?></option>
            </select>
            <?php submit_button( __( 'Save', 'webcare' ), 'secondary', 'submit', false ); ?>
        </form>
    </div>
    <?php
}
