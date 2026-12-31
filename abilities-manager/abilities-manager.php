<?php
/**
 * Loads the Abilities Manager, which ships inside Devxpert MCP.
 *
 * It used to be a separate plugin, devxpert-abilities-manager. Its code is
 * kept as it was; this file stands in for that plugin's main file. Devxpert
 * MCP's own Composer autoloader provides its classes and libraries, so it has
 * no vendor folder of its own.
 *
 * @package Devxpert_MCP
 */

namespace Devxpert_MCP\AbilitiesManager;

defined( 'ABSPATH' ) || exit;

if ( defined( 'DEVXPERT_ABILITIES_MANAGER_PLUGIN_FILE' ) ) {
	// Already loaded this request.
	return;
}

/**
 * Filters whether Devxpert MCP loads its bundled Abilities Manager.
 *
 * Return false, before this plugin loads, to run Devxpert MCP without the
 * ability library and its screens.
 *
 * @param bool $load Whether to load it. Default true.
 */
if ( ! apply_filters( 'devxpert_mcp_load_abilities_manager', true ) ) {
	return;
}

define( 'DEVXPERT_ABILITIES_MANAGER_PLUGIN_FILE', __FILE__ );

/**
 * Create or upgrade the Abilities Manager's tables. Run from Devxpert MCP's
 * activation hook.
 *
 * @return void
 */
function activate(): void {
	\Devxpert_Abilities_Manager\Includes\Utilities\Devxpert_Rebrand_Migration::instance()->maybe_run();
	\Devxpert_Abilities_Manager\Includes\Devxpert_Activator::activate();
}

/**
 * Run the Abilities Manager's deactivation step. Run from Devxpert MCP's
 * deactivation hook.
 *
 * @return void
 */
function deactivate(): void {
	\Devxpert_Abilities_Manager\Includes\Devxpert_Deactivator::deactivate();
}

// Earliest slot on plugins_loaded, as the standalone plugin used: the rebrand
// migration has to run before anything reads the renamed data.
add_action(
	'plugins_loaded',
	static function () {
		\Devxpert_Abilities_Manager\Includes\Utilities\Devxpert_Rebrand_Migration::instance()->maybe_run();
		add_action( 'plugins_loaded', array( \Devxpert_Abilities_Manager\Includes\Main::instance(), 'run' ), 0 );
	},
	PHP_INT_MIN
);
