<?php
/**
 * Login presentation, route adapter and redirect policy.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/trait-scst-login-fields.php';
require_once __DIR__ . '/trait-scst-login-routing.php';
require_once __DIR__ . '/trait-scst-login-presentation.php';
/**
 * Applies login customization without replacing core authentication.
 *
 * @since 1.0.0
 */
class SCST_Login {
	use SCST_Login_Fields;
	use SCST_Login_Routing;
	use SCST_Login_Presentation;

	/**
	 * Validated settings repository.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	private $scst_repository;
	/**
	 * Effective settings resolver.
	 *
	 * @since 1.0.0
	 * @var SCST_Resolver
	 */
	private $scst_resolver;
	/**
	 * Management and recovery policy.
	 *
	 * @since 1.0.0
	 * @var SCST_Authorization
	 */
	private $scst_authorization;
	/**
	 * Custom route dispatch state for this request.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private $scst_dispatched = false;

	/**
	 * Prevents translation callbacks from reentering settings resolution.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private $scst_translating = false;
	/**
	 * Proposed routing already checked during the current validation pass.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private $scst_validation_routing = array();
	/**
	 * Connects shared services without intercepting requests.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository    $repository Configuration repository.
	 * @param SCST_Resolver      $resolver Effective configuration resolver.
	 * @param SCST_Authorization $authorization Management policy.
	 */
	public function __construct( SCST_Repository $repository, SCST_Resolver $resolver, SCST_Authorization $authorization ) {
		$this->scst_repository    = $repository;
		$this->scst_resolver      = $resolver;
		$this->scst_authorization = $authorization;
	}
	/**
	 * Registers fields and core request hooks.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_hooks() {
		add_filter( 'scst_field_definitions', array( $this, 'scst_register_fields' ) );
		add_filter( 'scst_validate_section', array( $this, 'scst_validate_fields' ), 10, 3 );
		add_action( 'wp_loaded', array( $this, 'scst_dispatch_route' ), 20 );
		add_action( 'login_init', array( $this, 'scst_guard_original_route' ) );
		add_filter( 'site_url', array( $this, 'scst_filter_site_url' ), 20, 2 );
		foreach ( array( 'login_url', 'logout_url', 'lostpassword_url' ) as $hook ) {
			add_filter( $hook, array( $this, 'scst_filter_login_url' ), 20 );
		}
		add_filter( 'register_url', array( $this, 'scst_filter_register_url' ), 20 );
		add_filter( 'retrieve_password_message', array( $this, 'scst_filter_reset_message' ), 20 );
		add_filter( 'login_redirect', array( $this, 'scst_login_redirect' ), 50, 3 );
		add_filter( 'logout_redirect', array( $this, 'scst_logout_redirect' ), 50, 3 );
		add_filter( 'login_body_class', array( $this, 'scst_body_classes' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'scst_enqueue' ) );
		add_filter( 'login_headerurl', array( $this, 'scst_logo_url' ) );
		add_filter( 'login_headertext', array( $this, 'scst_logo_text' ) );
		add_filter( 'login_message', array( $this, 'scst_intro' ) );
		add_filter( 'login_errors', array( $this, 'scst_error_guidance' ) );
		add_filter( 'gettext', array( $this, 'scst_login_translation' ), 20, 3 );
		add_action( 'admin_post_scst_login_preview', array( $this, 'scst_preview' ) );
		add_action( 'scst_admin_page_after', array( $this, 'scst_preview_panel' ), 10, 1 );
	}
	/**
	 * Returns global-before-auth values with disable and recovery guards.
	 *
	 * @since 1.0.0
	 * @return array Login settings, or empty when interception is disabled.
	 */
	private function scst_settings() {
		if ( $this->scst_authorization->scst_is_recovery() ) {
			return array();
		}
		$resolved = $this->scst_resolver->scst_resolve( 0, 'login' );
		if ( ! isset( $resolved['module_enabled']['login'], $resolved['settings']['login'] ) || true !== $resolved['module_enabled']['login'] || ! is_array( $resolved['settings']['login'] ) ) {
			return array();
		}
		return $resolved['settings']['login'];
	}
	/**
	 * Finds a product asset using the canonical plugin location.
	 *
	 * @since 1.0.0
	 * @param string $filename Owned asset filename.
	 * @return string Asset URL.
	 */
	private function scst_asset_url( $filename ) {
		return plugins_url( '../../assets/' . $filename, __FILE__ );
	}
}
