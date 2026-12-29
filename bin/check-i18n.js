// Fails when a locale dictionary (bin/i18n/<locale>.json) misses a string of the plugin code,
// or holds a stale, empty or forbidden one. Usage: node bin/check-i18n.js
const fs = require( 'fs' );
const path = require( 'path' );

const root = path.join( __dirname, '..' );
const locales = fs.readdirSync( path.join( __dirname, 'i18n' ) ).filter( ( f ) => f.endsWith( '.json' ) ).map( ( f ) => f.replace( '.json', '' ) );
const files = [];
const walk = ( dir ) => fs.readdirSync( dir, { withFileTypes: true } ).forEach( ( e ) => {
	const p = path.join( dir, e.name );
	if ( e.isDirectory() ) {
		if ( ! [ 'vendor', 'node_modules', 'tests', 'bin', 'build', 'translations', '.git' ].includes( e.name ) ) {
			walk( p );
		}
	} else if ( e.name.endsWith( '.php' ) || e.name.endsWith( '.js' ) ) {
		files.push( p );
	}
} );
walk( root );

const BS = String.fromCharCode( 92 );
const unescape = ( s ) => s.split( BS + "'" ).join( "'" ).split( BS + BS ).join( BS );
const str = "'((?:[^'" + BS + BS + "]|" + BS + BS + ".)*)'";
const w = BS + 's*';
const call = ( names, args ) => new RegExp( BS + 'b(?:' + names + ')' + BS + '(' + w + args, 'g' );
const simple = call( '__|_e|esc_html__|esc_attr__|esc_html_e|esc_attr_e', str + w + ',' + w + "'pathly'" );
const context = call( '_x|esc_html_x|esc_attr_x', str + w + ',' + w + str + w + ',' + w + "'pathly'" );
const plural = call( '_n', str + w + ',' + w + str + w + ',[^,]+,' + w + "'pathly'" );

const singles = new Set();
const plurals = new Set();
for ( const f of files ) {
	const src = fs.readFileSync( f, 'utf8' );
	for ( const m of src.matchAll( simple ) ) {
		singles.add( unescape( m[ 1 ] ) );
	}
	for ( const m of src.matchAll( context ) ) {
		singles.add( unescape( m[ 1 ] ) );
	}
	for ( const m of src.matchAll( plural ) ) {
		plurals.add( unescape( m[ 1 ] ) );
	}
}
// Block metadata (title, description, keywords) is translated from block.json.
const blockFiles = [];
const findBlocks = ( dir ) => fs.existsSync( dir ) && fs.readdirSync( dir, { withFileTypes: true } ).forEach( ( e ) => {
	const p = path.join( dir, e.name );
	if ( e.isDirectory() ) {
		findBlocks( p );
	} else if ( e.name === 'block.json' ) {
		blockFiles.push( p );
	}
} );
findBlocks( path.join( root, 'blocks' ) );
for ( const f of blockFiles ) {
	const json = JSON.parse( fs.readFileSync( f, 'utf8' ) );
	[ json.title, json.description, ...( json.keywords || [] ) ].filter( Boolean ).forEach( ( v ) => singles.add( v ) );
}
// Header of the main file.
const header = fs.readFileSync( path.join( root, 'pathly.php' ), 'utf8' );
for ( const m of header.matchAll( /^\s*\*\s*(?:Plugin Name|Description|Author|Plugin URI|Author URI):\s*(.+)$/gm ) ) {
	singles.add( m[ 1 ].trim() );
}

// English is the source; the five other languages must all be present in translations/.
const expected = [ 'fr_FR', 'es_ES', 'de_DE', 'it_IT', 'pt_BR' ];
let failed = false;
for ( const l of expected ) {
	if ( ! locales.includes( l ) ) {
		console.error( `missing dictionary: ${ l }` );
		failed = true;
	}
	for ( const f of [ `translations/pathly-${ l }.po` ] ) {
		if ( ! fs.existsSync( path.join( root, f ) ) ) {
			console.error( `missing file (run node bin/make-po.js ${ l }): ${ f }` );
			failed = true;
		}
	}
}
for ( const locale of locales ) {
	const dict = JSON.parse( fs.readFileSync( path.join( __dirname, 'i18n', `${ locale }.json` ), 'utf8' ) );
	const problems = [];
	for ( const id of singles ) {
		if ( typeof dict[ id ] !== 'string' || dict[ id ].trim() === '' ) {
			problems.push( `missing: ${ id }` );
		}
	}
	for ( const id of plurals ) {
		if ( ! Array.isArray( dict[ id ] ) || dict[ id ].length !== 2 || dict[ id ].some( ( v ) => ! v ) ) {
			problems.push( `missing plural: ${ id }` );
		}
	}
	for ( const [ id, value ] of Object.entries( dict ) ) {
		if ( ! singles.has( id ) && ! plurals.has( id ) ) {
			problems.push( `stale: ${ id }` );
		}
		if ( /lumi/i.test( JSON.stringify( value ) ) ) {
			problems.push( `forbidden word in: ${ id }` );
		}
	}
	console.log( `${ locale }: ${ singles.size + plurals.size } strings, ${ problems.length } problem(s)` );
	problems.forEach( ( p ) => console.error( '  ' + p ) );
	failed = failed || problems.length > 0;
}
process.exit( failed ? 1 : 0 );
