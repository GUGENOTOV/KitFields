<?php
/**
 * Field group builder screen.
 *
 * @package KitFields
 *
 * @var array      $group  Group being edited.
 * @var array|null $flash  Flash message.
 * @var string     $action new|edit.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_new     = ( 'new' === $action );
$group_key  = isset( $group['key'] ) ? $group['key'] : '';
$list_url   = admin_url( 'admin.php?page=kitfields' );
$delete_url = wp_nonce_url(
	admin_url( 'admin-post.php?action=kitfields_delete_group&group=' . rawurlencode( $group_key ) ),
	'kitfields_delete_group_' . $group_key
);
?>
<div class="wrap kitfields-wrap kitfields-builder-wrap">
	<h1 class="wp-heading-inline">
		<?php echo $is_new ? esc_html__( 'New field group', 'kitfields' ) : esc_html__( 'Edit field group', 'kitfields' ); ?>
	</h1>
	<a href="<?php echo esc_url( $list_url ); ?>" class="page-title-action"><?php esc_html_e( 'Back to field groups', 'kitfields' ); ?></a>
	<hr class="wp-header-end">

	<?php if ( ! empty( $_GET['renamed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-warning is-dismissible kit-notice">
			<p><?php esc_html_e( 'Some field names are already used in other groups — they were automatically renamed (suffix _2, _3, etc. added). Check the names in the builder.', 'kitfields' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $flash['message'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $flash['type'] ); ?> is-dismissible kit-notice">
			<p><?php echo esc_html( $flash['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="kit-group-form" class="kit-builder" novalidate>
		<input type="hidden" name="action" value="kitfields_save_group" />
		<input type="hidden" name="original_key" value="<?php echo esc_attr( $is_new ? '' : $group_key ); ?>" />
		<input type="hidden" name="group_data" id="kit-group-data" value="" />
		<?php wp_nonce_field( 'kitfields_save_group', 'kitfields_nonce' ); ?>

		<div class="kit-builder__main">

			<div class="kit-panel">
				<div class="kit-panel__head">
					<h2><?php esc_html_e( 'General', 'kitfields' ); ?></h2>
				</div>
				<div class="kit-panel__body kit-form-grid">
					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-group-title"><?php esc_html_e( 'Group name', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<input type="text" id="kit-group-title" class="regular-text" value="<?php echo esc_attr( isset( $group['title'] ) ? $group['title'] : '' ); ?>" placeholder="<?php esc_attr_e( 'For example: Home page fields', 'kitfields' ); ?>" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'Displayed as the title of the meta box or field group.', 'kitfields' ); ?></p>
						</div>
					</div>
					<div class="kit-form-row">
						<label class="kit-form-label" for="kit-group-description"><?php esc_html_e( 'Description', 'kitfields' ); ?></label>
						<div class="kit-form-control">
							<textarea id="kit-group-description" rows="2" class="large-text" placeholder="<?php esc_attr_e( 'Optional hint for editors', 'kitfields' ); ?>"><?php echo esc_textarea( isset( $group['description'] ) ? $group['description'] : '' ); ?></textarea>
						</div>
					</div>
					<div class="kit-form-row">
						<span class="kit-form-label"><?php esc_html_e( 'Status', 'kitfields' ); ?></span>
						<div class="kit-form-control">
							<label class="kit-switch">
								<input type="checkbox" id="kit-group-active" <?php checked( ! empty( $group['active'] ) ); ?> />
								<span><?php esc_html_e( 'Group is active — fields are displayed in the admin and available on the site', 'kitfields' ); ?></span>
							</label>
						</div>
					</div>
				</div>
			</div>

			<div class="kit-panel" id="kit-fields-panel">
				<div class="kit-panel__head">
					<h2><?php esc_html_e( 'Fields', 'kitfields' ); ?></h2>
					<button type="button" class="button button-primary" id="kit-add-field-btn">
						<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
						<?php esc_html_e( 'Add field', 'kitfields' ); ?>
					</button>
				</div>
				<div class="kit-panel__body kit-fields-builder">
					<div class="kit-fields-tree" id="kit-fields-tree" aria-label="<?php esc_attr_e( 'Field structure', 'kitfields' ); ?>"></div>
					<div class="kit-inspector" id="kit-field-inspector" aria-live="polite"></div>
				</div>
			</div>

			<div class="kit-panel">
				<div class="kit-panel__head">
					<h2><?php esc_html_e( 'Placement rules', 'kitfields' ); ?></h2>
					<button type="button" class="button" id="kit-add-location-group">
						<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
						<?php esc_html_e( 'Add a rule group', 'kitfields' ); ?>
					</button>
				</div>
				<div class="kit-panel__body">
					<p class="description kit-rules-help">
						<?php esc_html_e( 'Rules within a rule group are combined with AND. Rule groups are combined with OR. The field group is displayed where at least one rule group matches.', 'kitfields' ); ?>
					</p>
					<div class="kit-rules" id="kit-location-rules"></div>
				</div>
			</div>

			<div class="kit-panel">
				<div class="kit-panel__head">
					<h2><?php esc_html_e( 'Exclusion rules', 'kitfields' ); ?></h2>
					<button type="button" class="button" id="kit-add-exclude-group">
						<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
						<?php esc_html_e( 'Add exception group', 'kitfields' ); ?>
					</button>
				</div>
				<div class="kit-panel__body">
					<p class="description kit-rules-help">
						<?php esc_html_e( 'If at least one exception group matches, the fields are hidden even if the placement rules matched. Exceptions are checked after placement.', 'kitfields' ); ?>
					</p>
					<div class="kit-rules kit-rules--exclude" id="kit-exclude-rules"></div>
				</div>
			</div>

		</div>

		<aside class="kit-builder__side">
			<div class="kit-panel kit-side-card">
				<div class="kit-panel__head">
					<h2><?php esc_html_e( 'Saving', 'kitfields' ); ?></h2>
				</div>
				<div class="kit-panel__body">
					<p class="kit-save-meta"><?php esc_html_e( 'Group key:', 'kitfields' ); ?> <code><?php echo esc_html( $group_key ); ?></code></p>
					<p class="kit-save-meta"><?php esc_html_e( 'Fields in group:', 'kitfields' ); ?> <strong id="kit-top-fields-count">0</strong></p>
					<button type="submit" class="button button-primary button-hero kit-save-btn" id="kit-save-group"><?php esc_html_e( 'Save group', 'kitfields' ); ?></button>
					<?php if ( ! $is_new ) : ?>
						<a class="kit-delete-link" href="<?php echo esc_url( $delete_url ); ?>" data-confirm="<?php esc_attr_e( 'Delete field group? Data saved in post fields will remain in the database. This action cannot be undone.', 'kitfields' ); ?>"><?php esc_html_e( 'Delete group', 'kitfields' ); ?></a>
					<?php endif; ?>
					<a class="kit-back-link" href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( '← Back to field groups', 'kitfields' ); ?></a>
				</div>
			</div>

			<div class="kit-panel kit-side-card">
				<div class="kit-panel__head">
					<h2><?php esc_html_e( 'How to use', 'kitfields' ); ?></h2>
				</div>
				<div class="kit-panel__body kit-help">
					<p><strong><?php esc_html_e( 'In the theme template:', 'kitfields' ); ?></strong></p>
					<pre><code>&lt;?php echo esc_html( kit_get_field( 'hero_title' ) ); ?&gt;

&lt;?php if ( kit_have_rows( 'items' ) ) : ?&gt;
  &lt;?php while ( kit_have_rows( 'items' ) ) : kit_the_row(); ?&gt;
    &lt;?php kit_the_sub_field( 'title' ); ?&gt;
  &lt;?php endwhile; ?&gt;
&lt;?php endif; ?&gt;</code></pre>
					<p><strong><?php esc_html_e( 'Shortcodes:', 'kitfields' ); ?></strong></p>
					<pre><code>[kit_field key="hero_title"]
[kit_field key="cover" format="image" size="large"]
[kit_repeater key="items" columns="3"]</code></pre>
					<p><strong><?php esc_html_e( 'Global fields:', 'kitfields' ); ?></strong></p>
					<pre><code>&lt;?php echo esc_html( kit_get_option( 'phone', 'site-settings' ) ); ?&gt;</code></pre>
					<p class="description"><?php esc_html_e( 'The “KitFields Repeater” widget in Elementor reads the latest rows from the database on every page render.', 'kitfields' ); ?></p>
				</div>
			</div>
		</aside>
	</form>
</div>
