<?php
/**
 * Zwischenspeicher leeren.
 *
 * Fast jede Kundenwebsite hat einen Seiten-Zwischenspeicher, etwa LiteSpeed,
 * WP Rocket oder WP Super Cache. Der liefert Besuchern eine gespeicherte Kopie
 * der Seite aus. Wird der Hinweis eingerichtet oder geaendert, merkt der
 * Besucher davon nichts, solange die alte Kopie ausgeliefert wird. Der Hinweis
 * ist dann fuer alle unsichtbar, obwohl alles richtig eingestellt ist.
 *
 * Gefunden am 11.12.2026 auf makler-viechtach.de: Das Plugin war aktiv und
 * richtig eingestellt, LiteSpeed lieferte aber weiter die Fassung von vorher
 * aus. Erst ein Aufruf mit Zufallsparameter zeigte den Hinweis.
 *
 * Deshalb wird nach jedem Speichern der Einstellungen und nach dem Aktivieren
 * selbsttaetig geleert. Niemand muss daran denken.
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Leert die gaengigen Zwischenspeicher.
 */
class DSAPC_Cache {

	/**
	 * Haengt sich an das Speichern der Einstellungen.
	 */
	public static function start() {
		add_action( 'update_option_' . DSAPC_Einstellungen::OPTION, array( __CLASS__, 'leeren' ), 10, 0 );
		add_action( 'add_option_' . DSAPC_Einstellungen::OPTION, array( __CLASS__, 'leeren' ), 10, 0 );
	}

	/**
	 * Leert alles, was sich finden laesst, und meldet zurueck, was geleert wurde.
	 *
	 * @return string[] Namen der geleerten Zwischenspeicher.
	 */
	public static function leeren() {
		$geleert = array();

		// LiteSpeed Cache
		if ( has_action( 'litespeed_purge_all' ) || defined( 'LSCWP_V' ) ) {
			do_action( 'litespeed_purge_all' );
			$geleert[] = 'LiteSpeed';
		}

		// WP Rocket
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
			$geleert[] = 'WP Rocket';
		}

		// W3 Total Cache
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
			$geleert[] = 'W3 Total Cache';
		}

		// WP Super Cache
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
			$geleert[] = 'WP Super Cache';
		}

		// Cache Enabler
		if ( has_action( 'cache_enabler_clear_complete_cache' ) ) {
			do_action( 'cache_enabler_clear_complete_cache' );
			$geleert[] = 'Cache Enabler';
		}

		// SiteGround Optimizer
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
			$geleert[] = 'SG Optimizer';
		}

		// Breeze
		if ( class_exists( 'Breeze_PurgeCache' ) && method_exists( 'Breeze_PurgeCache', 'breeze_cache_flush' ) ) {
			Breeze_PurgeCache::breeze_cache_flush();
			$geleert[] = 'Breeze';
		}

		// Autoptimize
		if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
			autoptimizeCache::clearall();
			$geleert[] = 'Autoptimize';
		}

		// Elementor erzeugt eigene CSS-Dateien, in denen unsere Farben landen.
		if ( did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' ) ) {
			$el = \Elementor\Plugin::$instance;
			if ( isset( $el->files_manager ) ) {
				$el->files_manager->clear_cache();
				$geleert[] = 'Elementor';
			}
		}

		// Objekt-Zwischenspeicher zum Schluss.
		wp_cache_flush();

		update_option( 'dsapc_cache_geleert', array( 'zeit' => time(), 'was' => $geleert ), false );

		return $geleert;
	}

	/**
	 * Was zuletzt geleert wurde, fuer die Anzeige in den Einstellungen.
	 *
	 * @return array<string,mixed>
	 */
	public static function status() {
		$s = get_option( 'dsapc_cache_geleert', array() );
		return array(
			'zeit' => isset( $s['zeit'] ) ? (int) $s['zeit'] : 0,
			'was'  => isset( $s['was'] ) ? (array) $s['was'] : array(),
		);
	}
}
