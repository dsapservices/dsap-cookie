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
			if ( isset( $eingabe[ $farbe ] ) ) {
				$wert = sanitize_hex_color( $eingabe[ $farbe ] );
				if ( $wert ) {
					$neu[ $farbe ] = $wert;
				}
			}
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

			<form method="post" action="options.php">
				<?php settings_fields( 'dsapc_gruppe' ); ?>
				<?php $n = self::OPTION; ?>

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

				<h2><?php esc_html_e( 'Aussehen', 'dsap-cookie' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$farben = array(
						'akzent'        => __( 'Akzentfarbe', 'dsap-cookie' ),
						'akzent_dunkel' => __( 'Akzentfarbe beim Überfahren', 'dsap-cookie' ),
						'dunkel'        => __( 'Textfarbe', 'dsap-cookie' ),
						'hell'          => __( 'Hintergrund', 'dsap-cookie' ),
					);
					foreach ( $farben as $k => $label ) :
						?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td><input type="color" name="<?php echo esc_attr( $n . '[' . $k . ']' ); ?>" value="<?php echo esc_attr( $e[ $k ] ); ?>">
								<code><?php echo esc_html( $e[ $k ] ); ?></code>
								<?php if ( 'akzent_dunkel' === $k ) : ?>
									<p class="description"><?php esc_html_e( 'Muss dunkler sein als die Akzentfarbe.', 'dsap-cookie' ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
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

				<h2><?php esc_html_e( 'Google-Tag', 'dsap-cookie' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Mess-ID', 'dsap-cookie' ); ?></th>
						<td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[mess_id]" value="<?php echo esc_attr( $e['mess_id'] ); ?>" placeholder="G-XXXXXXXXXX">
						<p class="description"><?php esc_html_e( 'Leer lassen, wenn kein Google-Tag eingebunden werden soll. Der Tag lädt erst nach Einwilligung.', 'dsap-cookie' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Nur auf diesen Adressen', 'dsap-cookie' ); ?></th>
						<td><input type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[live_hosts]" value="<?php echo esc_attr( $e['live_hosts'] ); ?>" placeholder="kunde.de, www.kunde.de">
						<p class="description"><?php esc_html_e( 'Durch Komma getrennt. Auf Test- und Vorschauadressen schweigt der Tag dann. Leer bedeutet überall.', 'dsap-cookie' ); ?></p></td>
					</tr>
				</table>

				<?php submit_button( __( 'Einstellungen speichern', 'dsap-cookie' ) ); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Prüfung der Seite', 'dsap-cookie' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Holt die Startseite und sieht nach, welche fremden Server sie anspricht. Deckt den gefährlichsten Fehler auf, nämlich dass der Hinweis um Erlaubnis fragt, aber nichts zurückhält, weil ein Dienst nicht angekreuzt ist.', 'dsap-cookie' ); ?>
			</p>
			<?php
			if ( isset( $_GET['dsapc_scan'] ) && check_admin_referer( 'dsapc_scan' ) ) {
				$scan = DSAPC_Dienste::scan();
				if ( ! empty( $scan['fehler'] ) ) {
					echo '<div class="notice notice-error inline"><p>' . esc_html( $scan['fehler'] ) . '</p></div>';
				} elseif ( empty( $scan['gefunden'] ) ) {
					echo '<div class="notice notice-success inline"><p>'
						. esc_html__( 'Die Startseite spricht keinen fremden Server an. So soll es vor der Einwilligung aussehen.', 'dsap-cookie' )
						. '</p></div>';
				} else {
					if ( ! empty( $scan['ungedeckt'] ) ) {
						echo '<div class="notice notice-error inline"><p><strong>'
							. esc_html__( 'Diese Server werden angesprochen, ohne dass ein Dienst dafür angekreuzt ist:', 'dsap-cookie' )
							. '</strong></p><ul style="list-style:disc;margin-left:22px">';
						foreach ( $scan['ungedeckt'] as $host => $id ) {
							echo '<li><code>' . esc_html( $host ) . '</code>';
							if ( $id ) {
								printf(
									/* translators: %s: Name des Dienstes. */
									' &rarr; ' . esc_html__( 'Dienst "%s" ankreuzen', 'dsap-cookie' ),
									esc_html( DSAPC_Dienste::katalog()[ $id ]['name'] )
								);
							} else {
								echo ' &rarr; ' . esc_html__( 'im Katalog nicht bekannt, muss ergänzt werden', 'dsap-cookie' );
							}
							echo '</li>';
						}
						echo '</ul></div>';
					}
					if ( ! empty( $scan['gedeckt'] ) ) {
						echo '<div class="notice notice-success inline"><p><strong>'
							. esc_html__( 'Richtig zugeordnet und gesperrt:', 'dsap-cookie' ) . '</strong> '
							. esc_html( implode( ', ', array_unique( $scan['gedeckt'] ) ) ) . '</p></div>';
					}
				}
			}
			$scanknopf = wp_nonce_url( admin_url( 'options-general.php?page=dsap-cookie&dsapc_scan=1' ), 'dsapc_scan' );
			?>
			<p><a href="<?php echo esc_url( $scanknopf ); ?>" class="button"><?php esc_html_e( 'Startseite jetzt prüfen', 'dsap-cookie' ); ?></a></p>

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

			<hr>
			<h2><?php esc_html_e( 'Selbstaktualisierung', 'dsap-cookie' ); ?></h2>
			<?php
			if ( isset( $_GET['dsapc_pruefen'] ) && check_admin_referer( 'dsapc_pruefen' ) ) {
				DSAPC_Aktualisierung::jetzt_pruefen();
			}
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

			<hr>
			<h2><?php esc_html_e( 'Nachweis', 'dsap-cookie' ); ?></h2>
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
		</div>
		<?php
	}
}
