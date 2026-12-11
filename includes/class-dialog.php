<?php
/**
 * Der Hinweis im Frontend.
 *
 * Aufbau nach Hausstandard, identisch mit dem Eigenbau auf den Cloudflare-Seiten:
 * erste Ebene mit zwei gleichwertigen Knöpfen, zweite Ebene mit vier Reitern.
 * Die Klassennamen (zst-*) sind bewusst dieselben wie dort.
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zeichnet den Hinweis und bindet Stil und Skript ein.
 */
class DSAPC_Dialog {

	/**
	 * Hängt sich ins Frontend ein.
	 */
	public static function start() {
		if ( ! self::sichtbar() ) {
			return;
		}
		add_action( 'wp_head', array( __CLASS__, 'consent_mode' ), 0 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'mittel' ) );
		// Prioritaet 5, damit das Markup VOR den Fussbereich-Skripten steht.
		// WordPress gibt die mit Prioritaet 20 aus. Stand unser Markup spaeter,
		// lief dialog.js ins Leere (Fund vom 11.12.2026, makler-viechtach.de).
		// Das Skript wartet zusaetzlich auf DOMContentLoaded, beides zusammen.
		add_action( 'wp_footer', array( __CLASS__, 'ausgeben' ), 5 );
	}

	/**
	 * Entscheidet, ob der Hinweis auf dieser Seite überhaupt arbeitet.
	 *
	 * @return bool
	 */
	public static function sichtbar() {
		if ( is_admin() ) {
			return false;
		}
		if ( ! DSAPC_Einstellungen::holen( 'aktiv', false ) ) {
			return false;
		}
		// Im Setup-Modus sehen nur angemeldete Administratoren den Hinweis.
		if ( DSAPC_Einstellungen::holen( 'setup_modus', true ) && ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Prüft, ob die aktuelle Seite Datenschutzerklärung oder Impressum ist.
	 *
	 * Dort öffnet sich der Hinweis nicht von selbst, damit beide Texte vor der
	 * Entscheidung vollständig lesbar sind. Das Symbol unten links funktioniert
	 * weiter.
	 *
	 * @return bool
	 */
	public static function ist_pflichtseite() {
		$ds = (int) DSAPC_Einstellungen::holen( 'datenschutz_id', 0 );
		$im = (int) DSAPC_Einstellungen::holen( 'impressum_id', 0 );
		$id = (int) get_queried_object_id();
		return ( $ds && $id === $ds ) || ( $im && $id === $im );
	}

	/**
	 * Setzt Google Consent Mode v2 auf Ablehnung, bevor irgendetwas lädt.
	 *
	 * Muss vor jedem anderen Skript stehen, sonst feuert der Tag einmal ohne
	 * Einwilligung. Deshalb Priorität 0 in wp_head.
	 */
	public static function consent_mode() {
		?>
		<script id="dsapc-consent-mode">
		window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('consent','default',{
			'ad_storage':'denied',
			'ad_user_data':'denied',
			'ad_personalization':'denied',
			'analytics_storage':'denied',
			'functionality_storage':'granted',
			'security_storage':'granted',
			'wait_for_update': 500
		});
		</script>
		<?php
	}

	/**
	 * Bindet Stil und Skript ein und gibt dem Skript seine Daten mit.
	 */
	public static function mittel() {
		wp_enqueue_style( 'dsapc', DSAPC_URL . 'assets/css/dialog.css', array(), DSAPC_VERSION );
		wp_enqueue_script( 'dsapc', DSAPC_URL . 'assets/js/dialog.js', array(), DSAPC_VERSION, true );

		$e      = array();
		$aktive = DSAPC_Dienste::aktive();
		foreach ( $aktive as $id => $d ) {
			$e[ $id ] = array(
				'gruppe'  => $d['gruppe'],
				'consent' => isset( $d['consent'] ) ? $d['consent'] : array(),
				'fest'    => ! empty( $d['immer_aktiv'] ) || 'essenziell' === $d['gruppe'],
			);
		}

		wp_localize_script(
			'dsapc',
			'DSAPC',
			array(
				'kuerzel'      => DSAPC_Einstellungen::holen( 'kuerzel', 'site' ),
				'fassung'      => DSAPC_Dienste::fassung(),
				'dienste'      => $e,
				'endpunkt'     => DSAPC_Einstellungen::holen( 'nachweis', true ) ? esc_url_raw( rest_url( 'dsap-cookie/v1/einwilligung' ) ) : '',
				'messId'       => DSAPC_Einstellungen::holen( 'mess_id', '' ),
				'liveHosts'    => array_filter( array_map( 'trim', explode( ',', (string) DSAPC_Einstellungen::holen( 'live_hosts', '' ) ) ) ),
				'pflichtseite' => self::ist_pflichtseite(),
				'tage'         => 182,
			)
		);

		// Farben als CSS-Variablen, damit die Gestaltung aus den Einstellungen kommt.
		$akzent = (string) DSAPC_Einstellungen::holen( 'akzent', '#0D64C2' );
		$hover  = (string) DSAPC_Einstellungen::holen( 'akzent_dunkel', '#0A4E99' );
		$dunkel = (string) DSAPC_Einstellungen::holen( 'dunkel', '#151618' );
		$hell   = (string) DSAPC_Einstellungen::holen( 'hell', '#FFFFFF' );

		/*
		 * Zwei Farben werden berechnet, nicht eingestellt:
		 *
		 * --zst-auf-akzent  Schrift auf gefuellten Knoepfen. Bei einer hellen
		 *                   Kundenfarbe muss sie dunkel sein, weiss auf Gelb
		 *                   kann niemand lesen.
		 * --zst-akzent-text Die Kundenfarbe als Textfarbe, so weit abgedunkelt,
		 *                   dass sie auf dem Hintergrund lesbar bleibt.
		 *
		 * Gefunden am 11.12.2026 bei makler-viechtach.de, Hausfarbe #fbc31c:
		 * Links in Gelb auf Weiss waren praktisch unsichtbar.
		 */
		$auf_akzent  = DSAPC_Farben::schrift_auf( $akzent, $dunkel );
		$akzent_text = DSAPC_Farben::lesbar_auf( $akzent, $hell, $dunkel );
		$hover_text  = DSAPC_Farben::schrift_auf( $hover, $dunkel );

		$css = sprintf(
			':root{--zst-akzent:%1$s;--zst-akzent-dunkel:%2$s;--zst-dunkel:%3$s;--zst-hell:%4$s;'
			. '--zst-auf-akzent:%5$s;--zst-auf-akzent-hover:%6$s;--zst-akzent-text:%7$s;}',
			esc_attr( $akzent ),
			esc_attr( $hover ),
			esc_attr( $dunkel ),
			esc_attr( $hell ),
			esc_attr( $auf_akzent ),
			esc_attr( $hover_text ),
			esc_attr( $akzent_text )
		);
		wp_add_inline_style( 'dsapc', $css );
	}

	/**
	 * Adresse einer Pflichtseite.
	 *
	 * @param string $welche datenschutz_id oder impressum_id.
	 * @return string
	 */
	private static function seite_url( $welche ) {
		$id = (int) DSAPC_Einstellungen::holen( $welche, 0 );
		return $id ? (string) get_permalink( $id ) : '';
	}

	/**
	 * Gibt das Markup aus.
	 */
	public static function ausgeben() {
		$gruppen = DSAPC_Dienste::gruppen();
		$aktive  = DSAPC_Dienste::aktive();
		$ds      = self::seite_url( 'datenschutz_id' );
		$im      = self::seite_url( 'impressum_id' );
		$logo    = DSAPC_Einstellungen::holen( 'logo', '' );
		$widget  = DSAPC_Einstellungen::holen( 'widget', true );

		// Gibt es überhaupt einen Dienst, der in ein Drittland übermittelt?
		$drittland = false;
		foreach ( $aktive as $d ) {
			if ( ! empty( $d['drittland'] ) ) {
				$drittland = true;
				break;
			}
		}
		?>
		<div class="zst-huelle" id="zst" hidden>
			<div class="zst-schatten" data-zst-schatten></div>

			<div class="zst-fenster" role="dialog" aria-modal="true" aria-labelledby="zst-titel">

				<section class="zst-ebene" data-ebene="start">
					<?php if ( $logo ) : ?>
						<img class="zst-logo" src="<?php echo esc_url( $logo ); ?>" alt="" width="140" height="48">
					<?php endif; ?>

					<h2 class="zst-titel" id="zst-titel" tabindex="-1"><?php esc_html_e( 'Datenschutz-Präferenz', 'dsap-cookie' ); ?></h2>

					<?php
					/*
					 * Ein durchlaufender Text statt vieler kurzer Absaetze
					 * (Simone, 11.12.2026: "So liest es sich unterbrochen statt
					 * wie ein Fliesstext"). Keine Links im Text, die stehen
					 * unten in der Fusszeile.
					 */
					?>
					<div class="zst-text">
					<p class="zst-einleitung"><?php esc_html_e( 'Wir holen Ihre Einwilligung ein, bevor Dienste geladen werden, die personenbezogene Daten verarbeiten.', 'dsap-cookie' ); ?></p>

					<p><?php esc_html_e( 'Wir verwenden Cookies und ähnliche Technologien auf dieser Website. Einige davon sind für den Betrieb notwendig, andere helfen uns, die Website und Ihre Erfahrung zu verbessern. Dabei können personenbezogene Daten verarbeitet werden, zum Beispiel Ihre IP-Adresse. Ihre Einwilligung ist freiwillig, für die Nutzung dieser Website nicht erforderlich und jederzeit widerrufbar. Wenn Sie unter 16 Jahre alt sind, fragen Sie bitte Ihre Eltern oder Erziehungsberechtigten um Erlaubnis. Bitte beachten Sie, dass je nach Ihrer Auswahl möglicherweise nicht alle Funktionen der Website zur Verfügung stehen.', 'dsap-cookie' ); ?></p>

					<?php if ( $drittland ) : ?>
						<p><?php echo esc_html( DSAPC_Dienste::drittland_absatz() ); ?></p>
					<?php endif; ?>

					<?php if ( DSAPC_Einstellungen::holen( 'einstieg_gruppen', false ) ) : ?>
						<div class="zst-einstieg-gruppen">
							<?php foreach ( $gruppen as $gid => $gruppe ) : ?>
								<label class="zst-schalter">
									<input type="checkbox" data-gruppe="<?php echo esc_attr( $gid ); ?>"
										<?php echo $gruppe['gesperrt'] ? 'checked disabled' : ''; ?>>
									<span>
										<strong><?php echo esc_html( $gruppe['name'] ); ?></strong>
										<em><?php echo esc_html( $gruppe['beschreibung'] ); ?></em>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php
					// Hervorhebung nur beim Zustimmen-Knopf. Die uebrigen bleiben gleich
					// gross und in derselben Farbe, siehe Hinweis in dialog.css.
					$neben = DSAPC_Einstellungen::holen( 'akzept_hervorheben', true ) ? ' zst-knopf--neben' : '';
					?>
					</div><?php // Ende zst-text. Alles danach bleibt immer sichtbar. ?>
					<div class="zst-knopfreihe">
						<?php if ( DSAPC_Einstellungen::holen( 'einstieg_gruppen', false ) ) : ?>
							<button type="button" class="zst-knopf<?php echo esc_attr( $neben ); ?>" data-zst="speichern"><?php esc_html_e( 'Einwilligung speichern', 'dsap-cookie' ); ?></button>
						<?php endif; ?>
						<button type="button" class="zst-knopf" data-zst="alle"><?php esc_html_e( 'Alle akzeptieren', 'dsap-cookie' ); ?></button>
						<button type="button" class="zst-knopf<?php echo esc_attr( $neben ); ?>" data-zst="essenziell"><?php esc_html_e( 'Nur essenzielle Cookies akzeptieren', 'dsap-cookie' ); ?></button>
					</div>

					<button type="button" class="zst-textknopf" data-zst="details"><?php esc_html_e( 'Individuelle Datenschutz-Präferenzen', 'dsap-cookie' ); ?></button>

					<p class="zst-fuss">
						<?php if ( $ds ) : ?>
							<a href="<?php echo esc_url( $ds ); ?>"><?php esc_html_e( 'Datenschutzerklärung', 'dsap-cookie' ); ?></a>
						<?php endif; ?>
						<?php if ( $ds && $im ) : ?> · <?php endif; ?>
						<?php if ( $im ) : ?>
							<a href="<?php echo esc_url( $im ); ?>"><?php esc_html_e( 'Impressum', 'dsap-cookie' ); ?></a>
						<?php endif; ?>
					</p>
				</section>

				<section class="zst-ebene" data-ebene="details" hidden>
					<h2 class="zst-titel"><?php esc_html_e( 'Datenschutz-Präferenz', 'dsap-cookie' ); ?></h2>

					<div class="zst-reiter" role="tablist">
						<button type="button" role="tab" data-reiter="gruppen" aria-selected="true"><?php esc_html_e( 'Service-Gruppen', 'dsap-cookie' ); ?></button>
						<button type="button" role="tab" data-reiter="dienste" aria-selected="false"><?php esc_html_e( 'Services', 'dsap-cookie' ); ?></button>
						<button type="button" role="tab" data-reiter="provider" aria-selected="false"><?php esc_html_e( 'Provider', 'dsap-cookie' ); ?></button>
						<button type="button" role="tab" data-reiter="verlauf" aria-selected="false"><?php esc_html_e( 'Einwilligung-Historie', 'dsap-cookie' ); ?></button>
					</div>

					<div class="zst-text">
					<div class="zst-inhalt" data-tafel="gruppen">
						<p class="zst-aktionen">
							<button type="button" class="zst-textknopf" data-zst="alle-waehlen"><?php esc_html_e( 'Alle auswählen', 'dsap-cookie' ); ?></button>
							<button type="button" class="zst-textknopf" data-zst="alle-abwaehlen"><?php esc_html_e( 'Alle abwählen', 'dsap-cookie' ); ?></button>
						</p>
						<?php foreach ( $gruppen as $gid => $gruppe ) : ?>
							<?php $in_gruppe = DSAPC_Dienste::nach_gruppe( $gid ); ?>
							<div class="zst-gruppe">
								<label class="zst-schalter">
									<input type="checkbox" data-gruppe="<?php echo esc_attr( $gid ); ?>"
										<?php echo $gruppe['gesperrt'] ? 'checked disabled' : ''; ?>>
									<span><?php echo esc_html( $gruppe['name'] ); ?></span>
								</label>
								<p><?php echo esc_html( $gruppe['beschreibung'] ); ?>
									<?php if ( empty( $in_gruppe ) ) : ?>
										<?php esc_html_e( 'Auf dieser Website wird keiner eingesetzt.', 'dsap-cookie' ); ?>
									<?php endif; ?>
								</p>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="zst-inhalt" data-tafel="dienste" hidden>
						<?php foreach ( $aktive as $id => $d ) : ?>
							<?php $fest = ! empty( $d['immer_aktiv'] ) || 'essenziell' === $d['gruppe']; ?>
							<div class="zst-dienst">
								<label class="zst-schalter">
									<input type="checkbox" data-dienst="<?php echo esc_attr( $id ); ?>"
										data-dienst-gruppe="<?php echo esc_attr( $d['gruppe'] ); ?>"
										<?php echo $fest ? 'checked disabled' : ''; ?>>
									<span><?php echo esc_html( $d['name'] ); ?></span>
								</label>
								<dl>
									<dt><?php esc_html_e( 'Zweck', 'dsap-cookie' ); ?></dt>
									<dd><?php echo esc_html( $d['zweck'] ); ?></dd>
									<dt><?php esc_html_e( 'Verarbeitete Daten', 'dsap-cookie' ); ?></dt>
									<dd><?php echo esc_html( $d['daten'] ); ?></dd>
									<dt><?php esc_html_e( 'Speicherung', 'dsap-cookie' ); ?></dt>
									<dd><?php echo esc_html( $d['cookies'] ); ?></dd>
									<?php if ( ! empty( $d['drittland'] ) ) : ?>
										<dt><?php esc_html_e( 'Übermittlung', 'dsap-cookie' ); ?></dt>
										<dd><?php echo esc_html( DSAPC_Dienste::drittland_text( $d['drittland'] ) ); ?></dd>
									<?php endif; ?>
								</dl>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="zst-inhalt" data-tafel="provider" hidden>
						<p><?php esc_html_e( 'Diese Anbieter erhalten Daten, wenn Sie den zugehörigen Dienst zulassen.', 'dsap-cookie' ); ?></p>
						<table class="zst-tabelle">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Anbieter', 'dsap-cookie' ); ?></th>
									<th><?php esc_html_e( 'Sitz', 'dsap-cookie' ); ?></th>
									<th><?php esc_html_e( 'Datenschutz', 'dsap-cookie' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $aktive as $d ) : ?>
									<tr>
										<td><?php echo esc_html( $d['anbieter'] ); ?></td>
										<td><?php echo esc_html( $d['anschrift'] ); ?></td>
										<td>
											<?php if ( ! empty( $d['datenschutz'] ) ) : ?>
												<a href="<?php echo esc_url( $d['datenschutz'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Erklärung', 'dsap-cookie' ); ?></a>
											<?php else : ?>
												&mdash;
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>

					<div class="zst-inhalt" data-tafel="verlauf" hidden>
						<div data-zst-verlauf><p><?php esc_html_e( 'Noch keine Entscheidung gespeichert.', 'dsap-cookie' ); ?></p></div>
					</div>
					</div><?php // Ende zst-text der zweiten Ebene. ?>

					<div class="zst-knopfreihe">
						<button type="button" class="zst-knopf<?php echo esc_attr( $neben ); ?>" data-zst="speichern"><?php esc_html_e( 'Auswahl speichern', 'dsap-cookie' ); ?></button>
						<button type="button" class="zst-knopf" data-zst="alle"><?php esc_html_e( 'Alle akzeptieren', 'dsap-cookie' ); ?></button>
					</div>
					<button type="button" class="zst-textknopf" data-zst="zurueck"><?php esc_html_e( 'Zurück', 'dsap-cookie' ); ?></button>
				</section>
			</div>
		</div>

		<?php if ( $widget ) : ?>
			<button type="button" class="zst-griff" data-zst-oeffnen aria-label="<?php esc_attr_e( 'Datenschutz-Präferenz öffnen', 'dsap-cookie' ); ?>">
				<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">
					<path fill="currentColor" d="M12 2a10 10 0 1 0 10 10 3 3 0 0 1-4-3 3 3 0 0 1-3-3 3 3 0 0 1-3-4Zm-2.5 6A1.5 1.5 0 1 1 8 9.5 1.5 1.5 0 0 1 9.5 8Zm6 6a1.5 1.5 0 1 1-1.5 1.5 1.5 1.5 0 0 1 1.5-1.5Zm-6 1a1 1 0 1 1-1 1 1 1 0 0 1 1-1Z"/>
				</svg>
			</button>
		<?php endif; ?>
		<?php
	}
}
