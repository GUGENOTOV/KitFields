<?php
/**
 * Custom taxonomies list / form.
 *
 * @package KitFields
 *
 * @var string     $action    list|new|edit.
 * @var array      $items     Saved taxonomies keyed by slug.
 * @var string     $edit_slug Slug being edited.
 * @var array|null $edit_item Saved item being edited.
 * @var array|null $draft     Draft input after a validation error.
 * @var array|null $flash     Flash message.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$base_url = admin_url( 'admin.php?page=kitfields-taxonomies' );
$is_form  = in_array( $action, array( 'new', 'edit' ), true );
$is_edit  = ( 'edit' === $action && $edit_item );
$new_url  = add_query_arg( array( 'page' => 'kitfields-taxonomies', 'action' => 'new' ), admin_url( 'admin.php' ) );

$defaults = array(
	'slug'              => '',
	'singular'          => '',
	'plural'            => '',
	'object_types'      => array( 'post' ),
	'hierarchical'      => true,
	'public'            => true,
	'show_in_rest'      => true,
	'show_admin_column' => true,
	'rewrite'           => true,
	'rewrite_slug'      => '',
	'description'       => '',
);
$checkboxes = array( 'hierarchical', 'public', 'show_in_rest', 'show_admin_column', 'rewrite' );

$item = $defaults;
if ( is_array( $draft ) ) {
	$base = $defaults;
	foreach ( $checkboxes as $ck ) {
		$base[ $ck ] = false;
	}
	$item = wp_parse_args( $draft, $base );
} elseif ( $is_edit ) {
	$item = wp_parse_args( $edit_item, $defaults );
}
if ( $is_edit ) {
	$item['slug'] = $edit_slug;
}

$post_type_objects = array();
foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $pt_obj ) {
	if ( in_array( $pt_obj->name, array( 'attachment', 'revision', 'nav_menu_item', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_font_family', 'wp_font_face' ), true ) ) {
		continue;
	}
	$post_type_objects[ $pt_obj->name ] = $pt_obj->labels->name . ' (' . $pt_obj->name . ')';
}
?>
<div class="wrap kitfields-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Taxonomies', 'kitfields' ); ?></h1>
	<?php if ( ! $is_form ) : ?>
		<a href="<?php echo esc_url( $new_url ); ?>" class="page-title-action"><?php esc_html_e( 'Add taxonomy', 'kitfields' ); ?></a>
	<?php endif; ?>
	<hr class="wp-header-end">

	<?php if ( ! empty( $flash['message'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $flash['type'] ); ?> is-dismissible kit-notice">
			<p><?php echo esc_html( $flash['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( $is_form ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kit-crud-form">
			<input type="hidden" name="action" value="kitfields_save_taxonomy" />
			<input type="hidden" name="original_slug" value="<?php echo esc_attr( $is_edit ? $edit_slug : '' ); ?>" />
			<?php wp_nonce_field( 'kitfields_save_taxonomy' ); ?>

			<div class="kit-form-card">
				<h2 class="kit-form-card__title"><?php echo $is_edit ? esc_html__( 'Edit taxonomy', 'kitfields' ) : esc_html__( 'New taxonomy', 'kitfields' ); ?></h2>
				<p class="description"><?php esc_html_e( 'A taxonomy is registered via register_taxonomy() and attached to the selected post types. KitFields fields appear automatically for a taxonomy when a group is placed on "Taxonomy term".', 'kitfields' ); ?></p>

				<div class="kit-form-grid">
					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-tax-slug"><?php esc_html_e( 'Slug *', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-tax-slug" name="kitfields_tax[slug]" value="<?php echo esc_attr( $item['slug'] ); ?>" class="regular-text code" maxlength="32" pattern="[a-z0-9_\-]+" placeholder="project_type" <?php echo $is_edit ? 'readonly="readonly"' : ''; ?> autocomplete="off" />
							<p class="description">
								<?php
								if ( $is_edit ) {
									esc_html_e( 'The slug cannot be changed after creation: it is used in the database and in links.', 'kitfields' );
								} else {
									esc_html_e( 'Lowercase Latin letters, numbers, underscores or hyphens. Up to 32 characters. 32 characters maximum is a WordPress requirement.', 'kitfields' );
								}
								?>
							</p>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-tax-singular"><?php esc_html_e( 'Singular name *', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-tax-singular" name="kitfields_tax[singular]" value="<?php echo esc_attr( $item['singular'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Project type', 'kitfields' ); ?>" autocomplete="off" />
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-tax-plural"><?php esc_html_e( 'Plural name', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-tax-plural" name="kitfields_tax[plural]" value="<?php echo esc_attr( $item['plural'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Project types', 'kitfields' ); ?>" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'If left empty, the singular name will be used.', 'kitfields' ); ?></p>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-tax-description"><?php esc_html_e( 'Description', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<textarea id="kit-tax-description" name="kitfields_tax[description]" rows="2" class="large-text"><?php echo esc_textarea( (string) $item['description'] ); ?></textarea>
						</div>
					</div>
				</div>
			</div>

			<div class="kit-form-card">
				<h2 class="kit-form-card__title"><?php esc_html_e( 'Post types', 'kitfields' ); ?></h2>
				<div class="kit-form-grid">
					<div class="kit-form-row">
						<span class="kit-form-label"><?php esc_html_e( 'Attach to *', 'kitfields' ); ?></span>
						<div class="kit-form-control">
							<div class="kit-checkbox-grid">
								<?php $selected_types = is_array( $item['object_types'] ) ? $item['object_types'] : array(); ?>
								<?php foreach ( $post_type_objects as $pt_key => $pt_label ) : ?>
									<label class="kit-check"><input type="checkbox" name="kitfields_tax[object_types][]" value="<?php echo esc_attr( $pt_key ); ?>" <?php checked( in_array( $pt_key, $selected_types, true ) ); ?> /><span><?php echo esc_html( $pt_label ); ?></span></label>
								<?php endforeach; ?>
							</div>
							<p class="description"><?php esc_html_e( 'Select at least one post type. Custom KitFields post types will also appear in this list.', 'kitfields' ); ?></p>
						</div>
					</div>
				</div>
			</div>

			<div class="kit-form-card">
				<h2 class="kit-form-card__title"><?php esc_html_e( 'Behavior and links', 'kitfields' ); ?></h2>
				<div class="kit-form-grid">
					<div class="kit-form-row">
						<span class="kit-form-label"><?php esc_html_e( 'Settings', 'kitfields' ); ?></span>
						<div class="kit-form-control kit-checkbox-stack">
							<label class="kit-switch"><input type="checkbox" name="kitfields_tax[hierarchical]" value="1" <?php checked( ! empty( $item['hierarchical'] ) ); ?> /><span><?php esc_html_e( 'Hierarchical (like categories: parent selection and tree list)', 'kitfields' ); ?></span></label>
							<label class="kit-switch"><input type="checkbox" name="kitfields_tax[public]" value="1" <?php checked( ! empty( $item['public'] ) ); ?> /><span><?php esc_html_e( 'Public (available on the site and in the REST API)', 'kitfields' ); ?></span></label>
							<label class="kit-switch"><input type="checkbox" name="kitfields_tax[show_in_rest]" value="1" <?php checked( ! empty( $item['show_in_rest'] ) ); ?> /><span><?php esc_html_e( 'Show in REST API and the block editor', 'kitfields' ); ?></span></label>
							<label class="kit-switch"><input type="checkbox" name="kitfields_tax[show_admin_column]" value="1" <?php checked( ! empty( $item['show_admin_column'] ) ); ?> /><span><?php esc_html_e( 'Show terms column in the admin post list', 'kitfields' ); ?></span></label>
							<label class="kit-switch"><input type="checkbox" name="kitfields_tax[rewrite]" value="1" <?php checked( ! empty( $item['rewrite'] ) ); ?> /><span><?php esc_html_e( 'Use pretty permalinks', 'kitfields' ); ?></span></label>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-tax-rewrite-slug"><?php esc_html_e( 'Slug in link', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-tax-rewrite-slug" name="kitfields_tax[rewrite_slug]" value="<?php echo esc_attr( $item['rewrite_slug'] ); ?>" class="regular-text code" placeholder="project-type" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'Term archive prefix (e.g. /project-type/design/). Leave empty to use the taxonomy slug.', 'kitfields' ); ?></p>
						</div>
					</div>
				</div>
			</div>

			<p class="kit-form-actions">
				<button type="submit" class="button button-primary button-hero"><?php echo $is_edit ? esc_html__( 'Save changes', 'kitfields' ) : esc_html__( 'Create taxonomy', 'kitfields' ); ?></button>
				<a class="button button-secondary button-hero" href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'Cancel', 'kitfields' ); ?></a>
			</p>
		</form>
	<?php elseif ( empty( $items ) ) : ?>
		<div class="kit-empty-state">
			<span class="dashicons dashicons-tag" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No custom taxonomies have been created yet', 'kitfields' ); ?></h2>
			<p><?php esc_html_e( 'A taxonomy groups posts: for example, "Project type", "Complexity", "City". You can add custom fields to taxonomy terms (image, description, color, etc.) and output them in a template via kit_get_field( \'field\', \'term_123\' ) or in a term loop.', 'kitfields' ); ?></p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( $new_url ); ?>"><?php esc_html_e( 'Create the first taxonomy', 'kitfields' ); ?></a>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped kit-table">
			<thead>
				<tr>
					<th class="kit-col-key"><?php esc_html_e( 'Slug', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Names', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Post types', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Type', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Public / permalinks', 'kitfields' ); ?></th>
					<th class="kit-col-actions"><?php esc_html_e( 'Actions', 'kitfields' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $items as $slug => $cfg ) : ?>
					<?php
					$cfg      = wp_parse_args( $cfg, $defaults );
					$edit_url = add_query_arg( array( 'page' => 'kitfields-taxonomies', 'action' => 'edit', 'slug' => rawurlencode( $slug ) ), admin_url( 'admin.php' ) );
					$del_url  = wp_nonce_url( admin_url( 'admin-post.php?action=kitfields_delete_taxonomy&slug=' . rawurlencode( $slug ) ), 'kitfields_delete_taxonomy_' . $slug );
					$types    = is_array( $cfg['object_types'] ) ? $cfg['object_types'] : array();
					?>
					<tr>
						<td class="kit-col-key"><code><?php echo esc_html( $slug ); ?></code></td>
						<td>
							<strong><?php echo esc_html( $cfg['singular'] ); ?></strong><br />
							<span class="description"><?php echo esc_html( $cfg['plural'] ); ?></span>
						</td>
						<td>
							<?php if ( $types ) : ?>
								<?php foreach ( $types as $type_key ) : ?>
									<code class="kit-code-chip"><?php echo esc_html( $type_key ); ?></code>
								<?php endforeach; ?>
							<?php else : ?>
								<span class="description">—</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( ! empty( $cfg['hierarchical'] ) ) : ?>
								<span class="kit-badge kit-badge--info"><?php esc_html_e( 'Hierarchical', 'kitfields' ); ?></span>
							<?php else : ?>
								<span class="kit-badge"><?php esc_html_e( 'Tags', 'kitfields' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( ! empty( $cfg['public'] ) ) : ?>
								<span class="kit-badge kit-badge--ok"><?php esc_html_e( 'Public', 'kitfields' ); ?></span>
							<?php else : ?>
								<span class="kit-badge kit-badge--off"><?php esc_html_e( 'Built-in', 'kitfields' ); ?></span>
							<?php endif; ?>
							<?php if ( ! empty( $cfg['rewrite'] ) ) : ?>
								<br /><code><?php echo esc_html( '/' . ( ! empty( $cfg['rewrite_slug'] ) ? $cfg['rewrite_slug'] : $slug ) . '/…/' ); ?></code>
							<?php endif; ?>
						</td>
						<td class="kit-col-actions">
							<a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'kitfields' ); ?></a>
							<a class="button button-small kit-button-danger" href="<?php echo esc_url( $del_url ); ?>" data-confirm="<?php esc_attr_e( 'Remove taxonomy from settings? Terms and post relationships will remain in the database but will not be displayed until the taxonomy is created again with the same slug.', 'kitfields' ); ?>"><?php esc_html_e( 'Delete', 'kitfields' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="kit-table-footnote description"><?php esc_html_e( 'Built-in taxonomy slugs (category, post_tag, etc.) are already in use. Permalink rewrite rules are updated automatically after saving.', 'kitfields' ); ?></p>
	<?php endif; ?>
</div>
