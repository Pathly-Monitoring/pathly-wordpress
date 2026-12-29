<?php
/**
 * Wiring of the plugin.
 *
 * @package Pathly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers every hook. Nothing here talks to the network.
 */
class Pathly_Plugin {

	/**
	 * Hooks, called on `plugins_loaded`.
	 *
	 * @return void
	 */
	public static function boot() {
		add_action( 'init', array( 'Pathly_Badge', 'register' ) );
		Pathly_Proof::register();
		Pathly_Deploy_Signal::register();
		add_action( 'upgrader_process_complete', array( 'Pathly_Replay', 'on_upgrade' ), 10, 2 );
		add_action( Pathly_Replay::HOOK, array( 'Pathly_Replay', 'run' ), 10, 0 );
		if ( is_admin() ) {
			( new Pathly_Admin() )->hooks();
			add_action( 'wp_dashboard_setup', array( new Pathly_Dashboard(), 'register' ) );
		}
	}

	/**
	 * Deactivation: no replay is left scheduled.
	 *
	 * @return void
	 */
	public static function deactivate() {
		Pathly_Replay::unschedule();
		Pathly_Deploy_Signal::unschedule();
	}
}
