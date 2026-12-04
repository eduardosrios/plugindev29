<?php
/**
 * Scoped agency snapshots, native transfer forms and safe reset actions.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/trait-scst-portability-transfer.php';
require_once __DIR__ . '/trait-scst-portability-ui.php';
require_once __DIR__ . '/functions-scst-portability.php';
/**
 * Uses the shared configuration commit boundary for every portable operation.
 *
 * @since 1.0.0
 */
final class SCST_Portability {
	use SCST_Portability_Transfer;
	use SCST_Portability_UI;

	/**
	 * Shared validated document.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	private SCST_Repository $scst_repository;
	/**
	 * Shared effective client settings.
	 *
	 * @since 1.0.0
	 * @var SCST_Resolver
	 */
	private SCST_Resolver $scst_resolver;
	/**
	 * Protected management policy.
	 *
	 * @since 1.0.0
	 * @var SCST_Authorization
	 */
	private SCST_Authorization $scst_authorization;
	/**
	 * Request-local operation feedback.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private string $scst_notice = '';
	/**
	 * Whether current feedback describes a failure.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private bool $scst_failed = false;
	/**
	 * Validated request-local import review.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private array $scst_review = array();
	/**
	 * Current validated document, retained only within this request.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private string $scst_import_json = '';
	/**
	 * Request-local export/import warnings.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private array $scst_warnings = array();
	/**
	 * Source Page hints encountered during one transfer.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private array $scst_references = array();
	/**
	 * Reference hints consumed during one validation.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private array $scst_used_references = array();
	/**
	 * Target entity UUIDs mapped from source UUIDs.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private array $scst_identity_map = array();
	/**
	 * Maximum actual UTF-8 transfer bytes.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	private const SCST_MAX_BYTES = 2097152;
	/**
	 * Connects existing services without creating storage.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository    $repository Configuration service.
	 * @param SCST_Resolver      $resolver Effective settings service.
	 * @param SCST_Authorization $authorization Protected management policy.
	 */
	public function __construct( SCST_Repository $repository, SCST_Resolver $resolver, SCST_Authorization $authorization ) {
		$this->scst_repository    = $repository;
		$this->scst_resolver      = $resolver;
		$this->scst_authorization = $authorization;
	}
	/**
	 * Registers management-only native forms and missing-example initialization.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_hooks(): void {
		add_action( 'admin_init', array( $this, 'scst_handle_request' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scst_enqueue' ) );
		add_action( 'scst_render_profiles', array( $this, 'scst_render_profiles' ) );
		add_action( 'scst_render_portability', array( $this, 'scst_render_portability' ) );
		add_action( 'scst_render_tools', array( $this, 'scst_render_tools' ) );
		add_action( 'scst_activated', array( $this, 'scst_initialize_examples' ) );
	}
	/**
	 * Checks both protected authority and actual module enablement.
	 *
	 * @since 1.0.0
	 * @return bool Whether a protected portability action is available.
	 */
	private function scst_allowed(): bool {
		return $this->scst_authorization->scst_can_manage( 'import' ) && ! empty( $this->scst_repository->scst_get_config()['modules']['portability'] );
	}
	/**
	 * Builds a useful field-scoped rejection without exposing local internals.
	 *
	 * @since 1.0.0
	 * @param string $message Translated customer feedback.
	 * @param string $field Optional exact input path.
	 * @return WP_Error Expected action rejection.
	 */
	private function scst_error( string $message, string $field = '' ): WP_Error {
		return new WP_Error( 'scst_portability_invalid', $message, array( 'field' => $field ) );
	}
	/**
	 * Lists portable groups from actual registered module fields.
	 *
	 * @since 1.0.0
	 * @return array Canonical groups and customer labels.
	 */
	public function scst_sections(): array {
		$sections = array();
		foreach ( $this->scst_repository->scst_get_field_definitions() as $path => $definition ) {
			if ( str_starts_with( $path, 'global.' ) && ! str_starts_with( $path, 'global.data_policy' ) && 'local' !== ( $definition['import_policy'] ?? '' ) ) {
				$parts              = explode( '.', $path );
				$group              = $parts[0] . '.' . $parts[1];
				$sections[ $group ] = $sections[ $group ] ?? $definition['label'];
			}
		}
		return array_merge(
			$sections,
			array(
				'modules'                   => __( 'Module enablement', 'studiocrest' ),
				'role_profiles'             => __( 'Role profiles', 'studiocrest' ),
				'role_priority'             => __( 'Role priority', 'studiocrest' ),
				'redirects'                 => __( 'Login and logout redirects', 'studiocrest' ),
				'entities.dashboard_widget' => __( 'Dashboard widgets', 'studiocrest' ),
				'entities.admin_page'       => __( 'Custom admin pages', 'studiocrest' ),
				'entities.admin_message'    => __( 'Admin messages', 'studiocrest' ),
				'entities.admin_tip'        => __( 'Admin tips', 'studiocrest' ),
				'entities.help_item'        => __( 'Help content', 'studiocrest' ),
				'presets'                   => __( 'Agency presets', 'studiocrest' ),
			)
		);
	}
	/**
	 * Rejects unknown, duplicate or empty section choices.
	 *
	 * @since 1.0.0
	 * @param array $sections Requested portable groups.
	 * @return array|WP_Error Valid ordered group choices or rejection.
	 */
	private function scst_check_sections( array $sections ): array|WP_Error {
		foreach ( $sections as $section ) {
			if ( ! is_string( $section ) ) {
				return $this->scst_error( __( 'Every selected group must have a valid name.', 'studiocrest' ) ); }
		}
		if ( ! array_is_list( $sections ) || array() === $sections || count( $sections ) !== count( array_unique( $sections ) ) ) {
			return $this->scst_error( __( 'Choose at least one distinct settings or content group.', 'studiocrest' ) );
		}
		$known = $this->scst_sections();
		foreach ( $sections as $section ) {
			if ( ! is_string( $section ) || ! isset( $known[ $section ] ) ) {
				return $this->scst_error( __( 'The selected transfer group is not available.', 'studiocrest' ) );
			}
		}
		return $sections;
	}
	/**
	 * Selects actual groups without leaking unselected content or local policy.
	 *
	 * @since 1.0.0
	 * @param array $config Complete validated configuration.
	 * @param array $sections Already qualified group names.
	 * @return array Sparse owned transfer payload.
	 */
	private function scst_collect( array $config, array $sections ): array {
		$payload = array();
		foreach ( $sections as $section ) {
			if ( str_starts_with( $section, 'entities.' ) ) {
				$type                = substr( $section, 9 );
				$payload['entities'] = $payload['entities'] ?? array();
				foreach ( $config['entities'] as $id => $entity ) {
					if ( $type === $entity['type'] ) {
						$payload['entities'][ $id ] = $entity; }
				}
			} else {
				$missing = new stdClass();
				$value   = SCST_Schema::scst_get_path( $config, $section, $missing );
				if ( $value !== $missing ) {
					SCST_Schema::scst_set_path( $payload, $section, $value ); }
			}
		}
		return $payload;
	}
	/**
	 * Saves a named snapshot; editing it never changes an applied target.
	 *
	 * @since 1.0.0
	 * @param string $name Readable agency preset name.
	 * @param array  $sections Explicit selected snapshot groups.
	 * @param int    $expected_revision Revision displayed by the form.
	 * @param string $id Optional existing preset UUID for update.
	 * @return array|WP_Error Committed configuration or rejection.
	 */
	public function scst_save_preset( string $name, array $sections, int $expected_revision, string $id = '' ): array|WP_Error {
		$name = sanitize_text_field( $name );
		if ( ! $this->scst_allowed() || '' === trim( $name ) || 120 < strlen( $name ) || in_array( 'presets', $sections, true ) ) {
			return $this->scst_error( __( 'Use a readable preset name and select groups other than presets.', 'studiocrest' ) );
		}
		$document = $this->scst_export( $sections );
		if ( is_wp_error( $document ) ) {
			return $document; }
		$review = $this->scst_preflight( $document, $sections, 'merge' );
		if ( is_wp_error( $review ) ) {
			return $review; }
		$config = $this->scst_repository->scst_get_config();
		if ( '' !== $id && ! isset( $config['presets'][ $id ] ) ) {
			return $this->scst_error( __( 'The preset no longer exists.', 'studiocrest' ) ); }
		$slug = '' !== $id ? $config['presets'][ $id ]['slug'] : sanitize_title( $name );
		foreach ( $config['presets'] as $key => $preset ) {
			if ( $key !== $id && $slug === $preset['slug'] ) {
				return $this->scst_error( __( 'Choose a unique preset name.', 'studiocrest' ) ); }
		}
		$id                       = '' === $id ? wp_generate_uuid4() : $id;
		$config['presets'][ $id ] = array(
			'slug'           => $slug,
			'name'           => $name,
			'sections'       => $sections,
			'payload'        => $this->scst_collect( $review['candidate'], $sections ),
			'schema_version' => 1,
		);
		return $this->scst_repository->scst_replace_config( $config, $expected_revision );
	}
	/**
	 * Applies a snapshot to one explicit global, role or individual target.
	 *
	 * @since 1.0.0
	 * @param string $id Existing preset UUID.
	 * @param array  $sections Selected groups within that snapshot.
	 * @param string $layer Global, role or user target.
	 * @param string $subject Existing role slug or user ID string.
	 * @param int    $expected_revision Target revision shown for confirmation.
	 * @return array|WP_Error Committed target or rejection.
	 */
	public function scst_apply_preset( string $id, array $sections, string $layer, string $subject, int $expected_revision ): array|WP_Error {
		if ( ! $this->scst_allowed() ) {
			return $this->scst_error( __( 'Only an agency manager can apply presets.', 'studiocrest' ) ); }
		$sections = $this->scst_check_sections( $sections );
		if ( is_wp_error( $sections ) ) {
			return $sections; }
		$config = $this->scst_repository->scst_get_config();
		$preset = $config['presets'][ $id ] ?? null;
		if ( ! is_array( $preset ) || array_diff( $sections, $preset['sections'] ) || array() === $sections ) {
			return $this->scst_error( __( 'Choose groups contained in the selected preset.', 'studiocrest' ) ); }
		$document = $this->scst_document( $preset['payload'], $preset['sections'] );
		if ( is_wp_error( $document ) ) {
			return $document; }
		$review = $this->scst_preflight( $document, $sections, 'replace' );
		if ( is_wp_error( $review ) ) {
			return $review; }
		if ( 'global' === $layer ) {
			return $this->scst_apply( $review, $expected_revision ); }
		if ( ! in_array( $layer, array( 'role', 'user' ), true ) ) {
			return $this->scst_error( __( 'Choose a valid preset target.', 'studiocrest' ) ); }
		$patch = array();
		foreach ( $sections as $section ) {
			if ( ! str_starts_with( $section, 'global.' ) ) {
				return $this->scst_error( __( 'Role and individual presets accept client settings only. Select global settings for content or system groups.', 'studiocrest' ) ); }
			$value    = SCST_Schema::scst_get_path( $review['candidate'], $section, array() );
			$eligible = $this->scst_scope_value( $value, $this->scst_definition( $section ), 'role' === $layer ? 'profile' : 'user' );
			if ( null !== $eligible ) {
				SCST_Schema::scst_set_path( $patch, substr( $section, 7 ), $eligible ); }
		}
		if ( array() === $patch ) {
			return $this->scst_error( __( 'The selected groups have no supported client overrides.', 'studiocrest' ) ); }
		if ( 'role' === $layer ) {
			if ( ! wp_roles()->is_role( $subject ) ) {
				return $this->scst_error( __( 'Choose an existing role.', 'studiocrest' ) ); }
			$old                                 = $config['role_profiles'][ $subject ] ?? array(
				'enabled' => false,
				'patch'   => array(),
			);
			$config['role_profiles'][ $subject ] = array(
				'enabled' => $old['enabled'],
				'patch'   => SCST_Schema::scst_merge( $old['patch'], $patch ),
			);
			return $this->scst_repository->scst_replace_config( $config, $expected_revision );
		}
		if ( ! ctype_digit( $subject ) || ! get_userdata( (int) $subject ) || ! current_user_can( 'edit_user', (int) $subject ) ) {
			return $this->scst_error( __( 'Choose an account you can edit.', 'studiocrest' ) ); }
		$old = $this->scst_repository->scst_get_user_override( (int) $subject );
		return $this->scst_repository->scst_save_user_override( (int) $subject, SCST_Schema::scst_merge( $old['patch'], $patch ), $expected_revision );
	}
	/**
	 * Keeps only explicitly supported client fields in a preset target patch.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Actual snapshot value.
	 * @param array  $definition Trusted field definition.
	 * @param string $context Profile or user eligibility key.
	 * @return mixed Eligible sparse value or null for excluded fields.
	 */
	private function scst_scope_value( mixed $value, array $definition, string $context ): mixed {
		if ( true !== ( $definition[ $context ] ?? false ) ) {
			return null; }
		if ( 'object' !== ( $definition['type'] ?? '' ) ) {
			return $value; }
		$result = array();
		foreach ( $value as $key => $item ) {
			$child    = $definition['properties'][ $key ] ?? array();
			$eligible = $this->scst_scope_value( $item, $child, $context );
			if ( null !== $eligible ) {
				$result[ $key ] = $eligible; }
		}
		return $result;
	}
	/**
	 * Initializes two inert presets and four disabled guidance examples once.
	 *
	 * @since 1.0.0
	 * @return array|WP_Error Current or committed configuration.
	 */
	public function scst_initialize_examples(): array|WP_Error {
		if ( ! $this->scst_allowed() ) {
			return $this->scst_error( __( 'Examples require agency management authority.', 'studiocrest' ) ); }
		$config     = $this->scst_repository->scst_get_config();
		$changed    = false;
		$appearance = $this->scst_repository->scst_get_schema()->scst_defaults()['global']['appearance'] ?? null;
		if ( is_array( $appearance ) ) {
			foreach ( array(
				'standard' => __( 'Demo – Agency standard', 'studiocrest' ),
				'compact'  => __( 'Demo – Compact workspace', 'studiocrest' ),
			) as $key => $name ) {
				$slug = 'demo-' . $key;
				if ( $this->scst_find_record( $config['presets'], 'preset', $slug ) ) {
					continue; }
				$value             = $appearance;
				$value['enabled']  = false;
				$value['template'] = $key;
				if ( 'compact' === $key ) {
					$value['layout']['menu_width'] = 164;
					$value['typography']['size']   = 13; }
				$config['presets'][ wp_generate_uuid4() ] = array(
					'slug'           => $slug,
					'name'           => $name,
					'sections'       => array( 'global.appearance' ),
					'payload'        => array( 'global' => array( 'appearance' => $value ) ),
					'schema_version' => 1,
				);
				$changed                                  = true;
			}
		}
		$schemas  = apply_filters( 'scst_entity_definitions', array() );
		$examples = array(
			array( 'dashboard_widget', 'demo-welcome', __( 'Demo – Welcome to your workspace', 'studiocrest' ), 'text', __( 'Welcome. Use Pages to update your content, Media for your local files, and your profile for your personal details.', 'studiocrest' ) ),
			array( 'dashboard_widget', 'demo-publishing', __( 'Demo – Before publishing', 'studiocrest' ), 'text', __( 'Review the title, preview the page, and check links before publishing. Ask your agency if you need help with a site-wide change.', 'studiocrest' ) ),
			array( 'admin_page', 'demo-site-guide', __( 'Demo – Site guide', 'studiocrest' ), 'html', '<p>' . esc_html__( 'Keep your site clear and current. Start with a page preview, make a small change, and check the result before sharing it.', 'studiocrest' ) . '</p>' ),
			array( 'admin_page', 'demo-agency-help', __( 'Demo – Working with your agency', 'studiocrest' ), 'html', '<p>' . esc_html__( 'Describe what you want to change and include the affected page link when contacting your agency. Never send passwords in a support message.', 'studiocrest' ) . '</p>' ),
		);
		foreach ( $examples as $example ) {
			list( $type, $slug, $title, $kind, $content ) = $example;
			if ( ! isset( $schemas[ $type ] ) || $this->scst_find_record( $config['entities'], $type, $slug ) ) {
				continue; }
			$id                        = wp_generate_uuid4();
			$config['entities'][ $id ] = array(
				'id'       => $id,
				'type'     => $type,
				'slug'     => $slug,
				'title'    => $title,
				'enabled'  => false,
				'audience' => array(
					'roles' => array(),
					'users' => array(),
				),
				'data'     => array(
					'kind'    => $kind,
					'content' => $content,
				),
			);
			$changed                   = true;
		}
		return $changed ? $this->scst_repository->scst_replace_config( $config, $config['revision'] ) : $config;
	}
	/**
	 * Finds an owned stable type and slug without trusting source UUIDs.
	 *
	 * @since 1.0.0
	 * @param array  $records Target collection.
	 * @param string $type Entity type or preset.
	 * @param string $slug Stable owned slug.
	 * @return string Matching target UUID or empty string.
	 */
	private function scst_find_record( array $records, string $type, string $slug ): string {
		foreach ( $records as $id => $record ) {
			if ( ( $record['slug'] ?? '' ) === $slug && ( 'preset' === $type || ( $record['type'] ?? '' ) === $type ) ) {
				return (string) $id; }
		}
		return '';
	}
	/**
	 * Reuses a matching target identity or creates a fresh local UUID.
	 *
	 * @since 1.0.0
	 * @param array  $records Existing target records.
	 * @param string $type Owned entity type or preset.
	 * @param string $slug Stable owned slug.
	 * @return string Target-owned UUID.
	 */
	private function scst_target_identity( array $records, string $type, string $slug ): string {
		$id = $this->scst_find_record( $records, $type, $slug );
		return '' === $id ? wp_generate_uuid4() : $id;
	}
}
