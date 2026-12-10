<?php
/**
 * Protected public-page definitions and content validation.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the selected public presentations to the common native forms.
 *
 * @since 1.0.0
 */
trait SCST_Public_Fields {
	/**
	 * Builds an exclusively global protected field.
	 *
	 * @since 1.0.0
	 * @param string $type Registered type.
	 * @param mixed  $default_value Typed default.
	 * @param string $label Translated label.
	 * @param array  $extra Optional additional metadata. Default empty.
	 * @return array Complete field definition.
	 */
	private function scst_field( $type, $default_value, $label, $extra = array() ) {
		$controls = array(
			'boolean'  => 'checkbox',
			'enum'     => 'select',
			'html'     => 'rich_text',
			'media'    => 'media',
			'roles'    => 'roles',
			'datetime' => 'datetime',
			'color'    => 'color',
		);
		return array_merge(
			array(
				'type'          => $type,
				'default'       => $default_value,
				'label'         => $label,
				'help'          => '',
				'page'          => 'advanced',
				'category'      => 'public-pages',
				'permission'    => 'protected',
				'control'       => $controls[ $type ] ?? 'text',
				'profile'       => false,
				'user'          => false,
				'import_policy' => 'portable',
			),
			$extra
		);
	}

	/**
	 * Creates the common content and media fields shared by both presentations.
	 *
	 * @since 1.0.0
	 * @return array Named child definitions.
	 */
	private function scst_design_fields() {
		$media = array(
			'id'   => 0,
			'url'  => '',
			'mime' => '',
			'file' => '',
		);
		return array(
			'enabled'          => $this->scst_field( 'boolean', false, __( 'Enable presentation', 'studiocrest' ) ),
			'title'            => $this->scst_field( 'string', __( 'We will be back soon', 'studiocrest' ), __( 'Page title', 'studiocrest' ), array( 'max_length' => 200 ) ),
			'content'          => $this->scst_field( 'html', '<p>' . __( 'We are preparing a better experience. Please check back soon.', 'studiocrest' ) . '</p>', __( 'Message', 'studiocrest' ), array( 'max_length' => 12000 ) ),
			'logo'             => $this->scst_field( 'media', $media, __( 'Local logo', 'studiocrest' ), array( 'import_policy' => 'reference' ) ),
			'logo_alt'         => $this->scst_field( 'string', '', __( 'Logo alternative text', 'studiocrest' ), array( 'max_length' => 200 ) ),
			'background'       => $this->scst_field( 'media', $media, __( 'Local background image', 'studiocrest' ), array( 'import_policy' => 'reference' ) ),
			'background_color' => $this->scst_field( 'color', '#f6f7fa', __( 'Background color', 'studiocrest' ) ),
			'panel_color'      => $this->scst_field( 'color', '#ffffff', __( 'Content background', 'studiocrest' ) ),
			'text_color'       => $this->scst_field( 'color', '#17233b', __( 'Text color', 'studiocrest' ) ),
			'accent_color'     => $this->scst_field( 'color', '#1047dc', __( 'Accent color', 'studiocrest' ) ),
			'support_url'      => $this->scst_field( 'url', '', __( 'Support link', 'studiocrest' ) ),
			'support_label'    => $this->scst_field( 'string', __( 'Contact us', 'studiocrest' ), __( 'Support link label', 'studiocrest' ), array( 'max_length' => 100 ) ),
		);
	}

	/**
	 * Builds a compound group with complete actual defaults.
	 *
	 * @since 1.0.0
	 * @param string $label Translated title.
	 * @param array  $properties Named field definitions.
	 * @return array Compound definition.
	 */
	private function scst_group( $label, $properties ) {
		$defaults = array();
		foreach ( $properties as $key => $definition ) {
			$defaults[ $key ] = $definition['default'];
		}
		return $this->scst_field(
			'object',
			$defaults,
			$label,
			array(
				'control'    => 'group',
				'properties' => $properties,
			)
		);
	}

	/**
	 * Registers maintenance/Coming Soon and independent database-error fields.
	 *
	 * @since 1.0.0
	 * @param array $definitions Existing field map.
	 * @return array Incoming map plus public-owned definitions.
	 */
	public function scst_register_fields( $definitions ) {
		$mode                              = $this->scst_design_fields();
		$mode['enabled']['label']          = __( 'Show temporary visitor page', 'studiocrest' );
		$mode['enabled']['help']           = __( 'Off restores ordinary site output. Designated agency managers always bypass. This presentation is not an access-control or privacy guarantee.', 'studiocrest' );
		$mode['mode']                      = $this->scst_field(
			'enum',
			'maintenance',
			__( 'Site mode', 'studiocrest' ),
			array(
				'options' => array(
					'maintenance' => __( 'Maintenance — HTTP 503', 'studiocrest' ),
					'coming_soon' => __( 'Coming Soon — HTTP 200', 'studiocrest' ),
				),
			)
		);
		$mode['expires_at']                = $this->scst_field(
			'datetime',
			null,
			__( 'Scheduled end', 'studiocrest' ),
			array(
				'nullable' => true,
				/* translators: %s: The current WordPress site timezone name or UTC offset. */
				'help'     => sprintf( __( 'Optional future time in %s (WordPress site timezone). At expiry ordinary output resumes without a scheduled task.', 'studiocrest' ), wp_timezone_string() ),
			)
		);
		$mode['countdown_enabled']         = $this->scst_field( 'boolean', false, __( 'Show countdown', 'studiocrest' ) );
		$mode['bypass_roles']              = $this->scst_field( 'roles', array(), __( 'Additional roles that bypass', 'studiocrest' ), array( 'help' => __( 'Allows selected signed-in roles to view the ordinary site. It does not grant WordPress capabilities.', 'studiocrest' ) ) );
		$db                                = $this->scst_design_fields();
		$db['enabled']['label']            = __( 'Publish branded database-error fallback', 'studiocrest' );
		$db['enabled']['help']             = __( 'Publishes only owned verified files. Existing or externally modified database-error files are preserved and reported as a conflict. Settings and filesystem status are separate.', 'studiocrest' );
		$db['title']['default']            = __( 'Temporarily unavailable', 'studiocrest' );
		$db['content']['default']          = '<p>' . __( 'We cannot load this page right now. Please try again shortly.', 'studiocrest' ) . '</p>';
		$db['background']['help']          = __( 'Recovery images must be local raster images no larger than 1 MB each. They are embedded so the fallback has no remote asset dependency.', 'studiocrest' );
		$db['logo']['help']                = $db['background']['help'];
		$definitions['global.public_mode'] = $this->scst_group( __( 'Temporary site mode', 'studiocrest' ), $mode );
		$definitions['global.db_error']    = $this->scst_group( __( 'Database-error fallback', 'studiocrest' ), $db );
		return $definitions;
	}

	/**
	 * Returns the small permitted public message HTML vocabulary.
	 *
	 * @since 1.0.0
	 * @return array Allowed elements and attributes.
	 */
	private function scst_allowed_html() {
		return scst_public_allowed_html();
	}

	/**
	 * Validates visible content and newly selected future expiry.
	 *
	 * @since 1.0.0
	 * @param array|WP_Error $candidate Common-typed values or earlier rejection.
	 * @param string         $section Section path without global prefix.
	 * @param string         $context Save, profile, user, import or preset context.
	 * @return array|WP_Error Sanitized section or field-specific rejection.
	 */
	public function scst_validate_fields( $candidate, $section, $context ) {
		if ( is_wp_error( $candidate ) || ! is_array( $candidate ) ) {
			return $candidate;
		}
		if ( 'global' === $section ) {
			foreach ( array( 'public_mode', 'db_error' ) as $key ) {
				if ( isset( $candidate[ $key ] ) ) {
					$checked = $this->scst_validate_fields( $candidate[ $key ], $key, $context );
					if ( is_wp_error( $checked ) ) {
						return $checked;
					}
					$candidate[ $key ] = $checked;
				}
			}
			return $candidate;
		}
		if ( ! in_array( $section, array( 'public_mode', 'db_error' ), true ) ) {
			return $candidate;
		}
		if ( '' === trim( $candidate['title'] ) || ( '' !== $candidate['support_url'] && '' === trim( $candidate['support_label'] ) ) ) {
			return new WP_Error( 'scst_public_label', __( 'Provide a page title and a label for any support link.', 'studiocrest' ), array( 'path' => 'global.' . $section . '.title' ) );
		}
		$candidate['content'] = wp_kses( $candidate['content'], $this->scst_allowed_html() );
		foreach ( array( 'background_color', 'panel_color', 'text_color', 'accent_color' ) as $color ) {
			if ( ! sanitize_hex_color( $candidate[ $color ] ) ) {
				return new WP_Error( 'scst_public_color', __( 'Choose a solid hexadecimal color for the public page.', 'studiocrest' ), array( 'path' => 'global.' . $section . '.' . $color ) );
			}
		}
		if ( 'public_mode' === $section && isset( $candidate['expires_at'] ) && is_string( $candidate['expires_at'] ) ) {
			if ( '' === $candidate['expires_at'] ) {
				$candidate['expires_at'] = null;
			} else {
				$expiry = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $candidate['expires_at'], wp_timezone() );
				if ( false === $expiry || $expiry->format( 'Y-m-d\TH:i' ) !== $candidate['expires_at'] || 0 > $expiry->getTimestamp() ) {
					return new WP_Error( 'scst_public_expiry', __( 'Choose a valid scheduled end in the WordPress site timezone, or clear it.', 'studiocrest' ), array( 'path' => 'global.public_mode.expires_at' ) );
				}
				$candidate['expires_at'] = $expiry->getTimestamp();
			}
		}
		if ( 'public_mode' === $section && true === $candidate['enabled'] && isset( $candidate['expires_at'] ) && $candidate['expires_at'] <= time() ) {
			$config  = $this->scst_repository->scst_get_config();
			$current = $config['global']['public_mode'] ?? array();
			if ( true !== ( $current['enabled'] ?? false ) || ( $current['expires_at'] ?? null ) !== $candidate['expires_at'] || ( $current['mode'] ?? null ) !== $candidate['mode'] ) {
				return new WP_Error( 'scst_public_expiry', __( 'Choose a future scheduled end, or clear it.', 'studiocrest' ), array( 'path' => 'global.public_mode.expires_at' ) );
			}
		}
		return $candidate;
	}
}
