<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Related Posts Element — Shortcode [idb_wpe_related_posts]
 * ใช้ WP_Query แบบประหยัดทรัพยากร ดึงโพสต์ที่เกี่ยวข้องจากหมวดหมู่เดียวกัน
 * Phase 2 – Element 1/3
 */

/* -------------------------------------------------
   1. Register Asset (register ไว้ล่วงหน้า, enqueue ตอนใช้งานจริง)
   ------------------------------------------------- */
function idb_wpe_related_posts_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'related-posts' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/related-posts.css';

    wp_register_style(
        'idb-wpe-related-posts-css',
        plugins_url( 'assets/related-posts.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_related_posts_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_related_posts]
   ------------------------------------------------- */
function idb_wpe_related_posts_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'related-posts' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_related_posts' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-related-posts-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_related_posts_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_related_posts_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'related-posts' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-related-posts-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-related-posts-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-related-posts-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_related_posts ...]
   ------------------------------------------------- */
function idb_wpe_related_posts_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'count'          => 3,
            'category'       => '',
            'orderby'        => 'date',
            'order'          => 'DESC',
            'show_date'      => 'yes',
            'show_image'     => 'yes',
            'show_excerpt'   => 'yes',
            'excerpt_length' => 18,
            'cols'           => 3,
        ),
        $atts,
        'idb_wpe_related_posts'
    );

    $count          = absint( $atts['count'] );
    $category       = sanitize_title( $atts['category'] );
    $orderby        = strtolower( sanitize_key( $atts['orderby'] ) );
    $order          = strtoupper( sanitize_text_field( $atts['order'] ) );
    $show_date      = idb_wpe_sanitize_bool( $atts['show_date'], true );
    $show_image     = idb_wpe_sanitize_bool( $atts['show_image'], true );
    $show_excerpt   = idb_wpe_sanitize_bool( $atts['show_excerpt'], true );
    $excerpt_length = absint( $atts['excerpt_length'] );
    $cols           = absint( $atts['cols'] );

    if ( $count < 1 ) {
        $count = 3;
    }
    if ( $count > 12 ) {
        $count = 12;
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
    if ( ! in_array( $cols, array( 2, 3, 4 ), true ) ) {
        $cols = 3;
    }

    global $post;
    $current_post_id = get_the_ID();

    // ดึงหมวดหมู่ของโพสต์ปัจจุบัน (ถ้าไม่ได้ระบุ category ใน shortcode)
    if ( empty( $category ) && $current_post_id ) {
        $categories = get_the_category( $current_post_id );
        if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
            $category = $categories[0]->slug;
        }
    }

    // สร้าง WP_Query แบบประหยัดทรัพยากร (no_found_rows = true เพราะไม่มี pagination)
    $query_args = array(
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => $count,
        'no_found_rows'       => true, // ประหยัดทรัพยากร: ไม่ต้องนับแถวทั้งหมดในตาราง posts
        'ignore_sticky_posts' => true,
        'orderby'             => $orderby,
        'order'               => $order,
        'post__not_in'        => array( $current_post_id ), // ไม่รวมโพสต์ปัจจุบัน
    );

    if ( ! empty( $category ) ) {
        $query_args['category_name'] = $category;
    }

    $query = new WP_Query( $query_args );

    if ( ! idb_wpe_is_element_enabled( 'related-posts' ) ) {
        return '';
    }

    idb_wpe_related_posts_ensure_assets();

    if ( ! $query->have_posts() ) {
        wp_reset_postdata();
        return '<div class="idb-wpe-related-posts"><p class="idb-wpe-related-posts__empty">'
            . esc_html__( 'ยังไม่มีบทความที่เกี่ยวข้อง', 'idb-wp-elements' )
            . '</p></div>';
    }

    $style_attr = ' style="--idb-wpe-related-cols:' . esc_attr( $cols ) . ';"';

    ob_start();
    ?>
    <div class="idb-wpe-related-posts"<?php echo $style_attr; ?>>
        <div class="idb-wpe-related-posts__grid">
        <?php while ( $query->have_posts() ) : $query->the_post(); ?>
            <article class="idb-wpe-related-posts__card">
                <?php if ( $show_image && has_post_thumbnail() ) : ?>
                    <a class="idb-wpe-related-posts__thumb" href="<?php echo esc_url( get_permalink() ); ?>" aria-hidden="true" tabindex="-1">
                        <?php echo get_the_post_thumbnail(
                            get_the_ID(),
                            'medium_large',
                            array(
                                'class'    => 'idb-wpe-related-posts__img',
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                                'alt'      => get_the_title(),
                            )
                        ); ?>
                    </a>
                <?php endif; ?>

                <div class="idb-wpe-related-posts__body">
                    <?php if ( $show_date ) : ?>
                        <time class="idb-wpe-related-posts__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                            <?php echo esc_html( get_the_date() ); ?>
                        </time>
                    <?php endif; ?>

                    <h3 class="idb-wpe-related-posts__title">
                        <a href="<?php echo esc_url( get_permalink() ); ?>">
                            <?php echo esc_html( get_the_title() ); ?>
                        </a>
                    </h3>

                    <?php if ( $show_excerpt ) : ?>
                        <p class="idb-wpe-related-posts__excerpt">
                            <?php echo esc_html( idb_wpe_trim_excerpt( get_the_excerpt(), $excerpt_length, '...' ) ); ?>
                        </p>
                    <?php endif; ?>
                </div>
            </article>
        <?php endwhile; ?>
        </div>
    </div>
    <?php
    wp_reset_postdata();
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_related_posts', 'idb_wpe_related_posts_shortcode' );
