<?php
/**
 * PHP-only bounded snapshot encoding and complete-generation selection.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads self-contained public snapshots without WordPress or database APIs.
 *
 * @since 1.0.0
 */
class SCST_Public_Snapshot {
	/**
	 * Encodes a complete checksummed generation of already escaped public HTML.
	 *
	 * @since 1.0.0
	 * @param string $html Fully escaped/allowlisted self-contained document.
	 * @param string $installation_id Canonical local installation UUID.
	 * @param int    $generation Positive monotonic generation.
	 * @return string|false Complete slot bytes or invalid-input failure.
	 */
	public static function scst_encode( $html, $installation_id, $generation ) {
		if ( ! is_string( $html ) || strlen( $html ) > 8 * 1024 * 1024 || 0 !== strpos( $html, '<!doctype html>' ) || ! is_string( $installation_id ) || ! preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $installation_id ) || ! is_int( $generation ) || $generation < 1 || $generation >= PHP_INT_MAX ) {
			return false;
		}
		return "<!--\nStudioCrest Installation: " . $installation_id . "\nStudioCrest Marker: SCST_DB_ERROR_V1\nStudioCrest Generation: " . $generation . "\nStudioCrest Payload SHA256: " . hash( 'sha256', $html ) . "\nStudioCrest Payload Bytes: " . strlen( $html ) . "\n-->\n" . $html;
	}

	/**
	 * Rejects incomplete, corrupt or differently owned slot contents.
	 *
	 * @since 1.0.0
	 * @param mixed  $bytes Complete bytes read from one fixed slot.
	 * @param string $installation_id Expected local installation UUID.
	 * @return array|false Verified generation/html/payload hash or rejection.
	 */
	public static function scst_parse( $bytes, $installation_id ) {
		if ( ! is_string( $bytes ) || strlen( $bytes ) > 8 * 1024 * 1024 + 1024 ) {
			return false;
		}
		$pattern = '/\A<!--\nStudioCrest Installation: ([a-f0-9-]{36})\nStudioCrest Marker: SCST_DB_ERROR_V1\nStudioCrest Generation: ([1-9][0-9]{0,18})\nStudioCrest Payload SHA256: ([a-f0-9]{64})\nStudioCrest Payload Bytes: ([1-9][0-9]{0,8})\n-->\n/';
		if ( ! preg_match( $pattern, $bytes, $matches ) || ! hash_equals( $installation_id, $matches[1] ) || (string) (int) $matches[2] !== $matches[2] || (int) $matches[2] >= PHP_INT_MAX ) {
			return false;
		}
		$html = substr( $bytes, strlen( $matches[0] ) );
		if ( strlen( $html ) !== (int) $matches[4] || 0 !== strpos( $html, '<!doctype html>' ) || ! hash_equals( $matches[3], hash( 'sha256', $html ) ) ) {
			return false;
		}
		return array(
			'generation'     => (int) $matches[2],
			'html'           => $html,
			'payload_sha256' => $matches[3],
		);
	}

	/**
	 * Selects the newest complete slot, preserving the earlier valid fallback.
	 *
	 * @since 1.0.0
	 * @param array  $slots Map of fixed a/b slot names to bytes or false.
	 * @param string $installation_id Expected local UUID.
	 * @return array|false Selected verified slot including its name, or false.
	 */
	public static function scst_select( $slots, $installation_id ) {
		$selected = false;
		foreach ( array( 'a', 'b' ) as $name ) {
			$parsed = self::scst_parse( $slots[ $name ] ?? false, $installation_id );
			if ( false !== $parsed && ( false === $selected || $parsed['generation'] > $selected['generation'] ) ) {
				$selected = array_merge( $parsed, array( 'slot' => $name ) );
			}
		}
		return $selected;
	}
}
