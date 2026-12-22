<?php
/**
 * Registers custom post types and taxonomies created in KitFields.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_Post_Types {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_types' ), 5 );
		add_action( 'init', array( $this, 'register_taxonomies' ), 6 );
		add_action( 'init', array( $this, 'attach_taxonomies' ), 20 );
		add_action( 'init', array( $this, 'maybe_flush_rewrite' ), 99 );
	}

	/**
	 * Register custom post types.
	 */
	public function register_post_types() {
		$items = KitFields_Data::get_post_types();
		foreach ( $items as $slug => $config ) {
			if ( empty( $slug ) || post_type_exists( $slug ) ) {
				continue;
			}
			$singular = ! empty( $config['singular'] ) ? $config['singular'] : $slug;
			$plural   = ! empty( $config['plural'] ) ? $config['plural'] : $singular;
			$public   = ! empty( $config['public'] );
			$args     = array(
				'labels'              => self::post_type_labels( $singular, $plural ),
				'description'         => '',
				'public'              => $public,
				'publicly_queryable'  => $public,
				'show_ui'             => true,
				'show_in_menu'        => ! empty( $config['show_in_menu'] ),
				'show_in_nav_menus'   => $public,
				'show_in_admin_bar'   => $public,
				'show_in_rest'        => ! empty( $config['show_in_rest'] ),
				'menu_icon'           => ! empty( $config['menu_icon'] ) ? $config['menu_icon'] : 'dashicons-admin-post',
				'menu_position'       => ( isset( $config['menu_position'] ) && null !== $config['menu_position'] && '' !== $config['menu_position'] ) ? (int) $config['menu_position'] : null,
				'hierarchical'        => ! empty( $config['hierarchical'] ),
				'supports'            => ! empty( $config['supports'] ) ? $config['supports'] : array( 'title', 'editor' ),
				'taxonomies'          => ! empty( $config['taxonomies'] ) ? $config['taxonomies'] : array(),
				'has_archive'         => ! empty( $config['has_archive'] ) ? ( ! empty( $config['archive_slug'] ) ? $config['archive_slug'] : true ) : false,
				'rewrite'             => ! empty( $config['rewrite'] ) ? array(
					'slug'       => ! empty( $config['rewrite_slug'] ) ? $config['rewrite_slug'] : $slug,
					'with_front' => false,
				) : false,
				'query_var'           => $public,
				'exclude_from_search' => ! $public,
				'map_meta_cap'        => true,
			);
			register_post_type( $slug, $args );
		}
	}

	/**
	 * Register custom taxonomies.
	 */
	public function register_taxonomies() {
		$items = KitFields_Data::get_taxonomies();
		foreach ( $items as $slug => $config ) {
			if ( empty( $slug ) || taxonomy_exists( $slug ) ) {
				continue;
			}
			$singular = ! empty( $config['singular'] ) ? $config['singular'] : $slug;
			$plural   = ! empty( $config['plural'] ) ? $config['plural'] : $singular;
			$public   = ! empty( $config['public'] );
			$types    = ! empty( $config['object_types'] ) ? $config['object_types'] : array();
			$args     = array(
				'labels'            => self::taxonomy_labels( $singular, $plural ),
				'description'       => isset( $config['description'] ) ? $config['description'] : '',
				'public'            => $public,
				'publicly_queryable' => $public,
				'hierarchical'      => ! empty( $config['hierarchical'] ),
				'show_ui'           => true,
				'show_admin_column' => ! empty( $config['show_admin_column'] ),
				'show_in_nav_menus' => $public,
				'show_in_rest'      => ! empty( $config['show_in_rest'] ),
				'rewrite'           => ! empty( $config['rewrite'] ) ? array(
					'slug'       => ! empty( $config['rewrite_slug'] ) ? $config['rewrite_slug'] : $slug,
					'with_front' => false,
				) : false,
				'query_var'         => $public,
			);
			register_taxonomy( $slug, $types, $args );
		}
	}

	/**
	 * Attach taxonomies to post types (including built-in ones).
	 */
	public function attach_taxonomies() {
		$taxonomies = KitFields_Data::get_taxonomies();
		foreach ( $taxonomies as $slug => $config ) {
			if ( ! taxonomy_exists( $slug ) || empty( $config['object_types'] ) ) {
				continue;
			}
			foreach ( (array) $config['object_types'] as $type ) {
				if ( post_type_exists( $type ) ) {
					register_taxonomy_for_object_type( $slug, $type );
				}
			}
		}
	}

	/**
	 * Flush rewrite rules once after configuration changes.
	 */
	public function maybe_flush_rewrite() {
		if ( get_option( KitFields_Data::OPTION_FLUSH ) ) {
			delete_option( KitFields_Data::OPTION_FLUSH );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Labels for a post type.
	 *
	 * @param string $singular Singular.
	 * @param string $plural   Plural.
	 * @return array
	 */
	public static function post_type_labels( $singular, $plural ) {
		return array(
			'name'                     => $plural,
			'singular_name'            => $singular,
			'menu_name'                => $plural,
			'name_admin_bar'           => $singular,
			'add_new'                  => 'Add new',
			'add_new_item'             => 'Add new: ' . $singular,
			'new_item'                 => 'New item: ' . $singular,
			'edit_item'                => 'Edit: ' . $singular,
			'view_item'                => 'View: ' . $singular,
			'view_items'               => 'View: ' . $plural,
			'all_items'                => 'All: ' . $plural,
			'search_items'             => 'Search: ' . $plural,
			'not_found'                => 'Not found',
			'not_found_in_trash'       => 'Nothing found in Trash',
			'parent_item_colon'        => 'Parent:',
			'archives'                 => 'Archive: ' . $plural,
			'attributes'               => 'Attributes',
			'insert_into_item'         => 'Insert into post',
			'uploaded_to_this_item'    => 'Uploaded to this post',
			'featured_image'           => 'Featured image',
			'set_featured_image'       => 'Set featured image',
			'remove_featured_image'    => 'Remove featured image',
			'use_featured_image'       => 'Use as featured image',
			'filter_items_list'        => 'Filter: ' . $plural,
			'items_list_navigation'    => 'Navigation: ' . $plural,
			'items_list'               => 'List: ' . $plural,
			'item_published'           => 'Published',
			'item_published_privately' => 'Published privately',
			'item_reverted_to_draft'   => 'Restored to draft',
			'item_scheduled'           => 'Scheduled',
			'item_updated'             => 'Updated',
		);
	}

	/**
	 * Labels for a taxonomy.
	 *
	 * @param string $singular Singular.
	 * @param string $plural   Plural.
	 * @return array
	 */
	public static function taxonomy_labels( $singular, $plural ) {
		return array(
			'name'                       => $plural,
			'singular_name'              => $singular,
			'menu_name'                  => $plural,
			'all_items'                  => 'All: ' . $plural,
			'edit_item'                  => 'Edit: ' . $singular,
			'view_item'                  => 'View: ' . $singular,
			'update_item'                => 'Update: ' . $singular,
			'add_new_item'               => 'Add new: ' . $singular,
			'new_item_name'              => 'Name: ' . $singular,
			'parent_item'                => 'Parent',
			'parent_item_colon'          => 'Parent:',
			'search_items'               => 'Search: ' . $plural,
			'popular_items'              => 'Popular: ' . $plural,
			'separate_items_with_commas' => 'Separate items with commas',
			'add_or_remove_items'        => 'Add or remove items',
			'choose_from_most_used'      => 'Choose from the most used',
			'not_found'                  => 'Not found',
			'no_terms'                   => 'No items',
			'items_list_navigation'      => 'Navigation: ' . $plural,
			'items_list'                 => 'List: ' . $plural,
			'back_to_items'              => 'Back to list',
		);
	}
}
