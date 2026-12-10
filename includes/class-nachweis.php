<?php
/**
 * Nachweis der Einwilligung.
 *
 * Nach Art. 7 Abs. 1 DSGVO muss der Betreiber nachweisen können, dass eine
 * Einwilligung erteilt wurde. Ein Eintrag nur im Browser des Besuchers reicht
 * dafür nicht, weil er jederzeit gelöscht werden kann. Deshalb landet jede
 * Entscheidung zusätzlich in einer eigenen Tabelle dieser Website.
 *
 * Bewusst NICHT gespeichert: IP-Adresse und vollständige Browserkennung. Die
 * Zufallskennung entsteht im Browser und erlaubt dem Besucher, seinen eigenen
 * Eintrag wiederzufinden, ohne dass wir ihn identifizieren können.
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Schreibt und liest den Einwilligungs-Nachweis.
 */
class DSAPC_Nachweis {

	/**
	 * Meldet den Endpunkt an.
	 */
	public static function start() {
		add_action( 'rest_api_init', array( __CLASS__, 'route' ) );
	}

	/**
	 * Name der Tabelle.
	 *
	 * @return string
	 */
	public static function tabelle() {
		global $wpdb;
		return $wpdb->prefix . 'dsapc_einwilligung';
	}

	/**
	 * Legt die Tabelle an.
	 */
	public static function tabelle_anlegen() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$tabelle = self::tabelle();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$tabelle} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			kennung varchar(64) NOT NULL,
			zeit datetime NOT NULL,
			fassung varchar(16) NOT NULL,
			art varchar(20) NOT NULL,
			dienste text NOT NULL,
			PRIMARY KEY (id),
			KEY kennung (kennung),
			KEY zeit (zeit)
		) {$collate};";

		dbDelta( $sql );
	}

	/**
	 * Registriert die Route.
	 */
	public static function route() {
		register_rest_route(
			'dsap-cookie/v1',
			'/einwilligung',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'speichern' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'kennung' => array( 'required' => true ),
					'art'     => array( 'required' => true ),
					'dienste' => array( 'required' => false ),
				),
			)
		);
	}

	/**
	 * Nimmt eine Entscheidung entgegen.
	 *
	 * @param WP_REST_Request $anfrage Die Anfrage.
	 * @return WP_REST_Response
	 */
	public static function speichern( $anfrage ) {
		if ( ! DSAPC_Einstellungen::holen( 'nachweis', true ) ) {
			return new WP_REST_Response( array( 'gespeichert' => false ), 200 );
		}

		$kennung = preg_replace( '/[^a-zA-Z0-9\-]/', '', (string) $anfrage->get_param( 'kennung' ) );
		$art     = (string) $anfrage->get_param( 'art' );

		if ( '' === $kennung || strlen( $kennung ) > 64 ) {
			return new WP_REST_Response( array( 'fehler' => 'kennung' ), 400 );
		}
		if ( ! in_array( $art, array( 'alle', 'essenziell', 'auswahl' ), true ) ) {
			return new WP_REST_Response( array( 'fehler' => 'art' ), 400 );
		}

		// Nur Dienste annehmen, die es auf dieser Website wirklich gibt.
		$erlaubt = array_keys( DSAPC_Dienste::aktive() );
		$roh     = (array) $anfrage->get_param( 'dienste' );
		$dienste = array_values( array_intersect( $erlaubt, array_map( 'sanitize_key', $roh ) ) );

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			self::tabelle(),
			array(
				'kennung' => $kennung,
				'zeit'    => current_time( 'mysql', true ),
				'fassung' => DSAPC_Dienste::fassung(),
				'art'     => $art,
				'dienste' => implode( ',', $dienste ),
			),
			array( '%s', '%s', '%s', '%s', '%s' )
		);

		return new WP_REST_Response( array( 'gespeichert' => true ), 201 );
	}

	/**
	 * Zählt die gespeicherten Entscheidungen.
	 *
	 * @return int
	 */
	public static function anzahl() {
		global $wpdb;
		$tabelle = self::tabelle();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$zahl = $wpdb->get_var( "SELECT COUNT(*) FROM {$tabelle}" );
		return null === $zahl ? 0 : (int) $zahl;
	}
}
