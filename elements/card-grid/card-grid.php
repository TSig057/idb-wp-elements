<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Card Box Grid Element — Shortcodes
 * Parent: [idb_wpe_card_grid layout="grid" columns="3"]...[/idb_wpe_card_grid]
 * Child:  [idb_wpe_card_item image="" icon="" title="" text="" link="" link_text=""]
 */

function idb_wpe_card_grid_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'card-grid' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/card-grid.css';

    wp_register_style(
        'idb-wpe-card-grid-css',
        plugins_url( 'assets/card-grid.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_card_grid_register_assets', 10 );

function idb_wpe_card_grid_maybe_enqueue() {
    if ( ! is_singular() || ! idb_wpe_is_element_enabled( 'card-grid' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_card_grid' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-card-grid-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_card_grid_maybe_enqueue', 20 );

function idb_wpe_card_grid_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'card-grid' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-card-grid-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-card-grid-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-card-grid-css' ) );
    }
}

function idb_wpe_card_item_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'image'      => '',
            'image_size' => 'medium_large',
            'icon'       => '',
            'title'      => '',
            'text'       => '',
            'link'       => '',
            'link_text'  => 'อ่านต่อ',
        ),
        $atts,
        'idb_wpe_card_item'
    );

    if ( ! idb_wpe_is_element_enabled( 'card-grid' ) ) {
        return '';
    }

    $image      = esc_url_raw( $atts['image'] );
    $image_size = sanitize_key( $atts['image_size'] );
    $icon       = (string) $atts['icon'];
    $title      = wp_kses_post( $atts['title'] );
    $text       = wp_kses_post( $atts['text'] );
    $link       = esc_url_raw( $atts['link'] );
    $link_text  = wp_kses_post( $atts['link_text'] );

    $allowed_sizes = array( 'thumbnail', 'medium', 'medium_large', 'large', 'full', 'idb_wpe_4x3', 'idb_wpe_16x9', 'idb_wpe_1x1' );
    if ( ! in_array( $image_size, $allowed_sizes, true ) ) {
        $image_size = 'medium_large';
    }

    if ( $image && is_numeric( $image ) ) {
        $image_url = wp_get_attachment_image_url( (int) $image, $image_size );
        $image     = $image_url ? $image_url : '';
    }

    idb_wpe_card_grid_ensure_assets();

    ob_start();
    ?>
    <article class="idb-wpe-card-grid__card">
        <?php if ( $image ) : ?>
            <div class="idb-wpe-card-grid__thumb">
                <?php if ( $link ) : ?>
                    <a class="idb-wpe-card-grid__thumb-link" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
                        <img class="idb-wpe-card-grid__img" src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $title ) ); ?>" loading="lazy" decoding="async">
                    </a>
                <?php else : ?>
                    <img class="idb-wpe-card-grid__img" src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $title ) ); ?>" loading="lazy" decoding="async">
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="idb-wpe-card-grid__body">
            <?php if ( $icon ) : ?>
                <span class="idb-wpe-card-grid__icon" aria-hidden="true"><?php echo idb_wpe_render_icon( $icon ); ?></span>
            <?php endif; ?>

            <?php if ( $title ) : ?>
                <h3 class="idb-wpe-card-grid__title">
                    <?php if ( $link && '' === $link_text ) : ?>
                        <a href="<?php echo esc_url( $link ); ?>"><?php echo $title; ?></a>
                    <?php else : ?>
                        <?php echo $title; ?>
                    <?php endif; ?>
                </h3>
            <?php endif; ?>

            <?php if ( $text ) : ?>
                <p class="idb-wpe-card-grid__text"><?php echo $text; ?></p>
            <?php endif; ?>

            <?php if ( $link && $link_text ) : ?>
                <a class="idb-wpe-card-grid__link" href="<?php echo esc_url( $link ); ?>"><?php echo $link_text; ?></a>
            <?php endif; ?>
        </div>
    </article>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_card_item', 'idb_wpe_card_item_shortcode' );

function idb_wpe_card_grid_shortcode( $atts, $content = '' ) {
    $atts = shortcode_atts(
        array(
            'layout'       => 'grid',   // grid | masonry
            'columns'      => 3,        // 1-6
            'aspect_ratio' => '4-3',    // 4-3 | 16-9 | 1-1 | auto
        ),
        $atts,
        'idb_wpe_card_grid'
    );

    if ( ! idb_wpe_is_element_enabled( 'card-grid' ) ) {
        return '';
    }

    $layout       = sanitize_key( $atts['layout'] );
    $columns      = idb_wpe_sanitize_columns( $atts['columns'], 3, 1, 6 );
    $aspect_ratio = idb_wpe_sanitize_aspect_ratio( $atts['aspect_ratio'], '4-3' );

    if ( ! in_array( $layout, array( 'grid', 'masonry' ), true ) ) {
        $layout = 'grid';
    }

    $items_html = '';

    if ( preg_match_all( '/\[idb_wpe_card_item\b([^\]]*)\]/i', (string) $content, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $match ) {
            $item_atts   = shortcode_parse_atts( $match[1] );
            $items_html .= idb_wpe_card_item_shortcode( is_array( $item_atts ) ? $item_atts : array() );
        }
    }

    if ( '' === $items_html ) {
        return '';
    }

    idb_wpe_card_grid_ensure_assets();

    $ratio_css   = idb_wpe_aspect_ratio_css( $aspect_ratio );
    $style_attr  = ' style="--idb-wpe-card-grid-cols:' . esc_attr( $columns ) . '; --idb-wpe-card-grid-ratio:' . esc_attr( $ratio_css ) . ';"';
    $grid_class  = ' idb-wpe-card-grid--layout-' . $layout;
    $ratio_class = 'auto' === $aspect_ratio ? ' idb-wpe-card-grid--ratio-auto' : '';

    return '<div class="idb-wpe-card-grid' . esc_attr( $grid_class . $ratio_class ) . '"' . $style_attr . '>'
        . $items_html
        . '</div>';
}
add_shortcode( 'idb_wpe_card_grid', 'idb_wpe_card_grid_shortcode' );
