<?php

/**
 * Plugin Name:       Tribu – Groups for Tutor LMS
 * Description:       Groups and teams for Tutor LMS: assign courses to a group, enroll members in bulk and let group leaders follow their team's progress from the front end.
 * Version:           1.1.1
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
if ( function_exists( 'tgftl_fs' ) ) {
    // The free and Pro versions are both active: let Freemius deactivate the other one.
    tgftl_fs()->set_basename( false, __FILE__ );
} else {
    /**
     * DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE `function_exists` CALL ABOVE TO PROPERLY WORK.
     */
    if ( !function_exists( 'tgftl_fs' ) ) {
        /**
         * Freemius SDK access (licenses, Pro updates and the "Upgrade" screen).
         *
         * @return Freemius
         */
        function tgftl_fs() {
            global $tgftl_fs;
            if ( !isset( $tgftl_fs ) ) {
                require_once __DIR__ . '/vendor/freemius/start.php';
                $tgftl_fs = fs_dynamic_init( array(
                    'id'               => '49079',
                    'slug'             => 'tribu-groups-for-tutor-lms',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_661d0d7bba5e82d8482efbd85c3f1',
                    'is_premium'       => false,
                    'premium_suffix'   => 'Pro',
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    'is_org_compliant' => true,
                    'menu'             => array(
                        'slug'    => 'edit.php?post_type=tribu_group',
                        'support' => false,
                        'contact' => false,
                    ),
                    'is_live'          => true,
                ) );
            }
            return $tgftl_fs;
        }

        tgftl_fs();
        do_action( 'tgftl_fs_loaded' );
        /**
         * Uninstall: removes Tribu's groups, settings and members table.
         * Course enrollments made by Tribu are kept, since they belong to Tutor LMS.
         */
        function tribu_uninstall_cleanup() {
            global $wpdb;
            $tribu_groups = get_posts( array(
                'post_type'      => 'tribu_group',
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ) );
            foreach ( $tribu_groups as $tribu_group_id ) {
                wp_delete_post( $tribu_group_id, true );
            }
            foreach ( array(
                'tribu_settings',
                'tribu_db_version',
                'tribu_flush_rewrite',
                'tribu_pro_settings',
                'tribu_pro_last_summary'
            ) as $tribu_option ) {
                delete_option( $tribu_option );
            }
            wp_clear_scheduled_hook( 'tribu_pro_daily' );
            $tribu_table = $wpdb->prefix . 'tribu_members';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching -- Dropping our own table on uninstall.
            $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $tribu_table ) );
        }

        tgftl_fs()->add_action( 'after_uninstall', 'tribu_uninstall_cleanup' );
    }
    define( 'TRIBU_VERSION', '1.1.1' );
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
    require_once TRIBU_DIR . 'includes/class-tribu-upsell.php';
    if ( file_exists( TRIBU_DIR . 'includes/class-tribu-i18n.php' ) ) {
        require_once TRIBU_DIR . 'includes/class-tribu-i18n.php';
    }
    /**
     * Boot. Runs late so Tutor LMS is already loaded.
     */
    function tribu_boot() {
        tribu_load_bundled_translations();
        Tribu_DB::maybe_upgrade();
        Tribu_Groups::init();
        Tribu_Admin::init();
        Tribu_Frontend::init();
        Tribu_Upsell::init();
        if ( tgftl_fs()->is__premium_only() && tgftl_fs()->can_use_premium_code() ) {
            Tribu_Pro::init();
        }
        if ( !Tribu_Tutor::active() ) {
            add_action( 'admin_notices', 'tribu_missing_tutor_notice' );
        }
    }

    add_action( 'plugins_loaded', 'tribu_boot', 20 );
    /**
     * Load the translations shipped with the plugin (Pro strings) next to the WordPress.org language pack.
     */
    function tribu_load_bundled_translations() {
        $locale = determine_locale();
        $file = TRIBU_DIR . 'languages/tribu-pro-' . $locale . '.mo';
        if ( !file_exists( $file ) && 0 === strpos( $locale, 'es' ) ) {
            $file = TRIBU_DIR . 'languages/tribu-pro-es_ES.mo';
        }
        if ( !file_exists( $file ) ) {
            return;
        }
        // Load the WordPress.org language pack first, so loading our file does not stop it from loading.
        $pack = WP_LANG_DIR . '/plugins/tribu-groups-for-tutor-lms-' . $locale . '.mo';
        if ( file_exists( $pack ) ) {
            load_textdomain( 'tribu-groups-for-tutor-lms', $pack, $locale );
        }
        load_textdomain( 'tribu-groups-for-tutor-lms', $file, $locale );
    }

    /**
     * Notice shown when Tutor LMS is not active.
     */
    function tribu_missing_tutor_notice() {
        if ( !current_user_can( 'activate_plugins' ) ) {
            return;
        }
        // Only on the Plugins screen, where it can be acted on.
        $screen = ( function_exists( 'get_current_screen' ) ? get_current_screen() : null );
        if ( !$screen || 'plugins' !== $screen->id ) {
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
        wp_clear_scheduled_hook( 'tribu_pro_daily' );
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
}