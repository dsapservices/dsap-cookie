/*
 * Cookie Banner, Ablauflogik.
 *
 * Grundregeln (Hausstandard):
 * - Vor der Einwilligung geht keine Anfrage an einen fremden Server.
 * - Ablehnen ist genauso leicht wie Zustimmen.
 * - Nichts ist vorangekreuzt ausser Essenziell, und das ist gesperrt.
 * - Schliessen ohne Entscheidung ist keine Einwilligung.
 *
 * ⛔ Wichtig: Dieses Skript darf NICHT voraussetzen, dass das Markup schon im
 * Dokument steht. WordPress gibt Skripte im Fussbereich mit Prioritaet 20 aus,
 * unser Markup kommt spaeter. Am 11.12.2026 lief das Skript auf
 * makler-viechtach.de vor dem Markup, fand das Fenster nicht und brach
 * wirkungslos ab. Nichts oeffnete sich, auch nicht auf Knopfdruck, und in der
 * Fehlerkonsole stand nichts. Deshalb wird erst gestartet, wenn das Dokument
 * steht.
 */
( function () {
	'use strict';

	if ( typeof window.DSAPC === 'undefined' ) {
		return;
	}

	var K = window.DSAPC;
	var huelle = null;
	var letzterFokus = null;
	var SCHLUESSEL = K.kuerzel + '_einwilligung';
	var VERLAUF = K.kuerzel + '_einwilligung_verlauf';

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', starten );
	} else {
		starten();
	}

	/**
	 * Sucht das Fenster und haengt alles ein.
	 */
	function starten() {
		huelle = document.getElementById( 'zst' );
		if ( ! huelle ) {
			return;
		}

		huelle.addEventListener( 'click', aufKlickImFenster );
		huelle.addEventListener( 'change', aufGruppenwechsel );
		huelle.addEventListener( 'click', aufReiter );
		document.addEventListener( 'keydown', aufTaste );
		document.addEventListener( 'click', aufOeffnen );
		document.addEventListener( 'click', aufSperreLaden );

		var vorhanden = lesen();
		if ( vorhanden ) {
			anwenden( vorhanden.dienste || festeIds() );
		} else {
			anwenden( festeIds() );
			// Auf Datenschutzerklaerung und Impressum nicht von selbst oeffnen.
			if ( ! K.pflichtseite ) {
				oeffnen( 'start' );
			}
		}
	}

	/* ---------- Speicher ---------- */

	function lesen() {
		try {
			var roh = window.localStorage.getItem( SCHLUESSEL );
			if ( ! roh ) {
				return null;
			}
			var d = JSON.parse( roh );
			// Andere Fassung der Dienstliste: alte Entscheidung gilt nicht mehr.
			if ( d.fassung !== K.fassung ) {
				return null;
			}
			if ( d.zeit && ( Date.now() - new Date( d.zeit ).getTime() ) > K.tage * 864e5 ) {
				return null;
			}
			return d;
		} catch ( e ) {
			return null;
		}
	}

	function schreiben( art, dienste ) {
		var eintrag = {
			fassung: K.fassung,
			zeit: new Date().toISOString(),
			art: art,
			dienste: dienste,
			kennung: kennung()
		};
		try {
			window.localStorage.setItem( SCHLUESSEL, JSON.stringify( eintrag ) );
			var v = [];
			try {
				v = JSON.parse( window.localStorage.getItem( VERLAUF ) || '[]' );
			} catch ( e ) {
				v = [];
			}
			v.unshift( eintrag );
			window.localStorage.setItem( VERLAUF, JSON.stringify( v.slice( 0, 20 ) ) );
		} catch ( e ) {
			/* Gesperrter Speicher: alles laeuft weiter im Zustand nur essenziell. */
		}
		return eintrag;
	}

	function kennung() {
		try {
			var vorhanden = JSON.parse( window.localStorage.getItem( SCHLUESSEL ) || '{}' );
			if ( vorhanden && vorhanden.kennung ) {
				return vorhanden.kennung;
			}
		} catch ( e ) {}
		if ( window.crypto && window.crypto.randomUUID ) {
			return window.crypto.randomUUID();
		}
		return 'k-' + Date.now().toString( 36 ) + '-' + Math.random().toString( 36 ).slice( 2, 10 );
	}

	/* ---------- Wirkung ---------- */

	function alleIds() {
		return Object.keys( K.dienste );
	}

	function festeIds() {
		return alleIds().filter( function ( id ) {
			return K.dienste[ id ].fest;
		} );
	}

	function anwenden( dienste ) {
		document.documentElement.setAttribute( 'data-einwilligung', dienste.join( ' ' ) );

		var zustimmung = {};
		dienste.forEach( function ( id ) {
			( ( K.dienste[ id ] && K.dienste[ id ].consent ) || [] ).forEach( function ( signal ) {
				zustimmung[ signal ] = 'granted';
			} );
		} );
		if ( Object.keys( zustimmung ).length && typeof window.gtag === 'function' ) {
			window.gtag( 'consent', 'update', zustimmung );
		}

		if ( dienste.indexOf( 'google-analytics' ) !== -1 ) {
			googleTagLaden();
		}

		sperrenOeffnen( dienste );
		document.dispatchEvent( new CustomEvent( 'einwilligung', { detail: dienste } ) );
	}

	var tagGeladen = false;
	function googleTagLaden() {
		if ( tagGeladen || ! K.messId ) {
			return;
		}
		if ( K.liveHosts.length && K.liveHosts.indexOf( window.location.hostname ) === -1 ) {
			return;
		}
		tagGeladen = true;
		var s = document.createElement( 'script' );
		s.async = true;
		s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent( K.messId );
		document.head.appendChild( s );
		// Wichtig: arguments, nicht ein Array. Sonst verwirft Google jeden Befehl.
		window.gtag( 'js', new Date() );
		window.gtag( 'config', K.messId, { anonymize_ip: true } );
	}

	/* ---------- Gesperrte Inhalte ---------- */

	function sperrenOeffnen( dienste ) {
		document.querySelectorAll( '[data-sperre-dienst]' ).forEach( function ( feld ) {
			if ( dienste.indexOf( feld.getAttribute( 'data-sperre-dienst' ) ) !== -1 ) {
				sperreErsetzen( feld );
			}
		} );
		geparkteFreigeben( dienste );
	}

	/*
	 * Schaltet geparkte Skripte und Stylesheets scharf. Ein Skript mit
	 * type="text/plain" wird vom Browser nicht geladen. Erst der Austausch gegen
	 * ein echtes script-Element startet es.
	 */
	function geparkteFreigeben( dienste ) {
		document.querySelectorAll( 'script[data-zst-dienst]' ).forEach( function ( alt ) {
			if ( dienste.indexOf( alt.getAttribute( 'data-zst-dienst' ) ) === -1 ) {
				return;
			}
			var neu = document.createElement( 'script' );
			Array.prototype.forEach.call( alt.attributes, function ( a ) {
				if ( 'type' === a.name || 'data-zst-src' === a.name || 'data-zst-dienst' === a.name ) {
					return;
				}
				neu.setAttribute( a.name, a.value );
			} );
			var quelle = alt.getAttribute( 'data-zst-src' );
			if ( quelle ) {
				neu.src = quelle;
			} else {
				neu.text = alt.textContent;
			}
			if ( alt.parentNode ) {
				alt.parentNode.replaceChild( neu, alt );
			}
		} );

		document.querySelectorAll( 'link[data-zst-href]' ).forEach( function ( l ) {
			if ( dienste.indexOf( l.getAttribute( 'data-zst-dienst' ) ) === -1 ) {
				return;
			}
			l.setAttribute( 'href', l.getAttribute( 'data-zst-href' ) );
			l.removeAttribute( 'data-zst-href' );
		} );
	}

	function sperreErsetzen( feld ) {
		var roh = feld.getAttribute( 'data-sperre-markup' );
		var quelle = feld.getAttribute( 'data-sperre-quelle' );
		if ( ! roh ) {
			return;
		}
		var markup;
		try {
			markup = atob( roh ).replace( '%%QUELLE%%', quelle );
		} catch ( e ) {
			return;
		}
		var huelse = document.createElement( 'div' );
		huelse.innerHTML = markup;
		var neu = huelse.firstElementChild;
		if ( neu && feld.parentNode ) {
			feld.parentNode.replaceChild( neu, feld );
		}
	}

	function aufSperreLaden( e ) {
		var knopf = e.target.closest && e.target.closest( '[data-sperre-laden]' );
		if ( ! knopf ) {
			return;
		}
		var feld = knopf.closest( '[data-sperre-dienst]' );
		if ( feld ) {
			sperreErsetzen( feld );
		}
	}

	/* ---------- Nachweis ---------- */

	function melden( eintrag ) {
		if ( ! K.endpunkt ) {
			return;
		}
		try {
			fetch( K.endpunkt, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( {
					kennung: eintrag.kennung,
					art: eintrag.art,
					dienste: eintrag.dienste
				} ),
				keepalive: true
			} ).catch( function () {} );
		} catch ( e ) {
			/* Scheitert das Senden, schliesst der Hinweis trotzdem. */
		}
	}

	/* ---------- Fenster ---------- */

	function oeffnen( ebene ) {
		letzterFokus = document.activeElement;
		huelle.hidden = false;
		document.body.style.overflow = 'hidden';
		zeigeEbene( ebene || 'start' );
		kaestchenSetzen();
		verlaufZeichnen();
		var titel = huelle.querySelector( '[data-ebene="' + ( ebene || 'start' ) + '"] .zst-titel' );
		if ( titel ) {
			titel.focus();
		}
	}

	function schliessen() {
		huelle.hidden = true;
		document.body.style.overflow = '';
		if ( letzterFokus && letzterFokus.focus ) {
			letzterFokus.focus();
		}
	}

	/*
	 * Setzt die Kaestchen auf den Stand der gespeicherten Entscheidung.
	 *
	 * ⛔ Ohne das standen Statistik und Marketing beim Wiederoeffnen auf leer,
	 * obwohl der Besucher vorher "Alle akzeptieren" gedrueckt hatte. Das sieht
	 * aus, als waere nichts gespeichert worden, und wer dann auf "Auswahl
	 * speichern" drueckt, widerruft seine Einwilligung aus Versehen.
	 * Gefunden am 11.12.2026 auf makler-viechtach.de.
	 */
	function kaestchenSetzen() {
		var gespeichert = lesen();
		var aktiv = gespeichert && gespeichert.dienste ? gespeichert.dienste : festeIds();

		huelle.querySelectorAll( '[data-dienst]' ).forEach( function ( k ) {
			if ( k.disabled ) {
				return;
			}
			k.checked = aktiv.indexOf( k.getAttribute( 'data-dienst' ) ) !== -1;
		} );

		// Eine Gruppe ist angehakt, wenn alle ihre Dienste zugelassen sind.
		huelle.querySelectorAll( '[data-gruppe]' ).forEach( function ( g ) {
			if ( g.disabled ) {
				return;
			}
			var gruppe = g.getAttribute( 'data-gruppe' );
			var kinder = huelle.querySelectorAll( '[data-dienst-gruppe="' + gruppe + '"]' );
			var alleAn = kinder.length > 0;
			kinder.forEach( function ( k ) {
				if ( ! k.checked ) {
					alleAn = false;
				}
			} );
			g.checked = alleAn;
		} );
	}

	function zeigeEbene( name ) {
		huelle.querySelectorAll( '[data-ebene]' ).forEach( function ( s ) {
			s.hidden = s.getAttribute( 'data-ebene' ) !== name;
		} );
	}

	function entscheiden( art, dienste ) {
		var eintrag = schreiben( art, dienste );
		anwenden( dienste );
		melden( eintrag );
		schliessen();
	}

	function gewaehlteDienste() {
		var gewaehlt = festeIds();
		huelle.querySelectorAll( '[data-dienst]' ).forEach( function ( kasten ) {
			var id = kasten.getAttribute( 'data-dienst' );
			if ( kasten.checked && gewaehlt.indexOf( id ) === -1 ) {
				gewaehlt.push( id );
			}
		} );
		return gewaehlt;
	}

	/* ---------- Bedienung ---------- */

	function aufKlickImFenster( e ) {
		var ziel = e.target.closest && e.target.closest( '[data-zst]' );
		if ( ! ziel ) {
			return;
		}
		var was = ziel.getAttribute( 'data-zst' );

		if ( 'alle' === was ) {
			entscheiden( 'alle', alleIds() );
		} else if ( 'essenziell' === was ) {
			entscheiden( 'essenziell', festeIds() );
		} else if ( 'speichern' === was ) {
			entscheiden( 'auswahl', gewaehlteDienste() );
		} else if ( 'details' === was ) {
			zeigeEbene( 'details' );
		} else if ( 'zurueck' === was ) {
			zeigeEbene( 'start' );
		} else if ( 'alle-waehlen' === was || 'alle-abwaehlen' === was ) {
			var an = 'alle-waehlen' === was;
			huelle.querySelectorAll( '[data-dienst]:not(:disabled), [data-gruppe]:not(:disabled)' ).forEach( function ( k ) {
				k.checked = an;
			} );
		}
	}

	// Die Gruppe kann auf beiden Ebenen stehen, deshalb beide gleichziehen.
	function aufGruppenwechsel( e ) {
		var gruppe = e.target.getAttribute && e.target.getAttribute( 'data-gruppe' );
		if ( ! gruppe ) {
			return;
		}
		huelle.querySelectorAll( '[data-gruppe="' + gruppe + '"]' ).forEach( function ( k ) {
			if ( k !== e.target && ! k.disabled ) {
				k.checked = e.target.checked;
			}
		} );
		huelle.querySelectorAll( '[data-dienst-gruppe="' + gruppe + '"]' ).forEach( function ( k ) {
			if ( ! k.disabled ) {
				k.checked = e.target.checked;
			}
		} );
	}

	function aufReiter( e ) {
		var reiter = e.target.closest && e.target.closest( '[data-reiter]' );
		if ( ! reiter ) {
			return;
		}
		var name = reiter.getAttribute( 'data-reiter' );
		huelle.querySelectorAll( '[data-reiter]' ).forEach( function ( r ) {
			r.setAttribute( 'aria-selected', String( r === reiter ) );
		} );
		huelle.querySelectorAll( '[data-tafel]' ).forEach( function ( t ) {
			t.hidden = t.getAttribute( 'data-tafel' ) !== name;
		} );
	}

	// Escape schliesst, gilt als "nur essenziell", nicht als Einwilligung.
	function aufTaste( e ) {
		if ( ! huelle || huelle.hidden ) {
			return;
		}
		if ( 'Escape' === e.key ) {
			schliessen();
		}
		if ( 'Tab' === e.key ) {
			fokusFangen( e );
		}
	}

	function fokusFangen( e ) {
		var felder = huelle.querySelectorAll( 'button, [href], input:not(:disabled), select, textarea, [tabindex]:not([tabindex="-1"])' );
		var sichtbar = Array.prototype.filter.call( felder, function ( f ) {
			return f.offsetParent !== null;
		} );
		if ( ! sichtbar.length ) {
			return;
		}
		var erstes = sichtbar[ 0 ];
		var letztes = sichtbar[ sichtbar.length - 1 ];
		if ( e.shiftKey && document.activeElement === erstes ) {
			e.preventDefault();
			letztes.focus();
		} else if ( ! e.shiftKey && document.activeElement === letztes ) {
			e.preventDefault();
			erstes.focus();
		}
	}

	// Symbol unten links und Fusszeilen-Knopf
	function aufOeffnen( e ) {
		if ( e.target.closest && e.target.closest( '[data-zst-oeffnen]' ) ) {
			e.preventDefault();
			oeffnen( 'details' );
		}
	}

	function verlaufZeichnen() {
		var feld = huelle.querySelector( '[data-zst-verlauf]' );
		if ( ! feld ) {
			return;
		}
		var v = [];
		try {
			v = JSON.parse( window.localStorage.getItem( VERLAUF ) || '[]' );
		} catch ( e ) {
			v = [];
		}
		if ( ! v.length ) {
			return;
		}
		var zeilen = v.map( function ( e2 ) {
			var d = new Date( e2.zeit );
			return '<tr><td>' + d.toLocaleString( 'de-DE' ) + '</td><td>' + e2.art + '</td><td>' +
				( e2.dienste || [] ).length + '</td></tr>';
		} ).join( '' );
		feld.innerHTML = '<p>Kennung: <code>' + ( v[ 0 ].kennung || '' ) + '</code></p>' +
			'<table class="zst-tabelle"><thead><tr><th>Zeitpunkt</th><th>Auswahl</th><th>Dienste</th></tr></thead><tbody>' +
			zeilen + '</tbody></table>';
	}
} )();
