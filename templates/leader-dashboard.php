<?php
/**
 * Leader dashboard (Tutor LMS dashboard tab and [tribu_leader_dashboard] shortcode).
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

$tribu_user_id = get_current_user_id();
?>
<div class="tribu-front">
	<h3 class="tribu-front__title"><?php echo esc_html( Tribu_Groups::menu_label() ); ?></h3>
	<?php
	if ( ! $tribu_user_id ) {
		echo '<p class="tribu-emptybox">' . esc_html__( 'Please log in to see your groups.', 'tribu-groups-for-tutor-lms' ) . '</p></div>';
		return;
	}

	$tribu_groups = Tribu_Groups::led_by( $tribu_user_id );
	if ( ! $tribu_groups ) {
		echo '<p class="tribu-emptybox">' . esc_html__( 'You are not leading any group yet.', 'tribu-groups-for-tutor-lms' ) . '</p></div>';
		return;
	}

	$tribu_group_id = Tribu_Frontend::current_group( $tribu_groups );
	$tribu_settings = Tribu_Groups::settings();
	$tribu_message  = Tribu_Frontend::message();

	?>
	<p class="tribu-front__intro"><?php esc_html_e( 'Follow the progress of the people in your group and manage who belongs to it.', 'tribu-groups-for-tutor-lms' ); ?></p>
	<?php if ( count( $tribu_groups ) > 1 && count( $tribu_groups ) <= 8 ) : ?>
		<nav class="tribu-tabs" aria-label="<?php esc_attr_e( 'Your groups', 'tribu-groups-for-tutor-lms' ); ?>">
			<?php foreach ( $tribu_groups as $tribu_g ) : ?>
				<a class="tribu-tab<?php echo $tribu_g->ID === $tribu_group_id ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tribu_group', $tribu_g->ID, remove_query_arg( array( 'tribu_msg', 'tribu_n' ) ) ) ); ?>" <?php echo $tribu_g->ID === $tribu_group_id ? 'aria-current="page"' : ''; ?>>
					<?php echo esc_html( get_the_title( $tribu_g ) ); ?>
					<span class="tribu-tab__count"><?php echo esc_html( number_format_i18n( Tribu_DB::count( $tribu_g->ID ) ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
	<?php elseif ( count( $tribu_groups ) > 8 ) : ?>
		<form method="get" class="tribu-picker">
			<?php
			foreach ( array( 'page_id', 'tutor_dashboard_page' ) as $tribu_key ) {
				if ( isset( $_GET[ $tribu_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
					echo '<input type="hidden" name="' . esc_attr( $tribu_key ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET[ $tribu_key ] ) ) ) . '">'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				}
			}
			?>
			<label for="tribu-front-group"><?php esc_html_e( 'Group', 'tribu-groups-for-tutor-lms' ); ?></label>
			<select id="tribu-front-group" name="tribu_group" onchange="this.form.submit()">
				<?php foreach ( $tribu_groups as $tribu_g ) : ?>
					<option value="<?php echo esc_attr( $tribu_g->ID ); ?>" <?php selected( $tribu_group_id, $tribu_g->ID ); ?>><?php echo esc_html( get_the_title( $tribu_g ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<noscript><button type="submit" class="tribu-btn"><?php esc_html_e( 'View', 'tribu-groups-for-tutor-lms' ); ?></button></noscript>
		</form>
	<?php else : ?>
		<div class="tribu-groupname"><?php echo esc_html( get_the_title( $tribu_group_id ) ); ?></div>
	<?php endif; ?>

	<?php if ( $tribu_message ) : ?>
		<div class="tribu-notice" role="status"><?php echo esc_html( $tribu_message ); ?></div>
	<?php endif; ?>

	<?php Tribu_Admin::render_report( $tribu_group_id ); ?>

	<?php
	/**
	 * Fires after the progress report in the leader dashboard.
	 *
	 * @param int $tribu_group_id Group.
	 */
	do_action( 'tribu_leader_dashboard_after_report', $tribu_group_id );
	?>

	<?php if ( $tribu_settings['leaders_can_add'] || $tribu_settings['leaders_can_remove'] ) : ?>
		<div class="tribu-manage">
			<h4><?php esc_html_e( 'Manage members', 'tribu-groups-for-tutor-lms' ); ?></h4>

			<?php if ( $tribu_settings['leaders_can_add'] ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tribu-addform">
					<?php wp_nonce_field( 'tribu_leader_add_' . $tribu_group_id ); ?>
					<input type="hidden" name="action" value="tribu_leader_add">
					<input type="hidden" name="tribu_group" value="<?php echo esc_attr( $tribu_group_id ); ?>">
					<label for="tribu-people"><?php esc_html_e( 'Add people who already have an account: one email or username per line.', 'tribu-groups-for-tutor-lms' ); ?></label>
					<textarea id="tribu-people" name="tribu_people" rows="3" spellcheck="false" placeholder="ana@example.com"></textarea>
					<button type="submit" class="tribu-btn"><?php esc_html_e( 'Add to group', 'tribu-groups-for-tutor-lms' ); ?></button>
				</form>
			<?php endif; ?>

			<?php
			$tribu_members = Tribu_DB::members( $tribu_group_id );
			if ( $tribu_settings['leaders_can_remove'] && $tribu_members ) :
				?>
				<ul class="tribu-memberlist">
					<?php
					foreach ( $tribu_members as $tribu_member_id ) :
						$tribu_member = get_userdata( $tribu_member_id );
						if ( ! $tribu_member ) {
							continue;
						}
						?>
						<li>
							<span><strong><?php echo esc_html( $tribu_member->display_name ); ?></strong> <small><?php echo esc_html( $tribu_member->user_email ); ?></small></span>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Remove this person from the group?', 'tribu-groups-for-tutor-lms' ) ); ?>');">
								<?php wp_nonce_field( 'tribu_leader_remove_' . $tribu_group_id ); ?>
								<input type="hidden" name="action" value="tribu_leader_remove">
								<input type="hidden" name="tribu_group" value="<?php echo esc_attr( $tribu_group_id ); ?>">
								<input type="hidden" name="tribu_user" value="<?php echo esc_attr( $tribu_member_id ); ?>">
								<button type="submit" class="tribu-link"><?php esc_html_e( 'Remove', 'tribu-groups-for-tutor-lms' ); ?></button>
							</form>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
