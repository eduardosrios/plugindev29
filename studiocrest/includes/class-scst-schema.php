<?php
/**
 * Typed shared fields, sparse patches and portable record validation.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validates trusted module definitions and untrusted configuration values.
 *
 * @since 1.0.0
 */
final class SCST_Schema {
	/**
	 * Trusted definitions, initialized after module registration.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private $scst_fields = null;

	/**
	 * Returns trusted full-path field definitions.
	 *
	 * @since 1.0.0
	 * @return array Module definitions keyed by complete storage path.
	 */
	public function scst_get_field_definitions() {
		if ( null === $this->scst_fields ) {
			$base = array(
				'global.data_policy.uninstall_delete' => array(
					'type'          => 'boolean',
					'default'       => false,
					'label'         => __( 'Delete data on uninstall', 'studiocrest' ),
					'help'          => __( 'Keep data unless deletion is explicitly selected.', 'studiocrest' ),
					'page'          => 'advanced',
					'category'      => 'data',
					'control'       => 'switch',
					'permission'    => 'protected',
					'profile'       => false,
					'user'          => false,
					'import_policy' => 'local',
				),
			);
			/**
			 * Registers native module field definitions.
			 *
			 * @since 1.0.0
			 * @param array $base Field map keyed by canonical path.
			 */
			$fields            = apply_filters( 'scst_field_definitions', $base );
			$this->scst_fields = is_array( $fields ) ? $fields : $base;
		}
		return $this->scst_fields;
	}

	/**
	 * Rebuilds trusted definitions after every available module registers hooks.
	 *
	 * @since 1.0.0
	 * @return array Complete registered field map.
	 */
	public function scst_refresh_field_definitions() {
		$this->scst_fields = null;
		return $this->scst_get_field_definitions();
	}

	/**
	 * Lists glyph identifiers from the supported WordPress Dashicons inventory.
	 *
	 * @since 1.0.0
	 * @return string[] Recognized native icon class names.
	 */
	public static function scst_get_dashicons() {
		return array(
			'dashicons-admin-appearance',
			'dashicons-admin-collapse',
			'dashicons-admin-comments',
			'dashicons-admin-customizer',
			'dashicons-admin-generic',
			'dashicons-admin-home',
			'dashicons-admin-links',
			'dashicons-admin-media',
			'dashicons-admin-multisite',
			'dashicons-admin-network',
			'dashicons-admin-page',
			'dashicons-admin-plugins',
			'dashicons-admin-post',
			'dashicons-admin-settings',
			'dashicons-admin-site',
			'dashicons-admin-site-alt',
			'dashicons-admin-site-alt2',
			'dashicons-admin-site-alt3',
			'dashicons-admin-tools',
			'dashicons-admin-users',
			'dashicons-airplane',
			'dashicons-album',
			'dashicons-align-center',
			'dashicons-align-full-width',
			'dashicons-align-left',
			'dashicons-align-none',
			'dashicons-align-pull-left',
			'dashicons-align-pull-right',
			'dashicons-align-right',
			'dashicons-align-wide',
			'dashicons-amazon',
			'dashicons-analytics',
			'dashicons-archive',
			'dashicons-arrow-down',
			'dashicons-arrow-down-alt',
			'dashicons-arrow-down-alt2',
			'dashicons-arrow-left',
			'dashicons-arrow-left-alt',
			'dashicons-arrow-left-alt2',
			'dashicons-arrow-right',
			'dashicons-arrow-right-alt',
			'dashicons-arrow-right-alt2',
			'dashicons-arrow-up',
			'dashicons-arrow-up-alt',
			'dashicons-arrow-up-alt2',
			'dashicons-arrow-up-duplicate',
			'dashicons-art',
			'dashicons-awards',
			'dashicons-backup',
			'dashicons-bank',
			'dashicons-beer',
			'dashicons-bell',
			'dashicons-block-default',
			'dashicons-book',
			'dashicons-book-alt',
			'dashicons-buddicons-activity',
			'dashicons-buddicons-bbpress-logo',
			'dashicons-buddicons-buddypress-logo',
			'dashicons-buddicons-community',
			'dashicons-buddicons-forums',
			'dashicons-buddicons-friends',
			'dashicons-buddicons-groups',
			'dashicons-buddicons-pm',
			'dashicons-buddicons-replies',
			'dashicons-buddicons-topics',
			'dashicons-buddicons-tracking',
			'dashicons-building',
			'dashicons-businessman',
			'dashicons-businessperson',
			'dashicons-businesswoman',
			'dashicons-button',
			'dashicons-calculator',
			'dashicons-calendar',
			'dashicons-calendar-alt',
			'dashicons-camera',
			'dashicons-camera-alt',
			'dashicons-car',
			'dashicons-carrot',
			'dashicons-cart',
			'dashicons-category',
			'dashicons-chart-area',
			'dashicons-chart-bar',
			'dashicons-chart-line',
			'dashicons-chart-pie',
			'dashicons-clipboard',
			'dashicons-clock',
			'dashicons-cloud',
			'dashicons-cloud-saved',
			'dashicons-cloud-upload',
			'dashicons-code-standards',
			'dashicons-coffee',
			'dashicons-color-picker',
			'dashicons-columns',
			'dashicons-controls-back',
			'dashicons-controls-forward',
			'dashicons-controls-pause',
			'dashicons-controls-play',
			'dashicons-controls-repeat',
			'dashicons-controls-skipback',
			'dashicons-controls-skipforward',
			'dashicons-controls-volumeoff',
			'dashicons-controls-volumeon',
			'dashicons-cover-image',
			'dashicons-dashboard',
			'dashicons-database',
			'dashicons-database-add',
			'dashicons-database-export',
			'dashicons-database-import',
			'dashicons-database-remove',
			'dashicons-database-view',
			'dashicons-desktop',
			'dashicons-dismiss',
			'dashicons-download',
			'dashicons-drumstick',
			'dashicons-edit',
			'dashicons-edit-large',
			'dashicons-edit-page',
			'dashicons-editor-aligncenter',
			'dashicons-editor-alignleft',
			'dashicons-editor-alignright',
			'dashicons-editor-bold',
			'dashicons-editor-break',
			'dashicons-editor-code',
			'dashicons-editor-code-duplicate',
			'dashicons-editor-contract',
			'dashicons-editor-customchar',
			'dashicons-editor-distractionfree',
			'dashicons-editor-expand',
			'dashicons-editor-help',
			'dashicons-editor-indent',
			'dashicons-editor-insertmore',
			'dashicons-editor-italic',
			'dashicons-editor-justify',
			'dashicons-editor-kitchensink',
			'dashicons-editor-ltr',
			'dashicons-editor-ol',
			'dashicons-editor-ol-rtl',
			'dashicons-editor-outdent',
			'dashicons-editor-paragraph',
			'dashicons-editor-paste-text',
			'dashicons-editor-paste-word',
			'dashicons-editor-quote',
			'dashicons-editor-removeformatting',
			'dashicons-editor-rtl',
			'dashicons-editor-spellcheck',
			'dashicons-editor-strikethrough',
			'dashicons-editor-table',
			'dashicons-editor-textcolor',
			'dashicons-editor-ul',
			'dashicons-editor-underline',
			'dashicons-editor-unlink',
			'dashicons-editor-video',
			'dashicons-ellipsis',
			'dashicons-email',
			'dashicons-email-alt',
			'dashicons-email-alt2',
			'dashicons-embed-audio',
			'dashicons-embed-generic',
			'dashicons-embed-photo',
			'dashicons-embed-post',
			'dashicons-embed-video',
			'dashicons-excerpt-view',
			'dashicons-exerpt-view',
			'dashicons-exit',
			'dashicons-external',
			'dashicons-facebook',
			'dashicons-facebook-alt',
			'dashicons-feedback',
			'dashicons-filter',
			'dashicons-flag',
			'dashicons-food',
			'dashicons-format-aside',
			'dashicons-format-audio',
			'dashicons-format-chat',
			'dashicons-format-gallery',
			'dashicons-format-image',
			'dashicons-format-links',
			'dashicons-format-quote',
			'dashicons-format-standard',
			'dashicons-format-status',
			'dashicons-format-video',
			'dashicons-forms',
			'dashicons-fullscreen-alt',
			'dashicons-fullscreen-exit-alt',
			'dashicons-games',
			'dashicons-google',
			'dashicons-googleplus',
			'dashicons-grid-view',
			'dashicons-groups',
			'dashicons-hammer',
			'dashicons-heading',
			'dashicons-heart',
			'dashicons-hidden',
			'dashicons-hourglass',
			'dashicons-html',
			'dashicons-id',
			'dashicons-id-alt',
			'dashicons-image-crop',
			'dashicons-image-filter',
			'dashicons-image-flip-horizontal',
			'dashicons-image-flip-vertical',
			'dashicons-image-rotate',
			'dashicons-image-rotate-left',
			'dashicons-image-rotate-right',
			'dashicons-images-alt',
			'dashicons-images-alt2',
			'dashicons-index-card',
			'dashicons-info',
			'dashicons-info-outline',
			'dashicons-insert',
			'dashicons-insert-after',
			'dashicons-insert-before',
			'dashicons-instagram',
			'dashicons-laptop',
			'dashicons-layout',
			'dashicons-leftright',
			'dashicons-lightbulb',
			'dashicons-linkedin',
			'dashicons-list-view',
			'dashicons-location',
			'dashicons-location-alt',
			'dashicons-lock',
			'dashicons-lock-duplicate',
			'dashicons-marker',
			'dashicons-media-archive',
			'dashicons-media-audio',
			'dashicons-media-code',
			'dashicons-media-default',
			'dashicons-media-document',
			'dashicons-media-interactive',
			'dashicons-media-spreadsheet',
			'dashicons-media-text',
			'dashicons-media-video',
			'dashicons-megaphone',
			'dashicons-menu',
			'dashicons-menu-alt',
			'dashicons-menu-alt2',
			'dashicons-menu-alt3',
			'dashicons-microphone',
			'dashicons-migrate',
			'dashicons-minus',
			'dashicons-money',
			'dashicons-money-alt',
			'dashicons-move',
			'dashicons-nametag',
			'dashicons-networking',
			'dashicons-no',
			'dashicons-no-alt',
			'dashicons-open-folder',
			'dashicons-palmtree',
			'dashicons-paperclip',
			'dashicons-pdf',
			'dashicons-performance',
			'dashicons-pets',
			'dashicons-phone',
			'dashicons-pinterest',
			'dashicons-playlist-audio',
			'dashicons-playlist-video',
			'dashicons-plugins-checked',
			'dashicons-plus',
			'dashicons-plus-alt',
			'dashicons-plus-alt2',
			'dashicons-podio',
			'dashicons-portfolio',
			'dashicons-post-status',
			'dashicons-post-trash',
			'dashicons-pressthis',
			'dashicons-printer',
			'dashicons-privacy',
			'dashicons-products',
			'dashicons-randomize',
			'dashicons-reddit',
			'dashicons-redo',
			'dashicons-remove',
			'dashicons-rest-api',
			'dashicons-rss',
			'dashicons-saved',
			'dashicons-schedule',
			'dashicons-screenoptions',
			'dashicons-search',
			'dashicons-share',
			'dashicons-share-alt',
			'dashicons-share-alt2',
			'dashicons-share1',
			'dashicons-shield',
			'dashicons-shield-alt',
			'dashicons-shortcode',
			'dashicons-slides',
			'dashicons-smartphone',
			'dashicons-smiley',
			'dashicons-sort',
			'dashicons-sos',
			'dashicons-spotify',
			'dashicons-star-empty',
			'dashicons-star-filled',
			'dashicons-star-half',
			'dashicons-sticky',
			'dashicons-store',
			'dashicons-superhero',
			'dashicons-superhero-alt',
			'dashicons-table-col-after',
			'dashicons-table-col-before',
			'dashicons-table-col-delete',
			'dashicons-table-row-after',
			'dashicons-table-row-before',
			'dashicons-table-row-delete',
			'dashicons-tablet',
			'dashicons-tag',
			'dashicons-tagcloud',
			'dashicons-testimonial',
			'dashicons-text',
			'dashicons-text-page',
			'dashicons-thumbs-down',
			'dashicons-thumbs-up',
			'dashicons-tickets',
			'dashicons-tickets-alt',
			'dashicons-tide',
			'dashicons-translation',
			'dashicons-trash',
			'dashicons-twitch',
			'dashicons-twitter',
			'dashicons-twitter-alt',
			'dashicons-undo',
			'dashicons-universal-access',
			'dashicons-universal-access-alt',
			'dashicons-unlock',
			'dashicons-update',
			'dashicons-update-alt',
			'dashicons-upload',
			'dashicons-vault',
			'dashicons-video-alt',
			'dashicons-video-alt2',
			'dashicons-video-alt3',
			'dashicons-visibility',
			'dashicons-warning',
			'dashicons-welcome-add-page',
			'dashicons-welcome-comments',
			'dashicons-welcome-edit-page',
			'dashicons-welcome-learn-more',
			'dashicons-welcome-view-site',
			'dashicons-welcome-widgets-menus',
			'dashicons-welcome-write-blog',
			'dashicons-whatsapp',
			'dashicons-wordpress',
			'dashicons-wordpress-alt',
			'dashicons-xing',
			'dashicons-yes',
			'dashicons-yes-alt',
			'dashicons-youtube',
		);
	}

	/**
	 * Builds defaults while retaining the actual registered role order.
	 *
	 * @since 1.0.0
	 * @return array Complete empty configuration with typed defaults.
	 */
	public function scst_defaults() {
		$config = array(
			'schema_version' => 1,
			'revision'       => 0,
			'modules'        => array_fill_keys( array( 'branding', 'navigation', 'login', 'workspace', 'mail', 'public_modes', 'portability' ), true ),
			'global'         => array(),
			'role_profiles'  => array(),
			'role_priority'  => array_keys( wp_roles()->roles ),
			'redirects'      => array(
				'login'  => array(),
				'logout' => array(),
			),
			'entities'       => array(),
			'presets'        => array(),
		);
		foreach ( $this->scst_get_field_definitions() as $path => $definition ) {
			if ( is_string( $path ) && str_starts_with( $path, 'global.' ) && is_array( $definition ) && array_key_exists( 'default', $definition ) ) {
				self::scst_set_path( $config, $path, $definition['default'] );
			}
		}
		return $config;
	}

	/**
	 * Reads a nested path without confusing absent values and false.
	 *
	 * @since 1.0.0
	 * @param array  $values Nested values.
	 * @param string $path Dotted path.
	 * @param mixed  $fallback Optional. Value when absent. Default null.
	 * @return mixed Stored value or fallback.
	 */
	public static function scst_get_path( array $values, $path, $fallback = null ) {
		$value = $values;
		foreach ( explode( '.', $path ) as $part ) {
			if ( ! is_array( $value ) || ! array_key_exists( $part, $value ) ) {
				return $fallback;
			}
			$value = $value[ $part ];
		}
		return $value;
	}

	/**
	 * Assigns one nested setting path.
	 *
	 * @since 1.0.0
	 * @param array  $values Nested destination, modified in place.
	 * @param string $path Dotted path.
	 * @param mixed  $value Typed value to assign.
	 */
	public static function scst_set_path( array &$values, $path, $value ) {
		$cursor =& $values;
		$parts  = explode( '.', $path );
		foreach ( $parts as $part ) {
			if ( ! isset( $cursor[ $part ] ) || ! is_array( $cursor[ $part ] ) ) {
				$cursor[ $part ] = array();
			}
			$cursor =& $cursor[ $part ];
		}
		$cursor = $value;
	}

	/**
	 * Removes one explicit sparse override without changing sibling values.
	 *
	 * @since 1.0.0
	 * @param array  $values Sparse section map, modified in place.
	 * @param string $path Section-relative dotted path without global prefix.
	 */
	public static function scst_remove_path( array &$values, $path ) {
		$parts = explode( '.', $path );
		$key   = array_shift( $parts );
		if ( array() === $parts ) {
			unset( $values[ $key ] );
			return;
		}
		if ( isset( $values[ $key ] ) && is_array( $values[ $key ] ) ) {
			self::scst_remove_path( $values[ $key ], implode( '.', $parts ) );
			if ( array() === $values[ $key ] ) {
				unset( $values[ $key ] );
			}
		}
	}

	/**
	 * Merges named objects while replacing ordered or intentionally empty arrays.
	 *
	 * @since 1.0.0
	 * @param array $base Inherited object.
	 * @param array $patch Sparse override.
	 * @return array Merged value.
	 */
	public static function scst_merge( array $base, array $patch ) {
		if ( array() === $patch || array_is_list( $patch ) || array_is_list( $base ) ) {
			return $patch;
		}
		foreach ( $patch as $key => $value ) {
			$base[ $key ] = is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) ? self::scst_merge( $base[ $key ], $value ) : $value;
		}
		return $base;
	}

	/**
	 * Creates a field-specific translated validation error.
	 *
	 * @since 1.0.0
	 * @param string $path Invalid field path.
	 * @return WP_Error Error containing the actual field identity.
	 */
	private function scst_invalid( $path ) {
		return new WP_Error( 'scst_invalid_field', __( 'A setting has an invalid value.', 'studiocrest' ), array( 'path' => $path ) );
	}

	/**
	 * Validates one registered field against its native definition.
	 *
	 * @since 1.0.0
	 * @param string $path Complete registered field path.
	 * @param mixed  $value Already unslashed submitted value.
	 * @param string $context Optional. Save, profile, user, import or preset. Default save.
	 * @return mixed|WP_Error Canonical field value or rejection.
	 */
	public function scst_validate_field( $path, $value, $context = 'save' ) {
		$fields = $this->scst_get_field_definitions();
		if ( ! isset( $fields[ $path ] ) || ! is_array( $fields[ $path ] ) ) {
			return $this->scst_invalid( $path );
		}
		return $this->scst_validate_value( $value, $fields[ $path ], $path, $context );
	}

	/**
	 * Decodes controlled unslashed form values through the trusted field map.
	 *
	 * @since 1.0.0
	 * @param array  $values Nested native form values without an outer global key.
	 * @param string $section Optional. Global section path. Default global.
	 * @return array|WP_Error Canonical validated section or rejection.
	 */
	public function scst_decode_form_values( array $values, $section = 'global' ) {
		$path    = in_array( $section, array( 'global', 'redirects' ), true ) || str_starts_with( $section, 'global.' ) || str_starts_with( $section, 'redirects.' ) ? $section : 'global.' . $section;
		$decoded = $this->scst_decode_tree( $values, $path );
		return is_wp_error( $decoded ) ? $decoded : $this->scst_validate_section( $section, $decoded );
	}

	/**
	 * Finds definitions while rejecting unknown submitted setting paths.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Nested native form value.
	 * @param string $path Current trusted path.
	 * @return mixed|WP_Error Decoded typed value or rejection.
	 */
	private function scst_decode_tree( $value, $path ) {
		$fields = $this->scst_get_field_definitions();
		if ( isset( $fields[ $path ] ) ) {
			return $this->scst_decode_value( $value, $fields[ $path ], $path );
		}
		if ( ! is_array( $value ) ) {
			return $this->scst_invalid( $path );
		}
		$result = array();
		foreach ( $value as $key => $item ) {
			$child_path = $path . '.' . $key;
			$known      = false;
			foreach ( array_keys( $fields ) as $registered ) {
				if ( $registered === $child_path || str_starts_with( $registered, $child_path . '.' ) ) {
					$known = true;
					break;
				}
			}
			if ( ! $known ) {
				return $this->scst_invalid( $child_path );
			}
			$decoded = $this->scst_decode_tree( $item, $child_path );
			if ( is_wp_error( $decoded ) ) {
				return $decoded;
			}
			$result[ $key ] = $decoded;
		}
		return $result;
	}

	/**
	 * Converts only strict native representations, preserving literal strings.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Already unslashed form value.
	 * @param array  $definition Trusted scalar or compound definition.
	 * @param string $path Error location.
	 * @return mixed|WP_Error Typed value or rejection.
	 */
	public function scst_decode_value( $value, array $definition, $path ) {
		$type = $definition['type'] ?? '';
		if ( 'boolean' === $type ) {
			if ( is_bool( $value ) ) {
				return $value;
			}
			if ( in_array( $value, array( '0', '1', 0, 1 ), true ) ) {
				return '1' === (string) $value;
			}
			return $this->scst_invalid( $path );
		}
		if ( 'integer' === $type && isset( $definition['display_scale'] ) ) {
			$scale = $definition['display_scale'];
			if ( ! is_int( $scale ) || 1 > $scale || ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) || ! preg_match( '/^-?(?:0|[1-9][0-9]*)(?:[.][0-9]+)?$/D', (string) $value ) ) {
				return $this->scst_invalid( $path );
			}
			$scaled = (float) $value * $scale;
			if ( ! is_finite( $scaled ) || $scaled > PHP_INT_MAX || $scaled < PHP_INT_MIN || floor( $scaled ) !== $scaled ) {
				return $this->scst_invalid( $path );
			}
			return (int) $scaled;
		}
		if ( 'integer' === $type ) {
			if ( is_int( $value ) ) {
				return $value;
			}
			if ( is_string( $value ) && preg_match( '/^-?(?:0|[1-9][0-9]*)$/D', $value ) && (string) (int) $value === $value ) {
				return (int) $value;
			}
			return $this->scst_invalid( $path );
		}
		if ( 'number' === $type ) {
			if ( is_int( $value ) || is_float( $value ) ) {
				return $value;
			}
			return is_string( $value ) && preg_match( '/^-?(?:0|[1-9][0-9]*)(?:[.][0-9]+)?$/D', $value ) && is_finite( (float) $value ) ? (float) $value : $this->scst_invalid( $path );
		}
		if ( in_array( $type, array( 'object', 'list', 'map', 'media', 'icon', 'source', 'roles', 'users' ), true ) ) {
			if ( ! is_array( $value ) || ( in_array( $type, array( 'list', 'roles', 'users' ), true ) && ! array_is_list( $value ) ) ) {
				return $this->scst_invalid( $path );
			}
			if ( 'media' === $type ) {
				$definition['properties'] = array(
					'id'   => array( 'type' => 'integer' ),
					'url'  => array( 'type' => 'url' ),
					'mime' => array( 'type' => 'string' ),
					'file' => array( 'type' => 'string' ),
				);
			} elseif ( 'icon' === $type ) {
				$definition['properties'] = array(
					'type'  => array( 'type' => 'string' ),
					'name'  => array( 'type' => 'string' ),
					'media' => array( 'type' => 'media' ),
				);
			} elseif ( 'source' === $type ) {
				$definition['properties'] = array( 'post_id' => array( 'type' => 'integer' ) );
			}
			$properties = $definition['properties'] ?? array();
			if ( isset( $definition['discriminator'], $definition['variants'] ) ) {
				$variant = $value[ $definition['discriminator'] ] ?? null;
				if ( ! is_string( $variant ) || ! isset( $definition['variants'][ $variant ] ) ) {
					return $this->scst_invalid( $path );
				}
				$properties = array_merge( $properties, $definition['variants'][ $variant ] );
			}
			$result = array();
			foreach ( $value as $key => $item ) {
				if ( in_array( $type, array( 'object', 'media', 'icon', 'source' ), true ) ) {
					if ( ! isset( $properties[ $key ] ) ) {
						return $this->scst_invalid( $path . '.' . $key );
					}
					$child = $properties[ $key ];
				} elseif ( in_array( $type, array( 'roles', 'users' ), true ) ) {
					$child = array( 'type' => 'users' === $type ? 'integer' : 'string' );
				} else {
					$child = 'list' === $type ? ( $definition['items'] ?? array() ) : ( $definition['values'] ?? array() );
				}
				$decoded = $this->scst_decode_value( $item, $child, $path . '.' . $key );
				if ( is_wp_error( $decoded ) ) {
					return $decoded;
				}
				$result[ $key ] = $decoded;
			}
			return $result;
		}
		return is_string( $value ) || ( null === $value && true === ( $definition['nullable'] ?? false ) ) ? $value : $this->scst_invalid( $path );
	}

	/**
	 * Validates a value using a scalar or compound child definition.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Actual value, including false and empty strings.
	 * @param array  $definition Trusted module schema.
	 * @param string $path Error location.
	 * @param string $context Validation context.
	 * @return mixed|WP_Error Validated value or rejection.
	 */
	public function scst_validate_value( $value, array $definition, $path, $context = 'save' ) {
		$type = isset( $definition['type'] ) ? $definition['type'] : '';
		if ( in_array( $context, array( 'profile', 'user' ), true ) && true !== ( $definition[ $context ] ?? false ) ) {
			return $this->scst_invalid( $path );
		}
		if ( null === $value && true === ( $definition['nullable'] ?? false ) ) {
			return null;
		}
		if ( 'boolean' === $type ) {
			return is_bool( $value ) ? $value : $this->scst_invalid( $path );
		}
		if ( in_array( $type, array( 'integer', 'number' ), true ) ) {
			if ( ( 'integer' === $type && ! is_int( $value ) ) || ( 'number' === $type && ! is_int( $value ) && ! is_float( $value ) ) || ! is_finite( (float) $value ) ) {
				return $this->scst_invalid( $path );
			}
			if ( ( isset( $definition['min'] ) && $value < $definition['min'] ) || ( isset( $definition['max'] ) && $value > $definition['max'] ) ) {
				return $this->scst_invalid( $path );
			}
			if ( isset( $definition['step'] ) && 0 < $definition['step'] ) {
				$base    = $definition['min'] ?? 0;
				$step    = $definition['step'];
				$steps   = ( $value - $base ) / $step;
				$aligned = $base + round( $steps ) * $step;
				// Bound floating-point cancellation to a tiny fraction of one allowed step.
				$tolerance = min( $step * 0.00001, PHP_FLOAT_EPSILON * 8 * max( 1.0, abs( $value ), abs( $base ), abs( $aligned ) ) );
				if ( ! is_finite( $steps ) || abs( $value - $aligned ) > $tolerance ) {
					return $this->scst_invalid( $path );
				}
			}
			return $value;
		}
		if ( in_array( $type, array( 'object', 'list', 'map' ), true ) ) {
			return $this->scst_validate_compound( $value, $definition, $path, $context );
		}
		if ( in_array( $type, array( 'roles', 'users' ), true ) ) {
			if ( ! is_array( $value ) || ! array_is_list( $value ) ) {
				return $this->scst_invalid( $path );
			}
			foreach ( $value as $identity ) {
				if ( ( 'roles' === $type && ( ! is_string( $identity ) || ! wp_roles()->is_role( $identity ) ) ) || ( 'users' === $type && ( ! is_int( $identity ) || 1 > $identity || ! get_userdata( $identity ) ) ) ) {
					return $this->scst_invalid( $path );
				}
			}
			return array_values( array_unique( $value ) );
		}
		if ( 'media' === $type ) {
			return $this->scst_validate_media( $value, $definition, $path, $context );
		}
		if ( 'icon' === $type ) {
			if ( ! is_array( $value ) || array_diff( array_keys( $value ), array( 'type', 'name', 'media' ) ) || ! in_array( $value['type'] ?? '', array( 'dashicon', 'media' ), true ) || ! is_string( $value['name'] ?? null ) || ( '' !== $value['name'] && ! in_array( $value['name'], self::scst_get_dashicons(), true ) ) ) {
				return $this->scst_invalid( $path );
			}
			$media = $this->scst_validate_media( $value['media'] ?? null, array( 'mime_types' => array( 'image/png', 'image/jpeg', 'image/gif', 'image/webp' ) ), $path . '.media', $context );
			if ( is_wp_error( $media ) ) {
				return $media;
			}
			// An empty Dashicon and empty media preserve the registered icon; active media requires an image.
			if ( ( 'dashicon' === $value['type'] && '' === $value['name'] && 0 !== $media['id'] ) || ( 'media' === $value['type'] && 0 === $media['id'] ) ) {
				return $this->scst_invalid( $path );
			}
			$value['media'] = $media;
			return $value;
		}
		if ( 'datetime' === $type && is_int( $value ) ) {
			return 0 <= $value ? $value : $this->scst_invalid( $path );
		}
		if ( 'source' === $type ) {
			if ( ! is_array( $value ) || array( 'post_id' ) !== array_keys( $value ) ) {
				return $this->scst_invalid( $path );
			}
			$id = $value['post_id'] ?? 0;
			if ( ! is_int( $id ) || 0 > $id ) {
				return $this->scst_invalid( $path );
			}
			if ( 0 < $id ) {
				$post = get_post( $id );
				if ( ! $post || 'page' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
					return $this->scst_invalid( $path );
				}
			}
			return $value;
		}
		if ( ! is_string( $value ) || str_contains( $value, chr( 0 ) ) || ( isset( $definition['max_length'] ) && strlen( $value ) > $definition['max_length'] ) ) {
			return $this->scst_invalid( $path );
		}
		if ( 'enum' === $type ) {
			return isset( $definition['options'] ) && array_key_exists( $value, $definition['options'] ) ? $value : $this->scst_invalid( $path );
		}
		if ( 'email' === $type ) {
			return '' === $value || is_email( $value ) ? $value : $this->scst_invalid( $path );
		}
		if ( 'url' === $type ) {
			if ( '' === $value ) {
				return '';
			}
			$scheme = wp_parse_url( $value, PHP_URL_SCHEME );
			if ( false === $scheme || ( null !== $scheme && ! in_array( strtolower( $scheme ), array( 'http', 'https' ), true ) ) || str_starts_with( $value, '//' ) || preg_match( '/[\r\n]/', $value ) ) {
				return $this->scst_invalid( $path );
			}
			return esc_url_raw( $value, array( 'http', 'https' ) );
		}
		if ( 'color' === $type ) {
			return '' === $value || 'transparent' === $value || preg_match( '/^#(?:[a-f0-9]{3}|[a-f0-9]{6}|[a-f0-9]{8})$/i', $value ) ? $value : $this->scst_invalid( $path );
		}
		if ( 'time' === $type ) {
			return preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $value ) ? $value : $this->scst_invalid( $path );
		}
		if ( 'datetime' === $type ) {
			return '' === $value || false !== strtotime( $value ) ? $value : $this->scst_invalid( $path );
		}
		if ( in_array( $type, array( 'css', 'javascript' ), true ) ) {
			return $value;
		}
		if ( 'html' === $type ) {
			return wp_kses_post( $value );
		}
		if ( 'text' === $type ) {
			return sanitize_textarea_field( $value );
		}
		return 'string' === $type ? sanitize_text_field( $value ) : $this->scst_invalid( $path );
	}

	/**
	 * Validates object properties, ordered lists and keyed maps.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Submitted structure.
	 * @param array  $definition Compound definition.
	 * @param string $path Error location.
	 * @param string $context Validation context.
	 * @return array|WP_Error Canonical structure or rejection.
	 */
	private function scst_validate_compound( $value, array $definition, $path, $context ) {
		if ( ! is_array( $value ) ) {
			return $this->scst_invalid( $path );
		}
		$type = $definition['type'];
		if ( ( 'list' === $type && ! array_is_list( $value ) ) || ( isset( $definition['min_items'] ) && count( $value ) < $definition['min_items'] ) || ( isset( $definition['max_items'] ) && count( $value ) > $definition['max_items'] ) ) {
			return $this->scst_invalid( $path );
		}
		$properties = $definition['properties'] ?? array();
		if ( isset( $definition['discriminator'], $definition['variants'] ) ) {
			$variant = $value[ $definition['discriminator'] ] ?? null;
			if ( ! is_string( $variant ) || ! isset( $definition['variants'][ $variant ] ) ) {
				return $this->scst_invalid( $path );
			}
			$properties = array_merge( $properties, $definition['variants'][ $variant ] );
		}
		$result = array();
		foreach ( $value as $key => $item ) {
			if ( 'object' === $type ) {
				if ( ! isset( $properties[ $key ] ) ) {
					return $this->scst_invalid( $path . '.' . $key );
				}
				$child = $properties[ $key ];
			} else {
				$child = 'list' === $type ? ( $definition['items'] ?? array() ) : ( $definition['values'] ?? array() );
				if ( 'map' === $type && isset( $definition['keys']['options'] ) && ! in_array( $key, $definition['keys']['options'], true ) ) {
					return $this->scst_invalid( $path );
				}
				if ( 'map' === $type && isset( $definition['keys']['pattern'] ) && ! preg_match( $definition['keys']['pattern'], (string) $key ) ) {
					return $this->scst_invalid( $path );
				}
			}
			if ( in_array( $context, array( 'profile', 'user' ), true ) ) {
				$child[ $context ] = $child[ $context ] ?? ( $definition[ $context ] ?? false );
			}
			$checked = $this->scst_validate_value( $item, $child, $path . '.' . $key, $context );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
			$result[ $key ] = $checked;
		}
		if ( 'object' === $type && ! in_array( $context, array( 'profile', 'user' ), true ) ) {
			foreach ( $properties as $key => $child ) {
				if ( ! array_key_exists( $key, $result ) && array_key_exists( 'default', $child ) ) {
					$result[ $key ] = $child['default'];
				} elseif ( ! array_key_exists( $key, $result ) && true === ( $child['required'] ?? false ) ) {
					return $this->scst_invalid( $path . '.' . $key );
				}
			}
		}
		return $result;
	}

	/**
	 * Validates a nested settings section or sparse profile patch.
	 *
	 * @since 1.0.0
	 * @param string $section Global path or root collection.
	 * @param mixed  $value Submitted typed section.
	 * @param string $context Optional. Validation scope. Default save.
	 * @return mixed|WP_Error Valid section or error.
	 */
	public function scst_validate_section( $section, $value, $context = 'save' ) {
		if ( ! is_string( $section ) || ! is_array( $value ) ) {
			return $this->scst_invalid( (string) $section );
		}
		$path = in_array( $section, array( 'global', 'redirects' ), true ) || str_starts_with( $section, 'global.' ) || str_starts_with( $section, 'redirects.' ) ? $section : 'global.' . $section;
		if ( 'redirects' === $path ) {
			$valid = $this->scst_validate_redirects( $value );
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
			$fields = $this->scst_get_field_definitions();
			foreach ( $value as $event => $rules ) {
				if ( isset( $fields[ 'redirects.' . $event ] ) ) {
					$rules = $this->scst_validate_field( 'redirects.' . $event, $rules, $context );
					if ( is_wp_error( $rules ) ) {
						return $rules;
					}
					$value[ $event ] = $rules;
				}
			}
			return apply_filters( 'scst_validate_section', $value, 'redirects', $context );
		}
		$checked = $this->scst_validate_tree( $value, $path, $context );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		if ( 'global' === $path ) {
			foreach ( $checked as $group => $section_value ) {
				$section_checked = apply_filters( 'scst_validate_section', $section_value, $group, $context );
				if ( is_wp_error( $section_checked ) ) {
					return $section_checked;
				}
				$checked[ $group ] = $section_checked;
			}
			return $checked;
		}
		$section = str_starts_with( $path, 'global.' ) ? substr( $path, 7 ) : $path;
		/**
		 * Applies a module's additional cross-field validation.
		 *
		 * @since 1.0.0
		 * @param array|WP_Error $checked Typed candidate.
		 * @param string        $section Actual requested section.
		 * @param string        $context Save or import context.
		 */
		return apply_filters( 'scst_validate_section', $checked, $section, $context );
	}

	/**
	 * Validates known paths without filling sparse patch keys.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Nested candidate.
	 * @param string $path Current global path.
	 * @param string $context Validation context.
	 * @return mixed|WP_Error Valid tree or rejection.
	 */
	private function scst_validate_tree( $value, $path, $context ) {
		$fields = $this->scst_get_field_definitions();
		if ( isset( $fields[ $path ] ) ) {
			return $this->scst_validate_field( $path, $value, $context );
		}
		if ( ! is_array( $value ) ) {
			return $this->scst_invalid( $path );
		}
		$result = array();
		foreach ( $value as $key => $item ) {
			$child_path = $path . '.' . $key;
			$known      = isset( $fields[ $child_path ] );
			foreach ( array_keys( $fields ) as $registered ) {
				if ( str_starts_with( $registered, $child_path . '.' ) ) {
					$known = true;
					break;
				}
			}
			if ( ! $known ) {
				return $this->scst_invalid( $child_path );
			}
			$checked = $this->scst_validate_tree( $item, $child_path, $context );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
			$result[ $key ] = $checked;
		}
		return $result;
	}

	/**
	 * Validates all selected records before any configuration commit.
	 *
	 * @since 1.0.0
	 * @param array  $candidate Complete candidate document.
	 * @param string $context Optional. Save, import or preset. Default save.
	 * @return array|WP_Error Canonical document or rejection.
	 */
	public function scst_validate_config( array $candidate, $context = 'save' ) {
		$defaults = $this->scst_defaults();
		if ( array_diff( array_keys( $candidate ), array_keys( $defaults ) ) || 1 !== ( $candidate['schema_version'] ?? null ) || ! isset( $candidate['revision'] ) || ! is_int( $candidate['revision'] ) || 0 > $candidate['revision'] ) {
			return $this->scst_invalid( 'schema_version' );
		}
		foreach ( array( 'modules', 'global', 'role_profiles', 'role_priority', 'redirects', 'entities', 'presets' ) as $key ) {
			if ( ! isset( $candidate[ $key ] ) || ! is_array( $candidate[ $key ] ) ) {
				return $this->scst_invalid( $key );
			}
		}
		foreach ( $candidate['modules'] as $key => $enabled ) {
			if ( ! array_key_exists( $key, $defaults['modules'] ) || ! is_bool( $enabled ) ) {
				return $this->scst_invalid( 'modules.' . $key );
			}
		}
		$global = $this->scst_validate_section( 'global', $candidate['global'], $context );
		if ( is_wp_error( $global ) ) {
			return $global;
		}
		$candidate['global'] = $global;
		foreach ( $candidate['role_profiles'] as $role => $profile ) {
			if ( ! wp_roles()->is_role( $role ) || ! is_array( $profile ) || ! is_bool( $profile['enabled'] ?? null ) || ! is_array( $profile['patch'] ?? null ) || array_diff( array_keys( $profile ), array( 'enabled', 'patch' ) ) ) {
				return $this->scst_invalid( 'role_profiles.' . $role );
			}
			$patch = $this->scst_validate_section( 'global', $profile['patch'], 'profile' );
			if ( is_wp_error( $patch ) ) {
				return $patch;
			}
			if ( array() !== $patch ) {
				$effective = $this->scst_validate_section( 'global', self::scst_merge( $candidate['global'], $patch ), 'save' );
				if ( is_wp_error( $effective ) ) {
					return $effective;
				}
			}
			$candidate['role_profiles'][ $role ]['patch'] = $patch;
		}
		if ( ! array_is_list( $candidate['role_priority'] ) || count( array_unique( $candidate['role_priority'] ) ) !== count( $candidate['role_priority'] ) ) {
			return $this->scst_invalid( 'role_priority' );
		}
		foreach ( $candidate['role_priority'] as $role ) {
			if ( ! is_string( $role ) || ! wp_roles()->is_role( $role ) ) {
				return $this->scst_invalid( 'role_priority' );
			}
		}
		$rules = $this->scst_validate_section( 'redirects', $candidate['redirects'], $context );
		if ( is_wp_error( $rules ) ) {
			return $rules;
		}
		$candidate['redirects'] = $rules;
		foreach ( $candidate['entities'] as $id => $entity ) {
			$checked = $this->scst_validate_entity( $entity );
			if ( is_wp_error( $checked ) || ( $entity['id'] ?? null ) !== $id ) {
				return is_wp_error( $checked ) ? $checked : $this->scst_invalid( 'entities' );
			}
			$candidate['entities'][ $id ] = $checked;
		}
		$identities = array();
		foreach ( $candidate['entities'] as $entity ) {
			$identity = $entity['type'] . ':' . $entity['slug'];
			if ( isset( $identities[ $identity ] ) ) {
				return $this->scst_invalid( 'entities.' . $identity );
			}
			$identities[ $identity ] = true;
		}
		$preset_slugs = array();
		foreach ( $candidate['presets'] as $id => $preset ) {
			if ( ! wp_is_uuid( $id ) || ! is_array( $preset ) || array_diff( array_keys( $preset ), array( 'slug', 'name', 'sections', 'payload', 'schema_version' ) ) || 1 !== ( $preset['schema_version'] ?? null ) || ! is_string( $preset['slug'] ?? null ) || '' === $preset['slug'] || sanitize_title( $preset['slug'] ) !== $preset['slug'] || ! is_string( $preset['name'] ?? null ) || '' === trim( $preset['name'] ) || ! is_array( $preset['payload'] ?? null ) || isset( $preset['payload']['presets'] ) || ! is_array( $preset['sections'] ?? null ) || ! array_is_list( $preset['sections'] ) || array() === $preset['sections'] ) {
				return $this->scst_invalid( 'presets' );
			}
			if ( isset( $preset_slugs[ $preset['slug'] ] ) ) {
				return $this->scst_invalid( 'presets.' . $preset['slug'] );
			}
			$preset_slugs[ $preset['slug'] ] = true;
			foreach ( $preset['sections'] as $section ) {
				$known = is_string( $section ) && in_array( $section, array( 'global', 'modules', 'role_profiles', 'role_priority', 'redirects', 'entities', 'entities.dashboard_widget', 'entities.admin_page', 'entities.admin_message', 'entities.admin_tip', 'entities.help_item' ), true );
				if ( is_string( $section ) ) {
					foreach ( array_keys( $this->scst_get_field_definitions() ) as $path ) {
						if ( $path === $section || str_starts_with( $path, $section . '.' ) ) {
							$known = true;
							break;
						}
					}
				}
				if ( ! $known || 'global.data_policy' === $section || str_starts_with( $section, 'global.data_policy.' ) ) {
					return $this->scst_invalid( 'presets.sections' );
				}
			}
			foreach ( $this->scst_get_field_definitions() as $path => $definition ) {
				$missing = new stdClass();
				if ( 'local' === ( $definition['import_policy'] ?? '' ) && self::scst_get_path( $preset['payload'], $path, $missing ) !== $missing ) {
					return $this->scst_invalid( 'presets.' . $path );
				}
			}
			$payload            = array_replace( $defaults, $preset['payload'] );
			$payload['presets'] = array();
			$checked            = $this->scst_validate_config( $payload, 'preset' );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
			$candidate['presets'][ $id ]['name'] = sanitize_text_field( $preset['name'] );
			foreach ( array_keys( $preset['payload'] ) as $key ) {
				$candidate['presets'][ $id ]['payload'][ $key ] = $checked[ $key ];
			}
		}

		return $candidate;
	}

	/**
	 * Decodes native entity controls against the registered trusted schema.
	 *
	 * @since 1.0.0
	 * @param array $entity Already unslashed native entity controls.
	 * @return array|WP_Error Validated entity or field-specific rejection.
	 */
	public function scst_decode_entity( array $entity ) {
		$type    = $entity['type'] ?? '';
		$schemas = apply_filters( 'scst_entity_definitions', array() );
		if ( ! is_string( $type ) || ! isset( $schemas[ $type ] ) ) {
			return $this->scst_invalid( 'entities.type' );
		}
		$definition = array(
			'type'       => 'object',
			'properties' => array(
				'id'       => array( 'type' => 'string' ),
				'type'     => array( 'type' => 'string' ),
				'slug'     => array( 'type' => 'string' ),
				'title'    => array( 'type' => 'string' ),
				'enabled'  => array( 'type' => 'boolean' ),
				'audience' => array(
					'type'       => 'object',
					'properties' => array(
						'roles'                => array( 'type' => 'roles' ),
						'users'                => array( 'type' => 'users' ),
						'requires_local_users' => array( 'type' => 'boolean' ),
					),
				),
				'data'     => $schemas[ $type ],
			),
		);
		$decoded    = $this->scst_decode_value( $entity, $definition, 'entities' );
		return is_wp_error( $decoded ) ? $decoded : $this->scst_validate_entity( $decoded );
	}

	/**
	 * Validates one owned entity and its independent audience.
	 *
	 * @since 1.0.0
	 * @param mixed $entity Proposed owned content.
	 * @return array|WP_Error Valid entity or rejection.
	 */
	public function scst_validate_entity( $entity ) {
		$types = array( 'dashboard_widget', 'admin_page', 'admin_message', 'admin_tip', 'help_item' );
		if ( ! is_array( $entity ) || array_diff( array_keys( $entity ), array( 'id', 'type', 'slug', 'title', 'enabled', 'audience', 'data' ) ) || ! wp_is_uuid( $entity['id'] ?? '' ) || ! in_array( $entity['type'] ?? '', $types, true ) || ! is_string( $entity['slug'] ?? null ) || '' === $entity['slug'] || sanitize_title( $entity['slug'] ) !== $entity['slug'] || ! is_string( $entity['title'] ?? null ) || ! is_bool( $entity['enabled'] ?? null ) || ! is_array( $entity['audience'] ?? null ) || ! is_array( $entity['data'] ?? null ) ) {
			return $this->scst_invalid( 'entities' );
		}
		if ( array_diff( array_keys( $entity['audience'] ), array( 'roles', 'users', 'requires_local_users' ) ) || ( isset( $entity['audience']['requires_local_users'] ) && ! is_bool( $entity['audience']['requires_local_users'] ) ) ) {
			return $this->scst_invalid( 'entities.audience' );
		}
		if ( true === ( $entity['audience']['requires_local_users'] ?? false ) ) {
			$entity['enabled'] = false;
		}
		foreach ( array( 'roles', 'users' ) as $selector ) {
			$checked = $this->scst_validate_value( $entity['audience'][ $selector ] ?? array(), array( 'type' => $selector ), 'audience.' . $selector );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
			$entity['audience'][ $selector ] = $checked;
		}
		$entity['title'] = sanitize_text_field( $entity['title'] );
		/**
		 * Supplies type-specific schemas for owned entity data.
		 *
		 * @since 1.0.0
		 * @param array $schemas Entity type to compound schema map.
		 */
		$schemas = apply_filters( 'scst_entity_definitions', array() );
		if ( isset( $schemas[ $entity['type'] ] ) ) {
			$data = $this->scst_validate_value( $entity['data'], $schemas[ $entity['type'] ], 'entities.' . $entity['slug'] . '.data' );
			if ( is_wp_error( $data ) ) {
				return $data;
			}
			$entity['data'] = $data;
		} elseif ( array() !== $entity['data'] ) {
			return $this->scst_invalid( 'entities.' . $entity['slug'] . '.data' );
		}
		/**
		 * Validates additional owned-content constraints.
		 *
		 * @since 1.0.0
		 * @param array|WP_Error $entity Valid typed entity.
		 */
		return apply_filters( 'scst_validate_entity', $entity );
	}

	/**
	 * Validates redirect targets and safe local destinations.
	 *
	 * @since 1.0.0
	 * @param array $redirects Login and logout ordered rules.
	 * @return true|WP_Error Whether all rules are valid.
	 */
	private function scst_validate_redirects( array $redirects ) {
		if ( array_diff( array_keys( $redirects ), array( 'login', 'logout' ) ) ) {
			return $this->scst_invalid( 'redirects' );
		}
		foreach ( array( 'login', 'logout' ) as $event ) {
			if ( ! isset( $redirects[ $event ] ) || ! is_array( $redirects[ $event ] ) || ! array_is_list( $redirects[ $event ] ) ) {
				return $this->scst_invalid( 'redirects.' . $event );
			}
			foreach ( $redirects[ $event ] as $rule ) {
				if ( ! is_array( $rule ) || ! wp_is_uuid( $rule['id'] ?? '' ) || ! is_bool( $rule['enabled'] ?? null ) || ! in_array( $rule['target_kind'] ?? '', array( 'user', 'role', 'capability', 'default' ), true ) || ! is_string( $rule['destination'] ?? null ) ) {
					return $this->scst_invalid( 'redirects.' . $event );
				}
				$url  = $rule['destination'];
				$host = wp_parse_url( $url, PHP_URL_HOST );
				if ( '' === $url || str_starts_with( $url, '//' ) || ( null !== $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) || ! wp_validate_redirect( $url, '' ) ) {
					return $this->scst_invalid( 'redirects.' . $event );
				}
				$target = $rule['target'] ?? null;
				if ( ( 'user' === $rule['target_kind'] && ( ! is_int( $target ) || ! get_userdata( $target ) ) ) || ( 'role' === $rule['target_kind'] && ( ! is_string( $target ) || ! wp_roles()->is_role( $target ) ) ) || ( 'capability' === $rule['target_kind'] && ( ! is_string( $target ) || ! preg_match( '/^[a-z][a-z0-9_]*$/', $target ) ) ) ) {
					return $this->scst_invalid( 'redirects.' . $event );
				}
			}
		}
		return true;
	}
	/**
	 * Resolves the fixed local MediaRef shape without trusting remote hints.
	 *
	 * @since 1.0.0
	 * @param mixed  $value MediaRef containing id, url, mime and file.
	 * @param array  $definition Field-specific allowed media_types, default image.
	 * @param string $path Error location.
	 * @param string $context Validation context.
	 * @return array|WP_Error Canonical local media or rejection.
	 */
	private function scst_validate_media( $value, array $definition, $path, $context ) {
		if ( ! is_array( $value ) || array_diff( array_keys( $value ), array( 'id', 'url', 'mime', 'file' ) ) || ! is_int( $value['id'] ?? null ) || 0 > $value['id'] ) {
			return $this->scst_invalid( $path );
		}
		foreach ( array( 'url', 'mime', 'file' ) as $key ) {
			if ( ! is_string( $value[ $key ] ?? null ) || str_contains( $value[ $key ], chr( 0 ) ) ) {
				return $this->scst_invalid( $path . '.' . $key );
			}
		}
		if ( 0 === $value['id'] ) {
			return '' === $value['url'] && '' === $value['mime'] && '' === $value['file'] ? $value : $this->scst_invalid( $path );
		}
		$id       = $value['id'];
		$url      = wp_get_attachment_url( $id );
		$file     = get_attached_file( $id );
		$mime     = get_post_mime_type( $id );
		$relative = get_post_meta( $id, '_wp_attached_file', true );
		$kinds    = $definition['media_types'] ?? array( 'image' );
		$kind     = is_string( $mime ) ? strtok( $mime, '/' ) : '';
		if ( 'attachment' !== get_post_type( $id ) || ! is_string( $url ) || ! is_string( $file ) || ! is_file( $file ) || ! is_string( $relative ) || ! in_array( $kind, $kinds, true ) || wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			return $this->scst_invalid( $path );
		}
		if ( isset( $definition['mime_types'] ) && ! in_array( $mime, $definition['mime_types'], true ) ) {
			return $this->scst_invalid( $path );
		}
		if ( 'import' === $context && ( $value['file'] !== $relative || $value['mime'] !== $mime ) ) {
			return $this->scst_invalid( $path );
		}
		return array(
			'id'   => $id,
			'url'  => $url,
			'mime' => $mime,
			'file' => $relative,
		);
	}
}
