<?php
/**
 * Security audit 2026-12-24: an OAuth token is good for its own MCP server and nothing else.
 *
 * The audience check compared the request PATH with the token's resource. WordPress dispatches
 * on `rest_route` when the query or body carries one, ahead of the route the pretty permalink
 * names. So `/wp-json/mcp/<own-server>?rest_route=/wp/v2/users/me` passed the check and ran the
 * core users route as the token's user: an MCP token was a full REST credential for every route
 * the user could reach, including other MCP servers.
 *
 * @package Devxpert_MCP
 */

declare( strict_types = 1 );

namespace Devxpert_MCP\Tests\REST;

use Devxpert_MCP\Includes\Database\OAuthTokens\Table as TokensTable;
use Devxpert_MCP\Includes\OAuth\Repositories\AccessTokenRepository;
use Devxpert_MCP\Includes\OAuth\TokenValidator;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * @covers \Devxpert_MCP\Includes\OAuth\TokenValidator
 */
class TokenAudienceRouteTest extends WP_UnitTestCase {

	/** @var int */
	private $user_id = 0;

	/** @var string */
	private $raw = '';

	public function set_up(): void {
		parent::set_up();
		TokensTable::instance()->maybe_upgrade();
		$this->set_permalink_structure( '/%postname%/' );

		$this->user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$issued        = AccessTokenRepository::issue(
			array(
				'client_id'       => 'audience-test',
				'server_id'       => 0,
				'user_id'         => $this->user_id,
				'resource'        => rest_url( 'mcp/own-server' ),
				'token_family_id' => wp_generate_uuid4(),
			)
		);
		$this->raw     = $issued['raw'];

		$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $this->raw;
	}

	public function tear_down(): void {
		unset( $_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REQUEST_URI'], $_GET['rest_route'], $_POST['rest_route'] );
		parent::tear_down();
	}

	/**
	 * Run the authenticator as a request to this URI would.
	 *
	 * @param string $uri    Request URI.
	 * @param array  $query  Query parameters, as PHP would parse them.
	 * @return int|false The user the token resolved to, or false.
	 */
	private function authenticate_at( string $uri, array $query = array() ) {
		$_SERVER['REQUEST_URI'] = $uri;
		unset( $_GET['rest_route'] );
		foreach ( $query as $key => $value ) {
			$_GET[ $key ] = $value;
		}

		return TokenValidator::instance()->authenticate( false );
	}

	public function test_the_token_works_on_its_own_server(): void {
		$this->assertSame( $this->user_id, $this->authenticate_at( '/wp-json/mcp/own-server' ) );
		$this->assertSame( $this->user_id, $this->authenticate_at( '/wp-json/mcp/own-server?rest_route=/mcp/own-server', array( 'rest_route' => '/mcp/own-server' ) ) );
	}

	public function test_a_rest_route_override_to_a_core_route_does_not_authenticate(): void {
		$this->assertFalse(
			$this->authenticate_at( '/wp-json/mcp/own-server?rest_route=/wp/v2/users/me', array( 'rest_route' => '/wp/v2/users/me' ) ),
			'The token logged its user in for /wp/v2/users/me.'
		);
	}

	public function test_a_rest_route_override_to_another_server_does_not_authenticate(): void {
		$this->assertFalse( $this->authenticate_at( '/wp-json/mcp/own-server?rest_route=/mcp/other-server', array( 'rest_route' => '/mcp/other-server' ) ) );
	}

	public function test_a_body_rest_route_override_does_not_authenticate(): void {
		$_POST['rest_route'] = '/wp/v2/settings';
		$this->assertFalse( $this->authenticate_at( '/wp-json/mcp/own-server' ) );
	}

	public function test_dispatch_refuses_a_route_outside_the_token(): void {
		$this->assertSame( $this->user_id, $this->authenticate_at( '/wp-json/mcp/own-server' ) );
		$validator = TokenValidator::instance();

		$own   = $validator->enforce_audience_on_dispatch( null, array(), new WP_REST_Request( 'POST', '/mcp/own-server' ) );
		$other = $validator->enforce_audience_on_dispatch( null, array(), new WP_REST_Request( 'GET', '/wp/v2/users/me' ) );

		$this->assertNull( $own );
		$this->assertWPError( $other );
		$this->assertSame( 'devxpert_mcp_token_audience', $other->get_error_code() );
	}

	public function test_dispatch_leaves_requests_without_a_token_alone(): void {
		unset( $_SERVER['HTTP_AUTHORIZATION'] );
		$this->authenticate_at( '/wp-json/wp/v2/users/me' );

		$this->assertNull( TokenValidator::instance()->enforce_audience_on_dispatch( null, array(), new WP_REST_Request( 'GET', '/wp/v2/users/me' ) ) );
	}

	public function test_resource_route_reads_both_permalink_forms(): void {
		$this->assertSame( '/mcp/own-server', TokenValidator::resource_route( home_url( '/wp-json/mcp/own-server/' ) ) );
		$this->assertSame( '/mcp/own-server', TokenValidator::resource_route( home_url( '/index.php?rest_route=/mcp/own-server' ) ) );
		$this->assertSame( '', TokenValidator::resource_route( home_url( '/index.php' ) ) );
		$this->assertSame( '', TokenValidator::resource_route( home_url( '/not-rest/mcp/own-server' ) ) );
	}
}
