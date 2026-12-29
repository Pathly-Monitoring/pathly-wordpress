// Builds translations/pathly-<locale>.po from bin/i18n/<locale>.json.
// A string is plural when its value is an array of two forms.
// It is imported in translate.wordpress.org: the plugin ships no translation file (review of 6 November 2026).
// Usage: node bin/make-po.js fr_FR   (also pt_BR, es_ES, de_DE, it_IT)
// Run `node bin/check-i18n.js` first: it fails when a string of the code is missing from a dictionary.
const fs = require( 'fs' );
const path = require( 'path' );

const locale = process.argv[ 2 ];
const dir = path.join( __dirname, '..', 'translations' );
const dict = JSON.parse( fs.readFileSync( path.join( __dirname, 'i18n', `${ locale }.json` ), 'utf8' ) );
// Singular up to one in French and Brazilian Portuguese; only for exactly one elsewhere.
const pluralForms = [ 'fr_FR', 'pt_BR' ].includes( locale ) ? 'nplurals=2; plural=(n > 1);' : 'nplurals=2; plural=(n != 1);';
const quote = ( s ) => JSON.stringify( s );
const pluralIds = {
	'%d step': '%d steps',
	'%d problem on your cart': '%d problems on your cart',
	'%d problem on your contact form': '%d problems on your contact form',
	'%d problem on your login': '%d problems on your login',
	'%d test passed': '%d tests passed',
	'%d proposal': '%d proposals',
};

const header = [
	'Project-Id-Version: Pathly',
	'Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/pathly',
	'MIME-Version: 1.0',
	'Content-Type: text/plain; charset=UTF-8',
	'Content-Transfer-Encoding: 8bit',
	`Language: ${ locale }`,
	`Plural-Forms: ${ pluralForms }`,
	'X-Domain: pathly',
].join( '\n' ) + '\n';

const po = [ '# Copyright (C) 2026 Pathly\n# This file is distributed under the GPL-2.0-or-later.\nmsgid ""\nmsgstr ""\n' + header.split( '\n' ).filter( Boolean ).map( ( l ) => quote( l + '\n' ) ).join( '\n' ) ];
for ( const [ id, value ] of Object.entries( dict ) ) {
	if ( Array.isArray( value ) ) {
		const plural = pluralIds[ id ];
		if ( ! plural ) {
			throw new Error( `Plural form of the English text unknown: ${ id }` );
		}
		po.push( `msgid ${ quote( id ) }\nmsgid_plural ${ quote( plural ) }\nmsgstr[0] ${ quote( value[ 0 ] ) }\nmsgstr[1] ${ quote( value[ 1 ] ) }` );
	} else {
		po.push( `msgid ${ quote( id ) }\nmsgstr ${ quote( value ) }` );
	}
}
fs.writeFileSync( path.join( dir, `pathly-${ locale }.po` ), po.join( '\n\n' ) + '\n' );

