<?php
/**
 * Typed workspace settings and owned client-content schemas.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defines concrete client controls without an arbitrary field framework.
 *
 * @since 1.0.0
 */
trait SCST_Workspace_Schema {
	/**
	 * Builds one trusted native field with conservative presentation defaults.
	 *
	 * @since 1.0.0
	 * @param string $type Shared type.
	 * @param mixed  $initial Actual typed default.
	 * @param string $label Translated customer label.
	 * @param string $control Native control.
	 * @param array  $extra Field-specific metadata.
	 * @return array Trusted definition.
	 */
	private function scst_field( $type, $initial, $label, $control = 'text', array $extra = array() ) {
		return array_replace(
			array(
				'type'          => $type,
				'default'       => $initial,
				'label'         => $label,
				'help'          => '',
				'control'       => $control,
				'page'          => 'dashboard',
				'category'      => 'widgets',
				'permission'    => 'manage',
				'profile'       => true,
				'user'          => true,
				'import_policy' => 'portable',
			),
			$extra
		);
	}

	/**
	 * Builds a strict object from its concrete native child controls.
	 *
	 * @since 1.0.0
	 * @param array  $properties Fixed property definitions.
	 * @param string $label Translated group title.
	 * @param array  $extra Group-specific metadata.
	 * @return array Trusted object definition.
	 */
	private function scst_object( array $properties, $label, array $extra = array() ) {
		$initials = array();
		foreach ( $properties as $key => $field ) {
			$initials[ $key ] = $field['default'];
		}
		return $this->scst_field( 'object', $initials, $label, 'group', array_replace( array( 'properties' => $properties ), $extra ) );
	}

	/**
	 * Provides supported real core/plugin screen identities.
	 *
	 * @since 1.0.0
	 * @return array Stable screen choices.
	 */
	private function scst_screen_choices() {
		return array(
			'dashboard'                               => __( 'Dashboard', 'studiocrest' ),
			'edit-post'                               => __( 'Posts', 'studiocrest' ),
			'edit-page'                               => __( 'Pages', 'studiocrest' ),
			'post'                                    => __( 'Post editor', 'studiocrest' ),
			'page'                                    => __( 'Page editor', 'studiocrest' ),
			'upload'                                  => __( 'Media Library', 'studiocrest' ),
			'edit-comments'                           => __( 'Comments', 'studiocrest' ),
			'users'                                   => __( 'Users', 'studiocrest' ),
			'profile'                                 => __( 'Your Profile', 'studiocrest' ),
			'options-general'                         => __( 'General settings', 'studiocrest' ),
			'toplevel_page_studiocrest'               => __( 'StudioCrest Branding', 'studiocrest' ),
			'studiocrest_page_studiocrest-navigation' => __( 'StudioCrest Navigation', 'studiocrest' ),
			'studiocrest_page_studiocrest-login'      => __( 'StudioCrest Login', 'studiocrest' ),
			'studiocrest_page_studiocrest-dashboard'  => __( 'StudioCrest Dashboard', 'studiocrest' ),
			'studiocrest_page_studiocrest-profiles'   => __( 'StudioCrest Profiles', 'studiocrest' ),
			'studiocrest_page_studiocrest-advanced'   => __( 'StudioCrest Advanced', 'studiocrest' ),
			'scst-owned-pages'                        => __( 'StudioCrest client pages', 'studiocrest' ),
		);
	}

	/**
	 * Defines the independent role/user audience intersection.
	 *
	 * @since 1.0.0
	 * @return array Audience definition.
	 */
	private function scst_audience_field() {
		return $this->scst_object(
			array(
				'roles' => $this->scst_field( 'roles', array(), __( 'Roles', 'studiocrest' ), 'roles' ),
				'users' => $this->scst_field( 'users', array(), __( 'Individual users', 'studiocrest' ), 'users', array( 'import_policy' => 'local' ) ),
			),
			__( 'Audience', 'studiocrest' )
		);
	}

	/**
	 * Defines chosen screens; an empty selection covers supported screens.
	 *
	 * @since 1.0.0
	 * @return array Screen-list definition.
	 */
	private function scst_screens_field() {
		return $this->scst_field(
			'list',
			array(),
			__( 'Screens', 'studiocrest' ),
			'repeater',
			array(
				'items'     => $this->scst_field( 'enum', 'dashboard', __( 'Screen', 'studiocrest' ), 'select', array( 'options' => $this->scst_screen_choices() ) ),
				'max_items' => 30,
			)
		);
	}

	/**
	 * Defines the supported literal code controls and their actual privilege.
	 *
	 * @since 1.0.0
	 * @return array Scoped code definition.
	 */
	private function scst_code_field() {
		return $this->scst_object(
			array(
				'css_enabled' => $this->scst_field( 'boolean', false, __( 'Enable CSS', 'studiocrest' ), 'switch', array( 'permission' => 'css' ) ),
				'css'         => $this->scst_field(
					'css',
					'',
					__( 'Custom CSS', 'studiocrest' ),
					'code',
					array(
						'permission' => 'css',
						'max_length' => 100000,
					)
				),
				'js_enabled'  => $this->scst_field(
					'boolean',
					false,
					__( 'Enable JavaScript', 'studiocrest' ),
					'switch',
					array(
						'permission'    => 'unfiltered',
						'import_policy' => 'inactive_javascript',
						'help'          => __( 'Enable only trusted code. Imported JavaScript remains off until you explicitly enable it.', 'studiocrest' ),
					)
				),
				'js'          => $this->scst_field(
					'javascript',
					'',
					__( 'Custom JavaScript', 'studiocrest' ),
					'code',
					array(
						'permission'    => 'unfiltered',
						'import_policy' => 'inactive_javascript',
						'max_length'    => 100000,
					)
				),
			),
			__( 'Custom code', 'studiocrest' ),
			array(
				'permission' => 'protected',
				'page'       => 'advanced',
				'category'   => 'custom-code',
			)
		);
	}

	/**
	 * Registers the actual dashboard, guidance, table, upload and code groups.
	 *
	 * @since 1.0.0
	 * @param array $definitions Other modules' definitions.
	 * @return array Complete field map.
	 */
	public function scst_register_fields( array $definitions ) {
		$boolean          = $this->scst_field( 'boolean', false, __( 'Enabled', 'studiocrest' ), 'switch' );
		$widget_inventory = get_transient( 'scst_workspace_widget_inventory' );
		$widget_choices   = array();
		foreach ( is_array( $widget_inventory ) ? $widget_inventory : array() as $widget_id => $widget_row ) {
			if ( ! is_array( $widget_row ) || ! isset( $widget_row['title'] ) || ! is_string( $widget_row['title'] ) ) {
				continue;
			}
			$widget_choices[ $widget_id ] = $widget_row['title'];
		}
		$order           = $this->scst_field(
			'list',
			array(),
			__( 'Widget order', 'studiocrest' ),
			'repeater',
			array(
				'items'     => $this->scst_field( 'string', '', __( 'Widget ID', 'studiocrest' ), 'text', array( 'max_length' => 190 ) ),
				'max_items' => 100,
			)
		);
		$layout          = $this->scst_object(
			array(
				'enabled'  => $boolean,
				'columns'  => $this->scst_field(
					'integer',
					2,
					__( 'Dashboard columns', 'studiocrest' ),
					'number',
					array(
						'min' => 1,
						'max' => 4,
					)
				),
				'audience' => $this->scst_audience_field(),
				'normal'   => $order,
				'side'     => $order,
				'column3'  => $order,
				'column4'  => $order,
			),
			__( 'Published dashboard layout', 'studiocrest' ),
			array(
				'permission' => 'protected',
				'profile'    => false,
				'user'       => false,
				'category'   => 'layout',
			)
		);
		$source          = $this->scst_object(
			array(
				'enabled'      => $boolean,
				'page'         => $this->scst_field( 'source', array( 'post_id' => 0 ), __( 'Published Page', 'studiocrest' ), 'source', array( 'import_policy' => 'reference' ) ),
				'display'      => $this->scst_field(
					'enum',
					'supplement',
					__( 'Dashboard content', 'studiocrest' ),
					'select',
					array(
						'options' => array(
							'supplement' => __( 'Supplement widgets', 'studiocrest' ),
							'replace'    => __( 'Replace widgets while the Page is available', 'studiocrest' ),
						),
					)
				),
				'audience'     => $this->scst_audience_field(),
				'height'       => $this->scst_field(
					'integer',
					640,
					__( 'Frame height', 'studiocrest' ),
					'number',
					array(
						'min' => 240,
						'max' => 1600,
					)
				),
				'margin'       => $this->scst_field(
					'integer',
					0,
					__( 'Content margin', 'studiocrest' ),
					'number',
					array(
						'min' => 0,
						'max' => 64,
					)
				),
				'show_title'   => $this->scst_field( 'boolean', true, __( 'Show Page title', 'studiocrest' ), 'switch' ),
				'show_notices' => $this->scst_field( 'boolean', true, __( 'Show notices', 'studiocrest' ), 'switch' ),
			),
			__( 'Published dashboard content', 'studiocrest' )
		);
		$dashboard_group = $this->scst_object(
			array(
				'welcome_enabled' => $boolean,
				'welcome'         => $this->scst_field( 'html', '', __( 'Welcome message', 'studiocrest' ), 'rich_text', array( 'max_length' => 10000 ) ),
				'removal'         => $this->scst_field(
					'list',
					array(),
					__( 'Hide existing widgets', 'studiocrest' ),
					'repeater',
					array(
						'items'     => $this->scst_field( 'enum', '', __( 'Existing widget', 'studiocrest' ), 'select', array( 'options' => $widget_choices ) ),
						'help'      => __( 'Open the WordPress Dashboard once to discover its actual widgets. Choose widgets by name; late registrations are included.', 'studiocrest' ),
						'max_items' => 100,
					)
				),
				'source'          => $source,
			),
			__( 'Dashboard', 'studiocrest' )
		);
		foreach ( $dashboard_group['properties'] as $key => $definition ) {
			$definitions[ 'global.dashboard.' . $key ] = $definition; }
		$definitions['global.dashboard.layout']     = $layout;
		$definitions['global.help']                 = $this->scst_object(
			array(
				'enabled'          => $boolean,
				'replace_defaults' => $boolean,
				'screens'          => $this->scst_screens_field(),
				'sidebar_enabled'  => $boolean,
				'sidebar'          => $this->scst_field( 'html', '', __( 'Help sidebar', 'studiocrest' ), 'rich_text', array( 'max_length' => 10000 ) ),
			),
			__( 'Contextual Help', 'studiocrest' ),
			array(
				'page'     => 'advanced',
				'category' => 'client-guidance',
			)
		);
		$definitions['global.workspace_visibility'] = $this->scst_object(
			array(
				'audience' => $this->scst_audience_field(),
				'screens'  => $this->scst_screens_field(),
				'controls' => $this->scst_object(
					array(
						'hide_screen_options' => $boolean,
						'hide_help'           => $boolean,
					),
					__( 'Workspace controls', 'studiocrest' )
				),
				'notices'  => $this->scst_object(
					array(
						'enabled' => $boolean,
						'classes' => $this->scst_field(
							'list',
							array(),
							__( 'Dismissible notice types', 'studiocrest' ),
							'repeater',
							array(
								'items' => $this->scst_field(
									'enum',
									'notice-info',
									__( 'Notice type', 'studiocrest' ),
									'select',
									array(
										'options' => array(
											'notice-info' => __( 'Dismissible information', 'studiocrest' ),
											'notice-success' => __( 'Dismissible success', 'studiocrest' ),
											'updated'     => __( 'Dismissible updates', 'studiocrest' ),
										),
									)
								),
								'help'  => __( 'Only dismissible selected notices are hidden. Required StudioCrest warnings, errors, security/update notices and operational actions remain.', 'studiocrest' ),
							)
						),
					),
					__( 'Notice cleanup', 'studiocrest' )
				),
			),
			__( 'Client workspace visibility', 'studiocrest' ),
			array(
				'page'     => 'advanced',
				'category' => 'client-guidance',
			)
		);
		$definitions['global.uploads']              = $this->scst_object(
			array(
				'enabled'       => $boolean,
				'maximum_bytes' => $this->scst_field(
					'integer',
					10485760,
					__( 'Upload limit', 'studiocrest' ),
					'number',
					array(
						'min'           => 262144,
						'max'           => PHP_INT_MAX,
						'step'          => 262144,
						'display_scale' => 1048576,
						'display_step'  => 0.25,
						'unit'          => 'MB',
						'help'          => __( 'A lower client limit never raises the WordPress or server maximum.', 'studiocrest' ),
					)
				),
			),
			__( 'Role upload ceiling', 'studiocrest' ),
			array(
				'page'     => 'advanced',
				'category' => 'client-workspace',
			)
		);
		$tables                                     = array();
		foreach ( array( 'posts', 'pages', 'comments', 'users', 'taxonomies' ) as $table ) {
			$properties = array( 'enabled' => $boolean );
			$extras     = array(
				'posts'      => array( 'thumbnail', 'id', 'url_path' ),
				'pages'      => array( 'thumbnail', 'id', 'parent_id', 'url_path' ),
				'comments'   => array( 'id', 'parent_id' ),
				'users'      => array( 'last_login' ),
				'taxonomies' => array( 'id' ),
			);
			foreach ( $extras[ $table ] as $key ) {
				$labels             = array(
					'thumbnail'  => __( 'Thumbnail', 'studiocrest' ),
					'id'         => __( 'ID', 'studiocrest' ),
					'parent_id'  => __( 'Parent ID', 'studiocrest' ),
					'url_path'   => __( 'URL path', 'studiocrest' ),
					'last_login' => __( 'Last login', 'studiocrest' ),
				);
				$properties[ $key ] = $this->scst_field( 'boolean', false, $labels[ $key ], 'switch' );
			}
			$choices             = $this->scst_column_choices( $table );
			$hide_choices        = array_diff_key( $choices, array_flip( array( 'cb', 'title', 'username', 'name', 'comment' ) ) );
			$properties['hide']  = $this->scst_field( 'list', array(), __( 'Hide optional columns', 'studiocrest' ), 'repeater', array( 'items' => $this->scst_field( 'enum', array_key_first( $hide_choices ), __( 'Column', 'studiocrest' ), 'select', array( 'options' => $hide_choices ) ) ) );
			$properties['order'] = $this->scst_field( 'list', array(), __( 'Column order', 'studiocrest' ), 'repeater', array( 'items' => $this->scst_field( 'enum', array_key_first( $choices ), __( 'Column', 'studiocrest' ), 'select', array( 'options' => $choices ) ) ) );
			$tables[ $table ]    = $this->scst_object(
				$properties,
				array(
					'posts'      => __( 'Posts', 'studiocrest' ),
					'pages'      => __( 'Pages', 'studiocrest' ),
					'comments'   => __( 'Comments', 'studiocrest' ),
					'users'      => __( 'Users', 'studiocrest' ),
					'taxonomies' => __( 'Categories and tags', 'studiocrest' ),
				)[ $table ]
			);
		}
		$definitions['global.columns'] = $this->scst_object(
			$tables,
			__( 'Core list-table columns', 'studiocrest' ),
			array(
				'page'     => 'advanced',
				'category' => 'client-workspace',
			)
		);
		foreach ( array( 'admin', 'login', 'toolbar' ) as $surface ) {
			$code          = $this->scst_code_field();
			$code['label'] = array(
				'admin'   => __( 'Admin screens', 'studiocrest' ),
				'login'   => __( 'Login screens', 'studiocrest' ),
				'toolbar' => __( 'Logged-in frontend toolbar', 'studiocrest' ),
			)[ $surface ];
			if ( 'login' === $surface ) {
				$code['profile'] = false;
				$code['user']    = false; }
			$definitions[ 'global.snippets.' . $surface ] = $code;
		}
		$definitions['global.snippets.pages'] = $this->scst_field(
			'map',
			array(),
			__( 'Client page code', 'studiocrest' ),
			'repeater',
			array(
				'values'     => $this->scst_code_field(),
				'keys'       => array( 'pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/' ),
				'permission' => 'protected',
				'page'       => 'advanced',
				'category'   => 'custom-code',
				'help'       => __( 'Use the stable slug of an existing StudioCrest client page. Code runs only on that owned page.', 'studiocrest' ),
			)
		);
		return $definitions;
	}

	/**
	 * Offers real menu locations with familiar core labels and a client-safe default.
	 *
	 * @since 1.0.0
	 * @return array Menu identifiers mapped to readable labels.
	 */
	private function scst_parent_choices() {
		global $menu;
		$choices = array(
			''                        => __( 'Own top-level link', 'studiocrest' ),
			'index.php'               => __( 'Dashboard', 'studiocrest' ),
			'edit.php'                => __( 'Posts', 'studiocrest' ),
			'upload.php'              => __( 'Media', 'studiocrest' ),
			'edit.php?post_type=page' => __( 'Pages', 'studiocrest' ),
			'edit-comments.php'       => __( 'Comments', 'studiocrest' ),
			'users.php'               => __( 'Users', 'studiocrest' ),
			'tools.php'               => __( 'Tools', 'studiocrest' ),
			'options-general.php'     => __( 'Settings', 'studiocrest' ),
			'studiocrest'             => __( 'StudioCrest', 'studiocrest' ),
		);
		foreach ( $menu ?? array() as $item ) {
			if ( is_array( $item ) && is_string( $item[2] ?? null ) && ! str_starts_with( $item[2], 'scst-page-' ) && ! str_starts_with( $item[2], 'separator' ) ) {
				$choices[ $item[2] ] = wp_strip_all_tags( $item[0] ); }
		}
		return $choices;
	}

	/**
	 * Registers exact data schemas for each supported owned content type.
	 *
	 * @since 1.0.0
	 * @param array $schemas Existing trusted entity map.
	 * @return array Entity definitions.
	 */
	public function scst_register_entities( array $schemas ) {
		$content  = $this->scst_field( 'html', '', __( 'Content', 'studiocrest' ), 'rich_text', array( 'max_length' => 50000 ) );
		$media    = $this->scst_field(
			'media',
			array(
				'id'   => 0,
				'url'  => '',
				'mime' => '',
				'file' => '',
			),
			__( 'Local media', 'studiocrest' ),
			'media',
			array( 'import_policy' => 'reference' )
		);
		$icon     = $this->scst_field(
			'icon',
			array(
				'type'  => 'dashicon',
				'name'  => 'dashicons-welcome-learn-more',
				'media' => $media['default'],
			),
			__( 'Icon', 'studiocrest' ),
			'icon'
		);
		$variants = array(
			'text'        => array( 'content' => $this->scst_field( 'text', '', __( 'Text', 'studiocrest' ), 'textarea', array( 'max_length' => 50000 ) ) ),
			'html'        => array( 'content' => $content ),
			'icon'        => array(
				'content'    => $content,
				'icon'       => $icon,
				'link'       => $this->scst_field( 'url', '', __( 'Link', 'studiocrest' ), 'url' ),
				'link_label' => $this->scst_field( 'string', '', __( 'Link label', 'studiocrest' ) ),
			),
			'shortcode'   => array(
				'shortcode' => $this->scst_field(
					'text',
					'',
					__( 'Trusted shortcode', 'studiocrest' ),
					'textarea',
					array(
						'permission' => 'unfiltered',
						'max_length' => 10000,
					)
				),
			),
			'local_video' => array(
				'video'  => array_replace( $media, array( 'media_types' => array( 'video' ) ) ),
				'poster' => $media,
			),
			'youtube'     => array(
				'youtube_video_id' => $this->scst_field( 'string', '', __( 'YouTube video ID', 'studiocrest' ), 'text', array( 'max_length' => 11 ) ),
				'poster'           => $media,
			),
			'feed'        => array(
				'feed_url'     => $this->scst_field( 'url', '', __( 'Feed URL', 'studiocrest' ), 'url' ),
				'count'        => $this->scst_field(
					'integer',
					5,
					__( 'Items', 'studiocrest' ),
					'number',
					array(
						'min' => 1,
						'max' => 10,
					)
				),
				'show_summary' => $this->scst_field( 'boolean', false, __( 'Show summaries', 'studiocrest' ), 'switch' ),
			),
			'support'     => array(
				'recipient_email'       => $this->scst_field( 'email', '', __( 'Recipient email', 'studiocrest' ), 'email', array( 'help' => __( 'Leave empty to use the site administrator address.', 'studiocrest' ) ) ),
				'show_name'             => $this->scst_field( 'boolean', true, __( 'Show name', 'studiocrest' ), 'switch' ),
				'show_email'            => $this->scst_field( 'boolean', true, __( 'Show email', 'studiocrest' ), 'switch' ),
				'show_subject'          => $this->scst_field( 'boolean', true, __( 'Show subject', 'studiocrest' ), 'switch' ),
				'require_name'          => $this->scst_field( 'boolean', false, __( 'Require name', 'studiocrest' ), 'switch' ),
				'require_email'         => $this->scst_field( 'boolean', false, __( 'Require email', 'studiocrest' ), 'switch' ),
				'require_subject'       => $this->scst_field( 'boolean', false, __( 'Require subject', 'studiocrest' ), 'switch' ),
				'success_text'          => $this->scst_field( 'string', __( 'Your request was accepted for sending.', 'studiocrest' ), __( 'Success feedback', 'studiocrest' ) ),
				'failure_text'          => $this->scst_field( 'string', __( 'The request could not be sent. Please try again.', 'studiocrest' ), __( 'Failure feedback', 'studiocrest' ) ),
				'autoresponder_enabled' => $this->scst_field( 'boolean', false, __( 'Send acknowledgement', 'studiocrest' ), 'switch' ),
				'autoresponder_subject' => $this->scst_field( 'string', '', __( 'Acknowledgement subject', 'studiocrest' ) ),
				'autoresponder_message' => $this->scst_field( 'text', '', __( 'Acknowledgement message', 'studiocrest' ), 'textarea', array( 'max_length' => 10000 ) ),
			),
		);
		$common   = array(
			'tooltip'     => $this->scst_field( 'string', '', __( 'Tooltip', 'studiocrest' ) ),
			'dismissible' => $this->scst_field( 'boolean', false, __( 'Allow dismissing this widget', 'studiocrest' ), 'switch' ),
			'context'     => $this->scst_field(
				'enum',
				'normal',
				__( 'Widget column', 'studiocrest' ),
				'select',
				array(
					'options' => array(
						'normal'  => __( 'Main', 'studiocrest' ),
						'side'    => __( 'Side', 'studiocrest' ),
						'column3' => __( 'Third', 'studiocrest' ),
						'column4' => __( 'Fourth', 'studiocrest' ),
					),
				)
			),
			'priority'    => $this->scst_field(
				'enum',
				'default',
				__( 'Priority', 'studiocrest' ),
				'select',
				array(
					'options' => array(
						'high'    => __( 'High', 'studiocrest' ),
						'core'    => __( 'Core', 'studiocrest' ),
						'default' => __( 'Default', 'studiocrest' ),
						'low'     => __( 'Low', 'studiocrest' ),
					),
				)
			),
			'order'       => $this->scst_field(
				'integer',
				0,
				__( 'Order', 'studiocrest' ),
				'number',
				array(
					'min' => 0,
					'max' => 999,
				)
			),
		);
		foreach ( $variants as $kind => $fields ) {
			if ( 'support' !== $kind ) {
				$variants[ $kind ] = array_merge( $common, $fields ); }
		}
		$schemas['dashboard_widget'] = $this->scst_object(
			array(
				'kind' => $this->scst_field(
					'enum',
					'text',
					__( 'Widget type', 'studiocrest' ),
					'select',
					array(
						'options' => array(
							'text'        => __( 'Text', 'studiocrest' ),
							'html'        => __( 'HTML', 'studiocrest' ),
							'icon'        => __( 'Link and icon', 'studiocrest' ),
							'shortcode'   => __( 'Shortcode', 'studiocrest' ),
							'local_video' => __( 'Local video', 'studiocrest' ),
							'youtube'     => __( 'YouTube video', 'studiocrest' ),
							'feed'        => __( 'Feed', 'studiocrest' ),
							'support'     => __( 'Support request', 'studiocrest' ),
						),
					)
				),
			),
			__( 'Widget content', 'studiocrest' ),
			array(
				'discriminator' => 'kind',
				'variants'      => $variants,
			)
		);
		$schemas['admin_page']       = $this->scst_object(
			array(
				'kind'         => $this->scst_field(
					'enum',
					'html',
					__( 'Page content', 'studiocrest' ),
					'select',
					array(
						'options' => array(
							'html'   => __( 'Rich content', 'studiocrest' ),
							'source' => __( 'Published Page', 'studiocrest' ),
						),
					)
				),
				'content'      => $content,
				'source'       => $this->scst_field( 'source', array( 'post_id' => 0 ), __( 'Published Page', 'studiocrest' ), 'source', array( 'import_policy' => 'reference' ) ),
				'parent'       => $this->scst_field(
					'string',
					'',
					__( 'Menu location', 'studiocrest' ),
					'select',
					array(
						'max_length' => 190,
						'options'    => $this->scst_parent_choices(),
						'help'       => __( 'A submenu also requires the existing parent menu capability. Choose a top-level link for clients who cannot open agency settings.', 'studiocrest' ),
					)
				),
				'menu_title'   => $this->scst_field( 'string', '', __( 'Menu label', 'studiocrest' ) ),
				'icon'         => $icon,
				'position'     => $this->scst_field(
					'integer',
					50,
					__( 'Menu position', 'studiocrest' ),
					'number',
					array(
						'min' => 1,
						'max' => 999,
					)
				),
				'capability'   => $this->scst_field(
					'enum',
					'read',
					__( 'Required WordPress capability', 'studiocrest' ),
					'select',
					array(
						'options' => array(
							'read'           => __( 'Read', 'studiocrest' ),
							'edit_posts'     => __( 'Edit posts', 'studiocrest' ),
							'edit_pages'     => __( 'Edit pages', 'studiocrest' ),
							'manage_options' => __( 'Manage settings', 'studiocrest' ),
						),
					)
				),
				'show_title'   => $this->scst_field( 'boolean', true, __( 'Show title', 'studiocrest' ), 'switch' ),
				'margin'       => $this->scst_field(
					'integer',
					24,
					__( 'Content margin', 'studiocrest' ),
					'number',
					array(
						'min' => 0,
						'max' => 64,
					)
				),
				'show_notices' => $this->scst_field( 'boolean', true, __( 'Show notices', 'studiocrest' ), 'switch' ),
			),
			__( 'Client page', 'studiocrest' )
		);
		foreach ( array( 'admin_message', 'admin_tip', 'help_item' ) as $type ) {
			$schemas[ $type ] = $this->scst_object(
				array(
					'content'    => $content,
					'screens'    => $this->scst_screens_field(),
					'expires_at' => $this->scst_field( 'datetime', '', __( 'Expiry in site timezone', 'studiocrest' ), 'datetime' ),
					'order'      => $this->scst_field(
						'integer',
						0,
						__( 'Order', 'studiocrest' ),
						'number',
						array(
							'min' => 0,
							'max' => 999,
						)
					),
					'style'      => $this->scst_field(
						'enum',
						'info',
						__( 'Message style', 'studiocrest' ),
						'select',
						array(
							'options' => array(
								'info'    => __( 'Information', 'studiocrest' ),
								'success' => __( 'Success', 'studiocrest' ),
								'warning' => __( 'Warning', 'studiocrest' ),
							),
						)
					),
				),
				__( 'Client guidance', 'studiocrest' )
			);
		}
		return $schemas;
	}

	/**
	 * Validates related workspace settings without recursive repository reads.
	 *
	 * @since 1.0.0
	 * @param array|WP_Error $candidate Typed section.
	 * @param string         $section Section name without global.
	 * @param string         $context Validation context.
	 * @return array|WP_Error Candidate or concrete error.
	 */
	public function scst_validate_fields( $candidate, $section, $context ) {
		if ( is_wp_error( $candidate ) ) {
			return $candidate; }
		if ( 'uploads' === $section && true === ( $candidate['enabled'] ?? false ) && isset( $candidate['maximum_bytes'] ) ) {
			$server = $this->scst_server_upload_limit();
			if ( 0 < $server && $candidate['maximum_bytes'] > $server ) {
				return new WP_Error( 'scst_upload_ceiling', __( 'Choose an upload limit at or below the actual server maximum.', 'studiocrest' ), array( 'path' => 'global.uploads.maximum_bytes' ) ); }
		}
		if ( 'dashboard' === $section && isset( $candidate['layout'] ) ) {
			$seen = array();
			foreach ( array( 'normal', 'side', 'column3', 'column4' ) as $column ) {
				foreach ( $candidate['layout'][ $column ] ?? array() as $id ) {
					if ( isset( $seen[ $id ] ) || ! preg_match( '/^[a-zA-Z0-9_-]+$/', $id ) ) {
						return new WP_Error( 'scst_layout_invalid', __( 'Each dashboard widget may occupy one position only.', 'studiocrest' ) );
					} $seen[ $id ] = true; }
			}
		}
		if ( 'snippets' === $section && isset( $candidate['toolbar']['css'] ) && ! $this->scst_toolbar_css_valid( $candidate['toolbar']['css'] ) ) {
			return new WP_Error( 'scst_toolbar_scope', __( 'Toolbar CSS must use #wpadminbar descendant selectors. At-rules and sibling selectors are not supported on this surface.', 'studiocrest' ), array( 'path' => 'global.snippets.toolbar.css' ) ); }
		if ( 'snippets' === $section && 'import' === $context ) {
			foreach ( array( 'admin', 'login', 'toolbar' ) as $surface ) {
				if ( isset( $candidate[ $surface ] ) ) {
					$candidate[ $surface ]['js_enabled'] = false; }
			}
			foreach ( $candidate['pages'] ?? array() as $slug => $code ) {
				$candidate['pages'][ $slug ]['js_enabled'] = false; }
		}
		return $candidate;
	}

	/**
	 * Checks subtype-specific references, requirements and timezone expiry.
	 *
	 * @since 1.0.0
	 * @param array|WP_Error $entity Typed owned entity.
	 * @return array|WP_Error Valid entity or rejection.
	 */
	public function scst_validate_entity( $entity ) {
		if ( is_wp_error( $entity ) || ! in_array( $entity['type'], array( 'dashboard_widget', 'admin_page', 'admin_message', 'admin_tip', 'help_item' ), true ) ) {
			return $entity; }
		$data = $entity['data'];
		if ( 'dashboard_widget' === $entity['type'] ) {
			if ( 'youtube' === $data['kind'] && ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $data['youtube_video_id'] ) ) {
				return new WP_Error( 'scst_video_id', __( 'Enter the 11-character YouTube video ID.', 'studiocrest' ) ); }
			if ( 'feed' === $data['kind'] && ( '' === $data['feed_url'] || ! wp_http_validate_url( $data['feed_url'] ) ) ) {
				return new WP_Error( 'scst_feed_url', __( 'Choose a valid public HTTP feed URL.', 'studiocrest' ) ); }
			if ( 'support' === $data['kind'] ) {
				foreach ( array( 'name', 'email', 'subject' ) as $field ) {
					if ( $data[ 'require_' . $field ] && ! $data[ 'show_' . $field ] ) {
						return new WP_Error( 'scst_support_fields', __( 'A required support field must also be visible.', 'studiocrest' ) );
					}
				} if ( $data['autoresponder_enabled'] && ( '' === trim( $data['autoresponder_subject'] ) || '' === trim( $data['autoresponder_message'] ) ) ) {
					return new WP_Error( 'scst_support_reply', __( 'Provide the acknowledgement subject and message.', 'studiocrest' ) ); }
			}
		}
		if ( 'admin_page' === $entity['type'] && ( str_contains( $data['parent'], '://' ) || str_contains( $data['parent'], '#' ) || str_starts_with( $data['parent'], 'scst-page-' ) ) ) {
			return new WP_Error( 'scst_page_parent', __( 'Choose an existing top-level admin menu; client pages cannot parent one another.', 'studiocrest' ) ); }
		if ( ! empty( $data['expires_at'] ) && is_string( $data['expires_at'] ) ) {
			try {
				$expiry                       = new DateTimeImmutable( $data['expires_at'], wp_timezone() );
				$entity['data']['expires_at'] = $expiry->getTimestamp();
			} catch ( Exception $error ) {
				return new WP_Error( 'scst_expiry', __( 'Enter a valid expiry in the site timezone.', 'studiocrest' ) ); }
		}
		return $entity;
	}
}
