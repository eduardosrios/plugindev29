<?php
/**
 * Protected agency authority and operator-controlled recovery.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Separates plugin settings management from WordPress capabilities.
 *
 * @since 1.0.0
 */
final class SCST_Authorization {
	/**
	 * Checks the sole server-controlled recovery switch.
	 *
	 * @since 1.0.0
	 * @return bool Whether customization interception must be bypassed.
	 */
	public function scst_is_recovery() {
		return defined( 'SCST_RECOVERY_MODE' ) && true === SCST_RECOVERY_MODE;
	}

	/**
	 * Checks designation together with the account's present authority.
	 *
	 * @since 1.0.0
	 * @param int $user_id Actual account ID.
	 * @return bool Whether this is an eligible protected manager.
	 */
	public function scst_is_protected_manager( $user_id ) {
		$state = get_option( 'scst_protection', array() );
		return is_int( $user_id ) && 0 < $user_id && is_array( $state ) && in_array( $user_id, $state['managers'] ?? array(), true ) && user_can( $user_id, 'manage_options' );
	}

	/**
	 * Checks one actual management operation.
	 *
	 * @since 1.0.0
	 * @param string $operation Settings, protected, import, routes, deny, secrets, css or unfiltered.
	 * @param int    $user_id Optional. Account ID; zero means current user.
	 * @return bool Whether current WordPress and plugin authority permit it.
	 */
	public function scst_can_manage( $operation, $user_id = 0 ) {
		$user_id = 0 === $user_id ? get_current_user_id() : $user_id;
		if ( ! is_int( $user_id ) || 1 > $user_id || ! user_can( $user_id, 'read' ) ) {
			return false;
		}
		$protected = $this->scst_is_protected_manager( $user_id );
		if ( $this->scst_is_recovery() && user_can( $user_id, 'manage_options' ) ) {
			$protected = true;
		}
		if ( in_array( $operation, array( 'unfiltered', 'javascript', 'js' ), true ) ) {
			return $protected && user_can( $user_id, 'unfiltered_html' );
		}
		if ( 'css' === $operation ) {
			return $protected && user_can( $user_id, 'edit_css' );
		}
		if ( ! in_array( $operation, array( 'settings', 'manage' ), true ) ) {
			return $protected;
		}
		if ( $protected ) {
			return true;
		}
		$state      = get_option( 'scst_protection', array() );
		$delegation = is_array( $state ) ? ( $state['delegation'] ?? array() ) : array();
		$user       = get_userdata( $user_id );
		return $user && ( in_array( $user_id, $delegation['users'] ?? array(), true ) || array_intersect( $user->roles, $delegation['roles'] ?? array() ) );
	}

	/**
	 * Maps only the plugin's own meta capability.
	 *
	 * @since 1.0.0
	 * @param array  $caps Required primitive capabilities.
	 * @param string $cap Requested capability.
	 * @param int    $user_id Account being checked.
	 * @return array Unchanged core requirements or plugin-management result.
	 */
	public function scst_map_capability( $caps, $cap, $user_id ) {
		if ( 'scst_manage' !== $cap ) {
			return $caps;
		}
		return $this->scst_can_manage( 'settings', $user_id ) ? array( 'read' ) : array( 'do_not_allow' );
	}

	/**
	 * Updates designation without removing the last eligible manager.
	 *
	 * @since 1.0.0
	 * @param array      $manager_ids Existing eligible administrator IDs.
	 * @param array      $delegation Optional. Existing role/user settings delegates.
	 * @param array|null $expected_state Optional. Exact captured authority state for stale protection.
	 * @return bool|WP_Error Saved designation or rejection.
	 */
	public function scst_save_managers( array $manager_ids, array $delegation = array(), ?array $expected_state = null ) {
		if ( ! $this->scst_can_manage( 'protected' ) ) {
			return new WP_Error( 'scst_access_forbidden', __( 'Only an agency manager can change agency access.', 'studiocrest' ) );
		}
		$guard = wp_generate_uuid4();
		if ( ! add_option( 'scst_authority_guard', $guard, '', false ) ) {
			return new WP_Error( 'scst_access_busy', __( 'An agency access change is already running. Try again after it finishes.', 'studiocrest' ) );
		}
		try {
			$current = get_option( 'scst_protection', array() );
			if ( null !== $expected_state && $current !== $expected_state ) {
				return new WP_Error( 'scst_access_stale', __( 'Agency access changed in another request. Reload before saving.', 'studiocrest' ) );
			}
			if ( ! $this->scst_can_manage( 'protected' ) || array() === $manager_ids ) {
				return new WP_Error( 'scst_manager_required', __( 'Keep at least one authorized agency manager.', 'studiocrest' ) );
			}
			foreach ( $manager_ids as $id ) {
				if ( ! is_int( $id ) || 1 > $id || ! user_can( $id, 'manage_options' ) ) {
					return new WP_Error( 'scst_invalid_manager', __( 'Choose an existing administrator with settings authority.', 'studiocrest' ) );
				}
			}
			$schema = new SCST_Schema();
			foreach ( array( 'roles', 'users' ) as $kind ) {
				$checked = $schema->scst_validate_value( $delegation[ $kind ] ?? array(), array( 'type' => $kind ), 'delegation.' . $kind );
				if ( is_wp_error( $checked ) ) {
					return $checked;
				}
				$delegation[ $kind ] = $checked;
			}
			$next = array(
				'managers'   => array_values( array_unique( $manager_ids ) ),
				'delegation' => $delegation,
			);
			update_option( 'scst_protection', $next, false );
			return get_option( 'scst_protection' ) === $next;
		} finally {
			if ( get_option( 'scst_authority_guard' ) === $guard ) {
				delete_option( 'scst_authority_guard' );
			}
		}
	}

	/**
	 * Checks a configured entity's role-and-user audience intersection.
	 *
	 * @since 1.0.0
	 * @param array $audience Role slugs and local user IDs.
	 * @param int   $user_id Intended viewer.
	 * @return bool Whether both configured selectors match.
	 */
	public function scst_matches_audience( array $audience, $user_id ) {
		if ( true === ( $audience['requires_local_users'] ?? false ) ) {
			return false;
		}
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return false;
		}
		$roles = $audience['roles'] ?? array();
		$users = $audience['users'] ?? array();
		return ( array() === $roles || (bool) array_intersect( $roles, $user->roles ) ) && ( array() === $users || in_array( $user_id, $users, true ) );
	}
}
