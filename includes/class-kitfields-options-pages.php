<?php
/**
 * Options pages with global fields.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_Options_Pages {

	const RESERVED_SLUGS = array( 'kitfields', 'kitfields-post-types', 'kitfields-taxonomies', 'kitfields-options', 'kitfields-tools' );

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_pages' ) );
		add_action( 'admin_init', array( $this, 'maybe_save' ) );
	}

	/**
	 * Handle options page form submit early (before admin headers are sent).
	 */
	public function maybe_save() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'POST' !== $method || empty( $_POST['kitfields_options_nonce'] ) ) {
			return;
		}
		$slug = isset( $_GET['page'] ) ? sanitize_title( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $slug ) {
			return;
		}
		$pages = KitFields_Data::get_options_pages();
		if ( ! isset( $pages[ $slug ] ) ) {
			return;
		}
		$page = $pages[ $slug ];
		check_admin_referer( 'kitfields_save_options_' . $slug, 'kitfields_options_nonce' );
		if ( ! current_user_can( $page['capability'] ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$groups      = KitFields_Fields::get_groups_for_context(
			array(
				'type' => 'options',
				'slug' => $slug,
			)
		);
		$context     = array(
			'type' => 'option',
			'id'   => 0,
			'slug' => $slug,
		);
		$posted_all  = isset( $_POST['kitfields'] ) && is_array( $_POST['kitfields'] ) ? wp_unslash( $_POST['kitfields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		foreach ( $groups as $group ) {
			$posted = isset( $posted_all[ $group['key'] ] ) && is_array( $posted_all[ $group['key'] ] ) ? $posted_all[ $group['key'] ] : array();
			KitFields_Fields::save_posted_group( $group, $posted, $context );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => $slug, 'kitfields_saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Register admin pages from config.
	 */
	public function register_pages() {
		$pages = KitFields_Data::get_options_pages();
		if ( empty( $pages ) ) {
			return;
		}
		$top_level = array();
		foreach ( $pages as $slug => $page ) {
			if ( empty( $page['parent'] ) ) {
				$top_level[ $slug ] = true;
			}
		}
		// Top-level pages first.
		foreach ( $pages as $slug => $page ) {
			if ( ! empty( $page['parent'] ) ) {
				continue;
			}
			if ( in_array( $slug, self::RESERVED_SLUGS, true ) ) {
				continue;
			}
			$position = isset( $page['position'] ) && null !== $page['position'] && '' !== $page['position'] ? (int) $page['position'] : null;
			add_menu_page(
				$page['page_title'],
				$page['menu_title'] ? $page['menu_title'] : $page['page_title'],
				$page['capability'],
				$slug,
				array( $this, 'render_page' ),
				! empty( $page['icon'] ) ? $page['icon'] : 'dashicons-admin-generic',
				$position
			);
		}
		// Submenu pages.
		foreach ( $pages as $slug => $page ) {
			if ( empty( $page['parent'] ) ) {
				continue;
			}
			$parent = $page['parent'];
			if ( empty( $top_level[ $parent ] ) || in_array( $slug, self::RESERVED_SLUGS, true ) ) {
				continue;
			}
			add_submenu_page(
				$parent,
				$page['page_title'],
				$page['menu_title'] ? $page['menu_title'] : $page['page_title'],
				$page['capability'],
				$slug,
				array( $this, 'render_page' )
			);
		}
	}

	/**
	 * Render an options page and handle its save.
	 */
	public function render_page() {
		$slug  = isset( $_GET['page'] ) ? sanitize_title( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$pages = KitFields_Data::get_options_pages();
		if ( ! isset( $pages[ $slug ] ) ) {
			wp_die( esc_html__( 'Settings page not found.', 'kitfields' ) );
		}
		$page = $pages[ $slug ];
		if ( ! current_user_can( $page['capability'] ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'kitfields' ) );
		}

		$groups  = KitFields_Fields::get_groups_for_context(
			array(
				'type' => 'options',
				'slug' => $slug,
			)
		);
		$context = array(
			'type' => 'option',
			'id'   => 0,
			'slug' => $slug,
		);

		echo '<div class="wrap kitfields-options-wrap">';
		echo '<h1>' . esc_html( $page['page_title'] ) . '</h1>';
		if ( ! empty( $page['description'] ) ) {
			echo '<p class="description kit-options-description">' . esc_html( $page['description'] ) . '</p>';
		}
		if ( isset( $_GET['kitfields_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'kitfields' ) . '</p></div>';
		}

		if ( empty( $groups ) ) {
			echo '<div class="kit-empty-state">';
			echo '<h2>' . esc_html__( 'No field groups are attached to this page yet', 'kitfields' ) . '</h2>';
			echo '<p>' . esc_html__( 'Create a field group, add a "Settings page" placement rule, and select this page. The fields will then appear here.', 'kitfields' ) . '</p>';
			echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=kitfields&action=new' ) ) . '">' . esc_html__( 'Create field group', 'kitfields' ) . '</a>';
			echo '</div>';
		} else {
			echo '<form method="post" action="" class="kit-options-form">';
			wp_nonce_field( 'kitfields_save_options_' . $slug, 'kitfields_options_nonce' );
			foreach ( $groups as $group ) {
				$values = KitFields_Fields::get_raw_group_values( $group, $context );
				echo '<div class="kit-options-group">';
				echo '<div class="kit-options-group__head"><h2>' . esc_html( $group['title'] ) . '</h2>';
				if ( ! empty( $group['description'] ) ) {
					echo '<p>' . esc_html( $group['description'] ) . '</p>';
				}
				echo '</div>';
				KitFields_Renderer::render_group( $group, $values, 'kitfields[' . $group['key'] . ']' );
				echo '</div>';
			}
			submit_button( __( 'Save changes', 'kitfields' ) );
			echo '</form>';
		}
		echo '</div>';
	}
}
