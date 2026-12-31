<?php
/**
 * After the standalone Abilities Manager is switched off.
 *
 * The Abilities Manager ships inside Devxpert MCP now. The plugin file
 * switches the old standalone copy off on the first request after an update
 * (devxpert_mcp_retire_standalone_abilities_manager()). This class does the two
 * things left to do while that old plugin's folder is still on disk:
 *
 * - tells administrators who can delete plugins that it can be deleted;
 * - keeps deleting it from removing the data the bundled copy now uses.
 *   The old plugin's uninstall script drops the abilities tables and settings
 *   when "delete data on uninstall" is on. That setting is held off while the
 *   old folder exists and put back once it is gone.
 *
 * @package Devxpert_MCP
 */

namespace Devxpert_MCP\Admin\Partials;

defined( 'ABSPATH' ) || exit;

/**
 * Notice and data guard for the retired standalone Abilities Manager.
 */
final class AbilitiesManagerTakeover {

	/** Set when the standalone plugin was switched off by Devxpert MCP. */
	public const RETIRED_OPTION = 'devxpert_mcp_abilities_manager_retired';

	/** Set while the "delete data on uninstall" setting is being held off. */
	public const HELD_OPTION = 'devxpert_mcp_abilities_delete_data_held';

	/** The Abilities Manager's own "delete data on uninstall" setting. */
	public const DELETE_DATA_OPTION = 'devxpert_abilities_uninstall_delete_data';

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	protected static $_instance = null; // phpcs:ignore PSR2.Classes.PropertyDeclaration.Underscore -- Plugin-wide singleton convention.

	/**
	 * Get the instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$_instance ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	/**
	 * No dependencies.
	 */
	private function __construct() {}

	/**
	 * Whether the old standalone plugin's folder is still installed.
	 *
	 * @return bool
	 */
	public static function standalone_installed(): bool {
		return file_exists( trailingslashit( WP_PLUGIN_DIR ) . 'devxpert-abilities-manager/devxpert-abilities-manager.php' );
	}

	/**
	 * Hold the delete-data setting off while the old folder exists; restore it after.
	 *
	 * Hooked to `admin_init`.
	 *
	 * @return void
	 */
	public function guard_shared_data(): void {
		if ( self::standalone_installed() ) {
			if ( get_option( self::DELETE_DATA_OPTION ) ) {
				update_option( self::DELETE_DATA_OPTION, 0 );
				update_option( self::HELD_OPTION, 1, false );
			}
			return;
		}

		if ( get_option( self::HELD_OPTION ) ) {
			update_option( self::DELETE_DATA_OPTION, 1 );
			delete_option( self::HELD_OPTION );
		}
		delete_option( self::RETIRED_OPTION );
	}

	/**
	 * Tell administrators the old plugin can be deleted.
	 *
	 * Hooked to `admin_notices`.
	 *
	 * @return void
	 */
	public function render_notice(): void {
		if ( ! get_option( self::RETIRED_OPTION ) || ! self::standalone_installed() || ! current_user_can( 'delete_plugins' ) ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p>
				<?php esc_html_e( 'The Abilities Manager is now part of Devxpert MCP, so the separate Devxpert Abilities Manager plugin has been switched off. Your abilities and settings are kept. You can delete the old plugin from the Plugins screen.', 'devxpert-mcp' ); ?>
				<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Go to Plugins', 'devxpert-mcp' ); ?></a>
			</p>
		</div>
		<?php
	}
}
