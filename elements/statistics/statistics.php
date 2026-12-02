<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Statistics Element — Shortcode [idb_wpe_statistics]
 * Pure CSS element (ไม่ต้องใช้ JS)
 * Phase 1 – Element 6/6
 */

/* -------------------------------------------------
   1. Register Asset
   ------------------------------------------------- */
function idb_wpe_statistics_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'statistics' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/statistics.css';

    wp_register_style(
        'idb-wpe-statistics-css',
        plugins_url( 'assets/statistics.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_statistics_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_statistics]
   ------------------------------------------------- */
function idb_wpe_statistics_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'statistics' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_statistics' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-statistics-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_statistics_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_statistics_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'statistics' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-statistics-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-statistics-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-statistics-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_statistics ...]
   ------------------------------------------------- */
function idb_wpe_statistics_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'stats' => '',    // รูปแบบ: "ตัวเลข|คำอธิบาย;ตัวเลข|คำอธิบาย;..."
            'cols'  => '4',   // 2, 3, 4, 5, 6
            'color' => '',    // สีเน้น custom
        ),
        $atts,
        'idb_wpe_statistics'
    );

    $stats_raw = $atts['stats'];
    $cols      = absint( $atts['cols'] );
    $color     = sanitize_hex_color( $atts['color'] ) ?: '';

    if ( ! in_array( $cols, array( 2, 3, 4, 5, 6 ), true ) ) {
        $cols = 4;
    }

    // แปลงสตริง stats เป็น array
    // รองรับทั้งรูปแบบ "ตัวเลข|คำอธิบาย;ตัวเลข|คำอธิบาย" และ
    // รูปแบบที่เขียนต่อกันด้วย | อย่างเดียว: "10|ปี|500|โครงการ"
    $stat_items  = array();
    $stat_groups = array_filter( array_map( 'trim', explode( ';', $stats_raw ) ) );

    if ( 1 === count( $stat_groups ) ) {
        $flat = array_filter( array_map( 'trim', explode( '|', reset( $stat_groups ) ) ), 'strlen' );

        if ( count( $flat ) > 2 ) {
            $stat_groups = array();

            for ( $i = 0; $i + 1 < count( $flat ); $i += 2 ) {
                $stat_groups[] = $flat[ $i ] . '|' . $flat[ $i + 1 ];
            }
        }
    }

    foreach ( $stat_groups as $group ) {
        $parts = array_map( 'trim', explode( '|', $group ) );
        $stat_items[] = array(
            'number'=> ! empty( $parts[0] ) ? esc_html( $parts[0] ) : '',
            'label' => ! empty( $parts[1] ) ? esc_html( $parts[1] ) : '',
        );
    }

    if ( ! idb_wpe_is_element_enabled( 'statistics' ) ) {
        return '';
    }

    idb_wpe_statistics_ensure_assets();

    $style_parts = array( '--idb-wpe-stats-cols:' . esc_attr( $cols ) );

    if ( $color ) {
        $style_parts[] = '--idb-wpe-stats-color:' . esc_attr( $color );
    }

    $style_attr = ' style="' . implode( '; ', $style_parts ) . ';"';

    ob_start();
    ?>
    <div class="idb-wpe-statistics"<?php echo $style_attr; ?>>
        <?php foreach ( $stat_items as $stat ) : ?>
            <?php if ( empty( $stat['number'] ) ) continue; ?>
            <div class="idb-wpe-statistics__item">
                <div class="idb-wpe-statistics__number"><?php echo $stat['number']; ?></div>
                <?php if ( $stat['label'] ) : ?>
                    <div class="idb-wpe-statistics__label"><?php echo $stat['label']; ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_statistics', 'idb_wpe_statistics_shortcode' );
