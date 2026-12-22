<?php
/**
 * Admin-side field markup renderer.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_Renderer {

	/**
	 * Render all fields of a group.
	 *
	 * @param array  $group       Group.
	 * @param array  $values      Raw values keyed by field key.
	 * @param string $name_prefix Input name prefix, e.g. kitfields[group_key].
	 */
	public static function render_group( $group, $values, $name_prefix ) {
		$fields = isset( $group['fields'] ) && is_array( $group['fields'] ) ? $group['fields'] : array();
		if ( empty( $fields ) ) {
			echo '<div class="kit-empty-fields">' . esc_html__( 'This group has no fields yet. Add them in the field group builder.', 'kitfields' ) . '</div>';
			return;
		}
		$layout = self::split_tabs( $fields );
		$group_key = isset( $group['key'] ) ? $group['key'] : 'group';

		echo '<div class="kit-fields" data-kit-fields="' . esc_attr( $group_key ) . '">';

		if ( ! empty( $layout['prefix'] ) ) {
			echo '<div class="kit-fields-grid">';
			foreach ( $layout['prefix'] as $field ) {
				$value = isset( $values[ $field['key'] ] ) ? $values[ $field['key'] ] : null;
				self::render_field( $field, $value, $name_prefix . '[' . $field['key'] . ']' );
			}
			echo '</div>';
		}

		if ( ! empty( $layout['tabs'] ) ) {
			$first       = reset( $layout['tabs'] );
			$placement   = isset( $first['tab']['placement'] ) ? $first['tab']['placement'] : 'top';
			$tabs_uid    = 'kit-tabs-' . substr( md5( $group_key . wp_json_encode( $layout['tabs'] ) ), 0, 8 );
			echo '<div class="kit-tabs kit-tabs--' . esc_attr( $placement ) . '" data-kit-tabs-root="' . esc_attr( $group_key ) . '" data-kit-tabs-id="' . esc_attr( $tabs_uid ) . '">';
			echo '<div class="kit-tabs-nav" role="tablist">';
			$i = 0;
			foreach ( $layout['tabs'] as $tab ) {
				$tab_label = ! empty( $tab['tab']['label'] ) ? $tab['tab']['label'] : 'Tab';
				echo '<button type="button" class="kit-tab-button' . ( 0 === $i ? ' is-active' : '' ) . '" role="tab" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '" data-kit-tab="' . esc_attr( $i ) . '">' . esc_html( $tab_label ) . '</button>';
				$i++;
			}
			echo '</div>';
			echo '<div class="kit-tabs-panels">';
			$i = 0;
			foreach ( $layout['tabs'] as $tab ) {
				echo '<div class="kit-tab-panel" role="tabpanel" data-kit-tab-panel="' . esc_attr( $i ) . '"' . ( 0 === $i ? '' : ' hidden' ) . '>';
				if ( ! empty( $tab['fields'] ) ) {
					echo '<div class="kit-fields-grid">';
					foreach ( $tab['fields'] as $field ) {
						$value = isset( $values[ $field['key'] ] ) ? $values[ $field['key'] ] : null;
						self::render_field( $field, $value, $name_prefix . '[' . $field['key'] . ']' );
					}
					echo '</div>';
				} else {
					echo '<div class="kit-empty-fields">' . esc_html__( 'There are no fields in this tab.', 'kitfields' ) . '</div>';
				}
				echo '</div>';
				$i++;
			}
			echo '</div>';
			echo '</div>';
		}

		if ( ! empty( $layout['after'] ) ) {
			echo '<div class="kit-fields-grid">';
			foreach ( $layout['after'] as $field ) {
				$value = isset( $values[ $field['key'] ] ) ? $values[ $field['key'] ] : null;
				self::render_field( $field, $value, $name_prefix . '[' . $field['key'] . ']' );
			}
			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Split top-level fields into prefix, tab panels and trailing fields.
	 *
	 * @param array $fields Fields.
	 * @return array
	 */
	protected static function split_tabs( $fields ) {
		$prefix = array();
		$tabs   = array();
		$after  = array();
		$mode   = 'prefix';
		$current = -1;

		foreach ( $fields as $field ) {
			if ( 'tab' === $field['type'] ) {
				if ( ! empty( $field['endpoint'] ) ) {
					$mode    = 'after';
					$current = -1;
				} else {
					$mode = 'tab';
					$tabs[] = array(
						'tab'    => $field,
						'fields' => array(),
					);
					$current = count( $tabs ) - 1;
				}
				continue;
			}
			if ( 'prefix' === $mode ) {
				$prefix[] = $field;
			} elseif ( 'after' === $mode ) {
				$after[] = $field;
			} elseif ( $current >= 0 ) {
				$tabs[ $current ]['fields'][] = $field;
			}
		}

		return array(
			'prefix' => $prefix,
			'tabs'   => $tabs,
			'after'  => $after,
		);
	}

	/**
	 * Render a single field wrapper.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Raw value.
	 * @param string $name  Input name.
	 * @param array  $args  Args.
	 */
	public static function render_field( $field, $value, $name, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'hide_label'  => false,
				'depth'       => 0,
				'is_template' => false,
				'editor'      => true,
			)
		);

		$type = $field['type'];
		if ( 'tab' === $type ) {
			return;
		}
		if ( 'message' === $type ) {
			self::render_message( $field );
			return;
		}
		if ( ! empty( $args['is_template'] ) && null === $value ) {
			$value = self::template_value( $field );
		}

		$col_class = self::col_class( isset( $field['wrapper_width'] ) ? $field['wrapper_width'] : 100 );
		$classes   = array( 'kit-field', 'kit-field--' . $type, $col_class );
		if ( ! empty( $args['hide_label'] ) ) {
			$classes[] = 'kit-field--no-label';
		}
		if ( ! empty( $field['required'] ) ) {
			$classes[] = 'kit-field--required';
		}
		$id = 'kitf-' . substr( md5( $name ), 0, 12 );
		$data_attrs = ' data-kit-field="' . esc_attr( $field['key'] ) . '" data-kit-type="' . esc_attr( $type ) . '"';
		if ( ! empty( $field['conditional_logic'] ) && is_array( $field['conditional_logic'] ) ) {
			$data_attrs .= ' data-kit-conditional="' . esc_attr( wp_json_encode( $field['conditional_logic'] ) ) . '"';
		}

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $data_attrs . '>';
		if ( empty( $args['hide_label'] ) ) {
			$types = KitFields_Data::field_types();
			$tlabel = isset( $types[ $type ]['label'] ) ? $types[ $type ]['label'] : $type;
			echo '<div class="kit-field__label-row">';
			echo '<label class="kit-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] );
			if ( ! empty( $field['required'] ) ) {
				echo ' <span class="kit-required" aria-hidden="true">*</span>';
			}
			echo '</label>';
			echo '<span class="kit-field__type">' . esc_html( $tlabel ) . '</span>';
			echo '</div>';
		}
		echo '<div class="kit-field__control">';
		self::render_control( $field, $value, $name, $id, $args );
		echo '</div>';
		if ( empty( $args['hide_label'] ) && ! empty( $field['instructions'] ) ) {
			echo '<p class="kit-field__instructions">' . esc_html( $field['instructions'] ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Render field to string.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param array  $args  Args.
	 * @return string
	 */
	protected static function field_to_string( $field, $value, $name, $args = array() ) {
		ob_start();
		self::render_field( $field, $value, $name, $args );
		return ob_get_clean();
	}

	/**
	 * Column class from wrapper width.
	 *
	 * @param int $width Width percent.
	 * @return string
	 */
	protected static function col_class( $width ) {
		$span = (int) round( max( 5, min( 100, (int) $width ) ) / 100 * 12 );
		$span = max( 1, min( 12, $span ) );
		return 'kit-col-' . $span;
	}

	/**
	 * Default value shown inside a new repeater row template.
	 *
	 * @param array $field Field.
	 * @return mixed
	 */
	protected static function template_value( $field ) {
		$type = $field['type'];
		if ( in_array( $type, array( 'text', 'number', 'textarea', 'email', 'url', 'color', 'select', 'radio', 'wysiwyg' ), true ) ) {
			return isset( $field['default_value'] ) ? $field['default_value'] : '';
		}
		if ( 'true_false' === $type ) {
			return ! empty( $field['default_value'] ) ? '1' : '0';
		}
		if ( 'checkbox' === $type ) {
			$defaults = isset( $field['default_value'] ) && is_scalar( $field['default_value'] ) ? trim( (string) $field['default_value'] ) : '';
			return '' === $defaults ? array() : array_values( array_filter( array_map( 'trim', explode( ',', $defaults ) ), 'strlen' ) );
		}
		if ( 'link' === $type ) {
			return array(
				'url'    => '',
				'title'  => '',
				'target' => '',
			);
		}
		if ( in_array( $type, array( 'group', 'repeater', 'image', 'gallery', 'file' ), true ) ) {
			return null;
		}
		return '';
	}

	/**
	 * Message field.
	 *
	 * @param array $field Field.
	 */
	protected static function render_message( $field ) {
		$message = isset( $field['message'] ) ? $field['message'] : '';
		echo '<div class="kit-field kit-field--message kit-col-12">';
		echo '<div class="kit-message">';
		if ( '' !== trim( $message ) ) {
			echo wp_kses_post( wpautop( $message ) );
		} elseif ( ! empty( $field['label'] ) ) {
			echo '<p>' . esc_html( $field['label'] ) . '</p>';
		}
		echo '</div></div>';
	}

	/**
	 * Render control by field type.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    DOM id.
	 * @param array  $args  Args.
	 */
	protected static function render_control( $field, $value, $name, $id, $args ) {
		switch ( $field['type'] ) {
			case 'text':
				self::render_text( $field, $value, $name, $id );
				break;
			case 'number':
				self::render_number( $field, $value, $name, $id );
				break;
			case 'date':
				self::render_date( $field, $value, $name, $id );
				break;
			case 'textarea':
				self::render_textarea( $field, $value, $name, $id );
				break;
			case 'email':
				self::render_input_type( $field, $value, $name, $id, 'email' );
				break;
			case 'url':
				self::render_input_type( $field, $value, $name, $id, 'url' );
				break;
			case 'color':
				self::render_color( $field, $value, $name, $id );
				break;
			case 'true_false':
				self::render_true_false( $field, $value, $name, $id );
				break;
			case 'select':
				self::render_select( $field, $value, $name, $id );
				break;
			case 'radio':
				self::render_radio( $field, $value, $name, $id );
				break;
			case 'checkbox':
				self::render_checkbox( $field, $value, $name, $id );
				break;
			case 'wysiwyg':
				self::render_wysiwyg( $field, $value, $name, $id, $args );
				break;
			case 'link':
				self::render_link( $field, $value, $name, $id );
				break;
			case 'image':
				self::render_image( $field, $value, $name );
				break;
			case 'gallery':
				self::render_gallery( $field, $value, $name );
				break;
			case 'file':
				self::render_file( $field, $value, $name );
				break;
			case 'repeater':
				self::render_repeater( $field, $value, $name, $args );
				break;
			case 'group':
				self::render_group_control( $field, $value, $name, $args );
				break;
		}
	}

	/**
	 * Text input.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_text( $field, $value, $name, $id ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		echo '<div class="kit-input-group">';
		if ( ! empty( $field['prepend'] ) ) {
			echo '<span class="kit-input-addon">' . esc_html( $field['prepend'] ) . '</span>';
		}
		echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="widefat"';
		if ( ! empty( $field['placeholder'] ) ) {
			echo ' placeholder="' . esc_attr( $field['placeholder'] ) . '"';
		}
		if ( ! empty( $field['maxlength'] ) ) {
			echo ' maxlength="' . esc_attr( (int) $field['maxlength'] ) . '"';
		}
		echo ' />';
		if ( ! empty( $field['append'] ) ) {
			echo '<span class="kit-input-addon">' . esc_html( $field['append'] ) . '</span>';
		}
		echo '</div>';
	}

	/**
	 * Number input.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_number( $field, $value, $name, $id ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		echo '<div class="kit-input-group">';
		if ( ! empty( $field['prepend'] ) ) {
			echo '<span class="kit-input-addon">' . esc_html( $field['prepend'] ) . '</span>';
		}
		echo '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="widefat kit-number" inputmode="decimal"';
		if ( isset( $field['min'] ) && '' !== $field['min'] ) {
			echo ' min="' . esc_attr( $field['min'] ) . '"';
		}
		if ( isset( $field['max'] ) && '' !== $field['max'] ) {
			echo ' max="' . esc_attr( $field['max'] ) . '"';
		}
		if ( isset( $field['step'] ) && '' !== $field['step'] ) {
			echo ' step="' . esc_attr( $field['step'] ) . '"';
		} else {
			echo ' step="any"';
		}
		if ( ! empty( $field['placeholder'] ) ) {
			echo ' placeholder="' . esc_attr( $field['placeholder'] ) . '"';
		}
		echo ' />';
		if ( ! empty( $field['append'] ) ) {
			echo '<span class="kit-input-addon">' . esc_html( $field['append'] ) . '</span>';
		}
		echo '</div>';
	}

	/**
	 * Date input.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Raw Ymd.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_date( $field, $value, $name, $id ) {
		$format  = ! empty( $field['display_format'] ) ? $field['display_format'] : 'd/m/Y';
		$raw     = is_scalar( $value ) ? trim( (string) $value ) : '';
		$ymd     = '';
		$display = '';
		if ( '' !== $raw ) {
			$ymd = KitFields_Fields::sanitize_date( $raw, $format );
			if ( '' !== $ymd ) {
				$dt = DateTime::createFromFormat( '!Ymd', $ymd, wp_timezone() );
				if ( $dt ) {
					$display = wp_date( $format, $dt->getTimestamp(), wp_timezone() );
				}
			}
		}
		$js_format = self::php_to_js_date( $format );
		$first_day = isset( $field['first_day'] ) ? (int) $field['first_day'] : 1;

		echo '<div class="kit-date-field">';
		echo '<input type="text" id="' . esc_attr( $id ) . '" class="widefat kit-datepicker" value="' . esc_attr( $display ) . '" autocomplete="off"';
		if ( ! empty( $field['placeholder'] ) ) {
			echo ' placeholder="' . esc_attr( $field['placeholder'] ) . '"';
		}
		echo ' data-date-format="' . esc_attr( $js_format ) . '" data-first-day="' . esc_attr( $first_day ) . '" />';
		echo '<input type="hidden" class="kit-date-value" name="' . esc_attr( $name ) . '" value="' . esc_attr( $ymd ) . '" />';
		echo '<span class="dashicons dashicons-calendar-alt kit-date-icon" aria-hidden="true"></span>';
		echo '</div>';
	}

	/**
	 * Convert PHP date format (subset) to jQuery UI datepicker format.
	 *
	 * @param string $format PHP format.
	 * @return string
	 */
	public static function php_to_js_date( $format ) {
		$map = array(
			'd' => 'dd',
			'j' => 'd',
			'D' => 'D',
			'l' => 'DD',
			'm' => 'mm',
			'n' => 'm',
			'M' => 'M',
			'F' => 'MM',
			'y' => 'y',
			'Y' => 'yy',
		);
		$out = '';
		$len = strlen( $format );
		for ( $i = 0; $i < $len; $i++ ) {
			$ch = $format[ $i ];
			if ( isset( $map[ $ch ] ) ) {
				$out .= $map[ $ch ];
			} elseif ( false !== strpos( '/-.,: ', $ch ) ) {
				$out .= $ch;
			}
		}
		return '' !== $out ? $out : 'dd/mm/yy';
	}

	/**
	 * Textarea.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_textarea( $field, $value, $name, $id ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		$rows  = isset( $field['rows'] ) && (int) $field['rows'] > 0 ? (int) $field['rows'] : 8;
		echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . esc_attr( $rows ) . '" class="widefat"';
		if ( ! empty( $field['placeholder'] ) ) {
			echo ' placeholder="' . esc_attr( $field['placeholder'] ) . '"';
		}
		if ( ! empty( $field['maxlength'] ) ) {
			echo ' maxlength="' . esc_attr( (int) $field['maxlength'] ) . '"';
		}
		echo '>' . esc_textarea( $value ) . '</textarea>';
	}

	/**
	 * Email / URL input.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 * @param string $input_type email|url.
	 */
	protected static function render_input_type( $field, $value, $name, $id, $input_type ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		echo '<div class="kit-input-group">';
		if ( ! empty( $field['prepend'] ) ) {
			echo '<span class="kit-input-addon">' . esc_html( $field['prepend'] ) . '</span>';
		}
		echo '<input type="' . esc_attr( $input_type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="widefat"';
		if ( ! empty( $field['placeholder'] ) ) {
			echo ' placeholder="' . esc_attr( $field['placeholder'] ) . '"';
		}
		echo ' />';
		if ( ! empty( $field['append'] ) ) {
			echo '<span class="kit-input-addon">' . esc_html( $field['append'] ) . '</span>';
		}
		echo '</div>';
	}

	/**
	 * Normalize any HEX color to a 6-digit value for <input type="color">.
	 *
	 * @param string $color Color.
	 * @return string
	 */
	protected static function picker_hex( $color ) {
		$color = KitFields_Data::sanitize_color( $color );
		if ( preg_match( '/^#([0-9a-f]{3})$/', $color, $m ) ) {
			$color = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
		}
		$six = substr( $color, 0, 7 );
		return preg_match( '/^#[0-9a-f]{6}$/', $six ) ? $six : '#2271b1';
	}

	/**
	 * Color control: native color picker + HEX text input.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_color( $field, $value, $name, $id ) {
		$value  = KitFields_Data::sanitize_color( $value );
		$picker = self::picker_hex( '' !== $value ? $value : ( isset( $field['default_value'] ) ? $field['default_value'] : '' ) );
		$placeholder = ! empty( $field['placeholder'] ) ? $field['placeholder'] : '#2271b1';
		echo '<div class="kit-color-field">';
		echo '<input type="color" class="kit-color-picker" value="' . esc_attr( $picker ) . '" aria-label="' . esc_attr__( 'Select color', 'kitfields' ) . '" />';
		echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="regular-text kit-color-text" placeholder="' . esc_attr( $placeholder ) . '" maxlength="9" autocomplete="off" />';
		echo '</div>';
	}

	/**
	 * True / false control.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_true_false( $field, $value, $name, $id ) {
		$on      = ! empty( $field['on_text'] ) ? $field['on_text'] : __( 'Yes', 'kitfields' );
		$off     = ! empty( $field['off_text'] ) ? $field['off_text'] : __( 'No', 'kitfields' );
		$ui      = ( isset( $field['ui'] ) && 'switch' === $field['ui'] ) ? 'switch' : 'checkbox';
		$checked = KitFields_Fields::format_true_false( $value, $field );

		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0" class="kit-truefalse-hidden" />';
		echo '<label class="kit-truefalse kit-truefalse--' . esc_attr( $ui ) . '">';
		echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" class="kit-truefalse-input"' . checked( $checked, true, false ) . ' />';
		echo '<span class="kit-truefalse-track" aria-hidden="true"></span>';
		echo '<span class="kit-truefalse-text kit-truefalse-on">' . esc_html( $on ) . '</span>';
		echo '<span class="kit-truefalse-text kit-truefalse-off">' . esc_html( $off ) . '</span>';
		echo '</label>';
	}

	/**
	 * Select control.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_select( $field, $value, $name, $id ) {
		$choices  = KitFields_Fields::field_choices( $field );
		$multiple = ! empty( $field['multiple'] );
		if ( empty( $choices ) ) {
			echo '<p class="description">' . esc_html__( 'No choices configured. Add them in the field settings (one per line: "value : label").', 'kitfields' ) . '</p>';
			return;
		}
		if ( $multiple ) {
			if ( is_array( $value ) ) {
				$selected = array_map( 'strval', $value );
			} elseif ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				$selected = array_map( 'trim', explode( ',', (string) $value ) );
			} else {
				$selected = array();
			}
		} else {
			$selected = array( is_scalar( $value ) ? (string) $value : '' );
		}
		$name_attr = $multiple ? $name . '[]' : $name;
		$size      = min( 8, max( 3, count( $choices ) ) );

		echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name_attr ) . '" class="widefat kit-select"' . ( $multiple ? ' multiple="multiple" size="' . esc_attr( $size ) . '"' : '' ) . '>';
		if ( ! $multiple && isset( $field['placeholder'] ) && '' !== $field['placeholder'] ) {
			echo '<option value="">' . esc_html( $field['placeholder'] ) . '</option>';
		}
		foreach ( $choices as $key => $label ) {
			$key = (string) $key;
			echo '<option value="' . esc_attr( $key ) . '"' . ( in_array( $key, $selected, true ) ? ' selected="selected"' : '' ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		if ( $multiple ) {
			echo '<p class="description">' . esc_html__( 'Hold Ctrl (Cmd) to select multiple options.', 'kitfields' ) . '</p>';
		}
	}

	/**
	 * Radio control.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_radio( $field, $value, $name, $id ) {
		$choices = KitFields_Fields::field_choices( $field );
		$layout  = ( isset( $field['layout'] ) && 'column' === $field['layout'] ) ? 'column' : 'inline';
		$current = is_scalar( $value ) ? (string) $value : '';
		if ( empty( $choices ) ) {
			echo '<p class="description">' . esc_html__( 'No choices configured. Add them in the field settings (one per line: "value : label").', 'kitfields' ) . '</p>';
			return;
		}
		echo '<div class="kit-choice-group kit-choice-group--' . esc_attr( $layout ) . '" role="radiogroup">';
		$i = 0;
		foreach ( $choices as $key => $label ) {
			$key = (string) $key;
			$cid = 0 === $i ? $id : $id . '-' . $i;
			echo '<label class="kit-choice" for="' . esc_attr( $cid ) . '"><input type="radio" id="' . esc_attr( $cid ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $key ) . '"' . checked( $current, $key, false ) . ' /><span>' . esc_html( $label ) . '</span></label>';
			$i++;
		}
		echo '</div>';
	}

	/**
	 * Checkbox group control.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_checkbox( $field, $value, $name, $id ) {
		$choices = KitFields_Fields::field_choices( $field );
		$layout  = ( isset( $field['layout'] ) && 'column' === $field['layout'] ) ? 'column' : 'inline';
		if ( is_array( $value ) ) {
			$selected = array_map( 'strval', $value );
		} elseif ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
			$selected = array_map( 'trim', explode( ',', (string) $value ) );
		} else {
			$selected = array();
		}
		if ( empty( $choices ) ) {
			echo '<p class="description">' . esc_html__( 'No choices configured. Add them in the field settings (one per line: "value : label").', 'kitfields' ) . '</p>';
			return;
		}
		echo '<div class="kit-choice-group kit-choice-group--' . esc_attr( $layout ) . '">';
		$i = 0;
		foreach ( $choices as $key => $label ) {
			$key = (string) $key;
			$cid = 0 === $i ? $id : $id . '-' . $i;
			echo '<label class="kit-choice" for="' . esc_attr( $cid ) . '"><input type="checkbox" id="' . esc_attr( $cid ) . '" name="' . esc_attr( $name . '[]' ) . '" value="' . esc_attr( $key ) . '"' . ( in_array( $key, $selected, true ) ? ' checked="checked"' : '' ) . ' /><span>' . esc_html( $label ) . '</span></label>';
			$i++;
		}
		echo '</div>';
	}

	/**
	 * WYSIWYG control. Uses wp_editor() on top-level screens and a plain textarea
	 * inside repeaters/groups, AJAX and CLI contexts.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 * @param array  $args  Args.
	 */
	protected static function render_wysiwyg( $field, $value, $name, $id, $args ) {
		$content = is_scalar( $value ) ? (string) $value : '';
		$rows    = isset( $field['rows'] ) && (int) $field['rows'] > 0 ? (int) $field['rows'] : 10;
		$depth   = isset( $args['depth'] ) ? (int) $args['depth'] : 0;
		$in_cli  = ( defined( 'WP_CLI' ) && WP_CLI );
		$is_ajax = function_exists( 'wp_doing_ajax' ) && wp_doing_ajax();
		$use_editor = ( 0 === $depth && ! $in_cli && ! $is_ajax && ! empty( $args['editor'] ) );
		$use_editor = (bool) apply_filters( 'kitfields/use_wysiwyg_editor', $use_editor, $field, $args );

		if ( $use_editor && function_exists( 'wp_editor' ) ) {
			$settings = array(
				'textarea_name' => $name,
				'textarea_rows' => $rows,
				'media_buttons' => ! empty( $field['media_buttons'] ),
				'quicktags'     => true,
				'tinymce'       => array(
					'wp_autoresize_on' => true,
				),
			);
			echo '<div class="kit-wysiwyg">';
			wp_editor( $content, str_replace( '-', '_', $id ), $settings );
			echo '</div>';
			return;
		}
		echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . esc_attr( $rows ) . '" class="widefat kit-wysiwyg-textarea">' . esc_textarea( $content ) . '</textarea>';
	}

	/**
	 * Link control: URL + title + target.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 * @param string $name  Name.
	 * @param string $id    Id.
	 */
	protected static function render_link( $field, $value, $name, $id ) {
		$link        = KitFields_Fields::normalize_link( $value );
		$url_ph      = ! empty( $field['placeholder'] ) ? $field['placeholder'] : 'https://';
		$title_ph    = ! empty( $field['title_placeholder'] ) ? $field['title_placeholder'] : __( 'Link text', 'kitfields' );
		echo '<div class="kit-link-field">';
		echo '<div class="kit-link-row">';
		echo '<label class="kit-link-label" for="' . esc_attr( $id ) . '">' . esc_html__( 'URL', 'kitfields' ) . '</label>';
		echo '<input type="url" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name . '[url]' ) . '" value="' . esc_attr( $link['url'] ) . '" class="widefat" placeholder="' . esc_attr( $url_ph ) . '" />';
		echo '</div>';
		echo '<div class="kit-link-row">';
		echo '<label class="kit-link-label">' . esc_html__( 'Link text', 'kitfields' ) . '</label>';
		echo '<input type="text" name="' . esc_attr( $name . '[title]' ) . '" value="' . esc_attr( $link['title'] ) . '" class="widefat" placeholder="' . esc_attr( $title_ph ) . '" />';
		echo '</div>';
		echo '<label class="kit-link-open"><input type="checkbox" name="' . esc_attr( $name . '[target]' ) . '" value="_blank"' . checked( $link['target'], '_blank', false ) . ' /> ' . esc_html__( 'Open in new tab', 'kitfields' ) . '</label>';
		echo '</div>';
	}

	/**
	 * File preview item markup.
	 *
	 * @param array $file Attachment array from KitFields_Fields::attachment_array().
	 */
	protected static function file_preview_item( $file ) {
		$is_image = ! empty( $file['is_image'] );
		echo '<div class="kit-media-item kit-file-item" data-id="' . esc_attr( $file['ID'] ) . '" data-file="1">';
		if ( $is_image ) {
			echo wp_get_attachment_image( $file['ID'], 'thumbnail', false, array( 'alt' => '' ) );
		} else {
			echo '<span class="dashicons dashicons-media-default kit-file-icon" aria-hidden="true"></span>';
		}
		echo '<span class="kit-file-info"><span class="kit-file-name">' . esc_html( $file['filename'] ) . '</span>';
		echo '<span class="kit-file-meta">' . esc_html( $file['filesize_formatted'] ) . '</span></span>';
		echo '<button type="button" class="kit-media-remove" aria-label="' . esc_attr__( 'Delete file', 'kitfields' ) . '" title="' . esc_attr__( 'Delete', 'kitfields' ) . '">&times;</button>';
		echo '</div>';
	}

	/**
	 * File control (any attachment).
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Raw ID.
	 * @param string $name  Name.
	 */
	protected static function render_file( $field, $value, $name ) {
		$id      = KitFields_Fields::raw_image_id( $value );
		$file    = $id ? KitFields_Fields::attachment_array( $id ) : false;
		$library = isset( $field['library'] ) ? $field['library'] : 'all';
		$mime    = isset( $field['mime_types'] ) ? $field['mime_types'] : '';

		echo '<div class="kit-media-field kit-file-field' . ( $file ? ' has-items' : '' ) . '" data-multiple="0" data-file="1" data-library="' . esc_attr( $library ) . '" data-mime="' . esc_attr( $mime ) . '" data-title="' . esc_attr__( 'Select file', 'kitfields' ) . '" data-button="' . esc_attr__( 'Use file', 'kitfields' ) . '">';
		echo '<input type="hidden" class="kit-media-value" name="' . esc_attr( $name ) . '" value="' . esc_attr( $file ? $id : '' ) . '" />';
		echo '<div class="kit-media-preview">';
		if ( $file ) {
			self::file_preview_item( $file );
		}
		echo '</div>';
		echo '<button type="button" class="button kit-media-add">' . esc_html__( 'Select file', 'kitfields' ) . '</button>';
		echo '</div>';
	}

	/**
	 * Image control.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Raw ID.
	 * @param string $name  Name.
	 */
	protected static function render_image( $field, $value, $name ) {
		$id        = KitFields_Fields::raw_image_id( $value );
		$size      = ! empty( $field['preview_size'] ) ? $field['preview_size'] : 'medium';
		$has_image = ( $id && wp_attachment_is_image( $id ) );
		$library   = isset( $field['library'] ) ? $field['library'] : 'all';
		$mime      = isset( $field['mime_types'] ) ? $field['mime_types'] : '';

		echo '<div class="kit-media-field kit-image-field' . ( $has_image ? ' has-items' : '' ) . '" data-multiple="0" data-size="' . esc_attr( $size ) . '" data-library="' . esc_attr( $library ) . '" data-mime="' . esc_attr( $mime ) . '" data-title="' . esc_attr__( 'Select image', 'kitfields' ) . '" data-button="' . esc_attr__( 'Use image', 'kitfields' ) . '">';
		echo '<input type="hidden" class="kit-media-value" name="' . esc_attr( $name ) . '" value="' . esc_attr( $has_image ? $id : '' ) . '" />';
		echo '<div class="kit-media-preview">';
		if ( $has_image ) {
			echo '<div class="kit-media-item" data-id="' . esc_attr( $id ) . '">';
			echo wp_get_attachment_image( $id, $size, false, array( 'alt' => '' ) );
			echo '<button type="button" class="kit-media-remove" aria-label="' . esc_attr__( 'Delete image', 'kitfields' ) . '" title="' . esc_attr__( 'Delete', 'kitfields' ) . '">&times;</button>';
			echo '</div>';
		}
		echo '</div>';
		echo '<button type="button" class="button kit-media-add">' . esc_html__( 'Select image', 'kitfields' ) . '</button>';
		echo '</div>';
	}

	/**
	 * Gallery control.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Raw IDs.
	 * @param string $name  Name.
	 */
	protected static function render_gallery( $field, $value, $name ) {
		$ids = array();
		if ( is_array( $value ) ) {
			$ids = $value;
		} elseif ( is_string( $value ) && '' !== $value ) {
			$ids = explode( ',', $value );
		}
		$ids     = array_values( array_filter( array_map( 'absint', $ids ) ) );
		$size    = ! empty( $field['preview_size'] ) ? $field['preview_size'] : 'medium';
		$library = isset( $field['library'] ) ? $field['library'] : 'all';
		$mime    = isset( $field['mime_types'] ) ? $field['mime_types'] : '';
		$max     = ! empty( $field['max_images'] ) ? (int) $field['max_images'] : 0;

		echo '<div class="kit-media-field kit-gallery-field' . ( $ids ? ' has-items' : '' ) . '" data-multiple="1" data-size="' . esc_attr( $size ) . '" data-library="' . esc_attr( $library ) . '" data-mime="' . esc_attr( $mime ) . '" data-max-images="' . esc_attr( $max ) . '" data-title="' . esc_attr__( 'Select images', 'kitfields' ) . '" data-button="' . esc_attr__( 'Add to gallery', 'kitfields' ) . '">';
		echo '<input type="hidden" class="kit-media-value" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ',', $ids ) ) . '" />';
		echo '<div class="kit-media-preview kit-gallery-preview">';
		foreach ( $ids as $id ) {
			if ( ! wp_attachment_is_image( $id ) ) {
				continue;
			}
			echo '<div class="kit-media-item" data-id="' . esc_attr( $id ) . '">';
			echo wp_get_attachment_image( $id, $size, false, array( 'alt' => '' ) );
			echo '<button type="button" class="kit-media-remove" aria-label="' . esc_attr__( 'Delete image', 'kitfields' ) . '" title="' . esc_attr__( 'Delete', 'kitfields' ) . '">&times;</button>';
			echo '</div>';
		}
		echo '</div>';
		echo '<button type="button" class="button kit-media-add">' . esc_html__( 'Add images', 'kitfields' ) . '</button>';
		echo '</div>';
	}

	/**
	 * Repeater control.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Rows.
	 * @param string $name  Name.
	 * @param array  $args  Args.
	 */
	protected static function render_repeater( $field, $value, $name, $args ) {
		$layout = isset( $field['layout'] ) ? $field['layout'] : 'block';
		$subs   = array();
		if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
			foreach ( $field['sub_fields'] as $sub ) {
				if ( ! in_array( $sub['type'], array( 'tab', 'message' ), true ) ) {
					$subs[] = $sub;
				}
			}
		}
		$depth       = (int) $args['depth'];
		$child_depth = $depth + 1;
		$is_template = ! empty( $args['is_template'] );
		$token       = ( 0 === $depth ) ? '__INDEX__' : '__INDEX_' . ( $depth + 1 ) . '__';
		$rows        = ( ! $is_template && is_array( $value ) ) ? array_values( $value ) : array();
		$min         = isset( $field['min'] ) ? (int) $field['min'] : 0;
		$max         = isset( $field['max'] ) ? (int) $field['max'] : 0;
		$cols        = count( $subs );
		$button      = ! empty( $field['button_label'] ) ? $field['button_label'] : __( 'Add row', 'kitfields' );

		echo '<div class="kit-repeater-admin kit-repeater-layout-' . esc_attr( $layout ) . '" data-index-token="' . esc_attr( $token ) . '" data-min="' . esc_attr( $min ) . '" data-max="' . esc_attr( $max ) . '">';
		echo '<div class="kit-repeater-body kit-repeater-body--' . esc_attr( $layout ) . '">';
		echo '<div class="kit-repeater-scroll"><div class="kit-repeater-inner" style="--kit-cols:' . esc_attr( $cols ) . '">';

		if ( $cols > 0 && 'table' === $layout ) {
			echo '<div class="kit-repeater-header" aria-hidden="true"><span></span>';
			foreach ( $subs as $sub ) {
				echo '<span class="kit-repeater-head-label">' . esc_html( $sub['label'] ) . ( ! empty( $sub['required'] ) ? ' <span class="kit-required">*</span>' : '' ) . '</span>';
			}
			echo '<span></span></div>';
		}

		echo '<div class="kit-repeater-rows">';
		if ( $cols > 0 && ! $is_template ) {
			foreach ( $rows as $index => $row ) {
				echo self::repeater_row( $subs, is_array( $row ) ? $row : array(), $name, $index, false, $layout, $child_depth );
			}
		}
		echo '</div>';
		echo '</div></div>';

		if ( $cols > 0 ) {
			echo '<template class="kit-repeater-template">' . self::repeater_row( $subs, array(), $name, $token, true, $layout, $child_depth ) . '</template>';
		} else {
			echo '<div class="kit-empty-fields">' . esc_html__( 'Add subfields to the repeater in the field group builder.', 'kitfields' ) . '</div>';
		}

		echo '<div class="kit-repeater-actions">';
		echo '<button type="button" class="button button-secondary kit-repeater-add"' . ( $cols > 0 ? '' : ' disabled="disabled"' ) . '><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html( $button ) . '</button>';
		echo '<span class="kit-repeater-count" aria-live="polite"></span>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * One repeater row (real or template).
	 *
	 * @param array      $subs        Subfields.
	 * @param array      $row         Raw row keyed by subfield name.
	 * @param string     $name        Repeater base name.
	 * @param int|string $index       Row index or token.
	 * @param bool       $is_template Template row.
	 * @param string     $layout      Layout.
	 * @param int        $child_depth Child depth for nested containers.
	 * @return string
	 */
	protected static function repeater_row( $subs, $row, $name, $index, $is_template, $layout, $child_depth = 1 ) {
		$row_name = $name . '[' . $index . ']';
		$cells    = '';
		foreach ( $subs as $sub ) {
			$sub_value = array_key_exists( $sub['name'], $row ) ? $row[ $sub['name'] ] : null;
			$args      = array(
				'hide_label'  => ( 'table' === $layout ),
				'depth'       => $child_depth,
				'is_template' => $is_template,
			);
			$html      = self::field_to_string( $sub, $sub_value, $row_name . '[' . $sub['key'] . ']', $args );
			$cells    .= '<div class="kit-repeater-cell" data-field="' . esc_attr( $sub['key'] ) . '">' . $html . '</div>';
		}

		$handle = '<span class="kit-repeater-handle" draggable="true" title="' . esc_attr__( 'Drag row', 'kitfields' ) . '" aria-hidden="true">&#8942;&#8942;</span>';
		$remove = '<button type="button" class="kit-repeater-remove" title="' . esc_attr__( 'Delete row', 'kitfields' ) . '" aria-label="' . esc_attr__( 'Delete row', 'kitfields' ) . '">&times;</button>';

		if ( 'table' === $layout ) {
			return '<div class="kit-repeater-row kit-repeater-row--table" data-kit-index="' . esc_attr( $index ) . '">' . $handle . $cells . $remove . '</div>';
		}

		return '<div class="kit-repeater-row kit-repeater-row--' . esc_attr( $layout ) . '" data-kit-index="' . esc_attr( $index ) . '">'
			. '<div class="kit-repeater-row-head">' . $handle
			. '<span class="kit-repeater-row-title">' . esc_html__( 'Item', 'kitfields' ) . '</span>' . $remove . '</div>'
			. '<div class="kit-repeater-cells">' . $cells . '</div></div>';
	}

	/**
	 * Group control.
	 *
	 * @param array  $field Field.
	 * @param mixed  $value Raw group values keyed by subfield name.
	 * @param string $name  Name.
	 * @param array  $args  Args.
	 */
	protected static function render_group_control( $field, $value, $name, $args ) {
		$layout = isset( $field['layout'] ) ? $field['layout'] : 'block';
		$subs   = array();
		if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
			foreach ( $field['sub_fields'] as $sub ) {
				if ( ! in_array( $sub['type'], array( 'tab', 'message' ), true ) ) {
					$subs[] = $sub;
				}
			}
		}
		echo '<div class="kit-group kit-group-layout-' . esc_attr( $layout ) . '">';
		if ( empty( $subs ) ) {
			echo '<div class="kit-empty-fields">' . esc_html__( 'Add subfields to the group in the field group builder.', 'kitfields' ) . '</div>';
		} else {
			echo '<div class="kit-group-grid">';
			foreach ( $subs as $sub ) {
				$sub_value = ( is_array( $value ) && array_key_exists( $sub['name'], $value ) ) ? $value[ $sub['name'] ] : null;
				self::render_field(
					$sub,
					$sub_value,
					$name . '[' . $sub['key'] . ']',
					array(
						'depth'       => (int) $args['depth'] + 1,
						'is_template' => ! empty( $args['is_template'] ),
					)
				);
			}
			echo '</div>';
		}
		echo '</div>';
	}
}
