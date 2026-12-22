<?php
/**
 * Plugin Name: KitFields — Custom Fields, Post Types & Elementor Repeater
 * Plugin URI: https://github.com/GUGENOTOV/KitFields
 * Description: Flexible custom fields builder: 20 field types, conditional logic, repeaters and groups, custom post types, taxonomies, global settings pages, template functions, shortcodes, REST API, WP-CLI, dynamic tags, and a repeater widget for Elementor. Free version — all features unlocked.
 * Version: 1.0.2_eng
 * Author: GUGEN
 * Text Domain: kitfields
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KITFIELDS_VERSION', '1.0.2_eng' );
define( 'KITFIELDS_FILE', __FILE__ );
define( 'KITFIELDS_PATH', plugin_dir_path( __FILE__ ) );
define( 'KITFIELDS_URL', plugin_dir_url( __FILE__ ) );
define( 'KITFIELDS_BASENAME', plugin_basename( __FILE__ ) );

require_once KITFIELDS_PATH . 'includes/class-kitfields-data.php';
require_once KITFIELDS_PATH . 'includes/class-kitfields-fields.php';
require_once KITFIELDS_PATH . 'includes/class-kitfields-renderer.php';
require_once KITFIELDS_PATH . 'includes/class-kitfields-post-types.php';
require_once KITFIELDS_PATH . 'includes/class-kitfields-options-pages.php';
require_once KITFIELDS_PATH . 'includes/class-kitfields-meta.php';
require_once KITFIELDS_PATH . 'includes/class-kitfields-shortcodes.php';
require_once KITFIELDS_PATH . 'includes/class-kitfields-elementor.php';
require_once KITFIELDS_PATH . 'includes/class-kitfields-admin.php';
require_once KITFIELDS_PATH . 'includes/class-kitfields-rest.php';
require_once KITFIELDS_PATH . 'includes/api.php';
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once KITFIELDS_PATH . 'includes/class-kitfields-cli.php';
}

/**
 * Main plugin bootstrap.
 */
final class KitFields {

	/** @var KitFields|null */
	private static $instance = null;

	/** @var KitFields_Post_Types */
	public $post_types;

	/** @var KitFields_Options_Pages */
	public $options_pages;

	/** @var KitFields_Meta */
	public $meta;

	/** @var KitFields_Shortcodes */
	public $shortcodes;

	/** @var KitFields_Elementor */
	public $elementor;

	/** @var KitFields_Admin */
	public $admin;

	/** @var KitFields_REST */
	public $rest;

	/**
	 * Singleton.
	 *
	 * @return KitFields
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->post_types    = new KitFields_Post_Types();
		$this->options_pages = new KitFields_Options_Pages();
		$this->meta          = new KitFields_Meta();
		$this->shortcodes    = new KitFields_Shortcodes();
		$this->elementor     = new KitFields_Elementor();
		$this->rest          = new KitFields_REST();

		if ( is_admin() ) {
			$this->admin = new KitFields_Admin();
		}

		add_action( 'init', array( $this, 'load_textdomain' ), 1 );
		add_action( 'init', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_filter( 'plugin_action_links_' . KITFIELDS_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'kitfields', false, dirname( KITFIELDS_BASENAME ) . '/languages' );
	}

	/**
	 * Register frontend assets.
	 */
	public function register_assets() {
		wp_register_style(
			'kitfields-frontend',
			KITFIELDS_URL . 'assets/css/frontend.css',
			array(),
			KITFIELDS_VERSION
		);
		wp_register_style(
			'kitfields-elementor',
			KITFIELDS_URL . 'assets/css/elementor.css',
			array( 'kitfields-frontend' ),
			KITFIELDS_VERSION
		);
	}

	/**
	 * Enqueue small helper stylesheet for shortcodes and template output.
	 */
	public function enqueue_frontend_assets() {
		wp_enqueue_style( 'kitfields-frontend' );
	}

	/**
	 * Settings link on the plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'admin.php?page=kitfields' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'kitfields' ) . '</a>' );
		return $links;
	}
}

/**
 * Bootstrap after all plugins are loaded, so Elementor can be detected.
 */
function kitfields_bootstrap() {
	return KitFields::instance();
}
add_action( 'plugins_loaded', 'kitfields_bootstrap', 5 );

/**
 * Activation: request a rewrite-rules flush on the next request, once custom
 * post types and taxonomies from the saved configuration are registered.
 */
function kitfields_activate() {
	require_once KITFIELDS_PATH . 'includes/class-kitfields-data.php';
	update_option( KitFields_Data::OPTION_FLUSH, 1, false );
}
register_activation_hook( __FILE__, 'kitfields_activate' );
