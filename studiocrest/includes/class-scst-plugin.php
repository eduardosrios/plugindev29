<?php
/**
 * Shared services and dependency-safe module bootstrap.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Constructs the shared native services once per request.
 *
 * @since 1.0.0
 */
final class SCST_Plugin {
	/**
	 * Request instance.
	 *
	 * @since 1.0.0
	 * @var SCST_Plugin|null
	 */
	private static $scst_instance = null;
	/**
	 * Native configuration repository.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	public $scst_repository;
	/**
	 * Effective settings resolver.
	 *
	 * @since 1.0.0
	 * @var SCST_Resolver
	 */
	public $scst_resolver;
	/**
	 * Management authority.
	 *
	 * @since 1.0.0
	 * @var SCST_Authorization
	 */
	public $scst_authorization;
	/**
	 * Loaded module instances.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private $scst_modules = array();
	/**
	 * Whether module hooks have been registered.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private $scst_booted = false;

	/**
	 * Creates services without reading mutable configuration.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$schema                   = new SCST_Schema();
		$this->scst_repository    = new SCST_Repository( $schema );
		$this->scst_authorization = new SCST_Authorization();
		$this->scst_repository->scst_set_authorization( $this->scst_authorization );
		$this->scst_resolver = new SCST_Resolver( $this->scst_repository, $this->scst_authorization );
	}

	/**
	 * Retrieves the request's shared service owner.
	 *
	 * @since 1.0.0
	 * @return SCST_Plugin Shared instance.
	 */
	public static function scst_instance() {
		if ( null === self::$scst_instance ) {
			self::$scst_instance = new self();
		}
		return self::$scst_instance;
	}

	/**
	 * Registers available modules without requiring unfinished files.
	 *
	 * @since 1.0.0
	 */
	public function scst_boot() {
		if ( $this->scst_booted ) {
			return;
		}
		$this->scst_booted = true;
		add_action( 'init', array( 'SCST_Repository', 'scst_register_storage_type' ), 1 );
		$entries = array(
			'branding'     => 'SCST_Branding',
			'navigation'   => 'SCST_Navigation',
			'login'        => 'SCST_Login',
			'workspace'    => 'SCST_Workspace',
			'mail'         => 'SCST_Mail',
			'public-modes' => 'SCST_Public_Modes',
			'portability'  => 'SCST_Portability',
		);
		foreach ( $entries as $group => $class ) {
			$file = SCST_PATH . 'modules/' . $group . '/class-scst-' . $group . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
				if ( class_exists( $class ) && method_exists( $class, 'scst_register_hooks' ) ) {
					$module = new $class( $this->scst_repository, $this->scst_resolver, $this->scst_authorization );
					$module->scst_register_hooks();
					$this->scst_modules[ $group ] = $module;
				}
			}
		}
		if ( did_action( 'init' ) ) {
			$this->scst_repository->scst_get_schema()->scst_refresh_field_definitions();
		} else {
			add_action( 'init', array( $this->scst_repository->scst_get_schema(), 'scst_refresh_field_definitions' ), 0 );
		}
		$this->scst_repository->scst_clear_cache();
		$admin_file = SCST_PATH . 'admin/class-scst-admin.php';
		if ( is_readable( $admin_file ) ) {
			require_once $admin_file;
			if ( class_exists( 'SCST_Admin' ) ) {
				$admin = new SCST_Admin( $this->scst_repository, $this->scst_resolver, $this->scst_authorization );
				$admin->scst_register_hooks();
				$this->scst_modules['admin'] = $admin;
			}
		}
		add_filter( 'map_meta_cap', array( $this->scst_authorization, 'scst_map_capability' ), 10, 3 );
	}
}
