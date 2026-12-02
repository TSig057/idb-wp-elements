<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Image Grid Element — Shortcode [idb_wpe_image_grid]
 * แกลเลอรีรูปภาพจาก Attachment IDs รองรับ Grid / Masonry
 */

function idb_wpe_image_grid_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'image-grid' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/image-grid.css';

    wp_register_style(
        'idb-wpe-image-grid-css',
        plugins_url( 'assets/image-grid.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_image_grid_register_assets', 10 );

function idb_wpe_image_grid_maybe_enqueue() {
    if ( ! is_singular() || ! idb_wpe_is_element_enabled( 'image-grid' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_image_grid' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-image-grid-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_image_grid_maybe_enqueue', 20 );

function idb_wpe_image_grid_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'image-grid' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-image-grid-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-image-grid-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-image-grid-css' ) );
    }
}

function idb_wpe_image_grid_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'ids'          => '',
            'layout'       => 'grid',       // grid | masonry
            'columns'      => 3,            // 1-6
            'size'         => 'medium_large',
            'link'         => 'none',       // none | file | attachment
            'aspect_ratio' => '4-3',        // 4-3 | 16-9 | 1-1 | auto
        ),
        $atts,
        'idb_wpe_image_grid'
    );

    if ( ! idb_wpe_is_element_enabled( 'image-grid' ) ) {
        return '';
    }

    $layout       = sanitize_key( $atts['layout'] );
    $columns      = idb_wpe_sanitize_columns( $atts['columns'], 3, 1, 6 );
    $size         = sanitize_key( $atts['size'] );
    $link_type    = sanitize_key( $atts['link'] );
    $aspect_ratio = idb_wpe_sanitize_aspect_ratio( $atts['aspect_ratio'], '4-3' );

    if ( ! in_array( $layout, array( 'grid', 'masonry' ), true ) ) {
        $layout = 'grid';
    }
    if ( ! in_array( $link_type, array( 'none', 'file', 'attachment' ), true ) ) {
        $link_type = 'none';
    }

    $allowed_sizes = array( 'thumbnail', 'medium', 'medium_large', 'large', 'full', 'idb_wpe_4x3', 'idb_wpe_16x9', 'idb_wpe_1x1' );
    if ( ! in_array( $size, $allowed_sizes, true ) ) {
        $size = 'medium_large';
    }

    $ids = preg_split( '/[\s,]+/', (string) $atts['ids'] );
    $ids = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );

    if ( empty( $ids ) ) {
        return '';
    }

    idb_wpe_image_grid_ensure_assets();

    $ratio_css   = idb_wpe_aspect_ratio_css( $aspect_ratio );
    $style_attr  = ' style="--idb-wpe-image-grid-cols:' . esc_attr( $columns ) . '; --idb-wpe-image-grid-ratio:' . esc_attr( $ratio_css ) . ';"';
    $grid_class  = ' idb-wpe-image-grid--layout-' . $layout;
    $ratio_class = 'auto' === $aspect_ratio ? ' idb-wpe-image-grid--ratio-auto' : '';

    ob_start();
    ?>
    <div class="idb-wpe-image-grid<?php echo esc_attr( $grid_class . $ratio_class ); ?>"<?php echo $style_attr; ?>>
        <?php foreach ( $ids as $id ) : ?>
            <?php
            $image_html = wp_get_attachment_image(
                $id,
                $size,
                false,
                array(
                    'class'    => 'idb-wpe-image-grid__img',
                    'loading'  => 'lazy',
                    'decoding' => 'async',
                )
            );

            if ( ! $image_html ) {
                continue;
            }

            $link_url = '';

            if ( 'file' === $link_type ) {
                $link_url = wp_get_attachment_image_url( $id, 'full' );
            } elseif ( 'attachment' === $link_type ) {
                $link_url = get_attachment_link( $id );
            }
            ?>
            <figure class="idb-wpe-image-grid__item">
                <?php if ( $link_url ) : ?>
                    <a class="idb-wpe-image-grid__link" href="<?php echo esc_url( $link_url ); ?>">
                        <span class="idb-wpe-image-grid__thumb"><?php echo $image_html; ?></span>
                    </a>
                <?php else : ?>
                    <span class="idb-wpe-image-grid__thumb"><?php echo $image_html; ?></span>
                <?php endif; ?>
            </figure>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_image_grid', 'idb_wpe_image_grid_shortcode' );
