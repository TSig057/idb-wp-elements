<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Icon Box Element — Shortcode [idb_wpe_icon_box]
 * Pure CSS element (ไม่ต้องใช้ JS)
 * Phase 1 – Element 1/6
 */

/* -------------------------------------------------
   1. Register Asset (register ไว้ล่วงหน้า, enqueue ตอนใช้งานจริง)
   ------------------------------------------------- */
function idb_wpe_icon_box_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'icon-box' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/icon-box.css';

    wp_register_style(
        'idb-wpe-icon-box-css',
        plugins_url( 'assets/icon-box.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_icon_box_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_icon_box]
   ------------------------------------------------- */
function idb_wpe_icon_box_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'icon-box' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_icon_box' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-icon-box-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_icon_box_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_icon_box_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'icon-box' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-icon-box-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-icon-box-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-icon-box-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_icon_box ...]
   ------------------------------------------------- */
function idb_wpe_icon_box_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'icon'   => 'star',
            'title'  => '',
            'text'   => '',
            'link'   => '',
            'link_text' => '',
            'color'  => '',
            'size'   => 'md',     // sm, md, lg
            'align'  => 'left',   // left, center, right
        ),
        $atts,
        'idb_wpe_icon_box'
    );

    $icon      = (string) $atts['icon'];
    $title     = wp_kses_post( $atts['title'] );
    $text      = wp_kses_post( $atts['text'] );
    $link      = esc_url_raw( $atts['link'] );
    $link_text = wp_kses_post( $atts['link_text'] );
    $color     = sanitize_hex_color( $atts['color'] ) ?: '';
    $size      = in_array( $atts['size'], array( 'sm', 'md', 'lg' ), true ) ? $atts['size'] : 'md';
    $align     = in_array( $atts['align'], array( 'left', 'center', 'right' ), true ) ? $atts['align'] : 'left';

    if ( ! idb_wpe_is_element_enabled( 'icon-box' ) ) {
        return '';
    }

    idb_wpe_icon_box_ensure_assets();

    $style_attr = '';
    if ( $color ) {
        $style_attr = ' style="--idb-wpe-icon-box-color:' . esc_attr( $color ) . ';"';
    }

    $align_class = ' idb-wpe-icon-box--align-' . esc_attr( $align );
    $size_class  = ' idb-wpe-icon-box--size-' . esc_attr( $size );

    ob_start();
    ?>
    <div class="idb-wpe-icon-box<?php echo $align_class . $size_class; ?>"<?php echo $style_attr; ?>>
        <div class="idb-wpe-icon-box__icon">
            <span class="idb-wpe-icon-box__icon-char"><?php echo idb_wpe_render_icon( $icon ); ?></span>
        </div>
        <div class="idb-wpe-icon-box__content">
            <?php if ( $title ) : ?>
                <h3 class="idb-wpe-icon-box__title">
                    <?php if ( $link && '' === $link_text ) : ?>
                        <a class="idb-wpe-icon-box__title-link" href="<?php echo esc_url( $link ); ?>"><?php echo $title; ?></a>
                    <?php else : ?>
                        <?php echo $title; ?>
                    <?php endif; ?>
                </h3>
            <?php endif; ?>
            <?php if ( $text ) : ?>
                <p class="idb-wpe-icon-box__text"><?php echo $text; ?></p>
            <?php endif; ?>
            <?php if ( $link && $link_text ) : ?>
                <a class="idb-wpe-icon-box__link" href="<?php echo esc_url( $link ); ?>"><?php echo $link_text; ?></a>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_icon_box', 'idb_wpe_icon_box_shortcode' );
