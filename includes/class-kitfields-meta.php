<?php
/**
 * Meta boxes, term fields and user profile fields.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_Meta {

	/** @var bool */
	protected $term_hooks_registered = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ), 10, 2 );
		add_action( 'save_post', array( $this, 'save_post' ), 10, 2 );
		add_action( 'init', array( $this, 'register_term_hooks' ), 30 );

		add_action( 'show_user_profile', array( $this, 'render_user_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'render_user_fields' ) );
		add_action( 'user_new_form', array( $this, 'render_new_user_fields' ) );
		add_action( 'personal_options_update', array( $this, 'save_user_fields' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user_fields' ) );
		add_action( 'user_register', array( $this, 'save_user_fields' ) );
	}

	/* ---------------------------------------------------------------------
	 * Posts
	 * ------------------------------------------------------------------ */

	/**
	 * Register meta boxes for matching groups.
	 *
	 * @param string  $post_type Post type.
	 * @param WP_Post $post      Post.
	 */
	public function add_meta_boxes( $post_type, $post ) {
		$post_id = ( $post && isset( $post->ID ) ) ? (int) $post->ID : 0;
		$context = array(
			'type'      => 'post',
			'post_id'   => $post_id,
			'post_type' => $post_type,
		);
		$groups = KitFields_Fields::get_groups_for_context( $context );
		foreach ( $groups as $group ) {
			add_meta_box(
				'kitfields-' . $group['key'],
				$group['title'],
				array( $this, 'render_metabox' ),
				$post_type,
				'normal',
				'high',
				array( 'group' => $group )
			);
		}
	}

	/**
	 * Render post meta box.
	 *
	 * @param WP_Post $post Post.
	 * @param array   $box  Box args.
	 */
	public function render_metabox( $post, $box ) {
		if ( empty( $box['args']['group'] ) ) {
			return;
		}
		$group  = $box['args']['group'];
		$source = array(
			'type' => 'post',
			'id'   => (int) $post->ID,
			'slug' => '',
		);
		$values = KitFields_Fields::get_raw_group_values( $group, $source );

		wp_nonce_field( 'kitfields_meta_' . $group['key'], 'kitfields_nonce_' . $group['key'] );
		if ( ! empty( $group['description'] ) ) {
			echo '<p class="kit-group-description">' . esc_html( $group['description'] ) . '</p>';
		}
		KitFields_Renderer::render_group( $group, $values, 'kitfields[' . $group['key'] . ']' );
	}

	/**
	 * Save post meta boxes.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public function save_post( $post_id, $post = null ) {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		$post = $post ? $post : get_post( $post_id );
		if ( ! $post || 'attachment' === $post->post_type ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$source = array(
			'type' => 'post',
			'id'   => (int) $post_id,
			'slug' => '',
		);
		foreach ( KitFields_Data::get_groups( true ) as $group ) {
			$nonce_name = 'kitfields_nonce_' . $group['key'];
			if ( ! isset( $_POST[ $nonce_name ] ) ) {
				continue;
			}
			$nonce = sanitize_text_field( wp_unslash( $_POST[ $nonce_name ] ) );
			if ( ! wp_verify_nonce( $nonce, 'kitfields_meta_' . $group['key'] ) ) {
				continue;
			}
			$posted_all = isset( $_POST['kitfields'] ) && is_array( $_POST['kitfields'] ) ? wp_unslash( $_POST['kitfields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$posted     = isset( $posted_all[ $group['key'] ] ) && is_array( $posted_all[ $group['key'] ] ) ? $posted_all[ $group['key'] ] : array();
			KitFields_Fields::save_posted_group( $group, $posted, $source );
		}
	}

	/* ---------------------------------------------------------------------
	 * Terms
	 * ------------------------------------------------------------------ */

	/**
	 * Attach hooks to each taxonomy's term screens.
	 */
	public function register_term_hooks() {
		if ( $this->term_hooks_registered ) {
			return;
		}
		$this->term_hooks_registered = true;
		$skip     = array( 'nav_menu', 'link_category', 'post_format', 'wp_theme', 'wp_template_part_area', 'wp_pattern_category', 'product_type', 'product_visibility', 'product_shipping_class' );
		$taxonomies = get_taxonomies( array(), 'names' );
		foreach ( $taxonomies as $taxonomy ) {
			if ( in_array( $taxonomy, $skip, true ) ) {
				continue;
			}
			add_action( $taxonomy . '_add_form_fields', array( $this, 'render_term_add_fields' ), 10, 1 );
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'render_term_edit_fields' ), 10, 2 );
			add_action( 'created_' . $taxonomy, array( $this, 'save_term' ), 10, 2 );
			add_action( 'edited_' . $taxonomy, array( $this, 'save_term' ), 10, 2 );
		}
	}

	/**
	 * Fields on the "Add term" screen.
	 *
	 * @param string $taxonomy Taxonomy.
	 */
	public function render_term_add_fields( $taxonomy ) {
		$this->render_term_fields( $taxonomy, 0 );
	}

	/**
	 * Fields on the "Edit term" screen.
	 *
	 * @param WP_Term $term     Term.
	 * @param string  $taxonomy Taxonomy.
	 */
	public function render_term_edit_fields( $term, $taxonomy ) {
		$this->render_term_fields( $taxonomy, (int) $term->term_id );
	}

	/**
	 * Render term fields.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param int    $term_id  Term ID (0 for new term).
	 */
	protected function render_term_fields( $taxonomy, $term_id ) {
		$context = array(
			'type'     => 'term',
			'taxonomy' => $taxonomy,
			'term_id'  => $term_id,
		);
		$groups = KitFields_Fields::get_groups_for_context( $context );
		if ( empty( $groups ) ) {
			return;
		}
		$source = array(
			'type' => 'term',
			'id'   => $term_id,
			'slug' => $taxonomy,
		);
		$is_edit = ( $term_id > 0 );

		wp_nonce_field( 'kitfields_save_term', 'kitfields_term_nonce' );

		if ( $is_edit ) {
			// Edit-term screen: WordPress fires the hook inside the core <table class="form-table">,
			// so the markup has to be a table row to stay in place.
			echo '<tr class="form-field kit-term-row">';
			echo '<th scope="row">' . esc_html__( 'Additional fields', 'kitfields' ) . '</th>';
			echo '<td>';
		} else {
			echo '<div class="kit-term-fields">';
			echo '<h2 class="kit-term-fields__title">' . esc_html__( 'Additional fields', 'kitfields' ) . '</h2>';
		}

		foreach ( $groups as $group ) {
			$values = KitFields_Fields::get_raw_group_values( $group, $source );
			echo '<div class="kit-term-group">';
			if ( count( $groups ) > 1 || $is_edit ) {
				echo '<h3 class="kit-term-group__title">' . esc_html( $group['title'] ) . '</h3>';
			}
			if ( ! empty( $group['description'] ) ) {
				echo '<p class="kit-group-description">' . esc_html( $group['description'] ) . '</p>';
			}
			KitFields_Renderer::render_group( $group, $values, 'kitfields_term[' . $group['key'] . ']' );
			echo '</div>';
		}

		if ( $is_edit ) {
			echo '</td></tr>';
		} else {
			echo '</div>';
		}
	}

	/**
	 * Save term fields.
	 *
	 * @param int $term_id Term ID.
	 * @param int $tt_id   Term taxonomy ID.
	 */
	public function save_term( $term_id, $tt_id = 0 ) {
		if ( ! isset( $_POST['kitfields_term_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['kitfields_term_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'kitfields_save_term' ) ) {
			return;
		}
		$term = get_term( (int) $term_id );
		if ( ! $term || is_wp_error( $term ) ) {
			return;
		}
		$taxonomy = $term->taxonomy;
		$tax_obj  = get_taxonomy( $taxonomy );
		if ( ! $tax_obj ) {
			return;
		}
		$cap = ! empty( $tax_obj->cap->edit_terms ) ? $tax_obj->cap->edit_terms : 'manage_categories';
		if ( ! current_user_can( $cap ) ) {
			return;
		}
		$context = array(
			'type'     => 'term',
			'taxonomy' => $taxonomy,
			'term_id'  => (int) $term_id,
		);
		$groups = KitFields_Fields::get_groups_for_context( $context );
		if ( empty( $groups ) ) {
			return;
		}
		$source = array(
			'type' => 'term',
			'id'   => (int) $term_id,
			'slug' => $taxonomy,
		);
		$posted_all = isset( $_POST['kitfields_term'] ) && is_array( $_POST['kitfields_term'] ) ? wp_unslash( $_POST['kitfields_term'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		foreach ( $groups as $group ) {
			$posted = isset( $posted_all[ $group['key'] ] ) && is_array( $posted_all[ $group['key'] ] ) ? $posted_all[ $group['key'] ] : array();
			KitFields_Fields::save_posted_group( $group, $posted, $source );
		}
	}

	/* ---------------------------------------------------------------------
	 * Users
	 * ------------------------------------------------------------------ */

	/**
	 * Context for a user.
	 *
	 * @param int        $user_id User ID.
	 * @param array|null $roles   Roles override.
	 * @return array
	 */
	protected function user_context( $user_id, $roles = null ) {
		if ( null === $roles ) {
			$user  = $user_id ? get_userdata( $user_id ) : false;
			$roles = ( $user && ! empty( $user->roles ) ) ? (array) $user->roles : array( get_option( 'default_role', 'subscriber' ) );
		}
		return array(
			'type'    => 'user',
			'user_id' => (int) $user_id,
			'roles'   => $roles,
		);
	}

	/**
	 * Render fields on profile/edit user screens.
	 *
	 * @param WP_User $user User.
	 */
	public function render_user_fields( $user ) {
		if ( ! $user || empty( $user->ID ) ) {
			return;
		}
		$context = $this->user_context( (int) $user->ID );
		$groups  = KitFields_Fields::get_groups_for_context( $context );
		if ( empty( $groups ) ) {
			return;
		}
		$source = array(
			'type' => 'user',
			'id'   => (int) $user->ID,
			'slug' => '',
		);
		wp_nonce_field( 'kitfields_save_user', 'kitfields_user_nonce' );
		echo '<div class="kit-user-fields">';
		echo '<h2>' . esc_html__( 'Additional fields', 'kitfields' ) . '</h2>';
		foreach ( $groups as $group ) {
			$values = KitFields_Fields::get_raw_group_values( $group, $source );
			echo '<div class="kit-user-group">';
			echo '<h3>' . esc_html( $group['title'] ) . '</h3>';
			if ( ! empty( $group['description'] ) ) {
				echo '<p class="description">' . esc_html( $group['description'] ) . '</p>';
			}
			KitFields_Renderer::render_group( $group, $values, 'kitfields_user[' . $group['key'] . ']' );
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Render fields on the "Add new user" screen.
	 *
	 * @param string $type Form type.
	 */
	public function render_new_user_fields( $type = '' ) {
		$context = $this->user_context( 0, array( get_option( 'default_role', 'subscriber' ) ) );
		$groups  = KitFields_Fields::get_groups_for_context( $context );
		if ( empty( $groups ) ) {
			return;
		}
		$source = array(
			'type' => 'user',
			'id'   => 0,
			'slug' => '',
		);
		wp_nonce_field( 'kitfields_save_user', 'kitfields_user_nonce' );
		echo '<div class="kit-user-fields kit-user-fields--new">';
		echo '<h2>' . esc_html__( 'Additional fields', 'kitfields' ) . '</h2>';
		foreach ( $groups as $group ) {
			$values = KitFields_Fields::get_raw_group_values( $group, $source );
			echo '<div class="kit-user-group">';
			echo '<h3>' . esc_html( $group['title'] ) . '</h3>';
			KitFields_Renderer::render_group( $group, $values, 'kitfields_user[' . $group['key'] . ']' );
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Save user fields.
	 *
	 * @param int $user_id User ID.
	 */
	public function save_user_fields( $user_id ) {
		if ( ! isset( $_POST['kitfields_user_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['kitfields_user_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'kitfields_save_user' ) ) {
			return;
		}
		$user_id = (int) $user_id;
		if ( ! $user_id || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		$context = $this->user_context( $user_id );
		$groups  = KitFields_Fields::get_groups_for_context( $context );
		if ( empty( $groups ) ) {
			return;
		}
		$source = array(
			'type' => 'user',
			'id'   => $user_id,
			'slug' => '',
		);
		$posted_all = isset( $_POST['kitfields_user'] ) && is_array( $_POST['kitfields_user'] ) ? wp_unslash( $_POST['kitfields_user'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		foreach ( $groups as $group ) {
			$posted = isset( $posted_all[ $group['key'] ] ) && is_array( $posted_all[ $group['key'] ] ) ? $posted_all[ $group['key'] ] : array();
			KitFields_Fields::save_posted_group( $group, $posted, $source );
		}
	}
}
