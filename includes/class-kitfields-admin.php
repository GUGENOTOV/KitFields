<?php
/**
 * Admin menu, assets, CRUD handlers and tools.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_Admin {

	/** @var array|null */
	protected $editor_group = null;

	/** @var bool */
	protected $editor_group_loaded = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );

		add_action( 'admin_post_kitfields_save_group', array( $this, 'handle_save_group' ) );
		add_action( 'admin_post_kitfields_delete_group', array( $this, 'handle_delete_group' ) );

		add_action( 'admin_post_kitfields_save_post_type', array( $this, 'handle_save_post_type' ) );
		add_action( 'admin_post_kitfields_delete_post_type', array( $this, 'handle_delete_post_type' ) );

		add_action( 'admin_post_kitfields_save_taxonomy', array( $this, 'handle_save_taxonomy' ) );
		add_action( 'admin_post_kitfields_delete_taxonomy', array( $this, 'handle_delete_taxonomy' ) );

		add_action( 'admin_post_kitfields_save_options_page', array( $this, 'handle_save_options_page' ) );
		add_action( 'admin_post_kitfields_delete_options_page', array( $this, 'handle_delete_options_page' ) );

		add_action( 'admin_post_kitfields_import', array( $this, 'handle_import' ) );
		add_action( 'wp_ajax_kitfields_location_values', array( $this, 'ajax_location_values' ) );
	}

	/**
	 * Admin menu.
	 */
	public function menu() {
		add_menu_page(
			'KitFields',
			'KitFields',
			'manage_options',
			'kitfields',
			array( $this, 'render_groups_page' ),
			'dashicons-layout',
			58
		);
		add_submenu_page( 'kitfields', __( 'Field groups', 'kitfields' ), __( 'Field groups', 'kitfields' ), 'manage_options', 'kitfields', array( $this, 'render_groups_page' ) );
		add_submenu_page( 'kitfields', __( 'Post types', 'kitfields' ), __( 'Post types', 'kitfields' ), 'manage_options', 'kitfields-post-types', array( $this, 'render_post_types_page' ) );
		add_submenu_page( 'kitfields', __( 'Taxonomies', 'kitfields' ), __( 'Taxonomies', 'kitfields' ), 'manage_options', 'kitfields-taxonomies', array( $this, 'render_taxonomies_page' ) );
		add_submenu_page( 'kitfields', __( 'Settings pages', 'kitfields' ), __( 'Settings pages', 'kitfields' ), 'manage_options', 'kitfields-options', array( $this, 'render_options_pages_page' ) );
		add_submenu_page( 'kitfields', __( 'Tools', 'kitfields' ), __( 'Tools', 'kitfields' ), 'manage_options', 'kitfields-tools', array( $this, 'render_tools_page' ) );
	}

	/**
	 * Asset version with file mtime for cache busting.
	 *
	 * @param string $relative Path relative to plugin.
	 * @return string
	 */
	protected function asset_version( $relative ) {
		$file = KITFIELDS_PATH . $relative;
		return file_exists( $file ) ? KITFIELDS_VERSION . '.' . filemtime( $file ) : KITFIELDS_VERSION;
	}

	/**
	 * Current page slug.
	 *
	 * @return string
	 */
	protected function current_page() {
		return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Enqueue admin assets where needed.
	 */
	public function enqueue() {
		$page        = $this->current_page();
		$pagenow     = isset( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : '';
		$option_pages = KitFields_Data::get_options_pages();
		$plugin_pages = array( 'kitfields', 'kitfields-post-types', 'kitfields-taxonomies', 'kitfields-options', 'kitfields-tools' );
		$is_plugin    = in_array( $page, $plugin_pages, true ) || isset( $option_pages[ $page ] );
		$field_pages  = array( 'post.php', 'post-new.php', 'term.php', 'edit-tags.php', 'profile.php', 'user-edit.php', 'user-new.php', 'edit.php' );
		$needs_fields = $is_plugin || in_array( $pagenow, $field_pages, true );

		if ( ! $is_plugin && ! $needs_fields ) {
			return;
		}

		wp_enqueue_style( 'kitfields-admin', KITFIELDS_URL . 'assets/css/admin.css', array(), $this->asset_version( 'assets/css/admin.css' ) );

		if ( $needs_fields ) {
			wp_enqueue_media();
			if ( function_exists( 'wp_enqueue_editor' ) ) {
				wp_enqueue_editor();
			}
			wp_enqueue_script( 'jquery-ui-datepicker' );
			wp_enqueue_script(
				'kitfields-fields',
				KITFIELDS_URL . 'assets/js/fields.js',
				array( 'jquery', 'jquery-ui-datepicker' ),
				$this->asset_version( 'assets/js/fields.js' ),
				true
			);
			wp_localize_script(
				'kitfields-fields',
				'KitFieldsFieldsData',
				array(
					'i18n' => array(
						'chooseImage'  => __( 'Select image', 'kitfields' ),
						'chooseImages' => __( 'Add images', 'kitfields' ),
						'maxImages'    => __( 'The image limit for the gallery has been reached.', 'kitfields' ),
					),
				)
			);
		}

		if ( ! $is_plugin ) {
			return;
		}

		wp_enqueue_script(
			'kitfields-admin',
			KITFIELDS_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			$this->asset_version( 'assets/js/admin.js' ),
			true
		);

		$post_types = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $pt ) {
			$post_types[] = array(
				'value' => $pt->name,
				'label' => $pt->labels->name . ' (' . $pt->name . ')',
			);
		}
		$taxonomies = array();
		foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $tax ) {
			$taxonomies[] = array(
				'value' => $tax->name,
				'label' => $tax->labels->name . ' (' . $tax->name . ')',
			);
		}
		$templates = array(
			array(
				'value' => 'default',
				'label' => __( 'Default template', 'kitfields' ),
			),
		);
		foreach ( wp_get_theme()->get_page_templates( null, 'page' ) as $file => $name ) {
			$templates[] = array(
				'value' => $file,
				'label' => $name . ' (' . $file . ')',
			);
		}
		$options_list = array();
		foreach ( $option_pages as $slug => $op ) {
			$options_list[] = array(
				'value' => $slug,
				'label' => $op['page_title'] . ' (' . $slug . ')',
			);
		}
		$roles     = array();
		$role_names = wp_roles()->get_names();
		foreach ( $role_names as $slug => $name ) {
			$roles[] = array(
				'value' => $slug,
				'label' => translate_user_role( $name ),
			);
		}
		$params = array();
		foreach ( KitFields_Data::location_params() as $key => $param ) {
			$params[ $key ] = array(
				'label'       => $param['label'],
				'control'     => $param['control'],
				'optionsKey'  => isset( $param['options'] ) ? $param['options'] : '',
				'placeholder' => isset( $param['placeholder'] ) ? $param['placeholder'] : '',
			);
		}
		wp_localize_script(
			'kitfields-admin',
			'KitFieldsAdminData',
			array(
				'fieldTypes'      => KitFields_Data::field_types(),
				'imageSizes'      => KitFields_Data::image_size_options(),
				'locationParams'  => $params,
				'lists'           => array(
					'post_types'     => $post_types,
					'page_templates' => $templates,
					'taxonomies'     => $taxonomies,
					'options_pages'  => $options_list,
					'roles'          => $roles,
				),
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'kitfields_admin' ),
			)
		);

		if ( 'kitfields' === $page ) {
			$group = $this->get_editor_group();
			if ( null !== $group ) {
				wp_add_inline_script(
					'kitfields-admin',
					'window.kitfieldsGroupData = ' . wp_json_encode( $group ) . ';',
					'before'
				);
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * Flash + helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Store a flash message for the current user.
	 *
	 * @param string $message Message.
	 * @param string $type    success|error|warning|info.
	 */
	protected function set_flash( $message, $type = 'success' ) {
		set_transient(
			'kitfields_flash_' . get_current_user_id(),
			array(
				'message' => $message,
				'type'    => $type,
			),
			90
		);
	}

	/**
	 * Get and clear flash message.
	 *
	 * @return array|null
	 */
	protected function get_flash() {
		$key   = 'kitfields_flash_' . get_current_user_id();
		$flash = get_transient( $key );
		if ( false !== $flash ) {
			delete_transient( $key );
			return is_array( $flash ) ? $flash : null;
		}
		return null;
	}

	/**
	 * Default group for "new".
	 *
	 * @return array
	 */
	protected function default_group() {
		return array(
			'key'         => KitFields_Data::generate_key( 'group' ),
			'title'       => '',
			'description' => '',
			'active'      => true,
			'location'    => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
			'exclude'     => array(),
			'fields'      => array(),
		);
	}

	/**
	 * Group being edited on the current request.
	 *
	 * @return array|null
	 */
	protected function get_editor_group() {
		if ( $this->editor_group_loaded ) {
			return $this->editor_group;
		}
		$this->editor_group_loaded = true;
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'new' === $action ) {
			$this->editor_group = $this->default_group();
		} elseif ( 'edit' === $action ) {
			$key = isset( $_GET['group'] ) ? sanitize_key( wp_unslash( $_GET['group'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->editor_group = KitFields_Data::get_group( $key );
		}
		return $this->editor_group;
	}

	/* ---------------------------------------------------------------------
	 * Pages
	 * ------------------------------------------------------------------ */

	/**
	 * Field groups list / editor router.
	 */
	public function render_groups_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $action, array( 'new', 'edit' ), true ) ) {
			$group = $this->get_editor_group();
			if ( null === $group ) {
				echo '<div class="wrap"><h1>' . esc_html__( 'Field group not found', 'kitfields' ) . '</h1><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=kitfields' ) ) . '">' . esc_html__( 'Back to field groups', 'kitfields' ) . '</a></p></div>';
				return;
			}
			$flash = $this->get_flash();
			include KITFIELDS_PATH . 'includes/views/group-editor.php';
			return;
		}
		$groups = KitFields_Data::get_groups();
		$flash  = $this->get_flash();
		include KITFIELDS_PATH . 'includes/views/groups-list.php';
	}

	/**
	 * Post types CRUD page.
	 */
	public function render_post_types_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$action     = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$items      = KitFields_Data::get_post_types();
		$edit_slug  = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit_item  = ( 'edit' === $action && isset( $items[ $edit_slug ] ) ) ? $items[ $edit_slug ] : null;
		$draft      = get_transient( 'kitfields_pt_draft_' . get_current_user_id() );
		if ( false !== $draft ) {
			delete_transient( 'kitfields_pt_draft_' . get_current_user_id() );
		}
		if ( 'edit' === $action && ! $edit_item ) {
			$action = 'list';
		}
		$flash = $this->get_flash();
		include KITFIELDS_PATH . 'includes/views/post-types.php';
	}

	/**
	 * Taxonomies CRUD page.
	 */
	public function render_taxonomies_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$action    = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$items     = KitFields_Data::get_taxonomies();
		$edit_slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit_item = ( 'edit' === $action && isset( $items[ $edit_slug ] ) ) ? $items[ $edit_slug ] : null;
		$draft     = get_transient( 'kitfields_tax_draft_' . get_current_user_id() );
		if ( false !== $draft ) {
			delete_transient( 'kitfields_tax_draft_' . get_current_user_id() );
		}
		if ( 'edit' === $action && ! $edit_item ) {
			$action = 'list';
		}
		$flash = $this->get_flash();
		include KITFIELDS_PATH . 'includes/views/taxonomies.php';
	}

	/**
	 * Options pages CRUD page.
	 */
	public function render_options_pages_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$action    = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$items     = KitFields_Data::get_options_pages();
		$edit_slug = isset( $_GET['slug'] ) ? sanitize_title( wp_unslash( $_GET['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit_item = ( 'edit' === $action && isset( $items[ $edit_slug ] ) ) ? $items[ $edit_slug ] : null;
		$draft     = get_transient( 'kitfields_opt_draft_' . get_current_user_id() );
		if ( false !== $draft ) {
			delete_transient( 'kitfields_opt_draft_' . get_current_user_id() );
		}
		if ( 'edit' === $action && ! $edit_item ) {
			$action = 'list';
		}
		$flash = $this->get_flash();
		include KITFIELDS_PATH . 'includes/views/options-pages.php';
	}

	/**
	 * Tools page.
	 */
	public function render_tools_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$export      = KitFields_Data::export_data();
		$export_json = wp_json_encode( $export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$flash       = $this->get_flash();
		include KITFIELDS_PATH . 'includes/views/tools.php';
	}

	/* ---------------------------------------------------------------------
	 * Field group handlers
	 * ------------------------------------------------------------------ */

	/**
	 * Save group from the builder.
	 */
	public function handle_save_group() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		check_admin_referer( 'kitfields_save_group', 'kitfields_nonce' );

		$original_key = isset( $_POST['original_key'] ) ? sanitize_key( wp_unslash( $_POST['original_key'] ) ) : '';
		$raw          = isset( $_POST['group_data'] ) ? wp_unslash( $_POST['group_data'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data         = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			$this->set_flash( __( 'Could not read the form data. Please try again.', 'kitfields' ), 'error' );
			wp_safe_redirect( admin_url( 'admin.php?page=kitfields' ) );
			exit;
		}

		if ( '' !== $original_key ) {
			$data['key'] = $original_key;
		} else {
			$key = isset( $data['key'] ) ? sanitize_key( $data['key'] ) : '';
			if ( '' === $key || 0 !== strpos( $key, 'group_' ) || null !== KitFields_Data::get_group( $key ) ) {
				$key = KitFields_Data::generate_key( 'group' );
			}
			$data['key'] = $key;
		}

		$renamed = false;
		$other   = KitFields_Data::used_field_names( $original_key );
		$group   = KitFields_Data::sanitize_group( $data, $other, $renamed );
		KitFields_Data::save_group( $group );

		$args = array(
			'page'   => 'kitfields',
			'action' => 'edit',
			'group'  => $group['key'],
		);
		if ( $renamed ) {
			$args['renamed'] = '1';
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Delete a group.
	 */
	public function handle_delete_group() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$key = isset( $_GET['group'] ) ? sanitize_key( wp_unslash( $_GET['group'] ) ) : '';
		check_admin_referer( 'kitfields_delete_group_' . $key );
		if ( '' !== $key ) {
			KitFields_Data::delete_group( $key );
			$this->set_flash( __( 'Field group deleted. Data in the database has been preserved.', 'kitfields' ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=kitfields' ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Post type handlers
	 * ------------------------------------------------------------------ */

	/**
	 * Redirect back with an error and keep the draft.
	 *
	 * @param array  $input        Raw input.
	 * @param string $message      Error.
	 * @param string $original     Original slug.
	 */
	protected function post_type_error( $input, $message, $original = '' ) {
		set_transient( 'kitfields_pt_draft_' . get_current_user_id(), $input, 180 );
		$this->set_flash( $message, 'error' );
		$args = array(
			'page'   => 'kitfields-post-types',
			'action' => $original ? 'edit' : 'new',
		);
		if ( $original ) {
			$args['slug'] = $original;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Save a custom post type config.
	 */
	public function handle_save_post_type() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		check_admin_referer( 'kitfields_save_post_type' );

		$original = isset( $_POST['original_slug'] ) ? sanitize_key( wp_unslash( $_POST['original_slug'] ) ) : '';
		$input    = isset( $_POST['kitfields_pt'] ) && is_array( $_POST['kitfields_pt'] ) ? wp_unslash( $_POST['kitfields_pt'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$items    = KitFields_Data::get_post_types();

		if ( '' !== $original && ! isset( $items[ $original ] ) ) {
			$this->post_type_error( $input, __( 'The post type being edited was not found.', 'kitfields' ) );
		}
		$config = KitFields_Data::sanitize_post_type( $input );
		$slug   = '' !== $original ? $original : $config['slug'];
		if ( '' === $slug ) {
			$this->post_type_error( $input, __( 'Enter the post type slug (Latin letters, numbers, underscores; up to 20 characters).', 'kitfields' ), $original );
		}
		if ( '' === $original && post_type_exists( $slug ) ) {
			$this->post_type_error( $input, sprintf( __( 'A post type with the slug "%s" already exists. Choose a different slug.', 'kitfields' ), $slug ), $original );
		}
		if ( empty( $input['singular'] ) || '' === trim( (string) $input['singular'] ) ) {
			$this->post_type_error( $input, __( 'Enter the singular name of the post type.', 'kitfields' ), $original );
		}
		$config['slug'] = $slug;
		if ( empty( $config['plural'] ) ) {
			$config['plural'] = $config['singular'];
		}
		$items[ $slug ] = $config;
		update_option( KitFields_Data::OPTION_POST_TYPES, $items, false );
		update_option( KitFields_Data::OPTION_FLUSH, 1, false );
		$this->set_flash( __( 'Post type saved. Permalink rewrite rules updated.', 'kitfields' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=kitfields-post-types&notice=saved' ) );
		exit;
	}

	/**
	 * Delete a custom post type config.
	 */
	public function handle_delete_post_type() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
		check_admin_referer( 'kitfields_delete_post_type_' . $slug );
		$items = KitFields_Data::get_post_types();
		if ( isset( $items[ $slug ] ) ) {
			unset( $items[ $slug ] );
			update_option( KitFields_Data::OPTION_POST_TYPES, $items, false );
			update_option( KitFields_Data::OPTION_FLUSH, 1, false );
			$this->set_flash( __( 'Post type removed from settings. Posts in the database have been preserved.', 'kitfields' ), 'warning' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=kitfields-post-types' ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Taxonomy handlers
	 * ------------------------------------------------------------------ */

	/**
	 * Redirect back with error and draft.
	 *
	 * @param array  $input    Input.
	 * @param string $message  Message.
	 * @param string $original Original slug.
	 */
	protected function taxonomy_error( $input, $message, $original = '' ) {
		set_transient( 'kitfields_tax_draft_' . get_current_user_id(), $input, 180 );
		$this->set_flash( $message, 'error' );
		$args = array(
			'page'   => 'kitfields-taxonomies',
			'action' => $original ? 'edit' : 'new',
		);
		if ( $original ) {
			$args['slug'] = $original;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Save a custom taxonomy config.
	 */
	public function handle_save_taxonomy() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		check_admin_referer( 'kitfields_save_taxonomy' );

		$original = isset( $_POST['original_slug'] ) ? sanitize_key( wp_unslash( $_POST['original_slug'] ) ) : '';
		$input    = isset( $_POST['kitfields_tax'] ) && is_array( $_POST['kitfields_tax'] ) ? wp_unslash( $_POST['kitfields_tax'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$items    = KitFields_Data::get_taxonomies();

		if ( '' !== $original && ! isset( $items[ $original ] ) ) {
			$this->taxonomy_error( $input, __( 'The taxonomy being edited was not found.', 'kitfields' ) );
		}
		$config = KitFields_Data::sanitize_taxonomy( $input );
		$slug   = '' !== $original ? $original : $config['slug'];
		if ( '' === $slug ) {
			$this->taxonomy_error( $input, __( 'Enter the taxonomy slug (Latin letters, numbers, underscores; up to 32 characters).', 'kitfields' ), $original );
		}
		if ( '' === $original && taxonomy_exists( $slug ) ) {
			$this->taxonomy_error( $input, sprintf( __( 'A taxonomy with the slug "%s" already exists. Choose a different slug.', 'kitfields' ), $slug ), $original );
		}
		if ( empty( $input['singular'] ) || '' === trim( (string) $input['singular'] ) ) {
			$this->taxonomy_error( $input, __( 'Enter the singular name of the taxonomy.', 'kitfields' ), $original );
		}
		if ( empty( $config['object_types'] ) ) {
			$this->taxonomy_error( $input, __( 'Select at least one post type for the taxonomy.', 'kitfields' ), $original );
		}
		$config['slug'] = $slug;
		if ( empty( $config['plural'] ) ) {
			$config['plural'] = $config['singular'];
		}
		$items[ $slug ] = $config;
		update_option( KitFields_Data::OPTION_TAXONOMIES, $items, false );
		update_option( KitFields_Data::OPTION_FLUSH, 1, false );
		$this->set_flash( __( 'Taxonomy saved. Permalink rewrite rules updated.', 'kitfields' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=kitfields-taxonomies&notice=saved' ) );
		exit;
	}

	/**
	 * Delete a custom taxonomy config.
	 */
	public function handle_delete_taxonomy() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
		check_admin_referer( 'kitfields_delete_taxonomy_' . $slug );
		$items = KitFields_Data::get_taxonomies();
		if ( isset( $items[ $slug ] ) ) {
			unset( $items[ $slug ] );
			update_option( KitFields_Data::OPTION_TAXONOMIES, $items, false );
			update_option( KitFields_Data::OPTION_FLUSH, 1, false );
			$this->set_flash( __( 'Taxonomy removed from settings. Terms and relationships in the database have been preserved.', 'kitfields' ), 'warning' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=kitfields-taxonomies' ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Options page handlers
	 * ------------------------------------------------------------------ */

	/**
	 * Redirect back with error and draft.
	 *
	 * @param array  $input    Input.
	 * @param string $message  Message.
	 * @param string $original Original slug.
	 */
	protected function options_page_error( $input, $message, $original = '' ) {
		set_transient( 'kitfields_opt_draft_' . get_current_user_id(), $input, 180 );
		$this->set_flash( $message, 'error' );
		$args = array(
			'page'   => 'kitfields-options',
			'action' => $original ? 'edit' : 'new',
		);
		if ( $original ) {
			$args['slug'] = $original;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Save an options page config.
	 */
	public function handle_save_options_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		check_admin_referer( 'kitfields_save_options_page' );

		$original = isset( $_POST['original_slug'] ) ? sanitize_title( wp_unslash( $_POST['original_slug'] ) ) : '';
		$input    = isset( $_POST['kitfields_opt'] ) && is_array( $_POST['kitfields_opt'] ) ? wp_unslash( $_POST['kitfields_opt'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$items    = KitFields_Data::get_options_pages();

		if ( '' !== $original && ! isset( $items[ $original ] ) ) {
			$this->options_page_error( $input, __( 'The settings page being edited was not found.', 'kitfields' ) );
		}
		$config = KitFields_Data::sanitize_options_page( $input );
		$raw_slug = isset( $input['slug'] ) ? strtolower( trim( (string) $input['slug'] ) ) : '';
		$slug     = '' !== $original ? $original : $raw_slug;
		if ( '' === $slug || ! preg_match( '/^[a-z0-9][a-z0-9_-]*$/', $slug ) ) {
			$this->options_page_error( $input, __( 'Enter the page slug using Latin letters, numbers, hyphens or underscores.', 'kitfields' ), $original );
		}
		if ( '' === $original && ( in_array( $slug, KitFields_Options_Pages::RESERVED_SLUGS, true ) || isset( $items[ $slug ] ) ) ) {
			$this->options_page_error( $input, sprintf( __( 'A page with the slug "%s" already exists. Choose a different slug.', 'kitfields' ), $slug ), $original );
		}
		if ( empty( $input['page_title'] ) || '' === trim( (string) $input['page_title'] ) ) {
			$this->options_page_error( $input, __( 'Enter the settings page title.', 'kitfields' ), $original );
		}
		$config['slug'] = $slug;
		if ( empty( $config['menu_title'] ) ) {
			$config['menu_title'] = $config['page_title'];
		}
		$parent = $config['parent'];
		if ( '' !== $parent ) {
			if ( $parent === $slug ) {
				$this->options_page_error( $input, __( 'A page cannot be its own parent.', 'kitfields' ), $original );
			}
			if ( ! isset( $items[ $parent ] ) || ! empty( $items[ $parent ]['parent'] ) ) {
				$this->options_page_error( $input, __( 'Parent page not found among top-level KitFields pages.', 'kitfields' ), $original );
			}
		}
		$items[ $slug ] = $config;
		update_option( KitFields_Data::OPTION_OPTIONS, $items, false );
		$this->set_flash( __( 'Settings page saved.', 'kitfields' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=kitfields-options&notice=saved' ) );
		exit;
	}

	/**
	 * Delete an options page config.
	 */
	public function handle_delete_options_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		$slug = isset( $_GET['slug'] ) ? sanitize_title( wp_unslash( $_GET['slug'] ) ) : '';
		check_admin_referer( 'kitfields_delete_options_page_' . $slug );
		$items = KitFields_Data::get_options_pages();
		if ( isset( $items[ $slug ] ) ) {
			unset( $items[ $slug ] );
			update_option( KitFields_Data::OPTION_OPTIONS, $items, false );
			$this->set_flash( __( 'Settings page deleted. Global field values remain in the options table.', 'kitfields' ), 'warning' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=kitfields-options' ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Tools
	 * ------------------------------------------------------------------ */

	/**
	 * AJAX: term and taxonomy options for location rules.
	 */
	public function ajax_location_values() {
		check_ajax_referer( 'kitfields_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'kitfields' ) ), 403 );
		}
		$taxonomies = array_values( get_taxonomies( array( 'show_ui' => true ), 'names' ) );
		$options    = array();
		if ( ! empty( $taxonomies ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomies,
					'hide_empty' => false,
					'number'     => 300,
					'orderby'    => 'name',
					'order'      => 'ASC',
				)
			);
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$tax = get_taxonomy( $term->taxonomy );
					$options[] = array(
						'value' => $term->taxonomy . ':' . $term->term_id,
						'label' => ( $tax ? $tax->labels->singular_name : $term->taxonomy ) . ': ' . $term->name,
					);
				}
			}
		}
		wp_send_json_success( array( 'options' => $options ) );
	}

	/**
	 * Import JSON export.
	 */
	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kitfields' ) );
		}
		check_admin_referer( 'kitfields_import', 'kitfields_import_nonce' );

		$json = isset( $_POST['import_json'] ) ? wp_unslash( $_POST['import_json'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === trim( (string) $json ) && ! empty( $_FILES['import_file']['tmp_name'] ) && is_uploaded_file( $_FILES['import_file']['tmp_name'] ) ) {
			if ( ! empty( $_FILES['import_file']['size'] ) && (int) $_FILES['import_file']['size'] < 2 * 1024 * 1024 ) {
				$json = file_get_contents( $_FILES['import_file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			}
		}
		$data = json_decode( (string) $json, true );
		if ( ! is_array( $data ) ) {
			$this->set_flash( __( 'Invalid JSON. Check the file or text format.', 'kitfields' ), 'error' );
			wp_safe_redirect( admin_url( 'admin.php?page=kitfields-tools' ) );
			exit;
		}
		$replace = ! empty( $_POST['import_replace'] );
		$result  = KitFields_Data::import_payload( $data, $replace );
		if ( is_wp_error( $result ) ) {
			$this->set_flash( $result->get_error_message(), 'error' );
			wp_safe_redirect( admin_url( 'admin.php?page=kitfields-tools' ) );
			exit;
		}
		$counts  = $result;
		$message = sprintf(
			/* translators: 1: groups, 2: post types, 3: taxonomies, 4: options pages, 5: skipped */
			__( 'Import complete: field groups — %1$d, post types — %2$d, taxonomies — %3$d, settings pages — %4$d. Skipped items: %5$d.', 'kitfields' ),
			$counts['groups'],
			$counts['post_types'],
			$counts['taxonomies'],
			$counts['options_pages'],
			$counts['skipped']
		);
		$this->set_flash( $message, $counts['skipped'] ? 'warning' : 'success' );
		wp_safe_redirect( admin_url( 'admin.php?page=kitfields-tools' ) );
		exit;
	}
}
