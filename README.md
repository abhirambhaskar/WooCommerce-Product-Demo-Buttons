\=== WooCommerce Product Demo Buttons ===
Contributors: (your-name)
Tags: woocommerce, product, demo, buttons, gutenberg, block
Requires at least: 5.8
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: [https://www.gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html)

\== Description ==
Adds three custom product fields to WooCommerce products — **Live Preview**, **Demo APP**, and **Demo** — each accepting either a URL or a Media Library file. The plugin provides:

* A meta box on the product edit screen to enter a URL or select/upload a file from Media Library (stored as `attachment:ID` or URL).
* A server-rendered Gutenberg block **Product Demo Buttons** (category: Widgets) which outputs buttons for the fields that are set. Buttons only appear for fields that have values.
* Per-button styling controls inside the block inspector: background color and text color for each of the three buttons, plus global padding, font size and border radius.
* Automatic display on the single product page (buttons render using plugin defaults if no block/attrs provided).

Buttons are styled inline per-block so editor preview (ServerSideRender) matches frontend output.

\== Installation ==

1. Upload the plugin folder `woocommerce-product-demo-buttons` to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Edit a WooCommerce product. Under the "Product Demo Links & Media" meta box, add a full URL (https\://...) or click "Upload/Select" to choose a file from the Media Library for each field.
4. On the product page the demo buttons will appear automatically. You can also insert the **Product Demo Buttons** block in the editor (Widgets category) and set per-button colors and global sizing in the Block Inspector.

\== Usage ==

* To show buttons on a product page automatically: set the product meta fields and open the product on the frontend.
* To show styled buttons inside content using Gutenberg editor: insert the **Product Demo Buttons** block while editing that product. In the Block Inspector choose colors and sizes. The block preview will display only if the product has at least one demo field set.

\== Frequently Asked Questions ==
\= The block shows "Block rendered as empty" in the editor, why? =
This block is server-rendered and will only output markup when it detects you are editing or viewing a product that has at least one of the three demo fields set. Open the product edit screen and set a demo field (URL or media). Then the block will render.

\= Colors I choose in the block aren't appearing on the site =
The plugin applies colors as inline styles per-button. If your theme or a security plugin strips inline styles, colors may be removed. If that happens the plugin can be updated to emit per-block stylesheet rules instead; contact your developer or enable that option in the plugin (ask me and I'll provide the change).

\== Changelog ==
\= 1.4.0 =

* Added per-button color controls in the block inspector.
* Block is server-side rendered and uses product meta values.
* Default frontend and editor styles included.

\== Credits ==
Built by ChatGPT — modify and extend freely under the plugin license.

\== Support ==
If you find bugs or need extra features (per-button icons, modal previews, moving CSS/JS to separate asset files, or a settings page for global defaults), reply and I will update the plugin code.
