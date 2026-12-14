<?php
/**
 * Progress report of a group (shared by the admin screen, the leader dashboard and the CSV export).
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

/**
 * Report helpers.
 */
class Tribu_Report {

	/**
	 * Average progress of a user over a list of courses.
	 *
	 * @param int[] $courses Courses.
	 * @param int   $user_id User.
	 * @return int
	 */
	public static function average( $courses, $user_id ) {
		if ( ! $courses ) {
			return 0;
		}
		$sum = 0;
		foreach ( $courses as $course_id ) {
			$sum += Tribu_Tutor::progress( $course_id, $user_id );
		}
		return (int) round( $sum / count( $courses ) );
	}

	/**
	 * Progress bar markup (escaped).
	 *
	 * @param int  $pct   Percentage.
	 * @param bool $done  Completed.
	 * @return string
	 */
	public static function bar( $pct, $done = false ) {
		$pct = max( 0, min( 100, (int) $pct ) );
		return '<span class="tribu-bar' . ( $done || 100 === $pct ? ' is-done' : '' ) . '"><span class="tribu-bar__track"><span class="tribu-bar__fill" style="width:' . esc_attr( $pct ) . '%"></span></span><span class="tribu-bar__pct">' . esc_html( $pct ) . '%</span></span>';
	}

	/**
	 * Full data of a group.
	 *
	 * @param int $group_id Group.
	 * @return array{courses:array,rows:array,summary:array}
	 */
	public static function data( $group_id ) {
		$course_ids = Tribu_Groups::courses( $group_id );
		$courses    = array();
		foreach ( $course_ids as $cid ) {
			$courses[ $cid ] = get_the_title( $cid );
		}
		$rows      = array();
		$completed = 0;
		$sum       = 0;
		$cells     = 0;
		foreach ( Tribu_DB::members( $group_id ) as $uid ) {
			$u = get_userdata( $uid );
			if ( ! $u ) {
				continue;
			}
			$row = array(
				'user_id' => $uid,
				'name'    => $u->display_name,
				'email'   => $u->user_email,
				'courses' => array(),
			);
			foreach ( $course_ids as $cid ) {
				$done = Tribu_Tutor::completed_on( $cid, $uid );
				$pct  = $done ? 100 : Tribu_Tutor::progress( $cid, $uid );
				$row['courses'][ $cid ] = array(
					'progress'    => $pct,
					'completed'   => $done,
					'enrolled'    => Tribu_Tutor::is_enrolled( $cid, $uid ),
					'certificate' => $done ? Tribu_Tutor::certificate_url( $cid, $uid ) : '',
				);
				$sum += $pct;
				++$cells;
				if ( $done ) {
					++$completed;
				}
			}
			$row['average'] = $course_ids ? self::average_row( $row ) : 0;
			$rows[]         = $row;
		}
		usort(
			$rows,
			function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);
		return array(
			'courses' => $courses,
			'rows'    => $rows,
			'summary' => array(
				'members'     => count( $rows ),
				'courses'     => count( $courses ),
				'average'     => $cells ? (int) round( $sum / $cells ) : 0,
				'completions' => $completed,
				'possible'    => $cells,
			),
		);
	}

	/**
	 * Average of a row.
	 *
	 * @param array $row Row.
	 * @return int
	 */
	private static function average_row( $row ) {
		$vals = wp_list_pluck( $row['courses'], 'progress' );
		return $vals ? (int) round( array_sum( $vals ) / count( $vals ) ) : 0;
	}

	/**
	 * Send the report as a CSV download and stop.
	 *
	 * @param int $group_id Group.
	 */
	public static function csv( $group_id ) {
		$data     = self::data( $group_id );
		$filename = sanitize_file_name( 'tribu-' . sanitize_title( get_the_title( $group_id ) ) . '-' . gmdate( 'Y-m-d' ) . '.csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM so spreadsheets read accents.
		$head = array( __( 'Name', 'tribu-groups-for-tutor-lms' ), __( 'Email', 'tribu-groups-for-tutor-lms' ), __( 'Average progress (%)', 'tribu-groups-for-tutor-lms' ) );
		foreach ( $data['courses'] as $title ) {
			/* translators: %s: course title */
			$head[] = sprintf( __( '%s (%%)', 'tribu-groups-for-tutor-lms' ), $title );
			/* translators: %s: course title */
			$head[] = sprintf( __( '%s – completed on', 'tribu-groups-for-tutor-lms' ), $title );
		}
		fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $head ) );
		foreach ( $data['rows'] as $row ) {
			$line = array( $row['name'], $row['email'], $row['average'] );
			foreach ( $row['courses'] as $c ) {
				$line[] = $c['progress'];
				$line[] = $c['completed'] ? mysql2date( 'Y-m-d', $c['completed'] ) : '';
			}
			fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $line ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Neutralise spreadsheet formulas in a CSV cell.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! is_numeric( $value ) ) {
			$value = "'" . $value;
		}
		return $value;
	}
}
