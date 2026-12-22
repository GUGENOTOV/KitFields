<?php
/**
 * REST API integration: the "kitfields" field on posts, terms, users and
 * the /kitfields/v1/options/{page} endpoint for options pages.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_REST {

	const NS = 'kitfields/v1';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST fields and routes.
	 */
	public function register_routes() {
		$schema = array(
			'type'        => 'object',
			'context'     => array( 'view', 'edit' ),
			'description' => __( 'KitFields field values (field name => value).', 'kitfields' ),
		);

		// Posts (public post types, except attachments).
		foreach ( get_post_types( array( 'public' => true ), 'names' ) as $post_type ) {
			if ( 'attachment' === $post_type ) {
				continue;
			}
			register_rest_field(
				$post_type,
				'kitfields',
				array(
					'get_callback'    => array( $this, 'get_post_fields' ),
					'update_callback' => array( $this, 'update_post_fields' ),
					'schema'          => $schema,
				)
			);
		}

		// Terms of public taxonomies.
		foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $taxonomy ) {
			register_rest_field(
				$taxonomy,
				'kitfields',
				array(
					'get_callback'    => array( $this, 'get_term_fields' ),
					'update_callback' => array( $this, 'update_term_fields' ),
					'schema'          => $schema,
				)
			);
		}

		// Users.
		register_rest_field(
			'user',
			'kitfields',
			array(
				'get_callback'    => array( $this, 'get_user_fields' ),
				'update_callback' => array( $this, 'update_user_fields' ),
				'schema'          => $schema,
			)
		);

		// Options pages.
		register_rest_route(
			self::NS,
			'/options/(?P<page>[a-zA-Z0-9_\-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_options_page' ),
					'permission_callback' => array( $this, 'options_permission' ),
					'args'                => array(
						'page' => array(
							'description' => __( 'Settings page slug.', 'kitfields' ),
							'type'        => 'string',
							'required'    => true,
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_options_page' ),
					'permission_callback' => array( $this, 'options_permission' ),
					'args'                => array(
						'page'   => array(
							'description' => __( 'Settings page slug.', 'kitfields' ),
							'type'        => 'string',
							'required'    => true,
						),
						'fields' => array(
							'description' => __( 'Object "field name => value".', 'kitfields' ),
							'type'        => 'object',
							'required'    => true,
						),
					),
				),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Context helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Post context for group matching and value lookup.
	 *
	 * @param WP_Post $post Post.
	 * @return array
	 */
	protected function post_context( $post ) {
		return array(
			'type'      => 'post',
			'post_id'   => (int) $post->ID,
			'post_type' => (string) $post->post_type,
		);
	}

	/**
	 * Term context.
	 *
	 * @param WP_Term $term Term.
	 * @return array
	 */
	protected function term_context( $term ) {
		return array(
			'type'     => 'term',
			'taxonomy' => (string) $term->taxonomy,
			'term_id'  => (int) $term->term_id,
		);
	}

	/**
	 * User context.
	 *
	 * @param WP_User $user User.
	 * @return array
	 */
	protected function user_context( $user ) {
		return array(
			'type'    => 'user',
			'user_id' => (int) $user->ID,
			'roles'   => (array) $user->roles,
		);
	}

	/**
	 * Options page context.
	 *
	 * @param string $slug Page slug.
	 * @return array
	 */
	protected function options_context( $slug ) {
		return array(
			'type' => 'options',
			'slug' => (string) $slug,
		);
	}

	/**
	 * Map of top-level writable fields (by name and key) for a context.
	 *
	 * @param array $context Context.
	 * @return array selector => array( field, group )
	 */
	protected function context_field_map( $context ) {
		$map = array();
		foreach ( KitFields_Fields::get_groups_for_context( $context ) as $group ) {
			if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				if ( in_array( $field['type'], array( 'tab', 'message' ), true ) || empty( $field['name'] ) ) {
					continue;
				}
				$entry = array(
					'field' => $field,
					'group' => $group,
				);
				if ( ! isset( $map[ $field['name'] ] ) ) {
					$map[ $field['name'] ] = $entry;
				}
				if ( ! empty( $field['key'] ) && ! isset( $map[ $field['key'] ] ) ) {
					$map[ $field['key'] ] = $entry;
				}
			}
		}
		return $map;
	}

	/**
	 * Update posted field values for a context.
	 *
	 * @param array  $values  Selector => raw value.
	 * @param array  $context Context.
	 * @param string $source  Source string for kit_update_field().
	 * @return array Updated field names.
	 */
	protected function apply_update( $values, $context, $source ) {
		$updated = array();
		$map     = $this->context_field_map( $context );
		foreach ( $values as $selector => $raw ) {
			$selector = (string) $selector;
			if ( '' === $selector || ! isset( $map[ $selector ] ) ) {
				continue;
			}
			$field = $map[ $selector ]['field'];
			if ( kit_update_field( $field['key'], $raw, $source ) ) {
				if ( ! in_array( $field['name'], $updated, true ) ) {
					$updated[] = $field['name'];
				}
			}
		}
		return $updated;
	}

	/* ---------------------------------------------------------------------
	 * Post fields
	 * ------------------------------------------------------------------ */

	/**
	 * GET callback for posts.
	 *
	 * @param array           $post_arr Post data.
	 * @param string          $attr    Attribute name.
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function get_post_fields( $post_arr, $attr = '', $request = null ) {
		$post_id   = isset( $post_arr['id'] ) ? (int) $post_arr['id'] : 0;
		$post_type = isset( $post_arr['type'] ) ? (string) $post_arr['type'] : '';
		if ( ! $post_id ) {
			return array();
		}
		if ( '' === $post_type ) {
			$post_type = (string) get_post_type( $post_id );
		}
		return KitFields_Fields::get_context_values(
			array(
				'type'      => 'post',
				'post_id'   => $post_id,
				'post_type' => $post_type,
			),
			true
		);
	}

	/**
	 * UPDATE callback for posts.
	 *
	 * @param mixed           $value   Incoming value (name => raw).
	 * @param WP_Post         $post    Post object.
	 * @param string          $attr    Attribute name.
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function update_post_fields( $value, $post, $attr = '', $request = null ) {
		if ( ! $post instanceof WP_Post ) {
			return new WP_Error( 'kitfields_rest_invalid', __( 'Post not found.', 'kitfields' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error(
				'kitfields_rest_forbidden',
				__( 'You do not have permission to edit fields for this post.', 'kitfields' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}
		if ( ! is_array( $value ) ) {
			return new WP_Error(
				'kitfields_rest_invalid',
				__( 'The kitfields value must be an object of "field name => value".', 'kitfields' ),
				array( 'status' => 400 )
			);
		}
		return $this->apply_update( $value, $this->post_context( $post ), (string) $post->ID );
	}

	/* ---------------------------------------------------------------------
	 * Term fields
	 * ------------------------------------------------------------------ */

	/**
	 * GET callback for terms.
	 *
	 * @param array           $term_arr Term data.
	 * @param string          $attr     Attribute name.
	 * @param WP_REST_Request $request  Request.
	 * @return array
	 */
	public function get_term_fields( $term_arr, $attr = '', $request = null ) {
		$term_id  = isset( $term_arr['id'] ) ? (int) $term_arr['id'] : 0;
		$taxonomy = isset( $term_arr['taxonomy'] ) ? (string) $term_arr['taxonomy'] : '';
		if ( ! $term_id || '' === $taxonomy ) {
			return array();
		}
		return KitFields_Fields::get_context_values(
			array(
				'type'     => 'term',
				'taxonomy' => $taxonomy,
				'term_id'  => $term_id,
			),
			true
		);
	}

	/**
	 * UPDATE callback for terms.
	 *
	 * @param mixed           $value   Incoming value (name => raw).
	 * @param WP_Term         $term    Term object.
	 * @param string          $attr    Attribute name.
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function update_term_fields( $value, $term, $attr = '', $request = null ) {
		if ( ! $term instanceof WP_Term ) {
			return new WP_Error( 'kitfields_rest_invalid', __( 'Term not found.', 'kitfields' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_term', $term->term_id ) ) {
			return new WP_Error(
				'kitfields_rest_forbidden',
				__( 'You do not have permission to edit fields for this term.', 'kitfields' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}
		if ( ! is_array( $value ) ) {
			return new WP_Error(
				'kitfields_rest_invalid',
				__( 'The kitfields value must be an object of "field name => value".', 'kitfields' ),
				array( 'status' => 400 )
			);
		}
		return $this->apply_update( $value, $this->term_context( $term ), 'term_' . (int) $term->term_id );
	}

	/* ---------------------------------------------------------------------
	 * User fields
	 * ------------------------------------------------------------------ */

	/**
	 * GET callback for users.
	 *
	 * @param array           $user_arr User data.
	 * @param string          $attr     Attribute name.
	 * @param WP_REST_Request $request  Request.
	 * @return array
	 */
	public function get_user_fields( $user_arr, $attr = '', $request = null ) {
		$user_id = isset( $user_arr['id'] ) ? (int) $user_arr['id'] : 0;
		if ( ! $user_id ) {
			return array();
		}
		$user  = get_userdata( $user_id );
		$roles = ( $user && ! empty( $user->roles ) ) ? (array) $user->roles : array();
		return KitFields_Fields::get_context_values(
			array(
				'type'    => 'user',
				'user_id' => $user_id,
				'roles'   => $roles,
			),
			true
		);
	}

	/**
	 * UPDATE callback for users.
	 *
	 * @param mixed           $value   Incoming value (name => raw).
	 * @param WP_User         $user    User object.
	 * @param string          $attr    Attribute name.
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function update_user_fields( $value, $user, $attr = '', $request = null ) {
		if ( ! $user instanceof WP_User ) {
			return new WP_Error( 'kitfields_rest_invalid', __( 'User not found.', 'kitfields' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_user', $user->ID ) ) {
			return new WP_Error(
				'kitfields_rest_forbidden',
				__( 'You do not have permission to edit fields for this user.', 'kitfields' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}
		if ( ! is_array( $value ) ) {
			return new WP_Error(
				'kitfields_rest_invalid',
				__( 'The kitfields value must be an object of "field name => value".', 'kitfields' ),
				array( 'status' => 400 )
			);
		}
		return $this->apply_update( $value, $this->user_context( $user ), 'user_' . (int) $user->ID );
	}

	/* ---------------------------------------------------------------------
	 * Options pages
	 * ------------------------------------------------------------------ */

	/**
	 * Permission callback for options page routes.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function options_permission( $request ) {
		$slug  = sanitize_title( (string) $request['page'] );
		$pages = KitFields_Data::get_options_pages();
		if ( '' === $slug || ! isset( $pages[ $slug ] ) ) {
			return new WP_Error(
				'kitfields_rest_not_found',
				__( 'Settings page not found.', 'kitfields' ),
				array( 'status' => 404 )
			);
		}
		$capability = ! empty( $pages[ $slug ]['capability'] ) ? $pages[ $slug ]['capability'] : 'manage_options';
		if ( ! current_user_can( $capability ) ) {
			return new WP_Error(
				'kitfields_rest_forbidden',
				__( 'You do not have permission to access this settings page.', 'kitfields' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}
		return true;
	}

	/**
	 * GET /options/{page}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function get_options_page( $request ) {
		$slug = sanitize_title( (string) $request['page'] );
		return array(
			'page'   => $slug,
			'fields' => KitFields_Fields::get_context_values( $this->options_context( $slug ), true ),
		);
	}

	/**
	 * POST /options/{page}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function update_options_page( $request ) {
		$slug   = sanitize_title( (string) $request['page'] );
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_body_params();
		}
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_params();
		}
		$fields = isset( $params['fields'] ) && is_array( $params['fields'] ) ? $params['fields'] : null;
		if ( null === $fields ) {
			return new WP_Error(
				'kitfields_rest_invalid',
				__( 'The fields parameter must be an object of "field name => value".', 'kitfields' ),
				array( 'status' => 400 )
			);
		}

		$context = $this->options_context( $slug );
		$map     = $this->context_field_map( $context );
		$source  = array(
			'type' => 'option',
			'id'   => 0,
			'slug' => $slug,
		);
		$updated = array();
		foreach ( $fields as $selector => $raw ) {
			$selector = (string) $selector;
			if ( '' === $selector || ! isset( $map[ $selector ] ) ) {
				continue;
			}
			$field = $map[ $selector ]['field'];
			$group = $map[ $selector ]['group'];
			$clean = KitFields_Fields::sanitize_value( $field, $raw );
			update_option( KitFields_Data::option_key( $slug, $field['name'] ), $clean, false );
			if ( ! in_array( $field['name'], $updated, true ) ) {
				$updated[] = $field['name'];
			}
			do_action( 'kitfields/save_value', $field, $clean, $source, $group );
			do_action( 'kitfields/save_value/name=' . $field['name'], $clean, $field, $source, $group );
		}

		/**
		 * Fires after options page fields have been updated via REST.
		 *
		 * @param string          $slug    Page slug.
		 * @param array           $updated Updated field names.
		 * @param WP_REST_Request $request Request.
		 */
		do_action( 'kitfields/rest/options_updated', $slug, $updated, $request );

		return array(
			'page'    => $slug,
			'updated' => $updated,
			'fields'  => KitFields_Fields::get_context_values( $context, true ),
		);
	}
}
