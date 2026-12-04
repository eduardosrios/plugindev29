<?php
/**
 * Complete native JSON review boundary.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validates native review JSON through the complete protected transfer boundary.
 *
 * @since 1.0.0
 * @param string           $json Unslashed native review document.
 * @param SCST_Portability $portability Protected portability service.
 * @return array|WP_Error Fully checked envelope or rejection.
 */
function scst_portability_decode_document( string $json, SCST_Portability $portability ): array|WP_Error {
	return $portability->scst_decode( $json );
}
