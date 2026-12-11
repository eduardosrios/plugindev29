<?php
/**
 * Versioned selected configuration transfer without local authority or secrets.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;
/**
 * Builds and validates a complete candidate before one repository replacement.
 *
 * @since 1.0.0
 */
trait SCST_Portability_Transfer {
	/**
	 * Exports only protected-manager-selected portable groups.
	 *
	 * @since 1.0.0
	 * @param array $sections Requested canonical group names.
	 * @return array|WP_Error Portable envelope or rejection.
	 */
	public function scst_export( array $sections ): array|WP_Error {
		if ( ! $this->scst_allowed() ) {
			return $this->scst_error( __( 'Only an agency manager can export settings.', 'studiocrest' ) ); }
		$sections = $this->scst_check_sections( $sections );
		if ( is_wp_error( $sections ) ) {
			return $sections; }
		return $this->scst_document( $this->scst_collect( $this->scst_repository->scst_get_config(), $sections ), $sections );
	}
	/**
	 * Creates one strict envelope and reference hints without local numeric IDs.
	 *
	 * @since 1.0.0
	 * @param array $payload Selected owned configuration.
	 * @param array $sections Exact selected groups.
	 * @return array|WP_Error Versioned envelope or rejection.
	 */
	private function scst_document( array $payload, array $sections ): array|WP_Error {
		$this->scst_warnings     = array();
		$this->scst_references   = array();
		$this->scst_identity_map = array();
		$portable                = $this->scst_transform_payload( $payload, $sections, array(), false );
		if ( is_wp_error( $portable ) ) {
			return $portable; }
		$document = array(
			'format'         => 'studiocrest-settings',
			'schema_version' => 1,
			'sections'       => $sections,
			'payload'        => $portable,
			'references'     => $this->scst_references,
			'warnings'       => array_values( array_unique( $this->scst_warnings ) ),
		);
		$json     = wp_json_encode( $document );
		return ! is_string( $json ) || self::SCST_MAX_BYTES < strlen( $json ) ? $this->scst_error( __( 'The selected transfer exceeds the 2 MiB file limit.', 'studiocrest' ) ) : $document;
	}
	/**
	 * Decodes a bounded JSON object and validates every declared group.
	 *
	 * @since 1.0.0
	 * @param string $json Actual uploaded UTF-8 document bytes.
	 * @return array|WP_Error Decoded envelope or rejection.
	 */
	public function scst_decode( string $json ): array|WP_Error {
		if ( '' === $json || self::SCST_MAX_BYTES < strlen( $json ) ) {
			return $this->scst_error( __( 'Choose a nonempty JSON file no larger than 2 MiB.', 'studiocrest' ) ); }
		$object = json_decode( $json, false, 64 );
		if ( JSON_ERROR_NONE !== json_last_error() || ! $object instanceof stdClass ) {
			return $this->scst_error( __( 'The file must contain one valid JSON settings object.', 'studiocrest' ) ); }
		$document = json_decode( $json, true, 64 );
		if ( ! is_array( $document ) || ! is_array( $document['sections'] ?? null ) ) {
			return $this->scst_error( __( 'The JSON document is invalid.', 'studiocrest' ) ); }
		$checked = $this->scst_preflight( $document, $document['sections'], 'merge' );
		return is_wp_error( $checked ) ? $checked : $document;
	}
	/**
	 * Validates the entire envelope, then builds the selected merge or replacement.
	 *
	 * @since 1.0.0
	 * @param array  $payload Untrusted versioned transfer envelope.
	 * @param array  $sections Explicit selected groups from that envelope.
	 * @param string $mode Merge or replace selected groups.
	 * @return array|WP_Error Review candidate, warnings and revision or rejection.
	 */
	public function scst_preflight( array $payload, array $sections, string $mode ): array|WP_Error {
		if ( ! $this->scst_allowed() ) {
			return $this->scst_error( __( 'Only an agency manager can validate imports.', 'studiocrest' ) ); }
		if ( array_diff( array_keys( $payload ), array( 'format', 'schema_version', 'sections', 'payload', 'references', 'warnings' ) ) || 'studiocrest-settings' !== ( $payload['format'] ?? '' ) || 1 !== ( $payload['schema_version'] ?? null ) || ! is_array( $payload['sections'] ?? null ) || ! is_array( $payload['payload'] ?? null ) || ! is_array( $payload['references'] ?? null ) || ! is_array( $payload['warnings'] ?? null ) || ! in_array( $mode, array( 'merge', 'replace' ), true ) ) {
			return $this->scst_error( __( 'This settings file format or schema version is not supported.', 'studiocrest' ) ); }
		$declared = $this->scst_check_sections( $payload['sections'] );
		$selected = $this->scst_check_sections( $sections );
		if ( is_wp_error( $declared ) || is_wp_error( $selected ) || array_diff( $sections, $payload['sections'] ) ) {
			return $this->scst_error( __( 'Choose only groups included in this file.', 'studiocrest' ) ); }
		foreach ( $payload['warnings'] as $warning ) {
			if ( ! is_string( $warning ) || 2000 < strlen( $warning ) ) {
				return $this->scst_error( __( 'The file contains invalid transfer warnings.', 'studiocrest' ) ); }
		}
		foreach ( $payload['references'] as $path => $reference ) {
			if ( ! is_string( $path ) || ! is_array( $reference ) || array_diff( array_keys( $reference ), array( 'kind', 'path' ) ) || 'page' !== ( $reference['kind'] ?? '' ) || ! is_string( $reference['path'] ?? null ) || '' === $reference['path'] || 500 < strlen( $reference['path'] ) || preg_match( '#(^/|[\\:]|\.\.)#', $reference['path'] ) ) {
				return $this->scst_error( __( 'The file contains an invalid local Page reference.', 'studiocrest' ) ); }
		}
		$current                    = $this->scst_repository->scst_get_config();
		$this->scst_warnings        = $payload['warnings'];
		$this->scst_references      = $payload['references'];
		$this->scst_used_references = array();
		$this->scst_identity_map    = array();
		foreach ( $payload['payload']['entities'] ?? array() as $id => $entity ) {
			if ( ! is_array( $entity ) || ! wp_is_uuid( $id ) || ! is_string( $entity['type'] ?? null ) || ! is_string( $entity['slug'] ?? null ) ) {
				return $this->scst_error( __( 'An imported content identity is invalid.', 'studiocrest' ) ); }
			$this->scst_identity_map[ $id ] = $this->scst_target_identity( $current['entities'], $entity['type'], $entity['slug'] );
		}
		$normalized = $this->scst_transform_payload( $payload['payload'], $declared, $current, true );
		if ( is_wp_error( $normalized ) ) {
			return $normalized; }
		if ( array_diff_key( $payload['references'], $this->scst_used_references ) ) {
			return $this->scst_error( __( 'The file has Page references outside its declared content.', 'studiocrest' ) ); }
		$whole = $this->scst_merge_payload( $current, $normalized, $declared, 'merge' );
		$whole = $this->scst_repository->scst_get_schema()->scst_validate_config( $whole, 'import' );
		if ( is_wp_error( $whole ) ) {
			return $whole; }
		$candidate = $this->scst_merge_payload( $current, $normalized, $selected, $mode );
		$candidate = $this->scst_repository->scst_get_schema()->scst_validate_config( $candidate, 'import' );
		if ( is_wp_error( $candidate ) ) {
			return $candidate; }
		$counts = array(
			'added'   => 0,
			'updated' => 0,
		);
		foreach ( $candidate['entities'] as $id => $entity ) {
			if ( ! isset( $current['entities'][ $id ] ) ) {
				++$counts['added'];
			} elseif ( $entity !== $current['entities'][ $id ] ) {
				++$counts['updated']; }
		}
		return array(
			'candidate'           => $candidate,
			'warnings'            => array_values( array_unique( $this->scst_warnings ) ),
			'executable_inactive' => true,
			'expected_revision'   => $current['revision'],
			'document'            => $payload,
			'sections'            => $selected,
			'mode'                => $mode,
			'content_counts'      => $counts,
		);
	}
	/**
	 * Recomputes untrusted review state and performs exactly one revision commit.
	 *
	 * @since 1.0.0
	 * @param array $preflight Previously reviewed envelope and group choices.
	 * @param int   $expected_revision Revision the manager actually reviewed.
	 * @return array|WP_Error One committed complete document or rejection.
	 */
	public function scst_apply( array $preflight, int $expected_revision ): array|WP_Error {
		if ( ! is_array( $preflight['document'] ?? null ) || ! is_array( $preflight['sections'] ?? null ) || ! is_string( $preflight['mode'] ?? null ) || ( $preflight['expected_revision'] ?? null ) !== $expected_revision ) {
			return $this->scst_error( __( 'Validate and review this import before applying it.', 'studiocrest' ) ); }
		$fresh = $this->scst_preflight( $preflight['document'], $preflight['sections'], $preflight['mode'] );
		if ( is_wp_error( $fresh ) ) {
			return $fresh; }
		if ( $expected_revision !== $fresh['expected_revision'] ) {
			return new WP_Error( 'scst_revision_conflict', __( 'Settings changed after this review. Validate the file again before applying.', 'studiocrest' ) ); }
		return $this->scst_repository->scst_replace_config( $fresh['candidate'], $expected_revision );
	}
	/**
	 * Resolves one trusted group definition, including roots registered as leaves.
	 *
	 * @since 1.0.0
	 * @param string $path Canonical settings path.
	 * @return array Trusted compound definition.
	 */
	private function scst_definition( string $path ): array {
		$fields = $this->scst_repository->scst_get_field_definitions();
		if ( isset( $fields[ $path ] ) ) {
			return $fields[ $path ]; }
		$result = array(
			'type'       => 'object',
			'properties' => array(),
			'profile'    => true,
			'user'       => true,
		);
		foreach ( $fields as $key => $definition ) {
			if ( str_starts_with( $key, $path . '.' ) ) {
				$relative = explode( '.', substr( $key, strlen( $path ) + 1 ) );
				$node     =& $result;
				foreach ( $relative as $index => $part ) {
					if ( count( $relative ) - 1 === $index ) {
						$node['properties'][ $part ] = $definition;
					} else {
						$node['properties'][ $part ] = $node['properties'][ $part ] ?? array(
							'type'       => 'object',
							'properties' => array(),
							'profile'    => true,
							'user'       => true,
						);
						$node                        =& $node['properties'][ $part ]; }
				}
				unset( $node );
			}
		}
		return $result;
	}
	/**
	 * Processes every declared payload member without silently discarding extras.
	 *
	 * @since 1.0.0
	 * @param array  $payload Actual selected values.
	 * @param array  $sections Declared portable groups.
	 * @param array  $target Current target configuration for local preservation.
	 * @param bool   $import Whether target reference validation is required.
	 * @param string $prefix Optional preset reference namespace.
	 * @return array|WP_Error Transformed sparse payload or rejection.
	 */
	private function scst_transform_payload( array $payload, array $sections, array $target, bool $import, string $prefix = '' ): array|WP_Error {
		if ( array_diff( array_keys( $payload ), array( 'global', 'modules', 'role_profiles', 'role_priority', 'redirects', 'entities', 'presets' ) ) ) {
			return $this->scst_error( __( 'The file includes unsupported or local-only data.', 'studiocrest' ) ); }
		$result = array();
		foreach ( $payload as $root_key => $value ) {
			if ( ! is_array( $value ) ) {
				return $this->scst_error( __( 'A transfer group has the wrong value type.', 'studiocrest' ) ); }
			if ( ! in_array( $root_key, array( 'global', 'entities' ), true ) && ! in_array( $root_key, $sections, true ) ) {
				return $this->scst_error( __( 'The file contains an undeclared transfer group.', 'studiocrest' ) ); }
			if ( 'global' === $root_key ) {
				$result['global'] = array();
				foreach ( $value as $group => $data ) {
					$path = 'global.' . $group;
					if ( ! in_array( $path, $sections, true ) || ! isset( $this->scst_sections()[ $path ] ) ) {
						return $this->scst_error( __( 'The file includes an unknown settings group.', 'studiocrest' ), $path ); }
					$checked = $this->scst_transform_value( $data, $this->scst_definition( $path ), $prefix . $path, $target['global'][ $group ] ?? null, $import );
					if ( is_wp_error( $checked ) ) {
						return $checked; }
					$result['global'][ $group ] = $checked;
				}
			} elseif ( 'role_profiles' === $root_key ) {
				$result[ $root_key ] = array();
				foreach ( $value as $role => $profile ) {
					if ( ! is_string( $role ) || ! is_array( $profile ) || array_diff( array_keys( $profile ), array( 'enabled', 'patch' ) ) || ! is_bool( $profile['enabled'] ?? null ) || ! is_array( $profile['patch'] ?? null ) ) {
						return $this->scst_error( __( 'The file has an invalid role profile.', 'studiocrest' ) ); }
					$patch_sections = array_map( static fn( $key ) => 'global.' . $key, array_keys( $profile['patch'] ) );
					$patch          = $this->scst_transform_payload( array( 'global' => $profile['patch'] ), $patch_sections, array( 'global' => $target['role_profiles'][ $role ]['patch'] ?? array() ), $import, $prefix . 'role_profiles.' . $role . '.patch.' );
					if ( is_wp_error( $patch ) ) {
						return $patch; }
					if ( $import ) {
						$typed_patch = $this->scst_repository->scst_get_schema()->scst_validate_section( 'global', $patch['global'], 'profile' );
						if ( is_wp_error( $typed_patch ) ) {
							return $typed_patch; }
						$patch['global'] = $typed_patch;
					}
					if ( ! wp_roles()->is_role( $role ) ) {
						$this->scst_warnings[] = __( 'An unavailable role profile remains unapplied on this site.', 'studiocrest' );
						continue; }
					$result[ $root_key ][ $role ] = array(
						'enabled' => $profile['enabled'],
						'patch'   => $patch['global'],
					);
				}
			} elseif ( 'role_priority' === $root_key ) {
				foreach ( $value as $role ) {
					if ( ! is_string( $role ) ) {
						return $this->scst_error( __( 'An imported role name is invalid.', 'studiocrest' ) ); }
				}
				if ( ! array_is_list( $value ) || count( array_unique( $value ) ) !== count( $value ) ) {
					return $this->scst_error( __( 'Role priority must be a distinct ordered role list.', 'studiocrest' ) ); }
				$result[ $root_key ] = array();
				foreach ( $value as $role ) {
					if ( ! is_string( $role ) ) {
						return $this->scst_error( __( 'An imported role is invalid.', 'studiocrest' ) );
					} if ( wp_roles()->is_role( $role ) ) {
						$result[ $root_key ][] = $role;
					} else {
						$this->scst_warnings[] = __( 'An unavailable role was omitted from the target priority.', 'studiocrest' ); }
				}
			} elseif ( 'redirects' === $root_key ) {
				if ( array_diff( array_keys( $value ), array( 'login', 'logout' ) ) || ! isset( $value['login'], $value['logout'] ) ) {
					return $this->scst_error( __( 'The redirect collection is invalid.', 'studiocrest' ) ); }
				$result[ $root_key ] = array();
				foreach ( $value as $event => $rules ) {
					if ( ! is_array( $rules ) || ! array_is_list( $rules ) ) {
						return $this->scst_error( __( 'Redirect rules must be an ordered list.', 'studiocrest' ) ); }
					$result[ $root_key ][ $event ] = array();
					foreach ( $rules as $rule ) {
						if ( ! is_array( $rule ) ) {
							return $this->scst_error( __( 'An imported redirect rule is invalid.', 'studiocrest' ) ); }
						if ( 'user' === ( $rule['target_kind'] ?? '' ) ) {
							if ( $import ) {
								return $this->scst_error( __( 'Numeric user redirect bindings cannot be imported.', 'studiocrest' ) );
							} $this->scst_warnings[] = __( 'Individual-user redirect rules stay local and were excluded.', 'studiocrest' );
							continue; }
						$result[ $root_key ][ $event ][] = $rule;
					}
				}
			} elseif ( 'entities' === $root_key ) {
				$result[ $root_key ] = array();
				$schemas             = apply_filters( 'scst_entity_definitions', array() );
				$source_identities   = array();
				foreach ( $value as $id => $entity ) {
					if ( ! is_array( $entity ) || ! wp_is_uuid( $id ) || ( $entity['id'] ?? null ) !== $id || ! is_bool( $entity['enabled'] ?? null ) || ! in_array( 'entities.' . ( $entity['type'] ?? '' ), $sections, true ) || array_diff( array_keys( $entity ), array( 'id', 'type', 'slug', 'title', 'enabled', 'audience', 'data' ) ) || ! isset( $schemas[ $entity['type'] ] ) ) {
						return $this->scst_error( __( 'An imported content record or its content type is unavailable.', 'studiocrest' ) ); }
					if ( ! is_string( $entity['slug'] ?? null ) || isset( $source_identities[ $entity['type'] . ':' . $entity['slug'] ] ) ) {
						return $this->scst_error( __( 'The file has duplicate or invalid owned content slugs.', 'studiocrest' ) ); }
					$source_identities[ $entity['type'] . ':' . $entity['slug'] ] = true;
					if ( $import && ! isset( $this->scst_identity_map[ $id ] ) ) {
						$this->scst_identity_map[ $id ] = $this->scst_target_identity( $target['entities'] ?? array(), $entity['type'], $entity['slug'] ); }
					$target_id           = $import ? $this->scst_identity_map[ $id ] : $id;
					$old                 = $target['entities'][ $target_id ] ?? array();
					$audience_definition = array(
						'type'       => 'object',
						'properties' => array(
							'roles'                => array( 'type' => 'roles' ),
							'users'                => array(
								'type'          => 'users',
								'default'       => array(),
								'import_policy' => 'local',
							),
							'requires_local_users' => array(
								'type'    => 'boolean',
								'default' => false,
							),
						),
					);
					$audience            = $this->scst_transform_value( $entity['audience'] ?? null, $audience_definition, $prefix . 'entities.' . $id . '.audience', $old['audience'] ?? null, $import );
					$data                = $this->scst_transform_value( $entity['data'] ?? null, $schemas[ $entity['type'] ], $prefix . 'entities.' . $id . '.data', $old['data'] ?? null, $import );
					if ( is_wp_error( $audience ) || is_wp_error( $data ) ) {
						return is_wp_error( $audience ) ? $audience : $data; }
					$entity['id']       = $target_id;
					$entity['audience'] = $audience;
					$entity['data']     = $data;
					if ( ! empty( $audience['requires_local_users'] ) ) {
						$entity['enabled'] = false; }
					$result[ $root_key ][ $target_id ] = $entity;
				}
			} elseif ( 'presets' === $root_key ) {
				$result[ $root_key ] = array();
				$source_slugs        = array();
				foreach ( $value as $id => $preset ) {
					if ( ! wp_is_uuid( $id ) || ! is_array( $preset ) || array_diff( array_keys( $preset ), array( 'slug', 'name', 'sections', 'payload', 'schema_version' ) ) || ! is_string( $preset['slug'] ?? null ) || ! is_string( $preset['name'] ?? null ) || 1 !== ( $preset['schema_version'] ?? null ) || ! is_array( $preset['payload'] ?? null ) || ! is_array( $preset['sections'] ?? null ) || isset( $preset['payload']['presets'] ) || in_array( 'presets', $preset['sections'], true ) ) {
						return $this->scst_error( __( 'A preset snapshot is invalid or recursive.', 'studiocrest' ) ); }
					if ( isset( $source_slugs[ $preset['slug'] ] ) ) {
						return $this->scst_error( __( 'The file contains duplicate preset slugs.', 'studiocrest' ) ); }
					$source_slugs[ $preset['slug'] ] = true;
					$known                           = $this->scst_check_sections( $preset['sections'] );
					if ( is_wp_error( $known ) ) {
						return $known; }
					$target_id = $import ? $this->scst_target_identity( $target['presets'] ?? array(), 'preset', $preset['slug'] ?? '' ) : $id;
					$old       = $target['presets'][ $target_id ]['payload'] ?? array();
					$data      = $this->scst_transform_payload( $preset['payload'], $preset['sections'], $old, $import, $prefix . 'presets.' . $id . '.payload.' );
					if ( is_wp_error( $data ) ) {
						return $data; }
					$preset['payload']                 = $data;
					$result[ $root_key ][ $target_id ] = $preset;
				}
			} else {
				$result[ $root_key ] = $value; }
		}
		foreach ( $sections as $section ) {
			$path = str_starts_with( $section, 'entities.' ) ? 'entities' : $section;
			if ( null === SCST_Schema::scst_get_path( $result, $path, null ) ) {
				return $this->scst_error( __( 'A declared transfer group is missing from the file.', 'studiocrest' ) ); }
		}
		return $result;
	}
	/**
	 * Transforms schema-known references and locally bound values recursively.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Source value.
	 * @param array  $definition Trusted schema node.
	 * @param string $path Transfer reference identity.
	 * @param mixed  $target Current target value, if any.
	 * @param bool   $import Whether to resolve local references and disable scripts.
	 * @return mixed Canonical value, omitted marker or validation error.
	 */
	private function scst_transform_value( mixed $value, array $definition, string $path, mixed $target, bool $import ): mixed {
		$type = $definition['type'] ?? '';
		if ( 'users' === $type ) {
			if ( ! is_array( $value ) || ! array_is_list( $value ) || ( $import && array() !== $value ) ) {
				return $this->scst_error( __( 'Individual numeric user bindings cannot be transferred.', 'studiocrest' ), $path ); }
			return $import && is_array( $target ) ? $target : array();
		}
		if ( 'local' === ( $definition['import_policy'] ?? '' ) ) {
			return $import ? ( $target ?? ( $definition['default'] ?? null ) ) : new stdClass(); }
		if ( 'media' === $type ) {
			if ( ! is_array( $value ) || array_diff( array_keys( $value ), array( 'id', 'url', 'mime', 'file' ) ) || ! is_int( $value['id'] ?? null ) || ! is_string( $value['url'] ?? null ) || ! is_string( $value['mime'] ?? null ) || ! is_string( $value['file'] ?? null ) || 0 > $value['id'] ) {
				return $this->scst_error( __( 'A media reference is malformed.', 'studiocrest' ), $path ); }
			if ( ! $import ) {
				$value['id']  = 0;
				$value['url'] = '';
				return $value; }
			if ( 0 !== $value['id'] || '' !== $value['url'] ) {
				return $this->scst_error( __( 'Imported media must use portable local file hints, not source IDs or remote URLs.', 'studiocrest' ), $path ); }
			if ( '' === $value['file'] && '' === $value['mime'] ) {
				return $value; }
			if ( '' === $value['file'] || preg_match( '#(^/|[\\:]|\.\.)#', $value['file'] ) ) {
				return $this->scst_error( __( 'An imported local media path is invalid.', 'studiocrest' ), $path ); }
			$uploads = wp_upload_dir();
			$id      = attachment_url_to_postid( trailingslashit( $uploads['baseurl'] ) . $value['file'] );
			if ( 0 < $id ) {
				$value['id'] = $id;
				$checked     = $this->scst_repository->scst_get_schema()->scst_validate_value( $value, $definition, $path, 'import' );
				if ( ! is_wp_error( $checked ) ) {
					return $checked; }
			}
			$this->scst_warnings[] = __( 'A local media reference could not be matched. Its safe fallback will be used; choose the local media after import.', 'studiocrest' );
			return array(
				'id'   => 0,
				'url'  => '',
				'mime' => '',
				'file' => '',
			);
		}
		if ( 'icon' === $type ) {
			if ( ! is_array( $value ) || array_diff( array_keys( $value ), array( 'type', 'name', 'media' ) ) ) {
				return $this->scst_error( __( 'An imported icon is invalid.', 'studiocrest' ), $path ); }
			$media = $this->scst_transform_value(
				$value['media'] ?? null,
				array(
					'type'       => 'media',
					'mime_types' => array( 'image/png', 'image/jpeg', 'image/gif', 'image/webp' ),
				),
				$path . '.media',
				is_array( $target ) ? ( $target['media'] ?? null ) : null,
				$import
			);
			if ( is_wp_error( $media ) ) {
				return $media;
			} $value['media'] = $media;
			if ( $import && 'media' === ( $value['type'] ?? '' ) && 0 === $media['id'] ) {
				$value['type'] = 'dashicon';
			}
			return $value;
		}
		if ( 'source' === $type ) {
			if ( ! is_array( $value ) || array( 'post_id' ) !== array_keys( $value ) || ! is_int( $value['post_id'] ) || 0 > $value['post_id'] ) {
				return $this->scst_error( __( 'A published Page reference is invalid.', 'studiocrest' ), $path ); }
			if ( ! $import ) {
				if ( 0 < $value['post_id'] ) {
					$page_path = get_page_uri( $value['post_id'] );
					if ( is_string( $page_path ) && '' !== $page_path ) {
						$this->scst_references[ $path ] = array(
							'kind' => 'page',
							'path' => $page_path,
						);
					}
				} return array( 'post_id' => 0 ); }
			if ( 0 !== $value['post_id'] ) {
				return $this->scst_error( __( 'Published Page source IDs cannot be imported directly.', 'studiocrest' ), $path ); }
			if ( ! isset( $this->scst_references[ $path ] ) ) {
				return $value; }
			$this->scst_used_references[ $path ] = true;
			$post                                = get_page_by_path( $this->scst_references[ $path ]['path'], OBJECT, 'page' );
			if ( $post && 'publish' === $post->post_status && '' === $post->post_password ) {
				return array( 'post_id' => (int) $post->ID ); }
			$this->scst_warnings[] = __( 'A published Page source is unavailable on this site. Core content remains the fallback; select a local published Page after import.', 'studiocrest' );
			return array( 'post_id' => 0 );
		}
		if ( in_array( $type, array( 'object', 'list', 'map' ), true ) ) {
			if ( ! is_array( $value ) ) {
				return $this->scst_error( __( 'A compound transfer value has the wrong type.', 'studiocrest' ), $path ); }
			$properties = $definition['properties'] ?? array();
			if ( isset( $definition['discriminator'], $definition['variants'] ) ) {
				$variant = $value[ $definition['discriminator'] ] ?? null;
				if ( ! is_string( $variant ) || ! isset( $definition['variants'][ $variant ] ) ) {
					return $this->scst_error( __( 'An imported content variant is invalid.', 'studiocrest' ), $path );
				} $properties = array_merge( $properties, $definition['variants'][ $variant ] ); }
			$result = array();
			foreach ( $value as $key => $item ) {
				if ( 'object' === $type && ! isset( $properties[ $key ] ) ) {
					return $this->scst_error( __( 'The file includes an unknown field.', 'studiocrest' ), $path . '.' . $key ); }
				$child = 'object' === $type ? $properties[ $key ] : ( 'list' === $type ? ( $definition['items'] ?? array() ) : ( $definition['values'] ?? array() ) );
				$old   = is_array( $target ) ? ( $target[ $key ] ?? null ) : null;
				if ( 'list' === $type && is_array( $item ) && isset( $item['id'] ) && is_array( $target ) ) {
					foreach ( $target as $old_item ) {
						if ( is_array( $old_item ) && ( $old_item['id'] ?? null ) === $item['id'] ) {
							$old = $old_item;
							break; }
					}
				}
				$checked = $this->scst_transform_value( $item, $child, $path . '.' . $key, $old, $import );
				if ( is_wp_error( $checked ) ) {
					return $checked; }
				if ( ! $checked instanceof stdClass ) {
					$result[ $key ] = $checked; }
			}
			if ( isset( $properties['roles'], $properties['users'], $properties['requires_local_users'] ) ) {
				$required = ! empty( $value['requires_local_users'] ) || ( ! $import && ! empty( $value['users'] ) );
				if ( $required ) {
					$result['requires_local_users'] = empty( $result['users'] );
					if ( $result['requires_local_users'] ) {
						$this->scst_warnings[] = __( 'User-targeted content stays inactive until its audience is rebound to local users.', 'studiocrest' ); }
				}
			}
			if ( $import ) {
				foreach ( $properties as $key => $child ) {
					if ( array_key_exists( $key, $result ) && ( 'javascript' === ( $child['type'] ?? '' ) || 'inactive_javascript' === ( $child['import_policy'] ?? '' ) ) ) {
						foreach ( array( $key . '_enabled', 'js_enabled', 'javascript_enabled' ) as $enable_key ) {
							if ( isset( $properties[ $enable_key ] ) ) {
								$result[ $enable_key ] = false; }
						}
						if ( ! isset( $properties['css_enabled'] ) && isset( $properties['enabled'] ) ) {
							$result['enabled'] = false; }
						if ( ! empty( $result[ $key ] ) ) {
							$this->scst_warnings[] = __( 'Imported JavaScript is stored inactive. A qualified manager must enable it separately in Custom code.', 'studiocrest' ); }
					}
				}
				if ( ! empty( $result['audience']['requires_local_users'] ) && array_key_exists( 'enabled', $result ) ) {
					$result['enabled'] = false; }
				$result = $this->scst_preserve_local( $result, $target, $definition );
			}
			return $result;
		}
		if ( $import && 'reference' === ( $definition['import_policy'] ?? '' ) && is_string( $value ) && isset( $this->scst_identity_map[ $value ] ) ) {
			return $this->scst_identity_map[ $value ]; }
		return $this->scst_repository->scst_get_schema()->scst_validate_value( $value, $definition, $path, 'import' );
	}
	/**
	 * Preserves existing local fields even when a portable group is replaced.
	 *
	 * @since 1.0.0
	 * @param mixed $value Imported value.
	 * @param mixed $target Existing local value.
	 * @param array $definition Trusted schema node.
	 * @return mixed Value with retained target-only fields.
	 */
	private function scst_preserve_local( mixed $value, mixed $target, array $definition ): mixed {
		if ( 'local' === ( $definition['import_policy'] ?? '' ) || 'users' === ( $definition['type'] ?? '' ) ) {
			return $target ?? ( $definition['default'] ?? array() ); }
		if ( ! is_array( $value ) || ! is_array( $target ) ) {
			return $value; }
		$properties = $definition['properties'] ?? array();
		if ( isset( $definition['discriminator'], $definition['variants'] ) ) {
			$properties = array_merge( $properties, $definition['variants'][ $value[ $definition['discriminator'] ] ?? '' ] ?? array() ); }
		if ( 'object' === ( $definition['type'] ?? '' ) ) {
			foreach ( $properties as $key => $child ) {
				if ( array_key_exists( $key, $value ) ) {
					$value[ $key ] = $this->scst_preserve_local( $value[ $key ], $target[ $key ] ?? null, $child );
				} elseif ( ( 'local' === ( $child['import_policy'] ?? '' ) || 'users' === ( $child['type'] ?? '' ) ) && array_key_exists( $key, $target ) ) {
					$value[ $key ] = $target[ $key ]; }
			}
		} elseif ( 'map' === ( $definition['type'] ?? '' ) ) {
			foreach ( $target as $key => $old ) {
				if ( ! array_key_exists( $key, $value ) && is_array( $old ) && ! empty( $old['audience']['users'] ) ) {
					$value[ $key ] = $old; }
			}
		}
		return $value;
	}
	/**
	 * Applies selected normalized sections while preserving all other target data.
	 *
	 * @since 1.0.0
	 * @param array  $current Existing complete target.
	 * @param array  $payload Normalized portable payload.
	 * @param array  $sections Selected groups.
	 * @param string $mode Merge or replace selected groups.
	 * @return array Complete candidate without a persistence side effect.
	 */
	private function scst_merge_payload( array $current, array $payload, array $sections, string $mode ): array {
		$result   = $current;
		$defaults = $this->scst_repository->scst_get_schema()->scst_defaults();
		foreach ( $sections as $section ) {
			if ( str_starts_with( $section, 'entities.' ) ) {
				$type = substr( $section, 9 );
				if ( 'replace' === $mode ) {
					foreach ( $result['entities'] as $id => $entity ) {
						if ( $type === $entity['type'] && empty( $entity['audience']['users'] ) ) {
							unset( $result['entities'][ $id ] ); }
					}
				}
				foreach ( $payload['entities'] ?? array() as $id => $entity ) {
					if ( $type === $entity['type'] ) {
						$result['entities'][ $id ] = $entity; }
				}
			} elseif ( 'presets' === $section ) {
				if ( 'replace' === $mode ) {
					$result['presets'] = array(); }
				foreach ( $payload['presets'] ?? array() as $id => $preset ) {
					$result['presets'][ $id ] = $preset; }
			} elseif ( 'redirects' === $section ) {
				foreach ( array( 'login', 'logout' ) as $event ) {
					$local                         = array_values( array_filter( $current['redirects'][ $event ], static fn( $rule ) => 'user' === ( $rule['target_kind'] ?? '' ) ) );
					$result['redirects'][ $event ] = array_merge( $local, $payload['redirects'][ $event ] ); }
			} else {
				$value = SCST_Schema::scst_get_path( $payload, $section, array() );
				$old   = SCST_Schema::scst_get_path( $current, $section, array() );
				$base  = 'replace' === $mode ? SCST_Schema::scst_get_path( $defaults, $section, array() ) : $old;
				$next  = in_array( $section, array( 'role_priority' ), true ) ? $value : SCST_Schema::scst_merge( $base, $value );
				if ( str_starts_with( $section, 'global.' ) ) {
					$next = $this->scst_preserve_local( $next, $old, $this->scst_definition( $section ) ); }
				SCST_Schema::scst_set_path( $result, $section, $next );
			}
		}
		return $result;
	}
}
