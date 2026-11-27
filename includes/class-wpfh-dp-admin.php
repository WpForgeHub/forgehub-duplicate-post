<?php
/**
 * Admin settings page for ForgeHub Duplicate Post.
 *
 * @package ForgeHub_Duplicate_Post
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_DP_Admin
 */
class WPFH_DP_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_DP_Admin|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_DP_Admin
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
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register Settings > Duplicate Post submenu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'ForgeHub Duplicate Post', 'forgehub-duplicate-post' ),
			__( 'Duplicate Post', 'forgehub-duplicate-post' ),
			'manage_options',
			'forgehub-duplicate-post',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register plugin settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'wpfh_dp_settings_group',
			WPFH_DP_Settings::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'WPFH_DP_Settings', 'sanitize' ),
				'default'           => WPFH_DP_Settings::get_defaults(),
			)
		);
	}

	/**
	 * Enqueue admin CSS with filemtime() cache busting.
	 *
	 * @param string $hook Current admin hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_forgehub-duplicate-post' !== $hook ) {
			return;
		}

		$css_file = WPFH_DP_PATH . 'assets/css/admin.css';
		wp_enqueue_style(
			'wpfh-dp-admin',
			WPFH_DP_URL . 'assets/css/admin.css',
			array(),
			file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_DP_VERSION
		);
	}

	/**
	 * Render the Settings > Duplicate Post page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = WPFH_DP_Settings::get();
		$is_pro   = wpfh_dp_is_pro();
		?>
		<div class="wrap wpfh-dp-wrap">
			<div class="wpfh-dp-header">
				<div>
					<h1><?php esc_html_e( 'ForgeHub Duplicate Post', 'forgehub-duplicate-post' ); ?></h1>
					<p class="wpfh-dp-subtitle">
						<?php esc_html_e( 'Clone posts and pages in one click with featured images, categories, tags, and custom fields — zero frontend bloat.', 'forgehub-duplicate-post' ); ?>
					</p>
				</div>
				<span class="wpfh-dp-badge <?php echo $is_pro ? 'wpfh-dp-badge-pro' : 'wpfh-dp-badge-free'; ?>">
					<?php echo $is_pro ? esc_html__( 'Pro Active', 'forgehub-duplicate-post' ) : esc_html__( 'Free Edition', 'forgehub-duplicate-post' ); ?>
				</span>
			</div>

			<div class="wpfh-dp-card">
				<h2><?php esc_html_e( 'Elements to Copy', 'forgehub-duplicate-post' ); ?></h2>
				<form method="post" action="options.php">
					<?php settings_fields( 'wpfh_dp_settings_group' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Cloned Content Fields', 'forgehub-duplicate-post' ); ?></th>
							<td>
								<fieldset>
									<label class="wpfh-dp-check">
										<input type="checkbox" name="<?php echo esc_attr( WPFH_DP_Settings::OPTION_NAME ); ?>[copy_thumbnail]" value="1" <?php checked( ! empty( $settings['copy_thumbnail'] ) ); ?> />
										<?php esc_html_e( 'Featured Image (Thumbnail)', 'forgehub-duplicate-post' ); ?>
									</label>
									<label class="wpfh-dp-check">
										<input type="checkbox" name="<?php echo esc_attr( WPFH_DP_Settings::OPTION_NAME ); ?>[copy_taxonomies]" value="1" <?php checked( ! empty( $settings['copy_taxonomies'] ) ); ?> />
										<?php esc_html_e( 'Taxonomies (Categories, Tags & Custom Terms)', 'forgehub-duplicate-post' ); ?>
									</label>
									<label class="wpfh-dp-check">
										<input type="checkbox" name="<?php echo esc_attr( WPFH_DP_Settings::OPTION_NAME ); ?>[copy_meta]" value="1" <?php checked( ! empty( $settings['copy_meta'] ) ); ?> />
										<?php esc_html_e( 'Custom Fields (Post Meta)', 'forgehub-duplicate-post' ); ?>
									</label>
									<label class="wpfh-dp-check">
										<input type="checkbox" name="<?php echo esc_attr( WPFH_DP_Settings::OPTION_NAME ); ?>[copy_excerpt]" value="1" <?php checked( ! empty( $settings['copy_excerpt'] ) ); ?> />
										<?php esc_html_e( 'Excerpt', 'forgehub-duplicate-post' ); ?>
									</label>
									<label class="wpfh-dp-check">
										<input type="checkbox" name="<?php echo esc_attr( WPFH_DP_Settings::OPTION_NAME ); ?>[copy_author]" value="1" <?php checked( ! empty( $settings['copy_author'] ) ); ?> />
										<?php esc_html_e( 'Keep Original Author (unchecked assigns the current user)', 'forgehub-duplicate-post' ); ?>
									</label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpfh-dp-redirect"><?php esc_html_e( 'After Cloning Redirect', 'forgehub-duplicate-post' ); ?></label></th>
							<td>
								<select id="wpfh-dp-redirect" name="<?php echo esc_attr( WPFH_DP_Settings::OPTION_NAME ); ?>[redirect_to]" class="regular-text">
									<option value="list" <?php selected( $settings['redirect_to'], 'list' ); ?>>
										<?php esc_html_e( 'Stay on list screen with confirmation notice', 'forgehub-duplicate-post' ); ?>
									</option>
									<option value="edit" <?php selected( $settings['redirect_to'], 'edit' ); ?>>
										<?php esc_html_e( 'Open the cloned draft directly in the editor', 'forgehub-duplicate-post' ); ?>
									</option>
								</select>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Save Settings', 'forgehub-duplicate-post' ) ); ?>
				</form>
			</div>

			<?php do_action( 'wpfh_dp_admin_pro_sections', $settings ); ?>

			<?php if ( ! $is_pro ) : ?>
				<p class="wpfh-dp-footer-note">
					<?php esc_html_e( 'Need WooCommerce product & variation cloning, bulk clone actions, custom title prefix/suffix, or role-based permissions?', 'forgehub-duplicate-post' ); ?>
					<a href="<?php echo esc_url( wpfh_dp_get_upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Priority Support & Pro', 'forgehub-duplicate-post' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}
}
