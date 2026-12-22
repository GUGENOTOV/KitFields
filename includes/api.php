<?php
/**
 * Public template API.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get a field value.
 *
 * @param string $selector Field name, key or dotted path (group.subfield).
 * @param mixed  $post_id  Post ID, 'option', 'options:slug', 'term_ID', 'user_ID' or object. Null = current post.
 * @param bool   $format   Format value. False returns raw stored value.
 * @return mixed
 */
function kit_get_field( $selector, $post_id = null, $format = true ) {
	return KitFields_Fields::get_field( $selector, $post_id, $format );
}

/**
 * Echo a field value (scalar values only).
 *
 * @param string $selector Selector.
 * @param mixed  $post_id  Source.
 */
function kit_the_field( $selector, $post_id = null ) {
	$value = kit_get_field( $selector, $post_id, true );
	if ( is_scalar( $value ) ) {
		echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- output is controlled by the template; use kit_the_escaped_field() for escaped output.
	}
}

/**
 * Echo an escaped field value.
 *
 * @param string $selector Selector.
 * @param mixed  $post_id  Source.
 */
function kit_the_escaped_field( $selector, $post_id = null ) {
	$value = kit_get_field( $selector, $post_id, true );
	if ( is_scalar( $value ) ) {
		echo esc_html( (string) $value );
	}
}

/**
 * Get a field definition by selector.
 *
 * @param string $selector Selector.
 * @return array|null
 */
function kit_get_field_object( $selector ) {
	return KitFields_Fields::find_field( $selector );
}

/**
 * Repeater loop: while ( kit_have_rows( 'items' ) ) { kit_the_row(); ... }.
 *
 * @param string $selector Repeater name/key.
 * @param mixed  $post_id  Source.
 * @return bool
 */
function kit_have_rows( $selector, $post_id = null ) {
	return KitFields_Fields::have_rows( $selector, $post_id );
}

/**
 * Set the current repeater row.
 *
 * @return bool
 */
function kit_the_row() {
	return KitFields_Fields::the_row();
}

/**
 * Get a subfield from the current repeater row.
 *
 * @param string $selector Subfield name/key or dotted path.
 * @param bool   $format   Unused (values are already formatted).
 * @return mixed
 */
function kit_get_sub_field( $selector, $format = true ) {
	return KitFields_Fields::get_sub_field( $selector, $format );
}

/**
 * Echo a subfield from the current repeater row.
 *
 * @param string $selector Subfield name/key.
 */
function kit_the_sub_field( $selector ) {
	$value = kit_get_sub_field( $selector );
	if ( is_scalar( $value ) ) {
		echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Current row data.
 *
 * @return array|null
 */
function kit_get_row() {
	return KitFields_Fields::get_row();
}

/**
 * Reset repeater loops.
 */
function kit_reset_rows() {
	KitFields_Fields::reset_rows();
}

/**
 * Alias of kit_reset_rows().
 */
function kit_rewind_rows() {
	KitFields_Fields::reset_rows();
}

/**
 * Get a global value from an options page.
 *
 * @param string $selector  Field selector.
 * @param string $page_slug Options page slug. Empty = page associated with the field's group.
 * @return mixed
 */
function kit_get_option( $selector, $page_slug = '' ) {
	$source = '' !== $page_slug ? 'options:' . sanitize_title( $page_slug ) : 'option';
	return kit_get_field( $selector, $source, true );
}

/**
 * Echo a global value from an options page.
 *
 * @param string $selector  Selector.
 * @param string $page_slug Options page slug.
 */
function kit_the_option( $selector, $page_slug = '' ) {
	$value = kit_get_option( $selector, $page_slug );
	if ( is_scalar( $value ) ) {
		echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Update a field value programmatically.
 *
 * @param string $selector Field selector (top-level field preferred).
 * @param mixed  $value    Raw value (image/gallery accept attachment IDs or arrays of IDs).
 * @param mixed  $post_id  Source.
 * @return bool
 */
function kit_update_field( $selector, $value, $post_id = null ) {
	$chain = KitFields_Fields::resolve_selector( $selector );
	if ( count( $chain ) !== 1 ) {
		return false;
	}
	$field  = $chain[0];
	$group  = KitFields_Fields::group_for_field_key( $field['key'] );
	$source = KitFields_Fields::resolve_source( $post_id, $field, $group );
	$clean  = KitFields_Fields::sanitize_value( $field, $value );

	$saved = false;
	switch ( $source['type'] ) {
		case 'post':
			if ( $source['id'] > 0 ) {
				$prev  = get_post_meta( $source['id'], $field['name'], true );
				$res   = update_post_meta( $source['id'], $field['name'], $clean );
				$saved = ( false !== $res ) || ( $prev === $clean && metadata_exists( 'post', $source['id'], $field['name'] ) );
			}
			break;
		case 'term':
			if ( $source['id'] > 0 ) {
				$prev  = get_term_meta( $source['id'], $field['name'], true );
				$res   = update_term_meta( $source['id'], $field['name'], $clean );
				$saved = ( false !== $res ) || ( $prev === $clean && metadata_exists( 'term', $source['id'], $field['name'] ) );
			}
			break;
		case 'user':
			if ( $source['id'] > 0 ) {
				$prev  = get_user_meta( $source['id'], $field['name'], true );
				$res   = update_user_meta( $source['id'], $field['name'], $clean );
				$saved = ( false !== $res ) || ( $prev === $clean && metadata_exists( 'user', $source['id'], $field['name'] ) );
			}
			break;
		case 'option':
			if ( '' !== $source['slug'] ) {
				$key   = KitFields_Data::option_key( $source['slug'], $field['name'] );
				$prev  = get_option( $key, null );
				$res   = update_option( $key, $clean, false );
				$saved = ( false !== $res ) || ( null !== $prev && $prev === $clean );
			}
			break;
	}
	if ( $saved ) {
		/**
		 * Fires after a field value has been updated programmatically (PHP API, REST API, WP-CLI).
		 *
		 * @param array  $field  Field definition.
		 * @param mixed  $clean  Sanitized value.
		 * @param array  $source Source descriptor.
		 * @param mixed  $raw    Original value before sanitization.
		 */
		do_action( 'kitfields/update_field', $field, $clean, $source, $value );
	}
	return $saved;
}

/**
 * Update several top-level fields at once.
 *
 * @param array $values  Field name/key => raw value.
 * @param mixed $post_id Source.
 * @return array Updated field names.
 */
function kit_update_fields( $values, $post_id = null ) {
	$updated = array();
	if ( ! is_array( $values ) ) {
		return $updated;
	}
	foreach ( $values as $selector => $value ) {
		if ( kit_update_field( $selector, $value, $post_id ) ) {
			$updated[] = (string) $selector;
		}
	}
	return $updated;
}

/**
 * Get all top-level field values for a source.
 *
 * @param mixed      $post_id Source. Null = current post.
 * @param array|null $types   Limit to field types, e.g. array( 'text', 'image' ).
 * @param bool       $format  Format values.
 * @return array name => value
 */
function kit_get_fields( $post_id = null, $types = null, $format = true ) {
	return KitFields_Fields::get_fields_for_source( $post_id, $types, $format );
}

/**
 * Check whether a field with the given selector exists.
 *
 * @param string $selector Field name, key or dotted path.
 * @return bool
 */
function kit_has_field( $selector ) {
	return null !== KitFields_Fields::find_field( $selector );
}

/**
 * Get all formatted values of an options page.
 *
 * @param string $page_slug Options page slug. Empty = all options pages merged.
 * @param bool   $format    Format values.
 * @return array name => value
 */
function kit_get_options( $page_slug = '', $format = true ) {
	$page_slug = sanitize_title( (string) $page_slug );
	if ( '' !== $page_slug ) {
		return KitFields_Fields::get_context_values(
			array(
				'type' => 'options',
				'slug' => $page_slug,
			),
			$format
		);
	}
	$result = array();
	foreach ( KitFields_Data::get_options_pages() as $slug => $page ) {
		$values = KitFields_Fields::get_context_values(
			array(
				'type' => 'options',
				'slug' => $slug,
			),
			$format
		);
		foreach ( $values as $name => $value ) {
			if ( ! array_key_exists( $name, $result ) ) {
				$result[ $name ] = $value;
			}
		}
	}
	return $result;
}

/**
 * Echo an anchor tag for a link field (url/title/target with sensible fallbacks).
 *
 * @param string $selector Field selector.
 * @param mixed  $post_id  Source.
 * @param array  $args     Args: text, target, class, rel, attrs, html.
 */
function kit_the_link( $selector, $post_id = null, $args = array() ) {
	$value = kit_get_field( $selector, $post_id, true );
	if ( ! is_array( $value ) && ! is_string( $value ) ) {
		return;
	}
	echo KitFields_Fields::link_html( $value, is_array( $args ) ? $args : array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside link_html().
}

/**
 * Build (but do not echo) an anchor tag for a link field.
 *
 * @param string $selector Field selector.
 * @param mixed  $post_id  Source.
 * @param array  $args     Args.
 * @return string
 */
function kit_get_link( $selector, $post_id = null, $args = array() ) {
	$value = kit_get_field( $selector, $post_id, true );
	if ( ! is_array( $value ) && ! is_string( $value ) ) {
		return '';
	}
	return KitFields_Fields::link_html( $value, is_array( $args ) ? $args : array() );
}

/**
 * Get image HTML for an attachment ID.
 *
 * @param int    $id   Attachment ID.
 * @param string $size Image size.
 * @param array  $attr Extra attributes.
 * @return string
 */
function kit_get_image_html( $id, $size = 'full', $attr = array() ) {
	$id = absint( $id );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return '';
	}
	$attr = wp_parse_args(
		is_array( $attr ) ? $attr : array(),
		array(
			'class'   => 'kit-image',
			'loading' => 'lazy',
		)
	);
	$html = wp_get_attachment_image( $id, $size, false, $attr );
	if ( ! $html ) {
		$url  = wp_get_attachment_url( $id );
		$html = $url ? '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( isset( $attr['alt'] ) ? $attr['alt'] : '' ) . '" class="' . esc_attr( isset( $attr['class'] ) ? $attr['class'] : 'kit-image' ) . '" loading="lazy" />' : '';
	}
	return $html;
}

/**
 * Echo image HTML for a selector.
 *
 * @param string $selector Image field selector.
 * @param mixed  $post_id  Source.
 * @param string $size     Image size.
 * @param array  $attr     Extra attributes.
 */
function kit_image( $selector, $post_id = null, $size = 'full', $attr = array() ) {
	$id = KitFields_Fields::raw_image_id( kit_get_field( $selector, $post_id, false ) );
	if ( $id ) {
		echo kit_get_image_html( $id, $size, $attr ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
