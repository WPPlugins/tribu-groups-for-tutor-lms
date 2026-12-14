<?php
/**
 * Uninstall: removes Tribu's groups, settings and members table.
 * Course enrollments made by Tribu are kept, since they belong to Tutor LMS.
 *
 * @package Tribu
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$tribu_groups = get_posts(
	array(
		'post_type'      => 'tribu_group',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);
foreach ( $tribu_groups as $tribu_group_id ) {
	wp_delete_post( $tribu_group_id, true );
}

delete_option( 'tribu_settings' );
delete_option( 'tribu_db_version' );
delete_option( 'tribu_flush_rewrite' );

$tribu_table = $wpdb->prefix . 'tribu_members';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching -- Dropping our own table on uninstall.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $tribu_table ) );
