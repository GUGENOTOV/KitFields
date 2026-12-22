<?php
/**
 * Elementor widget: dynamic repeater renderer.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;

/**
 * KitFields Repeater widget.
 */
class KitFields_Widget_Repeater extends \Elementor\Widget_Base {

	/**
	 * Supported subfield types for the widget.
	 *
	 * @var array
	 */
	protected static $supported_types = array( 'text', 'number', 'date', 'textarea', 'email', 'url', 'color', 'true_false', 'select', 'radio', 'checkbox', 'wysiwyg', 'link', 'file', 'image', 'gallery' );

	/**
	 * Subfield types rendered as text values.
	 *
	 * @var array
	 */
	protected static $text_like_types = array( 'text', 'number', 'date', 'textarea', 'email', 'url', 'color', 'true_false', 'select', 'radio', 'checkbox', 'wysiwyg' );

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'kitfields-repeater';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'KitFields Repeater', 'kitfields' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'kitfields', 'basic' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'repeater', 'repeater', 'kitfields', 'custom fields', 'fields' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'kitfields-elementor' );
	}

	/**
	 * All top-level repeaters with supported direct subfields.
	 *
	 * @return array
	 */
	protected function get_widget_repeaters() {
		$items = array();
		foreach ( KitFields_Fields::get_top_fields( array( 'repeater' ) ) as $row ) {
			$field = $row['field'];
			$subs  = array();
			if ( ! empty( $field['sub_fields'] ) ) {
				foreach ( $field['sub_fields'] as $sub ) {
					if ( in_array( $sub['type'], self::$supported_types, true ) ) {
						$subs[] = $sub;
					}
				}
			}
			$items[] = array(
				'field' => $field,
				'group' => $row['group'],
				'subs'  => $subs,
			);
		}
		return $items;
	}

	/**
	 * Tag options for text-like values.
	 *
	 * @return array
	 */
	protected function tag_options() {
		return array(
			'div'   => 'div',
			'span'  => 'span',
			'p'     => 'p',
			'h1'    => 'h1',
			'h2'    => 'h2',
			'h3'    => 'h3',
			'h4'    => 'h4',
			'h5'    => 'h5',
			'h6'    => 'h6',
			'strong'=> 'strong',
			'em'    => 'em',
			'small' => 'small',
		);
	}

	/**
	 * Register controls.
	 */
	protected function register_controls() {
		$repeaters = $this->get_widget_repeaters();
		$choices   = array( '' => '— Select repeater —' );
		foreach ( $repeaters as $item ) {
			$field   = $item['field'];
			$choices[ $field['key'] ] = $item['group']['title'] . ' → ' . $field['label'] . ' (' . $field['name'] . ')';
		}

		$option_pages = array( '' => '— Automatic (by field group) —' );
		foreach ( KitFields_Data::get_options_pages() as $slug => $page ) {
			$option_pages[ $slug ] = $page['page_title'] . ' (' . $slug . ')';
		}

		/* -----------------------------------------------------------------
		 * Content: source
		 * -------------------------------------------------------------- */
		$this->start_controls_section(
			'kit_section_source',
			array(
				'label' => __( 'Data source', 'kitfields' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'repeater_field',
			array(
				'label'       => __( 'Repeater', 'kitfields' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => $choices,
				'label_block' => true,
				'description' => empty( $repeaters ) ? __( 'First create a repeater in KitFields → Field groups.', 'kitfields' ) : __( 'The widget automatically reads the latest rows from the database on every render.', 'kitfields' ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Data source', 'kitfields' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => __( 'Current post / context', 'kitfields' ),
					'options' => __( 'Global fields (settings page)', 'kitfields' ),
					'post'    => __( 'Specific post by ID', 'kitfields' ),
				),
			)
		);

		$this->add_control(
			'options_page',
			array(
				'label'       => __( 'Settings page', 'kitfields' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => $option_pages,
				'label_block' => true,
				'condition'   => array( 'source' => 'options' ),
			)
		);

		$this->add_control(
			'post_id',
			array(
				'label'       => __( 'Post ID', 'kitfields' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'step'        => 1,
				'placeholder' => '123',
				'condition'   => array( 'source' => 'post' ),
			)
		);

		$this->add_control(
			'empty_message',
			array(
				'label'       => __( 'Text when there are no rows yet', 'kitfields' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Fill in the repeater in the admin; rows will appear here automatically.', 'kitfields' ),
				'label_block' => true,
				'description' => __( 'Shown only in the Elementor editor. On the front end, an empty repeater outputs nothing.', 'kitfields' ),
			)
		);

		$this->end_controls_section();

		/* -----------------------------------------------------------------
		 * Content: layout
		 * -------------------------------------------------------------- */
		$this->start_controls_section(
			'kit_section_layout',
			array(
				'label' => __( 'Layout', 'kitfields' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Mode', 'kitfields' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid' => __( 'Grid', 'kitfields' ),
					'list' => __( 'List (vertical)', 'kitfields' ),
				),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'kitfields' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'selectors'      => array(
					'{{WRAPPER}} .kit-repeater--layout-grid .kit-repeater-items' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				),
				'condition'      => array( 'layout' => 'grid' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Row gap', 'kitfields' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px' => array(
						'min'  => 0,
						'max'  => 120,
						'step' => 1,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 24,
				),
				'selectors'  => array(
					'{{WRAPPER}} .kit-repeater-items' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'items_valign',
			array(
				'label'     => __( 'Vertical row alignment', 'kitfields' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'stretch',
				'options'   => array(
					'stretch' => __( 'Stretch', 'kitfields' ),
					'start'   => __( 'Top', 'kitfields' ),
					'center'  => __( 'Center', 'kitfields' ),
					'end'     => __( 'Bottom', 'kitfields' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .kit-repeater-items' => 'align-items: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* -----------------------------------------------------------------
		 * Content: per-subfield sections (conditional)
		 * -------------------------------------------------------------- */
		foreach ( $repeaters as $item ) {
			$rkey = $item['field']['key'];
			foreach ( $item['subs'] as $sub ) {
				$skey     = $sub['key'];
				$label    = $sub['label'];
				$type     = $sub['type'];
				$cond     = array( 'repeater_field' => $rkey );
				$show_key = 'sub_' . $skey . '_show';

				$this->start_controls_section(
					'kit_section_field_' . $skey,
					array(
						'label'     => sprintf( __( 'Field: %s', 'kitfields' ), $label ),
						'tab'       => Controls_Manager::TAB_CONTENT,
						'condition' => $cond,
					)
				);

				$this->add_control(
					$show_key,
					array(
						'label'        => __( 'Show field', 'kitfields' ),
						'type'         => Controls_Manager::SWITCHER,
						'label_on'     => __( 'Yes', 'kitfields' ),
						'label_off'    => __( 'No', 'kitfields' ),
						'return_value' => 'yes',
						'default'      => 'yes',
					)
				);

				$this->add_control(
					'sub_' . $skey . '_before',
					array(
						'label'       => __( 'Text before value', 'kitfields' ),
						'type'        => Controls_Manager::TEXT,
						'default'     => '',
						'label_block' => true,
						'condition'   => array(
							'repeater_field' => $rkey,
							$show_key        => 'yes',
						),
					)
				);

				$this->add_control(
					'sub_' . $skey . '_after',
					array(
						'label'       => __( 'Text after value', 'kitfields' ),
						'type'        => Controls_Manager::TEXT,
						'default'     => '',
						'label_block' => true,
						'condition'   => array(
							'repeater_field' => $rkey,
							$show_key        => 'yes',
						),
					)
				);

				if ( in_array( $type, self::$text_like_types, true ) || in_array( $type, array( 'link', 'file' ), true ) ) {
					$this->add_control(
						'sub_' . $skey . '_fallback',
						array(
							'label'       => __( 'If value is empty', 'kitfields' ),
							'type'        => Controls_Manager::TEXT,
							'default'     => '',
							'label_block' => true,
							'condition'   => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
				}

				if ( in_array( $type, self::$text_like_types, true ) ) {
					$this->add_control(
						'sub_' . $skey . '_tag',
						array(
							'label'     => __( 'Value HTML tag', 'kitfields' ),
							'type'      => Controls_Manager::SELECT,
							'default'   => 'div',
							'options'   => $this->tag_options(),
							'condition' => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
				}

				if ( 'link' === $type ) {
					$this->add_control(
						'sub_' . $skey . '_link_text',
						array(
							'label'       => __( 'Link text', 'kitfields' ),
							'type'        => Controls_Manager::TEXT,
							'default'     => '',
							'label_block' => true,
							'description' => __( 'If empty, the field text is used, then the URL.', 'kitfields' ),
							'condition'   => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
					$this->add_control(
						'sub_' . $skey . '_link_target',
						array(
							'label'     => __( 'Link target', 'kitfields' ),
							'type'      => Controls_Manager::SELECT,
							'default'   => '',
							'options'   => array(
								''       => __( 'As set in field', 'kitfields' ),
								'_blank' => __( 'New tab', 'kitfields' ),
								'_self'  => __( 'Current tab', 'kitfields' ),
							),
							'condition' => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
				}

				if ( 'file' === $type ) {
					$this->add_control(
						'sub_' . $skey . '_file_text',
						array(
							'label'       => __( 'Link text', 'kitfields' ),
							'type'        => Controls_Manager::TEXT,
							'default'     => '',
							'label_block' => true,
							'description' => __( 'If empty, the file name is displayed.', 'kitfields' ),
							'condition'   => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
					$this->add_control(
						'sub_' . $skey . '_file_target',
						array(
							'label'     => __( 'File target', 'kitfields' ),
							'type'      => Controls_Manager::SELECT,
							'default'   => '_blank',
							'options'   => array(
								'_blank' => __( 'New tab', 'kitfields' ),
								'_self'  => __( 'Current tab', 'kitfields' ),
							),
							'condition' => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
				}

				if ( 'number' === $type ) {
					$this->add_control(
						'sub_' . $skey . '_number_format',
						array(
							'label'     => __( 'Number format', 'kitfields' ),
							'type'      => Controls_Manager::SELECT,
							'default'   => 'none',
							'options'   => array(
								'none'          => __( 'Same as field', 'kitfields' ),
								'integer'       => __( 'Integer: 1,234', 'kitfields' ),
								'decimal'       => __( 'Decimal: 1,234.56', 'kitfields' ),
								'decimal_comma' => __( 'Decimal with comma: 1 234,56', 'kitfields' ),
							),
							'condition' => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
				}

				if ( 'image' === $type ) {
					$this->add_control(
						'sub_' . $skey . '_image_size',
						array(
							'label'     => __( 'Image Size', 'kitfields' ),
							'type'      => Controls_Manager::SELECT,
							'default'   => 'full',
							'options'   => KitFields_Data::image_size_options(),
							'condition' => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
					$this->add_control(
						'sub_' . $skey . '_image_link',
						array(
							'label'     => __( 'Link', 'kitfields' ),
							'type'      => Controls_Manager::SELECT,
							'default'   => 'none',
							'options'   => array(
								'none' => __( 'No', 'kitfields' ),
								'file' => __( 'Open file in a new tab', 'kitfields' ),
							),
							'condition' => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
				}

				if ( 'gallery' === $type ) {
					$this->add_control(
						'sub_' . $skey . '_gallery_size',
						array(
							'label'     => __( 'Image size', 'kitfields' ),
							'type'      => Controls_Manager::SELECT,
							'default'   => 'full',
							'options'   => KitFields_Data::image_size_options(),
							'condition' => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
					$this->add_control(
						'sub_' . $skey . '_gallery_link',
						array(
							'label'     => __( 'Image link', 'kitfields' ),
							'type'      => Controls_Manager::SELECT,
							'default'   => 'none',
							'options'   => array(
								'none' => __( 'No', 'kitfields' ),
								'file' => __( 'Open file in a new tab', 'kitfields' ),
							),
							'condition' => array(
								'repeater_field' => $rkey,
								$show_key        => 'yes',
							),
						)
					);
				}

				$this->end_controls_section();
			}
		}

		/* -----------------------------------------------------------------
		 * Style: repeater items
		 * -------------------------------------------------------------- */
		$this->start_controls_section(
			'kit_style_items',
			array(
				'label' => __( 'Repeater rows', 'kitfields' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'item_bg',
			array(
				'label'     => __( 'Row background', 'kitfields' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .kit-repeater-item' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'item_border',
				'label'    => __( 'Border', 'kitfields' ),
				'selector' => '{{WRAPPER}} .kit-repeater-item',
			)
		);

		$this->add_responsive_control(
			'item_radius',
			array(
				'label'      => __( 'Corner radius', 'kitfields' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .kit-repeater-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_padding',
			array(
				'label'      => __( 'Padding', 'kitfields' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .kit-repeater-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'item_shadow',
				'label'    => __( 'Shadow', 'kitfields' ),
				'selector' => '{{WRAPPER}} .kit-repeater-item',
			)
		);

		$this->end_controls_section();

		/* -----------------------------------------------------------------
		 * Style: per-subfield sections (conditional)
		 * -------------------------------------------------------------- */
		foreach ( $repeaters as $item ) {
			$rkey = $item['field']['key'];
			foreach ( $item['subs'] as $sub ) {
				$skey  = $sub['key'];
				$label = $sub['label'];
				$type  = $sub['type'];
				$sel   = '{{WRAPPER}} .kit-subfield--' . $skey;

				$this->start_controls_section(
					'kit_style_field_' . $skey,
					array(
						'label'     => sprintf( __( 'Field: %s', 'kitfields' ), $label ),
						'tab'       => Controls_Manager::TAB_STYLE,
						'condition' => array( 'repeater_field' => $rkey ),
					)
				);

				if ( in_array( $type, self::$text_like_types, true ) || in_array( $type, array( 'link', 'file' ), true ) ) {
					$this->add_control(
						's_' . $skey . '_color',
						array(
							'label'     => __( 'Text color', 'kitfields' ),
							'type'      => Controls_Manager::COLOR,
							'selectors' => array(
								$sel . ' .kit-subfield__value'   => 'color: {{VALUE}};',
								$sel . ' .kit-subfield__value a' => 'color: {{VALUE}};',
							),
						)
					);

					$this->add_group_control(
						Group_Control_Typography::get_type(),
						array(
							'name'     => 's_' . $skey . '_typography',
							'label'    => __( 'Typography', 'kitfields' ),
							'selector' => $sel . ' .kit-subfield__value',
						)
					);

					$this->add_group_control(
						Group_Control_Text_Shadow::get_type(),
						array(
							'name'     => 's_' . $skey . '_text_shadow',
							'label'    => __( 'Text shadow', 'kitfields' ),
							'selector' => $sel . ' .kit-subfield__value',
						)
					);
				}

				if ( 'image' === $type ) {
					$this->add_responsive_control(
						's_' . $skey . '_width',
						array(
							'label'      => __( 'Image width', 'kitfields' ),
							'type'       => Controls_Manager::SLIDER,
							'size_units' => array( 'px', '%', 'vw' ),
							'range'      => array(
								'px' => array(
									'min' => 0,
									'max' => 1200,
								),
								'%'  => array(
									'min' => 0,
									'max' => 100,
								),
							),
							'selectors'  => array(
								$sel . ' img' => 'width: {{SIZE}}{{UNIT}};',
							),
						)
					);

					$this->add_responsive_control(
						's_' . $skey . '_radius',
						array(
							'label'      => __( 'Image border radius', 'kitfields' ),
							'type'       => Controls_Manager::DIMENSIONS,
							'size_units' => array( 'px', '%', 'rem' ),
							'selectors'  => array(
								$sel . ' img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
							),
						)
					);

					$this->add_group_control(
						Group_Control_Box_Shadow::get_type(),
						array(
							'name'     => 's_' . $skey . '_shadow',
							'label'    => __( 'Image shadow', 'kitfields' ),
							'selector' => $sel . ' img',
						)
					);

					$this->add_responsive_control(
						's_' . $skey . '_align',
						array(
							'label'     => __( 'Horizontal alignment', 'kitfields' ),
							'type'      => Controls_Manager::CHOOSE,
							'options'   => array(
								'left'   => array(
									'title' => __( 'Left', 'kitfields' ),
									'icon'  => 'eicon-text-align-left',
								),
								'center' => array(
									'title' => __( 'Center', 'kitfields' ),
									'icon'  => 'eicon-text-align-center',
								),
								'right'  => array(
									'title' => __( 'Right', 'kitfields' ),
									'icon'  => 'eicon-text-align-right',
								),
							),
							'selectors' => array(
								$sel        => 'text-align: {{VALUE}};',
								$sel . ' img' => 'display: inline-block;',
							),
						)
					);
				}

				if ( 'gallery' === $type ) {
					$this->add_responsive_control(
						's_' . $skey . '_gcols',
						array(
							'label'          => __( 'Gallery columns', 'kitfields' ),
							'type'           => Controls_Manager::SELECT,
							'default'        => '3',
							'tablet_default' => '2',
							'mobile_default' => '1',
							'options'        => array(
								'1' => '1',
								'2' => '2',
								'3' => '3',
								'4' => '4',
								'5' => '5',
								'6' => '6',
							),
							'selectors'      => array(
								$sel . ' .kit-gallery' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
							),
						)
					);

					$this->add_responsive_control(
						's_' . $skey . '_ggap',
						array(
							'label'      => __( 'Image gap', 'kitfields' ),
							'type'       => Controls_Manager::SLIDER,
							'size_units' => array( 'px', 'em', 'rem' ),
							'range'      => array(
								'px' => array(
									'min' => 0,
									'max' => 80,
								),
							),
							'default'    => array(
								'unit' => 'px',
								'size' => 12,
							),
							'selectors'  => array(
								$sel . ' .kit-gallery' => 'gap: {{SIZE}}{{UNIT}};',
							),
						)
					);

					$this->add_responsive_control(
						's_' . $skey . '_gradius',
						array(
							'label'      => __( 'Image border radius', 'kitfields' ),
							'type'       => Controls_Manager::DIMENSIONS,
							'size_units' => array( 'px', '%', 'rem' ),
							'selectors'  => array(
								$sel . ' img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
							),
						)
					);
				}

				$this->add_responsive_control(
					's_' . $skey . '_margin',
					array(
						'label'      => __( 'Margin', 'kitfields' ),
						'type'       => Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', 'em', 'rem' ),
						'selectors'  => array(
							$sel => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
						),
					)
				);

				$this->end_controls_section();
			}
		}
	}

	/**
	 * Render widget output.
	 */
	protected function render() {
		$settings  = $this->get_settings_for_display();
		$is_editor = KitFields_Elementor::is_editor();
		$rkey      = isset( $settings['repeater_field'] ) ? sanitize_key( $settings['repeater_field'] ) : '';
		$field     = $rkey ? KitFields_Fields::find_field( $rkey ) : null;

		if ( ! $field || 'repeater' !== $field['type'] ) {
			if ( $is_editor ) {
				$this->editor_notice( __( 'Select a repeater in the Data source section.', 'kitfields' ) );
			}
			return;
		}

		$source_type = isset( $settings['source'] ) ? $settings['source'] : 'current';
		$group       = KitFields_Fields::group_for_field_key( $field['key'] );

		if ( 'options' === $source_type ) {
			$slug = ! empty( $settings['options_page'] ) ? sanitize_title( $settings['options_page'] ) : KitFields_Fields::options_slug_for_group( $group );
			if ( '' === $slug ) {
				if ( $is_editor ) {
					$this->editor_notice( __( 'No settings page found for the global fields.', 'kitfields' ) );
				}
				return;
			}
			$reference = 'options:' . $slug;
		} elseif ( 'post' === $source_type ) {
			$post_id = ! empty( $settings['post_id'] ) ? absint( $settings['post_id'] ) : 0;
			if ( ! $post_id ) {
				if ( $is_editor ) {
					$this->editor_notice( __( 'Specify the post ID in the widget settings.', 'kitfields' ) );
				}
				return;
			}
			$reference = $post_id;
		} else {
			$reference = KitFields_Elementor::current_post_id();
			if ( ! $reference ) {
				if ( $is_editor ) {
					$this->editor_notice( __( 'Could not determine the current post. Specify the post ID explicitly.', 'kitfields' ) );
				}
				return;
			}
		}

		$raw_rows = KitFields_Fields::get_field( $field['key'], $reference, false );
		$rows     = array();
		if ( is_array( $raw_rows ) ) {
			foreach ( $raw_rows as $row ) {
				if ( is_array( $row ) ) {
					$rows[] = $row;
				}
			}
		}

		if ( empty( $rows ) ) {
			if ( $is_editor ) {
				$message = ! empty( $settings['empty_message'] ) ? $settings['empty_message'] : __( 'The repeater has no rows yet.', 'kitfields' );
				$this->editor_notice( $message );
			}
			return;
		}

		$subs = array();
		if ( ! empty( $field['sub_fields'] ) ) {
			foreach ( $field['sub_fields'] as $sub ) {
				if ( in_array( $sub['type'], self::$supported_types, true ) ) {
					$subs[] = $sub;
				}
			}
		}
		if ( empty( $subs ) ) {
			if ( $is_editor ) {
				$this->editor_notice( __( 'The repeater has no subfields supported by the widget.', 'kitfields' ) );
			}
			return;
		}

		$source = KitFields_Fields::resolve_source( $reference, $field, $group );
		$layout = isset( $settings['layout'] ) ? $settings['layout'] : 'grid';
		$layout = in_array( $layout, array( 'grid', 'list' ), true ) ? $layout : 'grid';

		echo '<div class="kit-repeater kit-repeater--layout-' . esc_attr( $layout ) . '">';
		echo '<div class="kit-repeater-items">';
		foreach ( $rows as $row ) {
			echo '<div class="kit-repeater-item">';
			foreach ( $subs as $sub ) {
				$skey = $sub['key'];
				$show = isset( $settings[ 'sub_' . $skey . '_show' ] ) ? $settings[ 'sub_' . $skey . '_show' ] : 'yes';
				if ( 'yes' !== $show ) {
					continue;
				}
				$raw = array_key_exists( $sub['name'], $row ) ? $row[ $sub['name'] ] : null;
				$this->render_subfield( $sub, $raw, $settings, $source );
			}
			echo '</div>';
		}
		echo '</div></div>';
	}

	/**
	 * Render one subfield of a repeater row.
	 *
	 * @param array $sub      Subfield.
	 * @param mixed $raw      Raw value.
	 * @param array $settings Widget settings.
	 * @param array $source   Resolved source.
	 */
	protected function render_subfield( $sub, $raw, $settings, $source ) {
		$skey   = $sub['key'];
		$type   = $sub['type'];
		$prefix = 'sub_' . $skey . '_';
		$before = isset( $settings[ $prefix . 'before' ] ) ? wp_kses_post( $settings[ $prefix . 'before' ] ) : '';
		$after  = isset( $settings[ $prefix . 'after' ] ) ? wp_kses_post( $settings[ $prefix . 'after' ] ) : '';
		$base   = 'kit-subfield kit-subfield--' . sanitize_html_class( $type ) . ' kit-subfield--' . sanitize_html_class( $skey );

		if ( in_array( $type, self::$text_like_types, true ) ) {
			if ( 'true_false' === $type ) {
				$value = KitFields_Fields::format_true_false_text( $raw, $sub );
			} elseif ( in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ) {
				$value = $this->choices_text( $sub, $raw );
			} else {
				$value = KitFields_Fields::format_value( $raw, $sub, $source );
				$value = is_scalar( $value ) ? (string) $value : '';
			}

			if ( 'number' === $type ) {
				$nf = isset( $settings[ $prefix . 'number_format' ] ) ? $settings[ $prefix . 'number_format' ] : 'none';
				if ( 'none' !== $nf && is_numeric( $value ) ) {
					if ( 'integer' === $nf ) {
						$value = number_format( (float) $value, 0, '.', ' ' );
					} elseif ( 'decimal' === $nf ) {
						$value = number_format( (float) $value, 2, '.', ' ' );
					} elseif ( 'decimal_comma' === $nf ) {
						$value = number_format( (float) $value, 2, ',', ' ' );
					}
				}
			}

			if ( '' === trim( $value ) ) {
				$fallback = isset( $settings[ $prefix . 'fallback' ] ) ? (string) $settings[ $prefix . 'fallback' ] : '';
				if ( '' === trim( $fallback ) ) {
					return;
				}
				$value = $fallback;
			}

			$content = in_array( $type, array( 'textarea', 'wysiwyg' ), true ) ? wp_kses_post( $value ) : esc_html( $value );
			$tag     = isset( $settings[ $prefix . 'tag' ] ) ? $settings[ $prefix . 'tag' ] : 'div';
			$allowed = array_keys( $this->tag_options() );
			if ( ! in_array( $tag, $allowed, true ) ) {
				$tag = 'div';
			}

			echo '<div class="' . esc_attr( $base ) . '">';
			echo $before; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized above.
			echo '<' . $tag . ' class="kit-subfield__value">' . $content . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
			return;
		}

		if ( 'link' === $type ) {
			$link     = KitFields_Fields::normalize_link( $raw );
			$href     = isset( $link['url'] ) ? (string) $link['url'] : '';
			$fallback = isset( $settings[ $prefix . 'fallback' ] ) ? trim( (string) $settings[ $prefix . 'fallback' ] ) : '';
			if ( '' === $href ) {
				if ( '' === $fallback ) {
					return;
				}
				echo '<div class="' . esc_attr( $base ) . '">';
				echo $before; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<div class="kit-subfield__value">' . esc_html( $fallback ) . '</div>';
				echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '</div>';
				return;
			}
			$args = array( 'class' => 'kit-link' );
			$text = isset( $settings[ $prefix . 'link_text' ] ) ? trim( (string) $settings[ $prefix . 'link_text' ] ) : '';
			if ( '' !== $text ) {
				$args['text'] = $text;
			}
			$target = isset( $settings[ $prefix . 'link_target' ] ) ? (string) $settings[ $prefix . 'link_target' ] : '';
			if ( '_blank' === $target ) {
				$args['target'] = '_blank';
			} elseif ( '_self' === $target ) {
				$args['target'] = '_self';
				$args['rel']    = '';
			}
			$html = KitFields_Fields::link_html( $link, $args );
			if ( '' === $html ) {
				return;
			}
			echo '<div class="' . esc_attr( $base ) . '">';
			echo $before; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<div class="kit-subfield__value">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
			return;
		}

		if ( 'file' === $type ) {
			$id   = KitFields_Fields::raw_image_id( $raw );
			$file = $id ? KitFields_Fields::attachment_array( $id ) : false;
			if ( ! $file ) {
				return;
			}
			$text   = isset( $settings[ $prefix . 'file_text' ] ) ? trim( (string) $settings[ $prefix . 'file_text' ] ) : '';
			$label  = '' !== $text ? $text : $file['filename'];
			$target = isset( $settings[ $prefix . 'file_target' ] ) ? (string) $settings[ $prefix . 'file_target' ] : '_blank';
			$html   = '<a href="' . esc_url( $file['url'] ) . '" class="kit-file-link"';
			if ( '_self' !== $target ) {
				$html .= ' target="_blank" rel="noopener noreferrer"';
			}
			$html .= '>' . esc_html( $label ) . '</a>';
			echo '<div class="' . esc_attr( $base ) . '">';
			echo $before; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<div class="kit-subfield__value">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
			return;
		}

		if ( 'image' === $type ) {
			$id = KitFields_Fields::raw_image_id( $raw );
			if ( ! $id || ! wp_attachment_is_image( $id ) ) {
				return;
			}
			$size  = isset( $settings[ $prefix . 'image_size' ] ) && $settings[ $prefix . 'image_size' ] ? $settings[ $prefix . 'image_size' ] : 'full';
			$alt   = get_post_meta( $id, '_wp_attachment_image_alt', true );
			$img   = wp_get_attachment_image(
				$id,
				$size,
				false,
				array(
					'class' => 'kit-subfield__image',
					'alt'   => $alt ? $alt : get_the_title( $id ),
				)
			);
			if ( ! $img ) {
				return;
			}
			$link = isset( $settings[ $prefix . 'image_link' ] ) ? $settings[ $prefix . 'image_link' ] : 'none';
			if ( 'file' === $link ) {
				$url  = wp_get_attachment_url( $id );
				$img  = '<a href="' . esc_url( $url ) . '" class="kit-subfield__image-link" target="_blank" rel="noopener nofollow">' . $img . '</a>';
			}
			echo '<div class="' . esc_attr( $base ) . '">';
			echo $before; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
			return;
		}

		if ( 'gallery' === $type ) {
			$ids = array();
			if ( is_array( $raw ) ) {
				$ids = $raw;
			} elseif ( is_string( $raw ) && '' !== $raw ) {
				$ids = explode( ',', $raw );
			}
			$size  = isset( $settings[ $prefix . 'gallery_size' ] ) && $settings[ $prefix . 'gallery_size' ] ? $settings[ $prefix . 'gallery_size' ] : 'full';
			$link  = isset( $settings[ $prefix . 'gallery_link' ] ) ? $settings[ $prefix . 'gallery_link' ] : 'none';
			$items = '';
			foreach ( $ids as $raw_id ) {
				$id = KitFields_Fields::raw_image_id( $raw_id );
				if ( ! $id || ! wp_attachment_is_image( $id ) ) {
					continue;
				}
				$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
				$img = wp_get_attachment_image(
					$id,
					$size,
					false,
					array(
						'class' => 'kit-subfield__image',
						'alt'   => $alt ? $alt : get_the_title( $id ),
					)
				);
				if ( ! $img ) {
					continue;
				}
				if ( 'file' === $link ) {
					$img = '<a href="' . esc_url( wp_get_attachment_url( $id ) ) . '" target="_blank" rel="noopener nofollow">' . $img . '</a>';
				}
				$items .= '<figure class="kit-gallery__item">' . $img . '</figure>';
			}
			if ( '' === $items ) {
				return;
			}
			echo '<div class="' . esc_attr( $base ) . '">';
			echo $before; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<div class="kit-gallery" style="--kit-cols:3">' . $items . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
		}
	}

	/**
	 * Human-readable labels for choice subfields.
	 *
	 * @param array $sub Subfield.
	 * @param mixed $raw Raw value.
	 * @return string
	 */
	protected function choices_text( $sub, $raw ) {
		$choices = KitFields_Fields::field_choices( $sub );
		$keys    = is_array( $raw ) ? $raw : ( is_scalar( $raw ) && '' !== (string) $raw ? array( (string) $raw ) : array() );
		$labels  = array();
		foreach ( $keys as $key ) {
			if ( ! is_scalar( $key ) ) {
				continue;
			}
			$key = (string) $key;
			if ( '' === $key ) {
				continue;
			}
			$labels[] = isset( $choices[ $key ] ) ? (string) $choices[ $key ] : $key;
		}
		return implode( ', ', $labels );
	}

	/**
	 * Editor-only notice.
	 *
	 * @param string $text Message.
	 */
	protected function editor_notice( $text ) {
		echo '<div class="kit-repeater-editor-notice">' . esc_html( $text ) . '</div>';
	}
}
