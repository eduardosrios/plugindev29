<?php
/**
 * Native field layout, editing scopes and settings forms.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/trait-scst-admin-controls.php';

/**
 * Connects registered field metadata to real native form controls.
 *
 * @since 1.0.0
 */
trait SCST_Admin_Fields {
	use SCST_Admin_Controls;

	/**
	 * Presents a native selector for global, role or individual settings.
	 *
	 * @since 1.0.0
	 * @param string $page Current settings destination.
	 * @param array  $scope Qualified editing layer and subject.
	 */
	private function scst_render_scope( $page, array $scope ) {
		if ( ! scst_can_manage( 'protected' ) ) {
			return;
		}
		echo '<form method="get" class="scst-scope"><input type="hidden" name="page" value="' . esc_attr( 'branding' === $page ? 'studiocrest' : 'studiocrest-' . $page ) . '"><label for="scst-edit-scope">' . esc_html__( 'Edit settings for', 'studiocrest' ) . '</label><select id="scst-edit-scope" name="scst_scope">';
		foreach ( array(
			'global' => __( 'Everyone', 'studiocrest' ),
			'role'   => __( 'A role', 'studiocrest' ),
			'user'   => __( 'An individual', 'studiocrest' ),
		) as $id => $label ) {
			echo '<option value="' . esc_attr( $id ) . '"' . selected( $scope['layer'], $id, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><label class="screen-reader-text" for="scst-scope-subject">' . esc_html__( 'Role or account', 'studiocrest' ) . '</label><select id="scst-scope-subject" name="scst_subject"><option value="">' . esc_html__( 'Choose a role or account', 'studiocrest' ) . '</option><optgroup label="' . esc_attr__( 'Roles', 'studiocrest' ) . '">';
		foreach ( wp_roles()->roles as $slug => $role ) {
			echo '<option data-scst-scope="role" value="' . esc_attr( $slug ) . '"' . selected( (string) $scope['subject'], $slug, false ) . '>' . esc_html( translate_user_role( $role['name'] ) ) . '</option>';
		}
		echo '</optgroup><optgroup label="' . esc_attr__( 'Accounts', 'studiocrest' ) . '">';
		foreach ( get_users(
			array(
				'fields' => array( 'ID', 'display_name' ),
				'number' => -1,
			)
		) as $account ) {
			if ( current_user_can( 'edit_user', $account->ID ) ) {
				echo '<option data-scst-scope="user" value="' . esc_attr( $account->ID ) . '"' . selected( (string) $scope['subject'], (string) $account->ID, false ) . '>' . esc_html( $account->display_name ) . '</option>';
			}
		}
		echo '</optgroup></select><button class="button">' . esc_html__( 'Edit', 'studiocrest' ) . '</button></form>';
	}

	/**
	 * Renders typed settings and the navigation-owned editor in one form.
	 *
	 * @since 1.0.0
	 * @param string $page Current registered page.
	 */
	private function scst_render_form( $page ) {
		$scope = $this->scst_scope();
		if ( is_wp_error( $scope ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $scope->get_error_message() ) . '</p></div>';
			$scope = array(
				'layer'   => 'global',
				'subject' => '',
			);
		}
		$this->scst_render_scope( $page, $scope );
		$this->scst_edit_layer = $scope['layer'];
		if ( 'profiles' === $page && 'global' === $scope['layer'] ) {
			do_action( 'scst_render_profiles', $scope );
			return;
		}
		$config   = $this->scst_repository->scst_get_config();
		$override = 'user' === $scope['layer'] ? $this->scst_repository->scst_get_user_override( $scope['subject'] ) : array(
			'revision' => $config['revision'],
			'patch'    => array(),
		);
		$patch    = 'global' === $scope['layer'] ? $config['global'] : ( 'role' === $scope['layer'] ? ( $config['role_profiles'][ $scope['subject'] ]['patch'] ?? array() ) : $override['patch'] );
		if ( null !== $this->scst_proposal ) {
			$patch = $this->scst_proposal;
		}
		$resolved   = 'user' === $scope['layer'] ? $this->scst_resolver->scst_resolve( $scope['subject'], 'admin', false ) : array( 'settings' => $config['global'] );
		$effective  = $resolved['settings'];
		$revision   = null !== $this->scst_proposal_revision ? $this->scst_proposal_revision : $override['revision'];
		$error_data = is_wp_error( $this->scst_error ) ? $this->scst_error->get_error_data() : array();
		$error_path = is_array( $error_data ) ? ( $error_data['path'] ?? '' ) : '';
		if ( 'user' === $scope['layer'] ) {
			$target = $this->scst_resolver->scst_resolve( $scope['subject'] );
			if ( true === ( $target['module_enabled']['branding'] ?? false ) && ! $target['recovery'] && '' === $error_path ) {
				$error_path = $target['resolution_errors'][0]['path'] ?? '';
			}
			/**
			 * Shows retained resolution feedback for the qualified edited account.
			 *
			 * @since 1.0.0
			 * @param int $user_id Account already qualified by the scope policy.
			 */
			do_action( 'scst_user_resolution_notice', $scope['subject'] );
		}
		$fields = $this->scst_fields( $page, $scope['layer'] );
		echo '<form method="post" class="scst-settings-form" data-scst-proposal="' . ( null !== $this->scst_proposal ? '1' : '0' ) . '" data-scst-layer="' . esc_attr( $scope['layer'] ) . '" data-scst-error-path="' . esc_attr( $error_path ) . '" action="' . esc_url(
			add_query_arg(
				array(
					'scst_scope'   => $scope['layer'],
					'scst_subject' => $scope['subject'],
				),
				$this->scst_page_url( $page )
			)
		) . '"><input type="hidden" name="scst_action" value="save"><input type="hidden" name="scst_scope" value="' . esc_attr( $scope['layer'] ) . '"><input type="hidden" name="scst_subject" value="' . esc_attr( $scope['subject'] ) . '"><input type="hidden" name="scst_revision" value="' . esc_attr( $revision ) . '">';
		wp_nonce_field( 'scst_save_settings', 'scst_nonce' );
		$groups = array();
		foreach ( $fields as $path => $definition ) {
			$category                     = 'advanced' === $page ? ( $definition['category'] ?? 'modules-data' ) : ( $definition['page'] ?? $page );
			$category                     = 'data' === $category ? 'modules-data' : $category;
			$groups[ $category ][ $path ] = $definition;
		}
		if ( 'advanced' === $page && 'global' === $scope['layer'] && scst_can_manage( 'protected' ) ) {
			$groups['modules-data'] = $groups['modules-data'] ?? array();
		}
		if ( 'advanced' === $page ) {
			$groups = array_replace( array_intersect_key( array_fill_keys( array_keys( $this->scst_categories() ), array() ), $groups ), $groups );
			$labels = $this->scst_categories();
			echo '<div class="scst-category-tabs" role="tablist" aria-label="' . esc_attr__( 'Advanced categories', 'studiocrest' ) . '">';
			foreach ( $groups as $category => $group ) {
				echo '<button type="button" role="tab" id="scst-tab-' . esc_attr( $category ) . '" aria-controls="scst-category-' . esc_attr( $category ) . '" aria-selected="false" data-scst-category="' . esc_attr( $category ) . '">' . esc_html( $labels[ $category ] ?? __( 'Modules & data', 'studiocrest' ) ) . '</button>';
			}
			echo '</div>';
		}
		foreach ( $groups as $category => $group ) {
			echo '<section class="scst-panel scst-category" id="scst-category-' . esc_attr( $category ) . '"' . ( 'advanced' === $page ? ' role="tabpanel" aria-labelledby="scst-tab-' . esc_attr( $category ) . '"' : '' ) . '>';
			foreach ( $group as $path => $definition ) {
				/**
				 * Filters whether a module replaces this field's generic renderer.
				 *
				 * Return true to skip the generic control for this exact field.
				 *
				 * @since 1.0.0
				 * @param bool   $custom Whether an earlier filter selected a custom renderer.
				 * @param string $path   Canonical trusted field path.
				 * @param string $page   Current StudioCrest settings destination.
				 */
				if ( apply_filters( 'scst_admin_field_is_custom', false, $path, $page ) ) {
					continue;
				}
				$relative = str_starts_with( $path, 'global.' ) ? substr( $path, 7 ) : $path;
				$source   = str_starts_with( $path, 'global.' ) ? $patch : $config;
				if ( str_starts_with( $path, 'redirects.' ) && null !== $this->scst_proposal_redirects ) {
					$source['redirects'] = $this->scst_proposal_redirects;
				}
				$missing                       = new stdClass();
				$value                         = SCST_Schema::scst_get_path( $source, $relative, $missing );
				$definition['_scst_layer']     = $scope['layer'];
				$definition['_scst_present']   = $value !== $missing;
				$definition['_scst_effective'] = SCST_Schema::scst_get_path( str_starts_with( $path, 'global.' ) ? $effective : $config, $relative, $this->scst_control_default( $definition ) );
				if ( $value === $missing ) {
					$value = $definition['_scst_effective'];
				}
				echo '<div class="scst-field-group">';
				$this->scst_render_control( $definition, $value, $this->scst_form_name( $path ), $path );
				echo '</div>';
			}
			if ( 'advanced' === $page && 'modules-data' === $category && 'global' === $scope['layer'] ) {
				$this->scst_render_modules( $config );
			}
			echo '</section>';
		}
		if ( 'navigation' === $page ) {
			do_action(
				'scst_navigation_editor',
				array(
					'value'       => $patch['navigation'] ?? array(),
					'effective'   => $effective['navigation'] ?? array(),
					'name_prefix' => 'scst_values[global][navigation]',
					'layer'       => $scope['layer'],
					'subject'     => $scope['subject'],
					'readonly'    => false,
					'revision'    => $revision,
				)
			);
		}
		echo '<div class="scst-save-row"><button type="submit" class="button button-primary">' . esc_html__( 'Save Changes', 'studiocrest' ) . '</button><span class="scst-save-status" aria-live="polite"></span></div><input type="hidden" name="scst_complete" value="1"></form>';
		if ( 'branding' === $page ) {
			$appearance = $effective['appearance'] ?? array();
			if ( isset( $patch['appearance'] ) ) {
				$appearance = SCST_Schema::scst_merge( $appearance, $patch['appearance'] );
			}
			do_action( 'scst_branding_preview', $appearance );
		}
		if ( 'profiles' === $page ) {
			do_action( 'scst_render_profiles', $scope );
		}
	}

	/**
	 * Returns actual Advanced category labels in the adopted vocabulary.
	 *
	 * @since 1.0.0
	 * @return array Category keys and translated labels.
	 */
	private function scst_categories() {
		return array(
			'client-guidance'  => __( 'Client guidance', 'studiocrest' ),
			'client-workspace' => __( 'Client workspace', 'studiocrest' ),
			'custom-code'      => __( 'Custom code', 'studiocrest' ),
			'email-delivery'   => __( 'Email delivery', 'studiocrest' ),
			'public-pages'     => __( 'Public pages', 'studiocrest' ),
			'modules-data'     => __( 'Modules & data', 'studiocrest' ),
			'data'             => __( 'Modules & data', 'studiocrest' ),
		);
	}

	/**
	 * Converts a trusted canonical field path into a nested native input name.
	 *
	 * @since 1.0.0
	 * @param string $path Registered field path.
	 * @return string Native form name.
	 */
	private function scst_form_name( $path ) {
		return 'scst_values[' . implode( '][', explode( '.', $path ) ) . ']';
	}

	/**
	 * Presents actual independently switchable modules with retained settings.
	 *
	 * @since 1.0.0
	 * @param array $config Current configuration and revision.
	 */
	private function scst_render_modules( array $config ) {
		if ( ! scst_can_manage( 'protected' ) ) {
			return;
		}
		$labels = array(
			'branding'     => __( 'Admin branding', 'studiocrest' ),
			'navigation'   => __( 'Navigation', 'studiocrest' ),
			'login'        => __( 'Login', 'studiocrest' ),
			'workspace'    => __( 'Client workspace', 'studiocrest' ),
			'mail'         => __( 'Email branding and delivery', 'studiocrest' ),
			'public_modes' => __( 'Public pages', 'studiocrest' ),
			'portability'  => __( 'Presets and portability', 'studiocrest' ),
		);
		echo '<section class="scst-modules" aria-busy="false"><h3>' . esc_html__( 'Modules', 'studiocrest' ) . '</h3><p>' . esc_html__( 'Changes save immediately. Turn off a feature to stop its effects while keeping its saved settings.', 'studiocrest' ) . '</p>';
		foreach ( $config['modules'] as $module => $enabled ) {
			echo '<label class="scst-module"><span>' . esc_html( $labels[ $module ] ?? $module ) . '</span><input type="checkbox" data-scst-module="' . esc_attr( $module ) . '" data-scst-revision="' . esc_attr( $config['revision'] ) . '"' . checked( $enabled, true, false ) . '><span class="scst-module-state">' . esc_html( $enabled ? __( 'On', 'studiocrest' ) : __( 'Off', 'studiocrest' ) ) . '</span></label>';
		}
		echo '<p class="scst-module-feedback" aria-live="polite"></p></section>';
	}
}
