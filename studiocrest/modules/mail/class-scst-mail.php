<?php
/**
 * Native message branding and delivery integration.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/trait-scst-mail-fields.php';
require_once __DIR__ . '/trait-scst-mail-logs.php';
require_once __DIR__ . '/trait-scst-mail-admin.php';
require_once __DIR__ . '/trait-scst-mail-support.php';

/**
 * Keeps optional mail behavior within WordPress's normal delivery path.
 *
 * @since 1.0.0
 */
class SCST_Mail {
	use SCST_Mail_Fields;
	use SCST_Mail_Logs;
	use SCST_Mail_Admin;
	use SCST_Mail_Support;

	/**
	 * Shared configuration repository.
	 *
	 * @var SCST_Repository
	 */
	private $scst_repository;

	/**
	 * Shared effective-setting resolver.
	 *
	 * @var SCST_Resolver
	 */
	private $scst_resolver;

	/**
	 * Shared management authority.
	 *
	 * @var SCST_Authorization
	 */
	private $scst_authorization;

	/**
	 * Request-local nested mail contexts; bodies never enter persistence.
	 *
	 * @var array
	 */
	private $scst_attempts = array();

	/**
	 * Context label for the next explicitly owned send.
	 *
	 * @var string
	 */
	private $scst_context = 'system';

	/**
	 * Last explicitly owned attempt identifier.
	 *
	 * @var string
	 */
	private $scst_last_attempt = '';

	/**
	 * First attempt ID for an explicitly owned send, before nested hooks.
	 *
	 * @var string
	 */
	private $scst_owned_attempt = '';

	/**
	 * Explicit POST export filters; ordinary list filters remain GET-only.
	 *
	 * @var array|null
	 */
	private $scst_export_filters = null;

	/**
	 * Visible metadata column selected for native in-memory sorting.
	 *
	 * @var int
	 */
	private $scst_log_sort_column = 0;

	/**
	 * Comparison direction: ascending 1 or descending -1.
	 *
	 * @var int
	 */
	private $scst_log_sort_direction = -1;

	/**
	 * Connects the three shared services.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository    $repository Configuration repository.
	 * @param SCST_Resolver      $resolver Effective-setting resolver.
	 * @param SCST_Authorization $authorization Protected authority.
	 */
	public function __construct( SCST_Repository $repository, SCST_Resolver $resolver, SCST_Authorization $authorization ) {
		$this->scst_repository    = $repository;
		$this->scst_resolver      = $resolver;
		$this->scst_authorization = $authorization;
	}

	/**
	 * Registers settings, result observation and protected customer actions.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_hooks() {
		add_filter( 'scst_field_definitions', array( $this, 'scst_register_fields' ) );
		add_filter( 'scst_validate_section', array( $this, 'scst_validate_fields' ), 10, 3 );
		add_filter( 'wp_mail', array( $this, 'scst_prepare_mail' ), PHP_INT_MAX - 10 );
		add_filter( 'pre_wp_mail', array( $this, 'scst_preempt_mail' ), PHP_INT_MAX, 2 );
		add_filter( 'wp_mail_from', array( $this, 'scst_sender_email' ) );
		add_filter( 'wp_mail_from_name', array( $this, 'scst_sender_name' ) );
		add_action( 'phpmailer_init', array( $this, 'scst_prepare_transport' ), PHP_INT_MAX - 10 );
		add_action( 'wp_mail_succeeded', array( $this, 'scst_mail_succeeded' ) );
		add_action( 'wp_mail_failed', array( $this, 'scst_mail_failed' ) );
		add_action( 'init', array( $this, 'scst_register_log_type' ) );
		add_action( 'admin_notices', array( $this, 'scst_render_notice' ) );
		add_action( 'scst_render_mail_tools', array( $this, 'scst_render_tools' ) );
		add_action( 'scst_render_mail_logs', array( $this, 'scst_render_logs' ) );
		add_action( 'scst_admin_page_after', array( $this, 'scst_render_preview_panel' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'scst_enqueue_wrapper_editor' ) );
		foreach ( array( 'test', 'preview', 'wrapper_reset', 'secrets', 'log_delete', 'log_export', 'notice_dismiss', 'status_clear' ) as $action ) {
			add_action( 'admin_post_scst_mail_' . $action, array( $this, 'scst_action_' . $action ) );
		}
		add_action( 'admin_post_scst_mail_support', array( $this, 'scst_action_support' ) );
		add_filter( 'scst_workspace_support_widget_html', array( $this, 'scst_workspace_support' ), 10, 2 );
	}

	/**
	 * Renders the selected support widget through the existing mail service.
	 *
	 * @since 1.0.0
	 * @param string $html Earlier support markup.
	 * @param array  $widget Validated selected widget.
	 * @return string Native support form markup.
	 */
	public function scst_workspace_support( $html, array $widget ) {
		return $this->scst_render_support( $widget );
	}

	/**
	 * Reads registered mail defaults and persisted global choices.
	 *
	 * @since 1.0.0
	 * @return array Validated mail groups.
	 */
	private function scst_settings() {
		$config   = $this->scst_repository->scst_get_config();
		$settings = $this->scst_mail_defaults();
		if ( isset( $config['global']['mail'] ) && is_array( $config['global']['mail'] ) ) {
			$settings = array_replace_recursive( $settings, $config['global']['mail'] );
		}
		return $settings;
	}

	/**
	 * Checks the global module switch without creating an inheritance layer.
	 *
	 * @since 1.0.0
	 * @return bool Whether mail features are enabled.
	 */
	private function scst_active() {
		$config = $this->scst_repository->scst_get_config();
		if ( isset( $config['modules']['mail'] ) ) {
			$module = $config['modules']['mail'];
			if ( is_bool( $module ) ) {
				return $module;
			}
			if ( is_array( $module ) && isset( $module['enabled'] ) ) {
				return true === $module['enabled'];
			}
		}
		return true;
	}

	/**
	 * Preserves the whole core payload while preparing one message.
	 *
	 * @since 1.0.0
	 * @param array $arguments Actual wp_mail arguments, including embeds.
	 * @return array Original argument keys with explicitly selected changes.
	 */
	public function scst_prepare_mail( $arguments ) {
		if ( ! $this->scst_active() ) {
			return $arguments;
		}
		$settings                = $this->scst_settings();
		$id                      = wp_generate_uuid4();
		$context                 = array(
			'id'      => $id,
			'log_id'  => $this->scst_create_log( $arguments, $id ),
			'plain'   => null,
			'restore' => array(),
			'mailer'  => null,
			'wrapped' => false,
			'smtp'    => false,
		);
		$this->scst_last_attempt = $id;
		if ( 'system' !== $this->scst_context && '' === $this->scst_owned_attempt ) {
			$this->scst_owned_attempt = $id;
		}
		$headers         = $this->scst_header_lines( $arguments['headers'] ?? '' );
		$identity        = $settings['identity'];
		$headers_changed = false;
		if ( $identity['reply_to_enabled'] ) {
			$headers         = $this->scst_without_header( $headers, 'reply-to' );
			$headers[]       = 'Reply-To: ' . $this->scst_address( $identity['reply_to_email'], $identity['reply_to_name'] );
			$headers_changed = true;
		}
		if ( $headers_changed ) {
			$arguments['headers'] = $headers;
		}
		$this->scst_attempts[] = $context;
		return $arguments;
	}

	/**
	 * Converts core's accepted header representations without dropping lines.
	 *
	 * @since 1.0.0
	 * @param string|array $headers Caller-provided headers.
	 * @return array Individual header lines.
	 */
	private function scst_header_lines( $headers ) {
		return is_array( $headers ) ? $headers : explode( "\n", str_replace( "\r\n", "\n", $headers ) );
	}

	/**
	 * Removes one explicitly replaced header.
	 *
	 * @since 1.0.0
	 * @param array  $headers Header lines.
	 * @param string $name Lowercase header name.
	 * @return array Remaining header lines.
	 */
	private function scst_without_header( $headers, $name ) {
		$result = array();
		foreach ( $headers as $header ) {
			if ( 0 !== stripos( $header, $name . ':' ) ) {
				$result[] = $header;
			}
		}
		return $result;
	}

	/**
	 * Builds an address from validated header-safe values.
	 *
	 * @since 1.0.0
	 * @param string $email Valid email.
	 * @param string $name Optional. Display name. Default empty.
	 * @return string Formatted mailbox.
	 */
	private function scst_address( $email, $name = '' ) {
		return '' === $name ? $email : '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $name ) . '" <' . $email . '>';
	}

	/**
	 * Applies the independent sender-address choice.
	 *
	 * @since 1.0.0
	 * @param string $original Current sender email.
	 * @return string Selected or unchanged sender.
	 */
	public function scst_sender_email( $original ) {
		$settings = $this->scst_settings();
		return $this->scst_active() && $settings['identity']['from_email_enabled'] ? $settings['identity']['from_email'] : $original;
	}

	/**
	 * Applies the independent sender-name choice.
	 *
	 * @since 1.0.0
	 * @param string $original Current sender name.
	 * @return string Selected or unchanged name.
	 */
	public function scst_sender_name( $original ) {
		$settings = $this->scst_settings();
		return $this->scst_active() && $settings['identity']['from_name_enabled'] ? $settings['identity']['from_name'] : $original;
	}

	/**
	 * Produces a safe wrapper around the unchanged HTML message payload.
	 *
	 * @since 1.0.0
	 * @param string $message Original or escaped plain message.
	 * @param array  $wrapper Validated wrapper settings.
	 * @param array  $identity Validated sender settings.
	 * @return string Branded HTML message.
	 */
	private function scst_wrap( $message, $wrapper, $identity ) {
		$template = wp_kses( $wrapper['html'], $this->scst_email_html() );
		if ( 'custom' !== $wrapper['source'] ) {
			$template = '<!doctype html><html><body><table role="presentation" width="100%"><tr><td>'
				. '<h1>{{site_name}}</h1><div>{{message}}</div><p>{{site_url}}</p></td></tr></table></body></html>';
			if ( 'styled' === $wrapper['preset'] ) {
				$colors   = $this->scst_wrapper_colors( $wrapper['primary_color'] ?? '' );
				$template = '<!doctype html><html><body style="margin:0;background:#f3f5f9;color:#18212f;">'
					. '<table role="presentation" width="100%"><tr><td style="padding:24px;">'
					. '<table role="presentation" width="100%" style="max-width:640px;margin:auto;background:#ffffff;">'
					. '<tr><td style="padding:24px;background:' . esc_attr( $colors['background'] ) . ';color:' . esc_attr( $colors['text'] ) . ';"><h1>{{site_name}}</h1></td></tr>'
					. '<tr><td style="padding:24px;">{{message}}</td></tr>'
					. '<tr><td style="padding:24px;">{{site_url}} · {{date}}</td></tr></table></td></tr></table></body></html>';
			}
		}
		$tokens = array(
			'{{message}}'      => $message,
			'{{site_name}}'    => esc_html( get_bloginfo( 'name' ) ),
			'{{site_url}}'     => esc_url( home_url( '/' ) ),
			'{{sender_name}}'  => esc_html( $identity['from_name_enabled'] ? $identity['from_name'] : 'WordPress' ),
			'{{sender_email}}' => esc_html( $identity['from_email_enabled'] ? $identity['from_email'] : get_option( 'admin_email' ) ),
			'{{date}}'         => esc_html( wp_date( get_option( 'date_format' ) ) ),
		);
		unset( $tokens['{{message}}'] );
		$parts = explode( '{{message}}', $template );
		foreach ( $parts as &$part ) {
			$part    = strtr( $part, $tokens );
			$encoded = preg_replace_callback( '/[^\x00-\x7f]/u', array( $this, 'scst_wrapper_character' ), $part );
			if ( null !== $encoded ) {
				$part = $encoded;
			}
		}
		unset( $part );
		return implode( $message, $parts );
	}

	/**
	 * Resolves a solid header color and its more readable black/white text.
	 *
	 * @since 1.0.0
	 * @param string $color Validated hex color or an intentional blank fallback.
	 * @return array Strict background and foreground hex values.
	 */
	private function scst_wrapper_colors( $color ) {
		$color = is_string( $color ) && preg_match( '/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/i', $color ) ? strtolower( $color ) : '#1047dc';
		if ( 4 === strlen( $color ) ) {
			$color = '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3];
		}
		$luminance = 0.0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $index => $weight ) {
			$channel    = hexdec( substr( $color, 1 + 2 * $index, 2 ) ) / 255;
			$linear     = 0.04045 >= $channel ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
			$luminance += $weight * $linear;
		}
		return array(
			'background' => $color,
			'text'       => ( $luminance + 0.05 ) / 0.05 >= 1.05 / ( $luminance + 0.05 ) ? '#000000' : '#ffffff',
		);
	}

	/**
	 * Encodes wrapper characters independently of the caller's body charset.
	 *
	 * HTML numeric references preserve manager/site Unicode while the
	 * original message bytes and PHPMailer charset remain untouched.
	 *
	 * @since 1.0.0
	 * @param array $character_match One valid non-ASCII UTF-8 character.
	 * @return string ASCII HTML numeric reference.
	 */
	private function scst_wrapper_character( $character_match ) {
		$bytes     = array_values( unpack( 'C*', $character_match[0] ) );
		$length    = count( $bytes );
		$lead      = array_shift( $bytes );
		$codepoint = $lead & ( 0x7f >> $length );
		foreach ( $bytes as $byte ) {
			$codepoint = ( $codepoint << 6 ) | ( $byte & 0x3f );
		}
		return '&#' . $codepoint . ';';
	}

	/**
	 * Blocks only the explicitly selected unconfigured transport.
	 *
	 * @since 1.0.0
	 * @param null|bool $preempt Existing transport preemption.
	 * @param array     $arguments Current core arguments.
	 * @return null|bool Existing result, false for configuration absence, or null.
	 */
	public function scst_preempt_mail( $preempt, $arguments ) {
		unset( $arguments );
		if ( ! $this->scst_active() || ! $this->scst_attempts ) {
			return $preempt;
		}
		if ( null !== $preempt ) {
			$this->scst_finish_attempt( 'externally_handled', '' );
			return $preempt;
		}
		$settings = $this->scst_settings();
		if ( $settings['transport']['enabled'] && is_wp_error( $this->scst_transport_profile() ) ) {
			$this->scst_finish_attempt( 'configuration_required', 'configuration_required' );
			return false;
		}
		return null;
	}

	/**
	 * Resolves a real approved endpoint and local write-only credentials.
	 *
	 * @since 1.0.0
	 * @return array|WP_Error SMTP contract or missing-configuration result.
	 */
	private function scst_transport_profile() {
		$settings  = $this->scst_settings();
		$transport = $settings['transport'];
		$hosts     = array(
			'brevo'                   => 'smtp-relay.brevo.com',
			'sendgrid'                => 'smtp.sendgrid.net',
			'mailchimp_transactional' => 'smtp.mandrillapp.com',
			'mailgun'                 => 'smtp.mailgun.org',
		);
		$provider  = $transport['provider'];
		if ( ! isset( $hosts[ $provider ] ) ) {
			return new WP_Error( 'scst_mail_configuration', __( 'Choose an approved email provider.', 'studiocrest' ) );
		}
		$username = $this->scst_repository->scst_get_secret( 'mail.' . $provider . '.username' );
		$password = $this->scst_repository->scst_get_secret( 'mail.' . $provider . '.password' );
		if ( 'sendgrid' === $provider ) {
			$username = 'apikey';
		}
		if ( is_wp_error( $username ) || is_wp_error( $password ) || '' === $username || '' === $password ) {
			return new WP_Error( 'scst_mail_configuration', __( 'Configure the provider SMTP login and key before sending.', 'studiocrest' ) );
		}
		$host = $hosts[ $provider ];
		if ( 'mailgun' === $provider && 'us' !== $transport['region'] ) {
			$host = 'smtp.' . $transport['region'] . '.mailgun.org';
		}
		return array(
			'host'     => $host,
			'port'     => $transport['port'],
			'secure'   => 'implicit_tls' === $transport['encryption'] ? 'ssl' : 'tls',
			'username' => $username,
			'password' => $password,
			'provider' => $provider,
		);
	}

	/**
	 * Applies request-scoped SMTP and alternative-body state.
	 *
	 * @since 1.0.0
	 * @param PHPMailer\PHPMailer\PHPMailer $mailer Core's current mailer.
	 */
	public function scst_prepare_transport( $mailer ) {
		if ( ! $this->scst_active() || ! $this->scst_attempts ) {
			return;
		}
		$index                     = count( $this->scst_attempts ) - 1;
		$context                   = &$this->scst_attempts[ $index ];
		$settings                  = $this->scst_settings();
		$changes                   = array();
		$type                      = strtolower( $mailer->ContentType );
		$context['wrapper_status'] = '';
		$wrapper_supported         = in_array( $type, array( 'text/plain', 'text/html' ), true );
		$charset_supported         = in_array( strtolower( trim( $mailer->CharSet ) ), array( 'utf-8', 'utf8' ), true ) && 1 === preg_match( '//u', $mailer->Body );
		if ( $settings['wrapper']['enabled'] && ! $wrapper_supported ) {
			$context['wrapper_status'] = 'skipped_mime';
		} elseif ( $settings['wrapper']['enabled'] && ! $charset_supported ) {
			$context['wrapper_status'] = 'skipped_charset';
		}
		if ( $settings['wrapper']['enabled'] && $wrapper_supported && $charset_supported ) {
			$body                           = $mailer->Body;
			$identity                       = $settings['identity'];
			$identity['from_name_enabled']  = true;
			$identity['from_email_enabled'] = true;
			$identity['from_name']          = $mailer->FromName;
			$identity['from_email']         = $mailer->From;
			$changes['Body']                = $this->scst_wrap( 'text/plain' === $type ? nl2br( htmlspecialchars( $body, ENT_QUOTES | ENT_HTML401, 'UTF-8', true ) ) : $body, $settings['wrapper'], $identity );
			$changes['ContentType']         = 'text/html';
			if ( 'text/plain' === $type ) {
				$changes['AltBody'] = $body;
			}
			$context['wrapped'] = true;
		}
		if ( $context['log_id'] ) {
			$actual_recipients = array_merge( $mailer->getToAddresses(), $mailer->getCcAddresses(), $mailer->getBccAddresses() );
			delete_post_meta( $context['log_id'], 'scst_recipient' );
			$first_recipient = '';
			foreach ( $actual_recipients as $recipient ) {
				if ( '' === $first_recipient ) {
					$first_recipient = $recipient[0];
				}
				add_post_meta( $context['log_id'], 'scst_recipient', $recipient[0] );
			}
			update_post_meta( $context['log_id'], 'scst_recipient_sort', $first_recipient );
			update_post_meta( $context['log_id'], 'scst_sender', $mailer->From );
			update_post_meta( $context['log_id'], 'scst_sender_name', $mailer->FromName );
			update_post_meta( $context['log_id'], 'scst_wrapper_status', $context['wrapper_status'] );
		}
		if ( $settings['transport']['enabled'] ) {
			$profile = $this->scst_transport_profile();
			if ( is_wp_error( $profile ) ) {
				return;
			}
			$mailer->smtpClose();
			$context['smtp'] = true;
			$changes         = array_merge(
				$changes,
				array(
					'Mailer'        => 'smtp',
					'Host'          => $profile['host'],
					'Port'          => $profile['port'],
					'SMTPAuth'      => true,
					'Username'      => $profile['username'],
					'Password'      => $profile['password'],
					'SMTPSecure'    => $profile['secure'],
					'SMTPAutoTLS'   => true,
					'SMTPDebug'     => 0,
					'SMTPKeepAlive' => false,
					'SMTPOptions'   => array_replace_recursive(
						$mailer->SMTPOptions,
						array(
							'ssl' => array(
								'verify_peer'       => true,
								'verify_peer_name'  => true,
								'allow_self_signed' => false,
							),
						)
					),
					'Timeout'       => 15,
				)
			);
		}
		$context['mailer'] = $mailer;
		foreach ( $changes as $property => $value ) {
			$context['restore'][ $property ] = $mailer->$property;
			$mailer->$property               = $value;
		}
	}

	/**
	 * Observes acceptance without claiming inbox receipt.
	 *
	 * @since 1.0.0
	 * @param array $mail_data Core's accepted message arguments.
	 */
	public function scst_mail_succeeded( $mail_data ) {
		unset( $mail_data );
		$this->scst_finish_attempt( 'accepted', '' );
	}

	/**
	 * Observes a failed attempt without persisting its raw diagnostic.
	 *
	 * @since 1.0.0
	 * @param WP_Error $error Core's result, potentially containing private data.
	 */
	public function scst_mail_failed( $error ) {
		unset( $error );
		$this->scst_finish_attempt( 'failed', 'send_failed' );
	}

	/**
	 * Completes the innermost send and restores properties we temporarily own.
	 *
	 * @since 1.0.0
	 * @param string $status Registered attempt status.
	 * @param string $code Safe public error category.
	 */
	private function scst_finish_attempt( $status, $code ) {
		if ( ! $this->scst_attempts ) {
			return;
		}
		$context                 = array_pop( $this->scst_attempts );
		$this->scst_last_attempt = $context['id'];
		if ( is_object( $context['mailer'] ) ) {
			if ( $context['smtp'] ) {
				$context['mailer']->smtpClose();
			}
			foreach ( $context['restore'] as $property => $value ) {
				$context['mailer']->$property = $value;
			}
		}
		if ( $context['log_id'] ) {
			update_post_meta( $context['log_id'], 'scst_status', $status );
			update_post_meta( $context['log_id'], 'scst_error', $code );
		}
	}
}
