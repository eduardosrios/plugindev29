<?php
/**
 * Native typed controls for trusted product field definitions.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders typed values and sparse inheritance without serialized editors.
 *
 * @since 1.0.0
 */
trait SCST_Admin_Controls {
	/**
	 * Derives a complete initial value from trusted metadata.
	 *
	 * @since 1.0.0
	 * @param array $definition Trusted field definition.
	 * @return mixed Typed new-control default.
	 */
	private function scst_control_default( array $definition ) {
		if ( array_key_exists( 'default', $definition ) ) {
			return $definition['default'];
		}
		$type = $definition['type'];
		if ( 'object' === $type ) {
			$value = array();
			foreach ( $definition['properties'] ?? array() as $key => $child ) {
				$value[ $key ] = $this->scst_control_default( $child );
			}
			return $value;
		}
		if ( in_array( $type, array( 'list', 'map', 'roles', 'users' ), true ) ) {
			return array();
		}
		if ( 'media' === $type ) {
			return array(
				'id'   => 0,
				'url'  => '',
				'mime' => '',
				'file' => '',
			);
		}
		if ( 'source' === $type ) {
			return array( 'post_id' => 0 );
		}
		if ( 'icon' === $type ) {
			return array(
				'type'  => 'dashicon',
				'name'  => 'dashicons-admin-generic',
				'media' => array(
					'id'   => 0,
					'url'  => '',
					'mime' => '',
					'file' => '',
				),
			);
		}
		return 'boolean' === $type ? false : ( in_array( $type, array( 'integer', 'number', 'datetime' ), true ) ? 0 : '' );
	}

	/**
	 * Preserves every ancestor permission and scope restriction.
	 *
	 * @since 1.0.0
	 * @param array $ancestor Trusted ancestor metadata/context.
	 * @param array $child Trusted child metadata.
	 * @return array Child context with cumulative restrictions.
	 */
	private function scst_control_child( array $ancestor, array $child ) {
		$child['_scst_permissions'] = array_values( array_unique( array_merge( $ancestor['_scst_permissions'] ?? array(), array( $ancestor['permission'] ?? 'manage' ), $child['_scst_permissions'] ?? array() ) ) );
		foreach ( array( 'profile', 'user' ) as $flag ) {
			$child[ $flag ] = false !== ( $ancestor[ $flag ] ?? true ) && false !== ( $child[ $flag ] ?? true );
		}
		foreach ( array( '_scst_layer', '_scst_no_inherit', '_scst_in_collection' ) as $key ) {
			if ( array_key_exists( $key, $ancestor ) ) {
				$child[ $key ] = $ancestor[ $key ];
			}
		}
		return $child;
	}

	/**
	 * Applies cumulative authority before emitting any value or fallback.
	 *
	 * @since 1.0.0
	 * @param array $definition Trusted metadata/context.
	 * @return bool Whether this control can be shown in this layer.
	 */
	private function scst_control_allowed( array $definition ) {
		$permissions = array_merge( $definition['_scst_permissions'] ?? array(), array( $definition['permission'] ?? 'manage' ) );
		foreach ( array_unique( $permissions ) as $permission ) {
			if ( ! $this->scst_authorization->scst_can_manage( $permission ) ) {
				return false;
			}
		}
		$type = $definition['type'];
		if ( ( 'css' === $type && ! scst_can_manage( 'css' ) ) || ( 'javascript' === $type && ! scst_can_manage( 'unfiltered' ) ) ) {
			return false;
		}
		$layer = $definition['_scst_layer'] ?? 'global';
		return 'global' === $layer || false !== ( $definition[ 'role' === $layer ? 'profile' : 'user' ] ?? true );
	}

	/**
	 * Produces a unique ID that remains unique after nested template cloning.
	 *
	 * @since 1.0.0
	 * @param string $path Rendered native value path.
	 * @return string DOM identity with every enclosing template token.
	 */
	private function scst_control_id( $path ) {
		++$this->scst_control_counter;
		preg_match_all( '/__SCST_ROW_[a-f0-9]+__/', $path, $tokens );
		return 'scst-field-' . $this->scst_control_counter . '-' . substr( hash( 'sha256', $path ), 0, 10 ) . ( $tokens[0] ? '-' . implode( '-', $tokens[0] ) : '' );
	}

	/**
	 * Renders one trusted field; standalone callers default to global editing.
	 *
	 * @since 1.0.0
	 * @param array  $definition Trusted field metadata.
	 * @param mixed  $value Current raw layer value or effective fallback.
	 * @param string $name Native form name.
	 * @param string $path Exact rendered native leaf/compound path.
	 */
	public function scst_render_control( array $definition, $value, $name, $path ) {
		if ( ! $this->scst_control_allowed( $definition ) || 'none' === ( $definition['control'] ?? '' ) ) {
			return;
		}
		$type = $definition['type'];
		if ( 'string' === $type && ( str_ends_with( $path, '.id' ) || 0 === ( $definition['max_length'] ?? null ) ) ) {
			$identity = str_ends_with( $path, '.id' );
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $identity && '' === $value ? wp_generate_uuid4() : $value ) . '" data-scst-path="' . esc_attr( $path ) . '" data-scst-native-type="string"' . ( $identity ? ' data-scst-uuid' : '' ) . '>';
			return;
		}
		$id              = $this->scst_control_id( $path );
		$label           = $definition['label'] ?? __( 'Value', 'studiocrest' );
		$help            = $definition['help'] ?? '';
		$layer           = $definition['_scst_layer'] ?? 'global';
		$leaf            = 'object' !== $type;
		$inheritable     = $leaf && 'global' !== $layer && empty( $definition['_scst_no_inherit'] );
		$inherited       = $inheritable && false === ( $definition['_scst_present'] ?? true );
		$container_label = in_array( $type, array( 'object', 'icon', 'media', 'list', 'map' ), true ) || 'radio' === ( $definition['control'] ?? '' );
		echo '<div class="scst-field scst-field-' . esc_attr( $type ) . ( $inherited ? ' scst-is-inherited' : '' ) . '" data-scst-value-path="' . esc_attr( $path ) . '" data-scst-type="' . esc_attr( $type ) . '">';
		echo '<div class="scst-field-label">';
		if ( $container_label ) {
			echo '<span class="scst-control-label" id="' . esc_attr( $id . '-label' ) . '">' . esc_html( $label ) . '</span>';
		} else {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		}
		if ( '' !== $help ) {
			echo '<p id="' . esc_attr( $id . '-help' ) . '" class="description">' . esc_html( $help ) . '</p>';
		}
		if ( $inheritable ) {
			echo '<label class="scst-inherit"><input type="checkbox" name="scst_inherit[' . esc_attr( $path ) . ']" value="1" data-scst-inherit-for="' . esc_attr( $path ) . '"' . checked( $inherited, true, false ) . '> ' . esc_html__( 'Inherit', 'studiocrest' ) . '</label>';
		}
		echo '</div>';
		if ( $inheritable ) {
			echo '<fieldset class="scst-field-control scst-leaf-values" data-scst-fallback="' . esc_attr( wp_json_encode( $definition['_scst_effective'] ?? $this->scst_control_default( $definition ) ) ) . '"' . ( $inherited ? ' disabled' : '' ) . '><legend class="screen-reader-text">' . esc_html( $label ) . '</legend>';
		} else {
			echo '<div class="scst-field-control">';
		}
		if ( 'object' === $type || 'icon' === $type ) {
			$this->scst_render_object( $definition, is_array( $value ) ? $value : array(), $name, $path, $id );
		} elseif ( in_array( $type, array( 'list', 'map' ), true ) ) {
			$this->scst_render_repeater( $definition, is_array( $value ) ? $value : array(), $name, $path, $id );
		} elseif ( in_array( $type, array( 'roles', 'users' ), true ) ) {
			$this->scst_render_accounts( $type, is_array( $value ) ? $value : array(), $name, $path, $id );
		} elseif ( 'boolean' === $type ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0" data-scst-false-for="' . esc_attr( $path ) . '"><label class="scst-switch"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" data-scst-path="' . esc_attr( $path ) . '" data-scst-native-type="boolean"' . checked( in_array( $value, array( true, 1, '1' ), true ), true, false ) . '><span>' . esc_html__( 'On', 'studiocrest' ) . '</span><span class="scst-switch-off">' . esc_html__( 'Off', 'studiocrest' ) . '</span></label>';
		} elseif ( 'enum' === $type ) {
			$this->scst_render_enum( $definition, $value, $name, $path, $id );
		} elseif ( ! empty( $definition['_scst_account'] ) ) {
			$this->scst_render_account( $value, $name, $path, $id );
		} elseif ( 'source' === $type ) {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '[post_id]" data-scst-path="' . esc_attr( $path . '.post_id' ) . '" data-scst-native-type="integer"><option value="0">' . esc_html__( 'Choose a published page', 'studiocrest' ) . '</option>';
			foreach ( get_posts(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'numberposts'  => -1,
					'orderby'      => 'title',
					'order'        => 'ASC',
					'has_password' => false,
				)
			) as $source ) {
				echo '<option value="' . esc_attr( $source->ID ) . '"' . selected( $value['post_id'] ?? 0, $source->ID, false ) . '>' . esc_html( $source->post_title ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'media' === $type ) {
			$this->scst_render_media( is_array( $value ) ? $value : array(), $name, $path, $id, $definition );
		} elseif ( 'html' === $type && 'rich_text' === ( $definition['control'] ?? '' ) && empty( $definition['_scst_in_collection'] ) ) {
			$editor_filter = static function ( $html ) use ( $path ) {
				return preg_replace( '/<textarea\b/', '<textarea data-scst-path="' . esc_attr( $path ) . '" data-scst-native-type="html"', $html, 1 );
			};
			add_filter( 'the_editor', $editor_filter, 20 );
			try {
				wp_editor(
					is_string( $value ) ? $value : '',
					$id,
					array(
						'wpautop'       => false,
						'textarea_name' => $name,
						'media_buttons' => false,
						'textarea_rows' => 8,
						'teeny'         => true,
					)
				);
			} finally {
				remove_filter( 'the_editor', $editor_filter, 20 );
			}
		} elseif ( in_array( $type, array( 'text', 'html', 'css', 'javascript' ), true ) ) {
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-scst-path="' . esc_attr( $path ) . '" data-scst-native-type="' . esc_attr( $type ) . '" rows="' . esc_attr( in_array( $type, array( 'css', 'javascript' ), true ) ? 10 : 4 ) . '" class="' . esc_attr( 'code' === ( $definition['control'] ?? '' ) || in_array( $type, array( 'css', 'javascript' ), true ) ? 'code' : '' ) . '"' . ( '' !== $help ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '' ) . '>' . esc_textarea( is_string( $value ) ? $value : '' ) . '</textarea>';
		} else {
			$this->scst_render_scalar( $definition, $value, $name, $path, $id );
		}
		echo $inheritable ? '</fieldset>' : '</div>';
		echo '</div>';
	}

	/**
	 * Renders a declared enum with real native radio/select choices.
	 *
	 * @since 1.0.0
	 * @param array  $definition Trusted enum metadata.
	 * @param mixed  $value Current enum key.
	 * @param string $name Native input name.
	 * @param string $path Exact leaf path.
	 * @param string $id Unique control ID.
	 */
	private function scst_render_enum( array $definition, $value, $name, $path, $id ) {
		$radio = 'radio' === ( $definition['control'] ?? '' );
		if ( $radio ) {
			echo '<fieldset id="' . esc_attr( $id ) . '" class="scst-radio-options"><legend class="screen-reader-text">' . esc_html( $definition['label'] ?? __( 'Choose an option', 'studiocrest' ) ) . '</legend>';
		} else {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-scst-path="' . esc_attr( $path ) . '" data-scst-native-type="enum">';
		}
		$index = 0;
		foreach ( $definition['options'] ?? array() as $key => $option ) {
			if ( $radio ) {
				echo '<label for="' . esc_attr( $id . '-' . $index ) . '"><input type="radio" id="' . esc_attr( $id . '-' . $index ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $key ) . '" data-scst-path="' . esc_attr( $path ) . '" data-scst-native-type="enum"' . checked( (string) $value, (string) $key, false ) . '> ' . esc_html( $option ) . '</label>';
			} else {
				echo '<option value="' . esc_attr( $key ) . '"' . selected( $value, $key, false ) . '>' . esc_html( $option ) . '</option>';
			}
			++$index;
		}
		echo $radio ? '</fieldset>' : '</select>';
	}

	/**
	 * Renders role/account audiences as native multiple selections.
	 *
	 * @since 1.0.0
	 * @param string $type Roles or users.
	 * @param array  $values Current selected IDs/slugs.
	 * @param string $name Native collection name.
	 * @param string $path Exact collection leaf.
	 * @param string $id Unique selection ID.
	 */
	private function scst_render_accounts( $type, array $values, $name, $path, $id ) {
		echo '<input type="hidden" name="scst_empty[' . esc_attr( $path ) . ']" value="1" data-scst-empty-for="' . esc_attr( $path ) . '"><select multiple id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '[]" data-scst-path="' . esc_attr( $path ) . '" data-scst-native-type="' . esc_attr( $type ) . '">';
		$choices = 'roles' === $type ? wp_roles()->roles : get_users(
			array(
				'fields' => array( 'ID', 'display_name' ),
				'number' => -1,
			)
		);
		foreach ( $choices as $key => $choice ) {
			$choice_id    = 'roles' === $type ? $key : (int) $choice->ID;
			$choice_label = 'roles' === $type ? translate_user_role( $choice['name'] ) : $choice->display_name;
			echo '<option value="' . esc_attr( $choice_id ) . '"' . selected( in_array( $choice_id, $values, true ), true, false ) . '>' . esc_html( $choice_label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Offers actual accounts for a scalar redirect target.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Selected integer account ID.
	 * @param string $name Native field name.
	 * @param string $path Exact target leaf.
	 * @param string $id Unique connected selection ID.
	 */
	private function scst_render_account( $value, $name, $path, $id ) {
		echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-scst-path="' . esc_attr( $path ) . '" data-scst-native-type="integer"><option value="0">' . esc_html__( 'Choose an account', 'studiocrest' ) . '</option>';
		foreach ( get_users(
			array(
				'fields' => array( 'ID', 'display_name' ),
				'number' => -1,
			)
		) as $account ) {
			echo '<option value="' . esc_attr( $account->ID ) . '"' . selected( (int) $value, (int) $account->ID, false ) . '>' . esc_html( $account->display_name ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Renders the exact reusable MediaRef shape and native media controls.
	 *
	 * @since 1.0.0
	 * @param array  $value Current local MediaRef.
	 * @param string $name Native object name.
	 * @param string $path Exact reference path.
	 * @param string $id Unique group identity.
	 * @param array  $definition Trusted allowed-media metadata.
	 */
	private function scst_render_media( array $value, $name, $path, $id, array $definition ) {
		echo '<fieldset class="scst-media" id="' . esc_attr( $id ) . '" data-scst-media-types="' . esc_attr( wp_json_encode( $definition['mime_types'] ?? $definition['media_types'] ?? array( 'image' ) ) ) . '"><legend class="screen-reader-text">' . esc_html( $definition['label'] ?? __( 'Media', 'studiocrest' ) ) . '</legend>';
		foreach ( array(
			'id'   => 0,
			'url'  => '',
			'mime' => '',
			'file' => '',
		) as $key => $fallback ) {
			echo '<input type="hidden" data-scst-media-key="' . esc_attr( $key ) . '" data-scst-path="' . esc_attr( $path . '.' . $key ) . '" data-scst-native-type="' . esc_attr( 'id' === $key ? 'integer' : 'string' ) . '" name="' . esc_attr( $name . '[' . $key . ']' ) . '" value="' . esc_attr( $value[ $key ] ?? $fallback ) . '">';
		}
		if ( '' !== ( $value['url'] ?? '' ) && str_starts_with( $value['mime'] ?? '', 'image/' ) ) {
			echo '<img src="' . esc_url( $value['url'] ) . '" alt="" class="scst-media-preview">';
		}
		echo '<button type="button" class="button" data-scst-media="pick">' . esc_html__( 'Choose media', 'studiocrest' ) . '</button> <button type="button" class="button-link" data-scst-media="clear">' . esc_html__( 'Remove', 'studiocrest' ) . '</button></fieldset>';
	}

	/**
	 * Renders ordinary strings/numbers without changing stored unit semantics.
	 *
	 * @since 1.0.0
	 * @param array  $definition Trusted scalar metadata.
	 * @param mixed  $value Current typed value.
	 * @param string $name Native field name.
	 * @param string $path Exact leaf path.
	 * @param string $id Unique connected input ID.
	 */
	private function scst_render_scalar( array $definition, $value, $name, $path, $id ) {
		$type  = $definition['type'];
		$scale = isset( $definition['display_scale'] ) && 0 < $definition['display_scale'] ? $definition['display_scale'] : 1;
		if ( 1 !== $scale && is_numeric( $value ) ) {
			$value /= $scale;
		}
		if ( 'datetime' === $type && is_int( $value ) ) {
			$value = 0 < $value ? wp_date( 'Y-m-d\TH:i', $value, wp_timezone() ) : '';
		}
		$input_type = in_array( $type, array( 'integer', 'number' ), true ) ? 'number' : ( 'datetime' === $type ? 'datetime-local' : ( in_array( $type, array( 'email', 'url', 'time' ), true ) ? $type : 'text' ) );
		echo '<input type="' . esc_attr( $input_type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( is_scalar( $value ) ? $value : '' ) . '" data-scst-path="' . esc_attr( $path ) . '" data-scst-native-type="' . esc_attr( $type ) . '" data-scst-scale="' . esc_attr( $scale ) . '"';
		foreach ( array( 'min', 'max', 'step', 'max_length' ) as $attribute ) {
			if ( isset( $definition[ $attribute ] ) ) {
				$display = $definition[ $attribute ];
				if ( in_array( $attribute, array( 'min', 'max', 'step' ), true ) && 1 !== $scale ) {
					$display /= $scale;
				}
				if ( 'step' === $attribute && isset( $definition['display_step'] ) ) {
					$display = $definition['display_step'];
				}
				echo ' ' . esc_attr( 'max_length' === $attribute ? 'maxlength' : $attribute ) . '="' . esc_attr( $display ) . '"';
			}
		}
		if ( isset( $definition['display_step'] ) && ! isset( $definition['step'] ) ) {
			echo ' step="' . esc_attr( $definition['display_step'] ) . '"';
		}
		echo ( ! empty( $definition['help'] ) ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '' ) . '>';
		if ( isset( $definition['unit'] ) ) {
			echo ' <span class="scst-unit">' . esc_html( $definition['unit'] ) . '</span>';
		}
	}

	/**
	 * Renders base and active-only conditional object properties.
	 *
	 * @since 1.0.0
	 * @param array  $definition Trusted object metadata/context.
	 * @param array  $value Raw current object or effective fallback.
	 * @param string $name Native object name.
	 * @param string $path Exact compound path.
	 * @param string $id Unique fieldset identity.
	 */
	private function scst_render_object( array $definition, array $value, $name, $path, $id ) {
		$properties = $definition['properties'] ?? array();
		$icon       = 'icon' === $definition['type'];
		if ( $icon ) {
			$icons                          = array_combine( SCST_Schema::scst_get_dashicons(), SCST_Schema::scst_get_dashicons() );
			$properties                     = array(
				'type'  => array(
					'type'    => 'enum',
					'label'   => __( 'Icon source', 'studiocrest' ),
					'default' => 'dashicon',
					'options' => array(
						'dashicon' => __( 'WordPress icon', 'studiocrest' ),
						'media'    => __( 'Image', 'studiocrest' ),
					),
				),
				'name'  => array(
					'type'    => 'enum',
					'label'   => __( 'WordPress icon', 'studiocrest' ),
					'default' => 'dashicons-admin-generic',
					'options' => $icons,
				),
				'media' => array(
					'type'  => 'media',
					'label' => __( 'Icon image', 'studiocrest' ),
				),
			);
			$definition['_scst_no_inherit'] = true;
		}
		$conditional = array();
		foreach ( $definition['variants'] ?? array() as $children ) {
			foreach ( $children as $key => $child ) {
				if ( ( $definition['discriminator'] ?? '' ) !== $key ) {
					$conditional[ $key ] = true;
				}
			}
		}
		$raw      = false === ( $definition['_scst_present'] ?? true ) ? array() : $value;
		$fallback = $definition['_scst_effective'] ?? $this->scst_control_default( $definition );
		echo '<fieldset class="scst-compound" id="' . esc_attr( $id ) . '" data-scst-object-path="' . esc_attr( $path ) . '" data-scst-discriminator="' . esc_attr( $definition['discriminator'] ?? '' ) . '"' . ( $icon ? ' data-scst-icon' : '' ) . '><legend class="screen-reader-text">' . esc_html( $definition['label'] ?? __( 'Settings group', 'studiocrest' ) ) . '</legend>';
		foreach ( $properties as $key => $child ) {
			if ( isset( $conditional[ $key ] ) ) {
				continue;
			}
			$child                    = $this->scst_control_child( $definition, $child );
			$child['_scst_present']   = array_key_exists( $key, $raw );
			$child['_scst_effective'] = is_array( $fallback ) && array_key_exists( $key, $fallback ) ? $fallback[ $key ] : $this->scst_control_default( $child );
			$this->scst_render_control( $child, $child['_scst_present'] ? $raw[ $key ] : $child['_scst_effective'], $name . '[' . $key . ']', $path . '.' . $key );
		}
		foreach ( $definition['variants'] ?? array() as $variant => $children ) {
			$discriminator = $definition['discriminator'];
			$active        = ( $raw[ $discriminator ] ?? ( $fallback[ $discriminator ] ?? '' ) ) === $variant;
			echo '<fieldset class="scst-variant" data-scst-variant="' . esc_attr( $variant ) . '"' . ( ! $active ? ' hidden disabled' : '' ) . '><legend class="screen-reader-text">' . esc_html( $variant ) . '</legend>';
			foreach ( array_merge( array_intersect_key( $properties, $conditional ), $children ) as $key => $child ) {
				if ( $key === $discriminator ) {
					continue;
				}
				$child                    = $this->scst_control_child( $definition, $child );
				$child['_scst_present']   = $active && array_key_exists( $key, $raw );
				$child['_scst_effective'] = $active && is_array( $fallback ) && array_key_exists( $key, $fallback ) ? $fallback[ $key ] : $this->scst_control_default( $child );
				if ( 'target_kind' === $discriminator && 'user' === $variant && 'target' === $key && str_starts_with( $path, 'redirects.' ) ) {
					$child['_scst_account'] = true;
				}
				$this->scst_render_control( $child, $child['_scst_present'] ? $raw[ $key ] : $child['_scst_effective'], $name . '[' . $key . ']', $path . '.' . $key );
			}
			echo '</fieldset>';
		}
		echo '</fieldset>';
	}

	/**
	 * Renders native collections with safe row identities and inert templates.
	 *
	 * @since 1.0.0
	 * @param array  $definition Trusted collection metadata/context.
	 * @param array  $values Current layer collection or inherited fallback.
	 * @param string $name Native collection name.
	 * @param string $path Exact collection path.
	 * @param string $id Unique connected group ID.
	 */
	private function scst_render_repeater( array $definition, array $values, $name, $path, $id ) {
		$map                          = 'map' === $definition['type'];
		$child                        = $this->scst_control_child( $definition, $map ? $definition['values'] : $definition['items'] );
		$child['_scst_no_inherit']    = true;
		$child['_scst_in_collection'] = true;
		$child['_scst_present']       = true;
		$token                        = '__SCST_ROW_' . substr( hash( 'sha256', $path ), 0, 10 ) . '__';
		$layer                        = $definition['_scst_layer'] ?? 'global';
		echo '<fieldset class="scst-repeater" id="' . esc_attr( $id ) . '" data-scst-repeater="' . esc_attr( $definition['type'] ) . '" data-scst-collection-path="' . esc_attr( $path ) . '" data-scst-token="' . esc_attr( $token ) . '" data-scst-layer="' . esc_attr( $layer ) . '"><legend class="screen-reader-text">' . esc_html( $definition['label'] ?? __( 'Items', 'studiocrest' ) ) . '</legend><input type="hidden" name="scst_empty[' . esc_attr( $path ) . ']" value="1" data-scst-empty-for="' . esc_attr( $path ) . '">';
		if ( $map && 'global' !== $layer ) {
			echo '<p class="description">' . esc_html__( 'Entries override matching inherited names. Removing an override restores its inherited value after saving. An explicit empty override clears the map.', 'studiocrest' ) . '</p>';
		}
		echo '<div class="scst-repeater-rows">';
		foreach ( $values as $key => $value ) {
			$row_key = $map ? 'r' . ( ++$this->scst_control_counter ) : (string) $key;
			$this->scst_repeater_row( $child, $value, $name, $path, $row_key, $map, $map ? (string) $key : '' );
		}
		echo '</div><template class="scst-repeater-template">';
		$this->scst_repeater_row( $child, $this->scst_control_default( $child ), $name, $path, $token, $map, '' );
		echo '</template><button type="button" class="button" data-scst-add>' . esc_html__( 'Add item', 'studiocrest' ) . '</button></fieldset>';
	}

	/**
	 * Renders a movable row with a separate literal map-key marker.
	 *
	 * @since 1.0.0
	 * @param array  $definition Trusted item metadata/context.
	 * @param mixed  $value Current typed item.
	 * @param string $name Native collection name.
	 * @param string $path Exact collection path.
	 * @param string $key Safe existing index or generated row key.
	 * @param bool   $map Whether keys are customer-edited map names.
	 * @param string $literal_key Actual map name, without path interpretation.
	 */
	private function scst_repeater_row( array $definition, $value, $name, $path, $key, $map, $literal_key ) {
		$remove_label = $map && 'global' !== ( $definition['_scst_layer'] ?? 'global' ) ? __( 'Remove override', 'studiocrest' ) : __( 'Remove item', 'studiocrest' );
		echo '<div class="scst-repeater-row" data-scst-row-key="' . esc_attr( $key ) . '"><div class="scst-row-actions"><button type="button" class="button-link" data-scst-move="up">' . esc_html__( 'Move up', 'studiocrest' ) . '</button> <button type="button" class="button-link" data-scst-move="down">' . esc_html__( 'Move down', 'studiocrest' ) . '</button> <button type="button" class="button-link-delete" data-scst-remove>' . esc_html( $remove_label ) . '</button></div>';
		if ( $map ) {
			$key_id = $this->scst_control_id( $path . '.' . $key . '.key' );
			echo '<label class="scst-map-name" for="' . esc_attr( $key_id ) . '">' . esc_html__( 'Name', 'studiocrest' ) . '</label><input id="' . esc_attr( $key_id ) . '" type="text" name="scst_map_keys[' . esc_attr( $path ) . '][' . esc_attr( $key ) . ']" value="' . esc_attr( $literal_key ) . '" data-scst-map-key="' . esc_attr( $path ) . '" required>';
		}
		$this->scst_render_control( $definition, $value, $name . '[' . $key . ']', $path . '.' . $key );
		echo '</div>';
	}
}
