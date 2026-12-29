<?php
/**
 * Tests of Pathly_Proof: the verification tag in the head of the site.
 *
 * @package Pathly
 */

namespace Pathly\Tests;

use Brain\Monkey\Functions;

class ProofTest extends TestCase {

	const TOKEN = 'abcDEF0123456789_-xyz';

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'home_url' )->justReturn( 'https://shop.example/' );
	}

	public function test_register_hooks_wp_head_first() {
		\Pathly_Proof::register();
		$this->assertSame( 1, has_action( 'wp_head', array( 'Pathly_Proof', 'print_tag' ) ) );
	}

	public function test_sync_saves_the_tag_and_it_is_printed() {
		$this->with_key();
		$api = $this->api();
		$api->shouldReceive( 'ownership_proof' )->once()->with( 'https://shop.example/' )->andReturn( array( 'content' => self::TOKEN ) );

		$this->assertTrue( \Pathly_Proof::sync( $api ) );
		$html = $this->capture( array( 'Pathly_Proof', 'print_tag' ) );
		$this->assertSame( '<meta name="pathly-verification" content="' . self::TOKEN . '">' . "\n", $html );
	}

	public function test_sync_uses_the_name_given_by_pathly() {
		$api = $this->api();
		$api->shouldReceive( 'ownership_proof' )->andReturn(
			array(
				'name'    => 'pathly-verif',
				'content' => self::TOKEN,
			)
		);
		\Pathly_Proof::sync( $api );
		$this->assertSame( 'pathly-verif', \Pathly_Proof::tag()['name'] );
	}

	public function test_sync_reads_the_answer_of_the_real_route() {
		$this->with_key();
		$api = $this->api();
		$api->shouldReceive( 'ownership_proof' )->once()->andReturn(
			array(
				'site'      => 'shop.example',
				'verified'  => false,
				'metaTag'   => '<meta name="pathly-verification" content="' . self::TOKEN . '">',
				'metaValue' => self::TOKEN,
			)
		);

		$this->assertTrue( \Pathly_Proof::sync( $api ) );
		$this->assertSame(
			array(
				'name'    => 'pathly-verification',
				'content' => self::TOKEN,
			),
			\Pathly_Proof::tag()
		);
		$this->assertNull( \Pathly_State::get( 'proof_error' ) );
	}

	public function test_unknown_site_is_explained_to_the_administrator() {
		$this->with_key();
		$api = $this->api();
		$api->shouldReceive( 'ownership_proof' )->andThrow( new \Pathly_Api_Error( 'Ressource introuvable', 404 ) );

		$this->assertFalse( \Pathly_Proof::sync( $api ) );
		$this->assertStringContainsString( 'does not know this site address', \Pathly_State::get( 'proof_error' ) );
	}

	public function test_refusal_is_kept_with_its_message() {
		$this->with_key();
		$api = $this->api();
		$api->shouldReceive( 'ownership_proof' )->andThrow( new \Pathly_Api_Error( 'Cette clé ne porte pas la portée org:read.', 403 ) );

		$this->assertFalse( \Pathly_Proof::sync( $api ) );
		$this->assertSame( 'Cette clé ne porte pas la portée org:read.', \Pathly_State::get( 'proof_error' ) );
	}

	public function test_answer_without_token_is_explained() {
		$this->with_key();
		$api = $this->api();
		$api->shouldReceive( 'ownership_proof' )->andReturn( array( 'verified' => false ) );

		$this->assertFalse( \Pathly_Proof::sync( $api ) );
		$this->assertStringContainsString( 'without a usable verification tag', \Pathly_State::get( 'proof_error' ) );
	}

	public function test_route_not_deployed_leaves_no_tag() {
		$this->with_key();
		$api = $this->api();
		$api->shouldReceive( 'ownership_proof' )->andThrow( new \Pathly_Api_Error( 'Not found', 404 ) );

		$this->assertFalse( \Pathly_Proof::sync( $api ) );
		$this->assertSame( '', $this->capture( array( 'Pathly_Proof', 'print_tag' ) ) );
	}

	/**
	 * @dataProvider unsafe_answers
	 *
	 * @param mixed $answer Answer of Pathly.
	 */
	public function test_unsafe_answers_are_ignored( $answer ) {
		$this->assertNull( \Pathly_Proof::sanitize( $answer ) );
	}

	public function unsafe_answers() {
		return array(
			'not an array'    => array( 'x' ),
			'no content'      => array( array( 'name' => 'pathly-verification' ) ),
			'content is html' => array( array( 'content' => '"><script>alert(1)</script>' ) ),
			'too short'       => array( array( 'content' => 'abc' ) ),
			'bad name'        => array(
				array(
					'name'    => 'a" onload="x',
					'content' => self::TOKEN,
				),
			),
		);
	}

	public function test_nothing_is_printed_when_disconnected() {
		\Pathly_State::update( array( 'proof' => array( 'content' => self::TOKEN ) ) );
		$this->assertSame( '', $this->capture( array( 'Pathly_Proof', 'print_tag' ) ) );
	}

	public function test_tag_without_a_name_keeps_the_default_name() {
		$tag = \Pathly_Proof::sanitize(
			array(
				'metaTag'   => '<meta content="' . self::TOKEN . '">',
				'metaValue' => self::TOKEN,
			)
		);
		$this->assertSame( 'pathly-verification', $tag['name'] );
	}

	public function test_the_name_of_the_tag_given_by_pathly_is_used() {
		$tag = \Pathly_Proof::sanitize(
			array(
				'metaTag'   => '<meta name="pathly-check" content="' . self::TOKEN . '">',
				'metaValue' => self::TOKEN,
			)
		);
		$this->assertSame( 'pathly-check', $tag['name'] );
	}
}
