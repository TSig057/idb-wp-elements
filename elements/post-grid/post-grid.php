<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Post Grid Element — Shortcodes [idb_wpe_post_grid] และ [idb_post_grid]
 * ใช้ WP_Query แบบประหยัดทรัพยากร และรองรับ Grid / Masonry
 */

function idb_wpe_post_grid_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'post-grid' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/post-grid.css';

    wp_register_style(
        'idb-wpe-post-grid-css',
        plugins_url( 'assets/post-grid.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_post_grid_register_assets', 10 );

function idb_wpe_post_grid_maybe_enqueue() {
    if ( ! is_singular() || ! idb_wpe_is_element_enabled( 'post-grid' ) ) {
        return;
    }

    global $post;

    if ( $post && ( has_shortcode( $post->post_content, 'idb_wpe_post_grid' ) || has_shortcode( $post->post_content, 'idb_post_grid' ) ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-post-grid-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_post_grid_maybe_enqueue', 20 );

function idb_wpe_post_grid_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'post-grid' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-post-grid-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-post-grid-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-post-grid-css' ) );
    }
}

function idb_wpe_post_grid_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'layout'         => 'grid',      // grid | masonry
            'columns'        => 3,           // 1-4
            'posts_per_page' => 6,           // 1-24
            'category'       => '',
            'orderby'        => 'date',      // date | title | rand
            'order'          => 'DESC',
            'show_image'     => 'yes',
            'show_date'      => 'yes',
            'show_excerpt'   => 'yes',
            'excerpt_length' => 18,
            'read_more_text' => 'อ่านต่อ',
            'aspect_ratio'   => '4-3',       // 4-3 | 16-9 | 1-1 | auto
        ),
        $atts,
        'idb_wpe_post_grid'
    );

    if ( ! idb_wpe_is_element_enabled( 'post-grid' ) ) {
        return '';
    }

    $layout         = sanitize_key( $atts['layout'] );
    $columns        = idb_wpe_sanitize_columns( $atts['columns'], 3, 1, 4 );
    $posts_per_page = absint( $atts['posts_per_page'] );
    $category       = sanitize_text_field( $atts['category'] );
    $orderby        = sanitize_key( $atts['orderby'] );
    $order          = strtoupper( sanitize_text_field( $atts['order'] ) );
    $show_image     = idb_wpe_sanitize_bool( $atts['show_image'], true );
    $show_date      = idb_wpe_sanitize_bool( $atts['show_date'], true );
    $show_excerpt   = idb_wpe_sanitize_bool( $atts['show_excerpt'], true );
    $excerpt_length = absint( $atts['excerpt_length'] );
    $read_more_text = sanitize_text_field( $atts['read_more_text'] );
    $aspect_ratio   = idb_wpe_sanitize_aspect_ratio( $atts['aspect_ratio'], '4-3' );

    if ( ! in_array( $layout, array( 'grid', 'masonry' ), true ) ) {
        $layout = 'grid';
    }
    if ( $posts_per_page < 1 ) {
        $posts_per_page = 6;
    }
    if ( $posts_per_page > 24 ) {
        $posts_per_page = 24;
    }
    if ( ! in_array( $orderby, array( 'date', 'title', 'rand' ), true ) ) {
        $orderby = 'date';
    }
    if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
        $order = 'DESC';
    }
    if ( $excerpt_length < 1 ) {
        $excerpt_length = 18;
    }
    if ( $excerpt_length > 100 ) {
        $excerpt_length = 100;
    }

    $query_args = array(
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => $posts_per_page,
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
        'orderby'             => $orderby,
        'order'               => $order,
    );

    $current_id = is_singular() ? get_the_ID() : 0;

    if ( $current_id ) {
        $query_args['post__not_in'] = array( $current_id );
    }

    if ( '' !== $category ) {
        if ( is_numeric( $category ) ) {
            $query_args['cat'] = absint( $category );
        } else {
            $query_args['category_name'] = sanitize_title( $category );
        }
    }

    $query = new WP_Query( $query_args );

    idb_wpe_post_grid_ensure_assets();

    if ( ! $query->have_posts() ) {
        wp_reset_postdata();
        return '<div class="idb-wpe-post-grid"><p class="idb-wpe-post-grid__empty">'
            . esc_html__( 'ไม่พบบทความ', 'idb-wp-elements' )
            . '</p></div>';
    }

    $ratio_css   = idb_wpe_aspect_ratio_css( $aspect_ratio );
    $image_size  = idb_wpe_image_size_for_ratio( $aspect_ratio );
    $style_attr  = ' style="--idb-wpe-post-grid-cols:' . esc_attr( $columns ) . '; --idb-wpe-post-grid-ratio:' . esc_attr( $ratio_css ) . ';"';
    $grid_class  = ' idb-wpe-post-grid--layout-' . $layout;
    $ratio_class = 'auto' === $aspect_ratio ? ' idb-wpe-post-grid--ratio-auto' : '';

    ob_start();
    ?>
    <div class="idb-wpe-post-grid<?php echo esc_attr( $grid_class . $ratio_class ); ?>"<?php echo $style_attr; ?>>
        <?php while ( $query->have_posts() ) : $query->the_post(); ?>
            <article class="idb-wpe-post-grid__card">
                <?php if ( $show_image && has_post_thumbnail() ) : ?>
                    <a class="idb-wpe-post-grid__thumb" href="<?php echo esc_url( get_permalink() ); ?>" tabindex="-1" aria-hidden="true">
                        <?php
                        echo get_the_post_thumbnail(
                            get_the_ID(),
                            $image_size,
                            array(
                                'class'    => 'idb-wpe-post-grid__img',
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                            )
                        );
                        ?>
                    </a>
                <?php endif; ?>

                <div class="idb-wpe-post-grid__body">
                    <?php if ( $show_date ) : ?>
                        <time class="idb-wpe-post-grid__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                            <?php echo esc_html( get_the_date() ); ?>
                        </time>
                    <?php endif; ?>

                    <h3 class="idb-wpe-post-grid__title">
                        <a href="<?php echo esc_url( get_permalink() ); ?>"><?php echo esc_html( get_the_title() ); ?></a>
                    </h3>

                    <?php if ( $show_excerpt ) : ?>
                        <p class="idb-wpe-post-grid__excerpt"><?php echo esc_html( idb_wpe_trim_excerpt( get_the_excerpt(), $excerpt_length, '...' ) ); ?></p>
                    <?php endif; ?>

                    <?php if ( $read_more_text ) : ?>
                        <a class="idb-wpe-post-grid__more" href="<?php echo esc_url( get_permalink() ); ?>"><?php echo esc_html( $read_more_text ); ?></a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
    <?php
    wp_reset_postdata();

    return ob_get_clean();
}
add_shortcode( 'idb_wpe_post_grid', 'idb_wpe_post_grid_shortcode' );
add_shortcode( 'idb_post_grid', 'idb_wpe_post_grid_shortcode' );
