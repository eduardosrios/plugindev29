<?php
/**
 * Protected native agency manager designation and ordinary settings delegation.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps protected authority outside portable settings and ordinary profile forms.
 *
 * @since 1.0.0
 */
trait SCST_Admin_Access {
	/**
	 * Submitted selections retained only for this response.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private $scst_access_proposal = null;
	/**
	 * Recoverable access-form rejection.
	 *
	 * @since 1.0.0
	 * @var WP_Error|null
	 */
	private $scst_access_error = null;
	/**
	 * Exact removals waiting for an explicit confirmation.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private $scst_access_removals = array();
	/**
	 * Actual authority snapshot used to name pending removals.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private $scst_access_review_state = null;
	/**
	 * Whether the protected save completed in this request.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private $scst_access_saved = false;

	/**
	 * Signs the actual complete local protection state for this account.
	 *
	 * @since 1.0.0
	 * @param array $state Actual protection option, including native key order.
	 * @return string Account-bound fingerprint; no authority values are exposed.
	 */
	private function scst_access_fingerprint( array $state ) {
		return hash_hmac( 'sha256', get_current_user_id() . ':' . wp_json_encode( $state ), wp_salt( 'nonce' ) );
	}

	/**
	 * Decodes native checkbox lists without converting malformed identities.
	 *
	 * @since 1.0.0
	 * @param mixed $values Unslashed, text-sanitized native list.
	 * @param bool  $account_ids Whether actual numeric account IDs are required.
	 * @return array|WP_Error Exact unique identities or rejection.
	 */
	private function scst_access_list( $values, $account_ids ) {
		if ( ! is_array( $values ) || ! array_is_list( $values ) ) {
			return new WP_Error( 'scst_access_invalid', __( 'Choose existing accounts and roles using the listed controls.', 'studiocrest' ) );
		}
		$result = array();
		foreach ( $values as $value ) {
			if ( ! is_string( $value ) || '' === $value || ( $account_ids && ( ! ctype_digit( $value ) || 1 > (int) $value || (string) (int) $value !== $value ) ) ) {
				return new WP_Error( 'scst_access_invalid', __( 'Choose existing accounts and roles using the listed controls.', 'studiocrest' ) );
			}
			$result[] = $account_ids ? (int) $value : $value;
		}
		return count( array_unique( $result ) ) === count( $result ) ? $result : new WP_Error( 'scst_access_duplicate', __( 'Each account or role may be selected once.', 'studiocrest' ) );
	}

	/**
	 * Qualifies the exact proposed existing local accounts and roles.
	 *
	 * @since 1.0.0
	 * @param array $proposal Typed checkbox proposal.
	 * @return true|WP_Error Accepted proposal or recoverable error.
	 */
	private function scst_access_validate( array $proposal ) {
		if ( array() === $proposal['managers'] ) {
			return new WP_Error( 'scst_manager_required', __( 'Keep at least one existing administrator as an agency manager.', 'studiocrest' ) );
		}
		foreach ( $proposal['managers'] as $id ) {
			$user = get_userdata( $id );
			if ( ! $user || ! in_array( 'administrator', $user->roles, true ) || ! user_can( $id, 'manage_options' ) ) {
				return new WP_Error( 'scst_invalid_manager', __( 'Agency managers must be existing administrators with settings authority.', 'studiocrest' ) );
			}
		}
		foreach ( $proposal['delegation']['users'] as $id ) {
			if ( ! get_userdata( $id ) ) {
				return new WP_Error( 'scst_invalid_delegate', __( 'Choose existing local accounts for settings delegation.', 'studiocrest' ) );
			}
		}
		foreach ( $proposal['delegation']['roles'] as $role ) {
			if ( ! wp_roles()->is_role( $role ) ) {
				return new WP_Error( 'scst_invalid_role', __( 'Choose existing roles for settings delegation.', 'studiocrest' ) );
			}
		}
		return true;
	}

	/**
	 * Formats an actual local account without exposing email or credentials.
	 *
	 * @since 1.0.0
	 * @param int $id Local account identity.
	 * @return string Familiar visible account label.
	 */
	private function scst_access_user_label( $id ) {
		$user = get_userdata( $id );
		if ( ! $user ) {
			/* translators: %d: unavailable local account ID. */
			return sprintf( __( 'Unavailable account #%d', 'studiocrest' ), $id );
		}
		/* translators: 1: display name, 2: login name, 3: local account ID. */
		return sprintf( __( '%1$s (%2$s, #%3$d)', 'studiocrest' ), $user->display_name, $user->user_login, $id );
	}

	/**
	 * Names the exact existing authority assignments that would be removed.
	 *
	 * @since 1.0.0
	 * @param array $state Actual current protection document.
	 * @param array $proposal Valid proposed selections.
	 * @return array Explicit removal labels for native confirmation.
	 */
	private function scst_access_removed( array $state, array $proposal ) {
		$removed = array();
		foreach ( array_diff( $state['managers'] ?? array(), $proposal['managers'] ) as $id ) {
			/* translators: %s: local account label. */
			$removed[] = sprintf( __( 'Agency manager: %s', 'studiocrest' ), $this->scst_access_user_label( $id ) );
		}
		foreach ( array_diff( $state['delegation']['users'] ?? array(), $proposal['delegation']['users'] ) as $id ) {
			/* translators: %s: local account label. */
			$removed[] = sprintf( __( 'Settings delegate account: %s', 'studiocrest' ), $this->scst_access_user_label( $id ) );
		}
		foreach ( array_diff( $state['delegation']['roles'] ?? array(), $proposal['delegation']['roles'] ) as $role ) {
			$name = wp_roles()->roles[ $role ]['name'] ?? $role;
			/* translators: %s: existing role name. */
			$removed[] = sprintf( __( 'Settings delegate role: %s', 'studiocrest' ), translate_user_role( $name ) );
		}
		return $removed;
	}

	/**
	 * Executes one protected, nonce-qualified and stale-guarded native submission.
	 *
	 * @since 1.0.0
	 */
	public function scst_access_handle() {
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			wp_die( esc_html__( 'Only an authorized agency manager can change agency access.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		$managers                   = isset( $_POST['scst_access_managers'] ) ? map_deep( wp_unslash( $_POST['scst_access_managers'] ), 'sanitize_text_field' ) : array();
		$users                      = isset( $_POST['scst_access_users'] ) ? map_deep( wp_unslash( $_POST['scst_access_users'] ), 'sanitize_text_field' ) : array();
		$roles                      = isset( $_POST['scst_access_roles'] ) ? map_deep( wp_unslash( $_POST['scst_access_roles'] ), 'sanitize_text_field' ) : array();
		$this->scst_access_proposal = array(
			'managers'   => is_array( $managers ) ? array_values( array_filter( $managers, 'is_string' ) ) : array(),
			'delegation' => array(
				'users' => is_array( $users ) ? array_values( array_filter( $users, 'is_string' ) ) : array(),
				'roles' => is_array( $roles ) ? array_values( array_filter( $roles, 'is_string' ) ) : array(),
			),
		);
		$nonce                      = isset( $_POST['scst_access_nonce'] ) && is_string( $_POST['scst_access_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['scst_access_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'scst_agency_access' ) ) {
			$this->scst_access_error = new WP_Error( 'scst_access_nonce', __( 'The access form expired. Review your selections and try again.', 'studiocrest' ) );
			$this->scst_access_respond();
			return;
		}
		$state = get_option( 'scst_protection', array() );
		$token = isset( $_POST['scst_access_state'] ) && is_string( $_POST['scst_access_state'] ) ? sanitize_text_field( wp_unslash( $_POST['scst_access_state'] ) ) : '';
		if ( ! is_array( $state ) || ! hash_equals( $this->scst_access_fingerprint( $state ), $token ) ) {
			$this->scst_access_error = new WP_Error( 'scst_access_stale', __( 'Agency access changed after this form opened. Review your selections against the current accounts and submit again.', 'studiocrest' ) );
			$this->scst_access_respond();
			return;
		}
		$typed_managers = $this->scst_access_list( $managers, true );
		$typed_users    = $this->scst_access_list( $users, true );
		$typed_roles    = $this->scst_access_list( $roles, false );
		foreach ( array( $typed_managers, $typed_users, $typed_roles ) as $checked ) {
			if ( is_wp_error( $checked ) ) {
				$this->scst_access_error = $checked;
				$this->scst_access_respond();
				return;
			}
		}
		$this->scst_access_proposal = array(
			'managers'   => $typed_managers,
			'delegation' => array(
				'roles' => $typed_roles,
				'users' => $typed_users,
			),
		);
		$valid                      = $this->scst_access_validate( $this->scst_access_proposal );
		if ( is_wp_error( $valid ) ) {
			$this->scst_access_error = $valid;
			$this->scst_access_respond();
			return;
		}
		$this->scst_access_removals     = $this->scst_access_removed( $state, $this->scst_access_proposal );
		$this->scst_access_review_state = $state;
		$confirmed                      = isset( $_POST['scst_access_confirmed'] ) && is_string( $_POST['scst_access_confirmed'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['scst_access_confirmed'] ) );
		$confirmation                   = isset( $_POST['scst_access_confirmation'] ) && is_string( $_POST['scst_access_confirmation'] ) ? sanitize_text_field( wp_unslash( $_POST['scst_access_confirmation'] ) ) : '';
		$expected_confirmation          = hash_hmac( 'sha256', $token . ':' . wp_json_encode( $this->scst_access_proposal ), wp_salt( 'nonce' ) );
		if ( array() !== $this->scst_access_removals && ( ! $confirmed || ! hash_equals( $expected_confirmation, $confirmation ) ) ) {
			$this->scst_access_respond();
			return;
		}
		$result = $this->scst_authorization->scst_save_managers( $typed_managers, $this->scst_access_proposal['delegation'], $state );
		if ( true !== $result ) {
			$this->scst_access_error    = is_wp_error( $result ) ? $result : new WP_Error( 'scst_access_save', __( 'Agency access could not be saved. Review your selections and try again.', 'studiocrest' ) );
			$this->scst_access_removals = array();
		} else {
			$this->scst_access_saved    = true;
			$this->scst_access_proposal = null;
			$this->scst_access_removals = array();
		}
		$this->scst_access_respond();
	}

	/**
	 * Returns the same Profiles shell while retaining request-local feedback.
	 *
	 * @since 1.0.0
	 */
	private function scst_access_respond() {
		if ( ! $this->scst_access_saved && ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			wp_die( esc_html__( 'Agency authority changed before this save completed. Reload Profiles using an authorized agency manager.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		require_once ABSPATH . 'wp-admin/admin-header.php';
		if ( $this->scst_can_view() ) {
			$this->scst_render_page();
		} else {
			echo '<div class="wrap"><h1>' . esc_html__( 'Agency access saved', 'studiocrest' ) . '</h1><div class="notice notice-success" role="status"><p>' . esc_html__( 'Your agency access changes were saved. Your account no longer has access to the StudioCrest settings.', 'studiocrest' ) . '</p></div><p><a href="' . esc_url( admin_url() ) . '">' . esc_html__( 'Return to Dashboard', 'studiocrest' ) . '</a></p></div>';
		}
		require_once ABSPATH . 'wp-admin/admin-footer.php';
		exit;
	}

	/**
	 * Renders protected local controls after the Profiles common form.
	 *
	 * @since 1.0.0
	 * @param string $page Actual root settings page.
	 * @param array  $context Root page context; retained for the shared hook signature.
	 */
	public function scst_access_panel( $page, array $context = array() ) {
		if ( 'profiles' !== $page || ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			return;
		}
		$state = get_option( 'scst_protection', array() );
		if ( ! is_array( $state ) ) {
			return;
		}
		if ( array() !== $this->scst_access_removals && $state !== $this->scst_access_review_state ) {
			$this->scst_access_removals = array();
			$this->scst_access_error    = new WP_Error( 'scst_access_stale', __( 'Agency access changed while preparing this review. Check your selections and submit again to review the current removals.', 'studiocrest' ) );
		}
		$proposal = $this->scst_access_proposal ?? array(
			'managers'   => $state['managers'] ?? array(),
			'delegation' => $state['delegation'] ?? array(
				'roles' => array(),
				'users' => array(),
			),
		);
		$token    = $this->scst_access_fingerprint( $state );
		$users    = get_users(
			array(
				'orderby' => 'display_name',
				'order'   => 'ASC',
			)
		);
		echo '<section class="scst-panel" aria-labelledby="scst-access-title"><h3 id="scst-access-title">' . esc_html__( 'Agency access', 'studiocrest' ) . '</h3><p id="scst-access-description">' . esc_html__( 'Agency managers control protected settings and recovery-sensitive actions. Settings delegates can change ordinary settings only. These choices do not grant WordPress roles or capabilities.', 'studiocrest' ) . '</p>';
		if ( is_wp_error( $this->scst_access_error ) ) {
			echo '<div class="notice notice-error" role="alert"><p>' . esc_html( $this->scst_access_error->get_error_message() ) . '</p></div>';
		} elseif ( $this->scst_access_saved ) {
			echo '<div class="notice notice-success" role="status"><p>' . esc_html__( 'Agency access saved.', 'studiocrest' ) . '</p></div>';
		} elseif ( isset( $context['error'] ) && is_wp_error( $context['error'] ) ) {
			echo '<p>' . esc_html__( 'Agency access is saved separately from the settings form above.', 'studiocrest' ) . '</p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php?page=studiocrest-profiles' ) ) . '" aria-describedby="scst-access-description"><input type="hidden" name="action" value="scst_agency_access"><input type="hidden" name="scst_access_state" value="' . esc_attr( $token ) . '">';
		wp_nonce_field( 'scst_agency_access', 'scst_access_nonce' );
		if ( array() !== $this->scst_access_removals ) {
			echo '<div role="group" aria-labelledby="scst-access-review"><h4 id="scst-access-review">' . esc_html__( 'Confirm these access removals', 'studiocrest' ) . '</h4><ul>';
			foreach ( $this->scst_access_removals as $label ) {
				echo '<li>' . esc_html( $label ) . '</li>';
			}
			echo '</ul><p>' . esc_html__( 'The selected accounts and roles below will replace the current agency access assignments. Confirm only after reviewing these exact removals.', 'studiocrest' ) . '</p></div><input type="hidden" name="scst_access_confirmed" value="1"><input type="hidden" name="scst_access_confirmation" value="' . esc_attr( hash_hmac( 'sha256', $token . ':' . wp_json_encode( $proposal ), wp_salt( 'nonce' ) ) ) . '">';
		}
		foreach ( array(
			'managers' => __( 'Agency managers', 'studiocrest' ),
			'users'    => __( 'Settings delegate accounts', 'studiocrest' ),
		) as $kind => $legend ) {
			$selected = 'managers' === $kind ? $proposal['managers'] : $proposal['delegation']['users'];
			$shown    = array();
			echo '<fieldset><legend><strong>' . esc_html( $legend ) . '</strong></legend>';
			foreach ( $users as $user ) {
				if ( 'managers' === $kind && ( ! in_array( 'administrator', $user->roles, true ) || ! user_can( $user->ID, 'manage_options' ) ) ) {
					continue;
				}
				$shown[] = (string) $user->ID;
				echo '<p><label><input type="checkbox" name="scst_access_' . esc_attr( $kind ) . '[]" value="' . esc_attr( (string) $user->ID ) . '"' . checked( in_array( (string) $user->ID, array_map( 'strval', $selected ), true ), true, false ) . '> ' . esc_html( $this->scst_access_user_label( $user->ID ) ) . '</label></p>';
			}
			foreach ( array_diff( array_map( 'strval', $selected ), $shown ) as $unavailable ) {
				echo '<p><label><input type="checkbox" name="scst_access_' . esc_attr( $kind ) . '[]" value="' . esc_attr( $unavailable ) . '" checked> ' . esc_html( $this->scst_access_user_label( (int) $unavailable ) ) . ' — ' . esc_html__( 'Unavailable for this selection; clear it to continue.', 'studiocrest' ) . '</label></p>';
			}
			echo '</fieldset>';
		}
		echo '<fieldset><legend><strong>' . esc_html__( 'Settings delegate roles', 'studiocrest' ) . '</strong></legend>';
		foreach ( wp_roles()->roles as $role => $definition ) {
			echo '<p><label><input type="checkbox" name="scst_access_roles[]" value="' . esc_attr( $role ) . '"' . checked( in_array( $role, $proposal['delegation']['roles'], true ), true, false ) . '> ' . esc_html( translate_user_role( $definition['name'] ) ) . '</label></p>';
		}
		foreach ( array_diff( $proposal['delegation']['roles'], array_keys( wp_roles()->roles ) ) as $unavailable ) {
			echo '<p><label><input type="checkbox" name="scst_access_roles[]" value="' . esc_attr( $unavailable ) . '" checked> ' . esc_html( $unavailable ) . ' — ' . esc_html__( 'Unavailable role; clear it to continue.', 'studiocrest' ) . '</label></p>';
		}
		$confirmation_scope = array() !== $this->scst_access_removals ? __( 'Remove these agency access assignments:', 'studiocrest' ) . ' ' . implode( '; ', $this->scst_access_removals ) : '';
		echo '</fieldset><p class="description">' . esc_html__( 'Keep at least one eligible administrator as an agency manager. A server administrator can use SCST_RECOVERY_MODE in wp-config.php to recover access without changing these saved selections.', 'studiocrest' ) . '</p><p><button class="button button-primary" type="submit"' . ( '' !== $confirmation_scope ? ' data-scst-confirm="' . esc_attr( $confirmation_scope ) . '"' : '' ) . '>' . esc_html( array() !== $this->scst_access_removals ? __( 'Confirm agency access', 'studiocrest' ) : __( 'Save agency access', 'studiocrest' ) ) . '</button></p></form></section>';
	}
}
