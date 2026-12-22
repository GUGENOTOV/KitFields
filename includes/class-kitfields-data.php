<?php
/**
 * Data storage, defaults and sanitization for KitFields.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KitFields_Data {

	const OPTION_GROUPS      = 'kitfields_field_groups';
	const OPTION_POST_TYPES  = 'kitfields_post_types';
	const OPTION_TAXONOMIES  = 'kitfields_taxonomies';
	const OPTION_OPTIONS     = 'kitfields_options_pages';
	const OPTION_FLUSH       = 'kitfields_flush_rewrite';

	/**
	 * Field type definitions used by PHP and the admin builder.
	 *
	 * @return array
	 */
	public static function field_types() {
		$types = array(
			'text' => array(
				'label'       => 'Text',
				'icon'        => 'dashicons-editor-textcol',
				'description' => 'Single-line text field.',
				'settings'    => array(
					array( 'key' => 'default_value', 'label' => 'Default value', 'type' => 'text' ),
					array( 'key' => 'placeholder', 'label' => 'Placeholder', 'type' => 'text' ),
					array( 'key' => 'maxlength', 'label' => 'Maximum characters', 'type' => 'number', 'min' => 0, 'placeholder' => 'No limit' ),
					array( 'key' => 'prepend', 'label' => 'Prefix (in admin)', 'type' => 'text' ),
					array( 'key' => 'append', 'label' => 'Suffix (in admin)', 'type' => 'text' ),
				),
				'defaults'    => array(
					'default_value' => '',
					'placeholder'   => '',
					'maxlength'     => '',
					'prepend'       => '',
					'append'        => '',
				),
			),
			'number' => array(
				'label'       => 'Number',
				'icon'        => 'dashicons-calculator',
				'description' => 'Numeric field with min/max/step constraints.',
				'settings'    => array(
					array( 'key' => 'default_value', 'label' => 'Default value', 'type' => 'text', 'placeholder' => '0' ),
					array( 'key' => 'placeholder', 'label' => 'Placeholder', 'type' => 'text' ),
					array( 'key' => 'min', 'label' => 'Minimum', 'type' => 'number', 'step' => 'any' ),
					array( 'key' => 'max', 'label' => 'Maximum', 'type' => 'number', 'step' => 'any' ),
					array( 'key' => 'step', 'label' => 'Step', 'type' => 'number', 'step' => 'any', 'min' => 0, 'placeholder' => '1' ),
					array( 'key' => 'prepend', 'label' => 'Prefix (in admin)', 'type' => 'text' ),
					array( 'key' => 'append', 'label' => 'Suffix (in admin)', 'type' => 'text' ),
				),
				'defaults'    => array(
					'default_value' => '',
					'placeholder'   => '',
					'min'           => '',
					'max'           => '',
					'step'          => '',
					'prepend'       => '',
					'append'        => '',
				),
			),
			'date' => array(
				'label'       => 'Date',
				'icon'        => 'dashicons-calendar-alt',
				'description' => 'Date picker. Stored in Ymd format.',
				'settings'    => array(
					array( 'key' => 'display_format', 'label' => 'Display format', 'type' => 'text', 'placeholder' => 'd/m/Y', 'help' => 'PHP date format. For example: d/m/Y, d.m.Y, m/d/Y, Y-m-d.' ),
					array( 'key' => 'return_format', 'label' => 'Return format', 'type' => 'text', 'placeholder' => 'd/m/Y', 'help' => 'Format in which the date is returned from kit_get_field(). Use Ymd to return the raw stored string.' ),
					array( 'key' => 'first_day', 'label' => 'First day of the week', 'type' => 'select', 'options' => array( '1' => 'Monday', '0' => 'Sunday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday', '6' => 'Saturday' ) ),
					array( 'key' => 'placeholder', 'label' => 'Placeholder', 'type' => 'text' ),
				),
				'defaults'    => array(
					'display_format' => 'd/m/Y',
					'return_format'  => 'd/m/Y',
					'first_day'      => '1',
					'placeholder'    => '',
				),
			),
			'textarea' => array(
				'label'       => 'Text area',
				'icon'        => 'dashicons-editor-paragraph',
				'description' => 'Multi-line text field.',
				'settings'    => array(
					array( 'key' => 'default_value', 'label' => 'Default value', 'type' => 'textarea' ),
					array( 'key' => 'placeholder', 'label' => 'Placeholder', 'type' => 'text' ),
					array( 'key' => 'maxlength', 'label' => 'Maximum characters', 'type' => 'number', 'min' => 0, 'placeholder' => 'No limit' ),
					array( 'key' => 'rows', 'label' => 'Height (rows)', 'type' => 'number', 'min' => 2, 'max' => 50 ),
					array( 'key' => 'new_lines', 'label' => 'Line breaks', 'type' => 'select', 'options' => array( 'wpautop' => 'Automatically add <p>', 'br' => 'Automatically add <br>', '' => 'No formatting' ) ),
				),
				'defaults'    => array(
					'default_value' => '',
					'placeholder'   => '',
					'maxlength'     => '',
					'rows'          => 8,
					'new_lines'     => 'wpautop',
				),
			),
			'email' => array(
				'label'       => 'Email',
				'icon'        => 'dashicons-email-alt',
				'description' => 'Email address with format validation and a mailto link.',
				'settings'    => array(
					array( 'key' => 'default_value', 'label' => 'Default value', 'type' => 'text', 'placeholder' => 'name@example.com' ),
					array( 'key' => 'placeholder', 'label' => 'Placeholder', 'type' => 'text', 'placeholder' => 'name@example.com' ),
					array( 'key' => 'prepend', 'label' => 'Prefix (in admin)', 'type' => 'text' ),
					array( 'key' => 'append', 'label' => 'Suffix (in admin)', 'type' => 'text' ),
				),
				'defaults'    => array(
					'default_value' => '',
					'placeholder'   => '',
					'prepend'       => '',
					'append'        => '',
				),
			),
			'url' => array(
				'label'       => 'URL',
				'icon'        => 'dashicons-admin-site-alt3',
				'description' => 'URL with validation and sanitization.',
				'settings'    => array(
					array( 'key' => 'default_value', 'label' => 'Default value', 'type' => 'text', 'placeholder' => 'https://' ),
					array( 'key' => 'placeholder', 'label' => 'Placeholder', 'type' => 'text', 'placeholder' => 'https://example.com' ),
					array( 'key' => 'prepend', 'label' => 'Prefix (in admin)', 'type' => 'text' ),
					array( 'key' => 'append', 'label' => 'Suffix (in admin)', 'type' => 'text' ),
				),
				'defaults'    => array(
					'default_value' => '',
					'placeholder'   => '',
					'prepend'       => '',
					'append'        => '',
				),
			),
			'color' => array(
				'label'       => 'Color',
				'icon'        => 'dashicons-art',
				'description' => 'Color in HEX format with palette and text field.',
				'settings'    => array(
					array( 'key' => 'default_value', 'label' => 'Default color', 'type' => 'text', 'placeholder' => '#2271b1' ),
					array( 'key' => 'placeholder', 'label' => 'Placeholder', 'type' => 'text', 'placeholder' => '#2271b1' ),
				),
				'defaults'    => array(
					'default_value' => '',
					'placeholder'   => '#2271b1',
				),
			),
			'true_false' => array(
				'label'       => 'Yes / No',
				'icon'        => 'dashicons-yes-alt',
				'description' => 'Boolean toggle (true / false).',
				'settings'    => array(
					array( 'key' => 'default_value', 'label' => 'Enabled by default', 'type' => 'checkbox' ),
					array( 'key' => 'ui', 'label' => 'Switch style', 'type' => 'select', 'options' => array( 'checkbox' => 'Checkbox', 'switch' => 'Toggle' ) ),
					array( 'key' => 'on_text', 'label' => 'Text for "Yes"', 'type' => 'text', 'placeholder' => 'Yes' ),
					array( 'key' => 'off_text', 'label' => 'Text for "No"', 'type' => 'text', 'placeholder' => 'No' ),
				),
				'defaults'    => array(
					'default_value' => false,
					'ui'            => 'checkbox',
					'on_text'       => 'Yes',
					'off_text'      => 'No',
				),
			),
			'select' => array(
				'label'       => 'Select',
				'icon'        => 'dashicons-list-view',
				'description' => 'Dropdown list with single or multiple selection.',
				'settings'    => array(
					array( 'key' => 'choices', 'label' => 'Choices', 'type' => 'textarea', 'placeholder' => "red : Red\nblue : Blue\ngreen : Green", 'help' => 'Each line is one option in the "value : label" format. A value alone is allowed. Values must be unique.' ),
					array( 'key' => 'default_value', 'label' => 'Default value', 'type' => 'text', 'placeholder' => 'red', 'help' => 'Option key. For multiple selection, list keys separated by commas.' ),
					array( 'key' => 'placeholder', 'label' => 'Empty option', 'type' => 'text', 'placeholder' => '— Select —' ),
					array( 'key' => 'multiple', 'label' => 'Multiple selection', 'type' => 'checkbox', 'help' => 'Allows selecting multiple options (Ctrl/Cmd + click).' ),
					array( 'key' => 'return_format', 'label' => 'Return format', 'type' => 'select', 'options' => array( 'value' => 'Value (key)', 'label' => 'Label', 'both' => 'Array: value and label' ) ),
				),
				'defaults'    => array(
					'choices'       => '',
					'default_value' => '',
					'placeholder'   => '— Select —',
					'multiple'      => false,
					'return_format' => 'value',
				),
			),
			'radio' => array(
				'label'       => 'Radio buttons',
				'icon'        => 'dashicons-controls-dot',
				'description' => 'Choose one option from a list.',
				'settings'    => array(
					array( 'key' => 'choices', 'label' => 'Choices', 'type' => 'textarea', 'placeholder' => 'yes : Yes
no : No', 'help' => 'Each line is one option in the "value : label" format. A value alone is allowed.' ),
					array( 'key' => 'default_value', 'label' => 'Default value', 'type' => 'text', 'placeholder' => 'yes', 'help' => 'Option key.' ),
					array( 'key' => 'return_format', 'label' => 'Return format', 'type' => 'select', 'options' => array( 'value' => 'Value (key)', 'label' => 'Label', 'both' => 'Array: value and label' ) ),
					array( 'key' => 'layout', 'label' => 'Layout', 'type' => 'select', 'options' => array( 'inline' => 'Inline', 'column' => 'Stacked' ) ),
				),
				'defaults'    => array(
					'choices'       => '',
					'default_value' => '',
					'return_format' => 'value',
					'layout'        => 'inline',
				),
			),
			'checkbox' => array(
				'label'       => 'Checkboxes',
				'icon'        => 'dashicons-yes',
				'description' => 'A group of checkboxes with multiple selection.',
				'settings'    => array(
					array( 'key' => 'choices', 'label' => 'Choices', 'type' => 'textarea', 'placeholder' => "one : First\ntwo : Second", 'help' => 'Each line is one option in the "value : label" format. A value alone is allowed.' ),
					array( 'key' => 'default_value', 'label' => 'Checked by default', 'type' => 'text', 'placeholder' => 'one, two', 'help' => 'Option keys separated by commas.' ),
					array( 'key' => 'return_format', 'label' => 'Return format', 'type' => 'select', 'options' => array( 'value' => 'Values (keys)', 'label' => 'Labels', 'both' => 'Arrays: value and label' ) ),
					array( 'key' => 'layout', 'label' => 'Layout', 'type' => 'select', 'options' => array( 'inline' => 'Inline', 'column' => 'Stacked' ) ),
				),
				'defaults'    => array(
					'choices'       => '',
					'default_value' => '',
					'return_format' => 'value',
					'layout'        => 'inline',
				),
			),
			'wysiwyg' => array(
				'label'       => 'Visual editor',
				'icon'        => 'dashicons-editor-bold',
				'description' => 'HTML content in the WordPress visual editor (TinyMCE).',
				'settings'    => array(
					array( 'key' => 'default_value', 'label' => 'Default value', 'type' => 'textarea' ),
					array( 'key' => 'rows', 'label' => 'Height (rows)', 'type' => 'number', 'min' => 3, 'max' => 50, 'placeholder' => '10' ),
					array( 'key' => 'media_buttons', 'label' => 'Show the Add Media button', 'type' => 'checkbox' ),
					array( 'key' => 'format', 'label' => 'Output formatting', 'type' => 'select', 'options' => array( 'wpautop' => 'Auto paragraphs (wpautop)', 'raw' => 'No formatting (raw HTML)' ) ),
				),
				'defaults'    => array(
					'default_value' => '',
					'rows'          => 10,
					'media_buttons' => false,
					'format'        => 'wpautop',
				),
			),
			'image' => array(
				'label'       => 'Image',
				'icon'        => 'dashicons-format-image',
				'description' => 'A single image from the WordPress media library.',
				'settings'    => array(
					array( 'key' => 'return_format', 'label' => 'Return format', 'type' => 'select', 'options' => array( 'array' => 'Array (URL, ID, sizes...)', 'url' => 'Image URL', 'id' => 'Attachment ID' ) ),
					array( 'key' => 'preview_size', 'label' => 'Preview size in the admin', 'type' => 'select', 'options' => self::image_size_options() ),
					array( 'key' => 'library', 'label' => 'Library', 'type' => 'select', 'options' => array( 'all' => 'All images', 'uploaded' => 'Uploaded to post' ) ),
					array( 'key' => 'mime_types', 'label' => 'MIME types', 'type' => 'text', 'placeholder' => 'image/jpeg, image/png, image/webp', 'help' => 'Comma-separated. Leave empty for any images.' ),
					array( 'key' => 'min_width', 'label' => 'Min. width (px)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'min_height', 'label' => 'Min. height (px)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'max_width', 'label' => 'Max. width (px)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'max_height', 'label' => 'Max. height (px)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'min_size', 'label' => 'Min. size (KB)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'max_size', 'label' => 'Max. size (KB)', 'type' => 'number', 'min' => 0 ),
				),
				'defaults'    => array(
					'return_format' => 'array',
					'preview_size'  => 'medium',
					'library'       => 'all',
					'mime_types'    => '',
					'min_width'     => '',
					'min_height'    => '',
					'max_width'     => '',
					'max_height'    => '',
					'min_size'      => '',
					'max_size'      => '',
				),
			),
			'gallery' => array(
				'label'       => 'Gallery',
				'icon'        => 'dashicons-format-gallery',
				'description' => 'Multiple images from the media library.',
				'settings'    => array(
					array( 'key' => 'return_format', 'label' => 'Return format', 'type' => 'select', 'options' => array( 'array' => 'Array of images', 'url' => 'Array of URLs', 'id' => 'Array of IDs' ) ),
					array( 'key' => 'preview_size', 'label' => 'Preview size in the admin', 'type' => 'select', 'options' => self::image_size_options() ),
					array( 'key' => 'library', 'label' => 'Library', 'type' => 'select', 'options' => array( 'all' => 'All images', 'uploaded' => 'Uploaded to post' ) ),
					array( 'key' => 'mime_types', 'label' => 'MIME types', 'type' => 'text', 'placeholder' => 'image/jpeg, image/png, image/webp', 'help' => 'Comma-separated. Leave empty for any images.' ),
					array( 'key' => 'min_images', 'label' => 'Minimum images', 'type' => 'number', 'min' => 0, 'placeholder' => '0' ),
					array( 'key' => 'max_images', 'label' => 'Maximum images', 'type' => 'number', 'min' => 0, 'placeholder' => 'No limit' ),
					array( 'key' => 'min_width', 'label' => 'Min. width (px)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'min_height', 'label' => 'Min. height (px)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'max_width', 'label' => 'Max. width (px)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'max_height', 'label' => 'Max. height (px)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'min_size', 'label' => 'Min. size (KB)', 'type' => 'number', 'min' => 0 ),
					array( 'key' => 'max_size', 'label' => 'Max. size (KB)', 'type' => 'number', 'min' => 0 ),
				),
				'defaults'    => array(
					'return_format' => 'array',
					'preview_size'  => 'medium',
					'library'       => 'all',
					'mime_types'    => '',
					'min_images'    => '',
					'max_images'    => '',
					'min_width'     => '',
					'min_height'    => '',
					'max_width'     => '',
					'max_height'    => '',
					'min_size'      => '',
					'max_size'      => '',
				),
			),
			'file' => array(
				'label'       => 'File',
				'icon'        => 'dashicons-media-default',
				'description' => 'Any file or document from the media library (PDF, archive, image, etc.).',
				'settings'    => array(
					array( 'key' => 'return_format', 'label' => 'Return format', 'type' => 'select', 'options' => array( 'array' => 'Attachment array (URL, name, size...)', 'url' => 'File URL', 'id' => 'Attachment ID' ) ),
					array( 'key' => 'library', 'label' => 'Library', 'type' => 'select', 'options' => array( 'all' => 'All files', 'uploaded' => 'Uploaded to post' ) ),
					array( 'key' => 'mime_types', 'label' => 'MIME types', 'type' => 'text', 'placeholder' => 'application/pdf, image/jpeg', 'help' => 'Comma-separated. Supports the image/* pattern. Leave empty for any files.' ),
				),
				'defaults'    => array(
					'return_format' => 'array',
					'library'       => 'all',
					'mime_types'    => '',
				),
			),
			'link' => array(
				'label'       => 'Link',
				'icon'        => 'dashicons-admin-links',
				'description' => 'Composite link: URL, text, and open in a new tab.',
				'settings'    => array(
					array( 'key' => 'return_format', 'label' => 'Return format', 'type' => 'select', 'options' => array( 'array' => 'Array (url, title, target, rel)', 'url' => 'URL only' ) ),
					array( 'key' => 'placeholder', 'label' => 'URL placeholder', 'type' => 'text', 'placeholder' => 'https://example.com' ),
					array( 'key' => 'title_placeholder', 'label' => 'Text placeholder', 'type' => 'text', 'placeholder' => 'Link text' ),
				),
				'defaults'    => array(
					'return_format'     => 'array',
					'placeholder'       => '',
					'title_placeholder' => '',
				),
			),
			'repeater' => array(
				'label'           => 'Repeater',
				'icon'            => 'dashicons-controls-repeat',
				'description'     => 'A set of rows with subfields. Ideal for lists and the Elementor widget.',
				'supports_subfields' => true,
				'settings'        => array(
					array( 'key' => 'layout', 'label' => 'Admin layout', 'type' => 'select', 'options' => array( 'block' => 'Blocks', 'table' => 'Table', 'row' => 'Rows' ) ),
					array( 'key' => 'button_label', 'label' => 'Add button text', 'type' => 'text', 'placeholder' => 'Add row' ),
					array( 'key' => 'min', 'label' => 'Minimum rows', 'type' => 'number', 'min' => 0, 'placeholder' => '0' ),
					array( 'key' => 'max', 'label' => 'Maximum rows', 'type' => 'number', 'min' => 0, 'placeholder' => '0 — no limit' ),
				),
				'defaults'        => array(
					'layout'       => 'block',
					'button_label' => 'Add row',
					'min'          => 0,
					'max'          => 0,
				),
			),
			'group' => array(
				'label'           => 'Group',
				'icon'            => 'dashicons-screenoptions',
				'description'     => 'Logical grouping of subfields without a separate key in the database.',
				'supports_subfields' => true,
				'settings'        => array(
					array( 'key' => 'layout', 'label' => 'Admin layout', 'type' => 'select', 'options' => array( 'block' => 'Block', 'row' => 'Row', 'table' => 'Table' ) ),
				),
				'defaults'        => array(
					'layout' => 'block',
				),
			),
			'message' => array(
				'label'       => 'Message',
				'icon'        => 'dashicons-info',
				'description' => 'Informational block in the admin. Does not save a value.',
				'settings'    => array(
					array( 'key' => 'message', 'label' => 'Message text', 'type' => 'textarea', 'help' => 'HTML is allowed. Useful for editor instructions.' ),
				),
				'defaults'    => array(
					'message' => '',
				),
			),
			'tab' => array(
				'label'       => 'Tab',
				'icon'        => 'dashicons-table-row-after',
				'description' => 'Visually separates fields into tabs in the admin.',
				'settings'    => array(
					array( 'key' => 'placement', 'label' => 'Layout', 'type' => 'select', 'options' => array( 'top' => 'Above', 'left' => 'Left' ) ),
					array( 'key' => 'endpoint', 'label' => 'End tab group', 'type' => 'checkbox', 'help' => 'Following fields will be displayed outside the tabs.' ),
				),
				'defaults'    => array(
					'placement' => 'top',
					'endpoint'  => false,
				),
			),
		);

		return apply_filters( 'kitfields/field_types', $types );
	}

	/**
	 * Image size choices.
	 *
	 * @return array
	 */
	public static function image_size_options() {
		$sizes = array(
			'thumbnail'    => 'Thumbnail',
			'medium'       => 'Medium',
			'medium_large' => 'Medium Large',
			'large'        => 'Large',
			'full'         => 'Full',
		);
		foreach ( get_intermediate_image_sizes() as $size ) {
			if ( ! isset( $sizes[ $size ] ) && 'medium_large' !== $size ) {
				$sizes[ $size ] = $size;
			}
		}
		if ( ! isset( $sizes['1536x1536'] ) ) {
			$sizes['1536x1536'] = '1536×1536';
		}
		if ( ! isset( $sizes['2048x2048'] ) ) {
			$sizes['2048x2048'] = '2048×2048';
		}
		return $sizes;
	}

	/**
	 * Location rule parameters.
	 *
	 * @return array
	 */
	public static function location_params() {
		return array(
			'post_type'     => array(
				'label'      => 'Post type',
				'control'    => 'select',
				'options'    => 'post_types',
			),
			'post'          => array(
				'label'       => 'Post',
				'control'     => 'text',
				'placeholder' => 'Post ID',
			),
			'page_template' => array(
				'label'   => 'Page template',
				'control' => 'select',
				'options' => 'page_templates',
			),
			'post_taxonomy' => array(
				'label'   => 'Post has term',
				'control' => 'terms',
			),
			'taxonomy'      => array(
				'label'   => 'Taxonomy term',
				'control' => 'select',
				'options' => 'taxonomies',
			),
			'options_page'  => array(
				'label'   => 'Settings page',
				'control' => 'select',
				'options' => 'options_pages',
			),
			'user_role'     => array(
				'label'   => 'User role',
				'control' => 'select',
				'options' => 'roles',
			),
			'user'          => array(
				'label'       => 'User',
				'control'     => 'text',
				'placeholder' => 'User ID',
			),
		);
	}

	/**
	 * Get all field groups.
	 *
	 * @param bool $only_active Skip inactive groups.
	 * @return array
	 */
	public static function get_groups( $only_active = false ) {
		$groups = get_option( self::OPTION_GROUPS, array() );
		if ( ! is_array( $groups ) ) {
			return array();
		}
		if ( $only_active ) {
			foreach ( $groups as $key => $group ) {
				if ( empty( $group['active'] ) ) {
					unset( $groups[ $key ] );
				}
			}
		}
		return $groups;
	}

	/**
	 * Get one field group.
	 *
	 * @param string $key Group key.
	 * @return array|null
	 */
	public static function get_group( $key ) {
		$groups = self::get_groups();
		return isset( $groups[ $key ] ) ? $groups[ $key ] : null;
	}

	/**
	 * Save a field group.
	 *
	 * @param array $group Group.
	 */
	public static function save_group( $group ) {
		$groups               = self::get_groups();
		$groups[ $group['key'] ] = $group;
		update_option( self::OPTION_GROUPS, $groups, false );
		KitFields_Fields::reset_cache();
	}

	/**
	 * Delete a field group.
	 *
	 * @param string $key Group key.
	 */
	public static function delete_group( $key ) {
		$groups = self::get_groups();
		unset( $groups[ $key ] );
		update_option( self::OPTION_GROUPS, $groups, false );
		KitFields_Fields::reset_cache();
	}

	/**
	 * Registered custom post types (config).
	 *
	 * @return array
	 */
	public static function get_post_types() {
		$items = get_option( self::OPTION_POST_TYPES, array() );
		return is_array( $items ) ? $items : array();
	}

	/**
	 * Registered custom taxonomies (config).
	 *
	 * @return array
	 */
	public static function get_taxonomies() {
		$items = get_option( self::OPTION_TAXONOMIES, array() );
		return is_array( $items ) ? $items : array();
	}

	/**
	 * Options pages config.
	 *
	 * @return array
	 */
	public static function get_options_pages() {
		$items = get_option( self::OPTION_OPTIONS, array() );
		return is_array( $items ) ? $items : array();
	}

	/**
	 * Storage key for an option-page field.
	 *
	 * @param string $page_slug Options page slug.
	 * @param string $name      Field name.
	 * @return string
	 */
	public static function option_key( $page_slug, $name ) {
		return 'kitfields_opt_' . sanitize_key( $page_slug ) . '_' . $name;
	}

	/**
	 * Generate a unique key with prefix.
	 *
	 * @param string $prefix Prefix (field|group).
	 * @return string
	 */
	public static function generate_key( $prefix = 'field' ) {
		$chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
		do {
			$key = $prefix . '_';
			for ( $i = 0; $i < 13; $i++ ) {
				$key .= $chars[ wp_rand( 0, strlen( $chars ) - 1 ) ];
			}
			$exists = false;
			if ( 'group' === $prefix ) {
				$exists = null !== self::get_group( $key );
			} else {
				foreach ( self::get_groups() as $group ) {
					if ( false !== strpos( wp_json_encode( $group ), '"' . $key . '"' ) ) {
						$exists = true;
						break;
					}
				}
			}
		} while ( $exists );
		return $key;
	}

	/**
	 * Make a valid field name.
	 *
	 * @param string $name     Raw name.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public static function sanitize_field_name( $name, $fallback = '' ) {
		$name = strtolower( trim( (string) $name ) );
		$name = str_replace( '-', '_', $name );
		$name = preg_replace( '/[^a-z0-9_]/', '', $name );
		$name = trim( (string) $name, '_' );
		if ( '' === $name ) {
			$name = (string) $fallback;
		}
		if ( '' !== $name && preg_match( '/^[0-9]/', $name ) ) {
			$name = 'f_' . $name;
		}
		return substr( $name, 0, 64 );
	}

	/**
	 * Sanitize location rules array.
	 *
	 * @param mixed $input Raw groups of rules.
	 * @return array
	 */
	public static function sanitize_location( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}
		$params = self::location_params();
		$clean  = array();
		foreach ( $input as $rules ) {
			if ( ! is_array( $rules ) ) {
				continue;
			}
			$clean_rules = array();
			foreach ( $rules as $rule ) {
				if ( ! is_array( $rule ) ) {
					continue;
				}
				$param = isset( $rule['param'] ) ? sanitize_key( $rule['param'] ) : '';
				if ( ! isset( $params[ $param ] ) ) {
					continue;
				}
				$operator = ( isset( $rule['operator'] ) && '!=' === $rule['operator'] ) ? '!=' : '==';
				$value    = isset( $rule['value'] ) && is_scalar( $rule['value'] ) ? sanitize_text_field( (string) $rule['value'] ) : '';
				$value    = trim( $value );
				if ( '' === $value ) {
					continue;
				}
				if ( 'post_taxonomy' === $param ) {
					if ( ! preg_match( '/^[a-z0-9_\-]+:[0-9]+$/i', $value ) ) {
						continue;
					}
				}
				if ( in_array( $param, array( 'post', 'user' ), true ) ) {
					$value = (string) absint( $value );
					if ( '0' === $value ) {
						continue;
					}
				}
				if ( in_array( $param, array( 'post_type', 'page_template', 'taxonomy', 'options_page', 'user_role' ), true ) ) {
					$value = sanitize_text_field( $value );
				}
				$clean_rules[] = array(
					'param'    => $param,
					'operator' => $operator,
					'value'    => $value,
				);
			}
			if ( ! empty( $clean_rules ) ) {
				$clean[] = $clean_rules;
			}
		}
		return $clean;
	}

	/**
	 * Sanitize a field group coming from the builder or import.
	 *
	 * @param array  $input       Raw group.
	 * @param array  $other_names Top-level names already used by other groups.
	 * @param bool   $renamed     Set to true if duplicate names were renamed.
	 * @return array
	 */
	public static function sanitize_group( $input, $other_names = array(), &$renamed = false ) {
		$input   = is_array( $input ) ? $input : array();
		$key     = isset( $input['key'] ) ? sanitize_key( $input['key'] ) : '';
		if ( '' === $key || 0 !== strpos( $key, 'group_' ) ) {
			$key = self::generate_key( 'group' );
		}
		$types   = self::field_types();
		$used    = array();
		foreach ( $other_names as $name ) {
			$used[ $name ] = true;
		}
		$seen_keys = array();
		$renamed   = false;
		$fields    = isset( $input['fields'] ) && is_array( $input['fields'] ) ? $input['fields'] : array();

		$group = array(
			'key'         => $key,
			'title'       => isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '',
			'description' => isset( $input['description'] ) ? sanitize_textarea_field( $input['description'] ) : '',
			'active'      => ! empty( $input['active'] ),
			'location'    => self::sanitize_location( isset( $input['location'] ) ? $input['location'] : array() ),
			'exclude'     => self::sanitize_location( isset( $input['exclude'] ) ? $input['exclude'] : array() ),
			'fields'      => self::sanitize_field_list( $fields, true, $key, $used, $seen_keys, $renamed, 0, $types ),
			'modified'    => time(),
		);
		if ( '' === $group['title'] ) {
			$group['title'] = 'Untitled';
		}
		return $group;
	}

	/**
	 * Recursively sanitize a list of fields.
	 *
	 * @param array  $fields      Raw fields.
	 * @param bool   $top_level   Top level flag.
	 * @param string $group_key   Group key.
	 * @param array  $used_names  Used top-level names (by reference).
	 * @param array  $seen_keys   Used field keys (by reference).
	 * @param bool   $renamed     Renamed flag (by reference).
	 * @param int    $depth       Nesting depth.
	 * @param array  $types       Type definitions.
	 * @return array
	 */
	private static function sanitize_field_list( $fields, $top_level, $group_key, &$used_names, &$seen_keys, &$renamed, $depth, $types ) {
		$clean     = array();
		$local     = array();
		$no_layout = array( 'tab', 'message' );

		foreach ( $fields as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$type = isset( $raw['type'] ) ? sanitize_key( $raw['type'] ) : 'text';
			if ( ! isset( $types[ $type ] ) ) {
				$type = 'text';
			}
			// Tabs and messages cannot be nested inside repeaters/groups.
			if ( $depth > 0 && in_array( $type, $no_layout, true ) ) {
				continue;
			}

			$key = isset( $raw['key'] ) ? sanitize_key( $raw['key'] ) : '';
			if ( '' === $key || 0 !== strpos( $key, 'field_' ) || isset( $seen_keys[ $key ] ) ) {
				$key = self::generate_key( 'field' );
			}
			$seen_keys[ $key ] = true;

			$label = isset( $raw['label'] ) ? sanitize_text_field( $raw['label'] ) : '';
			if ( '' === $label ) {
				if ( 'tab' === $type ) {
					$label = 'Tab';
				} elseif ( 'message' === $type ) {
					$label = 'Message';
				} else {
					$label = 'Field';
				}
			}

			$raw_name = isset( $raw['name'] ) && is_scalar( $raw['name'] ) ? (string) $raw['name'] : '';
			$name     = '';
			if ( ! in_array( $type, $no_layout, true ) ) {
				$name = self::sanitize_field_name( $raw_name, '' );
				if ( '' === $name ) {
					$fallback = self::sanitize_field_name( $label, '' );
					$name     = '' !== $fallback ? $fallback : $key;
				}
				if ( $top_level ) {
					if ( isset( $used_names[ $name ] ) ) {
						$base = $name;
						$i    = 2;
						while ( isset( $used_names[ $name ] ) ) {
							$name = $base . '_' . $i;
							$i++;
						}
						$renamed = true;
					}
					$used_names[ $name ] = true;
				} else {
					if ( isset( $local[ $name ] ) ) {
						$base = $name;
						$i    = 2;
						while ( isset( $local[ $name ] ) ) {
							$name = $base . '_' . $i;
							$i++;
						}
						$renamed = true;
					}
					$local[ $name ] = true;
				}
			}

			$field = array(
				'key'          => $key,
				'name'         => $name,
				'label'        => $label,
				'type'         => $type,
				'instructions' => isset( $raw['instructions'] ) ? sanitize_textarea_field( $raw['instructions'] ) : '',
				'required'     => ! empty( $raw['required'] ),
				'wrapper_width'=> isset( $raw['wrapper_width'] ) ? max( 5, min( 100, absint( $raw['wrapper_width'] ) ) ) : 100,
			);
			if ( empty( $field['wrapper_width'] ) ) {
				$field['wrapper_width'] = 100;
			}

			$defaults = isset( $types[ $type ]['defaults'] ) ? $types[ $type ]['defaults'] : array();
			$settings = isset( $types[ $type ]['settings'] ) ? $types[ $type ]['settings'] : array();
			$raw      = wp_parse_args( $raw, $defaults );

			foreach ( $settings as $setting ) {
				$skey = $setting['key'];
				$val  = isset( $raw[ $skey ] ) ? $raw[ $skey ] : ( isset( $defaults[ $skey ] ) ? $defaults[ $skey ] : '' );
				$stype = isset( $setting['type'] ) ? $setting['type'] : 'text';

				switch ( $stype ) {
					case 'checkbox':
						$field[ $skey ] = ! empty( $val );
						break;
					case 'number':
						if ( '' === $val || null === $val || ! is_numeric( $val ) ) {
							$field[ $skey ] = '';
						} else {
							$num = 0 + $val;
							if ( isset( $setting['min'] ) && '' !== $setting['min'] && $num < $setting['min'] ) {
								$num = $setting['min'];
							}
							if ( isset( $setting['max'] ) && '' !== $setting['max'] && $num > $setting['max'] ) {
								$num = $setting['max'];
							}
							$field[ $skey ] = ( floor( $num ) == $num ) ? (int) $num : $num; // phpcs:ignore Universal.Operators.StrictComparisons
						}
						break;
					case 'select':
						$options = isset( $setting['options'] ) ? $setting['options'] : array();
						$val     = is_scalar( $val ) ? (string) $val : '';
						if ( ! array_key_exists( $val, $options ) ) {
							$keys = array_keys( $options );
							$val  = isset( $keys[0] ) ? (string) $keys[0] : '';
						}
						$field[ $skey ] = $val;
						break;
					case 'textarea':
						$val = is_scalar( $val ) ? (string) $val : '';
						if ( 'message' === $skey ) {
							$field[ $skey ] = wp_kses_post( $val );
						} elseif ( 'default_value' === $skey ) {
							$field[ $skey ] = sanitize_textarea_field( $val );
						} else {
							$field[ $skey ] = sanitize_textarea_field( $val );
						}
						break;
					default:
						$val = is_scalar( $val ) ? (string) $val : '';
						if ( 'message' === $skey ) {
							$field[ $skey ] = wp_kses_post( $val );
						} elseif ( 'default_value' === $skey && 'number' === $type ) {
							$field[ $skey ] = is_numeric( $val ) ? (string) ( 0 + $val ) : '';
						} else {
							$field[ $skey ] = sanitize_text_field( $val );
						}
						break;
				}
			}

			// Normalize type-specific values.
			if ( 'date' === $type ) {
				$field['display_format'] = self::sanitize_date_format( $field['display_format'], 'd/m/Y' );
				$field['return_format']  = self::sanitize_date_format( $field['return_format'], 'd/m/Y' );
				$field['first_day']      = (string) max( 0, min( 6, absint( $field['first_day'] ) ) );
				if ( '' === $field['placeholder'] ) {
					$field['placeholder'] = $field['display_format'];
				}
			}
			if ( 'number' === $type && '' === $field['default_value'] ) {
				$field['default_value'] = '';
			}
			if ( in_array( $type, array( 'image', 'gallery' ), true ) ) {
				$field['return_format'] = in_array( $field['return_format'], array( 'array', 'url', 'id' ), true ) ? $field['return_format'] : 'array';
				$field['library']       = in_array( $field['library'], array( 'all', 'uploaded' ), true ) ? $field['library'] : 'all';
				$field['preview_size']  = $field['preview_size'] ? $field['preview_size'] : 'medium';
				if ( ! array_key_exists( $field['preview_size'], self::image_size_options() ) ) {
					$field['preview_size'] = 'medium';
				}
			}
			if ( 'gallery' === $type ) {
				if ( '' !== $field['min_images'] && '' !== $field['max_images'] && (int) $field['max_images'] > 0 && (int) $field['max_images'] < (int) $field['min_images'] ) {
					$field['max_images'] = $field['min_images'];
				}
			}
			if ( 'repeater' === $type ) {
				$field['layout']       = in_array( $field['layout'], array( 'table', 'block', 'row' ), true ) ? $field['layout'] : 'block';
				$field['button_label'] = '' !== $field['button_label'] ? $field['button_label'] : 'Add row';
				$field['min']          = max( 0, absint( $field['min'] ) );
				$field['max']          = max( 0, absint( $field['max'] ) );
				if ( $field['max'] > 0 && $field['max'] < $field['min'] ) {
					$field['max'] = $field['min'];
				}
			}
			if ( 'group' === $type ) {
				$field['layout'] = in_array( $field['layout'], array( 'table', 'block', 'row' ), true ) ? $field['layout'] : 'block';
			}
			if ( 'tab' === $type ) {
				$field['placement'] = in_array( $field['placement'], array( 'top', 'left' ), true ) ? $field['placement'] : 'top';
				$field['endpoint']  = ! empty( $field['endpoint'] );
			}
			if ( in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ) {
				$field['choices']       = self::sanitize_choices_text( $field['choices'] );
				$field['return_format'] = in_array( $field['return_format'], array( 'value', 'label', 'both' ), true ) ? $field['return_format'] : 'value';
				if ( 'select' === $type ) {
					$field['multiple']      = ! empty( $field['multiple'] );
					$field['placeholder']   = '' !== $field['placeholder'] ? $field['placeholder'] : '— Select —';
				} else {
					$field['layout'] = in_array( $field['layout'], array( 'inline', 'column' ), true ) ? $field['layout'] : 'inline';
				}
			}
			if ( 'true_false' === $type ) {
				$field['ui']      = in_array( $field['ui'], array( 'checkbox', 'switch' ), true ) ? $field['ui'] : 'checkbox';
				$field['on_text'] = '' !== $field['on_text'] ? $field['on_text'] : 'Yes';
				$field['off_text'] = '' !== $field['off_text'] ? $field['off_text'] : 'No';
			}
			if ( 'file' === $type ) {
				$field['return_format'] = in_array( $field['return_format'], array( 'array', 'url', 'id' ), true ) ? $field['return_format'] : 'array';
				$field['library']       = in_array( $field['library'], array( 'all', 'uploaded' ), true ) ? $field['library'] : 'all';
			}
			if ( 'link' === $type ) {
				$field['return_format'] = in_array( $field['return_format'], array( 'array', 'url' ), true ) ? $field['return_format'] : 'array';
			}
			if ( 'wysiwyg' === $type ) {
				$field['rows']          = max( 3, min( 50, absint( $field['rows'] ) ) );
				$field['media_buttons'] = ! empty( $field['media_buttons'] );
				$field['format']        = in_array( $field['format'], array( 'wpautop', 'raw' ), true ) ? $field['format'] : 'wpautop';
			}
			if ( 'color' === $type ) {
				if ( '' !== $field['default_value'] ) {
					$field['default_value'] = self::sanitize_color( $field['default_value'] );
				}
				if ( '' === $field['placeholder'] ) {
					$field['placeholder'] = '#2271b1';
				}
			}
			if ( 'email' === $type && '' !== $field['default_value'] ) {
				$field['default_value'] = sanitize_email( $field['default_value'] );
			}
			if ( 'url' === $type && '' !== $field['default_value'] ) {
				$field['default_value'] = esc_url_raw( $field['default_value'] );
			}
			if ( 'image' === $type || 'gallery' === $type ) {
				$field['mime_types'] = isset( $field['mime_types'] ) ? sanitize_text_field( $field['mime_types'] ) : '';
			}

			if ( ! in_array( $type, array( 'tab', 'message' ), true ) ) {
				$conditional = self::sanitize_conditional_logic( isset( $raw['conditional_logic'] ) ? $raw['conditional_logic'] : array() );
				if ( ! empty( $conditional ) ) {
					$field['conditional_logic'] = $conditional;
				}
			}

			if ( ! empty( $types[ $type ]['supports_subfields'] ) ) {
				$subs = isset( $raw['sub_fields'] ) && is_array( $raw['sub_fields'] ) ? $raw['sub_fields'] : array();
				$field['sub_fields'] = self::sanitize_field_list( $subs, false, $group_key, $used_names, $seen_keys, $renamed, $depth + 1, $types );
			}

			$clean[] = $field;
		}

		return $clean;
	}

	/**
	 * Sanitize a date format string.
	 *
	 * @param string $format   Raw format.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public static function sanitize_date_format( $format, $fallback = 'd/m/Y' ) {
		$format = trim( (string) $format );
		$format = preg_replace( '/[^dDjlNSwzFmMntYyU\/\-.,: ]/', '', $format );
		if ( '' === $format ) {
			$format = $fallback;
		}
		return $format;
	}

	/**
	 * Collect top-level field names used by all groups except one.
	 *
	 * @param string $exclude_group Group key to exclude.
	 * @return array
	 */
	public static function used_field_names( $exclude_group = '' ) {
		$names = array();
		foreach ( self::get_groups() as $gkey => $group ) {
			if ( $gkey === $exclude_group ) {
				continue;
			}
			if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				if ( ! empty( $field['name'] ) && ! in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
					$names[] = $field['name'];
				}
			}
		}
		return $names;
	}

	/**
	 * Sanitize post type config.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize_post_type( $input ) {
		$input = is_array( $input ) ? $input : array();
		$supports_all = array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'page-attributes', 'author', 'comments', 'revisions', 'trackbacks' );
		$supports     = array();
		if ( isset( $input['supports'] ) && is_array( $input['supports'] ) ) {
			foreach ( $input['supports'] as $s ) {
				$s = sanitize_key( $s );
				if ( in_array( $s, $supports_all, true ) ) {
					$supports[] = $s;
				}
			}
		}
		if ( empty( $supports ) ) {
			$supports = array( 'title', 'editor' );
		}
		$taxonomies = array();
		if ( isset( $input['taxonomies'] ) && is_array( $input['taxonomies'] ) ) {
			foreach ( $input['taxonomies'] as $t ) {
				$t = sanitize_key( $t );
				if ( $t ) {
					$taxonomies[] = $t;
				}
			}
		}
		$position = isset( $input['menu_position'] ) && '' !== $input['menu_position'] && is_numeric( $input['menu_position'] ) ? (int) $input['menu_position'] : null;
		$icon     = isset( $input['menu_icon'] ) ? trim( sanitize_text_field( $input['menu_icon'] ) ) : '';
		if ( '' === $icon ) {
			$icon = 'dashicons-admin-post';
		}

		return array(
			'slug'          => isset( $input['slug'] ) ? substr( sanitize_key( $input['slug'] ), 0, 20 ) : '',
			'singular'      => isset( $input['singular'] ) ? sanitize_text_field( $input['singular'] ) : '',
			'plural'        => isset( $input['plural'] ) ? sanitize_text_field( $input['plural'] ) : '',
			'public'        => ! empty( $input['public'] ),
			'has_archive'   => ! empty( $input['has_archive'] ),
			'archive_slug'  => isset( $input['archive_slug'] ) ? sanitize_title( $input['archive_slug'] ) : '',
			'hierarchical'  => ! empty( $input['hierarchical'] ),
			'show_in_rest'  => ! empty( $input['show_in_rest'] ),
			'show_in_menu'  => ! empty( $input['show_in_menu'] ),
			'menu_icon'     => $icon,
			'menu_position' => $position,
			'supports'      => array_values( array_unique( $supports ) ),
			'taxonomies'    => array_values( array_unique( $taxonomies ) ),
			'rewrite'       => ! empty( $input['rewrite'] ),
			'rewrite_slug'  => isset( $input['rewrite_slug'] ) ? sanitize_title( $input['rewrite_slug'] ) : '',
		);
	}

	/**
	 * Sanitize taxonomy config.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize_taxonomy( $input ) {
		$input = is_array( $input ) ? $input : array();
		$types = array();
		if ( isset( $input['object_types'] ) && is_array( $input['object_types'] ) ) {
			foreach ( $input['object_types'] as $t ) {
				$t = sanitize_key( $t );
				if ( $t ) {
					$types[] = $t;
				}
			}
		}
		return array(
			'slug'              => isset( $input['slug'] ) ? substr( sanitize_key( $input['slug'] ), 0, 32 ) : '',
			'singular'          => isset( $input['singular'] ) ? sanitize_text_field( $input['singular'] ) : '',
			'plural'            => isset( $input['plural'] ) ? sanitize_text_field( $input['plural'] ) : '',
			'object_types'      => array_values( array_unique( $types ) ),
			'hierarchical'      => ! empty( $input['hierarchical'] ),
			'public'            => ! empty( $input['public'] ),
			'show_in_rest'      => ! empty( $input['show_in_rest'] ),
			'show_admin_column' => ! empty( $input['show_admin_column'] ),
			'rewrite'           => ! empty( $input['rewrite'] ),
			'rewrite_slug'      => isset( $input['rewrite_slug'] ) ? sanitize_title( $input['rewrite_slug'] ) : '',
			'description'       => isset( $input['description'] ) ? sanitize_textarea_field( $input['description'] ) : '',
		);
	}

	/**
	 * Sanitize options page config.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize_options_page( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$position = isset( $input['position'] ) && '' !== $input['position'] && is_numeric( $input['position'] ) ? (int) $input['position'] : null;
		$icon     = isset( $input['icon'] ) ? trim( sanitize_text_field( $input['icon'] ) ) : '';
		if ( '' === $icon ) {
			$icon = 'dashicons-admin-generic';
		}
		$capability = isset( $input['capability'] ) ? sanitize_key( $input['capability'] ) : 'manage_options';
		if ( '' === $capability ) {
			$capability = 'manage_options';
		}
		return array(
			'slug'        => isset( $input['slug'] ) ? sanitize_title( $input['slug'] ) : '',
			'page_title'  => isset( $input['page_title'] ) ? sanitize_text_field( $input['page_title'] ) : '',
			'menu_title'  => isset( $input['menu_title'] ) ? sanitize_text_field( $input['menu_title'] ) : '',
			'capability'  => $capability,
			'icon'        => $icon,
			'position'    => $position,
			'parent'      => isset( $input['parent'] ) ? sanitize_title( $input['parent'] ) : '',
			'redirect'    => ! empty( $input['redirect'] ),
			'description' => isset( $input['description'] ) ? sanitize_textarea_field( $input['description'] ) : '',
		);
	}

	/**
	 * Human readable location description for a group.
	 *
	 * @param array $group Group.
	 * @return string
	 */
	public static function describe_location( $group ) {
		if ( empty( $group['location'] ) ) {
			return 'Not set — fields are not displayed anywhere';
		}
		$parts = array();
		foreach ( $group['location'] as $rules ) {
			$rule_texts = array();
			foreach ( $rules as $rule ) {
				$rule_texts[] = self::describe_rule( $rule );
			}
			$parts[] = implode( ' AND ', $rule_texts );
		}
		$text = implode( ' OR ', $parts );
		if ( ! empty( $group['exclude'] ) ) {
			$ex = array();
			foreach ( $group['exclude'] as $rules ) {
				$rule_texts = array();
				foreach ( $rules as $rule ) {
					$rule_texts[] = self::describe_rule( $rule );
				}
				$ex[] = implode( ' AND ', $rule_texts );
			}
			$text .= ' · Exclude: ' . implode( ' OR ', $ex );
		}
		return $text;
	}

	/**
	 * Human readable single rule.
	 *
	 * @param array $rule Rule.
	 * @return string
	 */
	public static function describe_rule( $rule ) {
		$params = self::location_params();
		$label  = isset( $params[ $rule['param'] ]['label'] ) ? $params[ $rule['param'] ]['label'] : $rule['param'];
		$op     = ( '!=' === $rule['operator'] ) ? 'not equal' : 'equals';
		$value  = $rule['value'];
		$param  = $rule['param'];

		if ( 'post_type' === $param ) {
			$obj   = get_post_type_object( $value );
			$value = $obj ? $obj->labels->singular_name : $value;
		} elseif ( 'post' === $param ) {
			$title = get_the_title( (int) $value );
			$value = '#' . $value . ( $title ? ' «' . $title . '»' : '' );
		} elseif ( 'page_template' === $param ) {
			$value = ( 'default' === $value ) ? 'Default template' : $value;
		} elseif ( 'post_taxonomy' === $param ) {
			$bits = explode( ':', $value, 2 );
			$tax  = get_taxonomy( $bits[0] );
			$term = get_term( (int) $bits[1], $bits[0] );
			$value = ( $tax ? $tax->labels->singular_name : $bits[0] ) . ': ' . ( $term && ! is_wp_error( $term ) ? $term->name : '#' . $bits[1] );
		} elseif ( 'taxonomy' === $param ) {
			$tax   = get_taxonomy( $value );
			$value = $tax ? $tax->labels->singular_name : $value;
		} elseif ( 'options_page' === $param ) {
			$pages = self::get_options_pages();
			$value = isset( $pages[ $value ]['page_title'] ) ? $pages[ $value ]['page_title'] . ' (' . $value . ')' : $value;
		} elseif ( 'user_role' === $param ) {
			$role  = wp_roles()->get_role( $value );
			$names = wp_roles()->get_names();
			$value = isset( $names[ $value ] ) ? translate_user_role( $names[ $value ] ) : $value;
			unset( $role );
		} elseif ( 'user' === $param ) {
			$user  = get_userdata( (int) $value );
			$value = '#' . $value . ( $user ? ' ' . $user->user_login : '' );
		}

		return $label . ' ' . $op . ' «' . $value . '»';
	}

	/**
	 * Parse choice definitions from a textarea (one "value : label" per line).
	 *
	 * @param mixed $raw Raw choices text or array.
	 * @return array value => label
	 */
	public static function parse_choices( $raw ) {
		if ( is_array( $raw ) ) {
			return $raw;
		}
		$raw     = (string) $raw;
		$lines   = preg_split( '/\r\n|\r|\n/', $raw );
		$choices = array();
		if ( ! is_array( $lines ) ) {
			return $choices;
		}
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$colon = strpos( $line, ':' );
			$pipe  = strpos( $line, '|' );
			$pos   = false;
			if ( false !== $colon && false !== $pipe ) {
				$pos = min( $colon, $pipe );
			} elseif ( false !== $colon ) {
				$pos = $colon;
			} elseif ( false !== $pipe ) {
				$pos = $pipe;
			}
			if ( false === $pos ) {
				$value = $line;
				$label = $line;
			} else {
				$value = trim( substr( $line, 0, $pos ) );
				$label = trim( substr( $line, $pos + 1 ) );
			}
			if ( '' === $value ) {
				continue;
			}
			if ( '' === $label ) {
				$label = $value;
			}
			$choices[ sanitize_text_field( $value ) ] = sanitize_text_field( $label );
		}
		return $choices;
	}

	/**
	 * Normalize the choices textarea into clean "value : label" lines.
	 *
	 * @param mixed $raw Raw choices.
	 * @return string
	 */
	public static function sanitize_choices_text( $raw ) {
		$choices = self::parse_choices( is_scalar( $raw ) ? (string) $raw : '' );
		$lines   = array();
		foreach ( $choices as $value => $label ) {
			$lines[] = $value . ' : ' . $label;
		}
		return implode( "\n", $lines );
	}

	/**
	 * Sanitize a HEX color. Supports #RGB, #RRGGBB and #RRGGBBAA.
	 *
	 * @param mixed $color Raw color.
	 * @return string Lowercase HEX with leading # or empty string.
	 */
	public static function sanitize_color( $color ) {
		if ( ! is_scalar( $color ) ) {
			return '';
		}
		$color = trim( (string) $color );
		if ( '' === $color ) {
			return '';
		}
		if ( '#' !== substr( $color, 0, 1 ) ) {
			$color = '#' . $color;
		}
		if ( preg_match( '/^#([0-9a-fA-F]{3})$/', $color, $m ) ) {
			return '#' . strtolower( $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2] );
		}
		if ( preg_match( '/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color, $m ) ) {
			return '#' . strtolower( $m[1] );
		}
		return '';
	}

	/**
	 * Sanitize field conditional logic: OR of AND-groups.
	 *
	 * @param mixed $input Raw rules.
	 * @return array
	 */
	public static function sanitize_conditional_logic( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}
		$allowed = array( '==', '!=', '>', '<', '>=', '<=', 'contains', 'not_contains', 'empty', 'not_empty', 'checked', 'unchecked' );
		$no_val  = array( 'empty', 'not_empty', 'checked', 'unchecked' );
		$clean   = array();
		foreach ( $input as $group ) {
			if ( ! is_array( $group ) ) {
				continue;
			}
			$rules = array();
			foreach ( $group as $rule ) {
				if ( ! is_array( $rule ) ) {
					continue;
				}
				$field = isset( $rule['field'] ) && is_scalar( $rule['field'] ) ? sanitize_key( (string) $rule['field'] ) : '';
				if ( '' === $field ) {
					continue;
				}
				$operator = isset( $rule['operator'] ) && is_scalar( $rule['operator'] ) ? (string) $rule['operator'] : '==';
				if ( ! in_array( $operator, $allowed, true ) ) {
					$operator = '==';
				}
				$value = isset( $rule['value'] ) && is_scalar( $rule['value'] ) ? sanitize_text_field( (string) $rule['value'] ) : '';
				if ( in_array( $operator, $no_val, true ) ) {
					$value = '';
				}
				$rules[] = array(
					'field'    => $field,
					'operator' => $operator,
					'value'    => $value,
				);
				if ( count( $rules ) >= 20 ) {
					break;
				}
			}
			if ( ! empty( $rules ) ) {
				$clean[] = $rules;
			}
			if ( count( $clean ) >= 10 ) {
				break;
			}
		}
		return $clean;
	}

	/**
	 * Build export data array.
	 *
	 * @return array
	 */
	public static function export_data() {
		return array(
			'plugin'        => 'kitfields',
			'version'       => defined( 'KITFIELDS_VERSION' ) ? KITFIELDS_VERSION : '1.0.2_eng',
			'exported_at'   => gmdate( 'c' ),
			'groups'        => self::get_groups(),
			'post_types'    => self::get_post_types(),
			'taxonomies'    => self::get_taxonomies(),
			'options_pages' => self::get_options_pages(),
		);
	}

	/**
	 * Import decoded export data.
	 *
	 * @param mixed $data    Decoded export JSON array.
	 * @param bool  $replace Replace all existing config instead of merging.
	 * @return array|WP_Error Counts on success.
	 */
	public static function import_payload( $data, $replace = false ) {
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'kitfields_import_json', __( 'Invalid JSON. Check the file or text format.', 'kitfields' ) );
		}
		$payload = ( isset( $data['data'] ) && is_array( $data['data'] ) ) ? $data['data'] : $data;
		if ( ! isset( $payload['groups'] ) && ! isset( $payload['post_types'] ) && ! isset( $payload['taxonomies'] ) && ! isset( $payload['options_pages'] ) ) {
			return new WP_Error( 'kitfields_import_empty', __( 'No KitFields data found in the JSON.', 'kitfields' ) );
		}

		$reserved_pt  = array( 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'action', 'author', 'order', 'theme', 'theme_options', 'calendar', 'custom_css', 'customize_changeset', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_global_styles', 'wp_font_family', 'wp_font_face' );
		$reserved_tax = array( 'category', 'post_tag', 'nav_menu', 'link_category', 'post_format', 'wp_theme', 'wp_template_part_area', 'wp_pattern_category' );
		$counts       = array(
			'groups'        => 0,
			'post_types'    => 0,
			'taxonomies'    => 0,
			'options_pages' => 0,
			'skipped'       => 0,
		);

		// Groups.
		$imported_groups = array();
		$raw_groups      = ( isset( $payload['groups'] ) && is_array( $payload['groups'] ) ) ? $payload['groups'] : array();
		foreach ( $raw_groups as $raw_group ) {
			if ( ! is_array( $raw_group ) ) {
				$counts['skipped']++;
				continue;
			}
			$key = isset( $raw_group['key'] ) ? sanitize_key( $raw_group['key'] ) : '';
			if ( '' === $key || 0 !== strpos( $key, 'group_' ) ) {
				$key = self::generate_key( 'group' );
			}
			$raw_group['key']        = $key;
			$imported_groups[ $key ] = $raw_group;
		}
		$existing_groups = $replace ? array() : self::get_groups();
		$other_names     = array();
		foreach ( $existing_groups as $gkey => $eg ) {
			if ( isset( $imported_groups[ $gkey ] ) ) {
				continue;
			}
			if ( ! empty( $eg['fields'] ) ) {
				foreach ( $eg['fields'] as $f ) {
					if ( ! empty( $f['name'] ) && ! in_array( $f['type'], array( 'tab', 'message' ), true ) ) {
						$other_names[] = $f['name'];
					}
				}
			}
		}
		$final_groups = $existing_groups;
		foreach ( $imported_groups as $key => $raw_group ) {
			$renamed               = false;
			$group                 = self::sanitize_group( $raw_group, $other_names, $renamed );
			$group['key']          = $key;
			foreach ( $group['fields'] as $f ) {
				if ( ! empty( $f['name'] ) && ! in_array( $f['type'], array( 'tab', 'message' ), true ) ) {
					$other_names[] = $f['name'];
				}
			}
			$final_groups[ $key ] = $group;
			$counts['groups']++;
		}
		update_option( self::OPTION_GROUPS, $final_groups, false );

		// Post types.
		$existing_pt = $replace ? array() : self::get_post_types();
		$raw_pt      = ( isset( $payload['post_types'] ) && is_array( $payload['post_types'] ) ) ? $payload['post_types'] : array();
		foreach ( $raw_pt as $raw ) {
			if ( ! is_array( $raw ) ) {
				$counts['skipped']++;
				continue;
			}
			$cfg  = self::sanitize_post_type( $raw );
			$slug = $cfg['slug'];
			if ( '' === $slug || in_array( $slug, $reserved_pt, true ) || ! preg_match( '/^[a-z0-9_\-]{1,20}$/', $slug ) ) {
				$counts['skipped']++;
				continue;
			}
			$cfg['slug'] = $slug;
			if ( '' === $cfg['singular'] ) {
				$cfg['singular'] = $slug;
			}
			if ( '' === $cfg['plural'] ) {
				$cfg['plural'] = $cfg['singular'];
			}
			$existing_pt[ $slug ] = $cfg;
			$counts['post_types']++;
		}
		update_option( self::OPTION_POST_TYPES, $existing_pt, false );

		// Taxonomies.
		$existing_tax = $replace ? array() : self::get_taxonomies();
		$raw_tax      = ( isset( $payload['taxonomies'] ) && is_array( $payload['taxonomies'] ) ) ? $payload['taxonomies'] : array();
		foreach ( $raw_tax as $raw ) {
			if ( ! is_array( $raw ) ) {
				$counts['skipped']++;
				continue;
			}
			$cfg  = self::sanitize_taxonomy( $raw );
			$slug = $cfg['slug'];
			if ( '' === $slug || in_array( $slug, $reserved_tax, true ) || ! preg_match( '/^[a-z0-9_\-]{1,32}$/', $slug ) ) {
				$counts['skipped']++;
				continue;
			}
			$cfg['slug'] = $slug;
			if ( '' === $cfg['singular'] ) {
				$cfg['singular'] = $slug;
			}
			if ( '' === $cfg['plural'] ) {
				$cfg['plural'] = $cfg['singular'];
			}
			if ( empty( $cfg['object_types'] ) ) {
				$cfg['object_types'] = array( 'post' );
			}
			$existing_tax[ $slug ] = $cfg;
			$counts['taxonomies']++;
		}
		update_option( self::OPTION_TAXONOMIES, $existing_tax, false );

		// Options pages.
		$existing_opt = $replace ? array() : self::get_options_pages();
		$raw_opt      = ( isset( $payload['options_pages'] ) && is_array( $payload['options_pages'] ) ) ? $payload['options_pages'] : array();
		foreach ( $raw_opt as $raw ) {
			if ( ! is_array( $raw ) ) {
				$counts['skipped']++;
				continue;
			}
			$cfg  = self::sanitize_options_page( $raw );
			$slug = isset( $raw['slug'] ) ? strtolower( trim( (string) $raw['slug'] ) ) : '';
			if ( '' === $slug || in_array( $slug, KitFields_Options_Pages::RESERVED_SLUGS, true ) || ! preg_match( '/^[a-z0-9][a-z0-9_-]*$/', $slug ) ) {
				$counts['skipped']++;
				continue;
			}
			$cfg['slug'] = $slug;
			if ( empty( $cfg['page_title'] ) ) {
				$cfg['page_title'] = $slug;
			}
			if ( empty( $cfg['menu_title'] ) ) {
				$cfg['menu_title'] = $cfg['page_title'];
			}
			$existing_opt[ $slug ] = $cfg;
			$counts['options_pages']++;
		}
		update_option( self::OPTION_OPTIONS, $existing_opt, false );
		update_option( self::OPTION_FLUSH, 1, false );
		KitFields_Fields::reset_cache();
		do_action( 'kitfields/imported', $counts, $replace );
		return $counts;
	}
}
