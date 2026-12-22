<?php
/**
 * WP-CLI commands for KitFields.
 *
 * @package KitFields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {

	/**
	 * Manage KitFields field groups and values.
	 */
	class KitFields_CLI_Command {

		/**
		 * Show plugin status and configuration counts.
		 *
		 * ## EXAMPLES
		 *
		 *     wp kitfields status
		 *
		 * @param array $args       Positional args.
		 * @param array $assoc_args Options.
		 */
		public function status( $args, $assoc_args ) {
			$groups       = KitFields_Data::get_groups();
			$active       = KitFields_Data::get_groups( true );
			$field_total  = 0;
			$type_counts  = array();
			foreach ( $groups as $group ) {
				if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
					continue;
				}
				foreach ( $group['fields'] as $field ) {
					if ( in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
						continue;
					}
					$field_total++;
					$type_counts[ $field['type'] ] = isset( $type_counts[ $field['type'] ] ) ? $type_counts[ $field['type'] ] + 1 : 1;
				}
			}
			$post_types    = KitFields_Data::get_post_types();
			$taxonomies    = KitFields_Data::get_taxonomies();
			$options_pages = KitFields_Data::get_options_pages();

			WP_CLI::line( 'KitFields ' . ( defined( 'KITFIELDS_VERSION' ) ? KITFIELDS_VERSION : '?' ) );
			WP_CLI::line( 'Field groups: ' . count( $groups ) . ' (active: ' . count( $active ) . ')' );
			WP_CLI::line( 'Fields: ' . $field_total . ' (available types: ' . count( KitFields_Data::field_types() ) . ')' );
			if ( ! empty( $type_counts ) ) {
				$parts = array();
				foreach ( $type_counts as $type => $count ) {
					$parts[] = $type . '=' . $count;
				}
				WP_CLI::line( 'Types used: ' . implode( ', ', $parts ) );
			}
			WP_CLI::line( 'Post types: ' . count( $post_types ) );
			WP_CLI::line( 'Taxonomies: ' . count( $taxonomies ) );
			WP_CLI::line( 'Settings pages: ' . count( $options_pages ) );
			WP_CLI::line( 'REST API: ' . rest_url( KitFields_REST::NS . '/options/example' ) );
			WP_CLI::success( 'KitFields WP-CLI commands are available.' );
		}

		/**
		 * List field groups.
		 *
		 * ## OPTIONS
		 *
		 * [--active]
		 * : Show only active groups.
		 *
		 * [--format=<format>]
		 * : Output format (table, json, yaml, csv).
		 * ---
		 * default: table
		 * options:
		 *   - table
		 *   - json
		 *   - yaml
		 *   - csv
		 * ---
		 *
		 * @param array $args       Positional args.
		 * @param array $assoc_args Options.
		 */
		public function groups( $args, $assoc_args ) {
			$active = ! empty( $assoc_args['active'] );
			$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
			$rows   = array();
			foreach ( KitFields_Data::get_groups( $active ) as $group ) {
				$fields = 0;
				if ( ! empty( $group['fields'] ) && is_array( $group['fields'] ) ) {
					foreach ( $group['fields'] as $field ) {
						if ( ! in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
							$fields++;
						}
					}
				}
				$rows[] = array(
					'key'      => $group['key'],
					'title'    => $group['title'],
					'fields'   => $fields,
					'active'   => ! empty( $group['active'] ) ? 'yes' : 'no',
					'location' => KitFields_Data::describe_location( $group ),
				);
			}
			WP_CLI::format_items( $format, $rows );
		}

		/**
		 * List fields.
		 *
		 * ## OPTIONS
		 *
		 * [--group=<key>]
		 * : Only fields of this group key.
		 *
		 * [--type=<type>]
		 * : Only fields of this type.
		 *
		 * [--format=<format>]
		 * : Output format (table, json, yaml, csv).
		 * ---
		 * default: table
		 * options:
		 *   - table
		 *   - json
		 *   - yaml
		 *   - csv
		 * ---
		 *
		 * @param array $args       Positional args.
		 * @param array $assoc_args Options.
		 */
		public function fields( $args, $assoc_args ) {
			$group_key = isset( $assoc_args['group'] ) ? (string) $assoc_args['group'] : '';
			$type      = isset( $assoc_args['type'] ) ? (string) $assoc_args['type'] : '';
			$format    = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
			$rows      = array();
			foreach ( KitFields_Data::get_groups() as $group ) {
				if ( '' !== $group_key && $group['key'] !== $group_key ) {
					continue;
				}
				if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
					continue;
				}
				foreach ( $group['fields'] as $field ) {
					if ( in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
						continue;
					}
					if ( '' !== $type && $field['type'] !== $type ) {
						continue;
					}
					$rows[] = array(
						'key'      => $field['key'],
						'name'     => isset( $field['name'] ) ? $field['name'] : '',
						'label'    => isset( $field['label'] ) ? $field['label'] : '',
						'type'     => $field['type'],
						'group'    => $group['key'],
						'required' => ! empty( $field['required'] ) ? 'yes' : 'no',
					);
				}
			}
			WP_CLI::format_items( $format, $rows );
		}

		/**
		 * Get a field value.
		 *
		 * ## OPTIONS
		 *
		 * <selector>
		 * : Field name, key or dotted path (group.subfield).
		 *
		 * [--source=<source>]
		 * : Post ID, "option", "options:slug", "term_ID" or "user_ID". Default: current post.
		 *
		 * [--raw]
		 * : Return the raw stored value instead of the formatted one.
		 *
		 * [--format=<format>]
		 * : Output format for arrays (table, json, yaml, csv).
		 * ---
		 * default: table
		 * options:
		 *   - table
		 *   - json
		 *   - yaml
		 *   - csv
		 * ---
		 *
		 * ## EXAMPLES
		 *
		 *     wp kitfields get hero_title --source=59
		 *     wp kitfields get kf_settings_email --source=options:kf-settings --raw
		 *
		 * @param array $args       Positional args.
		 * @param array $assoc_args Options.
		 */
		public function get( $args, $assoc_args ) {
			if ( empty( $args[0] ) ) {
				WP_CLI::error( 'Specify a field: wp kitfields get <selector>.' );
			}
			$selector = (string) $args[0];
			$source   = isset( $assoc_args['source'] ) && '' !== $assoc_args['source'] ? (string) $assoc_args['source'] : null;
			$raw      = ! empty( $assoc_args['raw'] );
			$format   = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';

			if ( ! kit_has_field( $selector ) ) {
				WP_CLI::error( sprintf( 'Field "%s" not found.', $selector ) );
			}
			$value = kit_get_field( $selector, $source, ! $raw );
			if ( null === $value || false === $value || '' === $value ) {
				WP_CLI::error( sprintf( 'The value of field "%s" is empty or not found.', $selector ) );
			}

			if ( 'json' === $format ) {
				WP_CLI::line( wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
				return;
			}
			if ( is_bool( $value ) ) {
				WP_CLI::line( $value ? '1' : '0' );
				return;
			}
			if ( is_scalar( $value ) ) {
				WP_CLI::line( (string) $value );
				return;
			}
			if ( is_array( $value ) ) {
				$rows = array();
				if ( $this->is_assoc( $value ) ) {
					foreach ( $value as $k => $v ) {
						$rows[] = array(
							'key'   => $k,
							'value' => is_scalar( $v ) || null === $v ? (string) $v : wp_json_encode( $v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
						);
					}
				} else {
					foreach ( $value as $v ) {
						$rows[] = array(
							'value' => is_scalar( $v ) || null === $v ? (string) $v : wp_json_encode( $v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
						);
					}
				}
				WP_CLI::format_items( $format, $rows );
			}
		}

		/**
		 * Update a field value.
		 *
		 * ## OPTIONS
		 *
		 * <selector>
		 * : Field name or key.
		 *
		 * <value>
		 * : New value. Arrays and objects can be passed as JSON, e.g. '["a","b"]'.
		 *
		 * [--source=<source>]
		 * : Post ID, "option", "options:slug", "term_ID" or "user_ID". Default: current post.
		 *
		 * [--format=<format>]
		 * : Output format (table, json, yaml, csv).
		 * ---
		 * default: table
		 * options:
		 *   - table
		 *   - json
		 *   - yaml
		 *   - csv
		 * ---
		 *
		 * ## EXAMPLES
		 *
		 *     wp kitfields update hero_title "New title" --source=59
		 *     wp kitfields update kf_settings_features '["a","b"]' --source=options:kf-settings
		 *
		 * @param array $args       Positional args.
		 * @param array $assoc_args Options.
		 */
		public function update( $args, $assoc_args ) {
			if ( count( $args ) < 2 ) {
				WP_CLI::error( 'Usage: wp kitfields update <selector> <value> [--source=...].' );
			}
			$selector = (string) $args[0];
			$value    = (string) $args[1];
			$source   = isset( $assoc_args['source'] ) && '' !== $assoc_args['source'] ? (string) $assoc_args['source'] : null;
			$trimmed  = trim( $value );
			if ( '' !== $trimmed && ( '{' === $trimmed[0] || '[' === $trimmed[0] ) ) {
				$decoded = json_decode( $trimmed, true );
				if ( JSON_ERROR_NONE === json_last_error() ) {
					$value = $decoded;
				}
			}
			if ( ! kit_has_field( $selector ) ) {
				WP_CLI::error( sprintf( 'Field "%s" not found.', $selector ) );
			}
			$ok = kit_update_field( $selector, $value, $source );
			if ( ! $ok ) {
				WP_CLI::error( sprintf( 'Could not update field "%s".', $selector ) );
			}
			WP_CLI::success( sprintf( 'Updated: %s', $selector ) );
		}

		/**
		 * Export plugin configuration as JSON.
		 *
		 * ## OPTIONS
		 *
		 * [--file=<path>]
		 * : Save JSON to a file instead of printing it.
		 *
		 * ## EXAMPLES
		 *
		 *     wp kitfields export --file=kitfields-export.json
		 *
		 * @param array $args       Positional args.
		 * @param array $assoc_args Options.
		 */
		public function export( $args, $assoc_args ) {
			$json = wp_json_encode( KitFields_Data::export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			if ( ! empty( $assoc_args['file'] ) ) {
				$file = (string) $assoc_args['file'];
				$written = file_put_contents( $file, $json ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				if ( false === $written ) {
					WP_CLI::error( sprintf( 'Could not write file: %s', $file ) );
				}
				WP_CLI::success( sprintf( 'Export saved: %s (%d bytes).', $file, $written ) );
				return;
			}
			WP_CLI::line( $json );
		}

		/**
		 * Import plugin configuration from a JSON file.
		 *
		 * ## OPTIONS
		 *
		 * <file>
		 * : Path to a JSON export file.
		 *
		 * [--replace]
		 * : Replace all existing configuration instead of merging.
		 *
		 * ## EXAMPLES
		 *
		 *     wp kitfields import kitfields-export.json --replace
		 *
		 * @param array $args       Positional args.
		 * @param array $assoc_args Options.
		 */
		public function import( $args, $assoc_args ) {
			if ( empty( $args[0] ) ) {
				WP_CLI::error( 'Specify a file: wp kitfields import <file>.' );
			}
			$file = (string) $args[0];
			if ( ! is_readable( $file ) ) {
				WP_CLI::error( sprintf( 'File not found or unreadable: %s', $file ) );
			}
			$json = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$data = json_decode( (string) $json, true );
			if ( ! is_array( $data ) ) {
				WP_CLI::error( 'Invalid JSON. Check the file or text format.' );
			}
			$replace = ! empty( $assoc_args['replace'] );
			$result  = KitFields_Data::import_payload( $data, $replace );
			if ( is_wp_error( $result ) ) {
				WP_CLI::error( $result->get_error_message() );
			}
			WP_CLI::success(
				sprintf(
					'Import complete: field groups — %1$d, post types — %2$d, taxonomies — %3$d, settings pages — %4$d. Skipped items: %5$d.',
					$result['groups'],
					$result['post_types'],
					$result['taxonomies'],
					$result['options_pages'],
					$result['skipped']
				)
			);
		}

		/**
		 * Whether an array is associative.
		 *
		 * @param array $arr Array.
		 * @return bool
		 */
		protected function is_assoc( $arr ) {
			if ( array() === $arr ) {
				return false;
			}
			return array_keys( $arr ) !== range( 0, count( $arr ) - 1 );
		}
	}

	WP_CLI::add_command( 'kitfields', 'KitFields_CLI_Command' );
}
