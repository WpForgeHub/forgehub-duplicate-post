<?php
/**
 * Core cloning engine for ForgeHub Duplicate Post.
 *
 * @package ForgeHub_Duplicate_Post
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_DP_Cloner
 */
class WPFH_DP_Cloner {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_DP_Cloner|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_DP_Cloner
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
		add_filter( 'post_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_filter( 'page_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_action( 'admin_action_wpfh_dp_clone', array( $this, 'handle_single_clone' ) );
		add_action( 'admin_notices', array( $this, 'render_clone_notice' ) );
	}

	/**
	 * Return post types allowed for cloning.
	 *
	 * @return array
	 */
	public function get_allowed_post_types() {
		return (array) apply_filters( 'wpfh_dp_allowed_post_types', array( 'post', 'page' ) );
	}

	/**
	 * Check whether the current user is allowed to clone a given post.
	 *
	 * @param WP_Post $post Source post object.
	 * @return bool
	 */
	public function can_clone_post( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		if ( ! in_array( $post->post_type, $this->get_allowed_post_types(), true ) ) {
			return false;
		}

		$post_type_obj = get_post_type_object( $post->post_type );
		$cap           = ( $post_type_obj && isset( $post_type_obj->cap->edit_posts ) ) ? $post_type_obj->cap->edit_posts : 'edit_posts';
		$can_clone     = current_user_can( $cap ) && current_user_can( 'edit_post', $post->ID );

		return (bool) apply_filters( 'wpfh_dp_can_user_clone', $can_clone, $post );
	}

	/**
	 * Add one-click Clone link to Posts, Pages, and enabled post type list tables.
	 *
	 * @param array   $actions Existing row actions.
	 * @param WP_Post $post    Current post object.
	 * @return array
	 */
	public function add_row_action( $actions, $post ) {
		if ( ! $this->can_clone_post( $post ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			admin_url( 'admin.php?action=wpfh_dp_clone&post=' . absint( $post->ID ) ),
			'wpfh_dp_clone_' . absint( $post->ID )
		);

		$actions['wpfh_dp_clone'] = sprintf(
			'<a href="%s" aria-label="%s">%s</a>',
			esc_url( $url ),
			/* translators: %s: post title */
			esc_attr( sprintf( __( 'Clone &#8220;%s&#8221;', 'forgehub-duplicate-post' ), get_the_title( $post ) ) ),
			esc_html__( 'Clone', 'forgehub-duplicate-post' )
		);

		return $actions;
	}

	/**
	 * Handle admin.php?action=wpfh_dp_clone&post=ID requests.
	 *
	 * @return void
	 */
	public function handle_single_clone() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! $post_id ) {
			wp_die( esc_html__( 'No post specified for cloning.', 'forgehub-duplicate-post' ) );
		}

		check_admin_referer( 'wpfh_dp_clone_' . $post_id );

		$source = get_post( $post_id );
		if ( ! $source || ! $this->can_clone_post( $source ) ) {
			wp_die( esc_html__( 'You do not have permission to clone this item.', 'forgehub-duplicate-post' ), 403 );
		}

		$new_id = $this->clone_post( $source );
		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}

		$settings = WPFH_DP_Settings::get();
		if ( 'edit' === $settings['redirect_to'] ) {
			$redirect = get_edit_post_link( $new_id, 'raw' );
		} else {
			$redirect = add_query_arg(
				array(
					'post_type'       => $source->post_type,
					'wpfh_dp_cloned'  => 1,
					'wpfh_dp_new_id'  => $new_id,
				),
				admin_url( 'edit.php' )
			);
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Clone a single post into a draft copy with featured image, taxonomies, and post meta.
	 *
	 * @param WP_Post $source Source post object.
	 * @return int|WP_Error New post ID or WP_Error on failure.
	 */
	public function clone_post( $source ) {
		if ( ! $source instanceof WP_Post ) {
			return new WP_Error( 'wpfh_dp_invalid_post', __( 'Invalid source post.', 'forgehub-duplicate-post' ) );
		}

		$settings  = WPFH_DP_Settings::get();
		$author_id = ! empty( $settings['copy_author'] ) ? (int) $source->post_author : get_current_user_id();

		$post_args = array(
			'post_title'     => $source->post_title . ' ' . __( '(Copy)', 'forgehub-duplicate-post' ),
			'post_content'   => $source->post_content,
			'post_excerpt'   => ! empty( $settings['copy_excerpt'] ) ? $source->post_excerpt : '',
			'post_status'    => 'draft',
			'post_type'      => $source->post_type,
			'post_author'    => $author_id,
			'post_parent'    => (int) $source->post_parent,
			'menu_order'     => (int) $source->menu_order,
			'comment_status' => $source->comment_status,
			'ping_status'    => $source->ping_status,
			'post_password'  => $source->post_password,
		);

		$post_args = (array) apply_filters( 'wpfh_dp_clone_post_args', $post_args, $source, $settings );

		$new_id = wp_insert_post( wp_slash( $post_args ), true );
		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}

		// Clone taxonomies (categories, tags, and custom taxonomies).
		if ( ! empty( $settings['copy_taxonomies'] ) ) {
			$taxonomies = get_object_taxonomies( $source->post_type );
			foreach ( (array) $taxonomies as $taxonomy ) {
				$term_ids = wp_get_object_terms( $source->ID, $taxonomy, array( 'fields' => 'ids' ) );
				if ( ! is_wp_error( $term_ids ) && ! empty( $term_ids ) ) {
					wp_set_object_terms( $new_id, $term_ids, $taxonomy, false );
				}
			}
		}

		// Clone custom fields (post meta), excluding unsafe lock keys.
		$excluded_meta = (array) apply_filters(
			'wpfh_dp_excluded_meta_keys',
			array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date' ),
			$source
		);

		if ( ! empty( $settings['copy_meta'] ) ) {
			$all_meta = get_post_meta( $source->ID );
			if ( is_array( $all_meta ) ) {
				foreach ( $all_meta as $meta_key => $values ) {
					if ( in_array( $meta_key, $excluded_meta, true ) ) {
						continue;
					}
					if ( '_thumbnail_id' === $meta_key && empty( $settings['copy_thumbnail'] ) ) {
						continue;
					}
					foreach ( (array) $values as $meta_value ) {
						add_post_meta( $new_id, $meta_key, maybe_unserialize( $meta_value ) );
					}
				}
			}
		} elseif ( ! empty( $settings['copy_thumbnail'] ) ) {
			$thumb_id = get_post_thumbnail_id( $source->ID );
			if ( $thumb_id ) {
				set_post_thumbnail( $new_id, $thumb_id );
			}
		}

		$plugin = WPFH_Duplicate_Post::get_instance();
		if ( $plugin->get_review_nudge() ) {
			$plugin->get_review_nudge()->record_success();
		}

		do_action( 'wpfh_dp_after_clone_post', $new_id, $source, $settings );

		return (int) $new_id;
	}

	/**
	 * Display confirmation admin notice after single or bulk clone.
	 *
	 * @return void
	 */
	public function render_clone_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['wpfh_dp_cloned'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$count = absint( $_GET['wpfh_dp_cloned'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$new_id = isset( $_GET['wpfh_dp_new_id'] ) ? absint( $_GET['wpfh_dp_new_id'] ) : 0;

		if ( $count <= 0 ) {
			return;
		}

		echo '<div class="notice notice-success is-dismissible"><p>';
		if ( 1 === $count && $new_id > 0 ) {
			$edit_link = get_edit_post_link( $new_id );
			echo esc_html__( 'Draft copy created successfully.', 'forgehub-duplicate-post' ) . ' ';
			if ( $edit_link ) {
				printf(
					'<a href="%s">%s</a>',
					esc_url( $edit_link ),
					esc_html__( 'Edit cloned draft', 'forgehub-duplicate-post' )
				);
			}
		} else {
			printf(
				/* translators: %d: number of cloned items */
				esc_html__( 'Successfully cloned %d items as drafts.', 'forgehub-duplicate-post' ),
				(int) $count
			);
		}
		echo '</p></div>';
	}
}
