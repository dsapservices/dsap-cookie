<?php
/**
 * Farben aus der Website uebernehmen.
 *
 * Simone soll die Farben nicht auf jeder Kundenseite von Hand eintragen
 * muessen (Wunsch aus der ersten Beschreibung, nochmals am 11.12.2026).
 * Diese Klasse holt sie dort, wo sie ohnehin schon gepflegt sind.
 *
 * Reihenfolge der Quellen, die erste mit Treffer gewinnt:
 *   1. Elementor, globale Farben des aktiven Kits
 *   2. Theme-Einstellungen der verbreiteten Themes
 *   3. Farbe des WordPress-Admins als letzter Notnagel
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Liest die Farben der Website aus.
 */
class DSAPC_Farben {

	/**
	 * Sucht Akzent-, Text- und Hintergrundfarbe.
	 *
	 * @return array<string,string> akzent, akzent_dunkel, dunkel, hell, quelle
	 */
	public static function finden() {
		$fund = self::aus_elementor();
		if ( empty( $fund['akzent'] ) ) {
			$fund = self::aus_theme();
		}
		if ( empty( $fund['akzent'] ) ) {
			return array( 'quelle' => '' );
		}

		$fund['akzent_dunkel'] = self::abdunkeln( $fund['akzent'], 22 );
		if ( empty( $fund['dunkel'] ) ) {
			$fund['dunkel'] = '#151618';
		}
		if ( empty( $fund['hell'] ) ) {
			$fund['hell'] = '#ffffff';
		}
		return $fund;
	}

	/**
	 * Globale Farben aus dem Elementor-Kit.
	 *
	 * @return array<string,string>
	 */
	private static function aus_elementor() {
		$kit = (int) get_option( 'elementor_active_kit' );
		if ( ! $kit ) {
			return array();
		}
		$einst = get_post_meta( $kit, '_elementor_page_settings', true );
		if ( ! is_array( $einst ) || empty( $einst['system_colors'] ) ) {
			return array();
		}

		$karte = array();
		foreach ( (array) $einst['system_colors'] as $farbe ) {
			if ( isset( $farbe['_id'], $farbe['color'] ) ) {
				$karte[ $farbe['_id'] ] = $farbe['color'];
			}
		}

		$akzent = '';
		foreach ( array( 'primary', 'accent', 'secondary' ) as $schluessel ) {
			if ( ! empty( $karte[ $schluessel ] ) && self::ist_farbe( $karte[ $schluessel ] ) ) {
				$akzent = $karte[ $schluessel ];
				break;
			}
		}
		if ( '' === $akzent ) {
			return array();
		}

		return array(
			'akzent' => strtolower( $akzent ),
			'dunkel' => ! empty( $karte['text'] ) && self::ist_farbe( $karte['text'] ) ? strtolower( $karte['text'] ) : '',
			'hell'   => '',
			'quelle' => __( 'Elementor, globale Farben', 'dsap-cookie' ),
		);
	}

	/**
	 * Farben aus den Einstellungen verbreiteter Themes.
	 *
	 * @return array<string,string>
	 */
	private static function aus_theme() {
		$kandidaten = array(
			'ocean_primary_color'        => 'OceanWP',
			'astra-settings[theme-color]' => 'Astra',
			'accent_color'               => __( 'Theme', 'dsap-cookie' ),
			'primary_color'              => __( 'Theme', 'dsap-cookie' ),
			'link_color'                 => __( 'Theme', 'dsap-cookie' ),
		);

		foreach ( $kandidaten as $schluessel => $name ) {
			$wert = get_theme_mod( $schluessel );
			if ( is_string( $wert ) && self::ist_farbe( $wert ) ) {
				return array(
					'akzent' => strtolower( $wert ),
					'dunkel' => '',
					'hell'   => '',
					'quelle' => $name,
				);
			}
		}

		// Astra und einige andere legen ihre Farben in einer Option ab.
		$astra = get_option( 'astra-settings' );
		if ( is_array( $astra ) && ! empty( $astra['theme-color'] ) && self::ist_farbe( $astra['theme-color'] ) ) {
			return array(
				'akzent' => strtolower( $astra['theme-color'] ),
				'dunkel' => '',
				'hell'   => '',
				'quelle' => 'Astra',
			);
		}

		// GeneratePress
		$gp = get_option( 'generate_settings' );
		if ( is_array( $gp ) && ! empty( $gp['link_color'] ) && self::ist_farbe( $gp['link_color'] ) ) {
			return array(
				'akzent' => strtolower( $gp['link_color'] ),
				'dunkel' => '',
				'hell'   => '',
				'quelle' => 'GeneratePress',
			);
		}

		return array();
	}

	/**
	 * Prueft, ob der Wert eine brauchbare Hex-Farbe ist.
	 *
	 * Reines Weiss und reines Schwarz scheiden als Akzentfarbe aus, die
	 * stammen fast immer aus einer Voreinstellung und nicht aus der CI.
	 *
	 * @param string $wert Zu pruefender Wert.
	 * @return bool
	 */
	private static function ist_farbe( $wert ) {
		if ( ! is_string( $wert ) || ! sanitize_hex_color( $wert ) ) {
			return false;
		}
		$k = strtolower( ltrim( $wert, '#' ) );
		if ( 3 === strlen( $k ) ) {
			$k = $k[0] . $k[0] . $k[1] . $k[1] . $k[2] . $k[2];
		}
		return ! in_array( $k, array( 'ffffff', '000000' ), true );
	}

	/**
	 * Dunkelt eine Farbe um einen Prozentsatz ab, fuer den Hover-Zustand.
	 *
	 * @param string $hex    Ausgangsfarbe.
	 * @param int    $prozent Wieviel dunkler.
	 * @return string
	 */
	public static function abdunkeln( $hex, $prozent = 22 ) {
		$k = strtolower( ltrim( (string) $hex, '#' ) );
		if ( 3 === strlen( $k ) ) {
			$k = $k[0] . $k[0] . $k[1] . $k[1] . $k[2] . $k[2];
		}
		if ( 6 !== strlen( $k ) ) {
			return '#0a4e99';
		}
		$aus = '#';
		for ( $i = 0; $i < 3; $i++ ) {
			$teil = hexdec( substr( $k, $i * 2, 2 ) );
			$teil = (int) max( 0, round( $teil * ( 100 - $prozent ) / 100 ) );
			$aus .= str_pad( dechex( $teil ), 2, '0', STR_PAD_LEFT );
		}
		return $aus;
	}
}
