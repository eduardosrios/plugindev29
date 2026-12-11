<?php
/**
 * Typed global mail settings and cross-field validation.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers mail's nonoverlapping schema roots.
 *
 * @since 1.0.0
 */
trait SCST_Mail_Fields {
	/**
	 * Supplies the actual independent group defaults.
	 *
	 * @since 1.0.0
	 * @return array Mail defaults.
	 */
	private function scst_mail_defaults() {
		return array(
			'identity'  => array(
				'from_name_enabled'  => false,
				'from_name'          => '',
				'from_email_enabled' => false,
				'from_email'         => '',
				'reply_to_enabled'   => false,
				'reply_to_name'      => '',
				'reply_to_email'     => '',
			),
			'wrapper'   => array(
				'enabled'       => false,
				'source'        => 'preset',
				'preset'        => 'styled',
				'primary_color' => '#1047dc',
				'html'          => '<div><h1>{{site_name}}</h1>{{message}}<p>{{site_url}}</p></div>',
			),
			'transport' => array(
				'enabled'    => false,
				'provider'   => 'brevo',
				'port'       => 587,
				'encryption' => 'starttls',
				'region'     => 'us',
			),
			'logs'      => array(
				'enabled'         => false,
				'retention_count' => 500,
			),
		);
	}

	/**
	 * Builds metadata for one trusted common control.
	 *
	 * @since 1.0.0
	 * @param string $type Shared schema type.
	 * @param mixed  $default_value Actual typed default.
	 * @param string $label Translated label.
	 * @param string $help Translated help.
	 * @param string $control Common control kind.
	 * @param array  $extra Optional. Additional trusted metadata. Default empty.
	 * @return array Complete field definition.
	 */
	private function scst_mail_field( $type, $default_value, $label, $help, $control, $extra = array() ) {
		return array_merge(
			array(
				'type'          => $type,
				'default'       => $default_value,
				'label'         => $label,
				'help'          => $help,
				'page'          => 'branding',
				'category'      => 'email',
				'control'       => $control,
				'permission'    => 'manage',
				'profile'       => false,
				'user'          => false,
				'import_policy' => 'portable',
			),
			$extra
		);
	}

	/**
	 * Adds four exclusively owned compound field roots.
	 *
	 * @since 1.0.0
	 * @param array $definitions Existing trusted field registry.
	 * @return array Registry including mail fields.
	 */
	public function scst_register_fields( $definitions ) {
		$defaults = $this->scst_mail_defaults();
		$identity = array();
		$labels   = array(
			'from_name_enabled'  => __( 'Override sender name', 'studiocrest' ),
			'from_name'          => __( 'Sender name', 'studiocrest' ),
			'from_email_enabled' => __( 'Override sender address', 'studiocrest' ),
			'from_email'         => __( 'Sender email', 'studiocrest' ),
			'reply_to_enabled'   => __( 'Override Reply-To', 'studiocrest' ),
			'reply_to_name'      => __( 'Reply-To name', 'studiocrest' ),
			'reply_to_email'     => __( 'Reply-To email', 'studiocrest' ),
		);
		foreach ( $defaults['identity'] as $key => $value ) {
			$type             = is_bool( $value ) ? 'boolean' : 'string';
			$identity[ $key ] = $this->scst_mail_field(
				$type,
				$value,
				$labels[ $key ],
				__( 'Disabled overrides preserve the original message identity.', 'studiocrest' ),
				is_bool( $value ) ? 'switch' : 'text',
				array( 'max_length' => 320 )
			);
		}
		$wrapper   = array(
			'enabled'       => $this->scst_mail_field( 'boolean', false, __( 'Wrap system emails', 'studiocrest' ), '', 'switch' ),
			'source'        => $this->scst_mail_field(
				'enum',
				'preset',
				__( 'Wrapper source', 'studiocrest' ),
				'',
				'select',
				array(
					'options' => array(
						'preset' => __( 'Template', 'studiocrest' ),
						'custom' => __( 'Custom HTML', 'studiocrest' ),
					),
				)
			),
			'preset'        => $this->scst_mail_field(
				'enum',
				'styled',
				__( 'Email template', 'studiocrest' ),
				'',
				'select',
				array(
					'options' => array(
						'styled' => __( 'Styled', 'studiocrest' ),
						'plain'  => __( 'Plain', 'studiocrest' ),
					),
				)
			),
			'primary_color' => $this->scst_mail_field(
				'color',
				$defaults['wrapper']['primary_color'],
				__( 'Wrapper primary color', 'studiocrest' ),
				__( 'Styled header only. Use a solid hex color; blank uses #1047DC. Plain and Custom HTML are unchanged.', 'studiocrest' ),
				'text'
			),
			'html'          => $this->scst_mail_field(
				'html',
				$defaults['wrapper']['html'],
				__( 'Custom wrapper', 'studiocrest' ),
				__( 'Include {{message}} exactly once. Other tags: {{site_name}}, {{site_url}}, {{sender_name}}, {{sender_email}}, {{date}}.', 'studiocrest' ),
				'code',
				array( 'max_length' => 50000 )
			),
		);
		$transport = array(
			'enabled'    => $this->scst_mail_field( 'boolean', false, __( 'Use approved SMTP delivery', 'studiocrest' ), '', 'switch' ),
			'provider'   => $this->scst_mail_field(
				'enum',
				'brevo',
				__( 'Email provider', 'studiocrest' ),
				__( 'Configure write-only credentials and send an explicit test in Tools.', 'studiocrest' ),
				'select',
				array(
					'options' => array(
						'brevo'                   => 'Brevo',
						'sendgrid'                => 'SendGrid',
						'mailgun'                 => 'Mailgun',
						'mailchimp_transactional' => 'Mailchimp Transactional',
					),
				)
			),
			'port'       => $this->scst_mail_field(
				'integer',
				587,
				__( 'SMTP port', 'studiocrest' ),
				__( 'Use 587 or 2525 with STARTTLS, or 465 with implicit TLS.', 'studiocrest' ),
				'number',
				array(
					'min'  => 1,
					'max'  => 65535,
					'step' => 1,
				)
			),
			'encryption' => $this->scst_mail_field(
				'enum',
				'starttls',
				__( 'Encryption', 'studiocrest' ),
				'',
				'select',
				array(
					'options' => array(
						'starttls'     => 'STARTTLS',
						'implicit_tls' => __( 'Implicit TLS', 'studiocrest' ),
					),
				)
			),
			'region'     => $this->scst_mail_field(
				'enum',
				'us',
				__( 'Mailgun region', 'studiocrest' ),
				__( 'AU requires an eligible Mailgun contract. Other providers ignore this field.', 'studiocrest' ),
				'select',
				array(
					'options' => array(
						'us' => __( 'US', 'studiocrest' ),
						'eu' => __( 'EU', 'studiocrest' ),
						'au' => __( 'AU', 'studiocrest' ),
					),
				)
			),
		);
		$logs      = array(
			'enabled'         => $this->scst_mail_field(
				'boolean',
				false,
				__( 'Store email attempt metadata', 'studiocrest' ),
				__( 'Bodies, passwords and attachments are not stored. Acceptance is not confirmed receipt.', 'studiocrest' ),
				'switch'
			),
			'retention_count' => $this->scst_mail_field(
				'integer',
				500,
				__( 'Retained attempts', 'studiocrest' ),
				__( '0 means Unlimited. A finite cap removes the oldest owned records. Large unlimited histories make filtering and exports slower.', 'studiocrest' ),
				'number',
				array(
					'min'  => 0,
					'max'  => 1000000,
					'step' => 1,
				)
			),
		);
		foreach ( array(
			'identity'  => $identity,
			'wrapper'   => $wrapper,
			'transport' => $transport,
			'logs'      => $logs,
		) as $group => $properties ) {
			$advanced = in_array( $group, array( 'transport', 'logs' ), true );
			if ( $advanced ) {
				foreach ( $properties as &$property ) {
					$property['page']       = 'advanced';
					$property['category']   = 'email-delivery';
					$property['permission'] = 'protected';
				}
				unset( $property );
			}
			$definitions[ 'global.mail.' . $group ] = $this->scst_mail_field(
				'object',
				$defaults[ $group ],
				array(
					'identity'  => __( 'Email identity', 'studiocrest' ),
					'wrapper'   => __( 'Email wrapper', 'studiocrest' ),
					'transport' => __( 'Email delivery', 'studiocrest' ),
					'logs'      => __( 'Email attempt history', 'studiocrest' ),
				)[ $group ],
				'',
				'group',
				array(
					'properties' => $properties,
					'page'       => $advanced ? 'advanced' : 'branding',
					'category'   => $advanced ? 'email-delivery' : 'email',
					'permission' => $advanced ? 'protected' : 'manage',
				)
			);
		}
		return $definitions;
	}

	/**
	 * Defines the manager-authored email markup boundary.
	 *
	 * Inline style values also pass WordPress's safe CSS filter.
	 * Incoming message HTML is preserved separately.
	 *
	 * @since 1.0.0
	 * @return array Explicit allowed email elements and attributes.
	 */
	private function scst_email_html() {
		$allowed = array();
		foreach ( array( 'html', 'body', 'div', 'span', 'p', 'h1', 'h2', 'h3', 'h4', 'strong', 'em', 'b', 'i', 'u', 'small', 'br', 'hr', 'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th' ) as $tag ) {
			$allowed[ $tag ] = array(
				'style'  => true,
				'class'  => true,
				'align'  => true,
				'width'  => true,
				'height' => true,
				'role'   => true,
			);
		}
		$allowed['a']                    = array(
			'href'  => true,
			'title' => true,
			'style' => true,
		);
		$allowed['img']                  = array(
			'src'    => true,
			'alt'    => true,
			'width'  => true,
			'height' => true,
			'style'  => true,
		);
		$allowed['td']['colspan']        = true;
		$allowed['td']['rowspan']        = true;
		$allowed['th']['scope']          = true;
		$allowed['table']['cellpadding'] = true;
		$allowed['table']['cellspacing'] = true;
		$allowed['table']['border']      = true;
		return $allowed;
	}

	/**
	 * Ensures message substitution happens in text content only.
	 *
	 * @since 1.0.0
	 * @param string $html Manager-authored template with one message token.
	 * @return bool Whether the token is outside tags, attributes and comments.
	 */
	private function scst_message_token_is_content( $html ) {
		$position = strpos( $html, '{{message}}' );
		$inside   = false;
		$comment  = false;
		$quote    = '';
		for ( $index = 0; $index < $position; ++$index ) {
			$character = $html[ $index ];
			if ( $comment ) {
				if ( '-->' === substr( $html, $index, 3 ) ) {
					$comment = false;
					$index  += 2;
				}
				continue;
			}
			if ( ! $inside ) {
				if ( '<!--' === substr( $html, $index, 4 ) ) {
					$comment = true;
					$index  += 3;
				} elseif ( '<' === $character ) {
					$inside = true;
				}
			} elseif ( '' !== $quote ) {
				if ( $quote === $character ) {
					$quote = '';
				}
			} elseif ( '"' === $character || "'" === $character ) {
				$quote = $character;
			} elseif ( '>' === $character ) {
				$inside = false;
			}
		}
		return ! $inside && ! $comment;
	}

	/**
	 * Validates actual cross-field mail invariants without persistence.
	 *
	 * @since 1.0.0
	 * @param array|WP_Error $candidate Typed candidate from shared schema.
	 * @param string         $section Saved section path.
	 * @param string         $context Shared validation context.
	 * @return array|WP_Error Unchanged valid candidate or explicit rejection.
	 */
	public function scst_validate_fields( $candidate, $section, $context ) {
		unset( $context );
		if ( is_wp_error( $candidate ) || ! is_array( $candidate ) ) {
			return $candidate;
		}
		if ( 'mail' !== $section ) {
			return $candidate;
		}
		$mail = array_replace_recursive( $this->scst_mail_defaults(), $candidate );
		if ( isset( $mail['identity'] ) ) {
			$identity = $mail['identity'];
			foreach ( array( 'from_name', 'from_email', 'reply_to_name', 'reply_to_email' ) as $key ) {
				if ( isset( $identity[ $key ] ) && preg_match( '/[\r\n\x00]/', $identity[ $key ] ) ) {
					return new WP_Error( 'scst_mail_header', __( 'Email identity cannot contain line breaks.', 'studiocrest' ) );
				}
			}
			foreach ( array(
				'from_email'     => 'from_email_enabled',
				'reply_to_email' => 'reply_to_enabled',
			) as $key => $flag ) {
				if ( $identity[ $flag ] && ! is_email( $identity[ $key ] ) ) {
					return new WP_Error( 'scst_mail_address', __( 'Enabled email overrides need valid addresses.', 'studiocrest' ) );
				}
			}
		}
		if ( isset( $mail['transport'] ) ) {
			$transport = $mail['transport'];
			if ( ! in_array( $transport['port'], array( 465, 587, 2525 ), true )
				|| ( 465 === $transport['port'] ) !== ( 'implicit_tls' === $transport['encryption'] ) ) {
				return new WP_Error( 'scst_mail_tls', __( 'Match port 465 to implicit TLS, or 587/2525 to STARTTLS.', 'studiocrest' ) );
			}
		}
		if ( '' !== $mail['wrapper']['primary_color'] && ! preg_match( '/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/i', $mail['wrapper']['primary_color'] ) ) {
			return new WP_Error( 'scst_mail_color', __( 'Use a solid hex wrapper color, or leave it blank for #1047DC.', 'studiocrest' ), array( 'path' => 'global.mail.wrapper.primary_color' ) );
		}
		if ( isset( $mail['wrapper'] ) && 'custom' === $mail['wrapper']['source'] ) {
			$html = $mail['wrapper']['html'];
			preg_match_all( '/{{[^{}]*}}/', $html, $matches );
			$allowed_tags = array( '{{message}}', '{{site_name}}', '{{site_url}}', '{{sender_name}}', '{{sender_email}}', '{{date}}' );
			if ( array_diff( $matches[0], $allowed_tags ) ) {
				return new WP_Error( 'scst_mail_unknown_tag', __( 'Unknown email wrapper tag. Use only {{message}}, {{site_name}}, {{site_url}}, {{sender_name}}, {{sender_email}} and {{date}}.', 'studiocrest' ), array( 'path' => 'global.mail.wrapper.html' ) );
			}
			if ( 1 !== substr_count( $html, '{{message}}' ) || ! $this->scst_message_token_is_content( $html ) || preg_match( '/<script|\son[a-z]+\s*=|javascript:/i', $html ) ) {
				return new WP_Error( 'scst_mail_template', __( 'Use safe email HTML with {{message}} exactly once.', 'studiocrest' ) );
			}
			$candidate['wrapper']['html'] = wp_kses( $html, $this->scst_email_html() );
		}
		return $candidate;
	}
}
