<?php
/**
 * "Advanced features" switch.
 *
 * The Pro module (pro/) ships inside this plugin but only loads once an
 * administrator switches it on here. The state is the `devxpert_pro_active`
 * option, read by the main plugin file before it loads the module.
 *
 * The advanced features are free. There is no licence, key or password: any
 * administrator can switch them on.
 *
 * @package Devxpert_MCP
 */

namespace Devxpert_MCP\Admin\Partials;

use Devxpert_Main_Menu\SettingsPage;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Renders the Pro card on the Devxpert dashboard and handles its buttons.
 */
final class ProActivation {

	/** Option holding whether Pro is switched on. */
	public const OPTION = 'devxpert_pro_active';

	/** admin-post action names. */
	public const ACTION_ACTIVATE   = 'devxpert_pro_activate';
	public const ACTION_DEACTIVATE = 'devxpert_pro_deactivate';

	/** @var self|null */
	private static $instance = null;

	/**
	 * Singleton accessor.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Whether Pro is switched on.
	 */
	public static function is_active(): bool {
		return (bool) get_option( self::OPTION, false );
	}

	/**
	 * Card on the Devxpert dashboard (hooked to `devxpert_dashboard_after_cards`).
	 *
	 * @return void
	 */
	public function render_card(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$active = self::is_active();
		$action = $active ? self::ACTION_DEACTIVATE : self::ACTION_ACTIVATE;
		?>
		<div class="devxpert-dashboard__card devxpert-dashboard__card--pro">
			<h2>
				<?php esc_html_e( 'Advanced features', 'devxpert-mcp' ); ?>
				<?php if ( $active ) : ?>
					<span class="devxpert-pro-badge"><?php esc_html_e( 'On', 'devxpert-mcp' ); ?></span>
				<?php endif; ?>
			</h2>
			<p>
				<?php
				echo $active
					? esc_html__( 'Fleet, n8n, MCP embeds, membership access rules and the extra integration abilities are switched on.', 'devxpert-mcp' )
					: esc_html__( 'Switch on Fleet, n8n, MCP embeds, membership access rules and the extra integration abilities.', 'devxpert-mcp' );
				?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
				<?php wp_nonce_field( $action ); ?>
				<button type="submit" class="button <?php echo $active ? '' : 'button-primary'; ?>">
					<?php echo $active ? esc_html__( 'Turn off advanced features', 'devxpert-mcp' ) : esc_html__( 'Turn on advanced features', 'devxpert-mcp' ); ?>
				</button>
			</form>
		</div>
		<?php
	}

	/**
	 * admin-post handler: switch Pro on.
	 *
	 * @return void
	 */
	public function handle_activate(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'devxpert-mcp' ), 403 );
		}
		check_admin_referer( self::ACTION_ACTIVATE );

		// Load the module for this request so its tables are created now.
		require_once \DEVXPERT_MCP_PLUGIN_PATH . 'pro/devxpert-pro.php';
		if ( function_exists( '\Devxpert_Pro\devxpert_pro_activate' ) ) {
			\Devxpert_Pro\devxpert_pro_activate();
		}

		update_option( self::OPTION, 1, true );

		/** Fires after Pro is switched on. */
		do_action( 'devxpert_pro_activated' );

		$this->redirect( 'pro_activated' );
	}

	/**
	 * admin-post handler: switch Pro off. Its data stays in the database.
	 *
	 * @return void
	 */
	public function handle_deactivate(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'devxpert-mcp' ), 403 );
		}
		check_admin_referer( self::ACTION_DEACTIVATE );

		if ( function_exists( '\Devxpert_Pro\devxpert_pro_deactivate' ) ) {
			\Devxpert_Pro\devxpert_pro_deactivate();
		}

		update_option( self::OPTION, 0, true );

		/** Fires after Pro is switched off. */
		do_action( 'devxpert_pro_deactivated' );

		$this->redirect( 'pro_deactivated' );
	}

	/**
	 * Show the result of the last switch on the dashboard.
	 *
	 * @return void
	 */
	public function render_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$notice = isset( $_GET['devxpert_pro'] ) ? sanitize_text_field( wp_unslash( $_GET['devxpert_pro'] ) ) : '';
		if ( '' === $notice ) {
			return;
		}

		// Only the two known flags print anything: the text never comes from the URL.
		if ( 'pro_activated' === $notice ) {
			$class = 'notice-success';
			$text  = __( 'Advanced features are on.', 'devxpert-mcp' );
		} elseif ( 'pro_deactivated' === $notice ) {
			$class = 'notice-info';
			$text  = __( 'Advanced features are off. Their settings and data are kept.', 'devxpert-mcp' );
		} else {
			return;
		}

		printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $text ) );
	}

	/**
	 * Back to the dashboard with a result flag.
	 *
	 * @param string $result Result flag.
	 * @return void
	 */
	private function redirect( string $result ): void {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => SettingsPage::PARENT_SLUG,
					'devxpert_pro' => rawurlencode( $result ),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
