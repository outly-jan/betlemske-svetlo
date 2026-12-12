/**
 * Betlémské světlo – rozpis rozdávání.
 *
 * Celý rozpis se vykresluje tady z objektu stav (posílá ho server při
 * načtení stránky a po každé změně). Tabulka i karty pro úzký displej se
 * kreslí obě, CSS ukáže jen jednu. Jména uživatelů se vkládají výhradně
 * přes textContent, nikdy přes innerHTML.
 */
( function () {
	'use strict';

	var D = window.bsData;
	var app = document.getElementById( 'bs-app' );
	if ( ! D || ! app ) return;

	var stav = D.stav;

	// Stav rozhraní, který má přežít překreslení.
	var ui = {
		pridavani: null,   // { slot, oddil, pohled } — otevřené pole „+“
		prejmenovani: null, // { id, pohled }
		mazani: null,      // { id, pohled } — čeká na potvrzení smazání
		zprava: null,
		zpravaChyba: false
	};
	var fronta = Promise.resolve();
	var zpravaTimer = null;
	var klikTimer = null;
	// Během překreslení se odebírají i pole s fokusem; některé prohlížeče
	// přitom pošlou blur, který se nesmí brát jako „uživatel odešel z pole“.
	var kresleni = false;

	// ── Pomocníci ────────────────────────────────────────────────────

	function el( tag, vlastnosti, deti ) {
		var e = document.createElement( tag );
		if ( vlastnosti ) {
			Object.keys( vlastnosti ).forEach( function ( k ) {
				var v = vlastnosti[ k ];
				if ( v === null || v === undefined || v === false ) return;
				if ( k === 'text' ) e.textContent = v;
				else if ( k === 'className' ) e.className = v;
				else if ( k.indexOf( 'on' ) === 0 ) e.addEventListener( k.slice( 2 ), v );
				else e.setAttribute( k, v === true ? '' : v );
			} );
		}
		( deti || [] ).forEach( function ( d ) {
			if ( d === null || d === undefined || d === false ) return;
			e.appendChild( typeof d === 'string' ? document.createTextNode( d ) : d );
		} );
		return e;
	}

	function pocetText( n, jedna, dve, pet ) {
		if ( n === 1 ) return n + ' ' + jedna;
		if ( n >= 2 && n <= 4 ) return n + ' ' + dve;
		return n + ' ' + pet;
	}

	function najdiSloupec( klic ) {
		for ( var i = 0; i < stav.sloupce.length; i++ ) {
			if ( stav.sloupce[ i ].klic === klic ) return stav.sloupce[ i ];
		}
		return null;
	}

	function pocetSloupcuVedoucich() {
		return stav.sloupce.filter( function ( so ) { return so.vedouci; } ).length;
	}

	function najdiSlot( klic ) {
		for ( var i = 0; i < stav.sloty.length; i++ ) {
			if ( stav.sloty[ i ].klic === klic ) return stav.sloty[ i ];
		}
		return null;
	}

	function ukazZpravu( text, chyba ) {
		ui.zprava = text;
		ui.zpravaChyba = !! chyba;
		clearTimeout( zpravaTimer );
		zpravaTimer = setTimeout( function () {
			ui.zprava = null;
			var z = app.querySelector( '.bs-zprava' );
			if ( z ) z.textContent = '';
			if ( z ) z.className = 'bs-zprava';
		}, chyba ? 8000 : 3000 );
		var z = app.querySelector( '.bs-zprava' );
		if ( z ) {
			z.textContent = text;
			z.className = 'bs-zprava' + ( chyba ? ' bs-zprava-chyba' : ' bs-zprava-ok' );
		}
	}

	/** Požadavky jdou za sebou (fronta), aby se pořadí změn nepřeházelo. */
	function ajax( akce, data ) {
		fronta = fronta.then( function () {
			var fd = new FormData();
			fd.append( 'action', akce );
			fd.append( 'nonce', D.nonce );
			Object.keys( data || {} ).forEach( function ( k ) { fd.append( k, data[ k ] ); } );
			app.classList.add( 'bs-uklada' );

			return fetch( D.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json().catch( function () {
						throw new Error( r.status === 403 || r.status === 400
							? 'Platnost stránky vypršela nebo jste byli odhlášeni — načtěte ji prosím znovu.'
							: 'Server odpověděl chybou (' + r.status + ').' );
					} );
				} )
				.then( function ( json ) {
					var data = json && json.data ? json.data : {};
					if ( data.stav ) stav = data.stav;
					if ( ! json.success ) throw new Error( data.zprava || 'Uložení se nepovedlo.' );
					return true;
				} )
				.catch( function ( err ) {
					ukazZpravu( err.message || 'Spojení se serverem selhalo.', true );
					return false;
				} )
				.then( function ( ok ) {
					app.classList.remove( 'bs-uklada' );
					vykreslit();
					return ok;
				} );
		} );
		return fronta;
	}

	// ── Součty ───────────────────────────────────────────────────────

	function spocitat() {
		var s = { bunky: {}, slot: {}, sloupec: {}, jmena: {}, deti: 0, detiNejiste: 0, vedouci: 0 };
		stav.sloty.forEach( function ( sl ) {
			s.bunky[ sl.klic ] = {};
			s.slot[ sl.klic ] = { deti: 0, nejiste: 0, vedouci: 0 };
		} );
		stav.sloupce.forEach( function ( so ) {
			s.sloupec[ so.klic ] = 0;
			s.jmena[ so.klic ] = {};
		} );

		stav.zapisy.forEach( function ( z ) {
			var so = najdiSloupec( z.oddil );
			if ( ! s.bunky[ z.slot ] || ! so ) return;
			( s.bunky[ z.slot ][ z.oddil ] = s.bunky[ z.slot ][ z.oddil ] || [] ).push( z );
			s.sloupec[ z.oddil ]++;
			s.jmena[ z.oddil ][ z.prezdivka.toLocaleLowerCase( 'cs' ) ] = true;
			if ( so.vedouci ) {
				s.slot[ z.slot ].vedouci++;
				s.vedouci++;
			} else {
				s.slot[ z.slot ].deti++;
				s.deti++;
				if ( z.nejiste ) {
					s.slot[ z.slot ].nejiste++;
					s.detiNejiste++;
				}
			}
		} );
		return s;
	}

	function jeMalo( slotSoucet ) {
		return stav.prah > 0 && ( slotSoucet.deti - slotSoucet.nejiste ) < stav.prah;
	}

	function detiText( sl ) {
		return String( sl.deti ) + ( sl.nejiste ? ' (' + sl.nejiste + ' ?)' : '' );
	}

	// ── Akce ─────────────────────────────────────────────────────────

	function pridat( slot, oddil, text, pohled, nechatOtevrene ) {
		if ( ! text.trim() ) return;
		ui.pridavani = nechatOtevrene ? { slot: slot, oddil: oddil, pohled: pohled } : null;
		ajax( 'bs_pridat', { slot: slot, oddil: oddil, text: text } );
	}

	function prepnoutNejiste( z ) {
		ajax( 'bs_upravit', { id: z.id, nejiste: z.nejiste ? '0' : '1' } );
	}

	function prejmenovat( z, text ) {
		ui.prejmenovani = null;
		if ( ! text.trim() || text.trim() === celeJmeno( z ) ) {
			vykreslit();
			return;
		}
		ajax( 'bs_upravit', { id: z.id, text: text } );
	}

	function smazat( z ) {
		ui.mazani = null;
		ajax( 'bs_smazat', { id: z.id } ).then( function ( ok ) {
			if ( ok ) ukazZpravu( 'Smazáno: ' + z.prezdivka );
		} );
	}

	function celeJmeno( z ) {
		return z.prezdivka + ( z.poznamka ? ' (' + z.poznamka + ')' : '' );
	}

	// ── Vykreslení ───────────────────────────────────────────────────

	function stitek( z, pohled ) {
		var tooltip = 'Zapsal(a): ' + z.autor + ', ' + z.vytvoreno +
			( z.poznamka ? '\nPoznámka: ' + z.poznamka : '' ) +
			( z.nejiste ? '\nNejisté' : '' );
		var tridy = 'bs-stitek' + ( z.nejiste ? ' bs-nejiste' : '' );

		var jmeno = [ z.prezdivka + ( z.nejiste ? ' ?' : '' ) ];
		if ( z.poznamka ) jmeno.push( el( 'small', { className: 'bs-stitek-pozn', text: z.poznamka } ) );

		if ( stav.jenCteni ) {
			return el( 'span', { className: tridy, title: tooltip }, [ el( 'span', { className: 'bs-stitek-jmeno' }, jmeno ) ] );
		}

		var jeTady = function ( u ) { return u && u.id === z.id && u.pohled === pohled; };

		if ( jeTady( ui.mazani ) ) {
			return el( 'span', { className: tridy + ' bs-stitek-potvrzeni', role: 'group', 'aria-label': 'Potvrzení smazání' }, [
				'Smazat „' + z.prezdivka + '“? ',
				el( 'button', { type: 'button', className: 'bs-ano', text: 'Smazat', onclick: function () { smazat( z ); } } ),
				el( 'button', { type: 'button', className: 'bs-ne', text: 'Ne', onclick: function () { ui.mazani = null; vykreslit(); } } )
			] );
		}

		if ( jeTady( ui.prejmenovani ) ) {
			var hotovo = false;
			var input = el( 'input', {
				type: 'text', className: 'bs-input', value: celeJmeno( z ), maxlength: 270,
				'aria-label': 'Přejmenovat ' + z.prezdivka,
				'data-bs-fokus': 'r|' + z.id + '|' + pohled,
				onkeydown: function ( e ) {
					if ( e.key === 'Enter' ) { e.preventDefault(); hotovo = true; prejmenovat( z, input.value ); }
					if ( e.key === 'Escape' ) { hotovo = true; ui.prejmenovani = null; vykreslit(); }
				},
				onblur: function () {
					if ( kresleni || hotovo ) return;
					hotovo = true;
					prejmenovat( z, input.value );
				}
			} );
			return el( 'span', { className: tridy + ' bs-stitek-edit' }, [ input ] );
		}

		return el( 'span', { className: tridy, title: tooltip }, [
			el( 'button', {
				type: 'button', className: 'bs-stitek-jmeno',
				'aria-label': z.prezdivka + ( z.nejiste ? ', nejisté' : '' ) + ' — klik přepne nejisté, dvojklik přejmenuje',
				onclick: function () {
					// Krátké zpoždění, aby dvojklik (přejmenování) nepřepnul dvakrát „nejisté“.
					clearTimeout( klikTimer );
					klikTimer = setTimeout( function () { prepnoutNejiste( z ); }, 250 );
				},
				ondblclick: function ( e ) {
					e.preventDefault();
					clearTimeout( klikTimer );
					ui.prejmenovani = { id: z.id, pohled: pohled };
					ui.mazani = null;
					vykreslit();
				}
			}, jmeno ),
			el( 'button', {
				type: 'button', className: 'bs-stitek-upr', text: '✎', title: 'Přejmenovat',
				'aria-label': 'Přejmenovat ' + z.prezdivka,
				onclick: function () { ui.prejmenovani = { id: z.id, pohled: pohled }; ui.mazani = null; vykreslit(); }
			} ),
			el( 'button', {
				type: 'button', className: 'bs-stitek-x', text: '×', title: 'Smazat',
				'aria-label': 'Smazat ' + z.prezdivka,
				onclick: function () { ui.mazani = { id: z.id, pohled: pohled }; ui.prejmenovani = null; vykreslit(); }
			} )
		] );
	}

	function bunka( soucty, slot, oddil, pohled ) {
		var zapisy = ( soucty.bunky[ slot.klic ] && soucty.bunky[ slot.klic ][ oddil.klic ] ) || [];
		var obsah = el( 'div', { className: 'bs-bunka' }, zapisy.map( function ( z ) { return stitek( z, pohled ); } ) );

		if ( stav.jenCteni ) return obsah;

		var p = ui.pridavani;
		if ( p && p.slot === slot.klic && p.oddil === oddil.klic && p.pohled === pohled ) {
			var hotovo = false;
			var input = el( 'input', {
				type: 'text', className: 'bs-input', maxlength: 2000,
				placeholder: 'Přezdívka',
				'aria-label': 'Přidat do ' + oddil.nazev + ', ' + slot.nazev + ' (víc jmen oddělte čárkou)',
				'data-bs-fokus': 'p|' + slot.klic + '|' + oddil.klic + '|' + pohled,
				onkeydown: function ( e ) {
					if ( e.key === 'Enter' ) {
						e.preventDefault();
						if ( hotovo || ! input.value.trim() ) return;
						hotovo = true;
						// Pole zůstane s fokusem, ale druhý Enter už zápis nezdvojí.
						input.readOnly = true;
						pridat( slot.klic, oddil.klic, input.value, pohled, true );
					}
					if ( e.key === 'Escape' ) { hotovo = true; ui.pridavani = null; vykreslit(); }
				},
				onblur: function () {
					if ( kresleni || hotovo ) return;
					hotovo = true;
					if ( input.value.trim() ) {
						pridat( slot.klic, oddil.klic, input.value, pohled, false );
					} else {
						// Bez překreslení celého rozpisu — jinak by se ztratil klik,
						// kterým uživatel z pole odešel (např. na „+“ v jiné buňce).
						ui.pridavani = null;
						input.replaceWith( plusTlacitko( slot, oddil, pohled ) );
					}
				}
			} );
			obsah.appendChild( input );
		} else {
			obsah.appendChild( plusTlacitko( slot, oddil, pohled ) );
		}
		return obsah;
	}

	function plusTlacitko( slot, oddil, pohled ) {
		return el( 'button', {
			type: 'button', className: 'bs-plus', text: '+',
			title: 'Přidat jméno', 'aria-label': 'Přidat do ' + oddil.nazev + ', ' + slot.nazev,
			onclick: function () {
				ui.pridavani = { slot: slot.klic, oddil: oddil.klic, pohled: pohled };
				ui.prejmenovani = null;
				ui.mazani = null;
				vykreslit();
			}
		} );
	}

	function vykreslitTabulku( soucty ) {
		var hlavicka = el( 'tr', null, [ el( 'th', { scope: 'col', text: 'Hodina' } ) ]
			.concat( stav.sloupce.map( function ( so ) {
				return el( 'th', { scope: 'col', className: so.vedouci ? 'bs-sl-vedouci' : null, text: so.nazev } );
			} ) )
			.concat( [ el( 'th', { scope: 'col', className: 'bs-soucet', text: 'Dětí' } ), el( 'th', { scope: 'col', className: 'bs-soucet', text: 'Vedoucích' } ) ] ) );

		var radky = stav.sloty.map( function ( sl ) {
			var ss = soucty.slot[ sl.klic ];
			var malo = jeMalo( ss );
			return el( 'tr', { className: malo ? 'bs-malo' : null }, [ el( 'th', { scope: 'row', className: 'bs-hodina', text: sl.nazev } ) ]
				.concat( stav.sloupce.map( function ( so ) {
					return el( 'td', { className: so.vedouci ? 'bs-sl-vedouci' : null }, [ bunka( soucty, sl, so, 'tabulka' ) ] );
				} ) )
				.concat( [
					el( 'td', { className: 'bs-soucet', title: malo ? 'Málo dětí' : null, text: detiText( ss ) + ( malo ? ' ⚠' : '' ) } ),
					el( 'td', { className: 'bs-soucet', text: String( ss.vedouci ) } )
				] ) );
		} );

		var pata = el( 'tr', null, [ el( 'th', { scope: 'row', text: 'Celkem' } ) ]
			.concat( stav.sloupce.map( function ( so ) {
				var ruznych = Object.keys( soucty.jmena[ so.klic ] ).length;
				return el( 'td', {
					className: 'bs-soucet' + ( so.vedouci ? ' bs-sl-vedouci' : '' ),
					title: pocetText( soucty.sloupec[ so.klic ], 'zápis', 'zápisy', 'zápisů' ) + ', ' + pocetText( ruznych, 'různé jméno', 'různá jména', 'různých jmen' ),
					text: String( soucty.sloupec[ so.klic ] )
				} );
			} ) )
			.concat( [
				el( 'td', { className: 'bs-soucet', text: String( soucty.deti ) + ( soucty.detiNejiste ? ' (' + soucty.detiNejiste + ' ?)' : '' ) } ),
				el( 'td', { className: 'bs-soucet', text: String( soucty.vedouci ) } )
			] ) );

		return el( 'div', { className: 'bs-tabulka-obal' }, [
			el( 'table', { className: 'bs-tabulka' }, [
				el( 'thead', null, [ hlavicka ] ),
				el( 'tbody', null, radky ),
				el( 'tfoot', null, [ pata ] )
			] )
		] );
	}

	function vykreslitKarty( soucty ) {
		var karty = stav.sloty.map( function ( sl ) {
			var ss = soucty.slot[ sl.klic ];
			var malo = jeMalo( ss );
			return el( 'section', { className: 'bs-karta' + ( malo ? ' bs-malo' : '' ) }, [
				el( 'h3', { className: 'bs-karta-hlava' }, [
					el( 'span', { text: sl.nazev } ),
					el( 'span', { className: 'bs-karta-soucty', text:
						pocetText( ss.deti, 'dítě', 'děti', 'dětí' ) + ( ss.nejiste ? ' (' + ss.nejiste + ' ?)' : '' ) +
						' · ' + pocetText( ss.vedouci, 'vedoucí', 'vedoucí', 'vedoucích' ) + ( malo ? ' ⚠' : '' ) } )
				] ),
				el( 'dl', { className: 'bs-karta-seznam' }, stav.sloupce.reduce( function ( acc, so ) {
					acc.push( el( 'dt', { className: so.vedouci ? 'bs-sl-vedouci' : null, text: so.nazev } ) );
					acc.push( el( 'dd', null, [ bunka( soucty, sl, so, 'karty' ) ] ) );
					return acc;
				}, [] ) )
			] );
		} );

		karty.push( el( 'section', { className: 'bs-karta bs-karta-celkem' }, [
			el( 'h3', { className: 'bs-karta-hlava', text: 'Celkem' } ),
			el( 'dl', { className: 'bs-karta-seznam' }, stav.sloupce.reduce( function ( acc, so ) {
				acc.push( el( 'dt', { text: so.nazev } ) );
				acc.push( el( 'dd', { text: String( soucty.sloupec[ so.klic ] ) } ) );
				return acc;
			}, [] ).concat( [
				el( 'dt', { text: 'Dětí celkem' } ),
				el( 'dd', { text: String( soucty.deti ) + ( soucty.detiNejiste ? ' (' + soucty.detiNejiste + ' ?)' : '' ) } )
			] ).concat( pocetSloupcuVedoucich() > 1 ? [
				// Při jediném sloupci vedoucích by řádek jen opakoval jeho součet.
				el( 'dt', { text: 'Vedoucích celkem' } ),
				el( 'dd', { text: String( soucty.vedouci ) } )
			] : [] ) )
		] ) );

		return el( 'div', { className: 'bs-karty' }, karty );
	}

	function vykreslitHlavicku( soucty ) {
		var vyber = el( 'select', {
			id: 'bs-rocnik', 'aria-label': 'Ročník',
			onchange: function () {
				ui.pridavani = ui.prejmenovani = ui.mazani = null;
				ajax( 'bs_stav', { rocnik: this.value } );
			}
		}, D.rocniky.map( function ( r ) {
			return el( 'option', { value: String( r ), selected: r === stav.rocnik, text: String( r ) + ( r === D.aktualni ? ' (aktuální)' : '' ) } );
		} ) );

		var info = [ stav.datum ];
		if ( stav.misto ) info.push( stav.misto );

		return el( 'div', { className: 'bs-hlava' }, [
			el( 'div', { className: 'bs-hlava-text' }, [
				el( 'h2', { className: 'bs-nadpis', text: 'Betlémské světlo ' + stav.rocnik } ),
				el( 'p', { className: 'bs-info', text: info.join( ' · ' ) } ),
				stav.poznamka ? el( 'p', { className: 'bs-poznamka', text: stav.poznamka } ) : null,
				el( 'p', { className: 'bs-celkem', text:
					'Celkem ' + pocetText( soucty.deti, 'zápis dětí', 'zápisy dětí', 'zápisů dětí' ) +
					( soucty.detiNejiste ? ' (z toho ' + soucty.detiNejiste + ' nejistých)' : '' ) +
					', ' + pocetText( soucty.vedouci, 'zápis vedoucích', 'zápisy vedoucích', 'zápisů vedoucích' ) + '.' } )
			] ),
			el( 'div', { className: 'bs-nastroje' }, [
				el( 'label', { 'for': 'bs-rocnik', text: 'Ročník ' } ), vyber,
				el( 'a', { className: 'bs-tlacitko', href: stav.exportUrl, text: 'Export CSV' } ),
				el( 'button', { type: 'button', className: 'bs-tlacitko', text: 'Tisk', onclick: function () { window.print(); } } )
			] )
		] );
	}

	function vykreslit() {
		var aktivni = document.activeElement;
		var bylFokusUvnitr = aktivni && app.contains( aktivni );
		var soucty = spocitat();

		// Rozepsaný (ještě neodeslaný) text v otevřeném poli přežije překreslení.
		var rozepsano = {};
		Array.prototype.forEach.call( app.querySelectorAll( '[data-bs-fokus]' ), function ( p ) {
			if ( ! p.readOnly ) rozepsano[ p.getAttribute( 'data-bs-fokus' ) ] = p.value;
		} );

		var obsah = [
			vykreslitHlavicku( soucty ),
			stav.jenCteni ? el( 'p', { className: 'bs-jen-cteni', text: 'Ročník ' + stav.rocnik + ' je uzavřený — jen pro čtení.' } ) : null,
			stav.jenCteni ? null : el( 'p', { className: 'bs-napoveda', text:
				'„+“ přidá jméno (Enter uloží, víc jmen oddělte čárkou, poznámku napište do závorky). ' +
				'Klik na jméno přepne „nejisté“, dvojklik nebo ✎ přejmenuje, × smaže.' } ),
			el( 'div', { className: 'bs-zprava' + ( ui.zprava ? ( ui.zpravaChyba ? ' bs-zprava-chyba' : ' bs-zprava-ok' ) : '' ), role: 'status', 'aria-live': 'polite', text: ui.zprava || '' } ),
			vykreslitTabulku( soucty ),
			vykreslitKarty( soucty )
		];

		kresleni = true;
		try {
			app.textContent = '';
			app.classList.toggle( 'bs-ro', !! stav.jenCteni );
			obsah.forEach( function ( o ) { if ( o ) app.appendChild( o ); } );
		} finally {
			kresleni = false;
		}

		// Otevřené pole (přidávání/přejmenování) dostane fokus — jen to viditelné.
		var pole = app.querySelectorAll( '[data-bs-fokus]' );
		for ( var i = 0; i < pole.length; i++ ) {
			var klic = pole[ i ].getAttribute( 'data-bs-fokus' );
			if ( Object.prototype.hasOwnProperty.call( rozepsano, klic ) ) pole[ i ].value = rozepsano[ klic ];
		}
		for ( i = 0; i < pole.length; i++ ) {
			if ( pole[ i ].offsetParent !== null ) {
				pole[ i ].focus();
				if ( ui.prejmenovani ) pole[ i ].select();
				return;
			}
		}
		if ( bylFokusUvnitr ) {
			var potvrzeni = app.querySelector( '.bs-stitek-potvrzeni .bs-ne' );
			if ( potvrzeni && potvrzeni.offsetParent !== null ) potvrzeni.focus();
		}
	}

	// Po návratu do záložky dotáhnout změny ostatních vedoucích (pokud zrovna nic nepíšu).
	document.addEventListener( 'visibilitychange', function () {
		if ( document.visibilityState !== 'visible' ) return;
		if ( ui.pridavani || ui.prejmenovani || ui.mazani ) return;
		ajax( 'bs_stav', { rocnik: stav.rocnik } );
	} );

	vykreslit();
} )();
