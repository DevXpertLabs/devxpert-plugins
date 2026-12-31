<?php
/**
 * Absorbed ability class scaffolded from devxpert-core-abilities (Feature 046).
 *
 * @license    GPL-2.0-or-later
 * @package    Devxpert_Abilities_Manager
 * @subpackage Includes\Abilities\Users
 * @since      0.1.0
 */

namespace Devxpert_Abilities_Manager\Includes\Abilities\Users;

use Devxpert_Abilities_Manager\Includes\Modules\Library\Ability_Definition;
use Devxpert_Abilities_Manager\Includes\Abilities\Utilities\User_Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Delete_User ability class (absorbed).
 */
class Delete_User extends Ability_Definition {

	/**
	 * Full ability spec for wp_register_ability().
	 *
	 * @return array
	 */
	protected function ability(): array {
		return array(
			'name' => 'users/delete-user',
			'args' => array(
				'label'               => __( 'Delete User', 'devxpert-mcp' ),
				'description'         => __( 'Delete a WordPress user. Optionally reassign their content to another user.', 'devxpert-mcp' ),
				'category'            => 'devxpert-users',
				'execute_callback'    => array( $this, 'execute' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'manage_options' );
				},
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'user'     => array(
							'type'        => array( 'string', 'integer' ),
							'description' => __( 'User ID, login, email, or slug to delete.', 'devxpert-mcp' ),
						),
						'reassign' => array(
							'type'        => array( 'string', 'integer' ),
							'description' => __( 'Optional user ID/login/email to reassign content to. Omit to delete content.', 'devxpert-mcp' ),
						),
					),
					'required'             => array( 'user' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'success'       => array( 'type' => 'boolean' ),
						'message'       => array( 'type' => 'string' ),
						'deleted_user'  => array( 'type' => 'string' ),
						'reassigned_to' => array( 'type' => 'integer' ),
					),
				),
				'meta'                => array(
					'devxpert'     => array(
						'tab_group'       => 'users',
						'sub_group'       => 'users',
						'sub_group_label' => __( 'Users', 'devxpert-mcp' ),
					),
					'show_in_rest' => true,
					'mcp'          => array(
						'public' => false,
						'type'   => 'tool',
					),
					'annotations'  => array(
						'readonly'    => false,
						'destructive' => true,
						'idempotent'  => true,
					),
				),
			),
		);
	}

	/**
	 * Execute the ability.
	 *
	 * @param array $input Ability input payload.
	 * @return array
	 */
	public function execute( array $input = array() ): array {
		if ( empty( $input['user'] ) ) {
			return array(
				'success' => false,
				'message' => __( 'No user specified.', 'devxpert-mcp' ),
			);
		}

		$user = User_Helpers::resolve_user( $input['user'] );

		if ( null === $user ) {
			return array(
				'success' => false,
				/* translators: %s: user identifier */
				'message' => sprintf( __( 'No user found matching "%s".', 'devxpert-mcp' ), (string) $input['user'] ),
			);
		}

		if ( get_current_user_id() === (int) $user->ID ) {
			return array(
				'success' => false,
				'message' => __( 'You cannot delete the currently logged-in user.', 'devxpert-mcp' ),
			);
		}

		$reassign_id = null;
		if ( ! empty( $input['reassign'] ) ) {
			$reassign_user = User_Helpers::resolve_user( $input['reassign'] );
			if ( null === $reassign_user ) {
				return array(
					'success' => false,
					/* translators: %s: user identifier */
					'message' => sprintf( __( 'No reassign user found matching "%s".', 'devxpert-mcp' ), (string) $input['reassign'] ),
				);
			}
			$reassign_id = (int) $reassign_user->ID;
		}

		if ( is_multisite() ) {
			if ( ! function_exists( 'wpmu_delete_user' ) ) {
				require_once ABSPATH . 'wp-admin/includes/ms.php';
			}
			$result = wpmu_delete_user( (int) $user->ID );
		} else {
			if ( ! function_exists( 'wp_delete_user' ) ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
			}
			$result = wp_delete_user( (int) $user->ID, $reassign_id );
		}

		if ( ! $result ) {
			return array(
				'success' => false,
				/* translators: %s: user login */
				'message' => sprintf( __( 'Failed to delete user "%s".', 'devxpert-mcp' ), $user->user_login ),
			);
		}

		$response = array(
			'success'      => true,
			/* translators: %s: user login */
			'message'      => sprintf( __( 'User "%s" deleted.', 'devxpert-mcp' ), $user->user_login ),
			'deleted_user' => $user->user_login,
		);

		if ( null !== $reassign_id ) {
			$response['reassigned_to'] = $reassign_id;
		}

		return $response;
	}
}
