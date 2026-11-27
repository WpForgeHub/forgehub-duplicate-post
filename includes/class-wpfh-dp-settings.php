<?php
/**
 * Settings management for ForgeHub Duplicate Post.
 *
 * @package ForgeHub_Duplicate_Post
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_DP_Settings
 */
class WPFH_DP_Settings {

	/**
	 * Main option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'wpfh_dp_settings';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'copy_thumbnail'  => true,
			'copy_taxonomies' => true,
			'copy_meta'       => true,
			'copy_excerpt'    => true,
			'copy_author'     => false,
			'redirect_to'     => 'list',
		);
	}

	/**
	 * Retrieve merged settings.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION_NAME, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::get_defaults() );
	}

	/**
	 * Sanitize settings on save.
	 *
	 * @param array $raw Raw submitted values.
	 * @return array
	 */
	public static function sanitize( $raw ) {
		$raw         = is_array( $raw ) ? $raw : array();
		$redirect_to = isset( $raw['redirect_to'] ) ? sanitize_key( wp_unslash( $raw['redirect_to'] ) ) : 'list';
		if ( ! in_array( $redirect_to, array( 'list', 'edit' ), true ) ) {
			$redirect_to = 'list';
		}

		return array(
			'copy_thumbnail'  => ! empty( $raw['copy_thumbnail'] ),
			'copy_taxonomies' => ! empty( $raw['copy_taxonomies'] ),
			'copy_meta'       => ! empty( $raw['copy_meta'] ),
			'copy_excerpt'    => ! empty( $raw['copy_excerpt'] ),
			'copy_author'     => ! empty( $raw['copy_author'] ),
			'redirect_to'     => $redirect_to,
		);
	}
}
