<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Button Element — Shortcode [idb_wpe_button]
 * Pure CSS element (ไม่ต้องใช้ JS)
 * Phase 1 – Element 3/6
 */

/* -------------------------------------------------
   1. Register Asset
   ------------------------------------------------- */
function idb_wpe_button_register_assets() {
    // Register ไว้เสมอ (ไม่ enqueue) เพื่อให้ Element อื่นที่ใช้คลาส .idb-wpe-btn
    // เช่น Modal Popup / Copy to Clipboard อ้างอิง dependency ได้แม้ปิด Element Button
    $css_path = plugin_dir_path( __FILE__ ) . 'assets/button.css';

    wp_register_style(
        'idb-wpe-button-css',
        plugins_url( 'assets/button.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_button_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_button]
   ------------------------------------------------- */
function idb_wpe_button_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'button' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_button' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-button-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_button_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_button_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'button' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-button-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-button-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-button-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_button ...]
   ------------------------------------------------- */
function idb_wpe_button_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'text'  => 'อ่านต่อ →',
            'link'  => '#',
            'style' => 'primary', // primary, secondary, outline, ghost, link
            'size'  => 'md',      // xs, sm, md, lg, xl
            'shape' => 'rect',    // rect, pill, square, circle
            'color' => '',        // สีเน้น custom
            'block' => 'no',      // yes/no ขยายเต็มความกว้าง
        ),
        $atts,
        'idb_wpe_button'
    );

    $text  = wp_kses_post( $atts['text'] );
    $link  = esc_url_raw( $atts['link'] );
    $style = sanitize_key( $atts['style'] );
    $size  = sanitize_key( $atts['size'] );
    $shape = sanitize_key( $atts['shape'] );
    $color = sanitize_hex_color( $atts['color'] ) ?: '';
    $block = idb_wpe_sanitize_bool( $atts['block'], false );

    $allowed_styles = array( 'primary', 'secondary', 'outline', 'ghost', 'link' );
    $allowed_sizes  = array( 'xs', 'sm', 'md', 'lg', 'xl' );
    $allowed_shapes = array( 'rect', 'pill', 'square', 'circle' );

    if ( ! in_array( $style, $allowed_styles, true ) ) {
        $style = 'primary';
    }
    if ( ! in_array( $size, $allowed_sizes, true ) ) {
        $size = 'md';
    }
    if ( ! in_array( $shape, $allowed_shapes, true ) ) {
        $shape = 'rect';
    }

    if ( ! idb_wpe_is_element_enabled( 'button' ) ) {
        return '';
    }

    idb_wpe_button_ensure_assets();

    $style_attr = '';
    if ( $color ) {
        $style_attr = ' style="--idb-wpe-btn-color:' . esc_attr( $color ) . ';"';
    }

    $classes = array( 'idb-wpe-btn' );
    $classes[] = ' idb-wpe-btn--' . esc_attr( $style );
    $classes[] = ' idb-wpe-btn--' . esc_attr( $size );
    $classes[] = ' idb-wpe-btn--' . esc_attr( $shape );
    if ( $block ) {
        $classes[] = ' idb-wpe-btn--block';
    }

    ob_start();
    ?>
    <a href="<?php echo esc_url( $link ); ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"<?php echo $style_attr; ?>>
        <?php echo $text; ?>
    </a>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_button', 'idb_wpe_button_shortcode' );
