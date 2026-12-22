<?php
/**
 * Field groups list.
 *
 * @package KitFields
 *
 * @var array      $groups Groups keyed by key.
 * @var array|null $flash  Flash message.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$count_values = function ( $fields ) use ( &$count_values ) {
	$count = 0;
	if ( ! is_array( $fields ) ) {
		return 0;
	}
	foreach ( $fields as $field ) {
		if ( empty( $field['type'] ) || in_array( $field['type'], array( 'tab', 'message' ), true ) ) {
			continue;
		}
		$count++;
		if ( ! empty( $field['sub_fields'] ) ) {
			$count += $count_values( $field['sub_fields'] );
		}
	}
	return $count;
};
?>
<div class="wrap kitfields-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Field groups', 'kitfields' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=kitfields&action=new' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add group', 'kitfields' ); ?></a>
	<hr class="wp-header-end">

	<?php if ( ! empty( $flash['message'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $flash['type'] ); ?> is-dismissible kit-notice">
			<p><?php echo esc_html( $flash['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( empty( $groups ) ) : ?>
		<div class="kit-empty-state">
			<span class="dashicons dashicons-layout" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No field groups yet', 'kitfields' ); ?></h2>
			<p><?php esc_html_e( 'Create the first group: select fields (text, image, gallery, repeater, etc.) and choose where they should appear — on pages, posts, post types, taxonomies, user profiles, or a global settings page.', 'kitfields' ); ?></p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( admin_url( 'admin.php?page=kitfields&action=new' ) ); ?>"><?php esc_html_e( 'Create field group', 'kitfields' ); ?></a>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped kit-table kit-groups-table">
			<thead>
				<tr>
					<th class="kit-col-title"><?php esc_html_e( 'Name', 'kitfields' ); ?></th>
					<th class="kit-col-key"><?php esc_html_e( 'Key', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Placement', 'kitfields' ); ?></th>
					<th class="kit-col-num"><?php esc_html_e( 'Fields', 'kitfields' ); ?></th>
					<th class="kit-col-status"><?php esc_html_e( 'Status', 'kitfields' ); ?></th>
					<th class="kit-col-actions"><?php esc_html_e( 'Actions', 'kitfields' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $groups as $gkey => $group ) : ?>
					<?php
					$edit_url   = add_query_arg(
						array(
							'page'   => 'kitfields',
							'action' => 'edit',
							'group'  => rawurlencode( $gkey ),
						),
						admin_url( 'admin.php' )
					);
					$delete_url = wp_nonce_url(
						admin_url( 'admin-post.php?action=kitfields_delete_group&group=' . rawurlencode( $gkey ) ),
						'kitfields_delete_group_' . $gkey
					);
					$is_active  = ! empty( $group['active'] );
					$has_rules  = ! empty( $group['location'] );
					?>
					<tr>
						<td class="kit-col-title">
							<a class="kit-group-title-link" href="<?php echo esc_url( $edit_url ); ?>">
								<strong><?php echo esc_html( ! empty( $group['title'] ) ? $group['title'] : __( 'Untitled', 'kitfields' ) ); ?></strong>
							</a>
							<?php if ( ! empty( $group['description'] ) ) : ?>
								<p class="kit-group-desc"><?php echo esc_html( $group['description'] ); ?></p>
							<?php endif; ?>
							<div class="row-actions">
								<span class="edit"><a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'kitfields' ); ?></a> | </span>
								<span class="trash"><a class="submitdelete" href="<?php echo esc_url( $delete_url ); ?>" data-confirm="<?php esc_attr_e( 'Delete field group? Data saved in post fields will remain in the database. This action cannot be undone.', 'kitfields' ); ?>"><?php esc_html_e( 'Delete', 'kitfields' ); ?></a></span>
							</div>
						</td>
						<td class="kit-col-key"><code><?php echo esc_html( $gkey ); ?></code></td>
						<td>
							<?php if ( $has_rules ) : ?>
								<span class="kit-location-summary"><?php echo esc_html( KitFields_Data::describe_location( $group ) ); ?></span>
							<?php else : ?>
								<span class="kit-badge kit-badge--warn"><?php esc_html_e( 'Not set', 'kitfields' ); ?></span>
								<p class="description"><?php esc_html_e( 'The fields are not displayed anywhere until placement rules are added.', 'kitfields' ); ?></p>
							<?php endif; ?>
						</td>
						<td class="kit-col-num"><span class="kit-count-badge"><?php echo esc_html( (string) $count_values( isset( $group['fields'] ) ? $group['fields'] : array() ) ); ?></span></td>
						<td class="kit-col-status">
							<?php if ( $is_active ) : ?>
								<span class="kit-badge kit-badge--ok"><?php esc_html_e( 'Active', 'kitfields' ); ?></span>
							<?php else : ?>
								<span class="kit-badge kit-badge--off"><?php esc_html_e( 'Disabled', 'kitfields' ); ?></span>
							<?php endif; ?>
						</td>
						<td class="kit-col-actions">
							<a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'kitfields' ); ?></a>
							<a class="button button-small kit-button-danger" href="<?php echo esc_url( $delete_url ); ?>" data-confirm="<?php esc_attr_e( 'Delete field group? Data saved in post fields will remain in the database. This action cannot be undone.', 'kitfields' ); ?>"><?php esc_html_e( 'Delete', 'kitfields' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="kit-table-footnote description">
			<?php esc_html_e( 'Deleting a group removes only the field settings. Values already saved in the database are not deleted — if you create a field with the same name again, the data will return.', 'kitfields' ); ?>
		</p>
	<?php endif; ?>
</div>
