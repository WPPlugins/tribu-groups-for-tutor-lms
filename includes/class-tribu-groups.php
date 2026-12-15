<?php
/**
 * Groups: post type, courses, leaders, members and enrollment.
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

/**
 * Group model and edit screen.
 */
class Tribu_Groups {

	const POST_TYPE    = 'tribu_group';
	const META_COURSES = '_tribu_courses';
	const META_LEADERS = '_tribu_leaders';
	const OPTION       = 'tribu_settings';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'on_delete' ) );
		add_action( 'deleted_user', array( 'Tribu_DB', 'delete_user' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Settings with defaults. Raw values only (no translated strings), so it is safe to call early.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = array(
			'leaders_can_add'    => 1,
			'leaders_can_remove' => 1,
			'create_accounts'    => 0,
			'unenroll_on_remove' => 0,
			'menu_label'         => '',
			'brand_primary'      => '',
		);
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	}

	/**
	 * Label of the dashboard tab.
	 *
	 * @return string
	 */
	public static function menu_label() {
		$label = trim( (string) self::settings()['menu_label'] );
		return '' !== $label ? $label : __( 'My groups', 'tribu-groups-for-tutor-lms' );
	}

	/* ------------------------------------------------------------------ */
	/* Post type                                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * Register the private "Group" post type.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Groups', 'tribu-groups-for-tutor-lms' ),
					'singular_name'      => __( 'Group', 'tribu-groups-for-tutor-lms' ),
					'add_new'            => __( 'Add group', 'tribu-groups-for-tutor-lms' ),
					'add_new_item'       => __( 'Add new group', 'tribu-groups-for-tutor-lms' ),
					'edit_item'          => __( 'Edit group', 'tribu-groups-for-tutor-lms' ),
					'new_item'           => __( 'New group', 'tribu-groups-for-tutor-lms' ),
					'search_items'       => __( 'Search groups', 'tribu-groups-for-tutor-lms' ),
					'not_found'          => __( 'No groups yet.', 'tribu-groups-for-tutor-lms' ),
					'not_found_in_trash' => __( 'No groups in the trash.', 'tribu-groups-for-tutor-lms' ),
					'all_items'          => __( 'Groups', 'tribu-groups-for-tutor-lms' ),
					'menu_name'          => __( 'Tribu', 'tribu-groups-for-tutor-lms' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-groups',
				'menu_position'   => 57,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array(
					'edit_post'          => 'manage_options',
					'read_post'          => 'manage_options',
					'delete_post'        => 'manage_options',
					'edit_posts'         => 'manage_options',
					'edit_others_posts'  => 'manage_options',
					'delete_posts'       => 'manage_options',
					'publish_posts'      => 'manage_options',
					'read_private_posts' => 'manage_options',
					'create_posts'       => 'manage_options',
				),
				'map_meta_cap'    => false,
				'rewrite'         => false,
				'query_var'       => false,
			)
		);
	}

	/**
	 * Admin messages.
	 *
	 * @param array $messages Messages.
	 * @return array
	 */
	public static function messages( $messages ) {
		$messages[ self::POST_TYPE ] = array(
			1  => __( 'Group updated.', 'tribu-groups-for-tutor-lms' ),
			6  => __( 'Group created.', 'tribu-groups-for-tutor-lms' ),
			10 => __( 'Group draft updated.', 'tribu-groups-for-tutor-lms' ),
		);
		return $messages;
	}

	/* ------------------------------------------------------------------ */
	/* Data helpers                                                        */
	/* ------------------------------------------------------------------ */

	/**
	 * Is it a valid group?
	 *
	 * @param int $group_id Group.
	 * @return bool
	 */
	public static function exists( $group_id ) {
		return self::POST_TYPE === get_post_type( $group_id ) && 'trash' !== get_post_status( $group_id );
	}

	/**
	 * Course IDs of a group.
	 *
	 * @param int $group_id Group.
	 * @return int[]
	 */
	public static function courses( $group_id ) {
		$ids = get_post_meta( $group_id, self::META_COURSES, true );
		return array_values( array_filter( array_map( 'intval', is_array( $ids ) ? $ids : array() ) ) );
	}

	/**
	 * Leader IDs of a group.
	 *
	 * @param int $group_id Group.
	 * @return int[]
	 */
	public static function leaders( $group_id ) {
		$ids = get_post_meta( $group_id, self::META_LEADERS, true );
		return array_values( array_filter( array_map( 'intval', is_array( $ids ) ? $ids : array() ) ) );
	}

	/**
	 * Is the user a leader of the group?
	 *
	 * @param int $group_id Group.
	 * @param int $user_id  User.
	 * @return bool
	 */
	public static function is_leader( $group_id, $user_id ) {
		return $user_id && in_array( (int) $user_id, self::leaders( $group_id ), true );
	}

	/**
	 * Groups the user leads (published only).
	 *
	 * @param int $user_id User.
	 * @return WP_Post[]
	 */
	public static function led_by( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return array();
		}
		$groups = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Small, admin-defined set of groups.
				'meta_query'     => array(
					array(
						'key'     => self::META_LEADERS,
						'value'   => 'i:' . $user_id . ';',
						'compare' => 'LIKE',
					),
				),
			)
		);
		// The LIKE above is a quick filter; confirm against the real list.
		return array_values(
			array_filter(
				$groups,
				function ( $g ) use ( $user_id ) {
					return self::is_leader( $g->ID, $user_id );
				}
			)
		);
	}

	/**
	 * Enroll every member in every course of the group.
	 *
	 * @param int $group_id Group.
	 * @return int Number of new enrollments.
	 */
	public static function sync( $group_id ) {
		$count = 0;
		if ( 'publish' !== get_post_status( $group_id ) ) {
			return 0;
		}
		foreach ( self::courses( $group_id ) as $course_id ) {
			foreach ( Tribu_DB::members( $group_id ) as $user_id ) {
				if ( ! Tribu_Tutor::is_enrolled( $course_id, $user_id ) && Tribu_Tutor::enroll( $course_id, $user_id ) ) {
					++$count;
				}
			}
		}
		return $count;
	}

	/**
	 * Add one member and enroll them in the group's courses.
	 *
	 * @param int $group_id Group.
	 * @param int $user_id  User.
	 * @return bool True when the user was newly added.
	 */
	public static function add_member( $group_id, $user_id ) {
		/**
		 * Filters whether a new member may join a group (for example, when the group has a seat limit).
		 *
		 * @param bool $allowed  Allowed.
		 * @param int  $group_id Group.
		 * @param int  $user_id  User.
		 */
		if ( ! Tribu_DB::is_member( $group_id, $user_id ) && ! apply_filters( 'tribu_can_add_member', true, $group_id, $user_id ) ) {
			return false;
		}
		$added = Tribu_DB::add( $group_id, $user_id );
		if ( 'publish' === get_post_status( $group_id ) ) {
			foreach ( self::courses( $group_id ) as $course_id ) {
				Tribu_Tutor::enroll( $course_id, $user_id );
			}
		}
		if ( $added ) {
			/**
			 * Fires after a user is added to a group.
			 *
			 * @param int $group_id Group.
			 * @param int $user_id  User.
			 */
			do_action( 'tribu_member_added', $group_id, $user_id );
		}
		return $added;
	}

	/**
	 * Remove a member (optionally cancelling their enrollments).
	 *
	 * @param int $group_id Group.
	 * @param int $user_id  User.
	 * @return bool
	 */
	public static function remove_member( $group_id, $user_id ) {
		$removed = Tribu_DB::remove( $group_id, $user_id );
		if ( $removed && self::settings()['unenroll_on_remove'] ) {
			$other_courses = array();
			foreach ( Tribu_DB::groups_of( $user_id ) as $other ) {
				$other_courses = array_merge( $other_courses, self::courses( $other ) );
			}
			foreach ( self::courses( $group_id ) as $course_id ) {
				// Keep the enrollment if another group of the user also gives that course.
				if ( ! in_array( $course_id, $other_courses, true ) ) {
					Tribu_Tutor::unenroll( $course_id, $user_id );
				}
			}
		}
		if ( $removed ) {
			/**
			 * Fires after a user is removed from a group.
			 *
			 * @param int $group_id Group.
			 * @param int $user_id  User.
			 */
			do_action( 'tribu_member_removed', $group_id, $user_id );
		}
		return $removed;
	}

	/**
	 * Add members from a block of text: one per line, "email, first name, last name"
	 * (tabs and semicolons work too, so a range copied from a spreadsheet can be pasted).
	 *
	 * @param int    $group_id Group.
	 * @param string $text     Lines.
	 * @param bool   $create   Create accounts for unknown emails.
	 * @return array{added:int,existing:int,created:int,not_found:string[],invalid:string[]}
	 */
	public static function add_from_text( $group_id, $text, $create ) {
		$result = array(
			'added'     => 0,
			'existing'  => 0,
			'full'      => 0,
			'created'   => 0,
			'not_found' => array(),
			'invalid'   => array(),
		);
		$lines  = preg_split( '/\r\n|\r|\n/', (string) $text );
		$lines  = array_slice( array_filter( array_map( 'trim', $lines ) ), 0, 1000 );
		foreach ( $lines as $line ) {
			$parts = array_map( 'trim', preg_split( '/[,;\t]/', $line ) );
			$who   = $parts[0];
			if ( 0 === strpos( strtolower( $who ), 'email' ) ) {
				continue; // Header row of a spreadsheet.
			}
			$user = is_email( $who ) ? get_user_by( 'email', $who ) : get_user_by( 'login', sanitize_user( $who ) );
			if ( ! $user && is_email( $who ) && $create ) {
				$user_id = self::create_account( $who, $parts[1] ?? '', $parts[2] ?? '' );
				if ( $user_id ) {
					$user = get_user_by( 'id', $user_id );
					++$result['created'];
				}
			}
			if ( ! $user ) {
				if ( is_email( $who ) || '' !== sanitize_user( $who ) ) {
					$result['not_found'][] = sanitize_text_field( $who );
				} else {
					$result['invalid'][] = sanitize_text_field( $who );
				}
				continue;
			}
			if ( self::add_member( $group_id, $user->ID ) ) {
				++$result['added'];
			} elseif ( Tribu_DB::is_member( $group_id, $user->ID ) ) {
				++$result['existing'];
			} else {
				++$result['full'];
			}
		}
		return $result;
	}

	/**
	 * Create a subscriber account and send the standard "set your password" email.
	 *
	 * @param string $email Email.
	 * @param string $first First name.
	 * @param string $last  Last name.
	 * @return int User ID or 0.
	 */
	public static function create_account( $email, $first = '', $last = '' ) {
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) || email_exists( $email ) ) {
			return 0;
		}
		$base  = sanitize_user( current( explode( '@', $email ) ), true );
		$base  = '' !== $base ? $base : 'student';
		$login = $base;
		$i     = 1;
		while ( username_exists( $login ) ) {
			$login = $base . $i;
			++$i;
		}
		$user_id = wp_insert_user(
			array(
				'user_login' => $login,
				'user_email' => $email,
				'user_pass'  => wp_generate_password( 24 ),
				'first_name' => sanitize_text_field( $first ),
				'last_name'  => sanitize_text_field( $last ),
				'role'       => get_option( 'default_role', 'subscriber' ),
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return 0;
		}
		wp_new_user_notification( $user_id, null, 'user' );
		return (int) $user_id;
	}

	/**
	 * Clean up when a group is deleted permanently.
	 *
	 * @param int $post_id Post.
	 */
	public static function on_delete( $post_id ) {
		if ( self::POST_TYPE === get_post_type( $post_id ) ) {
			Tribu_DB::delete_group( $post_id );
		}
	}

	/* ------------------------------------------------------------------ */
	/* List table                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function columns( $cols ) {
		$date = $cols['date'] ?? null;
		unset( $cols['date'] );
		$cols['tribu_members'] = __( 'Members', 'tribu-groups-for-tutor-lms' );
		$cols['tribu_courses'] = __( 'Courses', 'tribu-groups-for-tutor-lms' );
		$cols['tribu_leaders'] = __( 'Leaders', 'tribu-groups-for-tutor-lms' );
		$cols['tribu_report']  = __( 'Progress', 'tribu-groups-for-tutor-lms' );
		if ( $date ) {
			$cols['date'] = $date;
		}
		return $cols;
	}

	/**
	 * Column content.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Group.
	 */
	public static function column( $col, $post_id ) {
		switch ( $col ) {
			case 'tribu_members':
				echo esc_html( number_format_i18n( Tribu_DB::count( $post_id ) ) );
				break;
			case 'tribu_courses':
				$titles = array_map( 'get_the_title', self::courses( $post_id ) );
				echo $titles ? esc_html( implode( ', ', $titles ) ) : '<span aria-hidden="true">—</span>';
				break;
			case 'tribu_leaders':
				$names = array();
				foreach ( self::leaders( $post_id ) as $uid ) {
					$u = get_userdata( $uid );
					if ( $u ) {
						$names[] = $u->display_name;
					}
				}
				echo $names ? esc_html( implode( ', ', $names ) ) : '<span aria-hidden="true">—</span>';
				break;
			case 'tribu_report':
				echo '<a href="' . esc_url( Tribu_Admin::report_url( $post_id ) ) . '">' . esc_html__( 'View report', 'tribu-groups-for-tutor-lms' ) . '</a>';
				break;
		}
	}

	/* ------------------------------------------------------------------ */
	/* Edit screen                                                         */
	/* ------------------------------------------------------------------ */

	/**
	 * Meta boxes.
	 */
	public static function meta_boxes() {
		add_meta_box( 'tribu_courses', __( 'Courses', 'tribu-groups-for-tutor-lms' ), array( __CLASS__, 'box_courses' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'tribu_members', __( 'Members', 'tribu-groups-for-tutor-lms' ), array( __CLASS__, 'box_members' ), self::POST_TYPE, 'normal', 'default' );
		add_meta_box( 'tribu_leaders', __( 'Group leaders', 'tribu-groups-for-tutor-lms' ), array( __CLASS__, 'box_leaders' ), self::POST_TYPE, 'side', 'default' );
	}

	/**
	 * Courses box.
	 *
	 * @param WP_Post $post Group.
	 */
	public static function box_courses( $post ) {
		wp_nonce_field( 'tribu_save_group', 'tribu_nonce' );
		$selected = self::courses( $post->ID );
		$courses  = Tribu_Tutor::courses();
		echo '<p class="description">' . esc_html__( 'Members are enrolled automatically in these courses, including people added later.', 'tribu-groups-for-tutor-lms' ) . '</p>';
		if ( ! $courses ) {
			echo '<p>' . esc_html__( 'There are no published courses yet.', 'tribu-groups-for-tutor-lms' ) . '</p>';
			return;
		}
		echo '<input type="search" class="tribu-filter" data-target="tribu-course-list" placeholder="' . esc_attr__( 'Filter courses…', 'tribu-groups-for-tutor-lms' ) . '">';
		echo '<ul class="tribu-checklist" id="tribu-course-list">';
		foreach ( $courses as $c ) {
			echo '<li><label><input type="checkbox" name="tribu_courses[]" value="' . esc_attr( $c->ID ) . '" ' . checked( in_array( $c->ID, $selected, true ), true, false ) . '> ' . esc_html( get_the_title( $c ) ) . '</label></li>';
		}
		echo '</ul>';
	}

	/**
	 * Leaders box.
	 *
	 * @param WP_Post $post Group.
	 */
	public static function box_leaders( $post ) {
		$lines = array();
		foreach ( self::leaders( $post->ID ) as $uid ) {
			$u = get_userdata( $uid );
			if ( $u ) {
				$lines[] = $u->user_email;
			}
		}
		echo '<p class="description">' . esc_html__( 'One email or username per line. Leaders see their group\'s progress in the student dashboard ("My groups" tab) and can add or remove members if the settings allow it.', 'tribu-groups-for-tutor-lms' ) . '</p>';
		echo '<textarea name="tribu_leaders" rows="4" class="widefat" spellcheck="false">' . esc_textarea( implode( "\n", $lines ) ) . '</textarea>';
	}

	/**
	 * Members box.
	 *
	 * @param WP_Post $post Group.
	 */
	public static function box_members( $post ) {
		$members  = Tribu_DB::members( $post->ID );
		$settings = self::settings();
		echo '<div class="tribu-add">';
		echo '<label for="tribu_add_members"><strong>' . esc_html__( 'Add members', 'tribu-groups-for-tutor-lms' ) . '</strong></label>';
		echo '<p class="description">' . esc_html__( 'One per line: email or username. To create new accounts you can add the name: email, first name, last name. You can paste rows copied from a spreadsheet.', 'tribu-groups-for-tutor-lms' ) . '</p>';
		echo '<textarea id="tribu_add_members" name="tribu_add_members" rows="5" class="widefat" spellcheck="false" placeholder="ana@example.com, Ana, López"></textarea>';
		echo '<label class="tribu-inline"><input type="checkbox" name="tribu_create_accounts" value="1" ' . checked( (bool) $settings['create_accounts'], true, false ) . '> ' . esc_html__( 'Create an account for emails that are not registered yet (they receive an email to set their password)', 'tribu-groups-for-tutor-lms' ) . '</label>';
		echo '</div>';

		if ( ! $members ) {
			echo '<p class="tribu-empty">' . esc_html__( 'This group has no members yet.', 'tribu-groups-for-tutor-lms' ) . '</p>';
			return;
		}

		$courses = self::courses( $post->ID );
		/* translators: %s: number of members */
		echo '<h4 class="tribu-count">' . esc_html( sprintf( _n( '%s member', '%s members', count( $members ), 'tribu-groups-for-tutor-lms' ), number_format_i18n( count( $members ) ) ) ) . '</h4>';
		echo '<input type="search" class="tribu-filter" data-target="tribu-member-table" placeholder="' . esc_attr__( 'Filter members…', 'tribu-groups-for-tutor-lms' ) . '">';
		echo '<div class="tribu-front"><table class="widefat striped tribu-members" id="tribu-member-table"><thead><tr><th class="check-column"></th><th>' . esc_html__( 'Name', 'tribu-groups-for-tutor-lms' ) . '</th><th>' . esc_html__( 'Email', 'tribu-groups-for-tutor-lms' ) . '</th><th>' . esc_html__( 'Average progress', 'tribu-groups-for-tutor-lms' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( $members, 0, 2000 ) as $uid ) {
			$u = get_userdata( $uid );
			if ( ! $u ) {
				continue;
			}
			$avg = Tribu_Report::average( $courses, $uid );
			echo '<tr><td class="check-column"><input type="checkbox" name="tribu_remove[]" value="' . esc_attr( $uid ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: member name */ __( 'Remove %s', 'tribu-groups-for-tutor-lms' ), $u->display_name ) ) . '"></td>'
				. '<td>' . esc_html( $u->display_name ) . '</td><td>' . esc_html( $u->user_email ) . '</td>'
				. '<td>' . Tribu_Report::bar( $avg ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bar() escapes its output.
		}
		echo '</tbody></table></div>';
		echo '<p class="description">' . esc_html__( 'Tick members and update the group to remove them.', 'tribu-groups-for-tutor-lms' ) . '</p>';
	}

	/**
	 * Save the group.
	 *
	 * @param int     $post_id Group.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['tribu_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['tribu_nonce'] ) ), 'tribu_save_group' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Courses.
		$valid   = wp_list_pluck( Tribu_Tutor::courses(), 'ID' );
		$courses = isset( $_POST['tribu_courses'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['tribu_courses'] ) ) : array();
		$courses = array_values( array_intersect( array_unique( $courses ), array_map( 'intval', $valid ) ) );
		update_post_meta( $post_id, self::META_COURSES, $courses );

		// Leaders.
		$leaders  = array();
		$missing  = array();
		$raw      = isset( $_POST['tribu_leaders'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tribu_leaders'] ) ) : '';
		foreach ( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|,/', $raw ) ) ) as $who ) {
			$u = is_email( $who ) ? get_user_by( 'email', $who ) : get_user_by( 'login', sanitize_user( $who ) );
			if ( $u ) {
				$leaders[] = (int) $u->ID;
			} else {
				$missing[] = $who;
			}
		}
		update_post_meta( $post_id, self::META_LEADERS, array_values( array_unique( $leaders ) ) );

		// Removals.
		$remove = isset( $_POST['tribu_remove'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['tribu_remove'] ) ) : array();
		$removed = 0;
		foreach ( $remove as $uid ) {
			if ( $uid && self::remove_member( $post_id, $uid ) ) {
				++$removed;
			}
		}

		// Additions.
		$result = array();
		$text   = isset( $_POST['tribu_add_members'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tribu_add_members'] ) ) : '';
		if ( '' !== trim( $text ) ) {
			$result = self::add_from_text( $post_id, $text, ! empty( $_POST['tribu_create_accounts'] ) );
		}

		// Enroll everyone in the (possibly new) courses.
		$enrolled = self::sync( $post_id );

		set_transient(
			'tribu_notice_' . get_current_user_id(),
			array(
				'result'          => $result,
				'removed'         => $removed,
				'enrolled'        => $enrolled,
				'missing_leaders' => $missing,
			),
			60
		);
	}
}
