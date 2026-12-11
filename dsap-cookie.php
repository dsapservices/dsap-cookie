<?php
/**
 * Plugin Name:       Cookie Banner
 * Plugin URI:        https://github.com/dsapservices/dsap-cookie
 * Description:       Einwilligungs-Hinweis nach DSGVO. Zwei Ebenen, vier Service-Gruppen, Sperre für eingebettete Inhalte, Nachweis in der Datenbank, Google Consent Mode v2. Aktualisiert sich selbst.
 * Version:           1.5.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Digital Solutions for Analog Problems
 * Author URI:        https://dsap.services
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dsap-cookie
 * Update URI:        https://github.com/dsapservices/dsap-cookie
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

define( 'DSAPC_VERSION', '1.5.0' );
define( 'DSAPC_DATEI', __FILE__ );
define( 'DSAPC_PFAD', plugin_dir_path( __FILE__ ) );
define( 'DSAPC_URL', plugin_dir_url( __FILE__ ) );
define( 'DSAPC_SLUG', 'dsap-cookie' );

/** GitHub-Repository, aus dem sich das Plugin aktualisiert. */
define( 'DSAPC_REPO', 'dsapservices/dsap-cookie' );

/**
 * Wartezeit in Tagen, bevor eine neue Fassung auf Kundenseiten ausgeliefert wird.
 * Auf unseren eigenen Seiten (siehe DSAPC_EIGENE_HOSTS) gilt sie nicht, dort kommt
 * jede Fassung sofort an. Geht etwas schief, fällt es bei uns auf, bevor es den
 * Kunden erreicht. Eine Veröffentlichung, deren Name mit "SOFORT" endet, überspringt
 * die Wartezeit auf allen Seiten (für Sicherheitslücken).
 */
define( 'DSAPC_STAFFEL_TAGE', 3 );
define( 'DSAPC_EIGENE_HOSTS', array( 'moonlight.dsap.app', 'dsap.services', 'sandbox.dsap.services' ) );

require_once DSAPC_PFAD . 'includes/class-dienste.php';
require_once DSAPC_PFAD . 'includes/class-einstellungen.php';
require_once DSAPC_PFAD . 'includes/class-nachweis.php';
require_once DSAPC_PFAD . 'includes/class-dialog.php';
require_once DSAPC_PFAD . 'includes/class-blocker.php';
require_once DSAPC_PFAD . 'includes/class-aktualisierung.php';
require_once DSAPC_PFAD . 'includes/class-cache.php';

/**
 * Startet alle Bestandteile.
 */
function dsapc_start() {
	DSAPC_Einstellungen::start();
	DSAPC_Nachweis::start();
	DSAPC_Dialog::start();
	DSAPC_Blocker::start();
	DSAPC_Aktualisierung::start();
	DSAPC_Cache::start();
}
add_action( 'plugins_loaded', 'dsapc_start' );

/**
 * Legt die Nachweis-Tabelle an und schaltet die automatische Aktualisierung ein.
 */
function dsapc_aktivieren() {
	DSAPC_Nachweis::tabelle_anlegen();

	// Automatische Aktualisierung für dieses Plugin einschalten, damit niemand
	// sich auf acht Websites einloggen muss.
	$auto = (array) get_site_option( 'auto_update_plugins', array() );
	$basis = plugin_basename( __FILE__ );
	if ( ! in_array( $basis, $auto, true ) ) {
		$auto[] = $basis;
		update_site_option( 'auto_update_plugins', $auto );
	}

	if ( false === get_option( 'dsapc_einstellungen' ) ) {
		add_option( 'dsapc_einstellungen', DSAPC_Einstellungen::standard() );
	}

	// Sonst liefert ein Seiten-Zwischenspeicher weiter die Fassung ohne Hinweis aus.
	DSAPC_Cache::leeren();
}
register_activation_hook( __FILE__, 'dsapc_aktivieren' );

/**
 * Räumt beim Deaktivieren nur Zwischenspeicher weg. Einwilligungen bleiben,
 * die sind der gesetzliche Nachweis.
 */
function dsapc_deaktivieren() {
	delete_transient( 'dsapc_release' );
}
register_deactivation_hook( __FILE__, 'dsapc_deaktivieren' );
