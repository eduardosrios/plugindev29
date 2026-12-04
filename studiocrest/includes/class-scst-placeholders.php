<?php
/**
 * Defined user and site tokens with context-specific output.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Expands a finite token set without expressions or remote evaluation.
 *
 * @since 1.0.0
 */
final class SCST_Placeholders {
	/**
	 * Expands supported tokens at the actual rendering boundary.
	 *
	 * HTML preserves already-sanitized rich markup while escaping inserted values.
	 * Text is plain text and must be escaped by its final output caller.
	 *
	 * @since 1.0.0
	 * @param string $text Authored template text.
	 * @param array  $context Optional. user_id and surface values. Default current user.
	 * @param string $output_context Optional. text, html, attribute or url. Default text.
	 * @return string Expanded output, without evaluating unknown tokens.
	 */
	public function scst_expand( $text, array $context = array(), $output_context = 'text' ) {
		$user_id = $context['user_id'] ?? get_current_user_id();
		$user    = get_userdata( $user_id );
		$tokens  = array(
			'site_name'         => get_bloginfo( 'name' ),
			'site_url'          => home_url( '/' ),
			'admin_email'       => get_option( 'admin_email', '' ),
			'user_first_name'   => $user ? $user->first_name : '',
			'user_last_name'    => $user ? $user->last_name : '',
			'user_display_name' => $user ? $user->display_name : '',
			'user_email'        => $user ? $user->user_email : '',
		);
		if ( 'navigation' === ( $context['surface'] ?? '' ) || 'url' === $output_context ) {
			$tokens = array_intersect_key( $tokens, array_flip( array( 'site_name', 'site_url' ) ) );
		}
		$replacements = array();
		foreach ( $tokens as $name => $value ) {
			if ( 'html' === $output_context ) {
				$value = esc_html( $value );
			} elseif ( 'attribute' === $output_context ) {
				$value = esc_attr( $value );
			}
			$replacements[ '{' . $name . '}' ] = $value;
		}
		$result = strtr( $text, $replacements );
		return 'url' === $output_context ? esc_url( $result ) : $result;
	}
}
