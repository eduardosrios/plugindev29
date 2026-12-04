<?php
/**
 * Permission-preserving sidebar and toolbar navigation.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/trait-scst-navigation-schema.php';
require_once __DIR__ . '/trait-scst-navigation-editor.php';

/**
 * Transforms registered navigation without granting WordPress capabilities.
 *
 * @since 1.0.0
 */
final class SCST_Navigation {
	use SCST_Navigation_Schema;
	use SCST_Navigation_Editor;

	/**
	 * Native repository.
	 *
	 * @var SCST_Repository
	 */
	private $scst_repository;
	/**
	 * Effective configuration resolver.
	 *
	 * @var SCST_Resolver
	 */
	private $scst_resolver;
	/**
	 * Management authority.
	 *
	 * @var SCST_Authorization
	 */
	private $scst_authorization;
	/**
	 * Original registered sidebar inventory.
	 *
	 * @var array
	 */
	private $scst_inventory = array();
	/**
	 * Effective visible sidebar inventory.
	 *
	 * @var array
	 */
	private $scst_visible = array();
	/**
	 * Original registered toolbar nodes.
	 *
	 * @var array
	 */
	private $scst_toolbar = array();
	/**
	 * Registered callback aliases preserving original routes.
	 *
	 * @var array
	 */
	private $scst_aliases = array();
	/**
	 * Presentation attributes for permitted sidebar links.
	 *
	 * @var array
	 */
	private $scst_links = array();
	/**
	 * Effective top-level menu order.
	 *
	 * @var array
	 */
	private $scst_order = array();
	/**
	 * Request-cached active plugin and core registration fingerprint.
	 *
	 * @var string|null
	 */
	private $scst_registration_context = null;
	/**
	 * Original row being registered by a native menu API.
	 *
	 * @var array|null
	 */
	private $scst_capability_context = null;

	/**
	 * Receives services without reading mutable configuration.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository    $repository Native repository.
	 * @param SCST_Resolver      $resolver Effective configuration resolver.
	 * @param SCST_Authorization $authorization Management authority.
	 */
	public function __construct( SCST_Repository $repository, SCST_Resolver $resolver, SCST_Authorization $authorization ) {
		$this->scst_repository    = $repository;
		$this->scst_resolver      = $resolver;
		$this->scst_authorization = $authorization;
	}

	/**
	 * Registers schema, late discovery and exact screen guards.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_hooks() {
		add_filter( 'scst_field_definitions', array( $this, 'scst_register_fields' ) );
		add_filter( 'map_meta_cap', array( $this, 'scst_map_navigation_capability' ), 20, 4 );
		add_filter( 'scst_validate_section', array( $this, 'scst_validate_fields' ), 10, 3 );
		add_filter( 'scst_redirect_allowed', array( $this, 'scst_redirect_allowed' ), 10, 3 );
		add_action( 'admin_menu', array( $this, 'scst_discover_menu' ), PHP_INT_MAX );
		add_action( 'current_screen', array( $this, 'scst_guard_screen' ), -999 );
		add_action( 'admin_bar_menu', array( $this, 'scst_transform_toolbar' ), PHP_INT_MAX );
		add_filter( 'show_admin_bar', array( $this, 'scst_show_toolbar' ), 99 );
		add_filter( 'custom_menu_order', array( $this, 'scst_custom_order' ) );
		add_filter( 'menu_order', array( $this, 'scst_menu_order' ) );
		add_filter( 'scst_redirect_registered_destination', array( $this, 'scst_registered_redirect' ), 10, 3 );
		add_filter( 'scst_navigation_frontend_style', array( $this, 'scst_frontend_style' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scst_enqueue_admin' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'scst_enqueue_frontend' ) );
		add_action( 'scst_navigation_editor', array( $this, 'scst_render_editor' ) );
		add_filter( 'scst_admin_field_is_custom', array( $this, 'scst_custom_field' ), 10, 3 );
	}

	/**
	 * Leaves the Navigation section to its specialized editor on its own page.
	 *
	 * @since 1.0.0
	 * @param bool   $custom Earlier custom-rendering decision.
	 * @param string $path Exact registered root field path.
	 * @param string $page Actual shell destination.
	 * @return bool Whether the generic renderer must skip this root.
	 */
	public function scst_custom_field( $custom, $path, $page ) {
		return 'navigation' === $page && 'global.navigation' === $path ? true : $custom;
	}

	/**
	 * Resolves one surface with protection and recovery applied first.
	 *
	 * @since 1.0.0
	 * @param int    $user_id Actual account.
	 * @param string $surface Actual rendering surface.
	 * @return array Effective navigation or empty when interception is disabled.
	 */
	private function scst_effective( $user_id, $surface = 'admin' ) {
		if ( $this->scst_authorization->scst_is_recovery() || $this->scst_authorization->scst_is_protected_manager( $user_id ) ) {
			return array();
		}
		$resolved = $this->scst_resolver->scst_resolve( $user_id, $surface );
		if ( isset( $resolved['module_enabled']['navigation'] ) && ! $resolved['module_enabled']['navigation'] ) {
			return array();
		}
		return $resolved['settings']['navigation'] ?? array();
	}

	/**
	 * Builds a stable identity independent of labels and positions.
	 *
	 * @since 1.0.0
	 * @param string $slug Original registered destination.
	 * @param string $parent_key Original registered parent.
	 * @return string Stable map key.
	 */
	private function scst_destination_id( $slug, $parent_key = '' ) {
		return 'scst_dest_' . substr( hash( 'sha256', $parent_key . '|' . $slug ), 0, 24 );
	}

	/**
	 * Discovers actual menu registrations before applying any presentation policy.
	 *
	 * @since 1.0.0
	 */
	public function scst_discover_menu() {
		global $menu, $submenu;
		$this->scst_inventory = array();
		foreach ( $menu as $position => $item ) {
			$id = $this->scst_destination_id( $item[2] );
			$this->scst_capture_row( $id, $item, '', '', $position );
			foreach ( $submenu[ $item[2] ] ?? array() as $child_position => $child ) {
				$this->scst_capture_row( $this->scst_destination_id( $child[2], $item[2] ), $child, $id, $item[2], $child_position );
			}
		}
		$this->scst_visible = $this->scst_inventory;
		$settings           = $this->scst_effective( get_current_user_id() );
		if ( array() === $settings || ( array() === ( $settings['menu'] ?? array() ) && array() === ( $settings['custom_items'] ?? array() ) ) ) {
			return;
		}
		$rows            = $this->scst_resolved_rows( get_current_user_id(), $settings );
		$changed_parents = array();
		foreach ( $this->scst_inventory as $id => $original ) {
			$row     = $rows[ $id ] ?? null;
			$changed = null === $row || $row['parent'] !== $original['parent'] || $row['position'] !== $original['position'] || $row['label'] !== $original['label'] || $row['icon'] !== $original['icon'] || $row['slug'] !== $original['slug'];
			if ( null !== $row && $row['slug'] !== $original['slug'] ) {
				$changed_parents[ $id ] = true;
			}
			if ( '' !== $original['parent'] && $changed ) {
				$changed_parents[ $original['parent'] ] = true;
			}
			if ( null !== $row && $row['parent'] !== $original['parent'] && '' !== $row['parent'] ) {
				$changed_parents[ $row['parent'] ] = true;
			}
			if ( '' === $original['parent'] && ( null === $row || '' !== $row['parent'] || $row['label'] !== $original['label'] || $row['icon'] !== $original['icon'] || $row['slug'] !== $original['slug'] ) ) {
				remove_menu_page( $original['slug'] );
			}
		}
		foreach ( $this->scst_inventory as $original ) {
			if ( '' !== $original['parent'] && isset( $changed_parents[ $original['parent'] ] ) ) {
				remove_submenu_page( $original['original_parent'], $original['slug'] );
			}
		}
		foreach ( $rows as $id => $row ) {
			$original = $this->scst_inventory[ $id ] ?? null;
			if ( '' !== $row['parent'] ) {
				continue;
			}
			$this->scst_order[] = $row['slug'];
			if ( null !== $original && '' === $original['parent'] && $row['label'] === $original['label'] && $row['icon'] === $original['icon'] && $row['slug'] === $original['slug'] ) {
				continue;
			}
			$label                         = null !== $original && $row['label'] === $original['label'] ? $original['original'][0] : esc_html( $row['label'] );
			$callback                      = isset( $row['custom'] ) && ! $row['separator'] ? array( $this, 'scst_render_custom_fallback' ) : '';
			$this->scst_capability_context = $row;
			$hook                          = add_menu_page( wp_strip_all_tags( $row['label'] ), $label, 'scst_navigation_access', $row['slug'], $callback, $row['icon'], $row['position'] );
			$this->scst_capability_context = null;
			$this->scst_bind_original_callbacks( $hook, $row );
			$this->scst_bind_custom( $hook, $id, $row );
		}
		foreach ( $rows as $id => $row ) {
			$original = $this->scst_inventory[ $id ] ?? null;
			if ( '' === $row['parent'] ) {
				continue;
			}
			if ( null !== $original && ! isset( $changed_parents[ $row['parent'] ] ) && $row['parent'] === $original['parent'] ) {
				continue;
			}
			$parent = $rows[ $row['parent'] ];
			if ( ! isset( $submenu[ $parent['slug'] ] ) ) {
				$this->scst_capability_context = $parent;
				add_submenu_page( $parent['slug'], $parent['label'], $parent['label'], 'scst_navigation_access', $parent['slug'], '' );
				remove_submenu_page( $parent['slug'], $parent['slug'] );
				$this->scst_capability_context = null;
			}
			$label                         = null !== $original && $row['label'] === $original['label'] ? $original['original'][0] : esc_html( $row['label'] );
			$callback                      = isset( $row['custom'] ) && ! $row['separator'] ? array( $this, 'scst_render_custom_fallback' ) : '';
			$label                         = $this->scst_icon_html( $row['icon'], false ) . $label;
			$this->scst_capability_context = $row;
			$hook                          = add_submenu_page( $parent['slug'], wp_strip_all_tags( $row['label'] ), $label, 'scst_navigation_access', $row['slug'], $callback, $row['position'] );
			$this->scst_capability_context = null;
			$this->scst_bind_original_callbacks( $hook, $row );
			$this->scst_bind_custom( $hook, $id, $row );
		}
		foreach ( $rows as $id => $row ) {
			if ( isset( $row['custom'] ) ) {
				$this->scst_links[ $id ] = array(
					'destination' => $row['slug'],
					'target'      => $row['target'],
					'separator'   => $row['separator'],
				);
			}
		}
		// Hidden registered plugin pages retain a native hidden registration.
		foreach ( $this->scst_inventory as $id => $row ) {
			if ( ! isset( $rows[ $id ] ) && '' !== $row['screen']['hook'] && $this->scst_has_capability( get_current_user_id(), $row['capability'] ) ) {
				$this->scst_capability_context = $row;
				$hook                          = add_submenu_page( '', $row['label'], $row['label'], 'scst_navigation_access', $row['slug'], '' );
				$this->scst_capability_context = null;
				$this->scst_bind_original_callbacks( $hook, $row );
			}
		}
		$this->scst_visible = $rows;
	}

	/**
	 * Records one original row and its registered core screen identity.
	 *
	 * @since 1.0.0
	 * @param string $id Stable key.
	 * @param array  $item Original menu row.
	 * @param string $parent_key Stable parent key.
	 * @param string $parent_slug Original parent slug.
	 * @param int    $position Original order.
	 */
	private function scst_capture_row( $id, $item, $parent_key, $parent_slug, $position ) {
		$parts = wp_parse_url( $item[2] );
		$query = array();
		wp_parse_str( $parts['query'] ?? '', $query );
		$hook = get_plugin_page_hook( $item[2], '' !== $parent_slug ? $parent_slug : $item[2] );
		global $_registered_pages;
		$registered_hook = get_plugin_page_hookname( $item[2], '' !== $parent_slug ? $parent_slug : $item[2] );
		if ( ! $hook && ! isset( $parts['scheme'] ) && isset( $_registered_pages[ $registered_hook ] ) && ! is_file( ABSPATH . 'wp-admin/' . ltrim( $parts['path'] ?? '', '/' ) ) ) {
			// Core dispatches registered legacy plugin files using the file slug.
			$hook = $item[2];
		}
		$this->scst_inventory[ $id ] = array(
			'id'              => $id,
			'slug'            => $item[2],
			'capability'      => $item[1],
			'original'        => $item,
			'label'           => wp_strip_all_tags( $item[0] ),
			'parent'          => $parent_key,
			'original_parent' => $parent_slug,
			'position'        => (float) $position,
			'icon'            => $item[6] ?? '',
			'target'          => '_self',
			'separator'       => str_starts_with( $item[2], 'separator' ),
			'protected'       => 'studiocrest' === $item[2] || str_starts_with( $item[2], 'studiocrest-' ),
			'screen'          => array(
				'hook'      => $hook ? $hook : '',
				'script'    => basename( $parts['path'] ?? '' ),
				'page'      => $query['page'] ?? '',
				'post_type' => $query['post_type'] ?? 'post',
				'taxonomy'  => $query['taxonomy'] ?? '',
			),
		);
	}

	/**
	 * Copies existing callback registrations to a native reparented route.
	 *
	 * @since 1.0.0
	 * @param string|false $hook Native API-created page hook.
	 * @param array        $row Original registered destination.
	 */
	private function scst_bind_original_callbacks( $hook, $row ) {
		global $wp_filter;
		if ( isset( $row['custom'] ) ) {
			return;
		}
		$source   = $this->scst_inventory[ $row['container_source'] ?? $row['id'] ] ?? $row;
		$original = $source['screen']['hook'] ?? '';
		if ( false === $hook || '' === $original || $hook === $original ) {
			return;
		}
		$this->scst_aliases[ $hook ] = $original;
		foreach ( array(
			$original           => $hook,
			'load-' . $original => 'load-' . $hook,
		) as $from => $to ) {
			if ( ! isset( $wp_filter[ $from ] ) ) {
				continue;
			}
			foreach ( $wp_filter[ $from ]->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					add_action( $to, $callback['function'], $priority, $callback['accepted_args'] );
				}
			}
		}
	}

	/**
	 * Checks the exact original capability through WordPress's user API.
	 *
	 * @since 1.0.0
	 * @param int    $user_id Actual account.
	 * @param string $capability Capability captured from native registration.
	 * @return bool Whether original authority permits the destination.
	 */
	private function scst_has_capability( $user_id, $capability ) {
		$user = get_userdata( $user_id );
		return false !== $user && is_string( $capability ) && '' !== $capability && $user->has_cap( $capability );
	}

	/**
	 * Enables core ordering only when resolved navigation supplies an order.
	 *
	 * @since 1.0.0
	 * @param bool $custom Previous custom-order decision.
	 * @return bool Whether core should apply the selected order.
	 */
	public function scst_custom_order( $custom ) {
		return array() !== $this->scst_order || $custom;
	}

	/**
	 * Gives core the selected top-level destination order.
	 *
	 * @since 1.0.0
	 * @param array $order Previously registered order.
	 * @return array Stable destination order.
	 */
	public function scst_menu_order( $order ) {
		return array() !== $this->scst_order ? $this->scst_order : $order;
	}

	/**
	 * Compares positions while retaining insertion order for equal values.
	 *
	 * @since 1.0.0
	 * @param array $first First row.
	 * @param array $second Second row.
	 * @return int Comparison result.
	 */
	public function scst_compare_position( $first, $second ) {
		return $first['position'] <=> $second['position'];
	}

	/**
	 * Returns visible rows that the requested account can actually access.
	 *
	 * @since 1.0.0
	 * @param int $user_id Actual account.
	 * @return array Current request's permitted inventory.
	 */
	public function scst_get_inventory( $user_id ) {
		return $this->scst_resolved_rows( $user_id, $this->scst_effective( $user_id ) );
	}

	/**
	 * Checks a registered identity against original capabilities and deny policy.
	 *
	 * @since 1.0.0
	 * @param string $destination_id Registered destination identity.
	 * @param int    $user_id Actual account.
	 * @return bool Whether access is permitted.
	 */
	public function scst_can_access_destination( $destination_id, $user_id ) {
		$row = $this->scst_inventory[ $destination_id ] ?? null;
		if ( null === $row || ! $this->scst_has_capability( $user_id, $row['capability'] ) ) {
			return false;
		}
		$settings = $this->scst_effective( $user_id );
		return $row['protected'] || 'deny' !== ( $settings['menu'][ $destination_id ]['visibility'] ?? 'inherit' );
	}

	/**
	 * Enforces exact registered screens before their load or callback hooks.
	 *
	 * @since 1.0.0
	 * @param WP_Screen $screen Core current screen.
	 */
	public function scst_guard_screen( $screen ) {
		global $pagenow, $hook_suffix;
		$settings   = $this->scst_effective( get_current_user_id() );
		$matched    = false;
		$authorized = false;
		$denied     = false;
		foreach ( $this->scst_inventory as $id => $row ) {
			if ( $row['protected'] ) {
				continue;
			}
			$ref   = $row['screen'];
			$hook  = $this->scst_aliases[ $hook_suffix ] ?? $hook_suffix;
			$match = '' !== $ref['hook'] ? $hook === $ref['hook'] : ( $pagenow === $ref['script'] && '' === $ref['page'] );
			if ( $match && in_array( $pagenow, array( 'edit.php', 'post-new.php', 'post.php' ), true ) ) {
				$match = $screen->post_type === $ref['post_type'];
			}
			if ( $match && in_array( $pagenow, array( 'edit-tags.php', 'term.php' ), true ) ) {
				$match = $screen->taxonomy === $ref['taxonomy'] && $screen->post_type === $ref['post_type'];
			}
			if ( $match ) {
				$matched    = true;
				$authorized = $authorized || $this->scst_has_capability( get_current_user_id(), $row['capability'] );
				$denied     = $denied || 'deny' === ( $settings['menu'][ $id ]['visibility'] ?? 'inherit' );
			}
		}
		if ( $matched && ( $denied || ! $authorized ) ) {
			wp_die(
				esc_html__( 'Your administration profile restricts access to this page.', 'studiocrest' ),
				esc_html__( 'Access restricted', 'studiocrest' ),
				array(
					'response'  => 403,
					'back_link' => true,
				)
			);
		}
	}

	/**
	 * Checks a redirect independently of admin menu registration on login requests.
	 *
	 * @since 1.0.0
	 * @param bool   $allowed Previous authorization decision.
	 * @param string $url Already validated local destination.
	 * @param int    $user_id Actual account.
	 * @return bool Whether navigation policy also permits the redirect.
	 */
	public function scst_redirect_allowed( $allowed, $url, $user_id ) {
		if ( ! $allowed ) {
			return false;
		}
		$settings = $this->scst_effective( $user_id );
		foreach ( $settings['menu'] ?? array() as $policy ) {
			if ( 'deny' === $policy['visibility'] && $this->scst_same_destination( $url, $this->scst_admin_destination_url( $policy['destination'], $policy['registration']['hook'] ?? '' ) ) && ! str_starts_with( $policy['destination'], 'studiocrest' ) ) {
				return false;
			}
		}
		foreach ( $settings['custom_items'] ?? array() as $item ) {
			if ( $item['enabled'] && 'link' === $item['kind'] && $this->scst_same_destination( $url, $this->scst_label( $item['url'] ) ) && ( ! user_can( $user_id, 'read' ) || ! $this->scst_audience( $item['audience'], $user_id ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Compares registered routes using only their meaningful screen selectors.
	 *
	 * @since 1.0.0
	 * @param string $url Safe local requested URL.
	 * @param string $destination Registered slug or safe URL.
	 * @return bool Whether both identify the same screen.
	 */
	private function scst_same_destination( $url, $destination ) {
		if ( '' === $destination ) {
			return false;
		}
		if ( ! str_contains( $destination, '/' ) && ! str_contains( $destination, '.php' ) ) {
			$destination = admin_url( 'admin.php?page=' . rawurlencode( $destination ) );
		} elseif ( ! preg_match( '#^https?://#i', $destination ) ) {
			$destination = admin_url( ltrim( $destination, '/' ) );
		}
		$first  = wp_parse_url( $url );
		$second = wp_parse_url( $destination );
		if ( ( $first['host'] ?? '' ) !== ( $second['host'] ?? '' ) || ( $first['path'] ?? '' ) !== ( $second['path'] ?? '' ) ) {
			return false;
		}
		$a = array();
		$b = array();
		wp_parse_str( $first['query'] ?? '', $a );
		wp_parse_str( $second['query'] ?? '', $b );
		foreach ( array( 'page', 'post_type', 'taxonomy' ) as $key ) {
			if ( ( $a[ $key ] ?? ( 'post_type' === $key ? 'post' : '' ) ) !== ( $b[ $key ] ?? ( 'post_type' === $key ? 'post' : '' ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Adds audience-limited owned links, separators and copied original links.
	 *
	 * @since 1.0.0
	 * @param array $rows Existing permitted rows.
	 * @param array $custom Owned custom definitions.
	 * @param int   $user_id Actual account.
	 * @return array Combined rows.
	 */
	private function scst_add_custom_rows( $rows, $custom, $user_id ) {
		foreach ( $custom as $id => $item ) {
			if ( ! $item['enabled'] || ! $this->scst_audience( $item['audience'], $user_id ) ) {
				continue;
			}
			$source = $this->scst_inventory[ $item['source'] ] ?? null;
			$cap    = null !== $source ? $source['capability'] : 'read';
			if ( ! $this->scst_has_capability( $user_id, $cap ) || ( '' !== $item['source'] && ( null === $source || ! $this->scst_can_access_destination( $item['source'], $user_id ) ) ) ) {
				continue;
			}
			$url = null !== $source ? $source['slug'] : $this->scst_label( $item['url'] );
			if ( 'separator' === $item['kind'] ) {
				$url = 'separator-scst-' . $id;
			}
			$rows[ $id ] = array(
				'id'          => $id,
				'slug'        => 'separator' === $item['kind'] ? 'separator-scst-' . $id : 'scst-nav-' . $id,
				'capability'  => $cap,
				'original'    => array( $item['label'], $cap, 'scst-nav-' . $id, $item['label'] ),
				'custom'      => $item,
				'destination' => $url,
				'label'       => $this->scst_label( $item['label'] ),
				'parent'      => $item['parent'],
				'position'    => $item['position'],
				'icon'        => $this->scst_icon( $item['icon'], 'dashicons-admin-links' ),
				'target'      => $item['target'],
				'separator'   => 'separator' === $item['kind'],
				'protected'   => false,
				'screen'      => null !== $source ? $source['screen'] : array(),
				'source'      => $item['source'],
			);
		}
		return $rows;
	}

	/**
	 * Applies the selected role/user intersection without changing capabilities.
	 *
	 * @since 1.0.0
	 * @param array $audience Role and user selectors.
	 * @param int   $user_id Actual account.
	 * @return bool Whether the account belongs to the audience.
	 */
	private function scst_audience( $audience, $user_id ) {
		$user = get_userdata( $user_id );
		if ( $audience['requires_local_users'] ?? false ) {
			return false;
		}
		$roles = $audience['roles'] ?? array();
		$users = $audience['users'] ?? array();
		return false !== $user && ( array() === $roles || array() !== array_intersect( $roles, $user->roles ) ) && ( array() === $users || in_array( $user_id, $users, true ) );
	}

	/**
	 * Expands the two allowed site placeholders.
	 *
	 * @since 1.0.0
	 * @param string $value Plain text or a previously validated URL.
	 * @return string Expanded value.
	 */
	private function scst_label( $value ) {
		return strtr(
			$value,
			array(
				'{site_name}' => get_bloginfo( 'name' ),
				'{site_url}'  => home_url( '/' ),
			)
		);
	}

	/**
	 * Resolves a core IconRef without accepting arbitrary SVG or HTML.
	 *
	 * @since 1.0.0
	 * @param array  $icon Core icon reference.
	 * @param string $fallback Original registered icon.
	 * @return string WordPress icon value.
	 */
	private function scst_icon( $icon, $fallback ) {
		if ( 'dashicon' === ( $icon['type'] ?? '' ) && in_array( $icon['name'] ?? '', SCST_Schema::scst_get_dashicons(), true ) ) {
			return $icon['name'];
		}
		if ( 'media' === ( $icon['type'] ?? '' ) && isset( $icon['media']['id'] ) && in_array( get_post_mime_type( $icon['media']['id'] ), array( 'image/png', 'image/jpeg', 'image/gif', 'image/webp' ), true ) ) {
			$url = wp_get_attachment_image_url( $icon['media']['id'], 'thumbnail' );
			return false !== $url ? $url : $fallback;
		}
		return $fallback;
	}

	/**
	 * Preserves core toolbar visibility except the selected frontend hide policy.
	 *
	 * @since 1.0.0
	 * @param bool $show Core visibility decision.
	 * @return bool Effective visibility.
	 */
	public function scst_show_toolbar( $show ) {
		$settings = $this->scst_effective( get_current_user_id(), 'frontend' );
		if ( array() === $settings ) {
			return $show;
		}
		return ! is_admin() && ( $settings['toolbar']['hide_frontend'] ?? false ) ? false : $show;
	}

	/**
	 * Changes real toolbar nodes after their original capability checks ran.
	 *
	 * @since 1.0.0
	 * @param WP_Admin_Bar $bar WordPress toolbar.
	 */
	public function scst_transform_toolbar( $bar ) {
		$registered_nodes   = $bar->get_nodes();
		$this->scst_toolbar = is_array( $registered_nodes ) ? $registered_nodes : array();
		$settings           = $this->scst_effective( get_current_user_id(), is_admin() ? 'admin' : 'frontend' );
		$screen             = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( array() === $settings || ( array() === ( $settings['toolbar']['nodes'] ?? array() ) && array() === ( $settings['toolbar']['custom'] ?? array() ) ) || ( ( $settings['toolbar']['exclude_editors'] ?? false ) && null !== $screen && ( $screen->is_block_editor() || in_array( $screen->base, array( 'post', 'site-editor' ), true ) ) ) ) {
			return;
		}
		$nodes = array();
		foreach ( $this->scst_toolbar as $id => $node ) {
			$policy = $settings['toolbar']['nodes'][ $this->scst_toolbar_id( $id ) ] ?? array();
			if ( false === ( $policy['enabled'] ?? true ) ) {
				$bar->remove_node( $id );
				continue;
			}
			$data = get_object_vars( $node );
			if ( '' !== ( $policy['label'] ?? '' ) ) {
				$data['title'] = esc_html( $this->scst_label( $policy['label'] ) );
			}
			if ( 'inherit' !== ( $policy['parent'] ?? 'inherit' ) ) {
				$data['parent'] = $policy['parent'];
			}
			$data['meta']['target'] = 'inherit' === ( $policy['target'] ?? 'inherit' ) ? ( $data['meta']['target'] ?? '_self' ) : $policy['target'];
			$data['meta']['rel']    = '_blank' === $data['meta']['target'] ? 'noopener noreferrer' : ( $data['meta']['rel'] ?? '' );
			$data['meta']['class']  = ( $data['meta']['class'] ?? '' ) . ( false === ( $policy['mobile'] ?? true ) ? ' scst-navigation-desktop' : '' );
			$icon                   = $this->scst_icon( $policy['icon'] ?? array(), '' );
			if ( str_starts_with( $icon, 'dashicons-' ) ) {
				$data['title'] = '<span class="ab-icon dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>' . $data['title'];
			} elseif ( '' !== $icon ) {
				$data['title'] = '<img class="scst-navigation-bar-icon" src="' . esc_url( $icon ) . '" alt="">' . $data['title'];
			}
			$nodes[ $id ] = array(
				'position' => $policy['position'] ?? count( $nodes ),
				'data'     => $data,
			);
			$bar->remove_node( $id );
		}
		foreach ( $settings['toolbar']['custom'] ?? array() as $id => $item ) {
			if ( ! $item['enabled'] || ! current_user_can( 'read' ) || ! $this->scst_audience( $item['audience'], get_current_user_id() ) ) {
				continue;
			}
			$nodes[ $id ] = array(
				'position' => $item['position'],
				'data'     => array(
					'id'     => $id,
					'title'  => $this->scst_icon_html( $this->scst_icon( $item['icon'], '' ), true ) . esc_html( $this->scst_label( $item['label'] ) ),
					'parent' => $item['parent'],
					'href'   => $this->scst_label( $item['url'] ),
					'meta'   => array(
						'target' => $item['target'],
						'rel'    => '_blank' === $item['target'] ? 'noopener noreferrer' : '',
						'class'  => $item['mobile'] ? '' : 'scst-navigation-desktop',
					),
				),
			);
		}
		do {
			$removed = false;
			foreach ( $nodes as $id => $entry ) {
				$parent = $entry['data']['parent'] ?? '';
				if ( '' !== $parent && false !== $parent && ! isset( $nodes[ $parent ] ) ) {
					unset( $nodes[ $id ] );
					$removed = true;
				}
			}
		} while ( $removed );
		uasort( $nodes, array( $this, 'scst_compare_position' ) );
		foreach ( $nodes as $entry ) {
			$bar->add_node( $entry['data'] );
		}
	}

	/**
	 * Enqueues only editor, search or selected link behavior on administration pages.
	 *
	 * @since 1.0.0
	 * @param string $hook Current registered page hook.
	 */
	public function scst_enqueue_admin( $hook ) {
		$settings = $this->scst_effective( get_current_user_id() );
		$editor   = str_ends_with( $hook, 'studiocrest-navigation' ) && $this->scst_authorization->scst_can_manage( 'navigation' );
		if ( $editor ) {
			wp_enqueue_media();
		}
		$toolbar_assets = array() !== ( $settings['toolbar']['nodes'] ?? array() ) || array() !== ( $settings['toolbar']['custom'] ?? array() );
		if ( ! $editor && ! ( $settings['search']['enabled'] ?? false ) && array() === $this->scst_links && ! $toolbar_assets ) {
			return;
		}
		wp_enqueue_style( 'scst-navigation', SCST_URL . 'assets/navigation.css', array( 'dashicons' ), SCST_VERSION );
		if ( ! $editor && ! ( $settings['search']['enabled'] ?? false ) && array() === $this->scst_links ) {
			return;
		}
		wp_enqueue_script( 'scst-navigation', SCST_URL . 'assets/navigation.js', $editor ? array( 'media-views' ) : array(), SCST_VERSION, true );
		wp_localize_script(
			'scst-navigation',
			'scstNavigation',
			array(
				'search'      => $settings['search']['enabled'] ?? false,
				'searchLabel' => __( 'Search administration menus', 'studiocrest' ),
				'noResults'   => __( 'No matching menus.', 'studiocrest' ),
				'links'       => $this->scst_links,
				'moved'       => __( 'Navigation order updated. Save Changes to apply.', 'studiocrest' ),
				'duplicate'   => __( 'Copy', 'studiocrest' ),
			)
		);
	}

	/**
	 * Loads selected toolbar presentation on logged-in frontend pages.
	 *
	 * @since 1.0.0
	 */
	public function scst_enqueue_frontend() {
		$settings = $this->scst_effective( get_current_user_id(), 'frontend' );
		if ( is_admin_bar_showing() && ( array() !== ( $settings['toolbar']['nodes'] ?? array() ) || array() !== ( $settings['toolbar']['custom'] ?? array() ) ) ) {
			wp_enqueue_style( 'scst-navigation', SCST_URL . 'assets/navigation.css', array( 'dashicons' ), SCST_VERSION );
		}
	}
	/**
	 * Builds a stable, form-safe key for an original toolbar node.
	 *
	 * @since 1.0.0
	 * @param string $node_id Original registered node identity.
	 * @return string Stable map key.
	 */
	private function scst_toolbar_id( $node_id ) {
		return 'scst_bar_' . substr( hash( 'sha256', $node_id ), 0, 24 );
	}

	/**
	 * Exposes only the selected frontend toolbar appearance to branding.
	 *
	 * @since 1.0.0
	 * @param bool $enabled Earlier module decision.
	 * @return bool Whether frontend toolbar appearance is selected.
	 */
	public function scst_frontend_style( $enabled ) {
		$settings = $this->scst_effective( get_current_user_id(), 'frontend' );
		if ( array() === $settings ) {
			return false;
		}
		return ! is_admin() && is_admin_bar_showing() && ! ( $settings['toolbar']['hide_frontend'] ?? false ) && ( $settings['toolbar']['frontend_style'] ?? $enabled );
	}

	/**
	 * Signs local registration metadata without exporting an authority secret.
	 *
	 * @since 1.0.0
	 * @param string $id Stable destination identity.
	 * @param string $destination Original registered destination.
	 * @param string $parent_slug Original registered parent.
	 * @param string $capability Original core capability.
	 * @param string $hook Optional. Registered plugin page hook. Default empty.
	 * @return string Local qualification proof, invalid after site-salt changes.
	 */
	private function scst_registration_signature( $id, $destination, $parent_slug, $capability, $hook = '' ) {
		if ( null === $this->scst_registration_context ) {
			global $wp_version;
			$versions = array( 'wordpress' => $wp_version );
			foreach ( wp_get_active_and_valid_plugins() as $plugin_file ) {
				$data                                        = get_file_data( $plugin_file, array( 'version' => 'Version' ), 'plugin' );
				$versions[ plugin_basename( $plugin_file ) ] = $data['version'];
			}
			$this->scst_registration_context = hash( 'sha256', wp_json_encode( $versions ) );
		}
		return hash_hmac( 'sha256', implode( '|', array( $id, $destination, $parent_slug, $capability, $hook, $this->scst_registration_context ) ), wp_salt( 'auth' ) );
	}

	/**
	 * Qualifies a known plugin-page redirect using a signed local registration.
	 *
	 * @since 1.0.0
	 * @param bool   $registered Previous known-destination decision.
	 * @param string $url Safe local administration URL.
	 * @param int    $user_id Actual account.
	 * @return bool Whether an exact qualified destination is permitted.
	 */
	public function scst_registered_redirect( $registered, $url, $user_id ) {
		if ( $registered ) {
			return true;
		}
		$resolved   = $this->scst_resolver->scst_resolve( $user_id, 'admin' );
		$navigation = $resolved['settings']['navigation'] ?? array();
		foreach ( $navigation['custom_items'] ?? array() as $id => $custom ) {
			if ( $custom['enabled'] && 'link' === $custom['kind'] && $this->scst_same_destination( $url, 'scst-nav-' . $id ) && $this->scst_audience( $custom['audience'], $user_id ) && $this->scst_has_capability( $user_id, 'read' ) ) {
				if ( '' === $custom['source'] ) {
					return $this->scst_redirect_allowed( true, $url, $user_id );
				}
				$source = $navigation['menu'][ $custom['source'] ] ?? array();
				if ( isset( $source['destination'] ) && $this->scst_registered_redirect( false, $this->scst_admin_destination_url( $source['destination'], $source['registration']['hook'] ?? '' ), $user_id ) ) {
					return $this->scst_redirect_allowed( true, $url, $user_id );
				}
			}
		}
		foreach ( $navigation['menu'] ?? array() as $id => $item ) {
			$capability = $item['registration']['capability'] ?? '';
			$signature  = $item['registration']['signature'] ?? '';
			if ( '' === $capability || '' === $signature || ! hash_equals( $this->scst_registration_signature( $id, $item['destination'], $item['original_parent'], $capability, $item['registration']['hook'] ?? '' ), $signature ) ) {
				continue;
			}
			if ( $this->scst_same_destination( $url, $this->scst_admin_destination_url( $item['destination'], $item['registration']['hook'] ?? '' ) ) && $this->scst_has_capability( $user_id, $capability ) ) {
				return $this->scst_redirect_allowed( true, $url, $user_id );
			}
		}
		return false;
	}

	/**
	 * Binds an owned link handler before administration headers are emitted.
	 *
	 * @since 1.0.0
	 * @param string|false $hook Native page hook.
	 * @param string       $id Owned stable identity.
	 * @param array        $row Effective owned row.
	 */
	private function scst_bind_custom( $hook, $id, $row ) {
		if ( false !== $hook && isset( $row['custom'] ) && ! $row['separator'] ) {
			add_action(
				'load-' . $hook,
				function () use ( $id ) {
					$this->scst_dispatch_custom( $id );
				}
			);
		}
	}

	/**
	 * Repeats original core authority and audience checks for an owned link route.
	 *
	 * @since 1.0.0
	 * @param string $id Owned stable identity.
	 */
	private function scst_dispatch_custom( $id ) {
		$row = $this->scst_visible[ $id ] ?? null;
		if ( null === $row || ! $this->scst_has_capability( get_current_user_id(), $row['capability'] ) || ! $this->scst_audience( $row['custom']['audience'], get_current_user_id() ) || ( '' !== $row['source'] && ! $this->scst_can_access_destination( $row['source'], get_current_user_id() ) ) ) {
			wp_die( esc_html__( 'You are not allowed to access this link.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		$url = $row['destination'];
		if ( '' !== $row['source'] ) {
			$url = '' !== $this->scst_inventory[ $row['source'] ]['screen']['hook'] ? admin_url( 'admin.php?page=' . rawurlencode( $url ) ) : admin_url( $url );
		} elseif ( ! preg_match( '#^https?://#i', $url ) ) {
			$url = str_starts_with( $url, '/' ) ? home_url( $url ) : admin_url( $url );
		}
		if ( ! $this->scst_safe_url( $url ) ) {
			wp_die( esc_html__( 'This link has an invalid destination.', 'studiocrest' ), '', array( 'response' => 400 ) );
		}
		$host       = wp_parse_url( $url, PHP_URL_HOST );
		$allow_host = static function ( $hosts ) use ( $host ) {
			$hosts[] = $host;
			return array_unique( $hosts );
		};
		add_filter( 'allowed_redirect_hosts', $allow_host );
		$redirected = wp_safe_redirect( $url, 302, 'StudioCrest' );
		remove_filter( 'allowed_redirect_hosts', $allow_host );
		if ( $redirected ) {
			exit;
		}
	}

	/**
	 * Normalizes a native registered slug into its actual administration URL.
	 *
	 * @since 1.0.0
	 * @param string $destination Native destination slug.
	 * @param string $hook Optional. Registered plugin page hook. Default empty.
	 * @return string Local administration URL.
	 */
	private function scst_admin_destination_url( $destination, $hook = '' ) {
		if ( preg_match( '#^https?://#i', $destination ) ) {
			return $destination;
		}
		return '' === $hook && str_contains( $destination, '.php' ) ? admin_url( $destination ) : admin_url( 'admin.php?page=' . rawurlencode( $destination ) );
	}
	/**
	 * Resolves the dedicated navigation meta capability through original authority.
	 *
	 * No role receives this capability. Registration checks use the captured row;
	 * direct requests repeat the original check for the actual destination. Core's
	 * existing "exist" primitive is returned only after that original check passes.
	 *
	 * @since 1.0.0
	 * @param array  $caps Previous required primitives.
	 * @param string $cap Requested capability.
	 * @param int    $user_id Actual account.
	 * @param array  $args Optional stable destination identity.
	 * @return array Required core primitives or an unconditional denial.
	 */
	public function scst_map_navigation_capability( $caps, $cap, $user_id, $args ) {
		if ( 'scst_navigation_access' !== $cap || in_array( 'do_not_allow', $caps, true ) ) {
			return $caps;
		}
		global $plugin_page, $pagenow, $typenow, $taxnow;
		$rows = array();
		if ( null !== $this->scst_capability_context ) {
			$rows[] = $this->scst_capability_context;
		} elseif ( isset( $args[0] ) ) {
			$row = $this->scst_visible[ $args[0] ] ?? $this->scst_inventory[ $args[0] ] ?? null;
			if ( null === $row ) {
				return array( 'do_not_allow' );
			}
			$rows[] = $row;
		} elseif ( isset( $plugin_page ) && str_starts_with( $plugin_page, 'scst-nav-' ) ) {
			$id = substr( $plugin_page, strlen( 'scst-nav-' ) );
			if ( ! isset( $this->scst_visible[ $id ] ) ) {
				return array( 'do_not_allow' );
			}
			$rows[] = $this->scst_visible[ $id ];
		} else {
			foreach ( $this->scst_inventory as $row ) {
				$ref   = $row['screen'];
				$match = isset( $plugin_page ) ? $plugin_page === $row['slug'] && '' !== $ref['hook'] : $pagenow === $ref['script'] && '' === $ref['page'];
				if ( $match && in_array( $pagenow, array( 'edit.php', 'post-new.php', 'post.php' ), true ) ) {
					$match = ( $typenow ? $typenow : 'post' ) === $ref['post_type'];
				}
				if ( $match && in_array( $pagenow, array( 'edit-tags.php', 'term.php' ), true ) ) {
					$match = $taxnow === $ref['taxonomy'] && ( $typenow ? $typenow : 'post' ) === $ref['post_type'];
				}
				if ( $match ) {
					$rows[] = $row;
				}
			}
		}
		$settings   = $this->scst_effective( $user_id );
		$authorized = array() === $rows;
		foreach ( $rows as $row ) {
			if ( 'scst_navigation_access' === $row['capability'] || ( ! $row['protected'] && 'deny' === ( $settings['menu'][ $row['id'] ]['visibility'] ?? 'inherit' ) ) ) {
				return array( 'do_not_allow' );
			}
			$authorized = $authorized || $this->scst_has_capability( $user_id, $row['capability'] );
			if ( isset( $row['custom'] ) && ( ! $this->scst_audience( $row['custom']['audience'], $user_id ) || ( '' !== $row['source'] && ! $this->scst_can_access_destination( $row['source'], $user_id ) ) ) ) {
				return array( 'do_not_allow' );
			}
		}
		// Every displayed alias was already filtered by its own original capability.
		return $authorized && 0 < $user_id ? array( 'exist' ) : array( 'do_not_allow' );
	}

	/**
	 * Renders only validated icon markup for child links and owned toolbar nodes.
	 *
	 * @since 1.0.0
	 * @param string $icon Resolved Dashicon or local raster URL.
	 * @param bool   $toolbar Whether toolbar dimensions apply.
	 * @return string Escaped decorative icon markup.
	 */
	private function scst_icon_html( $icon, $toolbar ) {
		$class = $toolbar ? 'scst-navigation-bar-icon' : 'scst-navigation-submenu-icon';
		if ( str_starts_with( $icon, 'dashicons-' ) ) {
			return '<span class="dashicons ' . esc_attr( $class . ' ' . $icon ) . '" aria-hidden="true"></span>';
		}
		return '' !== $icon ? '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $icon ) . '" alt="">' : '';
	}

	/**
	 * Displays a recoverable error if an owned redirect could not send headers.
	 *
	 * @since 1.0.0
	 */
	public function scst_render_custom_fallback() {
		wp_die(
			esc_html__( 'This link could not be opened. Return to the previous page and try again.', 'studiocrest' ),
			esc_html__( 'Link unavailable', 'studiocrest' ),
			array(
				'response'  => 400,
				'back_link' => true,
			)
		);
	}

	/**
	 * Builds one account's output independently of the current actor's display.
	 *
	 * A native parent can remain a container for a permitted child even when its
	 * own destination capability fails. That container points only to the child.
	 *
	 * @since 1.0.0
	 * @param int   $user_id Actual account.
	 * @param array $settings Resolved navigation for that account.
	 * @return array Visible, permitted destination rows.
	 */
	private function scst_resolved_rows( $user_id, $settings ) {
		$rows = array();
		foreach ( $this->scst_inventory as $id => $row ) {
			$policy = $row['protected'] ? array() : ( $settings['menu'][ $id ] ?? array() );
			if ( ! $this->scst_has_capability( $user_id, $row['capability'] ) || in_array( $policy['visibility'] ?? 'inherit', array( 'hide', 'deny' ), true ) ) {
				continue;
			}
			$row['label']    = '' !== ( $policy['label'] ?? '' ) ? $this->scst_label( $policy['label'] ) : $row['label'];
			$row['parent']   = 'inherit' !== ( $policy['parent'] ?? 'inherit' ) ? $policy['parent'] : $row['parent'];
			$row['position'] = (float) ( $policy['position'] ?? $row['position'] );
			$row['icon']     = $this->scst_icon( $policy['icon'] ?? array(), $row['icon'] );
			$rows[ $id ]     = $row;
		}
		$rows = $this->scst_add_custom_rows( $rows, $settings['custom_items'] ?? array(), $user_id );
		foreach ( $rows as $child ) {
			$parent_key = $child['parent'];
			$original   = $this->scst_inventory[ $parent_key ] ?? null;
			if ( '' === $parent_key || isset( $rows[ $parent_key ] ) || null === $original || '' !== $original['parent'] || $this->scst_has_capability( $user_id, $original['capability'] ) || in_array( $settings['menu'][ $parent_key ]['visibility'] ?? 'inherit', array( 'hide', 'deny' ), true ) ) {
				continue;
			}
			$container                        = $original;
			$container['original_capability'] = $original['capability'];
			$container['capability']          = $child['capability'];
			$container['slug']                = $child['slug'];
			$container['screen']              = $child['screen'];
			$container['container_source']    = $child['id'];
			$rows[ $parent_key ]              = $container;
		}
		// Remove descendants of hidden parents, preserving explicitly reparented rows.
		do {
			$removed = false;
			foreach ( $rows as $id => $row ) {
				if ( '' !== $row['parent'] && ! isset( $rows[ $row['parent'] ] ) ) {
					unset( $rows[ $id ] );
					$removed = true;
				}
			}
		} while ( $removed );
		uasort( $rows, array( $this, 'scst_compare_position' ) );
		return $rows;
	}
}
