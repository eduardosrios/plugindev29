<?php
/**
 * Stable owned content identity and common configuration persistence.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Provides widgets and guidance pages without a separate content framework.
 *
 * @since 1.0.0
 */
final class SCST_Content {
	/**
	 * Shared portable document.
	 *
	 * @since 1.0.0
	 * @var SCST_Repository
	 */
	private $scst_repository;

	/**
	 * Stores the common repository.
	 *
	 * @since 1.0.0
	 * @param SCST_Repository $repository Shared native store.
	 */
	public function __construct( SCST_Repository $repository ) {
		$this->scst_repository = $repository;
	}

	/**
	 * Finds a record by stable type and slug.
	 *
	 * @since 1.0.0
	 * @param string $type Registered entity type.
	 * @param string $slug Stable owned slug.
	 * @return array|WP_Error Matching record or not-found error.
	 */
	public function scst_get_entity( $type, $slug ) {
		$config = $this->scst_repository->scst_get_config();
		foreach ( $config['entities'] as $entity ) {
			if ( ( $entity['type'] ?? null ) === $type && ( $entity['slug'] ?? null ) === $slug ) {
				return $entity;
			}
		}
		return new WP_Error( 'scst_entity_missing', __( 'The selected content is unavailable.', 'studiocrest' ) );
	}

	/**
	 * Adds or updates owned content using the same revision boundary.
	 *
	 * @since 1.0.0
	 * @param array $entity Typed entity; absent ID receives a new UUID.
	 * @param int   $expected_revision Current configuration revision.
	 * @return array|WP_Error Saved entity or rejection.
	 */
	public function scst_save_entity( array $entity, $expected_revision ) {
		$entity['id'] = $entity['id'] ?? wp_generate_uuid4();
		$checked      = $this->scst_repository->scst_get_schema()->scst_validate_entity( $entity );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		$config = $this->scst_repository->scst_get_config();
		foreach ( $config['entities'] as $existing ) {
			if ( $existing['type'] === $checked['type'] && $existing['slug'] === $checked['slug'] && $existing['id'] !== $checked['id'] ) {
				return new WP_Error( 'scst_duplicate_slug', __( 'Choose a unique content slug.', 'studiocrest' ) );
			}
		}
		$config['entities'][ $checked['id'] ] = $checked;
		$saved                                = $this->scst_repository->scst_save_section( 'entities', $config['entities'], $expected_revision );
		return is_wp_error( $saved ) ? $saved : $saved['entities'][ $checked['id'] ];
	}

	/**
	 * Removes only one exact owned identity.
	 *
	 * @since 1.0.0
	 * @param string $type Registered entity type.
	 * @param string $slug Stable owned slug.
	 * @param int    $expected_revision Current configuration revision.
	 * @return array|WP_Error Committed document or rejection.
	 */
	public function scst_delete_entity( $type, $slug, $expected_revision ) {
		$entity = $this->scst_get_entity( $type, $slug );
		if ( is_wp_error( $entity ) ) {
			return $entity;
		}
		$config = $this->scst_repository->scst_get_config();
		unset( $config['entities'][ $entity['id'] ] );
		return $this->scst_repository->scst_save_section( 'entities', $config['entities'], $expected_revision );
	}
}
