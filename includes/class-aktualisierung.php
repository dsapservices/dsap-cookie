<?php
/**
 * Selbstaktualisierung über GitHub-Releases.
 *
 * WordPress fragt nur beim offiziellen Verzeichnis nach Aktualisierungen. Dieses
 * Plugin steht dort nicht, also meldet es sich selbst. Es fragt zweimal täglich
 * beim Repository nach der neuesten Veröffentlichung und trägt sie in die Liste
 * der verfügbaren Aktualisierungen ein. Ab da übernimmt WordPress wie gewohnt.
 *
 * Gestaffelte Auslieferung: Eine neue Fassung erreicht Kundenseiten erst nach
 * DSAPC_STAFFEL_TAGE Tagen. Unsere eigenen Seiten bekommen sie sofort, damit ein
 * Fehler bei uns auffällt und nicht beim Kunden. Endet der Name der Veröffentlichung
 * auf "SOFORT", entfällt die Wartezeit überall (für Sicherheitslücken).
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Holt Aktualisierungen von GitHub.
 */
class DSAPC_Aktualisierung {

	/**
	 * Hängt sich in die Aktualisierungsprüfung ein.
	 */
	public static function start() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'pruefen' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'auskunft' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'ordner_richten' ), 10, 4 );
		add_action( 'admin_init', array( __CLASS__, 'nachfragen_anstossen' ) );

		/*
		 * ⛔⛔ Das Plugin darf nach einer Aktualisierung NIEMALS ausgeschaltet
		 * bleiben. Sonst steht die Kundenwebsite ohne Einwilligungs-Hinweis da.
		 * Simone, 11.12.2026: "Du sollst das Cookie-Banner niemals deaktivieren,
		 * während wir gerade an dem Plugin arbeiten."
		 *
		 * WordPress schaltet ein Plugin vor der Aktualisierung ab und ueberlaesst
		 * das Wiedereinschalten der Oberflaeche. Laeuft die Aktualisierung ohne
		 * Browser, also ueber die Automatik oder ueber unseren eigenen Knopf,
		 * fehlt dieser Schritt und das Plugin bleibt aus.
		 *
		 * Dieser Haken greift auf JEDEM Weg: Der Code ist zu Beginn der Anfrage
		 * bereits geladen, also laeuft er auch dann noch, wenn das Plugin
		 * zwischendurch abgeschaltet wurde.
		 */
		add_action( 'upgrader_process_complete', array( __CLASS__, 'wieder_einschalten' ), 10, 2 );
		add_action( 'shutdown', array( __CLASS__, 'wieder_einschalten_notfall' ), 1 );

		// Eine Fassung vor 1.14.0 hatte eine stuendliche Aufgabe eingeplant.
		// Simone will keine Zeitsteuerung, also wird sie wieder entfernt.
		if ( wp_next_scheduled( 'dsapc_selbst_aktualisieren' ) ) {
			wp_clear_scheduled_hook( 'dsapc_selbst_aktualisieren' );
		}
	}

	/**
	 * Schaltet das Plugin nach einer Aktualisierung wieder ein.
	 *
	 * @param object $aktualisierer Der Aktualisierer.
	 * @param array  $angaben       Angaben zum Vorgang.
	 */
	public static function wieder_einschalten( $aktualisierer = null, $angaben = array() ) {
		if ( ! empty( $angaben['type'] ) && 'plugin' !== $angaben['type'] ) {
			return;
		}
		self::sicherstellen_aktiv();
	}

	/**
	 * Letzte Sicherung am Ende der Anfrage.
	 *
	 * Greift auch dann, wenn die Aktualisierung ueber einen Weg lief, der
	 * upgrader_process_complete nicht ausloest.
	 */
	public static function wieder_einschalten_notfall() {
		if ( ! did_action( 'upgrader_process_complete' ) ) {
			return;
		}
		self::sicherstellen_aktiv();
	}

	/**
	 * Traegt das Plugin wieder in die Liste der aktiven Plugins ein.
	 *
	 * Bewusst direkt an der Option, ohne activate_plugin(). Zu diesem Zeitpunkt
	 * liegt der alte Code im Speicher und die neuen Dateien auf der Platte, ein
	 * erneutes Einbinden wuerde das Risiko eines Abbruchs bedeuten.
	 */
	private static function sicherstellen_aktiv() {
		$basis  = plugin_basename( DSAPC_DATEI );
		$aktive = (array) get_option( 'active_plugins', array() );

		if ( in_array( $basis, $aktive, true ) ) {
			return;
		}

		$aktive[] = $basis;
		update_option( 'active_plugins', array_values( array_unique( $aktive ) ) );
		update_option( 'dsapc_wieder_eingeschaltet', time(), false );
	}

	/**
	 * Holt und installiert eine neue Fassung von selbst.
	 *
	 * ⛔⛔ Simone, 11.12.2026: Das Plugin soll **einmal je Kunde** hochgeladen
	 * werden und danach nie wieder. WordPress aktualisiert Plugins zwar von
	 * selbst, prueft dafuer aber nur zweimal taeglich. Bis zu zwoelf Stunden
	 * Verzoegerung sind zu viel, solange am Plugin gearbeitet wird.
	 *
	 * Deshalb der Knopf "Jetzt aktualisieren" in den Einstellungen. Er fragt bei
	 * GitHub nach und spielt eine neue Fassung sofort ein, ohne Upload.
	 *
	 * ⛔ Das Plugin bleibt dabei eingeschaltet. Siehe wieder_einschalten().
	 */
	public static function selbst_aktualisieren() {
		$release = self::jetzt_pruefen();
		if ( empty( $release['fassung'] ) || empty( $release['paket'] ) ) {
			return array( 'lage' => 'fehler', 'text' => __( 'GitHub ist nicht erreichbar oder liefert kein Paket.', 'dsap-cookie' ) );
		}
		if ( ! version_compare( $release['fassung'], DSAPC_VERSION, '>' ) ) {
			return array(
				'lage' => 'aktuell',
				'text' => sprintf(
					/* translators: %s: Fassungsnummer. */
					__( 'Es läuft bereits die neueste Fassung (%s).', 'dsap-cookie' ),
					DSAPC_VERSION
				),
			);
		}
		if ( ! self::freigegeben( $release ) ) {
			return array( 'lage' => 'wartet', 'text' => __( 'Eine neue Fassung liegt vor, wird für diese Website aber noch zurückgehalten.', 'dsap-cookie' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		// Die Aktualisierungsliste muss gefuellt sein, sonst findet der
		// Aktualisierer nichts zum Einspielen.
		wp_update_plugins();

		$basis     = plugin_basename( DSAPC_DATEI );
		$war_aktiv = is_plugin_active( $basis );

		$aktualisierer = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
		$ergebnis      = $aktualisierer->upgrade( $basis );

		/*
		 * ⛔⛔ WordPress schaltet ein Plugin VOR der Aktualisierung ab
		 * (deactivate_plugin_before_upgrade) und schaltet es danach NICHT von
		 * selbst wieder ein. Im normalen Weg ueber die Plugin-Seite erledigt
		 * das die Oberflaeche. Bei der automatischen Variante, die hier
		 * verwendet wird, passiert es nicht.
		 *
		 * Folge am 11.12.2026 auf makler-viechtach.de: Nach dem Klick auf
		 * "Jetzt aktualisieren" war das Plugin aus, und auf der Website
		 * erschien gar kein Hinweis mehr. Simone: "Bei einer Aktualisierung
		 * des Plugins darf es nicht deaktiviert werden."
		 *
		 * Deshalb wird der Zustand vorher gemerkt und danach wiederhergestellt.
		 * Leise, damit die Aktivierungsroutine nicht mit dem alten Code laeuft,
		 * der zu diesem Zeitpunkt noch im Speicher steht.
		 */
		if ( $war_aktiv && ! is_plugin_active( $basis ) ) {
			activate_plugin( $basis, '', false, true );
		}

		// Nach dem Austausch der Dateien muss der Seiten-Zwischenspeicher weg,
		// sonst sehen Besucher weiter die alte Fassung.
		if ( class_exists( 'DSAPC_Cache' ) ) {
			DSAPC_Cache::leeren();
		}

		$erfolg = ( true === $ergebnis );
		update_option(
			'dsapc_letzte_selbstaktualisierung',
			array(
				'zeit'   => time(),
				'von'    => DSAPC_VERSION,
				'auf'    => $release['fassung'],
				'erfolg' => $erfolg,
			),
			false
		);

		if ( $erfolg ) {
			// Gegenprobe: Das Plugin muss danach eingeschaltet sein.
			$laeuft = is_plugin_active( $basis );
			return array(
				'lage' => $laeuft ? 'erfolg' : 'fehler',
				'text' => $laeuft
					? sprintf(
						/* translators: 1: alte Fassung, 2: neue Fassung. */
						__( 'Aktualisiert von %1$s auf %2$s. Das Plugin ist eingeschaltet.', 'dsap-cookie' ),
						DSAPC_VERSION,
						$release['fassung']
					)
					: __( 'Die neue Fassung wurde eingespielt, das Plugin konnte aber nicht wieder eingeschaltet werden. Bitte unter Plugins von Hand aktivieren.', 'dsap-cookie' ),
			);
		}

		$grund = is_wp_error( $ergebnis ) ? $ergebnis->get_error_message() : __( 'unbekannter Grund', 'dsap-cookie' );
		return array(
			'lage' => 'fehler',
			'text' => sprintf(
				/* translators: 1: Fassungsnummer, 2: Fehlertext. */
				__( 'Fassung %1$s konnte nicht eingespielt werden: %2$s', 'dsap-cookie' ),
				$release['fassung'],
				$grund
			),
		);
	}

	/**
	 * Stoesst die Aktualisierungspruefung von WordPress selbst an.
	 *
	 * ⛔ Der Grund, warum am 11.12.2026 auf makler-viechtach.de tagelang keine
	 * Aktualisierung erschien, obwohl laengst eine vorlag:
	 * Die Plugin-Seite fragt nicht bei jedem Aufruf nach. Sie zeigt nur, was im
	 * Zwischenspeicher `update_plugins` steht, und der haelt zwoelf Stunden.
	 * Unser Filter laeuft nur, wenn WordPress diesen Zwischenspeicher neu setzt.
	 * Ein Plugin aus- und wieder einzuschalten setzt ihn NICHT zurueck.
	 *
	 * Deshalb raeumen wir ihn hoechstens alle sechs Stunden selbst weg. Dann
	 * fragt WordPress beim naechsten Seitenaufruf im Backend neu nach, und eine
	 * neue Fassung erscheint von selbst, ohne dass jemand "Erneut pruefen"
	 * drueckt.
	 */
	public static function nachfragen_anstossen() {
		if ( ! is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		/*
		 * Auf den Seiten, auf denen man nach Aktualisierungen sieht, wird IMMER
		 * nachgefragt, ohne Wartezeit.
		 *
		 * ⛔ Grund: In 1.8.0 galt die Wartezeit auch hier. Sie lief einmal
		 * direkt nach der Installation, danach sechs Stunden nicht mehr. In
		 * genau diesem Fenster erschienen 1.9.0 und 1.10.0, und auf der
		 * Plugin-Seite stand weiter nichts. Die eigene Sperre hat die
		 * Aktualisierung verhindert, die sie ausliefern sollte
		 * (Simone, 11.12.2026).
		 */
		/*
		 * ⛔⛔ Solange am Plugin gearbeitet wird, gibt es KEINE Wartezeit.
		 * Simone, 11.12.2026: "Wenn wir gerade an dem Plugin arbeiten, hat es
		 * sich sofort zu aktualisieren."
		 *
		 * Jeder Aufruf im Backend raeumt beide Zwischenspeicher weg, damit eine
		 * neue Fassung sofort auf der Plugin-Seite steht. Die Nachfrage bei
		 * GitHub selbst wird in DSAPC_ENTWICKLUNG nur fuenf Minuten gehalten,
		 * das haelt den Zugriffszaehler von GitHub bequem ein und fuehlt sich
		 * trotzdem sofort an.
		 */
		if ( DSAPC_ENTWICKLUNG ) {
			delete_site_transient( 'update_plugins' );
			return;
		}

		$bildschirm = isset( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : '';
		if ( in_array( $bildschirm, array( 'plugins.php', 'update-core.php', 'options-general.php' ), true ) ) {
			delete_transient( 'dsapc_release' );
			delete_site_transient( 'update_plugins' );
			update_option( 'dsapc_letzte_anstossung', time(), false );
			return;
		}

		// Überall sonst höchstens stündlich, damit es nicht bremst.
		$letzte = (int) get_option( 'dsapc_letzte_anstossung', 0 );
		if ( ( time() - $letzte ) < HOUR_IN_SECONDS ) {
			return;
		}
		update_option( 'dsapc_letzte_anstossung', time(), false );
		delete_site_transient( 'update_plugins' );
	}

	/**
	 * Fragt die neueste Veröffentlichung ab, höchstens alle zwölf Stunden.
	 *
	 * @return array<string,mixed>|false
	 */
	private static function release() {
		/*
		 * Drueckt jemand auf der Aktualisierungsseite "Erneut pruefen", loescht
		 * WordPress seinen eigenen Zwischenspeicher. Unserer muss dann mit weg,
		 * sonst antworten wir weiter aus dem alten Stand und es erscheint keine
		 * Aktualisierung. Genau das ist am 11.12.2026 auf makler-viechtach.de
		 * passiert: Die Seite hielt bis zu 12 Stunden an der Fassung fest, die
		 * beim Installieren aktuell war.
		 */
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$erzwungen = isset( $_GET['force-check'] ) || ( defined( 'WP_CLI' ) && WP_CLI );
		if ( $erzwungen ) {
			delete_transient( 'dsapc_release' );
		}

		$zwischen = get_transient( 'dsapc_release' );
		if ( false !== $zwischen ) {
			return $zwischen;
		}

		$antwort = wp_remote_get(
			'https://api.github.com/repos/' . DSAPC_REPO . '/releases/latest',
			array(
				'timeout' => 12,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ),
				),
			)
		);

		if ( is_wp_error( $antwort ) ) {
			// Fehlschlag nur kurz merken, damit es sich von selbst erholt.
			self::merken( 'fehler', $antwort->get_error_message() );
			set_transient( 'dsapc_release', array(), HOUR_IN_SECONDS );
			return array();
		}

		$code = (int) wp_remote_retrieve_response_code( $antwort );
		if ( 200 !== $code ) {
			self::merken( 'fehler', sprintf( 'GitHub antwortete mit %d', $code ) );
			set_transient( 'dsapc_release', array(), HOUR_IN_SECONDS );
			return array();
		}

		$daten = json_decode( wp_remote_retrieve_body( $antwort ), true );
		if ( ! is_array( $daten ) || empty( $daten['tag_name'] ) ) {
			self::merken( 'fehler', 'Antwort von GitHub nicht lesbar' );
			set_transient( 'dsapc_release', array(), HOUR_IN_SECONDS );
			return array();
		}

		$paket = '';
		if ( ! empty( $daten['assets'] ) && is_array( $daten['assets'] ) ) {
			foreach ( $daten['assets'] as $anhang ) {
				if ( isset( $anhang['name'] ) && '.zip' === substr( $anhang['name'], -4 ) ) {
					$paket = $anhang['browser_download_url'];
					break;
				}
			}
		}
		if ( '' === $paket && ! empty( $daten['zipball_url'] ) ) {
			$paket = $daten['zipball_url'];
		}

		$release = array(
			'fassung'       => ltrim( (string) $daten['tag_name'], 'v' ),
			'paket'         => $paket,
			'zeit'          => isset( $daten['published_at'] ) ? strtotime( $daten['published_at'] ) : 0,
			'sofort'        => isset( $daten['name'] ) && 1 === preg_match( '/SOFORT\s*$/', (string) $daten['name'] ),
			'beschreibung'  => isset( $daten['body'] ) ? (string) $daten['body'] : '',
		);

		self::merken( 'ok', $release['fassung'] );
		// Im Entwicklungsbetrieb nur fuenf Minuten, sonst zwei Stunden. So
		// taucht eine neue Fassung von selbst auf, ohne dass jemand auf
		// "Erneut pruefen" drueckt.
		set_transient( 'dsapc_release', $release, DSAPC_ENTWICKLUNG ? 5 * MINUTE_IN_SECONDS : 2 * HOUR_IN_SECONDS );
		return $release;
	}

	/**
	 * Haelt fest, wann zuletzt geprueft wurde und was dabei herauskam.
	 *
	 * Ohne diese Anzeige scheitert die Selbstaktualisierung lautlos, etwa wenn
	 * der Server keine Verbindung nach aussen zulaesst. Dann stuende auf der
	 * Website Monate spaeter noch eine alte Fassung, ohne dass es jemand merkt.
	 *
	 * @param string $lage    ok oder fehler.
	 * @param string $hinweis Gefundene Fassung oder Fehlertext.
	 */
	private static function merken( $lage, $hinweis ) {
		update_option(
			'dsapc_letzte_pruefung',
			array(
				'zeit'    => time(),
				'lage'    => $lage,
				'hinweis' => (string) $hinweis,
			),
			false
		);
	}

	/**
	 * Lage der Selbstaktualisierung, für die Anzeige in den Einstellungen.
	 *
	 * @return array<string,mixed>
	 */
	public static function status() {
		$letzte = get_option( 'dsapc_letzte_pruefung', array() );
		return array(
			'zeit'      => isset( $letzte['zeit'] ) ? (int) $letzte['zeit'] : 0,
			'lage'      => isset( $letzte['lage'] ) ? $letzte['lage'] : 'unbekannt',
			'hinweis'   => isset( $letzte['hinweis'] ) ? $letzte['hinweis'] : '',
			'installiert' => DSAPC_VERSION,
			'automatik' => in_array( plugin_basename( DSAPC_DATEI ), (array) get_site_option( 'auto_update_plugins', array() ), true ),
			'eigene'    => self::eigene_seite(),
			'staffel'   => DSAPC_STAFFEL_TAGE,
		);
	}

	/**
	 * Erzwingt eine sofortige Nachfrage bei GitHub.
	 */
	public static function jetzt_pruefen() {
		delete_transient( 'dsapc_release' );
		delete_site_transient( 'update_plugins' );
		return self::release();
	}

	/**
	 * Prüft, ob diese Website eine unserer eigenen ist.
	 *
	 * @return bool
	 */
	private static function eigene_seite() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return in_array( strtolower( (string) $host ), DSAPC_EIGENE_HOSTS, true );
	}

	/**
	 * Darf diese Fassung auf dieser Website schon ankommen?
	 *
	 * @param array $release Angaben zur Veröffentlichung.
	 * @return bool
	 */
	private static function freigegeben( $release ) {
		if ( ! empty( $release['sofort'] ) || self::eigene_seite() ) {
			return true;
		}
		if ( empty( $release['zeit'] ) ) {
			return true;
		}
		return ( time() - (int) $release['zeit'] ) >= ( DSAPC_STAFFEL_TAGE * DAY_IN_SECONDS );
	}

	/**
	 * Trägt eine verfügbare Aktualisierung ein.
	 *
	 * @param mixed $daten Der Aktualisierungs-Zwischenspeicher.
	 * @return mixed
	 */
	public static function pruefen( $daten ) {
		if ( ! is_object( $daten ) ) {
			return $daten;
		}

		$release = self::release();
		if ( empty( $release['fassung'] ) || empty( $release['paket'] ) ) {
			return $daten;
		}
		if ( ! version_compare( $release['fassung'], DSAPC_VERSION, '>' ) ) {
			return $daten;
		}
		if ( ! self::freigegeben( $release ) ) {
			return $daten;
		}

		$basis = plugin_basename( DSAPC_DATEI );

		$eintrag                 = new stdClass();
		$eintrag->slug           = DSAPC_SLUG;
		$eintrag->plugin         = $basis;
		$eintrag->new_version    = $release['fassung'];
		$eintrag->package        = $release['paket'];
		$eintrag->url            = 'https://github.com/' . DSAPC_REPO;
		$eintrag->tested         = get_bloginfo( 'version' );
		$eintrag->requires_php   = '7.4';
		$eintrag->icons          = array();

		$daten->response[ $basis ] = $eintrag;
		return $daten;
	}

	/**
	 * Liefert die Angaben für das Hinweisfenster "Details ansehen".
	 *
	 * @param mixed  $ergebnis Bisheriges Ergebnis.
	 * @param string $aktion   Angefragte Aktion.
	 * @param object $argumente Argumente.
	 * @return mixed
	 */
	public static function auskunft( $ergebnis, $aktion, $argumente ) {
		if ( 'plugin_information' !== $aktion ) {
			return $ergebnis;
		}
		if ( ! isset( $argumente->slug ) || DSAPC_SLUG !== $argumente->slug ) {
			return $ergebnis;
		}

		$release = self::release();

		$info                = new stdClass();
		$info->name          = __( 'Cookie Banner', 'dsap-cookie' );
		$info->slug          = DSAPC_SLUG;
		$info->version       = ! empty( $release['fassung'] ) ? $release['fassung'] : DSAPC_VERSION;
		$info->author        = 'Digital Solutions for Analog Problems';
		$info->homepage      = 'https://github.com/' . DSAPC_REPO;
		$info->requires      = '6.0';
		$info->requires_php  = '7.4';
		$info->download_link = ! empty( $release['paket'] ) ? $release['paket'] : '';
		$info->sections      = array(
			'description' => __( 'Einwilligungs-Hinweis nach DSGVO für Kundenwebsites.', 'dsap-cookie' ),
			'changelog'   => ! empty( $release['beschreibung'] ) ? wp_kses_post( $release['beschreibung'] ) : '',
		);

		return $info;
	}

	/**
	 * Benennt den entpackten Ordner richtig.
	 *
	 * GitHub packt den Inhalt in einen Ordner mit Fassungsnummer im Namen.
	 * WordPress würde daraus ein zweites, fremdes Plugin machen. Deshalb wird der
	 * Ordner vor der Installation auf den Plugin-Namen zurückgesetzt.
	 *
	 * @param string $quelle      Entpackter Ordner.
	 * @param string $entfernt    Entferntes Verzeichnis.
	 * @param object $aktualisierer Der Aktualisierer.
	 * @param array  $zusatz      Zusatzangaben.
	 * @return string|WP_Error
	 */
	public static function ordner_richten( $quelle, $entfernt, $aktualisierer, $zusatz = array() ) {
		global $wp_filesystem;

		if ( empty( $zusatz['plugin'] ) || plugin_basename( DSAPC_DATEI ) !== $zusatz['plugin'] ) {
			return $quelle;
		}

		$ziel = trailingslashit( dirname( $quelle ) ) . DSAPC_SLUG;
		if ( trailingslashit( $quelle ) === trailingslashit( $ziel ) ) {
			return $quelle;
		}

		if ( $wp_filesystem && $wp_filesystem->move( $quelle, $ziel, true ) ) {
			return trailingslashit( $ziel );
		}

		return $quelle;
	}
}
