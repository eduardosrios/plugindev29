<?php
/**
 * Typed identity and appearance definitions for common native controls.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defines the branding module's four nonoverlapping configuration roots.
 *
 * @since 1.0.0
 */
final class SCST_Branding_Fields {

	/**
	 * Returns complete typed metadata for the common schema and renderer.
	 *
	 * @since 1.0.0
	 * @return array<string, array> Canonical paths and definitions.
	 */
	public static function scst_definitions(): array {
		return array(
			'global.branding'          => self::scst_branding(),
			'global.appearance'        => self::scst_appearance(),
			'global.text_replacements' => self::scst_replacements(),
			'global.status_colors'     => self::scst_status_colors(),
		);
	}

	/**
	 * Builds a scalar definition with explicit conservative common metadata.
	 *
	 * @since 1.0.0
	 * @param string $type Registered value type.
	 * @param mixed  $default_value Typed default.
	 * @param string $label Translated customer label.
	 * @param string $control Registered native control.
	 * @param array  $extra Optional metadata overrides. Default empty.
	 * @return array Field definition.
	 */
	private static function scst_field( string $type, mixed $default_value, string $label, string $control, array $extra = array() ): array {
		return array_merge(
			array(
				'type'          => $type,
				'default'       => $default_value,
				'label'         => $label,
				'help'          => '',
				'page'          => 'branding',
				'category'      => 'identity',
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
	 * Builds a compound object and derives defaults from its children.
	 *
	 * @since 1.0.0
	 * @param string $label Translated group label.
	 * @param array  $properties Named child definitions.
	 * @param array  $extra Optional group metadata. Default empty.
	 * @return array Object definition.
	 */
	private static function scst_group( string $label, array $properties, array $extra = array() ): array {
		$defaults = array();
		foreach ( $properties as $key => $property ) {
			$defaults[ $key ] = $property['default'];
		}
		return self::scst_field( 'object', $defaults, $label, 'group', array_merge( array( 'properties' => $properties ), $extra ) );
	}

	/**
	 * Defines a bounded pixel or numeric value.
	 *
	 * @since 1.0.0
	 * @param string $label Translated label.
	 * @param int    $default_value Default integer.
	 * @param int    $min Inclusive minimum.
	 * @param int    $max Inclusive maximum.
	 * @param string $unit Optional display unit. Default px.
	 * @return array Integer definition.
	 */
	private static function scst_number( string $label, int $default_value, int $min, int $max, string $unit = 'px' ): array {
		return self::scst_field(
			'integer',
			$default_value,
			$label,
			'number',
			array(
				'min'  => $min,
				'max'  => $max,
				'step' => 1,
				'unit' => $unit,
			)
		);
	}

	/**
	 * Defines a finite enumerated choice.
	 *
	 * @since 1.0.0
	 * @param string $label Translated label.
	 * @param string $default_value Default enum key.
	 * @param array  $options Allowed keys and translated labels.
	 * @return array Enum definition.
	 */
	private static function scst_select( string $label, string $default_value, array $options ): array {
		return self::scst_field( 'enum', $default_value, $label, 'select', array( 'options' => $options ) );
	}

	/**
	 * Defines a verified local-image reference without a remote-fetch workflow.
	 *
	 * @since 1.0.0
	 * @param string $label Translated label.
	 * @return array Media definition.
	 */
	private static function scst_media( string $label ): array {
		return self::scst_field(
			'media',
			array(
				'id'   => 0,
				'url'  => '',
				'mime' => '',
				'file' => '',
			),
			$label,
			'media',
			array( 'import_policy' => 'reference' )
		);
	}

	/**
	 * Defines logos, footer, attribution, local avatar, and protected self-labeling.
	 *
	 * @since 1.0.0
	 * @return array Branding object definition.
	 */
	private static function scst_branding(): array {
		$properties = array(
			'admin_logo' => self::scst_group(
				__( 'Admin logo', 'studiocrest' ),
				array(
					'enabled'      => self::scst_field( 'boolean', false, __( 'Enable admin logo', 'studiocrest' ), 'switch' ),
					'light'        => self::scst_media( __( 'Primary logo', 'studiocrest' ) ),
					'dark'         => self::scst_media( __( 'Dark appearance logo', 'studiocrest' ) ),
					'collapsed'    => self::scst_media( __( 'Collapsed menu logo', 'studiocrest' ) ),
					'high_density' => self::scst_media( __( 'High-density primary logo', 'studiocrest' ) ),
					'alt'          => self::scst_field( 'string', '', __( 'Logo alternative text', 'studiocrest' ), 'text', array( 'max_length' => 250 ) ),
					'link'         => self::scst_field( 'url', '', __( 'Logo link', 'studiocrest' ), 'text' ),
					'width'        => self::scst_number( __( 'Logo width', 'studiocrest' ), 120, 16, 360 ),
					'height'       => self::scst_number( __( 'Logo height', 'studiocrest' ), 40, 16, 160 ),
				)
			),
			'favicon'    => self::scst_group(
				__( 'Browser icon', 'studiocrest' ),
				array(
					'enabled' => self::scst_field( 'boolean', false, __( 'Enable browser icon', 'studiocrest' ), 'switch' ),
					'image'   => self::scst_media( __( 'Browser icon image', 'studiocrest' ) ),
					'admin'   => self::scst_field( 'boolean', true, __( 'Use in admin', 'studiocrest' ), 'checkbox' ),
					'login'   => self::scst_field( 'boolean', true, __( 'Use on login screens', 'studiocrest' ), 'checkbox' ),
				)
			),
			'footer'     => self::scst_group(
				__( 'Footer', 'studiocrest' ),
				array(
					'enabled'      => self::scst_field( 'boolean', false, __( 'Replace admin footer', 'studiocrest' ), 'switch' ),
					'content'      => self::scst_field( 'html', '', __( 'Footer content', 'studiocrest' ), 'rich_text' ),
					'version_mode' => self::scst_select(
						__( 'Version display', 'studiocrest' ),
						'original',
						array(
							'original' => __( 'Keep original', 'studiocrest' ),
							'hide'     => __( 'Hide', 'studiocrest' ),
							'custom'   => __( 'Custom text', 'studiocrest' ),
						)
					),
					'version_text' => self::scst_field( 'string', '', __( 'Version text', 'studiocrest' ), 'text', array( 'max_length' => 250 ) ),
				),
				array( 'category' => 'footer' )
			),
			'removal'    => self::scst_group(
				__( 'WordPress identity', 'studiocrest' ),
				array(
					'toolbar_logo'    => self::scst_field( 'boolean', false, __( 'Hide WordPress toolbar logo', 'studiocrest' ), 'checkbox' ),
					'login_identity'  => self::scst_field( 'boolean', false, __( 'Use site identity on login', 'studiocrest' ), 'checkbox' ),
					'custom_greeting' => self::scst_field( 'boolean', false, __( 'Replace toolbar greeting', 'studiocrest' ), 'checkbox' ),
					'greeting'        => self::scst_field(
						'string',
						'',
						__( 'Greeting text', 'studiocrest' ),
						'text',
						array(
							'max_length' => 150,
							'help'       => __( 'An empty greeting deliberately leaves only the user display name.', 'studiocrest' ),
						)
					),
					'generator'       => self::scst_field( 'boolean', false, __( 'Remove generator output', 'studiocrest' ), 'checkbox' ),
					'meta_credit'     => self::scst_field( 'boolean', false, __( 'Remove meta widget attribution', 'studiocrest' ), 'checkbox' ),
				),
				array( 'category' => 'wordpress' )
			),
			'avatar'     => self::scst_group(
				__( 'Default avatar', 'studiocrest' ),
				array(
					'enabled' => self::scst_field( 'boolean', false, __( 'Use local default avatar', 'studiocrest' ), 'switch', array( 'help' => __( 'Use a local image for WordPress-provided avatars. Custom avatar integrations keep their own image.', 'studiocrest' ) ) ),
					'image'   => self::scst_media( __( 'Default avatar image', 'studiocrest' ) ),
				)
			),
			'self_label' => self::scst_group(
				__( 'Plugin identity', 'studiocrest' ),
				array(
					'enabled'      => self::scst_field( 'boolean', false, __( 'Enable agency plugin identity', 'studiocrest' ), 'switch' ),
					'name'         => self::scst_field( 'string', 'StudioCrest', __( 'Plugin name', 'studiocrest' ), 'text', array( 'max_length' => 120 ) ),
					'menu_label'   => self::scst_field( 'string', 'StudioCrest', __( 'Menu label', 'studiocrest' ), 'text', array( 'max_length' => 80 ) ),
					'description'  => self::scst_field( 'text', '', __( 'Plugin description', 'studiocrest' ), 'textarea', array( 'max_length' => 1000 ) ),
					'logo'         => self::scst_media( __( 'Agency plugin logo', 'studiocrest' ) ),
					'icon'         => self::scst_field(
						'icon',
						array(
							'type'  => 'dashicon',
							'name'  => 'dashicons-admin-appearance',
							'media' => array(
								'id'   => 0,
								'url'  => '',
								'mime' => '',
								'file' => '',
							),
						),
						__( 'Plugin menu icon', 'studiocrest' ),
						'text'
					),
					'author'       => self::scst_field( 'string', '', __( 'Author name', 'studiocrest' ), 'text', array( 'max_length' => 150 ) ),
					'site_url'     => self::scst_field( 'url', '', __( 'Plugin website', 'studiocrest' ), 'text' ),
					'author_url'   => self::scst_field( 'url', '', __( 'Author website', 'studiocrest' ), 'text' ),
					'hide_details' => self::scst_field( 'boolean', false, __( 'Hide original plugin row links', 'studiocrest' ), 'checkbox' ),
					'hide_client'  => self::scst_field( 'boolean', false, __( 'Hide identity configuration from clients', 'studiocrest' ), 'checkbox' ),
				),
				array(
					'category'   => 'plugin-identity',
					'permission' => 'protected',
					'profile'    => false,
					'user'       => false,
				)
			),
		);
		return self::scst_group( __( 'Agency identity', 'studiocrest' ), $properties );
	}

	/**
	 * Defines complete original light/dark appearance and layout choices.
	 *
	 * @since 1.0.0
	 * @return array Appearance object definition.
	 */
	private static function scst_appearance(): array {
		return self::scst_group(
			__( 'Admin appearance', 'studiocrest' ),
			array(
				'enabled'               => self::scst_field( 'boolean', false, __( 'Enable admin appearance', 'studiocrest' ), 'switch' ),
				'template'              => self::scst_select(
					__( 'Starting template', 'studiocrest' ),
					'standard',
					array(
						'standard' => __( 'Standard', 'studiocrest' ),
						'compact'  => __( 'Compact', 'studiocrest' ),
					)
				),
				'mode'                  => self::scst_select(
					__( 'Appearance mode', 'studiocrest' ),
					'light',
					array(
						'light'    => __( 'Light', 'studiocrest' ),
						'dark'     => __( 'Dark', 'studiocrest' ),
						'system'   => __( 'System preference', 'studiocrest' ),
						'schedule' => __( 'Scheduled', 'studiocrest' ),
					)
				),
				'enforce'               => self::scst_field( 'boolean', false, __( 'Enforce agency appearance', 'studiocrest' ), 'checkbox', array( 'help' => __( 'Clients cannot replace an enforced scheme or choose a personal mode.', 'studiocrest' ) ) ),
				'allow_user_preference' => self::scst_field( 'boolean', false, __( 'Allow personal appearance mode', 'studiocrest' ), 'checkbox' ),
				'schedule_start'        => self::scst_field( 'time', '18:00', __( 'Dark mode starts', 'studiocrest' ), 'time' ),
				'schedule_end'          => self::scst_field( 'time', '08:00', __( 'Dark mode ends', 'studiocrest' ), 'time', array( 'help' => __( 'Daily times use the WordPress site timezone, including overnight schedules.', 'studiocrest' ) ) ),
				'light'                 => self::scst_palette( false ),
				'dark'                  => self::scst_palette( true ),
				'background'            => self::scst_group(
					__( 'Admin background', 'studiocrest' ),
					array(
						'color'     => self::scst_field( 'color', '#f6f7fa', __( 'Gradient starting color', 'studiocrest' ), 'color' ),
						'secondary' => self::scst_field( 'color', '#e8eefb', __( 'Secondary gradient color', 'studiocrest' ), 'color' ),
						'gradient'  => self::scst_field( 'boolean', false, __( 'Use gradient background', 'studiocrest' ), 'checkbox' ),
						'image'     => self::scst_media( __( 'Local background image', 'studiocrest' ) ),
						'size'      => self::scst_select(
							__( 'Background size', 'studiocrest' ),
							'cover',
							array(
								'cover'   => __( 'Cover', 'studiocrest' ),
								'contain' => __( 'Contain', 'studiocrest' ),
								'auto'    => __( 'Original size', 'studiocrest' ),
							)
						),
						'position'  => self::scst_select(
							__( 'Background position', 'studiocrest' ),
							'center center',
							array(
								'center center' => __( 'Center', 'studiocrest' ),
								'left top'      => __( 'Top left', 'studiocrest' ),
								'right top'     => __( 'Top right', 'studiocrest' ),
								'center top'    => __( 'Top center', 'studiocrest' ),
							)
						),
					)
				),
				'layout'                => self::scst_group(
					__( 'Menu layout', 'studiocrest' ),
					array(
						'orientation'         => self::scst_select(
							__( 'Menu orientation', 'studiocrest' ),
							'vertical',
							array(
								'vertical'   => __( 'Vertical', 'studiocrest' ),
								'horizontal' => __( 'Horizontal', 'studiocrest' ),
							)
						),
						'collapsed'           => self::scst_field( 'boolean', false, __( 'Start with a collapsed menu', 'studiocrest' ), 'checkbox' ),
						'menu_width'          => self::scst_number( __( 'Expanded menu width', 'studiocrest' ), 180, 160, 320 ),
						'submenu_interaction' => self::scst_select(
							__( 'Submenu interaction', 'studiocrest' ),
							'hover',
							array(
								'hover' => __( 'Hover or keyboard focus', 'studiocrest' ),
								'click' => __( 'Click to expand', 'studiocrest' ),
							)
						),
						'show_profile_avatar' => self::scst_field( 'boolean', true, __( 'Show toolbar profile avatar', 'studiocrest' ), 'checkbox' ),
						'show_profile_name'   => self::scst_field( 'boolean', true, __( 'Show toolbar profile name', 'studiocrest' ), 'checkbox' ),
					)
				),
				'typography'            => self::scst_group(
					__( 'Local typography', 'studiocrest' ),
					array(
						'font'   => self::scst_select(
							__( 'Font family', 'studiocrest' ),
							'system',
							array(
								'system' => __( 'System font', 'studiocrest' ),
								'inter'  => __( 'Inter, bundled locally', 'studiocrest' ),
							)
						),
						'size'   => self::scst_number( __( 'Base text size', 'studiocrest' ), 14, 12, 20 ),
						'weight' => self::scst_select(
							__( 'Base font weight', 'studiocrest' ),
							'400',
							array(
								'400' => __( 'Regular', 'studiocrest' ),
								'500' => __( 'Medium', 'studiocrest' ),
								'600' => __( 'Semibold', 'studiocrest' ),
							)
						),
					)
				),
			),
			array( 'category' => 'appearance' )
		);
	}

	/**
	 * Builds palette states with readable original defaults.
	 *
	 * @since 1.0.0
	 * @param bool $dark Whether this is the dark palette.
	 * @return array Palette group.
	 */
	private static function scst_palette( bool $dark ): array {
		$rows       = array(
			'body'         => array( __( 'Work area background', 'studiocrest' ), '#f6f7fa', '#121b2b' ),
			'surface'      => array( __( 'Panel background', 'studiocrest' ), '#ffffff', '#1b2940' ),
			'text'         => array( __( 'Body text', 'studiocrest' ), '#253247', '#e5edf9' ),
			'muted'        => array( __( 'Secondary text', 'studiocrest' ), '#566275', '#b6c4d9' ),
			'link'         => array( __( 'Link color', 'studiocrest' ), '#1047dc', '#a5c5ff' ),
			'link_hover'   => array( __( 'Link hover color', 'studiocrest' ), '#0d36a7', '#d1e1ff' ),
			'border'       => array( __( 'Borders', 'studiocrest' ), '#d9e0ec', '#53647d' ),
			'menu'         => array( __( 'Sidebar background', 'studiocrest' ), '#17233b', '#0e1522' ),
			'menu_text'    => array( __( 'Sidebar text', 'studiocrest' ), '#f2f5fc', '#e5edf9' ),
			'menu_hover'   => array( __( 'Sidebar hover background', 'studiocrest' ), '#263e66', '#263e66' ),
			'menu_current' => array( __( 'Sidebar selected background', 'studiocrest' ), '#1047dc', '#274ea9' ),
			'menu_active'  => array( __( 'Sidebar selected text', 'studiocrest' ), '#ffffff', '#ffffff' ),
			'bar'          => array( __( 'Toolbar background', 'studiocrest' ), '#17233b', '#0e1522' ),
			'bar_text'     => array( __( 'Toolbar text', 'studiocrest' ), '#ffffff', '#e5edf9' ),
			'bar_hover'    => array( __( 'Toolbar hover background', 'studiocrest' ), '#263e66', '#263e66' ),
			'field'        => array( __( 'Input background', 'studiocrest' ), '#ffffff', '#121b2b' ),
			'field_text'   => array( __( 'Input text', 'studiocrest' ), '#253247', '#e5edf9' ),
			'button'       => array( __( 'Primary button background', 'studiocrest' ), '#1047dc', '#b2ccff' ),
			'button_text'  => array( __( 'Primary button text', 'studiocrest' ), '#ffffff', '#12203b' ),
			'button_hover' => array( __( 'Primary button hover', 'studiocrest' ), '#0d36a7', '#d1e1ff' ),
			'focus'        => array( __( 'Focus outline', 'studiocrest' ), '#1047dc', '#b2ccff' ),
		);
		$properties = array();
		foreach ( $rows as $key => $row ) {
			$properties[ $key ] = self::scst_field( 'color', $row[ $dark ? 2 : 1 ], $row[0], 'color' );
		}
		return self::scst_group( $dark ? __( 'Dark palette', 'studiocrest' ) : __( 'Light palette', 'studiocrest' ), $properties );
	}

	/**
	 * Defines ordered literal replacements without an expression engine.
	 *
	 * @since 1.0.0
	 * @return array Rule-list definition.
	 */
	private static function scst_replacements(): array {
		$item = self::scst_group(
			__( 'Replacement rule', 'studiocrest' ),
			array(
				'id'             => self::scst_field( 'string', '', __( 'Rule name', 'studiocrest' ), 'text', array( 'max_length' => 80 ) ),
				'enabled'        => self::scst_field( 'boolean', false, __( 'Enable rule', 'studiocrest' ), 'switch' ),
				'find'           => self::scst_field( 'text', '', __( 'Find translated text', 'studiocrest' ), 'textarea', array( 'max_length' => 1000 ) ),
				'replacement'    => self::scst_field(
					'text',
					'',
					__( 'Replacement text', 'studiocrest' ),
					'textarea',
					array(
						'max_length' => 1000,
						'help'       => __( 'An empty replacement intentionally hides a matching string.', 'studiocrest' ),
					)
				),
				'domain'         => self::scst_field( 'string', '', __( 'Text domain, optional', 'studiocrest' ), 'text', array( 'max_length' => 150 ) ),
				'case_sensitive' => self::scst_field( 'boolean', true, __( 'Match letter case', 'studiocrest' ), 'checkbox' ),
				'scope'          => self::scst_select(
					__( 'Apply on', 'studiocrest' ),
					'admin',
					array(
						'admin'  => __( 'Admin', 'studiocrest' ),
						'public' => __( 'Public pages', 'studiocrest' ),
						'both'   => __( 'Admin and public pages', 'studiocrest' ),
					)
				),
				'link_labels'    => self::scst_field( 'boolean', false, __( 'Include link labels', 'studiocrest' ), 'checkbox' ),
			)
		);
		return self::scst_field(
			'list',
			array(),
			__( 'Translated text replacements', 'studiocrest' ),
			'repeater',
			array(
				'items'     => $item,
				'page'      => 'advanced',
				'category'  => 'client-workspace',
				'max_items' => 100,
			)
		);
	}

	/**
	 * Defines optional row backgrounds for actual core publication statuses.
	 *
	 * @since 1.0.0
	 * @return array Status-color group.
	 */
	private static function scst_status_colors(): array {
		$properties = array( 'enabled' => self::scst_field( 'boolean', false, __( 'Enable content-status backgrounds', 'studiocrest' ), 'switch' ) );
		$statuses   = array(
			'draft'   => array( __( 'Draft rows', 'studiocrest' ), '#fff8e5' ),
			'pending' => array( __( 'Pending rows', 'studiocrest' ), '#fff0db' ),
			'publish' => array( __( 'Published rows', 'studiocrest' ), '#edf8f1' ),
			'future'  => array( __( 'Scheduled rows', 'studiocrest' ), '#eef4ff' ),
			'private' => array( __( 'Private rows', 'studiocrest' ), '#f3efff' ),
			'trash'   => array( __( 'Trash rows', 'studiocrest' ), '#fff0f0' ),
		);
		foreach ( $statuses as $key => $row ) {
			$properties[ $key ] = self::scst_field( 'color', $row[1], $row[0], 'color' );
		}
		return self::scst_group( __( 'Content status backgrounds', 'studiocrest' ), $properties, array( 'category' => 'appearance' ) );
	}
}
