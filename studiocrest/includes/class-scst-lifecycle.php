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
		/**
		 * Allows modules to restore their owned interception state.
		 *
		 * @since 1.0.0
		 */
		do_action( 'scst_deactivating' );
		self::scst_cleanup_artifacts();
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
	 */
	private static function scst_cleanup_artifacts() {
		$state           = get_option( 'scst_install_state', array() );
		$installation_id = is_array( $state ) ? ( $state['installation_id'] ?? '' ) : '';
		if ( ! wp_is_uuid( $installation_id ) ) {
			return;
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
		}
	}

	/**
	 * Deletes only registered owned data after explicit uninstall opt-in.
	 *
	 * @since 1.0.0
	 */
	public static function scst_uninstall() {
		$repository = new SCST_Repository( new SCST_Schema() );
		$config     = $repository->scst_get_config();
		self::scst_cleanup_artifacts();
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
		foreach ( array( 'scst_user_override', 'scst_appearance_preference', 'scst_mail_notice_dismissed' ) as $key ) {
			delete_metadata( 'user', 0, $key, '', true );
		}
		$repository->scst_delete_storage();
		foreach ( array( 'scst_protection', 'scst_secrets', 'scst_install_state' ) as $option ) {
			delete_option( $option );
		}
	}
}
