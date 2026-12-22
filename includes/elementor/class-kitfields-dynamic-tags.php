<?php
/**
 * Elementor Pro dynamic tags for KitFields.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {

	/**
	 * Text/number/date/textarea/choices/wysiwyg dynamic tag.
	 */
	class KitFields_Dynamic_Tag_Text extends \Elementor\Core\DynamicTags\Tag {

		/**
		 * Name.
		 *
		 * @return string
		 */
		public function get_name() {
			return 'kitfields-text';
		}

		/**
		 * Title.
		 *
		 * @return string
		 */
		public function get_title() {
			return __( 'KitFields: Text / Number / Date / Select', 'kitfields' );
		}

		/**
		 * Group.
		 *
		 * @return string
		 */
		public function get_group() {
			return 'kitfields';
		}

		/**
		 * Categories.
		 *
		 * @return array
		 */
		public function get_categories() {
			return array( \Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY );
		}

		/**
		 * Controls: only the field selector. "Before", "After" and "Fallback"
		 * controls are registered by Elementor's Tag::register_advanced_section()
		 * and applied once in Tag::get_content(), so they must not be duplicated here.
		 */
		protected function register_controls() {
			$options = KitFields_Elementor::dynamic_field_options( array( 'text', 'number', 'date', 'textarea', 'email', 'url', 'color', 'true_false', 'select', 'radio', 'checkbox', 'wysiwyg' ) );
			if ( empty( $options ) ) {
				$options = array( '' => __( '— No matching fields —', 'kitfields' ) );
			}
			$this->add_control(
				'field_key',
				array(
					'label'       => __( 'Field', 'kitfields' ),
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => $options,
					'label_block' => true,
				)
			);
		}

		/**
		 * Render tag: outputs only the field value. Elementor's Tag::get_content()
		 * wraps it with the built-in "before" / "after" / "fallback" settings.
		 */
		public function render() {
			$key = $this->get_settings( 'field_key' );
			if ( ! $key ) {
				return;
			}
			$source = KitFields_Elementor::field_source( $key );
			$field  = KitFields_Fields::find_field( $key );
			$raw    = kit_get_field( $key, $source, false );

			if ( $field && 'true_false' === $field['type'] ) {
				$text = KitFields_Fields::format_true_false_text( $raw, $field );
				if ( '' !== $text ) {
					echo esc_html( $text );
				}
				return;
			}

			if ( $field && in_array( $field['type'], array( 'select', 'radio', 'checkbox' ), true ) ) {
				$choices = KitFields_Fields::field_choices( $field );
				$keys    = is_array( $raw ) ? $raw : ( is_scalar( $raw ) && '' !== (string) $raw ? array( (string) $raw ) : array() );
				$labels  = array();
				foreach ( $keys as $k ) {
					if ( ! is_scalar( $k ) ) {
						continue;
					}
					$k = (string) $k;
					if ( '' === $k ) {
						continue;
					}
					$labels[] = isset( $choices[ $k ] ) ? (string) $choices[ $k ] : $k;
				}
				if ( ! empty( $labels ) ) {
					echo esc_html( implode( ', ', $labels ) );
				}
				return;
			}

			$value = kit_get_field( $key, $source, true );
			if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
				return;
			}
			$value = (string) $value;
			if ( $field && in_array( $field['type'], array( 'textarea', 'wysiwyg' ), true ) ) {
				echo wp_kses_post( $value );
			} else {
				echo esc_html( $value );
			}
		}
	}

	/**
	 * URL dynamic tag.
	 */
	class KitFields_Dynamic_Tag_Url extends \Elementor\Core\DynamicTags\Tag {

		/**
		 * Name.
		 *
		 * @return string
		 */
		public function get_name() {
			return 'kitfields-url';
		}

		/**
		 * Title.
		 *
		 * @return string
		 */
		public function get_title() {
			return __( 'KitFields: URL / Link / File', 'kitfields' );
		}

		/**
		 * Group.
		 *
		 * @return string
		 */
		public function get_group() {
			return 'kitfields';
		}

		/**
		 * Categories.
		 *
		 * @return array
		 */
		public function get_categories() {
			return array( \Elementor\Modules\DynamicTags\Module::URL_CATEGORY );
		}

		/**
		 * Controls.
		 */
		protected function register_controls() {
			$options = KitFields_Elementor::dynamic_field_options( array( 'text', 'textarea', 'url', 'email', 'link', 'file' ) );
			if ( empty( $options ) ) {
				$options = array( '' => __( '— No matching fields —', 'kitfields' ) );
			}
			$this->add_control(
				'field_key',
				array(
					'label'       => __( 'Link field', 'kitfields' ),
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => $options,
					'label_block' => true,
				)
			);
		}

		/**
		 * Render tag.
		 */
		public function render() {
			$key = $this->get_settings( 'field_key' );
			if ( ! $key ) {
				return;
			}
			$source = KitFields_Elementor::field_source( $key );
			$field  = KitFields_Fields::find_field( $key );
			$value  = kit_get_field( $key, $source, true );
			if ( is_array( $value ) && isset( $value['url'] ) ) {
				$value = $value['url'];
			}
			if ( $field && 'file' === $field['type'] && is_numeric( $value ) ) {
				$value = wp_get_attachment_url( (int) $value );
			}
			if ( $field && 'email' === $field['type'] && is_string( $value ) && '' !== trim( $value ) ) {
				echo esc_url( 'mailto:' . sanitize_email( $value ) );
				return;
			}
			if ( is_scalar( $value ) ) {
				$value = trim( (string) $value );
				if ( '' !== $value ) {
					echo esc_url( $value );
				}
			}
		}
	}
}

if ( class_exists( '\Elementor\Core\DynamicTags\Data_Tag' ) && class_exists( '\Elementor\Modules\DynamicTags\Module' ) ) {

	/**
	 * Image dynamic tag.
	 */
	class KitFields_Dynamic_Tag_Image extends \Elementor\Core\DynamicTags\Data_Tag {

		/**
		 * Name.
		 *
		 * @return string
		 */
		public function get_name() {
			return 'kitfields-image';
		}

		/**
		 * Title.
		 *
		 * @return string
		 */
		public function get_title() {
			return __( 'KitFields: Image', 'kitfields' );
		}

		/**
		 * Group.
		 *
		 * @return string
		 */
		public function get_group() {
			return 'kitfields';
		}

		/**
		 * Categories.
		 *
		 * @return array
		 */
		public function get_categories() {
			return array( \Elementor\Modules\DynamicTags\Module::IMAGE_CATEGORY );
		}

		/**
		 * Controls.
		 */
		protected function register_controls() {
			$options = KitFields_Elementor::dynamic_field_options( array( 'image' ) );
			if ( empty( $options ) ) {
				$options = array( '' => __( '— No image fields —', 'kitfields' ) );
			}
			$this->add_control(
				'field_key',
				array(
					'label'       => __( 'Image field', 'kitfields' ),
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => $options,
					'label_block' => true,
				)
			);
		}

		/**
		 * Get value.
		 *
		 * @param array $options Options.
		 * @return array
		 */
		public function get_value( array $options = array() ) {
			$key = $this->get_settings( 'field_key' );
			if ( ! $key ) {
				return array();
			}
			$source = KitFields_Elementor::field_source( $key );
			$raw    = kit_get_field( $key, $source, false );
			$id     = KitFields_Fields::raw_image_id( $raw );
			$image  = KitFields_Fields::image_array( $id );
			if ( ! $image ) {
				return array();
			}
			return array(
				'id'     => $image['ID'],
				'url'    => $image['url'],
				'alt'    => $image['alt'],
				'source' => 'library',
			);
		}
	}

	/**
	 * Gallery dynamic tag.
	 */
	class KitFields_Dynamic_Tag_Gallery extends \Elementor\Core\DynamicTags\Data_Tag {

		/**
		 * Name.
		 *
		 * @return string
		 */
		public function get_name() {
			return 'kitfields-gallery';
		}

		/**
		 * Title.
		 *
		 * @return string
		 */
		public function get_title() {
			return __( 'KitFields: Gallery', 'kitfields' );
		}

		/**
		 * Group.
		 *
		 * @return string
		 */
		public function get_group() {
			return 'kitfields';
		}

		/**
		 * Categories.
		 *
		 * @return array
		 */
		public function get_categories() {
			return array( \Elementor\Modules\DynamicTags\Module::GALLERY_CATEGORY );
		}

		/**
		 * Controls.
		 */
		protected function register_controls() {
			$options = KitFields_Elementor::dynamic_field_options( array( 'gallery' ) );
			if ( empty( $options ) ) {
				$options = array( '' => __( '— No gallery fields —', 'kitfields' ) );
			}
			$this->add_control(
				'field_key',
				array(
					'label'       => __( 'Gallery field', 'kitfields' ),
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => $options,
					'label_block' => true,
				)
			);
		}

		/**
		 * Get value.
		 *
		 * @param array $options Options.
		 * @return array
		 */
		public function get_value( array $options = array() ) {
			$key = $this->get_settings( 'field_key' );
			if ( ! $key ) {
				return array();
			}
			$source = KitFields_Elementor::field_source( $key );
			$raw    = kit_get_field( $key, $source, false );
			$ids    = is_array( $raw ) ? $raw : ( is_string( $raw ) && '' !== $raw ? explode( ',', $raw ) : array() );
			$result = array();
			foreach ( $ids as $raw_id ) {
				$id    = KitFields_Fields::raw_image_id( $raw_id );
				$image = KitFields_Fields::image_array( $id );
				if ( ! $image ) {
					continue;
				}
				$result[] = array(
					'id'     => $image['ID'],
					'url'    => $image['url'],
					'alt'    => $image['alt'],
					'source' => 'library',
				);
			}
			return $result;
		}
	}
}
