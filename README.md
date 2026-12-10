# dsap-cookie

Einwilligungs-Plugin für WordPress-Kundenseiten. Nachbau unseres Cookie-Hinweises von den
Cloudflare-Seiten, damit auf allen Kundenwebsites dasselbe Muster erscheint. Im Backend heißt es
**Cookie Banner**. Keine Zugangsdaten im Repository.

Ersetzt Borlabs Cookie auf den Websites, die noch auf WordPress laufen.

## Was es kann

- Zwei Ebenen, vier feste Service-Gruppen (Essenziell, Statistik, Marketing, Externe Medien)
- Dienste-Verzeichnis mit allen Pflichtangaben je Dienst: Anbieter mit Sitz, Zweck, verarbeitete
  Daten, Cookies mit Laufzeit, Datenschutzerklärung, Drittland-Hinweis
- Sperre für eingebettete Inhalte (YouTube, Vimeo, Google Maps, Google Fonts). Vor der Einwilligung
  geht keine Anfrage an einen fremden Server. Greift auch bei Elementor, weil es am fertigen HTML
  ansetzt
- Google Consent Mode v2, Standard auf `denied`. Der Google-Tag lädt erst nach Einwilligung und
  nur auf den freigegebenen Adressen
- Nachweis nach Art. 7 Abs. 1 DSGVO in einer eigenen Tabelle, ohne IP-Adresse und ohne
  vollständige Browserkennung
- Setup-Modus: Nur angemeldete Administratoren sehen den Hinweis, bis er scharfgeschaltet wird
- Auf Datenschutzerklärung und Impressum öffnet er sich nicht von selbst
- Rundes Symbol unten links zum nachträglichen Ändern, jederzeit widerrufbar

## Fassungen

Jede Veröffentlichung trägt eine Nummer nach dem Muster `v1.2.3`. Der Arbeitsablauf bei einer
Änderung:

1. Code ändern, `Version` in `dsap-cookie.php` erhöhen, nach `main` pushen
2. Ein Etikett setzen: `git tag v1.2.3 && git push origin v1.2.3`
3. Der Arbeitsablauf baut die ZIP und legt sie als Veröffentlichung ab

Ab dann holen sich alle Installationen die Fassung selbst. Niemand muss sich irgendwo einloggen.

## Gestaffelte Auslieferung

Eine neue Fassung erreicht Kundenseiten erst **drei Tage** nach der Veröffentlichung. Unsere
eigenen Seiten (`DSAPC_EIGENE_HOSTS` in `dsap-cookie.php`) bekommen sie sofort. Geht etwas schief,
fällt es bei uns auf und nicht beim Kunden.

Endet der Name der Veröffentlichung auf `SOFORT`, entfällt die Wartezeit überall. Das ist für
Sicherheitslücken gedacht, nicht für Eiligkeit.

## Erstinstallation auf einer Website

Einmalig je Seite, danach läuft die Verteilung von selbst:

1. ZIP der neuesten Veröffentlichung herunterladen
2. Im Backend unter Plugins, Installieren, Plugin hochladen einspielen und aktivieren
3. Unter Einstellungen, Cookie Banner: Kürzel, Farben, Logo, Datenschutz- und Impressum-Seite
   setzen, die tatsächlich eingebundenen Dienste ankreuzen
4. Mit eingeschaltetem Setup-Modus prüfen
5. Setup-Modus aus, Hinweis ein, im nicht angemeldeten Fenster gegenprüfen

Das Plugin schaltet die automatische Aktualisierung beim Aktivieren für sich selbst ein.

## Abnahme vor dem Scharfschalten

1. Frisches Fenster ohne gespeicherte Einwilligung, Netzwerkmitschnitt, fünf Sekunden warten.
   Erwartung: nur die eigene Domain
2. Dasselbe auf allen Unterseiten mit Video, Karte, Formular
3. Nach „Alle akzeptieren" erneut mitschneiden: Es darf nur auftauchen, was im Hinweis steht
4. Beide Knöpfe der ersten Ebene gleich groß und gleich farbig, am Rechner und bei 390 Pixeln
5. Tastatur: Tabulator bleibt im Fenster, Escape schließt, Symbol unten links öffnet erneut
6. Datenschutzerklärung und Impressum im frischen Fenster: kein Hinweis davor
7. Nach einer Entscheidung ein Eintrag in der Tabelle `<präfix>_dsapc_einwilligung`
8. Jeder Dienst im Hinweis ist in der Datenschutzerklärung beschrieben

## Eigene Dienste ergänzen

```php
add_filter( 'dsapc_dienste', function ( $katalog ) {
	$katalog['beispiel'] = array(
		'gruppe'      => 'medien',
		'name'        => 'Beispiel',
		'anbieter'    => 'Beispiel GmbH',
		'anschrift'   => 'Musterweg 1, 12345 Musterstadt',
		'zweck'       => 'Wofür der Dienst da ist.',
		'daten'       => 'Welche Daten verarbeitet werden.',
		'cookies'     => 'name (Laufzeit)',
		'datenschutz' => 'https://beispiel.de/datenschutz',
		'drittland'   => '',
		'hosts'       => array( 'beispiel.de' ),
	);
	return $katalog;
} );
```

Kommt ein Dienst dazu oder fällt einer weg, ändert sich die Fassung der Dienstliste automatisch
und alle Besucher werden erneut gefragt. Das ist so gewollt, eine alte Einwilligung gilt nicht
für eine neue Liste.
