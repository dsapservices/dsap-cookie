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

		/**
		 * Erlaubt es, kundenspezifische Dienste zu ergänzen.
		 *
		 * @param array $katalog Der Dienste-Katalog.
		 */
		return apply_filters( 'dsapc_dienste', $katalog );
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
		$antwort = wp_remote_get(
			add_query_arg( 'dsapc_scan', time(), home_url( '/' ) ),
			array(
				'timeout'   => 20,
				'sslverify' => false,
				'headers'   => array( 'User-Agent' => 'Mozilla/5.0 (compatible; CookieBannerScan/1.0)' ),
			)
		);

		if ( is_wp_error( $antwort ) ) {
			return array( 'fehler' => $antwort->get_error_message() );
		}

		$html = (string) wp_remote_retrieve_body( $antwort );
		if ( '' === $html ) {
			return array( 'fehler' => __( 'Die Startseite lieferte keinen Inhalt.', 'dsap-cookie' ) );
		}

		// Alle fremden Adressen aus src und href einsammeln.
		$eigener = wp_parse_url( home_url(), PHP_URL_HOST );
		preg_match_all( '#(?:src|href)\s*=\s*["\']https?://([^/"\']+)#i', $html, $treffer );

		$fremde = array();
		foreach ( array_unique( $treffer[1] ) as $host ) {
			$host = strtolower( $host );
			if ( $host === $eigener || false !== strpos( $host, $eigener ) ) {
				continue;
			}
			// Reine Angaben ohne Datenabruf ueberspringen.
			if ( in_array( $host, array( 'gmpg.org', 'www.w3.org', 'schema.org' ), true ) ) {
				continue;
			}
			$fremde[] = $host;
		}

		$aktive   = self::aktive();
		$gedeckt  = array();
		$offen    = array();

		foreach ( $fremde as $host ) {
			$passt = '';
			foreach ( self::katalog() as $id => $dienst ) {
				foreach ( (array) ( isset( $dienst['hosts'] ) ? $dienst['hosts'] : array() ) as $muster ) {
					if ( false !== stripos( $host, (string) preg_replace( '#/.*$#', '', $muster ) ) ) {
						$passt = $id;
						break 2;
					}
				}
			}
			if ( '' !== $passt && isset( $aktive[ $passt ] ) ) {
				$gedeckt[ $host ] = $aktive[ $passt ]['name'];
			} else {
				$offen[ $host ] = $passt; // leer = im Katalog unbekannt
			}
		}

		return array(
			'gefunden'  => $fremde,
			'gedeckt'   => $gedeckt,
			'ungedeckt' => $offen,
			'fehler'    => '',
		);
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
