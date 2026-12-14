<?php
/**
 * Members table.
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores which users belong to which group.
 */
class Tribu_DB {

	const DB_VERSION = '1';
	const OPTION     = 'tribu_db_version';

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'tribu_members';
	}

	/**
	 * Create or update the table.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			group_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			added_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY group_user (group_id,user_id),
			KEY user_id (user_id)
		) {$charset};";
		dbDelta( $sql );
		update_option( self::OPTION, self::DB_VERSION );
	}

	/**
	 * Install the table when the plugin was updated without reactivation.
	 */
	public static function maybe_upgrade() {
		if ( get_option( self::OPTION ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Add a member. Returns true when the user was newly added.
	 *
	 * @param int $group_id Group.
	 * @param int $user_id  User.
	 * @return bool
	 */
	public static function add( $group_id, $user_id ) {
		global $wpdb;
		$group_id = absint( $group_id );
		$user_id  = absint( $user_id );
		if ( ! $group_id || ! $user_id || self::is_member( $group_id, $user_id ) ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table.
		$ok = $wpdb->insert(
			self::table(),
			array(
				'group_id' => $group_id,
				'user_id'  => $user_id,
				'added_at' => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s' )
		);
		wp_cache_delete( 'members_' . $group_id, 'tribu' );
		wp_cache_delete( 'groups_' . $user_id, 'tribu' );
		return (bool) $ok;
	}

	/**
	 * Remove a member.
	 *
	 * @param int $group_id Group.
	 * @param int $user_id  User.
	 * @return bool
	 */
	public static function remove( $group_id, $user_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table.
		$ok = $wpdb->delete(
			self::table(),
			array(
				'group_id' => absint( $group_id ),
				'user_id'  => absint( $user_id ),
			),
			array( '%d', '%d' )
		);
		wp_cache_delete( 'members_' . absint( $group_id ), 'tribu' );
		wp_cache_delete( 'groups_' . absint( $user_id ), 'tribu' );
		return (bool) $ok;
	}

	/**
	 * Remove every member of a group (used when a group is deleted).
	 *
	 * @param int $group_id Group.
	 */
	public static function delete_group( $group_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table.
		$wpdb->delete( self::table(), array( 'group_id' => absint( $group_id ) ), array( '%d' ) );
		wp_cache_delete( 'members_' . absint( $group_id ), 'tribu' );
	}

	/**
	 * Remove a user from every group (used when a user is deleted).
	 *
	 * @param int $user_id User.
	 */
	public static function delete_user( $user_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table.
		$wpdb->delete( self::table(), array( 'user_id' => absint( $user_id ) ), array( '%d' ) );
		wp_cache_delete( 'groups_' . absint( $user_id ), 'tribu' );
	}

	/**
	 * Is the user a member of the group?
	 *
	 * @param int $group_id Group.
	 * @param int $user_id  User.
	 * @return bool
	 */
	public static function is_member( $group_id, $user_id ) {
		return in_array( absint( $user_id ), self::members( $group_id ), true );
	}

	/**
	 * Member IDs of a group.
	 *
	 * @param int $group_id Group.
	 * @return int[]
	 */
	public static function members( $group_id ) {
		global $wpdb;
		$group_id = absint( $group_id );
		$cached   = wp_cache_get( 'members_' . $group_id, 'tribu' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table, result cached below.
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM %i WHERE group_id = %d ORDER BY id ASC', $table, $group_id ) );
		$ids = array_map( 'intval', (array) $ids );
		wp_cache_set( 'members_' . $group_id, $ids, 'tribu' );
		return $ids;
	}

	/**
	 * Count members of a group.
	 *
	 * @param int $group_id Group.
	 * @return int
	 */
	public static function count( $group_id ) {
		return count( self::members( $group_id ) );
	}

	/**
	 * Groups a user belongs to.
	 *
	 * @param int $user_id User.
	 * @return int[]
	 */
	public static function groups_of( $user_id ) {
		global $wpdb;
		$user_id = absint( $user_id );
		$cached  = wp_cache_get( 'groups_' . $user_id, 'tribu' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table, result cached below.
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT group_id FROM %i WHERE user_id = %d', $table, $user_id ) );
		$ids = array_map( 'intval', (array) $ids );
		wp_cache_set( 'groups_' . $user_id, $ids, 'tribu' );
		return $ids;
	}
}
