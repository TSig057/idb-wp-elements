<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Modal Popup Element — Shortcode [idb_wpe_modal_popup]
 * Interactive element (Vanilla JS)
 * Phase 3 – Element 2/4
 */

/* -------------------------------------------------
   1. Register Asset (CSS + JS)
   ------------------------------------------------- */
function idb_wpe_modal_popup_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'modal-popup' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/modal-popup.css';
    $js_path  = plugin_dir_path( __FILE__ ) . 'assets/modal-popup.js';

    wp_register_style(
        'idb-wpe-modal-popup-css',
        plugins_url( 'assets/modal-popup.css', __FILE__ ),
        array( 'idb-wpe-base-css', 'idb-wpe-button-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );

    wp_register_script(
        'idb-wpe-modal-popup-js',
        plugins_url( 'assets/modal-popup.js', __FILE__ ),
        array(),
        file_exists( $js_path ) ? filemtime( $js_path ) : '1.0.0',
        true
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_modal_popup_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_modal_popup]
   ------------------------------------------------- */
function idb_wpe_modal_popup_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'modal-popup' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_modal_popup' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-modal-popup-css' );
        wp_enqueue_script( 'idb-wpe-modal-popup-js' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_modal_popup_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_modal_popup_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'modal-popup' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-modal-popup-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-modal-popup-css' );
    wp_enqueue_script( 'idb-wpe-modal-popup-js' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-modal-popup-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_modal_popup ...]
   ------------------------------------------------- */
function idb_wpe_modal_popup_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'trigger'     => 'เปิดหน้าต่างโพลอัป',      # ข้อความบนปุ่มเปิด
            'title'       => '',                          # หัวข้อ modal
            'content'     => '',                          # เนื้อหาใน modal
            'size'        => 'md',                        # sm | md | lg
            'overlay'     => 'yes',                       # yes | no แสดงพื้นหลังทึบหรือไม่
            'close_esc'   => 'yes',                       # yes | no ปิดเมื่อกด Esc
            'close_backdrop' => 'yes',                    # yes | no ปิดเมื่อคลิกนอกกรอบ
            'button_style'=> 'primary',                   # primary | secondary | outline | ghost | link
            'button_size' => 'md',                        # xs | sm | md | lg | xl
            'button_shape'=> 'rect',                      # rect | pill | square | circle
        ),
        $atts,
        'idb_wpe_modal_popup'
    );

    $trigger      = wp_kses_post( $atts['trigger'] );
    $title        = esc_html( $atts['title'] );
    $content      = wp_kses_post( $atts['content'] );
    $size         = sanitize_key( $atts['size'] );
    $overlay      = idb_wpe_sanitize_bool( $atts['overlay'], true );
    $close_esc    = idb_wpe_sanitize_bool( $atts['close_esc'], true );
    $close_backdrop = idb_wpe_sanitize_bool( $atts['close_backdrop'], true );
    $button_style = sanitize_key( $atts['button_style'] );
    $button_size  = sanitize_key( $atts['button_size'] );
    $button_shape = sanitize_key( $atts['button_shape'] );

    $allowed_sizes   = array( 'sm', 'md', 'lg' );
    $allowed_styles  = array( 'primary', 'secondary', 'outline', 'ghost', 'link' );
    $allowed_sizes_b = array( 'xs', 'sm', 'md', 'lg', 'xl' );
    $allowed_shapes  = array( 'rect', 'pill', 'square', 'circle' );

    if ( ! in_array( $size, $allowed_sizes, true ) ) {
        $size = 'md';
    }
    if ( ! in_array( $button_style, $allowed_styles, true ) ) {
        $button_style = 'primary';
    }
    if ( ! in_array( $button_size, $allowed_sizes_b, true ) ) {
        $button_size = 'md';
    }
    if ( ! in_array( $button_shape, $allowed_shapes, true ) ) {
        $button_shape = 'rect';
    }

    if ( ! idb_wpe_is_element_enabled( 'modal-popup' ) ) {
        return '';
    }

    idb_wpe_modal_popup_ensure_assets();

    $uniqid = 'idb-wpe-modal-' . uniqid();
    $modal_classes = 'idb-wpe-modal-popup idb-wpe-modal-popup--size-' . $size;

    if ( ! $overlay ) {
        $modal_classes .= ' idb-wpe-modal-popup--no-overlay';
    }

    $aria_labelledby = $title ? ' aria-labelledby="' . esc_attr( $uniqid . '-title' ) . '"' : '';
    $aria_describedby = $content ? ' aria-describedby="' . esc_attr( $uniqid . '-content' ) . '"' : '';

    ob_start();
    ?>
    <!-- ปุ่มเปิด Modal -->
    <button
        class="idb-wpe-modal-popup__trigger idb-wpe-btn idb-wpe-btn--<?php echo esc_attr( $button_style ); ?> idb-wpe-btn--<?php echo esc_attr( $button_size ); ?> idb-wpe-btn--<?php echo esc_attr( $button_shape ); ?>"
        type="button"
        data-modal-target="<?php echo esc_attr( $uniqid ); ?>"
        aria-controls="<?php echo esc_attr( $uniqid ); ?>"
        aria-expanded="false"
    >
        <?php echo $trigger; ?>
    </button>

    <!-- Modal Overlay + Panel -->
    <div
        class="<?php echo esc_attr( $modal_classes ); ?>"
        id="<?php echo esc_attr( $uniqid ); ?>"
        role="dialog"
        aria-modal="true"
        aria-hidden="true"<?php echo $aria_labelledby . $aria_describedby; ?>
        data-close-esc="<?php echo esc_attr( $close_esc ? 'yes' : 'no' ); ?>"
        data-close-backdrop="<?php echo esc_attr( $close_backdrop ? 'yes' : 'no' ); ?>"
    >
        <div class="idb-wpe-modal-popup__overlay" data-modal-close></div>

        <div class="idb-wpe-modal-popup__panel" role="document">
            <button
                class="idb-wpe-modal-popup__close"
                data-modal-close
                aria-label="<?php echo esc_attr__( 'ปิด', 'idb-wp-elements' ); ?>"
                type="button"
            >
                <span class="idb-wpe-modal-popup__close-icon">×</span>
                <span class="sr-only"><?php echo esc_attr__( 'ปิดหน้าต่างโพลอัป', 'idb-wp-elements' ); ?></span>
            </button>

            <?php if ( $title ) : ?>
                <h2 class="idb-wpe-modal-popup__title" id="<?php echo esc_attr( $uniqid . '-title' ); ?>">
                    <?php echo $title; ?>
                </h2>
            <?php endif; ?>

            <?php if ( $content ) : ?>
                <div class="idb-wpe-modal-popup__content" id="<?php echo esc_attr( $uniqid . '-content' ); ?>">
                    <?php echo $content; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_modal_popup', 'idb_wpe_modal_popup_shortcode' );
