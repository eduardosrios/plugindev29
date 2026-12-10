<?php
/**
 * Public visitor rendering and non-persistent design previews.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders only plugin-owned HTML and locally resolved media.
 *
 * @since 1.0.0
 */
trait SCST_Public_Renderer {
	/**
	 * Returns the private module's fixed asset directory URL.
	 *
	 * @since 1.0.0
	 * @param string $filename Owned public asset name.
	 * @return string Local plugin asset URL.
	 */
	private function scst_asset_url( $filename ) {
		return plugins_url( '../../assets/' . $filename, __FILE__ );
	}

	/**
	 * Resolves a verified local raster image, optionally embedding its bytes.
	 *
	 * @since 1.0.0
	 * @param array $reference Typed MediaRef.
	 * @param bool  $embed Optional standalone embedding. Default false.
	 * @return string|WP_Error Safe image URL/data URI, empty for no image, or error.
	 */
	private function scst_image( $reference, $embed = false ) {
		if ( ! isset( $reference['id'] ) || 0 === $reference['id'] ) {
			return '';
		}
		$file    = get_attached_file( $reference['id'] );
		$uploads = wp_get_upload_dir();
		$real    = is_string( $file ) ? realpath( $file ) : false;
		$root    = isset( $uploads['basedir'] ) ? realpath( $uploads['basedir'] ) : false;
		if ( false === $real || false === $root || ! $this->scst_path_inside( $real, $root ) || ! is_readable( $real ) ) {
			return new WP_Error( 'scst_public_media_missing', __( 'A selected local image is unavailable. Choose another image or remove it.', 'studiocrest' ) );
		}
		$mime = wp_get_image_mime( $real );
		if ( ! in_array( $mime, array( 'image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/avif' ), true ) ) {
			return new WP_Error( 'scst_public_media_type', __( 'Choose a local PNG, JPEG, GIF, WebP or AVIF image.', 'studiocrest' ) );
		}
		if ( $embed ) {
			if ( filesize( $real ) > MB_IN_BYTES ) {
				return new WP_Error( 'scst_public_media_size', __( 'Recovery page images must be no larger than 1 MB each.', 'studiocrest' ) );
			}
			$bytes = $this->scst_filesystem()->get_contents( $real );
			return is_string( $bytes ) ? 'data:' . $mime . ',' . rawurlencode( $bytes ) : new WP_Error( 'scst_public_media_read', __( 'The selected recovery image could not be read.', 'studiocrest' ) );
		}
		$url = wp_get_attachment_url( $reference['id'] );
		return is_string( $url ) && in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) && wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ? esc_url_raw( $url, array( 'http', 'https' ) ) : new WP_Error( 'scst_public_media_origin', __( 'Public page images must use local media URLs.', 'studiocrest' ) );
	}

	/**
	 * Tests a real path against a separator-aware owned root.
	 *
	 * @since 1.0.0
	 * @param string $path Resolved candidate path.
	 * @param string $root Resolved intended root.
	 * @return bool Whether the candidate is inside the root.
	 */
	private function scst_path_inside( $path, $root ) {
		$path = wp_normalize_path( $path );
		$root = trailingslashit( wp_normalize_path( $root ) );
		if ( chr( 92 ) === DIRECTORY_SEPARATOR ) {
			$path = strtolower( $path );
			$root = strtolower( $root );
		}
		return 0 === strpos( $path, $root );
	}

	/**
	 * Builds declarations only from validated fixed color properties.
	 *
	 * @since 1.0.0
	 * @param array  $settings Typed design values.
	 * @param string $background Optional resolved local background URL. Default empty.
	 * @return string Scoped CSS with safe color and image tokens.
	 */
	private function scst_design_css( $settings, $background = '' ) {
		$defaults = array(
			'background_color' => '#f6f7fa',
			'panel_color'      => '#ffffff',
			'text_color'       => '#17233b',
			'accent_color'     => '#1047dc',
		);
		$colors   = array();
		foreach ( $defaults as $key => $fallback ) {
			$colors[ $key ] = isset( $settings[ $key ] ) && sanitize_hex_color( $settings[ $key ] ) ? $settings[ $key ] : $fallback;
		}
		$css = 'body.scst-public-page{background-color:' . $colors['background_color'] . ';color:' . $colors['text_color'] . ';}';
		if ( '' !== $background ) {
			$url  = str_replace( array( chr( 92 ), '"', "\r", "\n", '<', '>' ), array( '%5C', '%22', '', '', '%3C', '%3E' ), $background );
			$css .= 'body.scst-public-page{background-image:url("' . $url . '");}';
		}
		$css .= '.scst-public-card{background-color:' . $colors['panel_color'] . ';border-top-color:' . $colors['accent_color'] . ';}';
		$css .= '.scst-public-page a{color:' . $colors['accent_color'] . ';}.scst-public-page a:focus{outline-color:' . $colors['accent_color'] . ';}';
		return $css;
	}

	/**
	 * Renders the actual public document with scoped local assets.
	 *
	 * @since 1.0.0
	 * @param array $settings Typed public or database-error design.
	 * @param bool  $preview Whether the document is a non-persistent preview.
	 */
	private function scst_render_page( $settings, $preview ) {
		$logo       = $this->scst_image( $settings['logo'] );
		$background = $this->scst_image( $settings['background'] );
		$logo       = is_wp_error( $logo ) ? '' : $logo;
		$background = is_wp_error( $background ) ? '' : $background;
		wp_enqueue_style( 'scst-public-modes', $this->scst_asset_url( 'public-modes.css' ), array(), '1.0.0' );
		wp_add_inline_style( 'scst-public-modes', $this->scst_design_css( $settings, $background ) );
		$countdown = isset( $settings['countdown_enabled'], $settings['expires_at'] ) && true === $settings['countdown_enabled'];
		if ( $countdown ) {
			wp_enqueue_script( 'scst-public-modes', $this->scst_asset_url( 'public-modes.js' ), array( 'wp-i18n' ), '1.0.0', true );
			wp_set_script_translations( 'scst-public-modes', 'studiocrest' );
			wp_add_inline_script(
				'scst-public-modes',
				'var scstPublicMode = ' . wp_json_encode(
					array(
						'expires' => $settings['expires_at'] * 1000,
						'preview' => $preview,
					)
				) . ';',
				'before'
			);
		}
		echo '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html( $settings['title'] ) . '</title>';
		wp_print_styles( array( 'scst-public-modes' ) );
		echo '</head><body class="scst-public-page">';
		// The body helper escapes each scalar and constrains rich content at its output boundary.
		echo scst_body_html( $settings, $logo, $preview );
		if ( $countdown ) {
			wp_print_scripts( array( 'scst-public-modes' ) );
		}
		echo '</body></html>';
	}

	/**
	 * Builds the self-contained snapshot before any filesystem publication.
	 *
	 * @since 1.0.0
	 * @param array $settings Typed database-error design.
	 * @return string|WP_Error Escaped full HTML or unavailable-media error.
	 */
	private function scst_snapshot_html( $settings ) {
		$logo       = $this->scst_image( $settings['logo'], true );
		$background = $this->scst_image( $settings['background'], true );
		if ( is_wp_error( $logo ) || is_wp_error( $background ) ) {
			return is_wp_error( $logo ) ? $logo : $background;
		}
		$css = $this->scst_filesystem()->get_contents( dirname( __DIR__, 2 ) . '/assets/public-modes.css' );
		if ( ! is_string( $css ) ) {
			return new WP_Error( 'scst_public_stylesheet', __( 'The recovery page stylesheet is unavailable.', 'studiocrest' ) );
		}
		return '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html( $settings['title'] ) . '</title><style>' . $css . $this->scst_design_css( $settings, $background ) . '</style></head><body class="scst-public-page">' . scst_body_html( $settings, $logo ) . '</body></html>';
	}

	/**
	 * Displays actual mode and file status only to configuring managers.
	 *
	 * @since 1.0.0
	 */
	public function scst_admin_status() {
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			return;
		}
		$config = $this->scst_repository->scst_get_config();
		$mode   = $config['global']['public_mode'] ?? array();
		if ( $this->scst_is_active( $mode, time() ) && ! $this->scst_authorization->scst_is_recovery() && true === ( $config['modules']['public_modes'] ?? false ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( 'maintenance' === $mode['mode'] ? __( 'StudioCrest Maintenance is active for ordinary visitors (HTTP 503). Agency managers bypass it.', 'studiocrest' ) : __( 'StudioCrest Coming Soon is active for ordinary visitors (HTTP 200). Agency managers bypass it.', 'studiocrest' ) ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=studiocrest-advanced&tab=public-pages' ) ) . '">' . esc_html__( 'Public page settings', 'studiocrest' ) . '</a></p></div>';
		}
		$status = $this->scst_artifact_status();
		if ( ! in_array( $status['status'], array( 'installed', 'disabled' ), true ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $status['message'] ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=studiocrest-advanced&tab=public-pages' ) ) . '">' . esc_html__( 'Review database-error fallback', 'studiocrest' ) . '</a></p></div>';
		}
	}

	/**
	 * Adds standalone proposed previews and the real derived file state.
	 *
	 * @since 1.0.0
	 * @param string $page Current settings destination.
	 */
	public function scst_preview_panel( $page ) {
		if ( 'advanced' !== $page || ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			return;
		}
		wp_enqueue_script( 'scst-public-modes-editor', $this->scst_asset_url( 'public-modes.js' ), array( 'wp-i18n' ), '1.0.0', true );
		$status = $this->scst_artifact_status();
		echo '<section class="scst-public-controls" data-scst-category-section="public-pages"><h2>' . esc_html__( 'Public page previews and status', 'studiocrest' ) . '</h2><p>' . esc_html( $status['message'] ) . '</p><p>' . esc_html__( 'Saving configuration and publishing operational files are separate effects. Full-page caches can respond before WordPress; review or purge your existing cache after changing the visitor mode.', 'studiocrest' ) . '</p>';
		foreach ( array(
			'public_mode' => __( 'Preview temporary visitor page', 'studiocrest' ),
			'db_error'    => __( 'Preview database-error design', 'studiocrest' ),
		) as $kind => $label ) {
			echo '<form class="scst-public-preview-form" method="post" target="_blank" rel="noopener noreferrer" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'scst_public_preview', 'scst_public_preview_nonce' );
			echo '<input type="hidden" name="action" value="scst_public_preview"><input type="hidden" name="scst_public_kind" value="' . esc_attr( $kind ) . '"><button class="button" type="submit">' . esc_html( $label ) . '</button></form>';
		}
		echo '</section>';
	}

	/**
	 * Validates current proposed public controls and renders an inert HTTP200 page.
	 *
	 * @since 1.0.0
	 */
	public function scst_preview() {
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			wp_die( esc_html__( 'You cannot preview public page settings.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'scst_public_preview', 'scst_public_preview_nonce' );
		$kind = isset( $_POST['scst_public_kind'] ) && is_string( $_POST['scst_public_kind'] ) ? sanitize_key( wp_unslash( $_POST['scst_public_kind'] ) ) : '';
		if ( ! in_array( $kind, array( 'public_mode', 'db_error' ), true ) || ! isset( $_POST['scst_values']['global'][ $kind ] ) || ! is_array( $_POST['scst_values']['global'][ $kind ] ) ) {
			wp_die( esc_html__( 'Public page design fields are missing.', 'studiocrest' ), '', array( 'response' => 400 ) );
		}
		$validated = scst_decode_form_values( wp_unslash( $_POST['scst_values']['global'][ $kind ] ), $kind );
		if ( is_wp_error( $validated ) ) {
			wp_die( esc_html( $validated->get_error_message() ), '', array( 'response' => 400 ) );
		}
		status_header( 200 );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		$this->scst_render_page( $validated, true );
		exit;
	}
}
