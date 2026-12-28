<?php
/**
 * Security audit 2026-12-24: the approve POST must enforce the same gates as the consent page.
 *
 * The consent page (GET /authorize) refused users still waiting for admin approval, but the
 * approve POST issued a code without asking. Its nonce action is the same for every client and
 * server, so a user waiting for approval on one server could open the consent page of another
 * server they could reach, take that nonce, and POST it naming the first server. They were then
 * issued a working code, and a token, while still listed as pending.
 *
 * Both handlers end the request with `exit`. These tests stop them earlier: `status_header` and
 * `wp_redirect` are filtered to throw, so the test sees which response would have been sent.
 *
 * @package Devxpert_MCP
 */

declare( strict_types = 1 );

namespace Devxpert_MCP\Tests\REST;

use Devxpert_MCP\Includes\Connectors\ConnectorSettings;
use Devxpert_MCP\Includes\Database\ConnectorApprovedUsers\Table as ApprovedUsersTable;
use Devxpert_MCP\Includes\Database\MCPServer\Query as MCPServerQuery;
use Devxpert_MCP\Includes\Database\MCPServer\Table as MCPServerTable;
use Devxpert_MCP\Includes\Database\MCPServerMeta\Table as MCPServerMetaTable;
use Devxpert_MCP\Includes\Database\OAuthAuthCodes\Table as AuthCodesTable;
use Devxpert_MCP\Includes\Database\OAuthClients\Table as ClientsTable;
use Devxpert_MCP\Includes\OAuth\AuthorizationController;
use Devxpert_MCP\Includes\OAuth\Repositories\ClientRepository;
use WP_UnitTestCase;

/**
 * @covers \Devxpert_MCP\Includes\OAuth\AuthorizationController::handle_post
 */
class AuthorizeApproveGateTest extends WP_UnitTestCase {

	private const REDIRECT = 'https://claude.ai/api/mcp/auth_callback';

	/** @var int Server that needs no approval. */
	private $open_server = 0;

	/** @var int Server that requires admin approval. */
	private $gated_server = 0;

	/** @var string */
	private $client_id = '';

	public function set_up(): void {
		parent::set_up();

		MCPServerTable::instance()->maybe_upgrade();
		MCPServerMetaTable::instance()->maybe_upgrade();
		ClientsTable::instance()->maybe_upgrade();
		AuthCodesTable::instance()->maybe_upgrade();
		ApprovedUsersTable::instance()->maybe_upgrade();

		$this->open_server  = $this->server( 'approve-gate-open' );
		$this->gated_server = $this->server( 'approve-gate-gated' );

		ConnectorSettings::save_server_settings( $this->open_server, array( 'enabled_slugs' => array( 'claude' ), 'allow_other' => false, 'require_admin_approval' => false ) );
		ConnectorSettings::save_server_settings( $this->gated_server, array( 'enabled_slugs' => array( 'claude' ), 'allow_other' => false, 'require_admin_approval' => true ) );

		$this->client_id = 'approve-gate-' . wp_generate_password( 12, false );
		ClientRepository::create(
			array(
				'client_id'      => $this->client_id,
				'server_id'      => $this->open_server,
				'client_name'    => 'Claude',
				'redirect_uris'  => array( self::REDIRECT ),
				'connector_slug' => 'claude',
			)
		);

		// Pretty permalinks, so a server's MCP URL is /wp-json/<namespace>/<route>.
		$this->set_permalink_structure( '/%postname%/' );

		add_filter( 'wp_redirect', array( $this, 'stop_at_redirect' ), 0 );
		add_filter( 'status_header', array( $this, 'stop_at_page' ), 0, 2 );
	}

	public function tear_down(): void {
		remove_filter( 'wp_redirect', array( $this, 'stop_at_redirect' ), 0 );
		remove_filter( 'status_header', array( $this, 'stop_at_page' ), 0 );
		$_POST = array();
		parent::tear_down();
	}

	/**
	 * Throw instead of redirecting.
	 *
	 * @param string $location Location.
	 * @return string
	 * @throws AuthorizeStop Always.
	 */
	public function stop_at_redirect( $location ) {
		throw new AuthorizeStop( 'redirect:' . (string) $location );
	}

	/**
	 * Throw instead of rendering a page. MessagePage sets the status first.
	 *
	 * @param string $header Status header.
	 * @param int    $code   Status code.
	 * @return string
	 * @throws AuthorizeStop Always.
	 */
	public function stop_at_page( $header, $code ) {
		throw new AuthorizeStop( 'page:' . (int) $code );
	}

	private function server( string $slug ): int {
		return (int) MCPServerQuery::instance()->add_item(
			array(
				'server_name'            => $slug,
				'server_slug'            => $slug,
				'description'            => '',
				'is_enabled'             => 1,
				'registered_from'        => 'database',
				'server_route_namespace' => 'mcp',
				'server_route'           => $slug,
				'server_version'         => 'v1.0.0',
			)
		);
	}

	/**
	 * POST approve, as the current user, naming one server's resource, and say what came back.
	 *
	 * @param string $slug Server route.
	 * @return string "redirect:<url>" or "page:<status>".
	 */
	private function approve_for( string $slug ): string {
		$_POST = array(
			// The nonce any consent page carries: it is not bound to the client or the server.
			'_wpnonce'              => wp_create_nonce( 'devxpert_mcp_oauth_authorize' ),
			'client_id'             => $this->client_id,
			'redirect_uri'          => self::REDIRECT,
			'response_type'         => 'code',
			'code_challenge'        => str_repeat( 'a', 43 ),
			'code_challenge_method' => 'S256',
			'state'                 => 's1',
			'scope'                 => 'mcp',
			'resource'              => rest_url( 'mcp/' . $slug ),
			'authorize_action'      => 'approve',
		);

		// The harness has already printed output, so the controller's header() calls warn. They are
		// not what is under test: swallow only that warning, for the length of this one call.
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
		set_error_handler(
			static function ( int $errno, string $message ): bool {
				return E_WARNING === $errno && false !== strpos( $message, 'Cannot modify header information' );
			}
		);

		try {
			AuthorizationController::instance()->handle_post();
		} catch ( AuthorizeStop $stop ) {
			return $stop->getMessage();
		} finally {
			restore_error_handler();
		}

		return 'fell-through';
	}

	private function codes_issued(): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM `' . $wpdb->prefix . 'devxpert_mcp_oauth_auth_codes`' );
	}

	public function test_a_user_awaiting_approval_is_not_issued_a_code(): void {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor );
		$before = $this->codes_issued();

		$outcome = $this->approve_for( 'approve-gate-gated' );

		$this->assertStringNotContainsString( 'code=', $outcome, 'A user waiting for admin approval was issued a code.' );
		$this->assertSame( 'page:200', $outcome, 'They should see the waiting-for-approval page.' );
		$this->assertSame( $before, $this->codes_issued() );
		$this->assertFalse( ConnectorSettings::is_user_approved_on_server( $this->gated_server, $editor ) );
	}

	public function test_the_same_user_is_still_issued_a_code_where_no_approval_is_needed(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$outcome = $this->approve_for( 'approve-gate-open' );

		$this->assertStringStartsWith( 'redirect:' . self::REDIRECT, $outcome );
		$this->assertStringContainsString( 'code=', $outcome );
	}

	public function test_a_disabled_connector_is_refused_on_the_post_too(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		ConnectorSettings::save_server_settings( $this->gated_server, array( 'enabled_slugs' => array() ) );

		$outcome = $this->approve_for( 'approve-gate-gated' );

		$this->assertStringNotContainsString( 'code=', $outcome );
		$this->assertStringContainsString( 'error=access_denied', $outcome );
	}

	public function test_resources_resolve_to_their_own_server(): void {
		$this->assertSame( $this->gated_server, AuthorizationController::server_id_from_resource( rest_url( 'mcp/approve-gate-gated' ) ) );
		$this->assertSame( $this->open_server, AuthorizationController::server_id_from_resource( rest_url( 'mcp/approve-gate-open' ) ) );
	}

	/**
	 * On a plain-permalink site every server's URL is /index.php?rest_route=/<namespace>/<route>.
	 * Comparing paths alone made them all "/index.php", so every resource resolved to whichever
	 * server was listed first, and the gates ran against that server instead of the one named.
	 */
	public function test_resources_resolve_to_their_own_server_with_plain_permalinks(): void {
		$this->set_permalink_structure( '' );

		$this->assertStringContainsString( 'rest_route=', rest_url( 'mcp/approve-gate-gated' ), 'Precondition: plain REST URLs.' );
		$this->assertSame( $this->gated_server, AuthorizationController::server_id_from_resource( rest_url( 'mcp/approve-gate-gated' ) ) );
		$this->assertSame( $this->open_server, AuthorizationController::server_id_from_resource( rest_url( 'mcp/approve-gate-open' ) ) );
		$this->assertSame( 0, AuthorizationController::server_id_from_resource( rest_url( 'mcp/no-such-server' ) ) );
		$this->assertSame( 0, AuthorizationController::server_id_from_resource( home_url( '/index.php' ) ) );
	}

	public function test_an_administrator_still_approves_themselves(): void {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );

		$outcome = $this->approve_for( 'approve-gate-gated' );

		$this->assertStringContainsString( 'code=', $outcome );
		$this->assertTrue( ConnectorSettings::is_user_approved_on_server( $this->gated_server, $admin ) );
	}
}

/**
 * Thrown where the controller would have sent its response.
 */
final class AuthorizeStop extends \RuntimeException {}
