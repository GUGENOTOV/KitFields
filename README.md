<div align="center">

    # KitFields

**Flexible Custom Fields, CPT, Taxonomy & Options Page Builder for WordPress**

[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg?style=flat-square)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B.svg?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4.svg?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Elementor](https://img.shields.io/badge/Elementor-Compatible-92003B.svg?style=flat-square&logo=elementor&logoColor=white)](https://elementor.com/)
[![WP-CLI](https://img.shields.io/badge/WP--CLI-Supported-333333.svg?style=flat-square)](https://wp-cli.org/)

*20 field types · Conditional logic · Repeaters & groups · Custom Post Types · Taxonomies · Global options pages · REST API · WP-CLI · Elementor*

[Features](#-features) • [Installation](#-installation) • [Usage Examples](#-usage-examples) • [Elementor](#-elementor-integration) • [Architecture](#-architecture--data-storage) • [Hooks](#-developer-hooks) • [FAQ](#-faq)

</div>

---

> Flexible custom fields builder: 20 field types, conditional logic, repeaters and groups, custom post types and taxonomies, global options pages, shortcodes, REST API, WP-CLI, dynamic tags, and a repeater widget for Elementor.  

---

## ✨ Features

| Module | Capabilities |
| :--- | :--- |
| **20 Field Types** | Text, Number, Date, Textarea, Email, URL, Color, True/False, Select, Radio, Checkboxes, TinyMCE, Link, File, Image, Gallery, Repeater, Group, Message, Tabs |
| **Conditional Logic** | Real-time `OR` groups / `AND` rules with 12 operators directly in the WordPress admin |
| **Location Rules** | Posts, Pages, CPTs, Page Templates, Taxonomies, Terms, Options Pages, Users, and Exclusion rules |
| **CPTs & Taxonomies** | Register custom post types and taxonomies with automatic permalink rewrite flushing |
| **Global Options Pages** | Top-level or submenu admin pages with custom capability checks |
| **REST API** | Built-in `kitfields` field on standard WP endpoints + dedicated options page routes |
| **WP-CLI** | Inspect, query, update, export, and import fields and configurations from the terminal |
| **Elementor** | **KitFields Repeater** widget (free Elementor) & **Dynamic Tags** (Elementor Pro) |
| **Tools** | JSON export/import (replace or merge), status diagnostics, and built-in documentation |

<details>
<summary><b>View all 20 field types</b></summary>
<br>

| # | Field Type | Key Settings & Return Formats |
| :-: | :--- | :--- |
| 1 | **Text** | Placeholder, default value, prefix/suffix, max length |
| 2 | **Number** | Min, max, step, prefix/suffix |
| 3 | **Date** | Calendar picker, custom display format, first day of week |
| 4 | **Textarea** | Row count, placeholder, default value, max length |
| 5 | **Email** | Validation & sanitization, placeholder, prefix/suffix |
| 6 | **URL** | Validation & sanitization, placeholder, prefix/suffix |
| 7 | **Color** | Palette picker & manual HEX input (`#RGB`, `#RRGGBB`, `#RRGGBBAA`) |
| 8 | **True / False** | Toggle or checkbox, custom ON/OFF labels |
| 9 | **Select** | Single/multiple choice, `value : label` format; returns value, label, or pair |
| 10 | **Radio Buttons** | Single choice, horizontal (inline) or vertical (column) layout |
| 11 | **Checkboxes** | Multiple choice, horizontal (inline) or vertical (column) layout |
| 12 | **WYSIWYG Editor** | Full TinyMCE in top-level fields, textarea in nested/repeater/AJAX fields, autop |
| 13 | **Link** | URL, text, new tab; returns array (`url`, `title`, `target`, `rel`) or URL string |
| 14 | **File** | Media library picker, MIME restrictions (`image/*`); returns array, URL, or ID |
| 15 | **Image** | Media library picker, preview size, file type restrictions |
| 16 | **Gallery** | Multiple images, drag-and-drop sorting, count limit, file type restrictions |
| 17 | **Repeater** | Unlimited nested rows; Block/Table/Row layouts, min/max rows, drag sorting |
| 18 | **Group** | Logical subfield grouping; Block/Row/Table layouts |
| 19 | **Message** | Informational block for editors (HTML supported) |
| 20 | **Tabs** | Split fields into top or left tabs; supports "End Tabs" |

</details>

<details>
<summary><b>Conditional logic operators (12)</b></summary>
<br>

- Combine rules with `AND` inside a group and `OR` across groups.
- **Operators:** equal, not equal, greater than, less than, greater than or equal to, less than or equal to, contains, does not contain, empty, not empty, checked/on, unchecked/off.
- Works in real time inside the WordPress admin (including TinyMCE and media fields). Values of hidden fields are preserved as-is.

</details>

---

## 📦 Installation

1. Download the latest `kitfields-*.zip` archive from the **[Releases](../../releases)** page.
2. In your WordPress admin panel, go to **Plugins → Add New → Upload Plugin**.
3. Upload the archive, click **Install Now**, and then **Activate**.
4. Open **KitFields → Field Groups → Add Group** to start building.

**Requirements:** WordPress `6.0+` · PHP `7.4+`  
*(Free Elementor is sufficient for the Repeater widget; Elementor Pro is required for Dynamic Tags.)*

---

## 🚀 Usage Examples

### 1. Theme Templates (PHP)

```php
<?php
// Basic field
$subtitle = kit_get_field( 'hero_subtitle' );
if ( $subtitle ) {
    printf( '<p class="hero__subtitle">%s</p>', esc_html( $subtitle ) );
}

// Link (array: url, title, target, rel)
$cta = kit_get_link( 'hero_cta' );
if ( ! empty( $cta['url'] ) ) {
    printf(
        '<a class="btn" href="%s" target="%s" rel="%s">%s</a>',
        esc_url( $cta['url'] ),
        esc_attr( $cta['target'] ?: '_self' ),
        esc_attr( $cta['rel'] ?: '' ),
        esc_html( $cta['title'] ?: $cta['url'] )
    );
}

// Repeater
if ( kit_have_rows( 'features' ) ) :
    echo '<ul class="features-grid">';
    while ( kit_have_rows( 'features' ) ) :
        kit_the_row();
        $title = kit_get_sub_field( 'title' );
        $icon  = kit_get_sub_field( 'icon' );

        echo '<li class="features-grid__item">';
        if ( $icon ) {
            echo kit_get_image_html( $icon, 'thumbnail' );
        }
        echo '<span>' . esc_html( $title ) . '</span>';
        echo '</li>';
    endwhile;
    echo '</ul>';
    kit_reset_rows();
endif;

// Global option
$phone = kit_get_option( 'company_phone', 'general' );
```

<details>
<summary><b>All available PHP template functions & helpers</b></summary>
<br>

**Functions:**
`kit_get_field()`, `kit_the_field()`, `kit_the_escaped_field()`, `kit_get_field_object()`, `kit_has_field()`, `kit_get_fields()`, `kit_get_options()`, `kit_the_link()`, `kit_get_link()`, `kit_have_rows()`, `kit_the_row()`, `kit_get_sub_field()`, `kit_the_sub_field()`, `kit_get_row()`, `kit_reset_rows()`, `kit_rewind_rows()`, `kit_get_option()`, `kit_the_option()`, `kit_update_field()`, `kit_update_fields()`, `kit_get_image_html()`, `kit_image()`

**Formatting Helpers:**
`KitFields_Fields::link_html()`, `KitFields_Fields::normalize_link()`, `KitFields_Fields::format_true_false()`, `KitFields_Fields::format_true_false_text()`, `KitFields_Fields::field_choices()`, `KitFields_Fields::attachment_array()`

</details>

### 2. Shortcodes

```text
[kit_field key="hero_title" fallback="Default Title" class="hero__title"]
[kit_field key="hero_image" format="image" size="large"]
[kit_field key="gallery_photos" format="gallery" columns="3"]
[kit_field key="cta_link" format="link" text="Learn more" target="_blank"]
[kit_repeater key="features" columns="3" fields="icon,title,text" show_labels="no"]
```

*Supported `format` values for `[kit_field]`: `image`, `gallery`, `url`, `link`, `mailto`, `file`, `color`, `list` (or `separator=", "`), and `raw`.*

### 3. REST API

```bash
# Get fields from a global options page
curl -s -X GET "https://example.com/wp-json/kitfields/v1/options/general" \
  -H "Authorization: Bearer <TOKEN>"

# Update an options page (requires page capability, default: manage_options)
curl -s -X POST "https://example.com/wp-json/kitfields/v1/options/general" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"fields":{"company_phone":"+1 (555) 000-0000"}}'

# Update post meta fields via the standard WP endpoint (requires edit_post)
curl -s -X POST "https://example.com/wp-json/wp/v2/posts/42" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"kitfields":{"hero_title":"New Title","tags_list":["php","wp"]}}'
```

### 4. WP-CLI

```bash
wp kitfields status
wp kitfields groups --active --format=table
wp kitfields fields --group=hero_group --type=text
wp kitfields get hero_title --source=42
wp kitfields update hero_title "Updated Title" --source=42
wp kitfields export --file=kitfields-backup.json
wp kitfields import kitfields-backup.json --replace
```

---

## 🎨 Elementor Integration

- **KitFields Repeater Widget (Free Elementor):** Choose a repeater and data source (current post, options page, or specific post ID), switch between grid and list layouts, and customize per-subfield visibility, before/after text, fallback, HTML tag, number formatting, image sizes/links, typography, shadows, borders, and spacing. Supports 16 direct subfield types and reads live rows on every page render.
- **Dynamic Tags (Elementor Pro):** Registers under the **KitFields** group with tags for **Text / Number / Date / Choice**, **URL / Link / File**, **Image**, and **Gallery**. Supports `group.subfield` paths and automatically detects whether the source is a post, global option, taxonomy term, or user profile.

---

## 🗄 Architecture & Data Storage

- **Posts / Terms / Users:** `wp_postmeta`, `wp_termmeta`, `wp_usermeta` (meta key matches the field name).
- **Global Options:** `wp_options` under `kitfields_opt_{page_slug}_{field_name}`.
- **Plugin Configuration:** `kitfields_field_groups`, `kitfields_post_types`, `kitfields_taxonomies`, `kitfields_options_pages`.
- **On Uninstall:** Only plugin settings, global option values, and transients are removed. Data stored on posts, terms, and user profiles is preserved.

---

## 🔌 Developer Hooks

| Hook | Description |
| :--- | :--- |
| `kitfields/update_field` | Fires after updating a value via PHP API, REST API, or WP-CLI |
| `kitfields/save_value` | Fires after saving a field value from an admin form |
| `kitfields/save_value/name={name}` | Same as above, targeted to a specific field name |
| `kitfields/save_group` | Fires after saving all fields in a group |
| `kitfields/link_html` | Filters the generated HTML for link fields |
| `kitfields/use_wysiwyg_editor` | Filters whether TinyMCE is used for a field |
| `kitfields/imported` | Fires after importing JSON configuration |
| `kitfields/rest/options_updated` | Fires after updating options page fields via REST API |

---

## ❓ FAQ

<details>
<summary><b>Is KitFields free? Is there a Pro version?</b></summary>
<br>
Yes, it is 100% free with no Pro edition or paid locks. All 20 field types, conditional logic, repeaters, groups, options pages, REST API, WP-CLI, and Elementor integration are unlocked out of the box.
</details>

<details>
<summary><b>How do I configure choices for Select, Radio, and Checkboxes?</b></summary>
<br>
Enter one choice per line using <code>value : label</code> (colon or pipe <code>|</code> separator). If no label is provided, it defaults to the value.
</details>

<details>
<summary><b>Are nested repeaters supported inside the Elementor widget?</b></summary>
<br>
The Elementor widget renders 16 direct subfield types. For nested groups or repeaters inside rows, use the PHP template functions or the <code>[kit_repeater]</code> shortcode.
</details>

---

## 📄 License

Distributed under the **[GNU General Public License v3.0](LICENSE)**.

<div align="center">

Copyright © 2026 **GUGENOTOV**

</div>
