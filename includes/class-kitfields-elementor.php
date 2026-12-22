<?php
/**
 * Elementor integration bootstrap.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_Elementor {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register_dynamic_tags' ) );
		add_action( 'kitfields/update_field', array( $this, 'on_field_updated' ), 10, 3 );
		add_action( 'kitfields/save_group', array( $this, 'on_save_group' ), 10, 3 );
		add_action( 'kitfields/rest/options_updated', array( $this, 'on_rest_options_updated' ), 10, 2 );
	}

	/**
	 * Drop Elementor's cached element HTML when a field value changes.
	 *
	 * Elementor caches rendered widget markup (including KitFields repeater
	 * widgets and dynamic tags) in the `_elementor_element_cache` post meta.
	 * Values saved through the PHP API, REST API, WP-CLI or KitFields admin
	 * screens bypass the Elementor editor, so the cache must be invalidated
	 * here to keep the frontend in sync.
	 *
	 * @param array $source Source descriptor (type, id, slug).
	 */
	protected function purge_element_cache( $source ) {
		if ( ! is_array( $source ) ) {
			return;
		}
		$type = isset( $source['type'] ) ? (string) $source['type'] : '';
		$id   = isset( $source['id'] ) ? (int) $source['id'] : 0;
		if ( 'post' === $type && $id > 0 ) {
			delete_post_meta( $id, '_elementor_element_cache' );
			return;
		}
		if ( '' !== $type ) {
			// Options, terms and users can feed dynamic tags in any Elementor document.
			delete_post_meta_by_key( '_elementor_element_cache' );
		}
	}

	/**
	 * Invalidate cache after a programmatic field update.
	 *
	 * @param array $field  Field definition.
	 * @param mixed $value  Clean value.
	 * @param array $source Source descriptor.
	 */
	public function on_field_updated( $field, $value, $source ) {
		$this->purge_element_cache( $source );
	}

	/**
	 * Invalidate cache after a group has been saved from an admin screen.
	 *
	 * @param array $group  Group definition.
	 * @param array $values Saved values.
	 * @param array $source Source descriptor.
	 */
	public function on_save_group( $group, $values, $source ) {
		$this->purge_element_cache( $source );
	}

	/**
	 * Invalidate cache after options were updated through the REST API.
	 *
	 * @param string $slug    Options page slug.
	 * @param array  $updated Updated field names.
	 */
	public function on_rest_options_updated( $slug, $updated ) {
		delete_post_meta_by_key( '_elementor_element_cache' );
	}

	/**
	 * Register widget category.
	 *
	 * @param object $elements_manager Elements manager.
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'kitfields',
			array(
				'title' => 'KitFields',
				'icon'  => 'eicon-gallery-grid',
			)
		);
	}

	/**
	 * Register the repeater widget.
	 *
	 * @param object $widgets_manager Widgets manager.
	 */
	public function register_widgets( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}
		require_once KITFIELDS_PATH . 'includes/elementor/class-kitfields-widget-repeater.php';
		$widgets_manager->register( new KitFields_Widget_Repeater() );
	}

	/**
	 * Register Elementor Pro dynamic tags.
	 *
	 * @param object $dynamic_tags Dynamic tags manager.
	 */
	public function register_dynamic_tags( $dynamic_tags ) {
		if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
			return;
		}
		if ( isset( \Elementor\Plugin::$instance->dynamic_tags ) && \Elementor\Plugin::$instance->dynamic_tags ) {
			\Elementor\Plugin::$instance->dynamic_tags->register_group(
				'kitfields',
				array( 'title' => 'KitFields' )
			);
		}
		require_once KITFIELDS_PATH . 'includes/elementor/class-kitfields-dynamic-tags.php';
		if ( class_exists( 'KitFields_Dynamic_Tag_Text' ) ) {
			$dynamic_tags->register( new KitFields_Dynamic_Tag_Text() );
		}
		if ( class_exists( 'KitFields_Dynamic_Tag_Url' ) ) {
			$dynamic_tags->register( new KitFields_Dynamic_Tag_Url() );
		}
		if ( class_exists( 'KitFields_Dynamic_Tag_Image' ) ) {
			$dynamic_tags->register( new KitFields_Dynamic_Tag_Image() );
		}
		if ( class_exists( 'KitFields_Dynamic_Tag_Gallery' ) ) {
			$dynamic_tags->register( new KitFields_Dynamic_Tag_Gallery() );
		}
	}

	/**
	 * Resolve the value source for a field in the current Elementor context.
	 *
	 * Groups placed only on an options page read from that options page;
	 * taxonomy-only groups read the queried term on taxonomy archives;
	 * user-only groups read the current logged-in user; everything else
	 * uses the current post.
	 *
	 * @param string $key Field selector (name, key or dotted path).
	 * @return int|string|null Source accepted by kit_get_field().
	 */
	public static function field_source( $key ) {
		$chain = KitFields_Fields::resolve_selector( $key );
		if ( $chain ) {
			$group = KitFields_Fields::group_for_field_key( $chain[0]['key'] );
			if ( $group && ! empty( $group['location'] ) && is_array( $group['location'] ) ) {
				$option_slug    = '';
				$taxonomies     = array();
				$has_user_rule  = false;
				$has_post_rules = false;
				foreach ( $group['location'] as $rules ) {
					if ( ! is_array( $rules ) ) {
						continue;
					}
					foreach ( $rules as $rule ) {
						$param = isset( $rule['param'] ) ? (string) $rule['param'] : '';
						$op    = isset( $rule['operator'] ) ? (string) $rule['operator'] : '==';
						$value = isset( $rule['value'] ) ? (string) $rule['value'] : '';
						if ( '==' !== $op ) {
							continue;
						}
						if ( in_array( $param, array( 'post_type', 'post', 'page_template', 'post_taxonomy' ), true ) ) {
							$has_post_rules = true;
						} elseif ( 'options_page' === $param && '' !== $value ) {
							$option_slug = sanitize_title( $value );
						} elseif ( 'taxonomy' === $param && '' !== $value ) {
							$taxonomies[] = $value;
						} elseif ( in_array( $param, array( 'user_role', 'user' ), true ) && '' !== $value ) {
							$has_user_rule = true;
						}
					}
				}
				if ( ! $has_post_rules ) {
					if ( '' !== $option_slug ) {
						return 'options:' . $option_slug;
					}
					if ( ! empty( $taxonomies ) ) {
						$queried = get_queried_object();
						if ( $queried instanceof WP_Term && in_array( $queried->taxonomy, $taxonomies, true ) ) {
							return 'term_' . (int) $queried->term_id;
						}
					}
					if ( $has_user_rule && is_user_logged_in() ) {
						return 'user_' . get_current_user_id();
					}
				}
			}
		}
		$post_id = self::current_post_id();
		return $post_id ? $post_id : null;
	}

	/**
	 * Current post ID in frontend and Elementor editor.
	 *
	 * @return int
	 */
	public static function current_post_id() {
		$post_id = 0;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only context detection.
		if ( isset( $_REQUEST['post_id'] ) ) {
			$post_id = absint( $_REQUEST['post_id'] );
		}
		if ( ! $post_id ) {
			$post_id = (int) get_the_ID();
		}
		if ( ! $post_id && class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ) {
			$document = \Elementor\Plugin::$instance->documents->get_current();
			if ( $document ) {
				$post_id = (int) $document->get_main_id();
			}
		}
		// phpcs:enable
		return (int) apply_filters( 'kitfields/elementor/current_post_id', $post_id );
	}

	/**
	 * Is Elementor editor active?
	 *
	 * @return bool
	 */
	public static function is_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->editor ) ) {
			return false;
		}
		return (bool) \Elementor\Plugin::$instance->editor->is_edit_mode();
	}

	/**
	 * Dynamic tag field options for selected field types (including group subfields).
	 *
	 * @param array $types Allowed types.
	 * @return array value => label
	 */
	public static function dynamic_field_options( $types ) {
		$options = array();
		$groups  = KitFields_Data::get_groups( true );
		foreach ( $groups as $group ) {
			if ( empty( $group['fields'] ) ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				self::collect_dynamic_options( $field, $types, $group['title'], '', $options, 0 );
			}
		}
		return $options;
	}

	/**
	 * Recursively collect dynamic tag options.
	 *
	 * @param array  $field   Field.
	 * @param array  $types   Allowed types.
	 * @param string $group   Group title.
	 * @param string $prefix  Path prefix.
	 * @param array  $options Options (by reference).
	 * @param int    $depth   Depth.
	 */
	protected static function collect_dynamic_options( $field, $types, $group, $prefix, &$options, $depth ) {
		if ( $depth > 6 || in_array( $field['type'], array( 'tab', 'message', 'repeater' ), true ) ) {
			return;
		}
		$path = '' !== $prefix ? $prefix . '.' . $field['name'] : $field['name'];
		if ( in_array( $field['type'], $types, true ) && '' !== $field['name'] ) {
			$options[ $path ] = $group . ' → ' . $field['label'] . ' (' . $path . ')';
		}
		if ( 'group' === $field['type'] && ! empty( $field['sub_fields'] ) ) {
			foreach ( $field['sub_fields'] as $sub ) {
				self::collect_dynamic_options( $sub, $types, $group, $path, $options, $depth + 1 );
			}
		}
	}
}
