<?php
/**
 * Idempotent setup, scoped reset and opt-in owned-data cleanup.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Preserves customer data unless explicit uninstall deletion was selected.
 *
 * @since 1.0.0
 */
final class SCST_Lifecycle {
	/**
	 * Shared versioned settings.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	private $scst_repository;

	/**
	 * Guard retained until native deactivation commits or this request ends.
	 *
	 * @since 1.0.0
	 * @var string|null
	 */
	private static $scst_deactivation_token = null;

	/**
	 * Stores the repository used for scoped reset.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository $repository Native settings store.
	 */
	public function __construct( SCST_Repository $repository ) {
		$this->scst_repository = $repository;
	}

	/**
	 * Initializes missing settings and the actual authorized agency owner.
	 *
	 * @since 1.0.0
	 */
	public static function scst_activate() {
		$plugin = SCST_Plugin::scst_instance();
		$plugin->scst_boot();
		$repository  = $plugin->scst_repository;
		$initialized = $repository->scst_initialize_storage();
		if ( is_wp_error( $initialized ) ) {
			wp_die( esc_html( $initialized->get_error_message() ), esc_html__( 'StudioCrest setup', 'studiocrest' ), array( 'back_link' => true ) );
		}
		if ( false === get_option( 'scst_protection', false ) ) {
			$user_id = get_current_user_id();
			if ( ! $user_id || ! user_can( $user_id, 'manage_options' ) ) {
				$user_id = 0;
				$users   = get_users(
					array(
						'capability' => 'manage_options',
						'orderby'    => 'ID',
						'order'      => 'ASC',
						'fields'     => 'ID',
					)
				);
				foreach ( $users as $candidate ) {
					if ( user_can( (int) $candidate, 'manage_options' ) ) {
						$user_id = (int) $candidate;
						break;
					}
				}
			}
			add_option(
				'scst_protection',
				array(
					'managers'   => $user_id ? array( $user_id ) : array(),
					'delegation' => array(
						'roles' => array(),
						'users' => array(),
					),
				),
				'',
				false
			);
		}
		add_option( 'scst_secrets', array(), '', false );
		add_option(
			'scst_install_state',
			array(
				'schema_version'  => 1,
				'installation_id' => wp_generate_uuid4(),
				'owned_files'     => array(),
			),
			'',
			false
		);
		/**
		 * Initializes missing module-owned examples without overwriting edits.
		 *
		 * @since 1.0.0
		 */
		do_action( 'scst_activated' );
	}

	/**
	 * Removes matching interception artifacts while retaining all data.
	 *
	 * @since 1.0.0
	 */
	public static function scst_deactivate() {
		$repository = SCST_Plugin::scst_instance()->scst_repository;
		$expected   = $repository->scst_get_install_state();
		$token      = self::scst_acquire_artifact_guard();
		if ( is_wp_error( $token ) ) {
			self::scst_lifecycle_failure( $token );
			return;
		}
		self::$scst_deactivation_token = $token;
		add_filter( 'wp_php_error_message', array( __CLASS__, 'scst_release_fatal_deactivation' ), PHP_INT_MIN );
		register_shutdown_function( array( __CLASS__, 'scst_release_deactivation_guard' ) );
		$hold   = false;
		$result = true;
		try {
			if ( $expected !== $repository->scst_get_install_state() ) {
				$result = new WP_Error( 'scst_lifecycle_changed', __( 'Recovery-file ownership changed. Retry deactivation after the current operation finishes.', 'studiocrest' ) );
			} else {
				/**
				 * Restores module interception only while lifecycle owns the file guard.
				 *
				 * @since 1.0.0
				 */
				do_action( 'scst_deactivating' );
				$result = self::scst_cleanup_artifacts( $repository, $expected );
			}
			if ( ! is_wp_error( $result ) ) {
				add_action( 'update_option_active_plugins', array( __CLASS__, 'scst_finish_deactivation' ), PHP_INT_MAX, 3 );
				$hold = true;
			}
		} finally {
			if ( ! $hold ) {
				self::scst_release_deactivation_guard();
			}
		}
		if ( is_wp_error( $result ) ) {
			self::scst_lifecycle_failure( $result );
		}
	}

	/**
	 * Releases only after WordPress commits this plugin's native deactivation.
	 *
	 * @since 1.0.0
	 * @param mixed  $old_value Previous active plugin list.
	 * @param mixed  $value Committed active plugin list.
	 * @param string $option Updated native option name.
	 */
	public static function scst_finish_deactivation( $old_value, $value, $option ) {
		if ( 'active_plugins' === $option && is_array( $value ) && ! in_array( plugin_basename( SCST_FILE ), $value, true ) ) {
			self::scst_release_deactivation_guard();
		}
	}

	/**
	 * Releases before the default fatal template can stop later shutdown callbacks.
	 *
	 * @since 1.0.0
	 * @param string $message Original WordPress fatal error message.
	 * @return string The exact original message without presentation changes.
	 */
	public static function scst_release_fatal_deactivation( $message ) {
		self::scst_release_deactivation_guard();
		return $message;
	}

	/**
	 * Releases the exact request-owned token, including interrupted core commits.
	 *
	 * @since 1.0.0
	 */
	public static function scst_release_deactivation_guard() {
		if ( is_string( self::$scst_deactivation_token ) ) {
			self::scst_release_artifact_guard( self::$scst_deactivation_token );
		}
		self::$scst_deactivation_token = null;
		remove_filter( 'wp_php_error_message', array( __CLASS__, 'scst_release_fatal_deactivation' ), PHP_INT_MIN );
		remove_action( 'update_option_active_plugins', array( __CLASS__, 'scst_finish_deactivation' ), PHP_INT_MAX );
	}

	/**
	 * Acquires the publisher's one native guard without waiting or takeover.
	 *
	 * @since 1.0.0
	 * @return string|WP_Error Exact acquired token or retry rejection.
	 */
	private static function scst_acquire_artifact_guard() {
		$token = wp_generate_uuid4();
		return add_option( 'scst_public_modes_file_guard', $token, '', false ) ? $token : new WP_Error( 'scst_lifecycle_busy', __( 'Recovery files are being published or guarded. StudioCrest was not deactivated or uninstalled. Retry after that operation finishes; interrupted guards require operator review.', 'studiocrest' ) );
	}

	/**
	 * Releases only the freshly re-read matching publication token.
	 *
	 * @since 1.0.0
	 * @param string $token This transaction's unique token.
	 */
	private static function scst_release_artifact_guard( $token ) {
		if ( SCST_Repository::scst_get_publication_guard() === $token ) {
			delete_option( 'scst_public_modes_file_guard' );
		}
	}

	/**
	 * Stops native lifecycle processing before it can claim unsafe completion.
	 *
	 * @since 1.0.0
	 * @param WP_Error $error Exact bounded lifecycle failure.
	 */
	private static function scst_lifecycle_failure( $error ) {
		wp_die(
			esc_html( $error->get_error_message() ),
			esc_html__( 'StudioCrest operation needs retry', 'studiocrest' ),
			array(
				'response'  => 409,
				'back_link' => true,
			)
		);
	}
	/**
	 * Replaces only explicitly selected portable sections with defaults.
	 *
	 * @since 1.0.0
	 * @param array $sections Exact section paths.
	 * @param int   $expected_revision Revision shown by the reset confirmation.
	 * @return array|WP_Error Committed document or rejection.
	 */
	public function scst_reset( array $sections, $expected_revision ) {
		if ( ! scst_can_manage( 'reset' ) || array() === $sections ) {
			return new WP_Error( 'scst_reset_denied', __( 'Choose an authorized reset scope.', 'studiocrest' ) );
		}
		$current  = $this->scst_repository->scst_get_config();
		$defaults = $this->scst_repository->scst_get_schema()->scst_defaults();
		foreach ( $sections as $section ) {
			if ( ! is_string( $section ) || ( 'global.data_policy' === $section || str_starts_with( $section, 'global.data_policy.' ) ) || ( ! str_starts_with( $section, 'global.' ) && ! in_array( $section, array( 'modules', 'role_profiles', 'role_priority', 'redirects', 'entities', 'presets' ), true ) ) ) {
				return new WP_Error( 'scst_invalid_reset', __( 'This reset scope is not supported.', 'studiocrest' ) );
			}
			$value = SCST_Schema::scst_get_path( $defaults, $section, null );
			if ( null === $value ) {
				return new WP_Error( 'scst_invalid_reset', __( 'This reset scope is not supported.', 'studiocrest' ) );
			}
			SCST_Schema::scst_set_path( $current, $section, $value );
		}
		return $this->scst_repository->scst_replace_config( $current, $expected_revision );
	}

	/**
	 * Removes only exact recorded artifacts whose bytes still match.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository $repository Fresh operational reader.
	 * @param array           $expected Ownership observed before guard acquisition.
	 * @return true|WP_Error Cleanup result without deleting unverified files.
	 */
	private static function scst_cleanup_artifacts( SCST_Repository $repository, $expected ) {
		$state = $repository->scst_get_install_state();
		if ( $expected !== $state ) {
			return new WP_Error( 'scst_lifecycle_changed', __( 'Recovery-file ownership changed. Retry this operation after publication finishes.', 'studiocrest' ) );
		}
		$installation_id = is_array( $state ) ? ( $state['installation_id'] ?? '' ) : '';
		if ( ! wp_is_uuid( $installation_id ) ) {
			return true;
		}
		$allowed = array(
			wp_normalize_path( WP_CONTENT_DIR . '/db-error.php' ) => 'db_error',
			wp_normalize_path( WP_CONTENT_DIR . '/scst-db-error-a.html' ) => 'db_error_snapshot',
			wp_normalize_path( WP_CONTENT_DIR . '/scst-db-error-b.html' ) => 'db_error_snapshot',
		);
		$files   = is_array( $state ) && is_array( $state['owned_files'] ?? null ) ? $state['owned_files'] : array();
		foreach ( $files as $file ) {
			if ( ! is_array( $file ) || ! is_string( $file['path'] ?? null ) || ! is_string( $file['sha256'] ?? null ) ) {
				continue;
			}
			$path = wp_normalize_path( $file['path'] );
			if ( ! isset( $allowed[ $path ] ) || ( $file['kind'] ?? null ) !== $allowed[ $path ] || ( $file['installation_id'] ?? null ) !== $installation_id || 'SCST_DB_ERROR_V1' !== ( $file['marker'] ?? null ) || 1 !== ( $file['format'] ?? null ) || is_link( $path ) || ! is_file( $path ) ) {
				continue;
			}
			$digest = hash_file( 'sha256', $path );
			if ( ! is_string( $digest ) || ! hash_equals( $file['sha256'], $digest ) ) {
				continue;
			}
			$headers = get_file_data(
				$path,
				array(
					'installation' => 'StudioCrest Installation',
					'marker'       => 'StudioCrest Marker',
				)
			);
			if ( ( $headers['installation'] ?? '' ) !== $installation_id || 'SCST_DB_ERROR_V1' !== ( $headers['marker'] ?? '' ) ) {
				continue;
			}
			wp_delete_file( $path );
			if ( is_file( $path ) || is_link( $path ) ) {
				return new WP_Error( 'scst_lifecycle_file', __( 'An unchanged owned recovery file could not be removed. This operation did not finish; check file permissions and retry.', 'studiocrest' ) );
			}
		}
		return true;
	}

	/**
	 * Deletes only registered owned data after explicit uninstall opt-in.
	 *
	 * @since 1.0.0
	 */
	public static function scst_uninstall() {
		$repository = new SCST_Repository( new SCST_Schema() );
		$expected   = $repository->scst_get_install_state();
		$token      = self::scst_acquire_artifact_guard();
		if ( is_wp_error( $token ) ) {
			self::scst_lifecycle_failure( $token );
			return;
		}
		try {
			$config = $repository->scst_get_config();
			$result = self::scst_cleanup_artifacts( $repository, $expected );
			if ( is_wp_error( $result ) ) {
				self::scst_release_artifact_guard( $token );
				self::scst_lifecycle_failure( $result );
				return;
			}
			if ( true !== ( $config['global']['data_policy']['uninstall_delete'] ?? false ) ) {
				return;
			}
			do {
				$ids     = get_posts(
					array(
						'post_type'   => 'scst_mail_log',
						'post_status' => array_keys( get_post_stati() ),
						'numberposts' => 100,
						'fields'      => 'ids',
					)
				);
				$deleted = 0;
				foreach ( $ids as $id ) {
					if ( wp_delete_post( $id, true ) ) {
						++$deleted;
					}
				}
				$has_more = 100 === count( $ids ) && 0 < $deleted;
			} while ( $has_more );
			foreach ( array( 'scst_user_override', 'scst_appearance_preference', 'scst_mail_notice_dismissed', 'scst_last_login' ) as $key ) {
				delete_metadata( 'user', 0, $key, '', true );
			}
			delete_transient( 'scst_workspace_widget_inventory' );
			foreach ( get_users( array( 'fields' => 'ID' ) ) as $user_id ) {
				delete_transient( 'scst_workspace_editor_' . absint( $user_id ) );
			}
			$result = $repository->scst_delete_storage();
			if ( is_wp_error( $result ) ) {
				self::scst_release_artifact_guard( $token );
				self::scst_lifecycle_failure( $result );
				return;
			}
			foreach ( array( 'scst_protection', 'scst_secrets', 'scst_install_state' ) as $option ) {
				delete_option( $option );
			}
		} finally {
			self::scst_release_artifact_guard( $token );
		}
	}
}
