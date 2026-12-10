<?php
/**
 * Sperre für eingebettete Inhalte.
 *
 * Grundregel des Hausstandards: Vor der Einwilligung geht keine einzige Anfrage
 * an einen fremden Server. Ein eingebettetes YouTube-Video lädt sonst schon beim
 * Seitenaufruf, auch wenn der Besucher nie darauf klickt.
 *
 * Die Seite wird deshalb komplett durchgesehen und jedes iframe eines gesperrten
 * Anbieters durch einen lesbaren Platzhalter ersetzt. Das greift auch bei
 * Elementor und anderen Seitenbaukästen, weil es am fertigen HTML ansetzt und
 * nicht an einem einzelnen Filter.
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ersetzt eingebettete Inhalte durch Platzhalter.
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
	 * Sucht gesperrte iframes und tauscht sie aus.
	 *
	 * @param string $html Die fertige Seite.
	 * @return string
	 */
	public static function durchsehen( $html ) {
		if ( '' === trim( $html ) || false === stripos( $html, '<iframe' ) ) {
			return $html;
		}

		$gesperrt = array();
		foreach ( DSAPC_Dienste::aktive() as $id => $dienst ) {
			if ( ! empty( $dienst['hosts'] ) ) {
				$gesperrt[ $id ] = $dienst;
			}
		}
		if ( empty( $gesperrt ) ) {
			return $html;
		}

		return preg_replace_callback(
			'#<iframe\b[^>]*>.*?</iframe>#is',
			static function ( $treffer ) use ( $gesperrt ) {
				$tag = $treffer[0];

				if ( ! preg_match( '#\ssrc\s*=\s*["\']([^"\']+)["\']#i', $tag, $m ) ) {
					return $tag;
				}
				$quelle = $m[1];

				foreach ( $gesperrt as $id => $dienst ) {
					foreach ( (array) $dienst['hosts'] as $host ) {
						if ( false !== stripos( $quelle, $host ) ) {
							return self::platzhalter( $id, $dienst, $quelle, $tag );
						}
					}
				}
				return $tag;
			},
			$html
		);
	}

	/**
	 * Baut den Platzhalter.
	 *
	 * @param string $id      Dienst-Kennung.
	 * @param array  $dienst  Dienst-Angaben.
	 * @param string $quelle  Ursprüngliche Adresse.
	 * @param string $tag     Ursprüngliches iframe.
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
