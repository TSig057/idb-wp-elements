<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Tabs Element — Shortcode [idb_wpe_tabs]
 * Interactive element (Vanilla JS)
 * Phase 3 – Element 1/4
 */

/* -------------------------------------------------
   1. Register Asset (CSS + JS)
   ------------------------------------------------- */
function idb_wpe_tabs_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'tabs' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/tabs.css';
    $js_path  = plugin_dir_path( __FILE__ ) . 'assets/tabs.js';

    wp_register_style(
        'idb-wpe-tabs-css',
        plugins_url( 'assets/tabs.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );

    wp_register_script(
        'idb-wpe-tabs-js',
        plugins_url( 'assets/tabs.js', __FILE__ ),
        array(),
        file_exists( $js_path ) ? filemtime( $js_path ) : '1.0.0',
        true
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_tabs_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_tabs]
   ------------------------------------------------- */
function idb_wpe_tabs_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'tabs' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_tabs' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-tabs-css' );
        wp_enqueue_script( 'idb-wpe-tabs-js' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_tabs_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_tabs_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'tabs' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-tabs-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-tabs-css' );
    wp_enqueue_script( 'idb-wpe-tabs-js' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-tabs-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_tabs ...]
   ------------------------------------------------- */
function idb_wpe_tabs_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'tabs'   => 'แท็บที่ 1|เนื้อหาแท็บที่ 1;แท็บที่ 2|เนื้อหาแท็บที่ 2;แท็บที่ 3|เนื้อหาแท็บที่ 3',
            'active' => '1',              # แท็บเริ่มต้นที่เปิด (1-based)
            'type'   => 'default',        # default | minimal | filled
        ),
        $atts,
        'idb_wpe_tabs'
    );

    $tabs_raw = $atts['tabs'];
    $active   = max( 1, absint( $atts['active'] ) );
    $type     = sanitize_key( $atts['type'] );

    $allowed_types = array( 'default', 'minimal', 'filled' );
    if ( ! in_array( $type, $allowed_types, true ) ) {
        $type = 'default';
    }

    // แยกข้อมูลแท็บจากรูปแบบ "หัวข้อ|เนื้อหา;หัวข้อ|เนื้อหา;..."
    $tab_items = array();
    $pairs     = explode( ';', $tabs_raw );

    foreach ( $pairs as $pair ) {
        $pair = trim( $pair );
        if ( empty( $pair ) ) {
            continue;
        }

        $parts   = explode( '|', $pair, 2 );
        $title   = trim( $parts[0] );
        $content = isset( $parts[1] ) ? trim( $parts[1] ) : '';

        if ( empty( $title ) ) {
            continue;
        }

        $tab_items[] = array(
            'title'   => $title,
            'content' => $content,
        );
    }

    if ( empty( $tab_items ) ) {
        return '';
    }

    // จำกัด active ไม่ให้เกินจำนวนแท็บ
    $active = min( $active, count( $tab_items ) );
    $active_zero_based = $active - 1;

    if ( ! idb_wpe_is_element_enabled( 'tabs' ) ) {
        return '';
    }

    idb_wpe_tabs_ensure_assets();

    $uniqid = 'idb-wpe-tabs-' . uniqid();
    ob_start();
    ?>
    <div class="idb-wpe-tabs idb-wpe-tabs--<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $uniqid ); ?>">
        <nav class="idb-wpe-tabs__nav" role="tablist" aria-label="<?php echo esc_attr__( 'แท็บ', 'idb-wp-elements' ); ?>">
        <?php foreach ( $tab_items as $index => $tab ) : ?>
            <?php $is_active = ( $index === $active_zero_based ); ?>
            <button
                class="idb-wpe-tabs__nav-item<?php echo $is_active ? ' idb-wpe-tabs__nav-item--active' : ''; ?>"
                role="tab"
                id="<?php echo esc_attr( $uniqid . '-tab-' . $index ); ?>"
                aria-controls="<?php echo esc_attr( $uniqid . '-panel-' . $index ); ?>"
                aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
                data-index="<?php echo esc_attr( $index ); ?>"
                type="button"
            >
                <?php echo esc_html( $tab['title'] ); ?>
            </button>
        <?php endforeach; ?>
        </nav>

        <?php foreach ( $tab_items as $index => $tab ) : ?>
            <?php $is_active = ( $index === $active_zero_based ); ?>
            <div
                class="idb-wpe-tabs__panel<?php echo $is_active ? ' idb-wpe-tabs__panel--active' : ''; ?>"
                role="tabpanel"
                id="<?php echo esc_attr( $uniqid . '-panel-' . $index ); ?>"
                aria-labelledby="<?php echo esc_attr( $uniqid . '-tab-' . $index ); ?>"
            >
                <?php echo wp_kses_post( $tab['content'] ); ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_tabs', 'idb_wpe_tabs_shortcode' );
