<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Icon Element — Shortcode [idb_wpe_icon]
 * ไอคอนเดี่ยวแบบเบา ไม่โหลด Font Library ภายนอก
 */

function idb_wpe_icon_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'icon' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/icon.css';

    wp_register_style(
        'idb-wpe-icon-css',
        plugins_url( 'assets/icon.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_icon_register_assets', 10 );

function idb_wpe_icon_maybe_enqueue() {
    if ( ! is_singular() || ! idb_wpe_is_element_enabled( 'icon' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_icon' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-icon-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_icon_maybe_enqueue', 20 );

function idb_wpe_icon_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'icon' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-icon-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-icon-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-icon-css' ) );
    }
}

function idb_wpe_icon_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'icon'  => 'star',
            'size'  => 'md',        // sm, md, lg, xl
            'color' => '',
            'link'  => '',
            'label' => '',
        ),
        $atts,
        'idb_wpe_icon'
    );

    if ( ! idb_wpe_is_element_enabled( 'icon' ) ) {
        return '';
    }

    $icon  = (string) $atts['icon'];
    $size  = sanitize_key( $atts['size'] );
    $color = sanitize_hex_color( $atts['color'] ) ?: '';
    $link  = esc_url_raw( $atts['link'] );
    $label = sanitize_text_field( $atts['label'] );

    if ( ! in_array( $size, array( 'sm', 'md', 'lg', 'xl' ), true ) ) {
        $size = 'md';
    }

    idb_wpe_icon_ensure_assets();

    $style_attr = $color ? ' style="--idb-wpe-icon-color:' . esc_attr( $color ) . ';"' : '';
    $classes    = 'idb-wpe-icon idb-wpe-icon--size-' . $size;
    $aria_attr  = '';

    if ( $link ) {
        $classes  .= ' idb-wpe-icon--link';
        $link_label = $label ? $label : idb_wpe_get_icon_label( $icon, wp_strip_all_tags( $icon ) );
        $aria_attr  = ' aria-label="' . esc_attr( $link_label ) . '"';

        return '<a href="' . esc_url( $link ) . '" class="' . esc_attr( $classes ) . '"' . $style_attr . $aria_attr . '>'
            . '<span class="idb-wpe-icon__glyph" aria-hidden="true">' . idb_wpe_render_icon( $icon ) . '</span>'
            . '</a>';
    }

    if ( $label ) {
        $aria_attr = ' role="img" aria-label="' . esc_attr( $label ) . '"';
    } else {
        $aria_attr = ' aria-hidden="true"';
    }

    return '<span class="' . esc_attr( $classes ) . '"' . $style_attr . $aria_attr . '>'
        . '<span class="idb-wpe-icon__glyph">' . idb_wpe_render_icon( $icon ) . '</span>'
        . '</span>';
}
add_shortcode( 'idb_wpe_icon', 'idb_wpe_icon_shortcode' );
