<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Hero Section Element — Shortcode [idb_wpe_hero]
 * Pure CSS (ไม่ใช้ JS) รองรับ 3 Layout: split | center | minimal
 */

/* -------------------------------------------------
   1. Register Asset (CSS)
   ------------------------------------------------- */
function idb_wpe_hero_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'hero' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/hero.css';

    wp_register_style(
        'idb-wpe-hero-css',
        plugins_url( 'assets/hero.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_hero_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_hero]
   ------------------------------------------------- */
function idb_wpe_hero_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'hero' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_hero' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-hero-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_hero_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_hero_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'hero' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-hero-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-hero-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-hero-css' ) );
    }
}

/**
 * ทำความสะอาดค่า CSS Length (เช่น 420px, 60vh, 30rem)
 */
if ( ! function_exists( 'idb_wpe_hero_sanitize_length' ) ) {
    function idb_wpe_hero_sanitize_length( $value, $default = '420px' ) {
        $value = trim( (string) $value );

        if ( '' === $value ) {
            return $default;
        }

        if ( preg_match( '/^[0-9.]+$/', $value ) ) {
            return $value . 'px';
        }

        if ( preg_match( '/^[0-9.]+(?:px|rem|em|vh|vw|%)$/', $value ) ) {
            return $value;
        }

        return $default;
    }
}

/**
 * ดึงรูปภาพสำหรับ Hero (รองรับ Attachment ID และ URL)
 *
 * @return array{url:string,html:string,alt:string}
 */
if ( ! function_exists( 'idb_wpe_hero_get_image' ) ) {
    function idb_wpe_hero_get_image( $value, $fallback_alt = '' ) {
        $value = trim( (string) $value );

        $result = array(
            'url' => '',
            'html'=> '',
            'alt'=> $fallback_alt,
        );

        if ( '' === $value ) {
            return $result;
        }

        if ( is_numeric( $value ) ) {
            $attachment_id = absint( $value );
            $url           = wp_get_attachment_image_url( $attachment_id, 'large' );

            if ( ! $url ) {
                return $result;
            }

            $alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
            $alt = $alt ? $alt : $fallback_alt;

            $result['url']  = $url;
            $result['alt']  = $alt;
            $result['html'] = wp_get_attachment_image(
                $attachment_id,
                'large',
                false,
                array(
                    'class'    => 'idb-wpe-hero__img',
                    'alt'      => $alt,
                    'loading'  => 'lazy',
                    'decoding' => 'async',
                )
            );

            return $result;
        }

        $url = esc_url_raw( $value );

        if ( ! $url ) {
            return $result;
        }

        $result['url']  = $url;
        $result['html'] = '<img class="idb-wpe-hero__img" src="' . esc_url( $url ) . '" alt="' . esc_attr( $fallback_alt ) . '" loading="lazy" decoding="async">';

        return $result;
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_hero ...]
   ------------------------------------------------- */
function idb_wpe_hero_shortcode( $atts ) {
    $raw_atts = is_array( $atts ) ? $atts : array();

    $atts = shortcode_atts(
        array(
            'layout'     => 'split',        // split | center | minimal
            'badge'      => '',
            'title'      => '',
            'title_tag'  => 'h1',           // h1 - h6
            'subtitle'   => '',
            'image'      => '',             // Attachment ID หรือ URL
            'btn_text'   => '',
            'btn_url'    => '',
            'btn2_text'  => '',
            'btn2_url'   => '',
            'overlay'    => '0.5',          // 0 - 1
            'min_height' => '420px',
            'bg_color'   => '',
            'text_color' => '',
        ),
        $atts,
        'idb_wpe_hero'
    );

    if ( ! idb_wpe_is_element_enabled( 'hero' ) ) {
        return '';
    }

    $layout     = sanitize_key( $atts['layout'] );
    $title_tag  = strtolower( sanitize_key( $atts['title_tag'] ) );
    $title      = sanitize_text_field( $atts['title'] );
    $badge      = sanitize_text_field( $atts['badge'] );
    $subtitle   = sanitize_text_field( $atts['subtitle'] );
    $btn_text   = sanitize_text_field( $atts['btn_text'] );
    $btn_url    = esc_url_raw( $atts['btn_url'] );
    $btn2_text  = sanitize_text_field( $atts['btn2_text'] );
    $btn2_url   = esc_url_raw( $atts['btn2_url'] );
    $min_height = idb_wpe_hero_sanitize_length( $atts['min_height'], '420px' );
    $bg_color   = sanitize_hex_color( $atts['bg_color'] );
    $text_color = sanitize_hex_color( $atts['text_color'] );

    if ( ! in_array( $layout, array( 'split', 'center', 'minimal' ), true ) ) {
        $layout = 'split';
    }

    if ( ! in_array( $title_tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ) {
        $title_tag = 'h1';
    }

    $overlay = (float) $atts['overlay'];
    $overlay = max( 0, min( 1, $overlay ) );

    $image = idb_wpe_hero_get_image( $atts['image'], $title );

    idb_wpe_hero_ensure_assets();

    // สร้างปุ่ม (แสดงเฉพาะเมื่อมีทั้งข้อความและลิงก์)
    $buttons = array();

    if ( '' !== $btn_text && '' !== $btn_url ) {
        $buttons[] = array(
            'text'  => $btn_text,
            'url'   => $btn_url,
            'class' => 'idb-wpe-hero__btn--primary',
        );
    }

    if ( '' !== $btn2_text && '' !== $btn2_url ) {
        $buttons[] = array(
            'text'  => $btn2_text,
            'url'   => $btn2_url,
            'class' => 'idb-wpe-hero__btn--secondary',
        );
    }

    // CSS Variables (กำหนดเฉพาะค่าที่ผู้ใช้ระบุ เพื่อให้ค่า Default ของแต่ละ Layout ทำงาน)
    $has_min_height = isset( $raw_atts['min_height'] ) && '' !== trim( (string) $raw_atts['min_height'] );
    $style_vars     = array();

    if ( 'minimal' !== $layout || $has_min_height ) {
        $style_vars[] = '--idb-wpe-hero-min-height:' . $min_height;
    }

    if ( $bg_color ) {
        $style_vars[] = '--idb-wpe-hero-bg:' . $bg_color;
    }

    if ( $text_color ) {
        $style_vars[] = '--idb-wpe-hero-text:' . $text_color;
    }

    if ( 'center' === $layout && $image['url'] ) {
        $style_vars[] = '--idb-wpe-hero-image:url("' . $image['url'] . '")';
        $style_vars[] = '--idb-wpe-hero-overlay:' . $overlay;
    }

    $style_attr = ! empty( $style_vars ) ? ' style="' . esc_attr( implode( ';', $style_vars ) . ';' ) . '"' : '';

    $root_classes = 'idb-wpe-hero idb-wpe-hero--' . $layout;

    if ( 'split' === $layout && empty( $image['html'] ) ) {
        $root_classes .= ' idb-wpe-hero--no-image';
    }

    ob_start();
    ?>
    <section class="<?php echo esc_attr( $root_classes ); ?>"<?php echo $style_attr; ?>>
        <?php if ( 'center' === $layout && $image['url'] ) : ?>
            <div class="idb-wpe-hero__overlay" aria-hidden="true"></div>
        <?php endif; ?>

        <?php if ( 'split' === $layout ) : ?>
            <div class="idb-wpe-hero__inner">
                <div class="idb-wpe-hero__content">
                    <?php if ( '' !== $badge ) : ?>
                        <span class="idb-wpe-hero__badge"><?php echo esc_html( $badge ); ?></span>
                    <?php endif; ?>

                    <?php if ( '' !== $title ) : ?>
                        <<?php echo esc_html( $title_tag ); ?> class="idb-wpe-hero__title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $title_tag ); ?>>
                    <?php endif; ?>

                    <?php if ( '' !== $subtitle ) : ?>
                        <p class="idb-wpe-hero__subtitle"><?php echo esc_html( $subtitle ); ?></p>
                    <?php endif; ?>

                    <?php if ( ! empty( $buttons ) ) : ?>
                        <div class="idb-wpe-hero__actions">
                            <?php foreach ( $buttons as $button ) : ?>
                                <a class="idb-wpe-hero__btn <?php echo esc_attr( $button['class'] ); ?>" href="<?php echo esc_url( $button['url'] ); ?>"><?php echo esc_html( $button['text'] ); ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ( ! empty( $image['html'] ) ) : ?>
                    <div class="idb-wpe-hero__media">
                        <?php echo $image['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- สร้างและ escape ใน idb_wpe_hero_get_image(). ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php elseif ( 'center' === $layout ) : ?>
            <div class="idb-wpe-hero__inner idb-wpe-hero__inner--center">
                <div class="idb-wpe-hero__content idb-wpe-hero__content--center">
                    <?php if ( '' !== $badge ) : ?>
                        <span class="idb-wpe-hero__badge"><?php echo esc_html( $badge ); ?></span>
                    <?php endif; ?>

                    <?php if ( '' !== $title ) : ?>
                        <<?php echo esc_html( $title_tag ); ?> class="idb-wpe-hero__title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $title_tag ); ?>>
                    <?php endif; ?>

                    <?php if ( '' !== $subtitle ) : ?>
                        <p class="idb-wpe-hero__subtitle"><?php echo esc_html( $subtitle ); ?></p>
                    <?php endif; ?>

                    <?php if ( ! empty( $buttons ) ) : ?>
                        <div class="idb-wpe-hero__actions idb-wpe-hero__actions--center">
                            <?php foreach ( $buttons as $button ) : ?>
                                <a class="idb-wpe-hero__btn <?php echo esc_attr( $button['class'] ); ?>" href="<?php echo esc_url( $button['url'] ); ?>"><?php echo esc_html( $button['text'] ); ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else : ?>
            <div class="idb-wpe-hero__inner idb-wpe-hero__inner--minimal">
                <?php if ( '' !== $badge ) : ?>
                    <span class="idb-wpe-hero__badge"><?php echo esc_html( $badge ); ?></span>
                <?php endif; ?>

                <?php if ( '' !== $title ) : ?>
                    <<?php echo esc_html( $title_tag ); ?> class="idb-wpe-hero__title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $title_tag ); ?>>
                <?php endif; ?>

                <?php if ( '' !== $subtitle ) : ?>
                    <p class="idb-wpe-hero__subtitle"><?php echo esc_html( $subtitle ); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_hero', 'idb_wpe_hero_shortcode' );
