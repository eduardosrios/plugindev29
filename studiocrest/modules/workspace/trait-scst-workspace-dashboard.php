<?php
/**
 * Actual dashboard widgets, Page frames and published layout.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders owned guidance while preserving core dashboard fallback.
 *
 * @since 1.0.0
 */
trait SCST_Workspace_Dashboard {
	/**
	 * Registers enabled audience-matching widgets and optional Page content.
	 *
	 * @since 1.0.0
	 */
	public function scst_setup_dashboard() {
		if ( ! $this->scst_active() ) {
			return; }
		$settings  = $this->scst_settings();
		$dashboard = $settings['dashboard'] ?? array();
		if ( true === ( $dashboard['welcome_enabled'] ?? false ) && '' !== ( $dashboard['welcome'] ?? '' ) ) {
			wp_add_dashboard_widget( 'scst_welcome', __( 'Welcome', 'studiocrest' ), array( $this, 'scst_render_welcome' ) );
		}
		$widgets = $this->scst_entities( 'dashboard_widget' );
		uasort(
			$widgets,
			static function ( $left, $right ) {
				return ( $left['data']['order'] ?? 0 ) <=> ( $right['data']['order'] ?? 0 );
			}
		);
		foreach ( $widgets as $id => $widget ) {
			if ( ! $this->scst_visible( $widget ) ) {
				continue; }
			$data = $widget['data'];
			wp_add_dashboard_widget( 'scst_widget_' . $id, wp_strip_all_tags( $this->scst_content( $widget['title'] ) ), array( $this, 'scst_render_widget' ), null, array( 'entity_id' => $id ), $data['context'] ?? 'normal', $data['priority'] ?? 'default' );
		}
		$source = $dashboard['source'] ?? array();
		if ( true === ( $source['enabled'] ?? false ) && $this->scst_authorization->scst_matches_audience( $source['audience'] ?? array(), get_current_user_id() ) ) {
			$rendered = $this->scst_render_source( $source['page'] ?? array( 'post_id' => 0 ), 'dashboard' );
			if ( ! is_wp_error( $rendered ) ) {
				$this->scst_dashboard_source = array(
					'html'    => $rendered['html'],
					'display' => $source['display'] ?? 'supplement',
					'margin'  => $source['margin'] ?? 0,
					'title'   => true === ( $source['show_title'] ?? true ) ? get_the_title( $source['page']['post_id'] ) : '',
				);
			} else {
				$fallback = '<p role="status">' . esc_html( $rendered->get_error_message() ) . '</p>';
				if ( 'scst_source_dependency' === $rendered->get_error_code() ) {
					$fallback .= '<p><a href="' . esc_url( get_permalink( $source['page']['post_id'] ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open the source Page', 'studiocrest' ) . '</a></p>';
				}
				$this->scst_dashboard_source = array(
					'html'    => $fallback,
					'display' => 'supplement',
					'margin'  => $source['margin'] ?? 0,
				);
			}
			add_action( 'all_admin_notices', array( $this, 'scst_render_dashboard_source' ), 40 );
		}
	}

	/**
	 * Renders the enabled scoped welcome text through safe placeholders.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_welcome() {
		$settings = $this->scst_settings();
		echo '<div class="scst-workspace-content">' . wp_kses_post( $this->scst_content( $settings['dashboard']['welcome'] ?? '', true ) ) . '</div>';
	}

	/**
	 * Prints prepared source above widgets; replacement waits for a valid frame.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_dashboard_source() {
		if ( ! $this->scst_dashboard_source ) {
			return; }
		echo '<section class="scst-workspace-source" data-scst-display="' . esc_attr( $this->scst_dashboard_source['display'] ) . '" style="margin:' . absint( $this->scst_dashboard_source['margin'] ) . 'px">';
		if ( '' !== ( $this->scst_dashboard_source['title'] ?? '' ) ) {
			echo '<h2>' . esc_html( $this->scst_dashboard_source['title'] ) . '</h2>'; }
		echo wp_kses( $this->scst_dashboard_source['html'], $this->scst_allowed_html() );
		echo '</section>';
	}

	/**
	 * Validates and frames an actual same-origin published Page.
	 *
	 * @since 1.0.0
	 * @param array  $source Fixed SourceRef containing post_id only.
	 * @param string $context Dashboard or admin_page rendering context.
	 * @return array|WP_Error Native frame output or honest fallback error.
	 */
	public function scst_render_source( array $source, $context ) {
		$id   = $source['post_id'] ?? 0;
		$post = is_int( $id ) && 0 < $id ? get_post( $id ) : null;
		if ( ! $post || 'page' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return new WP_Error( 'scst_source_unavailable', __( 'The selected published Page is unavailable. The normal dashboard remains available.', 'studiocrest' ) ); }
		$url    = get_permalink( $post );
		$origin = wp_parse_url( home_url( '/' ) );
		$target = wp_parse_url( $url );
		foreach ( array( 'scheme', 'host', 'port' ) as $part ) {
			if ( ( $origin[ $part ] ?? null ) !== ( $target[ $part ] ?? null ) ) {
				return new WP_Error( 'scst_source_origin', __( 'Choose a published Page on this site.', 'studiocrest' ) ); }
		}
		if ( 'builder' === get_post_meta( $id, '_elementor_edit_mode', true ) && ! did_action( 'elementor/loaded' ) ) {
			return new WP_Error( 'scst_source_dependency', __( 'The selected Page needs its inactive page builder. Open the Page or choose another source.', 'studiocrest' ) ); }
		$settings = $this->scst_settings();
		$height   = 'dashboard' === $context ? ( $settings['dashboard']['source']['height'] ?? 640 ) : 640;
		$height   = min( 1600, max( 240, (int) $height ) );
		$title    = get_the_title( $post );
		$html     = '<div class="scst-page-frame" data-scst-page-frame><iframe src="' . esc_url( $url ) . '" title="' . esc_attr( $title ) . '" height="' . $height . '" loading="lazy"></iframe><p class="scst-frame-status" role="status"></p><p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open the source Page', 'studiocrest' ) . '</a></p></div>';
		return array(
			'html'     => $html,
			'renderer' => 'native_page_frame',
			'assets'   => array(),
		);
	}

	/**
	 * Captures real currently registered widgets before selected suppression.
	 *
	 * @since 1.0.0
	 */
	private function scst_capture_widgets() {
		global $wp_meta_boxes;
		$inventory = get_transient( 'scst_workspace_widget_inventory' );
		$inventory = is_array( $inventory ) ? $inventory : array();
		foreach ( $wp_meta_boxes['dashboard'] ?? array() as $context => $priorities ) {
			foreach ( $priorities as $boxes ) {
				foreach ( $boxes as $id => $box ) {
					if ( is_array( $box ) && ! str_starts_with( $id, 'scst_' ) ) {
							$inventory[ $id ] = array(
								'title'   => wp_strip_all_tags( $box['title'] ?? $id ),
								'context' => $context,
							); }
				}
			}
		}
		if ( get_transient( 'scst_workspace_widget_inventory' ) !== $inventory ) {
			set_transient( 'scst_workspace_widget_inventory', $inventory, 0 ); }
	}

	/**
	 * Removes selected real widget registrations while preserving source data.
	 *
	 * @since 1.0.0
	 */
	public function scst_remove_widgets() {
		if ( ! $this->scst_active() ) {
			return; }
		$this->scst_capture_widgets();
		if ( $this->scst_authorization->scst_is_protected_manager( get_current_user_id() ) ) {
			return; }
		$settings = $this->scst_settings();
		foreach ( $settings['dashboard']['removal'] ?? array() as $id ) {
			foreach ( array( 'normal', 'side', 'column3', 'column4' ) as $column ) {
				remove_meta_box( $id, 'dashboard', $column ); }
		}
	}

	/**
	 * Runs discovery and suppression at the native dashboard metabox boundary.
	 *
	 * WordPress calls get_hidden_meta_boxes() inside do_meta_boxes(), before
	 * iterating actual registrations. The hidden preference itself is retained.
	 *
	 * @since 1.0.0
	 * @param array     $hidden Existing native personal hidden-widget IDs.
	 * @param WP_Screen $screen Actual metabox screen.
	 * @return array Unchanged personal hidden-widget IDs.
	 */
	public function scst_before_dashboard_boxes( $hidden, $screen ) {
		$this->scst_late_widgets( $screen );
		return $hidden;
	}

	/**
	 * Reapplies suppression immediately before rendering late registrations.
	 *
	 * @since 1.0.0
	 * @param string|WP_Screen $screen Current metabox screen.
	 */
	public function scst_late_widgets( $screen ) {
		$screen_id = is_object( $screen ) ? $screen->id : $screen;
		if ( 'dashboard' === $screen_id ) {
			$this->scst_remove_widgets(); }
	}

	/**
	 * Returns only an enabled published layout matching this client audience.
	 *
	 * @since 1.0.0
	 * @return array|null Published layout or native preference mode.
	 */
	private function scst_effective_layout() {
		if ( ! $this->scst_active() || $this->scst_authorization->scst_is_protected_manager( get_current_user_id() ) ) {
			return null; }
		$layout = $this->scst_settings()['dashboard']['layout'] ?? array();
		return true === ( $layout['enabled'] ?? false ) && $this->scst_authorization->scst_matches_audience( $layout['audience'] ?? array(), get_current_user_id() ) ? $layout : null;
	}

	/**
	 * Supplies the published order without rewriting user metadata per request.
	 *
	 * @since 1.0.0
	 * @param mixed   $value Native saved value.
	 * @param string  $option Core option name.
	 * @param WP_User $user Target account.
	 * @return mixed Effective native metabox order.
	 */
	public function scst_dashboard_order( $value, $option, $user ) {
		$layout = $this->scst_effective_layout();
		if ( ! $layout || get_current_user_id() !== (int) $user->ID ) {
			return $value; }
		$result = array();
		foreach ( array( 'normal', 'side', 'column3', 'column4' ) as $column ) {
			$result[ $column ] = implode( ',', $layout[ $column ] ?? array() ); }
		return $result;
	}

	/**
	 * Supplies the published column count through the native user-option filter.
	 *
	 * @since 1.0.0
	 * @param mixed   $value Native preference.
	 * @param string  $option Core option name.
	 * @param WP_User $user Target account.
	 * @return mixed Effective column count.
	 */
	public function scst_dashboard_columns( $value, $option, $user ) {
		$layout = $this->scst_effective_layout();
		return $layout && get_current_user_id() === (int) $user->ID ? $layout['columns'] : $value;
	}

	/**
	 * Keeps the actual Dashboard screen's supported four responsive columns.
	 *
	 * @since 1.0.0
	 * @param array  $columns Core screen layout maxima.
	 * @param string $screen Screen ID.
	 * @return array Native screen maxima.
	 */
	public function scst_layout_columns( $columns, $screen ) {
		if ( $this->scst_active() && 'dashboard' === $screen ) {
			$columns['dashboard'] = 4; }
		return $columns;
	}

	/**
	 * Renders one saved widget with subtype-specific safe output.
	 *
	 * @since 1.0.0
	 * @param mixed $post Core dashboard render context.
	 * @param array $box Native metabox arguments.
	 */
	public function scst_render_widget( $post, $box ) {
		$widgets = $this->scst_entities( 'dashboard_widget' );
		$widget  = $widgets[ $box['args']['entity_id'] ?? '' ] ?? null;
		if ( ! $widget || ! $this->scst_visible( $widget ) ) {
			return; }
		$data = $widget['data'];
		echo '<div class="scst-workspace-widget" title="' . esc_attr( wp_strip_all_tags( $this->scst_content( $data['tooltip'] ?? '' ) ) ) . '">';
		if ( 'text' === $data['kind'] ) {
			echo '<div class="scst-workspace-text">' . wp_kses_post( nl2br( $this->scst_content( $data['content'] ?? '' ) ) ) . '</div>'; } elseif ( 'html' === $data['kind'] ) {
			echo wp_kses_post( $this->scst_content( $data['content'] ?? '', true ) ); } elseif ( 'icon' === $data['kind'] ) {
				$this->scst_render_icon( $data['icon'] );
				echo wp_kses_post( $this->scst_content( $data['content'] ?? '', true ) );
				if ( '' !== ( $data['link'] ?? '' ) ) {
					echo '<p><a href="' . esc_url( $data['link'] ) . '">' . esc_html( ( '' !== $data['link_label'] ? $data['link_label'] : __( 'Open link', 'studiocrest' ) ) ) . '</a></p>'; }
			} elseif ( 'shortcode' === $data['kind'] ) {
				echo wp_kses( do_shortcode( $data['shortcode'] ?? '' ), $this->scst_allowed_html() ); } elseif ( 'local_video' === $data['kind'] ) {
				$this->scst_local_video( $data ); } elseif ( 'youtube' === $data['kind'] ) {
					$this->scst_youtube( $widget ); } elseif ( 'feed' === $data['kind'] ) {
					$this->scst_feed( $data ); } elseif ( 'support' === $data['kind'] ) {
						/**
						 * Filters the support form markup for an allowed saved dashboard widget.
						 *
						 * An empty result selects the explicit support-unavailable fallback.
						 *
						 * @since 1.0.0
						 * @param string $html   Previous support markup, initially empty.
						 * @param array  $widget Saved dashboard_widget entity with title, audience and data.
						 */
						$html = apply_filters( 'scst_workspace_support_widget_html', '', $widget );
						if ( '' === $html ) {
									echo '<p>' . esc_html__( 'Support is currently unavailable. Please contact your agency.', 'studiocrest' ) . '</p>';
						} else {
							echo wp_kses( $html, $this->scst_allowed_html() ); }
					}
					if ( true === ( $data['dismissible'] ?? false ) ) {
						echo '<button type="button" class="button-link scst-dismiss-widget" data-scst-widget="' . esc_attr( 'scst_widget_' . $widget['id'] ) . '">' . esc_html__( 'Dismiss widget', 'studiocrest' ) . '</button>'; }
					echo '</div>';
	}

	/**
	 * Prints only supported native glyphs or local raster attachment markup.
	 *
	 * @since 1.0.0
	 * @param array $icon Fixed IconRef.
	 */
	private function scst_render_icon( array $icon ) {
		if ( 'media' === ( $icon['type'] ?? '' ) && ! empty( $icon['media']['id'] ) ) {
			echo wp_get_attachment_image(
				$icon['media']['id'],
				'thumbnail',
				false,
				array(
					'class' => 'scst-workspace-icon',
					'alt'   => '',
				)
			); } elseif ( in_array( $icon['name'] ?? '', SCST_Schema::scst_get_dashicons(), true ) ) {
			echo '<span class="dashicons ' . esc_attr( $icon['name'] ) . ' scst-workspace-icon" aria-hidden="true"></span>'; }
	}

	/**
	 * Uses native WordPress local video output with no automatic playback.
	 *
	 * @since 1.0.0
	 * @param array $data Typed local-video fields.
	 */
	private function scst_local_video( array $data ) {
		$id   = $data['video']['id'] ?? 0;
		$url  = wp_get_attachment_url( $id );
		$file = get_attached_file( $id );
		if ( ! $url || ! $file || ! is_readable( $file ) || ! str_starts_with( (string) get_post_mime_type( $id ), 'video/' ) ) {
			echo '<p>' . esc_html__( 'This local video is unavailable.', 'studiocrest' ) . '</p>';
			return; }
		wp_enqueue_style( 'wp-mediaelement' );
		wp_enqueue_script( 'wp-mediaelement' );
		$allowed_html           = wp_kses_allowed_html( 'post' );
		$allowed_html['source'] = array(
			'src'  => true,
			'type' => true,
		);
		echo wp_kses(
			wp_video_shortcode(
				array(
					'src'     => $url,
					'poster'  => ( wp_get_attachment_url( $data['poster']['id'] ?? 0 ) ? wp_get_attachment_url( $data['poster']['id'] ?? 0 ) : '' ),
					'preload' => 'none',
				)
			),
			$allowed_html
		);
	}

	/**
	 * Prints a local placeholder and explicit external-player load action.
	 *
	 * @since 1.0.0
	 * @param array $widget Saved YouTube widget.
	 */
	private function scst_youtube( array $widget ) {
		$id = $widget['data']['youtube_video_id'] ?? '';
		if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) {
			return; }
		echo '<div class="scst-youtube" data-scst-youtube="' . esc_attr( $id ) . '" data-scst-title="' . esc_attr( $widget['title'] ) . '">';
		if ( ! empty( $widget['data']['poster']['id'] ) ) {
			echo wp_get_attachment_image( $widget['data']['poster']['id'], 'large' ); }
		echo '<button type="button" class="button" data-scst-youtube-load aria-expanded="false">' . esc_html__( 'Load YouTube video', 'studiocrest' ) . '</button><button type="button" class="button" data-scst-youtube-close hidden>' . esc_html__( 'Close player', 'studiocrest' ) . '</button><div class="scst-youtube-player"></div><p>' . esc_html__( 'The external YouTube player loads only after your action.', 'studiocrest' ) . ' <a target="_blank" rel="noopener noreferrer" href="' . esc_url( 'https://www.youtube.com/watch?v=' . $id ) . '">' . esc_html__( 'Open video on YouTube', 'studiocrest' ) . '</a></p></div>';
	}

	/**
	 * Reads a deliberately selected safe RSS/Atom feed through native caching.
	 *
	 * @since 1.0.0
	 * @param array $data Typed feed fields.
	 */
	private function scst_feed( array $data ) {
		if ( ! wp_http_validate_url( $data['feed_url'] ?? '' ) ) {
			return; }
		if ( ! function_exists( 'fetch_feed' ) ) {
			require_once ABSPATH . WPINC . '/feed.php'; }
		$feed = fetch_feed( $data['feed_url'] );
		if ( is_wp_error( $feed ) ) {
			echo '<p>' . esc_html__( 'This feed is temporarily unavailable.', 'studiocrest' ) . '</p>';
			return; }
		echo '<ul class="scst-workspace-feed">';
		foreach ( $feed->get_items( 0, min( 10, max( 1, (int) $data['count'] ) ) ) as $item ) {
			echo '<li><a href="' . esc_url( $item->get_permalink() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_strip_all_tags( $item->get_title() ) ) . '</a>';
			if ( true === $data['show_summary'] ) {
				echo '<p>' . esc_html( wp_trim_words( wp_strip_all_tags( $item->get_description() ), 30 ) ) . '</p>';
			} echo '</li>'; }
		echo '</ul>';
	}
}
