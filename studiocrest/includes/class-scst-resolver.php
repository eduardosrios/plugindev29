<?php
/**
 * Deterministic global, role and individual settings resolution.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolves sparse client presentation without changing capabilities.
 *
 * @since 1.0.0
 */
final class SCST_Resolver {
	/**
	 * Native configuration repository.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	private $scst_repository;
	/**
	 * Protected authority.
	 *
	 * @since 1.0.0
	 * @var SCST_Authorization
	 */
	private $scst_authorization;

	/**
	 * Stores shared read services.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository    $repository Native configuration.
	 * @param SCST_Authorization $authorization Protected authority.
	 */
	public function __construct( SCST_Repository $repository, SCST_Authorization $authorization ) {
		$this->scst_repository    = $repository;
		$this->scst_authorization = $authorization;
	}

	/**
	 * Resolves one user and surface from current versioned values.
	 *
	 * @since 1.0.0
	 * @param int    $user_id Actual account; zero means anonymous.
	 * @param string $surface Optional. Rendering context. Default admin.
	 * @param bool   $apply_user_override Optional. Include individual patch and preference. Default true.
	 * @return array Effective settings, module flags, protection, source map and resolution errors.
	 */
	public function scst_resolve( $user_id, $surface = 'admin', $apply_user_override = true ) {
		$config    = $this->scst_repository->scst_get_config();
		$settings  = $config['global'];
		$sources   = array( 'global' => 'global' );
		$errors    = array();
		$protected = $this->scst_authorization->scst_is_protected_manager( $user_id );
		$user      = 0 < $user_id ? get_userdata( $user_id ) : false;
		if ( $user ) {
			$priority  = $config['role_priority'];
			$remaining = array_diff( array_keys( $config['role_profiles'] ), $priority );
			sort( $remaining, SORT_STRING );
			foreach ( array_merge( $priority, $remaining ) as $role ) {
				$profile = $config['role_profiles'][ $role ] ?? null;
				if ( is_array( $profile ) && true === ( $profile['enabled'] ?? false ) && in_array( $role, $user->roles, true ) ) {
					$patch = $this->scst_repository->scst_get_schema()->scst_validate_section( 'global', $profile['patch'] ?? array(), 'profile' );
					if ( ! is_wp_error( $patch ) && array() !== $patch ) {
						$settings        = SCST_Schema::scst_merge( $settings, $patch );
						$sources['role'] = $role;
					}
					break;
				}
			}
			if ( $apply_user_override ) {
				$override = $this->scst_repository->scst_get_user_override( $user_id );
				$patch    = $this->scst_repository->scst_get_schema()->scst_validate_section( 'global', $override['patch'], 'user' );
				if ( ! is_wp_error( $patch ) && array() !== $patch ) {
					$inherited_appearance = $settings['appearance'] ?? array();
					$settings             = SCST_Schema::scst_merge( $settings, $patch );
					$sources['user']      = $user_id;
					if ( isset( $patch['appearance'] ) ) {
						$appearance = $this->scst_repository->scst_get_schema()->scst_validate_section( 'global.appearance', $settings['appearance'], 'save' );
						if ( is_wp_error( $appearance ) ) {
							$data                           = $appearance->get_error_data();
							$settings['appearance']         = $inherited_appearance;
							$errors[]                       = array(
								'code'    => $appearance->get_error_code(),
								'path'    => is_array( $data ) ? ( $data['path'] ?? 'global.appearance' ) : 'global.appearance',
								'section' => 'global.appearance',
								'layer'   => 'user',
								'user_id' => $user_id,
								'message' => __( 'Your saved appearance overrides conflict with the current inherited settings. Inherited appearance is temporarily active. Review the indicated appearance setting to restore your overrides.', 'studiocrest' ),
							);
							$sources['appearance_fallback'] = 'inherited';
						}
					}
				}
				$preference = get_user_meta( $user_id, 'scst_appearance_preference', true );
				if ( in_array( $preference, array( 'light', 'dark', 'system' ), true ) && true === ( $settings['appearance']['allow_user_preference'] ?? false ) && true !== ( $settings['appearance']['enforce'] ?? false ) ) {
					$settings['appearance']['mode']   = $preference;
					$sources['appearance_preference'] = $user_id;
				}
			}
		}
		$defaults = $this->scst_repository->scst_get_schema()->scst_defaults();
		$recovery = $this->scst_authorization->scst_is_recovery();
		if ( $protected ) {
			foreach ( array( 'navigation', 'workspace_visibility' ) as $section ) {
				$settings[ $section ] = $defaults['global'][ $section ] ?? array();
			}
			if ( in_array( $surface, array( 'management', 'recovery' ), true ) ) {
				$settings['snippets'] = array();
			}
		}
		if ( $recovery ) {
			$settings = $defaults['global'];
		}
		return array(
			'settings'          => $settings,
			'module_enabled'    => $recovery ? array_fill_keys( array_keys( $config['modules'] ), false ) : $config['modules'],
			'protected'         => $protected,
			'recovery'          => $recovery,
			'source_map'        => $sources,
			'resolution_errors' => $errors,
		);
	}
}
