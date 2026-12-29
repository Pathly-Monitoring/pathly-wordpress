<?php
/**
 * Pathly public API (/v1) calls used by the plugin.
 *
 * @package Pathly
 */

defined( 'ABSPATH' ) || exit;

/**
 * One method per route. Every route the plugin uses is listed here, so the
 * contract can be checked in a single file.
 */
class Pathly_Api {

	/**
	 * Transport.
	 *
	 * @var Pathly_Http
	 */
	private $http;

	/**
	 * Constructor.
	 *
	 * @param Pathly_Http $http Transport.
	 */
	public function __construct( Pathly_Http $http ) {
		$this->http = $http;
	}

	/**
	 * Organization, plan and quotas. `GET /v1/account`.
	 *
	 * @return array
	 */
	public function account() {
		return $this->http->request( 'GET', '/v1/account' );
	}

	/**
	 * Verification tag of the site, to print in its head. `GET /v1/sites/{site}/ownership-proof` (V7, L12, scope `org:read`).
	 *
	 * Answer: `{site, verified, method, metaTag, metaValue, instructions}`. `metaValue` is the token to print
	 * in `<meta name="pathly-verification">`. The proof is opened on the first read. A 404 means Pathly does
	 * not know this site: the administrator is told, never left guessing.
	 *
	 * @param string $url Site address.
	 * @return array
	 */
	public function ownership_proof( $url ) {
		return $this->http->request( 'GET', '/v1/sites/' . rawurlencode( self::host_of( $url ) ) . '/ownership-proof' );
	}

	/**
	 * Host of an address, or the address without its scheme when it has no host.
	 *
	 * @param string $url Site address.
	 * @return string
	 */
	private static function host_of( $url ) {
		$host = wp_parse_url( (string) $url, PHP_URL_HOST );
		return is_string( $host ) && '' !== $host ? strtolower( $host ) : strtolower( preg_replace( '#^https?://#i', '', rtrim( (string) $url, '/' ) ) );
	}

	/**
	 * "I updated" signal. `POST /v1/sites/{site}/deployed` (V7, L7), body `{url, source, reason}`.
	 *
	 * A 404 means Pathly does not know this site.
	 *
	 * @param string $url    Site address.
	 * @param string $reason Cause of the signal.
	 * @return array
	 */
	public function deploy_signal( $url, $reason ) {
		$host = self::host_of( $url );
		return $this->http->request(
			'POST',
			'/v1/sites/' . rawurlencode( $host ) . '/deployed',
			array(
				'url'    => $url,
				'source' => 'wordpress',
				'reason' => $reason,
			)
		);
	}

	/**
	 * Proposals waiting for the administrator. `GET /v1/sites/{site}/proposals` (V7, L8, scope `scenarios:read`).
	 *
	 * Answer: `{site, coverage, journeys, proposals, items}`. A key limited to one Space gets a 404: the
	 * coverage of a site belongs to the whole organization.
	 *
	 * @param string $url Site address.
	 * @return array{items?: array}
	 */
	public function proposals( $url ) {
		return $this->http->request( 'GET', '/v1/sites/' . rawurlencode( self::host_of( $url ) ) . '/proposals' );
	}

	/**
	 * One page of scenarios. `GET /v1/scenarios`.
	 *
	 * @param string $cursor Cursor of the previous page, or an empty string.
	 * @return array{items: array, nextCursor?: string|null}
	 */
	public function list_scenarios( $cursor = '' ) {
		$query = array( 'limit' => 100 );
		if ( '' !== $cursor ) {
			$query['cursor'] = $cursor;
		}
		return $this->http->request( 'GET', '/v1/scenarios?' . http_build_query( $query ) );
	}

	/**
	 * One scenario. `GET /v1/scenarios/{id}`.
	 *
	 * @param string $id Scenario id.
	 * @return array
	 */
	public function get_scenario( $id ) {
		return $this->http->request( 'GET', '/v1/scenarios/' . rawurlencode( $id ) );
	}

	/**
	 * Creates a scenario. `POST /v1/scenarios`, replayed for 24 h with the same idempotency key.
	 *
	 * @param array  $data            Body.
	 * @param string $idempotency_key Idempotency key.
	 * @return array
	 */
	public function create_scenario( array $data, $idempotency_key ) {
		return $this->http->request( 'POST', '/v1/scenarios', $data, array( 'Idempotency-Key' => $idempotency_key ) );
	}

	/**
	 * Queues a run. `POST /v1/scenarios/{id}/run`.
	 *
	 * @param string $id Scenario id.
	 * @return array
	 */
	public function run_scenario( $id ) {
		return $this->http->request( 'POST', '/v1/scenarios/' . rawurlencode( $id ) . '/run', array() );
	}

	/**
	 * Latest runs of a scenario. `GET /v1/runs?scenarioId=`.
	 *
	 * @param string $scenario_id Scenario id.
	 * @param int    $limit       Page size.
	 * @return array{items: array}
	 */
	public function list_runs( $scenario_id, $limit = 20 ) {
		return $this->http->request(
			'GET',
			'/v1/runs?' . http_build_query(
				array(
					'scenarioId' => $scenario_id,
					'limit'      => $limit,
				)
			)
		);
	}

	/**
	 * One run, with the signed URL of the failed step screenshot (#662). `GET /v1/runs/{id}`.
	 *
	 * @param string $id Run id.
	 * @return array
	 */
	public function get_run( $id ) {
		return $this->http->request( 'GET', '/v1/runs/' . rawurlencode( $id ) );
	}

	/**
	 * Assistant: is the assistant available for this address? `POST /v1/flow-assistant/detect` (#662).
	 *
	 * @param string $url Site address.
	 * @return array
	 */
	public function assistant_detect( $url ) {
		return $this->http->request( 'POST', '/v1/flow-assistant/detect', array( 'url' => $url ) );
	}

	/**
	 * Assistant: starts a trial on the site. `POST /v1/flow-assistant/trials` (#662).
	 *
	 * The administrator who installed the plugin manages the site: `confirmOwner`.
	 *
	 * @param string $url Site address.
	 * @return array{id: string}
	 */
	public function assistant_start( $url ) {
		return $this->http->request(
			'POST',
			'/v1/flow-assistant/trials',
			array(
				'url'          => $url,
				'confirmOwner' => true,
			)
		);
	}

	/**
	 * Assistant: trial state and proposals. `GET /v1/flow-assistant/trials/{id}` (#662).
	 *
	 * @param string $id Trial id.
	 * @return array
	 */
	public function assistant_trial( $id ) {
		return $this->http->request( 'GET', '/v1/flow-assistant/trials/' . rawurlencode( $id ) );
	}

	/**
	 * Assistant: saves one proposal as a Flow. `POST /v1/flow-assistant/trials/{id}/save` (#662).
	 *
	 * @param string $id    Trial id.
	 * @param int    $index Proposal index.
	 * @param string $name  Flow name.
	 * @return array
	 */
	public function assistant_save( $id, $index, $name ) {
		return $this->http->request(
			'POST',
			'/v1/flow-assistant/trials/' . rawurlencode( $id ) . '/save',
			array(
				'index' => (int) $index,
				'name'  => $name,
			)
		);
	}

	/**
	 * Creates a status page. `POST /v1/status-pages` (#662), body `{spaceId?, slug?, public?}`.
	 *
	 * @param array $data Body.
	 * @return array
	 */
	public function create_status_page( array $data ) {
		return $this->http->request( 'POST', '/v1/status-pages', $data );
	}

	/**
	 * Publishes or unpublishes a status page. `PATCH /v1/status-pages/{id}` (#662), body `{public?, slug?}`.
	 *
	 * @param string $id   Status page id.
	 * @param array  $data Body.
	 * @return array
	 */
	public function update_status_page( $id, array $data ) {
		return $this->http->request( 'PATCH', '/v1/status-pages/' . rawurlencode( $id ), $data );
	}
}
