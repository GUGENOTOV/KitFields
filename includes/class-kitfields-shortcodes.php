<?php
/**
 * Shortcodes for classic themes and page builders.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_Shortcodes {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register' ), 15 );
	}

	/**
	 * Register shortcodes.
	 */
	public function register() {
		add_shortcode( 'kit_field', array( $this, 'shortcode_field' ) );
		add_shortcode( 'kit_repeater', array( $this, 'shortcode_repeater' ) );
	}

	/**
	 * Resolve a post/source shortcode attribute.
	 *
	 * @param array $atts Attributes.
	 * @return mixed
	 */
	protected function get_source( $atts ) {
		if ( isset( $atts['source'] ) && '' !== trim( (string) $atts['source'] ) ) {
			return trim( (string) $atts['source'] );
		}
		if ( isset( $atts['post_id'] ) && '' !== trim( (string) $atts['post_id'] ) ) {
			return trim( (string) $atts['post_id'] );
		}
		return null;
	}

	/**
	 * [kit_field key="hero_title" post_id="" format="text|raw|url|link|mailto|file|image|gallery|color|list"]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_field( $atts ) {
		$atts = shortcode_atts(
			array(
				'key'       => '',
				'field'     => '',
				'name'      => '',
				'post_id'   => '',
				'source'    => '',
				'format'    => 'text',
				'size'      => 'full',
				'columns'   => 3,
				'class'     => '',
				'alt'       => '',
				'fallback'  => '',
				'text'      => '',
				'target'    => '',
				'separator' => ', ',
			),
			$atts,
			'kit_field'
		);
		$key = '' !== $atts['key'] ? $atts['key'] : ( '' !== $atts['field'] ? $atts['field'] : $atts['name'] );
		$key = trim( (string) $key );
		if ( '' === $key ) {
			return '';
		}
		$field = KitFields_Fields::find_field( $key );
		$fallback = '' !== (string) $atts['fallback'] ? esc_html( $atts['fallback'] ) : '';
		if ( ! $field ) {
			return $fallback;
		}
		$source = $this->get_source( $atts );
		$format = strtolower( trim( (string) $atts['format'] ) );
		$class  = sanitize_html_class( $atts['class'] );
		$size   = preg_replace( '/[^a-z0-9_\-]/', '', (string) $atts['size'] );
		$size   = $size ? $size : 'full';
		$type   = $field['type'];
		$text   = trim( (string) $atts['text'] );
		$target = trim( (string) $atts['target'] );

		if ( 'raw' === $format ) {
			$raw = KitFields_Fields::get_field( $key, $source, false );
			return is_scalar( $raw ) ? esc_html( (string) $raw ) : '';
		}

		$value = KitFields_Fields::get_field( $key, $source, true );

		// Anchor formats.
		if ( 'link' === $format ) {
			if ( 'link' === $type ) {
				$html = KitFields_Fields::link_html(
					$value,
					array(
						'class'  => $class,
						'text'   => $text,
						'target' => $target,
					)
				);
				return '' !== $html ? $html : $fallback;
			}
			if ( 'email' === $type ) {
				return is_string( $value ) && '' !== $value ? $this->mailto_html( $value, $class, $text ) : $fallback;
			}
			if ( 'file' === $type ) {
				$html = $this->file_value_html( $value, $class, $text, $target );
				return '' !== $html ? $html : $fallback;
			}
			if ( is_string( $value ) && '' !== $value ) {
				return $this->anchor_html( $value, $class, '' !== $text ? $text : $value, $target );
			}
			return $fallback;
		}

		if ( 'mailto' === $format ) {
			return is_string( $value ) && '' !== $value ? $this->mailto_html( $value, $class, $text ) : $fallback;
		}

		if ( 'file' === $format || ( 'text' === $format && 'file' === $type ) ) {
			$html = $this->file_value_html( $value, $class, $text, $target );
			return '' !== $html ? $html : $fallback;
		}

		if ( 'url' === $format ) {
			if ( is_array( $value ) && isset( $value['url'] ) ) {
				$value = $value['url'];
			}
			if ( 'file' === $type && is_numeric( $value ) ) {
				$value = wp_get_attachment_url( (int) $value );
			}
			return is_scalar( $value ) ? esc_url( (string) $value ) : '';
		}

		if ( 'color' === $format ) {
			$hex = KitFields_Data::sanitize_color( is_scalar( $value ) ? $value : '' );
			return '' !== $hex ? esc_html( $hex ) : $fallback;
		}

		if ( 'image' === $format || ( 'text' === $format && 'image' === $type ) ) {
			$id = KitFields_Fields::raw_image_id( KitFields_Fields::get_field( $key, $source, false ) );
			if ( ! $id || ! wp_attachment_is_image( $id ) ) {
				return $fallback;
			}
			return $this->image_html( $id, $size, $class, $atts['alt'] );
		}

		if ( 'gallery' === $format || ( 'text' === $format && 'gallery' === $type ) ) {
			$raw = KitFields_Fields::get_field( $key, $source, false );
			$ids = is_array( $raw ) ? $raw : ( is_string( $raw ) && '' !== $raw ? explode( ',', $raw ) : array() );
			$ids = array_values( array_filter( array_map( 'absint', $ids ) ) );
			if ( empty( $ids ) ) {
				return $fallback;
			}
			return $this->gallery_html( $ids, $size, max( 1, min( 8, absint( $atts['columns'] ) ) ), $class );
		}

		if ( 'repeater' === $type || 'group' === $type ) {
			return '';
		}

		// Link field as text/HTML anchor.
		if ( 'link' === $type ) {
			$html = KitFields_Fields::link_html(
				$value,
				array(
					'class'  => $class,
					'text'   => $text,
					'target' => $target,
				)
			);
			return '' !== $html ? $html : $fallback;
		}

		// True / false as on/off text.
		if ( 'true_false' === $type ) {
			$text = KitFields_Fields::format_true_false_text( KitFields_Fields::get_field( $key, $source, false ), $field );
			return '' !== $text ? esc_html( $text ) : $fallback;
		}

		// Choices: human-readable labels (list or separated).
		if ( in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ) {
			$labels = $this->choice_labels( $field, KitFields_Fields::get_field( $key, $source, false ) );
			if ( empty( $labels ) ) {
				return $fallback;
			}
			if ( 'list' === $format ) {
				$html = '<ul class="kit-choice-list' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">';
				foreach ( $labels as $label ) {
					$html .= '<li>' . esc_html( $label ) . '</li>';
				}
				return $html . '</ul>';
			}
			return esc_html( implode( (string) $atts['separator'], $labels ) );
		}

		if ( 'list' === $format ) {
			return '';
		}

		if ( null === $value || '' === $value || false === $value ) {
			return $fallback;
		}
		if ( is_array( $value ) ) {
			return '';
		}
		$value = (string) $value;
		if ( in_array( $type, array( 'textarea', 'wysiwyg' ), true ) ) {
			return '' !== trim( $value ) ? wp_kses_post( $value ) : $fallback;
		}
		if ( '' === $value ) {
			return $fallback;
		}
		return esc_html( $value );
	}

	/**
	 * Anchor HTML.
	 *
	 * @param string $url    URL.
	 * @param string $class  CSS class.
	 * @param string $text   Link text.
	 * @param string $target Target.
	 * @return string
	 */
	protected function anchor_html( $url, $class, $text, $target = '' ) {
		if ( '' === trim( (string) $url ) ) {
			return '';
		}
		$target = ( '_blank' === $target ) ? '_blank' : '';
		$html   = '<a href="' . esc_url( $url ) . '"';
		if ( '' !== $target ) {
			$html .= ' target="_blank" rel="noopener noreferrer"';
		}
		if ( '' !== $class ) {
			$html .= ' class="' . esc_attr( $class ) . '"';
		}
		return $html . '>' . esc_html( '' !== $text ? $text : $url ) . '</a>';
	}

	/**
	 * Mailto anchor HTML.
	 *
	 * @param string $email Email.
	 * @param string $class CSS class.
	 * @param string $text  Text.
	 * @return string
	 */
	protected function mailto_html( $email, $class, $text = '' ) {
		$email = sanitize_email( (string) $email );
		if ( '' === $email ) {
			return '';
		}
		$html = '<a href="' . esc_url( 'mailto:' . $email ) . '"';
		if ( '' !== $class ) {
			$html .= ' class="' . esc_attr( $class ) . '"';
		}
		return $html . '>' . esc_html( '' !== $text ? $text : $email ) . '</a>';
	}

	/**
	 * File link HTML from a formatted/raw file value.
	 *
	 * @param mixed  $value  Value (ID, URL, attachment array).
	 * @param string $class  CSS class.
	 * @param string $text   Link text override.
	 * @param string $target Target.
	 * @return string
	 */
	protected function file_value_html( $value, $class, $text = '', $target = '' ) {
		$id  = 0;
		$url = '';
		if ( is_array( $value ) ) {
			if ( isset( $value['ID'] ) ) {
				$id = (int) $value['ID'];
			} elseif ( isset( $value['id'] ) ) {
				$id = (int) $value['id'];
			} elseif ( isset( $value['url'] ) && is_string( $value['url'] ) ) {
				$url = $value['url'];
			}
		} elseif ( is_numeric( $value ) ) {
			$id = (int) $value;
		} elseif ( is_string( $value ) && '' !== $value ) {
			$url = $value;
			$id  = attachment_url_to_postid( $value );
		}
		if ( $id ) {
			$file = KitFields_Fields::attachment_array( $id );
			if ( $file ) {
				$label = '' !== $text ? $text : $file['filename'];
				return $this->anchor_html( $file['url'], trim( 'kit-file-link ' . $class ), $label, $target );
			}
		}
		if ( '' !== $url ) {
			$label = '' !== $text ? $text : wp_basename( $url );
			return $this->anchor_html( $url, trim( 'kit-file-link ' . $class ), $label, $target );
		}
		return '';
	}

	/**
	 * Labels for selected choice keys.
	 *
	 * @param array $field Field.
	 * @param mixed $raw   Raw key(s).
	 * @return array
	 */
	protected function choice_labels( $field, $raw ) {
		$choices = KitFields_Fields::field_choices( $field );
		$keys    = array();
		if ( is_array( $raw ) ) {
			foreach ( $raw as $item ) {
				if ( is_scalar( $item ) && '' !== (string) $item ) {
					$keys[] = (string) $item;
				}
			}
		} elseif ( is_scalar( $raw ) && '' !== (string) $raw ) {
			$keys[] = (string) $raw;
		}
		$labels = array();
		foreach ( $keys as $key ) {
			$labels[] = isset( $choices[ $key ] ) ? (string) $choices[ $key ] : $key;
		}
		return $labels;
	}

	/**
	 * [kit_repeater key="items" columns="3" fields="title,image" show_labels="yes"]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_repeater( $atts ) {
		$atts = shortcode_atts(
			array(
				'key'         => '',
				'field'       => '',
				'name'        => '',
				'post_id'     => '',
				'source'      => '',
				'columns'     => 1,
				'fields'      => '',
				'show_labels' => 'yes',
				'size'        => 'full',
				'class'       => '',
			),
			$atts,
			'kit_repeater'
		);
		$key   = '' !== $atts['key'] ? $atts['key'] : ( '' !== $atts['field'] ? $atts['field'] : $atts['name'] );
		$key   = trim( (string) $key );
		$field = $key ? KitFields_Fields::find_field( $key ) : null;
		if ( ! $field || 'repeater' !== $field['type'] ) {
			return '';
		}
		$rows = KitFields_Fields::get_field( $key, $this->get_source( $atts ), true );
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return '';
		}
		$subs = array();
		if ( ! empty( $field['sub_fields'] ) ) {
			foreach ( $field['sub_fields'] as $sub ) {
				if ( ! in_array( $sub['type'], array( 'tab', 'message', 'group', 'repeater' ), true ) ) {
					$subs[] = $sub;
				}
			}
		}
		if ( ! empty( $atts['fields'] ) ) {
			$wanted = array_filter( array_map( 'trim', explode( ',', $atts['fields'] ) ) );
			$subs   = array_values(
				array_filter(
					$subs,
					function ( $sub ) use ( $wanted ) {
						return in_array( $sub['name'], $wanted, true ) || in_array( $sub['key'], $wanted, true );
					}
				)
			);
		}
		if ( empty( $subs ) ) {
			return '';
		}
		$cols   = max( 1, min( 8, absint( $atts['columns'] ) ) );
		$labels = in_array( strtolower( (string) $atts['show_labels'] ), array( 'yes', '1', 'true' ), true );
		$size   = preg_replace( '/[^a-z0-9_\-]/', '', (string) $atts['size'] );
		$size   = $size ? $size : 'full';
		$class  = sanitize_html_class( $atts['class'] );

		$html = '<div class="kit-repeater-items kit-shortcode-repeater ' . esc_attr( $class ) . '" style="--kit-cols:' . esc_attr( $cols ) . '">';
		foreach ( $rows as $row ) {
			$html .= '<div class="kit-repeater-item">';
			foreach ( $subs as $sub ) {
				$name  = $sub['name'];
				$value = isset( $row[ $name ] ) ? $row[ $name ] : '';
				$html .= $this->render_shortcode_subfield( $sub, $value, $labels, $size );
			}
			$html .= '</div>';
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Render one subfield for the repeater shortcode.
	 *
	 * @param array  $sub    Subfield.
	 * @param mixed  $value  Formatted value.
	 * @param bool   $labels Show labels.
	 * @param string $size   Image size.
	 * @return string
	 */
	protected function render_shortcode_subfield( $sub, $value, $labels, $size ) {
		$type = $sub['type'];
		if ( 'image' === $type ) {
			$id = KitFields_Fields::raw_image_id( $value );
			if ( ! $id ) {
				return '';
			}
			$inner = $this->image_html( $id, $size );
		} elseif ( 'gallery' === $type ) {
			$ids = array();
			foreach ( (array) $value as $item ) {
				if ( is_array( $item ) && isset( $item['ID'] ) ) {
					$ids[] = (int) $item['ID'];
				} elseif ( is_numeric( $item ) ) {
					$ids[] = (int) $item;
				} elseif ( is_string( $item ) ) {
					$id = attachment_url_to_postid( $item );
					if ( $id ) {
						$ids[] = $id;
					}
				}
			}
			if ( empty( $ids ) ) {
				return '';
			}
			$inner = $this->gallery_html( $ids, $size, 3 );
		} else {
			$inner = $this->render_subfield_scalar( $sub, $value );
			if ( '' === $inner ) {
				return '';
			}
		}
		$html = '<div class="kit-subfield kit-subfield--' . esc_attr( $type ) . '">';
		if ( $labels ) {
			$html .= '<span class="kit-subfield__label">' . esc_html( $sub['label'] ) . '</span>';
		}
		$html .= '<div class="kit-subfield__value">' . $inner . '</div></div>';
		return $html;
	}

	/**
	 * Render a scalar/formatted subfield value for the repeater shortcode.
	 *
	 * @param array $sub   Subfield definition.
	 * @param mixed $value Formatted value.
	 * @return string
	 */
	protected function render_subfield_scalar( $sub, $value ) {
		$type = $sub['type'];
		if ( 'wysiwyg' === $type || 'textarea' === $type ) {
			return is_scalar( $value ) ? wp_kses_post( (string) $value ) : '';
		}
		if ( 'true_false' === $type ) {
			return esc_html( KitFields_Fields::format_true_false_text( $value, $sub ) );
		}
		if ( 'select' === $type || 'radio' === $type || 'checkbox' === $type ) {
			$choices = KitFields_Fields::field_choices( $sub );
			$labels  = array();
			foreach ( (array) $value as $item ) {
				if ( is_array( $item ) ) {
					if ( isset( $item['label'] ) && '' !== (string) $item['label'] ) {
						$labels[] = (string) $item['label'];
					} elseif ( isset( $item['value'] ) && is_scalar( $item['value'] ) ) {
						$k        = (string) $item['value'];
						$labels[] = isset( $choices[ $k ] ) ? (string) $choices[ $k ] : $k;
					}
				} elseif ( is_scalar( $item ) && '' !== (string) $item ) {
					$k        = (string) $item;
					$labels[] = isset( $choices[ $k ] ) ? (string) $choices[ $k ] : $k;
				}
			}
			if ( empty( $labels ) ) {
				return '';
			}
			return esc_html( implode( ', ', $labels ) );
		}
		if ( 'link' === $type ) {
			return KitFields_Fields::link_html( $value, array( 'class' => 'kit-link' ) );
		}
		if ( 'file' === $type ) {
			return $this->file_value_html( $value, '', '', '' );
		}
		if ( 'email' === $type ) {
			return is_string( $value ) && '' !== $value ? $this->mailto_html( $value, '' ) : '';
		}
		if ( 'url' === $type ) {
			return is_string( $value ) && '' !== $value ? $this->anchor_html( $value, '', '' ) : '';
		}
		if ( 'color' === $type ) {
			$hex = KitFields_Data::sanitize_color( is_scalar( $value ) ? $value : '' );
			if ( '' === $hex ) {
				return '';
			}
			return '<span class="kit-color-value"><span class="kit-color-swatch" style="background-color:' . esc_attr( $hex ) . '"></span> ' . esc_html( $hex ) . '</span>';
		}
		if ( null === $value || '' === $value || false === $value || is_array( $value ) ) {
			return '';
		}
		return esc_html( (string) $value );
	}

	/**
	 * Image HTML by attachment ID.
	 *
	 * @param int    $id    Attachment ID.
	 * @param string $size  Size.
	 * @param string $class Extra class.
	 * @param string $alt   Alt override.
	 * @return string
	 */
	public function image_html( $id, $size = 'full', $class = '', $alt = '' ) {
		$id = absint( $id );
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			return '';
		}
		$attr = array(
			'class'   => trim( 'kit-image ' . $class ),
			'loading' => 'lazy',
		);
		if ( '' !== $alt ) {
			$attr['alt'] = $alt;
		}
		$html = wp_get_attachment_image( $id, $size, false, $attr );
		if ( ! $html ) {
			$src  = wp_get_attachment_url( $id );
			$html = $src ? '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" class="' . esc_attr( $attr['class'] ) . '" loading="lazy" />' : '';
		}
		return $html;
	}

	/**
	 * Gallery HTML.
	 *
	 * @param array  $ids     Attachment IDs.
	 * @param string $size    Image size.
	 * @param int    $columns Columns.
	 * @param string $class   Extra class.
	 * @return string
	 */
	public function gallery_html( $ids, $size = 'full', $columns = 3, $class = '' ) {
		$html = '<div class="kit-gallery kit-gallery--cols-' . esc_attr( (int) $columns ) . ' ' . esc_attr( $class ) . '" style="--kit-cols:' . esc_attr( (int) $columns ) . '">';
		foreach ( $ids as $id ) {
			$img = $this->image_html( $id, $size );
			if ( $img ) {
				$html .= '<figure class="kit-gallery__item">' . $img . '</figure>';
			}
		}
		$html .= '</div>';
		return $html;
	}
}
