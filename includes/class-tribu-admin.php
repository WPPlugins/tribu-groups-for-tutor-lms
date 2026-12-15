<?php
/**
 * Admin screens: report, settings, notices and CSV export.
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class Tribu_Admin {

	const PARENT = 'edit.php?post_type=tribu_group';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_post_tribu_save_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_post_tribu_export', array( __CLASS__, 'export' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TRIBU_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Report URL.
	 *
	 * @param int $group_id Group.
	 * @return string
	 */
	public static function report_url( $group_id = 0 ) {
		$args = array(
			'post_type' => Tribu_Groups::POST_TYPE,
			'page'      => 'tribu-report',
		);
		if ( $group_id ) {
			$args['group'] = (int) $group_id;
		}
		return add_query_arg( $args, admin_url( 'edit.php' ) );
	}

	/**
	 * CSV export URL (works for admins and group leaders).
	 *
	 * @param int $group_id Group.
	 * @return string
	 */
	public static function export_url( $group_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'tribu_export',
					'group'  => (int) $group_id,
				),
				admin_url( 'admin-post.php' )
			),
			'tribu_export_' . (int) $group_id
		);
	}

	/**
	 * Settings link in the plugins list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( add_query_arg( array( 'post_type' => Tribu_Groups::POST_TYPE, 'page' => 'tribu-settings' ), admin_url( 'edit.php' ) ) ) . '">' . esc_html__( 'Settings', 'tribu-groups-for-tutor-lms' ) . '</a>' );
		return $links;
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_submenu_page( self::PARENT, __( 'Group report', 'tribu-groups-for-tutor-lms' ), __( 'Reports', 'tribu-groups-for-tutor-lms' ), 'manage_options', 'tribu-report', array( __CLASS__, 'page_report' ) );
		add_submenu_page( self::PARENT, __( 'Tribu settings', 'tribu-groups-for-tutor-lms' ), __( 'Settings', 'tribu-groups-for-tutor-lms' ), 'manage_options', 'tribu-settings', array( __CLASS__, 'page_settings' ) );
	}

	/**
	 * Styles and scripts on our screens only.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( ! self::is_our_screen() ) {
			return;
		}
		wp_enqueue_style( 'tribu-front', TRIBU_URL . 'assets/css/front.css', array(), TRIBU_VERSION );
		wp_enqueue_style( 'tribu-admin', TRIBU_URL . 'assets/css/admin.css', array( 'tribu-front' ), TRIBU_VERSION );
		wp_add_inline_style( 'tribu-admin', Tribu_Brand::css_vars() );
		wp_enqueue_script( 'tribu-admin', TRIBU_URL . 'assets/js/admin.js', array(), TRIBU_VERSION, true );
	}

	/**
	 * Is the current admin screen one of Tribu's (groups, report or settings)?
	 *
	 * @return bool
	 */
	private static function is_our_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		return Tribu_Groups::POST_TYPE === $screen->post_type || false !== strpos( (string) $screen->id, 'tribu-report' ) || false !== strpos( (string) $screen->id, 'tribu-settings' );
	}

	/**
	 * Result of the last save.
	 */
	public static function notices() {
		if ( ! self::is_our_screen() ) {
			return;
		}
		$key  = 'tribu_notice_' . get_current_user_id();
		$data = get_transient( $key );
		if ( ! is_array( $data ) ) {
			return;
		}
		delete_transient( $key );
		$msgs = array();
		$r    = $data['result'] ?? array();
		if ( ! empty( $r['added'] ) ) {
			/* translators: %s: number of members */
			$msgs[] = sprintf( _n( '%s member added.', '%s members added.', $r['added'], 'tribu-groups-for-tutor-lms' ), number_format_i18n( $r['added'] ) );
		}
		if ( ! empty( $r['created'] ) ) {
			/* translators: %s: number of accounts */
			$msgs[] = sprintf( _n( '%s new account created.', '%s new accounts created.', $r['created'], 'tribu-groups-for-tutor-lms' ), number_format_i18n( $r['created'] ) );
		}
		if ( ! empty( $r['existing'] ) ) {
			/* translators: %s: number of people */
			$msgs[] = sprintf( _n( '%s person was already in the group.', '%s people were already in the group.', $r['existing'], 'tribu-groups-for-tutor-lms' ), number_format_i18n( $r['existing'] ) );
		}
		if ( ! empty( $r['full'] ) ) {
			/* translators: %s: number of people */
			$msgs[] = sprintf( _n( '%s person could not join because the group has no seats left.', '%s people could not join because the group has no seats left.', $r['full'], 'tribu-groups-for-tutor-lms' ), number_format_i18n( $r['full'] ) );
		}
		if ( ! empty( $data['removed'] ) ) {
			/* translators: %s: number of members */
			$msgs[] = sprintf( _n( '%s member removed.', '%s members removed.', $data['removed'], 'tribu-groups-for-tutor-lms' ), number_format_i18n( $data['removed'] ) );
		}
		if ( ! empty( $data['enrolled'] ) ) {
			/* translators: %s: number of enrollments */
			$msgs[] = sprintf( _n( '%s new course enrollment.', '%s new course enrollments.', $data['enrolled'], 'tribu-groups-for-tutor-lms' ), number_format_i18n( $data['enrolled'] ) );
		}
		if ( $msgs ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( implode( ' ', $msgs ) ) . '</p></div>';
		}
		$warn = array();
		if ( ! empty( $r['not_found'] ) ) {
			/* translators: %s: list of emails or usernames */
			$warn[] = sprintf( __( 'Not found (no account with that email or username): %s', 'tribu-groups-for-tutor-lms' ), implode( ', ', $r['not_found'] ) );
		}
		if ( ! empty( $r['invalid'] ) ) {
			/* translators: %s: list of lines */
			$warn[] = sprintf( __( 'Lines that could not be read: %s', 'tribu-groups-for-tutor-lms' ), implode( ', ', $r['invalid'] ) );
		}
		if ( ! empty( $data['missing_leaders'] ) ) {
			/* translators: %s: list of emails or usernames */
			$warn[] = sprintf( __( 'These leaders do not have an account and were not saved: %s', 'tribu-groups-for-tutor-lms' ), implode( ', ', $data['missing_leaders'] ) );
		}
		foreach ( $warn as $w ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $w ) . '</p></div>';
		}
	}

	/* ------------------------------------------------------------------ */
	/* Report                                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * Report page.
	 */
	public static function page_report() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tribu-groups-for-tutor-lms' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only group selector.
		$group_id = isset( $_GET['group'] ) ? absint( $_GET['group'] ) : 0;
		$groups   = get_posts(
			array(
				'post_type'      => Tribu_Groups::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		if ( ! $group_id && $groups ) {
			$group_id = $groups[0]->ID;
		}
		echo '<div class="wrap tribu-wrap"><h1>' . esc_html__( 'Group report', 'tribu-groups-for-tutor-lms' ) . '</h1>';
		if ( ! $groups ) {
			echo '<p>' . esc_html__( 'Create your first group to see its progress here.', 'tribu-groups-for-tutor-lms' ) . ' <a class="button button-primary" href="' . esc_url( admin_url( 'post-new.php?post_type=' . Tribu_Groups::POST_TYPE ) ) . '">' . esc_html__( 'Add group', 'tribu-groups-for-tutor-lms' ) . '</a></p></div>';
			return;
		}
		echo '<form method="get" class="tribu-picker"><input type="hidden" name="post_type" value="' . esc_attr( Tribu_Groups::POST_TYPE ) . '"><input type="hidden" name="page" value="tribu-report">';
		echo '<label for="tribu-group-pick">' . esc_html__( 'Group', 'tribu-groups-for-tutor-lms' ) . '</label> <select id="tribu-group-pick" name="group" onchange="this.form.submit()">';
		foreach ( $groups as $g ) {
			echo '<option value="' . esc_attr( $g->ID ) . '" ' . selected( $group_id, $g->ID, false ) . '>' . esc_html( get_the_title( $g ) ) . '</option>';
		}
		echo '</select> <noscript><button class="button">' . esc_html__( 'View', 'tribu-groups-for-tutor-lms' ) . '</button></noscript></form>';

		if ( ! Tribu_Groups::exists( $group_id ) ) {
			echo '<p>' . esc_html__( 'Group not found.', 'tribu-groups-for-tutor-lms' ) . '</p></div>';
			return;
		}
		echo '<div class="tribu-front">';
		self::render_report( $group_id, true );
		echo '</div></div>';
	}

	/**
	 * Small inline icon.
	 *
	 * @param string $name Icon.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'users'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
			'book'   => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
			'chart'  => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>',
			'check'  => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
			'award'  => '<circle cx="12" cy="8" r="6"/><path d="M15.48 12.89 17 22l-5-3-5 3 1.52-9.11"/>',
			'down'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return '<svg class="tribu-ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Status chip of a course cell.
	 *
	 * @param array $c Cell.
	 * @return string
	 */
	private static function chip( $c ) {
		if ( ! $c['enrolled'] ) {
			return '<span class="tribu-chip is-off">' . esc_html__( 'Not enrolled', 'tribu-groups-for-tutor-lms' ) . '</span>';
		}
		if ( $c['completed'] ) {
			return '<span class="tribu-chip is-done">' . esc_html__( 'Completed', 'tribu-groups-for-tutor-lms' ) . '</span>';
		}
		if ( $c['progress'] > 0 ) {
			return '<span class="tribu-chip is-on">' . esc_html__( 'In progress', 'tribu-groups-for-tutor-lms' ) . '</span>';
		}
		return '<span class="tribu-chip">' . esc_html__( 'Not started', 'tribu-groups-for-tutor-lms' ) . '</span>';
	}

	/**
	 * Report markup, shared with the leader dashboard.
	 *
	 * @param int  $group_id Group.
	 * @param bool $is_admin Admin context (adds edit link).
	 */
	public static function render_report( $group_id, $is_admin = false ) {
		$data = Tribu_Report::data( $group_id );
		$s    = $data['summary'];
		$rate = $s['possible'] ? (int) round( $s['completions'] / $s['possible'] * 100 ) : 0;

		$cards = array(
			array( 'users', __( 'Members', 'tribu-groups-for-tutor-lms' ), number_format_i18n( $s['members'] ), '' ),
			array( 'book', __( 'Courses', 'tribu-groups-for-tutor-lms' ), number_format_i18n( $s['courses'] ), '' ),
			array( 'chart', __( 'Average progress', 'tribu-groups-for-tutor-lms' ), $s['average'] . '%', Tribu_Report::bar( $s['average'] ) ),
			/* translators: %s: completion rate */
			array( 'check', __( 'Courses completed', 'tribu-groups-for-tutor-lms' ), number_format_i18n( $s['completions'] ) . ' / ' . number_format_i18n( $s['possible'] ), '<small>' . esc_html( sprintf( __( '%s%% completion rate', 'tribu-groups-for-tutor-lms' ), $rate ) ) . '</small>' ),
		);
		echo '<div class="tribu-cards">';
		foreach ( $cards as $c ) {
			echo '<div class="tribu-card"><span class="tribu-card__icon">' . self::icon( $c[0] ) . '</span><div class="tribu-card__body"><span class="tribu-card__label">' . esc_html( $c[1] ) . '</span><strong class="tribu-card__value">' . esc_html( $c[2] ) . '</strong>' . $c[3] . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon is static SVG; extras are escaped above.
		}
		echo '</div>';

		if ( ! $data['courses'] ) {
			echo '<div class="tribu-emptybox">' . esc_html__( 'This group has no courses assigned yet.', 'tribu-groups-for-tutor-lms' ) . '</div>';
			return;
		}
		if ( ! $data['rows'] ) {
			echo '<div class="tribu-emptybox">' . esc_html__( 'This group has no members yet.', 'tribu-groups-for-tutor-lms' ) . '</div>';
			return;
		}

		echo '<div class="tribu-toolbar"><input type="search" class="tribu-filter" data-target="tribu-report-' . esc_attr( $group_id ) . '" placeholder="' . esc_attr__( 'Filter by name or email…', 'tribu-groups-for-tutor-lms' ) . '" aria-label="' . esc_attr__( 'Filter by name or email…', 'tribu-groups-for-tutor-lms' ) . '"><span class="tribu-toolbar__actions">';
		if ( $is_admin ) {
			echo '<a class="tribu-btn tribu-btn--ghost" href="' . esc_url( get_edit_post_link( $group_id ) ) . '">' . esc_html__( 'Edit group', 'tribu-groups-for-tutor-lms' ) . '</a>';
		}
		echo '<a class="tribu-btn" href="' . esc_url( self::export_url( $group_id ) ) . '">' . self::icon( 'down' ) . esc_html__( 'Download CSV', 'tribu-groups-for-tutor-lms' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		echo '</span></div>';

		echo '<div class="tribu-people" id="tribu-report-' . esc_attr( $group_id ) . '">';
		foreach ( $data['rows'] as $row ) {
			echo '<article class="tribu-row">';
			echo '<header class="tribu-row__head"><div class="tribu-person">' . get_avatar( $row['user_id'], 44, '', '', array( 'class' => 'tribu-avatar' ) ) . '<span><strong>' . esc_html( $row['name'] ) . '</strong><small>' . esc_html( $row['email'] ) . '</small></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_avatar() is escaped by core.
			echo '<div class="tribu-row__avg"><span class="tribu-row__label">' . esc_html__( 'Average', 'tribu-groups-for-tutor-lms' ) . '</span>' . Tribu_Report::bar( $row['average'] ) . '</div></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bar() escapes its output.
			echo '<ul class="tribu-row__courses">';
			foreach ( $row['courses'] as $cid => $c ) {
				echo '<li class="tribu-course' . ( $c['completed'] ? ' is-done' : '' ) . '"><span class="tribu-course__title">' . esc_html( $data['courses'][ $cid ] ) . '</span><div class="tribu-course__meta">' . self::chip( $c ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chip() escapes its output.
				if ( $c['certificate'] ) {
					echo '<a class="tribu-cert" href="' . esc_url( $c['certificate'] ) . '" target="_blank" rel="noopener">' . self::icon( 'award' ) . esc_html__( 'Certificate', 'tribu-groups-for-tutor-lms' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
				}
				echo '</div>';
				if ( $c['enrolled'] ) {
					echo Tribu_Report::bar( $c['progress'], (bool) $c['completed'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bar() escapes its output.
				}
				if ( $c['completed'] ) {
					/* translators: %s: date */
					echo '<small class="tribu-done">' . esc_html( sprintf( __( 'Completed %s', 'tribu-groups-for-tutor-lms' ), mysql2date( get_option( 'date_format' ), $c['completed'] ) ) ) . '</small>';
				}
				echo '</li>';
			}
			echo '</ul></article>';
		}
		echo '</div>';
	}

	/**
	 * CSV export (admins and leaders of the group).
	 */
	public static function export() {
		$group_id = isset( $_GET['group'] ) ? absint( $_GET['group'] ) : 0;
		check_admin_referer( 'tribu_export_' . $group_id );
		if ( ! Tribu_Groups::exists( $group_id ) ) {
			wp_die( esc_html__( 'Group not found.', 'tribu-groups-for-tutor-lms' ) );
		}
		if ( ! current_user_can( 'manage_options' ) && ! Tribu_Groups::is_leader( $group_id, get_current_user_id() ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tribu-groups-for-tutor-lms' ), 403 );
		}
		Tribu_Report::csv( $group_id );
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Settings page.
	 */
	public static function page_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tribu-groups-for-tutor-lms' ) );
		}
		$s = Tribu_Groups::settings();
		echo '<div class="wrap tribu-wrap"><h1>' . esc_html__( 'Tribu settings', 'tribu-groups-for-tutor-lms' ) . '</h1>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a notice.
		if ( isset( $_GET['updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'tribu-groups-for-tutor-lms' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'tribu_save_settings' );
		echo '<input type="hidden" name="action" value="tribu_save_settings"><table class="form-table" role="presentation">';
		echo '<tr><th scope="row">' . esc_html__( 'Group leaders', 'tribu-groups-for-tutor-lms' ) . '</th><td>'
			. '<label><input type="checkbox" name="leaders_can_add" value="1" ' . checked( (bool) $s['leaders_can_add'], true, false ) . '> ' . esc_html__( 'Leaders can add members to their groups (only people who already have an account)', 'tribu-groups-for-tutor-lms' ) . '</label><br>'
			. '<label><input type="checkbox" name="leaders_can_remove" value="1" ' . checked( (bool) $s['leaders_can_remove'], true, false ) . '> ' . esc_html__( 'Leaders can remove members from their groups', 'tribu-groups-for-tutor-lms' ) . '</label></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'New accounts', 'tribu-groups-for-tutor-lms' ) . '</th><td><label><input type="checkbox" name="create_accounts" value="1" ' . checked( (bool) $s['create_accounts'], true, false ) . '> ' . esc_html__( 'Tick "create accounts" by default when an administrator adds members', 'tribu-groups-for-tutor-lms' ) . '</label></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Removing a member', 'tribu-groups-for-tutor-lms' ) . '</th><td><label><input type="checkbox" name="unenroll_on_remove" value="1" ' . checked( (bool) $s['unenroll_on_remove'], true, false ) . '> ' . esc_html__( 'Also cancel their enrollment in the group\'s courses (unless another of their groups includes the course)', 'tribu-groups-for-tutor-lms' ) . '</label></td></tr>';
		$tribu_brand = Tribu_Brand::get();
		echo '<tr><th scope="row"><label for="tribu-brand">' . esc_html__( 'Colour', 'tribu-groups-for-tutor-lms' ) . '</label></th><td><input id="tribu-brand" type="text" class="tribu-color" name="brand_primary" value="' . esc_attr( $s['brand_primary'] ) . '" placeholder="' . esc_attr( $tribu_brand['primary'] ) . '" maxlength="7" pattern="#?[0-9a-fA-F]{3,6}"> <span class="tribu-swatch" style="background:' . esc_attr( $tribu_brand['primary'] ) . '"></span><p class="description">'
			/* translators: %s: where the colour was detected */
			. esc_html( sprintf( __( 'Leave empty to use your site\'s colour automatically (now taken from: %s). Fonts are always inherited from your theme.', 'tribu-groups-for-tutor-lms' ), Tribu_Brand::source_label() ) ) . '</p></td></tr>';
		echo '<tr><th scope="row"><label for="tribu-menu-label">' . esc_html__( 'Dashboard tab label', 'tribu-groups-for-tutor-lms' ) . '</label></th><td><input id="tribu-menu-label" type="text" class="regular-text" name="menu_label" value="' . esc_attr( $s['menu_label'] ) . '" placeholder="' . esc_attr__( 'My groups', 'tribu-groups-for-tutor-lms' ) . '"><p class="description">' . esc_html__( 'Shown only to group leaders in the Tutor LMS student dashboard. You can also place the leader dashboard on any page with the [tribu_leader_dashboard] shortcode.', 'tribu-groups-for-tutor-lms' ) . '</p></td></tr>';
		echo '</table>';
		submit_button();
		echo '</form></div>';
	}

	/**
	 * Save settings.
	 */
	public static function save_settings() {
		check_admin_referer( 'tribu_save_settings' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tribu-groups-for-tutor-lms' ) );
		}
		$s = array(
			'leaders_can_add'    => empty( $_POST['leaders_can_add'] ) ? 0 : 1,
			'leaders_can_remove' => empty( $_POST['leaders_can_remove'] ) ? 0 : 1,
			'create_accounts'    => empty( $_POST['create_accounts'] ) ? 0 : 1,
			'unenroll_on_remove' => empty( $_POST['unenroll_on_remove'] ) ? 0 : 1,
			'menu_label'         => isset( $_POST['menu_label'] ) ? sanitize_text_field( wp_unslash( $_POST['menu_label'] ) ) : '',
			'brand_primary'      => isset( $_POST['brand_primary'] ) ? (string) sanitize_hex_color( '#' . ltrim( sanitize_text_field( wp_unslash( $_POST['brand_primary'] ) ), '#' ) ) : '',
		);
		update_option( Tribu_Groups::OPTION, $s );
		wp_safe_redirect( add_query_arg( array( 'post_type' => Tribu_Groups::POST_TYPE, 'page' => 'tribu-settings', 'updated' => 1 ), admin_url( 'edit.php' ) ) );
		exit;
	}
}
