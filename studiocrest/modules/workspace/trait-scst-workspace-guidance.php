<?php
/**
 * Owned admin pages and contextual client guidance.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps actual core authority and selected screen audiences at every entry.
 *
 * @since 1.0.0
 */
trait SCST_Workspace_Guidance {
	/**
	 * Checks supported current-screen targeting, including owned client pages.
	 *
	 * @since 1.0.0
	 * @param array $screens Selected stable screen IDs.
	 * @return bool Whether this actual screen matches.
	 */
	private function scst_matches_screen( array $screens ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return false; }
		$supported = array_key_exists( $screen->id, $this->scst_screen_choices() ) || isset( $this->scst_page_hooks[ $screen->id ] );
		return $supported && ( array() === $screens || in_array( $screen->id, $screens, true ) || ( isset( $this->scst_page_hooks[ $screen->id ] ) && in_array( 'scst-owned-pages', $screens, true ) ) );
	}

	/**
	 * Registers every enabled owned destination with native capability checks.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_pages() {
		if ( ! $this->scst_active() ) {
			return; }
		global $menu;
		$parents = array();
		foreach ( is_array( $menu ) ? $menu : array() as $row ) {
			if ( isset( $row[2], $row[1] ) ) {
				$parents[ $row[2] ] = $row[1]; }
		}
		$pages = $this->scst_entities( 'admin_page' );
		uasort(
			$pages,
			static function ( $left, $right ) {
				return ( $left['data']['position'] ?? 50 ) <=> ( $right['data']['position'] ?? 50 );
			}
		);
		foreach ( $pages as $id => $page ) {
			if ( true !== ( $page['enabled'] ?? false ) ) {
				continue; }
			$data   = $page['data'];
			$parent = $data['parent'] ?? 'studiocrest';
			if ( '' !== $parent && ! isset( $parents[ $parent ] ) ) {
				continue; }
			$slug  = 'scst-page-' . $page['slug'];
			$title = ( '' !== $data['menu_title'] ? $data['menu_title'] : $page['title'] );
			$icon  = $data['icon']['name'] ?? 'dashicons-welcome-learn-more';
			if ( 'media' === ( $data['icon']['type'] ?? '' ) ) {
				$icon = ( wp_get_attachment_url( $data['icon']['media']['id'] ?? 0 ) ? wp_get_attachment_url( $data['icon']['media']['id'] ?? 0 ) : 'dashicons-welcome-learn-more' ); }
			$hook = $this->scst_add_page( $page, $parent, $title, $slug, $icon );
			if ( false === $hook ) {
				continue; }
			$this->scst_page_hooks[ $hook ] = $id;
			add_action(
				'load-' . $hook,
				function () use ( $page, $parent, $parents ) {
					$this->scst_guard_page( $page, '' === $parent ? 'read' : $parents[ $parent ] );
				}
			);
			if ( ! $this->scst_visible( $page ) || ( '' !== $parent && ! wp_get_current_user()->has_cap( $parents[ $parent ] ) ) ) {
				if ( '' === $parent ) {
					remove_menu_page( $slug );
				} else {
					remove_submenu_page( $parent, $slug ); }
			}
		}
	}


	/**
	 * Registers the finite selected capability with its actual native literal.
	 *
	 * @since 1.0.0
	 * @param array  $page Validated owned page.
	 * @param string $menu_parent Actual selected menu identifier or empty top level.
	 * @param string $title Native menu label.
	 * @param string $slug Stable owned route.
	 * @param string $icon Valid native menu icon.
	 * @return string|false Native page hook or unsupported capability.
	 */
	private function scst_add_page( array $page, $menu_parent, $title, $slug, $icon ) {
		$position = $page['data']['position'] ?? 50;
		switch ( $page['data']['capability'] ?? 'read' ) {
			case 'read':
				return '' === $menu_parent ? add_menu_page( $page['title'], $title, 'read', $slug, array( $this, 'scst_render_admin_page' ), $icon, $position ) : add_submenu_page( $menu_parent, $page['title'], $title, 'read', $slug, array( $this, 'scst_render_admin_page' ), $position );
			case 'edit_posts':
				return '' === $menu_parent ? add_menu_page( $page['title'], $title, 'edit_posts', $slug, array( $this, 'scst_render_admin_page' ), $icon, $position ) : add_submenu_page( $menu_parent, $page['title'], $title, 'edit_posts', $slug, array( $this, 'scst_render_admin_page' ), $position );
			case 'edit_pages':
				return '' === $menu_parent ? add_menu_page( $page['title'], $title, 'edit_pages', $slug, array( $this, 'scst_render_admin_page' ), $icon, $position ) : add_submenu_page( $menu_parent, $page['title'], $title, 'edit_pages', $slug, array( $this, 'scst_render_admin_page' ), $position );
			case 'manage_options':
				return '' === $menu_parent ? add_menu_page( $page['title'], $title, 'manage_options', $slug, array( $this, 'scst_render_admin_page' ), $icon, $position ) : add_submenu_page( $menu_parent, $page['title'], $title, 'manage_options', $slug, array( $this, 'scst_render_admin_page' ), $position );
		}
		return false;
	}

	/**
	 * Checks exactly the selected finite capability without role assumptions.
	 *
	 * @since 1.0.0
	 * @param array $page Validated owned page.
	 * @return bool Current native WordPress capability result.
	 */
	private function scst_page_capability( array $page ) {
		switch ( $page['data']['capability'] ?? 'read' ) {
			case 'read':
				return current_user_can( 'read' );
			case 'edit_posts':
				return current_user_can( 'edit_posts' );
			case 'edit_pages':
				return current_user_can( 'edit_pages' );
			case 'manage_options':
				return current_user_can( 'manage_options' );
		}
		return false;
	}

	/**
	 * Rejects an audience/core-forbidden direct URL before its content callback.
	 *
	 * @since 1.0.0
	 * @param array  $page Saved owned page.
	 * @param string $parent_capability Actual registered parent's core capability.
	 */
	private function scst_guard_page( array $page, $parent_capability ) {
		if ( ! $this->scst_active() || ! $this->scst_visible( $page ) || ! $this->scst_page_capability( $page ) || ! wp_get_current_user()->has_cap( $parent_capability ) ) {
			wp_die( esc_html__( 'You are not allowed to open this client page.', 'studiocrest' ), esc_html__( 'Access denied', 'studiocrest' ), array( 'response' => 403 ) ); }
	}

	/**
	 * Renders only the actual owned page associated with the current hook.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_admin_page() {
		$screen = get_current_screen();
		$pages  = $this->scst_entities( 'admin_page' );
		$page   = $pages[ $this->scst_page_hooks[ $screen->id ] ?? '' ] ?? null;
		if ( ! $page || ! $this->scst_visible( $page ) || ! $this->scst_page_capability( $page ) ) {
			wp_die( esc_html__( 'This client page is unavailable.', 'studiocrest' ), '', array( 'response' => 403 ) ); }
		$data = $page['data'];
		echo '<main class="scst-client-page" style="margin:' . absint( $data['margin'] ?? 24 ) . 'px">';
		if ( true === ( $data['show_title'] ?? true ) ) {
			echo '<h1>' . esc_html( $page['title'] ) . '</h1>'; }
		if ( 'source' === ( $data['kind'] ?? '' ) ) {
			$rendered = $this->scst_render_source( $data['source'], 'admin_page' );
			if ( is_wp_error( $rendered ) ) {
				echo '<p role="status">' . esc_html( $rendered->get_error_message() ) . '</p>';
				$id = $data['source']['post_id'] ?? 0;
				if ( $id && 'publish' === get_post_status( $id ) ) {
					echo '<p><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'Open the source Page', 'studiocrest' ) . '</a></p>'; }
			} else {
				echo wp_kses( $rendered['html'], $this->scst_allowed_html() ); }
		} else {
			echo '<div class="scst-workspace-content">' . wp_kses_post( $this->scst_content( $data['content'] ?? '', true ) ) . '</div>'; }
		echo '</main>';
	}

	/**
	 * Prints audience-matching, unexpired guidance on supported actual screens.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_guidance() {
		if ( ! $this->scst_active() ) {
			return; }
		foreach ( array( 'admin_message', 'admin_tip' ) as $type ) {
			$entities = $this->scst_entities( $type );
			uasort(
				$entities,
				static function ( $left, $right ) {
					return ( $left['data']['order'] ?? 0 ) <=> ( $right['data']['order'] ?? 0 );
				}
			);
			foreach ( $entities as $entity ) {
				if ( ! $this->scst_guidance_visible( $entity ) ) {
					continue;
				} $style = in_array( $entity['data']['style'] ?? '', array( 'info', 'success', 'warning' ), true ) ? $entity['data']['style'] : 'info';
				echo '<div class="notice notice-' . esc_attr( $style ) . ' scst-client-guidance"><h2>' . esc_html( $entity['title'] ) . '</h2>' . wp_kses_post( $this->scst_content( $entity['data']['content'] ?? '', true ) ) . '</div>'; }
		}
	}

	/**
	 * Evaluates entity audience, chosen screen and server-side expiry.
	 *
	 * @since 1.0.0
	 * @param array $entity Guidance/help item.
	 * @return bool Whether the item applies now.
	 */
	private function scst_guidance_visible( array $entity ) {
		$expiry = $entity['data']['expires_at'] ?? '';
		return $this->scst_visible( $entity ) && $this->scst_matches_screen( $entity['data']['screens'] ?? array() ) && ( '' === $expiry || ( is_int( $expiry ) && time() < $expiry ) );
	}

	/**
	 * Applies real contextual Help tabs after core has prepared its defaults.
	 *
	 * @since 1.0.0
	 */
	public function scst_prepare_help() {
		if ( ! $this->scst_active() ) {
			return; }
		$screen   = get_current_screen();
		$settings = $this->scst_settings();
		$help     = $settings['help'] ?? array();
		if ( ! $screen || true !== ( $help['enabled'] ?? false ) || ! $this->scst_matches_screen( $help['screens'] ?? array() ) ) {
			return; }
		if ( true === ( $help['replace_defaults'] ?? false ) ) {
			$screen->remove_help_tabs(); }
		$items = $this->scst_entities( 'help_item' );
		uasort(
			$items,
			static function ( $left, $right ) {
				return ( $left['data']['order'] ?? 0 ) <=> ( $right['data']['order'] ?? 0 );
			}
		);
		foreach ( $items as $item ) {
			if ( $this->scst_guidance_visible( $item ) ) {
				$screen->add_help_tab(
					array(
						'id'      => 'scst_help_' . $item['id'],
						'title'   => $item['title'],
						'content' => '<div class="scst-help-content notice notice-' . esc_attr( $item['data']['style'] ?? 'info' ) . '">' . $this->scst_content( $item['data']['content'] ?? '', true ) . '</div>',
					)
				); }
		}
		if ( true === ( $help['sidebar_enabled'] ?? false ) ) {
			$screen->set_help_sidebar( $this->scst_content( $help['sidebar'] ?? '', true ) ); }
	}

	/**
	 * Resolves client-only visibility policy while exempting protected managers.
	 *
	 * @since 1.0.0
	 * @return array|null Matching policy or no suppression.
	 */
	private function scst_visibility() {
		if ( ! $this->scst_active() || $this->scst_authorization->scst_is_protected_manager( get_current_user_id() ) ) {
			return null; }
		$settings       = $this->scst_settings();
		$value          = $settings['workspace_visibility'] ?? array();
		$value          = $this->scst_matches_screen( $value['screens'] ?? array() ) && $this->scst_authorization->scst_matches_audience( $value['audience'] ?? array(), get_current_user_id() ) ? $value : array();
		$screen         = get_current_screen();
		$page           = $screen ? ( $this->scst_entities( 'admin_page' )[ $this->scst_page_hooks[ $screen->id ] ?? '' ] ?? null ) : null;
		$source         = $settings['dashboard']['source'] ?? array();
		$hide_page      = $page && $this->scst_visible( $page ) && false === ( $page['data']['show_notices'] ?? true );
		$hide_dashboard = $screen && 'dashboard' === $screen->id && true === ( $source['enabled'] ?? false ) && false === ( $source['show_notices'] ?? true ) && $this->scst_authorization->scst_matches_audience( $source['audience'] ?? array(), get_current_user_id() );
		if ( $hide_page || $hide_dashboard ) {
			$value['notices'] = array(
				'enabled' => true,
				'classes' => array( 'notice-info', 'notice-success', 'updated' ),
			); }
		return array() === $value ? null : $value;
	}

	/**
	 * Hides only the native Screen Options control for the intended client.
	 *
	 * @since 1.0.0
	 * @param bool      $show Native core choice.
	 * @param WP_Screen $screen Actual screen.
	 * @return bool Whether Screen Options remains available.
	 */
	public function scst_screen_options( $show, $screen ) {
		if ( ! $screen ) {
			return $show; }
		$policy = $this->scst_visibility();
		return $policy && true === ( $policy['controls']['hide_screen_options'] ?? false ) ? false : $show;
	}

	/**
	 * Defines safe structural markup used by native frames/forms/shortcodes.
	 *
	 * @since 1.0.0
	 * @return array Explicit HTML output allowlist without executable attributes.
	 */
	private function scst_allowed_html() {
		$allowed             = wp_kses_allowed_html( 'post' );
		$allowed['iframe']   = array(
			'src'     => true,
			'title'   => true,
			'height'  => true,
			'width'   => true,
			'loading' => true,
			'class'   => true,
		);
		$allowed['form']     = array(
			'action' => true,
			'method' => true,
			'class'  => true,
			'id'     => true,
			'data-*' => true,
		);
		$allowed['input']    = array(
			'type'         => true,
			'name'         => true,
			'value'        => true,
			'id'           => true,
			'class'        => true,
			'required'     => true,
			'checked'      => true,
			'disabled'     => true,
			'maxlength'    => true,
			'autocomplete' => true,
			'aria-*'       => true,
		);
		$allowed['label']    = array(
			'for'   => true,
			'class' => true,
			'id'    => true,
		);
		$allowed['select']   = array(
			'name'     => true,
			'id'       => true,
			'class'    => true,
			'required' => true,
			'aria-*'   => true,
		);
		$allowed['option']   = array(
			'value'    => true,
			'selected' => true,
		);
		$allowed['textarea'] = array(
			'name'      => true,
			'id'        => true,
			'class'     => true,
			'required'  => true,
			'rows'      => true,
			'maxlength' => true,
			'aria-*'    => true,
		);
		$allowed['button']   = array(
			'type'   => true,
			'name'   => true,
			'value'  => true,
			'class'  => true,
			'id'     => true,
			'data-*' => true,
			'aria-*' => true,
			'hidden' => true,
		);
		return $allowed;
	}
}
