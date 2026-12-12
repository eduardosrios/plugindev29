<?php
/**
 * Native standalone content editors and deliberate layout publication.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Supplies bounded task controls after the shared settings form.
 *
 * @since 1.0.0
 */
trait SCST_Workspace_Editor {
	/**
	 * Keeps the typed layout in storage while replacing only its generic UI.
	 *
	 * @since 1.0.0
	 * @param bool   $custom Previous module choice.
	 * @param string $path Exact trusted field path.
	 * @param string $page Current settings destination.
	 * @return bool Whether Workspace renders this field itself.
	 */
	public function scst_custom_field( $custom, $path, $page ) {
		return 'dashboard' === $page && 'global.dashboard.layout' === $path ? true : $custom; }

	/**
	 * Maps each actual content type to its existing settings destination.
	 *
	 * @since 1.0.0
	 * @param string $type Owned entity type.
	 * @return string Existing admin URL.
	 */
	private function scst_editor_url( $type ) {
		$page = 'dashboard_widget' === $type ? 'dashboard' : ( 'admin_page' === $type ? 'navigation' : 'advanced' );
		return admin_url( 'admin.php?page=studiocrest-' . $page . ( 'advanced' === $page ? '&tab=client-guidance' : '' ) ) . '#scst-content-editor';
	}

	/**
	 * Renders concrete record lists/editor and the separate Publish action.
	 *
	 * @since 1.0.0
	 * @param string $page Shared destination key.
	 */
	public function scst_render_editor( $page ) {
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) || ! in_array( $page, array( 'dashboard', 'navigation', 'advanced' ), true ) ) {
			return; }
		$types    = 'dashboard' === $page ? array( 'dashboard_widget' ) : ( 'navigation' === $page ? array( 'admin_page' ) : array( 'admin_message', 'admin_tip', 'help_item' ) );
		$labels   = array(
			'dashboard_widget' => __( 'Dashboard widgets', 'studiocrest' ),
			'admin_page'       => __( 'Client admin pages', 'studiocrest' ),
			'admin_message'    => __( 'Client messages', 'studiocrest' ),
			'admin_tip'        => __( 'Contextual tips', 'studiocrest' ),
			'help_item'        => __( 'Help tabs', 'studiocrest' ),
		);
		$feedback = get_transient( 'scst_workspace_editor_' . get_current_user_id() );
		$config   = $this->scst_repository->scst_get_config();
		$editing  = null;
		if ( isset( $_GET['scst_edit'], $_GET['_wpnonce'] ) && is_string( $_GET['scst_edit'] ) && is_string( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'scst_workspace_edit' ) ) {
			$id        = sanitize_text_field( wp_unslash( $_GET['scst_edit'] ) );
			$candidate = $config['entities'][ $id ] ?? null;
			if ( is_array( $candidate ) && in_array( $candidate['type'], $types, true ) ) {
				$editing = $candidate; }
		}
		if ( is_array( $feedback ) && is_array( $feedback['entity'] ?? null ) && in_array( $feedback['entity']['type'] ?? '', $types, true ) ) {
			$editing = array_replace(
				array(
					'id'       => '',
					'type'     => $types[0],
					'slug'     => '',
					'title'    => '',
					'enabled'  => false,
					'audience' => array(
						'roles' => array(),
						'users' => array(),
					),
					'data'     => array(),
				),
				$feedback['entity']
			); }
		echo '<section class="scst-workspace-editor" id="scst-content-editor"' . ( 'advanced' === $page ? ' data-scst-category-section="client-guidance"' : '' ) . '><h2>' . esc_html__( 'Client content', 'studiocrest' ) . '</h2><p>' . esc_html__( 'Content records are shared. Their audience determines which clients receive them; editing a role profile does not change an unrelated record.', 'studiocrest' ) . '</p>';
		if ( is_array( $feedback ) && ! empty( $feedback['error'] ) ) {
			echo '<div class="notice notice-error scst-required-notice"><p>' . esc_html( $feedback['error'] ) . '</p></div>'; }
		if ( is_array( $feedback ) && ! empty( $feedback['success'] ) ) {
			echo '<div class="notice notice-success scst-required-notice"><p>' . esc_html( $feedback['success'] ) . '</p></div>'; }
		foreach ( $types as $type ) {
			echo '<h3>' . esc_html( $labels[ $type ] ) . '</h3><ul class="scst-content-list">';
			foreach ( $this->scst_entities( $type ) as $entity ) {
				$url = add_query_arg( 'scst_edit', $entity['id'], remove_query_arg( array( 'scst_edit', '_wpnonce' ) ) );
				if ( 'advanced' === $page ) {
					$url = add_query_arg( 'tab', 'client-guidance', $url );
				}
				echo '<li><a href="' . esc_url( wp_nonce_url( $url, 'scst_workspace_edit' ) . '#scst-content-editor' ) . '">' . esc_html( $entity['title'] ) . '</a> — ' . esc_html( $entity['enabled'] ? __( 'Enabled', 'studiocrest' ) : __( 'Disabled', 'studiocrest' ) ) . '</li>';
			} echo '</ul>'; }
		$entity             = $editing ? $editing : array(
			'id'       => '',
			'type'     => $types[0],
			'slug'     => '',
			'title'    => '',
			'enabled'  => false,
			'audience' => array(
				'roles' => array(),
				'users' => array(),
			),
			'data'     => array(),
		);
		$entity['title']    = is_string( $entity['title'] ) ? $entity['title'] : '';
		$entity['slug']     = is_string( $entity['slug'] ) ? $entity['slug'] : '';
		$entity['data']     = is_array( $entity['data'] ) ? $entity['data'] : array();
		$entity['audience'] = is_array( $entity['audience'] ) ? $entity['audience'] : array();
		foreach ( array( 'roles', 'users' ) as $selector ) {
			$entity['audience'][ $selector ] = is_array( $entity['audience'][ $selector ] ?? null ) ? $entity['audience'][ $selector ] : array(); }
		$schemas = $this->scst_register_entities( array() );
		if ( ! isset( $schemas[ $entity['type'] ] ) ) {
			echo '</section>';
			return; }
		if ( array() === $entity['data'] ) {
			$entity['data'] = $schemas[ $entity['type'] ]['default']; }
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="scst-entity-form"><input type="hidden" name="action" value="scst_workspace_entity"><input type="hidden" name="scst_revision" value="' . absint( $config['revision'] ) . '"><input type="hidden" name="scst_entity[id]" value="' . esc_attr( $entity['id'] ) . '">';
		wp_nonce_field( 'scst_workspace_entity', 'scst_workspace_nonce' );
		if ( ! $entity['id'] && 1 < count( $types ) ) {
			echo '<label for="scst-entity-type">' . esc_html__( 'Content type', 'studiocrest' ) . '</label><select name="scst_entity[type]" id="scst-entity-type">';
			foreach ( $types as $type ) {
				echo '<option value="' . esc_attr( $type ) . '"' . selected( $entity['type'], $type, false ) . '>' . esc_html( $labels[ $type ] ) . '</option>';
			} echo '</select>';
		} else {
			echo '<input type="hidden" name="scst_entity[type]" value="' . esc_attr( $entity['type'] ) . '">'; }
		echo '<p><label for="scst-entity-title">' . esc_html__( 'Title', 'studiocrest' ) . '</label><input id="scst-entity-title" name="scst_entity[title]" type="text" required maxlength="190" value="' . esc_attr( $entity['title'] ) . '"></p><p><label for="scst-entity-slug">' . esc_html__( 'Stable slug', 'studiocrest' ) . '</label><input id="scst-entity-slug" name="scst_entity[slug]" type="text" maxlength="190" value="' . esc_attr( $entity['slug'] ) . '"' . ( $entity['id'] ? ' readonly' : '' ) . '></p><input type="hidden" name="scst_entity[enabled]" value="0"><label><input type="checkbox" name="scst_entity[enabled]" value="1"' . checked( $entity['enabled'], true, false ) . '> ' . esc_html__( 'Enable this content', 'studiocrest' ) . '</label>';
		/**
		 * Renders a native control from a trusted registered field definition.
		 *
		 * Callers supply trusted metadata, never request-provided field definitions.
		 * The renderer emits markup; standalone controls default to global editing.
		 *
		 * @since 1.0.0
		 * @param array  $definition Trusted field metadata and optional editing context.
		 * @param mixed  $value      Current raw layer value or effective fallback.
		 * @param string $name       Native form control name, including nested keys.
		 * @param string $path       Exact canonical leaf or compound render path.
		 */
		do_action( 'scst_render_control', $this->scst_audience_field(), $entity['audience'], 'scst_entity[audience]', 'entities.' . $entity['type'] . '.audience' );
		/** This action is documented in modules/workspace/trait-scst-workspace-editor.php. */
		do_action( 'scst_render_control', $schemas[ $entity['type'] ], $entity['data'], 'scst_entity[data]', 'entities.' . $entity['type'] . '.data' );
		echo '<p class="description">' . esc_html__( 'Supported placeholders: {site_name}, {site_url}, {admin_email}, {user_first_name}, {user_last_name}, {user_display_name}, {user_email}. Rich content is sanitized. Shortcodes and HTML widgets require a qualified agency manager.', 'studiocrest' ) . '</p><p><button class="button button-primary" type="submit" name="scst_operation" value="save">' . esc_html__( 'Save content', 'studiocrest' ) . '</button>';
		if ( $entity['id'] ) {
			echo ' <button class="button" type="submit" formnovalidate name="scst_operation" value="delete" data-scst-confirm="' . esc_attr__( 'Delete this owned content record? Its source Page and media will remain.', 'studiocrest' ) . '">' . esc_html__( 'Delete content', 'studiocrest' ) . '</button> <a class="button" href="' . esc_url( $this->scst_editor_url( $entity['type'] ) ) . '">' . esc_html__( 'Add another', 'studiocrest' ) . '</a>'; }
		echo '</p></form></section>';
		if ( 'dashboard' === $page ) {
			$this->scst_render_layout_editor(); }
	}

	/**
	 * Saves/deletes one owned record through the shared typed/CAS boundary.
	 *
	 * @since 1.0.0
	 */
	public function scst_handle_entity() {
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			wp_die( esc_html__( 'Agency management is required.', 'studiocrest' ), '', array( 'response' => 403 ) ); }
		check_admin_referer( 'scst_workspace_entity', 'scst_workspace_nonce' );
		$input     = isset( $_POST['scst_entity'] ) && is_array( $_POST['scst_entity'] ) ? map_deep( wp_unslash( $_POST['scst_entity'] ), 'wp_kses_post' ) : array();
		$operation = isset( $_POST['scst_operation'] ) && is_string( $_POST['scst_operation'] ) ? sanitize_key( wp_unslash( $_POST['scst_operation'] ) ) : '';
		$revision  = isset( $_POST['scst_revision'] ) ? absint( $_POST['scst_revision'] ) : -1;
		$types     = array( 'dashboard_widget', 'admin_page', 'admin_message', 'admin_tip', 'help_item' );
		$type      = is_string( $input['type'] ?? null ) && in_array( $input['type'], $types, true ) ? $input['type'] : 'dashboard_widget';
		$config    = $this->scst_repository->scst_get_config();
		$id        = is_string( $input['id'] ?? null ) ? $input['id'] : '';
		$existing  = $config['entities'][ $id ] ?? null;
		if ( $existing && $existing['type'] !== $type ) {
			wp_die( esc_html__( 'This content identity does not match.', 'studiocrest' ), '', array( 'response' => 400 ) ); }
		$content = new SCST_Content( $this->scst_repository );
		if ( 'delete' === $operation && $existing ) {
			$result = $content->scst_delete_entity( $type, $existing['slug'], $revision ); } elseif ( 'save' === $operation ) {
			$input['id']   = $existing ? $existing['id'] : wp_generate_uuid4();
			$input['type'] = $type;
			$input['slug'] = $existing ? $existing['slug'] : sanitize_title( is_string( $input['slug'] ?? null ) && '' !== $input['slug'] ? $input['slug'] : ( $input['title'] ?? '' ) );
			foreach ( array( 'roles', 'users' ) as $selector ) {
				if ( is_array( $input['audience'][ $selector ] ?? null ) ) {
					$input['audience'][ $selector ] = array_values( $input['audience'][ $selector ] ); }
			}
			if ( is_array( $input['data']['screens'] ?? null ) ) {
				$input['data']['screens'] = array_values( $input['data']['screens'] ); }
			$entity = scst_decode_entity( $input );
			if ( ! is_wp_error( $entity ) && ( '' === trim( $entity['title'] ) || strlen( $entity['title'] ) > 190 ) ) {
				$entity = new WP_Error( 'scst_entity_title', __( 'Provide a title of up to 190 characters.', 'studiocrest' ) ); }
			if ( ! is_wp_error( $entity ) && 'dashboard_widget' === $type && in_array( $entity['data']['kind'], array( 'html', 'shortcode' ), true ) && ! $this->scst_authorization->scst_can_manage( 'unfiltered' ) ) {
				$entity = new WP_Error( 'scst_content_privilege', __( 'This widget requires agency authority and unfiltered HTML permission.', 'studiocrest' ) ); }
			$result = is_wp_error( $entity ) ? $entity : $content->scst_save_entity( $entity, $revision );
			} else {
				$result = new WP_Error( 'scst_entity_action', __( 'Choose an existing content action.', 'studiocrest' ) ); }
			if ( is_wp_error( $result ) ) {
				set_transient(
					'scst_workspace_editor_' . get_current_user_id(),
					array(
						'entity' => array_replace( $input, array( 'id' => $existing ? $existing['id'] : '' ) ),
						'error'  => $result->get_error_message(),
					),
					10 * MINUTE_IN_SECONDS
				); } else {
					set_transient( 'scst_workspace_editor_' . get_current_user_id(), array( 'success' => __( 'Your changes were saved.', 'studiocrest' ) ), 5 * MINUTE_IN_SECONDS ); }
				wp_safe_redirect( $this->scst_editor_url( $type ) );
				exit;
	}

	/**
	 * Builds the actual known widget inventory for explicit layout publication.
	 *
	 * @since 1.0.0
	 * @return array Widget IDs mapped to title/context.
	 */
	private function scst_layout_inventory() {
		$value = get_transient( 'scst_workspace_widget_inventory' );
		$value = is_array( $value ) ? $value : array();
		foreach ( $this->scst_entities( 'dashboard_widget' ) as $id => $widget ) {
			$value[ 'scst_widget_' . $id ] = array(
				'title'   => $widget['title'],
				'context' => $widget['data']['context'] ?? 'normal',
			); }
		return $value;
	}

	/**
	 * Renders a native ordered layout form outside all settings/content forms.
	 *
	 * @since 1.0.0
	 */
	private function scst_render_layout_editor() {
		$config    = $this->scst_repository->scst_get_config();
		$layout    = $config['global']['dashboard']['layout'];
		$inventory = $this->scst_layout_inventory();
		echo '<section class="scst-workspace-editor"><h2>' . esc_html__( 'Publish dashboard layout', 'studiocrest' ) . '</h2><p>' . esc_html__( 'Publish applies this arrangement to existing and new matching clients. Their saved personal arrangement remains intact and returns when enforcement is disabled.', 'studiocrest' ) . '</p><p><a href="' . esc_url( admin_url( 'index.php' ) ) . '">' . esc_html__( 'Open Dashboard to refresh widget discovery', 'studiocrest' ) . '</a></p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="scst_workspace_layout"><input type="hidden" name="scst_revision" value="' . absint( $config['revision'] ) . '">';
		wp_nonce_field( 'scst_workspace_layout', 'scst_workspace_nonce' );
		/** This action is documented in modules/workspace/trait-scst-workspace-editor.php. */
		do_action( 'scst_render_control', $this->scst_field( 'boolean', false, __( 'Enforce this layout', 'studiocrest' ), 'switch' ), $layout['enabled'], 'scst_layout[enabled]', 'workspace.layout.enabled' );
		/** This action is documented in modules/workspace/trait-scst-workspace-editor.php. */
		do_action(
			'scst_render_control',
			$this->scst_field(
				'integer',
				2,
				__( 'Responsive columns', 'studiocrest' ),
				'number',
				array(
					'min' => 1,
					'max' => 4,
				)
			),
			$layout['columns'],
			'scst_layout[columns]',
			'workspace.layout.columns'
		);
		/** This action is documented in modules/workspace/trait-scst-workspace-editor.php. */
		do_action( 'scst_render_control', $this->scst_audience_field(), $layout['audience'], 'scst_layout[audience]', 'workspace.layout.audience' );
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Widget', 'studiocrest' ) . '</th><th>' . esc_html__( 'Column', 'studiocrest' ) . '</th><th>' . esc_html__( 'Order', 'studiocrest' ) . '</th></tr></thead><tbody>';
		foreach ( $inventory as $id => $widget ) {
			$column   = $widget['context'];
			$position = 0;
			foreach ( array( 'normal', 'side', 'column3', 'column4' ) as $candidate_column ) {
				$found = array_search( $id, $layout[ $candidate_column ], true );
				if ( false !== $found ) {
					$column   = $candidate_column;
					$position = $found;
					break;
				}
			} echo '<tr><td>' . esc_html( $widget['title'] ) . '</td><td><select aria-label="' . esc_attr__( 'Widget column', 'studiocrest' ) . '" name="scst_layout[positions][' . esc_attr( $id ) . '][context]">';
			foreach ( array(
				'normal'  => __( 'Main', 'studiocrest' ),
				'side'    => __( 'Side', 'studiocrest' ),
				'column3' => __( 'Third', 'studiocrest' ),
				'column4' => __( 'Fourth', 'studiocrest' ),
			) as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '"' . selected( $column, $key, false ) . '>' . esc_html( $label ) . '</option>';
			} echo '</select></td><td><input type="number" aria-label="' . esc_attr__( 'Widget order', 'studiocrest' ) . '" min="0" max="999" name="scst_layout[positions][' . esc_attr( $id ) . '][order]" value="' . absint( $position ) . '"></td></tr>'; }
		echo '</tbody></table><p><button type="submit" class="button button-primary" data-scst-confirm="' . esc_attr__( 'Publish this dashboard layout to the selected client audience?', 'studiocrest' ) . '">' . esc_html__( 'Publish layout', 'studiocrest' ) . '</button></p></form></section>';
	}

	/**
	 * Validates the submitted real inventory then publishes one revisioned layout.
	 *
	 * @since 1.0.0
	 */
	public function scst_handle_layout() {
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			wp_die( esc_html__( 'Agency management is required.', 'studiocrest' ), '', array( 'response' => 403 ) ); }
		check_admin_referer( 'scst_workspace_layout', 'scst_workspace_nonce' );
		$input     = isset( $_POST['scst_layout'] ) && is_array( $_POST['scst_layout'] ) ? map_deep( wp_unslash( $_POST['scst_layout'] ), 'sanitize_text_field' ) : array();
		$revision  = isset( $_POST['scst_revision'] ) ? absint( $_POST['scst_revision'] ) : -1;
		$positions = $input['positions'] ?? array();
		unset( $input['positions'] );
		$inventory = $this->scst_layout_inventory();
		foreach ( array( 'normal', 'side', 'column3', 'column4' ) as $column ) {
			$input[ $column ] = array(); }
		$result = true;
		if ( ! is_array( $positions ) ) {
			$result = new WP_Error( 'scst_layout_shape', __( 'The widget layout is invalid.', 'studiocrest' ) ); } else {
			uasort(
				$positions,
				static function ( $left, $right ) {
					return (int) ( $left['order'] ?? 0 ) <=> (int) ( $right['order'] ?? 0 );
				}
			);
			foreach ( $positions as $id => $position ) {
				if ( ! isset( $inventory[ $id ] ) || ! is_array( $position ) || ! in_array( $position['context'] ?? '', array( 'normal', 'side', 'column3', 'column4' ), true ) || ! isset( $position['order'] ) || ! is_scalar( $position['order'] ) || ! ctype_digit( (string) $position['order'] ) || 999 < (int) $position['order'] ) {
					$result = new WP_Error( 'scst_layout_inventory', __( 'Refresh the actual dashboard widgets before publishing this layout.', 'studiocrest' ) );
					break;
				} $input[ $position['context'] ][] = $id; }
			}
			foreach ( array( 'roles', 'users' ) as $selector ) {
				if ( is_array( $input['audience'][ $selector ] ?? null ) ) {
						$input['audience'][ $selector ] = array_values( $input['audience'][ $selector ] ); }
			}
			if ( ! is_wp_error( $result ) ) {
				$definition = $this->scst_repository->scst_get_field_definitions()['global.dashboard.layout'];
				$typed      = $this->scst_repository->scst_get_schema()->scst_decode_value( $input, $definition, 'global.dashboard.layout' );
				$typed      = is_wp_error( $typed ) ? $typed : $this->scst_repository->scst_validate_field( 'global.dashboard.layout', $typed );
				$result     = is_wp_error( $typed ) ? $typed : $this->scst_repository->scst_save_section( 'dashboard', array( 'layout' => $typed ), $revision ); }
			if ( is_wp_error( $result ) ) {
				set_transient( 'scst_workspace_editor_' . get_current_user_id(), array( 'error' => $result->get_error_message() ), 10 * MINUTE_IN_SECONDS ); } else {
						delete_transient( 'scst_workspace_editor_' . get_current_user_id() ); }
				wp_safe_redirect( $this->scst_editor_url( 'dashboard_widget' ) );
				exit;
	}
}
