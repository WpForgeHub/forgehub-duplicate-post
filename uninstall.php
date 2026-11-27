<?php
/**
 * Uninstall cleanup for ForgeHub Duplicate Post (Free build).
 *
 * @package ForgeHub_Duplicate_Post
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpfh_dp_settings' );
delete_option( 'wpfh_dp_pro_settings' );
delete_option( 'wpfh_dp_review_nudge' );
