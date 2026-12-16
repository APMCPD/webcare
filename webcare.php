<?php
/**
 * Plugin Name: Webcare Connect
 * Description: Connects this website to the APM Webcare service: your service details, website health, business details and change requests in one place.
 * Version: 1.12.0
 * Author: APM
 * License: GPL-2.0+
 * Text Domain: webcare
 * Requires PHP: 7.4
 * Requires at least: 5.8
 *
 * Changelog:
 * 1.12.0 - Update history on the Webcare page; recent updates, next automatic update and email failures shared with APM.
 * 1.11.0 - Clearer website figures, report dates and recent requests.
 * 1.10.0 - Show quarterly website reports received from APM Reach.
 * 1.9.2 - On sites with the Complianz cookie banner, visits and enquiry clicks are only counted after the visitor accepts statistics cookies.
 * 1.9.1 - Visitors can opt out using [webcare_optout], Global Privacy Control or a Complianz statistics refusal. Clearer privacy wording, tighter spam limits and removal of the Doctor, Dentist and Optician business types. Tested up to WordPress 7.1.
 * 1.9.0 - Staged updates: test sites get new versions at their next update check; other sites wait 3 days, so a problem can be
 *         caught before it reaches every client. Administrators choose on the Webcare page. Updates now come only from published releases.
 * 1.8.0 - Reach sends website-approved reviews with names as Google gives them. The shortcode hides the entire feed if the last update is missing or more than 30 days old.
 * 1.7.2 - Email check now names the service FluentSMTP sends through (e.g. SMTP2GO) instead of wrongly saying
 *         "the server's basic mail function" when an API connection is used.
 * 1.7.1 - Business details can now specify who approves Google review replies. The signed reviews push returns this contact.
 * 1.7.0 - Google reviews: APM's health check app can send this site's latest Google reviews (a signed POST to
 *         /wp-json/webcare/v1/reviews), shown anywhere with the [webcare_reviews] shortcode. The website never
 *         contacts Google. Switch off per site with the 'webcare_reviews_endpoint' filter.
 * 1.5.0 - New "Email check" card on the Webcare page: a "Send a test email" button (to your own account address),
 *         a count of emails the website failed to send, and, for Administrators only, the email plugin in use and
 *         whether the sending domain has SPF and DMARC records.
 * 1.4.2 - Plugin renamed to "Webcare Connect": Plugins screen, admin menu, page heading and dashboard box. Folder,
 *         settings and automatic updates are unchanged. Emails still say [Webcare] (the service name).
 * 1.4.1 - Plugin renamed to "APM Webcare" on the Plugins screen. The Webcare menu, folder and updates are unchanged.
 * 1.4.0 - A signed, read-only "report feed" (/wp-json/webcare/v1/report) so APM's health check app can fetch this
 *         site's monthly figures for the quarterly report. Protected by a secret connection key that only
 *         Administrators see (Webcare page > "Connection to APM"). Switch off per site with the
 *         'webcare_report_feed' filter.
 * 1.3.1 - The home page is shown on its own line; "most-viewed pages" now lists the other pages.
 * 1.3.0 - Website visitor numbers on the Webcare page ("Your website this quarter"): visits, page views,
 *         most-viewed pages, where visits came from and phone/tablet/desktop share, as anonymous monthly
 *         totals. No cookies and nothing stored on visitors' devices. Switch off per site with the
 *         'webcare_track_visits' filter.
 * 1.2.0 - New "Enquiry actions" counts on the Webcare page: anonymous monthly totals of clicks on phone,
 *         email and online-booking links, plus contact form sends (Divi). No cookies, no names or contact details.
 *         "Online booking link" field added to Business details. Switch off per site with the
 *         'webcare_track_enquiries' filter.
 * 1.1.0 - New "Business details" page (Webcare menu): clients enter their phone, address, opening hours
 *         and services once, and Webcare publishes them invisibly for Google and AI assistants
 *         (added to Yoast SEO's own markup, or printed on its own if no SEO plugin is active).
 * 1.0.2 - Support emails go to webcare@apmcpd.co.uk by default (wp-config setting now optional); safer service wording.
 * 1.0.1 - Final service wording for APM Webcare; health check described as quarterly.
 * 1.0.0 - Initial release. Webcare page and dashboard widget, "Request a change" form
 *         (emails our support mailbox and confirms to the client), "Your service"
 *         information, and automatic updates from GitHub.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// If a second copy of this plugin is installed (e.g. an old folder left behind), stop here
// so the duplicate constants/functions don't crash the whole site.
if ( defined( 'WEBCARE_VERSION' ) ) {
    return;
}

// IMPORTANT: this number must always match the "Version:" line in the header above.
// Bump both together whenever you release an update.
define( 'WEBCARE_VERSION', '1.12.0' );

// Where change requests are emailed by default. A single site can override this by adding
// define( 'WEBCARE_SUPPORT_EMAIL', '...' ); to its wp-config.php (optional).
define( 'WEBCARE_DEFAULT_SUPPORT_EMAIL', 'webcare@apmcpd.co.uk' );
define( 'WEBCARE_PATH', plugin_dir_path( __FILE__ ) );
define( 'WEBCARE_URL', plugin_dir_url( __FILE__ ) );

// Who can see and use Webcare: Editors and Administrators (Authors/Contributors cannot).
define( 'WEBCARE_CAPABILITY', 'edit_pages' );

require_once WEBCARE_PATH . 'includes/config.php';
require_once WEBCARE_PATH . 'includes/admin-page.php';
require_once WEBCARE_PATH . 'includes/admin-charts.php';
require_once WEBCARE_PATH . 'includes/dashboard-widget.php';
require_once WEBCARE_PATH . 'includes/request-form.php';
require_once WEBCARE_PATH . 'includes/updater.php';
require_once WEBCARE_PATH . 'includes/schema-output.php';
require_once WEBCARE_PATH . 'includes/business-details.php';
require_once WEBCARE_PATH . 'includes/enquiry-tracking.php';
require_once WEBCARE_PATH . 'includes/visit-tracking.php';
require_once WEBCARE_PATH . 'includes/report-feed.php';
require_once WEBCARE_PATH . 'includes/reviews.php';
require_once WEBCARE_PATH . 'includes/quarterly-report.php';
require_once WEBCARE_PATH . 'includes/email-check.php';

// Menu page + styles. (The Business details submenu runs just after the main menu exists.)
add_action( 'admin_menu', 'webcare_register_menu' );
add_action( 'admin_menu', 'webcare_register_business_menu', 11 );
add_action( 'admin_enqueue_scripts', 'webcare_enqueue_assets' );

// Dashboard widget.
add_action( 'wp_dashboard_setup', 'webcare_register_dashboard_widget' );

// Form submission (logged-in users only - deliberately no "nopriv" version).
add_action( 'admin_post_webcare_request', 'webcare_handle_request' );
add_action( 'admin_post_webcare_business', 'webcare_handle_business' );
add_action( 'admin_post_webcare_new_key', 'webcare_handle_new_key' );
add_action( 'admin_post_webcare_email_test', 'webcare_handle_email_test' );

add_filter( 'upgrader_pre_install', 'webcare_note_old_version', 10, 2 );
add_filter( 'upgrader_post_install', 'webcare_note_installed_item', PHP_INT_MAX, 2 );
add_action( 'upgrader_process_complete', 'webcare_log_manual_updates', 10, 2 );
add_action( 'automatic_updates_complete', 'webcare_log_automatic_updates' );

add_action( 'admin_post_webcare_update_ring', 'webcare_handle_update_ring' );

// Email check: count every failed email on the site (contact forms, password resets, etc.).
// The counter is cheap and wrapped so it can never break the email that is failing.
add_action( 'wp_mail_failed', 'webcare_record_mail_failure' );

// Business details for Google & AI. Both hooks are always registered; each one checks which
// SEO plugin is active at the moment it runs, so plugin load order doesn't matter.
// - Yoast SEO active: our details are added to Yoast's own schema (priority 20, after Yoast builds it).
// - No SEO plugin: we print our own block in the page head.
// - Any other SEO plugin (or Yoast Local SEO): we do nothing.
add_filter( 'wpseo_schema_graph', 'webcare_filter_yoast_graph', 20, 2 );
add_action( 'wp_head', 'webcare_output_business_schema', 20 );

// Enquiry actions (anonymous totals of phone / email / booking clicks and contact form sends).
// - The small script is added to public pages only (never admin, builder or logged-in staff).
// - The script reports to our own REST address; no cookies, and only totals are kept.
// - Divi tells us when a contact form was sent (it passes three values, so we ask for 3).
// - Switch off on one site with: add_filter( 'webcare_track_enquiries', '__return_false' );
//   (visitor numbers have their own switch: add_filter( 'webcare_track_visits', '__return_false' );)
add_action( 'wp_enqueue_scripts', 'webcare_enqueue_tracking' );
add_action( 'rest_api_init', 'webcare_register_event_route' );
add_action( 'et_pb_contact_form_submit', 'webcare_count_divi_form', 10, 3 );

// Report feed for APM's health check app (signed, read-only; see includes/report-feed.php and docs/webcare-feed.md).
// - GET /wp-json/webcare/v1/report is only answered to requests signed with the site's connection key.
// - Switch off on one site with: add_filter( 'webcare_report_feed', '__return_false' );
add_action( 'rest_api_init', 'webcare_register_report_route' );
add_filter( 'rest_post_dispatch', 'webcare_feed_no_store', 10, 3 );

// Google reviews pushed by APM's health check app (signed POST; see includes/reviews.php and docs/webcare-feed.md).
// - Show them with the [webcare_reviews] shortcode (options: count, show_summary).
// - Switch off on one site with: add_filter( 'webcare_reviews_endpoint', '__return_false' );
add_action( 'rest_api_init', 'webcare_register_reviews_route' );
add_action( 'rest_api_init', 'webcare_register_quarterly_report_route' );
add_action( 'admin_notices', 'webcare_quarterly_report_notice' );
add_shortcode( 'webcare_reviews', 'webcare_reviews_shortcode' );
add_shortcode( 'webcare_optout', 'webcare_optout_shortcode' );

function webcare_optout_shortcode() {
    try {
        ob_start();
        ?>
        <div class="webcare-optout">
            <span aria-live="polite"><?php echo esc_html__( 'This website counts visits anonymously to help improve it. You can switch this off for this browser.', 'webcare' ); ?></span>
            <button type="button" hidden><?php echo esc_html__( 'Switch off counting', 'webcare' ); ?></button>
            <script>
            (function () {
                try {
                    var block = document.currentScript.parentNode;
                    var status = block.querySelector('span');
                    var button = block.querySelector('button');
                    function update(toggle) {
                        try {
                            var out = localStorage.getItem('webcare_optout') === '1';
                            if (toggle) {
                                if (out) {
                                    localStorage.removeItem('webcare_optout');
                                } else {
                                    localStorage.setItem('webcare_optout', '1');
                                }
                                out = !out;
                            }
                            var refused = navigator.globalPrivacyControl === true || /(?:^|;\s*)cmplz_statistics=deny(?:;|$)/.test(document.cookie);
                            status.textContent = out || refused ? 'Visit counting is off for this browser.' : 'Visit counting is on for this browser.';
                            button.textContent = out ? 'Switch counting back on' : 'Switch off counting';
                            button.hidden = refused;
                        } catch (e) {
                            status.textContent = 'This browser is blocking website storage, so a choice cannot be saved here. Turning on the Global Privacy Control setting in your browser also stops the counting.';
                            button.hidden = true;
                        }
                    }
                    button.addEventListener('click', function () { update(true); });
                    update(false);
                } catch (e) {}
            }());
            </script>
        </div>
        <?php
        return ob_get_clean();
    } catch ( Throwable $e ) {
        if ( ob_get_level() > 0 ) {
            ob_end_clean();
        }
        return '';
    }
}
