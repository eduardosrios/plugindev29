<?php
/**
 * Typed navigation field definitions and cross-field validation.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Supplies the navigation module's exclusive schema subtree.
 *
 * @since 1.0.0
 */
trait SCST_Navigation_Schema {
	/**
	 * Creates metadata shared by native navigation controls.
	 *
	 * @since 1.0.0
	 * @param string $type Native field type.
	 * @param mixed  $default_value Typed default.
	 * @param string $label Translated customer label.
	 * @param string $control Native control.
	 * @param array  $extra Type-specific metadata.
	 * @return array Trusted field definition.
	 */
	private function scst_field( $type, $default_value, $label, $control = 'text', $extra = array() ) {
		return array_merge(
			array(
				'type'          => $type,
				'default'       => $default_value,
				'label'         => $label,
				'help'          => '',
				'page'          => 'navigation',
				'category'      => 'sidebar',
				'control'       => $control,
				'permission'    => 'manage',
				'profile'       => true,
				'user'          => true,
				'import_policy' => 'portable',
			),
			$extra
		);
	}

	/**
	 * Builds an object with actual child defaults.
	 *
	 * @since 1.0.0
	 * @param string $label Translated group label.
	 * @param array  $properties Named child definitions.
	 * @return array Object definition.
	 */
	private function scst_object( $label, $properties ) {
		$defaults = array();
		foreach ( $properties as $key => $field ) {
			$defaults[ $key ] = $field['default'];
		}
		return $this->scst_field( 'object', $defaults, $label, 'group', array( 'properties' => $properties ) );
	}

	/**
	 * Defines a keyed map that cannot admit unbounded or control-character keys.
	 *
	 * @since 1.0.0
	 * @param string $label Translated map label.
	 * @param array  $values Typed child definition.
	 * @return array Map definition.
	 */
	private function scst_map( $label, $values ) {
		return $this->scst_field(
			'map',
			array(),
			$label,
			'repeater',
			array(
				'keys'   => array( 'pattern' => '/^[a-zA-Z0-9_.?=&%+\/-]{1,190}$/D' ),
				'values' => $values,
			)
		);
	}

	/**
	 * Returns the reusable empty core icon reference.
	 *
	 * @since 1.0.0
	 * @return array IconRef default preserving the original icon.
	 */
	private function scst_default_icon() {
		return array(
			'type'  => 'dashicon',
			'name'  => '',
			'media' => array(
				'id'   => 0,
				'url'  => '',
				'mime' => '',
				'file' => '',
			),
		);
	}

	/**
	 * Builds one owned custom link definition for sidebar or toolbar.
	 *
	 * @since 1.0.0
	 * @param bool $toolbar Whether toolbar-specific controls apply.
	 * @return array Typed custom link definition.
	 */
	private function scst_custom_definition( $toolbar ) {
		$fields = array(
			'enabled'  => $this->scst_field( 'boolean', true, __( 'Enable link', 'studiocrest' ), 'checkbox' ),
			'kind'     => $this->scst_field(
				'enum',
				'link',
				__( 'Item type', 'studiocrest' ),
				'select',
				array(
					'options' => array(
						'link'      => __( 'Link', 'studiocrest' ),
						'separator' => __( 'Separator', 'studiocrest' ),
					),
				)
			),
			'label'    => $this->scst_field( 'string', '', __( 'Label', 'studiocrest' ), 'text', array( 'max_length' => 200 ) ),
			'url'      => $this->scst_field( 'string', '', __( 'Destination URL', 'studiocrest' ), 'text', array( 'max_length' => 2048 ) ),
			'parent'   => $this->scst_field( 'string', '', __( 'Parent', 'studiocrest' ), 'select', array( 'max_length' => 190 ) ),
			'position' => $this->scst_field(
				'number',
				100,
				__( 'Position', 'studiocrest' ),
				'number',
				array(
					'min'  => -10000,
					'max'  => 10000,
					'step' => 0.00001,
					'unit' => '',
				)
			),
			'icon'     => $this->scst_field( 'icon', $this->scst_default_icon(), __( 'Icon', 'studiocrest' ), 'media', array( 'import_policy' => 'reference' ) ),
			'target'   => $this->scst_field(
				'enum',
				'_self',
				__( 'Open link', 'studiocrest' ),
				'select',
				array(
					'options' => array(
						'_self'  => __( 'Same tab', 'studiocrest' ),
						'_blank' => __( 'New tab', 'studiocrest' ),
					),
				)
			),
			'audience' => $this->scst_object(
				__( 'Audience', 'studiocrest' ),
				array(
					'requires_local_users' => $this->scst_field( 'boolean', false, __( 'Select local users before enabling this imported item', 'studiocrest' ), 'checkbox' ),
					'roles'                => $this->scst_field( 'roles', array(), __( 'Roles', 'studiocrest' ), 'roles' ),
					'users'                => $this->scst_field( 'users', array(), __( 'Users', 'studiocrest' ), 'users', array( 'import_policy' => 'local' ) ),
				)
			),
		);
		if ( $toolbar ) {
			$fields['kind']['options'] = array( 'link' => __( 'Link', 'studiocrest' ) );
			$fields['mobile']          = $this->scst_field( 'boolean', true, __( 'Show on mobile', 'studiocrest' ), 'checkbox' );
		} else {
			$fields['source'] = $this->scst_field(
				'string',
				'',
				__( 'Original destination', 'studiocrest' ),
				'text',
				array(
					'max_length'    => 190,
					'import_policy' => 'reference',
				)
			);
		}
		return $this->scst_object( __( 'Custom link', 'studiocrest' ), $fields );
	}

	/**
	 * Registers all navigation controls under one exclusively owned root.
	 *
	 * @since 1.0.0
	 * @param array $definitions Existing registered fields.
	 * @return array Extended field map.
	 */
	public function scst_register_fields( $definitions ) {
		$menu                             = $this->scst_object(
			__( 'Menu item', 'studiocrest' ),
			array(
				'visibility'      => $this->scst_field(
					'enum',
					'inherit',
					__( 'Visibility and access', 'studiocrest' ),
					'select',
					array(
						'permission' => 'protected',
						'options'    => array(
							'inherit' => __( 'Keep original', 'studiocrest' ),
							'show'    => __( 'Show when permitted', 'studiocrest' ),
							'hide'    => __( 'Hide link only', 'studiocrest' ),
							'deny'    => __( 'Hide and restrict access', 'studiocrest' ),
						),
					)
				),
				'label'           => $this->scst_field( 'string', '', __( 'Label', 'studiocrest' ), 'text', array( 'max_length' => 200 ) ),
				'parent'          => $this->scst_field( 'string', 'inherit', __( 'Parent', 'studiocrest' ), 'select', array( 'max_length' => 190 ) ),
				'position'        => $this->scst_field(
					'number',
					0,
					__( 'Position', 'studiocrest' ),
					'number',
					array(
						'min'  => -10000,
						'max'  => 10000,
						'step' => 0.00001,
						'unit' => '',
					)
				),
				'icon'            => $this->scst_field( 'icon', $this->scst_default_icon(), __( 'Icon', 'studiocrest' ), 'media', array( 'import_policy' => 'reference' ) ),
				'destination'     => $this->scst_field(
					'string',
					'',
					__( 'Registered destination', 'studiocrest' ),
					'text',
					array(
						'max_length'    => 2048,
						'permission'    => 'protected',
						'import_policy' => 'reference',
					)
				),
				'registration'    => $this->scst_object(
					__( 'Local registration', 'studiocrest' ),
					array(
						'hook'       => $this->scst_field(
							'string',
							'',
							__( 'Registered page hook', 'studiocrest' ),
							'text',
							array(
								'permission'    => 'protected',
								'import_policy' => 'local',
								'max_length'    => 190,
							)
						),
						'capability' => $this->scst_field(
							'string',
							'',
							__( 'Original capability', 'studiocrest' ),
							'text',
							array(
								'permission'    => 'protected',
								'import_policy' => 'local',
								'max_length'    => 190,
							)
						),
						'signature'  => $this->scst_field(
							'string',
							'',
							__( 'Local qualification', 'studiocrest' ),
							'text',
							array(
								'permission'    => 'protected',
								'import_policy' => 'local',
								'max_length'    => 64,
							)
						),
					)
				),
				'original_parent' => $this->scst_field(
					'string',
					'',
					__( 'Registered parent', 'studiocrest' ),
					'text',
					array(
						'max_length'    => 2048,
						'permission'    => 'protected',
						'import_policy' => 'reference',
					)
				),
			)
		);
		$node                             = $this->scst_object(
			__( 'Toolbar item', 'studiocrest' ),
			array(
				'enabled'     => $this->scst_field( 'boolean', true, __( 'Show item', 'studiocrest' ), 'checkbox' ),
				'destination' => $this->scst_field(
					'string',
					'',
					__( 'Registered admin bar item', 'studiocrest' ),
					'text',
					array(
						'max_length'    => 190,
						'import_policy' => 'reference',
					)
				),
				'label'       => $menu['properties']['label'],
				'parent'      => $menu['properties']['parent'],
				'position'    => $menu['properties']['position'],
				'icon'        => $menu['properties']['icon'],
				'target'      => $this->scst_field(
					'enum',
					'inherit',
					__( 'Open link', 'studiocrest' ),
					'select',
					array(
						'options' => array(
							'inherit' => __( 'Keep original', 'studiocrest' ),
							'_self'   => __( 'Same tab', 'studiocrest' ),
							'_blank'  => __( 'New tab', 'studiocrest' ),
						),
					)
				),
				'mobile'      => $this->scst_field( 'boolean', true, __( 'Show on mobile', 'studiocrest' ), 'checkbox' ),
			)
		);
		$definitions['global.navigation'] = $this->scst_object(
			__( 'Navigation', 'studiocrest' ),
			array(
				'menu'         => $this->scst_map( __( 'Sidebar menus', 'studiocrest' ), $menu ),
				'search'       => $this->scst_object( __( 'Menu search', 'studiocrest' ), array( 'enabled' => $this->scst_field( 'boolean', false, __( 'Enable menu search', 'studiocrest' ), 'checkbox', array( 'help' => __( 'Search the current account’s permitted menu labels and child items.', 'studiocrest' ) ) ) ) ),
				'toolbar'      => $this->scst_object(
					__( 'Admin bar', 'studiocrest' ),
					array(
						'hide_frontend'   => $this->scst_field( 'boolean', false, __( 'Hide admin bar on the frontend', 'studiocrest' ), 'checkbox' ),
						'frontend_style'  => $this->scst_field( 'boolean', false, __( 'Use admin bar appearance on the frontend', 'studiocrest' ), 'checkbox' ),
						'exclude_editors' => $this->scst_field( 'boolean', false, __( 'Keep original admin bar in editors', 'studiocrest' ), 'checkbox' ),
						'nodes'           => $this->scst_map( __( 'Registered admin bar items', 'studiocrest' ), $node ),
						'custom'          => $this->scst_map( __( 'Custom admin bar links', 'studiocrest' ), $this->scst_custom_definition( true ) ),
					)
				),
				'custom_items' => $this->scst_map( __( 'Custom sidebar links', 'studiocrest' ), $this->scst_custom_definition( false ) ),
			)
		);
		return $definitions;
	}

	/**
	 * Validates safe URLs, source identities and parent graphs after typed parsing.
	 *
	 * @since 1.0.0
	 * @param array|WP_Error $candidate Validated section value.
	 * @param string         $section Requested section identity.
	 * @param string         $context Save, profile, user or import context.
	 * @return array|WP_Error Unmodified candidate or a concrete rejection.
	 */
	public function scst_validate_fields( $candidate, $section, $context ) {
		if ( is_wp_error( $candidate ) || ! in_array( $section, array( 'navigation', 'global.navigation', 'global' ), true ) ) {
			return $candidate;
		}
		$navigation = 'global' === $section ? ( $candidate['navigation'] ?? array() ) : $candidate;
		$combined   = $navigation;
		$sparse     = in_array( $context, array( 'profile', 'user' ), true );
		foreach ( $combined['menu'] ?? array() as $id => $item ) {
			$destination = $item['destination'] ?? '';
			$parent      = $item['original_parent'] ?? '';

			if ( '' !== $destination && ( ! $sparse || array_key_exists( 'original_parent', $item ) ) && $id !== $this->scst_destination_id( $destination, $parent ) ) {
				return new WP_Error( 'scst_navigation_identity', __( 'A menu destination no longer matches its registered identity. Reload the navigation editor.', 'studiocrest' ) );
			}
			if ( ! $sparse && 'deny' === ( $item['visibility'] ?? 'inherit' ) && '' === $destination ) {
				return new WP_Error( 'scst_navigation_destination', __( 'Restricted pages require their original registered destination.', 'studiocrest' ) );
			}
			if ( isset( $this->scst_inventory[ $id ] ) && '' !== $destination && $this->scst_inventory[ $id ]['slug'] !== $destination ) {
				return new WP_Error( 'scst_navigation_identity', __( 'A registered destination cannot be replaced by a menu override.', 'studiocrest' ) );
			}
		}
		foreach ( array(
			'custom_items'   => $combined['custom_items'] ?? array(),
			'toolbar.custom' => $combined['toolbar']['custom'] ?? array(),
		) as $item_path => $items ) {
			foreach ( $items as $id => $item ) {
				if ( 'import' !== $context && ( $item['audience']['requires_local_users'] ?? false ) && array() !== ( $item['audience']['users'] ?? array() ) ) {
					SCST_Schema::scst_set_path( $navigation, $item_path . '.' . $id . '.audience.requires_local_users', false );
				}
				if ( ! str_starts_with( $id, 'scst_custom_' ) || ( 'link' === ( $item['kind'] ?? 'link' ) && ( $item['enabled'] ?? true ) && ! $sparse && '' === ( $item['source'] ?? '' ) && ( '' === ( $item['label'] ?? '' ) || ! $this->scst_safe_url( $item['url'] ?? '' ) ) ) ) {
					return new WP_Error( 'scst_navigation_link', __( 'Custom links require a label and an HTTP, HTTPS or relative administration URL.', 'studiocrest' ) );
				}
			}
		}
		$sidebar = $combined['menu'] ?? array();
		foreach ( $this->scst_inventory as $id => $row ) {
			$sidebar[ $id ] = array_merge( array( 'parent' => $row['parent'] ), $sidebar[ $id ] ?? array() );
			if ( 'inherit' === $sidebar[ $id ]['parent'] ) {
				$sidebar[ $id ]['parent'] = $row['parent'];
			}
		}
		$sidebar = array_merge( $sidebar, $combined['custom_items'] ?? array() );
		$toolbar = $combined['toolbar']['custom'] ?? array();
		foreach ( $this->scst_toolbar as $node_id => $node ) {
			$policy              = $combined['toolbar']['nodes'][ $this->scst_toolbar_id( $node_id ) ] ?? array();
			$toolbar[ $node_id ] = array( 'parent' => 'inherit' !== ( $policy['parent'] ?? 'inherit' ) ? $policy['parent'] : ( $node->parent ? $node->parent : '' ) );
		}
		foreach ( $combined['toolbar']['nodes'] ?? array() as $item ) {
			if ( '' !== ( $item['destination'] ?? '' ) && ! isset( $toolbar[ $item['destination'] ] ) ) {
				$toolbar[ $item['destination'] ] = $item;
			}
		}
		foreach ( array( $sidebar, $toolbar ) as $graph ) {
			foreach ( $graph as $id => $item ) {
				$seen   = array( $id );
				$parent = $item['parent'] ?? '';
				while ( '' !== $parent && 'inherit' !== $parent && isset( $graph[ $parent ] ) ) {
					if ( in_array( $parent, $seen, true ) ) {
						return new WP_Error( 'scst_navigation_cycle', __( 'A navigation item cannot be its own ancestor.', 'studiocrest' ) );
					}
					$seen[] = $parent;
					$parent = $graph[ $parent ]['parent'] ?? '';
				}
			}
		}
		foreach ( $sidebar as $id => $item ) {
			$parent = $item['parent'] ?? '';
			if ( '' !== $parent && 'inherit' !== $parent && isset( $sidebar[ $parent ] ) && ( 'separator' === ( $sidebar[ $parent ]['kind'] ?? '' ) || ! in_array( $sidebar[ $parent ]['parent'] ?? '', array( '', 'inherit' ), true ) ) ) {
				return new WP_Error( 'scst_navigation_parent', __( 'Sidebar children require a top-level menu parent. Separators cannot contain children.', 'studiocrest' ) );
			}
		}
		if ( 'global' === $section ) {
			if ( array_key_exists( 'navigation', $candidate ) ) {
				$candidate['navigation'] = $navigation;
			}
			return $candidate;
		}
		return $navigation;
	}

	/**
	 * Rejects executable schemes and traversal in relative administration links.
	 *
	 * @since 1.0.0
	 * @param string $value Submitted destination.
	 * @return bool Whether the destination is safe for the selected link workflow.
	 */
	private function scst_safe_url( $value ) {
		$value = $this->scst_label( $value );
		if ( '' === $value || preg_match( '/[\x00-\x20\\\\]/', $value ) || str_starts_with( $value, '//' ) ) {
			return false;
		}
		$parts = wp_parse_url( $value );
		if ( false === $parts || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return false;
		}
		if ( isset( $parts['scheme'] ) ) {
			return in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) && isset( $parts['host'] );
		}
		$path = rawurldecode( $parts['path'] ?? '' );
		if ( str_contains( $path, '..' ) || str_contains( $path, '\\' ) ) {
			return false;
		}
		$admin_path = wp_parse_url( admin_url(), PHP_URL_PATH );
		return str_starts_with( $path, $admin_path ) || ( ! str_contains( $path, '/' ) && preg_match( '/^[a-z0-9-]+\.php$/iD', $path ) );
	}
}
