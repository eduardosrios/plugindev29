<?php
/**
 * Standalone database-error response, expanded only by the owned publisher.
 *
 * StudioCrest Installation: SCST_INSTALLATION_UUID
 * StudioCrest Marker: SCST_DB_ERROR_V1
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/* SCST_SNAPSHOT_CLASS */

/**
 * Reads at most one fixed snapshot's bounded bytes before plugin APIs exist.
 *
 * @since 1.0.0
 * @param string $path Exact same-directory snapshot path.
 * @return string|false Complete bytes or unavailable/oversized result.
 */
function scst_db_error_read_slot( $path ) {
	if ( is_link( $path ) || ! is_file( $path ) || ! is_readable( $path ) || filesize( $path ) > 8 * 1024 * 1024 + 1024 ) {
		return false;
	}
	// Bootstrap-only fixed local read: WordPress filesystem APIs are unavailable here.
	$handle = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Reviewed bootstrap read; fixed slots, no symlink, bounded bytes, checksum validation.
	if ( false === $handle ) {
		return false;
	}
	try {
		$bytes = stream_get_contents( $handle, 8 * 1024 * 1024 + 1025 );
	} finally {
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closes the exact bootstrap read handle in finally.
	}
	return is_string( $bytes ) && strlen( $bytes ) <= 8 * 1024 * 1024 + 1024 ? $bytes : false;
}

/**
 * Returns only a verified publisher-generated standalone document.
 *
 * @since 1.0.0
 * @param array $slots Bounded fixed-slot bytes.
 * @return string Verified public markup or an empty unavailable result.
 */
function scst_db_error_safe_html( $slots ) {
	if ( ! class_exists( 'SCST_Public_Snapshot', false ) ) {
		return '';
	}
	$selected = SCST_Public_Snapshot::scst_select( $slots, 'SCST_INSTALLATION_UUID' );
	return false !== $selected ? $selected['html'] : '';
}

if ( ! headers_sent() ) {
	http_response_code( 500 );
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
	header( 'Pragma: no-cache' );
	header( 'X-Robots-Tag: noindex, nofollow' );
}
if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'HEAD' === $_SERVER['REQUEST_METHOD'] ) {
	exit;
}
if ( ( defined( 'SCST_RECOVERY_MODE' ) && SCST_RECOVERY_MODE ) || ! is_file( 'SCST_PLUGIN_FILE' ) ) {
	echo 'SCST_GENERIC_HTML';
	exit;
}
$scst_slots    = array(
	'a' => scst_db_error_read_slot( __DIR__ . '/scst-db-error-a.html' ),
	'b' => scst_db_error_read_slot( __DIR__ . '/scst-db-error-b.html' ),
);
$scst_document = scst_db_error_safe_html( $scst_slots );
if ( '' === $scst_document ) {
	echo 'SCST_GENERIC_HTML';
} else {
	echo scst_db_error_safe_html( $scst_slots );
}
exit;
