<?php
/**
 * Tutor LMS bridge: every call to Tutor LMS goes through here, so changes in Tutor only need fixing in one place.
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wrappers around Tutor LMS functions (works with Tutor LMS 2.x, 3.x and 4.x).
 */
class Tribu_Tutor {

	/**
	 * Is Tutor LMS loaded?
	 *
	 * @return bool
	 */
	public static function active() {
		return function_exists( 'tutor_utils' ) && function_exists( 'tutor' );
	}

	/**
	 * Course post type.
	 *
	 * @return string
	 */
	public static function course_type() {
		if ( function_exists( 'tutor' ) && ! empty( tutor()->course_post_type ) ) {
			return tutor()->course_post_type;
		}
		return 'courses';
	}

	/**
	 * Published courses.
	 *
	 * @return WP_Post[]
	 */
	public static function courses() {
		return get_posts(
			array(
				'post_type'      => self::course_type(),
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
	}

	/**
	 * Is the user enrolled in the course?
	 *
	 * @param int $course_id Course.
	 * @param int $user_id   User.
	 * @return bool
	 */
	public static function is_enrolled( $course_id, $user_id ) {
		if ( class_exists( '\Tutor\Models\EnrollmentModel' ) && method_exists( '\Tutor\Models\EnrollmentModel', 'is_enrolled' ) ) {
			return (bool) \Tutor\Models\EnrollmentModel::is_enrolled( $course_id, $user_id );
		}
		if ( self::active() && method_exists( tutor_utils(), 'is_enrolled' ) ) {
			return (bool) tutor_utils()->is_enrolled( $course_id, $user_id );
		}
		return false;
	}

	/**
	 * Enroll a user in a course. The enrollment is marked as completed (active) because
	 * group seats are arranged by the site owner, not through the course checkout.
	 *
	 * @param int $course_id Course.
	 * @param int $user_id   User.
	 * @return bool True when the user is enrolled after the call.
	 */
	public static function enroll( $course_id, $user_id ) {
		$course_id = absint( $course_id );
		$user_id   = absint( $user_id );
		if ( ! $course_id || ! $user_id || ! self::active() || 'publish' !== get_post_status( $course_id ) ) {
			return false;
		}
		if ( self::is_enrolled( $course_id, $user_id ) ) {
			return true;
		}

		$enrolled_id = 0;
		if ( class_exists( '\Tutor\Models\EnrollmentModel' ) && method_exists( '\Tutor\Models\EnrollmentModel', 'do_enroll' ) ) {
			$enrolled_id = (int) \Tutor\Models\EnrollmentModel::do_enroll( $course_id, 0, $user_id );
			if ( $enrolled_id && method_exists( '\Tutor\Models\EnrollmentModel', 'update_enrollments' ) ) {
				\Tutor\Models\EnrollmentModel::update_enrollments( 'completed', array( $enrolled_id ) );
			}
		} elseif ( method_exists( tutor_utils(), 'do_enroll' ) ) {
			$enrolled_id = (int) tutor_utils()->do_enroll( $course_id, 0, $user_id );
			if ( $enrolled_id && method_exists( tutor_utils(), 'course_enrol_status_change' ) ) {
				tutor_utils()->course_enrol_status_change( $enrolled_id, 'completed' );
			}
		}

		/**
		 * Fires after Tribu enrolls a group member in a course.
		 *
		 * @param int $course_id   Course.
		 * @param int $user_id     User.
		 * @param int $enrolled_id Enrollment ID (0 if it failed).
		 */
		do_action( 'tribu_member_enrolled', $course_id, $user_id, $enrolled_id );

		// Tutor caches enrollment lookups during the request, so trust the returned enrollment ID first.
		return $enrolled_id > 0 || self::is_enrolled( $course_id, $user_id );
	}

	/**
	 * Cancel an enrollment.
	 *
	 * @param int $course_id Course.
	 * @param int $user_id   User.
	 */
	public static function unenroll( $course_id, $user_id ) {
		if ( self::active() && method_exists( tutor_utils(), 'cancel_course_enrol' ) ) {
			tutor_utils()->cancel_course_enrol( absint( $course_id ), absint( $user_id ) );
		}
	}

	/**
	 * Progress percentage (0-100).
	 *
	 * @param int $course_id Course.
	 * @param int $user_id   User.
	 * @return int
	 */
	public static function progress( $course_id, $user_id ) {
		if ( ! self::active() || ! method_exists( tutor_utils(), 'get_course_completed_percent' ) ) {
			return 0;
		}
		return (int) round( (float) tutor_utils()->get_course_completed_percent( $course_id, $user_id ) );
	}

	/**
	 * Completion date (Y-m-d H:i:s) or empty string.
	 *
	 * @param int $course_id Course.
	 * @param int $user_id   User.
	 * @return string
	 */
	public static function completed_on( $course_id, $user_id ) {
		if ( ! self::active() || ! method_exists( tutor_utils(), 'is_completed_course' ) ) {
			return '';
		}
		$done = tutor_utils()->is_completed_course( $course_id, $user_id );
		if ( ! $done ) {
			return '';
		}
		return is_object( $done ) && ! empty( $done->completion_date ) ? (string) $done->completion_date : current_time( 'mysql' );
	}

	/**
	 * Front-end dashboard URL.
	 *
	 * @param string $sub Sub page.
	 * @return string
	 */
	public static function dashboard_url( $sub = '' ) {
		if ( self::active() && method_exists( tutor_utils(), 'tutor_dashboard_url' ) ) {
			return tutor_utils()->tutor_dashboard_url( $sub );
		}
		return home_url( '/' );
	}

	/**
	 * Certificate URL from the Insignio plugin, when it is active and the course has a certificate.
	 *
	 * @param int $course_id Course.
	 * @param int $user_id   User.
	 * @return string
	 */
	public static function certificate_url( $course_id, $user_id ) {
		if ( ! class_exists( 'CINSIG_Data' ) || ! method_exists( 'CINSIG_Data', 'get_completion' ) ) {
			return '';
		}
		$completion = CINSIG_Data::get_completion( $course_id, $user_id );
		if ( ! $completion || empty( $completion->hash ) ) {
			return '';
		}
		if ( method_exists( 'CINSIG_Data', 'template_for_course' ) && ! CINSIG_Data::template_for_course( $course_id ) ) {
			return '';
		}
		return CINSIG_Data::certificate_url( $completion->hash );
	}
}
