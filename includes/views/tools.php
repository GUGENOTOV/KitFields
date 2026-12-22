<?php
/**
 * Tools screen: export / import / documentation.
 *
 * @package KitFields
 *
 * @var string     $export_json JSON export.
 * @var array|null $flash       Flash message.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$groups_count  = count( KitFields_Data::get_groups() );
$pt_count      = count( KitFields_Data::get_post_types() );
$tax_count     = count( KitFields_Data::get_taxonomies() );
$options_count = count( KitFields_Data::get_options_pages() );

$elementor_active = defined( 'ELEMENTOR_VERSION' ) || did_action( 'elementor/loaded' );
$elementor_pro    = defined( 'ELEMENTOR_PRO_VERSION' );
$dynamic_ready    = class_exists( '\Elementor\Core\DynamicTags\Tag' );

$export_text  = is_string( $export_json ) ? $export_json : '';
$download_name = 'kitfields-export-' . gmdate( 'Ymd-His' ) . '.json';
?>
<div class="wrap kitfields-wrap">
	<h1><?php esc_html_e( 'KitFields Tools', 'kitfields' ); ?></h1>

	<?php if ( ! empty( $flash['message'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $flash['type'] ); ?> is-dismissible kit-notice">
			<p><?php echo esc_html( $flash['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<div class="kit-tools-grid">
		<div class="kit-panel">
			<div class="kit-panel__head">
				<h2><?php esc_html_e( 'Export settings', 'kitfields' ); ?></h2>
			</div>
			<div class="kit-panel__body">
				<p class="description"><?php esc_html_e( 'The JSON contains all field groups (including nested subfields and placement rules), post types, taxonomies, and settings pages. Values saved in posts and options are not included in the export.', 'kitfields' ); ?></p>
				<textarea id="kit-export-json" class="large-text code kit-code-area" rows="14" readonly="readonly" spellcheck="false"><?php echo esc_textarea( $export_text ); ?></textarea>
				<p class="kit-tools-actions">
					<button type="button" class="button button-primary" id="kit-copy-export" data-target="#kit-export-json"><?php esc_html_e( 'Copy JSON', 'kitfields' ); ?></button>
					<button type="button" class="button" id="kit-download-export" data-target="#kit-export-json" data-filename="<?php echo esc_attr( $download_name ); ?>"><?php esc_html_e( 'Download JSON file', 'kitfields' ); ?></button>
					<span class="kit-copy-status" id="kit-copy-status" role="status" aria-live="polite"></span>
				</p>
			</div>
		</div>

		<div class="kit-panel">
			<div class="kit-panel__head">
				<h2><?php esc_html_e( 'Import settings', 'kitfields' ); ?></h2>
			</div>
			<div class="kit-panel__body">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="kit-import-form">
					<input type="hidden" name="action" value="kitfields_import" />
					<?php wp_nonce_field( 'kitfields_import', 'kitfields_import_nonce' ); ?>

					<p>
						<label for="kit-import-file"><strong><?php esc_html_e( 'Export file (.json)', 'kitfields' ); ?></strong></label><br />
						<input type="file" id="kit-import-file" name="import_file" accept=".json,application/json" />
					</p>
					<p>
						<label for="kit-import-json"><strong><?php esc_html_e( '...or paste JSON here', 'kitfields' ); ?></strong></label>
						<textarea id="kit-import-json" name="import_json" class="large-text code kit-code-area" rows="10" spellcheck="false" placeholder='{"plugin":"kitfields","groups":{...}}'></textarea>
					</p>
					<p>
						<label class="kit-switch">
							<input type="checkbox" name="import_replace" value="1" />
							<span><?php esc_html_e( 'Replace all current KitFields settings with the data from the file (full restore). If unchecked, data is merged with existing settings and matching keys are overwritten.', 'kitfields' ); ?></span>
						</label>
					</p>
					<p>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Import', 'kitfields' ); ?></button>
					</p>
					<p class="description"><?php esc_html_e( 'Only field settings are imported. Field values in posts, terms, and options are not changed. If no file is selected, the text from the field above is used.', 'kitfields' ); ?></p>
				</form>
			</div>
		</div>
	</div>

	<div class="kit-panel">
		<div class="kit-panel__head">
			<h2><?php esc_html_e( 'Plugin status', 'kitfields' ); ?></h2>
		</div>
		<div class="kit-panel__body">
			<table class="kit-status-table">
				<tbody>
					<tr>
						<th><?php esc_html_e( 'KitFields version', 'kitfields' ); ?></th>
						<td><code><?php echo esc_html( KITFIELDS_VERSION ); ?></code></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'WordPress / PHP', 'kitfields' ); ?></th>
						<td><?php echo esc_html( get_bloginfo( 'version' ) . ' / ' . PHP_VERSION ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Configuration items', 'kitfields' ); ?></th>
						<td>
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: groups, 2: post types, 3: taxonomies, 4: options pages */
									__( 'Field groups: %1$d · Post types: %2$d · Taxonomies: %3$d · Settings pages: %4$d', 'kitfields' ),
									$groups_count,
									$pt_count,
									$tax_count,
									$options_count
								)
							);
							?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Field types', 'kitfields' ); ?></th>
						<td>
							<span class="kit-badge kit-badge--ok"><?php esc_html_e( '20 types', 'kitfields' ); ?></span>
							<span class="description"><?php esc_html_e( 'Conditional logic, repeaters, groups, tabs, visual editor, files, lists, links, color, Yes / No. All features are free.', 'kitfields' ); ?></span>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'REST API', 'kitfields' ); ?></th>
						<td>
							<span class="kit-badge kit-badge--ok"><?php esc_html_e( 'Active', 'kitfields' ); ?></span>
							<span class="description"><code><?php echo esc_html( rest_url( KitFields_REST::NS . '/options/{slug}' ) ); ?></code> · <?php esc_html_e( 'field', 'kitfields' ); ?> <code>kitfields</code> <?php esc_html_e( 'in posts, terms and users', 'kitfields' ); ?></span>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'WP-CLI', 'kitfields' ); ?></th>
						<td>
							<?php if ( defined( 'WP_CLI' ) && WP_CLI ) : ?>
								<span class="kit-badge kit-badge--ok"><?php esc_html_e( 'Available', 'kitfields' ); ?></span>
								<span class="description"><code>wp kitfields status|groups|fields|get|update|export|import</code></span>
							<?php else : ?>
								<span class="kit-badge kit-badge--off"><?php esc_html_e( 'WP-CLI only', 'kitfields' ); ?></span>
								<span class="description"><code>wp kitfields status|groups|fields|get|update|export|import</code></span>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Elementor', 'kitfields' ); ?></th>
						<td>
							<?php if ( $elementor_active ) : ?>
								<span class="kit-badge kit-badge--ok"><?php esc_html_e( 'Active', 'kitfields' ); ?></span>
								<?php if ( defined( 'ELEMENTOR_VERSION' ) ) : ?>
									<span class="description">v<?php echo esc_html( ELEMENTOR_VERSION ); ?></span>
								<?php endif; ?>
							<?php else : ?>
								<span class="kit-badge kit-badge--off"><?php esc_html_e( 'Inactive', 'kitfields' ); ?></span>
								<span class="description"><?php esc_html_e( 'The “KitFields Repeater” widget will appear after installing and activating Elementor.', 'kitfields' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Elementor Pro / Dynamic Tags', 'kitfields' ); ?></th>
						<td>
							<?php if ( $elementor_pro && $dynamic_ready ) : ?>
								<span class="kit-badge kit-badge--ok"><?php esc_html_e( 'Available', 'kitfields' ); ?></span>
								<span class="description"><?php esc_html_e( 'The KitFields tag group will appear in Dynamic Tags.', 'kitfields' ); ?></span>
							<?php elseif ( ! $elementor_active ) : ?>
								<span class="kit-badge kit-badge--off"><?php esc_html_e( 'Not detected', 'kitfields' ); ?></span>
								<span class="description"><?php esc_html_e( 'Requires Elementor Pro.', 'kitfields' ); ?></span>
							<?php else : ?>
								<span class="kit-badge kit-badge--warn"><?php esc_html_e( 'Elementor Pro required', 'kitfields' ); ?></span>
								<span class="description"><?php esc_html_e( 'Dynamic Tags are registered automatically when Elementor Pro is active.', 'kitfields' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>

	<div class="kit-panel kit-docs-panel">
		<div class="kit-panel__head">
			<h2><?php esc_html_e( 'Documentation', 'kitfields' ); ?></h2>
		</div>
		<div class="kit-panel__body kit-docs">
			<div class="kit-docs-col">
				<h3><?php esc_html_e( 'Template PHP functions', 'kitfields' ); ?></h3>
				<pre><code>&lt;?php
// Current post field value (formatted).
echo esc_html( kit_get_field( 'hero_title' ) );

// Value from another source.
kit_the_field( 'hero_title', 42 );               // post ID 42
kit_get_option( 'phone', 'site-settings' );      // global field
kit_get_field( 'color', 'term_15' );             // term meta
kit_get_field( 'position', 'user_3' );           // user meta
kit_get_field( 'partner', 'options:site-settings' ); // global field directly

// Raw value from the database (unformatted).
$raw = kit_get_field( 'items', null, false );

// Image ("Array" return format by default).
$img = kit_get_field( 'cover' );
if ( $img ) {
    echo '&lt;img src="' . esc_url( $img['url'] ) . '" alt="' . esc_attr( $img['alt'] ) . '"&gt;';
}
kit_image( 'cover', null, 'large' );             // ready-to-use &lt;img&gt; tag

// Gallery.
foreach ( (array) kit_get_field( 'gallery' ) as $image ) {
    echo '&lt;img src="' . esc_url( $image['url'] ) . '" alt=""&gt;';
}

// Group: access by dot-separated path.
$tel = kit_get_field( 'contacts.phone' );

// All source fields (name => value); can be limited by type.
$all = kit_get_fields( 42 );
$txt = kit_get_fields( 42, array( 'text', 'email' ) );

// Check whether a field exists and get all settings page values.
if ( kit_has_field( 'hero_title' ) ) { /* ... */ }
$opts = kit_get_options( 'site-settings' );

// New types: Yes / No → bool; select/checkboxes → value, label, or array.
$flag  = kit_get_field( 'is_featured' );            // true / false
$tags  = kit_get_field( 'features' );               // array of values (return_format)
$link  = kit_get_field( 'cta_link' );               // url, title, target, rel
kit_the_link( 'cta_link', 42, array( 'class' => 'btn', 'text' => 'Learn more' ) );
$file  = kit_get_field( 'presentation' );           // array: url, filename, filesize_formatted, ...
$html  = KitFields_Fields::link_html( $link, array( 'class' => 'btn' ) );

// Repeater.
if ( kit_have_rows( 'items' ) ) :
    while ( kit_have_rows( 'items' ) ) : kit_the_row();
        kit_the_sub_field( 'title' );
        $icon = kit_get_sub_field( 'icon' );
    endwhile;
endif;

// Update a value from code.
kit_update_field( 'hero_title', 'New title', 42 );
kit_update_fields( array( 'hero_title' => 'Title', 'is_featured' => true ), 42 );
?&gt;</code></pre>
			</div>
			<div class="kit-docs-col">
				<h3><?php esc_html_e( 'Shortcodes', 'kitfields' ); ?></h3>
				<pre><code>[kit_field key="hero_title"]

&lt;!-- With fallback and CSS class --&gt;
[kit_field key="subtitle" fallback="Default text" class="lead"]

&lt;!-- Image --&gt;
[kit_field key="cover" format="image" size="large" alt="Cover"]

&lt;!-- Gallery in 3 columns --&gt;
[kit_field key="gallery" format="gallery" size="medium" columns="3"]

&lt;!-- Global field --&gt;
[kit_field key="phone" source="options:site-settings"]

&lt;!-- New formats: link, email, file, URL, color, list --&gt;
[kit_field key="cta_link" text="Learn more" target="_blank" class="btn"]
[kit_field key="email" format="mailto" text="Contact us"]
[kit_field key="presentation" format="file" text="Download PDF"]
[kit_field key="site_url" format="url"]
[kit_field key="brand_color" format="color"]
[kit_field key="features" format="list"]
[kit_field key="features" separator=" · "]

&lt;!-- Repeater --&gt;
[kit_repeater key="items" columns="3" fields="icon,title,text" show_labels="no"]</code></pre>

				<h3><?php esc_html_e( 'Conditional logic', 'kitfields' ); ?></h3>
				<ul class="kit-docs-list">
					<li>In the field inspector, open the “Conditional logic” section: add a condition (AND) or condition group (OR), then select the source field, operator, and value.</li>
					<li>Operators: <code>==</code>, <code>!=</code>, <code>&gt;</code>, <code>&lt;</code>, <code>&gt;=</code>, <code>&lt;=</code>, <code>contains</code>, <code>not_contains</code>, <code>empty</code>, <code>not_empty</code>, <code>checked</code>, <code>unchecked</code>.</li>
					<li>The source field must be in the same scope: a neighboring field in the group, a neighboring subfield in the same repeater row, or a subfield of the same parent.</li>
					<li>Visibility is recalculated on the fly when typing, changing media fields, color, or TinyMCE, adding/removing/dragging repeater rows, and switching tabs. Hidden fields are not deleted and keep their values.</li>
				</ul>

				<h3><?php esc_html_e( 'REST API and WP-CLI', 'kitfields' ); ?></h3>
				<pre><code># Read a post (the response includes a "kitfields" object).
GET /wp-json/wp/v2/posts/42

# Update post fields (requires edit_post capability).
POST /wp-json/wp/v2/posts/42
{ "kitfields": { "hero_title": "New title", "is_featured": true } }

# Settings page: read and update.
GET  /wp-json/kitfields/v1/options/site-settings
POST /wp-json/kitfields/v1/options/site-settings
{ "fields": { "phone": "+1 555 000-00-00" } }

# WP-CLI.
wp kitfields status
wp kitfields groups --active
wp kitfields fields --type=select
wp kitfields get hero_title --source=42 --format=json
wp kitfields update features '["one","two"]' --source=42
wp kitfields export --file=kitfields-export.json
wp kitfields import kitfields-export.json --replace</code></pre>
				<ul class="kit-docs-list">
					<li>Field <code>kitfields</code> is available for public post types (except attachments), terms of public taxonomies, and users. Updating requires <code>edit_post</code> / <code>edit_term</code> / <code>edit_user</code>.</li>
					<li>The route <code>/wp-json/kitfields/v1/options/{slug}</code> requires the settings page capability (default <code>manage_options</code>).</li>
					<li>Events: <code>kitfields/update_field</code> after updates via API/REST/CLI, <code>kitfields/save_value</code> and <code>kitfields/save_group</code> after saving forms, <code>kitfields/rest/options_updated</code> after a REST settings update.</li>
				</ul>

				<h3><?php esc_html_e( 'Elementor', 'kitfields' ); ?></h3>
				<ul class="kit-docs-list">
					<li><strong>KitFields Repeater</strong> — a widget in the KitFields category: select a repeater and a data source (current post, settings page, or a specific post by ID). The widget reads rows from the database on every render, so changes in the admin appear on the site immediately.</li>
					<li>In the widget settings, for each subfield you can configure: visibility, text before/after, fallback, HTML tag, number format, image size and link, as well as styles (color, typography, padding, corner radius, shadows, gallery columns).</li>
					<li>16 subfield types are supported: text, number, date, text area, email, URL, color, Yes / No, select, radio buttons, checkboxes, visual editor, link (text and target), file (text and target), image, gallery.</li>
					<li><strong>Dynamic Tags (Elementor Pro)</strong>: “KitFields: Text / Number / Date / Select”, “KitFields: URL / Link / File”, “KitFields: Image”, “KitFields: Gallery”. Selection fields output labels, Yes / No outputs the configured texts, and links and files output URLs. Group fields support paths like <code>group.subfield</code>.</li>
				</ul>

				<h3><?php esc_html_e( 'Field types', 'kitfields' ); ?></h3>
				<ul class="kit-docs-list">
					<li><strong>E-mail / URL</strong> — validation and sanitization of the value (<code>sanitize_email</code>, <code>esc_url_raw</code>).</li>
					<li><strong>Color</strong> — palette + HEX; stored in lowercase (<code>#rgb</code>, <code>#rrggbb</code>, <code>#rrggbbaa</code>).</li>
					<li><strong>Yes / No</strong> — toggle or checkbox, with labels <code>on_text</code> / <code>off_text</code>; <code>kit_get_field()</code> returns <code>bool</code>.</li>
					<li><strong>Select / Radio buttons / Checkboxes</strong> — options in "value : label" format (or "value | label"); <code>return_format</code>: <code>value</code>, <code>label</code>, <code>both</code> (array <code>value</code>/<code>label</code>). Multiple selection always returns an array.</li>
					<li><strong>Visual editor</strong> — TinyMCE in top-level fields, a text area in nested fields; <code>format="wpautop"</code> (default) or <code>raw</code>.</li>
					<li><strong>Link</strong> — an array <code>url</code>, <code>title</code>, <code>target</code>, <code>rel</code> or a URL string (<code>return_format="url"</code>); helpers <code>kit_the_link()</code>, <code>kit_get_link()</code>, <code>KitFields_Fields::link_html()</code>.</li>
					<li><strong>File</strong> — attachment ID; <code>return_format</code>: <code>array</code> (ID, url, title, filename, filesize, filesize_formatted, mime_type, icon, is_image…), <code>url</code>, <code>id</code>; the MIME type filter supports <code>image/*</code>.</li>
				</ul>

				<h3><?php esc_html_e( 'Data storage', 'kitfields' ); ?></h3>
				<ul class="kit-docs-list">
					<li>Posts, terms, users — <code>wp_postmeta</code>, <code>wp_termmeta</code>, <code>wp_usermeta</code>, where the key is the field name.</li>
					<li>Global fields — options <code>kitfields_opt_{page_slug}_{field_name}</code>.</li>
					<li>Configuration — options <code>kitfields_field_groups</code>, <code>kitfields_post_types</code>, <code>kitfields_taxonomies</code>, <code>kitfields_options_pages</code>.</li>
					<li>Images and galleries are stored as attachment IDs; a gallery is an array of IDs. A repeater is an array of associative arrays keyed by subfield names.</li>
				</ul>
			</div>
		</div>
	</div>
</div>
