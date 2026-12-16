<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Core_Upgrader bypasses the ordinary pre-install filter. Keep its starting version
// before a core upgrade can load the replacement version.php.
try {
    $GLOBALS['webcare_old_versions']['core']['WordPress'] = $GLOBALS['wp_version'] ?? '';
} catch ( Throwable $ignored ) {}

function webcare_note_old_version( $response, $extra ) {
    try {
        foreach ( [ 'plugin', 'theme', 'core' ] as $type ) {
            if ( 'core' === $type && 'core' === ( $extra['type'] ?? '' ) ) {
                $GLOBALS['webcare_old_versions']['core']['WordPress'] = $GLOBALS['wp_version'] ?? '';
                break;
            }
            $name = $extra[ $type ] ?? '';
            if ( ! is_string( $name ) || '' === $name || validate_file( $name ) ) {
                continue;
            }
            if ( 'theme' === $type ) {
                $version = wp_get_theme( $name )->get( 'Version' );
            } elseif ( 'plugin' === $type && is_file( WP_PLUGIN_DIR . '/' . $name ) ) {
                $version = get_file_data( WP_PLUGIN_DIR . '/' . $name, [ 'version' => 'Version' ] )['version'];
            } else {
                continue;
            }
            $GLOBALS['webcare_old_versions'][ $type ][ $name ] = $version;
        }
    } catch ( Throwable $ignored ) {}
    return $response;
}

function webcare_update_text( $value, $limit ) {
    if ( ! is_string( $value ) ) {
        return '';
    }
    return wp_html_excerpt( sanitize_text_field( $value ), $limit );
}

function webcare_update_slug( $name ) {
    $parts = explode( '/', str_replace( chr( 92 ), '/', $name ) );
    return count( $parts ) === 2 && '' !== $parts[0] ? $parts[0] : basename( end( $parts ), '.php' );
}

// Bulk completion names every requested item, even skipped or failed ones.
// Remember the items that reached a successful installation in this request.
function webcare_note_installed_item( $response, $extra ) {
    try {
        if ( true === $response && is_array( $extra ) ) {
            foreach ( [ 'plugin', 'theme' ] as $type ) {
                if ( isset( $extra[ $type ] ) && is_string( $extra[ $type ] ) ) {
                    $GLOBALS['webcare_installed_items'][ $type ][ $extra[ $type ] ] = true;
                }
            }
        }
    } catch ( Throwable $ignored ) {}
    return $response;
}

function webcare_log_manual_updates( $upgrader, $extra ) {
    try {
        $type = $extra['type'] ?? '';
        if ( ! is_object( $upgrader ) || ! is_array( $extra ) || 'update' !== ( $extra['action'] ?? '' )
            || ! in_array( $type, [ 'plugin', 'theme', 'core' ], true )
            || ( $upgrader->skin ?? null ) instanceof Automatic_Upgrader_Skin ) {
            return;
        }
        $entries = [];
        if ( 'core' === $type ) {
            // Core also fires this hook after an unsuccessful attempt or rollback.
            $previous = $GLOBALS['wp_version'] ?? '';
            $wp_version = '';
            include ABSPATH . WPINC . '/version.php';
            if ( ! is_string( $wp_version ) || '' === $wp_version || $previous === $wp_version ) {
                return;
            }
            $entries[] = [ 'at' => time(), 'type' => 'core', 'name' => 'WordPress', 'version' => $wp_version ];
        } else {
            $names = $extra[ $type . 's' ] ?? [ $extra[ $type ] ?? '' ];
            foreach ( is_array( $names ) ? $names : [] as $name ) {
                if ( ! is_string( $name ) || empty( $GLOBALS['webcare_installed_items'][ $type ][ $name ] ) || validate_file( $name ) ) {
                    continue;
                }
                unset( $GLOBALS['webcare_installed_items'][ $type ][ $name ] );
                $version = '';
                if ( 'theme' === $type ) {
                    $version = wp_get_theme( $name )->get( 'Version' );
                } elseif ( is_file( WP_PLUGIN_DIR . '/' . $name ) ) {
                    $headers = get_file_data( WP_PLUGIN_DIR . '/' . $name, [ 'version' => 'Version' ] );
                    $version = $headers['version'];
                }
                $entries[] = [ 'at' => time(), 'type' => $type, 'name' => $name, 'version' => (string) $version ];
            }
        }
        webcare_append_updates( $entries, 'manual' );
    } catch ( Throwable $ignored ) {}
}

function webcare_log_automatic_updates( $results ) {
    try {
        $entries = [];
        foreach ( [ 'plugin', 'theme', 'core' ] as $type ) {
            foreach ( is_array( $results[ $type ] ?? null ) ? $results[ $type ] : [] as $result ) {
                if ( empty( $result->result ) || 'up_to_date' === $result->result || is_wp_error( $result->result ) ) {
                    continue;
                }
                $item = $result->item ?? null;
                $name = 'core' === $type ? 'WordPress' : ( $item->$type ?? '' );
                $version = $item->new_version ?? $item->current ?? '';
                if ( is_string( $name ) && '' !== $name ) {
                    $entries[] = [ 'at' => time(), 'type' => $type, 'name' => $name, 'version' => is_string( $version ) ? $version : '' ];
                }
            }
        }
        webcare_append_updates( $entries, 'auto' );
    } catch ( Throwable $ignored ) {}
}

function webcare_update_totals() {
    $totals = get_option( 'webcare_update_totals' );
    if ( is_array( $totals ) && ( ! isset( $totals['since'], $totals['count'] ) || ! is_numeric( $totals['since'] ) || ! is_numeric( $totals['count'] ) ) ) {
        $totals = null; // Damaged: start again rather than show a warning.
        delete_option( 'webcare_update_totals' );
    }
    if ( ! is_array( $totals ) ) {
        $totals = [ 'since' => time(), 'count' => 0 ];
        add_option( 'webcare_update_totals', $totals, '', false );
    }
    return $totals;
}

function webcare_append_updates( $entries, $how ) {
    if ( ! $entries ) {
        return;
    }
    foreach ( $entries as &$entry ) {
        $type = $entry['type'];
        $name = $entry['name'];
        $label = '';
        try {
            if ( 'core' === $type ) {
                $label = 'WordPress';
            } elseif ( ! validate_file( $name ) ) {
                if ( 'theme' === $type ) {
                    $label = wp_get_theme( $name )->get( 'Name' );
                } elseif ( is_file( WP_PLUGIN_DIR . '/' . $name ) ) {
                    $label = get_file_data( WP_PLUGIN_DIR . '/' . $name, [ 'name' => 'Plugin Name' ] )['name'];
                }
            }
        } catch ( Throwable $ignored ) {}
        $entry['label'] = webcare_update_text( $label ?: webcare_update_slug( $name ), 80 );
        $previous = $GLOBALS['webcare_old_versions'][ $type ][ $name ] ?? ( 'core' === $type ? ( $GLOBALS['wp_version'] ?? '' ) : '' );
        $entry['from'] = is_string( $previous ) ? $previous : '';
        $entry['how'] = $how;
    }
    unset( $entry );
    $log = get_option( 'webcare_update_log', [] );
    $cutoff = time() - 400 * DAY_IN_SECONDS;
    $recent = array_filter( is_array( $log ) ? $log : [], static function ( $entry ) use ( $cutoff ) {
        return is_array( $entry ) && is_numeric( $entry['at'] ?? null ) && $entry['at'] >= $cutoff;
    } );
    update_option( 'webcare_update_log', array_slice( array_merge( $recent, $entries ), -300 ), false );
    $totals = webcare_update_totals();
    $totals['count'] = (int) $totals['count'] + count( $entries );
    update_option( 'webcare_update_totals', $totals, false );
}

function webcare_update_history( $since = 0 ) {
    try {
        $log = get_option( 'webcare_update_log', [] );
        $rows = [];
        $now = time();
        foreach ( is_array( $log ) ? array_reverse( $log ) : [] as $entry ) {
            if ( ! is_array( $entry ) || ! is_numeric( $entry['at'] ?? null )
                || $entry['at'] <= 0 || $entry['at'] < $since || $entry['at'] > $now
                || ! in_array( $entry['type'] ?? '', [ 'plugin', 'theme', 'core' ], true ) ) {
                continue;
            }
            $name = $entry['name'] ?? '';
            $label = webcare_update_text( $entry['label'] ?? '', 80 );
            $rows[] = [
                'at'    => (int) $entry['at'],
                'type'  => $entry['type'],
                'label' => $label ?: webcare_update_text( is_string( $name ) ? ( $since ? webcare_update_slug( $name ) : $name ) : '', 80 ),
                'from'  => webcare_update_text( $entry['from'] ?? '', $since ? 20 : 40 ),
                'to'    => webcare_update_text( $entry['version'] ?? '', $since ? 20 : 40 ),
                'how'   => in_array( $entry['how'] ?? '', [ 'manual', 'auto' ], true ) ? $entry['how'] : '',
            ];
        }
        // The log is written oldest first, so reversed it is already newest first (keeps same-second order).
        return array_slice( $rows, 0, 50 );
    } catch ( Throwable $ignored ) {
        return [];
    }
}

function webcare_next_auto_update() {
    try {
        $at = wp_next_scheduled( 'wp_version_check' );
        return is_numeric( $at ) && $at > 0 ? (int) $at : null;
    } catch ( Throwable $ignored ) {
        return null;
    }
}

function webcare_update_count_text() {
    $totals = webcare_update_totals();
    return sprintf( __( 'Updates applied since %1$s: %2$s', 'webcare' ), wp_date( get_option( 'date_format' ), (int) $totals['since'] ), number_format_i18n( $totals['count'] ) );
}

/* ------------------------------------------------------------------
 * Updates from the public GitHub repo (releases tagged vX.Y.Z)
 * ---------------------------------------------------------------- */

function webcare_setup_updater() {
    $loader = WEBCARE_PATH . 'lib/plugin-update-checker/plugin-update-checker.php';
    if ( ! file_exists( $loader ) ) {
        return;
    }

    // A problem with the updater must never take a client site down.
    try {
        require_once $loader;

        if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) ) {
            return;
        }

        $checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
            'https://github.com/APMCPD/webcare/',
            WEBCARE_PATH . 'webcare.php',
            'webcare'
        );
        $checker->setBranch( 'master' );
        // Withdrawing a release must also withdraw its tag and branch as update sources.
        add_filter( $checker->getUniqueName( 'vcs_update_detection_strategies' ), function ( $strategies ) {
            return array_intersect_key( $strategies, [ 'latest_release' => true ] );
        } );
    } catch ( \Throwable $e ) {
        error_log( '[Webcare] Updater could not start: ' . $e->getMessage() );
    }
}
webcare_setup_updater();

define( 'WEBCARE_UPDATE_DELAY_DAYS', 3 );

function webcare_update_delay_days() {
    return max( 0, min( 30, (int) apply_filters( 'webcare_update_delay_days', WEBCARE_UPDATE_DELAY_DAYS ) ) );
}

function webcare_is_test_site() {
    return 'test' === get_option( 'webcare_update_ring' );
}

function webcare_update_seen_at( $version ) {
    $seen = get_option( 'webcare_update_seen' );
    if ( is_array( $seen ) && ( $seen['version'] ?? null ) === $version && is_int( $seen['at'] ?? null ) && $seen['at'] > 0 ) {
        return $seen['at'];
    }
    return 0;
}

function webcare_auto_update( $update, $item ) {
    try {
        if ( ! is_object( $item ) || ! isset( $item->plugin ) || plugin_basename( WEBCARE_PATH . 'webcare.php' ) !== $item->plugin ) {
            return $update;
        }
        $version = $item->new_version ?? '';
        if ( ! is_string( $version ) || '' === $version || webcare_is_test_site() ) {
            return true;
        }
        // Nothing newer to install (WordPress also asks about up-to-date plugins): don't start a clock.
        if ( version_compare( $version, WEBCARE_VERSION, '<=' ) ) {
            return true;
        }
        $at = webcare_update_seen_at( $version );
        if ( ! $at ) {
            update_option( 'webcare_update_seen', [ 'version' => $version, 'at' => time() ], false );
            return false;
        }
        return time() - $at >= webcare_update_delay_days() * DAY_IN_SECONDS;
    } catch ( \Throwable $e ) {
        return true;
    }
}
add_filter( 'auto_update_plugin', 'webcare_auto_update', 10, 2 );

function webcare_handle_update_ring() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorised', '', [ 'response' => 403 ] );
    }
    check_admin_referer( 'webcare_update_ring' );
    $ring = $_POST['webcare_update_ring'] ?? '';
    $ring = is_string( $ring ) ? wp_unslash( $ring ) : '';
    if ( ! in_array( $ring, [ 'test', 'standard' ], true ) ) {
        webcare_redirect( 'update_ring_invalid' );
        return;
    }
    update_option( 'webcare_update_ring', $ring, false );
    webcare_redirect( 'update_ring_saved' );
}
