<?php
/**
 * Tests of Pathly_Deploy_Signal: the "I updated" signal.
 *
 * @package Pathly
 */

namespace Pathly\Tests;

use Brain\Monkey\Functions;

class DeploySignalTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'home_url' )->justReturn( 'https://shop.example/' );
	}

	public function test_register_hooks() {
		\Pathly_Deploy_Signal::register();
		$this->assertNotFalse( has_action( 'upgrader_process_complete', array( 'Pathly_Deploy_Signal', 'on_upgrade' ) ) );
		$this->assertNotFalse( has_action( 'switch_theme', array( 'Pathly_Deploy_Signal', 'on_switch_theme' ) ) );
		$this->assertNotFalse( has_action( 'pathly_deploy_signal', array( 'Pathly_Deploy_Signal', 'send_scheduled' ) ) );
	}

	public function test_plugin_update_schedules_one_signal() {
		$this->with_key();
		Functions\when( 'wp_next_scheduled' )->justReturn( false );
		Functions\expect( 'wp_schedule_single_event' )->once()->with( \Mockery::type( 'int' ), 'pathly_deploy_signal' );

		\Pathly_Deploy_Signal::on_upgrade(
			null,
			array(
				'action' => 'update',
				'type'   => 'plugin',
			)
		);
		$this->assertSame( 'update_plugin', \Pathly_State::get( 'deploy_reason' ) );
	}

	public function test_theme_switch_schedules_a_signal() {
		$this->with_key();
		Functions\when( 'wp_next_scheduled' )->justReturn( false );
		Functions\expect( 'wp_schedule_single_event' )->once();

		\Pathly_Deploy_Signal::on_switch_theme();
		$this->assertSame( 'switch_theme', \Pathly_State::get( 'deploy_reason' ) );
	}

	public function test_already_scheduled_is_not_scheduled_twice() {
		$this->with_key();
		Functions\when( 'wp_next_scheduled' )->justReturn( 12345 );
		Functions\expect( 'wp_schedule_single_event' )->never();

		\Pathly_Deploy_Signal::on_switch_theme();
		$this->addToAssertionCount( 1 );
	}

	/**
	 * @dataProvider ignored_updates
	 *
	 * @param mixed $extra Details of the update.
	 */
	public function test_ignored( $extra ) {
		$this->with_key();
		Functions\expect( 'wp_schedule_single_event' )->never();
		\Pathly_Deploy_Signal::on_upgrade( null, $extra );
		$this->addToAssertionCount( 1 );
	}

	public function ignored_updates() {
		return array(
			'not an array' => array( null ),
			'no type'      => array( array( 'action' => 'update' ) ),
			'install'      => array(
				array(
					'action' => 'install',
					'type'   => 'plugin',
				),
			),
			'translation'  => array(
				array(
					'action' => 'update',
					'type'   => 'translation',
				),
			),
		);
	}

	public function test_not_connected_sends_nothing() {
		Functions\expect( 'wp_schedule_single_event' )->never();
		\Pathly_Deploy_Signal::on_switch_theme();
		$this->assertFalse( \Pathly_Deploy_Signal::send( 'manual', $this->api() ) );
	}

	public function test_send_keeps_the_date() {
		$this->with_key();
		$this->options['transient_pathly_dashboard'] = array( 'old' );
		$api = $this->api();
		$api->shouldReceive( 'deploy_signal' )->once()->with( 'https://shop.example/', 'manual' )->andReturn( array() );

		$this->assertTrue( \Pathly_Deploy_Signal::send( 'manual', $api ) );
		$this->assertIsInt( \Pathly_State::get( 'deploy_at' ) );
		$this->assertNull( \Pathly_State::get( 'deploy_error' ) );
		$this->assertArrayNotHasKey( 'transient_pathly_dashboard', $this->options );
	}

	public function test_unknown_site_is_explained_not_hidden() {
		$this->with_key();
		$api = $this->api();
		$api->shouldReceive( 'deploy_signal' )->andThrow( new \Pathly_Api_Error( 'Not found', 404 ) );

		$this->assertFalse( \Pathly_Deploy_Signal::send( 'manual', $api ) );
		$this->assertStringContainsString( 'does not know this site address', \Pathly_State::get( 'deploy_error' ) );
	}

	public function test_other_error_is_kept() {
		$this->with_key();
		$api = $this->api();
		$api->shouldReceive( 'deploy_signal' )->andThrow( new \Pathly_Api_Error( 'Quota', 403, 'PLAN_LIMIT' ) );

		$this->assertFalse( \Pathly_Deploy_Signal::send( 'manual', $api ) );
		$this->assertSame( 'Quota', \Pathly_State::get( 'deploy_error' ) );
	}

	public function test_scheduled_event_sends_with_its_own_client() {
		$this->with_key();
		\Pathly_State::update( array( 'deploy_reason' => 'update_theme' ) );
		Functions\when( 'get_bloginfo' )->justReturn( '6.6' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{}' );
		Functions\expect( 'wp_remote_request' )->once()->with( \Mockery::pattern( '#^https://api\.pathlyhq\.com/v1/sites/[^/]+/deployed$#' ), \Mockery::type( 'array' ) )->andReturn( array() );

		\Pathly_Deploy_Signal::send_scheduled();
		$this->assertNull( \Pathly_State::get( 'deploy_reason' ) );
	}

	public function test_unschedule() {
		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( 'pathly_deploy_signal' );
		\Pathly_Deploy_Signal::unschedule();
		$this->addToAssertionCount( 1 );
	}
}
