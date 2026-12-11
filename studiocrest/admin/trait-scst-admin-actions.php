<?php
/**
 * Qualified native requests, typed sparse proposals and revisioned saves.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps browser representations separate from authorized domain persistence.
 *
 * @since 1.0.0
 */
trait SCST_Admin_Actions {
	/**
	 * Reads a scalar selector from original unslashed SAPI input.
	 *
	 * @since 1.0.0
	 * @param string $key Exact selector name.
	 * @param string $fallback Optional. Missing-value fallback. Default empty.
	 * @return string Sanitized scalar selector.
	 */
	private function scst_input_text( $key, $fallback = '' ) {
		$value = filter_input( INPUT_POST, $key, FILTER_UNSAFE_RAW );
		if ( null === $value ) {
			$value = filter_input( INPUT_GET, $key, FILTER_UNSAFE_RAW );
		}
		return is_string( $value ) ? sanitize_text_field( $value ) : $fallback;
	}

	/**
	 * Qualifies only exact local shell pages the intended account can view.
	 *
	 * @since 1.0.0
	 * @param bool   $allowed Earlier registered-destination decision.
	 * @param string $url Safe local URL supplied by Login.
	 * @param int    $user_id Actual account being redirected.
	 * @return bool Earlier decision or exact shell authorization.
	 */
	public function scst_qualify_redirect( $allowed, $url, $user_id ) {
		$parts = wp_parse_url( $url );
		$admin = wp_parse_url( admin_url( 'admin.php' ) );
		if ( ! is_array( $parts ) || ! is_array( $admin ) || ( $parts['path'] ?? '' ) !== ( $admin['path'] ?? '' ) || strtolower( $parts['host'] ?? '' ) !== strtolower( $admin['host'] ?? '' ) || ( $parts['port'] ?? null ) !== ( $admin['port'] ?? null ) ) {
			return $allowed;
		}
		$query = array();
		wp_parse_str( $parts['query'] ?? '', $query );
		foreach ( $this->scst_navigation() as $page => $label ) {
			if ( 'support' !== $page && ( $query['page'] ?? '' ) === ( 'branding' === $page ? 'studiocrest' : 'studiocrest-' . $page ) ) {
				return $this->scst_can_view( $user_id );
			}
		}
		return $allowed;
	}

	/**
	 * Qualifies the requested layer and actual local subject.
	 *
	 * @since 1.0.0
	 * @return array|WP_Error Editing layer/subject or rejection.
	 */
	private function scst_scope() {
		return $this->scst_qualify_scope( $this->scst_input_text( 'scst_scope', 'global' ), $this->scst_input_text( 'scst_subject' ) );
	}

	/**
	 * Applies the same local subject and authority policy to both scope selectors.
	 *
	 * @since 1.0.0
	 * @param string $layer Exact selected layer.
	 * @param string $subject Local role slug or account ID.
	 * @param string $layer_path Optional. Layer error path. Default scst_scope.
	 * @param string $subject_path Optional. Subject error path. Default scst_subject.
	 * @return array|WP_Error Qualified layer and subject or rejection.
	 */
	private function scst_qualify_scope( $layer, $subject, $layer_path = 'scst_scope', $subject_path = 'scst_subject' ) {
		if ( ! in_array( $layer, array( 'global', 'role', 'user' ), true ) || ( 'global' !== $layer && ! $this->scst_authorization->scst_can_manage( 'protected' ) ) ) {
			return $this->scst_form_error( $layer_path, 'scst_scope_forbidden' );
		}
		if ( 'role' === $layer && ! wp_roles()->is_role( $subject ) ) {
			return new WP_Error( 'scst_role_required', __( 'Choose an existing role.', 'studiocrest' ), array( 'path' => $subject_path ) );
		}
		if ( 'user' === $layer && ( ! ctype_digit( $subject ) || 1 > (int) $subject || (string) (int) $subject !== $subject || ! get_userdata( (int) $subject ) || ! current_user_can( 'edit_user', (int) $subject ) ) ) {
			return new WP_Error( 'scst_user_required', __( 'Choose an account you can manage.', 'studiocrest' ), array( 'path' => $subject_path ) );
		}
		return array(
			'layer'   => $layer,
			'subject' => 'user' === $layer ? (int) $subject : ( 'global' === $layer ? '' : $subject ),
		);
	}

	/**
	 * Qualifies an optional POST-only destination after saving the current layer.
	 *
	 * @since 1.0.0
	 * @param array $current Qualified current editing scope.
	 * @return array|WP_Error Current or next qualified scope, or rejection.
	 */
	private function scst_next_scope( array $current ) {
		$layer   = filter_input( INPUT_POST, 'scst_next_scope', FILTER_UNSAFE_RAW );
		$subject = filter_input( INPUT_POST, 'scst_next_subject', FILTER_UNSAFE_RAW );
		if ( null === $layer && null === $subject ) {
			return $current;
		}
		if ( ! is_string( $layer ) || ! is_string( $subject ) ) {
			return $this->scst_form_error( 'scst_next_scope', 'scst_scope_forbidden' );
		}
		return $this->scst_qualify_scope( sanitize_text_field( $layer ), sanitize_text_field( $subject ), 'scst_next_scope', 'scst_next_subject' );
	}

	/**
	 * Selects trusted page roots without relaxing descendant permissions.
	 *
	 * @since 1.0.0
	 * @param string $page Actual settings destination.
	 * @param string $layer Global, role or user.
	 * @return array Eligible definitions keyed by canonical path.
	 */
	private function scst_fields( $page, $layer ) {
		$fields = array();
		if ( 'profiles' === $page && 'global' === $layer ) {
			return $fields;
		}
		foreach ( scst_get_field_definitions() as $path => $definition ) {
			if ( ( $definition['page'] ?? '' ) !== $page && 'profiles' !== $page ) {
				continue;
			}
			if ( 'global' !== $layer && ( ! str_starts_with( $path, 'global.' ) || true !== ( $definition[ 'role' === $layer ? 'profile' : 'user' ] ?? false ) ) ) {
				continue;
			}
			if ( $this->scst_definition_allowed( $definition, $layer ) ) {
				$fields[ $path ] = $definition;
			}
		}
		return $fields;
	}

	/**
	 * Builds a field-local recoverable form error without exposing values.
	 *
	 * @since 1.0.0
	 * @param string $path Actual invalid control path.
	 * @param string $code Optional. Machine error code. Default scst_invalid_form.
	 * @return WP_Error Rejection with the focusable control identity.
	 */
	private function scst_form_error( $path, $code = 'scst_invalid_form' ) {
		return new WP_Error( $code, __( 'This change is invalid or is not permitted. Review the indicated setting.', 'studiocrest' ), array( 'path' => $path ) );
	}

	/**
	 * Enforces declared management, code and layer authority.
	 *
	 * @since 1.0.0
	 * @param array  $definition Trusted field metadata.
	 * @param string $layer Qualified editing layer.
	 * @return bool Whether this definition may be changed.
	 */
	private function scst_definition_allowed( array $definition, $layer ) {
		$type = $definition['type'] ?? '';
		if ( ! $this->scst_authorization->scst_can_manage( $definition['permission'] ?? 'manage' ) || ( 'css' === $type && ! $this->scst_authorization->scst_can_manage( 'css' ) ) || ( 'javascript' === $type && ! $this->scst_authorization->scst_can_manage( 'unfiltered' ) ) ) {
			return false;
		}
		return 'global' === $layer || true === ( $definition[ 'role' === $layer ? 'profile' : 'user' ] ?? true );
	}

	/**
	 * Expands only declared structural reference and object children.
	 *
	 * @since 1.0.0
	 * @param array $definition Trusted metadata.
	 * @param array $value Submitted object used only for its discriminator.
	 * @return array Named child definitions.
	 */
	private function scst_form_properties( array $definition, array $value ) {
		$type       = $definition['type'] ?? '';
		$properties = $definition['properties'] ?? array();
		if ( 'media' === $type ) {
			$properties = array(
				'id'   => array( 'type' => 'integer' ),
				'url'  => array( 'type' => 'url' ),
				'mime' => array( 'type' => 'string' ),
				'file' => array( 'type' => 'string' ),
			);
		} elseif ( 'icon' === $type ) {
			$properties = array(
				'type'  => array( 'type' => 'string' ),
				'name'  => array( 'type' => 'string' ),
				'media' => array( 'type' => 'media' ),
			);
		} elseif ( 'source' === $type ) {
			$properties = array( 'post_id' => array( 'type' => 'integer' ) );
		}
		if ( isset( $definition['discriminator'], $definition['variants'] ) ) {
			$variant = $value[ $definition['discriminator'] ] ?? null;
			if ( is_string( $variant ) && isset( $definition['variants'][ $variant ] ) ) {
				$properties = array_merge( $properties, $definition['variants'][ $variant ] );
			}
		}
		return $properties;
	}

	/**
	 * Places registered roots in a synthetic object for the shared decoder.
	 *
	 * @since 1.0.0
	 * @param array $fields Trusted eligible full-path field map.
	 * @return array Structural definition with no defaults to fill.
	 */
	private function scst_form_schema( array $fields ) {
		$root = array(
			'type'       => 'object',
			'properties' => array(),
		);
		foreach ( $fields as $path => $definition ) {
			$node  =& $root;
			$parts = explode( '.', $path );
			$last  = array_pop( $parts );
			foreach ( $parts as $part ) {
				if ( ! isset( $node['properties'][ $part ] ) ) {
					$node['properties'][ $part ] = array(
						'type'       => 'object',
						'properties' => array(),
					);
				}
				$node =& $node['properties'][ $part ];
			}
			$node['properties'][ $last ] = $definition;
			unset( $node );
		}
		return $root;
	}

	/**
	 * Checks literal map keys before renaming native safe row identities.
	 *
	 * @since 1.0.0
	 * @param mixed $key Proposed literal map key.
	 * @param array $definition Trusted map definition.
	 * @return bool Whether the key meets the actual declared constraints.
	 */
	private function scst_map_key_allowed( $key, array $definition ) {
		if ( ! is_string( $key ) || '' === $key || 190 < strlen( $key ) || preg_match( '/[\x00-\x20\x7f\[\]]/', $key ) ) {
			return false;
		}
		$keys = $definition['keys'] ?? array();
		return ( ! isset( $keys['options'] ) || in_array( $key, $keys['options'], true ) ) && ( ! isset( $keys['pattern'] ) || 1 === preg_match( $keys['pattern'], $key ) );
	}

	/**
	 * Recognizes the bounded specialized navigation row inheritance contract.
	 *
	 * @since 1.0.0
	 * @param string $path Rendered exact path.
	 * @param array  $current Current-layer sparse document.
	 * @return bool Whether its row already exists locally or in saved global data.
	 */
	private function scst_navigation_inherit( $path, array $current ) {
		if ( ! preg_match( '/^(global[.]navigation[.](?:menu|custom_items|toolbar[.]nodes|toolbar[.]custom))[.]([a-zA-Z0-9_-]+)[.]/D', $path, $match ) ) {
			return false;
		}
		$stored = $this->scst_repository->scst_get_config();
		foreach ( array( $current, $stored ) as $document ) {
			$rows = SCST_Schema::scst_get_path( $document, $match[1], array() );
			if ( is_array( $rows ) && array_key_exists( $match[2], $rows ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Normalizes markers, ordered rows and nested map keys before decoding.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Native submitted value.
	 * @param array  $definition Trusted node metadata.
	 * @param string $path Exact rendered node identity.
	 * @param array  $markers Remaining trusted-shape marker tables, modified in place.
	 * @param array  $state Layer, current document, removals and replacement paths.
	 * @param array  $segments Actual structural keys before any literal map dots.
	 * @param bool   $inside_collection Optional. Whether a collection encloses this node. Default false.
	 * @param bool   $inside_list Optional. Whether an ordered list encloses this node. Default false.
	 * @return mixed|WP_Error Normalized native value or rejection.
	 */
	private function scst_normalize_node( $value, array $definition, $path, array &$markers, array &$state, array $segments, $inside_collection = false, $inside_list = false ) {
		if ( ! $this->scst_definition_allowed( $definition, $state['layer'] ) ) {
			return $this->scst_form_error( $path, 'scst_field_forbidden' );
		}
		$type       = $definition['type'] ?? '';
		$collection = in_array( $type, array( 'list', 'map', 'roles', 'users' ), true );
		if ( isset( $markers['inherit'][ $path ] ) ) {
			if ( '1' !== $markers['inherit'][ $path ] || 'global' === $state['layer'] || 'object' === $type || $inside_list || ( $inside_collection && ! $this->scst_navigation_inherit( $path, $state['current'] ) ) ) {
				return $this->scst_form_error( $path );
			}
			unset( $markers['inherit'][ $path ] );
			if ( isset( $markers['empty'][ $path ] ) ) {
				return $this->scst_form_error( $path );
			}
			$state['inherit'][] = $segments;
			return null;
		}
		if ( isset( $markers['empty'][ $path ] ) ) {
			if ( ! $collection || '1' !== $markers['empty'][ $path ] ) {
				return $this->scst_form_error( $path );
			}
			unset( $markers['empty'][ $path ] );
			$state['replace'][ wp_json_encode( $segments ) ] = true;
			if ( null === $value ) {
				$value = array();
			}
		}
		if ( ! in_array( $type, array( 'object', 'list', 'map', 'roles', 'users', 'media', 'icon', 'source' ), true ) ) {
			return $value;
		}
		if ( null === $value && $this->scst_marker_below( $markers, $path ) && in_array( $type, array( 'object', 'map' ), true ) ) {
			$value = array();
		}
		if ( ! is_array( $value ) ) {
			return $this->scst_form_error( $path );
		}
		$properties = $this->scst_form_properties( $definition, $value );
		$keys       = array_keys( $value );
		if ( 'object' === $type ) {
			foreach ( $properties as $key => $child ) {
				$child_path = '' === $path ? $key : $path . '.' . $key;
				if ( isset( $markers['inherit'][ $child_path ] ) || isset( $markers['empty'][ $child_path ] ) || $this->scst_marker_below( $markers, $child_path ) ) {
					$keys[] = $key;
				}
			}
		}
		if ( 'map' === $type ) {
			foreach ( array_keys( $markers['inherit'] ) as $marked ) {
				if ( str_starts_with( $marked, $path . '.' ) ) {
					$tail   = substr( $marked, strlen( $path ) + 1 );
					$keys[] = explode( '.', $tail )[0];
				}
			}
		}
		$table = $markers['map_keys'][ $path ] ?? array();
		if ( 'map' === $type && isset( $markers['map_keys'][ $path ] ) ) {
			if ( ! is_array( $table ) || array_diff( array_keys( $table ), array_keys( $value ) ) || array_diff( array_keys( $value ), array_keys( $table ) ) ) {
				return $this->scst_form_error( $path );
			}
			unset( $markers['map_keys'][ $path ] );
		}
		$result = array();
		foreach ( array_unique( $keys ) as $key ) {
			$child_path = '' === $path ? (string) $key : $path . '.' . $key;
			$literal    = 'map' === $type && array_key_exists( $key, $table ) ? $table[ $key ] : $key;
			if ( 'map' === $type && ( ( ! is_string( $literal ) && ! is_int( $literal ) ) || ! $this->scst_map_key_allowed( (string) $literal, $definition ) || array_key_exists( $literal, $result ) ) ) {
				return $this->scst_form_error( $child_path );
			}
			if ( in_array( $type, array( 'object', 'media', 'icon', 'source' ), true ) ) {
				if ( ! isset( $properties[ $key ] ) ) {
					return $this->scst_form_error( $child_path );
				}
				$child = $properties[ $key ];
			} elseif ( in_array( $type, array( 'roles', 'users' ), true ) ) {
				$child = array( 'type' => 'users' === $type ? 'integer' : 'string' );
			} else {
				$child = 'list' === $type ? ( $definition['items'] ?? array() ) : ( $definition['values'] ?? array() );
			}
			foreach ( array( 'profile', 'user' ) as $eligibility ) {
				$child[ $eligibility ] = $child[ $eligibility ] ?? ( $definition[ $eligibility ] ?? true );
			}
			$child_segments = array_merge( $segments, array( $literal ) );
			$inherited      = isset( $markers['inherit'][ $child_path ] );
			$normalized     = $this->scst_normalize_node( $value[ $key ] ?? ( in_array( $child['type'] ?? '', array( 'object', 'map' ), true ) ? array() : null ), $child, $child_path, $markers, $state, $child_segments, $inside_collection || $collection, $inside_list || in_array( $type, array( 'list', 'roles', 'users' ), true ) );
			if ( is_wp_error( $normalized ) ) {
				return $normalized;
			}
			if ( ! $inherited && ( null !== $normalized || ( array_key_exists( $key, $value ) && null === $value[ $key ] && true === ( $child['nullable'] ?? false ) ) ) ) {
				$result[ $literal ] = $normalized;
			}
		}
		return in_array( $type, array( 'list', 'roles', 'users' ), true ) ? array_values( $result ) : $result;
	}

	/**
	 * Finds marker-only descendants of a declared object property.
	 *
	 * @since 1.0.0
	 * @param array  $markers Remaining marker tables.
	 * @param string $path Trusted object path.
	 * @return bool Whether a native child needs normalization despite omitted values.
	 */
	private function scst_marker_below( array $markers, $path ) {
		foreach ( array( 'inherit', 'empty' ) as $kind ) {
			foreach ( array_keys( $markers[ $kind ] ) as $marked ) {
				if ( str_starts_with( $marked, $path . '.' ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Merges submitted authorized leaves while retaining omitted object children.
	 *
	 * @since 1.0.0
	 * @param mixed  $old Existing local value.
	 * @param mixed  $value Submitted normalized or typed value.
	 * @param array  $definition Trusted structure.
	 * @param array  $replace Paths explicitly submitted as complete map row sets.
	 * @param string $path Optional. Canonical traversal path. Default empty.
	 * @param array  $segments Optional. Structural traversal keys. Default empty.
	 * @return mixed Proposed value with hidden children retained.
	 */
	private function scst_merge_submission( $old, $value, array $definition, array $replace, $path = '', array $segments = array() ) {
		$type = $definition['type'] ?? '';
		if ( ! is_array( $value ) || ! in_array( $type, array( 'object', 'map', 'list', 'media', 'icon', 'source' ), true ) ) {
			return $value;
		}
		$old        = is_array( $old ) ? $old : array();
		$properties = $this->scst_form_properties( $definition, $value );
		$result     = 'list' === $type || ( 'map' === $type && isset( $replace[ wp_json_encode( $segments ) ] ) ) ? array() : $old;
		foreach ( $value as $key => $item ) {
			$child = $properties[ $key ] ?? ( 'list' === $type ? ( $definition['items'] ?? array() ) : ( $definition['values'] ?? array() ) );
			$prior = $old[ $key ] ?? null;
			if ( 'list' === $type && is_array( $item ) && isset( $item['id'] ) ) {
				$prior = null;
				foreach ( $old as $old_item ) {
					if ( is_array( $old_item ) && ( $old_item['id'] ?? null ) === $item['id'] ) {
						$prior = $old_item;
						break;
					}
				}
			}
			$child_path     = '' === $path ? (string) $key : $path . '.' . $key;
			$result[ $key ] = $this->scst_merge_submission( $prior, $item, $child, $replace, $child_path, array_merge( $segments, array( $key ) ) );
		}
		return $result;
	}

	/**
	 * Removes one inherited structural key and prunes empty object containers.
	 *
	 * @since 1.0.0
	 * @param array $values Current-layer document changed in place.
	 * @param array $segments Exact structural keys, including literal map identities.
	 */
	private function scst_unset_segments( array &$values, array $segments ) {
		$key = array_shift( $segments );
		if ( array() === $segments ) {
			unset( $values[ $key ] );
			return;
		}
		if ( isset( $values[ $key ] ) && is_array( $values[ $key ] ) ) {
			$this->scst_unset_segments( $values[ $key ], $segments );
			if ( array() === $values[ $key ] ) {
				unset( $values[ $key ] );
			}
		}
	}

	/**
	 * Applies only existing owned navigation row deletions.
	 *
	 * @since 1.0.0
	 * @param array $document Current proposal changed in place.
	 * @param array $current Previously saved local document.
	 * @param array $remove Exact removal markers.
	 * @param array $fields Authorized page roots.
	 * @return true|WP_Error Applied deletions or rejection.
	 */
	private function scst_remove_owned_rows( array &$document, array $current, array $remove, array $fields ) {
		if ( array() !== $remove && ! isset( $fields['global.navigation'] ) ) {
			return $this->scst_form_error( 'global.navigation' );
		}
		foreach ( $remove as $path => $flag ) {
			if ( '1' !== $flag || ! preg_match( '/^global[.]navigation[.](custom_items|toolbar[.]custom)[.](scst_custom_[a-zA-Z0-9_-]+)$/D', $path, $match ) ) {
				return $this->scst_form_error( $path );
			}
			$collection = 'global.navigation.' . $match[1];
			$rows       = SCST_Schema::scst_get_path( $current, $collection, array() );
			if ( ! is_array( $rows ) || ! array_key_exists( $match[2], $rows ) ) {
				return $this->scst_form_error( $path );
			}
			$this->scst_unset_segments( $document, explode( '.', $path ) );
		}
		return true;
	}

	/**
	 * Checks changed and removed descendants before a compound replacement.
	 *
	 * @since 1.0.0
	 * @param mixed  $old Previously saved local value.
	 * @param mixed  $value Proposed local value, null when removed.
	 * @param array  $definition Trusted compound metadata.
	 * @param string $layer Actual editing layer.
	 * @param string $path Optional. Exact field identity. Default empty.
	 * @return true|WP_Error Permission decision for all actual changes.
	 */
	private function scst_check_submission_changes( $old, $value, array $definition, $layer, $path = '' ) {
		if ( $old === $value ) {
			return true;
		}
		if ( ! $this->scst_definition_allowed( $definition, $layer ) || ( str_starts_with( $path, 'global.navigation.' ) && str_ends_with( $path, '.visibility' ) && ( 'deny' === $old || 'deny' === $value ) && ! $this->scst_authorization->scst_can_manage( 'deny' ) ) ) {
			return $this->scst_form_error( $path, 'scst_field_forbidden' );
		}
		if ( ! is_array( $old ) && ! is_array( $value ) ) {
			return true;
		}
		$old        = is_array( $old ) ? $old : array();
		$value      = is_array( $value ) ? $value : array();
		$properties = array_merge( $this->scst_form_properties( $definition, $old ), $this->scst_form_properties( $definition, $value ) );
		foreach ( array_unique( array_merge( array_keys( $old ), array_keys( $value ) ) ) as $key ) {
			$before = $old[ $key ] ?? null;
			$after  = $value[ $key ] ?? null;
			if ( $before === $after ) {
				continue;
			}
			$child = $properties[ $key ] ?? ( $definition['items'] ?? ( $definition['values'] ?? null ) );
			if ( ! is_array( $child ) ) {
				if ( in_array( $definition['type'] ?? '', array( 'roles', 'users' ), true ) ) {
					continue;
				}
				return $this->scst_form_error( '' === $path ? (string) $key : $path . '.' . $key );
			}
			foreach ( array( 'profile', 'user' ) as $eligibility ) {
				$child[ $eligibility ] = $child[ $eligibility ] ?? ( $definition[ $eligibility ] ?? true );
			}
			$checked = $this->scst_check_submission_changes( $before, $after, $child, $layer, '' === $path ? (string) $key : $path . '.' . $key );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
		}
		return true;
	}

	/**
	 * Keeps rejected map names visible without accepting them for persistence.
	 *
	 * @since 1.0.0
	 * @param array  $values Original native values.
	 * @param array  $tables Submitted map-name tables used only for redisplay.
	 * @param string $path Optional. Rendered traversal path. Default empty.
	 * @return array Redisplay values with deepest maps renamed first.
	 */
	private function scst_remap_proposal( array $values, array $tables, $path = '' ) {
		$result = array();
		foreach ( $values as $key => $value ) {
			$child_path = '' === $path ? (string) $key : $path . '.' . $key;
			$literal    = is_array( $tables[ $path ] ?? null ) ? ( $tables[ $path ][ $key ] ?? $key ) : $key;
			if ( ( ! is_string( $literal ) && ! is_int( $literal ) ) || array_key_exists( $literal, $result ) ) {
				$literal = $key;
			}
			$result[ $literal ] = is_array( $value ) ? $this->scst_remap_proposal( $value, $tables, $child_path ) : $value;
		}
		return $result;
	}

	/**
	 * Prepares a sparse authorized document before repository validation and CAS.
	 *
	 * @since 1.0.0
	 * @param array  $values Original unslashed native values.
	 * @param array  $markers Inherit, empty, remove and map_keys tables.
	 * @param array  $current Current layer global patch and saved redirects.
	 * @param array  $fields Trusted eligible current-page definitions.
	 * @param string $layer Qualified global, role or user layer.
	 * @return array|WP_Error Typed merged proposal or focusable rejection.
	 */
	private function scst_prepare_submission( array $values, array $markers, array $current, array $fields, $layer ) {
		$schema                        = $this->scst_form_schema( $fields );
		$display                       = $this->scst_remap_proposal( $values, is_array( $markers['map_keys'] ?? null ) ? $markers['map_keys'] : array() );
		$this->scst_proposal           = $this->scst_merge_submission( $current, $display, $schema, array() )['global'] ?? $current['global'];
		$this->scst_proposal_redirects = $display['redirects'] ?? $current['redirects'];
		foreach ( array( 'inherit', 'empty', 'remove', 'map_keys' ) as $kind ) {
			if ( ! is_array( $markers[ $kind ] ?? null ) ) {
				return $this->scst_form_error( 'scst_' . $kind );
			}
		}
		$state      = array(
			'layer'   => $layer,
			'current' => $current,
			'inherit' => array(),
			'replace' => array(),
		);
		$normalized = $this->scst_normalize_node( $values, $schema, '', $markers, $state, array() );
		if ( is_wp_error( $normalized ) ) {
			return $normalized;
		}
		foreach ( array( 'inherit', 'empty', 'map_keys' ) as $kind ) {
			if ( array() !== $markers[ $kind ] ) {
				return $this->scst_form_error( (string) array_key_first( $markers[ $kind ] ) );
			}
		}
		$proposal = $this->scst_merge_submission( $current, $normalized, $schema, $state['replace'] );
		foreach ( $state['inherit'] as $segments ) {
			$this->scst_unset_segments( $proposal, $segments );
		}
		$removed                       = $this->scst_remove_owned_rows( $proposal, $current, $markers['remove'], $fields );
		$this->scst_proposal           = $proposal['global'] ?? array();
		$this->scst_proposal_redirects = $proposal['redirects'] ?? $current['redirects'];
		if ( is_wp_error( $removed ) ) {
			return $removed;
		}
		$decoded = array();
		foreach ( $normalized as $section => $value ) {
			$checked = $this->scst_repository->scst_get_schema()->scst_decode_value( $value, $schema['properties'][ $section ], $section );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
			$decoded[ $section ] = $checked;
		}
		$result = $this->scst_merge_submission( $current, $decoded, $schema, $state['replace'] );
		foreach ( $state['inherit'] as $segments ) {
			$this->scst_unset_segments( $result, $segments );
		}
		$removed = $this->scst_remove_owned_rows( $result, $current, $markers['remove'], $fields );
		if ( is_wp_error( $removed ) ) {
			return $removed;
		}
		$this->scst_proposal           = $result['global'] ?? array();
		$this->scst_proposal_redirects = $result['redirects'] ?? $current['redirects'];
		$permission                    = $this->scst_check_submission_changes( $current, $result, $schema, $layer );
		return is_wp_error( $permission ) ? $permission : $result;
	}

	/**
	 * Reads an original unslashed POST array without consulting mutated globals.
	 *
	 * @since 1.0.0
	 * @param string $name Exact top-level POST key.
	 * @return array|WP_Error Submitted array, absent empty array or invalid shape.
	 */
	private function scst_post_array( $name ) {
		$value = filter_input( INPUT_POST, $name, FILTER_UNSAFE_RAW, FILTER_REQUIRE_ARRAY );
		return null === $value ? array() : ( is_array( $value ) ? $value : $this->scst_form_error( $name ) );
	}

	/**
	 * Restores only the five native settings families from one bounded transport.
	 *
	 * @since 1.0.0
	 * @param mixed $packed Optional JSON containing ordered native name/value pairs.
	 * @param array $raw Native PHP-parsed settings families.
	 * @param mixed $complete End-of-form completion marker.
	 * @param bool  $raw_present Whether any raw settings family was submitted.
	 * @return array|WP_Error Complete native families or an actionable rejection.
	 */
	private function scst_decode_settings_transport( $packed, array $raw, $complete, $raw_present ) {
		$error = new WP_Error( 'scst_incomplete_request', __( 'This settings request is incomplete or too large. Nothing was saved. Reload the page and try again with JavaScript enabled. Reduce large custom content if needed.', 'studiocrest' ), array( 'path' => 'scst_payload' ) );
		if ( '1' !== $complete ) {
			return $error;
		}
		if ( null === $packed ) {
			foreach ( $raw as $value ) {
				if ( is_wp_error( $value ) ) {
					return $value;
				}
			}
			return $raw;
		}
		// Two MiB and 10,000 ordered controls accommodate this editor without unbounded parsing.
		if ( $raw_present || ! is_string( $packed ) || strlen( $packed ) > 2097152 ) {
			return $error;
		}
		try {
			$pairs = json_decode( $packed, false, 4, JSON_THROW_ON_ERROR );
		} catch ( JsonException $exception ) {
			return $error;
		}
		if ( ! is_array( $pairs ) || ! array_is_list( $pairs ) || count( $pairs ) > 10000 ) {
			return $error;
		}
		$result = array_fill_keys( array( 'scst_values', 'scst_inherit', 'scst_empty', 'scst_remove', 'scst_map_keys' ), array() );
		foreach ( $pairs as $pair ) {
			if ( ! is_array( $pair ) || array_keys( $pair ) !== array( 0, 1 ) || ! is_string( $pair[0] ) || ! is_string( $pair[1] ) || strlen( $pair[0] ) > 2048 || ! preg_match( '/^(scst_values|scst_inherit|scst_empty|scst_remove|scst_map_keys)((?:\[[a-zA-Z0-9_.?=&%+\/-]+\])+(?:\[\])?)$/D', $pair[0], $match ) ) {
				return $error;
			}
			preg_match_all( '/\[([^\[\]]*)\]/', $match[2], $segments );
			$segments = $segments[1];
			if ( count( $segments ) > 32 ) {
				return $error;
			}
			$cursor =& $result[ $match[1] ];
			foreach ( $segments as $index => $segment ) {
				$last = count( $segments ) - 1 === $index;
				if ( ! is_array( $cursor ) ) {
					return $error;
				}
				if ( '' === $segment ) {
					$cursor[] = $pair[1];
				} elseif ( $last ) {
					if ( isset( $cursor[ $segment ] ) && is_array( $cursor[ $segment ] ) ) {
						return $error;
					}
					$cursor[ $segment ] = $pair[1];
				} else {
					if ( ! array_key_exists( $segment, $cursor ) ) {
						$cursor[ $segment ] = array();
					}
					$cursor =& $cursor[ $segment ];
				}
			}
			unset( $cursor );
		}
		return $result;
	}

	/**
	 * Saves only this page's submitted leaves with their original revision.
	 *
	 * @since 1.0.0
	 */
	public function scst_save() {
		$page   = $this->scst_current_page();
		$action = filter_input( INPUT_POST, 'scst_action', FILTER_UNSAFE_RAW );
		if ( '' === $page || 'save' !== $action ) {
			return;
		}
		if ( ! $this->scst_can_view() ) {
			wp_die( esc_html__( 'You cannot manage these settings.', 'studiocrest' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'scst_save_settings', 'scst_nonce' );
		$scope = $this->scst_scope();
		if ( is_wp_error( $scope ) ) {
			$this->scst_error = $scope;
			return;
		}
		$revision                     = filter_input( INPUT_POST, 'scst_revision', FILTER_UNSAFE_RAW );
		$this->scst_proposal_revision = is_string( $revision ) ? $revision : '';
		$config                       = $this->scst_repository->scst_get_config();
		$override                     = 'user' === $scope['layer'] ? $this->scst_repository->scst_get_user_override( $scope['subject'] ) : array( 'patch' => array() );
		$patch                        = 'user' === $scope['layer'] ? $override['patch'] : ( 'role' === $scope['layer'] ? ( $config['role_profiles'][ $scope['subject'] ]['patch'] ?? array() ) : $config['global'] );
		$current                      = array(
			'global'    => $patch,
			'redirects' => $config['redirects'],
		);
		$raw                          = array();
		$raw_present                  = false;
		foreach ( array( 'scst_values', 'scst_inherit', 'scst_empty', 'scst_remove', 'scst_map_keys' ) as $name ) {
			$raw[ $name ] = $this->scst_post_array( $name );
			$raw_present  = $raw_present || filter_has_var( INPUT_POST, $name );
		}
		$transport = $this->scst_decode_settings_transport(
			filter_input( INPUT_POST, 'scst_payload', FILTER_UNSAFE_RAW ),
			$raw,
			filter_input( INPUT_POST, 'scst_complete', FILTER_UNSAFE_RAW ),
			$raw_present
		);
		if ( is_wp_error( $transport ) ) {
			$this->scst_error = $transport;
			return;
		}
		$values  = $transport['scst_values'];
		$markers = array();
		foreach ( array( 'inherit', 'empty', 'remove', 'map_keys' ) as $kind ) {
			$markers[ $kind ] = $transport[ 'scst_' . $kind ];
		}
		$result = $this->scst_prepare_submission( $values, $markers, $current, $this->scst_fields( $page, $scope['layer'] ), $scope['layer'] );
		if ( is_wp_error( $result ) ) {
			$this->scst_error = $result;
			return;
		}
		if ( ! is_string( $revision ) || ! ctype_digit( $revision ) || (string) (int) $revision !== $revision ) {
			$this->scst_error = new WP_Error( 'scst_revision_required', __( 'Reload this page before saving.', 'studiocrest' ), array( 'path' => 'scst_revision' ) );
			return;
		}
		$next_scope = $this->scst_next_scope( $scope );
		if ( is_wp_error( $next_scope ) ) {
			$this->scst_error = $next_scope;
			return;
		}
		$patch = $result['global'] ?? array();
		if ( 'user' === $scope['layer'] ) {
			$result = $this->scst_repository->scst_save_user_override( $scope['subject'], $patch, (int) $revision );
		} elseif ( 'role' === $scope['layer'] ) {
			$profile                                      = $config['role_profiles'][ $scope['subject'] ] ?? array(
				'enabled' => false,
				'patch'   => array(),
			);
			$profile['patch']                             = $patch;
			$config['role_profiles'][ $scope['subject'] ] = $profile;
			$result                                       = $this->scst_repository->scst_replace_config( $config, (int) $revision );
		} else {
			$result = $this->scst_repository->scst_save_settings( $patch, $result['redirects'] ?? $config['redirects'], (int) $revision );
		}
		if ( is_wp_error( $result ) ) {
			$this->scst_error = $result;
			return;
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'scst_saved'   => '1',
					'scst_scope'   => $next_scope['layer'],
					'scst_subject' => $next_scope['subject'],
				),
				$this->scst_page_url( $page )
			)
		);
		exit;
	}

	/**
	 * Applies one registered global module change with protected authority and CAS.
	 *
	 * @since 1.0.0
	 */
	public function scst_toggle_module() {
		check_ajax_referer( 'scst_module_toggle', 'nonce' );
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change modules.', 'studiocrest' ) ), 403 );
		}
		$module   = filter_input( INPUT_POST, 'module', FILTER_UNSAFE_RAW );
		$enabled  = filter_input( INPUT_POST, 'enabled', FILTER_UNSAFE_RAW );
		$revision = filter_input( INPUT_POST, 'revision', FILTER_UNSAFE_RAW );
		$config   = $this->scst_repository->scst_get_config();
		if ( ! is_string( $module ) || ! array_key_exists( $module, $config['modules'] ) || ! in_array( $enabled, array( '0', '1' ), true ) || ! is_string( $revision ) || ! ctype_digit( $revision ) || (string) (int) $revision !== $revision ) {
			wp_send_json_error( array( 'message' => __( 'Invalid module change.', 'studiocrest' ) ), 400 );
		}
		$config['modules'][ $module ] = '1' === $enabled;
		$result                       = $this->scst_repository->scst_replace_config( $config, (int) $revision );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 'scst_revision_conflict' === $result->get_error_code() ? 409 : 400 );
		}
		wp_send_json_success(
			array(
				'enabled'  => $result['modules'][ $module ],
				'revision' => $result['revision'],
				'message'  => __( 'Module updated. Saved settings are retained.', 'studiocrest' ),
			)
		);
	}
}
