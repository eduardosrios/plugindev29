<?php
/**
 * Scoped literal CSS/JavaScript and client-only display cleanup.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues explicitly enabled trusted code only on its selected surface.
 *
 * @since 1.0.0
 */
trait SCST_Workspace_Code {
	/**
	 * Excludes StudioCrest repair/settings screens from client custom code.
	 *
	 * @since 1.0.0
	 * @return bool Whether this is a protected management surface.
	 */
	private function scst_management_screen() {
		$screen = get_current_screen();
		return $screen && str_contains( $screen->id, 'studiocrest' ) && ! isset( $this->scst_page_hooks[ $screen->id ] );
	}

	/**
	 * Adds already-qualified literal code to a distinct native empty handle.
	 *
	 * @since 1.0.0
	 * @param array  $code Typed scoped snippet.
	 * @param string $surface Stable surface handle suffix.
	 */
	private function scst_apply_code( array $code, $surface ) {
		$handle = 'scst-workspace-code-' . $surface;
		if ( true === ( $code['css_enabled'] ?? false ) && is_string( $code['css'] ?? null ) && '' !== $code['css'] ) {
			if ( 'toolbar' !== $surface || $this->scst_toolbar_css_valid( $code['css'] ) ) {
				wp_register_style( $handle, false, array(), SCST_VERSION );
				wp_enqueue_style( $handle );
				wp_add_inline_style( $handle, $code['css'] ); }
		}
		if ( true === ( $code['js_enabled'] ?? false ) && is_string( $code['js'] ?? null ) && '' !== $code['js'] ) {
			wp_register_script( $handle, false, array(), SCST_VERSION, true );
			wp_enqueue_script( $handle );
			wp_add_inline_script( $handle, $code['js'] ); }
	}

	/**
	 * Restricts frontend CSS to descendant selectors of the actual toolbar.
	 *
	 * Toolbar rules deliberately exclude at-rules and sibling selectors.
	 *
	 * @since 1.0.0
	 * @param string $css Literal proposed toolbar CSS.
	 * @return bool Whether every rule remains inside the toolbar.
	 */
	private function scst_toolbar_css_valid( $css ) {
		$analysis = preg_replace( '~/\*.*?\*/~s', '', $css );
		if ( ! is_string( $analysis ) || str_contains( $analysis, '@' ) || str_contains( $analysis, '<' ) || str_contains( $analysis, '+' ) || str_contains( $analysis, '~' ) ) {
			return false; }
		foreach ( explode( '}', $analysis ) as $rule ) {
			if ( '' === trim( $rule ) ) {
				continue; }
			$parts = explode( '{', $rule );
			if ( 2 !== count( $parts ) ) {
				return false; }
			foreach ( explode( ',', $parts[0] ) as $selector ) {
				if ( ! preg_match( '/^#wpadminbar(?:$|[\s>:.#\[])/', trim( $selector ) ) ) {
					return false; }
			}
		}
		return '' === trim( $analysis ) || str_ends_with( rtrim( $analysis ), '}' );
	}

	/**
	 * Applies admin and exact owned-page code while retaining repair access.
	 *
	 * @since 1.0.0
	 */
	private function scst_admin_code() {
		if ( $this->scst_management_screen() ) {
			return; }
		$snippets = $this->scst_settings()['snippets'] ?? array();
		$this->scst_apply_code( $snippets['admin'] ?? array(), 'admin' );
		$screen = get_current_screen();
		$id     = $screen ? ( $this->scst_page_hooks[ $screen->id ] ?? '' ) : '';
		$page   = $this->scst_entities( 'admin_page' )[ $id ] ?? null;
		if ( $page && $this->scst_visible( $page ) ) {
			$this->scst_apply_code( $snippets['pages'][ $page['slug'] ] ?? array(), 'page-' . $page['slug'] ); }
	}

	/**
	 * Uses only global-before-authentication login code.
	 *
	 * @since 1.0.0
	 */
	public function scst_login_code() {
		if ( ! $this->scst_active() ) {
			return; }
		$config = $this->scst_repository->scst_get_config();
		$this->scst_apply_code( $config['global']['snippets']['login'] ?? array(), 'login' );
	}

	/**
	 * Applies selected toolbar code only to logged-in pages with that toolbar.
	 *
	 * @since 1.0.0
	 */
	public function scst_toolbar_code() {
		if ( ! $this->scst_active() || ! is_user_logged_in() || ! is_admin_bar_showing() ) {
			return; }
		$this->scst_apply_code( $this->scst_settings()['snippets']['toolbar'] ?? array(), 'toolbar' );
	}

	/**
	 * Saves only this user's explicit dismissal of an allowed owned widget.
	 *
	 * @since 1.0.0
	 */
	public function scst_dismiss_widget() {
		check_ajax_referer( 'scst_workspace_dismiss', 'nonce' );
		$id        = isset( $_POST['widget'] ) && is_string( $_POST['widget'] ) ? sanitize_key( wp_unslash( $_POST['widget'] ) ) : '';
		$entity_id = str_starts_with( $id, 'scst_widget_' ) ? substr( $id, 12 ) : '';
		$widget    = $this->scst_entities( 'dashboard_widget' )[ $entity_id ] ?? null;
		if ( ! $this->scst_active() || ! $widget || ! $this->scst_visible( $widget ) || true !== ( $widget['data']['dismissible'] ?? false ) ) {
			wp_send_json_error( array( 'message' => __( 'This widget cannot be dismissed.', 'studiocrest' ) ), 403 ); }
		$hidden = get_user_option( 'metaboxhidden_dashboard', get_current_user_id() );
		$hidden = is_array( $hidden ) ? $hidden : array();
		update_user_option( get_current_user_id(), 'metaboxhidden_dashboard', array_values( array_unique( array_merge( $hidden, array( $id ) ) ) ), true );
		wp_send_json_success( array( 'message' => __( 'Widget dismissed.', 'studiocrest' ) ) );
	}
}
