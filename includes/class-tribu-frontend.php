<?php
/**
 * Front end: leader dashboard (Tutor LMS dashboard tab and shortcode) and leader actions.
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
class Tribu_Frontend {

	const SLUG = 'my-groups';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'tutor_dashboard/nav_items', array( __CLASS__, 'nav' ) );
		add_filter( 'tutor_dashboard/permalinks', array( __CLASS__, 'permalinks' ) );
		add_filter( 'load_dashboard_template_part_from_other_location', array( __CLASS__, 'template' ) );
		add_shortcode( 'tribu_leader_dashboard', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'admin_post_tribu_leader_add', array( __CLASS__, 'leader_add' ) );
		add_action( 'admin_post_tribu_leader_remove', array( __CLASS__, 'leader_remove' ) );
	}

	/**
	 * Register the stylesheet (enqueued only where the dashboard is shown).
	 */
	public static function register_assets() {
		wp_register_style( 'tribu-front', TRIBU_URL . 'assets/css/front.css', array(), TRIBU_VERSION );
		wp_add_inline_style( 'tribu-front', Tribu_Brand::css_vars() );
		wp_register_script( 'tribu-front', TRIBU_URL . 'assets/js/admin.js', array(), TRIBU_VERSION, true );
	}

	/**
	 * Dashboard URL for the tab.
	 *
	 * @param array $args Query args.
	 * @return string
	 */
	public static function url( $args = array() ) {
		$base = Tribu_Tutor::dashboard_url( self::SLUG );
		return $args ? add_query_arg( $args, $base ) : $base;
	}

	/**
	 * Rewrite rule for the tab (always registered, so the URL works for every leader).
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function permalinks( $pages ) {
		if ( is_array( $pages ) ) {
			$pages[ self::SLUG ] = array( 'title' => 'Groups' );
		}
		return $pages;
	}

	/**
	 * Tab in the student dashboard, only for group leaders.
	 *
	 * @param array $items Menu.
	 * @return array
	 */
	public static function nav( $items ) {
		if ( ! is_array( $items ) || ! is_user_logged_in() || ! Tribu_Groups::led_by( get_current_user_id() ) ) {
			return $items;
		}
		$item = array(
			'title' => Tribu_Groups::menu_label(),
			'icon'  => 'tutor-icon-user-bold',
		);
		$out = array();
		foreach ( $items as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'enrolled-courses' === $k || 'courses' === $k ) {
				$out[ self::SLUG ] = $item;
			}
		}
		if ( ! isset( $out[ self::SLUG ] ) ) {
			$out[ self::SLUG ] = $item;
		}
		return $out;
	}

	/**
	 * Load our template inside the Tutor LMS dashboard.
	 *
	 * @param string $location Template path.
	 * @return string
	 */
	public static function template( $location ) {
		if ( self::SLUG === get_query_var( 'tutor_dashboard_page' ) ) {
			wp_enqueue_style( 'tribu-front' );
			wp_enqueue_script( 'tribu-front' );
			return TRIBU_DIR . 'templates/leader-dashboard.php';
		}
		return $location;
	}

	/**
	 * Shortcode [tribu_leader_dashboard].
	 *
	 * @return string
	 */
	public static function shortcode() {
		wp_enqueue_style( 'tribu-front' );
		wp_enqueue_script( 'tribu-front' );
		ob_start();
		$tribu_in_shortcode = true;
		include TRIBU_DIR . 'templates/leader-dashboard.php';
		return ob_get_clean();
	}

	/**
	 * Group selected in the dashboard (read-only navigation; access is checked against the user's own groups).
	 *
	 * @param WP_Post[] $groups Groups led by the user.
	 * @return int
	 */
	public static function current_group( $groups ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only selector, validated against the user's groups.
		$wanted = isset( $_GET['tribu_group'] ) ? absint( $_GET['tribu_group'] ) : 0;
		$ids    = wp_list_pluck( $groups, 'ID' );
		if ( $wanted && in_array( $wanted, array_map( 'intval', $ids ), true ) ) {
			return $wanted;
		}
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Result message after a leader action (display only).
	 *
	 * @return string
	 */
	public static function message() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects a fixed message.
		$code = isset( $_GET['tribu_msg'] ) ? sanitize_key( wp_unslash( $_GET['tribu_msg'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only a number shown in the message.
		$n    = isset( $_GET['tribu_n'] ) ? absint( $_GET['tribu_n'] ) : 0;
		switch ( $code ) {
			case 'added':
				/* translators: %s: number of members */
				return sprintf( _n( '%s member added.', '%s members added.', $n, 'tribu-groups-for-tutor-lms' ), number_format_i18n( $n ) );
			case 'none':
				return __( 'Nobody was added. Check that each email or username belongs to an existing account and is not already in the group.', 'tribu-groups-for-tutor-lms' );
			case 'removed':
				return __( 'Member removed.', 'tribu-groups-for-tutor-lms' );
			case 'full':
				return __( 'Nobody was added: the group has no seats left.', 'tribu-groups-for-tutor-lms' );
		}
		return '';
	}

	/**
	 * Check that the current user leads the group (the nonce is verified by the caller).
	 *
	 * @param int $group_id Group.
	 * @return int Group ID.
	 */
	private static function guard( $group_id ) {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Please log in.', 'tribu-groups-for-tutor-lms' ), 403 );
		}
		if ( ! Tribu_Groups::exists( $group_id ) || ! Tribu_Groups::is_leader( $group_id, get_current_user_id() ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tribu-groups-for-tutor-lms' ), 403 );
		}
		return $group_id;
	}

	/**
	 * Redirect back to the dashboard.
	 *
	 * @param int    $group_id Group.
	 * @param string $msg      Message code.
	 * @param int    $n        Number.
	 */
	private static function back( $group_id, $msg, $n = 0 ) {
		$back = wp_get_referer();
		$back = $back ? $back : self::url();
		$back = remove_query_arg( array( 'tribu_msg', 'tribu_n' ), $back );
		wp_safe_redirect(
			add_query_arg(
				array(
					'tribu_group' => $group_id,
					'tribu_msg'   => $msg,
					'tribu_n'     => $n,
				),
				$back
			)
		);
		exit;
	}

	/**
	 * Leader adds members (existing accounts only).
	 */
	public static function leader_add() {
		$group_id = isset( $_POST['tribu_group'] ) ? absint( $_POST['tribu_group'] ) : 0;
		check_admin_referer( 'tribu_leader_add_' . $group_id );
		self::guard( $group_id );
		if ( ! Tribu_Groups::settings()['leaders_can_add'] ) {
			wp_die( esc_html__( 'Not allowed.', 'tribu-groups-for-tutor-lms' ), 403 );
		}
		$text   = isset( $_POST['tribu_people'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tribu_people'] ) ) : '';
		$result = Tribu_Groups::add_from_text( $group_id, $text, false );
		$code   = $result['added'] ? 'added' : ( $result['full'] ? 'full' : 'none' );
		self::back( $group_id, $code, $result['added'] );
	}

	/**
	 * Leader removes a member.
	 */
	public static function leader_remove() {
		$group_id = isset( $_POST['tribu_group'] ) ? absint( $_POST['tribu_group'] ) : 0;
		check_admin_referer( 'tribu_leader_remove_' . $group_id );
		self::guard( $group_id );
		if ( ! Tribu_Groups::settings()['leaders_can_remove'] ) {
			wp_die( esc_html__( 'Not allowed.', 'tribu-groups-for-tutor-lms' ), 403 );
		}
		$user_id = isset( $_POST['tribu_user'] ) ? absint( $_POST['tribu_user'] ) : 0;
		$removed = $user_id && Tribu_Groups::remove_member( $group_id, $user_id );
		self::back( $group_id, $removed ? 'removed' : '' );
	}
}
