=== ForgeHub Duplicate Post ===
Contributors: wpforgehub
Tags: duplicate post, clone page, duplicate product, woocommerce, bulk clone
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One-click post, page, and WooCommerce product cloning with featured images, taxonomies, custom fields, and bulk duplication.

== Description ==

**ForgeHub Duplicate Post** lets editors and store managers clone any post or page into a clean draft with a single click—preserving title, block/classic content, featured image, categories, tags, and custom fields without bloating your admin panel.

Configure exactly which elements get copied, choose whether to jump straight into the new draft editor or stay on the list screen, and keep your site fast with zero frontend footprint.

### Key Features (Free Version)
* **One-Click Clone for Posts & Pages**: Adds a clean **Clone** row action directly to the Posts and Pages list tables.
* **Complete Content Preservation**: Copies title, content, excerpt, page hierarchy, menu order, and template settings into a safe draft.
* **Featured Image, Taxonomies & Custom Fields**: Granular checkboxes let you copy featured images, categories, tags, and post meta while automatically excluding unsafe edit-lock keys.
* **Flexible Post-Clone Redirect**: Open the newly cloned draft immediately in the editor or stay on the list table with an instant confirmation link.
* **Zero Frontend Footprint & Secure**: Strictly nonce-protected and capability-checked with zero frontend CSS/JS and WCAG 2.1 AA compliant settings.

### Pro Features (Separate Commercial Plugin)
Need WooCommerce product & variation cloning, bulk duplication, custom prefixes/suffixes, or role-based access rules? The separate commercial Pro edition is available at [WPForgeHub](https://wpforgehub.com/product/duplicate-post/) and is not bundled in this free plugin:
* **WooCommerce Product & Variation Cloning**: Duplicate simple and variable WooCommerce products including all child variations, attributes, prices, gallery images, and automatic safe SKU suffixes.
* **Bulk Clone Action**: Select multiple posts, pages, products, or custom post types and duplicate them all at once from the Bulk Actions dropdown.
* **Custom Title Prefix & Suffix**: Define your own prefix/suffix templates and default status (`Draft` or `Pending Review`) for cloned items.
* **Role-Based Permission Rules**: Choose exactly which user roles (Administrator, Editor, Author, Shop Manager, etc.) are permitted to clone content.

== Installation ==

1. Upload the `forgehub-duplicate-post` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu.
3. Visit **Posts** or **Pages** and click **Clone**, or customize cloning behavior in **Settings > Duplicate Post**.

== Frequently Asked Questions ==

= Are cloned posts published immediately? =
No. Cloned posts and pages are always created safely as **Drafts** so you can review and edit them before publishing.

= Does it copy featured images and custom fields? =
Yes. Featured images, categories, tags, and custom fields (post meta) are all copied by default and can be toggled individually in **Settings > Duplicate Post**.

= Does it load any scripts on the frontend of my site? =
No. ForgeHub Duplicate Post runs exclusively inside `wp-admin` and adds zero frontend scripts or stylesheets.

= Can I duplicate WooCommerce variable products with all variations? =
Yes, full WooCommerce product and variation cloning (with automatic SKU conflict avoidance) is included in the Pro edition.

== Screenshots ==

1. ForgeHub Duplicate Post settings panel with granular cloning checkboxes, post-clone redirect selector, and clean WCAG 2.1 AA admin design.

== Changelog ==

= 1.0.0 =
* Initial stable release with one-click post and page draft cloning, featured image, taxonomy, and post meta duplication, granular settings, and Pro WooCommerce product/variation cloning, bulk clone action, custom prefix/suffix, and role-based permissions.
