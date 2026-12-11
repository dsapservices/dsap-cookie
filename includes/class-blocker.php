<?php
/**
 * Sperre für Inhalte und Skripte fremder Anbieter.
 *
 * Grundregel des Hausstandards: Vor der Einwilligung geht keine einzige Anfrage
 * an einen fremden Server. Das betrifft nicht nur eingebettete Videos, sondern
 * genauso Zählpixel, Schriften und Kartenbibliotheken, die über <script> oder
 * <link> geladen werden.
 *
 * Abgefangen werden deshalb vier Dinge:
 *   1. <iframe src="…">        Video, Karte, Portal   -> lesbarer Platzhalter
 *   2. <script src="…">        fremdes Skript         -> geparkt, laedt nach Einwilligung
 *   3. <script>…</script>      eingebetteter Code     -> geparkt, wenn er ein Muster trifft
 *   4. <link href="…">         fremdes Stylesheet     -> geparkt, z. B. Google Fonts
 *
 * Es wird am fertigen HTML gearbeitet und nicht an einzelnen Filtern, damit es
 * auch bei Elementor und anderen Seitenbaukaesten greift.
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Haelt fremde Inhalte zurueck, bis eingewilligt wurde.
 */
class DSAPC_Blocker {

	/**
	 * Hängt sich in die Ausgabe ein.
	 */
	public static function start() {
		if ( ! DSAPC_Dialog::sichtbar() ) {
			return;
		}
		add_action( 'template_redirect', array( __CLASS__, 'puffer_an' ), 1 );
	}

	/**
	 * Startet die Zwischenspeicherung der Seite.
	 */
	public static function puffer_an() {
		if ( is_feed() || is_robots() || is_admin() ) {
			return;
		}
		ob_start( array( __CLASS__, 'durchsehen' ) );
	}

	/**
	 * Dienste, die gesperrt werden koennen, also Hosts oder Muster haben.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private static function sperrbare() {
		$liste = array();
		foreach ( DSAPC_Dienste::aktive() as $id => $dienst ) {
			// Was immer aktiv ist, wird nie gesperrt.
			if ( ! empty( $dienst['immer_aktiv'] ) || 'essenziell' === $dienst['gruppe'] ) {
				continue;
			}
			if ( ! empty( $dienst['hosts'] ) || ! empty( $dienst['muster'] ) ) {
				$liste[ $id ] = $dienst;
			}
		}
		return $liste;
	}

	/**
	 * Gehoert dieses Tag zum Plugin selbst?
	 *
	 * Unser eigener Consent-Mode-Block enthaelt gtag( und dataLayer.push und
	 * wuerde sonst als Google Analytics erkannt und geparkt. Dann koennte das
	 * Plugin seine eigene Einwilligung nicht mehr melden.
	 *
	 * @param string $tag Das gefundene Tag.
	 * @return bool
	 */
	private static function eigenes( $tag ) {
		return false !== stripos( $tag, 'dsapc' ) || false !== stripos( $tag, 'dsap-cookie' );
	}

	/**
	 * Findet den Dienst, zu dem eine Adresse gehoert.
	 *
	 * @param string $quelle Adresse.
	 * @param array  $liste  Sperrbare Dienste.
	 * @return string Dienst-Kennung oder leer.
	 */
	private static function dienst_zu_quelle( $quelle, $liste ) {
		foreach ( $liste as $id => $dienst ) {
			foreach ( (array) ( isset( $dienst['hosts'] ) ? $dienst['hosts'] : array() ) as $host ) {
				if ( false !== stripos( $quelle, $host ) ) {
					return $id;
				}
			}
		}
		return '';
	}

	/**
	 * Findet den Dienst, zu dem eingebetteter Code gehoert.
	 *
	 * @param string $code  Inhalt des script-Tags.
	 * @param array  $liste Sperrbare Dienste.
	 * @return string Dienst-Kennung oder leer.
	 */
	private static function dienst_zu_code( $code, $liste ) {
		foreach ( $liste as $id => $dienst ) {
			foreach ( (array) ( isset( $dienst['muster'] ) ? $dienst['muster'] : array() ) as $muster ) {
				if ( false !== stripos( $code, $muster ) ) {
					return $id;
				}
			}
		}
		return '';
	}

	/**
	 * Sieht die fertige Seite durch.
	 *
	 * @param string $html Die fertige Seite.
	 * @return string
	 */
	public static function durchsehen( $html ) {
		if ( '' === trim( $html ) ) {
			return $html;
		}

		$liste = self::sperrbare();
		if ( empty( $liste ) ) {
			return $html;
		}

		$html = self::iframes( $html, $liste );
		$html = self::skripte( $html, $liste );
		$html = self::stylesheets( $html, $liste );

		return $html;
	}

	/**
	 * Tauscht eingebettete Inhalte gegen einen Platzhalter.
	 *
	 * @param string $html  Die Seite.
	 * @param array  $liste Sperrbare Dienste.
	 * @return string
	 */
	private static function iframes( $html, $liste ) {
		if ( false === stripos( $html, '<iframe' ) ) {
			return $html;
		}

		return (string) preg_replace_callback(
			'#<iframe\b[^>]*>.*?</iframe>#is',
			static function ( $treffer ) use ( $liste ) {
				$tag = $treffer[0];
				if ( self::eigenes( $tag ) ) {
					return $tag;
				}
				if ( ! preg_match( '#\ssrc\s*=\s*["\']([^"\']+)["\']#i', $tag, $m ) ) {
					return $tag;
				}
				$id = self::dienst_zu_quelle( $m[1], $liste );
				if ( '' === $id ) {
					return $tag;
				}
				return self::platzhalter( $id, $liste[ $id ], $m[1], $tag );
			},
			$html
		);
	}

	/**
	 * Parkt fremde Skripte, bis eingewilligt wurde.
	 *
	 * Ein Skript mit type="text/plain" wird vom Browser nicht ausgefuehrt und
	 * nicht geladen. Die eigentliche Adresse wandert nach data-zst-src und wird
	 * erst nach der Einwilligung zurueckgesetzt.
	 *
	 * @param string $html  Die Seite.
	 * @param array  $liste Sperrbare Dienste.
	 * @return string
	 */
	private static function skripte( $html, $liste ) {
		if ( false === stripos( $html, '<script' ) ) {
			return $html;
		}

		return (string) preg_replace_callback(
			'#<script\b([^>]*)>(.*?)</script>#is',
			static function ( $treffer ) use ( $liste ) {
				$ganz  = $treffer[0];
				$attr  = $treffer[1];
				$code  = $treffer[2];

				if ( self::eigenes( $ganz ) ) {
					return $ganz;
				}
				// Bereits geparkte Skripte nicht noch einmal anfassen.
				if ( false !== stripos( $attr, 'data-zst-src' ) || false !== stripos( $attr, 'data-zst-dienst' ) ) {
					return $ganz;
				}

				// Fall 1: Skript mit Adresse.
				if ( preg_match( '#\ssrc\s*=\s*["\']([^"\']+)["\']#i', $attr, $m ) ) {
					$id = self::dienst_zu_quelle( $m[1], $liste );
					if ( '' === $id ) {
						return $ganz;
					}
					$neu = preg_replace( '#\ssrc\s*=\s*["\'][^"\']*["\']#i', '', $attr );
					$neu = preg_replace( '#\stype\s*=\s*["\'][^"\']*["\']#i', '', (string) $neu );
					return '<script' . $neu
						. ' type="text/plain"'
						. ' data-zst-dienst="' . esc_attr( $id ) . '"'
						. ' data-zst-src="' . esc_attr( $m[1] ) . '">'
						. $code . '</script>';
				}

				// Fall 2: eingebetteter Code, der ein Muster trifft.
				if ( '' !== trim( $code ) ) {
					$id = self::dienst_zu_code( $code, $liste );
					if ( '' === $id ) {
						return $ganz;
					}
					$neu = preg_replace( '#\stype\s*=\s*["\'][^"\']*["\']#i', '', $attr );
					return '<script' . $neu
						. ' type="text/plain"'
						. ' data-zst-dienst="' . esc_attr( $id ) . '">'
						. $code . '</script>';
				}

				return $ganz;
			},
			$html
		);
	}

	/**
	 * Parkt fremde Stylesheets, vor allem Google Fonts.
	 *
	 * @param string $html  Die Seite.
	 * @param array  $liste Sperrbare Dienste.
	 * @return string
	 */
	private static function stylesheets( $html, $liste ) {
		if ( false === stripos( $html, '<link' ) ) {
			return $html;
		}

		return (string) preg_replace_callback(
			'#<link\b[^>]*>#i',
			static function ( $treffer ) use ( $liste ) {
				$tag = $treffer[0];
				if ( self::eigenes( $tag ) || false !== stripos( $tag, 'data-zst-href' ) ) {
					return $tag;
				}
				if ( ! preg_match( '#\shref\s*=\s*["\']([^"\']+)["\']#i', $tag, $m ) ) {
					return $tag;
				}
				$id = self::dienst_zu_quelle( $m[1], $liste );
				if ( '' === $id ) {
					return $tag;
				}
				$neu = preg_replace( '#\shref\s*=\s*["\'][^"\']*["\']#i', '', $tag );
				$neu = rtrim( (string) $neu, '/>' );
				return $neu
					. ' data-zst-dienst="' . esc_attr( $id ) . '"'
					. ' data-zst-href="' . esc_attr( $m[1] ) . '">';
			},
			$html
		);
	}

	/**
	 * Baut den lesbaren Platzhalter für ein gesperrtes iframe.
	 *
	 * @param string $id     Dienst-Kennung.
	 * @param array  $dienst Dienst-Angaben.
	 * @param string $quelle Ursprüngliche Adresse.
	 * @param string $tag    Ursprüngliches iframe.
	 * @return string
	 */
	private static function platzhalter( $id, $dienst, $quelle, $tag ) {
		// YouTube immer über die Fassung ohne Cookies nachladen.
		if ( 'youtube' === $id ) {
			$quelle = str_ireplace(
				array( 'https://www.youtube.com/', 'https://youtube.com/' ),
				'https://www.youtube-nocookie.com/',
				$quelle
			);
		}

		$drittland = ! empty( $dienst['drittland'] ) ? DSAPC_Dienste::drittland_text( $dienst['drittland'] ) : '';

		$text = sprintf(
			/* translators: %s: Name des Dienstes. */
			__( 'An dieser Stelle steht ein Inhalt von %s.', 'dsap-cookie' ),
			$dienst['name']
		);

		$hinweis = sprintf(
			/* translators: 1: Anbieter, 2: verarbeitete Daten. */
			__( 'Wenn Sie ihn laden, werden Daten an %1$s übertragen: %2$s', 'dsap-cookie' ),
			$dienst['anbieter'],
			$dienst['daten']
		);

		ob_start();
		?>
		<div class="zst-sperre" data-sperre-dienst="<?php echo esc_attr( $id ); ?>"
			data-sperre-markup="<?php echo esc_attr( base64_encode( str_ireplace( $quelle, '%%QUELLE%%', $tag ) ) ); ?>"
			data-sperre-quelle="<?php echo esc_attr( $quelle ); ?>">
			<p class="zst-sperre-titel"><?php echo esc_html( $text ); ?></p>
			<p class="zst-sperre-text"><?php echo esc_html( $hinweis ); ?></p>
			<?php if ( $drittland ) : ?>
				<p class="zst-sperre-text"><?php echo esc_html( $drittland ); ?></p>
			<?php endif; ?>
			<button type="button" class="zst-knopf" data-sperre-laden>
				<?php
				printf(
					/* translators: %s: Name des Dienstes. */
					esc_html__( '%s laden', 'dsap-cookie' ),
					esc_html( $dienst['name'] )
				);
				?>
			</button>
			<p class="zst-sperre-fuss">
				<button type="button" class="zst-textknopf" data-zst-oeffnen><?php esc_html_e( 'Datenschutz-Präferenz öffnen', 'dsap-cookie' ); ?></button>
			</p>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
