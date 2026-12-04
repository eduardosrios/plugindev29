<?php
/**
 * Native protected forms for snapshots, role priority and file transfer.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;
/**
 * Presents real native operations outside the common settings form.
 *
 * @since 1.0.0
 */
trait SCST_Portability_UI {
	/**
	 * Loads small owned form assets only on relevant management destinations.
	 *
	 * @since 1.0.0
	 */
	public function scst_enqueue(): void {
		global $plugin_page;
		if ( ! in_array( $plugin_page, array( 'studiocrest-profiles', 'studiocrest-portability', 'studiocrest-export-import', 'studiocrest-tools' ), true ) || ! $this->scst_allowed() ) {
			return; }
		$main = dirname( __DIR__, 2 ) . '/studiocrest.php';
		wp_enqueue_style( 'scst-portability', plugins_url( 'assets/portability.css', $main ), array(), '1.0.0' );
		wp_enqueue_script( 'scst-portability', plugins_url( 'assets/portability.js', $main ), array(), '1.0.0', true );
		wp_localize_script( 'scst-portability', 'scstPortability', array( 'moved' => __( 'Role order updated. Save to keep this order.', 'studiocrest' ) ) );
	}
	/**
	 * Reads a nonnegative native revision without converting invalid input to zero.
	 *
	 * @since 1.0.0
	 * @param mixed $value Submitted revision string.
	 * @return int|WP_Error Qualified revision or rejection.
	 */
	private function scst_revision( mixed $value ): int|WP_Error {
		return is_string( $value ) && ctype_digit( $value ) && 18 >= strlen( $value ) ? (int) $value : $this->scst_error( __( 'Reload this form before trying again.', 'studiocrest' ) );
	}
	/**
	 * Executes one nonce-protected native operation without another storage path.
	 *
	 * @since 1.0.0
	 */
	public function scst_handle_request(): void {
		if ( ! isset( $_POST['scst_portability_action'] ) || ! is_string( $_POST['scst_portability_action'] ) ) {
			return; }
		$action = sanitize_key( wp_unslash( $_POST['scst_portability_action'] ) );
		if ( ! $this->scst_allowed() ) {
			$this->scst_feedback( $this->scst_error( __( 'This operation requires an agency manager and the enabled portability module.', 'studiocrest' ) ) );
			return; }
		if ( ! isset( $_POST['scst_portability_nonce'] ) || ! is_string( $_POST['scst_portability_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['scst_portability_nonce'] ) ), 'scst_portability' ) ) {
			$this->scst_feedback( $this->scst_error( __( 'The form expired. Reload and try again.', 'studiocrest' ) ) );
			return; }
		$sections = isset( $_POST['scst_sections'] ) && is_array( $_POST['scst_sections'] ) ? map_deep( wp_unslash( $_POST['scst_sections'] ), 'sanitize_text_field' ) : array();
		$revision = $this->scst_revision( isset( $_POST['scst_revision'] ) ? map_deep( wp_unslash( $_POST['scst_revision'] ), 'sanitize_text_field' ) : null );
		if ( is_wp_error( $revision ) ) {
			$this->scst_feedback( $revision );
			return; }
		if ( 'export' === $action || ( 'reset' === $action && isset( $_POST['scst_download_before_reset'] ) ) ) {
			$export_sections = array();
			foreach ( $sections as $section ) {
				if ( 'entities' === $section ) {
					foreach ( array_keys( $this->scst_sections() ) as $key ) {
						if ( str_starts_with( $key, 'entities.' ) ) {
									$export_sections[] = $key;
						}
					}
				} else {
					$export_sections[] = $section; }
			}
			$document = $this->scst_export( $export_sections );
			if ( is_wp_error( $document ) ) {
				$this->scst_feedback( $document );
				return; }
			nocache_headers();
			header( 'Content-Disposition: attachment; filename="studiocrest-settings.json"' );
			wp_send_json( $document, 200, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		}
		if ( 'validate' === $action || 'import' === $action ) {
			$json = 'validate' === $action ? $this->scst_uploaded_json() : $this->scst_review_json();
			if ( is_wp_error( $json ) ) {
				$this->scst_feedback( $json );
				return; }
			$this->scst_import_json = $json;
			$document               = $this->scst_decode( $json );
			if ( is_wp_error( $document ) ) {
				$this->scst_feedback( $document );
				return; }
			$mode   = isset( $_POST['scst_import_mode'] ) && is_string( $_POST['scst_import_mode'] ) ? sanitize_key( wp_unslash( $_POST['scst_import_mode'] ) ) : 'merge';
			$review = $this->scst_preflight( $document, $sections, $mode );
			if ( is_wp_error( $review ) ) {
				$this->scst_feedback( $review );
				return; }
			$this->scst_review = $review;
			if ( 'validate' === $action ) {
				$this->scst_notice = __( 'Validation passed. Review the selected effects below; nothing has been saved.', 'studiocrest' );
				return; }
			$review['expected_revision'] = $revision;
			$result                      = $this->scst_apply( $review, $revision );
			$this->scst_feedback( $result, __( 'The selected import was saved. Local credentials, authority and individual overrides were retained.', 'studiocrest' ) );
			if ( ! is_wp_error( $result ) ) {
				$this->scst_review      = array();
				$this->scst_import_json = ''; }
			return;
		}
		$config = $this->scst_repository->scst_get_config();
		if ( $revision !== $config['revision'] && ! ( 'preset_apply' === $action && isset( $_POST['scst_target'] ) ) ) {
			$this->scst_feedback( new WP_Error( 'scst_revision_conflict', __( 'Settings changed. Reload and review the newer values before saving.', 'studiocrest' ) ) );
			return; }
		$id = isset( $_POST['scst_preset'] ) && is_string( $_POST['scst_preset'] ) ? sanitize_text_field( wp_unslash( $_POST['scst_preset'] ) ) : '';
		if ( 'preset_save' === $action ) {
			$name   = isset( $_POST['scst_preset_name'] ) && is_string( $_POST['scst_preset_name'] ) ? sanitize_text_field( wp_unslash( $_POST['scst_preset_name'] ) ) : '';
			$result = $this->scst_save_preset( $name, $sections, $revision, $id );
			$this->scst_feedback( $result, __( 'The preset snapshot was saved. Previously applied settings did not change.', 'studiocrest' ) );
		} elseif ( 'preset_delete' === $action ) {
			if ( ! isset( $config['presets'][ $id ] ) ) {
				$this->scst_feedback( $this->scst_error( __( 'The preset no longer exists.', 'studiocrest' ) ) );
				return; }
			unset( $config['presets'][ $id ] );
			$this->scst_feedback( $this->scst_repository->scst_replace_config( $config, $revision ), __( 'The selected preset was deleted. Applied settings remain unchanged.', 'studiocrest' ) );
		} elseif ( 'preset_apply' === $action ) {
			if ( $revision !== $config['revision'] ) {
				$this->scst_feedback( new WP_Error( 'scst_revision_conflict', __( 'Presets or settings changed. Reload before applying.', 'studiocrest' ) ) );
				return; }
			$target          = isset( $_POST['scst_target'] ) && is_string( $_POST['scst_target'] ) ? sanitize_text_field( wp_unslash( $_POST['scst_target'] ) ) : 'global';
			$parts           = explode( ':', $target, 2 );
			$layer           = $parts[0];
			$subject         = $parts[1] ?? '';
			$target_revision = $revision;
			if ( 'user' === $layer ) {
				$target_revision = $this->scst_revision( isset( $_POST['scst_user_revisions'][ $subject ] ) ? map_deep( wp_unslash( $_POST['scst_user_revisions'][ $subject ] ), 'sanitize_text_field' ) : null ); }
			if ( is_wp_error( $target_revision ) ) {
				$this->scst_feedback( $target_revision );
				return; }
			$this->scst_feedback( $this->scst_apply_preset( $id, $sections, $layer, $subject, $target_revision ), __( 'The selected snapshot was applied to the chosen target. Other settings were retained.', 'studiocrest' ) );
		} elseif ( 'roles' === $action ) {
			$remove = isset( $_POST['scst_remove_role'] ) && is_string( $_POST['scst_remove_role'] ) ? sanitize_key( wp_unslash( $_POST['scst_remove_role'] ) ) : '';
			if ( '' !== $remove ) {
				if ( ! wp_roles()->is_role( $remove ) ) {
					$this->scst_feedback( $this->scst_error( __( 'The role no longer exists.', 'studiocrest' ) ) );
					return; }
				unset( $config['role_profiles'][ $remove ] );
			} else {
				$order = isset( $_POST['scst_role_order'] ) && is_array( $_POST['scst_role_order'] ) ? map_deep( wp_unslash( $_POST['scst_role_order'] ), 'sanitize_text_field' ) : array();
				$all   = array_keys( wp_roles()->roles );
				foreach ( $order as $role ) {
					if ( ! is_string( $role ) ) {
						$this->scst_feedback( $this->scst_error( __( 'An invalid role order was submitted.', 'studiocrest' ) ) );
						return; }
				}
				if ( ! array_is_list( $order ) || count( $order ) !== count( $all ) || array_diff( $order, $all ) || count( array_unique( $order, SORT_REGULAR ) ) !== count( $order ) ) {
					$this->scst_feedback( $this->scst_error( __( 'Role order changed or is invalid. Reload this list.', 'studiocrest' ) ) );
					return; }
				$config['role_priority'] = $order;
				$enabled                 = isset( $_POST['scst_profile_enabled'] ) && is_array( $_POST['scst_profile_enabled'] ) ? map_deep( wp_unslash( $_POST['scst_profile_enabled'] ), 'sanitize_text_field' ) : array();
				if ( array_diff( array_keys( $enabled ), $all ) ) {
					$this->scst_feedback( $this->scst_error( __( 'An unknown role profile was submitted.', 'studiocrest' ) ) );
					return; }
				foreach ( $all as $role ) {
					if ( isset( $config['role_profiles'][ $role ] ) || isset( $enabled[ $role ] ) ) {
						$config['role_profiles'][ $role ] = array(
							'enabled' => isset( $enabled[ $role ] ),
							'patch'   => $config['role_profiles'][ $role ]['patch'] ?? array(),
						); }
				}
			}
			$this->scst_feedback( $this->scst_repository->scst_replace_config( $config, $revision ), __( 'Role profile state and priority were saved. WordPress capabilities did not change.', 'studiocrest' ) );
		} elseif ( 'reset' === $action ) {
			$lifecycle = new SCST_Lifecycle( $this->scst_repository );
			$this->scst_feedback( $lifecycle->scst_reset( $sections, $revision ), __( 'Only the selected configuration was reset. Credentials, agency managers, users, media and source Pages remain.', 'studiocrest' ) );
		} elseif ( 'examples' === $action ) {
			$this->scst_feedback( $this->scst_initialize_examples(), __( 'Missing disabled examples were added. Existing examples and edits were preserved.', 'studiocrest' ) );
		} else {
			$this->scst_feedback( $this->scst_error( __( 'The selected operation is unavailable.', 'studiocrest' ) ) ); }
	}
	/**
	 * Reads only an actual bounded PHP upload through the WordPress filesystem API.
	 *
	 * @since 1.0.0
	 * @return string|WP_Error Actual JSON bytes or rejection.
	 */
	private function scst_uploaded_json(): string|WP_Error {
		check_admin_referer( 'scst_portability', 'scst_portability_nonce' );
		if ( ! isset( $_FILES['scst_import_file'] ) || ! is_array( $_FILES['scst_import_file'] ) ) {
			return $this->scst_error( __( 'Choose a JSON settings file.', 'studiocrest' ) ); }
		$file = map_deep( wp_unslash( $_FILES['scst_import_file'] ), 'sanitize_text_field' );
		if ( (string) UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_string( $file['tmp_name'] ?? null ) || ! is_string( $file['name'] ?? null ) || 'json' !== strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) || ! is_uploaded_file( $file['tmp_name'] ) || self::SCST_MAX_BYTES < wp_filesize( $file['tmp_name'] ) ) {
			return $this->scst_error( __( 'Upload one readable JSON file no larger than 2 MiB.', 'studiocrest' ) ); }
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		$filesystem = new WP_Filesystem_Direct( array() );
		$json       = $filesystem->get_contents( $file['tmp_name'] );
		return is_string( $json ) && self::SCST_MAX_BYTES >= strlen( $json ) ? $json : $this->scst_error( __( 'The uploaded settings file could not be read.', 'studiocrest' ) );
	}
	/**
	 * Decodes only the bounded original file retained by the review form.
	 *
	 * @since 1.0.0
	 * @return string|WP_Error Original JSON bytes or rejection.
	 */
	private function scst_review_json(): string|WP_Error {
		check_admin_referer( 'scst_portability', 'scst_portability_nonce' );
		$document = isset( $_POST['scst_review_document'] ) && is_string( $_POST['scst_review_document'] ) ? scst_portability_decode_document( wp_unslash( $_POST['scst_review_document'] ), $this ) : $this->scst_error( __( 'Validate the file again before applying.', 'studiocrest' ) );
		if ( is_wp_error( $document ) ) {
			return $document; }
		$json = wp_json_encode( $document, JSON_UNESCAPED_SLASHES );
		return is_string( $json ) ? $json : $this->scst_error( __( 'The reviewed document is invalid.', 'studiocrest' ) );
	}

	/**
	 * Stores only request-local human feedback.
	 *
	 * @since 1.0.0
	 * @param mixed  $result Shared operation result.
	 * @param string $success Optional actual completed effect.
	 */
	private function scst_feedback( mixed $result, string $success = '' ): void {
		$this->scst_failed = is_wp_error( $result );
		$this->scst_notice = $this->scst_failed ? $result->get_error_message() : $success;
	}
	/**
	 * Opens an actual native form with its own nonce and revision.
	 *
	 * @since 1.0.0
	 * @param string $action Registered operation.
	 * @param int    $revision Current document revision.
	 * @param string $confirm Optional scoped destructive confirmation.
	 * @param bool   $upload Whether the form uploads a JSON file.
	 */
	private function scst_form_start( string $action, int $revision, string $confirm = '', bool $upload = false ): void {
		echo '<form method="post" class="scst-portability-form"' . ( $upload ? ' enctype="multipart/form-data"' : '' ) . ( '' !== $confirm ? ' data-scst-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '><input type="hidden" name="scst_portability_action" value="' . esc_attr( $action ) . '"><input type="hidden" name="scst_revision" value="' . esc_attr( $revision ) . '">';
		wp_nonce_field( 'scst_portability', 'scst_portability_nonce' );
	}
	/**
	 * Shows scoped feedback and the disabled/unauthorized management state.
	 *
	 * @since 1.0.0
	 * @return bool Whether actionable controls may render.
	 */
	private function scst_panel_ready(): bool {
		if ( '' !== $this->scst_notice ) {
			echo '<div class="notice ' . esc_attr( $this->scst_failed ? 'notice-error' : 'notice-success' ) . '" role="status"><p>' . esc_html( $this->scst_notice ) . '</p></div>'; }
		if ( ! $this->scst_allowed() ) {
			echo '<p>' . esc_html__( 'Agency management authority and the portability module are required for these operations.', 'studiocrest' ) . '</p>';
			return false; }
		return true;
	}
	/**
	 * Renders actual group checkboxes instead of a serialized settings editor.
	 *
	 * @since 1.0.0
	 * @param array  $choices Canonical path to readable label.
	 * @param array  $selected Initially selected groups.
	 * @param string $identity Unique form identity.
	 */
	private function scst_section_controls( array $choices, array $selected, string $identity ): void {
		echo '<fieldset class="scst-transfer-groups"><legend>' . esc_html__( 'Settings and content to include', 'studiocrest' ) . '</legend>';
		foreach ( $choices as $path => $label ) {
			$id = 'scst-transfer-' . $identity . '-' . substr( hash( 'sha256', $path ), 0, 10 );
			echo '<label for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="scst_sections[]" value="' . esc_attr( $path ) . '"' . checked( in_array( $path, $selected, true ), true, false ) . '> ' . esc_html( $label ) . '</label>'; }
		echo '</fieldset>';
	}
	/**
	 * Presents role priority and named preset actions after the common scope form.
	 *
	 * @since 1.0.0
	 * @param array $scope Root-owned current editing scope.
	 */
	public function scst_render_profiles( array $scope = array() ): void {
		if ( ! $this->scst_panel_ready() ) {
			return; }
		$config = $this->scst_repository->scst_get_config();
		if ( 'global' !== ( $scope['layer'] ?? 'global' ) ) {
			echo '<p>' . esc_html__( 'Snapshots capture saved global settings. Applying a snapshot has its own explicit target selector below.', 'studiocrest' ) . '</p>'; }
		echo '<section class="scst-panel scst-portability"><h2>' . esc_html__( 'Role priority', 'studiocrest' ) . '</h2><p>' . esc_html__( 'The first enabled matching role profile supplies role overrides. Individual overrides apply afterward. Drag a role or use Move up and Move down. Removing a profile keeps the WordPress role and its capabilities.', 'studiocrest' ) . '</p>';
		$this->scst_form_start( 'roles', $config['revision'] );
		$order = array_values( array_unique( array_merge( $config['role_priority'], array_keys( wp_roles()->roles ) ) ) );
		echo '<ol class="scst-role-priority" aria-label="' . esc_attr__( 'Role priority order', 'studiocrest' ) . '">';
		foreach ( $order as $role ) {
			if ( ! wp_roles()->is_role( $role ) ) {
				continue; }
			$name = translate_user_role( wp_roles()->roles[ $role ]['name'] );
			echo '<li draggable="true"><input type="hidden" name="scst_role_order[]" value="' . esc_attr( $role ) . '"><strong>' . esc_html( $name ) . '</strong><label><input type="checkbox" name="scst_profile_enabled[' . esc_attr( $role ) . ']" value="1"' . checked( ! empty( $config['role_profiles'][ $role ]['enabled'] ), true, false ) . '> ' . esc_html__( 'Profile enabled', 'studiocrest' ) . '</label><span class="scst-role-actions"><button type="button" class="button" data-scst-role-move="up">' . esc_html__( 'Move up', 'studiocrest' ) . '</button><button type="button" class="button" data-scst-role-move="down">' . esc_html__( 'Move down', 'studiocrest' ) . '</button><button type="submit" class="button-link-delete" name="scst_remove_role" value="' . esc_attr( $role ) . '" data-scst-confirm="' . esc_attr( sprintf( /* translators: %s: Existing role name. */ __( 'Remove the %s StudioCrest profile and its overrides? The WordPress role remains.', 'studiocrest' ), $name ) ) . '">' . esc_html__( 'Remove profile', 'studiocrest' ) . '</button></span></li>';
		}
		echo '</ol><p class="scst-role-order-status screen-reader-text" aria-live="polite"></p><button class="button button-primary">' . esc_html__( 'Save profile state and priority', 'studiocrest' ) . '</button></form></section>';
		echo '<section class="scst-panel scst-portability"><h2>' . esc_html__( 'Agency presets', 'studiocrest' ) . '</h2><p>' . esc_html__( 'A preset is a named snapshot. Apply copies selected settings into one target; later snapshot edits do not change that target. Scripts remain inactive until separately enabled. Demo snapshots have their appearance disabled.', 'studiocrest' ) . '</p>';
		$this->scst_form_start( 'preset_save', $config['revision'] );
		echo '<label for="scst-preset-name">' . esc_html__( 'Preset name', 'studiocrest' ) . '</label><input id="scst-preset-name" name="scst_preset_name" maxlength="120" required>';
		$choices = $this->scst_sections();
		unset( $choices['presets'] );
		$this->scst_section_controls( $choices, array( 'global.appearance' ), 'preset-new' );
		echo '<button class="button button-primary">' . esc_html__( 'Save current settings as preset', 'studiocrest' ) . '</button></form>';
		foreach ( $config['presets'] as $id => $preset ) {
			echo '<article class="scst-preset"><h3>' . esc_html( $preset['name'] ) . '</h3>';
			$this->scst_form_start( 'preset_apply', $config['revision'], __( 'Apply the selected preset groups to the chosen target? Those target values will be replaced; other groups remain.', 'studiocrest' ) );
			echo '<input type="hidden" name="scst_preset" value="' . esc_attr( $id ) . '">';
			$preset_choices = array_intersect_key( $this->scst_sections(), array_fill_keys( $preset['sections'], true ) );
			$this->scst_section_controls( $preset_choices, $preset['sections'], 'apply-' . $id );
			$this->scst_target_controls( $id );
			echo '<button class="button button-primary">' . esc_html__( 'Apply preset', 'studiocrest' ) . '</button></form>';
			$this->scst_form_start( 'preset_save', $config['revision'], __( 'Replace this saved snapshot with the selected current settings? Previously applied targets remain unchanged.', 'studiocrest' ) );
			echo '<input type="hidden" name="scst_preset" value="' . esc_attr( $id ) . '"><label for="scst-preset-name-' . esc_attr( $id ) . '">' . esc_html__( 'Preset name', 'studiocrest' ) . '</label><input id="scst-preset-name-' . esc_attr( $id ) . '" name="scst_preset_name" maxlength="120" required value="' . esc_attr( $preset['name'] ) . '">';
			$this->scst_section_controls( $choices, $preset['sections'], 'update-' . $id );
			echo '<button class="button">' . esc_html__( 'Update snapshot from current settings', 'studiocrest' ) . '</button></form>';
			$this->scst_form_start( 'preset_delete', $config['revision'], __( 'Delete only this named preset? Applied settings remain unchanged.', 'studiocrest' ) );
			echo '<input type="hidden" name="scst_preset" value="' . esc_attr( $id ) . '"><button class="button-link-delete">' . esc_html__( 'Delete preset', 'studiocrest' ) . '</button></form></article>';
		}
		echo '</section>';
	}
	/**
	 * Selects one actual snapshot target and retains its reviewed native revision.
	 *
	 * @since 1.0.0
	 * @param string $identity Unique current preset form.
	 */
	private function scst_target_controls( string $identity ): void {
		echo '<label for="scst-preset-target-' . esc_attr( $identity ) . '">' . esc_html__( 'Apply to', 'studiocrest' ) . '</label><select id="scst-preset-target-' . esc_attr( $identity ) . '" name="scst_target"><option value="global">' . esc_html__( 'Global settings', 'studiocrest' ) . '</option><optgroup label="' . esc_attr__( 'Role profile', 'studiocrest' ) . '">';
		foreach ( wp_roles()->roles as $role => $details ) {
			echo '<option value="' . esc_attr( 'role:' . $role ) . '">' . esc_html( translate_user_role( $details['name'] ) ) . '</option>'; }
		echo '</optgroup><optgroup label="' . esc_attr__( 'Individual override', 'studiocrest' ) . '">';
		$accounts = get_users(
			array(
				'fields' => array( 'ID', 'display_name' ),
				'number' => -1,
			)
		);
		foreach ( $accounts as $account ) {
			if ( current_user_can( 'edit_user', $account->ID ) ) {
				echo '<option value="' . esc_attr( 'user:' . $account->ID ) . '">' . esc_html( $account->display_name ) . '</option>'; }
		}
		echo '</optgroup></select><p class="description">' . esc_html__( 'Role and individual targets accept supported client settings only. Global policies and owned content require Global settings. A disabled role profile stays disabled until you enable it above.', 'studiocrest' ) . '</p>';
		foreach ( $accounts as $account ) {
			if ( current_user_can( 'edit_user', $account->ID ) ) {
				$override = $this->scst_repository->scst_get_user_override( $account->ID );
				echo '<input type="hidden" name="scst_user_revisions[' . esc_attr( $account->ID ) . ']" value="' . esc_attr( $override['revision'] ) . '">'; }
		}
	}
	/**
	 * Presents actual download, file validation and reviewed apply operations.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_portability(): void {
		if ( ! $this->scst_panel_ready() ) {
			return; }
		$config = $this->scst_repository->scst_get_config();
		echo '<section class="scst-panel scst-portability"><h2>' . esc_html__( 'Export settings and content', 'studiocrest' ) . '</h2><p>' . esc_html__( 'Download selected configuration as JSON. Files exclude credentials, manager authority, sessions, logs and numeric user bindings. Media and published Pages are local references, not bundled files or builder templates.', 'studiocrest' ) . '</p>';
		$this->scst_form_start( 'export', $config['revision'] );
		$this->scst_section_controls( $this->scst_sections(), array_values( array_filter( array_keys( $this->scst_sections() ), static fn( $path ) => str_starts_with( $path, 'global.' ) ) ), 'export' );
		echo '<button class="button button-primary">' . esc_html__( 'Download selected settings', 'studiocrest' ) . '</button></form></section><section class="scst-panel scst-portability"><h2>' . esc_html__( 'Import settings and content', 'studiocrest' ) . '</h2><p>' . esc_html__( 'Choose a JSON file, select its groups, then validate and review. Validation saves nothing. Merge updates selected objects and owned records; replace resets only the selected portable groups or content types. Ordered lists replace as complete lists. Target user bindings stay local. Imported scripts and unresolved user-targeted content remain inactive.', 'studiocrest' ) . '</p>';
		$this->scst_form_start( 'validate', $config['revision'], '', true );
		echo '<label for="scst-import-file">' . esc_html__( 'JSON settings file', 'studiocrest' ) . '</label><input type="file" id="scst-import-file" name="scst_import_file" accept=".json,application/json" required><p class="description">' . esc_html__( 'Maximum 2 MiB. No file is applied automatically.', 'studiocrest' ) . '</p>';
		$this->scst_section_controls( $this->scst_sections(), array( 'global.appearance' ), 'import' );
		echo '<label for="scst-import-mode">' . esc_html__( 'Import behavior', 'studiocrest' ) . '</label><select id="scst-import-mode" name="scst_import_mode"><option value="merge">' . esc_html__( 'Merge selected groups', 'studiocrest' ) . '</option><option value="replace">' . esc_html__( 'Replace selected groups', 'studiocrest' ) . '</option></select><button class="button button-primary">' . esc_html__( 'Validate and review', 'studiocrest' ) . '</button></form>';
		if ( array() !== $this->scst_review ) {
			$review = $this->scst_review;
			echo '<section class="scst-import-review" aria-labelledby="scst-review-title"><h3 id="scst-review-title">' . esc_html__( 'Review import', 'studiocrest' ) . '</h3><ul>';
			foreach ( $review['sections'] as $section ) {
				echo '<li>' . esc_html( $this->scst_sections()[ $section ] ) . '</li>'; }
			echo '</ul><p>' . esc_html( sprintf( /* translators: 1: Added owned records. 2: Updated owned records. */ __( 'Owned content: %1$d added, %2$d updated.', 'studiocrest' ), $review['content_counts']['added'], $review['content_counts']['updated'] ) ) . '</p>';
			if ( in_array( 'global.login', $review['sections'], true ) || in_array( 'redirects', $review['sections'], true ) ) {
				echo '<p>' . esc_html__( 'This selection includes login paths or redirect behavior. Review the login destination and recovery instructions before applying.', 'studiocrest' ) . '</p>'; }
			if ( in_array( 'global.public_mode', $review['sections'], true ) || in_array( 'global.db_error', $review['sections'], true ) ) {
				echo '<p>' . esc_html__( 'This selection includes visitor site mode or database-error branding. Its enabled state may change visitor output after apply.', 'studiocrest' ) . '</p>'; }
			if ( in_array( 'modules', $review['sections'], true ) ) {
				echo '<p>' . esc_html__( 'This selection changes module enablement. Disabled modules retain settings and stop their effects.', 'studiocrest' ) . '</p>'; }
			echo '<ul class="scst-transfer-warnings">';
			foreach ( $review['warnings'] as $warning ) {
				echo '<li>' . esc_html( $warning ) . '</li>'; }
			echo '</ul>';
			$this->scst_form_start( 'import', $review['expected_revision'], __( 'Apply the reviewed import to these selected groups? Replace affects only the named groups; credentials, authority and individual overrides remain.', 'studiocrest' ) );
			echo '<input type="hidden" name="scst_review_document" value="' . esc_attr( $this->scst_import_json ) . '"><input type="hidden" name="scst_import_mode" value="' . esc_attr( $review['mode'] ) . '">';
			foreach ( $review['sections'] as $section ) {
				echo '<input type="hidden" name="scst_sections[]" value="' . esc_attr( $section ) . '">'; }
			echo '<button class="button button-primary">' . esc_html__( 'Apply reviewed import', 'studiocrest' ) . '</button></form></section>';
		}
		echo '</section>';
	}
	/**
	 * Presents selected reset with export first and idempotent missing examples.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_tools(): void {
		if ( ! $this->scst_panel_ready() ) {
			return; }
		$config              = $this->scst_repository->scst_get_config();
		$choices             = array_filter( $this->scst_sections(), static fn( $label, $path ) => ! str_starts_with( $path, 'entities.' ), ARRAY_FILTER_USE_BOTH );
		$choices['entities'] = __( 'All owned widgets, pages and guidance', 'studiocrest' );
		echo '<section class="scst-panel scst-portability"><h2>' . esc_html__( 'Reset selected configuration', 'studiocrest' ) . '</h2><p>' . esc_html__( 'Choose the exact settings to reset. Download a copy first if needed. Reset does not delete source Pages, uploads, users, credentials, agency managers, individual overrides or email logs. Uninstall deletion is separately controlled in Advanced; deactivation retains data.', 'studiocrest' ) . '</p>';
		$this->scst_form_start( 'reset', $config['revision'] );
		$this->scst_section_controls( $choices, array(), 'reset' );
		echo '<button class="button" name="scst_download_before_reset" value="1">' . esc_html__( 'Download selected settings first', 'studiocrest' ) . '</button> <button class="button" data-scst-confirm="' . esc_attr__( 'Reset only the checked configuration groups to their defaults? Existing media, Pages, users, credentials, agency managers and individual overrides remain.', 'studiocrest' ) . '">' . esc_html__( 'Reset selected configuration', 'studiocrest' ) . '</button></form></section><section class="scst-panel scst-portability"><h2>' . esc_html__( 'Disabled examples', 'studiocrest' ) . '</h2><p>' . esc_html__( 'Add only missing Demo presets, dashboard guidance widgets and admin guidance pages. Existing edits are preserved. Every example starts disabled; nothing is sent externally or published to visitors.', 'studiocrest' ) . '</p>';
		$this->scst_form_start( 'examples', $config['revision'] );
		echo '<button class="button">' . esc_html__( 'Add missing disabled examples', 'studiocrest' ) . '</button></form></section>';
	}
}
