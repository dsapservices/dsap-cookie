<?php
/**
 * Einstellungsseite im WordPress-Backend.
 *
 * @package DSAPCookie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Verwaltet die Einstellungen und die Oberfläche dazu.
 */
class DSAPC_Einstellungen {

	const OPTION = 'dsapc_einstellungen';

	/**
	 * Fuehrt eine Aktion aus und kehrt auf die saubere Adresse zurueck.
	 *
	 * ⛔⛔ Ohne diese Rueckkehr bleibt der Auftrag in der Adresszeile stehen,
	 * zum Beispiel dsapc_farben=1. WordPress schickt nach dem Speichern eines
	 * Formulars auf die zuletzt besuchte Adresse zurueck. Damit lief die
	 * automatische Farbuebernahme ein zweites Mal und hat die von Hand
	 * eingetragene Farbe wieder durch die globale ersetzt.
	 *
	 * Simone, 11.12.2026: "Wenn ich den globalen Farbcode manuell überschreibe,
	 * dann hast du diesen Farbcode zu speichern und nicht wieder den globalen
	 * zu nehmen."
	 *
	 * Dasselbe galt fuer den Dienste-Scan und den Aktualisieren-Knopf: Auch die
	 * liefen beim Speichern ungewollt erneut.
	 *
	 * @param string $reiter Reiter, der danach offen sein soll.
	 */
	private static function zurueck( $reiter = '' ) {
		$ziel = admin_url( 'options-general.php?page=dsap-cookie' );
		if ( $reiter ) {
			$ziel .= '#dsapc-' . $reiter;
		}
		wp_safe_redirect( $ziel );
		exit;
	}

	/**
	 * Hängt sich ins Backend ein.
	 */
	public static function start() {
		add_action( 'admin_menu', array( __CLASS__, 'menue' ) );
		add_action( 'admin_init', array( __CLASS__, 'felder' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DSAPC_DATEI ), array( __CLASS__, 'schnelllink' ) );
	}

	/**
	 * Standardwerte.
	 *
	 * @return array<string,mixed>
	 */
	public static function standard() {
		return array(
			'aktiv'          => false,
			'setup_modus'    => true,
			'kuerzel'        => 'site',
			'akzent'         => '#0D64C2',
			'akzent_dunkel'  => '#0A4E99',
			'dunkel'         => '#151618',
			'hell'           => '#FFFFFF',
			'logo'           => '',
			'datenschutz_id' => 0,
			'impressum_id'   => 0,
			'dienste'        => array( 'einwilligung', 'wordpress' ),
			'mess_id'        => '',
			'live_hosts'     => '',
			'widget'         => true,
			'nachweis'       => true,
			'einstieg_gruppen'   => false,
			'akzept_hervorheben' => true,
			'eigene_dienste'     => '',
			'ignorierte_hosts'   => '',
		);
	}

	/**
	 * Liest einen Einstellungswert.
	 *
	 * @param string $schluessel Name des Werts.
	 * @param mixed  $ersatz     Rückfallwert.
	 * @return mixed
	 */
	public static function holen( $schluessel, $ersatz = null ) {
		$alle = wp_parse_args( (array) get_option( self::OPTION, array() ), self::standard() );
		return array_key_exists( $schluessel, $alle ) ? $alle[ $schluessel ] : $ersatz;
	}

	/**
	 * Legt den Menüpunkt an.
	 */
	public static function menue() {
		add_options_page(
			__( 'Cookie Banner', 'dsap-cookie' ),
			__( 'Cookie Banner', 'dsap-cookie' ),
			'manage_options',
			'dsap-cookie',
			array( __CLASS__, 'seite' )
		);
	}

	/**
	 * Link direkt neben dem Plugin in der Übersicht.
	 *
	 * @param array $links Vorhandene Links.
	 * @return array
	 */
	public static function schnelllink( $links ) {
		$url = admin_url( 'options-general.php?page=dsap-cookie' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Einstellungen', 'dsap-cookie' ) . '</a>' );
		return $links;
	}

	/**
	 * Meldet die Einstellungsgruppe an.
	 */
	public static function felder() {
		register_setting(
			'dsapc_gruppe',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'pruefen' ),
				'default'           => self::standard(),
			)
		);
	}

	/**
	 * Liest einen von Hand eingetippten Farbcode.
	 *
	 * Nimmt an, was Menschen tatsaechlich eintippen: mit oder ohne Raute,
	 * in Gross- oder Kleinbuchstaben, als Kurzform mit drei Zeichen, mit
	 * Leerzeichen davor oder dahinter.
	 *
	 * @param mixed $roh Eingetippter Wert.
	 * @return string Farbcode in der Form #rrggbb, oder leer bei Unsinn.
	 */
	public static function farbe_lesen( $roh ) {
		$wert = strtolower( trim( (string) $roh ) );
		$wert = ltrim( $wert, '#' );
		$wert = preg_replace( '/[^0-9a-f]/', '', $wert );

		if ( 3 === strlen( $wert ) ) {
			$wert = $wert[0] . $wert[0] . $wert[1] . $wert[1] . $wert[2] . $wert[2];
		}
		if ( 6 !== strlen( $wert ) ) {
			return '';
		}
		return '#' . $wert;
	}

	/**
	 * Prüft und bereinigt die Eingaben.
	 *
	 * @param mixed $eingabe Rohdaten aus dem Formular.
	 * @return array<string,mixed>
	 */
	public static function pruefen( $eingabe ) {
		$alt    = wp_parse_args( (array) get_option( self::OPTION, array() ), self::standard() );
		$eingabe = (array) $eingabe;
		$neu    = $alt;

		$neu['aktiv']       = ! empty( $eingabe['aktiv'] );
		$neu['setup_modus'] = ! empty( $eingabe['setup_modus'] );
		$neu['widget']           = ! empty( $eingabe['widget'] );
		$neu['nachweis']         = ! empty( $eingabe['nachweis'] );
		$neu['einstieg_gruppen']   = ! empty( $eingabe['einstieg_gruppen'] );
		$neu['akzept_hervorheben'] = ! empty( $eingabe['akzept_hervorheben'] );

		if ( isset( $eingabe['kuerzel'] ) ) {
			$k               = sanitize_key( $eingabe['kuerzel'] );
			$neu['kuerzel']  = '' !== $k ? $k : 'site';
		}

		foreach ( array( 'akzent', 'akzent_dunkel', 'dunkel', 'hell' ) as $farbe ) {
			if ( ! isset( $eingabe[ $farbe ] ) ) {
				continue;
			}
			$wert = self::farbe_lesen( $eingabe[ $farbe ] );
			if ( '' !== $wert ) {
				$neu[ $farbe ] = $wert;
			}
			// Ist der Wert unbrauchbar, bleibt der bisherige stehen. Ein
			// Tippfehler darf nicht die ganze Gestaltung zuruecksetzen.
		}

		if ( isset( $eingabe['logo'] ) ) {
			$neu['logo'] = esc_url_raw( trim( $eingabe['logo'] ) );
		}

		foreach ( array( 'datenschutz_id', 'impressum_id' ) as $seite ) {
			if ( isset( $eingabe[ $seite ] ) ) {
				$neu[ $seite ] = absint( $eingabe[ $seite ] );
			}
		}

		if ( isset( $eingabe['mess_id'] ) ) {
			$neu['mess_id'] = preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $eingabe['mess_id'] );
		}

		if ( isset( $eingabe['live_hosts'] ) ) {
			$neu['live_hosts'] = sanitize_text_field( $eingabe['live_hosts'] );
		}

		foreach ( array( 'eigene_dienste', 'ignorierte_hosts' ) as $feld ) {
			if ( isset( $eingabe[ $feld ] ) ) {
				$neu[ $feld ] = sanitize_textarea_field( $eingabe[ $feld ] );
			}
		}

		$katalog = array_keys( DSAPC_Dienste::katalog() );
		$gewaehlt = isset( $eingabe['dienste'] ) ? (array) $eingabe['dienste'] : array();
		$neu['dienste'] = array_values( array_intersect( $katalog, array_map( 'sanitize_key', $gewaehlt ) ) );

		return $neu;
	}

	/**
	 * Zeichnet die Einstellungsseite.
	 */
	public static function seite() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Farben aus der Website holen, bevor das Formular gezeichnet wird.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['dsapc_farben'] ) && check_admin_referer( 'dsapc_farben' ) ) {
			$fund = DSAPC_Farben::finden();
			if ( ! empty( $fund['akzent'] ) ) {
				$alle = wp_parse_args( (array) get_option( self::OPTION, array() ), self::standard() );
				foreach ( array( 'akzent', 'akzent_dunkel', 'dunkel', 'hell' ) as $k ) {
					if ( ! empty( $fund[ $k ] ) ) {
						$alle[ $k ] = $fund[ $k ];
					}
				}
				update_option( self::OPTION, $alle );
			}
			set_transient( 'dsapc_farbfund', $fund, 120 );
			self::zurueck( 'aussehen' );
		}

		// Website prüfen und gefundene Dienste übernehmen.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['dsapc_scan'] ) && check_admin_referer( 'dsapc_scan' ) ) {
			$scan      = DSAPC_Dienste::scan();
			$neu       = array();
			$ergaenzt  = array();

			if ( empty( $scan['fehler'] ) || ! empty( $scan['geprueft'] ) ) {
				// 1. Bekannte Dienste ankreuzen.
				$neu = DSAPC_Dienste::uebernehmen( $scan );

				/*
				 * 2. Unbekannte Server selbst eintragen, statt eine Textzeile
				 * zum Abtippen vorzuschlagen (Simone, 11.12.2026).
				 */
				$unbekannt = array();
				foreach ( (array) $scan['ungedeckt'] as $host => $info ) {
					if ( empty( $info['dienst'] ) ) {
						$unbekannt[] = $host;
					}
				}
				$ergaenzt = DSAPC_Dienste::unbekannte_eintragen( $unbekannt );

				if ( $neu || $ergaenzt ) {
					// 3. Die neu eingetragenen Dienste ankreuzen und neu bewerten.
					$scan  = DSAPC_Dienste::scan();
					$neu   = array_merge( $neu, DSAPC_Dienste::uebernehmen( $scan ) );
					$scan  = DSAPC_Dienste::scan();
				}
			}

			$scan['_neu']      = array_values( array_unique( $neu ) );
			$scan['_ergaenzt'] = $ergaenzt;
			set_transient( 'dsapc_scanergebnis', $scan, 120 );
			self::zurueck( 'pruefung' );
		}

		// Sofort auf die neueste Fassung aktualisieren.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['dsapc_jetzt'] ) && check_admin_referer( 'dsapc_jetzt' ) ) {
			set_transient( 'dsapc_jetztergebnis', DSAPC_Aktualisierung::selbst_aktualisieren(), 120 );
			self::zurueck( 'technik' );
		}

		// Nur bei GitHub nachfragen, ohne zu installieren.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['dsapc_pruefen'] ) && check_admin_referer( 'dsapc_pruefen' ) ) {
			DSAPC_Aktualisierung::jetzt_pruefen();
			self::zurueck( 'technik' );
		}
		$e       = wp_parse_args( (array) get_option( self::OPTION, array() ), self::standard() );
		$seiten  = get_pages( array( 'post_status' => 'publish' ) );
		$gruppen = DSAPC_Dienste::gruppen();
		$katalog = DSAPC_Dienste::katalog();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Cookie Banner', 'dsap-cookie' ); ?></h1>

			<?php if ( $e['aktiv'] && $e['setup_modus'] ) : ?>
				<div class="notice notice-warning">
					<p><strong><?php esc_html_e( 'Setup-Modus ist an.', 'dsap-cookie' ); ?></strong>
					<?php esc_html_e( 'Der Hinweis erscheint nur für angemeldete Administratoren. Besucher sehen ihn nicht. Zum Scharfschalten den Setup-Modus ausschalten.', 'dsap-cookie' ); ?></p>
				</div>
			<?php elseif ( ! $e['aktiv'] ) : ?>
				<div class="notice notice-error">
					<p><strong><?php esc_html_e( 'Der Hinweis ist ausgeschaltet.', 'dsap-cookie' ); ?></strong>
					<?php esc_html_e( 'Auf dieser Website wird derzeit keine Einwilligung eingeholt.', 'dsap-cookie' ); ?></p>
				</div>
			<?php endif; ?>

			<?php
			/*
			 * Reiter statt einer endlos langen Seite (Simone, 11.12.2026).
			 * Alle Tafeln bleiben im selben Formular, deshalb wird beim Speichern
			 * weiterhin alles auf einmal uebernommen, egal welcher Reiter offen ist.
			 */
			$reiter = array(
				'betrieb'  => __( 'Betrieb', 'dsap-cookie' ),
				'aussehen' => __( 'Aussehen', 'dsap-cookie' ),
				'dienste'  => __( 'Seiten & Dienste', 'dsap-cookie' ),
				'pruefung' => __( 'Prüfung', 'dsap-cookie' ),
				'technik'  => __( 'Aktualisierung & Nachweis', 'dsap-cookie' ),
			);
			?>
			<h2 class="nav-tab-wrapper" style="margin-bottom:18px">
				<?php foreach ( $reiter as $schluessel => $titel ) : ?>
					<a href="#dsapc-<?php echo esc_attr( $schluessel ); ?>"
						class="nav-tab" data-dsapc-reiter="<?php echo esc_attr( $schluessel ); ?>"><?php echo esc_html( $titel ); ?></a>
				<?php endforeach; ?>
			</h2>

			<form method="post" action="options.php">
				<?php settings_fields( 'dsapc_gruppe' ); ?>
				<?php $n = self::OPTION; ?>

				<div class="dsapc-tafel" data-dsapc-tafel="betrieb">
				<h2><?php esc_html_e( 'Betrieb', 'dsap-cookie' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Hinweis einschalten', 'dsap-cookie' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[aktiv]" value="1" <?php checked( $e['aktiv'] ); ?>>
						<?php esc_html_e( 'Einwilligung auf dieser Website einholen', 'dsap-cookie' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Setup-Modus', 'dsap-cookie' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[setup_modus]" value="1" <?php checked( $e['setup_modus'] ); ?>>
						<?php esc_html_e( 'Nur angemeldete Administratoren sehen den Hinweis', 'dsap-cookie' ); ?></label>
						<p class="description"><?php esc_html_e( 'Zum Einrichten und Prüfen. Am Ende ausschalten, sonst wird bei Besuchern keine Einwilligung eingeholt.', 'dsap-cookie' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Kürzel der Website', 'dsap-cookie' ); ?></th>
						<td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[kuerzel]" value="<?php echo esc_attr( $e['kuerzel'] ); ?>">
						<p class="description"><?php esc_html_e( 'Wird dem Speicher im Browser vorangestellt, zum Beispiel "mb" für mario-beger.de.', 'dsap-cookie' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Nachweis speichern', 'dsap-cookie' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[nachweis]" value="1" <?php checked( $e['nachweis'] ); ?>>
						<?php esc_html_e( 'Jede Entscheidung in der Datenbank dieser Website protokollieren', 'dsap-cookie' ); ?></label>
						<p class="description"><?php esc_html_e( 'Ohne IP-Adresse und ohne vollständige Browserkennung. Dient als Nachweis nach Art. 7 Abs. 1 DSGVO.', 'dsap-cookie' ); ?></p></td>
					</tr>
				</table>

				</div><!-- Ende Reiter Betrieb -->

				<div class="dsapc-tafel" data-dsapc-tafel="aussehen">
				<h2><?php esc_html_e( 'Aussehen', 'dsap-cookie' ); ?></h2>
				<?php
				$farbfund = get_transient( 'dsapc_farbfund' );
				if ( $farbfund ) {
					delete_transient( 'dsapc_farbfund' );
					if ( ! empty( $farbfund['quelle'] ) ) {
						echo '<div class="notice notice-success inline"><p>'
							. sprintf(
								/* translators: 1: Quelle, 2: Akzentfarbe. */
								esc_html__( 'Farben übernommen aus: %1$s. Akzentfarbe %2$s, die Hover-Farbe wurde daraus berechnet.', 'dsap-cookie' ),
								esc_html( $farbfund['quelle'] ),
								'<code>' . esc_html( $farbfund['akzent'] ) . '</code>'
							) . '</p></div>';
					} else {
						echo '<div class="notice notice-warning inline"><p>'
							. esc_html__( 'In Elementor und im Theme war keine Akzentfarbe zu finden. Bitte von Hand eintragen.', 'dsap-cookie' )
							. '</p></div>';
					}
				}
				$farbknopf = wp_nonce_url( admin_url( 'options-general.php?page=dsap-cookie&dsapc_farben=1' ), 'dsapc_farben' );
				?>
				<p>
					<a href="<?php echo esc_url( $farbknopf ); ?>" class="button"><?php esc_html_e( 'Farben aus der Website übernehmen', 'dsap-cookie' ); ?></a>
					<span class="description">
						<?php esc_html_e( 'Holt die Akzentfarbe aus den globalen Farben von Elementor, sonst aus den Theme-Einstellungen. Die Hover-Farbe wird automatisch um 22 Prozent abgedunkelt.', 'dsap-cookie' ); ?>
					</span>
				</p>
				<table class="form-table" role="presentation">
					<?php
					$farben = array(
						'akzent'        => __( 'Akzentfarbe', 'dsap-cookie' ),
						'akzent_dunkel' => __( 'Akzentfarbe beim Überfahren', 'dsap-cookie' ),
						'dunkel'        => __( 'Textfarbe', 'dsap-cookie' ),
						'hell'          => __( 'Hintergrund', 'dsap-cookie' ),
					);
					foreach ( $farben as $k => $label ) :
						$feld = 'dsapc-farbe-' . $k;
						?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $feld ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td>
								<?php
								/*
								 * Zwei Felder, die sich gegenseitig nachziehen. Das Textfeld
								 * ist das, was gespeichert wird, das Farbquadrat bedient es nur.
								 *
								 * ⛔ Vorher stand hier nur ein Farbquadrat und daneben der Wert
								 * als grauer Text. Simone hat versucht, dort einen Farbcode
								 * einzutippen, und nichts wurde gespeichert (11.12.2026).
								 */
								?>
								<input type="color" value="<?php echo esc_attr( $e[ $k ] ); ?>"
									data-dsapc-waehler="<?php echo esc_attr( $feld ); ?>"
									aria-label="<?php esc_attr_e( 'Farbe auswählen', 'dsap-cookie' ); ?>"
									style="vertical-align:middle;width:46px;height:34px;padding:2px">
								<input type="text" id="<?php echo esc_attr( $feld ); ?>"
									name="<?php echo esc_attr( $n . '[' . $k . ']' ); ?>"
									value="<?php echo esc_attr( $e[ $k ] ); ?>"
									class="code" size="10" maxlength="7"
									placeholder="#rrggbb"
									style="vertical-align:middle;text-transform:lowercase">
								<?php if ( 'akzent_dunkel' === $k ) : ?>
									<p class="description"><?php esc_html_e( 'Muss dunkler sein als die Akzentfarbe. Farbcode von Hand eintragen oder das Quadrat benutzen, beides wird gespeichert.', 'dsap-cookie' ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					<script>
					/* Farbquadrat und Textfeld gleichziehen, in beide Richtungen. */
					document.querySelectorAll( '[data-dsapc-waehler]' ).forEach( function ( w ) {
						var feld = document.getElementById( w.getAttribute( 'data-dsapc-waehler' ) );
						if ( ! feld ) { return; }
						w.addEventListener( 'input', function () { feld.value = w.value; } );
						feld.addEventListener( 'input', function () {
							var v = feld.value.trim();
							if ( v.charAt( 0 ) !== '#' ) { v = '#' + v; }
							if ( /^#[0-9a-fA-F]{6}$/.test( v ) ) { w.value = v; }
						} );
					} );
					</script>
					<tr>
						<th scope="row"><?php esc_html_e( 'Logo', 'dsap-cookie' ); ?></th>
						<td><input type="url" class="large-text" name="<?php echo esc_attr( $n ); ?>[logo]" value="<?php echo esc_attr( $e['logo'] ); ?>" placeholder="https://">
						<p class="description"><?php esc_html_e( 'Adresse des Logos aus der Mediathek. Leer lassen, wenn kein Logo erscheinen soll.', 'dsap-cookie' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Symbol unten links', 'dsap-cookie' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[widget]" value="1" <?php checked( $e['widget'] ); ?>>
						<?php esc_html_e( 'Rundes Symbol zum nachträglichen Ändern anzeigen', 'dsap-cookie' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '"Alle akzeptieren" hervorheben', 'dsap-cookie' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[akzept_hervorheben]" value="1" <?php checked( $e['akzept_hervorheben'] ); ?>>
						<?php esc_html_e( '"Alle akzeptieren" gefüllt, die übrigen Knöpfe mit Rahmen', 'dsap-cookie' ); ?></label>
						<p class="description"><strong><?php esc_html_e( 'Wichtig:', 'dsap-cookie' ); ?></strong>
						<?php esc_html_e( 'Alle Knöpfe bleiben gleich groß, an derselben Stelle und in derselben Farbe. Der Ablehnen-Knopf wird nur als Rahmen gezeichnet, nie grau oder blass. Nach Art. 7 DSGVO muss Ablehnen genauso leicht sein wie Zustimmen, ein abgewerteter Ablehnen-Knopf ist der häufigste Abmahngrund.', 'dsap-cookie' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Gruppen schon auf der ersten Ebene', 'dsap-cookie' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[einstieg_gruppen]" value="1" <?php checked( $e['einstieg_gruppen'] ); ?>>
						<?php esc_html_e( 'Die vier Gruppen gleich im ersten Fenster zum Ankreuzen zeigen', 'dsap-cookie' ); ?></label>
						<p class="description"><?php esc_html_e( 'Aus: schlankes Fenster mit zwei gleichwertigen Knöpfen, Auswahl auf der zweiten Ebene. An: zusätzlich ein dritter Knopf "Einwilligung speichern", der genau die angekreuzten Gruppen übernimmt.', 'dsap-cookie' ); ?></p></td>
					</tr>
				</table>

				</div><!-- Ende Reiter Aussehen -->

				<div class="dsapc-tafel" data-dsapc-tafel="dienste">
				<h2><?php esc_html_e( 'Pflichtseiten', 'dsap-cookie' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$pflicht = array(
						'datenschutz_id' => __( 'Datenschutzerklärung', 'dsap-cookie' ),
						'impressum_id'   => __( 'Impressum', 'dsap-cookie' ),
					);
					foreach ( $pflicht as $k => $label ) :
						?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td>
								<select name="<?php echo esc_attr( $n . '[' . $k . ']' ); ?>">
									<option value="0"><?php esc_html_e( 'nicht verlinkt', 'dsap-cookie' ); ?></option>
									<?php foreach ( $seiten as $s ) : ?>
										<option value="<?php echo esc_attr( $s->ID ); ?>" <?php selected( (int) $e[ $k ], (int) $s->ID ); ?>>
											<?php echo esc_html( $s->post_title ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<p class="description">
					<?php esc_html_e( 'Auf diesen beiden Seiten öffnet sich der Hinweis nicht von selbst, damit die Texte vor der Entscheidung lesbar sind.', 'dsap-cookie' ); ?>
				</p>

				<h2><?php esc_html_e( 'Dienste auf dieser Website', 'dsap-cookie' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Nur das ankreuzen, was tatsächlich eingebunden ist. Nicht raten, sondern im Netzwerkmitschnitt nachsehen.', 'dsap-cookie' ); ?>
				</p>
				<?php foreach ( $gruppen as $gid => $gruppe ) : ?>
					<h3><?php echo esc_html( $gruppe['name'] ); ?></h3>
					<fieldset>
						<?php
						foreach ( $katalog as $id => $dienst ) :
							if ( $dienst['gruppe'] !== $gid ) {
								continue;
							}
							$fest = ! empty( $dienst['immer_aktiv'] );
							?>
							<label style="display:block;margin:.3em 0">
								<input type="checkbox" name="<?php echo esc_attr( $n ); ?>[dienste][]"
									value="<?php echo esc_attr( $id ); ?>"
									<?php checked( $fest || in_array( $id, (array) $e['dienste'], true ) ); ?>
									<?php disabled( $fest ); ?>>
								<?php echo esc_html( $dienst['name'] ); ?>
								<?php if ( $fest ) : ?>
									<em><?php esc_html_e( '(immer aktiv)', 'dsap-cookie' ); ?></em>
									<input type="hidden" name="<?php echo esc_attr( $n ); ?>[dienste][]" value="<?php echo esc_attr( $id ); ?>">
								<?php endif; ?>
								<?php if ( ! empty( $dienst['hinweis'] ) ) : ?>
									<span class="description"> <?php echo esc_html( $dienst['hinweis'] ); ?></span>
								<?php endif; ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
				<?php endforeach; ?>

				<h3><?php esc_html_e( 'Dienste, die der Katalog nicht kennt', 'dsap-cookie' ); ?></h3>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Eigene Dienste', 'dsap-cookie' ); ?></th>
						<td>
							<textarea class="large-text code" rows="4" name="<?php echo esc_attr( $n ); ?>[eigene_dienste]" placeholder="beispiel.de | Beispiel-Dienst | medien | Beispiel GmbH"><?php echo esc_textarea( $e['eigene_dienste'] ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'Eine Zeile je Dienst: Hostname | Name | Gruppe | Anbieter. Gruppe ist statistik, marketing oder medien. Diese Dienste erscheinen im Hinweis und werden genauso gesperrt wie die aus dem Katalog.', 'dsap-cookie' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Server ignorieren', 'dsap-cookie' ); ?></th>
						<td>
							<textarea class="large-text code" rows="2" name="<?php echo esc_attr( $n ); ?>[ignorierte_hosts]" placeholder="server.hoster.de"><?php echo esc_textarea( $e['ignorierte_hosts'] ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'Hostnamen, die die Prüfung nicht mehr melden soll, etwa der interne Name des eigenen Servers. Durch Komma oder Zeilenumbruch getrennt.', 'dsap-cookie' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Google-Tag', 'dsap-cookie' ); ?></h2>
				<div class="notice notice-info inline" style="margin:12px 0">
					<p>
						<strong><?php esc_html_e( 'Dieses Feld bleibt in den meisten Fällen absichtlich leer.', 'dsap-cookie' ); ?></strong><br>
						<?php esc_html_e( 'Der Google-Tag ist auf fast allen Websites bereits eingebaut, über das Theme, Rank Math oder den Google Tag Manager. Dann muss er hier nicht noch einmal eingetragen werden. Es reicht, bei den Diensten "Google Analytics" anzukreuzen, damit das Plugin den vorhandenen Tag bis zur Einwilligung zurückhält.', 'dsap-cookie' ); ?><br>
						<?php esc_html_e( 'Eine Mess-ID gehört nur dann hier hinein, wenn die Website noch gar keinen Google-Tag hat und das Plugin ihn selbst laden soll.', 'dsap-cookie' ); ?><br>
						<em><?php esc_html_e( 'Ein leeres Feld ist also kein Versäumnis, sondern der Normalfall.', 'dsap-cookie' ); ?></em>
					</p>
				</div>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Mess-ID', 'dsap-cookie' ); ?></th>
						<td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[mess_id]" value="<?php echo esc_attr( $e['mess_id'] ); ?>" placeholder="<?php esc_attr_e( 'leer lassen, wenn der Tag schon in der Website steckt', 'dsap-cookie' ); ?>">
						<p class="description"><?php esc_html_e( 'Nur ausfüllen, wenn die Website noch keinen Google-Tag hat. Der Tag lädt dann erst nach Einwilligung.', 'dsap-cookie' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Nur auf diesen Adressen', 'dsap-cookie' ); ?></th>
						<td><input type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[live_hosts]" value="<?php echo esc_attr( $e['live_hosts'] ); ?>" placeholder="kunde.de, www.kunde.de">
						<p class="description"><?php esc_html_e( 'Durch Komma getrennt. Auf Test- und Vorschauadressen schweigt der Tag dann. Leer bedeutet überall.', 'dsap-cookie' ); ?></p></td>
					</tr>
				</table>

				</div><!-- Ende Reiter Seiten & Dienste -->

				<?php // Der Speichern-Knopf steht ausserhalb der Tafeln und ist damit immer sichtbar. ?>
				<?php submit_button( __( 'Einstellungen speichern', 'dsap-cookie' ) ); ?>
			</form>

			<div class="dsapc-tafel" data-dsapc-tafel="pruefung">
			<h2><?php esc_html_e( 'Prüfung der Website', 'dsap-cookie' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Geht die Startseite, alle Seiten aus den Menüs, Kontakt, Impressum, Datenschutz und den neuesten Beitrag durch und sieht nach, welche fremden Server dort wirklich etwas nachladen. Gefundene Dienste werden gleich angekreuzt, es muss niemand auswendig wissen, was eingebunden ist.', 'dsap-cookie' ); ?>
			</p>
			<?php
			$scan = get_transient( 'dsapc_scanergebnis' );
			if ( $scan ) {
				delete_transient( 'dsapc_scanergebnis' );
				$neu      = isset( $scan['_neu'] ) ? $scan['_neu'] : array();
				$ergaenzt = isset( $scan['_ergaenzt'] ) ? $scan['_ergaenzt'] : array();

				if ( $ergaenzt ) {
					echo '<div class="notice notice-info inline"><p><strong>'
						. esc_html__( 'Neu in den Katalog aufgenommen:', 'dsap-cookie' ) . '</strong> '
						. esc_html( implode( ', ', $ergaenzt ) ) . '. '
						. esc_html__( 'Diese Server waren unbekannt und stehen jetzt unter "Seiten & Dienste" bei den eigenen Diensten. Dort lassen sich Name, Gruppe und Anbieter anpassen.', 'dsap-cookie' )
						. '</p></div>';
				}
				if ( $neu ) {
					echo '<div class="notice notice-success inline"><p><strong>'
						. esc_html__( 'Automatisch angekreuzt:', 'dsap-cookie' ) . '</strong> '
						. esc_html( implode( ', ', $neu ) ) . '.</p></div>';
				}

				if ( ! empty( $scan['fehler'] ) && empty( $scan['geprueft'] ) ) {
					echo '<div class="notice notice-error inline"><p>' . esc_html( $scan['fehler'] ) . '</p></div>';
				} else {
					echo '<p class="description">'
						. esc_html( sprintf( /* translators: %d: Anzahl geprüfter Seiten. */ __( 'Geprüfte Seiten: %d', 'dsap-cookie' ), count( $scan['geprueft'] ) ) )
						. ' &ndash; ' . esc_html( implode( ', ', array_keys( $scan['geprueft'] ) ) ) . '</p>';

					if ( ! empty( $scan['ungedeckt'] ) ) {
						echo '<div class="notice notice-error inline"><p><strong>'
							. esc_html__( 'Diese Server laden etwas nach, ohne dass ein Dienst dafür angekreuzt ist:', 'dsap-cookie' )
							. '</strong></p><ul style="list-style:disc;margin-left:22px">';
						foreach ( $scan['ungedeckt'] as $host => $info ) {
							echo '<li><code>' . esc_html( $host ) . '</code> '
								. '<em>' . esc_html( sprintf( /* translators: %s: Seitennamen. */ __( 'gefunden auf: %s', 'dsap-cookie' ), implode( ', ', $info['wo'] ) ) ) . '</em><br>';
							if ( $info['dienst'] ) {
								$kat = DSAPC_Dienste::katalog();
								printf(
									/* translators: %s: Name des Dienstes. */
									esc_html__( 'Dienst "%s" oben ankreuzen.', 'dsap-cookie' ),
									esc_html( $kat[ $info['dienst'] ]['name'] )
								);
							} else {
								echo esc_html__( 'Nicht im Katalog. Entweder oben bei "Eigene Dienste" eintragen, Beispiel:', 'dsap-cookie' )
									. ' <code>' . esc_html( $host ) . ' | ' . esc_html( $host ) . ' | medien</code> '
									. esc_html__( 'oder, wenn es der eigene Server unter anderem Namen ist, bei "Server ignorieren" eintragen.', 'dsap-cookie' );
							}
							echo '</li>';
						}
						echo '</ul></div>';
					}

					if ( ! empty( $scan['gedeckt'] ) ) {
						$namen = array();
						foreach ( $scan['gedeckt'] as $info ) {
							$namen[] = $info['dienst'];
						}
						echo '<div class="notice notice-success inline"><p><strong>'
							. esc_html__( 'Erkannt und bis zur Einwilligung gesperrt:', 'dsap-cookie' ) . '</strong> '
							. esc_html( implode( ', ', array_unique( $namen ) ) ) . '</p></div>';
					}

					if ( empty( $scan['ungedeckt'] ) && empty( $scan['gedeckt'] ) ) {
						echo '<div class="notice notice-success inline"><p>'
							. esc_html__( 'Keine der geprüften Seiten lädt etwas von einem fremden Server. So soll es vor der Einwilligung aussehen.', 'dsap-cookie' )
							. '</p></div>';
					}

					if ( ! empty( $scan['fehler'] ) ) {
						echo '<p class="description">' . esc_html__( 'Nicht erreichbar:', 'dsap-cookie' ) . ' ' . esc_html( $scan['fehler'] ) . '</p>';
					}
				}
			}
			$scanknopf = wp_nonce_url( admin_url( 'options-general.php?page=dsap-cookie&dsapc_scan=1' ), 'dsapc_scan' );
			?>
			<p><a href="<?php echo esc_url( $scanknopf ); ?>" class="button button-primary"><?php esc_html_e( 'Website jetzt prüfen und Dienste übernehmen', 'dsap-cookie' ); ?></a></p>

			<?php $cs = DSAPC_Cache::status(); ?>
			<?php if ( $cs['zeit'] ) : ?>
				<p class="description">
					<?php
					printf(
						/* translators: 1: Zeitpunkt, 2: Liste der Zwischenspeicher. */
						esc_html__( 'Zwischenspeicher zuletzt geleert am %1$s: %2$s', 'dsap-cookie' ),
						esc_html( wp_date( 'd.m.Y H:i', $cs['zeit'] ) ),
						esc_html( $cs['was'] ? implode( ', ', $cs['was'] ) : __( 'keiner gefunden', 'dsap-cookie' ) )
					);
					?>
				</p>
			<?php endif; ?>

			</div><!-- Ende Reiter Prüfung -->

			<div class="dsapc-tafel" data-dsapc-tafel="technik">
			<h2><?php esc_html_e( 'Selbstaktualisierung', 'dsap-cookie' ); ?></h2>
			<?php
			// Nichts mehr auszufuehren, die Auftraege wurden oben erledigt.
			$jetztergebnis = get_transient( 'dsapc_jetztergebnis' );
			if ( $jetztergebnis ) {
				delete_transient( 'dsapc_jetztergebnis' );
				$art = 'erfolg' === $jetztergebnis['lage'] ? 'success' : ( 'fehler' === $jetztergebnis['lage'] ? 'error' : 'warning' );
				echo '<div class="notice notice-' . esc_attr( $art ) . ' inline"><p><strong>'
					. esc_html( $jetztergebnis['text'] ) . '</strong></p></div>';
			}

			/*
			 * Knopf, der die neueste Fassung sofort holt und einspielt.
			 * Simone, 11.12.2026: "Ich will eine Aktualisierung, die ich manuell
			 * anstoßen kann, während wir an dem Plugin arbeiten."
			 */
			$jetztknopf = wp_nonce_url( admin_url( 'options-general.php?page=dsap-cookie&dsapc_jetzt=1' ), 'dsapc_jetzt' );
			?>
			<p>
				<a href="<?php echo esc_url( $jetztknopf ); ?>" class="button button-primary button-hero"><?php esc_html_e( 'Jetzt auf die neueste Fassung aktualisieren', 'dsap-cookie' ); ?></a>
			</p>
			<p class="description">
				<?php esc_html_e( 'Holt die neueste Fassung von GitHub und spielt sie sofort ein. Kein Umweg über die Plugin-Seite, kein Warten, kein Hochladen.', 'dsap-cookie' ); ?>
			</p>
			<?php
			$st     = DSAPC_Aktualisierung::status();
			$knopf  = wp_nonce_url( admin_url( 'options-general.php?page=dsap-cookie&dsapc_pruefen=1' ), 'dsapc_pruefen' );
			$ok     = 'ok' === $st['lage'];
			$nie    = 0 === $st['zeit'];
			?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Verbindung zu GitHub', 'dsap-cookie' ); ?></th>
					<td>
						<?php if ( $nie ) : ?>
							<span style="color:#996800">&#9679; <?php esc_html_e( 'noch nie geprüft', 'dsap-cookie' ); ?></span>
							<p class="description"><?php esc_html_e( 'Einmal auf "Jetzt prüfen" klicken. Danach läuft es von selbst, zweimal täglich.', 'dsap-cookie' ); ?></p>
						<?php elseif ( $ok ) : ?>
							<span style="color:#007017">&#9679; <?php esc_html_e( 'erreichbar', 'dsap-cookie' ); ?></span>
							<p class="description">
								<?php
								printf(
									/* translators: 1: Zeitpunkt, 2: gefundene Fassungsnummer. */
									esc_html__( 'Zuletzt geprüft am %1$s. Neueste Fassung auf GitHub: %2$s', 'dsap-cookie' ),
									esc_html( wp_date( 'd.m.Y H:i', $st['zeit'] ) ),
									esc_html( $st['hinweis'] )
								);
								?>
							</p>
						<?php else : ?>
							<span style="color:#b32d2e">&#9679; <strong><?php esc_html_e( 'nicht erreichbar', 'dsap-cookie' ); ?></strong></span>
							<p class="description">
								<?php
								printf(
									/* translators: 1: Zeitpunkt, 2: Fehlertext. */
									esc_html__( 'Letzter Versuch am %1$s: %2$s', 'dsap-cookie' ),
									esc_html( wp_date( 'd.m.Y H:i', $st['zeit'] ) ),
									esc_html( $st['hinweis'] )
								);
								?>
								<br><strong><?php esc_html_e( 'Solange das hier rot steht, kommt keine Aktualisierung auf dieser Website an.', 'dsap-cookie' ); ?></strong>
								<?php esc_html_e( 'Meist sperrt der Server ausgehende Verbindungen. Beim Hoster nachfragen, ob api.github.com freigegeben werden kann.', 'dsap-cookie' ); ?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Installierte Fassung', 'dsap-cookie' ); ?></th>
					<td><code><?php echo esc_html( $st['installiert'] ); ?></code></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Automatik', 'dsap-cookie' ); ?></th>
					<td>
						<?php if ( $st['automatik'] ) : ?>
							<span style="color:#007017">&#9679; <?php esc_html_e( 'eingeschaltet, es muss sich niemand anmelden', 'dsap-cookie' ); ?></span>
						<?php else : ?>
							<span style="color:#b32d2e">&#9679; <?php esc_html_e( 'ausgeschaltet, Aktualisierungen müssten von Hand bestätigt werden', 'dsap-cookie' ); ?></span>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Auslieferung', 'dsap-cookie' ); ?></th>
					<td>
						<?php if ( $st['eigene'] ) : ?>
							<?php esc_html_e( 'Eigene Website, bekommt jede Fassung sofort.', 'dsap-cookie' ); ?>
						<?php else : ?>
							<?php
							printf(
								/* translators: %d: Anzahl der Tage. */
								esc_html__( 'Kundenwebsite, bekommt eine neue Fassung %d Tage nach der Veröffentlichung.', 'dsap-cookie' ),
								(int) $st['staffel']
							);
							?>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<p><a href="<?php echo esc_url( $knopf ); ?>" class="button"><?php esc_html_e( 'Jetzt prüfen', 'dsap-cookie' ); ?></a></p>

			<h2 style="margin-top:28px"><?php esc_html_e( 'Nachweis', 'dsap-cookie' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %d: Anzahl der gespeicherten Einwilligungen. */
					esc_html__( 'Gespeicherte Entscheidungen: %d', 'dsap-cookie' ),
					(int) DSAPC_Nachweis::anzahl()
				);
				?>
				<?php esc_html_e( 'Fassung der Dienstliste:', 'dsap-cookie' ); ?>
				<code><?php echo esc_html( DSAPC_Dienste::fassung() ); ?></code>
			</p>
			<p class="description">
				<?php esc_html_e( 'Ändert sich die Liste der Dienste, ändert sich die Fassung und alle Besucher werden erneut gefragt. Das ist so gewollt, eine alte Einwilligung gilt nicht für eine neue Liste.', 'dsap-cookie' ); ?>
			</p>
			</div><!-- Ende Reiter Aktualisierung & Nachweis -->

			<style>
				.dsapc-tafel { display: none; }
				.dsapc-tafel.dsapc-offen { display: block; }
				.dsapc-tafel > h2:first-child { margin-top: 0; }
			</style>
			<script>
			( function () {
				var reiter = document.querySelectorAll( '[data-dsapc-reiter]' );
				var tafeln = document.querySelectorAll( '[data-dsapc-tafel]' );
				if ( ! reiter.length || ! tafeln.length ) { return; }

				// Auf diesen Reitern gibt es nichts zu speichern, der Knopf verschwindet.
				var ohneSpeichern = [ 'pruefung', 'technik' ];
				var speichern = document.querySelector( 'form p.submit' );

				function zeigen( name ) {
					tafeln.forEach( function ( t ) {
						t.classList.toggle( 'dsapc-offen', t.getAttribute( 'data-dsapc-tafel' ) === name );
					} );
					reiter.forEach( function ( r ) {
						r.classList.toggle( 'nav-tab-active', r.getAttribute( 'data-dsapc-reiter' ) === name );
					} );
					if ( speichern ) {
						speichern.style.display = ohneSpeichern.indexOf( name ) === -1 ? '' : 'none';
					}
					try { window.sessionStorage.setItem( 'dsapc_reiter', name ); } catch ( e ) {}
				}

				reiter.forEach( function ( r ) {
					r.addEventListener( 'click', function ( e ) {
						e.preventDefault();
						zeigen( r.getAttribute( 'data-dsapc-reiter' ) );
					} );
				} );

				// Nach dem Speichern oder einer Pruefung denselben Reiter wieder zeigen.
				var start = '';
				if ( window.location.hash ) {
					start = window.location.hash.replace( '#dsapc-', '' );
				}
				if ( ! start ) {
					try { start = window.sessionStorage.getItem( 'dsapc_reiter' ) || ''; } catch ( e ) {}
				}
				var suchstring = window.location.search;
				if ( suchstring.indexOf( 'dsapc_scan' ) !== -1 ) { start = 'pruefung'; }
				if ( suchstring.indexOf( 'dsapc_jetzt' ) !== -1 || suchstring.indexOf( 'dsapc_pruefen' ) !== -1 ) { start = 'technik'; }
				if ( suchstring.indexOf( 'dsapc_farben' ) !== -1 ) { start = 'aussehen'; }

				var gueltig = false;
				tafeln.forEach( function ( t ) {
					if ( t.getAttribute( 'data-dsapc-tafel' ) === start ) { gueltig = true; }
				} );
				zeigen( gueltig ? start : 'betrieb' );
			} )();
			</script>
		</div>
		<?php
	}
}
