<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Pricing Table Element — Shortcode [idb_wpe_pricing_table]
 * Pure CSS element (ไม่ต้องใช้ JS)
 * Phase 1 – Element 5/6
 */

/* -------------------------------------------------
   1. Register Asset
   ------------------------------------------------- */
function idb_wpe_pricing_table_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'pricing-table' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/pricing-table.css';

    wp_register_style(
        'idb-wpe-pricing-table-css',
        plugins_url( 'assets/pricing-table.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_pricing_table_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_pricing_table]
   ------------------------------------------------- */
function idb_wpe_pricing_table_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'pricing-table' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_pricing_table' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-pricing-table-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_pricing_table_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_pricing_table_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'pricing-table' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-pricing-table-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-pricing-table-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-pricing-table-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_pricing_table ...]
   ------------------------------------------------- */
function idb_wpe_pricing_table_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'plans'   => '',    // รูปแบบ: "ชื่อ|ราคา|คำอธิบาย|ปุ่ม|ลิงก์;ชื่อ|ราคา|คำอธิบาย|ปุ่ม|ลิงก์;"
            'highlight'=> '',   // ชื่อแผนที่ต้องการเน้น (highlight)
            'cols'    => '3',   // 2, 3, 4
            'button_text'=> 'เลือกแผนนี้',
            'color'   => '',    // สีเน้น custom
        ),
        $atts,
        'idb_wpe_pricing_table'
    );

    $plans_raw     = $atts['plans'];
    $highlight     = sanitize_text_field( $atts['highlight'] );
    $cols          = absint( $atts['cols'] );
    $button_text   = wp_kses_post( $atts['button_text'] );
    $color         = sanitize_hex_color( $atts['color'] ) ?: '';

    if ( ! in_array( $cols, array( 2, 3, 4 ), true ) ) {
        $cols = 3;
    }

    // แปลงสตริง plans เป็น array
    $plan_items = array();
    $plan_groups = array_filter( array_map( 'trim', explode( ';', $plans_raw ) ) );

    foreach ( $plan_groups as $group ) {
        $parts = array_map( 'trim', explode( '|', $group ) );
        $plan_items[] = array(
            'name'     => ! empty( $parts[0] ) ? esc_html( $parts[0] ) : '',
            'name_raw' => ! empty( $parts[0] ) ? $parts[0] : '',
            'price'    => ! empty( $parts[1] ) ? esc_html( $parts[1] ) : '',
            'desc'     => ! empty( $parts[2] ) ? esc_html( $parts[2] ) : '',
            'button'   => ! empty( $parts[3] ) ? esc_html( $parts[3] ) : $button_text,
            'link'     => ! empty( $parts[4] ) ? esc_url_raw( $parts[4] ) : '#',
        );
    }

    if ( ! idb_wpe_is_element_enabled( 'pricing-table' ) ) {
        return '';
    }

    idb_wpe_pricing_table_ensure_assets();

    $style_parts = array( '--idb-wpe-pricing-cols:' . esc_attr( $cols ) );

    if ( $color ) {
        $style_parts[] = '--idb-wpe-pricing-color:' . esc_attr( $color );
    }

    $style_attr = ' style="' . implode( '; ', $style_parts ) . ';"';

    ob_start();
    ?>
    <div class="idb-wpe-pricing-table"<?php echo $style_attr; ?>>
        <?php foreach ( $plan_items as $plan ) : ?>
            <?php if ( empty( $plan['name'] ) ) continue; ?>
            <?php $is_highlight = ( '' !== $highlight && 0 === strcasecmp( $plan['name_raw'], $highlight ) ); ?>
            <div class="idb-wpe-pricing__card<?php echo $is_highlight ? ' idb-wpe-pricing--highlight' : ''; ?>">
                <h3 class="idb-wpe-pricing__name"><?php echo $plan['name']; ?></h3>
                <div class="idb-wpe-pricing__price">
                    <span class="idb-wpe-pricing__currency">฿</span>
                    <span class="idb-wpe-pricing__amount"><?php echo $plan['price']; ?></span>
                    <span class="idb-wpe-pricing__period">/เดือน</span>
                </div>
                <?php if ( $plan['desc'] ) : ?>
                    <p class="idb-wpe-pricing__desc"><?php echo $plan['desc']; ?></p>
                <?php endif; ?>
                <a href="<?php echo esc_url( $plan['link'] ); ?>" class="idb-wpe-pricing__btn"><?php echo $plan['button']; ?></a>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_pricing_table', 'idb_wpe_pricing_table_shortcode' );
