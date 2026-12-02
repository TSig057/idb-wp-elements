<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Image Slider Element — Shortcode [idb_wpe_image_slider]
 * Interactive element (Vanilla JS)
 * Phase 3 – Element 4/4
 */

/* -------------------------------------------------
   1. Register Asset (CSS + JS)
   ------------------------------------------------- */
function idb_wpe_image_slider_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'image-slider' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/image-slider.css';
    $js_path  = plugin_dir_path( __FILE__ ) . 'assets/image-slider.js';

    wp_register_style(
        'idb-wpe-image-slider-css',
        plugins_url( 'assets/image-slider.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );

    wp_register_script(
        'idb-wpe-image-slider-js',
        plugins_url( 'assets/image-slider.js', __FILE__ ),
        array(),
        file_exists( $js_path ) ? filemtime( $js_path ) : '1.0.0',
        true
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_image_slider_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_image_slider]
   ------------------------------------------------- */
function idb_wpe_image_slider_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'image-slider' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_image_slider' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-image-slider-css' );
        wp_enqueue_script( 'idb-wpe-image-slider-js' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_image_slider_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_image_slider_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'image-slider' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-image-slider-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-image-slider-css' );
    wp_enqueue_script( 'idb-wpe-image-slider-js' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-image-slider-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_image_slider ...]
   ------------------------------------------------- */
function idb_wpe_image_slider_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'images'     => '',                           # "url|alt|link;url|alt|link;..."
            'autoplay'   => 'no',                         # yes | no
            'interval'   => '5000',                       # มิลลิวินาทีระหว่างสลับ
            'show_dots'  => 'yes',                        # yes | no แสดงจุดนำทาง
            'show_arrows'=> 'yes',                        # yes | no แสดงปุ่มก่อน/ถัดไป
            'loop'       => 'yes',                        # yes | no วนกลับเมื่อถึงรูปสุดท้าย
        ),
        $atts,
        'idb_wpe_image_slider'
    );

    $images_raw = $atts['images'];
    $autoplay   = idb_wpe_sanitize_bool( $atts['autoplay'], false );
    $interval   = max( 1000, absint( $atts['interval'] ) );
    $show_dots  = idb_wpe_sanitize_bool( $atts['show_dots'], true );
    $show_arrows= idb_wpe_sanitize_bool( $atts['show_arrows'], true );
    $loop       = idb_wpe_sanitize_bool( $atts['loop'], true );

    // แยกข้อมูลรูปภาพจากรูปแบบ "url|alt|link;url|alt|link;..."
    $slides = array();
    $pairs  = explode( ';', $images_raw );

    foreach ( $pairs as $pair ) {
        $pair = trim( $pair );
        if ( empty( $pair ) ) {
            continue;
        }

        $parts = explode( '|', $pair, 3 );
        $url   = trim( $parts[0] );
        $alt   = isset( $parts[1] ) ? trim( $parts[1] ) : '';
        $link  = isset( $parts[2] ) ? trim( $parts[2] ) : '';

        if ( empty( $url ) ) {
            continue;
        }

        $slides[] = array(
            'url' => esc_url_raw( $url ),
            'alt' => $alt,
            'link'=> esc_url_raw( $link ),
        );
    }

    if ( empty( $slides ) ) {
        return '';
    }

    if ( ! idb_wpe_is_element_enabled( 'image-slider' ) ) {
        return '';
    }

    idb_wpe_image_slider_ensure_assets();

    $uniqid = 'idb-wpe-slider-' . uniqid();

    ob_start();
    ?>
    <div class="idb-wpe-image-slider" id="<?php echo esc_attr( $uniqid ); ?>"
        data-autoplay="<?php echo $autoplay ? 'yes' : 'no'; ?>"
        data-interval="<?php echo esc_attr( $interval ); ?>"
        data-loop="<?php echo $loop ? 'yes' : 'no'; ?>">
        <div class="idb-wpe-image-slider__track">
        <?php foreach ( $slides as $index => $slide ) : ?>
            <?php $is_active = ( $index === 0 ); ?>
            <div
                class="idb-wpe-image-slider__slide<?php echo $is_active ? ' idb-wpe-image-slider__slide--active' : ''; ?>"
                data-index="<?php echo esc_attr( $index ); ?>"
            >
            <?php if ( $slide['link'] ) : ?>
                <a href="<?php echo esc_url( $slide['link'] ); ?>" class="idb-wpe-image-slider__slide-link">
            <?php endif; ?>
                <img
                    src="<?php echo esc_url( $slide['url'] ); ?>"
                    alt="<?php echo esc_attr( $slide['alt'] ); ?>"
                    class="idb-wpe-image-slider__img"
                    loading="lazy"
                    decoding="async"
                >
            <?php if ( $slide['link'] ) : ?>
                </a>
            <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>

        <?php if ( $show_dots ) : ?>
            <nav class="idb-wpe-image-slider__dots" role="navigation" aria-label="<?php echo esc_attr__( 'จุดนำทางสไลด์รูปภาพ', 'idb-wp-elements' ); ?>">
            <?php foreach ( $slides as $index => $slide ) : ?>
                <?php $is_active = ( $index === 0 ); ?>
                <button
                    class="idb-wpe-image-slider__dot<?php echo $is_active ? ' idb-wpe-image-slider__dot--active' : ''; ?>"
                    type="button"
                    data-slide-index="<?php echo esc_attr( $index ); ?>"
                    aria-label="<?php echo sprintf( esc_attr__( 'สไลด์ที่ %d', 'idb-wp-elements' ), $index + 1 ); ?>"
                    aria-current="<?php echo $is_active ? 'true' : 'false'; ?>"
                ></button>
            <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if ( $show_arrows && count( $slides ) > 1 ) : ?>
            <button
                class="idb-wpe-image-slider__arrow idb-wpe-image-slider__arrow--prev"
                type="button"
                aria-label="<?php echo esc_attr__( 'ก่อนหน้า', 'idb-wp-elements' ); ?>"
            >
                <span class="sr-only"><?php echo esc_attr__( 'ก่อนหน้า', 'idb-wp-elements' ); ?></span>
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </button>
            <button
                class="idb-wpe-image-slider__arrow idb-wpe-image-slider__arrow--next"
                type="button"
                aria-label="<?php echo esc_attr__( 'ถัดไป', 'idb-wp-elements' ); ?>"
            >
                <span class="sr-only"><?php echo esc_attr__( 'ถัดไป', 'idb-wp-elements' ); ?></span>
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </button>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_image_slider', 'idb_wpe_image_slider_shortcode' );
