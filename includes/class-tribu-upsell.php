<?php
/**
 * "Tribu Pro" box shown in the free version. Hidden once a Pro license is active.
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upgrade hints.
 */
class Tribu_Upsell {

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! self::show() ) {
			return;
		}
		add_action( 'add_meta_boxes_' . Tribu_Groups::POST_TYPE, array( __CLASS__, 'meta_box' ) );
	}

	/**
	 * Should the hints be shown?
	 *
	 * @return bool
	 */
	public static function show() {
		if ( ! function_exists( 'tgftl_fs' ) ) {
			return false;
		}
		return ! tgftl_fs()->can_use_premium_code();
	}

	/**
	 * Register the box on the group screen.
	 */
	public static function meta_box() {
		add_meta_box( 'tribu_pro_upsell', __( 'Tribu Pro', 'tribu-groups-for-tutor-lms' ), array( __CLASS__, 'box' ), Tribu_Groups::POST_TYPE, 'side', 'low' );
	}

	/**
	 * Box content.
	 */
	public static function box() {
		$features = array(
			__( 'Seat limits and an invitation link or code so people join on their own', 'tribu-groups-for-tutor-lms' ),
			__( 'Deadlines per group with automatic email reminders', 'tribu-groups-for-tutor-lms' ),
			__( 'Weekly progress summary emailed to each group leader', 'tribu-groups-for-tutor-lms' ),
		);
		echo '<p>' . esc_html__( 'Sell and manage training for whole teams:', 'tribu-groups-for-tutor-lms' ) . '</p><ul style="list-style:disc;padding-left:18px">';
		foreach ( $features as $f ) {
			echo '<li>' . esc_html( $f ) . '</li>';
		}
		echo '</ul><p><a class="button button-primary" href="' . esc_url( tgftl_fs()->get_upgrade_url() ) . '">' . esc_html__( 'Upgrade to Pro', 'tribu-groups-for-tutor-lms' ) . '</a></p>';
	}
}
