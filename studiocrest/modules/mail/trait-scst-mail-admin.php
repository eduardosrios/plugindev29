<?php
/**
 * Protected mail tools and standalone preview.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Presents explicit send, credential and metadata operations.
 *
 * @since 1.0.0
 */
trait SCST_Mail_Admin {
	/**
	 * Loads the small tag insertion helper on its actual owned editor page.
	 *
	 * @since 1.0.0
	 */
	public function scst_enqueue_wrapper_editor() {
		$screen = get_current_screen();
		if ( ! $screen || 'toplevel_page_studiocrest' !== $screen->id || ! $this->scst_authorization->scst_can_manage( 'manage', get_current_user_id() ) ) {
			return;
		}
		wp_enqueue_script( 'scst-mail', SCST_URL . 'assets/mail.js', array( 'wp-i18n', 'scst-admin-shell' ), SCST_VERSION, true );
		wp_set_script_translations( 'scst-mail', 'studiocrest', SCST_PATH . 'languages' );
	}

	/**
	 * Checks protected management before a sensitive operation.
	 *
	 * @since 1.0.0
	 * @return bool Whether the current actor may manage mail tools.
	 */
	private function scst_can_manage_mail() {
		return $this->scst_authorization->scst_can_manage( 'protected', get_current_user_id() );
	}

	/**
	 * Checks the action-specific nonce and protected management authority.
	 *
	 * @since 1.0.0
	 * @param string $action Exact operation suffix.
	 */
	private function scst_require_mail_action( $action ) {
		if ( ! $this->scst_can_manage_mail() ) {
			wp_die( esc_html__( 'You cannot manage email delivery.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'scst_mail_' . $action );
	}

	/**
	 * Starts one standalone nonce-protected Tools form.
	 *
	 * @since 1.0.0
	 * @param string $action Exact operation suffix.
	 */
	private function scst_mail_form_start( $action ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( 'scst_mail_' . $action ) . '">';
		wp_nonce_field( 'scst_mail_' . $action );
	}

	/**
	 * Reads scalar posted data without modifying credential bytes.
	 *
	 * @since 1.0.0
	 * @param string $key Exact submitted field name.
	 * @return string Unslashed string or empty.
	 */
	private function scst_mail_post( $key ) {
		$value = filter_input( INPUT_POST, $key, FILTER_UNSAFE_RAW );
		if ( null !== $value && ! is_string( $value ) ) {
			wp_die( esc_html__( 'Submit one value for each email form field.', 'studiocrest' ), '', array( 'response' => 400 ) );
		}
		// filter_input reads original SAPI data, before WordPress adds slashes.
		return is_string( $value ) ? $value : '';
	}

	/**
	 * Returns to the fixed Tools destination with a safe outcome code.
	 *
	 * @since 1.0.0
	 * @param string $code Public allowlisted feedback code.
	 */
	private function scst_mail_redirect( $code ) {
		wp_safe_redirect( add_query_arg( 'scst_mail_result', $code, admin_url( 'admin.php?page=studiocrest-tools' ) ) );
		exit;
	}

	/**
	 * Lists the four selected services without adding providers.
	 *
	 * @since 1.0.0
	 * @return array Provider identifier to label.
	 */
	private function scst_provider_labels() {
		return array(
			'brevo'                   => 'Brevo',
			'sendgrid'                => 'SendGrid',
			'mailgun'                 => 'Mailgun',
			'mailchimp_transactional' => 'Mailchimp Transactional',
		);
	}

	/**
	 * Renders real credential, test and status-clearing operations.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_tools() {
		if ( ! $this->scst_can_manage_mail() ) {
			return;
		}
		$settings = $this->scst_settings();
		$provider = $settings['transport']['provider'];
		$labels   = $this->scst_provider_labels();
		$result   = $this->scst_query_value( 'scst_mail_result' );
		$feedback = array(
			'delete_failed'   => __( 'Some selected attempt records could not be deleted. Review the remaining history.', 'studiocrest' ),
			'nothing_deleted' => __( 'No matching owned attempt records were deleted.', 'studiocrest' ),
			'saved'           => __( 'SMTP credentials updated. A send test is still required.', 'studiocrest' ),
			'save_failed'     => __( 'SMTP credentials could not be fully updated. Review setup before testing. No test email was sent.', 'studiocrest' ),
			'accepted'        => __( 'WordPress accepted the test for sending. This does not confirm inbox delivery.', 'studiocrest' ),
			'failed'          => __( 'The test was not accepted. Check the selected provider, SMTP login, key, sender and account setup.', 'studiocrest' ),
			'deleted'         => __( 'Owned selected email attempt records deleted.', 'studiocrest' ),
			'cleared'         => __( 'Test status cleared. Email attempt history was retained.', 'studiocrest' ),
			'invalid'         => __( 'The request was invalid. No email was sent and no credentials were changed.', 'studiocrest' ),
		);
		if ( isset( $feedback[ $result ] ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html( $feedback[ $result ] ) . '</p></div>';
		}
		echo '<section class="scst-mail-tools"><h2>' . esc_html__( 'Email delivery tools', 'studiocrest' ) . '</h2>';
		echo '<p>' . esc_html__( 'Save delivery choices in Advanced → Email delivery. Credentials stay on this installation and are excluded from settings exports, logs and previews.', 'studiocrest' ) . '</p>';
		$this->scst_mail_form_start( 'secrets' );
		echo '<h3>' . esc_html__( 'SMTP credentials', 'studiocrest' ) . '</h3>';
		echo '<p><label for="scst-mail-provider">' . esc_html__( 'Provider', 'studiocrest' ) . '</label> ';
		echo '<select id="scst-mail-provider" name="scst_provider">';
		foreach ( $labels as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $provider, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';
		echo '<p class="description">' . esc_html__( 'Select the provider whose credentials you are changing. This does not change the active delivery provider.', 'studiocrest' ) . '</p>';
		foreach ( array(
			'username' => __( 'SMTP login', 'studiocrest' ),
			'password' => __( 'SMTP key or password', 'studiocrest' ),
		) as $key => $label ) {
			echo '<p><label for="' . esc_attr( 'scst-mail-' . $key ) . '">' . esc_html( $label ) . '</label><br>';
			echo '<input class="regular-text" type="password" autocomplete="new-password" id="' . esc_attr( 'scst-mail-' . $key ) . '" name="' . esc_attr( 'scst_' . $key ) . '" value="" maxlength="4096"></p>';
		}
		echo '<p class="description">' . esc_html__( 'Blank fields preserve existing values. Both fields are write-only. SendGrid uses the fixed login apikey. Brevo needs an SMTP key, Mailgun needs domain SMTP credentials, and Mailchimp Transactional needs its SMTP login and Transactional API key.', 'studiocrest' ) . '</p>';
		echo '<ul>';
		foreach ( $labels as $key => $label ) {
			$username = $this->scst_repository->scst_get_secret( 'mail.' . $key . '.username' );
			$password = $this->scst_repository->scst_get_secret( 'mail.' . $key . '.password' );
			$ready    = ! is_wp_error( $password ) && '' !== $password && ( 'sendgrid' === $key || ( ! is_wp_error( $username ) && '' !== $username ) );
			echo '<li>' . esc_html( $label . ': ' ) . esc_html( $ready ? __( 'Credentials stored', 'studiocrest' ) : __( 'Setup required', 'studiocrest' ) ) . '</li>';
		}
		echo '</ul><p><label><input type="checkbox" name="scst_clear_credentials" value="1"> ' . esc_html__( 'Clear both stored credentials for the selected provider instead of saving', 'studiocrest' ) . '</label></p>';
		submit_button( __( 'Update SMTP credentials', 'studiocrest' ), 'secondary' );
		echo '</form>';
		$this->scst_mail_form_start( 'test' );
		echo '<h3>' . esc_html__( 'Send a test email', 'studiocrest' ) . '</h3>';
		echo '<p>' . esc_html__( 'Sends one real message using saved identity, wrapper and delivery choices. Confirm receipt separately in the recipient mailbox.', 'studiocrest' ) . '</p>';
		echo '<p><label for="scst-mail-recipient">' . esc_html__( 'Test recipient', 'studiocrest' ) . '</label><br><input class="regular-text" id="scst-mail-recipient" name="scst_recipient" type="email" maxlength="254" required></p>';
		submit_button( __( 'Send test email', 'studiocrest' ), 'secondary' );
		echo '</form>';
		$status = get_transient( 'scst_mail_test_' . get_current_user_id() );
		if ( is_array( $status ) ) {
			echo '<p role="status">' . esc_html( 'accepted' === $status['status'] ? __( 'Last test: accepted for sending; inbox delivery is unconfirmed.', 'studiocrest' ) : __( 'Last test: not accepted for sending.', 'studiocrest' ) );
			echo ' ' . esc_html( $status['time'] ) . '</p>';
			$this->scst_mail_form_start( 'status_clear' );
			submit_button( __( 'Clear test status', 'studiocrest' ), 'secondary' );
			echo '</form>';
		}
		echo '</section>';
	}

	/**
	 * Saves only exact allowlisted local credential keys.
	 *
	 * @since 1.0.0
	 */
	public function scst_action_secrets() {
		$this->scst_require_mail_action( 'secrets' );
		$provider = $this->scst_mail_post( 'scst_provider' );
		$labels   = $this->scst_provider_labels();
		if ( ! isset( $labels[ $provider ] ) ) {
			$this->scst_mail_redirect( 'invalid' );
		}
		$clear  = '1' === $this->scst_mail_post( 'scst_clear_credentials' );
		$values = array(
			'username' => $this->scst_mail_post( 'scst_username' ),
			'password' => $this->scst_mail_post( 'scst_password' ),
		);
		foreach ( $values as $value ) {
			if ( strlen( $value ) > 4096 || preg_match( '/[\r\n\x00]/', $value ) ) {
				$this->scst_mail_redirect( 'invalid' );
			}
		}
		foreach ( $values as $key => $value ) {
			if ( $clear || '' !== $value ) {
				$secret_key = 'mail.' . $provider . '.' . $key;
				$result     = $clear ? $this->scst_repository->scst_clear_secret( $secret_key ) : $this->scst_repository->scst_set_secret( $secret_key, $value );
				if ( is_wp_error( $result ) || false === $result ) {
					$this->scst_mail_redirect( 'save_failed' );
				}
			}
		}
		delete_metadata( 'user', 0, 'scst_mail_notice_dismissed', '', true );
		delete_transient( 'scst_mail_test_' . get_current_user_id() );
		$this->scst_mail_redirect( 'saved' );
	}

	/**
	 * Sends exactly one administrator-requested test through core.
	 *
	 * @since 1.0.0
	 */
	public function scst_action_test() {
		$this->scst_require_mail_action( 'test' );
		$recipient = $this->scst_mail_post( 'scst_recipient' );
		if ( ! is_email( $recipient ) || strlen( $recipient ) > 254 || preg_match( '/[\r\n\x00]/', $recipient ) ) {
			$this->scst_mail_redirect( 'invalid' );
		}
		$this->scst_owned_attempt = '';
		$this->scst_context       = 'test';
		try {
			$accepted = wp_mail( $recipient, __( 'StudioCrest email delivery test', 'studiocrest' ), __( 'This is a requested email delivery test. If you received it, confirm receipt with your site administrator.', 'studiocrest' ) );
		} finally {
			$this->scst_context       = 'system';
			$this->scst_owned_attempt = '';
		}
		set_transient(
			'scst_mail_test_' . get_current_user_id(),
			array(
				'status' => $accepted ? 'accepted' : 'failed',
				'time'   => gmdate( 'Y-m-d H:i:s' ) . ' UTC',
			),
			DAY_IN_SECONDS
		);
		$this->scst_mail_redirect( $accepted ? 'accepted' : 'failed' );
	}

	/**
	 * Clears the actor's last test feedback without deleting logs.
	 *
	 * @since 1.0.0
	 */
	public function scst_action_status_clear() {
		$this->scst_require_mail_action( 'status_clear' );
		delete_transient( 'scst_mail_test_' . get_current_user_id() );
		$this->scst_mail_redirect( 'cleared' );
	}

	/**
	 * Exposes a saved-settings-only preview after the Branding form.
	 *
	 * @since 1.0.0
	 * @param string $page Current product page.
	 * @param array  $context Shared render context.
	 */
	public function scst_render_preview_panel( $page, $context ) {
		unset( $context );
		if ( 'branding' !== $page || ! $this->scst_authorization->scst_can_manage( 'manage', get_current_user_id() ) ) {
			return;
		}
		echo '<section class="scst-mail-preview"><h2>' . esc_html__( 'Email wrapper preview', 'studiocrest' ) . '</h2>';
		echo '<p>' . esc_html__( 'Preview uses saved wrapper settings and sample content. Save your changes first. It sends no email.', 'studiocrest' ) . '</p>';
		echo '<p>' . esc_html__( 'Disabled wrapping leaves outgoing messages unchanged; the preview still shows the selected design.', 'studiocrest' ) . '</p>';
		echo '<p>' . esc_html__( 'Available tags: {{message}}, {{site_name}}, {{site_url}}, {{sender_name}}, {{sender_email}}, {{date}}. Custom HTML requires {{message}} exactly once, as content rather than inside a tag or attribute.', 'studiocrest' ) . '</p>';
		echo '<div class="scst-mail-tag-picker"><p><label for="scst-mail-tag">' . esc_html__( 'Wrapper tag', 'studiocrest' ) . '</label> <select id="scst-mail-tag" aria-describedby="scst-mail-tag-help">';
		foreach ( array( '{{message}}', '{{site_name}}', '{{site_url}}', '{{sender_name}}', '{{sender_email}}', '{{date}}' ) as $tag ) {
			echo '<option value="' . esc_attr( $tag ) . '">' . esc_html( $tag ) . '</option>';
		}
		echo '</select> <button type="button" class="button scst-mail-insert-tag" disabled>' . esc_html__( 'Insert tag', 'studiocrest' ) . '</button></p>';
		echo '<p id="scst-mail-tag-help" class="description">' . esc_html__( 'In Global settings, select a position in Custom wrapper, then insert a tag. Save Changes to keep the edited HTML. Without JavaScript, type a listed tag directly.', 'studiocrest' ) . '</p><p class="scst-mail-tag-status" role="status" aria-live="polite"></p></div>';
		$this->scst_mail_form_start( 'preview' );
		submit_button( __( 'Preview saved wrapper', 'studiocrest' ), 'secondary' );
		echo '</form>';
		$this->scst_render_wrapper_reset();
		echo '</section>';
	}

	/**
	 * Presents an explicit global wrapper-only reset outside the settings form.
	 *
	 * @since 1.0.0
	 */
	private function scst_render_wrapper_reset() {
		$result   = $this->scst_query_value( 'scst_wrapper_result' );
		$feedback = array(
			'reset'   => __( 'Saved global email wrapper reset to defaults. Wrapping is off. Other settings and credentials were retained. No email was sent.', 'studiocrest' ),
			'stale'   => __( 'Settings changed in another request. The wrapper was not reset. Reload and review the saved wrapper before trying again.', 'studiocrest' ),
			'invalid' => __( 'Confirm the wrapper-only reset using the current form. No settings were changed.', 'studiocrest' ),
			'failed'  => __( 'The wrapper could not be reset. No settings were changed. Review the current settings before trying again.', 'studiocrest' ),
		);
		if ( isset( $feedback[ $result ] ) ) {
			echo '<p class="notice ' . ( 'reset' === $result ? 'notice-success' : 'notice-error' ) . '" role="' . ( 'reset' === $result ? 'status' : 'alert' ) . '">' . esc_html( $feedback[ $result ] ) . '</p>';
		}
		$config = $this->scst_repository->scst_get_config();
		echo '<h3>' . esc_html__( 'Reset saved global wrapper', 'studiocrest' ) . '</h3><p>' . esc_html__( 'Resets only the saved global wrapper, including its enabled state, source, template, primary color and custom HTML. Sender identity, delivery, history and credentials are retained. Unsaved changes on this page will be discarded.', 'studiocrest' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-scst-confirm="' . esc_attr__( 'Reset only the saved global email wrapper to defaults and turn wrapping off? Sender identity, delivery, history and credentials will be retained. Unsaved changes on this page will be discarded.', 'studiocrest' ) . '">';
		echo '<input type="hidden" name="action" value="scst_mail_wrapper_reset"><input type="hidden" name="scst_revision" value="' . esc_attr( (string) $config['revision'] ) . '">';
		wp_nonce_field( 'scst_mail_wrapper_reset' );
		echo '<p><label><input type="checkbox" name="scst_confirm_wrapper_reset" value="1" required> ' . esc_html__( 'Reset only the saved global email wrapper to defaults', 'studiocrest' ) . '</label></p>';
		submit_button( __( 'Reset saved global wrapper', 'studiocrest' ), 'secondary' );
		echo '</form>';
	}

	/**
	 * Replaces only registered wrapper defaults through the normal settings CAS.
	 *
	 * @since 1.0.0
	 * @param int $revision Exact revision displayed by the reset form.
	 * @return array|WP_Error Committed document or unchanged-state rejection.
	 */
	private function scst_reset_wrapper( $revision ) {
		$definitions = $this->scst_repository->scst_get_field_definitions();
		$defaults    = $definitions['global.mail.wrapper']['default'] ?? null;
		if ( ! is_array( $defaults ) ) {
			return new WP_Error( 'scst_mail_defaults', __( 'The registered email wrapper defaults are unavailable.', 'studiocrest' ) );
		}
		$config                              = $this->scst_repository->scst_get_config();
		$config['global']['mail']['wrapper'] = $defaults;
		return $this->scst_repository->scst_save_settings( $config['global'], $config['redirects'], $revision );
	}

	/**
	 * Handles the one confirmed wrapper-only action with normal edit authority.
	 *
	 * @since 1.0.0
	 */
	public function scst_action_wrapper_reset() {
		if ( ! $this->scst_authorization->scst_can_manage( 'manage', get_current_user_id() ) ) {
			wp_die( esc_html__( 'You cannot reset email settings.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'scst_mail_wrapper_reset' );
		$raw_revision = $this->scst_mail_post( 'scst_revision' );
		$revision     = filter_var( $raw_revision, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0 ) ) );
		$result       = 'invalid';
		if ( 'POST' === filter_input( INPUT_SERVER, 'REQUEST_METHOD', FILTER_UNSAFE_RAW ) && '1' === $this->scst_mail_post( 'scst_confirm_wrapper_reset' ) && preg_match( '/^(?:0|[1-9][0-9]*)$/D', $raw_revision ) && false !== $revision ) {
			$saved  = $this->scst_reset_wrapper( $revision );
			$result = is_wp_error( $saved ) ? ( 'scst_revision_conflict' === $saved->get_error_code() ? 'stale' : 'failed' ) : 'reset';
		}
		wp_safe_redirect( add_query_arg( 'scst_wrapper_result', $result, admin_url( 'admin.php?page=studiocrest' ) ) );
		exit;
	}

	/**
	 * Displays generated HTML only inside a sandboxed preview frame.
	 *
	 * @since 1.0.0
	 */
	public function scst_action_preview() {
		if ( ! $this->scst_authorization->scst_can_manage( 'manage', get_current_user_id() ) ) {
			wp_die( esc_html__( 'You cannot preview email settings.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'scst_mail_preview' );
		$settings = $this->scst_settings();
		$preview  = $this->scst_wrap( '<p>' . esc_html__( 'This sample message shows your saved email wrapper.', 'studiocrest' ) . '</p>', $settings['wrapper'], $settings['identity'] );
		nocache_headers();
		echo '<!doctype html><html><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><title>' . esc_html__( 'Saved email wrapper preview', 'studiocrest' ) . '</title></head><body>';
		echo '<h1>' . esc_html__( 'Saved email wrapper preview', 'studiocrest' ) . '</h1><p>' . esc_html__( 'Sample content only. No message was sent.', 'studiocrest' ) . '</p>';
		echo '<iframe title="' . esc_attr__( 'Email wrapper preview', 'studiocrest' ) . '" sandbox="" referrerpolicy="no-referrer" style="width:100%;height:70vh;border:1px solid #d8dee9" srcdoc="' . esc_attr( $preview ) . '"></iframe>';
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=studiocrest' ) ) . '">' . esc_html__( 'Back to Branding', 'studiocrest' ) . '</a></p></body></html>';
		exit;
	}

	/**
	 * Fingerprints public setup without hashing or exposing secret bytes.
	 *
	 * @since 1.0.0
	 * @return string Current setup identity.
	 */
	private function scst_mail_setup_fingerprint() {
		$settings = $this->scst_settings();
		return hash( 'sha256', wp_json_encode( $settings['transport'] ) . ( is_wp_error( $this->scst_transport_profile() ) ? ':missing' : ':stored' ) );
	}

	/**
	 * Warns protected Dashboard managers about missing/unverified setup.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_notice() {
		$screen   = get_current_screen();
		$settings = $this->scst_settings();
		if ( ! $screen || 'dashboard' !== $screen->base || ! $this->scst_can_manage_mail() || ! $this->scst_active() || ! $settings['transport']['enabled'] ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), 'scst_mail_notice_dismissed', true ) === $this->scst_mail_setup_fingerprint() ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'StudioCrest email delivery needs provider credentials and account setup. Saving credentials or a successful send attempt does not confirm inbox delivery. Review setup and send a test before relying on this provider.', 'studiocrest' ) . '</p>';
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=studiocrest-advanced&tab=email-delivery' ) ) . '">' . esc_html__( 'Email delivery settings', 'studiocrest' ) . '</a> · <a href="' . esc_url( admin_url( 'admin.php?page=studiocrest-tools' ) ) . '">' . esc_html__( 'SMTP credentials and test', 'studiocrest' ) . '</a></p>';
		$this->scst_mail_form_start( 'notice_dismiss' );
		submit_button( __( 'Dismiss this setup warning', 'studiocrest' ), 'secondary small', 'submit', false );
		echo '</form></div>';
	}

	/**
	 * Dismisses only the current actor's current setup warning.
	 *
	 * @since 1.0.0
	 */
	public function scst_action_notice_dismiss() {
		$this->scst_require_mail_action( 'notice_dismiss' );
		update_user_meta( get_current_user_id(), 'scst_mail_notice_dismissed', $this->scst_mail_setup_fingerprint() );
		wp_safe_redirect( admin_url( 'index.php' ) );
		exit;
	}

	/**
	 * Renders metadata filters, sort choices and selected-row deletion.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_logs() {
		if ( ! $this->scst_can_manage_mail() ) {
			return;
		}
		$settings = $this->scst_settings();
		echo '<section class="scst-mail-logs"><h2>' . esc_html__( 'Email attempt history', 'studiocrest' ) . '</h2>';
		echo '<p>' . esc_html__( 'Metadata only: UTC date, sender, recipients, subject and observed attempt status. Bodies, attachments and credentials are never logged. Accepted for sending does not confirm inbox delivery.', 'studiocrest' ) . '</p>';
		echo '<p>' . esc_html( $settings['logs']['enabled'] ? __( 'New attempt logging is enabled.', 'studiocrest' ) : __( 'New attempt logging is disabled. Existing records remain available until deleted.', 'studiocrest' ) ) . '</p>';
		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="studiocrest-tools">';
		foreach ( array(
			'keyword'   => __( 'Subject keyword', 'studiocrest' ),
			'sender'    => __( 'Sender email', 'studiocrest' ),
			'recipient' => __( 'Recipient email', 'studiocrest' ),
			'from'      => __( 'From date (UTC)', 'studiocrest' ),
			'to'        => __( 'To date (UTC)', 'studiocrest' ),
		) as $key => $label ) {
			$type = in_array( $key, array( 'from', 'to' ), true ) ? 'date' : 'text';
			echo '<p><label for="' . esc_attr( 'scst-log-' . $key ) . '">' . esc_html( $label ) . '</label> <input id="' . esc_attr( 'scst-log-' . $key ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( 'scst_' . $key ) . '" value="' . esc_attr( $this->scst_query_value( 'scst_' . $key ) ) . '"></p>';
		}
		echo '<p><label for="scst-log-sort">' . esc_html__( 'Sort by', 'studiocrest' ) . '</label> <select id="scst-log-sort" name="scst_sort">';
		foreach ( array(
			'date'      => __( 'Date', 'studiocrest' ),
			'sender'    => __( 'Sender', 'studiocrest' ),
			'recipient' => __( 'Recipient', 'studiocrest' ),
			'subject'   => __( 'Subject', 'studiocrest' ),
			'status'    => __( 'Status', 'studiocrest' ),
		) as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $this->scst_query_value( 'scst_sort' ), $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> <label for="scst-log-order">' . esc_html__( 'Order', 'studiocrest' ) . '</label> <select name="scst_order" id="scst-log-order"><option value="desc">' . esc_html__( 'Descending', 'studiocrest' ) . '</option><option value="asc"' . selected( $this->scst_query_value( 'scst_order' ), 'asc', false ) . '>' . esc_html__( 'Ascending', 'studiocrest' ) . '</option></select></p>';
		submit_button( __( 'Filter history', 'studiocrest' ), 'secondary' );
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=studiocrest-tools' ) ) . '">' . esc_html__( 'Reset filters', 'studiocrest' ) . '</a></form>';
		$records = $this->scst_log_records();
		$total   = max( 1, (int) ceil( count( $records ) / 20 ) );
		$page    = min( $total, max( 1, (int) $this->scst_query_value( 'scst_log_page' ) ) );
		$visible = array_slice( $records, ( $page - 1 ) * 20, 20 );
		$this->scst_mail_form_start( 'log_delete' );
		echo '<table class="widefat striped"><caption>' . esc_html__( 'Email attempts matching the current filters', 'studiocrest' ) . '</caption><thead><tr><th>' . esc_html__( 'Select', 'studiocrest' ) . '</th>';
		foreach ( array( __( 'Date (UTC)', 'studiocrest' ), __( 'Sender', 'studiocrest' ), __( 'Recipients', 'studiocrest' ), __( 'Subject', 'studiocrest' ), __( 'Status', 'studiocrest' ) ) as $label ) {
			echo '<th scope="col">' . esc_html( $label ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $visible as $record ) {
			$post = $record['post'];
			/* translators: %d: Internal email attempt record identifier. */
			echo '<tr><td><input type="checkbox" name="scst_log_ids[]" value="' . esc_attr( (string) $post->ID ) . '" aria-label="' . esc_attr( sprintf( __( 'Select attempt %d', 'studiocrest' ), $post->ID ) ) . '"></td>';
			foreach ( $record['row'] as $value ) {
				echo '<td>' . esc_html( $value ) . '</td>';
			}
			echo '</tr>';
		}
		if ( ! $visible ) {
			echo '<tr><td colspan="6">' . esc_html__( 'No email attempts match these filters.', 'studiocrest' ) . '</td></tr>';
		}
		echo '</tbody></table><p><label><input type="checkbox" name="scst_confirm_delete" value="1"> ' . esc_html__( 'Permanently delete the selected attempt records', 'studiocrest' ) . '</label></p>';
		submit_button( __( 'Delete selected records', 'studiocrest' ), 'delete' );
		echo '</form>';
		$pagination = paginate_links(
			array(
				'base'    => add_query_arg( 'scst_log_page', '%#%' ),
				'format'  => '',
				'current' => $page,
				'total'   => $total,
			)
		);
		if ( $pagination ) {
			echo '<nav aria-label="' . esc_attr__( 'Email history pages', 'studiocrest' ) . '">' . wp_kses_post( $pagination ) . '</nav>';
		}
		$this->scst_mail_form_start( 'log_export' );
		foreach ( array( 'keyword', 'sender', 'recipient', 'from', 'to', 'sort', 'order' ) as $key ) {
			echo '<input type="hidden" name="' . esc_attr( 'scst_' . $key ) . '" value="' . esc_attr( $this->scst_query_value( 'scst_' . $key ) ) . '">';
		}
		submit_button( __( 'Export matching records as CSV', 'studiocrest' ), 'secondary' );
		echo '</form></section>';
	}

	/**
	 * Deletes only explicitly selected owned records after confirmation.
	 *
	 * @since 1.0.0
	 */
	public function scst_action_log_delete() {
		$this->scst_require_mail_action( 'log_delete' );
		if ( '1' !== $this->scst_mail_post( 'scst_confirm_delete' ) ) {
			$this->scst_mail_redirect( 'invalid' );
		}
		$ids = filter_input( INPUT_POST, 'scst_log_ids', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );
		if ( ! is_array( $ids ) || count( $ids ) > 20 ) {
			$this->scst_mail_redirect( 'invalid' );
		}
		$deleted = 0;
		$failed  = false;
		foreach ( $ids as $id ) {
			if ( is_string( $id ) && ctype_digit( $id ) && (int) $id > 0 ) {
				$id = absint( $id );
				if ( 'scst_mail_log' === get_post_type( $id ) ) {
					if ( wp_delete_post( $id, true ) ) {
						++$deleted;
					} else {
						$failed = true;
					}
				}
			}
		}
		$this->scst_mail_redirect( $failed ? 'delete_failed' : ( $deleted ? 'deleted' : 'nothing_deleted' ) );
	}

	/**
	 * Streams filtered metadata through WordPress's CSV writer.
	 *
	 * @since 1.0.0
	 */
	public function scst_action_log_export() {
		$this->scst_require_mail_action( 'log_export' );
		$this->scst_export_filters = array();
		foreach ( array( 'keyword', 'sender', 'recipient', 'from', 'to', 'sort', 'order' ) as $key ) {
			$this->scst_export_filters[ 'scst_' . $key ] = sanitize_text_field( $this->scst_mail_post( 'scst_' . $key ) );
		}
		$records = $this->scst_log_records();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="studiocrest-email-attempts.csv"' );
		$stream = fopen( 'php://output', 'w' );
		if ( false === $stream ) {
			wp_die( esc_html__( 'The CSV stream is unavailable.', 'studiocrest' ) );
		}
		$headings = array( __( 'Date (UTC)', 'studiocrest' ), __( 'Sender', 'studiocrest' ), __( 'Recipients', 'studiocrest' ), __( 'Subject', 'studiocrest' ), __( 'Status', 'studiocrest' ) );
		$written  = false;
		$closed   = false;
		try {
			$written = false !== fputcsv( $stream, $headings, ',', '"', '' );
			if ( $written ) {
				foreach ( $records as $record ) {
					if ( false === fputcsv( $stream, array_map( array( $this, 'scst_csv_value' ), $record['row'] ), ',', '"', '' ) ) {
						$written = false;
						break;
					}
				}
			}
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the fixed php://output response stream; WP_Filesystem has no stream equivalent.
			$closed = fclose( $stream );
		}
		if ( ! $written || ! $closed ) {
			status_header( 500 );
		}
		exit;
	}
}
