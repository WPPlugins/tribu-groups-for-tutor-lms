<?php
/**
 * Plugin Name:       Tribu – Groups for Tutor LMS
 * Description:       Groups and teams for Tutor LMS (free version): assign courses to a group, enroll members in bulk and let group leaders follow their team's progress from the front end.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  tutor
 * Author:            Karla Oviedo
 * Author URI:        https://profiles.wordpress.org/oviedokarla/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tribu-groups-for-tutor-lms
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

define( 'TRIBU_VERSION', '1.0.0' );
define( 'TRIBU_FILE', __FILE__ );
define( 'TRIBU_DIR', plugin_dir_path( __FILE__ ) );
define( 'TRIBU_URL', plugin_dir_url( __FILE__ ) );

require_once TRIBU_DIR . 'includes/class-tribu-db.php';
require_once TRIBU_DIR . 'includes/class-tribu-tutor.php';
require_once TRIBU_DIR . 'includes/class-tribu-brand.php';
require_once TRIBU_DIR . 'includes/class-tribu-groups.php';
require_once TRIBU_DIR . 'includes/class-tribu-report.php';
require_once TRIBU_DIR . 'includes/class-tribu-admin.php';
require_once TRIBU_DIR . 'includes/class-tribu-frontend.php';

if ( file_exists( TRIBU_DIR . 'includes/class-tribu-i18n.php' ) ) {
	require_once TRIBU_DIR . 'includes/class-tribu-i18n.php';
}

/**
 * Boot. Runs late so Tutor LMS is already loaded.
 */
function tribu_boot() {
	Tribu_DB::maybe_upgrade();
	Tribu_Groups::init();
	Tribu_Admin::init();
	Tribu_Frontend::init();

	if ( ! Tribu_Tutor::active() ) {
		add_action( 'admin_notices', 'tribu_missing_tutor_notice' );
	}
}
add_action( 'plugins_loaded', 'tribu_boot', 20 );

/**
 * Notice shown when Tutor LMS is not active.
 */
function tribu_missing_tutor_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	// Only on the Plugins screen, where it can be acted on.
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'plugins' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Tribu:', 'tribu-groups-for-tutor-lms' ) . '</strong> ' . esc_html__( 'requires Tutor LMS to be active.', 'tribu-groups-for-tutor-lms' ) . '</p></div>';
}

/**
 * Activation: create the members table and refresh the dashboard URLs.
 */
function tribu_activate() {
	Tribu_DB::install();
	update_option( 'tribu_flush_rewrite', 1 );
}
register_activation_hook( __FILE__, 'tribu_activate' );

/**
 * Deactivation: refresh the dashboard URLs.
 */
function tribu_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'tribu_deactivate' );

/**
 * Flush the rewrite rules once, after Tutor LMS has registered its own.
 */
function tribu_maybe_flush() {
	if ( get_option( 'tribu_flush_rewrite' ) ) {
		delete_option( 'tribu_flush_rewrite' );
		flush_rewrite_rules();
	}
}
add_action( 'init', 'tribu_maybe_flush', 99 );
