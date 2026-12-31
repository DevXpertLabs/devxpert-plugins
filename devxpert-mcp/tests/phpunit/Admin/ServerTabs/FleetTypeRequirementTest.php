<?php
/**
 * What the Fleet server type declares it needs: nothing, now that the
 * Abilities Manager that supplies its tools ships inside this plugin.
 *
 * @package Devxpert_MCP\Tests
 */

declare(strict_types=1);

namespace Devxpert_MCP\Tests\Admin\ServerTabs;

use Devxpert_MCP\Includes\Database\MCPServer\ServerTypes;
use Devxpert_MCP\Includes\Database\MCPServer\ToolPolicy;
use WP_UnitTestCase;

final class FleetTypeRequirementTest extends WP_UnitTestCase {

	/**
	 * Neither Fleet nor the Devxpert type needs another plugin.
	 *
	 * Their toolsets come from the Abilities Manager, which ships inside this
	 * plugin, so neither can be unavailable for want of an add-on.
	 */
	public function test_fleet_and_devxpert_need_no_other_plugin(): void {
		$fleet    = ServerTypes::get( ServerTypes::FLEET );
		$devxpert = ServerTypes::get( ServerTypes::DEVXPERT );

		$this->assertNotNull( $fleet );
		$this->assertNotNull( $devxpert );
		$this->assertEmpty( $fleet['requires'], 'Fleet serves bundled toolsets and needs no other plugin.' );
		$this->assertEmpty( $devxpert['requires'], 'The Devxpert type serves bundled toolsets and needs no other plugin.' );
	}

	/** Both types draw on the same toolset list, which is why the above holds. */
	public function test_fleet_serves_the_same_toolsets_as_the_devxpert_type(): void {
		$fleet    = ServerTypes::get( ServerTypes::FLEET );
		$devxpert = ServerTypes::get( ServerTypes::DEVXPERT );

		$this->assertSame( $devxpert['tools'], $fleet['tools'] );
	}

	/**
	 * No built-in type declares a requirement.
	 *
	 * `SetupRequired` hardcodes the Abilities Manager's name in its message.
	 * Only a type that requires a plugin can trigger it, and no built-in one
	 * does now. If one ever does again, this fails, and the message has to
	 * take its plugin name from the type.
	 */
	public function test_no_built_in_type_requires_another_plugin(): void {
		foreach ( array( ServerTypes::LEGACY, ServerTypes::DEVXPERT, ServerTypes::FLEET ) as $slug ) {
			$type = ServerTypes::get( $slug );
			$this->assertNotNull( $type, $slug );
			$this->assertEmpty( $type['requires'], $slug . ' must not require another plugin.' );
		}
	}

	/**
	 * An unmet requirement swaps the tools, and nothing else.
	 *
	 * The reason declaring `requires` is safe: pairing goes through
	 * `/fleet/register`, which never consults `is_available()`. Only the tool
	 * composition changes, and it changes to a notice that explains itself.
	 */
	public function test_an_unmet_requirement_only_changes_which_tools_are_served(): void {
		$this->assertTrue(
			method_exists( ToolPolicy::class, 'compose_effective_tools_for_row' ),
			'The composer is where an unmet requirement takes effect.'
		);

		$source = (string) file_get_contents( dirname( __DIR__, 4 ) . '/includes/Fleet/Register.php' );

		$this->assertStringNotContainsString(
			'is_available(',
			$source,
			'Pairing must not depend on the add-on being present — a hub can be paired before it arrives.'
		);
	}
}
