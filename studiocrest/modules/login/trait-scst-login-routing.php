<?php
/**
 * Core login path dispatch and deterministic safe redirects.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;
/**
 * Adapts URLs while retaining the native authentication machinery.
 *
 * @since 1.0.0
 */
trait SCST_Login_Routing {
	/**
	 * Tests a new custom path against local content and reserved routes.
	 *
	 * @since 1.0.0
	 * @param string $slug Candidate single path segment.
	 * @return bool Whether the path is safe and unused.
	 */
	private function scst_slug_available( $slug ) {
		if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug ) || strlen( $slug ) > 80 ) {
			return false;
		}
		$reserved = array( 'wp-admin', 'wp-login', 'wp-login-php', 'wp-json', 'wp-content', 'wp-includes', 'feed', 'comments', 'author', 'search', 'robots', 'sitemap', 'index', 'xmlrpc', 'register', 'login', 'logout', 'favicon', 'trackback', 'embed' );
		if ( in_array( $slug, $reserved, true ) || file_exists( ABSPATH . $slug ) || get_page_by_path( $slug, OBJECT, get_post_types() ) ) {
			return false;
		}
		foreach ( array_merge( array_values( get_post_types( array(), 'objects' ) ), array_values( get_taxonomies( array(), 'objects' ) ) ) as $object ) {
			if ( is_array( $object->rewrite ) && isset( $object->rewrite['slug'] ) && trim( $object->rewrite['slug'], '/' ) === $slug ) {
				return false;
			}
		}
		global $wp_rewrite;
		if ( $wp_rewrite instanceof WP_Rewrite ) {
			foreach ( $wp_rewrite->endpoints as $endpoint ) {
				if ( isset( $endpoint[1] ) && $slug === $endpoint[1] ) {
					return false;
				}
			}
		}
		return true;
	}
	/**
	 * Dispatches an exact custom entry through WordPress's original login file.
	 *
	 * @since 1.0.0
	 */
	public function scst_dispatch_route() {
		$settings = $this->scst_settings();
		if ( ! isset( $settings['routing']['enabled'] ) || true !== $settings['routing']['enabled'] || ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$path              = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		$routing           = $settings['routing'];
		$login_path        = wp_parse_url( home_url( '/' . $routing['login_slug'] . '/' ), PHP_URL_PATH );
		$registration_path = isset( $routing['registration_slug'] ) && '' !== $routing['registration_slug'] && get_option( 'users_can_register' ) ? wp_parse_url( home_url( '/' . $routing['registration_slug'] . '/' ), PHP_URL_PATH ) : '';
		if ( ! is_string( $path ) || ( untrailingslashit( $path ) !== untrailingslashit( $login_path ) && ( '' === $registration_path || untrailingslashit( $path ) !== untrailingslashit( $registration_path ) ) ) ) {
			return;
		}
		$action_get  = filter_input( INPUT_GET, 'action', FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR );
		$action_post = filter_input( INPUT_POST, 'action', FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR );
		if ( false === $action_get || false === $action_post ) {
			wp_die( esc_html__( 'Invalid login action.', 'studiocrest' ), '', array( 'response' => 400 ) );
		}
		if ( '' !== $registration_path && untrailingslashit( $path ) === untrailingslashit( $registration_path ) && null === $action_get && null === $action_post ) {
			$_GET['action']     = 'register';
			$_REQUEST['action'] = 'register';
		}
		$this->scst_dispatched = true;
		nocache_headers();
		require ABSPATH . 'wp-login.php';
		exit;
	}
	/**
	 * Distinguishes native authentication flags from ordinary admin entry.
	 *
	 * @since 1.0.0
	 * @return array Current special-request and ordinary-admin-entry flags.
	 */
	private function scst_login_request_context() {
		$parts = array();
		$args  = array();
		if ( isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ) {
			$parsed = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
			$parts  = is_array( $parsed ) ? $parsed : array();
		}
		if ( isset( $parts['query'] ) && is_string( $parts['query'] ) ) {
			parse_str( $parts['query'], $args );
		}
		$special = false;
		foreach ( array( 'reauth', 'interim-login' ) as $flag ) {
			$post  = filter_input( INPUT_POST, $flag, FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR );
			$value = null === $post ? ( isset( $args[ $flag ] ) ? $args[ $flag ] : null ) : $post;
			if ( is_string( $value ) && ( 'interim-login' === $flag || ( '' !== $value && '0' !== $value ) ) ) {
				$special = true;
			}
		}
		$admin_path  = wp_parse_url( admin_url(), PHP_URL_PATH );
		$admin_entry = is_admin() && isset( $_SERVER['REQUEST_METHOD'], $parts['path'] ) && 'GET' === $_SERVER['REQUEST_METHOD'] && is_string( $parts['path'] ) && is_string( $admin_path ) && 0 === strpos( trailingslashit( $parts['path'] ), $admin_path ) && ! $special && ! isset( $args['action'] );
		return array(
			'special'     => $special,
			'has_action'  => isset( $args['action'] ),
			'admin_entry' => $admin_entry,
		);
	}
	/**
	 * Prevents alternate direct entry while the custom route is enabled.
	 *
	 * @since 1.0.0
	 */
	public function scst_guard_original_route() {
		global $action;
		$settings = $this->scst_settings();
		$context  = $this->scst_login_request_context();
		if ( ! $this->scst_dispatched && isset( $settings['routing']['enabled'] ) && true === $settings['routing']['enabled'] && ! $context['special'] && ! ( is_string( $action ) && 'login' !== $action ) ) {
			nocache_headers();
			wp_die( esc_html__( 'This page is unavailable.', 'studiocrest' ), esc_html__( 'Page not found', 'studiocrest' ), array( 'response' => 404 ) );
		}
	}
	/**
	 * Rewrites only the exact local core login endpoint, retaining its query.
	 *
	 * @since 1.0.0
	 * @param string $url Generated URL.
	 * @param bool   $registration Optional registration route preference. Default false.
	 * @return string Original URL or custom entry URL.
	 */
	private function scst_rewrite_login_url( $url, $registration = false ) {
		$settings = $this->scst_settings();
		if ( ! isset( $settings['routing']['enabled'] ) || true !== $settings['routing']['enabled'] ) {
			return $url;
		}
		$parts     = wp_parse_url( $url );
		$site      = wp_parse_url( site_url( '/' ) );
		$core_path = trailingslashit( $site['path'] ) . 'wp-login.php';
		if ( ! is_array( $parts ) || ! isset( $parts['host'], $parts['path'] ) || strtolower( $parts['host'] ) !== strtolower( $site['host'] ) || $parts['path'] !== $core_path ) {
			return $url;
		}
		$routing = $settings['routing'];
		$slug    = $registration && get_option( 'users_can_register' ) && isset( $routing['registration_slug'] ) && '' !== $routing['registration_slug'] ? $routing['registration_slug'] : $routing['login_slug'];
		$result  = home_url( '/' . $slug . '/' );
		if ( is_ssl() ) {
			$result = set_url_scheme( $result, 'https' );
		}
		return $result . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' ) . ( isset( $parts['fragment'] ) ? '#' . $parts['fragment'] : '' );
	}
	/**
	 * Rewrites core-generated login form and reset destinations.
	 *
	 * @since 1.0.0
	 * @param string $url Generated site URL.
	 * @param string $path Requested relative path.
	 * @return string Generated URL with exact login endpoint adapted.
	 */
	public function scst_filter_site_url( $url, $path ) {
		if ( 'wp-login.php' !== strtok( ltrim( $path, '/' ), '?' ) ) {
			return $url;
		}
		$registration = false !== strpos( $path, 'action=register' );
		return $this->scst_rewrite_login_url( $url, $registration );
	}
	/**
	 * Adapts login-related URLs and optional logged-out admin destination.
	 *
	 * @since 1.0.0
	 * @param string $url Generated login URL.
	 * @return string Safe adapted URL.
	 */
	public function scst_filter_login_url( $url ) {
		$settings = $this->scst_settings();
		$context  = $this->scst_login_request_context();
		$query    = wp_parse_url( $url, PHP_URL_QUERY );
		$args     = array();
		if ( is_string( $query ) ) {
			parse_str( $query, $args );
		}
		if ( 'login_url' === current_filter() && ! is_user_logged_in() && isset( $settings['routing']['enabled'], $settings['routing']['logged_out_destination'], $args['redirect_to'] ) && true === $settings['routing']['enabled'] && is_string( $args['redirect_to'] ) && ! $context['special'] && ! $context['has_action'] && ( ! isset( $args['reauth'] ) || $context['admin_entry'] ) && ! isset( $args['interim-login'] ) && ! isset( $args['action'] ) ) {
			$target_path = wp_parse_url( $args['redirect_to'], PHP_URL_PATH );
			$admin_path  = wp_parse_url( admin_url(), PHP_URL_PATH );
			if ( is_string( $target_path ) && 0 === strpos( trailingslashit( $target_path ), $admin_path ) ) {
				$destination = $this->scst_safe_destination( $settings['routing']['logged_out_destination'], null, true );
				if ( '' !== $destination ) {
					return $destination;
				}
			}
		}
		return $this->scst_rewrite_login_url( $url );
	}
	/**
	 * Adapts the registration URL when ordinary registration is enabled.
	 *
	 * @since 1.0.0
	 * @param string $url Generated registration URL.
	 * @return string Registration entry URL.
	 */
	public function scst_filter_register_url( $url ) {
		return $this->scst_rewrite_login_url( $url, true );
	}
	/**
	 * Retains reset tokens while adapting the core reset link in email text.
	 *
	 * @since 1.0.0
	 * @param string $message Existing reset email message.
	 * @return string Message with only local core login endpoints adapted.
	 */
	public function scst_filter_reset_message( $message ) {
		$settings = $this->scst_settings();
		if ( ! isset( $settings['routing']['enabled'] ) || true !== $settings['routing']['enabled'] ) {
			return $message;
		}
		$original = trailingslashit( get_option( 'siteurl' ) ) . 'wp-login.php';
		$custom   = home_url( '/' . $settings['routing']['login_slug'] . '/' );
		return str_replace( array( $original, set_url_scheme( $original, 'https' ), set_url_scheme( $original, 'http' ) ), $custom, $message );
	}
	/**
	 * Validates an existing redirect predicate without executing arbitrary code.
	 *
	 * @since 1.0.0
	 * @param array $rule Typed redirect record.
	 * @return bool Whether its selected predicate exists.
	 */
	private function scst_rule_predicate_valid( $rule ) {
		switch ( $rule['target_kind'] ) {
			case 'user':
				return $rule['target'] > 0 && false !== get_user_by( 'id', $rule['target'] );
			case 'role':
				return null !== get_role( $rule['target'] );
			case 'capability':
				foreach ( wp_roles()->roles as $role ) {
					if ( isset( $role['capabilities'][ $rule['target'] ] ) ) {
						return true;
					}
				}
				return false;
			case 'default':
				return true;
		}
		return false;
	}
	/**
	 * Accepts only same-origin destinations outside authentication loops.
	 *
	 * @since 1.0.0
	 * @param string       $url Candidate absolute or root-relative local URL.
	 * @param WP_User|null $user Optional authenticated identity. Default null.
	 * @param bool         $logout Optional public-only destination requirement. Default false.
	 * @param array|null   $routing Optional proposed routing values. Null uses current routing.
	 * @return string Safe URL, or empty when unsuitable.
	 */
	private function scst_safe_destination( $url, $user = null, $logout = false, $routing = null ) {
		if ( ! is_string( $url ) || '' === $url || preg_match( '/[\x00-\x20\x7f]/', $url ) || false !== strpos( $url, chr( 92 ) ) || 0 === strpos( $url, '//' ) ) {
			return '';
		}
		$home = wp_parse_url( home_url( '/' ) );
		if ( '/' === substr( $url, 0, 1 ) ) {
			$url = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $url;
		}
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) || strtolower( $parts['host'] ) !== strtolower( $home['host'] ) || ( isset( $parts['port'] ) ? $parts['port'] : ( 'https' === $parts['scheme'] ? 443 : 80 ) ) !== ( isset( $home['port'] ) ? $home['port'] : ( 'https' === $home['scheme'] ? 443 : 80 ) ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return '';
		}
		$path = isset( $parts['path'] ) ? rawurldecode( $parts['path'] ) : '/';
		if ( false !== strpos( $path, '..' ) || false !== strpos( $path, chr( 92 ) ) || false !== strpos( $path, '%' ) ) {
			return '';
		}
		if ( null === $routing ) {
			$settings = $this->scst_settings();
			$routing  = isset( $settings['routing'] ) ? $settings['routing'] : array();
		}
		$blocked = array( wp_parse_url( trailingslashit( get_option( 'siteurl' ) ) . 'wp-login.php', PHP_URL_PATH ) );
		foreach ( array( 'login_slug', 'registration_slug' ) as $key ) {
			if ( isset( $routing[ $key ] ) && '' !== $routing[ $key ] ) {
				$blocked[] = wp_parse_url( home_url( '/' . $routing[ $key ] . '/' ), PHP_URL_PATH );
			}
		}
		foreach ( $blocked as $endpoint ) {
			if ( untrailingslashit( $path ) === untrailingslashit( $endpoint ) ) {
				return '';
			}
		}
		$home_path = isset( $home['path'] ) ? trailingslashit( $home['path'] ) : '/';
		$admin     = wp_parse_url( admin_url(), PHP_URL_PATH );
		if ( 0 !== strpos( trailingslashit( $path ), $home_path ) && 0 !== strpos( trailingslashit( $path ), $admin ) ) {
			return '';
		}
		if ( 0 === strpos( trailingslashit( $path ), $admin ) ) {
			if ( $logout || ( $user instanceof WP_User && ! $this->scst_admin_destination_allowed( $url, $user ) ) ) {
				return '';
			}
		}
		/**
		 * Qualifies a local redirect against exact registered destination policy.
		 *
		 * @since 1.0.0
		 * @param bool   $allowed Whether the destination is allowed so far.
		 * @param string $url Same-origin URL being considered.
		 * @param int    $user_id Destination identity, or zero before authentication.
		 */
		if ( $user instanceof WP_User ) {
			return apply_filters( 'scst_redirect_allowed', true, $url, $user->ID ) ? $url : '';
		}
		return $url;
	}
	/**
	 * Checks common native admin destinations against actual core authority.
	 *
	 * @since 1.0.0
	 * @param string  $url Same-origin admin URL.
	 * @param WP_User $user Authenticated identity.
	 * @return bool Whether this known destination is permitted.
	 */
	private function scst_admin_destination_allowed( $url, $user ) {
		$args  = array();
		$query = wp_parse_url( $url, PHP_URL_QUERY );
		if ( is_string( $query ) ) {
			parse_str( $query, $args );
		}
		$file = basename( wp_parse_url( $url, PHP_URL_PATH ) );
		if ( isset( $args['action'] ) && ! in_array( $args['action'], array( '', 'edit' ), true ) ) {
			return false;
		}
		if ( isset( $args['page'] ) ) {
			/**
			 * Requires positive current registration and authority for custom pages.
			 *
			 * @since 1.0.0
			 * @param bool   $registered Whether the page is positively qualified.
			 * @param string $url Exact local admin destination.
			 * @param int    $user_id Authenticated account being redirected.
			 */
			return (bool) apply_filters( 'scst_redirect_registered_destination', false, $url, $user->ID );
		}
		if ( 'post.php' === $file ) {
			return isset( $args['post'] ) && is_scalar( $args['post'] ) && ctype_digit( (string) $args['post'] ) && user_can( $user, 'edit_post', (int) $args['post'] );
		}
		if ( in_array( $file, array( 'edit.php', 'post-new.php' ), true ) ) {
			$type   = isset( $args['post_type'] ) && is_string( $args['post_type'] ) ? $args['post_type'] : 'post';
			$object = get_post_type_object( $type );
			return null !== $object && $user->has_cap( 'post-new.php' === $file ? $object->cap->create_posts : $object->cap->edit_posts );
		}
		if ( in_array( $file, array( 'edit-tags.php', 'term.php' ), true ) ) {
			$taxonomy = isset( $args['taxonomy'] ) && is_string( $args['taxonomy'] ) ? get_taxonomy( $args['taxonomy'] ) : false;
			return false !== $taxonomy && $user->has_cap( $taxonomy->cap->manage_terms );
		}
		$capabilities = array(
			'wp-admin'            => 'read',
			'index.php'           => 'read',
			'profile.php'         => 'read',
			'upload.php'          => 'upload_files',
			'media-new.php'       => 'upload_files',
			'edit-comments.php'   => 'edit_posts',
			'users.php'           => 'list_users',
			'user-new.php'        => 'create_users',
			'plugins.php'         => 'activate_plugins',
			'themes.php'          => 'switch_themes',
			'options-general.php' => 'manage_options',
			'tools.php'           => 'edit_posts',
			'update-core.php'     => 'update_core',
		);
		return isset( $capabilities[ $file ] ) && $user->has_cap( $capabilities[ $file ] );
	}
	/**
	 * Resolves enabled rules by individual, saved role priority, capability, default.
	 *
	 * @since 1.0.0
	 * @param string  $direction Login or logout rule list.
	 * @param WP_User $user Identity before login or logout completed.
	 * @return string First safe matching destination, or empty.
	 */
	private function scst_resolve_redirect( $direction, $user ) {
		$config   = $this->scst_repository->scst_get_config();
		$rules    = isset( $config['redirects'][ $direction ] ) ? $config['redirects'][ $direction ] : array();
		$roles    = isset( $config['role_priority'] ) ? $config['role_priority'] : array();
		$fallback = array_diff( $user->roles, $roles );
		sort( $fallback, SORT_STRING );
		$roles      = array_merge( $roles, $fallback );
		$predicates = array( array( 'user', $user->ID ) );
		foreach ( $roles as $role ) {
			if ( in_array( $role, $user->roles, true ) ) {
				$predicates[] = array( 'role', $role );
			}
		}
		$predicates[] = array( 'capability', '' );
		$predicates[] = array( 'default', '' );
		foreach ( $predicates as $predicate ) {
			foreach ( $rules as $rule ) {
				if ( true !== $rule['enabled'] || $rule['target_kind'] !== $predicate[0] ) {
					continue;
				}
				$match       = 'default' === $predicate[0] || ( 'user' === $predicate[0] && $rule['target'] === $predicate[1] ) || ( 'role' === $predicate[0] && $rule['target'] === $predicate[1] ) || ( 'capability' === $predicate[0] && $user->has_cap( $rule['target'] ) );
				$destination = $match ? $this->scst_safe_destination( $rule['destination'], $user, 'logout' === $direction ) : '';
				if ( '' !== $destination ) {
					return $destination;
				}
			}
		}
		return '';
	}
	/**
	 * Checks whether an explicit enabled rule selects redirect interception.
	 *
	 * @since 1.0.0
	 * @param string $direction Login or logout list.
	 * @return bool Whether at least one rule is enabled.
	 */
	private function scst_has_redirect_rules( $direction ) {
		$config = $this->scst_repository->scst_get_config();
		$rules  = isset( $config['redirects'][ $direction ] ) ? $config['redirects'][ $direction ] : array();
		foreach ( $rules as $rule ) {
			if ( true === $rule['enabled'] ) {
				return true;
			}
		}
		return false;
	}
	/**
	 * Preserves valid requested returns before applying saved post-login rules.
	 *
	 * @since 1.0.0
	 * @param string           $redirect Core-selected destination.
	 * @param string           $requested Explicit requested return, possibly empty.
	 * @param WP_User|WP_Error $user Authentication result.
	 * @return string Permitted local destination.
	 */
	public function scst_login_redirect( $redirect, $requested, $user ) {
		if ( array() === $this->scst_settings() || ! $this->scst_has_redirect_rules( 'login' ) ) {
			return $redirect;
		}
		if ( ! $user instanceof WP_User ) {
			// Keep an implicit native form return empty until the authenticated rules run.
			if ( is_wp_error( $user ) && isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === $_SERVER['REQUEST_METHOD'] && '' === $requested && admin_url() === $redirect ) {
				return '';
			}
			return $redirect;
		}
		$destination = $this->scst_safe_destination( $requested, $user );
		if ( '' === $destination ) {
			$destination = $this->scst_resolve_redirect( 'login', $user );
		}
		if ( '' === $destination ) {
			$destination = $this->scst_safe_destination( $redirect, $user );
		}
		if ( '' === $destination ) {
			$destination = $this->scst_safe_destination( admin_url( 'profile.php' ), $user );
		}
		return '' !== $destination ? $destination : home_url( '/' );
	}
	/**
	 * Resolves logout using the supplied pre-logout identity and public targets.
	 *
	 * @since 1.0.0
	 * @param string  $redirect Core-selected logout destination.
	 * @param string  $requested Explicit requested logout return.
	 * @param WP_User $user Identity whose session was ended.
	 * @return string Permitted public destination or preserved core logout form.
	 */
	public function scst_logout_redirect( $redirect, $requested, $user ) {
		if ( array() === $this->scst_settings() || ! $user instanceof WP_User ) {
			return $redirect;
		}
		$destination = $this->scst_safe_destination( $requested, $user, true );
		if ( '' === $destination ) {
			$destination = $this->scst_resolve_redirect( 'logout', $user );
		}
		return '' !== $destination ? $destination : $redirect;
	}
}
