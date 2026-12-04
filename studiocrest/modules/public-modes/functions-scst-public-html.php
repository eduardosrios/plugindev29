<?php
/**
 * Escaped public markup and its fixed message vocabulary.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;


/**
 * Returns the fixed message vocabulary shared by validation and public output.
 *
 * @since 1.0.0
 * @return array Allowed message elements and attributes.
 */
function scst_public_allowed_html() {
	return array(
		'p'          => array(),
		'br'         => array(),
		'strong'     => array(),
		'em'         => array(),
		'ul'         => array(),
		'ol'         => array(),
		'li'         => array(),
		'h2'         => array(),
		'h3'         => array(),
		'blockquote' => array(),
		'a'          => array(
			'href'  => true,
			'title' => true,
		),
	);
}


/**
 * Returns safe public body markup without starting authentication or writes.
 *
 * @since 1.0.0
 * @param array  $settings Typed presentation.
 * @param string $logo Optional locally resolved image. Default empty.
 * @param bool   $preview Optional inert preview banner. Default false.
 * @return string Escaped/allowlisted presentation markup.
 */
function scst_body_html( $settings, $logo = '', $preview = false ) {
	$html = '<main class="scst-public-card" id="scst-public-content">';
	if ( $preview ) {
		$html .= '<p class="scst-public-preview">' . esc_html__( 'Preview only. Settings, site mode and operational files are unchanged.', 'studiocrest' ) . '</p>';
	}
	// The image helper supplies a verified local HTTP URL or a percent-encoded raster data URI.
	// Attribute escaping preserves binary %0A/%0D bytes that URL cleanup would remove.
	if ( '' !== $logo ) {
		$html .= '<img class="scst-public-logo" src="' . esc_attr( $logo ) . '" alt="' . esc_attr( $settings['logo_alt'] ) . '">';
	}
	$html .= '<h1>' . esc_html( $settings['title'] ) . '</h1><div class="scst-public-message">' . wp_kses( $settings['content'], scst_public_allowed_html() ) . '</div>';
	if ( isset( $settings['countdown_enabled'], $settings['expires_at'] ) && true === $settings['countdown_enabled'] ) {
		$html .= '<p class="scst-public-deadline"><time datetime="' . esc_attr( gmdate( 'c', $settings['expires_at'] ) ) . '">';
		/* translators: %s: Scheduled end displayed in the WordPress site timezone. */
		$html .= esc_html( sprintf( __( 'Scheduled end: %s', 'studiocrest' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $settings['expires_at'] ) ) );
		$html .= '</time></p><p class="scst-public-countdown" role="timer" aria-live="off"></p>';
	}
	if ( '' !== $settings['support_url'] ) {
		$html .= '<p><a class="scst-public-support" href="' . esc_url( $settings['support_url'] ) . '">' . esc_html( $settings['support_label'] ) . '</a></p>';
	}
	return $html . '</main>';
}
