<?php
/**
 * Plugin Name: WooCommerce Product Demo Buttons
 * Description: Adds three custom fields to WooCommerce products (Live Preview, Demo APP, Demo) with media uploader or URL input, and provides a Gutenberg block/shortcode that outputs fully styled buttons only if links/files exist. Single-file plugin. Allows per-button color selection and size/rounding controls in the block inspector. Server-side rendered so editor preview matches frontend.
 * Version: 1.4.0
 * Author: ChatGPT
 * Text Domain: wc-product-demo-buttons
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WC_Product_Demo_Buttons {

    const META_KEYS = [
        'live_preview' => '_wc_demo_live_preview',
        'demo_app'     => '_wc_demo_app',
        'demo_generic' => '_wc_demo_generic',
    ];

    public function __construct() {
        // Admin
        add_action( 'add_meta_boxes', [ $this, 'add_product_meta_box' ] );
        add_action( 'save_post', [ $this, 'save_product_meta' ], 10, 2 );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );

        // Frontend
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend_assets' ] );
        add_action( 'woocommerce_single_product_summary', [ $this, 'display_demo_buttons_on_single' ], 35 );

        // Block
        add_action( 'init', [ $this, 'register_gutenberg_block' ] );
    }

    /* ---------------- Admin meta box ---------------- */
    public function add_product_meta_box() {
        add_meta_box(
            'wc-product-demo-buttons',
            __( 'Product Demo Links & Media', 'wc-product-demo-buttons' ),
            [ $this, 'render_meta_box' ],
            'product',
            'normal',
            'high'
        );
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'wc_product_demo_buttons_nonce', 'wc_product_demo_buttons_nonce_field' );

        $live_preview = get_post_meta( $post->ID, self::META_KEYS['live_preview'], true );
        $demo_app     = get_post_meta( $post->ID, self::META_KEYS['demo_app'], true );
        $demo_generic = get_post_meta( $post->ID, self::META_KEYS['demo_generic'], true );

        ?>
        <style>
            .wc-demo-admin-row{display:flex;align-items:flex-start;gap:12px;margin-bottom:12px}
            .wc-demo-admin-label{width:140px;font-weight:600}
            .wc-demo-admin-input{flex:1}
            .wc-demo-admin-preview{margin-top:6px;font-size:12px;color:#555}
            .wc-demo-admin-note{font-size:12px;color:#666;margin-top:6px}
            .wc-demo-admin-input input{width:70%}
        </style>

        <div class="wc-demo-admin-row">
            <div class="wc-demo-admin-label"><?php esc_html_e( 'Live Preview', 'wc-product-demo-buttons' ); ?></div>
            <div class="wc-demo-admin-input">
                <input type="text" name="wc_demo_live_preview" id="wc_demo_live_preview" value="<?php echo esc_attr( $live_preview ); ?>" />
                <button type="button" class="button wc-demo-upload-btn" data-target="#wc_demo_live_preview"><?php esc_html_e( 'Upload/Select', 'wc-product-demo-buttons' ); ?></button>
                <div class="wc-demo-admin-preview" id="wc_demo_live_preview_preview"><?php echo $this->format_preview_text( $live_preview ); ?></div>
                <div class="wc-demo-admin-note"><?php esc_html_e( 'Enter a URL (https://...) or Upload/Select from Media Library. Stored as URL or attachment:ID.', 'wc-product-demo-buttons' ); ?></div>
            </div>
        </div>

        <div class="wc-demo-admin-row">
            <div class="wc-demo-admin-label"><?php esc_html_e( 'Demo APP', 'wc-product-demo-buttons' ); ?></div>
            <div class="wc-demo-admin-input">
                <input type="text" name="wc_demo_app" id="wc_demo_app" value="<?php echo esc_attr( $demo_app ); ?>" />
                <button type="button" class="button wc-demo-upload-btn" data-target="#wc_demo_app"><?php esc_html_e( 'Upload/Select', 'wc-product-demo-buttons' ); ?></button>
                <div class="wc-demo-admin-preview" id="wc_demo_app_preview"><?php echo $this->format_preview_text( $demo_app ); ?></div>
            </div>
        </div>

        <div class="wc-demo-admin-row">
            <div class="wc-demo-admin-label"><?php esc_html_e( 'Demo', 'wc-product-demo-buttons' ); ?></div>
            <div class="wc-demo-admin-input">
                <input type="text" name="wc_demo_generic" id="wc_demo_generic" value="<?php echo esc_attr( $demo_generic ); ?>" />
                <button type="button" class="button wc-demo-upload-btn" data-target="#wc_demo_generic"><?php esc_html_e( 'Upload/Select', 'wc-product-demo-buttons' ); ?></button>
                <div class="wc-demo-admin-preview" id="wc_demo_generic_preview"><?php echo $this->format_preview_text( $demo_generic ); ?></div>
            </div>
        </div>
        <?php
    }

    private function format_preview_text( $value ) {
        if ( empty( $value ) ) return '';
        if ( preg_match( '#^attachment:(\d+)$#', $value, $m ) ) {
            $url = wp_get_attachment_url( intval( $m[1] ) );
            if ( $url ) {
                return sprintf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $url ), esc_html( basename( $url ) ) );
            }
            return esc_html( $value );
        }
        return sprintf( '<a href="%1$s" target="_blank" rel="noopener">%1$s</a>', esc_url( $value ) );
    }

    public function save_product_meta( $post_id, $post ) {
        if ( 'product' !== $post->post_type ) return;
        if ( ! isset( $_POST['wc_product_demo_buttons_nonce_field'] ) || ! wp_verify_nonce( $_POST['wc_product_demo_buttons_nonce_field'], 'wc_product_demo_buttons_nonce' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        $fields = [
            'live_preview' => self::META_KEYS['live_preview'],
            'demo_app'     => self::META_KEYS['demo_app'],
            'demo_generic' => self::META_KEYS['demo_generic'],
        ];

        foreach ( $fields as $input_name => $meta_key ) {
            $posted_key = 'wc_demo_' . $input_name;
            if ( isset( $_POST[ $posted_key ] ) ) {
                $raw = wp_unslash( $_POST[ $posted_key ] );
                $san = $this->sanitize_meta_value( $raw );
                if ( $san ) {
                    update_post_meta( $post_id, $meta_key, $san );
                } else {
                    delete_post_meta( $post_id, $meta_key );
                }
            } else {
                delete_post_meta( $post_id, $meta_key );
            }
        }
    }

    private function sanitize_meta_value( $value ) {
        $value = trim( $value );
        if ( $value === '' ) return '';
        if ( ctype_digit( $value ) ) {
            $id = intval( $value );
            if ( get_post_type( $id ) === 'attachment' ) return 'attachment:' . $id;
        }
        if ( preg_match( '#^attachment:(\d+)$#', $value, $m ) ) {
            $id = intval( $m[1] );
            if ( get_post_type( $id ) === 'attachment' ) return 'attachment:' . $id;
            return '';
        }
        if ( filter_var( $value, FILTER_VALIDATE_URL ) ) {
            return esc_url_raw( $value );
        }
        return '';
    }

    /* ---------------- Admin assets (media uploader) ---------------- */
    public function enqueue_admin_assets() {
        global $post_type;
        if ( 'product' !== $post_type ) return;

        wp_enqueue_media();

        // Inline admin JS: opens WP media frame and writes "attachment:ID" into target input
        $inline = <<<'JS'
(function(){
    function openUploader(targetSelector){
        var target = document.querySelector(targetSelector);
        if (!target) return;
        var frame = wp.media({
            title: 'Select or Upload Media',
            button: { text: 'Use this' },
            multiple: false
        });
        frame.on('select', function(){
            var attachment = frame.state().get('selection').first().toJSON();
            target.value = 'attachment:' + attachment.id;
            var preview = document.querySelector(targetSelector + '_preview');
            if ( preview ) {
                preview.innerHTML = '<a href="' + attachment.url + '" target="_blank" rel="noopener">' + attachment.filename + '</a>';
            }
        });
        frame.open();
    }
    document.addEventListener('click', function(e){
        var btn = e.target.closest('.wc-demo-upload-btn');
        if ( btn ) {
            var target = btn.getAttribute('data-target');
            if ( target && target.charAt(0) !== '#' ) target = '#' + target;
            openUploader(target);
            e.preventDefault();
        }
    });
})();
JS;
        wp_register_script( 'wc-demo-admin-inline', false );
        wp_add_inline_script( 'wc-demo-admin-inline', $inline );
        wp_enqueue_script( 'wc-demo-admin-inline' );
    }

    /* ---------------- Frontend default styles ---------------- */
    public function enqueue_frontend_assets() {
        // Default CSS; block's per-button inline styles will override these defaults.
        $css = "
            .wc-demo-buttons{display:flex;gap:12px;flex-wrap:wrap;margin:16px 0}
            .wc-demo-buttons a.wc-demo-btn{
                background-color:#0073aa;
                color:#ffffff;
                font-size:15px;
                padding:10px 18px;
                border-radius:8px;
                text-decoration:none;
                display:inline-block;
                transition:all .18s ease;
                box-shadow:0 3px 6px rgba(0,0,0,0.08);
            }
            .wc-demo-buttons a.wc-demo-btn:hover{ transform:translateY(-2px); filter:brightness(.95); }
        ";
        wp_register_style( 'wc-demo-frontend-style', false );
        wp_add_inline_style( 'wc-demo-frontend-style', $css );
        wp_enqueue_style( 'wc-demo-frontend-style' );
    }

    /* ---------------- Build markup: maps existing meta to items and applies per-button attrs ---------------- */
    private function get_buttons_markup( $product_id, $attrs = [] ) {
        // Read product metas
        $meta_values = [
            'live_preview' => get_post_meta( $product_id, self::META_KEYS['live_preview'], true ),
            'demo_app'     => get_post_meta( $product_id, self::META_KEYS['demo_app'], true ),
            'demo_generic' => get_post_meta( $product_id, self::META_KEYS['demo_generic'], true ),
        ];

        // Build list of only existing buttons in order: live_preview, demo_app, demo_generic
        $items = [];
        foreach ( $meta_values as $key => $val ) {
            if ( ! empty( $val ) ) {
                $url = $this->resolve_meta_to_url( $val );
                if ( $url ) {
                    $label = $this->label_for_key( $key );
                    $items[] = [ 'key' => $key, 'label' => $label, 'url' => $url ];
                }
            }
        }

        if ( empty( $items ) ) return '';

        // Attributes: per-button colors
        // Attributes naming: bgColor_live_preview, textColor_live_preview, bgColor_demo_app, ...
        // Also global padding/fontSize/borderRadius fallback
        $padding = isset( $attrs['padding'] ) ? intval( $attrs['padding'] ) : 12;
        $fontSize = isset( $attrs['fontSize'] ) ? intval( $attrs['fontSize'] ) : 15;
        $borderRadius = isset( $attrs['borderRadius'] ) ? intval( $attrs['borderRadius'] ) : 8;

        ob_start();
        ?>
        <div class="wc-demo-buttons" data-wc-demo-buttons>
            <?php foreach ( $items as $index => $item ) :
                // determine per-button colors from attrs if present
                $bg_key = 'bgColor_' . $item['key'];
                $text_key = 'textColor_' . $item['key'];
                $bg = ( isset( $attrs[ $bg_key ] ) && $this->is_color_safe( $attrs[ $bg_key ] ) ) ? $attrs[ $bg_key ] : '';
                $text = ( isset( $attrs[ $text_key ] ) && $this->is_color_safe( $attrs[ $text_key ] ) ) ? $attrs[ $text_key ] : '';
                // build inline style
                $style = [];
                if ( $bg ) $style[] = "background-color: {$bg}";
                if ( $text ) $style[] = "color: {$text}";
                $style[] = "padding: {$padding}px " . intval( $padding * 1.6 ) . "px";
                $style[] = "font-size: {$fontSize}px";
                $style[] = "border-radius: {$borderRadius}px";
                $style_attr = implode( '; ', $style );
            ?>
                <a class="wc-demo-btn" href="<?php echo esc_url( $item['url'] ); ?>" target="_blank" rel="noopener noreferrer" style="<?php echo esc_attr( $style_attr ); ?>">
                    <?php echo esc_html( $item['label'] ); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function label_for_key( $key ) {
        switch ( $key ) {
            case 'live_preview': return __( 'Live Preview', 'wc-product-demo-buttons' );
            case 'demo_app':     return __( 'Demo APP', 'wc-product-demo-buttons' );
            case 'demo_generic': return __( 'Demo', 'wc-product-demo-buttons' );
            default: return '';
        }
    }

    private function resolve_meta_to_url( $value ) {
        if ( empty( $value ) ) return '';
        if ( preg_match( '#^attachment:(\d+)$#', $value, $m ) ) {
            $url = wp_get_attachment_url( intval( $m[1] ) );
            return $url ? $url : '';
        }
        return esc_url( $value );
    }

    private function is_color_safe( $color ) {
        if ( empty( $color ) ) return false;
        if ( preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $color ) ) return true;
        if ( preg_match( '/^rgb\\(/', $color ) ) return true;
        if ( preg_match( '/^rgba\\(/', $color ) ) return true;
        if ( preg_match( '/^[a-zA-Z]+$/', $color ) ) return true;
        return false;
    }

    /* ---------------- Single product display uses default / no extra attrs ---------------- */
    public function display_demo_buttons_on_single() {
        global $post;
        if ( ! $post || 'product' !== $post->post_type ) return;
        echo $this->get_buttons_markup( $post->ID, [] );
    }

    /* ---------------- Register Gutenberg block (inline JS) ---------------- */
    public function register_gutenberg_block() {
        if ( ! function_exists( 'register_block_type' ) ) return;

        // Register inline editor script (no external file)
        $handle = 'wc-demo-block-inline-js';
        wp_register_script( $handle, false, [ 'wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-server-side-render' ], null );

        // Editor JS: registers block, provides controls for per-button colors and global sizing
        $inline_js = <<<'JS'
( function( wp ) {
    var registerBlockType = wp.blocks.registerBlockType;
    var el = wp.element.createElement;
    var InspectorControls = wp.blockEditor ? wp.blockEditor.InspectorControls : wp.editor.InspectorControls;
    var PanelBody = wp.components.PanelBody;
    var PanelRow = wp.components.PanelRow;
    var ColorPicker = wp.components.ColorPicker;
    var ColorPalette = wp.blockEditor ? wp.blockEditor.ColorPalette : wp.editor.ColorPalette;
    var RangeControl = wp.components.RangeControl;
    var ServerSideRender = wp.serverSideRender;

    registerBlockType( 'wc/product-demo-buttons', {
        title: 'Product Demo Buttons',
        icon: 'admin-links',
        category: 'widgets',
        keywords: [ 'demo', 'product', 'buttons' ],
        attributes: {
            bgColor_live_preview: { type: 'string', default: '' },
            textColor_live_preview: { type: 'string', default: '' },
            bgColor_demo_app: { type: 'string', default: '' },
            textColor_demo_app: { type: 'string', default: '' },
            bgColor_demo_generic: { type: 'string', default: '' },
            textColor_demo_generic: { type: 'string', default: '' },
            padding: { type: 'number', default: 12 },
            fontSize: { type: 'number', default: 15 },
            borderRadius: { type: 'number', default: 8 }
        },
        edit: function( props ) {
            var attrs = props.attributes;
            var setAttrs = props.setAttributes;
            return el( 'div', {},
                el( InspectorControls, {},
                    el( PanelBody, { title: 'Live Preview Button', initialOpen: false },
                        el( PanelRow, {},
                            el( 'div', {},
                                el( 'label', {}, 'Background color' ),
                                el( ColorPalette, {
                                    value: attrs.bgColor_live_preview,
                                    onChange: function( value ) { setAttrs( { bgColor_live_preview: value } ); }
                                } )
                            )
                        ),
                        el( PanelRow, {},
                            el( 'div', {},
                                el( 'label', {}, 'Text color' ),
                                el( ColorPalette, {
                                    value: attrs.textColor_live_preview,
                                    onChange: function( value ) { setAttrs( { textColor_live_preview: value } ); }
                                } )
                            )
                        )
                    ),
                    el( PanelBody, { title: 'Demo APP Button', initialOpen: false },
                        el( PanelRow, {},
                            el( 'div', {},
                                el( 'label', {}, 'Background color' ),
                                el( ColorPalette, {
                                    value: attrs.bgColor_demo_app,
                                    onChange: function( value ) { setAttrs( { bgColor_demo_app: value } ); }
                                } )
                            )
                        ),
                        el( PanelRow, {},
                            el( 'div', {},
                                el( 'label', {}, 'Text color' ),
                                el( ColorPalette, {
                                    value: attrs.textColor_demo_app,
                                    onChange: function( value ) { setAttrs( { textColor_demo_app: value } ); }
                                } )
                            )
                        )
                    ),
                    el( PanelBody, { title: 'Demo Button', initialOpen: false },
                        el( PanelRow, {},
                            el( 'div', {},
                                el( 'label', {}, 'Background color' ),
                                el( ColorPalette, {
                                    value: attrs.bgColor_demo_generic,
                                    onChange: function( value ) { setAttrs( { bgColor_demo_generic: value } ); }
                                } )
                            )
                        ),
                        el( PanelRow, {},
                            el( 'div', {},
                                el( 'label', {}, 'Text color' ),
                                el( ColorPalette, {
                                    value: attrs.textColor_demo_generic,
                                    onChange: function( value ) { setAttrs( { textColor_demo_generic: value } ); }
                                } )
                            )
                        )
                    ),
                    el( PanelBody, { title: 'Global Button Settings', initialOpen: true },
                        el( PanelRow, {},
                            el( RangeControl, {
                                label: 'Padding (px)',
                                value: attrs.padding,
                                onChange: function( value ) { setAttrs( { padding: value } ); },
                                min: 0, max: 60
                            } )
                        ),
                        el( PanelRow, {},
                            el( RangeControl, {
                                label: 'Font size (px)',
                                value: attrs.fontSize,
                                onChange: function( value ) { setAttrs( { fontSize: value } ); },
                                min: 8, max: 48
                            } )
                        ),
                        el( PanelRow, {},
                            el( RangeControl, {
                                label: 'Border radius (px)',
                                value: attrs.borderRadius,
                                onChange: function( value ) { setAttrs( { borderRadius: value } ); },
                                min: 0, max: 100
                            } )
                        )
                    )
                ),
                el( 'div', { style: { minHeight: '90px' } },
                    // server-side render so preview matches PHP output (colors applied server-side)
                    el( ServerSideRender, { block: 'wc/product-demo-buttons', attributes: attrs } )
                )
            );
        },
        save: function() { return null; }
    } );
} )( window.wp );
JS;

        wp_add_inline_script( $handle, $inline_js );
        wp_enqueue_script( $handle );

        // Editor CSS (so block has default styling in editor)
        $editor_css = "
            .wc-demo-buttons{display:flex;gap:12px;flex-wrap:wrap;margin:16px 0}
            .wc-demo-buttons a.wc-demo-btn{ background-color:#0073aa; color:#fff; padding:10px 18px; border-radius:8px; text-decoration:none; display:inline-block; }
        ";
        wp_register_style( 'wc-demo-block-editor-style', false );
        wp_add_inline_style( 'wc-demo-block-editor-style', $editor_css );
        wp_enqueue_style( 'wc-demo-block-editor-style' );

        // Register block with server-side render callback (PHP)
        register_block_type( 'wc/product-demo-buttons', [
            'editor_script'   => $handle,
            'editor_style'    => 'wc-demo-block-editor-style',
            'render_callback' => [ $this, 'render_block_callback' ],
            'attributes'      => [
                'bgColor_live_preview' => [ 'type' => 'string' ],
                'textColor_live_preview' => [ 'type' => 'string' ],
                'bgColor_demo_app' => [ 'type' => 'string' ],
                'textColor_demo_app' => [ 'type' => 'string' ],
                'bgColor_demo_generic' => [ 'type' => 'string' ],
                'textColor_demo_generic' => [ 'type' => 'string' ],
                'padding' => [ 'type' => 'number' ],
                'fontSize' => [ 'type' => 'number' ],
                'borderRadius' => [ 'type' => 'number' ],
            ],
        ] );
    }

    /* ---------------- Block server-side render callback ---------------- */
    public function render_block_callback( $attrs = [] ) {
        global $post;
        // In editor, when editing a product, $post should be the product. On frontend it will be product too.
        if ( ! $post || 'product' !== $post->post_type ) {
            // Show empty message in editor only if you want; prefer empty to avoid leaking on other pages.
            return '';
        }
        // Pass attributes as-is to the PHP markup generator
        return $this->get_buttons_markup( $post->ID, $attrs );
    }
}

new WC_Product_Demo_Buttons();
