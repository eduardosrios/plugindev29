<?php
/**
 * Stable module-facing settings helpers.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns saved global settings with registered defaults.
 *
 * @since 1.0.0
 * @param string $section Optional. Dotted global section, without global prefix. Default all.
 * @return array Saved global section or all global settings.
 */
function scst_get_settings( $section = '' ) {
	$config = SCST_Plugin::scst_instance()->scst_repository->scst_get_config();
	$value  = $config['global'];
	if ( '' !== $section ) {
		$value = SCST_Schema::scst_get_path( $value, $section, array() );
	}
	return is_array( $value ) ? $value : array();
}

/**
 * Returns the effective settings for one actual surface.
 *
 * @since 1.0.0
 * @param int|null $user_id Optional. Null uses current user, zero is anonymous.
 * @param string   $surface Optional. Registered rendering surface. Default admin.
 * @return array Effective global-shaped settings.
 */
function scst_get_effective_settings( $user_id = null, $surface = 'admin' ) {
	$resolved = SCST_Plugin::scst_instance()->scst_resolver->scst_resolve( null === $user_id ? get_current_user_id() : $user_id, $surface );
	return $resolved['settings'];
}

/**
 * Checks management authority without granting WordPress capabilities.
 *
 * @since 1.0.0
 * @param string $operation Actual management operation.
 * @return bool Whether the current account may perform it.
 */
function scst_can_manage( $operation ) {
	return SCST_Plugin::scst_instance()->scst_authorization->scst_can_manage( $operation );
}

/**
 * Returns the trusted full-path definitions for native product controls.
 *
 * @since 1.0.0
 * @return array Module-owned typed field definitions.
 */
function scst_get_field_definitions() {
	return SCST_Plugin::scst_instance()->scst_repository->scst_get_field_definitions();
}

/**
 * Validates one typed field against its trusted definition.
 *
 * @since 1.0.0
 * @param string $path Canonical full field path.
 * @param mixed  $value Already unslashed typed input.
 * @param string $context Optional. Save, profile, user, import or preset. Default save.
 * @return mixed|WP_Error Canonical value or rejection.
 */
function scst_validate_field( $path, $value, $context = 'save' ) {
	return SCST_Plugin::scst_instance()->scst_repository->scst_validate_field( $path, $value, $context );
}

/**
 * Decodes and validates controlled native form values without reading requests.
 *
 * @since 1.0.0
 * @param array  $values Already unslashed nested controls, without an outer global key.
 * @param string $section Optional. Requested global section. Default global.
 * @return array|WP_Error Canonical section or field-specific rejection.
 */
function scst_decode_form_values( array $values, $section = 'global' ) {
	return SCST_Plugin::scst_instance()->scst_repository->scst_get_schema()->scst_decode_form_values( $values, $section );
}

/**
 * Decodes native entity controls using registered type definitions.
 *
 * @since 1.0.0
 * @param array $entity Already unslashed native entity controls.
 * @return array|WP_Error Validated owned entity or field-specific rejection.
 */
function scst_decode_entity( array $entity ) {
	return SCST_Plugin::scst_instance()->scst_repository->scst_get_schema()->scst_decode_entity( $entity );
}
