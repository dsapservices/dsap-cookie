<?php
/**
 * Dienste-Verzeichnis.
 *
 * Eine Quelle für alles: Aus dieser Liste entstehen die Service-Gruppen, die
 * Dienst-Kacheln, die Provider-Tabelle und die Sperren für eingebettete Inhalte.
 * Pflichtangaben je Dienst nach Hausstandard: Name, Anbieter mit vollständiger
 * Firmierung und Sitz, Zweck, verarbeitete Daten, Cookies mit Laufzeit, Link zur
 * Datenschutzerklärung und Drittland-Hinweis, wo zutreffend.
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hält den Katalog aller bekannten Dienste.
 */
class DSAPC_Dienste {

	/**
	 * Die vier festen Gruppen. Immer alle vier, auch wenn eine leer bleibt.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function gruppen() {
		return array(
			'essenziell' => array(
				'name'         => __( 'Essenziell', 'dsap-cookie' ),
				'beschreibung' => __( 'Diese Dienste sind für den Betrieb der Website nötig. Ohne sie funktioniert die Seite nicht. Sie lassen sich deshalb nicht abwählen.', 'dsap-cookie' ),
				'gesperrt'     => true,
			),
			'statistik'  => array(
				'name'         => __( 'Statistik', 'dsap-cookie' ),
				'beschreibung' => __( 'Diese Dienste zählen Besuche und Seitenaufrufe, damit wir sehen, welche Inhalte gefragt sind.', 'dsap-cookie' ),
				'gesperrt'     => false,
			),
			'marketing'  => array(
				'name'         => __( 'Marketing', 'dsap-cookie' ),
				'beschreibung' => __( 'Diese Dienste messen den Erfolg von Werbung und können Ihnen passende Anzeigen ausspielen.', 'dsap-cookie' ),
				'gesperrt'     => false,
			),
			'medien'     => array(
				'name'         => __( 'Externe Medien', 'dsap-cookie' ),
				'beschreibung' => __( 'Diese Dienste zeigen Inhalte anderer Anbieter an, etwa Videos oder Karten.', 'dsap-cookie' ),
				'gesperrt'     => false,
			),
		);
	}

	/**
	 * Katalog aller Dienste, die das Plugin kennt.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function katalog() {
		$katalog = array(

			'einwilligung' => array(
				'gruppe'       => 'essenziell',
				'name'         => __( 'Datenschutz-Präferenz', 'dsap-cookie' ),
				'anbieter'     => __( 'Betreiber dieser Website', 'dsap-cookie' ),
				'anschrift'    => '',
				'zweck'        => __( 'Speichert Ihre Entscheidung zu dieser Abfrage, damit wir Sie nicht bei jedem Aufruf erneut fragen.', 'dsap-cookie' ),
				'daten'        => __( 'Ihre Auswahl, der Zeitpunkt, die Fassung der Dienstliste und eine Zufallskennung ohne Personenbezug.', 'dsap-cookie' ),
				'cookies'      => __( 'Lokaler Browserspeicher, 182 Tage', 'dsap-cookie' ),
				'datenschutz'  => '',
				'drittland'    => '',
				'immer_aktiv'  => true,
			),

			'wordpress' => array(
				'gruppe'       => 'essenziell',
				'name'         => __( 'WordPress', 'dsap-cookie' ),
				'anbieter'     => __( 'Betreiber dieser Website', 'dsap-cookie' ),
				'anschrift'    => '',
				'zweck'        => __( 'Betreibt diese Website, verwaltet Sitzungen und schützt Formulare vor Missbrauch.', 'dsap-cookie' ),
				'daten'        => __( 'IP-Adresse, Browserkennung, bei Anmeldung zusätzlich Benutzerkennung.', 'dsap-cookie' ),
				'cookies'      => 'wordpress_test_cookie, wp-settings-*, PHPSESSID',
				'datenschutz'  => '',
				'drittland'    => '',
				'immer_aktiv'  => true,
			),

			'cloudflare' => array(
				'gruppe'      => 'essenziell',
				'name'        => 'Cloudflare',
				'anbieter'    => 'Cloudflare, Inc.',
				'anschrift'   => '101 Townsend St., San Francisco, CA 94107, USA',
				'zweck'       => __( 'Liefert die Website aus und wehrt Angriffe ab.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, aufgerufene Adresse.', 'dsap-cookie' ),
				'cookies'     => '__cf_bm (30 Minuten), cf_clearance (1 Jahr)',
				'datenschutz' => 'https://www.cloudflare.com/privacypolicy/',
				'drittland'   => 'dpf',
			),

			'google-analytics' => array(
				'gruppe'      => 'statistik',
				'name'        => 'Google Analytics',
				'anbieter'    => 'Google Ireland Limited',
				'anschrift'   => 'Gordon House, Barrow Street, Dublin 4, Irland',
				'zweck'       => __( 'Zählt Besuche und Seitenaufrufe, damit wir sehen, welche Inhalte gefragt sind.', 'dsap-cookie' ),
				'daten'       => __( 'Gekürzte IP-Adresse, Gerät und Browser, aufgerufene Seiten, Verweildauer, ungefährer Standort.', 'dsap-cookie' ),
				'cookies'     => '_ga (2 Jahre), _ga_<MESS-ID> (2 Jahre)',
				'datenschutz' => 'https://policies.google.com/privacy',
				'drittland'   => 'dpf',
				'consent'     => array( 'analytics_storage' ),
				'hosts'       => array( 'google-analytics.com', 'googletagmanager.com' ),
				'muster'      => array( 'gtag(', 'dataLayer.push', 'GoogleAnalyticsObject' ),
			),

			'google-ads' => array(
				'gruppe'      => 'marketing',
				'name'        => 'Google Ads',
				'anbieter'    => 'Google Ireland Limited',
				'anschrift'   => 'Gordon House, Barrow Street, Dublin 4, Irland',
				'zweck'       => __( 'Misst, ob eine Anzeige zu einer Anfrage geführt hat, und spielt passende Werbung aus.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, besuchte Seiten, Klick auf eine Anzeige.', 'dsap-cookie' ),
				'cookies'     => '_gcl_au (90 Tage), IDE (1 Jahr)',
				'datenschutz' => 'https://policies.google.com/privacy',
				'drittland'   => 'dpf',
				'consent'     => array( 'ad_storage', 'ad_user_data', 'ad_personalization' ),
				'hosts'       => array( 'googleadservices.com', 'doubleclick.net' ),
			),

			'jetpack-stats' => array(
				'gruppe'      => 'statistik',
				'name'        => __( 'Jetpack Statistik', 'dsap-cookie' ),
				'anbieter'    => 'Aut O’Mattic A8C Ireland Ltd.',
				'anschrift'   => 'Grand Canal Dock, 25 Herbert Pl, Dublin, D02 AY86, Irland',
				'zweck'       => __( 'Zählt Besuche und Seitenaufrufe für die Statistik im WordPress-Backend.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, aufgerufene Seiten, Verweisquelle.', 'dsap-cookie' ),
				'cookies'     => __( 'Zählpixel ohne eigenes Cookie', 'dsap-cookie' ),
				'datenschutz' => 'https://automattic.com/privacy/',
				'drittland'   => 'dpf',
				'hosts'       => array( 'stats.wp.com', 'pixel.wp.com' ),
			),

			'cdn-skripte' => array(
				'gruppe'      => 'medien',
				'name'        => __( 'Externe Skript-Ablagen (CDN)', 'dsap-cookie' ),
				'anbieter'    => __( 'Cloudflare, jsDelivr, unpkg und ähnliche', 'dsap-cookie' ),
				'anschrift'   => '101 Townsend St., San Francisco, CA 94107, USA',
				'zweck'       => __( 'Lädt Programmbausteine und Schriften von einem fremden Server statt von dieser Website.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, aufgerufene Adresse.', 'dsap-cookie' ),
				'cookies'     => __( 'in der Regel keine', 'dsap-cookie' ),
				'datenschutz' => 'https://www.cloudflare.com/privacypolicy/',
				'drittland'   => 'dpf',
				'hinweis'     => __( 'Besser: die Dateien lokal einbinden, dann entfällt dieser Dienst. Gesperrt kann es sein, dass einzelne Funktionen der Seite nicht laufen.', 'dsap-cookie' ),
				'hosts'       => array( 'cdnjs.cloudflare.com', 'cdn.jsdelivr.net', 'unpkg.com', 'ajax.googleapis.com', 'use.fontawesome.com', 'cdn.rawgit.com', 'stackpath.bootstrapcdn.com', 'maxcdn.bootstrapcdn.com' ),
			),

			'gravatar' => array(
				'gruppe'      => 'medien',
				'name'        => 'Gravatar',
				'anbieter'    => 'Aut O’Mattic A8C Ireland Ltd.',
				'anschrift'   => 'Grand Canal Dock, 25 Herbert Pl, Dublin, D02 AY86, Irland',
				'zweck'       => __( 'Zeigt Profilbilder zu Kommentaren an.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, verschlüsselte E-Mail-Adresse.', 'dsap-cookie' ),
				'cookies'     => __( 'in der Regel keine', 'dsap-cookie' ),
				'datenschutz' => 'https://automattic.com/privacy/',
				'drittland'   => 'dpf',
				'hosts'       => array( 'gravatar.com', 'secure.gravatar.com' ),
			),

			'meta-pixel' => array(
				'gruppe'      => 'marketing',
				'name'        => __( 'Meta-Pixel', 'dsap-cookie' ),
				'anbieter'    => 'Meta Platforms Ireland Limited',
				'anschrift'   => 'Merrion Road, Dublin 4, D04 X2K5, Irland',
				'zweck'       => __( 'Misst den Erfolg von Werbung auf Facebook und Instagram.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, besuchte Seiten, Facebook-Kennung falls angemeldet.', 'dsap-cookie' ),
				'cookies'     => '_fbp (90 Tage), fr (90 Tage)',
				'datenschutz' => 'https://www.facebook.com/privacy/policy/',
				'drittland'   => 'dpf',
				'hosts'       => array( 'connect.facebook.net', 'facebook.com/tr' ),
				'muster'      => array( 'fbq(', '_fbq', 'facebook.net/en_US/fbevents' ),
			),

			'youtube' => array(
				'gruppe'      => 'medien',
				'name'        => 'YouTube',
				'anbieter'    => 'Google Ireland Limited',
				'anschrift'   => 'Gordon House, Barrow Street, Dublin 4, Irland',
				'zweck'       => __( 'Zeigt eingebettete Videos an.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, angesehenes Video, Google-Kennung falls angemeldet.', 'dsap-cookie' ),
				'cookies'     => 'VISITOR_INFO1_LIVE (180 Tage), YSC (Sitzung)',
				'datenschutz' => 'https://policies.google.com/privacy',
				'drittland'   => 'dpf',
				'hosts'       => array( 'youtube.com', 'www.youtube.com', 'youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com' ),
			),

			'vimeo' => array(
				'gruppe'      => 'medien',
				'name'        => 'Vimeo',
				'anbieter'    => 'Vimeo.com, Inc.',
				'anschrift'   => '330 West 34th Street, 5th Floor, New York, NY 10001, USA',
				'zweck'       => __( 'Zeigt eingebettete Videos an.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, angesehenes Video.', 'dsap-cookie' ),
				'cookies'     => 'vuid (2 Jahre)',
				'datenschutz' => 'https://vimeo.com/privacy',
				'drittland'   => 'art49',
				'hosts'       => array( 'vimeo.com', 'player.vimeo.com' ),
			),

			'google-maps' => array(
				'gruppe'      => 'medien',
				'name'        => 'Google Maps',
				'anbieter'    => 'Google Ireland Limited',
				'anschrift'   => 'Gordon House, Barrow Street, Dublin 4, Irland',
				'zweck'       => __( 'Zeigt eine Karte mit unserem Standort an.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, Standortdaten.', 'dsap-cookie' ),
				'cookies'     => 'NID (6 Monate)',
				'datenschutz' => 'https://policies.google.com/privacy',
				'drittland'   => 'dpf',
				'hosts'       => array( 'google.com/maps', 'maps.google.com', 'maps.googleapis.com' ),
			),

			'google-fonts' => array(
				'gruppe'      => 'medien',
				'name'        => __( 'Google Fonts', 'dsap-cookie' ),
				'anbieter'    => 'Google Ireland Limited',
				'anschrift'   => 'Gordon House, Barrow Street, Dublin 4, Irland',
				'zweck'       => __( 'Lädt Schriftarten von einem Google-Server.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung.', 'dsap-cookie' ),
				'cookies'     => __( 'keine', 'dsap-cookie' ),
				'datenschutz' => 'https://policies.google.com/privacy',
				'drittland'   => 'dpf',
				'hinweis'     => __( 'Besser: Schriften lokal einbinden, dann entfällt dieser Dienst.', 'dsap-cookie' ),
				'hosts'       => array( 'fonts.googleapis.com', 'fonts.gstatic.com' ),
			),

			'recaptcha' => array(
				'gruppe'      => 'essenziell',
				'name'        => 'Google reCAPTCHA',
				'anbieter'    => 'Google Ireland Limited',
				'anschrift'   => 'Gordon House, Barrow Street, Dublin 4, Irland',
				'zweck'       => __( 'Unterscheidet menschliche Eingaben von automatisierten Zugriffen in Formularen.', 'dsap-cookie' ),
				'daten'       => __( 'IP-Adresse, Browserkennung, Mausbewegungen, Verweildauer.', 'dsap-cookie' ),
				'cookies'     => '_GRECAPTCHA (6 Monate)',
				'datenschutz' => 'https://policies.google.com/privacy',
				'drittland'   => 'dpf',
				'hinweis'     => __( 'Besser: eigene Rechenaufgabe im Formular, dann entfällt dieser Dienst.', 'dsap-cookie' ),
				'hosts'       => array( 'google.com/recaptcha', 'gstatic.com/recaptcha' ),
			),
		);

		// Eigene Dienste aus den Einstellungen, fuer alles, was der Katalog
		// nicht kennt. Eine Zeile je Dienst: host | Name | gruppe | Anbieter
		foreach ( self::eigene() as $id => $dienst ) {
			$katalog[ $id ] = $dienst;
		}

		/**
		 * Erlaubt es, kundenspezifische Dienste im Code zu ergänzen.
		 *
		 * @param array $katalog Der Dienste-Katalog.
		 */
		return apply_filters( 'dsapc_dienste', $katalog );
	}

	/**
	 * Selbst eingetragene Dienste.
	 *
	 * Damit laesst sich jeder Dienst ergaenzen, den der Katalog nicht kennt,
	 * ohne dass das Plugin geaendert werden muss.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function eigene() {
		$roh   = (string) DSAPC_Einstellungen::holen( 'eigene_dienste', '' );
		$aus   = array();
		$gruppen = array_keys( self::gruppen() );

		foreach ( preg_split( '/\r\n|\r|\n/', $roh ) as $zeile ) {
			$zeile = trim( $zeile );
			if ( '' === $zeile || 0 === strpos( $zeile, '#' ) ) {
				continue;
			}
			$teile = array_map( 'trim', explode( '|', $zeile ) );

			// Im ersten Feld duerfen mehrere Hosts stehen, durch Komma getrennt.
			$hosts = array();
			foreach ( explode( ',', $teile[0] ) as $h ) {
				$h = strtolower( trim( $h ) );
				if ( '' !== $h ) {
					$hosts[] = $h;
				}
			}
			if ( empty( $hosts ) ) {
				continue;
			}
			$host   = $hosts[0];
			$name   = isset( $teile[1] ) && '' !== $teile[1] ? $teile[1] : $host;
			$gruppe = isset( $teile[2] ) && in_array( $teile[2], $gruppen, true ) ? $teile[2] : 'medien';
			$anbiet = isset( $teile[3] ) && '' !== $teile[3] ? $teile[3] : $name;

			$id = 'eigen-' . sanitize_key( str_replace( '.', '-', $host ) );

			$aus[ $id ] = array(
				'gruppe'      => $gruppe,
				'name'        => $name,
				'anbieter'    => $anbiet,
				'anschrift'   => '',
				'zweck'       => __( 'Vom Betreiber dieser Website eingetragener Dienst.', 'dsap-cookie' ),
				'daten'       => __( 'Mindestens die IP-Adresse und die Browserkennung.', 'dsap-cookie' ),
				'cookies'     => __( 'siehe Datenschutzerklärung des Anbieters', 'dsap-cookie' ),
				'datenschutz' => '',
				'drittland'   => '',
				'hosts'       => $hosts,
			);
		}
		return $aus;
	}

	/**
	 * Nur die Dienste, die auf dieser Website eingeschaltet sind.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function aktive() {
		$ein    = DSAPC_Einstellungen::holen( 'dienste', array( 'einwilligung', 'wordpress' ) );
		$aktive = array();
		foreach ( self::katalog() as $id => $dienst ) {
			if ( ! empty( $dienst['immer_aktiv'] ) || in_array( $id, (array) $ein, true ) ) {
				$aktive[ $id ] = $dienst;
			}
		}
		return $aktive;
	}

	/**
	 * Dienste einer Gruppe.
	 *
	 * @param string $gruppe Gruppen-Kennung.
	 * @return array<string,array<string,mixed>>
	 */
	public static function nach_gruppe( $gruppe ) {
		return array_filter(
			self::aktive(),
			static function ( $d ) use ( $gruppe ) {
				return $d['gruppe'] === $gruppe;
			}
		);
	}

	/**
	 * Fassungsnummer der Dienstliste. Ändert sie sich, wird erneut gefragt.
	 *
	 * Wichtig: Kommt ein Dienst dazu oder fällt einer weg, muss erneut gefragt
	 * werden, sonst gilt eine alte Einwilligung für eine neue Liste. Die Nummer
	 * entsteht deshalb aus der Liste selbst und nicht von Hand.
	 *
	 * @return string
	 */
	public static function fassung() {
		$ids = array_keys( self::aktive() );
		sort( $ids );
		return substr( md5( implode( ',', $ids ) ), 0, 8 );
	}

	/**
	 * Sieht die eigene Startseite nach fremden Servern durch.
	 *
	 * Deckt den haeufigsten und gefaehrlichsten Fehler auf: Der Hinweis steht da,
	 * fragt um Erlaubnis, haelt aber nichts zurueck, weil der betreffende Dienst
	 * nicht angekreuzt ist. Am 11.12.2026 lud auf makler-viechtach.de der Google
	 * Tag ungebremst, obwohl der Hinweis aktiv war.
	 *
	 * @return array<string,mixed> gefunden, gedeckt, ungedeckt, fehler
	 */
	public static function scan() {
		$seiten = self::seiten_fuer_scan();
		$eigener = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		$fremde   = array(); // host => array( seiten )
		$geprueft = array();
		$fehler   = array();

		foreach ( $seiten as $titel => $adresse ) {
			$antwort = wp_remote_get(
				add_query_arg( 'dsapc_scan', time(), $adresse ),
				array(
					'timeout'   => 20,
					'sslverify' => false,
					'headers'   => array( 'User-Agent' => 'Mozilla/5.0 (compatible; CookieBannerScan/1.0)' ),
				)
			);
			if ( is_wp_error( $antwort ) ) {
				$fehler[] = $titel . ': ' . $antwort->get_error_message();
				continue;
			}
			$html = (string) wp_remote_retrieve_body( $antwort );
			if ( '' === $html ) {
				continue;
			}
			$geprueft[ $titel ] = $adresse;

			foreach ( self::hosts_aus_html( $html, $eigener ) as $host ) {
				if ( ! isset( $fremde[ $host ] ) ) {
					$fremde[ $host ] = array();
				}
				if ( ! in_array( $titel, $fremde[ $host ], true ) ) {
					$fremde[ $host ][] = $titel;
				}
			}
		}

		if ( empty( $geprueft ) ) {
			return array( 'fehler' => __( 'Keine Seite konnte geladen werden.', 'dsap-cookie' ) . ' ' . implode( ' | ', $fehler ) );
		}

		$aktive  = self::aktive();
		$gedeckt = array();
		$offen   = array();

		foreach ( $fremde as $host => $wo ) {
			$passt = self::dienst_fuer_host( $host );
			if ( '' !== $passt && isset( $aktive[ $passt ] ) ) {
				$gedeckt[ $host ] = array( 'dienst' => $aktive[ $passt ]['name'], 'wo' => $wo );
			} else {
				$offen[ $host ] = array( 'dienst' => $passt, 'wo' => $wo );
			}
		}

		return array(
			'geprueft'  => $geprueft,
			'gefunden'  => array_keys( $fremde ),
			'gedeckt'   => $gedeckt,
			'ungedeckt' => $offen,
			'fehler'    => $fehler ? implode( ' | ', $fehler ) : '',
		);
	}

	/**
	 * Welche Seiten der Scan ansieht.
	 *
	 * Die Startseite allein genuegt nicht. Kontaktformulare, Karten und
	 * Bewertungen stehen fast immer auf Unterseiten (Simone, 11.12.2026).
	 * Deshalb Startseite plus alle Seiten im Menue plus die ueblichen
	 * Verdaechtigen, dazu der neueste Beitrag.
	 *
	 * @return array<string,string> Titel => Adresse
	 */
	private static function seiten_fuer_scan() {
		$liste = array( __( 'Startseite', 'dsap-cookie' ) => home_url( '/' ) );

		// Alles aus den Menues, dort steht, was Besucher wirklich aufrufen.
		foreach ( (array) get_nav_menu_locations() as $menue_id ) {
			foreach ( (array) wp_get_nav_menu_items( $menue_id ) as $punkt ) {
				if ( empty( $punkt->url ) || count( $liste ) >= 25 ) {
					continue;
				}
				if ( false === strpos( $punkt->url, home_url() ) ) {
					continue; // externer Link
				}
				$liste[ $punkt->title ] = $punkt->url;
			}
		}

		// Seiten, die erfahrungsgemaess Formulare, Karten oder Bewertungen haben.
		foreach ( array( 'kontakt', 'contact', 'impressum', 'datenschutz', 'anfahrt', 'standort', 'ueber-uns', 'team' ) as $slug ) {
			if ( count( $liste ) >= 25 ) {
				break;
			}
			$seite = get_page_by_path( $slug );
			if ( $seite ) {
				$liste[ get_the_title( $seite ) ] = (string) get_permalink( $seite );
			}
		}

		// Ein Beitrag, wegen eingebetteter Videos im Blog.
		$beitraege = get_posts( array( 'numberposts' => 1, 'post_status' => 'publish' ) );
		if ( $beitraege ) {
			$liste[ __( 'Neuester Beitrag', 'dsap-cookie' ) ] = (string) get_permalink( $beitraege[0] );
		}

		return array_slice( $liste, 0, 25, true );
	}

	/**
	 * Holt nur Adressen, die wirklich geladen werden.
	 *
	 * ⛔ Nicht einfach jede Adresse im Quelltext nehmen. Am 11.12.2026 meldete
	 * der Scan auf makler-viechtach.de den Server `server.cpprotect1.de` als
	 * fremden Dienst. Das war der interne Name desselben Hosters, der nur als
	 * Text in den strukturierten Daten von Rank Math stand und nie geladen wird.
	 *
	 * @param string $html    Quelltext.
	 * @param string $eigener Eigener Hostname.
	 * @return string[]
	 */
	private static function hosts_aus_html( $html, $eigener ) {
		$gefunden = array();

		// Nur Tags, die tatsaechlich etwas nachladen.
		preg_match_all(
			'#<(?:script|iframe|img|link|source|video|audio|embed)\b[^>]*?\s(?:src|href|data-src)\s*=\s*["\']https?://([^/"\']+)([^"\']*)#i',
			$html,
			$treffer,
			PREG_SET_ORDER
		);

		foreach ( $treffer as $t ) {
			$host = strtolower( $t[1] );
			$pfad = isset( $t[2] ) ? $t[2] : '';

			if ( '' === $host || $host === $eigener ) {
				continue;
			}
			// Gleiche Seite unter anderem Namen, etwa der interne Hostername des Hosters.
			if ( false !== strpos( $host, $eigener ) || false !== strpos( $eigener, $host ) ) {
				continue;
			}
			if ( false !== strpos( $pfad, '/wp-content/' ) || false !== strpos( $pfad, '/wp-includes/' ) ) {
				continue;
			}
			// Reine Angaben ohne Datenabruf.
			if ( in_array( $host, array( 'gmpg.org', 'www.w3.org', 'schema.org', 'purl.org', 'ogp.me' ), true ) ) {
				continue;
			}
			if ( in_array( $host, self::ignorierte_hosts(), true ) ) {
				continue;
			}
			$gefunden[] = $host;
		}

		return array_values( array_unique( $gefunden ) );
	}

	/**
	 * Hosts, die der Betreiber als unbedenklich eingetragen hat.
	 *
	 * @return string[]
	 */
	public static function ignorierte_hosts() {
		$roh = (string) DSAPC_Einstellungen::holen( 'ignorierte_hosts', '' );
		$aus = array();
		foreach ( preg_split( '/[\s,]+/', $roh ) as $h ) {
			$h = strtolower( trim( $h ) );
			if ( '' !== $h ) {
				$aus[] = $h;
			}
		}
		return $aus;
	}

	/**
	 * Welcher Dienst gehoert zu diesem Hostnamen.
	 *
	 * @param string $host Hostname.
	 * @return string Dienst-Kennung oder leer.
	 */
	public static function dienst_fuer_host( $host ) {
		foreach ( self::katalog() as $id => $dienst ) {
			foreach ( (array) ( isset( $dienst['hosts'] ) ? $dienst['hosts'] : array() ) as $muster ) {
				$nur_host = (string) preg_replace( '#/.*$#', '', $muster );
				if ( '' !== $nur_host && false !== stripos( $host, $nur_host ) ) {
					return $id;
				}
			}
		}
		return '';
	}

	/**
	 * Leitet aus einem Hostnamen einen lesbaren Namen ab.
	 *
	 * widgets.regiondo.net -> Regiondo
	 * www.beispiel-firma.de -> Beispiel Firma
	 *
	 * @param string $host Hostname.
	 * @return string
	 */
	public static function name_aus_host( $host ) {
		$teile = explode( '.', strtolower( (string) $host ) );
		// Endung und gaengige Unterbereiche wegwerfen.
		$weg = array( 'www', 'cdn', 'static', 'assets', 'widgets', 'widget', 'js', 'api', 'img', 'media', 'app', 'secure' );
		$teile = array_values( array_filter( $teile, static function ( $t ) use ( $weg ) {
			return ! in_array( $t, $weg, true );
		} ) );
		if ( count( $teile ) > 1 ) {
			array_pop( $teile ); // Endung, etwa de oder net
		}
		$kern = end( $teile );
		if ( ! $kern ) {
			return (string) $host;
		}
		return ucwords( str_replace( array( '-', '_' ), ' ', $kern ) );
	}

	/**
	 * Traegt unbekannte Server selbst als eigene Dienste ein.
	 *
	 * ⛔ Simone, 11.12.2026: "Wenn wir ohnehin schon einen Scan machen, bei dem
	 * die Dienste ausfindig gemacht werden, wieso muss ich dann manuell etwas
	 * nachtragen?" Zu Recht. Der Scan weiss den Hostnamen, also traegt er ihn
	 * auch ein, statt eine Textzeile zum Abtippen vorzuschlagen.
	 *
	 * Hosts derselben Firma werden zu einem Dienst zusammengefasst, etwa
	 * widgets.regiondo.net und www.regiondo.de zu "Regiondo".
	 * Gruppe ist "Externe Medien", weil ueber den Zweck nichts bekannt ist.
	 * Name, Gruppe und Anbieter lassen sich danach jederzeit anpassen.
	 *
	 * @param array $hosts Unbekannte Hostnamen.
	 * @return string[] Namen der neu eingetragenen Dienste.
	 */
	public static function unbekannte_eintragen( $hosts ) {
		$hosts = array_values( array_unique( array_filter( (array) $hosts ) ) );
		if ( empty( $hosts ) ) {
			return array();
		}

		$vorhanden = DSAPC_Einstellungen::holen( 'eigene_dienste', '' );
		$schon     = array();
		foreach ( self::eigene() as $dienst ) {
			foreach ( (array) $dienst['hosts'] as $h ) {
				$schon[] = strtolower( $h );
			}
		}

		// Nach abgeleitetem Namen buendeln, damit aus zwei Hosts ein Dienst wird.
		$buendel = array();
		foreach ( $hosts as $host ) {
			$host = strtolower( $host );
			if ( in_array( $host, $schon, true ) ) {
				continue;
			}
			$name = self::name_aus_host( $host );
			if ( ! isset( $buendel[ $name ] ) ) {
				$buendel[ $name ] = array();
			}
			$buendel[ $name ][] = $host;
		}

		if ( empty( $buendel ) ) {
			return array();
		}

		$zeilen = array();
		foreach ( $buendel as $name => $liste ) {
			$zeilen[] = implode( ', ', $liste ) . ' | ' . $name . ' | medien';
		}

		$neu = trim( $vorhanden . "\n" . implode( "\n", $zeilen ) );

		$alle                   = wp_parse_args( (array) get_option( DSAPC_Einstellungen::OPTION, array() ), DSAPC_Einstellungen::standard() );
		$alle['eigene_dienste'] = $neu;
		update_option( DSAPC_Einstellungen::OPTION, $alle );

		return array_keys( $buendel );
	}

	/**
	 * Kreuzt alle Dienste an, die der Scan gefunden hat.
	 *
	 * Simone muss nicht auswendig wissen, was auf einer Website eingebunden ist.
	 * Der Scan weiss es, also setzt er die Haken auch selbst.
	 *
	 * @param array $scan Ergebnis von scan().
	 * @return string[] Namen der neu angekreuzten Dienste.
	 */
	public static function uebernehmen( $scan ) {
		if ( ! empty( $scan['fehler'] ) && empty( $scan['gefunden'] ) ) {
			return array();
		}
		$alle = wp_parse_args( (array) get_option( DSAPC_Einstellungen::OPTION, array() ), DSAPC_Einstellungen::standard() );
		$ein  = (array) $alle['dienste'];
		$neu  = array();

		foreach ( (array) $scan['gefunden'] as $host ) {
			$id = self::dienst_fuer_host( $host );
			if ( '' !== $id && ! in_array( $id, $ein, true ) ) {
				$ein[]        = $id;
				$katalog      = self::katalog();
				$neu[]        = $katalog[ $id ]['name'];
			}
		}

		if ( $neu ) {
			$alle['dienste'] = array_values( array_unique( $ein ) );
			update_option( DSAPC_Einstellungen::OPTION, $alle );
		}
		return $neu;
	}

	/**
	 * Ein Absatz zur Verarbeitung ausserhalb der EU, passend zu den Diensten,
	 * die auf dieser Website tatsaechlich eingeschaltet sind.
	 *
	 * ⛔ Nicht pauschal Art. 49 behaupten. Google und Cloudflare sind nach dem
	 * EU-US Data Privacy Framework zertifiziert, dafuer gilt der
	 * Angemessenheitsbeschluss nach Art. 45. Art. 49 gilt nur fuer Anbieter
	 * ohne Angemessenheitsbeschluss. Steht so im Hausstandard
	 * (Skill cookie-hinweis-eigenbau, Abschnitt 6, Punkt 10).
	 *
	 * @return string
	 */
	public static function drittland_absatz() {
		$arten = array();
		foreach ( self::aktive() as $dienst ) {
			if ( ! empty( $dienst['drittland'] ) ) {
				$arten[ $dienst['drittland'] ] = true;
			}
		}

		if ( isset( $arten['art49'] ) ) {
			return __( 'Einige Dienste verarbeiten personenbezogene Daten außerhalb der Europäischen Union, unter anderem in den USA. Für einen Teil dieser Anbieter liegt kein Angemessenheitsbeschluss der EU-Kommission vor. Mit Ihrer Einwilligung willigen Sie zugleich in diese Übermittlung nach Art. 49 Abs. 1 lit. a DSGVO ein und nehmen in Kauf, dass dort Behörden auf die Daten zugreifen können, ohne dass dagegen wirksam vorgegangen werden kann.', 'dsap-cookie' );
		}

		if ( isset( $arten['dpf'] ) ) {
			return __( 'Einige Dienste verarbeiten personenbezogene Daten in den USA. Die betreffenden Anbieter sind nach dem EU-US Data Privacy Framework zertifiziert, für das ein Angemessenheitsbeschluss der EU-Kommission nach Art. 45 DSGVO vorliegt. Welche Dienste das betrifft, sehen Sie unter den Datenschutz-Präferenzen.', 'dsap-cookie' );
		}

		return __( 'Einige Dienste verarbeiten personenbezogene Daten außerhalb der Europäischen Union. Welche Dienste das betrifft, sehen Sie unter den Datenschutz-Präferenzen.', 'dsap-cookie' );
	}

	/**
	 * Text für den Drittland-Hinweis.
	 *
	 * @param string $art Kennung der Art.
	 * @return string
	 */
	public static function drittland_text( $art ) {
		if ( 'dpf' === $art ) {
			return __( 'Daten können in die USA übermittelt werden. Der Anbieter ist nach dem EU-US Data Privacy Framework zertifiziert, für das ein Angemessenheitsbeschluss der EU-Kommission nach Art. 45 DSGVO vorliegt.', 'dsap-cookie' );
		}
		if ( 'art49' === $art ) {
			return __( 'Daten können in ein Land außerhalb der EU übermittelt werden, für das kein Angemessenheitsbeschluss vorliegt. Mit Ihrer Einwilligung willigen Sie zugleich in diese Übermittlung nach Art. 49 Abs. 1 lit. a DSGVO ein. Es besteht das Risiko, dass Behörden dort auf die Daten zugreifen, ohne dass dagegen wirksam vorgegangen werden kann.', 'dsap-cookie' );
		}
		return '';
	}
}
