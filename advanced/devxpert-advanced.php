<?php
/**
 * Devxpert Pro module.
 *
 * The former standalone Devxpert Pro plugin, now shipped inside Devxpert MCP
 * Manager. The main plugin file requires this once; activation and
 * deactivation are driven from there. Classes autoload through MCP Manager's
 * Composer autoloader (`Devxpert_Advanced\Includes\` → advanced/includes/,
 * `Devxpert_Advanced\Admin\` → advanced/admin/).
 *
 * @package Devxpert_Advanced
 */

namespace Devxpert_Advanced;

use Devxpert_Advanced\Includes\Main;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

if ( defined( 'DEVXPERT_ADVANCED_PLUGIN_FILE' ) || defined( 'DEVXPERT_PRO_PLUGIN_FILE' ) ) {
	// Already loaded, or an old standalone Devxpert Pro copy is still active and owns these features.
	return;
}

define( 'DEVXPERT_ADVANCED_PLUGIN_FILE', __FILE__ );

/**
 * Runs from MCP Manager's activation hook.
 *
 * @return void
 */
function devxpert_advanced_activate() {
	require_once __DIR__ . '/includes/Activator.php';
	Includes\Activator::activate();
}

/**
 * Runs from MCP Manager's deactivation hook.
 *
 * @return void
 */
function devxpert_advanced_deactivate() {
	require_once __DIR__ . '/includes/Deactivator.php';
	Includes\Deactivator::deactivate();
}

require __DIR__ . '/includes/Main.php';

add_action( 'plugins_loaded', array( Main::instance(), 'run' ), 0 );
