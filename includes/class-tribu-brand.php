<?php
/**
 * Site identity: Tribu takes the colours of each site so it looks native.
 *
 * Order: Tribu settings, Tutor LMS colours, Elementor global colours, theme.json of block themes,
 * popular themes (Astra, Kadence, GeneratePress, Blocksy, Divi, OceanWP) and common Customizer options.
 *
 * @package Tribu
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brand colours.
 */
class Tribu_Brand {

	const FALLBACK = '#3e64de';

	/**
	 * Per-request cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Resolved identity.
	 *
	 * @return array
	 */
	public static function get() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$s       = Tribu_Groups::settings();
		$primary = self::hex( $s['brand_primary'] );
		$source  = $primary ? 'settings' : '';
		if ( ! $primary ) {
			$d       = self::detect();
			$primary = $d['primary'];
			$source  = $d['source'];
		}
		if ( ! $primary ) {
			$primary = self::FALLBACK;
			$source  = 'default';
		}
		self::$cache = array(
			'primary'      => $primary,
			'primary_dark' => self::mix( $primary, '#000000', 0.3 ),
			'soft'         => self::mix( $primary, '#ffffff', 0.93 ),
			'soft_2'       => self::mix( $primary, '#ffffff', 0.86 ),
			'line'         => self::mix( $primary, '#e6e8ee', 0.85 ),
			'on_primary'   => self::readable_on( $primary ),
			'text'         => self::mix( $primary, '#1c1f26', 0.9 ),
			'source'       => $source,
		);
		return self::$cache;
	}

	/**
	 * Human label of where the colour came from.
	 *
	 * @return string
	 */
	public static function source_label() {
		$labels = array(
			'settings' => __( 'Tribu settings', 'tribu-groups-for-tutor-lms' ),
			'tutor'    => __( 'Tutor LMS colours', 'tribu-groups-for-tutor-lms' ),
			'elementor' => __( 'Elementor global colours', 'tribu-groups-for-tutor-lms' ),
			'theme_json' => __( 'Theme (theme.json)', 'tribu-groups-for-tutor-lms' ),
			'theme'    => __( 'Theme (Customizer)', 'tribu-groups-for-tutor-lms' ),
			'default'  => __( 'Default colour', 'tribu-groups-for-tutor-lms' ),
		);
		$src = self::get()['source'];
		return $labels[ $src ] ?? $labels['default'];
	}

	/**
	 * Detect the site colour.
	 *
	 * @return array{primary:string,source:string}
	 */
	public static function detect() {
		$sources = array(
			'tutor'      => array( __CLASS__, 'from_tutor' ),
			'elementor'  => array( __CLASS__, 'from_elementor' ),
			'theme_json' => array( __CLASS__, 'from_theme_json' ),
			'theme'      => array( __CLASS__, 'from_theme_options' ),
		);
		foreach ( $sources as $key => $cb ) {
			$c = call_user_func( $cb );
			if ( ! empty( $c[0] ) ) {
				return array(
					'primary' => $c[0],
					'source'  => $key,
				);
			}
		}
		return array(
			'primary' => '',
			'source'  => '',
		);
	}

	/**
	 * Primary colour set in Tutor LMS (only when changed from Tutor's default blue).
	 *
	 * @return array
	 */
	public static function from_tutor() {
		if ( ! function_exists( 'tutor_utils' ) || ! method_exists( tutor_utils(), 'get_option' ) ) {
			return array();
		}
		$c = self::hex( tutor_utils()->get_option( 'tutor_primary_color' ) );
		if ( ! $c || in_array( $c, array( '#3e64de', '#3a62d7' ), true ) ) {
			return array();
		}
		return self::pick_pair( array( $c ) );
	}

	/**
	 * Global colours of the active Elementor kit.
	 *
	 * @return array
	 */
	public static function from_elementor() {
		$kit = (int) get_option( 'elementor_active_kit' );
		if ( ! $kit ) {
			return array();
		}
		$ps = get_post_meta( $kit, '_elementor_page_settings', true );
		if ( ! is_array( $ps ) || empty( $ps['system_colors'] ) || ! is_array( $ps['system_colors'] ) ) {
			return array();
		}
		$map = array();
		foreach ( $ps['system_colors'] as $c ) {
			if ( isset( $c['_id'], $c['color'] ) ) {
				$map[ $c['_id'] ] = self::hex( $c['color'] );
			}
		}
		// Elementor ships #6EC1E4 / #61CE70 by default: if unchanged they are not the brand.
		if ( isset( $map['primary'] ) && '#6ec1e4' === $map['primary'] && isset( $map['accent'] ) && '#61ce70' === $map['accent'] ) {
			return array();
		}
		return self::pick_pair( array( $map['primary'] ?? '', $map['accent'] ?? '', $map['secondary'] ?? '' ) );
	}

	/**
	 * Block theme palette (theme.json).
	 *
	 * @return array
	 */
	public static function from_theme_json() {
		if ( ! function_exists( 'wp_get_global_settings' ) || ! function_exists( 'wp_theme_has_theme_json' ) || ! wp_theme_has_theme_json() ) {
			return array();
		}
		$palette = wp_get_global_settings( array( 'color', 'palette' ) );
		$colors  = array();
		foreach ( array( 'custom', 'theme' ) as $origin ) {
			if ( ! empty( $palette[ $origin ] ) && is_array( $palette[ $origin ] ) ) {
				foreach ( $palette[ $origin ] as $c ) {
					if ( isset( $c['slug'], $c['color'] ) && self::hex( $c['color'] ) ) {
						$colors[ $c['slug'] ] = self::hex( $c['color'] );
					}
				}
			}
		}
		if ( ! $colors ) {
			return array();
		}
		$pref    = array( 'primary', 'brand', 'accent', 'accent-1', 'vivid-purple', 'secondary', 'accent-2', 'tertiary', 'accent-3', 'contrast' );
		$ordered = array();
		foreach ( $pref as $slug ) {
			if ( isset( $colors[ $slug ] ) ) {
				$ordered[] = $colors[ $slug ];
			}
		}
		return self::pick_pair( array_merge( $ordered, array_values( $colors ) ) );
	}

	/**
	 * Options of popular themes and the Customizer.
	 *
	 * @return array
	 */
	public static function from_theme_options() {
		$c = array();

		// Astra.
		$astra = get_option( 'astra-settings' );
		if ( is_array( $astra ) ) {
			if ( ! empty( $astra['global-color-palette']['palette'] ) && is_array( $astra['global-color-palette']['palette'] ) ) {
				$c = array_merge( $c, array_values( $astra['global-color-palette']['palette'] ) );
			}
			foreach ( array( 'theme-color', 'link-color' ) as $k ) {
				if ( ! empty( $astra[ $k ] ) ) {
					$c[] = $astra[ $k ];
				}
			}
		}

		// Kadence.
		$kadence = json_decode( (string) get_option( 'kadence_global_palette' ), true );
		if ( is_array( $kadence ) && ! empty( $kadence['active'] ) && ! empty( $kadence[ $kadence['active'] ] ) ) {
			foreach ( (array) $kadence[ $kadence['active'] ] as $row ) {
				if ( ! empty( $row['color'] ) ) {
					$c[] = $row['color'];
				}
			}
		}

		// GeneratePress.
		$gp = get_option( 'generate_settings' );
		if ( is_array( $gp ) && ! empty( $gp['global_colors'] ) && is_array( $gp['global_colors'] ) ) {
			foreach ( $gp['global_colors'] as $row ) {
				if ( ! empty( $row['color'] ) && 0 !== strpos( (string) $row['color'], 'var(' ) ) {
					$c[] = $row['color'];
				}
			}
		}

		// Blocksy.
		$blocksy = get_theme_mod( 'colorPalette' );
		if ( is_array( $blocksy ) ) {
			foreach ( $blocksy as $row ) {
				if ( is_array( $row ) && ! empty( $row['color'] ) ) {
					$c[] = $row['color'];
				}
			}
		}

		// Divi.
		$divi = get_option( 'et_divi' );
		if ( is_array( $divi ) && ! empty( $divi['accent_color'] ) ) {
			$c[] = $divi['accent_color'];
		}

		// OceanWP and common Customizer names.
		foreach ( array( 'ocean_primary_color', 'primary_color', 'theme_color', 'accent_color', 'link_color', 'secondary_color' ) as $mod ) {
			$v = get_theme_mod( $mod );
			if ( is_string( $v ) && '' !== $v ) {
				$c[] = $v;
			}
		}

		return self::pick_pair( array_values( array_filter( array_map( array( __CLASS__, 'hex' ), $c ) ) ) );
	}

	/**
	 * Pick a primary (colourful and readable on white) and an accent from an ordered list.
	 *
	 * @param array $list Colours in order of preference.
	 * @return array [primary, accent]
	 */
	public static function pick_pair( $list ) {
		$primary = self::first_colorful( $list, '', 0.55 );
		if ( ! $primary ) {
			$light = self::first_colorful( $list );
			if ( ! $light ) {
				return array( '', '' );
			}
			list( $h, $sat ) = self::hsl( $light );
			$primary         = self::from_hsl( $h, $sat, 0.38 );
		}
		return array( $primary, self::first_colorful( $list, $primary ) );
	}

	/**
	 * Site logo (Customizer / block theme) or site icon.
	 *
	 * @return int
	 */
	public static function detect_logo() {
		$id = (int) get_theme_mod( 'custom_logo' );
		if ( $id && wp_attachment_is_image( $id ) ) {
			return $id;
		}
		$id = (int) get_option( 'site_logo' ); // Block themes.
		if ( $id && wp_attachment_is_image( $id ) ) {
			return $id;
		}
		$id = (int) get_option( 'site_icon' );
		return $id && wp_attachment_is_image( $id ) ? $id : 0;
	}

	/* ---------------- Colour helpers ---------------- */

	/**
	 * Normalise to #rrggbb (accepts #rgb, #rrggbbaa and rgb()).
	 *
	 * @param mixed $c Colour.
	 * @return string Empty if invalid.
	 */
	public static function hex( $c ) {
		$c = strtolower( trim( (string) $c ) );
		if ( preg_match( '/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/', $c, $m ) ) {
			return sprintf( '#%02x%02x%02x', min( 255, $m[1] ), min( 255, $m[2] ), min( 255, $m[3] ) );
		}
		if ( preg_match( '/^#?([0-9a-f]{3})$/', $c, $m ) ) {
			$h = $m[1];
			return '#' . $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		}
		if ( preg_match( '/^#?([0-9a-f]{6})([0-9a-f]{2})?$/', $c, $m ) ) {
			return '#' . $m[1];
		}
		return '';
	}

	/**
	 * Hex to RGB.
	 *
	 * @param string $hex Colour.
	 * @return int[]
	 */
	public static function rgb( $hex ) {
		$hex = ltrim( self::hex( $hex ), '#' );
		if ( '' === $hex ) {
			return array( 0, 0, 0 );
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	/**
	 * Mix two colours.
	 *
	 * @param string $a      Colour.
	 * @param string $b      Colour.
	 * @param float  $amount 0 = a, 1 = b.
	 * @return string
	 */
	public static function mix( $a, $b, $amount ) {
		$x = self::rgb( $a );
		$y = self::rgb( $b );
		$o = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$o[] = (int) round( $x[ $i ] + ( $y[ $i ] - $x[ $i ] ) * $amount );
		}
		return vsprintf( '#%02x%02x%02x', $o );
	}

	/**
	 * Relative luminance (WCAG).
	 *
	 * @param string $hex Colour.
	 * @return float
	 */
	public static function luminance( $hex ) {
		$l = array();
		foreach ( self::rgb( $hex ) as $v ) {
			$v   = $v / 255;
			$l[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
	}

	/**
	 * Readable text colour (white or near black) on a background.
	 *
	 * @param string $bg Background.
	 * @return string
	 */
	public static function readable_on( $bg ) {
		return self::luminance( $bg ) > 0.42 ? '#1a1a1a' : '#ffffff';
	}

	/**
	 * Hex to HSL.
	 *
	 * @param string $hex Colour.
	 * @return float[] h (0-360), s (0-1), l (0-1)
	 */
	public static function hsl( $hex ) {
		list( $r, $g, $b ) = array_map(
			function ( $v ) {
				return $v / 255;
			},
			self::rgb( $hex )
		);
		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$l   = ( $max + $min ) / 2;
		$d   = $max - $min;
		if ( 0.0 === (float) $d ) {
			return array( 0, 0, $l );
		}
		$s = $d / ( 1 - abs( 2 * $l - 1 ) );
		if ( $max === $r ) {
			$h = 60 * fmod( ( $g - $b ) / $d, 6 );
		} elseif ( $max === $g ) {
			$h = 60 * ( ( $b - $r ) / $d + 2 );
		} else {
			$h = 60 * ( ( $r - $g ) / $d + 4 );
		}
		return array( $h < 0 ? $h + 360 : $h, $s, $l );
	}

	/**
	 * HSL to hex.
	 *
	 * @param float $h Hue.
	 * @param float $s Saturation.
	 * @param float $l Lightness.
	 * @return string
	 */
	public static function from_hsl( $h, $s, $l ) {
		$h = fmod( fmod( $h, 360 ) + 360, 360 );
		$s = max( 0, min( 1, $s ) );
		$l = max( 0, min( 1, $l ) );
		$c = ( 1 - abs( 2 * $l - 1 ) ) * $s;
		$x = $c * ( 1 - abs( fmod( $h / 60, 2 ) - 1 ) );
		$m = $l - $c / 2;
		$seg = (int) floor( $h / 60 );
		$rgb = array( array( $c, $x, 0 ), array( $x, $c, 0 ), array( 0, $c, $x ), array( 0, $x, $c ), array( $x, 0, $c ), array( $c, 0, $x ) );
		$v   = $rgb[ min( 5, $seg ) ];
		return sprintf( '#%02x%02x%02x', round( ( $v[0] + $m ) * 255 ), round( ( $v[1] + $m ) * 255 ), round( ( $v[2] + $m ) * 255 ) );
	}

	/**
	 * Is it a real colour (not white, black or grey)?
	 *
	 * @param string $hex Colour.
	 * @return bool
	 */
	public static function is_colorful( $hex ) {
		if ( ! self::hex( $hex ) ) {
			return false;
		}
		list( , $s, $l ) = self::hsl( $hex );
		return $s >= 0.25 && $l >= 0.12 && $l <= 0.85;
	}

	/**
	 * First colourful entry of the list, different from $not.
	 *
	 * @param array  $list  Colours.
	 * @param string $not   Colour to avoid.
	 * @param float  $max_l Maximum lightness (HSL).
	 * @return string
	 */
	public static function first_colorful( $list, $not = '', $max_l = 1.0 ) {
		foreach ( $list as $c ) {
			$c = self::hex( $c );
			if ( $c && $c !== $not && self::is_colorful( $c ) && self::hsl( $c )[2] <= $max_l ) {
				if ( $not ) {
					// Must be distinguishable from the primary.
					list( $h1 ) = self::hsl( $not );
					list( $h2 ) = self::hsl( $c );
					$diff       = abs( $h1 - $h2 );
					if ( min( $diff, 360 - $diff ) < 18 ) {
						continue;
					}
				}
				return $c;
			}
		}
		return '';
	}

	/**
	 * CSS variables for our wrappers.
	 *
	 * @return string
	 */
	public static function css_vars() {
		$b = self::get();
		return '.tribu-front,.tribu-wrap{--tribu-accent:' . $b['primary'] . ';--tribu-accent-dark:' . $b['primary_dark'] . ';--tribu-on-accent:' . $b['on_primary'] . '}';
	}
}
