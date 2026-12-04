<?php
/**
 * Typed login field definitions and cross-field validation.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;
/**
 * Registers complete login controls in the common renderer.
 *
 * @since 1.0.0
 */
trait SCST_Login_Fields {
	/**
	 * Builds a complete scalar field definition.
	 *
	 * @since 1.0.0
	 * @param string $type Registered field type.
	 * @param mixed  $default_value Typed default.
	 * @param string $label Translated customer label.
	 * @param string $category Login category identifier.
	 * @param array  $extra Optional metadata overrides. Default empty.
	 * @return array Complete field definition.
	 */
	private function scst_field( $type, $default_value, $label, $category, $extra = array() ) {
		$controls = array(
			'boolean' => 'checkbox',
			'integer' => 'number',
			'color'   => 'color',
			'enum'    => 'select',
			'media'   => 'media',
			'text'    => 'textarea',
		);
		return array_merge(
			array(
				'type'          => $type,
				'default'       => $default_value,
				'label'         => $label,
				'help'          => '',
				'page'          => 'login',
				'category'      => $category,
				'control'       => isset( $controls[ $type ] ) ? $controls[ $type ] : 'text',
				'permission'    => 'manage',
				'profile'       => false,
				'user'          => false,
				'import_policy' => 'portable',
			),
			$extra
		);
	}
	/**
	 * Builds a bounded integer field.
	 *
	 * @since 1.0.0
	 * @param int    $default_value Default value.
	 * @param string $label Translated label.
	 * @param int    $min Minimum value.
	 * @param int    $max Maximum value.
	 * @param string $category Optional category. Default form.
	 * @param string $unit Optional display unit. Default px.
	 * @return array Integer definition.
	 */
	private function scst_number( $default_value, $label, $min, $max, $category = 'form', $unit = 'px' ) {
		return $this->scst_field(
			'integer',
			$default_value,
			$label,
			$category,
			array(
				'min'  => $min,
				'max'  => $max,
				'step' => 1,
				'unit' => $unit,
			)
		);
	}
	/**
	 * Builds an object and derives its actual typed defaults.
	 *
	 * @since 1.0.0
	 * @param string $label Translated group label.
	 * @param string $category Category identifier.
	 * @param array  $properties Child definitions.
	 * @param string $permission Optional authority. Default manage.
	 * @return array Object definition.
	 */
	private function scst_group( $label, $category, $properties, $permission = 'manage' ) {
		$defaults = array();
		foreach ( $properties as $key => $field ) {
			$defaults[ $key ] = $field['default'];
		}
		return $this->scst_field(
			'object',
			$defaults,
			$label,
			$category,
			array(
				'control'    => 'group',
				'permission' => $permission,
				'properties' => $properties,
			)
		);
	}
	/**
	 * Adds exclusively owned global login fields and redirect lists.
	 *
	 * @since 1.0.0
	 * @param array $definitions Existing module field map.
	 * @return array Extended field map.
	 */
	public function scst_register_fields( $definitions ) {
		$media      = array(
			'id'   => 0,
			'url'  => '',
			'mime' => '',
			'file' => '',
		);
		$brand      = array(
			'enabled' => $this->scst_field( 'boolean', false, __( 'Customize login logo', 'studiocrest' ), 'brand' ),
			'kind'    => $this->scst_field(
				'enum',
				'image',
				__( 'Logo type', 'studiocrest' ),
				'brand',
				array(
					'options' => array(
						'image' => __( 'Image', 'studiocrest' ),
						'text'  => __( 'Text', 'studiocrest' ),
					),
				)
			),
			'image'   => $this->scst_field( 'media', $media, __( 'Logo image', 'studiocrest' ), 'brand', array( 'import_policy' => 'reference' ) ),
			'retina'  => $this->scst_field( 'media', $media, __( 'High-density logo', 'studiocrest' ), 'brand', array( 'import_policy' => 'reference' ) ),
			'text'    => $this->scst_field( 'string', '', __( 'Logo text', 'studiocrest' ), 'brand', array( 'max_length' => 150 ) ),
			'alt'     => $this->scst_field( 'string', '', __( 'Logo alternative text', 'studiocrest' ), 'brand', array( 'max_length' => 200 ) ),
			'link'    => $this->scst_field( 'url', '', __( 'Logo link', 'studiocrest' ), 'brand' ),
			'width'   => $this->scst_number( 200, __( 'Logo width', 'studiocrest' ), 20, 600, 'brand' ),
			'height'  => $this->scst_number( 80, __( 'Logo height', 'studiocrest' ), 20, 300, 'brand' ),
		);
		$appearance = array(
			'enabled'             => $this->scst_field( 'boolean', false, __( 'Customize login appearance', 'studiocrest' ), 'appearance' ),
			'template'            => $this->scst_field(
				'enum',
				'standard',
				__( 'Starting template', 'studiocrest' ),
				'appearance',
				array(
					'options' => array(
						'standard' => __( 'Standard', 'studiocrest' ),
						'compact'  => __( 'Compact', 'studiocrest' ),
					),
					'help'    => __( 'Apply template replaces login appearance only. Selection alone does not apply it.', 'studiocrest' ),
				)
			),
			'layout'              => $this->scst_field(
				'enum',
				'centered',
				__( 'Layout', 'studiocrest' ),
				'appearance',
				array(
					'options' => array(
						'centered' => __( 'Centered', 'studiocrest' ),
						'split'    => __( 'Split', 'studiocrest' ),
					),
				)
			),
			'position'            => $this->scst_field(
				'enum',
				'center',
				__( 'Form position', 'studiocrest' ),
				'form',
				array(
					'options' => array(
						'left'   => __( 'Left', 'studiocrest' ),
						'center' => __( 'Center', 'studiocrest' ),
						'right'  => __( 'Right', 'studiocrest' ),
					),
				)
			),
			'font'                => $this->scst_field(
				'enum',
				'system',
				__( 'Font', 'studiocrest' ),
				'appearance',
				array(
					'options' => array(
						'system' => __( 'System font', 'studiocrest' ),
						'inter'  => __( 'Inter', 'studiocrest' ),
					),
				)
			),
			'font_size'           => $this->scst_number( 16, __( 'Text size', 'studiocrest' ), 12, 24 ),
			'form_width'          => $this->scst_number( 360, __( 'Form width', 'studiocrest' ), 280, 640 ),
			'form_padding'        => $this->scst_number( 28, __( 'Form padding', 'studiocrest' ), 12, 64 ),
			'field_spacing'       => $this->scst_number( 18, __( 'Field spacing', 'studiocrest' ), 8, 40 ),
			'border_width'        => $this->scst_number( 1, __( 'Form border width', 'studiocrest' ), 0, 8 ),
			'radius'              => $this->scst_number( 4, __( 'Corner radius', 'studiocrest' ), 0, 4 ),
			'shadow'              => $this->scst_field( 'boolean', true, __( 'Form shadow', 'studiocrest' ), 'form' ),
			'background_mode'     => $this->scst_field(
				'enum',
				'color',
				__( 'Background mode', 'studiocrest' ),
				'background',
				array(
					'options' => array(
						'color'     => __( 'Color', 'studiocrest' ),
						'single'    => __( 'Single image', 'studiocrest' ),
						'slideshow' => __( 'Slideshow', 'studiocrest' ),
						'random'    => __( 'Random image', 'studiocrest' ),
					),
				)
			),
			'background_size'     => $this->scst_field(
				'enum',
				'cover',
				__( 'Image size', 'studiocrest' ),
				'background',
				array(
					'options' => array(
						'cover'   => __( 'Cover', 'studiocrest' ),
						'contain' => __( 'Contain', 'studiocrest' ),
						'auto'    => __( 'Original size', 'studiocrest' ),
					),
				)
			),
			'background_position' => $this->scst_field(
				'enum',
				'center center',
				__( 'Image position', 'studiocrest' ),
				'background',
				array(
					'options' => array(
						'center center' => __( 'Center', 'studiocrest' ),
						'left center'   => __( 'Left', 'studiocrest' ),
						'right center'  => __( 'Right', 'studiocrest' ),
						'center top'    => __( 'Top', 'studiocrest' ),
						'center bottom' => __( 'Bottom', 'studiocrest' ),
					),
				)
			),
			'background_crop'     => $this->scst_field( 'boolean', true, __( 'Crop image to fill', 'studiocrest' ), 'background', array( 'help' => __( 'Cropping fills the background. Turn off to use the selected image size.', 'studiocrest' ) ) ),
			'images'              => $this->scst_field(
				'list',
				array(),
				__( 'Background images', 'studiocrest' ),
				'background',
				array(
					'control'   => 'repeater',
					'items'     => $this->scst_field( 'media', $media, __( 'Image', 'studiocrest' ), 'background', array( 'import_policy' => 'reference' ) ),
					'max_items' => 20,
				)
			),
			'interval'            => $this->scst_number( 8, __( 'Slideshow interval', 'studiocrest' ), 5, 120, 'background', __( 'seconds', 'studiocrest' ) ),
			'overlay_opacity'     => $this->scst_number( 15, __( 'Overlay opacity', 'studiocrest' ), 0, 90, 'background', '%' ),
		);
		$colors     = array(
			'background'         => array( '#eef2f8', __( 'Background color', 'studiocrest' ) ),
			'overlay'            => array( '#1047dc', __( 'Overlay color', 'studiocrest' ) ),
			'form'               => array( '#ffffff', __( 'Form background', 'studiocrest' ) ),
			'text'               => array( '#17233b', __( 'Text color', 'studiocrest' ) ),
			'border'             => array( '#c5cfe0', __( 'Form border', 'studiocrest' ) ),
			'input_background'   => array( '#ffffff', __( 'Input background', 'studiocrest' ) ),
			'input_text'         => array( '#17233b', __( 'Input text', 'studiocrest' ) ),
			'input_border'       => array( '#75839b', __( 'Input border', 'studiocrest' ) ),
			'input_hover'        => array( '#1047dc', __( 'Input hover border', 'studiocrest' ) ),
			'focus'              => array( '#1047dc', __( 'Focus color', 'studiocrest' ) ),
			'button'             => array( '#1047dc', __( 'Button background', 'studiocrest' ) ),
			'button_text'        => array( '#ffffff', __( 'Button text', 'studiocrest' ) ),
			'button_border'      => array( '#1047dc', __( 'Button border', 'studiocrest' ) ),
			'button_hover'       => array( '#0b35a8', __( 'Button hover background', 'studiocrest' ) ),
			'button_hover_text'  => array( '#ffffff', __( 'Button hover text', 'studiocrest' ) ),
			'button_active'      => array( '#082778', __( 'Button active background', 'studiocrest' ) ),
			'button_active_text' => array( '#ffffff', __( 'Button active text', 'studiocrest' ) ),
			'error'              => array( '#b42318', __( 'Error border', 'studiocrest' ) ),
			'link'               => array( '#1047dc', __( 'Link color', 'studiocrest' ) ),
			'link_hover'         => array( '#0b35a8', __( 'Link hover color', 'studiocrest' ) ),
		);
		$colors     = array_merge(
			$colors,
			array(
				'input_hover_background'  => array( '#ffffff', __( 'Input hover background', 'studiocrest' ) ),
				'input_hover_text'        => array( '#17233b', __( 'Input hover text', 'studiocrest' ) ),
				'input_focus_background'  => array( '#ffffff', __( 'Input focus background', 'studiocrest' ) ),
				'input_focus_text'        => array( '#17233b', __( 'Input focus text', 'studiocrest' ) ),
				'input_focus_border'      => array( '#1047dc', __( 'Input focus border', 'studiocrest' ) ),
				'input_active_background' => array( '#ffffff', __( 'Input active background', 'studiocrest' ) ),
				'input_active_text'       => array( '#17233b', __( 'Input active text', 'studiocrest' ) ),
				'input_active_border'     => array( '#1047dc', __( 'Input active border', 'studiocrest' ) ),
				'button_hover_border'     => array( '#0b35a8', __( 'Button hover border', 'studiocrest' ) ),
				'button_active_border'    => array( '#082778', __( 'Button active border', 'studiocrest' ) ),
				'button_focus_background' => array( '#1047dc', __( 'Button focus background', 'studiocrest' ) ),
				'button_focus_text'       => array( '#ffffff', __( 'Button focus text', 'studiocrest' ) ),
				'button_focus_border'     => array( '#1047dc', __( 'Button focus border', 'studiocrest' ) ),
				'label'                   => array( '#17233b', __( 'Form label color', 'studiocrest' ) ),
				'error_background'        => array( '#ffffff', __( 'Error background', 'studiocrest' ) ),
				'error_text'              => array( '#17233b', __( 'Error text', 'studiocrest' ) ),
			)
		);
		foreach ( $colors as $key => $value ) {
			$appearance[ $key . '_color' ] = $this->scst_field( 'color', $value[0], $value[1], 'form' );
		}
		$text   = array( 'enabled' => $this->scst_field( 'boolean', false, __( 'Customize login text', 'studiocrest' ), 'text' ) );
		$labels = array(
			'intro'           => __( 'Introduction', 'studiocrest' ),
			'username'        => __( 'Username label', 'studiocrest' ),
			'password'        => __( 'Password label', 'studiocrest' ),
			'button'          => __( 'Sign-in button label', 'studiocrest' ),
			'remember'        => __( 'Remember Me label', 'studiocrest' ),
			'lost'            => __( 'Lost-password link label', 'studiocrest' ),
			'lost_intro'      => __( 'Lost-password guidance', 'studiocrest' ),
			'lost_button'     => __( 'Reset request button label', 'studiocrest' ),
			'register'        => __( 'Registration link label', 'studiocrest' ),
			'register_intro'  => __( 'Registration guidance', 'studiocrest' ),
			'register_button' => __( 'Registration button label', 'studiocrest' ),
			'back'            => __( 'Back to site label', 'studiocrest' ),
			'privacy'         => __( 'Privacy link label', 'studiocrest' ),
			'error'           => __( 'Additional error guidance', 'studiocrest' ),
		);
		foreach ( $labels as $key => $label ) {
			$text[ $key ] = $this->scst_field(
				'text',
				'',
				$label,
				'text',
				array(
					'max_length' => 1000,
					'help'       => __( 'Leave blank to retain WordPress wording.', 'studiocrest' ),
				)
			);
		}
		foreach ( array(
			'hide_remember'    => __( 'Hide Remember Me', 'studiocrest' ),
			'remember_default' => __( 'Remember Me checked by default', 'studiocrest' ),
			'hide_register'    => __( 'Hide registration link', 'studiocrest' ),
			'hide_back'        => __( 'Hide Back to site link', 'studiocrest' ),
		) as $key => $label ) {
			$text[ $key ] = $this->scst_field( 'boolean', false, $label, 'text' );
		}
		$routing = array(
			'enabled'                => $this->scst_field(
				'boolean',
				false,
				__( 'Use a custom login path', 'studiocrest' ),
				'routing',
				array(
					'permission' => 'protected',
					'help'       => __( 'A pretty permalink structure is required. Keep this URL. To recover access, set SCST_RECOVERY_MODE to true in wp-config.php, then use the original WordPress login URL. Recovery retains settings.', 'studiocrest' ),
				)
			),
			'login_slug'             => $this->scst_field(
				'string',
				'agency-login',
				__( 'Login path', 'studiocrest' ),
				'routing',
				array(
					'permission' => 'protected',
					'max_length' => 80,
				)
			),
			'logged_out_destination' => $this->scst_field(
				'url',
				'',
				__( 'Logged-out admin destination', 'studiocrest' ),
				'routing',
				array(
					'permission' => 'protected',
					'help'       => __( 'Optional local public destination. Empty uses the custom login form.', 'studiocrest' ),
				)
			),
		);
		if ( get_option( 'users_can_register' ) ) {
			$routing['registration_slug'] = $this->scst_field(
				'string',
				'',
				__( 'Registration path', 'studiocrest' ),
				'routing',
				array(
					'permission' => 'protected',
					'max_length' => 80,
				)
			);
		}
		$definitions['global.login.brand']      = $this->scst_group( __( 'Login brand identity', 'studiocrest' ), 'brand', $brand );
		$definitions['global.login.appearance'] = $this->scst_group( __( 'Login appearance', 'studiocrest' ), 'appearance', $appearance );
		$definitions['global.login.text']       = $this->scst_group( __( 'Text and links', 'studiocrest' ), 'text', $text );
		$definitions['global.login.routing']    = $this->scst_group( __( 'Entry URL', 'studiocrest' ), 'routing', $routing, 'protected' );
		$role_options                           = array( '' => __( 'Choose a role', 'studiocrest' ) );
		$capability_options                     = array( '' => __( 'Choose a capability', 'studiocrest' ) );
		foreach ( wp_roles()->roles as $slug => $role ) {
			$role_options[ $slug ] = translate_user_role( $role['name'] );
			foreach ( array_keys( $role['capabilities'] ) as $capability ) {
				$capability_options[ $capability ] = $capability;
			}
		}
		foreach ( array( 'login', 'logout' ) as $direction ) {
			$properties                               = array(
				'id'          => $this->scst_field( 'string', '', __( 'Rule identity', 'studiocrest' ), 'redirects', array( 'max_length' => 80 ) ),
				'enabled'     => $this->scst_field( 'boolean', false, __( 'Enable rule', 'studiocrest' ), 'redirects' ),
				'target_kind' => $this->scst_field(
					'enum',
					'default',
					__( 'Match', 'studiocrest' ),
					'redirects',
					array(
						'options' => array(
							'user'       => __( 'Individual user', 'studiocrest' ),
							'role'       => __( 'Role', 'studiocrest' ),
							'capability' => __( 'Capability', 'studiocrest' ),
							'default'    => __( 'Everyone', 'studiocrest' ),
						),
					)
				),
				'destination' => $this->scst_field( 'url', '', __( 'Local destination', 'studiocrest' ), 'redirects' ),
			);
			$item                                     = $this->scst_group( __( 'Redirect rule', 'studiocrest' ), 'redirects', $properties, 'protected' );
			$user_target                              = $this->scst_number( 0, __( 'User ID', 'studiocrest' ), 0, PHP_INT_MAX, 'redirects', '' );
			$user_target['import_policy']             = 'local';
			$item['discriminator']                    = 'target_kind';
			$item['variants']                         = array(
				'user'       => array( 'target' => $user_target ),
				'role'       => array( 'target' => $this->scst_field( 'enum', '', __( 'Role', 'studiocrest' ), 'redirects', array( 'options' => $role_options ) ) ),
				'capability' => array( 'target' => $this->scst_field( 'enum', '', __( 'Capability', 'studiocrest' ), 'redirects', array( 'options' => $capability_options ) ) ),
				'default'    => array( 'target' => $this->scst_field( 'string', '', __( 'Everyone', 'studiocrest' ), 'redirects', array( 'max_length' => 0 ) ) ),
			);
			$item['default']['target']                = '';
			$definitions[ 'redirects.' . $direction ] = $this->scst_field(
				'list',
				array(),
				'login' === $direction ? __( 'Login redirects', 'studiocrest' ) : __( 'Logout redirects', 'studiocrest' ),
				'redirects',
				array(
					'permission' => 'protected',
					'control'    => 'repeater',
					'items'      => $item,
					'max_items'  => 100,
				)
			);
		}
		return $definitions;
	}
	/**
	 * Validates login path relationships and existing redirect predicates.
	 *
	 * @since 1.0.0
	 * @param array|WP_Error $candidate Common-validated section value.
	 * @param string         $section Canonical section without global prefix.
	 * @param string         $context Save, profile, user, import or preset context.
	 * @return array|WP_Error Unchanged values or field-specific rejection.
	 */
	public function scst_validate_fields( $candidate, $section, $context ) {
		if ( is_wp_error( $candidate ) || ! is_array( $candidate ) ) {
			return $candidate;
		}
		if ( in_array( $section, array( 'global', 'config' ), true ) && isset( $candidate['login'] ) ) {
			$checked = $this->scst_validate_fields( $candidate['login'], 'login', $context );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
		}
		if ( 'login' === $section && isset( $candidate['routing'] ) ) {
			$this->scst_validation_routing = $candidate['routing'];
		}
		if ( 'login' === $section && isset( $candidate['routing']['enabled'] ) && true === $candidate['routing']['enabled'] ) {
			$routing = $candidate['routing'];
			if ( '' === get_option( 'permalink_structure' ) ) {
				return new WP_Error( 'scst_login_permalinks', __( 'Set a pretty permalink structure in WordPress Settings > Permalinks before enabling a clean custom login path.', 'studiocrest' ), array( 'path' => 'global.login.routing.enabled' ) );
			}
			$registration = isset( $routing['registration_slug'] ) ? $routing['registration_slug'] : '';
			if ( ! $this->scst_slug_available( $routing['login_slug'] ) || ( '' !== $registration && ( ! $this->scst_slug_available( $registration ) || $registration === $routing['login_slug'] ) ) ) {
				return new WP_Error( 'scst_login_path', __( 'Choose distinct unused lowercase paths containing letters, numbers and hyphens.', 'studiocrest' ), array( 'path' => 'global.login.routing.login_slug' ) );
			}
			if ( '' !== $registration && ! get_option( 'users_can_register' ) && 'import' !== $context ) {
				return new WP_Error( 'scst_login_registration', __( 'Enable WordPress registration before setting a registration path.', 'studiocrest' ), array( 'path' => 'global.login.routing.registration_slug' ) );
			}
			if ( '' !== $routing['logged_out_destination'] && '' === $this->scst_safe_destination( $routing['logged_out_destination'], null, true, $routing ) ) {
				return new WP_Error( 'scst_login_destination', __( 'Choose a local public destination outside login and admin paths.', 'studiocrest' ), array( 'path' => 'global.login.routing.logged_out_destination' ) );
			}
		}
		if ( 'redirects' === $section ) {
			foreach ( array( 'login', 'logout' ) as $direction ) {
				$ids = array();
				foreach ( $candidate[ $direction ] as $index => $rule ) {
					if ( ! wp_is_uuid( $rule['id'] ) || isset( $ids[ $rule['id'] ] ) || ! $this->scst_rule_predicate_valid( $rule ) || '' === $this->scst_safe_destination( $rule['destination'], null, 'logout' === $direction, $this->scst_validation_routing ) ) {
						return new WP_Error( 'scst_login_rule', __( 'Each redirect needs a unique identity, an existing match and a safe local destination.', 'studiocrest' ), array( 'path' => 'redirects.' . $direction . '.' . $index ) );
					}
					$ids[ $rule['id'] ] = true;
				}
			}
		}
		return $candidate;
	}
}
