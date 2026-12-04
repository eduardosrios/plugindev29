<?php
/**
 * Temporary visitor pages and owned standalone database-error artifacts.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-scst-public-snapshot.php';
require_once __DIR__ . '/functions-scst-public-html.php';
require_once __DIR__ . '/trait-scst-public-fields.php';
require_once __DIR__ . '/trait-scst-public-renderer.php';
require_once __DIR__ . '/trait-scst-public-artifacts.php';

/**
 * Keeps visitor presentation separate from authentication and file ownership.
 *
 * @since 1.0.0
 */
class SCST_Public_Modes {
	use SCST_Public_Fields;
	use SCST_Public_Renderer;
	use SCST_Public_Artifacts;

	/**
	 * Validated shared configuration and local ownership state.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	private $scst_repository;

	/**
	 * Global-before-auth configuration resolver.
	 *
	 * @since 1.0.0
	 * @var SCST_Resolver
	 */
	private $scst_resolver;

	/**
	 * Designated manager and recovery authority.
	 *
	 * @since 1.0.0
	 * @var SCST_Authorization
	 */
	private $scst_authorization;

	/**
	 * Installs shared services without changing public output or files.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository    $repository Configuration repository.
	 * @param SCST_Resolver      $resolver Effective settings resolver.
	 * @param SCST_Authorization $authorization Management policy.
	 */
	public function __construct( SCST_Repository $repository, SCST_Resolver $resolver, SCST_Authorization $authorization ) {
		$this->scst_repository    = $repository;
		$this->scst_resolver      = $resolver;
		$this->scst_authorization = $authorization;
	}

	/**
	 * Registers owned definitions, preview, status and authorized save effects.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_hooks() {
		add_filter( 'scst_field_definitions', array( $this, 'scst_register_fields' ) );
		add_filter( 'scst_validate_section', array( $this, 'scst_validate_fields' ), 10, 3 );
		add_action( 'template_redirect', array( $this, 'scst_maybe_render' ), 0 );
		add_action( 'scst_config_saved', array( $this, 'scst_sync_after_save' ), 20, 2 );
		add_action( 'admin_notices', array( $this, 'scst_admin_status' ) );
		add_action( 'scst_admin_page_after', array( $this, 'scst_preview_panel' ), 20 );
		add_action( 'admin_post_scst_public_preview', array( $this, 'scst_preview' ) );
	}

	/**
	 * Resolves this module's global values, never anonymous user overrides.
	 *
	 * @since 1.0.0
	 * @return array Enabled global settings, or empty under disable/recovery.
	 */
	private function scst_settings() {
		if ( $this->scst_authorization->scst_is_recovery() ) {
			return array();
		}
		$resolved = $this->scst_resolver->scst_resolve( 0, 'public' );
		return isset( $resolved['module_enabled']['public_modes'] ) && true === $resolved['module_enabled']['public_modes'] && isset( $resolved['settings'] ) && is_array( $resolved['settings'] ) ? $resolved['settings'] : array();
	}

	/**
	 * Tests the saved mode and real server expiry without changing data.
	 *
	 * @since 1.0.0
	 * @param array $settings Typed public_mode section.
	 * @param int   $now Current Unix UTC timestamp.
	 * @return bool Whether a temporary visitor presentation remains active.
	 */
	public function scst_is_active( $settings, $now ) {
		return isset( $settings['enabled'], $settings['mode'] ) && true === $settings['enabled'] && in_array( $settings['mode'], array( 'maintenance', 'coming_soon' ), true ) && ( ! isset( $settings['expires_at'] ) || $settings['expires_at'] > $now );
	}

	/**
	 * Preserves special protocols and only replaces ordinary visitor HTML.
	 *
	 * @since 1.0.0
	 * @return bool Whether this request is in the promised HTML surface.
	 */
	private function scst_is_html_request() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_is_json_request() || is_feed() || is_trackback() || is_robots() || is_favicon() || is_embed() || get_query_var( 'sitemap' ) || get_query_var( 'sitemap-stylesheet' ) ) {
			return false;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( $_SERVER['REQUEST_METHOD'] ) : 'get';
		$accept = isset( $_SERVER['HTTP_ACCEPT'] ) && is_string( $_SERVER['HTTP_ACCEPT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) : '';
		return in_array( $method, array( 'get', 'head' ), true ) && ( '' === $accept || false !== strpos( $accept, 'text/html' ) || false !== strpos( $accept, '*/*' ) );
	}

	/**
	 * Allows designated managers and explicitly selected roles through.
	 *
	 * @since 1.0.0
	 * @param array $settings Typed public_mode section.
	 * @return bool Whether the current authenticated visitor bypasses the page.
	 */
	private function scst_can_bypass( $settings ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$user = wp_get_current_user();
		return $this->scst_authorization->scst_is_protected_manager( $user->ID ) || ( isset( $settings['bypass_roles'] ) && array() !== array_intersect( $settings['bypass_roles'], $user->roles ) );
	}

	/**
	 * Emits the selected real 503/200 response without interfering with core auth.
	 *
	 * @since 1.0.0
	 */
	public function scst_maybe_render() {
		$settings = $this->scst_settings();
		if ( ! isset( $settings['public_mode'] ) || ! $this->scst_is_active( $settings['public_mode'], time() ) || ! $this->scst_is_html_request() || $this->scst_can_bypass( $settings['public_mode'] ) ) {
			return;
		}
		$mode = $settings['public_mode'];
		status_header( 'maintenance' === $mode['mode'] ? 503 : 200 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
		if ( 'maintenance' === $mode['mode'] ) {
			$retry = isset( $mode['expires_at'] ) ? max( 1, min( 86400, $mode['expires_at'] - time() ) ) : 3600;
			header( 'Retry-After: ' . $retry );
		}
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'HEAD' !== $_SERVER['REQUEST_METHOD'] ) {
			$this->scst_render_page( $mode, false );
		}
		exit;
	}
}
