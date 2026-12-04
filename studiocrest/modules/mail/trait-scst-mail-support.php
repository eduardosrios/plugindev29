<?php
/**
 * Authenticated dashboard support without a second message archive.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolves saved recipients and audience again at submission time.
 *
 * @since 1.0.0
 */
trait SCST_Mail_Support {
	/**
	 * Resolves one enabled saved support widget for the actual actor.
	 *
	 * @since 1.0.0
	 * @param string $slug Stable configured widget slug.
	 * @param int    $actor_id Actual authenticated user.
	 * @return array|WP_Error Saved authorized entity or rejection.
	 */
	private function scst_support_widget( $slug, $actor_id ) {
		if ( ! $this->scst_active() || ! $actor_id || get_current_user_id() !== $actor_id || ! current_user_can( 'read' ) ) {
			return new WP_Error( 'scst_support_access', __( 'This support form is unavailable.', 'studiocrest' ) );
		}
		$config = $this->scst_repository->scst_get_config();
		foreach ( $config['entities'] as $entity ) {
			if ( 'dashboard_widget' !== $entity['type'] || $slug !== $entity['slug'] ) {
				continue;
			}
			if ( ! $entity['enabled'] || 'support' !== ( $entity['data']['kind'] ?? '' ) || ! $this->scst_authorization->scst_matches_audience( $entity['audience'], $actor_id ) ) {
				break;
			}
			return $entity;
		}
		return new WP_Error( 'scst_support_access', __( 'This support form is unavailable.', 'studiocrest' ) );
	}

	/**
	 * Provides safe absent-value defaults for a typed support entity.
	 *
	 * @since 1.0.0
	 * @param array $data Saved widget-specific data.
	 * @return array Support field values.
	 */
	private function scst_support_fields( $data ) {
		return array_replace(
			array(
				'kind'                  => 'support',
				'recipient_email'       => '',
				'show_name'             => true,
				'show_email'            => true,
				'show_subject'          => true,
				'require_name'          => false,
				'require_email'         => false,
				'require_subject'       => false,
				'success_text'          => __( 'Your support request was accepted for sending.', 'studiocrest' ),
				'failure_text'          => __( 'Your support request was not accepted. Please try again later.', 'studiocrest' ),
				'autoresponder_enabled' => false,
				'autoresponder_subject' => __( 'We received your support request', 'studiocrest' ),
				'autoresponder_message' => __( 'Your support request was accepted for sending to the site support contact.', 'studiocrest' ),
			),
			$data
		);
	}

	/**
	 * Renders an accessible saved widget form for its permitted actor.
	 *
	 * @since 1.0.0
	 * @param array $widget Saved entity, identified by stable slug.
	 * @return string Escaped form HTML or empty when unavailable.
	 */
	public function scst_render_support( array $widget ): string {
		$slug   = isset( $widget['slug'] ) && is_string( $widget['slug'] ) ? $widget['slug'] : '';
		$entity = $this->scst_support_widget( $slug, get_current_user_id() );
		if ( is_wp_error( $entity ) ) {
			return '';
		}
		$data   = $this->scst_support_fields( $entity['data'] );
		$prefix = 'scst-support-' . $slug;
		$html   = '<div class="scst-support">';
		$key    = 'scst_support_feedback_' . get_current_user_id() . '_' . md5( $slug );
		$result = get_transient( $key );
		$draft  = array(
			'name'    => '',
			'email'   => '',
			'subject' => '',
			'message' => '',
		);
		if ( is_array( $result ) ) {
			delete_transient( $key );
			if ( isset( $result['feedback'] ) && is_string( $result['feedback'] ) ) {
				$html .= '<p role="status">' . esc_html( $result['feedback'] ) . '</p>';
			}
			if ( isset( $result['draft'] ) && is_array( $result['draft'] ) ) {
				$draft = $this->scst_support_draft( $result['draft'], $data );
			}
		}
		$html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$html .= '<input type="hidden" name="action" value="scst_mail_support"><input type="hidden" name="scst_widget" value="' . esc_attr( $slug ) . '">';
		$html .= wp_nonce_field( 'scst_mail_support_' . $slug, '_wpnonce', true, false );
		foreach ( array(
			'name'    => __( 'Name', 'studiocrest' ),
			'email'   => __( 'Email', 'studiocrest' ),
			'subject' => __( 'Subject', 'studiocrest' ),
		) as $field => $label ) {
			if ( ! $data[ 'show_' . $field ] ) {
				continue;
			}
			$required = $data[ 'require_' . $field ];
			$html    .= '<p><label for="' . esc_attr( $prefix . '-' . $field ) . '">' . esc_html( $label );
			if ( $required ) {
				$html .= ' ' . esc_html__( '(required)', 'studiocrest' );
			}
			$html .= '</label><br><input class="widefat" id="' . esc_attr( $prefix . '-' . $field ) . '" name="' . esc_attr( 'scst_' . $field ) . '" type="' . esc_attr( 'email' === $field ? 'email' : 'text' ) . '" maxlength="' . esc_attr( 'email' === $field ? '254' : '200' ) . '"' . ( $required ? ' required' : '' ) . ' value="' . esc_attr( $draft[ $field ] ) . '"></p>';
		}
		$html .= '<p><label for="' . esc_attr( $prefix . '-message' ) . '">' . esc_html__( 'Message (required)', 'studiocrest' ) . '</label><br><textarea class="widefat" id="' . esc_attr( $prefix . '-message' ) . '" name="scst_message" rows="5" maxlength="10000" required>' . esc_textarea( $draft['message'] ) . '</textarea></p>';
		$html .= '<p><button class="button button-primary" type="submit">' . esc_html__( 'Send support request', 'studiocrest' ) . '</button></p></form></div>';
		return $html;
	}

	/**
	 * Validates and sends to the saved recipient through native wp_mail.
	 *
	 * @since 1.0.0
	 * @param array  $submission Already unslashed name/email/subject/message values.
	 * @param string $widget_slug Stable saved support-widget slug.
	 * @param int    $actor_id Actual authenticated user.
	 * @return array|WP_Error Honest primary and independent autoreply results.
	 */
	public function scst_send_support( array $submission, string $widget_slug, int $actor_id ) {
		$entity = $this->scst_support_widget( $widget_slug, $actor_id );
		if ( is_wp_error( $entity ) ) {
			return $entity;
		}
		$data   = $this->scst_support_fields( $entity['data'] );
		$values = array();
		foreach ( array( 'name', 'email', 'subject', 'message' ) as $field ) {
			$value = $submission[ $field ] ?? '';
			if ( ! is_string( $value ) || strlen( $value ) > ( 'message' === $field ? 10000 : ( 'email' === $field ? 254 : 200 ) ) || false !== strpos( $value, "\0" ) ) {
				return new WP_Error( 'scst_support_invalid', __( 'Check the support form fields and try again.', 'studiocrest' ) );
			}
			if ( 'message' !== $field && ! $data[ 'show_' . $field ] ) {
				$value = '';
			}
			if ( 'message' !== $field && preg_match( '/[\r\n]/', $value ) ) {
				return new WP_Error( 'scst_support_invalid', __( 'Support form details cannot contain line breaks.', 'studiocrest' ) );
			}
			$values[ $field ] = 'message' === $field ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			if ( ( 'message' === $field || ( $data[ 'show_' . $field ] && $data[ 'require_' . $field ] ) ) && '' === trim( $values[ $field ] ) ) {
				return new WP_Error( 'scst_support_required', __( 'Complete every required support field.', 'studiocrest' ) );
			}
		}
		if ( '' !== $values['email'] && ! is_email( $values['email'] ) ) {
			return new WP_Error( 'scst_support_email', __( 'Enter a valid reply email address.', 'studiocrest' ) );
		}
		$recipient = '' === $data['recipient_email'] ? get_option( 'admin_email' ) : $data['recipient_email'];
		if ( ! is_email( $recipient ) || preg_match( '/[\r\n\x00]/', $recipient ) ) {
			return new WP_Error( 'scst_support_configuration', __( 'The support contact needs configuration.', 'studiocrest' ) );
		}
		if ( $data['autoresponder_enabled'] && ( preg_match( '/[\r\n\x00]/', $data['autoresponder_subject'] ) || '' === trim( $data['autoresponder_subject'] ) || '' === trim( $data['autoresponder_message'] ) ) ) {
			return new WP_Error( 'scst_support_configuration', __( 'The support acknowledgement needs configuration.', 'studiocrest' ) );
		}
		$guard = 'scst_support_throttle_' . $actor_id;
		if ( get_transient( $guard ) ) {
			return new WP_Error( 'scst_support_throttled', __( 'Please wait 30 seconds before sending another support request.', 'studiocrest' ) );
		}
		set_transient( $guard, 1, 30 );
		$user     = get_userdata( $actor_id );
		$reply_to = '' !== $values['email'] ? $values['email'] : ( $user ? $user->user_email : '' );
		$headers  = array();
		if ( is_email( $reply_to ) && ! preg_match( '/[\r\n\x00]/', $reply_to ) ) {
			$headers[] = 'Reply-To: ' . $this->scst_address( $reply_to, $values['name'] );
		}
		$subject = '' === $values['subject'] ? __( 'Client support request', 'studiocrest' ) : $values['subject'];
		$message = __( 'Support request from an authenticated site user.', 'studiocrest' ) . "\n\n";
		if ( '' !== $values['name'] ) {
			$message .= __( 'Name:', 'studiocrest' ) . ' ' . $values['name'] . "\n";
		}
		if ( '' !== $reply_to ) {
			$message .= __( 'Reply email:', 'studiocrest' ) . ' ' . $reply_to . "\n";
		}
		$message                 .= "\n" . $values['message'];
		$previous_owned_attempt   = $this->scst_owned_attempt;
		$this->scst_owned_attempt = '';
		$previous_context         = $this->scst_context;
		$this->scst_context       = 'support';
		try {
			$accepted   = wp_mail( $recipient, $subject, $message, $headers );
			$attempt_id = $this->scst_owned_attempt;
			$autoreply  = null;
			if ( $accepted && $data['autoresponder_enabled'] && is_email( $reply_to ) ) {
				$this->scst_owned_attempt = '';
				$autoreply                = wp_mail( $reply_to, $data['autoresponder_subject'], $data['autoresponder_message'] );
			}
		} finally {
			$this->scst_context       = $previous_context;
			$this->scst_owned_attempt = $previous_owned_attempt;
		}
		return array(
			'attempt_id'         => $attempt_id,
			'accepted'           => (bool) $accepted,
			'feedback'           => $accepted ? $data['success_text'] : $data['failure_text'],
			'autoreply_accepted' => $autoreply,
		);
	}

	/**
	 * Keeps a bounded sanitized retry draft outside attempt history.
	 *
	 * @since 1.0.0
	 * @param array $submission Failed form values or a previously bounded draft.
	 * @param array $data Authorized widget field visibility.
	 * @return array Safe ephemeral form values, escaped only when rendered.
	 */
	private function scst_support_draft( array $submission, array $data ) {
		$draft = array();
		foreach ( array( 'name', 'email', 'subject', 'message' ) as $field ) {
			$value = isset( $submission[ $field ] ) && is_string( $submission[ $field ] ) ? $submission[ $field ] : '';
			if ( 'message' !== $field && ! $data[ 'show_' . $field ] ) {
				$value = '';
			}
			$limit = 'message' === $field ? 10000 : ( 'email' === $field ? 254 : 200 );
			$value = wp_check_invalid_utf8( substr( $value, 0, $limit ), true );
			if ( strlen( $value ) > $limit ) {
				$value = substr( $value, 0, $limit );
				while ( '' !== $value && 1 !== preg_match( '//u', $value ) ) {
					$value = substr( $value, 0, -1 );
				}
			}
			$draft[ $field ] = 'message' === $field ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		}
		return $draft;
	}

	/**
	 * Returns feedback and only a failed authorized form's short-lived retry draft.
	 *
	 * The existing actor/widget transient lasts five minutes and is deleted on
	 * read. Accepted messages never enter this draft or the metadata attempt log.
	 *
	 * @since 1.0.0
	 * @param mixed  $result Native support result or field rejection.
	 * @param array  $submission Already unslashed submitted form values.
	 * @param string $slug Saved widget identity.
	 * @return array Feedback and optional bounded failure-only draft.
	 */
	private function scst_support_feedback( $result, array $submission, $slug ) {
		$feedback = array( 'feedback' => is_wp_error( $result ) ? $result->get_error_message() : $result['feedback'] );
		if ( is_wp_error( $result ) || empty( $result['accepted'] ) ) {
			$entity = $this->scst_support_widget( $slug, get_current_user_id() );
			if ( ! is_wp_error( $entity ) ) {
				$feedback['draft'] = $this->scst_support_draft( $submission, $this->scst_support_fields( $entity['data'] ) );
			}
		}
		return $feedback;
	}

	/**
	 * Enforces an authenticated widget-specific nonce before sending.
	 *
	 * @since 1.0.0
	 */
	public function scst_action_support() {
		$slug = sanitize_key( $this->scst_mail_post( 'scst_widget' ) );
		if ( ! get_current_user_id() || '' === $slug ) {
			wp_die( esc_html__( 'This support form is unavailable.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'scst_mail_support_' . $slug );
		$submission = array();
		foreach ( array( 'name', 'email', 'subject', 'message' ) as $field ) {
			$submission[ $field ] = $this->scst_mail_post( 'scst_' . $field );
		}
		$result   = $this->scst_send_support( $submission, $slug, get_current_user_id() );
		$feedback = $this->scst_support_feedback( $result, $submission, $slug );
		set_transient( 'scst_support_feedback_' . get_current_user_id() . '_' . md5( $slug ), $feedback, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'index.php' ) );
		exit;
	}
}
