<?php
/**
 * Options pages list / form.
 *
 * @package KitFields
 *
 * @var string     $action    list|new|edit.
 * @var array      $items     Saved options pages keyed by slug.
 * @var string     $edit_slug Slug being edited.
 * @var array|null $edit_item Saved item being edited.
 * @var array|null $draft     Draft input after a validation error.
 * @var array|null $flash     Flash message.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$base_url = admin_url( 'admin.php?page=kitfields-options' );
$is_form  = in_array( $action, array( 'new', 'edit' ), true );
$is_edit  = ( 'edit' === $action && $edit_item );
$new_url  = add_query_arg( array( 'page' => 'kitfields-options', 'action' => 'new' ), admin_url( 'admin.php' ) );

$defaults = array(
	'slug'        => '',
	'page_title'  => '',
	'menu_title'  => '',
	'capability'  => 'manage_options',
	'icon'        => 'dashicons-admin-generic',
	'position'    => '',
	'parent'      => '',
	'redirect'    => true,
	'description' => '',
);

$item = $defaults;
if ( is_array( $draft ) ) {
	$base             = $defaults;
	$base['redirect'] = false;
	$item             = wp_parse_args( $draft, $base );
} elseif ( $is_edit ) {
	$item = wp_parse_args( $edit_item, $defaults );
}
if ( $is_edit ) {
	$item['slug'] = $edit_slug;
}

// Only top-level pages can be parents.
$parents = array();
foreach ( $items as $slug => $cfg ) {
	if ( ! empty( $cfg['parent'] ) ) {
		continue;
	}
	if ( $is_edit && $slug === $edit_slug ) {
		continue;
	}
	$parents[ $slug ] = ! empty( $cfg['page_title'] ) ? $cfg['page_title'] . ' (' . $slug . ')' : $slug;
}
if ( ! empty( $item['parent'] ) && ! isset( $parents[ $item['parent'] ] ) ) {
	$parents[ $item['parent'] ] = $item['parent'] . ' *';
}
?>
<div class="wrap kitfields-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Settings pages', 'kitfields' ); ?></h1>
	<?php if ( ! $is_form ) : ?>
		<a href="<?php echo esc_url( $new_url ); ?>" class="page-title-action"><?php esc_html_e( 'Add page', 'kitfields' ); ?></a>
	<?php endif; ?>
	<hr class="wp-header-end">

	<?php if ( ! empty( $flash['message'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $flash['type'] ); ?> is-dismissible kit-notice">
			<p><?php echo esc_html( $flash['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( $is_form ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="kit-crud-form">
			<input type="hidden" name="action" value="kitfields_save_options_page" />
			<input type="hidden" name="original_slug" value="<?php echo esc_attr( $is_edit ? $edit_slug : '' ); ?>" />
			<?php wp_nonce_field( 'kitfields_save_options_page' ); ?>

			<div class="kit-form-card">
				<h2 class="kit-form-card__title"><?php echo $is_edit ? esc_html__( 'Edit settings page', 'kitfields' ) : esc_html__( 'New settings page', 'kitfields' ); ?></h2>
				<p class="description"><?php esc_html_e( 'A settings page is a separate section in the WordPress admin for global fields (phone, logo, company details, social links, etc.). Values are stored in the options table and are available site-wide via kit_get_option() or the Elementor widget.', 'kitfields' ); ?></p>

				<div class="kit-form-grid">
					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-opt-slug"><?php esc_html_e( 'Slug *', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-opt-slug" name="kitfields_opt[slug]" value="<?php echo esc_attr( $item['slug'] ); ?>" class="regular-text code" placeholder="site-settings" <?php echo $is_edit ? 'readonly="readonly"' : ''; ?> autocomplete="off" />
							<p class="description">
								<?php
								if ( $is_edit ) {
									esc_html_e( 'The slug cannot be changed: it is used in the option name (kitfields_opt_{slug}_{field_name}) and in placement rules.', 'kitfields' );
								} else {
									esc_html_e( 'Latin letters, numbers, hyphens or underscores. For example: site-settings. Used in kit_get_option( \'field\', \'site-settings\' ).', 'kitfields' );
								}
								?>
							</p>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-opt-page-title"><?php esc_html_e( 'Page title *', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-opt-page-title" name="kitfields_opt[page_title]" value="<?php echo esc_attr( $item['page_title'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Site settings', 'kitfields' ); ?>" autocomplete="off" />
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-opt-menu-title"><?php esc_html_e( 'Menu name', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-opt-menu-title" name="kitfields_opt[menu_title]" value="<?php echo esc_attr( $item['menu_title'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Site settings', 'kitfields' ); ?>" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'If empty, the page title is used.', 'kitfields' ); ?></p>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-opt-description"><?php esc_html_e( 'Description', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<textarea id="kit-opt-description" name="kitfields_opt[description]" rows="2" class="large-text" placeholder="<?php esc_attr_e( 'Short hint below the page title', 'kitfields' ); ?>"><?php echo esc_textarea( (string) $item['description'] ); ?></textarea>
						</div>
					</div>
				</div>
			</div>

			<div class="kit-form-card">
				<h2 class="kit-form-card__title"><?php esc_html_e( 'Admin menu location', 'kitfields' ); ?></h2>
				<div class="kit-form-grid">
					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-opt-parent"><?php esc_html_e( 'Parent page', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<select id="kit-opt-parent" name="kitfields_opt[parent]" class="regular-text">
								<option value=""><?php esc_html_e( '— Top-level menu —', 'kitfields' ); ?></option>
								<?php foreach ( $parents as $parent_slug => $parent_label ) : ?>
									<option value="<?php echo esc_attr( $parent_slug ); ?>" <?php selected( (string) $item['parent'], (string) $parent_slug ); ?>><?php echo esc_html( $parent_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'You can nest this page under another top-level KitFields page. Nested pages cannot be parents.', 'kitfields' ); ?></p>
						</div>
					</div>

					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-opt-capability"><?php esc_html_e( 'Access permissions', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-opt-capability" name="kitfields_opt[capability]" value="<?php echo esc_attr( $item['capability'] ); ?>" class="regular-text code" placeholder="manage_options" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'WordPress capability required to view and save the page. Defaults to manage_options (administrator).', 'kitfields' ); ?></p>
						</div>
					</div>

					<?php if ( empty( $item['parent'] ) ) : ?>
						<div class="kit-form-row">
							<label class="kit-form-label" for="kit-opt-icon"><?php esc_html_e( 'Menu icon', 'kitfields' ); ?></label>
							<div class="kit-form-control">
								<input type="text" id="kit-opt-icon" name="kitfields_opt[icon]" value="<?php echo esc_attr( $item['icon'] ); ?>" class="regular-text code" placeholder="dashicons-admin-generic" autocomplete="off" />
								<span class="kit-icon-preview"><span class="dashicons <?php echo esc_attr( $item['icon'] ? $item['icon'] : 'dashicons-admin-generic' ); ?>" aria-hidden="true"></span></span>
								<p class="description"><?php esc_html_e( 'Dashicons class (e.g. dashicons-admin-site-alt3) or a 20×20 image URL. Used only for top-level pages.', 'kitfields' ); ?></p>
							</div>
						</div>

						<div class="kit-form-row">
							<label class="kit-form-label" for="kit-opt-position"><?php esc_html_e( 'Menu position', 'kitfields' ); ?></label>
							<div class="kit-form-control">
								<input type="number" id="kit-opt-position" name="kitfields_opt[position]" value="<?php echo esc_attr( (string) $item['position'] ); ?>" class="small-text" step="1" placeholder="80" />
								<p class="description"><?php esc_html_e( 'A number from 5 to 100. Leave empty for the default position (at the bottom of the menu).', 'kitfields' ); ?></p>
							</div>
						</div>
					<?php endif; ?>

					<div class="kit-form-row">
						<span class="kit-form-label"><?php esc_html_e( 'Saving', 'kitfields' ); ?></span>
						<div class="kit-form-control">
							<label class="kit-switch"><input type="checkbox" name="kitfields_opt[redirect]" value="1" <?php checked( ! empty( $item['redirect'] ) ); ?> /><span><?php esc_html_e( 'Redirect after saving (prevents duplicate form submissions)', 'kitfields' ); ?></span></label>
						</div>
					</div>
				</div>
			</div>

			<p class="kit-form-actions">
				<button type="submit" class="button button-primary button-hero"><?php echo $is_edit ? esc_html__( 'Save changes', 'kitfields' ) : esc_html__( 'Create page', 'kitfields' ); ?></button>
				<a class="button button-secondary button-hero" href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'Cancel', 'kitfields' ); ?></a>
			</p>
		</form>
	<?php elseif ( empty( $items ) ) : ?>
		<div class="kit-empty-state">
			<span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No settings pages yet', 'kitfields' ); ?></h2>
			<p><?php esc_html_e( 'Create a settings page to store global site data: logo, phone, address, social links, company details. Then create a field group with the "Settings page" placement rule and select this page.', 'kitfields' ); ?></p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( $new_url ); ?>"><?php esc_html_e( 'Create the first settings page', 'kitfields' ); ?></a>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped kit-table">
			<thead>
				<tr>
					<th class="kit-col-key"><?php esc_html_e( 'Slug', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Page', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Parent', 'kitfields' ); ?></th>
					<th><?php esc_html_e( 'Permissions', 'kitfields' ); ?></th>
					<th class="kit-col-actions"><?php esc_html_e( 'Actions', 'kitfields' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $items as $slug => $cfg ) : ?>
					<?php
					$cfg      = wp_parse_args( $cfg, $defaults );
					$edit_url = add_query_arg( array( 'page' => 'kitfields-options', 'action' => 'edit', 'slug' => rawurlencode( $slug ) ), admin_url( 'admin.php' ) );
					$del_url  = wp_nonce_url( admin_url( 'admin-post.php?action=kitfields_delete_options_page&slug=' . rawurlencode( $slug ) ), 'kitfields_delete_options_page_' . $slug );
					$open_url = add_query_arg( array( 'page' => $slug ), admin_url( 'admin.php' ) );
					$parent_title = '';
					if ( ! empty( $cfg['parent'] ) ) {
						$parent_title = isset( $items[ $cfg['parent'] ]['page_title'] ) ? $items[ $cfg['parent'] ]['page_title'] . ' (' . $cfg['parent'] . ')' : $cfg['parent'];
					}
					?>
					<tr>
						<td class="kit-col-key"><code><?php echo esc_html( $slug ); ?></code></td>
						<td>
							<strong><?php echo esc_html( $cfg['page_title'] ); ?></strong>
							<?php if ( ! empty( $cfg['menu_title'] ) && $cfg['menu_title'] !== $cfg['page_title'] ) : ?>
								<br /><span class="description"><?php echo esc_html( sprintf( /* translators: %s: menu title */ __( 'In the menu: %s', 'kitfields' ), $cfg['menu_title'] ) ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $parent_title ) : ?>
								<?php echo esc_html( $parent_title ); ?>
							<?php else : ?>
								<span class="description"><?php esc_html_e( 'Top level', 'kitfields' ); ?></span>
							<?php endif; ?>
						</td>
						<td><code><?php echo esc_html( $cfg['capability'] ); ?></code></td>
						<td class="kit-col-actions">
							<a class="button button-small button-primary" href="<?php echo esc_url( $open_url ); ?>"><?php esc_html_e( 'Open', 'kitfields' ); ?></a>
							<a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'kitfields' ); ?></a>
							<a class="button button-small kit-button-danger" href="<?php echo esc_url( $del_url ); ?>" data-confirm="<?php esc_attr_e( 'Delete settings page? Global field values will remain in the options table, but the page and its fields will disappear from the admin.', 'kitfields' ); ?>"><?php esc_html_e( 'Delete', 'kitfields' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="kit-table-footnote description"><?php esc_html_e( 'To make fields appear on a settings page, create a field group and add a "Settings page" placement rule → the desired page. Global values are available via kit_get_option( \'field_name\', \'page_slug\' ).', 'kitfields' ); ?></p>
	<?php endif; ?>
</div>
