<?php
/**
 * Field registry, value retrieval, formatting, loops and saving.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_Fields {

	/** @var array|null */
	protected static $index = null;

	/** @var array */
	protected static $loops = array();

	/**
	 * Clear registry cache.
	 */
	public static function reset_cache() {
		self::$index = null;
	}

	/* ---------------------------------------------------------------------
	 * Registry
	 * ------------------------------------------------------------------ */

	/**
	 * Build field lookup index from active groups.
	 */
	protected static function build_index() {
		if ( null !== self::$index ) {
			return;
		}
		$index = array(
			'top_by_key'  => array(),
			'top_by_name' => array(),
			'sub_by_key'  => array(),
			'sub_by_name' => array(),
			'group_of'    => array(),
			'groups'      => array(),
		);
		$groups = KitFields_Data::get_groups( true );
		foreach ( $groups as $gkey => $group ) {
			$index['groups'][ $gkey ] = $group;
			if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				if ( ! is_array( $field ) || empty( $field['key'] ) ) {
					continue;
				}
				$index['group_of'][ $field['key'] ] = $gkey;
				if ( in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
					continue;
				}
				$index['top_by_key'][ $field['key'] ] = $field;
				if ( ! empty( $field['name'] ) && ! isset( $index['top_by_name'][ $field['name'] ] ) ) {
					$index['top_by_name'][ $field['name'] ] = $field;
				}
				if ( ! empty( $field['sub_fields'] ) ) {
					self::index_subfields( $field['sub_fields'], $gkey, $index );
				}
			}
		}
		self::$index = $index;
	}

	/**
	 * Index nested subfields.
	 *
	 * @param array  $fields Subfields.
	 * @param string $gkey   Group key.
	 * @param array  $index  Index (by reference).
	 * @param int    $depth  Depth.
	 */
	protected static function index_subfields( $fields, $gkey, &$index, $depth = 0 ) {
		if ( $depth > 12 ) {
			return;
		}
		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) || empty( $field['key'] ) || in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
				continue;
			}
			$index['sub_by_key'][ $field['key'] ] = $field;
			if ( ! empty( $field['name'] ) && ! isset( $index['sub_by_name'][ $field['name'] ] ) ) {
				$index['sub_by_name'][ $field['name'] ] = $field;
			}
			if ( ! empty( $field['sub_fields'] ) ) {
				self::index_subfields( $field['sub_fields'], $gkey, $index, $depth + 1 );
			}
		}
	}

	/**
	 * Resolve a selector (name, key or dotted path through groups) to a chain of field definitions.
	 *
	 * @param string $selector Field name/key or dotted path.
	 * @return array Chain from top-level field to target field.
	 */
	public static function resolve_selector( $selector ) {
		self::build_index();
		if ( ! is_string( $selector ) && ! is_numeric( $selector ) ) {
			return array();
		}
		$selector = trim( (string) $selector );
		if ( '' === $selector ) {
			return array();
		}
		$parts = explode( '.', $selector );
		$first = array_shift( $parts );
		$field = null;
		if ( isset( self::$index['top_by_key'][ $first ] ) ) {
			$field = self::$index['top_by_key'][ $first ];
		} elseif ( isset( self::$index['top_by_name'][ $first ] ) ) {
			$field = self::$index['top_by_name'][ $first ];
		}
		if ( ! $field ) {
			return array();
		}
		$chain = array( $field );
		foreach ( $parts as $part ) {
			$next = null;
			if ( ! empty( $field['sub_fields'] ) ) {
				foreach ( $field['sub_fields'] as $sub ) {
					if ( (string) $sub['key'] === (string) $part || ( isset( $sub['name'] ) && (string) $sub['name'] === (string) $part ) ) {
						$next = $sub;
						break;
					}
				}
			}
			if ( ! $next || in_array( $next['type'], array( 'tab', 'message' ), true ) ) {
				return array();
			}
			$chain[] = $next;
			$field   = $next;
		}
		return $chain;
	}

	/**
	 * Find a field definition by selector.
	 *
	 * @param string $selector Selector.
	 * @return array|null
	 */
	public static function find_field( $selector ) {
		$chain = self::resolve_selector( $selector );
		return $chain ? $chain[ count( $chain ) - 1 ] : null;
	}

	/**
	 * Find a direct subfield by key or name inside a list of fields.
	 *
	 * @param array  $fields   Subfields.
	 * @param string $selector Selector.
	 * @return array|null
	 */
	public static function find_in_fields( $fields, $selector ) {
		$selector = trim( (string) $selector );
		if ( ! is_array( $fields ) || '' === $selector ) {
			return null;
		}
		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) || in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
				continue;
			}
			if ( (string) $field['key'] === $selector || ( ! empty( $field['name'] ) && (string) $field['name'] === $selector ) ) {
				return $field;
			}
		}
		return null;
	}

	/**
	 * Resolve a dotted selector relative to a list of subfields.
	 *
	 * @param array  $fields   Subfields.
	 * @param string $selector Selector.
	 * @return array Chain.
	 */
	protected static function resolve_sub_chain( $fields, $selector ) {
		$parts = explode( '.', trim( (string) $selector ) );
		$chain = array();
		foreach ( $parts as $part ) {
			$found = self::find_in_fields( $fields, $part );
			if ( ! $found ) {
				return array();
			}
			$chain[] = $found;
			$fields  = ! empty( $found['sub_fields'] ) ? $found['sub_fields'] : array();
		}
		return $chain;
	}

	/**
	 * Group that owns a field key.
	 *
	 * @param string $field_key Field key.
	 * @return array|null
	 */
	public static function group_for_field_key( $field_key ) {
		self::build_index();
		if ( ! isset( self::$index['group_of'][ $field_key ] ) ) {
			return null;
		}
		$gkey = self::$index['group_of'][ $field_key ];
		return isset( self::$index['groups'][ $gkey ] ) ? self::$index['groups'][ $gkey ] : null;
	}

	/**
	 * All top-level value fields grouped by group.
	 *
	 * @param array|null $types Limit to types.
	 * @return array List of ['field'=>..., 'group'=>...].
	 */
	public static function get_top_fields( $types = null ) {
		$result = array();
		foreach ( KitFields_Data::get_groups( true ) as $group ) {
			if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				if ( in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
					continue;
				}
				if ( is_array( $types ) && ! in_array( $field['type'], $types, true ) ) {
					continue;
				}
				$result[] = array(
					'field' => $field,
					'group' => $group,
				);
			}
		}
		return $result;
	}

	/* ---------------------------------------------------------------------
	 * Sources
	 * ------------------------------------------------------------------ */

	/**
	 * Find options page slug associated with a field/group.
	 *
	 * @param array|null $group Group.
	 * @return string
	 */
	public static function options_slug_for_group( $group ) {
		if ( is_array( $group ) && ! empty( $group['location'] ) ) {
			foreach ( $group['location'] as $rules ) {
				foreach ( $rules as $rule ) {
					if ( 'options_page' === $rule['param'] && '==' === $rule['operator'] && ! empty( $rule['value'] ) ) {
						return $rule['value'];
					}
				}
			}
		}
		$pages = KitFields_Data::get_options_pages();
		if ( ! empty( $pages ) ) {
			$keys = array_keys( $pages );
			return (string) $keys[0];
		}
		return '';
	}

	/**
	 * Resolve value source.
	 *
	 * @param mixed      $post_id Post ID, object, option, options:slug, term_ID, user_ID.
	 * @param array|null $field   Field definition.
	 * @param array|null $group   Group definition.
	 * @return array {type,id,slug}
	 */
	public static function resolve_source( $post_id = null, $field = null, $group = null ) {
		if ( is_object( $post_id ) ) {
			if ( $post_id instanceof WP_Post ) {
				return array( 'type' => 'post', 'id' => (int) $post_id->ID, 'slug' => '' );
			}
			if ( $post_id instanceof WP_Term ) {
				return array( 'type' => 'term', 'id' => (int) $post_id->term_id, 'slug' => $post_id->taxonomy );
			}
			if ( $post_id instanceof WP_User ) {
				return array( 'type' => 'user', 'id' => (int) $post_id->ID, 'slug' => '' );
			}
		}

		if ( is_string( $post_id ) ) {
			$post_id = trim( $post_id );
			if ( in_array( $post_id, array( 'option', 'options' ), true ) ) {
				$slug = self::options_slug_for_group( $group );
				return array( 'type' => 'option', 'id' => 0, 'slug' => $slug );
			}
			if ( 0 === strpos( $post_id, 'options:' ) ) {
				return array( 'type' => 'option', 'id' => 0, 'slug' => sanitize_title( substr( $post_id, 8 ) ) );
			}
			if ( preg_match( '/^term_(\d+)$/', $post_id, $m ) ) {
				$term = get_term( (int) $m[1] );
				return array( 'type' => 'term', 'id' => (int) $m[1], 'slug' => ( $term && ! is_wp_error( $term ) ) ? $term->taxonomy : '' );
			}
			if ( preg_match( '/^user_(\d+)$/', $post_id, $m ) ) {
				return array( 'type' => 'user', 'id' => (int) $m[1], 'slug' => '' );
			}
			if ( 'current' === $post_id ) {
				$post_id = null;
			}
		}

		if ( is_numeric( $post_id ) && (int) $post_id > 0 ) {
			return array( 'type' => 'post', 'id' => (int) $post_id, 'slug' => '' );
		}

		// Current post context.
		$current = get_the_ID();
		if ( ! $current && ! empty( $GLOBALS['post'] ) && is_object( $GLOBALS['post'] ) && ! empty( $GLOBALS['post']->ID ) ) {
			$current = (int) $GLOBALS['post']->ID;
		}
		$current = (int) apply_filters( 'kitfields/current_post_id', $current );
		return array( 'type' => 'post', 'id' => $current, 'slug' => '' );
	}

	/**
	 * Read raw value for a field name from a source.
	 *
	 * @param array  $source Source.
	 * @param string $name   Field name.
	 * @return mixed
	 */
	protected static function read_raw( $source, $name ) {
		if ( '' === $name ) {
			return null;
		}
		switch ( $source['type'] ) {
			case 'post':
				if ( $source['id'] <= 0 ) {
					return null;
				}
				return get_post_meta( $source['id'], $name, true );
			case 'term':
				if ( $source['id'] <= 0 ) {
					return null;
				}
				return get_term_meta( $source['id'], $name, true );
			case 'user':
				if ( $source['id'] <= 0 ) {
					return null;
				}
				return get_user_meta( $source['id'], $name, true );
			case 'option':
				if ( '' === $source['slug'] ) {
					return null;
				}
				return get_option( KitFields_Data::option_key( $source['slug'], $name ), null );
		}
		return null;
	}

	/* ---------------------------------------------------------------------
	 * Get field + formatting
	 * ------------------------------------------------------------------ */

	/**
	 * Get a field value.
	 *
	 * @param string       $selector Field name, key or dotted path.
	 * @param mixed        $post_id  Source.
	 * @param bool         $format   Format value.
	 * @return mixed
	 */
	public static function get_field( $selector, $post_id = null, $format = true ) {
		$chain = self::resolve_selector( $selector );
		if ( empty( $chain ) ) {
			return null;
		}
		$top    = $chain[0];
		$group  = self::group_for_field_key( $top['key'] );
		$source = self::resolve_source( $post_id, $top, $group );
		$raw    = self::read_raw( $source, $top['name'] );

		if ( ! $format ) {
			$cursor = $raw;
		} else {
			$cursor = self::format_value( $raw, $top, $source );
		}

		if ( count( $chain ) === 1 ) {
			return $cursor;
		}
		for ( $i = 1; $i < count( $chain ); $i++ ) {
			$seg = $chain[ $i ]['name'];
			if ( is_array( $cursor ) && array_key_exists( $seg, $cursor ) ) {
				$cursor = $cursor[ $seg ];
			} else {
				return null;
			}
		}
		return $cursor;
	}

	/**
	 * Format a raw field value according to its type and settings.
	 *
	 * @param mixed      $value  Raw value.
	 * @param array      $field  Field definition.
	 * @param array|null $source Source.
	 * @return mixed
	 */
	public static function format_value( $value, $field, $source = null ) {
		$type = $field['type'];
		switch ( $type ) {
			case 'text':
			case 'number':
				if ( ( null === $value || '' === $value ) && isset( $field['default_value'] ) && '' !== $field['default_value'] ) {
					$value = $field['default_value'];
				}
				$value = is_scalar( $value ) ? (string) $value : '';
				break;
			case 'textarea':
				if ( ( null === $value || '' === $value ) && isset( $field['default_value'] ) && '' !== $field['default_value'] ) {
					$value = $field['default_value'];
				}
				$value = is_scalar( $value ) ? (string) $value : '';
				$nl    = isset( $field['new_lines'] ) ? $field['new_lines'] : 'wpautop';
				if ( 'wpautop' === $nl ) {
					$value = wpautop( $value );
				} elseif ( 'br' === $nl ) {
					$value = nl2br( $value );
				}
				break;
			case 'date':
				$value = self::format_date( $value, $field );
				break;
			case 'email':
			case 'url':
				if ( ( null === $value || '' === $value ) && isset( $field['default_value'] ) && '' !== $field['default_value'] ) {
					$value = $field['default_value'];
				}
				$value = is_scalar( $value ) ? (string) $value : '';
				break;
			case 'color':
				if ( ( null === $value || '' === $value ) && ! empty( $field['default_value'] ) ) {
					$value = $field['default_value'];
				}
				$value = KitFields_Data::sanitize_color( $value );
				break;
			case 'true_false':
				$value = self::format_true_false( $value, $field );
				break;
			case 'select':
				$value = self::format_choices_value( $value, $field, ! empty( $field['multiple'] ) );
				break;
			case 'radio':
				$value = self::format_choices_value( $value, $field, false );
				break;
			case 'checkbox':
				$value = self::format_choices_value( $value, $field, true );
				break;
			case 'wysiwyg':
				if ( ( null === $value || '' === $value ) && isset( $field['default_value'] ) && '' !== $field['default_value'] ) {
					$value = $field['default_value'];
				}
				$value  = is_scalar( $value ) ? (string) $value : '';
				$format = isset( $field['format'] ) ? $field['format'] : 'wpautop';
				if ( 'wpautop' === $format && '' !== $value ) {
					$value = wpautop( $value );
				}
				break;
			case 'link':
				$value = self::format_link( $value, $field );
				break;
			case 'file':
				$value = self::format_file( $value, $field );
				break;
			case 'image':
				$value = self::format_image( $value, $field );
				break;
			case 'gallery':
				$value = self::format_gallery( $value, $field );
				break;
			case 'repeater':
				$value = self::format_repeater( $value, $field, $source );
				break;
			case 'group':
				$value = self::format_group( $value, $field, $source );
				break;
			default:
				$value = is_scalar( $value ) ? (string) $value : '';
		}

		$source = is_array( $source ) ? $source : array( 'type' => 'post', 'id' => 0, 'slug' => '' );
		$value  = apply_filters( 'kitfields/format_value', $value, $field, $source );
		$value  = apply_filters( 'kitfields/format_value/type=' . $type, $value, $field, $source );
		if ( ! empty( $field['name'] ) ) {
			$value = apply_filters( 'kitfields/format_value/name=' . $field['name'], $value, $field, $source );
		}
		return $value;
	}

	/**
	 * Format date.
	 *
	 * @param mixed $value Raw date.
	 * @param array $field Field.
	 * @return string
	 */
	protected static function format_date( $value, $field ) {
		if ( '' === $value || null === $value ) {
			return '';
		}
		$digits = preg_replace( '/[^0-9]/', '', (string) $value );
		$dt     = false;
		if ( 8 === strlen( $digits ) ) {
			$y = (int) substr( $digits, 0, 4 );
			$m = (int) substr( $digits, 4, 2 );
			$d = (int) substr( $digits, 6, 2 );
			if ( checkdate( $m, $d, $y ) ) {
				$dt = DateTime::createFromFormat( '!Ymd', $digits, wp_timezone() );
			}
		}
		if ( ! $dt ) {
			$ts = is_numeric( $value ) ? (int) $value : strtotime( (string) $value );
			if ( ! $ts ) {
				return '';
			}
			$dt = ( new DateTime( '@' . $ts ) )->setTimezone( wp_timezone() );
		}
		$format = isset( $field['return_format'] ) && '' !== $field['return_format'] ? $field['return_format'] : 'd/m/Y';
		if ( 'Ymd' === $format ) {
			return $dt->format( 'Ymd' );
		}
		return wp_date( $format, $dt->getTimestamp(), wp_timezone() );
	}

	/**
	 * Image data array.
	 *
	 * @param int $id Attachment ID.
	 * @return array|false
	 */
	public static function image_array( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			return false;
		}
		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return false;
		}
		$url = wp_get_attachment_url( $id );
		if ( ! $url ) {
			return false;
		}
		$meta   = wp_get_attachment_metadata( $id );
		$width  = isset( $meta['width'] ) ? (int) $meta['width'] : 0;
		$height = isset( $meta['height'] ) ? (int) $meta['height'] : 0;
		if ( ! $width || ! $height ) {
			$src = wp_get_attachment_image_src( $id, 'full' );
			if ( is_array( $src ) ) {
				$width  = (int) $src[1];
				$height = (int) $src[2];
			}
		}
		$sizes = array();
		if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( array_keys( $meta['sizes'] ) as $size ) {
				$src = wp_get_attachment_image_src( $id, $size );
				if ( is_array( $src ) ) {
					$sizes[ $size ] = $src[0];
				}
			}
		}
		$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
		return array(
			'ID'          => $id,
			'id'          => $id,
			'url'         => $url,
			'alt'         => (string) $alt,
			'title'       => get_the_title( $id ),
			'caption'     => (string) $post->post_excerpt,
			'description' => (string) $post->post_content,
			'width'       => $width,
			'height'      => $height,
			'sizes'       => $sizes,
			'filename'    => wp_basename( $url ),
			'mime_type'   => (string) $post->post_mime_type,
		);
	}

	/**
	 * Normalize a raw image value to attachment ID.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function raw_image_id( $value ) {
		if ( is_array( $value ) ) {
			if ( isset( $value['ID'] ) ) {
				return absint( $value['ID'] );
			}
			if ( isset( $value['id'] ) ) {
				return absint( $value['id'] );
			}
			return 0;
		}
		return absint( $value );
	}

	/**
	 * Format image field.
	 *
	 * @param mixed $value Raw.
	 * @param array $field Field.
	 * @return array|string|int|false
	 */
	protected static function format_image( $value, $field ) {
		$id = self::raw_image_id( $value );
		if ( ! $id ) {
			return false;
		}
		$image = self::image_array( $id );
		if ( ! $image ) {
			return false;
		}
		$rf = isset( $field['return_format'] ) ? $field['return_format'] : 'array';
		if ( 'url' === $rf ) {
			return $image['url'];
		}
		if ( 'id' === $rf ) {
			return $image['ID'];
		}
		return $image;
	}

	/**
	 * Format gallery field.
	 *
	 * @param mixed $value Raw.
	 * @param array $field Field.
	 * @return array
	 */
	protected static function format_gallery( $value, $field ) {
		$ids = array();
		if ( is_array( $value ) ) {
			$ids = $value;
		} elseif ( is_string( $value ) && '' !== $value ) {
			$ids = explode( ',', $value );
		}
		$rf     = isset( $field['return_format'] ) ? $field['return_format'] : 'array';
		$result = array();
		foreach ( $ids as $raw_id ) {
			$id = self::raw_image_id( $raw_id );
			if ( ! $id ) {
				continue;
			}
			if ( 'id' === $rf ) {
				$result[] = $id;
				continue;
			}
			$image = self::image_array( $id );
			if ( ! $image ) {
				continue;
			}
			$result[] = ( 'url' === $rf ) ? $image['url'] : $image;
		}
		return $result;
	}

	/**
	 * Format true/false field to bool. Empty raw value falls back to default_value.
	 *
	 * @param mixed $value Raw.
	 * @param array $field Field.
	 * @return bool
	 */
	public static function format_true_false( $value, $field = array() ) {
		if ( null === $value || '' === $value ) {
			return ! empty( $field['default_value'] );
		}
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_scalar( $value ) ) {
			$value = strtolower( trim( (string) $value ) );
			return in_array( $value, array( '1', 'true', 'yes', 'on' ), true );
		}
		return (bool) $value;
	}

	/**
	 * Human readable text for a true/false field using on_text/off_text.
	 *
	 * @param mixed $value Raw or bool.
	 * @param array $field Field.
	 * @return string
	 */
	public static function format_true_false_text( $value, $field = array() ) {
		$bool = self::format_true_false( $value, $field );
		$on   = ( is_array( $field ) && isset( $field['on_text'] ) && '' !== $field['on_text'] ) ? $field['on_text'] : __( 'Yes', 'kitfields' );
		$off  = ( is_array( $field ) && isset( $field['off_text'] ) && '' !== $field['off_text'] ) ? $field['off_text'] : __( 'No', 'kitfields' );
		return $bool ? (string) $on : (string) $off;
	}

	/**
	 * Choice definitions of a field as value => label.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public static function field_choices( $field ) {
		return KitFields_Data::parse_choices( isset( $field['choices'] ) ? $field['choices'] : '' );
	}

	/**
	 * Format a single choice key according to return_format.
	 *
	 * @param string $key           Choice key.
	 * @param array  $choices       Choices.
	 * @param string $return_format value|label|both.
	 * @return string|array
	 */
	protected static function format_choice( $key, $choices, $return_format ) {
		$label = array_key_exists( $key, $choices ) ? (string) $choices[ $key ] : (string) $key;
		if ( 'label' === $return_format ) {
			return $label;
		}
		if ( 'both' === $return_format ) {
			return array(
				'value' => (string) $key,
				'label' => $label,
			);
		}
		return (string) $key;
	}

	/**
	 * Format select / radio / checkbox values.
	 *
	 * @param mixed $value    Raw.
	 * @param array $field    Field.
	 * @param bool  $multiple Multiple selection.
	 * @return string|array
	 */
	protected static function format_choices_value( $value, $field, $multiple ) {
		$choices = self::field_choices( $field );
		$rf      = isset( $field['return_format'] ) && in_array( $field['return_format'], array( 'value', 'label', 'both' ), true ) ? $field['return_format'] : 'value';
		if ( $multiple ) {
			if ( ! is_array( $value ) ) {
				if ( is_string( $value ) && '' !== $value ) {
					$value = explode( ',', $value );
				} else {
					$value = array();
				}
			}
			$result = array();
			foreach ( $value as $key ) {
				if ( ! is_scalar( $key ) ) {
					continue;
				}
				$key = (string) $key;
				if ( '' === $key ) {
					continue;
				}
				$result[] = self::format_choice( $key, $choices, $rf );
			}
			return $result;
		}
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = (string) $value;
		if ( '' === $value ) {
			return '';
		}
		return self::format_choice( $value, $choices, $rf );
	}

	/**
	 * Normalize a link value to url/title/target.
	 *
	 * @param mixed $value Raw link (array or URL string).
	 * @return array
	 */
	public static function normalize_link( $value ) {
		$link = array(
			'url'    => '',
			'title'  => '',
			'target' => '',
		);
		if ( is_string( $value ) || is_numeric( $value ) ) {
			$link['url'] = trim( (string) $value );
		} elseif ( is_array( $value ) ) {
			$link['url']    = ( isset( $value['url'] ) && is_scalar( $value['url'] ) ) ? trim( (string) $value['url'] ) : '';
			$link['title']  = ( isset( $value['title'] ) && is_scalar( $value['title'] ) ) ? trim( (string) $value['title'] ) : '';
			$target         = ( isset( $value['target'] ) && is_scalar( $value['target'] ) ) ? trim( (string) $value['target'] ) : '';
			$link['target'] = ( '_blank' === $target ) ? '_blank' : '';
		}
		return $link;
	}

	/**
	 * Format link field.
	 *
	 * @param mixed $value Raw.
	 * @param array $field Field.
	 * @return array|string
	 */
	protected static function format_link( $value, $field ) {
		$link = self::normalize_link( $value );
		$rf   = isset( $field['return_format'] ) ? $field['return_format'] : 'array';
		if ( 'url' === $rf ) {
			return $link['url'];
		}
		$link['rel'] = ( '_blank' === $link['target'] ) ? 'noopener noreferrer' : '';
		return $link;
	}

	/**
	 * Build an anchor tag from a link value.
	 *
	 * @param mixed $link Link array (formatted or raw) or URL string.
	 * @param array $args Optional args: text, target, class, rel, attrs.
	 * @return string
	 */
	public static function link_html( $link, $args = array() ) {
		$link  = self::normalize_link( $link );
		$args  = is_array( $args ) ? $args : array();
		$url   = isset( $args['url'] ) && '' !== $args['url'] ? trim( (string) $args['url'] ) : $link['url'];
		if ( '' === $url ) {
			return '';
		}
		$title = ( isset( $args['text'] ) && '' !== $args['text'] ) ? (string) $args['text'] : $link['title'];
		if ( '' === $title ) {
			$title = $url;
		}
		$target = isset( $args['target'] ) && '' !== $args['target'] ? (string) $args['target'] : $link['target'];
		$rel    = isset( $args['rel'] ) && '' !== $args['rel'] ? (string) $args['rel'] : ( ( '_blank' === $target ) ? 'noopener noreferrer' : '' );
		$html   = '<a href="' . esc_url( $url ) . '"';
		if ( '' !== $target ) {
			$html .= ' target="' . esc_attr( $target ) . '"';
		}
		if ( '' !== $rel ) {
			$html .= ' rel="' . esc_attr( $rel ) . '"';
		}
		if ( ! empty( $args['class'] ) ) {
			$html .= ' class="' . esc_attr( $args['class'] ) . '"';
		}
		if ( ! empty( $args['attrs'] ) && is_array( $args['attrs'] ) ) {
			foreach ( $args['attrs'] as $attr_name => $attr_value ) {
				if ( ! preg_match( '/^[a-zA-Z0-9_\-:]+$/', (string) $attr_name ) ) {
					continue;
				}
				$html .= ' ' . $attr_name . '="' . esc_attr( (string) $attr_value ) . '"';
			}
		}
		$html .= '>';
		if ( ! empty( $args['html'] ) ) {
			$html .= wp_kses_post( $title );
		} else {
			$html .= esc_html( $title );
		}
		$html .= '</a>';
		return apply_filters( 'kitfields/link_html', $html, $link, $args );
	}

	/**
	 * File data array for any attachment (with filesize helpers).
	 *
	 * @param int $id Attachment ID.
	 * @return array|false
	 */
	public static function attachment_array( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			return false;
		}
		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return false;
		}
		$url = wp_get_attachment_url( $id );
		if ( ! $url ) {
			return false;
		}
		$file = get_attached_file( $id );
		$size = ( $file && file_exists( $file ) ) ? (int) filesize( $file ) : 0;
		$mime = (string) $post->post_mime_type;
		$name = wp_basename( $url );
		return array(
			'ID'                 => $id,
			'id'                 => $id,
			'url'                => $url,
			'title'              => get_the_title( $id ),
			'filename'           => $name,
			'name'               => $name,
			'caption'            => (string) $post->post_excerpt,
			'description'        => (string) $post->post_content,
			'alt'                => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'mime_type'          => $mime,
			'filesize'           => $size,
			'filesize_formatted' => size_format( $size, 1 ),
			'icon'               => function_exists( 'wp_mime_type_icon' ) ? (string) wp_mime_type_icon( $mime ) : '',
			'is_image'           => wp_attachment_is_image( $id ),
		);
	}

	/**
	 * Format file field.
	 *
	 * @param mixed $value Raw attachment ID.
	 * @param array $field Field.
	 * @return array|string|int|false
	 */
	protected static function format_file( $value, $field ) {
		$id = self::raw_image_id( $value );
		if ( ! $id ) {
			return false;
		}
		$rf = isset( $field['return_format'] ) ? $field['return_format'] : 'array';
		if ( 'id' === $rf ) {
			$file = self::attachment_array( $id );
			return $file ? $file['ID'] : false;
		}
		if ( 'url' === $rf ) {
			$url = wp_get_attachment_url( $id );
			return $url ? $url : false;
		}
		return self::attachment_array( $id );
	}

	/**
	 * Format subfields of a group/repeater row.
	 *
	 * @param array      $sub_fields Subfields.
	 * @param mixed      $raw        Raw row.
	 * @param array|null $source     Source.
	 * @return array
	 */
	protected static function format_subfields( $sub_fields, $raw, $source = null ) {
		$raw  = is_array( $raw ) ? $raw : array();
		$data = array();
		if ( ! is_array( $sub_fields ) ) {
			return $data;
		}
		foreach ( $sub_fields as $sub ) {
			if ( in_array( $sub['type'], array( 'tab', 'message' ), true ) ) {
				continue;
			}
			$name = $sub['name'];
			if ( 'group' === $sub['type'] ) {
				$data[ $name ] = self::format_group( isset( $raw[ $name ] ) ? $raw[ $name ] : null, $sub, $source );
			} elseif ( 'repeater' === $sub['type'] ) {
				$data[ $name ] = self::format_repeater( isset( $raw[ $name ] ) ? $raw[ $name ] : null, $sub, $source );
			} else {
				$data[ $name ] = self::format_value( isset( $raw[ $name ] ) ? $raw[ $name ] : null, $sub, $source );
			}
		}
		return $data;
	}

	/**
	 * Format group field.
	 *
	 * @param mixed      $value Raw.
	 * @param array      $field Field.
	 * @param array|null $source Source.
	 * @return array
	 */
	protected static function format_group( $value, $field, $source = null ) {
		$subs = isset( $field['sub_fields'] ) ? $field['sub_fields'] : array();
		return self::format_subfields( $subs, is_array( $value ) ? $value : array(), $source );
	}

	/**
	 * Format repeater field.
	 *
	 * @param mixed      $value Raw.
	 * @param array      $field Field.
	 * @param array|null $source Source.
	 * @return array
	 */
	protected static function format_repeater( $value, $field, $source = null ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$rows = array();
		$subs = isset( $field['sub_fields'] ) ? $field['sub_fields'] : array();
		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$rows[] = self::format_subfields( $subs, $row, $source );
		}
		return $rows;
	}

	/* ---------------------------------------------------------------------
	 * Repeater loops
	 * ------------------------------------------------------------------ */

	/**
	 * Start or continue a repeater loop.
	 *
	 * @param string $selector Repeater field/name.
	 * @param mixed  $post_id  Source.
	 * @return bool
	 */
	public static function have_rows( $selector, $post_id = null ) {
		$selector = is_string( $selector ) || is_numeric( $selector ) ? trim( (string) $selector ) : '';
		if ( '' === $selector ) {
			return false;
		}
		$count = count( self::$loops );
		$top   = $count ? self::$loops[ $count - 1 ] : null;

		if ( $top ) {
			$top_field = $top['field'];

			// Continue the current loop.
			if ( $selector === $top_field['key'] || ( ! empty( $top_field['name'] ) && $selector === $top_field['name'] ) ) {
				if ( $top['index'] < count( $top['rows'] ) ) {
					return true;
				}
				array_pop( self::$loops );
				return false;
			}

			// Nested loop inside the current row.
			$sub_fields = ! empty( $top_field['sub_fields'] ) ? $top_field['sub_fields'] : array();
			$sub_chain  = self::resolve_sub_chain( $sub_fields, $selector );
			$sub        = $sub_chain ? $sub_chain[ count( $sub_chain ) - 1 ] : null;
			if ( $sub ) {
				if ( 'repeater' !== $sub['type'] ) {
					return false;
				}
				$row  = $top['current'];
				$name = $sub['name'];
				$rows = ( is_array( $row ) && isset( $row[ $name ] ) && is_array( $row[ $name ] ) ) ? array_values( $row[ $name ] ) : array();
				if ( empty( $rows ) ) {
					return false;
				}
				self::$loops[] = array(
					'field'   => $sub,
					'rows'    => $rows,
					'index'   => 0,
					'current' => null,
					'source'  => $top['source'],
				);
				return true;
			}
		}

		// Root loop.
		$chain = self::resolve_selector( $selector );
		if ( empty( $chain ) ) {
			return false;
		}
		$target = $chain[ count( $chain ) - 1 ];
		if ( 'repeater' !== $target['type'] ) {
			return false;
		}
		$group  = self::group_for_field_key( $target['key'] );
		$source = self::resolve_source( $post_id, $target, $group );
		$rows   = self::get_field( $target['key'], $post_id, true );
		$rows   = is_array( $rows ) ? array_values( $rows ) : array();
		if ( empty( $rows ) ) {
			return false;
		}
		self::$loops[] = array(
			'field'   => $target,
			'rows'    => $rows,
			'index'   => 0,
			'current' => null,
			'source'  => $source,
		);
		return true;
	}

	/**
	 * Set current row and advance pointer.
	 *
	 * @return bool
	 */
	public static function the_row() {
		$i = count( self::$loops ) - 1;
		if ( $i < 0 ) {
			return false;
		}
		if ( self::$loops[ $i ]['index'] >= count( self::$loops[ $i ]['rows'] ) ) {
			return false;
		}
		self::$loops[ $i ]['current'] = self::$loops[ $i ]['rows'][ self::$loops[ $i ]['index'] ];
		self::$loops[ $i ]['index']++;
		return true;
	}

	/**
	 * Current row data.
	 *
	 * @return array|null
	 */
	public static function get_row() {
		$i = count( self::$loops ) - 1;
		return ( $i >= 0 && is_array( self::$loops[ $i ]['current'] ) ) ? self::$loops[ $i ]['current'] : null;
	}

	/**
	 * Get a subfield value from the current row.
	 *
	 * @param string $selector Subfield name/key or dotted path.
	 * @param bool   $format   Unused, values are already formatted.
	 * @return mixed
	 */
	public static function get_sub_field( $selector, $format = true ) {
		$i = count( self::$loops ) - 1;
		if ( $i < 0 || ! is_array( self::$loops[ $i ]['current'] ) ) {
			return null;
		}
		$top   = self::$loops[ $i ];
		$chain = self::resolve_sub_chain( isset( $top['field']['sub_fields'] ) ? $top['field']['sub_fields'] : array(), $selector );
		if ( empty( $chain ) ) {
			return null;
		}
		$cursor = $top['current'];
		foreach ( $chain as $field ) {
			$name = $field['name'];
			if ( is_array( $cursor ) && array_key_exists( $name, $cursor ) ) {
				$cursor = $cursor[ $name ];
			} else {
				return null;
			}
		}
		return $cursor;
	}

	/**
	 * Reset all repeater loops.
	 */
	public static function reset_rows() {
		self::$loops = array();
	}

	/* ---------------------------------------------------------------------
	 * Context matching (location rules)
	 * ------------------------------------------------------------------ */

	/**
	 * Get groups matching a context.
	 *
	 * @param array $context Context.
	 * @return array
	 */
	public static function get_groups_for_context( $context ) {
		$result = array();
		foreach ( KitFields_Data::get_groups( true ) as $group ) {
			if ( self::group_matches( $group, $context ) ) {
				$result[] = $group;
			}
		}
		return $result;
	}

	/**
	 * Does group match context?
	 *
	 * @param array $group   Group.
	 * @param array $context Context.
	 * @return bool
	 */
	public static function group_matches( $group, $context ) {
		if ( empty( $group['active'] ) || empty( $group['location'] ) ) {
			return false;
		}
		$include = false;
		foreach ( $group['location'] as $rules ) {
			if ( self::rules_match( $rules, $context ) ) {
				$include = true;
				break;
			}
		}
		if ( ! $include ) {
			return false;
		}
		if ( ! empty( $group['exclude'] ) ) {
			foreach ( $group['exclude'] as $rules ) {
				if ( self::rules_match( $rules, $context ) ) {
					return false;
				}
			}
		}
		return true;
	}

	/**
	 * All rules in a group must match.
	 *
	 * @param array $rules   Rules.
	 * @param array $context Context.
	 * @return bool
	 */
	protected static function rules_match( $rules, $context ) {
		if ( empty( $rules ) || ! is_array( $rules ) ) {
			return false;
		}
		foreach ( $rules as $rule ) {
			if ( ! self::rule_matches( $rule, $context ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Evaluate a single rule.
	 *
	 * @param array $rule    Rule.
	 * @param array $context Context.
	 * @return bool
	 */
	protected static function rule_matches( $rule, $context ) {
		$param    = $rule['param'];
		$operator = ( '!=' === $rule['operator'] ) ? '!=' : '==';
		$value    = (string) $rule['value'];
		$type     = isset( $context['type'] ) ? $context['type'] : '';
		$exists   = true;
		$match    = false;

		switch ( $param ) {
			case 'post_type':
				if ( 'post' === $type && ! empty( $context['post_type'] ) ) {
					$match = ( (string) $context['post_type'] === $value );
				} else {
					$exists = false;
				}
				break;
			case 'post':
				if ( 'post' === $type && ! empty( $context['post_id'] ) ) {
					$match = ( (string) (int) $context['post_id'] === $value );
				} else {
					$exists = false;
				}
				break;
			case 'page_template':
				if ( 'post' === $type && ! empty( $context['post_id'] ) ) {
					$template = isset( $context['page_template'] ) ? $context['page_template'] : get_page_template_slug( (int) $context['post_id'] );
					if ( '' === $template || false === $template ) {
						$template = 'default';
					}
					$match = ( (string) $template === $value );
				} else {
					$exists = false;
				}
				break;
			case 'post_taxonomy':
				if ( 'post' === $type && ! empty( $context['post_id'] ) ) {
					$bits = explode( ':', $value, 2 );
					if ( 2 === count( $bits ) ) {
						$has   = has_term( (int) $bits[1], $bits[0], (int) $context['post_id'] );
						$match = ( '==' === $operator ) ? (bool) $has : ! $has;
						return $match;
					}
				}
				$exists = false;
				break;
			case 'taxonomy':
				if ( 'term' === $type && ! empty( $context['taxonomy'] ) ) {
					$match = ( (string) $context['taxonomy'] === $value );
				} else {
					$exists = false;
				}
				break;
			case 'options_page':
				if ( 'options' === $type && ! empty( $context['slug'] ) ) {
					$match = ( (string) $context['slug'] === $value );
				} else {
					$exists = false;
				}
				break;
			case 'user_role':
				if ( 'user' === $type && ! empty( $context['roles'] ) && is_array( $context['roles'] ) ) {
					$match = in_array( $value, $context['roles'], true );
				} else {
					$exists = false;
				}
				break;
			case 'user':
				if ( 'user' === $type && ! empty( $context['user_id'] ) ) {
					$match = ( (string) (int) $context['user_id'] === $value );
				} else {
					$exists = false;
				}
				break;
			default:
				$exists = false;
		}

		if ( ! $exists ) {
			return false;
		}
		return ( '==' === $operator ) ? $match : ! $match;
	}

	/* ---------------------------------------------------------------------
	 * Sanitization + saving
	 * ------------------------------------------------------------------ */

	/**
	 * Sanitize posted group data into values keyed by field name.
	 *
	 * @param array $group  Group.
	 * @param array $posted Posted group array (unslashed).
	 * @return array
	 */
	public static function sanitize_posted_group( $group, $posted ) {
		$posted = is_array( $posted ) ? $posted : array();
		$values = array();
		if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
			return $values;
		}
		foreach ( $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message' ), true ) || empty( $field['name'] ) ) {
				continue;
			}
			$raw                 = array_key_exists( $field['key'], $posted ) ? $posted[ $field['key'] ] : null;
			$values[ $field['name'] ] = self::sanitize_value( $field, $raw );
		}
		return $values;
	}

	/**
	 * Sanitize a field value recursively.
	 *
	 * @param array $field Field.
	 * @param mixed $value Raw.
	 * @return mixed
	 */
	public static function sanitize_value( $field, $value ) {
		$type = $field['type'];
		switch ( $type ) {
			case 'text':
				$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
				if ( ! empty( $field['maxlength'] ) ) {
					$value = self::substr( $value, (int) $field['maxlength'] );
				}
				return $value;
			case 'number':
				if ( ! is_scalar( $value ) || '' === trim( (string) $value ) || ! is_numeric( $value ) ) {
					return '';
				}
				$num = 0 + $value;
				if ( isset( $field['min'] ) && '' !== $field['min'] && is_numeric( $field['min'] ) && $num < (float) $field['min'] ) {
					$num = (float) $field['min'];
				}
				if ( isset( $field['max'] ) && '' !== $field['max'] && is_numeric( $field['max'] ) && $num > (float) $field['max'] ) {
					$num = (float) $field['max'];
				}
				if ( floor( $num ) == $num ) { // phpcs:ignore Universal.Operators.StrictComparisons
					return (string) (int) $num;
				}
				return (string) $num;
			case 'date':
				return self::sanitize_date( $value, isset( $field['display_format'] ) ? $field['display_format'] : 'd/m/Y' );
			case 'textarea':
				$value = is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
				if ( ! empty( $field['maxlength'] ) ) {
					$value = self::substr( $value, (int) $field['maxlength'] );
				}
				return $value;
			case 'email':
				$value = is_scalar( $value ) ? trim( (string) $value ) : '';
				return '' === $value ? '' : sanitize_email( $value );
			case 'url':
				$value = is_scalar( $value ) ? trim( (string) $value ) : '';
				return '' === $value ? '' : esc_url_raw( $value );
			case 'color':
				return KitFields_Data::sanitize_color( $value );
			case 'true_false':
				if ( is_bool( $value ) ) {
					return $value ? '1' : '0';
				}
				if ( is_scalar( $value ) ) {
					$value = strtolower( trim( (string) $value ) );
					return in_array( $value, array( '1', 'true', 'yes', 'on' ), true ) ? '1' : '0';
				}
				return '0';
			case 'select':
				$choices = self::field_choices( $field );
				if ( ! empty( $field['multiple'] ) ) {
					return self::sanitize_choice_keys( $value, $choices );
				}
				$key = is_scalar( $value ) ? (string) $value : '';
				return ( '' !== $key && array_key_exists( $key, $choices ) ) ? $key : '';
			case 'radio':
				$choices = self::field_choices( $field );
				$key     = is_scalar( $value ) ? (string) $value : '';
				return ( '' !== $key && array_key_exists( $key, $choices ) ) ? $key : '';
			case 'checkbox':
				return self::sanitize_choice_keys( $value, self::field_choices( $field ) );
			case 'wysiwyg':
				return is_scalar( $value ) ? wp_kses_post( (string) $value ) : '';
			case 'link':
				$link = self::normalize_link( $value );
				return array(
					'url'    => '' === $link['url'] ? '' : esc_url_raw( $link['url'] ),
					'title'  => sanitize_text_field( $link['title'] ),
					'target' => $link['target'],
				);
			case 'file':
				return self::sanitize_file( $value, $field );
			case 'image':
				return self::sanitize_image( $value, $field );
			case 'gallery':
				$ids = array();
				if ( is_array( $value ) ) {
					$ids = $value;
				} elseif ( is_string( $value ) && '' !== $value ) {
					$ids = explode( ',', $value );
				}
				$clean = array();
				foreach ( $ids as $raw_id ) {
					$id = self::sanitize_image( $raw_id, $field );
					if ( $id && ! in_array( $id, $clean, true ) ) {
						$clean[] = $id;
					}
				}
				if ( ! empty( $field['max_images'] ) ) {
					$clean = array_slice( $clean, 0, (int) $field['max_images'] );
				}
				return $clean;
			case 'group':
				return self::sanitize_subfields( isset( $field['sub_fields'] ) ? $field['sub_fields'] : array(), is_array( $value ) ? $value : array() );
			case 'repeater':
				$subs = isset( $field['sub_fields'] ) ? $field['sub_fields'] : array();
				$rows = array();
				if ( is_array( $value ) ) {
					foreach ( $value as $raw_row ) {
						if ( ! is_array( $raw_row ) ) {
							continue;
						}
						$row = self::sanitize_subfields( $subs, $raw_row );
						if ( self::is_empty_value( $row ) ) {
							continue;
						}
						$rows[] = $row;
					}
				}
				if ( ! empty( $field['max'] ) ) {
					$rows = array_slice( $rows, 0, (int) $field['max'] );
				}
				return $rows;
		}
		return null;
	}

	/**
	 * Sanitize a group of subfields.
	 *
	 * @param array $sub_fields Subfields.
	 * @param array $raw        Raw row.
	 * @return array
	 */
	protected static function sanitize_subfields( $sub_fields, $raw ) {
		$clean = array();
		if ( ! is_array( $sub_fields ) ) {
			return $clean;
		}
		foreach ( $sub_fields as $sub ) {
			if ( in_array( $sub['type'], array( 'tab', 'message' ), true ) || empty( $sub['name'] ) ) {
				continue;
			}
			$sub_raw              = array_key_exists( $sub['key'], $raw ) ? $raw[ $sub['key'] ] : null;
			$clean[ $sub['name'] ] = self::sanitize_value( $sub, $sub_raw );
		}
		return $clean;
	}

	/**
	 * Is sanitized value empty?
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	protected static function is_empty_value( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				if ( ! self::is_empty_value( $item ) ) {
					return false;
				}
			}
			return true;
		}
		return ( null === $value || false === $value || '' === $value || 0 === $value );
	}

	/**
	 * Multibyte-safe substring.
	 *
	 * @param string $value  Value.
	 * @param int    $length Length.
	 * @return string
	 */
	protected static function substr( $value, $length ) {
		if ( $length <= 0 ) {
			return $value;
		}
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, $length, 'UTF-8' );
		}
		return substr( $value, 0, $length );
	}

	/**
	 * Sanitize date to Ymd.
	 *
	 * @param mixed  $value  Raw.
	 * @param string $format Display format.
	 * @return string
	 */
	public static function sanitize_date( $value, $format = 'd/m/Y' ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( preg_match( '/^\d{8}$/', $value ) ) {
			$y = (int) substr( $value, 0, 4 );
			$m = (int) substr( $value, 4, 2 );
			$d = (int) substr( $value, 6, 2 );
			return checkdate( $m, $d, $y ) ? sprintf( '%04d%02d%02d', $y, $m, $d ) : '';
		}
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return $m[1] . $m[2] . $m[3];
		}
		$format = KitFields_Data::sanitize_date_format( $format, 'd/m/Y' );
		$dt = DateTime::createFromFormat( '!' . $format, $value, wp_timezone() );
		if ( $dt ) {
			$errors = DateTime::getLastErrors();
			$valid  = ( empty( $errors ) || ( 0 === (int) $errors['warning_count'] && 0 === (int) $errors['error_count'] ) );
			if ( $valid ) {
				return $dt->format( 'Ymd' );
			}
			return '';
		}
		$ts = strtotime( $value );
		if ( $ts ) {
			return wp_date( 'Ymd', $ts, wp_timezone() );
		}
		return '';
	}

	/**
	 * Sanitize multiple choice keys against a choices map.
	 *
	 * @param mixed $value   Raw array or comma separated string.
	 * @param array $choices value => label.
	 * @return array
	 */
	protected static function sanitize_choice_keys( $value, $choices ) {
		if ( is_string( $value ) || is_numeric( $value ) ) {
			$value = '' === trim( (string) $value ) ? array() : explode( ',', (string) $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$clean = array();
		foreach ( $value as $key ) {
			if ( ! is_scalar( $key ) ) {
				continue;
			}
			$key = (string) $key;
			if ( '' === $key || ! array_key_exists( $key, $choices ) ) {
				continue;
			}
			if ( ! in_array( $key, $clean, true ) ) {
				$clean[] = $key;
			}
		}
		return $clean;
	}

	/**
	 * Does a MIME type match a comma separated rule list? Supports "image/*" wildcards.
	 *
	 * @param string $mime  MIME type.
	 * @param string $rules Rules.
	 * @return bool
	 */
	public static function mime_allowed( $mime, $rules ) {
		$rules = array_filter( array_map( 'trim', explode( ',', strtolower( (string) $rules ) ) ) );
		if ( empty( $rules ) ) {
			return true;
		}
		$mime = strtolower( trim( (string) $mime ) );
		if ( '' === $mime ) {
			return false;
		}
		foreach ( $rules as $rule ) {
			if ( $rule === $mime ) {
				return true;
			}
			if ( '/*' === substr( $rule, -2 ) && 0 === strpos( $mime, substr( $rule, 0, -1 ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Validate and sanitize a file attachment ID against field constraints.
	 *
	 * @param mixed $value Raw.
	 * @param array $field Field.
	 * @return int
	 */
	public static function sanitize_file( $value, $field ) {
		$id = self::raw_image_id( $value );
		if ( ! $id ) {
			return 0;
		}
		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return 0;
		}
		if ( ! empty( $field['mime_types'] ) && ! self::mime_allowed( $post->post_mime_type, $field['mime_types'] ) ) {
			return 0;
		}
		return $id;
	}

	/**
	 * Validate and sanitize an image ID against field constraints.
	 *
	 * @param mixed $value Raw.
	 * @param array $field Field.
	 * @return int
	 */
	public static function sanitize_image( $value, $field ) {
		$id = self::raw_image_id( $value );
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			return 0;
		}
		$post = get_post( $id );
		if ( ! $post ) {
			return 0;
		}
		// MIME check.
		if ( ! empty( $field['mime_types'] ) && ! self::mime_allowed( $post->post_mime_type, $field['mime_types'] ) ) {
			return 0;
		}
		// Dimension checks.
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( is_array( $src ) ) {
			$w = (int) $src[1];
			$h = (int) $src[2];
			if ( ! empty( $field['min_width'] ) && $w < (int) $field['min_width'] ) {
				return 0;
			}
			if ( ! empty( $field['max_width'] ) && $w > (int) $field['max_width'] ) {
				return 0;
			}
			if ( ! empty( $field['min_height'] ) && $h < (int) $field['min_height'] ) {
				return 0;
			}
			if ( ! empty( $field['max_height'] ) && $h > (int) $field['max_height'] ) {
				return 0;
			}
		}
		// File size checks (KB).
		if ( ! empty( $field['min_size'] ) || ! empty( $field['max_size'] ) ) {
			$file = get_attached_file( $id );
			if ( $file && file_exists( $file ) ) {
				$kb = filesize( $file ) / 1024;
				if ( ! empty( $field['min_size'] ) && $kb < (float) $field['min_size'] ) {
					return 0;
				}
				if ( ! empty( $field['max_size'] ) && $kb > (float) $field['max_size'] ) {
					return 0;
				}
			}
		}
		return $id;
	}

	/**
	 * Save sanitized values for a group into a source.
	 *
	 * @param array $group  Group.
	 * @param array $posted Posted group array (unslashed).
	 * @param array $source Source from resolve_source().
	 */
	public static function save_posted_group( $group, $posted, $source ) {
		$values = self::sanitize_posted_group( $group, $posted );
		foreach ( $values as $name => $value ) {
			switch ( $source['type'] ) {
				case 'post':
					if ( $source['id'] > 0 ) {
						update_post_meta( $source['id'], $name, $value );
					}
					break;
				case 'term':
					if ( $source['id'] > 0 ) {
						update_term_meta( $source['id'], $name, $value );
					}
					break;
				case 'user':
					if ( $source['id'] > 0 ) {
						update_user_meta( $source['id'], $name, $value );
					}
					break;
				case 'option':
					if ( '' !== $source['slug'] ) {
						update_option( KitFields_Data::option_key( $source['slug'], $name ), $value, false );
					}
					break;
			}
			$field = self::find_in_fields( isset( $group['fields'] ) ? $group['fields'] : array(), $name );
			if ( $field ) {
				do_action( 'kitfields/save_value', $field, $value, $source, $group );
				do_action( 'kitfields/save_value/name=' . $name, $value, $field, $source, $group );
			}
		}
		do_action( 'kitfields/save_group', $group, $values, $source );
	}

	/**
	 * Get all top-level values for a source, limited to the field groups
	 * that match the source context (post type, taxonomy, role, options page).
	 *
	 * @param mixed      $post_id Source.
	 * @param array|null $types   Limit to field types.
	 * @param bool       $format  Format values.
	 * @return array name => value
	 */
	public static function get_fields_for_source( $post_id = null, $types = null, $format = true ) {
		$probe   = self::resolve_source( $post_id, null, null );
		$allowed = null;
		if ( 'post' === $probe['type'] && $probe['id'] > 0 ) {
			$post_type = get_post_type( $probe['id'] );
			if ( $post_type ) {
				$allowed = self::context_field_names(
					array(
						'type'      => 'post',
						'post_id'   => $probe['id'],
						'post_type' => $post_type,
					)
				);
			}
		} elseif ( 'term' === $probe['type'] && $probe['id'] > 0 ) {
			$term = get_term( $probe['id'] );
			$tax  = ( $term && ! is_wp_error( $term ) ) ? $term->taxonomy : $probe['slug'];
			if ( $tax ) {
				$allowed = self::context_field_names(
					array(
						'type'     => 'term',
						'taxonomy' => $tax,
						'term_id'  => $probe['id'],
					)
				);
			}
		} elseif ( 'user' === $probe['type'] && $probe['id'] > 0 ) {
			$user  = get_userdata( $probe['id'] );
			$roles = $user ? (array) $user->roles : array();
			$allowed = self::context_field_names(
				array(
					'type'    => 'user',
					'user_id' => $probe['id'],
					'roles'   => $roles,
				)
			);
		} elseif ( 'option' === $probe['type'] && '' !== $probe['slug'] ) {
			$allowed = self::context_field_names(
				array(
					'type' => 'options',
					'slug' => $probe['slug'],
				)
			);
		}

		$result = array();
		foreach ( KitFields_Fields::get_top_fields( is_array( $types ) ? $types : null ) as $entry ) {
			$field = $entry['field'];
			$group = $entry['group'];
			if ( empty( $field['name'] ) ) {
				continue;
			}
			if ( null !== $allowed && ! isset( $allowed[ $field['name'] ] ) ) {
				continue;
			}
			$source = self::resolve_source( $post_id, $field, $group );
			if ( 'option' === $source['type'] && 'option' === $probe['type'] && '' !== $probe['slug'] ) {
				$source['slug'] = $probe['slug'];
			}
			$raw = self::read_raw( $source, $field['name'] );
			$result[ $field['name'] ] = $format ? self::format_value( $raw, $field, $source ) : $raw;
		}
		return $result;
	}

	/**
	 * Names of top-level fields belonging to groups matching a context.
	 *
	 * @param array $context Context.
	 * @return array name => true
	 */
	protected static function context_field_names( $context ) {
		$names = array();
		foreach ( self::get_groups_for_context( $context ) as $group ) {
			if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				if ( in_array( $field['type'], array( 'tab', 'message' ), true ) || empty( $field['name'] ) ) {
					continue;
				}
				$names[ $field['name'] ] = true;
			}
		}
		return $names;
	}

	/**
	 * Get formatted values of all fields that belong to a context (post, term, user, options page).
	 *
	 * @param array $context Context ({type, post_type, post_id, taxonomy, slug, user_id, roles}).
	 * @param bool  $format  Format values.
	 * @return array name => value
	 */
	public static function get_context_values( $context, $format = true ) {
		$type   = isset( $context['type'] ) ? $context['type'] : '';
		$result = array();
		$post_id = null;
		if ( 'post' === $type && ! empty( $context['post_id'] ) ) {
			$post_id = (int) $context['post_id'];
		} elseif ( 'term' === $type && ! empty( $context['term_id'] ) ) {
			$post_id = 'term_' . (int) $context['term_id'];
		} elseif ( 'user' === $type && ! empty( $context['user_id'] ) ) {
			$post_id = 'user_' . (int) $context['user_id'];
		} elseif ( 'options' === $type && ! empty( $context['slug'] ) ) {
			$post_id = 'options:' . $context['slug'];
		}
		foreach ( self::get_groups_for_context( $context ) as $group ) {
			if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				if ( in_array( $field['type'], array( 'tab', 'message' ), true ) || empty( $field['name'] ) ) {
					continue;
				}
				if ( array_key_exists( $field['name'], $result ) ) {
					continue;
				}
				$source = self::resolve_source( $post_id, $field, $group );
				if ( 'options' === $type && '' !== $source['slug'] && $source['slug'] !== $context['slug'] ) {
					$source['slug'] = (string) $context['slug'];
				}
				$raw = self::read_raw( $source, $field['name'] );
				$result[ $field['name'] ] = $format ? self::format_value( $raw, $field, $source ) : $raw;
			}
		}
		return $result;
	}

	/**
	 * Get raw stored values for a group from a source.
	 *
	 * @param array $group  Group.
	 * @param array $source Source.
	 * @return array Values keyed by field key (for renderer).
	 */
	public static function get_raw_group_values( $group, $source ) {
		$values = array();
		if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
			return $values;
		}
		foreach ( $group['fields'] as $field ) {
			if ( in_array( $field['type'], array( 'tab', 'message' ), true ) || empty( $field['name'] ) ) {
				continue;
			}
			$values[ $field['key'] ] = self::read_raw( $source, $field['name'] );
		}
		return $values;
	}
}
