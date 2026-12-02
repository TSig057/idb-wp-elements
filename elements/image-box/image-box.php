<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Image Box Element — Shortcode [idb_wpe_image_box]
 * Pure CSS element (ไม่ต้องใช้ JS)
 * Phase 1 – Element 2/6
 */

/* -------------------------------------------------
   1. Register Asset (register ไว้ล่วงหน้า, enqueue ตอนใช้งานจริง)
   ------------------------------------------------- */
function idb_wpe_image_box_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'image-box' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/image-box.css';

    wp_register_style(
        'idb-wpe-image-box-css',
        plugins_url( 'assets/image-box.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_image_box_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_image_box]
   ------------------------------------------------- */
function idb_wpe_image_box_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'image-box' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_image_box' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-image-box-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_image_box_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_image_box_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'image-box' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-image-box-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-image-box-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-image-box-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_image_box ...]
   ------------------------------------------------- */
function idb_wpe_image_box_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'image' => '',      // URL ของรูปภาพ หรือ attachment ID
            'title' => '',
            'text'  => '',
            'link'  => '',      // ลิงก์ที่รูปภาพ (ตัวเลือก)
            'color' => '',      // สีเน้น (หัวข้อ / ขอบ)
            'size'  => 'md',    // sm, md, lg
            'align' => 'left',  // left, center, right
        ),
        $atts,
        'idb_wpe_image_box'
    );

    $image = esc_url_raw( $atts['image'] );
    $title = wp_kses_post( $atts['title'] );
    $text  = wp_kses_post( $atts['text'] );
    $link  = esc_url_raw( $atts['link'] );
    $color = sanitize_hex_color( $atts['color'] ) ?: '';
    $size  = in_array( $atts['size'], array( 'sm', 'md', 'lg' ), true ) ? $atts['size'] : 'md';
    $align = in_array( $atts['align'], array( 'left', 'center', 'right' ), true ) ? $atts['align'] : 'left';

    if ( ! idb_wpe_is_element_enabled( 'image-box' ) ) {
        return '';
    }

    idb_wpe_image_box_ensure_assets();

    $style_attr = '';
    if ( $color ) {
        $style_attr = ' style="--idb-wpe-image-box-color:' . esc_attr( $color ) . ';"';
    }

    $align_class = ' idb-wpe-image-box--align-' . esc_attr( $align );
    $size_class  = ' idb-wpe-image-box--size-' . esc_attr( $size );

    // รองรับ attachment ID → แปลงเป็น URL
    if ( $image && is_numeric( $image ) ) {
        $image_url = wp_get_attachment_image_url( (int) $image, 'medium' );
        $image = $image_url ?: '';
    }

    $has_image = ! empty( $image );

    ob_start();
    ?>
    <div class="idb-wpe-image-box<?php echo $align_class . $size_class; ?>"<?php echo $style_attr; ?>>
        <?php if ( $has_image ) : ?>
            <div class="idb-wpe-image-box__image">
                <?php if ( $link ) : ?>
                    <a href="<?php echo esc_url( $link ); ?>" class="idb-wpe-image-box__link">
                <?php endif; ?>
                    <img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $title ); ?>" class="idb-wpe-image-box__img" loading="lazy" decoding="async">
                <?php if ( $link ) : ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="idb-wpe-image-box__content">
            <?php if ( $title ) : ?>
                <h3 class="idb-wpe-image-box__title"><?php echo $title; ?></h3>
            <?php endif; ?>
            <?php if ( $text ) : ?>
                <p class="idb-wpe-image-box__text"><?php echo $text; ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_image_box', 'idb_wpe_image_box_shortcode' );
