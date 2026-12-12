<?php
/**
 * Native agency settings and their shared management shell.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/trait-scst-admin-fields.php';
require_once __DIR__ . '/trait-scst-admin-actions.php';
require_once __DIR__ . '/trait-scst-admin-access.php';

/**
 * Presents one consistent shell for all registered product modules.
 *
 * @since 1.0.0
 */
final class SCST_Admin {
	use SCST_Admin_Fields;
	use SCST_Admin_Actions;
	use SCST_Admin_Access;

	/**
	 * Native document persistence.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	private $scst_repository;
	/**
	 * Effective client settings.
	 *
	 * @since 1.0.0
	 * @var SCST_Resolver
	 */
	private $scst_resolver;
	/**
	 * Local management policy.
	 *
	 * @since 1.0.0
	 * @var SCST_Authorization
	 */
	private $scst_authorization;
	/**
	 * Current rejected proposal, preserved for correction.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private $scst_proposal = null;

	/**
	 * Original revision retained with a rejected proposal.
	 *
	 * @since 1.0.0
	 * @var int|null
	 */
	private $scst_proposal_revision = null;

	/**
	 * Rejected redirect proposal retained outside global settings.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private $scst_proposal_redirects = null;
	/**
	 * Recoverable save failure.
	 *
	 * @since 1.0.0
	 * @var WP_Error|null
	 */
	private $scst_error = null;

	/**
	 * Current control layer.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private $scst_edit_layer = 'global';

	/**
	 * Unique control counter within this response.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	private $scst_control_counter = 0;

	/**
	 * Receives the shared native services.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository    $repository Shared persistence.
	 * @param SCST_Resolver      $resolver Effective settings.
	 * @param SCST_Authorization $authorization Current account authority.
	 */
	public function __construct( SCST_Repository $repository, SCST_Resolver $resolver, SCST_Authorization $authorization ) {
		$this->scst_repository    = $repository;
		$this->scst_resolver      = $resolver;
		$this->scst_authorization = $authorization;
	}

	/**
	 * Registers the sidebar, forms and asynchronous module action.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_hooks() {
		add_action( 'admin_menu', array( $this, 'scst_register_menu' ) );
		add_action( 'scst_admin_page_after', array( $this, 'scst_access_panel' ), 10, 2 );
		add_action( 'admin_post_scst_agency_access', array( $this, 'scst_access_handle' ) );
		add_action( 'scst_render_control', array( $this, 'scst_render_control' ), 10, 4 );
		add_action( 'admin_init', array( $this, 'scst_save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scst_enqueue' ) );
		add_action( 'wp_ajax_scst_module_toggle', array( $this, 'scst_toggle_module' ) );
		add_filter( 'scst_redirect_registered_destination', array( $this, 'scst_qualify_redirect' ), 10, 3 );
	}

	/**
	 * Supplies both settings menus from the same ordered definition.
	 *
	 * @since 1.0.0
	 * @return array Page IDs and translated labels in customer task order.
	 */
	public function scst_navigation() {
		return array(
			'branding'     => __( 'Branding', 'studiocrest' ),
			'navigation'   => __( 'Navigation', 'studiocrest' ),
			'login'        => __( 'Login', 'studiocrest' ),
			'dashboard'    => __( 'Dashboard', 'studiocrest' ),
			'profiles'     => __( 'Profiles', 'studiocrest' ),
			'advanced'     => __( 'Advanced', 'studiocrest' ),
			'tools'        => __( 'Tools', 'studiocrest' ),
			'portability'  => __( 'Export/Import', 'studiocrest' ),
			'instructions' => __( 'Instructions', 'studiocrest' ),
			'support'      => __( 'Support', 'studiocrest' ),
		);
	}

	/**
	 * Builds an actual local or external destination.
	 *
	 * @since 1.0.0
	 * @param string $page Registered page ID.
	 * @return string Actual destination URL.
	 */
	public function scst_page_url( $page ) {
		return 'support' === $page ? 'https://codecanyon.net/user/webdesigntrade' : admin_url( 'admin.php?page=' . ( 'branding' === $page ? 'studiocrest' : 'studiocrest-' . $page ) );
	}

	/**
	 * Registers the product-owned sidebar parent and real destinations.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_menu() {
		if ( ! $this->scst_can_view() ) {
			return;
		}
		$identity  = $this->scst_identity();
		$menu_icon = 'dashicons-art';
		$icon      = $identity['icon'] ?? array();
		if ( 'dashicon' === ( $icon['type'] ?? '' ) && in_array( $icon['name'] ?? '', SCST_Schema::scst_get_dashicons(), true ) ) {
			$menu_icon = $icon['name'];
		} elseif ( 'media' === ( $icon['type'] ?? '' ) && 0 < ( $icon['media']['id'] ?? 0 ) ) {
			$image_url = wp_get_attachment_url( $icon['media']['id'] );
			$menu_icon = is_string( $image_url ) && '' !== $image_url ? $image_url : $menu_icon;
		}
		add_menu_page( $identity['name'], $identity['menu_label'], 'scst_manage', 'studiocrest', array( $this, 'scst_render_page' ), $menu_icon, 58 );
		foreach ( $this->scst_navigation() as $page => $label ) {
			add_submenu_page( 'studiocrest', $label, $label, 'scst_manage', 'support' === $page ? $this->scst_page_url( $page ) : ( 'branding' === $page ? 'studiocrest' : 'studiocrest-' . $page ), 'support' === $page ? '' : array( $this, 'scst_render_page' ) );
		}
	}

	/**
	 * Reads a page from the fixed set of owned destinations.
	 *
	 * @since 1.0.0
	 * @return string Registered page, or empty outside product screens.
	 */
	private function scst_current_page() {
		$slug = filter_input( INPUT_GET, 'page', FILTER_UNSAFE_RAW );
		$slug = is_string( $slug ) ? sanitize_key( $slug ) : '';
		if ( 'studiocrest' === $slug ) {
			return 'branding';
		}
		$page = str_starts_with( $slug, 'studiocrest-' ) ? substr( $slug, 12 ) : '';
		return array_key_exists( $page, $this->scst_navigation() ) && 'support' !== $page ? $page : '';
	}

	/**
	 * Loads local assets only on management screens that need them.
	 *
	 * @since 1.0.0
	 */
	public function scst_enqueue() {
		if ( ! $this->scst_can_view() ) {
			return; }
		wp_enqueue_script( 'scst-admin-menu', SCST_URL . 'assets/admin-menu.js', array(), SCST_VERSION, true );
		wp_add_inline_style( 'admin-menu', '#adminmenu #toplevel_page_studiocrest > a > .wp-menu-image > img{width:20px;height:20px;object-fit:contain;}' );
		if ( '' === $this->scst_current_page() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'scst-simplebar', SCST_URL . 'assets/vendor/simplebar.css', array(), '6.2.7' );
		wp_enqueue_style( 'scst-admin-shell', SCST_URL . 'assets/admin-shell.css', array( 'scst-simplebar' ), SCST_VERSION );
		wp_enqueue_script( 'scst-simplebar', SCST_URL . 'assets/vendor/simplebar.js', array(), '6.2.7', true );
		wp_enqueue_script( 'scst-admin-shell', SCST_URL . 'assets/admin-shell.js', array( 'wp-i18n', 'wp-date', 'media-editor', 'scst-simplebar' ), SCST_VERSION, true );
		wp_set_script_translations( 'scst-admin-shell', 'studiocrest', SCST_PATH . 'languages' );
		wp_localize_script(
			'scst-admin-shell',
			'scstAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'scst_module_toggle' ),
			)
		);
	}

	/**
	 * Renders the shared header, ordered links and actual workflow.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_page() {
		if ( ! $this->scst_can_view() ) {
			wp_die( esc_html__( 'You cannot manage these settings.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		$page       = $this->scst_current_page();
		$navigation = $this->scst_navigation();
		$identity   = $this->scst_identity();
		echo '<div class="wrap scst-admin"><header class="scst-topbar"><div class="scst-identity"><img src="' . esc_url( '' !== ( $identity['logo_url'] ?? '' ) ? $identity['logo_url'] : SCST_URL . 'assets/vendor/studio-shield.png' ) . '" class="' . ( '' === ( $identity['logo_url'] ?? '' ) ? 'scst-temporary-logo' : 'scst-agency-logo' ) . '" width="44" height="44" alt=""><div><h1>' . esc_html( $identity['name'] ) . '</h1><p>' . esc_html( $identity['subtitle'] ?? __( 'Agency branding and client administration', 'studiocrest' ) ) . '</p></div></div><div class="scst-header-actions"><a href="' . esc_url( $this->scst_documentation_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Docs', 'studiocrest' ) . '</a><a href="' . esc_url( $this->scst_page_url( 'support' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support', 'studiocrest' ) . '</a></div></header><nav class="scst-navigation" aria-label="' . esc_attr__( 'StudioCrest settings', 'studiocrest' ) . '">';
		foreach ( $navigation as $id => $label ) {
			echo '<a href="' . esc_url( $this->scst_page_url( $id ) ) . '"' . ( $id === $page ? ' aria-current="page"' : '' ) . ( 'support' === $id ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav><main class="scst-content"><h2>' . esc_html( $navigation[ $page ] ?? '' ) . '</h2>';
		$storage_error = $this->scst_repository->scst_get_storage_error();
		if ( is_wp_error( $storage_error ) ) {
			echo '<div class="notice notice-error scst-feedback" role="alert"><p>' . esc_html( $storage_error->get_error_message() ) . '</p></div>';
		}
		if ( is_wp_error( $this->scst_error ) ) {
			echo '<div class="notice notice-error scst-feedback" role="alert"><p>' . esc_html( $this->scst_error->get_error_message() ) . '</p></div>';
		} elseif ( 1 === filter_input( INPUT_GET, 'scst_saved', FILTER_VALIDATE_INT ) ) {
			echo '<div class="notice notice-success scst-feedback" role="status"><p>' . esc_html__( 'Settings saved.', 'studiocrest' ) . '</p></div>';
		}
		if ( 'instructions' === $page ) {
			$this->scst_instructions();
		} elseif ( 'tools' === $page ) {
			do_action( 'scst_render_tools' );
			do_action( 'scst_render_mail_tools' );
			do_action( 'scst_render_mail_logs' );
		} elseif ( 'portability' === $page ) {
			do_action( 'scst_render_portability' );
		} else {
			$this->scst_render_form( $page );
		}
		/**
		 * Renders standalone module controls after the primary page content and form.
		 *
		 * Callbacks may emit their own forms here without nesting the primary form.
		 *
		 * @since 1.0.0
		 * @param string $page    Current StudioCrest settings destination.
		 * @param array  $context Render context; error contains WP_Error or null.
		 */
		do_action( 'scst_admin_page_after', $page, array( 'error' => $this->scst_error ) );
		echo '</main><p class="scst-credit"><a href="https://www.flaticon.com/free-icon/shield_17281234" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Shield icon by afif fudin — Flaticon', 'studiocrest' ) . '</a></p>';
		$this->scst_modal();
		echo '</div>';
	}

	/**
	 * Returns trusted customer display identity with complete safe defaults.
	 *
	 * @since 1.0.0
	 * @return array Current display name, label, icon and presentation choices.
	 */
	private function scst_identity() {
		$defaults = array(
			'name'        => 'StudioCrest',
			'menu'        => 'StudioCrest',
			'menu_label'  => 'StudioCrest',
			'subtitle'    => __( 'Agency branding and client administration', 'studiocrest' ),
			'logo_url'    => '',
			'hide_client' => false,
		);
		$identity = apply_filters( 'scst_product_identity', $defaults );
		return is_array( $identity ) ? array_merge( $defaults, $identity ) : $defaults;
	}

	/**
	 * Applies the configured client concealment without removing manager access.
	 *
	 * @since 1.0.0
	 * @param int $user_id Optional. Zero means current account.
	 * @return bool Whether this account can open the management shell.
	 */
	private function scst_can_view( $user_id = 0 ) {
		$user_id  = 0 === $user_id ? get_current_user_id() : $user_id;
		$identity = $this->scst_identity();
		return $this->scst_authorization->scst_can_manage( 'settings', $user_id ) && ( true !== $identity['hide_client'] || $this->scst_authorization->scst_is_protected_manager( $user_id ) || $this->scst_authorization->scst_is_recovery() );
	}

	/**
	 * Uses the delivered guide, with the actual quick reference as interim target.
	 *
	 * @since 1.0.0
	 * @return string Reachable customer guide URL.
	 */
	private function scst_documentation_url() {
		return is_readable( SCST_PATH . 'documentation/index.html' ) ? SCST_URL . 'documentation/index.html' : $this->scst_page_url( 'instructions' );
	}

	/**
	 * Gives customers concise setup and recovery instructions.
	 *
	 * @since 1.0.0
	 */
	private function scst_instructions() {
		echo '<section class="scst-panel"><p>' . esc_html__( 'Apply your agency identity, simplify navigation and prepare a useful administration experience for your clients.', 'studiocrest' ) . '</p><h3>' . esc_html__( 'Set up your client experience', 'studiocrest' ) . '</h3><ol><li>' . esc_html__( 'Open Branding, choose your local logo and admin appearance, then select Save Changes.', 'studiocrest' ) . '</li><li>' . esc_html__( 'Use Navigation to rename, order and show destinations. Hiding a link and denying access are separate choices.', 'studiocrest' ) . '</li><li>' . esc_html__( 'Customize Login and preview it before saving. Keep the recovery instructions when changing the login entry URL.', 'studiocrest' ) . '</li><li>' . esc_html__( 'Prepare Dashboard content. Use Profiles for role settings or individual exceptions. Inherit removes an override; an empty value remains an explicit choice.', 'studiocrest' ) . '</li></ol><h3>' . esc_html__( 'Reuse settings', 'studiocrest' ) . '</h3><p>' . esc_html__( 'Use named presets for reusable snapshots. Export/Import transfers selected settings and owned content. Credentials and local authority stay on this site. Review media, source pages and named-user audiences on the receiving site.', 'studiocrest' ) . '</p><h3>' . esc_html__( 'Advanced settings and tools', 'studiocrest' ) . '</h3><p>' . esc_html__( 'Advanced contains client guidance, custom code, email delivery, public pages and modules. Tools contains scoped actions and mail attempts. An accepted attempt does not confirm delivery to an inbox.', 'studiocrest' ) . '</p><h3>' . esc_html__( 'Recover access', 'studiocrest' ) . '</h3><p>' . esc_html__( 'Keep at least one authorized agency manager. A server administrator can set SCST_RECOVERY_MODE to true in wp-config.php to bypass custom routes, restrictions and presentation while retaining data. Remove the constant after repair. Deactivation retains data; uninstall deletion is opt-in.', 'studiocrest' ) . '</p>';
		if ( is_readable( SCST_PATH . 'documentation/index.html' ) ) {
			echo '<p><a href="' . esc_url( $this->scst_documentation_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Access Documentation', 'studiocrest' ) . '</a></p>';
		}
		echo '</section>';
	}

	/**
	 * Supplies one native accessible dialog for real destructive actions.
	 *
	 * @since 1.0.0
	 */
	private function scst_modal() {
		echo '<dialog class="scst-modal" aria-labelledby="scst-modal-title"><form method="dialog"><header><h2 id="scst-modal-title">' . esc_html__( 'Confirm action', 'studiocrest' ) . '</h2><button type="button" data-scst-modal-cancel aria-label="' . esc_attr__( 'Close', 'studiocrest' ) . '">×</button></header><div class="scst-modal-body"><p data-scst-modal-message></p></div><footer><button type="button" class="button" data-scst-modal-cancel>' . esc_html__( 'Cancel', 'studiocrest' ) . '</button><button type="button" class="button button-primary" data-scst-modal-confirm>' . esc_html__( 'Confirm', 'studiocrest' ) . '</button></footer></form></dialog>';
	}
}
