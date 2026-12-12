<?php
/**
 * Private native-record and user-metadata persistence with revision conflicts.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Persists validated configuration without exporting local authority.
 *
 * @since 1.0.0
 */
final class SCST_Repository {
	/**
	 * Shared typed validator.
	 *
	 * @since 1.0.0
	 * @var SCST_Schema
	 */
	private $scst_schema;
	/**
	 * Current management authority.
	 *
	 * @since 1.0.0
	 * @var SCST_Authorization|null
	 */
	private $scst_authorization = null;

	/**
	 * Canonical settings already checked during this request.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private $scst_config_cache = null;
	/**
	 * Non-sensitive feedback about unavailable or malformed saved values.
	 *
	 * @since 1.0.0
	 * @var WP_Error|null
	 */
	private $scst_storage_error = null;

	/**
	 * Stores the shared schema without reading options.
	 *
	 * @since 1.0.0
	 * @param SCST_Schema $schema Trusted field validator.
	 */
	public function __construct( SCST_Schema $schema ) {
		$this->scst_schema = $schema;
	}

	/**
	 * Attaches authority after shared services are constructed.
	 *
	 * @since 1.0.0
	 * @param SCST_Authorization $authorization Current authority.
	 */
	public function scst_set_authorization( SCST_Authorization $authorization ) {
		$this->scst_authorization = $authorization;
	}

	/**
	 * Returns the trusted field map for the common native renderer.
	 *
	 * @since 1.0.0
	 * @return array Full-path field definitions.
	 */
	public function scst_get_field_definitions() {
		return $this->scst_schema->scst_get_field_definitions();
	}

	/**
	 * Validates one typed field through the shared definition.
	 *
	 * @since 1.0.0
	 * @param string $path Full canonical path.
	 * @param mixed  $value Already unslashed typed value.
	 * @param string $context Optional. Validation context. Default save.
	 * @return mixed|WP_Error Canonical value or rejection.
	 */
	public function scst_validate_field( $path, $value, $context = 'save' ) {
		return $this->scst_schema->scst_validate_field( $path, $value, $context );
	}

	/**
	 * Returns the shared schema for explicit whole-document preflight.
	 *
	 * @since 1.0.0
	 * @return SCST_Schema Native validator.
	 */
	public function scst_get_schema() {
		return $this->scst_schema;
	}

	/**
	 * Reads saved configuration with non-destructive default completion.
	 *
	 * @since 1.0.0
	 * @return array Saved document or safe defaults for malformed root data.
	 */
	public function scst_get_config() {
		if ( is_array( $this->scst_config_cache ) ) {
			return $this->scst_config_cache;
		}
		$defaults = $this->scst_schema->scst_defaults();
		$stored   = $this->scst_read_document();
		if ( ! is_array( $stored ) || 1 !== ( $stored['schema_version'] ?? null ) || ! is_int( $stored['revision'] ?? null ) || 0 > $stored['revision'] ) {
			if ( false !== get_option( 'scst_config', false ) ) {
				$this->scst_record_storage_error( 'scst_config' );
			}
			$this->scst_config_cache = $defaults;
			return $defaults;
		}
		foreach ( array( 'global', 'modules', 'role_profiles', 'role_priority', 'redirects', 'entities', 'presets' ) as $key ) {
			if ( ! is_array( $stored[ $key ] ?? null ) ) {
				$this->scst_record_storage_error( $key );
				$defaults['revision']    = $stored['revision'];
				$this->scst_config_cache = $defaults;
				return $defaults;
			}
		}
		$result           = array_replace( $defaults, $stored );
		$result['global'] = array() === $stored['global'] ? $defaults['global'] : SCST_Schema::scst_merge( $defaults['global'], $stored['global'] );
		$priority         = $this->scst_schema->scst_validate_value( $stored['role_priority'], array( 'type' => 'roles' ), 'role_priority' );
		if ( is_wp_error( $priority ) ) {
			$this->scst_record_storage_error( 'role_priority' );
			$result['role_priority'] = $defaults['role_priority'];
		} else {
			$result['role_priority'] = $priority;
		}
		$result['modules'] = $defaults['modules'];
		foreach ( $stored['modules'] as $module => $enabled ) {
			if ( array_key_exists( $module, $defaults['modules'] ) && is_bool( $enabled ) ) {
				$result['modules'][ $module ] = $enabled;
			} else {
				$this->scst_record_storage_error( 'modules.' . $module );
			}
		}
		foreach ( $this->scst_get_field_definitions() as $path => $definition ) {
			if ( ! str_starts_with( $path, 'global.' ) ) {
				continue;
			}
			$value   = SCST_Schema::scst_get_path( $result, $path, $definition['default'] ?? null );
			$checked = $this->scst_schema->scst_validate_field( $path, $value );
			if ( is_wp_error( $checked ) ) {
				$this->scst_record_storage_error( $path );
				$checked = $definition['default'] ?? null;
			}
			SCST_Schema::scst_set_path( $result, $path, $checked );
		}
		$this->scst_config_cache = $result;
		return $result;
	}

	/**
	 * Discards request-local values after module registration or a commit.
	 *
	 * @since 1.0.0
	 */
	public function scst_clear_cache() {
		$this->scst_config_cache  = null;
		$this->scst_storage_error = null;
	}

	/**
	 * Returns safe recovery feedback for an authorized management screen.
	 *
	 * @since 1.0.0
	 * @return WP_Error|null A field-path error, without stored values or secrets.
	 */
	public function scst_get_storage_error() {
		$this->scst_get_config();
		return $this->scst_storage_error;
	}

	/**
	 * Records the first malformed field without exposing its stored content.
	 *
	 * @since 1.0.0
	 * @param string $path Unavailable saved field or collection.
	 */
	private function scst_record_storage_error( $path ) {
		if ( null === $this->scst_storage_error ) {
			$this->scst_storage_error = new WP_Error( 'scst_storage_recovery', __( 'Some saved settings are unavailable. Safe defaults are active; review the affected settings before saving.', 'studiocrest' ), array( 'path' => $path ) );
		}
	}

	/**
	 * Saves one actual submitted section while retaining other groups.
	 *
	 * @since 1.0.0
	 * @param string $section Global section or supported root collection.
	 * @param array  $patch Submitted typed fields.
	 * @param int    $expected_revision Revision displayed by the editor.
	 * @return array|WP_Error Committed document or rejection.
	 */
	public function scst_save_section( $section, array $patch, $expected_revision ) {
		if ( ! $this->scst_allowed( 'settings' ) ) {
			return $this->scst_forbidden();
		}
		$config = $this->scst_get_config();
		$roots  = array( 'modules', 'role_profiles', 'role_priority', 'redirects', 'entities', 'presets' );
		$path   = in_array( $section, $roots, true ) || 'global' === $section || str_starts_with( $section, 'global.' ) ? $section : 'global.' . $section;
		if ( in_array( $section, $roots, true ) && ! $this->scst_allowed( 'protected' ) ) {
			return $this->scst_forbidden();
		}
		if ( str_starts_with( $path, 'global' ) ) {
			$authorization = $this->scst_check_fields( $path, $patch );
			if ( is_wp_error( $authorization ) ) {
				return $authorization;
			}
		}
		$current = SCST_Schema::scst_get_path( $config, $path, array() );
		$value   = in_array( $section, array( 'role_priority', 'redirects', 'entities', 'presets' ), true ) ? $patch : ( array() === $patch ? $current : SCST_Schema::scst_merge( is_array( $current ) ? $current : array(), $patch ) );
		if ( 'role_profiles' === $section ) {
			$value = array_replace( is_array( $current ) ? $current : array(), $patch );
			foreach ( $patch as $profile ) {
				$permission = $this->scst_check_fields( 'global', is_array( $profile ) ? ( $profile['patch'] ?? array() ) : array() );
				if ( is_wp_error( $permission ) ) {
					return $permission;
				}
			}
		}
		SCST_Schema::scst_set_path( $config, $path, $value );
		$checked = $this->scst_schema->scst_validate_config( $config );
		return is_wp_error( $checked ) ? $checked : $this->scst_commit( $checked, $expected_revision, array( $path ) );
	}

	/**
	 * Saves authorized setting changes in one revisioned document commit.
	 *
	 * @since 1.0.0
	 * @param array $settings Complete proposed global settings.
	 * @param array $redirects Complete proposed redirect rules.
	 * @param int   $expected_revision Revision displayed by the editor.
	 * @return array|WP_Error Committed document or rejection.
	 */
	public function scst_save_settings( array $settings, array $redirects, $expected_revision ) {
		if ( ! $this->scst_allowed( 'settings' ) ) {
			return $this->scst_forbidden();
		}
		$config     = $this->scst_get_config();
		$permission = $this->scst_check_changes( 'global', $config['global'], $settings );
		if ( is_wp_error( $permission ) ) {
			return $permission;
		}
		if ( $config['redirects'] !== $redirects && ! $this->scst_allowed( 'protected' ) ) {
			return $this->scst_forbidden();
		}
		$config['global']    = $settings;
		$config['redirects'] = $redirects;
		$checked             = $this->scst_schema->scst_validate_config( $config );
		return is_wp_error( $checked ) ? $checked : $this->scst_commit( $checked, $expected_revision, array( 'global', 'redirects' ) );
	}

	/**
	 * Checks every changed child while retaining its parent authority.
	 *
	 * @since 1.0.0
	 * @param string     $path Current canonical setting path.
	 * @param mixed      $old Previous value.
	 * @param mixed      $next Proposed value.
	 * @param array|null $definition Optional trusted child definition.
	 * @return true|WP_Error Authority result.
	 */
	private function scst_check_changes( $path, $old, $next, $definition = null ) {
		if ( $old === $next ) {
			return true;
		}
		$fields     = $this->scst_get_field_definitions();
		$definition = $fields[ $path ] ?? $definition;
		$permission = $this->scst_check_fields( $path, array(), $definition );
		if ( is_wp_error( $permission ) ) {
			return $permission;
		}
		if ( ! is_array( $old ) || ! is_array( $next ) ) {
			return $this->scst_check_fields( $path, null === $next ? $old : $next, $definition );
		}
		$properties = $definition['properties'] ?? array();
		if ( isset( $definition['discriminator'], $definition['variants'] ) ) {
			foreach ( array( $old, $next ) as $value ) {
				$variant    = $value[ $definition['discriminator'] ] ?? '';
				$properties = array_merge( $properties, $definition['variants'][ $variant ] ?? array() );
			}
		}
		foreach ( array_unique( array_merge( array_keys( $old ), array_keys( $next ) ) ) as $key ) {
			$child  = $properties[ $key ] ?? ( $definition['items'] ?? ( $definition['values'] ?? null ) );
			$before = $old[ $key ] ?? null;
			$after  = $next[ $key ] ?? null;
			if ( 'visibility' === $key && str_starts_with( $path, 'global.navigation' ) && $before !== $after && ( 'deny' === $before || 'deny' === $after ) && ! $this->scst_allowed( 'deny' ) ) {
				return $this->scst_forbidden();
			}
			$permission = $this->scst_check_changes( $path . '.' . $key, $before, $after, $child );
			if ( is_wp_error( $permission ) ) {
				return $permission;
			}
		}
		return true;
	}

	/**
	 * Applies a fully revalidated protected configuration replacement.
	 *
	 * @since 1.0.0
	 * @param array $validated Proposed complete document.
	 * @param int   $expected_revision Revision shown during preflight.
	 * @return array|WP_Error Committed document or rejection.
	 */
	public function scst_replace_config( array $validated, $expected_revision ) {
		if ( ! $this->scst_allowed( 'import' ) ) {
			return $this->scst_forbidden();
		}
		$current = $this->scst_get_config();
		foreach ( $this->scst_get_field_definitions() as $path => $definition ) {
			$value = SCST_Schema::scst_get_path( $validated, $path, null );
			if ( SCST_Schema::scst_get_path( $current, $path, null ) !== $value ) {
				$permission = $this->scst_check_fields( $path, $value );
				if ( is_wp_error( $permission ) ) {
					return $permission;
				}
			}
		}
		foreach ( $validated['role_profiles'] ?? array() as $role => $profile ) {
			if ( ( $current['role_profiles'][ $role ] ?? null ) !== $profile ) {
				$permission = $this->scst_check_fields( 'global', is_array( $profile ) ? ( $profile['patch'] ?? array() ) : array() );
				if ( is_wp_error( $permission ) ) {
					return $permission;
				}
			}
		}
		$checked = $this->scst_schema->scst_validate_config( $validated );
		return is_wp_error( $checked ) ? $checked : $this->scst_commit( $checked, $expected_revision, array( 'global', 'entities', 'presets', 'role_profiles', 'redirects', 'modules' ) );
	}

	/**
	 * Enforces actual field authority on changed submitted values.
	 *
	 * @since 1.0.0
	 * @param string     $path Current field or group.
	 * @param mixed      $value Submitted value.
	 * @param array|null $definition Optional. Compound child definition. Default null.
	 * @return true|WP_Error Authority result.
	 */
	private function scst_check_fields( $path, $value, $definition = null ) {
		$fields     = $this->scst_get_field_definitions();
		$definition = $fields[ $path ] ?? $definition;
		if ( is_array( $definition ) ) {
			if ( ! $this->scst_allowed( $definition['permission'] ?? 'manage' ) ) {
				return $this->scst_forbidden();
			}
			$type = $definition['type'] ?? '';
			if ( ( 'javascript' === $type && ! $this->scst_allowed( 'unfiltered' ) ) || ( 'css' === $type && ! $this->scst_allowed( 'css' ) ) ) {
				return $this->scst_forbidden();
			}
		}
		if ( is_array( $value ) ) {
			$properties = is_array( $definition ) ? ( $definition['properties'] ?? array() ) : array();
			if ( isset( $definition['discriminator'], $definition['variants'] ) ) {
				$variant    = $value[ $definition['discriminator'] ] ?? '';
				$properties = array_merge( $properties, $definition['variants'][ $variant ] ?? array() );
			}
			foreach ( $value as $key => $item ) {
				if ( str_starts_with( $path, 'global.navigation' ) && 'visibility' === $key && 'deny' === $item && ! $this->scst_allowed( 'deny' ) ) {
					return $this->scst_forbidden();
				}
				$child   = $properties[ $key ] ?? ( $definition['items'] ?? ( $definition['values'] ?? null ) );
				$checked = $this->scst_check_fields( $path . '.' . $key, $item, $child );
				if ( is_wp_error( $checked ) ) {
					return $checked;
				}
			}
		}
		return true;
	}

	/**
	 * Commits only the exact owned metadata document previously observed.
	 *
	 * @since 1.0.0
	 * @param array $candidate Fully validated document.
	 * @param int   $expected_revision Expected current revision.
	 * @param array $sections Changed section names.
	 * @return array|WP_Error Committed document or conflict.
	 */
	private function scst_commit( array $candidate, $expected_revision, array $sections ) {
		$old      = $this->scst_read_document();
		$revision = is_array( $old ) ? ( $old['revision'] ?? null ) : 0;
		if ( ! is_int( $expected_revision ) || $revision !== $expected_revision ) {
			return new WP_Error( 'scst_revision_conflict', __( 'Settings changed in another request. Reload before saving.', 'studiocrest' ) );
		}
		$candidate['revision'] = $expected_revision;
		if ( $old === $candidate ) {
			return $candidate;
		}
		$candidate['revision'] = $expected_revision + 1;
		$pointer               = get_option( 'scst_config', array() );
		$id                    = is_array( $pointer ) ? ( $pointer['post_id'] ?? 0 ) : 0;
		if ( ! is_array( $old ) || ! is_int( $id ) || 1 > $id || 'scst_config' !== get_post_type( $id ) || 1 !== count( get_post_meta( $id, 'scst_document', false ) ) ) {
			return new WP_Error( 'scst_storage_unavailable', __( 'The protected settings record is unavailable. Ask an agency manager to repair it.', 'studiocrest' ) );
		}
		$changed = update_post_meta( $id, 'scst_document', wp_slash( $candidate ), $old );
		if ( ! $changed ) {
			return new WP_Error( 'scst_revision_conflict', __( 'The change could not be saved. Reload and try again.', 'studiocrest' ) );
		}
		$this->scst_clear_cache();
		/**
		 * Notifies modules after a successful versioned configuration commit.
		 *
		 * @since 1.0.0
		 * @param int   $revision Committed revision.
		 * @param array $sections Changed section paths.
		 */
		do_action( 'scst_config_saved', $candidate['revision'], $sections );
		return $candidate;
	}

	/**
	 * Reads one local sparse user override.
	 *
	 * @since 1.0.0
	 * @param int $user_id Existing account.
	 * @return array Versioned sparse patch.
	 */
	public function scst_get_user_override( $user_id ) {
		$records = get_user_meta( $user_id, 'scst_user_override', false );
		$value   = 1 === count( $records ) ? $records[0] : null;
		return is_array( $value ) && is_int( $value['revision'] ?? null ) && 0 <= $value['revision'] && is_array( $value['patch'] ?? null ) ? $value : array(
			'revision' => 0,
			'patch'    => array(),
		);
	}

	/**
	 * Replaces one user's sparse patch without cloning global settings.
	 *
	 * @since 1.0.0
	 * @param int   $user_id Target account.
	 * @param array $patch Complete sparse patch, after explicit inheritance removals.
	 * @param int   $expected_revision Existing local revision.
	 * @return array|WP_Error Saved override or rejection.
	 */
	public function scst_save_user_override( $user_id, array $patch, $expected_revision ) {
		if ( ! $this->scst_allowed( 'protected' ) || ! get_userdata( $user_id ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return $this->scst_forbidden();
		}
		$checked = $this->scst_schema->scst_validate_section( 'global', $patch, 'user' );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		$permission = $this->scst_check_fields( 'global', $patch );
		if ( is_wp_error( $permission ) ) {
			return $permission;
		}
		$resolver  = new SCST_Resolver( $this, $this->scst_authorization );
		$base      = $resolver->scst_resolve( $user_id, 'validation', false );
		$effective = array() === $checked ? $base['settings'] : SCST_Schema::scst_merge( $base['settings'], $checked );
		$valid     = $this->scst_schema->scst_validate_section( 'global', $effective, 'save' );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		if ( 1 < count( get_user_meta( $user_id, 'scst_user_override', false ) ) ) {
			return new WP_Error( 'scst_revision_conflict', __( 'This user profile needs agency repair before saving.', 'studiocrest' ) );
		}
		$old = $this->scst_get_user_override( $user_id );
		if ( $old['revision'] !== $expected_revision ) {
			return new WP_Error( 'scst_revision_conflict', __( 'This user profile changed. Reload before saving.', 'studiocrest' ) );
		}
		$next = array(
			'revision' => $expected_revision + 1,
			'patch'    => $checked,
		);
		if ( metadata_exists( 'user', $user_id, 'scst_user_override' ) ) {
			$saved = update_user_meta( $user_id, 'scst_user_override', wp_slash( $next ), $old );
		} else {
			$guard_key = 'scst_user_init_' . $user_id;
			$guard     = array(
				'token'      => wp_generate_uuid4(),
				'started_at' => time(),
			);
			if ( ! add_option( $guard_key, $guard, '', false ) ) {
				return new WP_Error( 'scst_revision_conflict', __( 'This user profile is being initialized. Reload before saving.', 'studiocrest' ) );
			}
			try {
				if ( metadata_exists( 'user', $user_id, 'scst_user_override' ) ) {
					return new WP_Error( 'scst_revision_conflict', __( 'This user profile changed. Reload before saving.', 'studiocrest' ) );
				}
				$saved = add_user_meta( $user_id, 'scst_user_override', wp_slash( $next ), true );
			} finally {
				if ( get_option( $guard_key, false ) === $guard ) {
					delete_option( $guard_key );
				}
			}
		}
		return $saved ? $next : new WP_Error( 'scst_revision_conflict', __( 'The user profile could not be saved.', 'studiocrest' ) );
	}

	/**
	 * Reads a private secret for trusted internal transport code only.
	 *
	 * @since 1.0.0
	 * @param string $key Allowlisted private key.
	 * @return string|WP_Error Secret or invalid-key error; never a public response.
	 */
	public function scst_get_secret( $key ) {
		if ( ! $this->scst_secret_key( $key ) ) {
			return new WP_Error( 'scst_invalid_secret', __( 'Unknown private setting.', 'studiocrest' ) );
		}
		$values = get_option( 'scst_secrets', array() );
		return is_array( $values ) && is_string( $values[ $key ] ?? null ) ? $values[ $key ] : '';
	}

	/**
	 * Saves a write-only private value; empty input preserves the old value.
	 *
	 * @since 1.0.0
	 * @param string $key Allowlisted key.
	 * @param string $value Literal credential value.
	 * @return bool|WP_Error Whether the value exists after saving.
	 */
	public function scst_set_secret( $key, $value ) {
		if ( ! $this->scst_allowed( 'secrets' ) || ! $this->scst_secret_key( $key ) || ! is_string( $value ) || str_contains( $value, chr( 0 ) ) ) {
			return $this->scst_forbidden();
		}
		if ( '' === $value ) {
			return true;
		}
		$values         = get_option( 'scst_secrets', array() );
		$values         = is_array( $values ) ? $values : array();
		$values[ $key ] = $value;
		update_option( 'scst_secrets', $values, false );
		return $this->scst_get_secret( $key ) === $value;
	}

	/**
	 * Clears a credential only through an explicit protected action.
	 *
	 * @since 1.0.0
	 * @param string $key Allowlisted key.
	 * @return bool|WP_Error Whether the key is absent.
	 */
	public function scst_clear_secret( $key ) {
		if ( ! $this->scst_allowed( 'secrets' ) || ! $this->scst_secret_key( $key ) ) {
			return $this->scst_forbidden();
		}
		$values = get_option( 'scst_secrets', array() );
		if ( is_array( $values ) ) {
			unset( $values[ $key ] );
			update_option( 'scst_secrets', $values, false );
		}
		$values = get_option( 'scst_secrets', array() );
		return ! is_array( $values ) || ! array_key_exists( $key, $values );
	}

	/**
	 * Checks the finite selected credential inventory.
	 *
	 * @since 1.0.0
	 * @param string $key Proposed private setting.
	 * @return bool Whether it belongs to an approved transport.
	 */
	private function scst_secret_key( $key ) {
		return is_string( $key ) && 1 === preg_match( '/^mail\.(brevo|sendgrid|mailgun|mailchimp_transactional)\.(username|password)$/', $key );
	}

	/**
	 * Reads installation-local owned artifact state.
	 *
	 * @since 1.0.0
	 * @return array Verified-state records; not portable settings.
	 */
	public function scst_get_install_state() {
		$state = self::scst_fresh_operational_option( 'scst_install_state', array() );
		return is_array( $state ) ? $state : array();
	}

	/**
	 * Reads the exact native publication token without a request-local stale hit.
	 *
	 * @since 1.0.0
	 * @return mixed Current guard value, or null when absent.
	 */
	public static function scst_get_publication_guard() {
		return self::scst_fresh_operational_option( 'scst_public_modes_file_guard', null );
	}

	/**
	 * Tests current native activation before a previously loaded request writes.
	 *
	 * @since 1.0.0
	 * @return bool Whether the verified plugin basename is currently active.
	 */
	public function scst_is_plugin_active() {
		if ( ! defined( 'SCST_FILE' ) || ! is_string( SCST_FILE ) ) {
			return false;
		}
		$plugins = self::scst_fresh_operational_option( 'active_plugins', array() );
		return is_array( $plugins ) && in_array( plugin_basename( SCST_FILE ), $plugins, true );
	}

	/**
	 * Refreshes one finite native operational key without flushing cache groups.
	 *
	 * @since 1.0.0
	 * @param string $option Exact allowlisted operational option.
	 * @param mixed  $default_value Absent-option result.
	 * @return mixed Fresh native value or the supplied default.
	 */
	private static function scst_fresh_operational_option( $option, $default_value ) {
		if ( ! in_array( $option, array( 'scst_install_state', 'scst_public_modes_file_guard', 'active_plugins' ), true ) ) {
			return $default_value;
		}
		wp_cache_delete( $option, 'options' );
		$notoptions = wp_cache_get( 'notoptions', 'options', true );
		if ( is_array( $notoptions ) && array_key_exists( $option, $notoptions ) ) {
			unset( $notoptions[ $option ] );
			wp_cache_set( 'notoptions', $notoptions, 'options' );
		}
		// Only this synchronous native read bypasses stale autoloaded values.
		$without_alloptions = static function () {
			return array();
		};
		add_filter( 'pre_wp_load_alloptions', $without_alloptions, PHP_INT_MAX );
		try {
			return get_option( $option, $default_value );
		} finally {
			remove_filter( 'pre_wp_load_alloptions', $without_alloptions, PHP_INT_MAX );
		}
	}

	/**
	 * Records protected local filesystem-effect state separately from config.
	 *
	 * @since 1.0.0
	 * @param array $state Sanitized local state supplied by an owned module.
	 * @return bool|WP_Error Saved state or authorization error.
	 */
	public function scst_save_install_state( array $state ) {
		if ( ! $this->scst_allowed( 'protected' ) ) {
			return $this->scst_forbidden();
		}
		if ( ! $this->scst_is_plugin_active() ) {
			return new WP_Error( 'scst_plugin_inactive', __( 'Recovery files cannot be committed after StudioCrest has been deactivated.', 'studiocrest' ) );
		}
		$this->scst_get_install_state();
		update_option( 'scst_install_state', $state, false );
		return $this->scst_get_install_state() === $state;
	}

	/**
	 * Checks an operation with the attached shared authority.
	 *
	 * @since 1.0.0
	 * @param string $operation Actual operation.
	 * @return bool Whether it is authorized.
	 */
	private function scst_allowed( $operation ) {
		return $this->scst_authorization && $this->scst_authorization->scst_can_manage( $operation );
	}

	/**
	 * Creates a non-sensitive authorization error.
	 *
	 * @since 1.0.0
	 * @return WP_Error Access denied.
	 */
	private function scst_forbidden() {
		return new WP_Error( 'scst_forbidden', __( 'You are not allowed to change these settings.', 'studiocrest' ) );
	}
	/**
	 * Registers the private native record type without a public interface.
	 *
	 * @since 1.0.0
	 */
	public static function scst_register_storage_type() {
		if ( ! post_type_exists( 'scst_config' ) ) {
			register_post_type(
				'scst_config',
				array(
					'public'              => false,
					'publicly_queryable'  => false,
					'exclude_from_search' => true,
					'show_in_nav_menus'   => false,
					'show_in_admin_bar'   => false,
					'show_ui'             => false,
					'show_in_rest'        => false,
					'rewrite'             => false,
					'query_var'           => false,
					'supports'            => array(),
					'can_export'          => false,
					'delete_with_user'    => false,
					'map_meta_cap'        => false,
					'capabilities'        => array(
						'edit_post'    => 'do_not_allow',
						'read_post'    => 'do_not_allow',
						'delete_post'  => 'do_not_allow',
						'edit_posts'   => 'do_not_allow',
						'create_posts' => 'do_not_allow',
					),
				)
			);
		}
	}

	/**
	 * Creates one missing native settings record during activation only.
	 *
	 * @since 1.0.0
	 * @return true|WP_Error Whether the settings record is initialized.
	 */
	public function scst_initialize_storage() {
		self::scst_register_storage_type();
		if ( is_array( $this->scst_read_document() ) ) {
			return true;
		}
		if ( false !== get_option( 'scst_config', false ) ) {
			return new WP_Error( 'scst_storage_conflict', __( 'The existing settings pointer requires agency repair.', 'studiocrest' ) );
		}
		$id = wp_insert_post(
			array(
				'post_type'   => 'scst_config',
				'post_status' => 'private',
				'post_title'  => 'StudioCrest settings',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$created = add_post_meta( $id, 'scst_document', wp_slash( $this->scst_schema->scst_defaults() ), true );
		$pointed = $created && add_option(
			'scst_config',
			array(
				'schema_version' => 1,
				'post_id'        => $id,
			),
			'',
			false
		);
		if ( ! $pointed ) {
			wp_delete_post( $id, true );
			return new WP_Error( 'scst_storage_conflict', __( 'The settings record could not be initialized.', 'studiocrest' ) );
		}
		$this->scst_clear_cache();
		return true;
	}

	/**
	 * Reads only the exact private configuration record referenced locally.
	 *
	 * @since 1.0.0
	 * @return array|null Stored document, or null for absent/malformed storage.
	 */
	private function scst_read_document() {
		$pointer = get_option( 'scst_config', array() );
		$id      = is_array( $pointer ) ? ( $pointer['post_id'] ?? 0 ) : 0;
		if ( ! is_int( $id ) || 1 > $id || 1 !== ( $pointer['schema_version'] ?? null ) || 'scst_config' !== get_post_type( $id ) ) {
			return null;
		}
		$records = get_post_meta( $id, 'scst_document', false );
		return 1 === count( $records ) && is_array( $records[0] ) ? $records[0] : null;
	}

	/**
	 * Removes only the exact private record and its local pointer.
	 *
	 * @since 1.0.0
	 * @return true|WP_Error Whether owned storage was removed or deletion failed.
	 */
	public function scst_delete_storage() {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) && ! $this->scst_allowed( 'protected' ) ) {
			return $this->scst_forbidden();
		}
		$pointer = get_option( 'scst_config', array() );
		$id      = is_array( $pointer ) ? ( $pointer['post_id'] ?? 0 ) : 0;
		if ( is_int( $id ) && 0 < $id && 1 === ( $pointer['schema_version'] ?? null ) && is_array( $this->scst_read_document() ) && 'scst_config' === get_post_type( $id ) ) {
			$deleted = wp_delete_post( $id, true );
			if ( ! $deleted || get_post( $id ) ) {
				return new WP_Error( 'scst_storage_delete', __( 'The settings record could not be deleted. Retained settings require agency review.', 'studiocrest' ) );
			}
		}
		delete_option( 'scst_config' );
		$absent = new stdClass();
		if ( get_option( 'scst_config', $absent ) !== $absent ) {
			$this->scst_clear_cache();
			return new WP_Error( 'scst_storage_delete', __( 'The settings pointer could not be deleted. Retained settings require agency review.', 'studiocrest' ) );
		}
		$this->scst_clear_cache();
		return true;
	}
}
