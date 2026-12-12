<?php
/**
 * Login assets, core labels and a non-authenticating preview.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;
/**
 * Styles native core forms and renders an isolated proposed design preview.
 *
 * @since 1.0.0
 */
trait SCST_Login_Presentation {
	/**
	 * Adds prefixed classes only for explicitly enabled login sections.
	 *
	 * @since 1.0.0
	 * @param string[] $classes Existing core body classes.
	 * @return string[] Extended classes.
	 */
	public function scst_body_classes( $classes ) {
		$settings = $this->scst_settings();
		foreach ( array( 'brand', 'appearance', 'text' ) as $group ) {
			if ( isset( $settings[ $group ]['enabled'] ) && true === $settings[ $group ]['enabled'] ) {
				$classes[] = 'scst-login-' . $group;
			}
		}
		if ( isset( $settings['appearance']['enabled'] ) && true === $settings['appearance']['enabled'] ) {
			$classes[] = 'scst-login-' . $settings['appearance']['layout'];
			$classes[] = 'scst-login-position-' . $settings['appearance']['position'];
		}
		return $classes;
	}
	/**
	 * Resolves a still-existing local image, without trusting a saved URL.
	 *
	 * @since 1.0.0
	 * @param array $media Validated MediaRef.
	 * @return string Usable local image URL or empty.
	 */
	private function scst_media_url( $media ) {
		if ( ! isset( $media['id'] ) || ! is_int( $media['id'] ) || $media['id'] < 1 || ! wp_attachment_is_image( $media['id'] ) ) {
			return '';
		}
		$file = get_attached_file( $media['id'] );
		$url  = wp_get_attachment_image_url( $media['id'], 'full' );
		return is_string( $file ) && is_file( $file ) && is_string( $url ) ? $url : '';
	}
	/**
	 * Enqueues assets only on login when a presentation section is enabled.
	 *
	 * @since 1.0.0
	 */
	public function scst_enqueue() {
		$settings = $this->scst_settings();
		if ( ! ( isset( $settings['brand']['enabled'] ) && true === $settings['brand']['enabled'] ) && ! ( isset( $settings['appearance']['enabled'] ) && true === $settings['appearance']['enabled'] ) && ! ( isset( $settings['text']['enabled'] ) && true === $settings['text']['enabled'] ) ) {
			return;
		}
		$this->scst_enqueue_design( $settings );
	}
	/**
	 * Enqueues a validated saved or proposed design without persisting it.
	 *
	 * @since 1.0.0
	 * @param array $settings Validated login section.
	 */
	private function scst_enqueue_design( $settings ) {
		wp_enqueue_style( 'scst-login', $this->scst_asset_url( 'login.css' ), array( 'login' ), '1.0.0' );
		wp_add_inline_style( 'scst-login', $this->scst_design_css( $settings ) );
		wp_enqueue_script( 'scst-login', $this->scst_asset_url( 'login.js' ), array(), '1.0.0', true );
		$images     = array();
		$appearance = isset( $settings['appearance'] ) ? $settings['appearance'] : array();
		if ( isset( $appearance['enabled'] ) && true === $appearance['enabled'] && 'color' !== $appearance['background_mode'] ) {
			foreach ( $appearance['images'] as $media ) {
				$url = $this->scst_media_url( $media );
				if ( '' !== $url ) {
					$images[] = $url;
				}
			}
		}
		$text = isset( $settings['text']['enabled'] ) && true === $settings['text']['enabled'] ? $settings['text'] : array();
		wp_localize_script(
			'scst-login',
			'scstLogin',
			array(
				'images'               => $images,
				'mode'                 => isset( $appearance['background_mode'] ) ? $appearance['background_mode'] : 'color',
				'interval'             => isset( $appearance['interval'] ) ? $appearance['interval'] * 1000 : 8000,
				'text'                 => $text,
				'allowRememberDefault' => ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === $_SERVER['REQUEST_METHOD'] ) || 'admin_post_scst_login_preview' === current_filter(),
				'registrationUrl'      => wp_registration_url(),
				'pause'                => __( 'Pause background slideshow', 'studiocrest' ),
				'resume'               => __( 'Resume background slideshow', 'studiocrest' ),
			)
		);
		if ( isset( $appearance['enabled'], $appearance['font'] ) && true === $appearance['enabled'] && 'inter' === $appearance['font'] ) {
			/**
			 * Supplies the locally bundled licensed login font stylesheet URL.
			 *
			 * @since 1.0.0
			 * @param string $url Local font stylesheet URL, empty until registered.
			 */
			$font_url = apply_filters( 'scst_login_font_stylesheet', '' );
			if ( is_string( $font_url ) && '' !== $font_url && wp_parse_url( $font_url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
				wp_enqueue_style( 'scst-login-font', $font_url, array(), '1.0.0' );
			}
		}
	}
	/**
	 * Quotes a trusted local image URL for a CSS string.
	 *
	 * @since 1.0.0
	 * @param string $url Image URL resolved from an attachment.
	 * @return string Quoted CSS URL token.
	 */
	private function scst_css_url( $url ) {
		return 'url("' . str_replace( array( chr( 92 ), '"', "\r", "\n", '<', '>' ), array( '%5C', '%22', '', '', '%3C', '%3E' ), esc_url_raw( $url ) ) . '")';
	}
	/**
	 * Generates constrained declarations from common-validated settings.
	 *
	 * @since 1.0.0
	 * @param array $settings Validated login section.
	 * @return string Scoped stylesheet with only typed values.
	 */
	private function scst_design_css( $settings ) {
		$css = '';
		if ( isset( $settings['appearance']['enabled'] ) && true === $settings['appearance']['enabled'] ) {
			$a         = $settings['appearance'];
			$selectors = array(
				'body.scst-login-appearance'            => array(
					'background-color'    => $a['background_color'],
					'color'               => $a['text_color'],
					'font-size'           => $a['font_size'] . 'px',
					'background-size'     => $a['background_crop'] ? 'cover' : $a['background_size'],
					'background-position' => $a['background_position'],
				),
				'body.scst-login-appearance::before'    => array(
					'background-color' => $a['overlay_color'],
					'opacity'          => $a['overlay_opacity'] / 100,
				),
				'.scst-login-appearance #login'         => array( 'width' => $a['form_width'] . 'px' ),
				'.scst-login-appearance #login form'    => array(
					'padding'          => $a['form_padding'] . 'px',
					'background-color' => $a['form_color'],
					'color'            => $a['text_color'],
					'border'           => $a['border_width'] . 'px solid ' . $a['border_color'],
					'border-radius'    => $a['radius'] . 'px',
					'box-shadow'       => $a['shadow'] ? '0 8px 32px rgba(16,32,64,0.12)' : 'none',
				),
				'.scst-login-appearance #login form p'  => array( 'margin-bottom' => $a['field_spacing'] . 'px' ),
				'.scst-login-appearance #login input.input' => array(
					'background-color' => $a['input_background_color'],
					'color'            => $a['input_text_color'],
					'border-color'     => $a['input_border_color'],
					'border-radius'    => $a['radius'] . 'px',
				),
				'.scst-login-appearance #login input.input:hover' => array( 'border-color' => $a['input_hover_color'] ),
				'.scst-login-appearance #login .button-primary' => array(
					'background-color' => $a['button_color'],
					'color'            => $a['button_text_color'],
					'border-color'     => $a['button_border_color'],
					'border-radius'    => $a['radius'] . 'px',
				),
				'.scst-login-appearance #login .button-primary:hover' => array(
					'background-color' => $a['button_hover_color'],
					'color'            => $a['button_hover_text_color'],
				),
				'.scst-login-appearance #login .button-primary:active' => array(
					'background-color' => $a['button_active_color'],
					'color'            => $a['button_active_text_color'],
				),
				'.scst-login-appearance #login input:focus,.scst-login-appearance #login a:focus,.scst-login-appearance #login button:focus' => array( 'outline-color' => $a['focus_color'] ),
				'.scst-login-appearance #login #login_error' => array( 'border-left-color' => $a['error_color'] ),
				'.scst-login-appearance #login a'       => array( 'color' => $a['link_color'] ),
				'.scst-login-appearance #login a:hover' => array( 'color' => $a['link_hover_color'] ),
			);
			$selectors['.scst-login-appearance #login #nav,.scst-login-appearance #login #backtoblog,.scst-login-appearance #login .privacy-policy-page-link'] = array(
				'background-color' => '' !== $a['form_color'] ? $a['form_color'] : '#fff',
				'border-radius'    => $a['radius'] . 'px',
			);
			$selectors['.scst-login-appearance #login label'] = array( 'color' => $a['label_color'] );
			foreach ( array( 'hover', 'focus', 'active' ) as $state ) {
				$input_selector                                   = '.scst-login-appearance #login input.input:' . $state;
				$selectors[ $input_selector ]['background-color'] = $a[ 'input_' . $state . '_background_color' ];
				$selectors[ $input_selector ]['color']            = $a[ 'input_' . $state . '_text_color' ];
				$selectors[ $input_selector ]['border-color']     = $a[ 'hover' === $state ? 'input_hover_color' : 'input_' . $state . '_border_color' ];
				$button_selector                                  = '.scst-login-appearance #login .button-primary:' . $state;
				$selectors[ $button_selector ]['border-color']    = $a[ 'button_' . $state . '_border_color' ];
				$state_declarations                               = $selectors[ $button_selector ];
				unset( $selectors[ $button_selector ] );
				$selectors[ $button_selector ] = $state_declarations;
			}
			$selectors['.scst-login-appearance #login .button-primary:focus']['background-color'] = $a['button_focus_background_color'];
			$selectors['.scst-login-appearance #login .button-primary:focus']['color']            = $a['button_focus_text_color'];
			$selectors['.scst-login-appearance #login #login_error']['background-color']          = $a['error_background_color'];
			$selectors['.scst-login-appearance #login #login_error']['color']                     = $a['error_text_color'];
			if ( 'inter' === $a['font'] ) {
				$selectors['body.scst-login-appearance']['font-family'] = 'Inter,system-ui,sans-serif';
			}
			if ( 'color' !== $a['background_mode'] ) {
				foreach ( $a['images'] as $media ) {
					$image = $this->scst_media_url( $media );
					if ( '' !== $image ) {
						$selectors['body.scst-login-appearance']['background-image'] = $this->scst_css_url( $image );
						break;
					}
				}
			}
			foreach ( $selectors as $selector => $declarations ) {
				$css .= $selector . '{';
				foreach ( $declarations as $property => $value ) {
					if ( '' !== $value ) {
						$css .= $property . ':' . $value . ';';
					}
				}
				$css .= '}';
			}
		}
		if ( isset( $settings['brand']['enabled'] ) && true === $settings['brand']['enabled'] ) {
			$b     = $settings['brand'];
			$image = $this->scst_media_url( $b['image'] );
			if ( 'text' === $b['kind'] && '' !== $b['text'] ) {
				$css .= '.scst-login-brand .wp-login-logo a{background-image:none;text-indent:0;width:auto;height:auto;font-size:28px;line-height:1.3;overflow-wrap:break-word;}';
			} elseif ( '' !== $image ) {
				$css   .= '.scst-login-brand .wp-login-logo a{background-image:' . $this->scst_css_url( $image ) . ';background-size:contain;width:' . $b['width'] . 'px;height:' . $b['height'] . 'px;max-width:100%;}';
				$retina = $this->scst_media_url( $b['retina'] );
				if ( '' !== $retina ) {
					$css .= '@media (min-resolution:144dpi){.scst-login-brand .wp-login-logo a{background-image:' . $this->scst_css_url( $retina ) . ';}}';
				}
			}
		}
		return $css;
	}
	/**
	 * Applies the enabled logo link while preserving a missing-value fallback.
	 *
	 * @since 1.0.0
	 * @param string $url Core logo link.
	 * @return string Effective logo link.
	 */
	public function scst_logo_url( $url ) {
		$s = $this->scst_settings();
		return isset( $s['brand']['enabled'], $s['brand']['link'] ) && true === $s['brand']['enabled'] && '' !== $s['brand']['link'] ? $s['brand']['link'] : $url;
	}
	/**
	 * Supplies meaningful logo text and image alternative text.
	 *
	 * @since 1.0.0
	 * @param string $text Core logo accessible text.
	 * @return string Effective plain text.
	 */
	public function scst_logo_text( $text ) {
		$s = $this->scst_settings();
		if ( ! isset( $s['brand']['enabled'] ) || true !== $s['brand']['enabled'] ) {
			return $text;
		}
		$label = 'text' === $s['brand']['kind'] ? $s['brand']['text'] : $s['brand']['alt'];
		return '' !== $label ? esc_html( $label ) : $text;
	}
	/**
	 * Adds escaped introduction without removing native recovery messages.
	 *
	 * @since 1.0.0
	 * @param string $message Native login message HTML.
	 * @return string Existing message and optional plain-text introduction.
	 */
	public function scst_intro( $message ) {
		$s = $this->scst_settings();
		return isset( $s['text']['enabled'], $s['text']['intro'] ) && true === $s['text']['enabled'] && '' !== $s['text']['intro'] ? $message . '<p class="message scst-login-intro">' . nl2br( esc_html( $s['text']['intro'] ) ) . '</p>' : $message;
	}
	/**
	 * Adds guidance while retaining every native error and recovery link.
	 *
	 * @since 1.0.0
	 * @param string $errors Native error HTML.
	 * @return string Error HTML with optional escaped guidance.
	 */
	public function scst_error_guidance( $errors ) {
		$s = $this->scst_settings();
		return '' !== $errors && isset( $s['text']['enabled'], $s['text']['error'] ) && true === $s['text']['enabled'] && '' !== $s['text']['error'] ? $errors . '<p>' . esc_html( $s['text']['error'] ) . '</p>' : $errors;
	}
	/**
	 * Replaces only selected core strings on actual login requests.
	 *
	 * @since 1.0.0
	 * @param string $translation Current translated string.
	 * @param string $original Original untranslated string.
	 * @param string $domain Translation domain.
	 * @return string Selected plain wording or existing translation.
	 */
	public function scst_login_translation( $translation, $original, $domain ) {
		if ( $this->scst_translating || 'default' !== $domain || ( ! $this->scst_dispatched && ( ! isset( $GLOBALS['pagenow'] ) || 'wp-login.php' !== $GLOBALS['pagenow'] ) ) ) {
			return $translation;
		}
		$map = array(
			'Username or Email Address' => 'username',
			'Password'                  => 'password',
			'Log In'                    => 'button',
			'Remember Me'               => 'remember',
			'Lost your password?'       => 'lost',
			'Register'                  => 'register',
			'Get New Password'          => 'lost_button',
			'Register For This Site'    => 'register_intro',
			'Please enter your username or email address. You will receive an email message with instructions on how to reset your password.' => 'lost_intro',
		);
		if ( ! isset( $map[ $original ] ) ) {
			return $translation;
		}
		$this->scst_translating = true;
		try {
			$s = $this->scst_settings();
			if ( ! isset( $s['text']['enabled'] ) || true !== $s['text']['enabled'] ) {
				return $translation;
			}
			$key = $map[ $original ];
			return isset( $s['text'][ $key ] ) && '' !== $s['text'][ $key ] ? esc_html( $s['text'][ $key ] ) : $translation;
		} finally {
			$this->scst_translating = false;
		}
	}

	/**
	 * Adds independent preview and template controls below the common form.
	 *
	 * @since 1.0.0
	 * @param string $page Current settings page identifier.
	 */
	public function scst_preview_panel( $page ) {
		if ( 'login' !== $page || ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			return;
		}
		wp_enqueue_script( 'scst-login-editor', $this->scst_asset_url( 'login-editor.js' ), array(), '1.0.0', true );
		$definitions         = $this->scst_register_fields( array() );
		$standard            = $definitions['global.login.appearance']['default'];
		$standard['enabled'] = true;
		$compact             = array_merge(
			$standard,
			array(
				'template'      => 'compact',
				'form_width'    => 320,
				'form_padding'  => 20,
				'field_spacing' => 12,
				'shadow'        => false,
			)
		);
		wp_localize_script(
			'scst-login-editor',
			'scstLoginEditor',
			array(
				'templates' => array(
					'standard' => $standard,
					'compact'  => $compact,
				),
				'applied'   => __( 'Appearance fields updated. Save Changes to keep them.', 'studiocrest' ),
			)
		);
		echo '<section class="scst-login-preview-controls"><h2>' . esc_html__( 'Preview login design', 'studiocrest' ) . '</h2><p>' . esc_html__( 'Preview uses the current design fields without saving or signing in. Apply template changes appearance fields only; Save Changes persists them.', 'studiocrest' ) . '</p>';
		echo '<form id="scst-login-preview-form" method="post" target="_blank" rel="noopener noreferrer" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'scst_login_preview', 'scst_login_preview_nonce' );
		echo '<input type="hidden" name="action" value="scst_login_preview"><button type="submit" class="button">' . esc_html__( 'Preview current design', 'studiocrest' ) . '</button> <button type="button" class="button" id="scst-login-apply-template">' . esc_html__( 'Apply template to appearance fields', 'studiocrest' ) . '</button></form>';
		echo '<p><a target="_blank" rel="noopener noreferrer" href="' . esc_url( wp_login_url() ) . '">' . esc_html__( 'Open saved login page', 'studiocrest' ) . '</a></p>';
		echo '<p>' . esc_html__( 'Recovery: set SCST_RECOVERY_MODE to true in wp-config.php to restore the original login route and disable custom effects without deleting settings.', 'studiocrest' ) . '</p></section>';
	}
	/**
	 * Validates an authorized proposed design and renders inert core-form markup.
	 *
	 * @since 1.0.0
	 */
	public function scst_preview() {
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			wp_die( esc_html__( 'You cannot preview login settings.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'scst_login_preview', 'scst_login_preview_nonce' );
		if ( ! isset( $_POST['scst_values']['global']['login'] ) || ! is_array( $_POST['scst_values']['global']['login'] ) ) {
			wp_die( esc_html__( 'Login design fields are missing.', 'studiocrest' ), '', array( 'response' => 400 ) );
		}
		$validated = scst_decode_form_values( wp_unslash( $_POST['scst_values']['global']['login'] ), 'login' );
		if ( is_wp_error( $validated ) ) {
			wp_die( esc_html( $validated->get_error_message() ), '', array( 'response' => 400 ) );
		}
		$definitions = $this->scst_register_fields( array() );
		foreach ( array( 'brand', 'appearance', 'text', 'routing' ) as $group ) {
			$validated[ $group ] = isset( $validated[ $group ] ) ? $validated[ $group ] : $definitions[ 'global.login.' . $group ]['default'];
		}
		$this->scst_enqueue_design( $validated );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		$classes = array( 'login', 'scst-login-preview' );
		foreach ( array( 'brand', 'appearance', 'text' ) as $group ) {
			if ( true === $validated[ $group ]['enabled'] ) {
				$classes[] = 'scst-login-' . $group;
			}
		}
		$classes[] = 'scst-login-' . $validated['appearance']['layout'];
		$classes[] = 'scst-login-position-' . $validated['appearance']['position'];
		$t         = true === $validated['text']['enabled'] ? $validated['text'] : array();
		$labels    = array(
			'username' => __( 'Username or Email Address', 'studiocrest' ),
			'password' => __( 'Password', 'studiocrest' ),
			'remember' => __( 'Remember Me', 'studiocrest' ),
			'button'   => __( 'Log In', 'studiocrest' ),
		);
		foreach ( $labels as $key => $fallback ) {
			$labels[ $key ] = isset( $t[ $key ] ) && '' !== $t[ $key ] ? $t[ $key ] : $fallback;
		}
		echo '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html__( 'Login design preview', 'studiocrest' ) . '</title>';
		wp_print_styles( array( 'login', 'scst-login', 'scst-login-font' ) );
		echo '</head><body class="' . esc_attr( implode( ' ', $classes ) ) . '"><div id="login"><p class="message">' . esc_html__( 'Preview only. Nothing is saved and this form cannot sign in.', 'studiocrest' ) . '</p><h1 class="wp-login-logo"><a href="#">' . esc_html( true === $validated['brand']['enabled'] && 'text' === $validated['brand']['kind'] ? $validated['brand']['text'] : get_bloginfo( 'name' ) ) . '</a></h1>';
		if ( isset( $t['intro'] ) && '' !== $t['intro'] ) {
			echo '<p class="message">' . nl2br( esc_html( $t['intro'] ) ) . '</p>';
		}
		echo '<form id="loginform"><p><label for="user_login">' . esc_html( $labels['username'] ) . '</label><input class="input" id="user_login" type="text" autocomplete="off"></p><div class="user-pass-wrap"><label for="user_pass">' . esc_html( $labels['password'] ) . '</label><div class="wp-pwd"><input class="input password-input" id="user_pass" type="password" autocomplete="off"></div></div><p class="forgetmenot"><input id="rememberme" type="checkbox"><label for="rememberme">' . esc_html( $labels['remember'] ) . '</label></p><p class="submit"><button class="button button-primary button-large" type="button">' . esc_html( $labels['button'] ) . '</button></p></form><p id="nav"><a href="#">' . esc_html( isset( $t['lost'] ) && '' !== $t['lost'] ? $t['lost'] : __( 'Lost your password?', 'studiocrest' ) ) . '</a></p></div>';
		wp_print_scripts( array( 'scst-login' ) );
		echo '</body></html>';
		exit;
	}
}
