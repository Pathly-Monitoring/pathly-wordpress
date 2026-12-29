<?php
/**
 * Proof of ownership: the verification tag in the head of the site.
 *
 * @package Pathly
 */

defined( 'ABSPATH' ) || exit;

/**
 * When the administrator connects the site, Pathly gives a verification tag.
 * The plugin prints it in the head of every page: the proof of ownership
 * takes one click, no file to upload and no DNS record to change.
 *
 * The tag is asked to Pathly only after the administrator clicked "Connect".
 */
class Pathly_Proof {

	/** Name of the tag when Pathly does not give one. */
	const DEFAULT_NAME = 'pathly-verification';

	/**
	 * Hooks the printing of the tag.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'wp_head', array( __CLASS__, 'print_tag' ), 1 );
	}

	/**
	 * Keeps only a harmless tag: token and name made of letters, digits, dash, underscore.
	 *
	 * @param mixed $answer Answer of `GET /v1/sites/{site}/ownership-proof`: `metaValue` (token) and `metaTag`.
	 * @return array{name: string, content: string}|null
	 */
	public static function sanitize( $answer ) {
		if ( ! is_array( $answer ) ) {
			return null;
		}
		$content = isset( $answer['metaValue'] ) ? $answer['metaValue'] : ( isset( $answer['content'] ) ? $answer['content'] : null );
		if ( ! is_string( $content ) ) {
			return null;
		}
		$name = self::DEFAULT_NAME;
		if ( isset( $answer['name'] ) && is_string( $answer['name'] ) ) {
			$name = $answer['name'];
		}
		if ( isset( $answer['metaTag'] ) && is_string( $answer['metaTag'] ) ) {
			// The tag given by Pathly is the whole meta tag: the name it carries wins.
			preg_match( '/name="([^"]*)"/', $answer['metaTag'], $found );
			$name = isset( $found[1] ) ? $found[1] : $name;
		}
		if ( 1 !== preg_match( '/^[A-Za-z0-9_\-]{16,128}$/', $content ) || 1 !== preg_match( '/^[a-z0-9\-]{3,64}$/', $name ) ) {
			return null;
		}
		return array(
			'name'    => $name,
			'content' => $content,
		);
	}

	/**
	 * Asks Pathly for the tag and remembers it. When there is no tag, the reason is kept for the
	 * administrator (`proof_error`): a refusal or an unknown site is never hidden.
	 *
	 * @param Pathly_Api $api API.
	 * @return bool True when a tag is now printed.
	 */
	public static function sync( Pathly_Api $api ) {
		$error = null;
		try {
			$tag = self::sanitize( $api->ownership_proof( Pathly_Admin::site_url() ) );
			if ( null === $tag ) {
				$error = __( 'Pathly answered, but without a usable verification tag. Try again in a minute.', 'pathly' );
			}
		} catch ( Pathly_Api_Error $e ) {
			$tag   = null;
			$error = $e->is_not_found()
				? __( 'Pathly does not know this site address yet, so the verification tag could not be placed. Check the address of your site in Settings, General, then connect again.', 'pathly' )
				: $e->getMessage();
		}
		Pathly_State::update(
			array(
				'proof'       => $tag,
				'proof_error' => $error,
			)
		);
		return null !== $tag;
	}

	/**
	 * The tag saved, or null.
	 *
	 * @return array{name: string, content: string}|null
	 */
	public static function tag() {
		return self::sanitize( Pathly_State::get( 'proof', null ) );
	}

	/**
	 * Prints the tag in the head. Nothing without a connected account.
	 *
	 * @return void
	 */
	public static function print_tag() {
		$tag = self::tag();
		if ( null === $tag || ! Pathly_Key_Store::has() ) {
			return;
		}
		echo '<meta name="' . esc_attr( $tag['name'] ) . '" content="' . esc_attr( $tag['content'] ) . '">' . "\n";
	}
}
