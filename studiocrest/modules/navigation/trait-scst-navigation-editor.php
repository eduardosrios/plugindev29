<?php
/**
 * Native typed navigation editor embedded in the common settings form.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders tree controls without introducing another persistence endpoint.
 *
 * @since 1.0.0
 */
trait SCST_Navigation_Editor {
	/**
	 * Current common-form editing context.
	 *
	 * @var array
	 */
	private $scst_editor_context = array();

	/**
	 * Renders every navigation control inside the authorized common form.
	 *
	 * @since 1.0.0
	 * @param array $context Value, effective settings, scope and input prefix.
	 */
	public function scst_render_editor( $context ) {
		$this->scst_editor_context = $context;
		$fields                    = $this->scst_register_fields( array() )['global.navigation']['properties'];
		$value                     = $context['value'] ?? array();
		$effective                 = $context['effective'] ?? array();
		$navigation                = SCST_Schema::scst_merge( $effective, $value );
		?>
		<div class="scst-navigation-editor" data-scst-navigation-editor data-scst-readonly="<?php echo ( $context['readonly'] ?? false ) ? '1' : '0'; ?>">
			<p><?php esc_html_e( 'Hide link only keeps direct access available. Hide and restrict access blocks the exact registered page. WordPress capabilities always apply.', 'studiocrest' ); ?></p>
			<p><?php esc_html_e( 'Labels and links support {site_name} and {site_url}. Protected management pages remain available.', 'studiocrest' ); ?></p>
			<div class="scst-navigation-status" role="status" aria-live="polite"></div>
			<section class="scst-navigation-section">
				<h2><?php esc_html_e( 'Sidebar menus', 'studiocrest' ); ?></h2>
				<p><?php esc_html_e( 'Drag a row or use Move up and Move down. Choose a top-level parent to move a child. Reset order restores registered positions in this scope.', 'studiocrest' ); ?></p>
				<button type="button" class="button" data-scst-reset-order><?php esc_html_e( 'Reset order', 'studiocrest' ); ?></button>
				<div class="scst-navigation-scroll" data-scst-scroll tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Sidebar menu items', 'studiocrest' ); ?>">
					<ul class="scst-navigation-tree" data-scst-tree="sidebar">
					<?php
					$rows = $this->scst_inventory;
					uasort( $rows, array( $this, 'scst_compare_position' ) );
					foreach ( $rows as $id => $row ) {
						if ( ! $this->scst_has_capability( get_current_user_id(), $row['capability'] ) ) {
							continue;
						}
						$defaults                    = $fields['menu']['values']['default'];
						$defaults['position']        = $row['position'];
						$defaults['destination']     = $row['slug'];
						$defaults['original_parent'] = $row['original_parent'];
						$defaults['registration']    = array(
							'hook'       => $row['screen']['hook'],
							'capability' => $row['capability'],
							'signature'  => $this->scst_registration_signature( $id, $row['slug'], $row['original_parent'], $row['capability'], $row['screen']['hook'] ),
						);
						$item                        = SCST_Schema::scst_merge( $defaults, $navigation['menu'][ $id ] ?? array() );
						$item['registration']        = $defaults['registration'];
						$item['destination']         = $defaults['destination'];
						$item['original_parent']     = $defaults['original_parent'];
						$this->scst_editor_row( 'menu', $id, $item, $fields['menu']['values'], $row['label'], $row );
					}
					foreach ( $navigation['custom_items'] ?? array() as $id => $item ) {
						$this->scst_editor_row( 'custom_items', $id, $item, $fields['custom_items']['values'], $item['label'] );
					}
					?>
					</ul>
				</div>
				<button type="button" class="button" data-scst-add="sidebar"><?php esc_html_e( 'Add custom sidebar item', 'studiocrest' ); ?></button>
			</section>
			<section class="scst-navigation-section">
				<h2><?php esc_html_e( 'Menu search', 'studiocrest' ); ?></h2>
				<?php $this->scst_editor_field( 'search.enabled', $fields['search']['properties']['enabled'], $navigation['search']['enabled'] ?? false ); ?>
			</section>
			<section class="scst-navigation-section">
				<h2><?php esc_html_e( 'Admin bar', 'studiocrest' ); ?></h2>
				<?php
				foreach ( array( 'hide_frontend', 'frontend_style', 'exclude_editors' ) as $key ) {
					$this->scst_editor_field( 'toolbar.' . $key, $fields['toolbar']['properties'][ $key ], $navigation['toolbar'][ $key ] ?? false );
				}
				?>
				<p><?php esc_html_e( 'Existing items are discovered after their original permission checks. Missing plugin or editor items remain unchanged until that item is registered.', 'studiocrest' ); ?></p>
				<div class="scst-navigation-scroll" data-scst-scroll tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Admin bar items', 'studiocrest' ); ?>">
					<ul class="scst-navigation-tree" data-scst-tree="toolbar">
					<?php
					$toolbar_position = 0;
					foreach ( $this->scst_toolbar as $node_id => $node ) {
						$id                                   = $this->scst_toolbar_id( $node_id );
						$definition                           = $fields['toolbar']['properties']['nodes']['values'];
						$definition['default']['position']    = $toolbar_position++;
						$definition['default']['destination'] = $node_id;
						$item                                 = SCST_Schema::scst_merge( $definition['default'], $navigation['toolbar']['nodes'][ $id ] ?? array() );
						$this->scst_editor_row(
							'toolbar.nodes',
							$id,
							$item,
							$definition,
							wp_strip_all_tags( $node->title ),
							array(
								'position'  => $definition['default']['position'],
								'parent'    => $node->parent ? $node->parent : '',
								'protected' => false,
								'node_id'   => $node_id,
							)
						);
					}
					foreach ( $navigation['toolbar']['custom'] ?? array() as $id => $item ) {
						$this->scst_editor_row( 'toolbar.custom', $id, $item, $fields['toolbar']['properties']['custom']['values'], $item['label'] );
					}
					?>
					</ul>
				</div>
				<button type="button" class="button" data-scst-add="toolbar"><?php esc_html_e( 'Add custom admin bar link', 'studiocrest' ); ?></button>
			</section>
			<template data-scst-template="sidebar"><?php $this->scst_editor_row( 'custom_items', '__SCST_ID__', $fields['custom_items']['values']['default'], $fields['custom_items']['values'], __( 'New sidebar item', 'studiocrest' ) ); ?></template>
			<template data-scst-template="toolbar"><?php $this->scst_editor_row( 'toolbar.custom', '__SCST_ID__', $fields['toolbar']['properties']['custom']['values']['default'], $fields['toolbar']['properties']['custom']['values'], __( 'New admin bar link', 'studiocrest' ) ); ?></template>
		</div>
		<?php
	}

	/**
	 * Checks whether a custom row exists in the actual saved editing layer.
	 *
	 * @since 1.0.0
	 * @param string $group Exact custom map path.
	 * @param string $id Stable custom row identity.
	 * @return bool Whether deletion needs a saved-row removal marker.
	 */
	private function scst_editor_is_persisted( $group, $id ) {
		if ( ! in_array( $group, array( 'custom_items', 'toolbar.custom' ), true ) ) {
			return false;
		}
		$layer   = $this->scst_editor_context['layer'] ?? '';
		$subject = $this->scst_editor_context['subject'] ?? null;
		$config  = $this->scst_repository->scst_get_config();
		if ( 'global' === $layer && '' === $subject ) {
			$navigation = $config['global']['navigation'] ?? array();
		} elseif ( 'role' === $layer && is_string( $subject ) && wp_roles()->is_role( $subject ) ) {
			$navigation = $config['role_profiles'][ $subject ]['patch']['navigation'] ?? array();
		} elseif ( 'user' === $layer && is_int( $subject ) && 0 < $subject ) {
			$override   = $this->scst_repository->scst_get_user_override( $subject );
			$navigation = $override['patch']['navigation'] ?? array();
		} else {
			return false;
		}
		$rows = SCST_Schema::scst_get_path( $navigation, $group, array() );
		return is_array( $rows ) && array_key_exists( $id, $rows );
	}

	/**
	 * Renders one collapsible row with native move and editing controls.
	 *
	 * @since 1.0.0
	 * @param string $group Storage map path.
	 * @param string $id Stable row identity.
	 * @param array  $item Current effective row.
	 * @param array  $definition Trusted row definition.
	 * @param string $label Original human-readable label.
	 * @param array  $original Original registration, when present.
	 */
	private function scst_editor_row( $group, $id, $item, $definition, $label, $original = array() ) {
		$custom    = in_array( $group, array( 'custom_items', 'toolbar.custom' ), true );
		$protected = $original['protected'] ?? false;
		$parent    = 'inherit' === ( $item['parent'] ?? '' ) ? ( $original['parent'] ?? '' ) : ( $item['parent'] ?? '' );
		?>
		<li class="scst-navigation-row<?php echo '' !== $parent ? ' scst-navigation-child' : ''; ?>" draggable="<?php echo $protected || ( $this->scst_editor_context['readonly'] ?? false ) ? 'false' : 'true'; ?>" data-scst-persisted="<?php echo $this->scst_editor_is_persisted( $group, $id ) ? '1' : '0'; ?>" data-scst-node="<?php echo esc_attr( $original['node_id'] ?? $id ); ?>" data-scst-key="<?php echo esc_attr( $id ); ?>" data-scst-group="<?php echo esc_attr( $group ); ?>" data-scst-parent="<?php echo esc_attr( $parent ); ?>" data-scst-original-position="<?php echo esc_attr( $original['position'] ?? $item['position'] ); ?>" data-scst-original-parent="<?php echo esc_attr( $original['parent'] ?? $parent ); ?>" data-scst-source="<?php echo esc_attr( $original['slug'] ?? '' ); ?>">
			<details>
				<summary><span class="dashicons dashicons-menu" aria-hidden="true"></span> <span data-scst-row-label><?php echo esc_html( '' !== $label ? $label : __( 'Separator', 'studiocrest' ) ); ?></span>
				<?php
				if ( $protected ) {
					?>
					<span class="scst-navigation-protected"><?php esc_html_e( 'Protected', 'studiocrest' ); ?></span><?php } ?></summary>
				<fieldset <?php disabled( $protected || ( $this->scst_editor_context['readonly'] ?? false ) ); ?>>
					<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
					<div class="scst-navigation-actions">
						<button type="button" class="button" data-scst-move="up"><?php esc_html_e( 'Move up', 'studiocrest' ); ?></button>
						<button type="button" class="button" data-scst-move="down"><?php esc_html_e( 'Move down', 'studiocrest' ); ?></button>
						<?php
						if ( 'toolbar.nodes' !== $group ) {
							?>
							<button type="button" class="button" data-scst-duplicate><?php esc_html_e( 'Duplicate subtree', 'studiocrest' ); ?></button><?php } ?>
						<?php
						if ( $custom ) {
							?>
							<button type="button" class="button" data-scst-delete><?php esc_html_e( 'Delete', 'studiocrest' ); ?></button><?php } ?>
					</div>
					<?php
					foreach ( $definition['properties'] as $key => $field ) {
						$path    = $group . '.' . $id . '.' . $key;
						$current = $item[ $key ] ?? $field['default'];
						if ( 'registration' === $key ) {
							foreach ( $current as $part => $part_value ) {
								$this->scst_editor_hidden( $path . '.' . $part, $part_value );
							}
						} elseif ( in_array( $key, array( 'destination', 'original_parent' ), true ) ) {
							$this->scst_editor_hidden( $path, $current );
						} else {
							$this->scst_editor_field( $path, $field, $current );
						}
					}
					?>
				</fieldset>
			</details>
			<div class="scst-navigation-deleted" hidden><span><?php esc_html_e( 'Pending deletion. Save Changes to apply.', 'studiocrest' ); ?></span> <button type="button" class="button" data-scst-undo><?php esc_html_e( 'Undo', 'studiocrest' ); ?></button></div>
		</li>
		<?php
	}

	/**
	 * Creates a native nested input name from a module-relative field path.
	 *
	 * @since 1.0.0
	 * @param string $path Navigation-relative dotted path.
	 * @return string Common-form input name.
	 */
	private function scst_editor_name( $path ) {
		return $this->scst_editor_context['name_prefix'] . '[' . str_replace( '.', '][', $path ) . ']';
	}

	/**
	 * Emits a typed hidden scalar without exposing a serialization editor.
	 *
	 * @since 1.0.0
	 * @param string $path Navigation-relative field path.
	 * @param mixed  $value Scalar value.
	 */
	private function scst_editor_hidden( $path, $value ) {
		?>
		<input type="hidden" name="<?php echo esc_attr( $this->scst_editor_name( $path ) ); ?>" value="<?php echo esc_attr( $value ); ?>" data-scst-leaf="<?php echo esc_attr( substr( $path, strrpos( $path, '.' ) + 1 ) ); ?>">
		<?php
	}

	/**
	 * Renders an explicit inheritance choice and one native typed control.
	 *
	 * @since 1.0.0
	 * @param string $path Navigation-relative field path.
	 * @param array  $field Trusted native field definition.
	 * @param mixed  $value Effective display value.
	 */
	private function scst_editor_field( $path, $field, $value ) {
		$name      = $this->scst_editor_name( $path );
		$id        = 'scst-navigation-' . str_replace( '.', '-', $path );
		$global    = 'global' === $this->scst_editor_context['layer'];
		$absent    = new stdClass();
		$inherited = ! $global && 'object' !== $field['type'] && SCST_Schema::scst_get_path( $this->scst_editor_context['value'] ?? array(), $path, $absent ) === $absent;
		$locked    = ( $this->scst_editor_context['readonly'] ?? false ) || ( 'protected' === $field['permission'] && ! $this->scst_authorization->scst_can_manage( 'deny' ) );
		?>
		<div class="scst-navigation-field" data-scst-field="<?php echo esc_attr( $path ); ?>">
			<?php
			if ( 'object' === $field['type'] ) {
				?>
				<span class="scst-navigation-group-label"><?php echo esc_html( $field['label'] ); ?></span>
				<?php
			} else {
				?>
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label><?php } ?>
			<?php if ( ! $global && 'object' !== $field['type'] ) { ?>
			<select class="scst-navigation-inheritance" data-scst-inheritance aria-label="<?php echo esc_attr( $field['label'] ); ?>" <?php disabled( $locked ); ?>>
				<option value="inherit" <?php selected( $inherited ); ?>><?php esc_html_e( 'Inherit', 'studiocrest' ); ?></option>
				<option value="override" <?php selected( ! $inherited ); ?>><?php esc_html_e( 'Override', 'studiocrest' ); ?></option>
			</select>
			<input type="hidden" data-scst-inherit-marker name="<?php echo esc_attr( 'scst_inherit[global.navigation.' . $path . ']' ); ?>" value="1" <?php disabled( ! $inherited || $locked ); ?>>
			<?php } ?>
			<fieldset class="scst-navigation-value" <?php disabled( $inherited || $locked ); ?>>
				<legend class="screen-reader-text"><?php echo esc_html( $field['label'] ); ?></legend>
				<?php $this->scst_editor_control( $path, $field, $value, $name, $id ); ?>
			</fieldset>
			<?php
			if ( '' !== $field['help'] ) {
				?>
				<p class="description"><?php echo esc_html( $field['help'] ); ?></p><?php } ?>
		</div>
		<?php
	}

	/**
	 * Renders the fixed controls used by navigation's registered schema.
	 *
	 * @since 1.0.0
	 * @param string $path Navigation-relative path.
	 * @param array  $field Trusted field definition.
	 * @param mixed  $value Effective value.
	 * @param string $name Native input name.
	 * @param string $id Connected label identity.
	 */
	private function scst_editor_control( $path, $field, $value, $name, $id ) {
		$leaf = substr( $path, strrpos( $path, '.' ) + 1 );
		$type = $field['type'];
		if ( 'object' === $type ) {
			foreach ( $field['properties'] as $key => $child ) {
				if ( 'requires_local_users' === $key ) {
					$this->scst_editor_hidden( $path . '.' . $key, ( $value[ $key ] ?? false ) ? '1' : '0' );
					if ( $value[ $key ] ?? false ) {
						echo '<p class="description">' . esc_html__( 'This imported item is inactive. Select its local users and save to enable it.', 'studiocrest' ) . '</p>';
					}
				} else {
					$this->scst_editor_field( $path . '.' . $key, $child, $value[ $key ] ?? $child['default'] );
				}
			}
		} elseif ( 'icon' === $type ) {
			$this->scst_editor_icon( $path, $value, $id );
		} elseif ( in_array( $type, array( 'roles', 'users' ), true ) ) {
			$choices = array();
			if ( 'roles' === $type ) {
				foreach ( wp_roles()->roles as $key => $role ) {
					$choices[ $key ] = translate_user_role( $role['name'] );
				}
			} else {
				foreach ( get_users(
					array(
						'fields'  => array( 'ID', 'display_name' ),
						'orderby' => 'display_name',
					)
				) as $user ) {
					$choices[ $user->ID ] = $user->display_name;
				}
			}
			?>
			<input type="hidden" name="<?php echo esc_attr( 'scst_empty[global.navigation.' . $path . ']' ); ?>" value="1">
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>[]" multiple data-scst-type="<?php echo esc_attr( $type ); ?>" data-scst-leaf="<?php echo esc_attr( $leaf ); ?>">
			<?php
			foreach ( $choices as $key => $label ) {
				?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( in_array( $key, $value, true ) || in_array( (string) $key, $value, true ) ); ?>><?php echo esc_html( $label ); ?></option><?php } ?>
			</select>
			<p class="description"><?php esc_html_e( 'No selection includes all accounts. Roles match any selected role; users match any selected user; selecting both requires both.', 'studiocrest' ); ?></p>
			<?php
		} elseif ( 'boolean' === $type ) {
			?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0" data-scst-type="boolean">
			<input id="<?php echo esc_attr( $id ); ?>" type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" data-scst-type="boolean" data-scst-leaf="<?php echo esc_attr( $leaf ); ?>" <?php checked( $value ); ?>>
			<?php
		} elseif ( 'enum' === $type || 'parent' === $leaf || 'source' === $leaf ) {
			$options = $field['options'] ?? $this->scst_editor_choices( $path, $value );
			?>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" data-scst-leaf="<?php echo esc_attr( $leaf ); ?>">
			<?php
			foreach ( $options as $key => $label ) {
				?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, (string) $key ); ?>><?php echo esc_html( $label ); ?></option><?php } ?>
			</select>
			<?php
		} else {
			?>
			<input id="<?php echo esc_attr( $id ); ?>" type="<?php echo in_array( $type, array( 'integer', 'number' ), true ) ? 'number' : 'text'; ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" data-scst-type="<?php echo esc_attr( $type ); ?>" data-scst-leaf="<?php echo esc_attr( $leaf ); ?>" 
			<?php
			if ( in_array( $type, array( 'integer', 'number' ), true ) ) {
				?>
				min="<?php echo esc_attr( $field['min'] ); ?>" max="<?php echo esc_attr( $field['max'] ); ?>" step="<?php echo esc_attr( $field['step'] ); ?>"
				<?php
			} else {
				?>
				maxlength="<?php echo esc_attr( $field['max_length'] ?? 2048 ); ?>"<?php } ?>>
			<?php
		}
	}

	/**
	 * Builds actual registered and owned parent/source choices.
	 *
	 * @since 1.0.0
	 * @param string $path Navigation-relative path.
	 * @param string $value Existing selected identity.
	 * @return array Choices including an explicit unavailable reference.
	 */
	private function scst_editor_choices( $path, $value ) {
		$toolbar = str_starts_with( $path, 'toolbar.' );
		$source  = str_ends_with( $path, '.source' );
		$options = array( '' => $source ? __( 'Custom URL', 'studiocrest' ) : __( 'Top level', 'studiocrest' ) );
		if ( ! $source && ! str_starts_with( $path, 'custom_items.' ) && ! str_starts_with( $path, 'toolbar.custom.' ) ) {
			$options['inherit'] = __( 'Original parent', 'studiocrest' );
		}
		if ( $toolbar ) {
			foreach ( $this->scst_toolbar as $id => $node ) {
				$options[ $id ] = wp_strip_all_tags( $node->title );
			}
		} else {
			foreach ( $this->scst_inventory as $id => $row ) {
				if ( $source || ( '' === $row['parent'] && ! $row['separator'] ) ) {
					$options[ $id ] = $row['label'];
				}
			}
		}
		$custom = $toolbar ? ( $this->scst_editor_context['effective']['toolbar']['custom'] ?? array() ) : ( $this->scst_editor_context['effective']['custom_items'] ?? array() );
		foreach ( $custom as $id => $item ) {
			if ( ! $source && ( $toolbar || '' === $item['parent'] ) && 'separator' !== $item['kind'] ) {
				$options[ $id ] = $item['label'];
			}
		}
		if ( '' !== $value && ! isset( $options[ $value ] ) ) {
			$options[ $value ] = __( 'Unavailable item — retained', 'studiocrest' );
		}
		return $options;
	}

	/**
	 * Renders a Dashicon or local media picker with typed IconRef leaves.
	 *
	 * @since 1.0.0
	 * @param string $path Navigation-relative icon path.
	 * @param array  $value Existing core IconRef.
	 * @param string $id Label identity.
	 */
	private function scst_editor_icon( $path, $value, $id ) {
		$value = SCST_Schema::scst_merge( $this->scst_default_icon(), $value );
		?>
		<div class="scst-navigation-icon">
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $this->scst_editor_name( $path . '.type' ) ); ?>" data-scst-icon-type>
				<option value="dashicon" <?php selected( $value['type'], 'dashicon' ); ?>><?php esc_html_e( 'Dashicon', 'studiocrest' ); ?></option>
				<option value="media" <?php selected( $value['type'], 'media' ); ?>><?php esc_html_e( 'Local image', 'studiocrest' ); ?></option>
			</select>
			<label><?php esc_html_e( 'Dashicon name', 'studiocrest' ); ?><input type="text" name="<?php echo esc_attr( $this->scst_editor_name( $path . '.name' ) ); ?>" value="<?php echo esc_attr( $value['name'] ); ?>" placeholder="dashicons-admin-generic" data-scst-icon-name></label>
			<?php foreach ( $value['media'] as $key => $part ) { ?>
			<input type="hidden" name="<?php echo esc_attr( $this->scst_editor_name( $path . '.media.' . $key ) ); ?>" value="<?php echo esc_attr( $part ); ?>" data-scst-media="<?php echo esc_attr( $key ); ?>" data-scst-type="<?php echo 'id' === $key ? 'integer' : 'string'; ?>">
			<?php } ?>
			<button type="button" class="button" data-scst-media-choose><?php esc_html_e( 'Choose local image', 'studiocrest' ); ?></button>
			<button type="button" class="button" data-scst-media-clear><?php esc_html_e( 'Keep original icon', 'studiocrest' ); ?></button>
		</div>
		<?php
	}
}
