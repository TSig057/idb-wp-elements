<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Logo Grid Element — Shortcode [idb_wpe_logo_grid]
 * Pure CSS element (ไม่ต้องใช้ JS)
 * Phase 1 – Element 4/6
 */

/* -------------------------------------------------
   1. Register Asset
   ------------------------------------------------- */
function idb_wpe_logo_grid_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'logo-grid' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/logo-grid.css';

    wp_register_style(
        'idb-wpe-logo-grid-css',
        plugins_url( 'assets/logo-grid.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_logo_grid_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_logo_grid]
   ------------------------------------------------- */
function idb_wpe_logo_grid_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'logo-grid' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_logo_grid' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-logo-grid-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_logo_grid_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_logo_grid_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'logo-grid' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-logo-grid-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-logo-grid-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-logo-grid-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_logo_grid ...]
   ------------------------------------------------- */
function idb_wpe_logo_grid_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'logos' => '',      // รูปแบบ: "url|title|link;url|title|link;" (คั่นโลโก้ด้วย ; คั่นรายละเอียดด้วย |)
            'cols'  => '4',     // 2, 3, 4, 5, 6
            'gap'   => '24px',  // ระยะห่างระหว่างโลโก้
            'max_w' => '180px', // ความกว้างสูงสุดของโลโก้แต่ละอัน
            'filter'=> 'grayscale', // none, grayscale, invert
            'hover' => 'color', // none, color, scale
        ),
        $atts,
        'idb_wpe_logo_grid'
    );

    $logos_raw = $atts['logos'];
    $cols      = absint( $atts['cols'] );
    $gap       = idb_wpe_logo_grid_sanitize_dimension( $atts['gap'], '24px' );
    $max_w     = idb_wpe_logo_grid_sanitize_dimension( $atts['max_w'], '180px' );
    $filter    = sanitize_key( $atts['filter'] );
    $hover     = sanitize_key( $atts['hover'] );

    if ( ! in_array( $cols, array( 2, 3, 4, 5, 6 ), true ) ) {
        $cols = 4;
    }
    if ( ! in_array( $filter, array( 'none', 'grayscale', 'invert', 'sepia' ), true ) ) {
        $filter = 'grayscale';
    }
    if ( ! in_array( $hover, array( 'none', 'color', 'scale', 'opacity' ), true ) ) {
        $hover = 'color';
    }

    // แปลงสตริง logos เป็น array
    $logo_items = array();
    $logo_groups = array_filter( array_map( 'trim', explode( ';', $logos_raw ) ) );

    foreach ( $logo_groups as $group ) {
        $parts = array_map( 'trim', explode( '|', $group ) );
        $logo_items[] = array(
            'url'  => ! empty( $parts[0] ) ? esc_url_raw( $parts[0] ) : '',
            'title'=> ! empty( $parts[1] ) ? $parts[1] : '',
            'link' => ! empty( $parts[2] ) ? esc_url_raw( $parts[2] ) : '',
        );
    }

    if ( ! idb_wpe_is_element_enabled( 'logo-grid' ) ) {
        return '';
    }

    idb_wpe_logo_grid_ensure_assets();

    $filter_css = array(
        'none'      => 'none',
        'grayscale' => 'grayscale(1)',
        'invert'    => 'invert(1)',
        'sepia'     => 'sepia(1)',
    );
    $filter_value = isset( $filter_css[ $filter ] ) ? $filter_css[ $filter ] : 'grayscale(1)';

    $style_attr = ' style="--idb-wpe-logo-grid-cols:' . esc_attr( $cols ) . '; --idb-wpe-logo-grid-gap:' . esc_attr( $gap ) . '; --idb-wpe-logo-grid-max-w:' . esc_attr( $max_w ) . '; --idb-wpe-logo-grid-filter:' . esc_attr( $filter_value ) . '; --idb-wpe-logo-grid-hover:' . esc_attr( $hover ) . ';"';

    ob_start();
    ?>
    <div class="idb-wpe-logo-grid"<?php echo $style_attr; ?>>
        <?php foreach ( $logo_items as $item ) : ?>
            <?php if ( empty( $item['url'] ) ) continue; ?>
            <div class="idb-wpe-logo-grid__item">
                <?php if ( ! empty( $item['link'] ) ) : ?>
                    <a href="<?php echo esc_url( $item['link'] ); ?>" class="idb-wpe-logo-grid__link">
                <?php endif; ?>
                    <img src="<?php echo esc_url( $item['url'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" class="idb-wpe-logo-grid__img" loading="lazy" decoding="async">
                <?php if ( ! empty( $item['link'] ) ) : ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_logo_grid', 'idb_wpe_logo_grid_shortcode' );

/**
 * รับค่าระยะ CSS เฉพาะตัวเลขพร้อมหน่วย px/rem หรือ 0
 */
function idb_wpe_logo_grid_sanitize_dimension( $value, $default ) {
    $value = strtolower( trim( (string) $value ) );

    if ( '0' === $value || preg_match( '/^(?:\d+(?:\.\d+)?|\.\d+)(?:px|rem)$/', $value ) ) {
        return $value;
    }

    return $default;
}
