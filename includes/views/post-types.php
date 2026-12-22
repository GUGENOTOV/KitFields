<?php
/**
 * Custom post types list / form.
 *
 * @package KitFields
 *
 * @var string     $action    list|new|edit.
 * @var array      $items     Saved post types keyed by slug.
 * @var string     $edit_slug Slug being edited.
 * @var array|null $edit_item Saved item being edited.
 * @var array|null $draft     Draft input after a validation error.
 * @var array|null $flash     Flash message.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$base_url    = admin_url( 'admin.php?page=kitfields-post-types' );
$is_form     = in_array( $action, array( 'new', 'edit' ), true );
$is_edit     = ( 'edit' === $action && $edit_item );
$new_url     = add_query_arg( array( 'page' => 'kitfields-post-types', 'action' => 'new' ), admin_url( 'admin.php' ) );

$defaults = array(
	'slug'          => '',
	'singular'      => '',
	'plural'        => '',
	'public'        => true,
	'has_archive'   => true,
	'archive_slug'  => '',
	'hierarchical'  => false,
	'show_in_rest'  => true,
	'show_in_menu'  => true,
	'menu_icon'     => 'dashicons-admin-post',
	'menu_position' => '',
	'supports'      => array( 'title', 'editor', 'thumbnail' ),
	'taxonomies'    => array(),
	'rewrite'       => true,
	'rewrite_slug'  => '',
);
$checkboxes = array( 'public', 'has_archive', 'hierarchical', 'show_in_rest', 'show_in_menu', 'rewrite' );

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

$supports_options = array(
	'title'           => __( 'Title', 'kitfields' ),
	'editor'          => __( 'Content editor', 'kitfields' ),
	'thumbnail'       => __( 'Featured image', 'kitfields' ),
	'excerpt'         => __( 'Excerpt', 'kitfields' ),
	'custom-fields'   => __( 'Custom fields', 'kitfields' ),
	'page-attributes' => __( 'Page attributes (order, parent)', 'kitfields' ),
	'author'          => __( 'Author', 'kitfields' ),
	'comments'        => __( 'Comments', 'kitfields' ),
	'revisions'       => __( 'Revisions', 'kitfields' ),
	'trackbacks'      => __( 'Trackbacks', 'kitfields' ),
);
$tax_objects = array();
foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $tax_obj ) {
	if ( in_array( $tax_obj->name, array( 'nav_menu', 'link_category', 'post_format', 'wp_theme', 'wp_template_part_area', 'wp_pattern_category' ), true ) ) {
		continue;
	}
	$tax_objects[ $tax_obj->name ] = $tax_obj->labels->name . ' (' . $tax_obj->name . ')';
}
?>
<div class="wrap kitfields-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Post types', 'kitfields' ); ?></h1>
	<?php if ( ! $is_form ) : ?>
		<a href="<?php echo esc_url( $new_url ); ?>" class="page-title-action"><?php esc_html_e( 'Add post type', 'kitfields' ); ?></a>
	<?php endif; ?>
	<hr class="wp-header-end">

	<?php if ( ! empty( $flash['message'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $flash['type'] ); ?> is-dismissible kit-notice">
			<p><?php echo esc_html( $flash['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( $is_form ) : ?>
		<?php
		$form_action = $is_edit ? add_query_arg( array( 'page' => 'kitfields-post-types', 'action' => 'edit', 'slug' => rawurlencode( $edit_slug ) ), admin_url( 'admin.php' ) ) : $new_url;
		$cancel_url  = $base_url;
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kit-crud-form">
			<input type="hidden" name="action" value="kitfields_save_post_type" />
			<input type="hidden" name="original_slug" value="<?php echo esc_attr( $is_edit ? $edit_slug : '' ); ?>" />
			<?php wp_nonce_field( 'kitfields_save_post_type' ); ?>

			<div class="kit-form-card">
				<h2 class="kit-form-card__title"><?php echo $is_edit ? esc_html__( 'Edit post type', 'kitfields' ) : esc_html__( 'New post type', 'kitfields' ); ?></h2>
				<p class="description"><?php esc_html_e( 'A post type is registered in WordPress via register_post_type(). Singular and plural names are used for labels in the admin.', 'kitfields' ); ?></p>

				<div class="kit-form-grid">
					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-pt-slug"><?php esc_html_e( 'Slug *', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-pt-slug" name="kitfields_pt[slug]" value="<?php echo esc_attr( $item['slug'] ); ?>" class="regular-text code" maxlength="20" pattern="[a-z0-9_\-]+" placeholder="portfolio" <?php echo $is_edit ? 'readonly="readonly"' : ''; ?> autocomplete="off" />
							<p class="description">
								<?php
								if ( $is_edit ) {
									esc_html_e( 'The slug cannot be changed after creation: it is used in the database and in links.', 'kitfields' );
								} else {
									esc_html_e( 'Lowercase Latin letters, numbers, underscores or hyphens. Up to 20 characters. An existing post type slug cannot be used.', 'kitfields' );
								}
								?>
							</p>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-pt-singular"><?php esc_html_e( 'Singular name *', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-pt-singular" name="kitfields_pt[singular]" value="<?php echo esc_attr( $item['singular'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Project', 'kitfields' ); ?>" autocomplete="off" />
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-pt-plural"><?php esc_html_e( 'Plural name', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-pt-plural" name="kitfields_pt[plural]" value="<?php echo esc_attr( $item['plural'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Projects', 'kitfields' ); ?>" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'If left empty, the singular name will be used.', 'kitfields' ); ?></p>
						</div>
					</div>
				</div>
			</div>

			<div class="kit-form-card">
				<h2 class="kit-form-card__title"><?php esc_html_e( 'Publishing and links', 'kitfields' ); ?></h2>
				<div class="kit-form-grid">
					<div class="kit-form-row">
						<span class="kit-form-label"><?php esc_html_e( 'Visibility', 'kitfields' ); ?></span>
						<div class="kit-form-control kit-checkbox-stack">
							<label class="kit-switch"><input type="checkbox" name="kitfields_pt[public]" value="1" <?php checked( ! empty( $item['public'] ) ); ?> /><span><?php esc_html_e( 'Public post type (available on the site, in search and via links)', 'kitfields' ); ?></span></label>
							<label class="kit-switch"><input type="checkbox" name="kitfields_pt[has_archive]" value="1" <?php checked( ! empty( $item['has_archive'] ) ); ?> /><span><?php esc_html_e( 'Enable post archive (list page at /archive-slug/)', 'kitfields' ); ?></span></label>
							<label class="kit-switch"><input type="checkbox" name="kitfields_pt[hierarchical]" value="1" <?php checked( ! empty( $item['hierarchical'] ) ); ?> /><span><?php esc_html_e( 'Hierarchical (like pages: parent and child posts)', 'kitfields' ); ?></span></label>
							<label class="kit-switch"><input type="checkbox" name="kitfields_pt[rewrite]" value="1" <?php checked( ! empty( $item['rewrite'] ) ); ?> /><span><?php esc_html_e( 'Use pretty permalinks', 'kitfields' ); ?></span></label>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-pt-archive-slug"><?php esc_html_e( 'Archive slug', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-pt-archive-slug" name="kitfields_pt[archive_slug]" value="<?php echo esc_attr( $item['archive_slug'] ); ?>" class="regular-text code" placeholder="portfolio" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'Part of the archive URL. Leave empty to use the post type slug.', 'kitfields' ); ?></p>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-pt-rewrite-slug"><?php esc_html_e( 'Slug in post link', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-pt-rewrite-slug" name="kitfields_pt[rewrite_slug]" value="<?php echo esc_attr( $item['rewrite_slug'] ); ?>" class="regular-text code" placeholder="portfolio" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'Single post prefix (e.g. /portfolio/post-name/). Leave empty to use the post type slug.', 'kitfields' ); ?></p>
						</div>
					</div>

					<div class="kit-form-row">
						<span class="kit-form-label"><?php esc_html_e( 'REST API and admin menu', 'kitfields' ); ?></span>
						<div class="kit-form-control kit-checkbox-stack">
							<label class="kit-switch"><input type="checkbox" name="kitfields_pt[show_in_rest]" value="1" <?php checked( ! empty( $item['show_in_rest'] ) ); ?> /><span><?php esc_html_e( 'Show in REST API and enable the block editor (Gutenberg)', 'kitfields' ); ?></span></label>
							<label class="kit-switch"><input type="checkbox" name="kitfields_pt[show_in_menu]" value="1" <?php checked( ! empty( $item['show_in_menu'] ) ); ?> /><span><?php esc_html_e( 'Show in admin menu', 'kitfields' ); ?></span></label>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-pt-menu-icon"><?php esc_html_e( 'Menu icon', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-pt-menu-icon" name="kitfields_pt[menu_icon]" value="<?php echo esc_attr( $item['menu_icon'] ); ?>" class="regular-text code" placeholder="dashicons-admin-post" autocomplete="off" />
							<span class="kit-icon-preview"><span class="dashicons <?php echo esc_attr( $item['menu_icon'] ? $item['menu_icon'] : 'dashicons-admin-post' ); ?>" aria-hidden="true"></span></span>
							<p class="description"><?php esc_html_e( 'Dashicons class (e.g. dashicons-portfolio) or a 20×20 image URL.', 'kitfields' ); ?></p>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-pt-menu-position"><?php esc_html_e( 'Menu position', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="number" id="kit-pt-menu-position" name="kitfields_pt[menu_position]" value="<?php echo esc_attr( (string) $item['menu_position'] ); ?>" class="small-text" step="1" placeholder="25" />
							<p class="description"><?php esc_html_e( 'A number from 5 to 100. Leave empty for the default position (after Comments).', 'kitfields' ); ?></p>
						</div>
					</div>
				</div>
			</div>

			<div class="kit-form-card">
				<h2 class="kit-form-card__title"><?php esc_html_e( 'Supports and taxonomies', 'kitfields' ); ?></h2>
				<div class="kit-form-grid">
					<div class="kit-form-row">
						<span class="kit-form-label"><?php esc_html_e( 'Editor features', 'kitfields' ); ?></span>
						<div class="kit-form-control">
							<div class="kit-checkbox-grid">
								<?php $selected_supports = is_array( $item['supports'] ) ? $item['supports'] : array(); ?>
								<?php foreach ( $supports_options as $sup_key => $sup_label ) : ?>
									<label class="kit-check"><input type="checkbox" name="kitfields_pt[supports][]" value="<?php echo esc_attr( $sup_key ); ?>" <?php checked( in_array( $sup_key, $selected_supports, true ) ); ?> /><span><?php echo esc_html( $sup_label ); ?></span></label>
								<?php endforeach; ?>
							</div>
							<p class="description"><?php esc_html_e( 'At least one item is required: "Title" or "Content editor".', 'kitfields' ); ?></p>
						</div>
					</div>

					<div class="kit-form-row">
						<span class="kit-form-label"><?php esc_html_e( 'Taxonomies', 'kitfields' ); ?></span>
						<div class="kit-form-control">
							<?php if ( empty( $tax_objects ) ) : ?>
								<p class="description"><?php esc_html_e( 'No registered taxonomies.', 'kitfields' ); ?></p>
							<?php else : ?>
								<div class="kit-checkbox-grid">
									<?php $selected_taxes = is_array( $item['taxonomies'] ) ? $item['taxonomies'] : array(); ?>
									<?php foreach ( $tax_objects as $tax_key => $tax_label ) : ?>
										<label class="kit-check"><input type="checkbox" name="kitfields_pt[taxonomies][]" value="<?php echo esc_attr( $tax_key ); ?>" <?php checked( in_array( $tax_key, $selected_taxes, true ) ); ?> /><span><?php echo esc_html( $tax_label ); ?></span></label>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php esc_html_e( 'Create your own KitFields taxonomies on the Taxonomies tab — they can be attached here or by selecting a post type in the taxonomy settings.', 'kitfields' ); ?></p>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>

			<p class="kit-form-actions">
				<button type="submit" class="button button-primary button-hero"><?php echo $is_edit ? esc_html__( 'Save changes', 'kitfields' ) : esc_html__( 'Create post type', 'kitfields' ); ?></button>
				<a class="button button-secondary button-hero" href="<?php echo esc_url( $cancel_url ); ?>"><?php esc_html_e( 'Cancel', 'kitfields' ); ?></a>
			</p>
		</form>
	<?php elseif ( empty( $items ) ) : ?>
		<div class="kit-empty-state">
			<span class="dashicons dashicons-portfolio" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No custom post types have been created yet', 'kitfields' ); ?></h2>
			<p><?php esc_html_e( 'A post type is a separate content section in the WordPress admin: "Projects", "Reviews", "Services", "Vacancies", etc. Once created, you can attach field groups to it and display the data in a template or in Elementor.', 'kitfields' ); ?></p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( $new_url ); ?>"><?php esc_html_e( 'Create the first post type', 'kitfields' ); ?></a>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped kit-table">
			<thead>
				<tr>
					<th class="kit-col-key"><?php esc_html_e( 'Slug', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Names', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Public', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Archive / permalinks', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Features', 'kitfields' ); ?></th>
					<th class="kit-col-actions"><?php esc_html_e( 'Actions', 'kitfields' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $items as $slug => $cfg ) : ?>
					<?php
					$cfg       = wp_parse_args( $cfg, $defaults );
					$edit_url  = add_query_arg( array( 'page' => 'kitfields-post-types', 'action' => 'edit', 'slug' => rawurlencode( $slug ) ), admin_url( 'admin.php' ) );
					$del_url   = wp_nonce_url( admin_url( 'admin-post.php?action=kitfields_delete_post_type&slug=' . rawurlencode( $slug ) ), 'kitfields_delete_post_type_' . $slug );
					$supports  = is_array( $cfg['supports'] ) ? $cfg['supports'] : array();
					$tax_count = is_array( $cfg['taxonomies'] ) ? count( $cfg['taxonomies'] ) : 0;
					?>
					<tr>
						<td class="kit-col-key"><code><?php echo esc_html( $slug ); ?></code></td>
						<td>
							<strong><?php echo esc_html( $cfg['singular'] ); ?></strong><br />
							<span class="description"><?php echo esc_html( $cfg['plural'] ); ?></span>
						</td>
						<td>
							<?php if ( ! empty( $cfg['public'] ) ) : ?>
								<span class="kit-badge kit-badge--ok"><?php esc_html_e( 'Yes', 'kitfields' ); ?></span>
							<?php else : ?>
								<span class="kit-badge kit-badge--off"><?php esc_html_e( 'No', 'kitfields' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( ! empty( $cfg['has_archive'] ) ) : ?>
								<span class="dashicons dashicons-yes-alt kit-yes" title="<?php esc_attr_e( 'Archive enabled', 'kitfields' ); ?>"></span>
								<code><?php echo esc_html( ! empty( $cfg['archive_slug'] ) ? $cfg['archive_slug'] : $slug ); ?></code>
							<?php else : ?>
								<span class="dashicons dashicons-minus kit-minus" title="<?php esc_attr_e( 'No archive', 'kitfields' ); ?>"></span>
							<?php endif; ?>
							<br />
							<?php if ( ! empty( $cfg['rewrite'] ) ) : ?>
								<code><?php echo esc_html( '/' . ( ! empty( $cfg['rewrite_slug'] ) ? $cfg['rewrite_slug'] : $slug ) . '/…/' ); ?></code>
							<?php else : ?>
								<span class="description"><?php esc_html_e( 'No permalinks', 'kitfields' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php echo esc_html( sprintf( /* translators: 1: supports count, 2: taxonomies count */ __( 'Items: %1$d, taxonomies: %2$d', 'kitfields' ), count( $supports ), $tax_count ) ); ?>
							<br />
							<span class="description"><?php echo esc_html( implode( ', ', array_slice( $supports, 0, 5 ) ) ); ?></span>
						</td>
						<td class="kit-col-actions">
							<a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'kitfields' ); ?></a>
							<a class="button button-small kit-button-danger" href="<?php echo esc_url( $del_url ); ?>" data-confirm="<?php esc_attr_e( 'Remove post type from settings? Posts of this type will remain in the database but will no longer be displayed in the admin or on the site until the type is created again with the same slug.', 'kitfields' ); ?>"><?php esc_html_e( 'Delete', 'kitfields' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="kit-table-footnote description"><?php esc_html_e( 'Reserved WordPress post type slugs (post, page, attachment, revision, etc.) cannot be used. Permalink rewrite rules are updated automatically after saving.', 'kitfields' ); ?></p>
	<?php endif; ?>
</div>
