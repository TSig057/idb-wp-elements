<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Copy to Clipboard Element — Shortcode [idb_wpe_copy_to_clipboard]
 * Interactive element (Vanilla JS)
 * Phase 3 – Element 3/4
 */

/* -------------------------------------------------
   1. Register Asset (CSS + JS)
   ------------------------------------------------- */
function idb_wpe_copy_to_clipboard_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'copy-to-clipboard' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/copy-to-clipboard.css';
    $js_path  = plugin_dir_path( __FILE__ ) . 'assets/copy-to-clipboard.js';

    wp_register_style(
        'idb-wpe-copy-to-clipboard-css',
        plugins_url( 'assets/copy-to-clipboard.css', __FILE__ ),
        array( 'idb-wpe-base-css', 'idb-wpe-button-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );

    wp_register_script(
        'idb-wpe-copy-to-clipboard-js',
        plugins_url( 'assets/copy-to-clipboard.js', __FILE__ ),
        array(),
        file_exists( $js_path ) ? filemtime( $js_path ) : '1.0.0',
        true
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_copy_to_clipboard_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_copy_to_clipboard]
   ------------------------------------------------- */
function idb_wpe_copy_to_clipboard_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'copy-to-clipboard' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_copy_to_clipboard' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-copy-to-clipboard-css' );
        wp_enqueue_script( 'idb-wpe-copy-to-clipboard-js' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_copy_to_clipboard_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_copy_to_clipboard_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'copy-to-clipboard' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-copy-to-clipboard-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-copy-to-clipboard-css' );
    wp_enqueue_script( 'idb-wpe-copy-to-clipboard-js' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-copy-to-clipboard-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_copy_to_clipboard ...]
   ------------------------------------------------- */
function idb_wpe_copy_to_clipboard_shortcode( $atts, $content = null ) {
    $atts = shortcode_atts(
        array(
            'text'        => '',                          # ข้อความที่ต้องการให้คัดลอก (ถ้าเว้นว่าง จะใช้ข้อความในเนื้อหา)
            'button_text' => 'คัดลอก',                   # ข้อความบนปุ่ม
            'copied_text' => 'คัดลอกแล้ว',              # ข้อความเมื่อคัดลอกสำเร็จ
            'size'        => 'md',                        # xs | sm | md | lg | xl
            'shape'       => 'rect',                      # rect | pill | square | circle
            'style'       => 'outline',                   # primary | secondary | outline | ghost | link
        ),
        $atts,
        'idb_wpe_copy_to_clipboard'
    );

    // รองรับการใช้แบบ enclosing shortcode: [idb_wpe_copy_to_clipboard]ข้อความ[/idb_wpe_copy_to_clipboard]
    $text_raw = (string) $atts['text'];

    if ( '' === trim( $text_raw ) && null !== $content ) {
        $text_raw = wp_strip_all_tags( (string) $content );
    }

    $text        = $text_raw;
    $button_text = $atts['button_text'];
    $copied_text = $atts['copied_text'];
    $size        = sanitize_key( $atts['size'] );
    $shape       = sanitize_key( $atts['shape'] );
    $style       = sanitize_key( $atts['style'] );

    $allowed_sizes = array( 'xs', 'sm', 'md', 'lg', 'xl' );
    $allowed_shapes= array( 'rect', 'pill', 'square', 'circle' );
    $allowed_styles= array( 'primary', 'secondary', 'outline', 'ghost', 'link' );

    if ( ! in_array( $size, $allowed_sizes, true ) ) {
        $size = 'md';
    }
    if ( ! in_array( $shape, $allowed_shapes, true ) ) {
        $shape = 'rect';
    }
    if ( ! in_array( $style, $allowed_styles, true ) ) {
        $style = 'outline';
    }

    if ( ! idb_wpe_is_element_enabled( 'copy-to-clipboard' ) ) {
        return '';
    }

    idb_wpe_copy_to_clipboard_ensure_assets();

    $uniqid = 'idb-wpe-copy-' . uniqid();

    ob_start();
    ?>
    <div class="idb-wpe-copy-to-clipboard" id="<?php echo esc_attr( $uniqid ); ?>">
        <button
            class="idb-wpe-copy-to-clipboard__btn idb-wpe-btn idb-wpe-btn--<?php echo esc_attr( $style ); ?> idb-wpe-btn--<?php echo esc_attr( $size ); ?> idb-wpe-btn--<?php echo esc_attr( $shape ); ?>"
            type="button"
            data-clipboard-target="<?php echo esc_attr( $uniqid ); ?>"
            data-clipboard-text="<?php echo esc_attr( $text ); ?>"
            data-copied-text="<?php echo esc_attr( $copied_text ); ?>"
            aria-label="<?php echo esc_attr( $button_text ); ?>"
        >
            <span class="idb-wpe-copy-to-clipboard__label"><?php echo esc_html( $button_text ); ?></span>
            <span class="idb-wpe-copy-to-clipboard__status" aria-live="polite"><?php echo esc_html( $copied_text ); ?></span>
        </button>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_copy_to_clipboard', 'idb_wpe_copy_to_clipboard_shortcode' );
