<?php
namespace Devxpert_Advanced\Includes;

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/**
 * Define the internationalization functionality
 *
 * @package    Devxpert_Advanced
 * @subpackage Devxpert_Advanced/includes
 */
class I18n {

	/**
	 * Actually load the plugin textdomain on `init`
	 */
	public function do_load_textdomain() {
		load_plugin_textdomain(
			'devxpert-mcp',
			false,
			plugin_basename( dirname( \DEVXPERT_ADVANCED_PLUGIN_FILE ) ) . '/languages/'
		);
	}
}
