<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Breadcrumb Element — Shortcode [idb_wpe_breadcrumb]
 * ดึงโครงสร้างหน้า/หมวดหมู่ของ WordPress
 * Phase 2 – Element 2/3
 */

/* -------------------------------------------------
   1. Register Asset
   ------------------------------------------------- */
function idb_wpe_breadcrumb_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'breadcrumb' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/breadcrumb.css';

    wp_register_style(
        'idb-wpe-breadcrumb-css',
        plugins_url( 'assets/breadcrumb.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_breadcrumb_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_breadcrumb]
   ------------------------------------------------- */
function idb_wpe_breadcrumb_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'breadcrumb' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_breadcrumb' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-breadcrumb-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_breadcrumb_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_breadcrumb_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'breadcrumb' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-breadcrumb-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-breadcrumb-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-breadcrumb-css' ) );
    }
}

/* -------------------------------------------------
   4. Shortcode: [idb_wpe_breadcrumb ...]
   ------------------------------------------------- */
function idb_wpe_breadcrumb_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'separator'  => '›',
            'show_home'  => 'yes',
            'home_text'  => 'หน้าแรก',
            'show_current'=> 'yes',
            'current_text'=> '',
            'max_depth'  => '5',
        ),
        $atts,
        'idb_wpe_breadcrumb'
    );

    $separator   = esc_html( $atts['separator'] );
    $show_home   = idb_wpe_sanitize_bool( $atts['show_home'], true );
    $home_text   = $atts['home_text'];
    $show_current= idb_wpe_sanitize_bool( $atts['show_current'], true );
    $current_text= $atts['current_text'];
    $max_depth   = absint( $atts['max_depth'] );

    if ( $max_depth > 10 ) {
        $max_depth = 10;
    }

    global $post;

    if ( ! $post ) {
        return '';
    }

    $items = array();

    // — หน้าแรก —
    if ( $show_home ) {
        $items[] = array(
            'url'    => home_url( '/' ),
            'text'   => $home_text,
            'current'=> false,
        );
    }

    // — บรรพบุรุษของหน้า (page hierarchy) —
    if ( is_page() && $post->post_parent ) {
        $ancestors = array_reverse( get_post_ancestors( $post->ID ) );
        $count     = 0;

        foreach ( $ancestors as $ancestor_id ) {
            if ( $max_depth > 0 && $count >= $max_depth ) {
                break;
            }

            $items[] = array(
                'url'    => get_permalink( $ancestor_id ),
                'text'   => get_the_title( $ancestor_id ),
                'current'=> false,
            );
            $count++;
        }
    }

    // — หมวดหมู่ของโพสต์ (single post) —
    if ( is_single() ) {
        $categories = get_the_category();

        if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
            $cat = $categories[0];

            $items[] = array(
                'url'    => get_category_link( $cat->term_id ),
                'text'   => $cat->name,
                'current'=> false,
            );
        }
    }

    // — หน้าปัจจุบัน —
    if ( $show_current ) {
        $text = $current_text ? $current_text : get_the_title();

        $items[] = array(
            'url'    => null,
            'text'   => $text,
            'current'=> true,
        );
    }

    if ( ! idb_wpe_is_element_enabled( 'breadcrumb' ) ) {
        return '';
    }

    idb_wpe_breadcrumb_ensure_assets();

    // ถ้ามี 1 รายการหรือน้อยกว่า และไม่ใช่หน้าแรกเพียงอย่างเดียว ให้คืนค่าว่าง
    if ( count( $items ) <= 1 && ! ( $show_home && count( $items ) === 1 ) ) {
        return '';
    }

    ob_start();
    ?>
    <nav class="idb-wpe-breadcrumb" aria-label="<?php echo esc_attr__( 'breadcrumb', 'idb-wp-elements' ); ?>">
        <ol class="idb-wpe-breadcrumb__list">
        <?php foreach ( $items as $index => $item ) : ?>
            <li class="idb-wpe-breadcrumb__item">
                <?php if ( $index > 0 ) : ?>
                    <span class="idb-wpe-breadcrumb__separator"><?php echo $separator; ?></span>
                <?php endif; ?>

                <?php if ( $item['current'] ) : ?>
                    <span class="idb-wpe-breadcrumb__current"><?php echo esc_html( $item['text'] ); ?></span>
                <?php else : ?>
                    <a href="<?php echo esc_url( $item['url'] ); ?>" class="idb-wpe-breadcrumb__link"><?php echo esc_html( $item['text'] ); ?></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ol>
    </nav>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_breadcrumb', 'idb_wpe_breadcrumb_shortcode' );
