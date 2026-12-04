<?php
/**
 * Client dashboard, guidance and bounded workspace integrations.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/trait-scst-workspace-schema.php';
require_once __DIR__ . '/trait-scst-workspace-dashboard.php';
require_once __DIR__ . '/trait-scst-workspace-guidance.php';
require_once __DIR__ . '/trait-scst-workspace-tables.php';
require_once __DIR__ . '/trait-scst-workspace-editor.php';
require_once __DIR__ . '/trait-scst-workspace-code.php';

/**
 * Applies the saved client workspace without granting WordPress authority.
 *
 * @since 1.0.0
 */
final class SCST_Workspace {
	use SCST_Workspace_Schema;
	use SCST_Workspace_Dashboard;
	use SCST_Workspace_Guidance;
	use SCST_Workspace_Tables;
	use SCST_Workspace_Editor;
	use SCST_Workspace_Code;

	/**
	 * Native configuration repository.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	private $scst_repository;
	/**
	 * Sparse settings resolver.
	 *
	 * @since 1.0.0
	 * @var SCST_Resolver
	 */
	private $scst_resolver;
	/**
	 * Protected management and audience authority.
	 *
	 * @since 1.0.0
	 * @var SCST_Authorization
	 */
	private $scst_authorization;
	/**
	 * Registered owned-page hooks mapped to entity UUIDs.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private $scst_page_hooks = array();
	/**
	 * Published dashboard source prepared for this request.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private $scst_dashboard_source = null;

	/**
	 * Stores the three shared services used by every module.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository    $repository Shared settings.
	 * @param SCST_Resolver      $resolver Effective client settings.
	 * @param SCST_Authorization $authorization Current authority.
	 */
	public function __construct( SCST_Repository $repository, SCST_Resolver $resolver, SCST_Authorization $authorization ) {
		$this->scst_repository    = $repository;
		$this->scst_resolver      = $resolver;
		$this->scst_authorization = $authorization;
	}

	/**
	 * Registers definitions and guarded native integration callbacks.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_hooks() {
		add_filter( 'scst_field_definitions', array( $this, 'scst_register_fields' ) );
		add_filter( 'scst_entity_definitions', array( $this, 'scst_register_entities' ) );
		add_filter( 'scst_validate_section', array( $this, 'scst_validate_fields' ), 10, 3 );
		add_filter( 'scst_validate_entity', array( $this, 'scst_validate_entity' ) );
		add_filter( 'scst_admin_field_is_custom', array( $this, 'scst_custom_field' ), 10, 3 );
		add_action( 'scst_admin_page_after', array( $this, 'scst_render_editor' ), 10, 2 );
		add_action( 'admin_post_scst_workspace_entity', array( $this, 'scst_handle_entity' ) );
		add_action( 'admin_post_scst_workspace_layout', array( $this, 'scst_handle_layout' ) );
		add_action( 'wp_ajax_scst_workspace_dismiss', array( $this, 'scst_dismiss_widget' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'scst_setup_dashboard' ), 100 );
		add_action( 'wp_dashboard_setup', array( $this, 'scst_remove_widgets' ), PHP_INT_MAX );
		add_filter( 'hidden_meta_boxes', array( $this, 'scst_before_dashboard_boxes' ), PHP_INT_MAX, 2 );
		add_filter( 'get_user_option_meta-box-order_dashboard', array( $this, 'scst_dashboard_order' ), 10, 3 );
		add_filter( 'get_user_option_screen_layout_dashboard', array( $this, 'scst_dashboard_columns' ), 10, 3 );
		add_filter( 'screen_layout_columns', array( $this, 'scst_layout_columns' ), 10, 2 );
		add_action( 'admin_menu', array( $this, 'scst_register_pages' ), 50 );
		add_action( 'admin_head', array( $this, 'scst_prepare_help' ), 99 );
		add_action( 'admin_notices', array( $this, 'scst_render_guidance' ), 30 );
		add_filter( 'screen_options_show_screen', array( $this, 'scst_screen_options' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'scst_enqueue' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'scst_login_code' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'scst_toolbar_code' ) );
		add_filter( 'manage_posts_columns', array( $this, 'scst_post_columns' ), 20, 2 );
		add_filter( 'manage_pages_columns', array( $this, 'scst_page_columns' ) );
		add_filter( 'manage_edit-comments_columns', array( $this, 'scst_comment_columns' ) );
		add_filter( 'manage_users_columns', array( $this, 'scst_user_columns' ) );
		add_action( 'manage_posts_custom_column', array( $this, 'scst_post_column' ), 10, 2 );
		add_action( 'manage_pages_custom_column', array( $this, 'scst_post_column' ), 10, 2 );
		add_action( 'manage_comments_custom_column', array( $this, 'scst_comment_column' ), 10, 2 );
		add_filter( 'manage_users_custom_column', array( $this, 'scst_user_column' ), 10, 3 );
		add_action( 'init', array( $this, 'scst_taxonomy_hooks' ), 30 );
		add_action( 'wp_login', array( $this, 'scst_record_login' ), 10, 2 );
		add_filter( 'upload_size_limit', array( $this, 'scst_upload_limit' ) );
		add_filter( 'wp_handle_upload_prefilter', array( $this, 'scst_upload_file' ) );
	}

	/**
	 * Checks the actual module switch and operator recovery.
	 *
	 * @since 1.0.0
	 * @return bool Whether workspace effects may run.
	 */
	private function scst_active() {
		$config = $this->scst_repository->scst_get_config();
		return true === ( $config['modules']['workspace'] ?? false ) && ! $this->scst_authorization->scst_is_recovery();
	}

	/**
	 * Resolves current client settings through the common authority boundary.
	 *
	 * @since 1.0.0
	 * @return array Current effective section map.
	 */
	private function scst_settings() {
		return $this->scst_resolver->scst_resolve( get_current_user_id(), 'admin' )['settings'];
	}

	/**
	 * Selects structurally valid owned records without rebinding local references.
	 *
	 * @since 1.0.0
	 * @param string $type Owned entity type.
	 * @return array Matching records keyed by UUID.
	 */
	private function scst_entities( $type ) {
		$config = $this->scst_repository->scst_get_config();
		$result = array();
		foreach ( $config['entities'] as $id => $entity ) {
			if ( is_array( $entity ) && ( $entity['type'] ?? '' ) === $type && is_string( $entity['title'] ?? null ) && is_array( $entity['data'] ?? null ) && is_array( $entity['audience'] ?? null ) ) {
				$result[ $id ] = $entity;
			}
		}
		return $result;
	}

	/**
	 * Checks activation, current core authority and independent entity audience.
	 *
	 * @since 1.0.0
	 * @param array $entity Saved owned record.
	 * @return bool Whether this client may receive its content.
	 */
	private function scst_visible( array $entity ) {
		return true === ( $entity['enabled'] ?? false ) && current_user_can( 'read' ) && $this->scst_authorization->scst_matches_audience( $entity['audience'], get_current_user_id() );
	}

	/**
	 * Expands the finite shared placeholder registry for rich or plain content.
	 *
	 * @since 1.0.0
	 * @param string $text Saved content.
	 * @param bool   $rich Whether safe rich markup is retained.
	 * @return string Escaped content suitable for this HTML region.
	 */
	private function scst_content( $text, $rich = false ) {
		$placeholders = new SCST_Placeholders();
		return $rich ? $placeholders->scst_expand( wp_kses_post( $text ), array(), 'html' ) : esc_html( $placeholders->scst_expand( $text ) );
	}

	/**
	 * Enqueues only relevant workspace/client assets and authorized scoped code.
	 *
	 * @since 1.0.0
	 */
	public function scst_enqueue() {
		if ( ! $this->scst_active() ) {
			return;
		}
		wp_enqueue_style( 'scst-workspace', SCST_URL . 'assets/workspace.css', array(), SCST_VERSION );
		wp_enqueue_script( 'scst-workspace', SCST_URL . 'assets/workspace.js', array(), SCST_VERSION, true );
		wp_localize_script(
			'scst-workspace',
			'scstWorkspace',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'scst_workspace_dismiss' ),
				'visibility'     => $this->scst_visibility(),
				'frameFailure'   => __( 'The Page could not be displayed here. Use the source link; normal dashboard widgets remain available.', 'studiocrest' ),
				'requestFailure' => __( 'The action could not be completed. Please try again.', 'studiocrest' ),
			)
		);
		$this->scst_admin_code();
	}
}
