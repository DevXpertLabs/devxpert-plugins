<?php
/**
 * The advanced features are free: any administrator switches them on with no key or password.
 *
 * Also pins the result notice: it once printed whatever followed `pro_denied:` in the URL, so a
 * crafted link could put an attacker's words on the dashboard.
 *
 * @package Devxpert_MCP
 */

declare( strict_types = 1 );

namespace Devxpert_MCP\Tests\Admin\Partials;

use Devxpert_MCP\Admin\Partials\ProActivation;
use WP_UnitTestCase;

/**
 * @covers \Devxpert_MCP\Admin\Partials\ProActivation
 */
class ProActivationFreeTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		delete_option( ProActivation::OPTION );
		add_filter( 'wp_redirect', array( $this, 'stop_at_redirect' ), 0 );
	}

	public function tear_down(): void {
		remove_filter( 'wp_redirect', array( $this, 'stop_at_redirect' ), 0 );
		unset( $_REQUEST['_wpnonce'], $_POST['_wpnonce'], $_GET['devxpert_pro'] );
		parent::tear_down();
	}

	/**
	 * Throw instead of redirecting, so the handler's `exit` is never reached.
	 *
	 * @param string $location Location.
	 * @return string
	 * @throws ProActivationStop Always.
	 */
	public function stop_at_redirect( $location ) {
		throw new ProActivationStop( (string) $location );
	}

	public function test_an_administrator_turns_them_on_with_only_the_nonce(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( ProActivation::ACTION_ACTIVATE );
		$_POST['_wpnonce']    = $_REQUEST['_wpnonce'];

		try {
			ProActivation::instance()->handle_activate();
			$this->fail( 'The handler should redirect.' );
		} catch ( ProActivationStop $stop ) {
			$this->assertStringContainsString( 'devxpert_pro=pro_activated', $stop->getMessage() );
		}

		$this->assertTrue( ProActivation::is_active() );
	}

	public function test_no_licence_or_password_hook_remains(): void {
		$this->assertFalse( has_filter( 'devxpert_pro_activation_allowed' ) );

		ob_start();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		ProActivation::instance()->render_card();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Turn on advanced features', $html );
		$this->assertStringNotContainsStringIgnoringCase( 'password', $html );
		$this->assertStringNotContainsStringIgnoringCase( 'licen', $html );
	}

	public function test_the_notice_never_prints_text_from_the_url(): void {
		$_GET['devxpert_pro'] = 'pro_denied:Your site is compromised, call 555-0100';

		ob_start();
		ProActivation::instance()->render_notice();
		$html = (string) ob_get_clean();

		$this->assertSame( '', $html );
	}
}

/**
 * Thrown where the handler would have redirected.
 */
final class ProActivationStop extends \RuntimeException {}
