<?php
/**
 * Pro module for ForgeHub Duplicate Post: WooCommerce Product & Variations Cloning, Bulk Clone, Prefix/Suffix, Role Rules.
 *
 * @package ForgeHub_Duplicate_Post
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_DP_Pro
 */
class WPFH_DP_Pro {

	/**
	 * Pro settings option name.
	 *
	 * @var string
	 */
	const PRO_OPTION = 'wpfh_dp_pro_settings';

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_DP_Pro|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_DP_Pro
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
		add_action( 'admin_init', array( $this, 'register_pro_settings' ) );
		add_action( 'admin_init', array( $this, 'register_bulk_hooks' ) );
		add_filter( 'wpfh_dp_allowed_post_types', array( $this, 'filter_allowed_post_types' ) );
		add_filter( 'wpfh_dp_can_user_clone', array( $this, 'filter_user_role_permission' ), 10, 2 );
		add_filter( 'wpfh_dp_clone_post_args', array( $this, 'filter_clone_post_args' ), 10, 3 );
		add_action( 'wpfh_dp_after_clone_post', array( $this, 'clone_woocommerce_product_extras' ), 10, 3 );
		add_action( 'wpfh_dp_admin_pro_sections', array( $this, 'render_pro_sections' ) );
	}

	/**
	 * Default Pro settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enable_woocommerce' => true,
			'enable_bulk_clone'  => true,
			'title_prefix'       => '',
			'title_suffix'       => ' (Copy)',
			'clone_status'       => 'draft',
			'allowed_roles'      => array( 'administrator', 'editor', 'shop_manager' ),
		);
	}

	/**
	 * Retrieve merged Pro settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( self::PRO_OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::get_defaults() );
	}

	/**
	 * Register Pro settings group.
	 *
	 * @return void
	 */
	public function register_pro_settings() {
		register_setting(
			'wpfh_dp_pro_settings_group',
			self::PRO_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_pro_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Sanitize Pro settings.
	 *
	 * @param array $raw Raw input.
	 * @return array
	 */
	public function sanitize_pro_settings( $raw ) {
		$raw          = is_array( $raw ) ? $raw : array();
		$clone_status = isset( $raw['clone_status'] ) ? sanitize_key( wp_unslash( $raw['clone_status'] ) ) : 'draft';
		if ( ! in_array( $clone_status, array( 'draft', 'pending' ), true ) ) {
			$clone_status = 'draft';
		}

		$wp_roles      = wp_roles();
		$valid_roles   = $wp_roles ? array_keys( $wp_roles->roles ) : array( 'administrator' );
		$allowed_roles = array();
		if ( isset( $raw['allowed_roles'] ) && is_array( $raw['allowed_roles'] ) ) {
			foreach ( $raw['allowed_roles'] as $role ) {
				$role = sanitize_key( wp_unslash( $role ) );
				if ( in_array( $role, $valid_roles, true ) ) {
					$allowed_roles[] = $role;
				}
			}
		}
		if ( empty( $allowed_roles ) ) {
			$allowed_roles = array( 'administrator' );
		}

		return array(
			'enable_woocommerce' => ! empty( $raw['enable_woocommerce'] ),
			'enable_bulk_clone'  => ! empty( $raw['enable_bulk_clone'] ),
			'title_prefix'       => isset( $raw['title_prefix'] ) ? sanitize_text_field( wp_unslash( $raw['title_prefix'] ) ) : '',
			'title_suffix'       => isset( $raw['title_suffix'] ) ? sanitize_text_field( wp_unslash( $raw['title_suffix'] ) ) : '',
			'clone_status'       => $clone_status,
			'allowed_roles'      => array_values( array_unique( $allowed_roles ) ),
		);
	}

	/**
	 * Extend allowed post types with WooCommerce products.
	 *
	 * @param array $types Core allowed types.
	 * @return array
	 */
	public function filter_allowed_post_types( $types ) {
		$pro = self::get_settings();
		if ( ! empty( $pro['enable_woocommerce'] ) && post_type_exists( 'product' ) ) {
			$types[] = 'product';
		}
		return array_values( array_unique( (array) $types ) );
	}

	/**
	 * Enforce role-based cloning permissions.
	 *
	 * @param bool    $can_clone Base capability check result.
	 * @param WP_Post $post      Source post.
	 * @return bool
	 */
	public function filter_user_role_permission( $can_clone, $post ) {
		unset( $post );
		if ( ! $can_clone ) {
			return false;
		}
		if ( is_super_admin() ) {
			return true;
		}

		$pro  = self::get_settings();
		$user = wp_get_current_user();
		if ( ! $user || empty( $user->roles ) ) {
			return false;
		}

		$allowed = (array) $pro['allowed_roles'];
		return ! empty( array_intersect( (array) $user->roles, $allowed ) );
	}

	/**
	 * Apply custom prefix, suffix, and target status to cloned post args.
	 *
	 * @param array   $args     Insert args.
	 * @param WP_Post $source   Source post.
	 * @param array   $settings Core settings.
	 * @return array
	 */
	public function filter_clone_post_args( $args, $source, $settings ) {
		unset( $settings );
		$pro = self::get_settings();

		$prefix = (string) $pro['title_prefix'];
		$suffix = (string) $pro['title_suffix'];

		$args['post_title']  = $prefix . $source->post_title . $suffix;
		$args['post_status'] = in_array( $pro['clone_status'], array( 'draft', 'pending' ), true ) ? $pro['clone_status'] : 'draft';

		return $args;
	}

	/**
	 * Clone WooCommerce product variations and adjust SKU to avoid uniqueness collisions.
	 *
	 * @param int     $new_id   New cloned post ID.
	 * @param WP_Post $source   Source post object.
	 * @param array   $settings Core settings.
	 * @return void
	 */
	public function clone_woocommerce_product_extras( $new_id, $source, $settings ) {
		if ( 'product' !== $source->post_type ) {
			return;
		}

		// Ensure parent product SKU does not collide with the original.
		$sku = get_post_meta( $new_id, '_sku', true );
		if ( is_string( $sku ) && '' !== $sku ) {
			update_post_meta( $new_id, '_sku', $sku . '-copy-' . $new_id );
		}

		// Clone all child product_variation posts for variable products.
		$variations = get_children(
			array(
				'post_parent' => $source->ID,
				'post_type'   => 'product_variation',
				'post_status' => array( 'publish', 'private', 'draft' ),
				'numberposts' => -1,
			)
		);

		if ( empty( $variations ) ) {
			return;
		}

		foreach ( $variations as $variation ) {
			$var_args = array(
				'post_title'   => $variation->post_title,
				'post_name'    => $variation->post_name,
				'post_status'  => $variation->post_status,
				'post_parent'  => $new_id,
				'post_type'    => 'product_variation',
				'menu_order'   => (int) $variation->menu_order,
				'post_excerpt' => $variation->post_excerpt,
				'post_author'  => ! empty( $settings['copy_author'] ) ? (int) $variation->post_author : get_current_user_id(),
			);

			$new_var_id = wp_insert_post( wp_slash( $var_args ), true );
			if ( is_wp_error( $new_var_id ) ) {
				continue;
			}

			$var_meta = get_post_meta( $variation->ID );
			if ( is_array( $var_meta ) ) {
				foreach ( $var_meta as $meta_key => $values ) {
					if ( in_array( $meta_key, array( '_edit_lock', '_edit_last' ), true ) ) {
						continue;
					}
					foreach ( (array) $values as $meta_value ) {
						$val = maybe_unserialize( $meta_value );
						if ( '_sku' === $meta_key && is_string( $val ) && '' !== $val ) {
							$val = $val . '-copy-' . $new_var_id;
						}
						add_post_meta( $new_var_id, $meta_key, $val );
					}
				}
			}
		}

		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $new_id );
		}
	}

	/**
	 * Register Bulk Clone actions on all allowed post type list tables.
	 *
	 * @return void
	 */
	public function register_bulk_hooks() {
		$pro = self::get_settings();
		if ( empty( $pro['enable_bulk_clone'] ) ) {
			return;
		}

		$types = WPFH_DP_Cloner::get_instance()->get_allowed_post_types();
		foreach ( $types as $pt ) {
			add_filter( 'bulk_actions-edit-' . $pt, array( $this, 'add_bulk_action' ) );
			add_filter( 'handle_bulk_actions-edit-' . $pt, array( $this, 'handle_bulk_action' ), 10, 3 );
		}
	}

	/**
	 * Add Clone Selected to Bulk Actions dropdown.
	 *
	 * @param array $bulk_actions Existing actions.
	 * @return array
	 */
	public function add_bulk_action( $bulk_actions ) {
		$bulk_actions['wpfh_dp_bulk_clone'] = __( 'Clone Selected (ForgeHub)', 'forgehub-duplicate-post' );
		return $bulk_actions;
	}

	/**
	 * Execute bulk cloning of selected posts/pages/products.
	 *
	 * @param string $redirect_to Redirect URL.
	 * @param string $doaction    Action name.
	 * @param array  $post_ids    Selected post IDs.
	 * @return string
	 */
	public function handle_bulk_action( $redirect_to, $doaction, $post_ids ) {
		if ( 'wpfh_dp_bulk_clone' !== $doaction || empty( $post_ids ) ) {
			return $redirect_to;
		}

		$cloner = WPFH_DP_Cloner::get_instance();
		$cloned = 0;

		foreach ( (array) $post_ids as $pid ) {
			$source = get_post( absint( $pid ) );
			if ( ! $source || ! $cloner->can_clone_post( $source ) ) {
				continue;
			}
			$res = $cloner->clone_post( $source );
			if ( ! is_wp_error( $res ) && $res > 0 ) {
				++$cloned;
			}
		}

		return add_query_arg( 'wpfh_dp_cloned', $cloned, $redirect_to );
	}

	/**
	 * Render Pro settings card.
	 *
	 * @return void
	 */
	public function render_pro_sections() {
		$pro      = self::get_settings();
		$wp_roles = wp_roles();
		$roles    = $wp_roles ? $wp_roles->get_names() : array();
		?>
		<div class="wpfh-dp-card wpfh-dp-pro-card">
			<h2><?php esc_html_e( 'Pro: WooCommerce Products, Bulk Clone, Prefix/Suffix & Roles', 'forgehub-duplicate-post' ); ?></h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'wpfh_dp_pro_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'WooCommerce & Bulk Actions', 'forgehub-duplicate-post' ); ?></th>
						<td>
							<fieldset>
								<label class="wpfh-dp-check">
									<input type="checkbox" name="<?php echo esc_attr( self::PRO_OPTION ); ?>[enable_woocommerce]" value="1" <?php checked( ! empty( $pro['enable_woocommerce'] ) ); ?> />
									<?php esc_html_e( 'Enable WooCommerce Product & Child Variations cloning (with automatic SKU suffix)', 'forgehub-duplicate-post' ); ?>
								</label>
								<label class="wpfh-dp-check">
									<input type="checkbox" name="<?php echo esc_attr( self::PRO_OPTION ); ?>[enable_bulk_clone]" value="1" <?php checked( ! empty( $pro['enable_bulk_clone'] ) ); ?> />
									<?php esc_html_e( 'Add "Clone Selected" Bulk Action to Posts, Pages, and Products tables', 'forgehub-duplicate-post' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpfh-dp-prefix"><?php esc_html_e( 'Clone Title Prefix', 'forgehub-duplicate-post' ); ?></label></th>
						<td>
							<input type="text" id="wpfh-dp-prefix" name="<?php echo esc_attr( self::PRO_OPTION ); ?>[title_prefix]" value="<?php echo esc_attr( $pro['title_prefix'] ); ?>" class="regular-text" placeholder="[Draft] " />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpfh-dp-suffix"><?php esc_html_e( 'Clone Title Suffix', 'forgehub-duplicate-post' ); ?></label></th>
						<td>
							<input type="text" id="wpfh-dp-suffix" name="<?php echo esc_attr( self::PRO_OPTION ); ?>[title_suffix]" value="<?php echo esc_attr( $pro['title_suffix'] ); ?>" class="regular-text" placeholder=" (Copy)" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpfh-dp-status"><?php esc_html_e( 'Default Cloned Status', 'forgehub-duplicate-post' ); ?></label></th>
						<td>
							<select id="wpfh-dp-status" name="<?php echo esc_attr( self::PRO_OPTION ); ?>[clone_status]" class="regular-text">
								<option value="draft" <?php selected( $pro['clone_status'], 'draft' ); ?>><?php esc_html_e( 'Draft', 'forgehub-duplicate-post' ); ?></option>
								<option value="pending" <?php selected( $pro['clone_status'], 'pending' ); ?>><?php esc_html_e( 'Pending Review', 'forgehub-duplicate-post' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Role-Based Permissions', 'forgehub-duplicate-post' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( $roles as $role_key => $role_label ) : ?>
									<label class="wpfh-dp-check">
										<input type="checkbox" name="<?php echo esc_attr( self::PRO_OPTION ); ?>[allowed_roles][]" value="<?php echo esc_attr( $role_key ); ?>" <?php checked( in_array( $role_key, (array) $pro['allowed_roles'], true ) ); ?> />
										<?php echo esc_html( translate_user_role( $role_label ) ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Pro Settings', 'forgehub-duplicate-post' ) ); ?>
			</form>
		</div>
		<?php
	}
}
