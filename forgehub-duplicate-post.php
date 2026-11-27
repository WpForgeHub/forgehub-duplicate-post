<?php
/**
 * Plugin Name:       ForgeHub Duplicate Post
 * Plugin URI:        https://wpforgehub.com/product/duplicate-post/
 * Description:       One-click post, page, and WooCommerce product cloning with featured images, taxonomies, custom fields, and bulk duplication.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WPForgeHub
 * Author URI:        https://wpforgehub.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       forgehub-duplicate-post
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPFH_DP_VERSION', '1.0.0' );
define( 'WPFH_DP_FILE', __FILE__ );
define( 'WPFH_DP_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPFH_DP_URL', plugin_dir_url( __FILE__ ) );

// <wpfh-pro-only>
/**
 * Freemius SDK helper wrapper (included only in the Pro build).
 *
 * @return object
 */
if ( ! function_exists( 'wpfh_dp_fs' ) ) {
	function wpfh_dp_fs() {
		global $wpfh_dp_fs;

		if ( ! isset( $wpfh_dp_fs ) ) {
			$fs_config = apply_filters(
				'wpfh_dp_fs_config',
				array(
					'id'         => get_option( 'wpfh_dp_fs_id', '' ),
					'public_key' => get_option( 'wpfh_dp_fs_public_key', '' ),
				)
			);
			$force_pro = defined( 'WPFH_DP_FORCE_PRO' ) && WPFH_DP_FORCE_PRO;
			$fs_path   = WPFH_DP_PATH . 'freemius/start.php';

			if ( ! $force_pro && ! empty( $fs_config['id'] ) && ! empty( $fs_config['public_key'] ) && file_exists( $fs_path ) ) {
				require_once $fs_path;
				$wpfh_dp_fs = fs_dynamic_init(
					array(
						'id'             => (string) $fs_config['id'],
						'slug'           => 'forgehub-duplicate-post',
						'type'           => 'plugin',
						'public_key'     => (string) $fs_config['public_key'],
						'is_premium'     => false,
						'has_addons'     => false,
						'has_paid_plans' => true,
						'menu'           => array(
							'slug'       => 'forgehub-duplicate-post',
							'first-path' => 'options-general.php?page=forgehub-duplicate-post',
							'parent'     => array(
								'slug' => 'options-general.php',
							),
						),
					)
				);
				$wpfh_dp_fs->add_action( 'after_uninstall', 'wpfh_dp_uninstall_cleanup' );
			} else {
				$wpfh_dp_fs = new class( $force_pro ) {
					private $force_pro;

					public function __construct( $force_pro = false ) {
						$this->force_pro = (bool) $force_pro;
					}

					public function can_use_premium_code() {
						if ( $this->force_pro ) {
							return true;
						}
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_can_use_premium_code__forgehub-duplicate-post', false );
					}

					public function is__premium_only() {
						return $this->can_use_premium_code();
					}

					public function is_plan( $plan ) {
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_is_plan__forgehub-duplicate-post', false, $plan );
					}

					public function get_upgrade_url() {
						return 'https://wpforgehub.com/product/duplicate-post/#pricing';
					}
				};
			}
		}

		return $wpfh_dp_fs;
	}

	wpfh_dp_fs();
}

/**
 * Cleanup plugin data on uninstall (Pro build via after_uninstall hook).
 *
 * @return void
 */
function wpfh_dp_uninstall_cleanup() {
	delete_option( 'wpfh_dp_settings' );
	delete_option( 'wpfh_dp_pro_settings' );
	delete_option( 'wpfh_dp_review_nudge' );
}
// </wpfh-pro-only>

/**
 * Return the canonical upgrade URL.
 *
 * @return string
 */
function wpfh_dp_get_upgrade_url() {
	$url = 'https://wpforgehub.com/product/duplicate-post/#pricing';
	// <wpfh-pro-only>
	if ( function_exists( 'wpfh_dp_fs' ) ) {
		$url = wpfh_dp_fs()->get_upgrade_url();
	}
	// </wpfh-pro-only>
	return $url;
}

/**
 * Check whether Pro features are available and licensed.
 *
 * @return bool
 */
function wpfh_dp_is_pro() {
	$is_pro = false;
	// <wpfh-pro-only>
	$is_pro = file_exists( WPFH_DP_PATH . 'includes/pro/class-wpfh-dp-pro.php' )
		&& function_exists( 'wpfh_dp_fs' )
		&& wpfh_dp_fs()->can_use_premium_code();
	// </wpfh-pro-only>
	return $is_pro;
}

/**
 * Main Plugin Bootstrap Class.
 */
final class WPFH_Duplicate_Post {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_Duplicate_Post|null
	 */
	private static $instance = null;

	/**
	 * Review nudge instance.
	 *
	 * @var WPFH_Review_Nudge|null
	 */
	private $review_nudge = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_Duplicate_Post
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ), 10 );
		add_filter( 'plugin_action_links_' . plugin_basename( WPFH_DP_FILE ), array( $this, 'action_links' ) );
		register_activation_hook( WPFH_DP_FILE, array( $this, 'on_activate' ) );
	}

	/**
	 * Initialize default options on first activation.
	 *
	 * @return void
	 */
	public function on_activate() {
		require_once WPFH_DP_PATH . 'includes/class-wpfh-dp-settings.php';
		if ( false === get_option( WPFH_DP_Settings::OPTION_NAME, false ) ) {
			add_option( WPFH_DP_Settings::OPTION_NAME, WPFH_DP_Settings::get_defaults() );
		}
	}

	/**
	 * Initialize plugin modules.
	 *
	 * @return void
	 */
	public function init() {
		require_once WPFH_DP_PATH . 'includes/class-wpfh-review-nudge.php';
		require_once WPFH_DP_PATH . 'includes/class-wpfh-dp-settings.php';
		require_once WPFH_DP_PATH . 'includes/class-wpfh-dp-cloner.php';
		require_once WPFH_DP_PATH . 'includes/class-wpfh-dp-admin.php';

		$this->review_nudge = new WPFH_Review_Nudge(
			array(
				'plugin_slug'   => 'forgehub-duplicate-post',
				'plugin_name'   => 'ForgeHub Duplicate Post',
				'option_prefix' => 'wpfh_dp',
				'github_url'    => 'https://github.com/WpForgeHub/forgehub-duplicate-post',
				'min_actions'   => 5,
				'min_days'      => 7,
				'trigger_mode'  => 'or',
				'screens'       => array( 'settings_page_forgehub-duplicate-post', 'edit-post', 'edit-page' ),
			)
		);
		$this->review_nudge->register();

		WPFH_DP_Cloner::get_instance();
		WPFH_DP_Admin::get_instance();

		// <wpfh-pro-only>
		if ( wpfh_dp_is_pro() ) {
			$pro_file = WPFH_DP_PATH . 'includes/pro/class-wpfh-dp-pro.php';
			if ( file_exists( $pro_file ) ) {
				require_once $pro_file;
				WPFH_DP_Pro::get_instance();
			}
		}
		// </wpfh-pro-only>
	}

	/**
	 * Return review nudge instance.
	 *
	 * @return WPFH_Review_Nudge|null
	 */
	public function get_review_nudge() {
		return $this->review_nudge;
	}

	/**
	 * Add Settings and calm Priority Support & Pro links to the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=forgehub-duplicate-post' ) ),
			esc_html__( 'Settings', 'forgehub-duplicate-post' )
		);
		array_unshift( $links, $settings_link );

		if ( ! wpfh_dp_is_pro() ) {
			$links[] = sprintf(
				'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
				esc_url( wpfh_dp_get_upgrade_url() ),
				esc_html__( 'Priority Support & Pro', 'forgehub-duplicate-post' )
			);
		}

		return $links;
	}
}

WPFH_Duplicate_Post::get_instance();
