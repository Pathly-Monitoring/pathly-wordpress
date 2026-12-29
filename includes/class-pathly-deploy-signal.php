<?php
/**
 * "I updated" signal sent to Pathly.
 *
 * @package Pathly
 */

defined( 'ABSPATH' ) || exit;

/**
 * After an update of WordPress, a plugin or a theme, or a change of theme,
 * Pathly is told that the site changed: it replays the tests and compares.
 *
 * The signal is queued with WP-Cron two minutes later, so a bulk update sends
 * one signal. The button "I just updated my site" sends it at once.
 * It carries the address of the site and the cause. Nothing else.
 */
class Pathly_Deploy_Signal {

	const HOOK = 'pathly_deploy_signal';

	const DELAY = 120;

	/** Updates that can break a page. Translations cannot. */
	const TYPES = array( 'core', 'plugin', 'theme' );

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'upgrader_process_complete', array( __CLASS__, 'on_upgrade' ), 10, 2 );
		add_action( 'switch_theme', array( __CLASS__, 'on_switch_theme' ), 10, 0 );
		add_action( self::HOOK, array( __CLASS__, 'send_scheduled' ), 10, 0 );
	}

	/**
	 * Listener of `upgrader_process_complete`.
	 *
	 * @param mixed $upgrader Upgrader instance (unused).
	 * @param mixed $extra    Details of the update.
	 * @return void
	 */
	public static function on_upgrade( $upgrader, $extra ) {
		unset( $upgrader );
		if ( ! is_array( $extra ) || ! isset( $extra['action'], $extra['type'] ) ) {
			return;
		}
		if ( 'update' !== $extra['action'] || ! in_array( $extra['type'], self::TYPES, true ) ) {
			return;
		}
		self::schedule( 'update_' . $extra['type'] );
	}

	/**
	 * Listener of `switch_theme`.
	 *
	 * @return void
	 */
	public static function on_switch_theme() {
		self::schedule( 'switch_theme' );
	}

	/**
	 * Queues one signal, only on a connected site.
	 *
	 * @param string $reason Cause.
	 * @return void
	 */
	private static function schedule( $reason ) {
		if ( ! Pathly_Key_Store::has() ) {
			return;
		}
		Pathly_State::update( array( 'deploy_reason' => $reason ) );
		if ( false === wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time() + self::DELAY, self::HOOK );
		}
	}

	/**
	 * Listener of the scheduled event.
	 *
	 * @return void
	 */
	public static function send_scheduled() {
		self::send( (string) Pathly_State::get( 'deploy_reason', 'update' ) );
	}

	/**
	 * Sends the signal. Any refusal, a 404 included, is kept in plain words in `deploy_error`.
	 *
	 * @param string          $reason Cause: `update_plugin`, `update_theme`, `update_core`, `switch_theme`, `manual`.
	 * @param Pathly_Api|null $api    API, built from the saved key when null.
	 * @return bool True when Pathly took the signal.
	 */
	public static function send( $reason, $api = null ) {
		$key = Pathly_Key_Store::get();
		if ( '' === $key ) {
			return false;
		}
		$api = $api instanceof Pathly_Api ? $api : new Pathly_Api( new Pathly_Http( $key ) );
		try {
			$api->deploy_signal( Pathly_Admin::site_url(), $reason );
			$update = array(
				'deploy_at'    => time(),
				'deploy_error' => null,
			);
			$sent   = true;
		} catch ( Pathly_Api_Error $e ) {
			$update = array(
				'deploy_at'    => time(),
				'deploy_error' => $e->is_not_found()
					? __( 'Pathly does not know this site address, so your update was not reported. Check that the site is added in Pathly.', 'pathly' )
					: $e->getMessage(),
			);
			$sent   = false;
		}
		$update['deploy_reason'] = null;
		Pathly_State::update( $update );
		delete_transient( Pathly_Dashboard::CACHE );
		return $sent;
	}

	/**
	 * Removes the scheduled event.
	 *
	 * @return void
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}
}
