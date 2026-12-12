<?php
/**
 * Agency branding and original client appearance output.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-scst-branding-fields.php';

/**
 * Applies validated identity and appearance settings without changing authority.
 *
 * @since 1.0.0
 */
final class SCST_Branding {

	/**
	 * Shared validated configuration repository.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	private SCST_Repository $scst_repository;

	/**
	 * Shared sparse client-settings resolver.
	 *
	 * @since 1.0.0
	 * @var SCST_Resolver
	 */
	private SCST_Resolver $scst_resolver;

	/**
	 * Shared management and recovery policy.
	 *
	 * @since 1.0.0
	 * @var SCST_Authorization
	 */
	private SCST_Authorization $scst_authorization;

	/**
	 * Prevents recursive translation filtering while resolving settings.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private bool $scst_translating = false;

	/**
	 * Request-local literal replacement rules, loaded after normal initialization.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private array $scst_text_rules = array();

	/**
	 * Whether translation replacement rules are safe to use in this request.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private bool $scst_rules_ready = false;

	/**
	 * Connects the three shared services without registering output early.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository    $repository Validated configuration service.
	 * @param SCST_Resolver      $resolver Effective settings service.
	 * @param SCST_Authorization $authorization Management and recovery service.
	 */
	public function __construct( SCST_Repository $repository, SCST_Resolver $resolver, SCST_Authorization $authorization ) {
		$this->scst_repository    = $repository;
		$this->scst_resolver      = $resolver;
		$this->scst_authorization = $authorization;
	}

	/**
	 * Registers schema and narrowly scoped runtime callbacks.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_hooks(): void {
		add_filter( 'scst_field_definitions', array( $this, 'scst_register_fields' ) );
		add_filter( 'scst_validate_section', array( $this, 'scst_validate_fields' ), 10, 3 );
		add_filter( 'scst_product_identity', array( $this, 'scst_product_identity' ) );
		add_filter( 'scst_branding_templates', array( $this, 'scst_templates' ) );
		add_action( 'scst_branding_preview', array( $this, 'scst_render_preview' ) );
		add_filter( 'admin_body_class', array( $this, 'scst_body_classes' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scst_enqueue' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'scst_enqueue_toolbar' ) );
		add_filter( 'body_class', array( $this, 'scst_frontend_classes' ) );
		add_filter( 'scst_login_font_stylesheet', array( $this, 'scst_font_stylesheet' ) );
		add_action( 'adminmenu', array( $this, 'scst_admin_logo' ) );
		add_action( 'admin_notices', array( $this, 'scst_resolution_notice' ), 10, 0 );
		add_action( 'scst_user_resolution_notice', array( $this, 'scst_resolution_notice' ) );
		add_filter( 'admin_footer_text', array( $this, 'scst_footer' ) );
		add_filter( 'update_footer', array( $this, 'scst_version' ), 20 );
		add_filter( 'get_site_icon_url', array( $this, 'scst_favicon' ), 20 );
		add_filter( 'login_headertext', array( $this, 'scst_login_text' ), 20 );
		add_filter( 'login_headerurl', array( $this, 'scst_login_url' ), 20 );
		add_action( 'admin_bar_menu', array( $this, 'scst_toolbar_identity' ), 10000 );
		add_filter( 'the_generator', array( $this, 'scst_generator' ), 20 );
		add_filter( 'widget_meta_poweredby', array( $this, 'scst_meta_credit' ), 20 );
		add_filter( 'pre_get_avatar_data', array( $this, 'scst_avatar' ), 99, 2 );
		add_filter( 'all_plugins', array( $this, 'scst_plugin_rows' ) );
		add_filter( 'plugin_row_meta', array( $this, 'scst_plugin_links' ), 20, 2 );
		add_action( 'init', array( $this, 'scst_prepare_replacements' ), 99 );
		add_action( 'scst_config_saved', array( $this, 'scst_prepare_replacements' ), 20, 0 );
		add_filter( 'gettext', array( $this, 'scst_gettext' ), 20, 3 );
		add_filter( 'gettext_with_context', array( $this, 'scst_gettext_context' ), 20, 4 );
		add_filter( 'ngettext', array( $this, 'scst_ngettext' ), 20, 5 );
		add_filter( 'ngettext_with_context', array( $this, 'scst_ngettext_context' ), 20, 6 );
		add_action( 'show_user_profile', array( $this, 'scst_preference_field' ) );
		add_action( 'personal_options_update', array( $this, 'scst_save_preference' ) );
	}

	/**
	 * Explains retained appearance conflicts to the affected account or its manager.
	 *
	 * @since 1.0.0
	 * @param int $user_id Optional. Account being edited; zero means the current account.
	 */
	public function scst_resolution_notice( int $user_id = 0 ): void {
		if ( $this->scst_authorization->scst_is_recovery() || ( 0 === $user_id && $this->scst_management_screen() ) ) {
			return;
		}
		$user_id = 0 === $user_id ? get_current_user_id() : $user_id;
		if ( get_current_user_id() !== $user_id && ( ! $this->scst_authorization->scst_can_manage( 'protected' ) || ! current_user_can( 'edit_user', $user_id ) ) ) {
			return;
		}
		$resolved = $this->scst_resolver->scst_resolve( $user_id );
		if ( true !== ( $resolved['module_enabled']['branding'] ?? false ) || array() === ( $resolved['resolution_errors'] ?? array() ) ) {
			return;
		}
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		echo '<div class="notice notice-warning scst-required-notice"><p>';
		if ( get_current_user_id() !== $user_id ) {
			/* translators: %s: Account display name. */
			echo esc_html( sprintf( __( 'Appearance settings for %s need review.', 'studiocrest' ), $user->display_name ) ) . ' ';
		}
		echo esc_html__( 'Saved appearance overrides conflict with the current inherited settings. Inherited appearance is temporarily active. The saved overrides are retained.', 'studiocrest' ) . ' ';
		if ( $this->scst_authorization->scst_can_manage( 'protected' ) && current_user_can( 'edit_user', $user_id ) ) {
			$url = add_query_arg(
				array(
					'page'         => 'studiocrest',
					'scst_scope'   => 'user',
					'scst_subject' => $user_id,
				),
				admin_url( 'admin.php' )
			);
			echo '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Review appearance settings', 'studiocrest' ) . '</a>';
		} else {
			echo esc_html__( 'Ask your agency manager to review your appearance settings.', 'studiocrest' );
		}
		echo '</p></div>';
	}

	/**
	 * Adds owned roots to the common schema registry.
	 *
	 * @since 1.0.0
	 * @param array $definitions Existing module field definitions.
	 * @return array Extended definitions.
	 */
	public function scst_register_fields( array $definitions ): array {
		return array_merge( $definitions, SCST_Branding_Fields::scst_definitions() );
	}

	/**
	 * Validates relationships after the common typed validator.
	 *
	 * @since 1.0.0
	 * @param array|WP_Error $candidate Typed section or prior validation error.
	 * @param string         $section Canonical section path.
	 * @param string         $context Save, profile, user, import or preset.
	 * @return array|WP_Error Unchanged valid value or a field-specific error.
	 */
	public function scst_validate_fields( array|WP_Error $candidate, string $section, string $context ): array|WP_Error {
		$section = str_starts_with( $section, 'global.' ) ? $section : 'global.' . $section;
		if ( is_wp_error( $candidate ) ) {
			return $candidate;
		}
		if ( 'global.appearance' === $section ) {
			if ( ! empty( $candidate['background']['gradient'] ) && ! empty( $candidate['background']['image']['id'] ) ) {
				return new WP_Error( 'scst_branding_background', __( 'Choose either a gradient or a local background image.', 'studiocrest' ), array( 'path' => $section . '.background.image' ) );
			}
			if ( 'schedule' === ( $candidate['mode'] ?? '' ) && isset( $candidate['schedule_start'], $candidate['schedule_end'] ) && $candidate['schedule_start'] === $candidate['schedule_end'] ) {
				return new WP_Error( 'scst_branding_schedule', __( 'Choose different start and end times for the daily dark-mode schedule.', 'studiocrest' ), array( 'path' => $section . '.schedule_end' ) );
			}
			foreach ( array( 'light', 'dark' ) as $palette_key ) {
				$palette           = $candidate[ $palette_key ] ?? array();
				$palette['button'] = $this->scst_color( $palette, 'button', '#1047dc' );
				foreach ( array( array( 'text', 'surface' ), array( 'muted', 'surface' ), array( 'link', 'surface' ), array( 'link_hover', 'surface' ), array( 'text', 'body' ), array( 'menu_text', 'menu' ), array( 'menu_text', 'menu_hover' ), array( 'menu_active', 'menu_current' ), array( 'bar_text', 'bar' ), array( 'bar_text', 'bar_hover' ), array( 'field_text', 'field' ), array( 'button_text', 'button' ), array( 'button_text', 'button_hover' ) ) as $pair ) {
					if ( isset( $palette[ $pair[0] ], $palette[ $pair[1] ] ) && 4.5 > $this->scst_contrast( $palette[ $pair[0] ], $palette[ $pair[1] ] ) ) {
						return new WP_Error( 'scst_branding_contrast', __( 'Choose foreground and background colors with at least 4.5:1 contrast.', 'studiocrest' ), array( 'path' => $section . '.' . $palette_key . '.' . $pair[0] ) );
					}
				}
			}
		}
		if ( 'global.branding' === $section && ! empty( $candidate['self_label']['enabled'] ) ) {
			if ( '' === trim( $candidate['self_label']['name'] ?? '' ) || '' === trim( $candidate['self_label']['menu_label'] ?? '' ) ) {
				return new WP_Error( 'scst_branding_identity', __( 'An enabled agency plugin identity needs a plugin name and menu label.', 'studiocrest' ), array( 'path' => $section . '.self_label.name' ) );
			}
		}
		if ( 'global.text_replacements' === $section ) {
			$identities = array();
			foreach ( $candidate as $index => $rule ) {
				if ( ! empty( $rule['enabled'] ) && '' === ( $rule['find'] ?? '' ) ) {
					return new WP_Error( 'scst_branding_find', __( 'An enabled replacement needs text to find.', 'studiocrest' ), array( 'path' => $section . '.' . $index . '.find' ) );
				}
				$id = $rule['id'] ?? '';
				if ( '' === $id || in_array( $id, $identities, true ) ) {
					return new WP_Error( 'scst_branding_rule_identity', __( 'Each text replacement needs its own nonempty identity.', 'studiocrest' ), array( 'path' => $section . '.' . $index . '.id' ) );
				}
				$identities[] = $id;
			}
		}
		if ( 'global.status_colors' === $section && ! empty( $candidate['enabled'] ) ) {
			foreach ( $candidate as $status => $color ) {
				if ( 'enabled' !== $status && 4.5 > $this->scst_contrast( '#17233b', $color ) ) {
					return new WP_Error( 'scst_branding_status_contrast', __( 'Choose a status background that keeps dark row text readable at 4.5:1 contrast.', 'studiocrest' ), array( 'path' => $section . '.' . $status ) );
				}
			}
		}
		// Context is supplied by the common validator; all contexts share these rules.
		if ( ! in_array( $context, array( 'save', 'profile', 'user', 'import', 'preset', 'preview', 'default' ), true ) ) {
			return $candidate;
		}
		return $candidate;
	}

	/**
	 * Returns effective settings only while the module may affect output.
	 *
	 * @since 1.0.0
	 * @param string $surface Requested registered surface. Default admin.
	 * @return array Effective sections or an empty disabled result.
	 */
	private function scst_settings( string $surface = 'admin' ): array {
		if ( $this->scst_authorization->scst_is_recovery() ) {
			return array();
		}
		$resolved = $this->scst_resolver->scst_resolve( get_current_user_id(), $surface );
		if ( empty( $resolved['module_enabled']['branding'] ) ) {
			return array();
		}
		return $resolved['settings'] ?? array();
	}

	/**
	 * Detects the protected StudioCrest settings shell without trusting request data.
	 *
	 * @since 1.0.0
	 * @return bool Whether client appearance should leave the management shell alone.
	 */
	private function scst_management_screen(): bool {
		global $plugin_page;
		return is_string( $plugin_page ) && ( str_starts_with( $plugin_page, 'studiocrest' ) || str_starts_with( $plugin_page, 'scst-' ) );
	}

	/**
	 * Adds output classes for selected appearance and layout only.
	 *
	 * @since 1.0.0
	 * @param string $classes Existing body classes.
	 * @return string Extended body classes.
	 */
	public function scst_body_classes( string $classes ): string {
		$settings = $this->scst_settings();
		$style    = $settings['appearance'] ?? array();
		if ( ! empty( $settings['status_colors']['enabled'] ) && ! $this->scst_management_screen() ) {
			$classes .= ' scst-status-colors';
		}
		if ( $this->scst_management_screen() || empty( $style['enabled'] ) ) {
			return $classes;
		}
		$mode     = $this->scst_mode( $style );
		$classes .= ' scst-branded-admin scst-appearance-' . ( 'system' === $mode ? 'light scst-mode-system' : $mode );
		$classes .= 'compact' === ( $style['template'] ?? '' ) ? ' scst-template-compact' : ' scst-template-standard';
		$classes .= 'horizontal' === ( $style['layout']['orientation'] ?? '' ) ? ' scst-menu-horizontal' : '';
		$classes .= 'click' === ( $style['layout']['submenu_interaction'] ?? '' ) ? ' scst-submenu-click' : '';
		$classes .= empty( $style['layout']['show_profile_avatar'] ) ? ' scst-hide-profile-avatar' : '';
		$classes .= empty( $style['layout']['show_profile_name'] ) ? ' scst-hide-profile-name' : '';
		if ( ! empty( $style['layout']['collapsed'] ) && ! str_contains( ' ' . $classes . ' ', ' folded ' ) ) {
			$classes .= ' folded';
		}
		return $classes;
	}

	/**
	 * Resolves a light, dark or system mode after shared preference resolution.
	 *
	 * @since 1.0.0
	 * @param array $appearance Effective appearance settings.
	 * @return string Light, dark or system.
	 */
	private function scst_mode( array $appearance ): string {
		$mode = $appearance['mode'] ?? 'light';
		if ( 'schedule' !== $mode ) {
			return in_array( $mode, array( 'light', 'dark', 'system' ), true ) ? $mode : 'light';
		}
		$now   = current_datetime()->format( 'H:i' );
		$start = $appearance['schedule_start'] ?? '18:00';
		$end   = $appearance['schedule_end'] ?? '08:00';
		$dark  = $start < $end ? ( $now >= $start && $now < $end ) : ( $now >= $start || $now < $end );
		return $dark ? 'dark' : 'light';
	}

	/**
	 * Enqueues local styles/scripts only for actual branding output or preview.
	 *
	 * @since 1.0.0
	 */
	public function scst_enqueue(): void {
		$settings = $this->scst_settings();
		$preview  = $this->scst_management_screen();
		if ( array() === $settings && ! $preview ) {
			return;
		}
		$appearance = $settings['appearance'] ?? array();
		$logo       = ! empty( $settings['branding']['admin_logo']['enabled'] );
		$status     = ! empty( $settings['status_colors']['enabled'] );
		if ( empty( $appearance['enabled'] ) && ! $logo && ! $status && ! $preview ) {
			return;
		}
		$main = dirname( __DIR__, 2 ) . '/studiocrest.php';
		wp_enqueue_style( 'scst-branding', plugins_url( 'assets/branding.css', $main ), array(), '1.0.0' );
		wp_enqueue_script( 'scst-branding', plugins_url( 'assets/branding.js', $main ), array(), '1.0.0', true );
		wp_localize_script(
			'scst-branding',
			'scstBranding',
			array(
				'expand'    => __( 'Expand submenu', 'studiocrest' ),
				'collapse'  => __( 'Collapse submenu', 'studiocrest' ),
				'templates' => $preview ? $this->scst_templates( array() ) : array(),
				'siteTime'  => $preview ? current_datetime()->format( 'H:i' ) : '',
			)
		);
		if ( 'inter' === ( $appearance['typography']['font'] ?? '' ) || $preview ) {
			wp_enqueue_style( 'scst-inter', $this->scst_font_stylesheet( '' ), array(), '1.0.0' );
		}
		if ( ! $preview && ! empty( $appearance['enabled'] ) ) {
			wp_add_inline_style( 'scst-branding', $this->scst_appearance_css( $appearance ) );
			if ( ! empty( $appearance['enforce'] ) ) {
				wp_add_inline_style( 'scst-branding', 'body.scst-branded-admin #color-picker{display:none;}' );
			}
		}
		if ( ! $preview && $status ) {
			wp_add_inline_style( 'scst-branding', $this->scst_status_css( $settings['status_colors'] ) );
		}
	}

	/**
	 * Supplies the local licensed font stylesheet to the login module.
	 *
	 * @since 1.0.0
	 * @param string $url Previously supplied stylesheet URL.
	 * @return string Same-site Inter stylesheet URL.
	 */
	public function scst_font_stylesheet( string $url ): string {
		if ( '' !== $url ) {
			return $url;
		}
		return plugins_url( 'assets/fonts/inter.css', dirname( __DIR__, 2 ) . '/studiocrest.php' );
	}

	/**
	 * Identifies a toolbar-only frontend appearance without styling site content.
	 *
	 * @since 1.0.0
	 * @param array $classes Existing public body classes.
	 * @return array Extended classes.
	 */
	public function scst_frontend_classes( array $classes ): array {
		$appearance = $this->scst_settings( 'frontend-toolbar' )['appearance'] ?? array();
		if ( ! is_admin_bar_showing() || empty( $appearance['enabled'] ) || ! apply_filters( 'scst_navigation_frontend_style', false ) ) {
			return $classes;
		}
		$mode      = $this->scst_mode( $appearance );
		$classes[] = 'scst-toolbar-branded';
		$classes[] = 'scst-appearance-' . ( 'system' === $mode ? 'light' : $mode );
		if ( 'system' === $mode ) {
			$classes[] = 'scst-mode-system';
		}
		return $classes;
	}

	/**
	 * Enqueues only selected toolbar colors on the logged-in public surface.
	 *
	 * @since 1.0.0
	 */
	public function scst_enqueue_toolbar(): void {
		$appearance = $this->scst_settings( 'frontend-toolbar' )['appearance'] ?? array();
		if ( ! is_admin_bar_showing() || empty( $appearance['enabled'] ) || ! apply_filters( 'scst_navigation_frontend_style', false ) ) {
			return;
		}
		$main = dirname( __DIR__, 2 ) . '/studiocrest.php';
		wp_enqueue_style( 'scst-branding', plugins_url( 'assets/branding.css', $main ), array(), '1.0.0' );
		wp_enqueue_script( 'scst-branding', plugins_url( 'assets/branding.js', $main ), array(), '1.0.0', true );
		$css = '';
		foreach ( array( 'light', 'dark' ) as $mode ) {
			$p    = $appearance[ $mode ] ?? array();
			$s    = 'body.scst-toolbar-branded.scst-appearance-' . $mode;
			$css .= $s . ' #wpadminbar,' . $s . ' #wpadminbar .ab-sub-wrapper{background:' . $this->scst_color( $p, 'bar', '#17233b' ) . ';}' . $s . ' #wpadminbar .ab-item,' . $s . ' #wpadminbar .ab-icon:before{color:' . $this->scst_color( $p, 'bar_text', '#ffffff' ) . ';}' . $s . ' #wpadminbar .ab-item:hover,' . $s . ' #wpadminbar .ab-item:focus{background:' . $this->scst_color( $p, 'bar_hover', '#263e66' ) . ';}';
		}
		if ( 'inter' === ( $appearance['typography']['font'] ?? '' ) ) {
			wp_enqueue_style( 'scst-inter', $this->scst_font_stylesheet( '' ), array(), '1.0.0' );
			$css .= 'body.scst-toolbar-branded #wpadminbar *{font-family:"Inter",sans-serif;}';
		}
		wp_add_inline_style( 'scst-branding', $css );
	}

	/**
	 * Resolves an existing local image, ignoring untrusted URL hints.
	 *
	 * @since 1.0.0
	 * @param array $reference Validated media reference.
	 * @return string Image URL, or empty when unavailable.
	 */
	private function scst_media_url( array $reference ): string {
		$id = $reference['id'] ?? 0;
		if ( ! is_int( $id ) || 1 > $id || ! wp_attachment_is_image( $id ) ) {
			return '';
		}
		$file = get_attached_file( $id );
		if ( ! is_string( $file ) || ! is_file( $file ) ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $id, 'full' );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * Prints one accessible brand row for the existing admin menu.
	 *
	 * @since 1.0.0
	 */
	public function scst_admin_logo(): void {
		$settings = $this->scst_settings();
		$logo     = $settings['branding']['admin_logo'] ?? array();
		if ( empty( $logo['enabled'] ) || $this->scst_management_screen() ) {
			return;
		}
		$primary = $this->scst_media_url( $logo['light'] ?? array() );
		if ( '' === $primary ) {
			return;
		}
		$link = '' !== ( $logo['link'] ?? '' ) ? $logo['link'] : admin_url();
		$alt  = $logo['alt'] ?? '';
		$high = $this->scst_media_url( $logo['high_density'] ?? array() );
		echo '<li class="scst-admin-brand"><a href="' . esc_url( $link ) . '" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
		foreach ( array( 'light', 'dark', 'collapsed' ) as $variant ) {
			$image = 'light' === $variant ? $primary : $this->scst_media_url( $logo[ $variant ] ?? array() );
			$image = '' === $image ? $primary : $image;
			echo '<img class="scst-brand-logo scst-brand-logo-' . esc_attr( $variant ) . '" src="' . esc_url( $image ) . '" alt="' . esc_attr( $alt ) . '" width="' . esc_attr( (string) ( $logo['width'] ?? 120 ) ) . '" height="' . esc_attr( (string) ( $logo['height'] ?? 40 ) ) . '"';
			if ( 'light' === $variant && '' !== $high ) {
				echo ' srcset="' . esc_url( $primary ) . ' 1x, ' . esc_url( $high ) . ' 2x"';
			}
			echo '>';
		}
		echo '</a></li>';
	}

	/**
	 * Replaces the admin footer only when deliberately enabled.
	 *
	 * @since 1.0.0
	 * @param string $text Existing footer HTML.
	 * @return string Safe selected footer HTML.
	 */
	public function scst_footer( string $text ): string {
		$footer = $this->scst_settings()['branding']['footer'] ?? array();
		return ! empty( $footer['enabled'] ) ? wp_kses_post( $footer['content'] ?? '' ) : $text;
	}

	/**
	 * Preserves, hides or replaces the admin version presentation.
	 *
	 * @since 1.0.0
	 * @param string $text Existing version HTML.
	 * @return string Version presentation.
	 */
	public function scst_version( string $text ): string {
		$footer = $this->scst_settings()['branding']['footer'] ?? array();
		if ( empty( $footer['enabled'] ) ) {
			return $text;
		}
		return match ( $footer['version_mode'] ?? 'original' ) {
			'hide' => '',
			'custom' => esc_html( $footer['version_text'] ?? '' ),
			default => $text,
		};
	}

	/**
	 * Replaces the site-icon URL only on selected admin/login surfaces.
	 *
	 * @since 1.0.0
	 * @param string $url Existing icon URL.
	 * @return string Existing or verified local icon URL.
	 */
	public function scst_favicon( string $url ): string {
		global $pagenow;
		$is_login = 'wp-login.php' === $pagenow;
		$settings = $this->scst_settings( $is_login ? 'login' : 'admin' );
		$favicon  = $settings['branding']['favicon'] ?? array();
		if ( empty( $favicon['enabled'] ) || ( $is_login ? empty( $favicon['login'] ) : ( ! is_admin() || empty( $favicon['admin'] ) ) ) ) {
			return $url;
		}
		$selected = $this->scst_media_url( $favicon['image'] ?? array() );
		return '' !== $selected ? $selected : $url;
	}

	/**
	 * Uses the current site name for deliberately white-labeled login identity.
	 *
	 * @since 1.0.0
	 * @param string $text Existing login logo title.
	 * @return string Login title text.
	 */
	public function scst_login_text( string $text ): string {
		$settings = $this->scst_settings( 'login' );
		return ! empty( $settings['branding']['removal']['login_identity'] ) ? get_bloginfo( 'name' ) : $text;
	}

	/**
	 * Uses the site home as the selected login identity link.
	 *
	 * @since 1.0.0
	 * @param string $url Existing login logo link.
	 * @return string Login logo destination.
	 */
	public function scst_login_url( string $url ): string {
		$settings = $this->scst_settings( 'login' );
		return ! empty( $settings['branding']['removal']['login_identity'] ) ? home_url( '/' ) : $url;
	}

	/**
	 * Removes selected toolbar identity and replaces only the greeting title.
	 *
	 * @since 1.0.0
	 * @param WP_Admin_Bar $bar Current toolbar object.
	 */
	public function scst_toolbar_identity( WP_Admin_Bar $bar ): void {
		$settings = $this->scst_settings( is_admin() ? 'admin' : 'frontend-toolbar' );
		$removal  = $settings['branding']['removal'] ?? array();
		if ( ! empty( $removal['toolbar_logo'] ) ) {
			$bar->remove_node( 'wp-logo' );
		}
		$account = $bar->get_node( 'my-account' );
		if ( ! empty( $removal['custom_greeting'] ) && $account ) {
			$user           = wp_get_current_user();
			$prefix         = $removal['greeting'] ?? '';
			$greet          = '' === $prefix ? '' : $prefix . ' ';
			$account->title = '<span class="display-name">' . esc_html( $greet . $user->display_name ) . '</span>' . get_avatar( $user->ID, 26 );
			$bar->add_node( (array) $account );
		}
	}

	/**
	 * Removes generator output only when selected, without a security claim.
	 *
	 * @since 1.0.0
	 * @param string $html Existing generator markup.
	 * @return string Generator markup or empty.
	 */
	public function scst_generator( string $html ): string {
		$settings = $this->scst_settings( is_admin() ? 'admin' : 'public' );
		return ! empty( $settings['branding']['removal']['generator'] ) ? '' : $html;
	}

	/**
	 * Removes selected attribution from an actual meta widget.
	 *
	 * @since 1.0.0
	 * @param string $html Existing attribution.
	 * @return string Attribution or empty.
	 */
	public function scst_meta_credit( string $html ): string {
		$settings = $this->scst_settings( 'public' );
		return ! empty( $settings['branding']['removal']['meta_credit'] ) ? '' : $html;
	}

	/**
	 * Adds a verified local default-avatar fallback without overriding custom avatars.
	 *
	 * @since 1.0.0
	 * @param array $arguments Current avatar arguments.
	 * @param mixed $identity WordPress avatar user/email/comment identity.
	 * @return array Avatar arguments.
	 */
	public function scst_avatar( array $arguments, mixed $identity ): array {
		$avatar = $this->scst_settings( is_admin() ? 'admin' : 'public' )['branding']['avatar'] ?? array();
		if ( empty( $avatar['enabled'] ) || isset( $arguments['url'] ) || false === $identity ) {
			return $arguments;
		}
		$url = $this->scst_media_url( $avatar['image'] ?? array() );
		if ( '' !== $url ) {
			$arguments['default']      = $url;
			$arguments['url']          = $url;
			$arguments['found_avatar'] = true;
		}
		return $arguments;
	}

	/**
	 * Supplies self-label data to the common shell without changing technical IDs.
	 *
	 * @since 1.0.0
	 * @param array $identity Existing display-identity defaults.
	 * @return array Selected display identity.
	 */
	public function scst_product_identity( array $identity ): array {
		$label = $this->scst_settings()['branding']['self_label'] ?? array();
		if ( empty( $label['enabled'] ) ) {
			return $identity;
		}
		$identity             = array_merge( $identity, $label );
		$identity['logo_url'] = $this->scst_media_url( $label['logo'] ?? array() );
		return $identity;
	}

	/**
	 * Replaces selected plugin-row display metadata while retaining its filename.
	 *
	 * @since 1.0.0
	 * @param array $plugins Installed plugin metadata keyed by filename.
	 * @return array Display metadata.
	 */
	public function scst_plugin_rows( array $plugins ): array {
		$key   = plugin_basename( dirname( __DIR__, 2 ) . '/studiocrest.php' );
		$label = $this->scst_settings()['branding']['self_label'] ?? array();
		if ( empty( $label['enabled'] ) || ! isset( $plugins[ $key ] ) ) {
			return $plugins;
		}
		foreach ( array(
			'name'        => 'Name',
			'description' => 'Description',
			'author'      => 'Author',
			'site_url'    => 'PluginURI',
			'author_url'  => 'AuthorURI',
		) as $field => $target ) {
			$plugins[ $key ][ $target ] = $label[ $field ] ?? '';
		}
		$plugins[ $key ]['Title']      = $plugins[ $key ]['Name'];
		$plugins[ $key ]['AuthorName'] = $plugins[ $key ]['Author'];
		return $plugins;
	}

	/**
	 * Hides selected nonessential original row links on this plugin only.
	 *
	 * @since 1.0.0
	 * @param array  $links Existing plugin row links.
	 * @param string $file Plugin basename.
	 * @return array Selected links.
	 */
	public function scst_plugin_links( array $links, string $file ): array {
		$label = $this->scst_settings()['branding']['self_label'] ?? array();
		if ( plugin_basename( dirname( __DIR__, 2 ) . '/studiocrest.php' ) === $file && ! empty( $label['enabled'] ) && ! empty( $label['hide_details'] ) ) {
			return array();
		}
		return $links;
	}

	/**
	 * Primes literal rules once after initialization, avoiding translation recursion.
	 *
	 * @since 1.0.0
	 */
	public function scst_prepare_replacements(): void {
		if ( ! did_action( 'init' ) || $this->scst_translating ) {
			return;
		}
		$this->scst_rules_ready = false;
		$this->scst_translating = true;
		try {
			$this->scst_text_rules  = $this->scst_settings( is_admin() ? 'admin' : 'public' )['text_replacements'] ?? array();
			$this->scst_rules_ready = true;
		} finally {
			$this->scst_translating = false;
		}
	}

	/**
	 * Filters an ordinary translated string through literal rules.
	 *
	 * @since 1.0.0
	 * @param string $translation Current translated value.
	 * @param string $original Original source value.
	 * @param string $domain Text domain.
	 * @return string Replaced translation.
	 */
	public function scst_gettext( string $translation, string $original, string $domain ): string {
		return $this->scst_replace_text( $translation, $domain, $original );
	}

	/**
	 * Filters a context-aware translation without modifying its context.
	 *
	 * @since 1.0.0
	 * @param string $translation Current translated value.
	 * @param string $original Source value.
	 * @param string $context Original translation context.
	 * @param string $domain Text domain.
	 * @return string Replaced translation.
	 */
	public function scst_gettext_context( string $translation, string $original, string $context, string $domain ): string {
		return $this->scst_replace_text( $translation, $domain, $original . $context );
	}

	/**
	 * Filters an already selected plural translation.
	 *
	 * @since 1.0.0
	 * @param string $translation Selected translated form.
	 * @param string $single Singular source.
	 * @param string $plural Plural source.
	 * @param int    $number WordPress plural selector.
	 * @param string $domain Text domain.
	 * @return string Replaced translation.
	 */
	public function scst_ngettext( string $translation, string $single, string $plural, int $number, string $domain ): string {
		return $this->scst_replace_text( $translation, $domain, 1 === $number ? $single : $plural );
	}

	/**
	 * Filters a selected context-aware plural translation.
	 *
	 * @since 1.0.0
	 * @param string $translation Selected translation.
	 * @param string $single Singular source.
	 * @param string $plural Plural source.
	 * @param int    $number Plural selector.
	 * @param string $context Translation context.
	 * @param string $domain Text domain.
	 * @return string Replaced translation.
	 */
	public function scst_ngettext_context( string $translation, string $single, string $plural, int $number, string $context, string $domain ): string {
		return $this->scst_replace_text( $translation, $domain, ( 1 === $number ? $single : $plural ) . $context );
	}

	/**
	 * Applies bounded literal rules to text nodes and preserves all tag attributes.
	 *
	 * @since 1.0.0
	 * @param string $translation Existing translation.
	 * @param string $domain Text domain.
	 * @param string $source Source string used to reject empty-origin work.
	 * @return string Replaced safe text nodes within original markup.
	 */
	private function scst_replace_text( string $translation, string $domain, string $source ): string {
		global $pagenow;
		if ( 'wp-login.php' === $pagenow ) {
			return $translation;
		}
		if ( $this->scst_translating || '' === $source || $this->scst_management_screen() || $this->scst_authorization->scst_is_recovery() || ! did_action( 'init' ) ) {
			return $translation;
		}
		if ( ! $this->scst_rules_ready ) {
			return $translation;
		}
		$rules = $this->scst_text_rules;
		foreach ( $rules as $rule ) {
			if ( empty( $rule['enabled'] ) || '' === ( $rule['find'] ?? '' ) || ( '' !== ( $rule['domain'] ?? '' ) && $domain !== $rule['domain'] ) ) {
				continue;
			}
			$scope = $rule['scope'] ?? 'admin';
			if ( ( is_admin() && 'public' === $scope ) || ( ! is_admin() && 'admin' === $scope ) ) {
				continue;
			}
			$parts   = wp_html_split( $translation );
			$in_link = false;
			foreach ( $parts as $index => $part ) {
				if ( str_starts_with( $part, '<' ) ) {
					if ( preg_match( '/^<a(?:\s|>)/i', $part ) ) {
						$in_link = true;
					} elseif ( preg_match( '/^<\/a\s*>/i', $part ) ) {
						$in_link = false;
					}
					continue;
				}
				if ( $in_link && empty( $rule['link_labels'] ) ) {
					continue;
				}
				$replacement     = htmlspecialchars( $rule['replacement'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false );
				$parts[ $index ] = ! empty( $rule['case_sensitive'] ) ? str_replace( $rule['find'], $replacement, $part ) : str_ireplace( $rule['find'], $replacement, $part );
			}
			$translation = implode( '', $parts );
		}
		return $translation;
	}

	/**
	 * Adds the allowed current-user appearance preference to the native profile.
	 *
	 * @since 1.0.0
	 * @param WP_User $user Current profile owner.
	 */
	public function scst_preference_field( WP_User $user ): void {
		$appearance = $this->scst_settings()['appearance'] ?? array();
		if ( get_current_user_id() !== $user->ID || empty( $appearance['enabled'] ) || empty( $appearance['allow_user_preference'] ) || ! empty( $appearance['enforce'] ) ) {
			return;
		}
		$preference = get_user_meta( $user->ID, 'scst_appearance_preference', true );
		echo '<h2>' . esc_html__( 'Admin appearance', 'studiocrest' ) . '</h2><table class="form-table"><tr><th><label for="scst-appearance-preference">' . esc_html__( 'Appearance mode', 'studiocrest' ) . '</label></th><td><select id="scst-appearance-preference" name="scst_appearance_preference">';
		foreach ( array(
			''       => __( 'Use site setting', 'studiocrest' ),
			'light'  => __( 'Light', 'studiocrest' ),
			'dark'   => __( 'Dark', 'studiocrest' ),
			'system' => __( 'System preference', 'studiocrest' ),
		) as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $preference, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		wp_nonce_field( 'scst_appearance_preference', 'scst_appearance_nonce' );
		echo '</td></tr></table>';
	}

	/**
	 * Saves only the authenticated user's own allowed mode choice.
	 *
	 * @since 1.0.0
	 * @param int $user_id Native profile owner ID.
	 */
	public function scst_save_preference( int $user_id ): void {
		if ( get_current_user_id() !== $user_id || ! current_user_can( 'read' ) || ! isset( $_POST['scst_appearance_nonce'], $_POST['scst_appearance_preference'] ) || ! is_string( $_POST['scst_appearance_nonce'] ) || ! is_string( $_POST['scst_appearance_preference'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['scst_appearance_nonce'] ) ), 'scst_appearance_preference' ) ) {
			return;
		}
		$appearance = $this->scst_settings()['appearance'] ?? array();
		if ( empty( $appearance['enabled'] ) || empty( $appearance['allow_user_preference'] ) || ! empty( $appearance['enforce'] ) ) {
			return;
		}
		$preference = sanitize_key( wp_unslash( $_POST['scst_appearance_preference'] ) );
		if ( '' === $preference ) {
			delete_user_meta( $user_id, 'scst_appearance_preference' );
		} elseif ( in_array( $preference, array( 'light', 'dark', 'system' ), true ) ) {
			update_user_meta( $user_id, 'scst_appearance_preference', $preference );
		}
	}

	/**
	 * Returns original appearance starting snapshots for an explicit Apply action.
	 *
	 * @since 1.0.0
	 * @param array $templates Previously registered templates.
	 * @return array Original portable appearance snapshots.
	 */
	public function scst_templates( array $templates ): array {
		$default                         = SCST_Branding_Fields::scst_definitions()['global.appearance']['default'];
		$default['enabled']              = true;
		$compact                         = $default;
		$compact['template']             = 'compact';
		$compact['layout']['menu_width'] = 164;
		$compact['typography']['size']   = 13;
		$compact['light']['menu']        = '#243247';
		$templates['standard']           = array(
			'label'      => __( 'Standard', 'studiocrest' ),
			'appearance' => $default,
		);
		$templates['compact']            = array(
			'label'      => __( 'Compact', 'studiocrest' ),
			'appearance' => $compact,
		);
		return $templates;
	}

	/**
	 * Renders a nonmutating, isolated sample from a validated appearance candidate.
	 *
	 * @since 1.0.0
	 * @param array $appearance Optional validated candidate. Default saved global appearance.
	 */
	public function scst_render_preview( array $appearance = array() ): void {
		if ( ! $this->scst_authorization->scst_can_manage( 'manage' ) ) {
			return;
		}
		if ( array() === $appearance ) {
			$appearance = $this->scst_repository->scst_get_config()['global']['appearance'] ?? array();
		}
		$validated = $this->scst_validate_fields( $appearance, 'global.appearance', 'preview' );
		if ( is_wp_error( $validated ) ) {
			echo '<p role="status">' . esc_html( $validated->get_error_message() ) . '</p>';
			return;
		}
		echo '<div class="scst-branding-template-actions">';
		foreach ( $this->scst_templates( array() ) as $key => $template ) {
			/* translators: %s: Original appearance template name. */
			$button_label = sprintf( __( 'Apply %s template to this form', 'studiocrest' ), $template['label'] );
			echo '<button type="button" class="button" data-scst-template="' . esc_attr( $key ) . '">' . esc_html( $button_label ) . '</button>';
		}
		echo '</div><p>' . esc_html__( 'Applying a template updates this form. Save Changes to persist it.', 'studiocrest' ) . '</p>';

		$mode    = $this->scst_mode( $appearance );
		$palette = $appearance[ 'dark' === $mode ? 'dark' : 'light' ] ?? array();
		echo '<div class="scst-branding-preview" style="background:' . esc_attr( $this->scst_color( $palette, 'body', '#f6f7fa' ) ) . ';color:' . esc_attr( $this->scst_color( $palette, 'text', '#253247' ) ) . '"><div class="scst-preview-menu" style="background:' . esc_attr( $this->scst_color( $palette, 'menu', '#17233b' ) ) . ';color:' . esc_attr( $this->scst_color( $palette, 'menu_text', '#ffffff' ) ) . '">' . esc_html__( 'Dashboard', 'studiocrest' ) . '<br>' . esc_html__( 'Pages', 'studiocrest' ) . '<br>' . esc_html__( 'Profile', 'studiocrest' ) . '</div><div class="scst-preview-content"><strong>' . esc_html__( 'Appearance preview', 'studiocrest' ) . '</strong><p>' . esc_html__( 'This sample does not change the saved client appearance.', 'studiocrest' ) . '</p><span class="scst-preview-button" style="background:' . esc_attr( $this->scst_color( $palette, 'button', '#1047dc' ) ) . ';color:' . esc_attr( $this->scst_color( $palette, 'button_text', '#ffffff' ) ) . '">' . esc_html__( 'Sample action', 'studiocrest' ) . '</span></div></div>';
	}

	/**
	 * Returns a strict CSS hex color with an explicit rendering fallback.
	 *
	 * @since 1.0.0
	 * @param array  $palette Validated palette.
	 * @param string $key Palette key.
	 * @param string $fallback Safe fallback color.
	 * @return string Hex color.
	 */
	private function scst_color( array $palette, string $key, string $fallback ): string {
		$value = isset( $palette[ $key ] ) && is_string( $palette[ $key ] ) ? sanitize_hex_color( $palette[ $key ] ) : null;
		return is_string( $value ) && '' !== $value ? $value : $fallback;
	}

	/**
	 * Computes WCAG contrast for strict six- or three-digit colors.
	 *
	 * @since 1.0.0
	 * @param string $first Foreground hex color.
	 * @param string $second Background hex color.
	 * @return float Contrast ratio, or zero for invalid colors.
	 */
	private function scst_contrast( string $first, string $second ): float {
		$luminances = array();
		foreach ( array( $first, $second ) as $color ) {
			if ( ! preg_match( '/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/i', $color ) ) {
				return 0.0;
			}
			$hex = substr( $color, 1 );
			if ( 3 === strlen( $hex ) ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}
			$channels = array();
			foreach ( array( 0, 2, 4 ) as $offset ) {
				$channel    = hexdec( substr( $hex, $offset, 2 ) ) / 255;
				$channels[] = 0.04045 >= $channel ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
			}
			$luminances[] = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
		}
		return ( max( $luminances ) + 0.05 ) / ( min( $luminances ) + 0.05 );
	}

	/**
	 * Generates scoped palette, layout and local-font styles.
	 *
	 * @since 1.0.0
	 * @param array $appearance Validated effective appearance.
	 * @return string CSS with no unvalidated customer fragments.
	 */
	private function scst_appearance_css( array $appearance ): string {
		$css = '';
		foreach ( array( 'light', 'dark' ) as $mode ) {
			$p    = $appearance[ $mode ] ?? array();
			$s    = 'body.scst-branded-admin.scst-appearance-' . $mode;
			$css .= $s . '{background-color:' . $this->scst_color( $p, 'body', '#f6f7fa' ) . ';color:' . $this->scst_color( $p, 'text', '#253247' ) . ';}';
			$css .= $s . ' #wpbody-content,' . $s . ' #wpfooter{color:' . $this->scst_color( $p, 'text', '#253247' ) . ';}';
			if ( ! empty( $appearance['background']['gradient'] ) ) {
				$css .= $s . ' #wpbody-content,' . $s . ' #wpfooter{background-color:' . $this->scst_color( $p, 'surface', '#ffffff' ) . ';}';
			}
			$css .= $s . ' a{color:' . $this->scst_color( $p, 'link', '#1047dc' ) . ';}' . $s . ' a:hover{color:' . $this->scst_color( $p, 'link_hover', '#0d36a7' ) . ';}';
			$css .= $s . ' .postbox,' . $s . ' .widefat,' . $s . ' .notice,' . $s . ' .stuffbox,' . $s . ' .media-modal-content{background:' . $this->scst_color( $p, 'surface', '#ffffff' ) . ';color:' . $this->scst_color( $p, 'text', '#253247' ) . ';border-color:' . $this->scst_color( $p, 'border', '#d9e0ec' ) . ';}';
			if ( 'dark' === $mode ) {
				$css .= $s . ' .welcome-panel .welcome-panel-column-container{background:' . $this->scst_color( $p, 'surface', '#1b2940' ) . ';color:' . $this->scst_color( $p, 'text', '#e5edf9' ) . ';border-color:' . $this->scst_color( $p, 'border', '#53647d' ) . ';}';
				$css .= $s . '.index-php #screen-options-wrap{background:' . $this->scst_color( $p, 'surface', '#1b2940' ) . ';color:' . $this->scst_color( $p, 'text', '#e5edf9' ) . ';}';
				$css .= $s . '.index-php #dashboard_activity #published-posts li,' . $s . '.index-php #dashboard_activity #latest-comments #the-comment-list .comment-meta{color:' . $this->scst_color( $p, 'muted', '#b6c4d9' ) . ';}';
				$css .= $s . '.index-php #dashboard_activity #published-posts li:nth-child(odd){background:' . $this->scst_color( $p, 'body', '#121b2b' ) . ';}';
				$css .= $s . '.index-php #dashboard_activity #latest-comments #the-comment-list .comment-item{background:' . $this->scst_color( $p, 'surface', '#1b2940' ) . ';color:' . $this->scst_color( $p, 'text', '#e5edf9' ) . ';}';
				$css .= $s . '.index-php #dashboard_activity #published-posts h3,' . $s . '.index-php #dashboard_activity #latest-comments h3,' . $s . '.index-php #dashboard_quick_press .no-drafts p{color:' . $this->scst_color( $p, 'text', '#e5edf9' ) . ';}';
			}
			$css .= $s . ' h1,' . $s . ' h2,' . $s . ' h3,' . $s . ' .widefat td,' . $s . ' .widefat th,' . $s . ' .form-table th{color:' . $this->scst_color( $p, 'text', '#253247' ) . ';}';
			$css .= $s . ' .description,' . $s . ' .subsubsub{color:' . $this->scst_color( $p, 'muted', '#566275' ) . ';}';
			$css .= $s . ' #adminmenu,' . $s . ' #adminmenu .wp-submenu,' . $s . ' #adminmenuback,' . $s . ' #adminmenuwrap{background:' . $this->scst_color( $p, 'menu', '#17233b' ) . ';}';
			$css .= $s . ' #adminmenu a,' . $s . ' #adminmenu .wp-submenu a,' . $s . ' #adminmenu div.wp-menu-image:before{color:' . $this->scst_color( $p, 'menu_text', '#ffffff' ) . ';}';
			$css .= $s . ' #adminmenu a:hover,' . $s . ' #adminmenu a:focus{background:' . $this->scst_color( $p, 'menu_hover', '#263e66' ) . ';color:' . $this->scst_color( $p, 'menu_text', '#ffffff' ) . ';}';
			$css .= $s . ' #adminmenu li.current>a,' . $s . ' #adminmenu li.wp-has-current-submenu>a{background:' . $this->scst_color( $p, 'menu_current', '#1047dc' ) . ';color:' . $this->scst_color( $p, 'menu_active', '#ffffff' ) . ';}';
			$css .= $s . ' #wpadminbar,' . $s . ' #wpadminbar .ab-sub-wrapper{background:' . $this->scst_color( $p, 'bar', '#17233b' ) . ';}' . $s . ' #wpadminbar .ab-item,' . $s . ' #wpadminbar .ab-icon:before{color:' . $this->scst_color( $p, 'bar_text', '#ffffff' ) . ';}';
			$css .= $s . ' #wpadminbar .ab-item:hover,' . $s . ' #wpadminbar .ab-item:focus{background:' . $this->scst_color( $p, 'bar_hover', '#263e66' ) . ';}';
			$css .= $s . ' input:not([type=checkbox]):not([type=radio]):not([type=submit]),' . $s . ' textarea,' . $s . ' select{background:' . $this->scst_color( $p, 'field', '#ffffff' ) . ';color:' . $this->scst_color( $p, 'field_text', '#253247' ) . ';border-color:' . $this->scst_color( $p, 'border', '#a9b5c9' ) . ';}';
			$css .= $s . ' .wp-core-ui .button-primary,' . $s . ' .button-primary{background:' . $this->scst_color( $p, 'button', '#1047dc' ) . ';color:' . $this->scst_color( $p, 'button_text', '#ffffff' ) . ';border-color:' . $this->scst_color( $p, 'button', '#1047dc' ) . ';}';
			$css .= $s . ' .button-primary:hover,' . $s . ' .button-primary:active{background:' . $this->scst_color( $p, 'button_hover', '#0d36a7' ) . ';color:' . $this->scst_color( $p, 'button_text', '#ffffff' ) . ';}';
			$css .= $s . ' a:focus,' . $s . ' button:focus,' . $s . ' input:focus,' . $s . ' select:focus,' . $s . ' textarea:focus{outline:2px solid ' . $this->scst_color( $p, 'focus', '#1047dc' ) . ';outline-offset:2px;}';
		}
		$width      = max( 160, min( 320, (int) ( $appearance['layout']['menu_width'] ?? 180 ) ) );
		$css       .= '@media(min-width:961px){body.scst-branded-admin:not(.folded):not(.scst-menu-horizontal) #adminmenu,body.scst-branded-admin:not(.folded):not(.scst-menu-horizontal) #adminmenuback,body.scst-branded-admin:not(.folded):not(.scst-menu-horizontal) #adminmenuwrap{width:' . $width . 'px;}body.scst-branded-admin:not(.folded):not(.scst-menu-horizontal) #wpcontent,body.scst-branded-admin:not(.folded):not(.scst-menu-horizontal) #wpfooter{margin-left:' . $width . 'px;}body.scst-branded-admin:not(.folded):not(.scst-menu-horizontal) #adminmenu .wp-submenu{left:' . $width . 'px;}}';
		$type       = $appearance['typography'] ?? array();
		$font       = 'inter' === ( $type['font'] ?? '' ) ? '"Inter",' : '';
		$size       = max( 12, min( 20, (int) ( $type['size'] ?? 14 ) ) );
		$weight     = in_array( $type['weight'] ?? '', array( '400', '500', '600' ), true ) ? $type['weight'] : '400';
		$css       .= 'body.scst-branded-admin,body.scst-branded-admin input,body.scst-branded-admin select,body.scst-branded-admin textarea,body.scst-branded-admin button{font-family:' . $font . 'system-ui,"Segoe UI",sans-serif;font-size:' . $size . 'px;font-weight:' . $weight . ';}';
		$background = $appearance['background'] ?? array();
		if ( ! empty( $background['gradient'] ) ) {
			$css .= 'body.scst-branded-admin{background-image:linear-gradient(135deg,' . $this->scst_color( $background, 'color', '#f6f7fa' ) . ',' . $this->scst_color( $background, 'secondary', '#e8eefb' ) . ');}';
		}
		$image = $this->scst_media_url( $background['image'] ?? array() );
		if ( '' !== $image ) {
			$size_value = in_array( $background['size'] ?? '', array( 'cover', 'contain', 'auto' ), true ) ? $background['size'] : 'cover';
			$position   = in_array( $background['position'] ?? '', array( 'center center', 'left top', 'right top', 'center top' ), true ) ? $background['position'] : 'center center';
			$css       .= 'body.scst-branded-admin{background-image:url("' . esc_url_raw( $image ) . '");background-size:' . $size_value . ';background-position:' . $position . ';background-attachment:fixed;}';
		}
		return $css;
	}

	/**
	 * Styles only actual core status rows with readable selected/hover states.
	 *
	 * @since 1.0.0
	 * @param array $colors Validated status colors.
	 * @return string Scoped row CSS.
	 */
	private function scst_status_css( array $colors ): string {
		$css = '';
		foreach ( array( 'draft', 'pending', 'publish', 'future', 'private', 'trash' ) as $status ) {
			$color    = $this->scst_color( $colors, $status, '#ffffff' );
			$selector = 'body.scst-status-colors #the-list tr.status-' . $status;
			$css     .= $selector . '>td,' . $selector . '>th{background:' . $color . ';color:#17233b;}' . $selector . ' a{color:#17233b;text-decoration:underline;}' . $selector . ':hover>td,' . $selector . ':focus-within>td{box-shadow:inset 0 0 0 1px #1047dc;}' . $selector . '.selected>td,' . $selector . '.selected>th{background:#dce8ff;color:#17233b;}';
		}
		return $css;
	}
}
